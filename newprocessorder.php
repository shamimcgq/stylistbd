<?php
// process_order.php (with Meta CAPI + 30-min rate limit)
declare(strict_types=1);
mb_internal_encoding('UTF-8');

require 'db.php'; // exposes $conn (mysqli)


/* ---------------- Helpers ---------------- */

function respond_html(
  string $title,
  string $message,
  int $http_code = 200,
  ?array $meta_purchase = null
): void {
  http_response_code($http_code);
  ?>
  <!doctype html>
  <html lang="bn">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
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
      h1{margin:10px 0 6px;font-size:26px}
      p{margin:8px 0 0;color:var(--muted);line-height:1.6}
      .ok{width:68px;height:68px;margin:6px auto 8px;border-radius:50%;display:grid;place-items:center;background:rgba(45,216,129,.15);
        border:1px solid rgba(45,216,129,.45)}
      .ok svg{width:34px;height:34px;fill:var(--ok)}
      .cta-row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:16px}
      a.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 16px;border-radius:999px;text-decoration:none;color:#0b0d12;background:#2dd881;font-weight:800}
      a.secondary{color:var(--ink);background:transparent;border:1px solid var(--hair)}
      .server-error{
          font-size:24px;
          font-weight:700;
          color:#ff5a5f;
          margin:12px 0;
        }
    </style>
  </head>
  <body>
    <main class="card" role="status" aria-live="polite">
      <div class="ok" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg></div>
      <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
      <p><?= nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) ?></p>
      <div class="cta-row">
        <a class="btn" href="./#">হোম পেজে ফিরুন</a>
        <a class="btn secondary" href="tel:+8801761252150">সহায়তার জন্য কল করুন</a>
      </div>
    </main>
    <?php if ($meta_purchase): ?>
<script>
  if (window.fbq) {
    fbq('track', 'Purchase', {
      value: <?= json_encode($meta_purchase['value']) ?>,
      currency: <?= json_encode($meta_purchase['currency']) ?>
    }, {
      eventID: <?= json_encode($meta_purchase['event_id']) ?>
    });
  }
</script>
<?php endif; ?>

  </body>
  </html>
  <?php
  exit;
}

function respond_text(string $msg, int $http_code = 200): void {
  http_response_code($http_code);
  echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
  exit;
}

function table_has_column(mysqli $conn, string $table, string $column): bool {
  $res = $conn->query("SHOW COLUMNS FROM `{$conn->real_escape_string($table)}` LIKE '{$conn->real_escape_string($column)}'");
  return $res && $res->num_rows > 0;
}

function slugify_local($text) {
  $text = preg_replace('~[^\pL\d]+~u', '-', $text);
  if (function_exists('iconv')) $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
  $text = preg_replace('~[^-\w]+~', '', $text);
  $text = trim($text, '-');
  $text = preg_replace('~-+~', '-', $text);
  return strtolower($text ?: 'n-a');
}
function eff_price_row(array $row): float {
  if (isset($row['sale_price']) && $row['sale_price'] !== null && $row['sale_price'] !== '') return (float)$row['sale_price'];
  return (float)$row['price'];
}
function fetch_variants(mysqli $conn, int $pid): array {
  $sql = "SELECT image_url, price, sale_price, size, status, stock_quantity
          FROM product_variants
          WHERE product_id = ? AND (status = 'Available' OR status IS NULL)";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { respond_text("Server error (prep).", 500); }
  $stmt->bind_param('i', $pid);
  $stmt->execute();
  $res = $stmt->get_result();
  $rows = [];
  while ($r = $res->fetch_assoc()) { $rows[] = $r; }
  $stmt->close();
  return $rows;
}
function build_catalog(array $rows): array {
  $chairs=[];$tables=[];$stools=[];
  foreach ($rows as $row) {
    $size = trim($row['size'] ?? '');
    $p = eff_price_row($row);
    if (stripos($size, 'Chair - ') === 0) {
      $color = trim(substr($size, strlen('Chair - ')));
      $chairs[] = ['label'=>$color,'value'=>slugify_local($color),'price'=>$p];
    } elseif (stripos($size, 'Stool - ') === 0) {
      $color = trim(substr($size, strlen('Stool - ')));
      $stools[] = ['label'=>$color,'value'=>slugify_local($color),'price'=>$p];
    } elseif (stripos($size, 'Table - ') === 0) {
      $rest = trim(substr($size, strlen('Table - ')));
      $parts = array_map('trim', explode('-', $rest));
      $color = $parts[0] ?? '';
      $dim   = $parts[1] ?? '';
      $ui = $color.' ('.$dim.')';
      $tables[] = ['label'=>$ui,'value'=>slugify_local($ui),'price'=>$p];
    }
  }
  $idxChairs=[]; foreach($chairs as $c){ $idxChairs[$c['value']]=$c; }
  $idxStools=[]; foreach($stools as $s){ $idxStools[$s['value']]=$s; }
  $idxTables=[]; foreach($tables as $t){ $idxTables[$t['value']]=$t; }
  return ['chairs'=>$chairs,'stools'=>$stools,'tables'=>$tables,'idxChairs'=>$idxChairs,'idxStools'=>$idxStools,'idxTables'=>$idxTables];
}

