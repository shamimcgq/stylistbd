<?php
// process_order_lights.php (LED lights, product_id=1)
// - 30-min rate limit
// - SMS confirmation (sms.net.bd)
// - Meta/Facebook CAPI "Purchase"
// - Uses product_variants for price by exact Bangla "size" (variant)

declare(strict_types=1);
mb_internal_encoding('UTF-8');
require 'db.php'; // exposes $conn (mysqli)

/* ---------------- Helpers ---------------- */
function respond_html(string $title, string $message, int $http_code = 200): void {
  http_response_code($http_code); ?>
  <!doctype html><html lang="bn"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    :root{--bg:#0b0d12;--surface:#10141b;--ok:#2dd881;--ink:#e9ecf2;--muted:#aeb6c7;--hair:rgba(255,255,255,.12)}
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;display:grid;place-items:center;color:var(--ink);
      background:radial-gradient(1000px 500px at 85% -20%, rgba(124,92,255,.18), transparent),
                 radial-gradient(800px 400px at 15% 0%, rgba(36,208,122,.12), transparent), var(--bg);
      font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,"Noto Sans Bengali",sans-serif;}
    .card{width:min(560px,92vw);background:var(--surface);border:1px solid var(--hair);border-radius:20px;padding:24px 20px;
      box-shadow:0 18px 40px rgba(0,0,0,.35);text-align:center}
    h1{margin:10px 0 6px;font-size:26px} p{margin:8px 0 0;color:var(--muted);line-height:1.6}
    .ok{width:68px;height:68px;margin:6px auto 8px;border-radius:50%;display:grid;place-items:center;background:rgba(45,216,129,.15);border:1px solid rgba(45,216,129,.45)}
    .ok svg{width:34px;height:34px;fill:var(--ok)}
    .cta-row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:16px}
    a.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 16px;border-radius:999px;text-decoration:none;color:#0b0d12;background:#2dd881;font-weight:800}
    a.secondary{color:var(--ink);background:transparent;border:1px solid var(--hair)}
  </style></head>
  <body><main class="card" role="status" aria-live="polite">
    <div class="ok" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg></div>
    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) ?></p>
    <div class="cta-row">
      <a class="btn" href="./#">হোম পেজে ফিরুন</a>
      <a class="btn secondary" href="tel:+8801761252150">সহায়তার জন্য কল করুন</a>
    </div>
  </main></body></html><?php
  exit;
}
function respond_text(string $msg, int $http_code = 200): void {
  http_response_code($http_code); echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); exit;
}
function table_has_column(mysqli $conn, string $table, string $column): bool {
  $res = $conn->query("SHOW COLUMNS FROM `{$conn->real_escape_string($table)}` LIKE '{$conn->real_escape_string($column)}'");
  return $res && $res->num_rows > 0;
}
function client_ip(): string {
  $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'];
  foreach ($keys as $k) if (!empty($_SERVER[$k])) { $v = trim((string)$_SERVER[$k]); if ($k==='HTTP_X_FORWARDED_FOR'){ $p=array_map('trim',explode(',',$v)); return $p[0]??$v; } return $v; }
  return '';
}
/** Normalize Bangladeshi MSISDN -> 8801XXXXXXXXX (no '+') */
function format_msisdn_bd(string $raw): string {
  $digits = preg_replace('/\D+/', '', $raw);
  if (strpos($digits,'00')===0) $digits=substr($digits,2);
  if (strpos($digits,'880')===0){ if(isset($digits[3]) && $digits[3]==='0'){ $digits='880'.substr($digits,4);} return $digits; }
  if (strpos($digits,'0')===0) return '880'.substr($digits,1);
  if (preg_match('/^1\d{9}$/',$digits)) return '880'.$digits;
  return $digits;
}

