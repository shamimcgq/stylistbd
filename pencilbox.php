<?php
session_start(); // MUST be top

if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

/***********************
 * DATA FROM DATABASE
 ***********************/
require 'db.php'; // must set $conn (mysqli)

function slugify($text) {
  $text = preg_replace('~[^\pL\d]+~u', '-', $text);
  if (function_exists('iconv')) {
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
  }
  $text = preg_replace('~[^-\w]+~', '', $text);
  $text = trim($text, '-');
  $text = preg_replace('~-+~', '-', $text);
  return strtolower($text ?: 'n-a');
}

function eff_price($row) {
  if (isset($row['sale_price']) && $row['sale_price'] !== null && $row['sale_price'] !== '') {
    return (float)$row['sale_price'];
  }
  return (float)$row['price'];
}

/**
 * Set this PID to your pencil box product in `product_variants`
 * Variants should follow patterns like:
 *  - 'Chair - Pink Kitty'
 *  - 'Chair - Blue Dino'
 *  etc.  (we're just reusing "chair" bucket for pencil box designs)
 */
$pid = 8;

$sql = "SELECT image_url, price, sale_price, size, status, stock_quantity
        FROM product_variants
        WHERE product_id = ? AND (status = 'Available' OR status IS NULL)";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $pid);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) { $rows[] = $r; }
$stmt->close();

/* Classify rows into chairs / tables / stools
   For pencil box we mainly use "Chair - ..." as designs.
   Formats:
   - 'Chair - Pink Kitty'
   - 'Chair - Blue Dino'
   - (Table / Stool optional if you ever add extra items)
*/
$chairs = []; $tables = []; $stools = [];
foreach ($rows as $row) {
  $size = trim($row['size'] ?? '');
  $p = eff_price($row);

  if (stripos($size, 'Chair - ') === 0) {
    $color = trim(substr($size, strlen('Chair - ')));
    $chairs[] = ['color'=>$color, 'price'=>$p, 'image_url'=>$row['image_url'] ?? null];
  } elseif (stripos($size, 'Stool - ') === 0) {
    $color = trim(substr($size, strlen('Stool - ')));
    $stools[] = ['color'=>$color, 'price'=>$p, 'image_url'=>$row['image_url'] ?? null];
  } elseif (stripos($size, 'Table - ') === 0) {
    $rest = trim(substr($size, strlen('Table - ')));
    $parts = array_map('trim', explode('-', $rest));
    $color = $parts[0] ?? '';
    $dim   = $parts[1] ?? '';
    $tables[] = ['color'=>$color, 'dim'=>$dim, 'price'=>$p, 'image_url'=>$row['image_url'] ?? null];
  }
}

/* Template variables */
$chair_base_price = !empty($chairs) ? min(array_map(fn($c)=>$c['price'], $chairs)) : 0;

$chair_colors = [];
foreach ($chairs as $c) {
  $chair_colors[] = [
    'value' => slugify($c['color']),
    'label' => $c['color'],
    'price' => $c['price']
  ];
}

$table_sizes = [];
foreach ($tables as $t) {
  $label = trim($t['color'] . ' (' . $t['dim'] . ')');
  $table_sizes[] = [
    'value' => slugify($label),
    'label' => $label,
    'price' => $t['price']
  ];
}

$stool_price = !empty($stools) ? min(array_map(fn($s)=>$s['price'], $stools)) : 0;
$stool_colors = array_map(function($s){
  return ['value'=>slugify($s['color']), 'label'=>$s['color'], 'price'=>$s['price']];
}, $stools);

/***********************
 * STATIC / BRAND DATA
 ***********************/
$brand_name = "Buy Chinese Goods in BD";
$brand_phone_display = "01761252150";
$brand_phone_tel = "tel:+8801761252150";

/* Single main photo – change to your pencil box image */
$slider_images = [
  "ims/pencilbox_main.jpeg", // TODO: replace with your actual image path
];

/* Delivery fees */
$delivery_inside_fee  = 80;
$delivery_outside_fee = 150;
?>
<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>কিউট ৩ডি পেনসিল বক্স (৩ পিস সেট) | <?php echo htmlspecialchars($brand_name); ?></title>