/** Normalize Bangladeshi MSISDN to 8801XXXXXXXXX */
function format_msisdn_bd(string $raw): string {
  $digits = preg_replace('/\D+/', '', $raw);
  if (strpos($digits, '00') === 0) $digits = substr($digits, 2);
  if (strpos($digits, '880') === 0) {
    if (isset($digits[3]) && $digits[3] === '0') $digits = '880' . substr($digits, 4);
    return $digits;
  }
  if (strpos($digits, '0') === 0) return '880' . substr($digits, 1);
  if (preg_match('/^1\d{9}$/', $digits)) return '880' . $digits;
  return $digits;
}
/** Get client IP (behind proxy aware) */
function client_ip(): string {
  $keys = ['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'];
  foreach ($keys as $k) {
    if (!empty($_SERVER[$k])) {
      $v = trim((string)$_SERVER[$k]);
      if ($k === 'HTTP_X_FORWARDED_FOR') {
        $parts = array_map('trim', explode(',', $v));
        return $parts[0] ?? $v;
      }
      return $v;
    }
  }
  return '';
}

function norm_str(string $s): string {
  $s = mb_strtolower(trim($s));
  // keep letters/digits/spaces only, collapse spaces
  $s = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $s);
  $s = preg_replace('/\s+/u', ' ', $s);
  return $s;
}
function sha256_or_null(?string $s): ?string {
  if ($s === null) return null;
  $s = trim($s);
  if ($s === '') return null;
  return hash('sha256', $s);
}


/* --------------- Start processing --------------- */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond_text("Invalid request method.", 405);

// CSRF (optional if you set token)
if (isset($_POST['csrf_token'])) {
  session_start();
  if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    respond_text("Security token mismatch.", 400);
  }
}