/* ---------------- Core DB helpers ---------------- */
function fetch_variant_price(mysqli $conn, int $product_id, string $sizeBangla): ?float {
  $sql = "SELECT COALESCE(sale_price, price) AS eff
          FROM product_variants
          WHERE product_id = ? AND size = ? AND (status = 'Available' OR status IS NULL)
          LIMIT 1";
  $st = $conn->prepare($sql);
  if (!$st) return null;
  $st->bind_param('is', $product_id, $sizeBangla);
  $st->execute();
  $res = $st->get_result();
  $row = $res ? $res->fetch_assoc() : null;
  $st->close();
  return $row ? (float)$row['eff'] : null;
}
function fetch_starting_price(mysqli $conn, int $product_id): ?float {
  $sql="SELECT MIN(COALESCE(sale_price,price)) AS minp FROM product_variants
        WHERE product_id = ? AND (status='Available' OR status IS NULL)";
  $st=$conn->prepare($sql); if(!$st) return null;
  $st->bind_param('i',$product_id); $st->execute();
  $res=$st->get_result(); $row=$res?$res->fetch_assoc():null; $st->close();
  return $row ? (float)$row['minp'] : null;
}

/* ---------------- Start processing ---------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond_text("Invalid request method.", 405);

/* CSRF (optional) */
if (isset($_POST['csrf_token'])) {
  session_start();
  if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    respond_text("Security token mismatch.", 400);
  }
}

/* Inputs */
$product_id = (int)($_POST['product-id'] ?? 1); // default to 1 for lights
if ($product_id !== 1) $product_id = 1; // force safety for this handler