<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1331612731086222');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1331612731086222&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->

  <!-- Bangla Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

  <style>
    :root{
      --bg:#ffffff;
      --surface:#f9fafb;
      --surface-soft:#f3f4f6;
      --ink:#111827;
      --muted:#6b7280;
      --hairline:rgba(209,213,219,1);
      --brand:#16a34a;
      --brand-soft:rgba(22,163,74,.1);
      --accent:#2563eb;
      --radius:16px;
      --radius-lg:22px;
      --shadow:0 10px 30px rgba(15,23,42,.12);
      --maxw:1120px;
    }
    *{box-sizing:border-box}
    html,body{height:100%;scroll-behavior:smooth}
    body{
      margin:0;
      color:var(--ink);
      font-family:"Hind+Siliguri","Hind Siliguri",-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
      background:var(--bg);
      line-height:1.6;
      font-size:17px;
    }

    a{color:inherit;text-decoration:none}
    button{font:inherit}

    .wrap{max-width:var(--maxw);margin:0 auto;padding:0 16px}
    .section{padding:28px 0}

    /******** HEADER (white, no brand, phone + WhatsApp) ********/
    header{
      position:sticky;
      top:0;
      z-index:1000;
      backdrop-filter:blur(14px);
      background:rgba(255,255,255,.96);
      border-bottom:1px solid var(--hairline);
    }
    .row{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:12px;
      min-height:70px;
    }
    .header-wrap{padding:6px 0 8px}

    .brand{display:none}

    .top-contact{
      display:flex;
      flex-wrap:wrap;
      gap:10px;
      align-items:center;
    }
    .top-phone,
    .top-whatsapp{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:9px 14px;
      border-radius:999px;
      font-size:15px;
      font-weight:600;
      border:1px solid var(--hairline);
      background:#ffffff;
      box-shadow:0 6px 18px rgba(15,23,42,.08);
    }
    .top-phone i,
    .top-whatsapp i{font-size:18px}
    .top-phone{border-color:rgba(22,163,74,.5);color:#166534}
    .top-whatsapp{border-color:rgba(22,163,74,.5);color:#166534}

    nav.desktop{
      display:flex;
      gap:12px;
      align-items:center;
      font-size:15px;
      color:var(--muted);
    }
    nav.desktop a{
      padding:8px 10px;
      border-radius:999px;
      border:1px solid transparent;
    }
    nav.desktop a:hover{
      border-color:var(--hairline);
      background:#f3f4f6;
      color:var(--ink);
    }
    nav.desktop .nav-cta{
      padding:9px 14px;
      border-radius:999px;
      border:none;
      background:#16a34a;
      color:#ffffff;
      font-weight:700;
      box-shadow:0 8px 20px rgba(22,163,74,.35);
    }

    .header-actions{
      display:none;
      gap:8px;
      align-items:center;
    }
    .icon-btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      width:42px;
      height:42px;
      border-radius:14px;
      border:1px solid var(--hairline);
      background:#ffffff;
      color:#111827;
      cursor:pointer;
      box-shadow:0 6px 16px rgba(15,23,42,.08);
    }
    .icon-btn:active{transform:translateY(1px)}

    .mobile-menu{
      position:fixed;
      inset:74px 0 auto 0;
      max-height:75vh;
      overflow:auto;
      background:#ffffff;
      border-top:1px solid var(--hairline);
      box-shadow:0 18px 40px rgba(15,23,42,.15);
      border-radius:0 0 18px 18px;
      transform:translateY(-16px);
      opacity:0;
      pointer-events:none;
      transition:opacity .2s ease, transform .2s ease;
      z-index:999;
    }
    .mobile-menu.open{transform:translateY(0);opacity:1;pointer-events:auto}
    .mobile-menu .menu-wrap{
      padding:12px 16px;
      display:grid;
      gap:10px;
    }
    .mobile-menu a{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:12px 13px;
      border-radius:14px;
      border:1px solid var(--hairline);
      background:#f9fafb;
      font-weight:600;
      font-size:15px;
    }

    @media(max-width:900px){
      nav.desktop{display:none}
      .header-actions{display:flex}
      .wrap.header-wrap{padding:0 12px}
    }
    @media(max-width:520px){
      .top-contact{flex-direction:column; align-items:flex-start}
    }

    /******** PHOTO (single, responsive) ********/
    #slider.section{padding-top:20px}
    .slider{
      position:relative;
      border-radius:var(--radius-lg);
      border:1px solid var(--hairline);
      overflow:hidden;
      box-shadow:var(--shadow);
      background:#ffffff;
    }
    .slides{
      position:relative;
      width:100%;
      max-width:800px;
      margin:0 auto;
      background:#ffffff;
    }
    .slides img{
      display:block;
      width:100%;
      height:auto;
    }
    .slider-nav{display:none} /* no dots, single photo */

    .base-price{
      margin-top:14px;
      display:flex;
      justify-content:center;
    }
    .base-price .pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      border-radius:999px;
      padding:9px 14px;
      font-size:15px;
      border:1px solid rgba(22,163,74,.4);
      background:var(--brand-soft);
      color:#166534;
      font-weight:700;
    }
    .base-price i{font-size:18px}

    /******** ORDER SECTION ********/
    .cards{
      display:grid;
      grid-template-columns:1.1fr .9fr;
      gap:20px;
      align-items:flex-start;
    }
    @media(max-width:980px){
      .cards{grid-template-columns:1fr}
    }

    #orderForm.card{
      border-radius:var(--radius-lg);
      background:#ffffff;
      border:1px solid var(--hairline);
      box-shadow:var(--shadow);
    }
    #orderForm .inner{padding:18px 18px 16px}
    #orderForm h3{margin:0 0 4px;font-size:22px}
    #orderForm .muted{font-size:14px;color:var(--muted)}

    .field{
      display:grid;
      gap:6px;
      margin:10px 0;
    }
    .field label{
      font-size:14px;
      color:var(--muted);
    }
    .field input,
    .field select,
    .field textarea{
      width:100%;
      background:#ffffff;
      border-radius:14px;
      border:1px solid var(--hairline);
      padding:12px 14px;
      font-size:16px;
      color:var(--ink);
      outline:none;
      transition:border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .field input:focus,
    .field select:focus,
    .field textarea:focus{
      border-color:#16a34a;
      box-shadow:0 0 0 1px rgba(22,163,74,.25);
    }
    textarea{resize:vertical;min-height:64px}

    .form-group{
      padding:10px 12px;
      border-radius:14px;
      border:1px dashed var(--hairline);
      margin:12px 0;
      background:#f9fafb;
    }
    .form-group h4{
      margin:0 0 8px;
      font-size:17px;
    }

    .qty-row{
      display:flex;
      gap:10px;
      align-items:center;
    }
    .qty-row label{min-width:80px;font-size:14px;color:var(--muted)}
    .stepper{
      display:inline-flex;
      align-items:center;
      gap:6px;
      border-radius:14px;
      border:1px solid var(--hairline);
      padding:4px;
      background:#ffffff;
    }
    .stepper button{
      width:36px;
      height:36px;
      border-radius:12px;
      border:1px solid var(--hairline);
      background:#f9fafb;
      color:var(--ink);
      cursor:pointer;
      font-size:18px;
    }
    .stepper input{
      width:54px;
      border:0;
      text-align:center;
      background:transparent;
      color:var(--ink);
      font-size:18px;
    }
    .stepper button:disabled{opacity:.5;cursor:not-allowed}

    #submitBtn{
      margin-top:10px;
      width:100%;
      border-radius:999px;
      border:none;
      display:inline-flex;
      justify-content:center;
      align-items:center;
      gap:8px;
      padding:11px 16px;
      font-weight:700;
      font-size:16px;
      background:#16a34a;
      color:#ffffff;
      box-shadow:0 10px 24px rgba(22,163,74,.35);
      cursor:pointer;
    }
    #submitBtn i{font-size:18px}
    #submitBtn:disabled{opacity:.7;cursor:not-allowed}

    .summary.card{
      border-radius:var(--radius-lg);
      background:#ffffff;
      border:1px solid var(--hairline);
      box-shadow:var(--shadow);
    }
    .summary .inner{padding:18px 18px 16px}
    .summary h3{margin:0 0 8px;font-size:20px}
    .summary ul{
      list-style:none;
      margin:8px 0 0;
      padding:0;
      display:grid;
      gap:8px;
      font-size:15px;
    }
    .summary li{
      display:flex;
      gap:8px;
      align-items:flex-start;
    }
    .sum-box{
      margin-top:12px;
      padding:10px 12px;
      border-radius:14px;
      border:1px dashed rgba(22,163,74,.4);
      background:var(--brand-soft);
      font-size:15px;
    }
    .total{
      font-size:20px;
      font-weight:800;
      margin-top:4px;
    }

    /******** TRUST ********/
    .trust-grid{
      display:grid;
      grid-template-columns:repeat(4,1fr);
      gap:12px;
    }
    .trust-item{
      display:grid;
      place-items:center;
      text-align:center;
      padding:14px 10px;
      border-radius:14px;
      border:1px solid var(--hairline);
      background:#f9fafb;
      font-size:14px;
      color:var(--muted);
    }
    .trust-item i{
      font-size:20px;
      margin-bottom:4px;
      color:#0f172a;
    }
    @media(max-width:900px){
      .trust-grid{grid-template-columns:repeat(2,1fr)}
    }

    /******** STICKY CTA (MOBILE) ********/
    .sticky-cta{
      position:fixed;
      inset:auto 0 0 0;
      padding:10px 0;
      z-index:900;
      display:none;
      background:linear-gradient(180deg, rgba(255,255,255,0), rgba(255,255,255,.9) 40%, #ffffff);
    }
    .sticky-cta .inner{
      max-width:var(--maxw);
      margin:0 auto;
      padding:0 16px;
    }
    .sticky-cta-bar{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      padding:8px 12px;
      border-radius:999px;
      border:1px solid var(--hairline);
      background:#ffffff;
      box-shadow:0 10px 24px rgba(15,23,42,.12);
    }
    .sticky-left{
      font-size:14px;
      font-weight:600;
    }
    .sticky-left span:nth-child(2){font-size:16px;font-weight:700}

    #stickyBtn{
      border-radius:999px;
      padding:8px 14px;
      background:#16a34a;
      color:#ffffff;
      font-size:14px;
      font-weight:700;
      display:inline-flex;
      align-items:center;
      justify-content:center;
    }
    @media(max-width:680px){
      .sticky-cta{display:block}
    }

  </style>