/* Inputs */
$name       = trim($_POST['name'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$address    = trim($_POST['address'] ?? '');
$delivery   = trim($_POST['delivery'] ?? 'inside');

$chairColor = trim($_POST['chairColor'] ?? '');
$chairQty   = (int)($_POST['chairQty'] ?? 0);

$tableSize  = trim($_POST['tableSize'] ?? '');
$tableQty   = (int)($_POST['tableQty'] ?? 0);

$stoolColor = trim($_POST['stoolColor'] ?? '');
$stoolQty   = (int)($_POST['stoolQty'] ?? 0);

$notes      = trim($_POST['notes'] ?? '');
$delivery_date = trim($_POST['delivery_date'] ?? '');

$email = trim($_POST['email'] ?? '');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $email = ''; // optional: ignore invalid email
}

/* Validate */
if ($name === '' || $address === '') respond_text("দয়া করে নাম ও সম্পূর্ণ ঠিকানা লিখুন।", 400);

// 🔁 CHANGED HERE — no more 11-digit requirement, only digits
if (!preg_match('/^[0-9]+$/', $phone)) {
  respond_text('<div class="server-error">মোবাইল নাম্বার শুধুমাত্র সংখ্যায় লিখুন।</div>', 400);
}

$chairQty = max(0, min(5, $chairQty));
$tableQty = max(0, min(5, $tableQty));
$stoolQty = max(0, min(5, $stoolQty));
if (($chairQty + $tableQty + $stoolQty) <= 0) respond_text("অন্তত একটি পণ্যের পরিমাণ দিন।", 400);

/* --------- 30-minute rate limit (phone + IP if available) --------- */
$REMOTE_IP = client_ip();
$hasCreatedAt = table_has_column($conn, 'orders', 'created_at'); // DATETIME default CURRENT_TIMESTAMP?
$hasRemoteIp  = table_has_column($conn, 'orders', 'remoteip');   // optional column

$thirtyAgo = (new DateTime('-30 minutes'))->format('Y-m-d H:i:s');

$shouldBlock = false;
if ($hasCreatedAt) {
  // Build conditional SQL
  if ($hasRemoteIp) {
    $sqlRL = "SELECT id FROM orders
              WHERE (phone = ? OR remoteip = ?)
                AND created_at >= ?
              LIMIT 1";
    $stmtRL = $conn->prepare($sqlRL);
    $stmtRL->bind_param('sss', $phone, $REMOTE_IP, $thirtyAgo);
  } else {
    $sqlRL = "SELECT id FROM orders
              WHERE phone = ?
                AND created_at >= ?
              LIMIT 1";
    $stmtRL = $conn->prepare($sqlRL);
    $stmtRL->bind_param('ss', $phone, $thirtyAgo);
  }
  if ($stmtRL && $stmtRL->execute()) {
    $resRL = $stmtRL->get_result();
    if ($resRL && $resRL->num_rows > 0) $shouldBlock = true;
  }
  if ($stmtRL) $stmtRL->close();
} else {
  // Fallback: session-based throttle (works even without created_at)
  if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
  $now = time();
  $_SESSION['order_rate'] = $_SESSION['order_rate'] ?? [];
  $key = 'ph_' . $phone;
  if (isset($_SESSION['order_rate'][$key]) && ($now - (int)$_SESSION['order_rate'][$key]) < 30*60) {
    $shouldBlock = true;
  } else {
    $_SESSION['order_rate'][$key] = $now;
  }
}

if ($shouldBlock) {
  respond_html(
    "ধন্যবাদ! আপনার পূর্বের অর্ডারটি আমরা পেয়েছি",
    "আপনি সম্প্রতি একটি অর্ডার সাবমিট করেছেন।\nএকই গ্রাহকের জন্য ৩০ মিনিটের মধ্যে আবার অর্ডার দেওয়া যাবে না।\nযদি জরুরি হয়, অনুগ্রহ করে কল করুন: 01761252150।"
  );
}

/* Delivery fee (server-trusted) */
$DELIVERY_INSIDE  = 80.0;
$DELIVERY_OUTSIDE = 150.0;
$delivery_fee = ($delivery === 'outside') ? $DELIVERY_OUTSIDE : $DELIVERY_INSIDE;

/* Catalog & pricing */
$pid = 9;
$rows = fetch_variants($conn, $pid);
$catalog = build_catalog($rows);

/* Resolve selections */
$chair_line_total = 0.0; $chair_label = '';
if ($chairQty > 0) {
  if (!isset($catalog['idxChairs'][$chairColor])) respond_text("অবৈধ চেয়ার রং নির্বাচিত হয়েছে।", 400);
  $cv = $catalog['idxChairs'][$chairColor];
  $chair_label = "চেয়ার ({$cv['label']})";
  $chair_line_total = $cv['price'] * $chairQty;
}
$table_line_total = 0.0; $table_label = '';
if ($tableQty > 0) {
  if (!isset($catalog['idxTables'][$tableSize])) respond_text("অবৈধ টেবিল সাইজ নির্বাচিত হয়েছে।", 400);
  $tv = $catalog['idxTables'][$tableSize];
  $table_label = "টেবিল ({$tv['label']})";
  $table_line_total = $tv['price'] * $tableQty;
}
$stool_line_total = 0.0; $stool_label = 'স্টুল';
if ($stoolQty > 0) {
  if (!empty($catalog['idxStools'])) {
    if (!isset($catalog['idxStools'][$stoolColor])) respond_text("অবৈধ স্টুল রং নির্বাচিত হয়েছে।", 400);
    $sv = $catalog['idxStools'][$stoolColor];
    $stool_label = "স্টুল ({$sv['label']})";
    $stool_line_total = $sv['price'] * $stoolQty;
  } else {
    respond_text("স্টুলের মূল্য কনফিগার করা নেই।", 400);
  }
}

/* Totals */
$subtotal  = $chair_line_total + $table_line_total + $stool_line_total;
$total_qty = $chairQty + $tableQty + $stoolQty;
$total     = $subtotal + $delivery_fee;
$shipping_method_label = ($delivery === 'outside') ? 'Outside Dhaka' : 'Inside Dhaka';

/* Summary text for DB */
$parts = [];
if ($chairQty > 0) $parts[] = $chair_label . " × " . $chairQty;
if ($tableQty > 0) $parts[] = $table_label . " × " . $tableQty;
if ($stoolQty > 0) $parts[] = $stool_label . " × " . $stoolQty;
$product_summary = implode(' | ', $parts);

/* Insert order */
$sql = "INSERT INTO orders
  (name, phone, product_name, address, shipping_method, delivery_fee, quantity, product_price, total_price, advanced_amount, due_amount, expected_delivery_date, notes, email)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
$stmt = $conn->prepare($sql);
if (!$stmt) { error_log("DB Prep Error: ".$conn->error); respond_text("সার্ভার ত্রুটি। পরে চেষ্টা করুন।", 500); }
$advanced_amount = 0.0;
$due_amount = $total;
$expected_delivery_date = ($delivery_date !== '') ? $delivery_date : null;

$stmt->bind_param(
  "ssssssiddiddss",
  $name,
  $phone,
  $product_summary,
  $address,
  $shipping_method_label,
  $delivery_fee,
  $total_qty,
  $subtotal,
  $total,
  $advanced_amount,
  $due_amount,
  $expected_delivery_date,
  $notes,
  $email
);
$ok = $stmt->execute();
if (!$ok) {
  error_log("DB Exec Error: ".$stmt->error);
  respond_text("অর্ডার জমা দিতে সমস্যা হয়েছে। পরে চেষ্টা করুন।", 500);
}
$order_id = $stmt->insert_id;
$stmt->close();

/* If your orders table has remoteip column, persist it for audit */
if ($hasRemoteIp) {
  $stmtIP = $conn->prepare("UPDATE orders SET remoteip = ? WHERE id = ?");
  if ($stmtIP) {
    $stmtIP->bind_param('si', $REMOTE_IP, $order_id);
    $stmtIP->execute();
    $stmtIP->close();
  }
}

/* ------------- SMS confirmation (sms.net.bd) ------------- */
$api_key_sms = 'FfJESArbORz86T9f26hsJ1vtI6TQsRjH3608ucmv'; // move to config/env in production
$msisdn = format_msisdn_bd($phone); // 8801XXXXXXXXX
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

/* ------------- Meta/Facebook CAPI Purchase event ------------- */
$PIXEL_ID     = '1331612731086222';
$ACCESS_TOKEN = 'EAAOQJBxSrXoBO5G7nZCEnmhs8EQjir0BD1aB6oxhXVoaBBphYgmZATXnVjJ9YZCTw7TQd396LuZBTK5uSewoBeqKhMfmi6KoxHdC9RQrhxbv3skwt6MdZA3uYETlyfWCnlCoPKEV1wsqTzjOjrPdDZAjVKiLs5SVMiTwnKP2ZCjtladrOrRQahwAnDFj02SRCElpwZDZD';

$remoteIp  = $REMOTE_IP;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$fbp = $_COOKIE['_fbp'] ?? null;
$fbc = $_COOKIE['_fbc'] ?? null;

// Build event_source_url reliably (referer may be blank)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? '';
$uri    = $_SERVER['REQUEST_URI'] ?? '';
$current_url = ($host !== '') ? ($scheme.'://'.$host.$uri) : '';
$event_source_url = $current_url ?: ($_SERVER['HTTP_REFERER'] ?? '');

// Normalize user fields
$msisdn = format_msisdn_bd($phone);                // 8801XXXXXXXXX
$ph_norm = norm_str($msisdn);                      // digits only is fine after formatter
$em_norm = ($email !== '') ? mb_strtolower(trim($email)) : '';

$name_norm = norm_str($name);
$fn_norm = '';
$ln_norm = '';
if ($name_norm !== '') {
  $parts = explode(' ', $name_norm);
  $fn_norm = $parts[0] ?? '';
  $ln_norm = $parts[count($parts)-1] ?? '';
}

// OPTIONAL: if you can parse city/state/zip from your form later, add them.
// For now we at least send country. (Bangladesh)
$country_norm = 'bd';

// Stable event_id for dedup (use same in browser pixel purchase later)
$event_id = 'order_' . $order_id;  // stable and reproducible

$user_data = [
  "client_ip_address" => $remoteIp,
  "client_user_agent" => $userAgent,
];

// add best match fields (hashed)
$ph_hash = sha256_or_null($ph_norm);
if ($ph_hash) $user_data["ph"] = [$ph_hash];

$em_hash = sha256_or_null($em_norm);
if ($em_hash) $user_data["em"] = [$em_hash];

$fn_hash = sha256_or_null($fn_norm);
if ($fn_hash) $user_data["fn"] = [$fn_hash];

$ln_hash = sha256_or_null($ln_norm);
if ($ln_hash) $user_data["ln"] = [$ln_hash];

$country_hash = sha256_or_null($country_norm);
if ($country_hash) $user_data["country"] = [$country_hash];

// external_id = your own user/order id (hash it)
$user_data["external_id"] = [hash('sha256', (string)$order_id)];

// fbp/fbc improve matching a lot
if ($fbp) $user_data["fbp"] = $fbp;
if ($fbc) $user_data["fbc"] = $fbc;

$event_payload = [
  "data" => [[
    "event_name" => "Purchase",
    "event_time" => time(),
    "event_id"   => $event_id,
    "action_source" => "website",
    "event_source_url" => $event_source_url,
    "user_data" => $user_data,
    "custom_data" => [
      "currency" => "BDT",
      "value"    => (float)$total,
      "content_type" => "product",
      "contents" => [
        ["id"=>"chair","quantity"=>$chairQty,"item_price"=>($chairQty>0 ? ($chair_line_total/$chairQty) : 0)],
        ["id"=>"table","quantity"=>$tableQty,"item_price"=>($tableQty>0 ? ($table_line_total/$tableQty) : 0)],
        ["id"=>"stool","quantity"=>$stoolQty,"item_price"=>($stoolQty>0 ? ($stool_line_total/$stoolQty) : 0)],
      ],
    ],
  ]],
];

if (!empty($PIXEL_ID) && !empty($ACCESS_TOKEN)) {
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, "https://graph.facebook.com/v18.0/{$PIXEL_ID}/events?access_token=" . urlencode($ACCESS_TOKEN));
  curl_setopt($ch, CURLOPT_POST, 1);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event_payload));
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
  curl_setopt($ch, CURLOPT_TIMEOUT, 10);

  $cap_resp = curl_exec($ch);
  if (curl_errno($ch)) {
    error_log('Meta CAPI error: ' . curl_error($ch));
  } else {
    error_log('Meta CAPI response: ' . $cap_resp);
  }
  curl_close($ch);
}

/* ------------- Final response (no Order ID shown) ------------- */
$title = "ধন্যবাদ! আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে।";
$msg   = "আপনার অর্ডার খুব শীঘ্রই ডেলিভারি করা হবে।\nআমাদের প্রতিনিধি শিগগিরই আপনার সাথে যোগাযোগ করবে।";
respond_html($title, $msg, 200, [
  'value'    => (float)$total,
  'currency' => 'BDT',
  'event_id' => 'order_' . $order_id
]);