$name     = trim($_POST['name'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$address  = trim($_POST['address'] ?? '');
$delivery = trim($_POST['delivery'] ?? 'inside');

$quantity = (int)($_POST['quantity'] ?? 1);
$variant  = trim($_POST['variant'] ?? ''); // preferred (exact Bangla size)
$notes    = trim($_POST['notes'] ?? '');   // fallback from old form (English)

/* Validate inputs */
if ($name === '' || $address === '') respond_text("দয়া করে নাম ও সম্পূর্ণ ঠিকানা লিখুন।", 400);
if (!preg_match('/^[0-9]{11}$/', $phone)) respond_text("মোবাইল নাম্বার ১১ সংখ্যার হতে হবে।", 400);
$quantity = max(1, min(5, $quantity)); // 1..5

/* 30-min rate limit */
$REMOTE_IP    = client_ip();
$hasCreatedAt = table_has_column($conn, 'orders', 'created_at');
$hasRemoteIp  = table_has_column($conn, 'orders', 'remoteip');
$thirtyAgo    = (new DateTime('-30 minutes'))->format('Y-m-d H:i:s');

$shouldBlock=false;
if ($hasCreatedAt) {
  if ($hasRemoteIp) {
    $sqlRL="SELECT id FROM orders WHERE (phone=? OR remoteip=?) AND created_at>=? LIMIT 1";
    $stRL=$conn->prepare($sqlRL); $stRL->bind_param('sss',$phone,$REMOTE_IP,$thirtyAgo);
  } else {
    $sqlRL="SELECT id FROM orders WHERE phone=? AND created_at>=? LIMIT 1";
    $stRL=$conn->prepare($sqlRL); $stRL->bind_param('ss',$phone,$thirtyAgo);
  }
  if ($stRL && $stRL->execute()) { $r=$stRL->get_result(); if ($r && $r->num_rows>0) $shouldBlock=true; }
  if ($stRL) $stRL->close();
} else {
  if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
  $now=time(); $_SESSION['order_rate']=$_SESSION['order_rate']??[]; $key='ph_'.$phone;
  if (isset($_SESSION['order_rate'][$key]) && ($now-(int)$_SESSION['order_rate'][$key])<30*60) $shouldBlock=true;
  else $_SESSION['order_rate'][$key]=$now;
}
if ($shouldBlock) {
  respond_html("ধন্যবাদ! আপনার পূর্বের অর্ডারটি আমরা পেয়েছি",
    "আপনি সম্প্রতি একটি অর্ডার সাবমিট করেছেন।\nএকই গ্রাহকের জন্য ৩০ মিনিটের মধ্যে আবার অর্ডার দেওয়া যাবে না।\nজরুরি হলে কল করুন: 01761252150।");
}

/* Resolve variant (size) */
$englishToBangla = [
  // from your earlier dropdown
  'Colorful Butterfly' => '১.৬ মিটার • ৩৬ লাইট • বাটারফ্লাই ফেয়ারি',
  'Green Butterfly'    => '১.৬ মিটার • ৩৬ লাইট • সবুজ বাটারফ্লাই',
  'Camellia'           => '১.৬ মিটার • ৩৬ লাইট • ক্যামেলিয়া ফুল',
  'Macaron Rose'       => '১.৬ মিটার • ৩৬ লাইট • ম্যাকারন রোজ',
];
$chosenSize = '';
if ($variant !== '') {
  $chosenSize = $variant; // expect exact Bangla label from UI
} elseif ($notes !== '' && isset($englishToBangla[$notes])) {
  $chosenSize = $englishToBangla[$notes];
} else {
  // fallback to starting price (cheapest variant), but better to force a choice in UI
  $minp = fetch_starting_price($conn, $product_id);
  if ($minp === null) respond_text("কোন ভ্যারিয়েন্ট পাওয়া যায়নি।", 400);
  // fetch the exact size with min price
  $sqlMin = "SELECT size FROM product_variants
             WHERE product_id = ? AND (status='Available' OR status IS NULL)
             ORDER BY COALESCE(sale_price,price) ASC, id ASC LIMIT 1";
  $stMin = $conn->prepare($sqlMin); $stMin->bind_param('i',$product_id);
  $stMin->execute(); $rMin=$stMin->get_result(); $rowMin=$rMin?$rMin->fetch_assoc():null; $stMin->close();
  if (!$rowMin) respond_text("কোন ভ্যারিয়েন্ট পাওয়া যায়নি।", 400);
  $chosenSize = (string)$rowMin['size'];
}

/* Pricing */
$unit_price = fetch_variant_price($conn, $product_id, $chosenSize);
if ($unit_price === null) respond_text("নির্বাচিত ভ্যারিয়েন্টটি বর্তমানে পাওয়া যাচ্ছে না।", 400);

$subtotal  = $unit_price * $quantity;

/* Delivery */
$DELIVERY_INSIDE  = 80.0;
$DELIVERY_OUTSIDE = 150.0;
$delivery_fee = ($delivery === 'outside') ? $DELIVERY_OUTSIDE : $DELIVERY_INSIDE;

$total = $subtotal + $delivery_fee;
$shipping_method_label = ($delivery === 'outside') ? 'Outside Dhaka' : 'Inside Dhaka';

/* DB insert */
$product_summary = $chosenSize . " × " . $quantity;
$sql = "INSERT INTO orders
  (name, phone, product_name, address, shipping_method, delivery_fee, quantity, product_price, total_price, advanced_amount, due_amount, expected_delivery_date, notes)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
$st = $conn->prepare($sql);
if (!$st) { error_log("DB Prep Error: ".$conn->error); respond_text("সার্ভার ত্রুটি। পরে চেষ্টা করুন।", 500); }

$advanced_amount = 0.0;
$due_amount      = $total;
$expected_delivery_date = null; // set if you collect it on UI

$st->bind_param(
  "ssssssiddidds",
  $name,
  $phone,
  $product_summary,
  $address,
  $shipping_method_label,
  $delivery_fee,
  $quantity,
  $subtotal,
  $total,
  $advanced_amount,
  $due_amount,
  $expected_delivery_date,
  $notes
);
$ok = $st->execute();
if (!$ok) { error_log("DB Exec Error: ".$st->error); respond_text("অর্ডার জমা দিতে সমস্যা হয়েছে। পরে চেষ্টা করুন।", 500); }
$order_id = $st->insert_id;
$st->close();

/* Persist remote IP if column exists */
$hasRemoteIp = table_has_column($conn, 'orders', 'remoteip');
if ($hasRemoteIp) {
  $stIP = $conn->prepare("UPDATE orders SET remoteip = ? WHERE id = ?");
  if ($stIP) { $rip=$REMOTE_IP; $stIP->bind_param('si', $rip, $order_id); $stIP->execute(); $stIP->close(); }
}

/* SMS confirmation */
$api_key_sms = 'FfJESArbORz86T9f26hsJ1vtI6TQsRjH3608ucmv'; // move to config/env in production
$msisdn = format_msisdn_bd($phone);
$safeBrand = 'Buy Chinese Goods in BD';
$bnAmount  = number_format((float)$total, 0, '.', ',');
$sms_text  = "ধন্যবাদ {$name}! আপনার অর্ডার গ্রহণ করা হয়েছে.\n"
           . "{$product_summary}\nমোট: ৳{$bnAmount} (ডেলিভারি সহ)\n"
           . "ডেলিভারি: {$shipping_method_label}\n- {$safeBrand}";
$ch = curl_init();
curl_setopt_array($ch, [
  CURLOPT_URL => 'https://api.sms.net.bd/sendsms',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_CUSTOMREQUEST => 'POST',
  CURLOPT_POSTFIELDS => ['api_key'=>$api_key_sms,'msg'=>$sms_text,'to'=>$msisdn],
  CURLOPT_TIMEOUT => 12,
]);
$sms_response = curl_exec($ch);
if ($sms_response === false) { error_log("SMS CURL Error: ".curl_error($ch)); }
curl_close($ch);

/* Meta/Facebook CAPI */
$PIXEL_ID     = '1331612731086222';
$ACCESS_TOKEN = getenv('META_CAPI_TOKEN');
$remoteIp   = $REMOTE_IP;
$userAgent  = $_SERVER['HTTP_USER_AGENT'] ?? '';
$fbp        = $_COOKIE['_fbp'] ?? null;
$fbc        = $_COOKIE['_fbc'] ?? null;

$hash_phone = hash('sha256', strtolower(format_msisdn_bd($phone)));
$event_id   = 'order_' . $order_id . '_' . bin2hex(random_bytes(5));
$external_id= (string)$order_id;

$event_source_url = $_SERVER['HTTP_REFERER'] ?? ( (isset($_SERVER['HTTP_HOST']) ? ('https://'.$_SERVER['HTTP_HOST']) : '') );

$user_data = [
  "ph" => $hash_phone,
  "client_ip_address" => $remoteIp,
  "client_user_agent" => $userAgent,
  "external_id" => hash('sha256', $external_id),
];
if ($fbp) $user_data['fbp'] = $fbp;
if ($fbc) $user_data['fbc'] = $fbc;

$event_payload = [
  "data" => [[
    "event_name" => "Purchase",
    "event_time" => time(),
    "event_id"   => $event_id,
    "action_source" => "website",
    "event_source_url" => $event_source_url,
    "custom_data" => [
      "currency" => "BDT",
      "value"    => (float)$total,
      "contents" => [
        ["id"=>"lights","quantity"=>$quantity,"item_price"=>$unit_price],
      ],
      "content_type" => "product"
    ],
    "user_data" => $user_data
  ]],
  "access_token" => $ACCESS_TOKEN
];

if (!empty($PIXEL_ID) && !empty($ACCESS_TOKEN)) {
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, "https://graph.facebook.com/v18.0/{$PIXEL_ID}/events");
  curl_setopt($ch, CURLOPT_POST, 1);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event_payload));
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
  curl_setopt($ch, CURLOPT_TIMEOUT, 10);
  $cap_resp = curl_exec($ch);
  if (curl_errno($ch)) { error_log('Meta CAPI error: ' . curl_error($ch)); }
  else { error_log('Meta CAPI response: ' . $cap_resp); }
  curl_close($ch);
} else {
  error_log('Meta CAPI skipped: Missing PIXEL_ID or ACCESS_TOKEN.');
}

/* Final UI */
$title = "ধন্যবাদ! আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।";
$msg   = "আপনার অর্ডার খুব শীঘ্রই ডেলিভারি করা হবে।\nআমাদের প্রতিনিধি শিগগিরই আপনার সাথে যোগাযোগ করবে।";
respond_html($title, $msg, 200);