</head>

<body>
  <header>
    <div class="wrap row header-wrap">
      <!-- Left: WhatsApp (phone is visible in footer / SMS etc.) -->
      <div class="top-contact">
        <a class="top-whatsapp" href="https://wa.me/8801761252150" target="_blank" rel="noopener">
          <i class="fa-brands fa-whatsapp"></i>
          <span>WhatsApp এ অর্ডার</span>
        </a>
      </div>

      <!-- Right: minimal nav -->
      <nav class="desktop" aria-label="Main">
        <a href="#slider">ছবি</a>
        <a href="#checkout">অর্ডার</a>
        <a class="nav-cta" href="#checkout">এখনই অর্ডার</a>
      </nav>

      <!-- Mobile actions -->
      <div class="header-actions">
        <a class="icon-btn" href="<?php echo $brand_phone_tel; ?>" aria-label="কল করুন">
          <i class="fa-solid fa-phone"></i>
        </a>
        <a class="icon-btn" href="https://wa.me/8801761252150" target="_blank" rel="noopener" aria-label="WhatsApp">
          <i class="fa-brands fa-whatsapp"></i>
        </a>
        <button class="icon-btn" id="menuToggle" aria-label="মেনু খোলুন" aria-expanded="false" aria-controls="mobileMenu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>

    <div class="mobile-menu" id="mobileMenu" role="dialog" aria-modal="false" aria-label="মোবাইল মেনু">
      <div class="menu-wrap wrap">
        <a href="#slider">ছবি <i class="fa-solid fa-chevron-right"></i></a>
        <a href="#checkout">অর্ডার <i class="fa-solid fa-chevron-right"></i></a>
        <a href="<?php echo $brand_phone_tel; ?>">কল করুন: <?php echo htmlspecialchars($brand_phone_display); ?> <i class="fa-solid fa-phone"></i></a>
      </div>
    </div>
  </header>

  <main>
    <!-- SINGLE PHOTO -->
    <section id="slider" class="wrap section">
      <div class="slider">
        <div class="slides" id="slides">
          <?php
          if (!empty($slider_images)):
            $src = $slider_images[0];
          ?>
            <img
              src="<?php echo htmlspecialchars($src); ?>"
              alt="৩ডি পেনসিল বক্স সেট"
              class="active"
              width="1280" height="720"
              fetchpriority="high"
              decoding="async"
            >
          <?php endif; ?>
        </div>
      </div>

      <div class="base-price">
        <div class="pill">
          <i class="fa-solid fa-tag"></i>
          <span>পেনসিল বক্স সেটের শুরু মূল্য:</span>
          <strong id="baseChairPrice">৳<?php echo number_format($chair_base_price,0); ?></strong>
        </div>
      </div>
    </section>

    <!-- ORDER SECTION -->
    <section id="checkout" class="wrap section">
      <div class="cards">
        <!-- FORM (business logic unchanged; only labels changed to pencil box wording) -->
        <form class="card" id="orderForm" action="newprocessorder.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

          <div class="inner">
            <h3>অর্ডার করুন – ৩ডি পেনসিল বক্স</h3>
            <p class="muted">তথ্য দিন, আমরা ফোন করে অর্ডার কনফার্ম করব। অগ্রিম টাকা লাগবে না।</p>

            <div class="field">
              <label for="name">নাম</label>
              <input id="name" name="name" placeholder="আপনার নাম" required autocomplete="name" autofocus>
            </div>

            <div class="field">
              <label for="phone">মোবাইল নাম্বার</label>
              <input
                id="phone"
                name="phone"
                inputmode="numeric"
                maxlength="16"
                pattern="^(013|014|015|016|017|018|019)[0-9]{8}$"
                placeholder="০১৭XXXXXXXX"
                required
                autocomplete="tel"
                title="নাম্বারটি 013–019 দিয়ে শুরু এবং ১১ সংখ্যার হতে হবে।"
              >
            </div>

            <div class="field">
              <label for="address">সম্পূর্ণ ঠিকানা</label>
              <textarea id="address" name="address" rows="3" placeholder="বাড়ি / এলাকা / থানা / জেলা" required autocomplete="street-address"></textarea>
            </div>

            <div class="field">
              <label for="delivery">ডেলিভারি</label>
              <select id="delivery" name="delivery">
                <option value="inside" data-fee="<?php echo $delivery_inside_fee; ?>">ঢাকার মধ্যে — ৳<?php echo $delivery_inside_fee; ?></option>
                <option value="outside" data-fee="<?php echo $delivery_outside_fee; ?>">ঢাকার বাইরে — ৳<?php echo $delivery_outside_fee; ?></option>
              </select>
            </div>

            <hr style="border-color:var(--hairline);border-width:0 0 1px;margin:16px 0">

            <div class="form-group">
              <h4>পেনসিল বক্স (ডিজাইন নির্বাচন)</h4>
              <div class="field">
                <label for="chairColor">ডিজাইন</label>
                <select id="chairColor" name="chairColor" <?php echo empty($chair_colors) ? 'disabled' : ''; ?>>
                  <?php if (empty($chair_colors)): ?>
                    <option value="">ডিজাইন স্টক নেই</option>
                  <?php else: ?>
                    <?php foreach($chair_colors as $opt): ?>
                      <option value="<?php echo htmlspecialchars($opt['value']); ?>" data-price="<?php echo (float)$opt['price']; ?>">
                        <?php echo htmlspecialchars($opt['label']); ?> — ৳<?php echo number_format($opt['price'],0); ?>
                      </option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>

              <div class="field qty-row">
                <label for="chairQty">সেট সংখ্যা</label>
                <div class="stepper" data-target="chairQty">
                  <button type="button" class="dec">−</button>
                  <input type="number" id="chairQty" name="chairQty" min="0" max="5" value="0" inputmode="numeric">
                  <button type="button" class="inc">+</button>
                </div>
              </div>
            </div>

            <div class="form-group">
              <h4>এক্সট্রা আইটেম (ঐচ্ছিক)</h4>
              <div class="field">
                <label for="tableSize">টাইপ</label>
                <select id="tableSize" name="tableSize" <?php echo empty($table_sizes) ? 'disabled' : ''; ?>>
                  <?php if (empty($table_sizes)): ?>
                    <option value="">এক্সট্রা আইটেম নেই</option>
                  <?php else: ?>
                    <?php foreach($table_sizes as $opt): ?>
                      <option value="<?php echo htmlspecialchars($opt['value']); ?>" data-price="<?php echo (float)$opt['price']; ?>">
                        <?php echo htmlspecialchars($opt['label']); ?> — ৳<?php echo number_format($opt['price'],0); ?>
                      </option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>

              <div class="field qty-row">
                <label for="tableQty">সংখ্যা</label>
                <div class="stepper" data-target="tableQty">
                  <button type="button" class="dec">−</button>
                  <input type="number" id="tableQty" name="tableQty" min="0" max="5" value="0" inputmode="numeric">
                  <button type="button" class="inc">+</button>
                </div>
              </div>
            </div>

            <div class="form-group">
              <h4>গিফট/অতিরিক্ত সেট (ঐচ্ছিক)</h4>

              <?php if (!empty($stool_colors)): ?>
                <div class="field">
                  <label for="stoolColor">ডিজাইন</label>
                  <select id="stoolColor" name="stoolColor">
                    <?php foreach($stool_colors as $opt): ?>
                      <option value="<?php echo htmlspecialchars($opt['value']); ?>" data-price="<?php echo (float)$opt['price']; ?>">
                        <?php echo htmlspecialchars($opt['label']); ?> — ৳<?php echo number_format($opt['price'],0); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php else: ?>
                <div class="field">
                  <label>গিফট সেট</label>
                  <input value="এক্সট্রা গিফট সেট নেই" disabled>
                </div>
              <?php endif; ?>

              <div class="field">
                <span class="muted">একক মূল্য: ৳<strong id="stoolUnit"><?php echo number_format($stool_price,0); ?></strong></span>
              </div>

              <div class="field qty-row">
                <label for="stoolQty">সংখ্যা</label>
                <div class="stepper" data-target="stoolQty">
                  <button type="button" class="dec">−</button>
                  <input type="number" id="stoolQty" name="stoolQty" min="0" max="5" value="0" inputmode="numeric">
                  <button type="button" class="inc">+</button>
                </div>
              </div>
            </div>

            <button type="submit" class="cta" id="submitBtn">
              <i class="fa-solid fa-lock"></i> অর্ডার কনফার্ম করুন
            </button>
            <p class="muted" style="margin-top:6px">
              আমরা কল করে অর্ডার কনফার্ম করব, কোনো অগ্রিম টাকা লাগবে না।
            </p>
          </div>
        </form>

        <!-- SUMMARY (logic unchanged, labels adapted) -->
        <aside class="card summary" id="summaryCard">
          <div class="inner">
            <h3>অর্ডার সারাংশ</h3>
            <ul id="summaryList"></ul>
            <div class="sum-box">
              <div>ডেলিভারি ফি: <strong id="sumDelivery">৳০</strong></div>
              <div class="total">মোট: <span id="grandTotal">৳০</span></div>
            </div>
            <p class="muted" style="margin-top:8px">সব ঠিক থাকলে উপরের বাটন থেকে অর্ডার কনফার্ম করুন।</p>
          </div>
        </aside>
      </div>
    </section>

    <!-- TRUST -->
    <section class="wrap section">
      <div class="trust-grid">
        <div class="trust-item">
          <i class="fa-solid fa-user-check"></i>
          <p>বিশ্বস্ত বিক্রেতা</p>
        </div>
        <div class="trust-item">
          <i class="fa-solid fa-truck"></i>
          <p>দেশব্যাপী ডেলিভারি</p>
        </div>
        <div class="trust-item">
          <i class="fa-solid fa-hand-holding-dollar"></i>
          <p>হাতে পেয়ে পেমেন্ট</p>
        </div>
        <div class="trust-item">
          <i class="fa-solid fa-rotate-left"></i>
          <p>সমস্যা হলে রিটার্ন সাপোর্ট</p>
        </div>
      </div>
    </section>
  </main>

  <!-- MOBILE STICKY CTA -->
  <div class="sticky-cta" aria-hidden="true">
    <div class="inner">
      <div class="sticky-cta-bar">
        <div class="sticky-left">
          <span id="stickyLabel">শুরু মূল্য:</span>
          <span id="stickyAmount">৳<?php echo number_format($chair_base_price,0); ?></span>
        </div>
        <a class="cta" href="#checkout" id="stickyBtn">অর্ডার</a>
      </div>
    </div>
  </div>

  <script>
    /**********************
     * Mobile menu
     **********************/
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    let menuOpen = false;

    function setMenu(open){
      menuOpen = open;
      if (mobileMenu) mobileMenu.classList.toggle('open', open);
      if (menuToggle) {
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.innerHTML = open ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
      }
      if (mobileMenu) mobileMenu.setAttribute('aria-modal', open ? 'true' : 'false');
    }

    if (menuToggle) menuToggle.addEventListener('click', ()=> setMenu(!menuOpen));
    if (mobileMenu) mobileMenu.querySelectorAll('a').forEach(a=> a.addEventListener('click', ()=> setMenu(false)));
    document.addEventListener('keydown', (e)=> { if(e.key === 'Escape' && menuOpen) setMenu(false); });

    /**********************
     * Bangla digits
     **********************/
    function bnDigits(input){
      const en = ['0','1','2','3','4','5','6','7','8','9'];
      const bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
      return String(input).split('').map(c => {
        const i = en.indexOf(c); return i !== -1 ? bn[i] : c;
      }).join('');
    }
    function bdt(n){ return '৳' + bnDigits(Number(n).toFixed(0)); }

    /**********************
     * Pricing / Summary
     **********************/
    const chairColor = document.getElementById('chairColor');
    const chairQty   = document.getElementById('chairQty');
    const tableSize  = document.getElementById('tableSize');
    const tableQty   = document.getElementById('tableQty');
    const stoolColor = document.getElementById('stoolColor');
    const stoolQty   = document.getElementById('stoolQty');
    const stoolUnitEl= document.getElementById('stoolUnit');
    const delivery   = document.getElementById('delivery');

    const summaryList= document.getElementById('summaryList');
    const sumDelivery= document.getElementById('sumDelivery');
    const grandTotal = document.getElementById('grandTotal');

    const stickyLabel = document.getElementById('stickyLabel');
    const stickyAmount= document.getElementById('stickyAmount');
    const stickyBtn   = document.getElementById('stickyBtn');

    function priceFromSelect(sel){
      if (!sel || !sel.options || sel.selectedIndex < 0) return 0;
      const opt = sel.options[sel.selectedIndex];
      return Number(opt?.getAttribute('data-price') || 0);
    }
    function deliveryFee(){
      if (!delivery) return 0;
      const opt = delivery.options[delivery.selectedIndex];
      return Number(opt.getAttribute('data-fee') || 0);
    }

    function clampQty(v){
      v = parseInt(v||0,10);
      if (isNaN(v)) v = 0;
      return Math.min(5, Math.max(0, v));
    }

    function addLine(label, amount){
      const li = document.createElement('li');
      li.innerHTML = `<i class="fa-regular fa-square-check" style="color:#16a34a;margin-top:3px"></i>
        <div style="display:flex;gap:8px;justify-content:space-between;width:100%">
          <span>${label}</span><strong>${bdt(amount)}</strong>
        </div>`;
      summaryList.appendChild(li);
    }

    function rebuildSummary(){
      if (!summaryList) return;
      summaryList.innerHTML = '';
      let subtotal = 0;

      const cq = clampQty(chairQty?.value);
      if (cq > 0 && chairColor && !chairColor.disabled) {
        const cp = priceFromSelect(chairColor);
        const clabel = chairColor.options[chairColor.selectedIndex].text.split('—')[0].trim();
        const line = cp * cq; subtotal += line;
        addLine(`পেনসিল বক্স (${clabel}) × ${bnDigits(cq)}`, line);
      }

      const tq = clampQty(tableQty?.value);
      if (tq > 0 && tableSize && !tableSize.disabled) {
        const tp = priceFromSelect(tableSize);
        const tlabel = tableSize.options[tableSize.selectedIndex].text.split('—')[0].trim();
        const line = tp * tq; subtotal += line;
        addLine(`এক্সট্রা আইটেম (${tlabel}) × ${bnDigits(tq)}`, line);
      }

      const sq = clampQty(stoolQty?.value);
      if (sq > 0 && stoolUnitEl) {
        const sp = stoolColor ? priceFromSelect(stoolColor) : Number(stoolUnitEl.textContent.replace(/[^\d.]/g,'') || 0);
        const slabel = stoolColor ? stoolColor.options[stoolColor.selectedIndex].text.split('—')[0].trim() : 'গিফট সেট';
        const line = sp * sq; subtotal += line;
        addLine(`${slabel} × ${bnDigits(sq)}`, line);
      }

      const dfee = deliveryFee();
      if (sumDelivery) sumDelivery.textContent = bdt(dfee);

      const total = subtotal + dfee;
      if (grandTotal) grandTotal.textContent = bdt(total);

      const anyQty = (cq + tq + sq) > 0;
      if (stickyLabel && stickyAmount && stickyBtn) {
        if (anyQty) {
          stickyLabel.textContent = 'মোট মূল্য:';
          stickyAmount.textContent = bdt(total);
          stickyBtn.textContent = 'কনফার্ম';
          stickyBtn.setAttribute('role','button');
        } else {
          stickyLabel.textContent = 'শুরু মূল্য:';
          const base = document.getElementById('baseChairPrice')?.textContent.replace(/[^\d]/g,'') || '0';
          stickyAmount.textContent = '৳' + bnDigits(base);
          stickyBtn.textContent = 'অর্ডার';
          stickyBtn.setAttribute('href', '#checkout');
        }
      }
    }

    /**********************
     * Steppers
     **********************/
    function syncStepper(stepper){
      const input = stepper.querySelector('input');
      const dec = stepper.querySelector('.dec');
      const inc = stepper.querySelector('.inc');
      const v = clampQty(input.value);
      input.value = v;
      dec.disabled = v <= 0;
      inc.disabled = v >= 5;
    }

    function initStepper(stepper){
      const input = stepper.querySelector('input');
      const dec = stepper.querySelector('.dec');
      const inc = stepper.querySelector('.inc');
      if (!input || !dec || !inc) return;

      syncStepper(stepper);

      dec.addEventListener('click', ()=>{
        input.value = clampQty(parseInt(input.value||0,10) - 1);
        syncStepper(stepper); rebuildSummary();
      });
      inc.addEventListener('click', ()=>{
        input.value = clampQty(parseInt(input.value||0,10) + 1);
        syncStepper(stepper); rebuildSummary();
      });
      input.addEventListener('input', ()=>{
        input.value = input.value.replace(/[^0-9]/g,'').slice(0,1);
        syncStepper(stepper); rebuildSummary();
      });
      input.addEventListener('blur', ()=>{
        input.value = clampQty(input.value);
        syncStepper(stepper); rebuildSummary();
      });
    }

    /**********************
     * Form validation
     **********************/
    const orderForm = document.getElementById('orderForm');
    const phoneInput = document.getElementById('phone');
    const submitBtn = document.getElementById('submitBtn');

    if (phoneInput) {
      phoneInput.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0,16);
      });
    }

    if (orderForm) {
      orderForm.addEventListener('submit', (e)=>{
        const cq = clampQty(chairQty?.value);
        const tq = clampQty(tableQty?.value);
        const sq = clampQty(stoolQty?.value);
        const anyQty = cq + tq + sq;

        if (anyQty <= 0){
          e.preventDefault();
          alert('দয়া করে অন্তত একটি পেনসিল বক্স/আইটেমের পরিমাণ দিন।');
          return;
        }

        if (!phoneInput?.value || phoneInput.value.length < 11){
          e.preventDefault();
          alert('সঠিক ১১ সংখ্যার মোবাইল নাম্বার দিন।');
          phoneInput?.focus();
          return;
        }

        const addr = document.getElementById('address');
        if (!addr?.value.trim()){
          e.preventDefault();
          alert('সম্পূর্ণ ঠিকানা লিখুন।');
          addr?.focus();
          return;
        }

        if (submitBtn) {
          submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> জমা হচ্ছে…';
          submitBtn.setAttribute('disabled','disabled');
        }
      });
    }

    if (stickyBtn) {
      stickyBtn.addEventListener('click', (ev)=>{
        const cq = clampQty(chairQty?.value);
        const tq = clampQty(tableQty?.value);
        const sq = clampQty(stoolQty?.value);
        const anyQty = cq + tq + sq;

        if (anyQty > 0) {
          ev.preventDefault();
          orderForm?.requestSubmit();
        }
      });
    }

    /**********************
     * Init
     **********************/
    document.addEventListener('DOMContentLoaded', ()=>{
      const base = document.getElementById('baseChairPrice');
      if (base) base.textContent = '৳' + bnDigits(base.textContent.replace(/[^\d]/g,''));

      document.querySelectorAll('.stepper').forEach(initStepper);

      if (stoolColor && stoolUnitEl) {
        const setStoolUnit = ()=> {
          const p = priceFromSelect(stoolColor);
          stoolUnitEl.textContent = String(Math.round(p));
        };
        setStoolUnit();
        stoolColor.addEventListener('change', ()=>{ setStoolUnit(); rebuildSummary(); });
      }

      [chairColor, tableSize, delivery, stoolColor].forEach(el=>{
        if (el) {
          el.addEventListener('change', rebuildSummary);
          el.addEventListener('input', rebuildSummary);
        }
      });

      rebuildSummary();
    });
  </script>
</body>
</html>
