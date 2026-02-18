<?php
require 'db.php';

/* ---------- Product (id=1) ---------- */
$pq = $conn->prepare("SELECT * FROM products WHERE id = 1 LIMIT 1");
$pq->execute();
$res = $pq->get_result();
if (!$res || $res->num_rows === 0) { die("No product found."); }
$product = $res->fetch_assoc();
$pq->close();

/* ---------- Variants (product_id=1) ---------- */
function eff_price($row){
  return ($row['sale_price']!==null && $row['sale_price']!=='') ? (float)$row['sale_price'] : (float)$row['price'];
}
$vq = $conn->prepare("SELECT image_url, price, sale_price, size, status, stock_quantity
                      FROM product_variants
                      WHERE product_id = 1 AND (status='Available' OR status IS NULL)");
$vq->execute();
$vres = $vq->get_result();
$variants = [];
$minPrice = null;
while ($r = $vres->fetch_assoc()) {
  $variants[] = $r;
  $p = eff_price($r);
  if ($p && ($minPrice === null || $p < $minPrice)) $minPrice = $p;
}
$vq->close();

session_start();
if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf_token = $_SESSION['csrf_token'];

/* ---------- Brand/static ---------- */
$brand_phone_tel     = "tel:+8801761252150";
$brand_name = "Chinese Goods BD";
$brand_phone_display = "01761252150";
$brand_whatsapp = "https://wa.me/8801761252150?text=" . urlencode("Hi! LED decorative lights details please.");

/* Images (WebP) */
$slider_images = [
  "ims/light.webp",
  "ims/light1.webp",
  "ims/light2.webp",
  "ims/led_rose.webp"
];

$desc_photos = [
  ["src"=>"ims/light.webp","alt"=>"LED string close-up"],
  ["src"=>"ims/light1.webp","alt"=>"Warm ambience"],
  ["src"=>"ims/light2.webp","alt"=>"Decor look"],
  ["src"=>"ims/led_rose.webp","alt"=>"Rose LED decor"]
];

$delivery_inside_fee = 80;
$delivery_outside_fee = 150;
?>
<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= htmlspecialchars($product['name']) ?> | <?= htmlspecialchars($brand_name) ?></title>

  <!-- Bangla font (fast + readable) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Preconnect for faster Pixel load -->
  <link rel="preconnect" href="https://connect.facebook.net" crossorigin>
  <link rel="dns-prefetch" href="https://connect.facebook.net">
  <link rel="preconnect" href="https://www.facebook.com" crossorigin>
  <link rel="dns-prefetch" href="https://www.facebook.com">

  <style>
    :root{
      --bg:#0b0d12;
      --surface:#11141b;
      --ink:#f3f0e7;
      --muted:#d7cbb5;

      --hairline:rgba(255,255,255,.12);

      /* warm brand */
      --brand:#ffb703;        /* yellow */
      --brand-ink:#241a00;
      --accent:#fb8500;       /* orange */
      --cta:#fca311;          /* CTA orange */
      --danger:#ff6b6b;

      --radius:16px; --radius-lg:22px;
      --shadow:0 14px 34px rgba(0,0,0,.42);
      --maxw:1120px;
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{
      margin:0; color:var(--ink);
      font-family:"Hind Siliguri",-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
      background:
      radial-gradient(900px 420px at 85% -10%, rgba(255,183,3,.18), transparent),
      radial-gradient(700px 360px at 12% 0%, rgba(251,133,0,.14), transparent),
      var(--bg);
      line-height:1.55;
    }
    a{color:inherit;text-decoration:none}
    button{font:inherit}
    .wrap{max-width:var(--maxw);margin:0 auto;padding:0 16px}
    .section{padding:42px 0}
    .i{width:18px;height:18px;display:inline-block;vertical-align:-3px;fill:currentColor}
    .muted{color:var(--muted)}
    .chip{
      display:inline-flex; align-items:center; gap:8px;
      padding:8px 12px; border-radius:999px;
      background:rgba(255,255,255,.06); border:1px solid var(--hairline);
      font-weight:700;
    }
    .divider{border:0;border-top:1px solid var(--hairline);margin:12px 0}

    /* Header */
    header{
      position:sticky; top:0; z-index:1000;
      backdrop-filter:blur(10px) saturate(1.1);
      background:color-mix(in srgb, var(--bg) 82%, transparent);
      border-bottom:1px solid var(--hairline);
    }
    .row{display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:64px}
    .brand{display:flex; align-items:center; gap:10px; font-weight:800; min-width:0}
    .brand .logo{width:32px; height:32px; border-radius:10px; background:linear-gradient(135deg,var(--brand),#9b7cff); flex:0 0 auto}
    .brand span{white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
    nav.desktop{display:flex; gap:10px; align-items:center}
    nav.desktop a{padding:10px 12px; border-radius:10px; font-weight:700}
    nav.desktop a:hover{background:var(--hairline)}
    .phone{display:inline-flex; align-items:center; gap:8px; padding:10px 12px; border-radius:999px;
      background:var(--surface); border:1px solid var(--hairline); font-weight:800}
    .cta{
      display:inline-flex; align-items:center; justify-content:center; gap:8px;
      padding:12px 16px; border-radius:999px;
      background:var(--brand); color:var(--brand-ink); font-weight:900;
      box-shadow:0 8px 18px rgba(124,92,255,.35)
    }

    .whats{
      display:inline-flex; align-items:center; gap:8px;
      padding:10px 12px; border-radius:999px;
      background:rgba(37, 211, 102, .14);
      border:1px solid rgba(37, 211, 102, .35);
      font-weight:900;
    }
    .whats:hover{filter:brightness(1.05)}

    .header-actions{display:none; gap:8px; align-items:center}
    .icon-btn{
      display:inline-flex; align-items:center; justify-content:center;
      width:40px; height:40px; border-radius:12px;
      background:var(--surface); border:1px solid var(--hairline);
      color:var(--ink); cursor:pointer;
    }
    .icon-btn:active{transform:translateY(1px)}
    .mobile-menu{
      position:fixed; inset:60px 0 auto 0;
      max-height:75vh; overflow:auto;
      background:var(--surface); border-top:1px solid var(--hairline);
      box-shadow:0 12px 24px rgba(0,0,0,.45);
      border-radius:0 0 16px 16px;
      transform:translateY(-16px); opacity:0; pointer-events:none;
      transition:opacity .2s ease, transform .2s ease;
      z-index:999;
    }
    .mobile-menu.open{transform:translateY(0); opacity:1; pointer-events:auto}
    .mobile-menu .menu-wrap{padding:12px 16px; display:grid; gap:10px}
    .mobile-menu a{
      display:flex; align-items:center; justify-content:space-between;
      padding:14px 12px; border:1px solid var(--hairline); border-radius:12px;
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
      font-weight:800;
    }
    @media (max-width: 820px){
      nav.desktop{display:none}
      .header-actions{display:flex}
      .wrap.header-wrap{padding:0 12px}
      .row{min-height:60px}
    }

    /* Hero */
    .hero{
      display:grid; gap:14px; margin-top:10px;
    }
    .hero h1{font-size:26px; line-height:1.15; margin:0}
    .hero p{margin:0}
    .hero-badges{display:flex; gap:10px; flex-wrap:wrap}

    /* Slider */
    .slider{position:relative; border:1px solid var(--hairline); border-radius:var(--radius-lg);
      overflow:hidden; box-shadow:var(--shadow)}
    .slides{position:relative; aspect-ratio:16/9; background:#0c1016}
    .slides img{position:absolute; inset:0; width:100%; height:100%; object-fit:cover; display:none}
    .slides img.active{display:block}
    .slider-nav{position:absolute; inset:auto 0 10px 0; display:flex; justify-content:center; gap:8px}
    .dot{width:8px; height:8px; border-radius:999px; background:rgba(255,255,255,.35); cursor:pointer}
    .dot.active{background:#fff}

    /* Cards */
    .card{background:var(--surface); border:1px solid var(--hairline); border-radius:var(--radius); box-shadow:var(--shadow)}
    .card .inner{padding:16px}
    .card h3{margin:0 0 6px}

    /* Gallery */
    .grid-pics{display:grid; grid-template-columns:repeat(2,1fr); gap:8px}
    .grid-pics img{width:100%; height:160px; object-fit:cover; border-radius:12px; border:1px solid var(--hairline)}
    @media (min-width: 700px){
      .grid-pics{grid-template-columns:repeat(3,1fr)}
      .grid-pics img{height:140px}
    }

    /* Checkout + Summary */
    .cards{display:grid; grid-template-columns:1fr 1fr; gap:16px}
    @media (max-width:980px){ .cards{grid-template-columns:1fr} }

    .field{display:grid; gap:6px; margin:12px 0}
    .field label{color:var(--muted); font-size:15px; font-weight:700}
    .field input,.field select,.field textarea{
      width:100%; background:#0b0e14; border:1px solid var(--hairline);
      border-radius:14px; padding:14px; color:var(--ink); font-size:16px
    }
    .field input:focus,.field select:focus,.field textarea:focus{
      outline:none; border-color:rgba(124,92,255,.65);
      box-shadow:0 0 0 4px rgba(124,92,255,.12);
    }
    .hint{font-size:13px;color:var(--muted);margin-top:2px}

    .two-col{display:grid; grid-template-columns:1fr 1fr; gap:12px}
    @media (max-width:520px){ .two-col{grid-template-columns:1fr} }

    .stepper{
      display:inline-flex; border:1px solid var(--hairline); border-radius:14px; overflow:hidden;
      background:#0b0e14
    }
    .stepper button{
      width:42px; height:44px; border:0; background:transparent; color:var(--ink);
      display:grid; place-items:center; cursor:pointer; font-size:20px; font-weight:900;
    }
    .stepper input{
      width:68px; height:44px; text-align:center; border:0; color:var(--ink);
      background:transparent; font-size:16px; font-weight:800;
    }

    .sum ul{list-style:none; margin:10px 0 0; padding:0; display:grid; gap:10px}
    .sum li{display:flex; gap:10px; align-items:flex-start}
    .sum-box{margin-top:10px; border:1px dashed rgba(36,208,122,.35); background:rgba(36,208,122,.08); padding:12px; border-radius:14px}
    .total{font-size:20px; font-weight:900}
    .cta-wide{
      display:inline-flex; align-items:center; justify-content:center; gap:10px;
      padding:14px 18px; width:100%; border-radius:999px;
      background:var(--cta); color:#052014; font-weight:900;
      border:0; cursor:pointer;
    }
    .cta-wide:active{transform:translateY(1px)}
    .error{color:var(--danger); font-weight:800; font-size:13px; display:none}

    /* Variant tiles (BEST UX) */
    .variant-grid{
      display:grid;
      grid-template-columns:repeat(2, 1fr);
      gap:10px;
    }
    @media (min-width:720px){
      .variant-grid{ grid-template-columns:repeat(3, 1fr); }
    }

    .v-tile{
      width:100%;
      text-align:left;
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
      border:1px solid var(--hairline);
      border-radius:16px;
      padding:10px;
      display:grid;
      grid-template-columns:64px 1fr;
      gap:10px;
      color:var(--ink);
      cursor:pointer;
      position:relative;
    }
    .v-tile:active{ transform:translateY(1px); }

    .v-thumb{
      width:64px;height:64px;border-radius:14px;overflow:hidden;
      border:1px solid var(--hairline);
      background:#0c1016;
      display:grid;place-items:center;
    }
    .v-thumb img{width:100%;height:100%;object-fit:cover;display:block}
    .v-thumb-fallback{font-size:12px;color:var(--muted)}

    .v-meta{display:grid;gap:4px;align-content:center}
    .v-title{font-weight:900;line-height:1.15}
    .v-price{font-weight:900;color:var(--brand)}
    .v-badge{
      justify-self:start;
      font-size:12px;
      font-weight:900;
      padding:4px 8px;
      border-radius:999px;
      border:1px solid var(--hairline);
      background:rgba(255,255,255,.06);
      color:var(--muted);
    }
    .v-badge.in{ border-color:rgba(36,208,122,.35); background:rgba(36,208,122,.10); color:#bff7da; }
    .v-badge.out{ border-color:rgba(255,107,107,.35); background:rgba(255,107,107,.10); color:#ffd1d1; }

    .v-check{
      position:absolute;
      right:10px; top:10px;
      width:24px; height:24px;
      border-radius:999px;
      display:grid; place-items:center;
      background:rgba(255,255,255,.10);
      border:1px solid var(--hairline);
      opacity:0;
      transform:scale(.9);
      transition:.15s ease;
      font-weight:900;
    }

    .v-tile.selected{
      border-color:rgba(255,183,3,.6);
      box-shadow:0 0 0 4px rgba(255,183,3,.12);
    }
    .v-tile.selected .v-check{opacity:1;transform:scale(1)}

    /* Trust */
    .trust-grid{display:grid; grid-template-columns:repeat(4,1fr); gap:12px}
    .trust-item{display:grid; place-items:center; text-align:center; padding:14px;
      border:1px solid var(--hairline); border-radius:14px;
      background:linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.02))}
    .trust-item svg{width:22px;height:22px;margin-bottom:6px;fill:currentColor}
    @media (max-width:720px){ .trust-grid{grid-template-columns:repeat(2,1fr)} }

    /* Mobile bottom sticky CTA */
    .sticky-cta{position:fixed; inset:auto 0 0 0; padding:10px; z-index:999; display:block;
      background:linear-gradient(180deg, rgba(11,13,18,0), rgba(11,13,18,.65) 30%, var(--bg))}
    .sticky-cta .inner{background:var(--surface); border:1px solid var(--hairline); border-radius:999px;
      display:flex; align-items:center; justify-content:space-between; padding:8px 10px; gap:10px; box-shadow:var(--shadow)}
    .sticky-cta .cta{background:var(--cta); color:#052014; padding:10px 14px; border-radius:999px; font-weight:900}
    @media (min-width:681px){ .sticky-cta{display:none} }

    @keyframes spin { from {transform:rotate(0)} to {transform:rotate(360deg)} }
  </style>
</head>

<body>
  <!-- Header -->
  <header>
    <div class="wrap row header-wrap">
      <div class="brand">
        <div class="logo" aria-hidden="true"></div>
        <span><?= htmlspecialchars($brand_name) ?></span>
      </div>

      <nav class="desktop" aria-label="Main">
        <a href="#slider">ছবি</a>
        <a href="#desc">ফিচার</a>
        <a href="#checkout">অর্ডার</a>
        <a class="phone" href="<?= $brand_phone_tel ?>">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.6 3.1 3.5 5 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.3 1.2.4 2.5.6 3.9.6.6 0 1 .4 1 1V21c0 .6-.4 1-1 1C10.6 22 2 13.4 2 3c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.4.2 2.7.6 3.9.1.4 0 .8-.3 1.1L6.6 10.8z"/></svg>
          <?= htmlspecialchars($brand_phone_display) ?>
        </a>
        <a class="cta" href="#checkout">অর্ডার করুন</a>
      </nav>

      <div class="header-actions">
        <a class="whats" href="<?= htmlspecialchars($brand_whatsapp) ?>" target="_blank" rel="noopener">
          <svg class="i" viewBox="0 0 32 32" aria-hidden="true">
            <path d="M19.11 17.29c-.27-.14-1.62-.8-1.87-.89-.25-.09-.43-.14-.61.14-.18.27-.7.89-.86 1.07-.16.18-.31.2-.58.07-.27-.14-1.12-.41-2.13-1.31-.79-.7-1.32-1.57-1.47-1.84-.16-.27-.02-.41.12-.54.12-.12.27-.31.41-.47.14-.16.18-.27.27-.45.09-.18.05-.34-.02-.47-.07-.14-.61-1.47-.84-2.01-.22-.54-.45-.47-.61-.48l-.52-.01c-.18 0-.47.07-.72.34-.25.27-.95.93-.95 2.27 0 1.34.98 2.64 1.12 2.82.14.18 1.93 2.95 4.67 4.13.65.28 1.15.45 1.54.58.65.21 1.25.18 1.72.11.52-.08 1.62-.66 1.85-1.3.23-.64.23-1.18.16-1.3-.07-.12-.25-.2-.52-.34zM16 3C8.83 3 3 8.65 3 15.6c0 2.44.72 4.82 2.09 6.85L4 29l6.77-1.99A13.2 13.2 0 0 0 16 28.2c7.17 0 13-5.65 13-12.6S23.17 3 16 3zm0 23c-2.05 0-4.06-.55-5.82-1.6l-.42-.25-4.02 1.18 1.18-3.88-.27-.39A10.8 10.8 0 0 1 5.2 15.6C5.2 9.86 10.03 5.2 16 5.2S26.8 9.86 26.8 15.6 21.97 26 16 26z"/>
          </svg>
          WhatsApp
        </a>

        <a class="icon-btn" href="<?= $brand_phone_tel ?>" aria-label="কল করুন">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8c1.6 3.1 3.5 5 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.3 1.2.4 2.5.6 3.9.6.6 0 1 .4 1 1V21c0 .6-.4 1-1 1C10.6 22 2 13.4 2 3c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.4.2 2.7.6 3.9.1.4 0 .8-.3 1.1L6.6 10.8z"/></svg>
        </a>

        <a class="icon-btn" href="#checkout" aria-label="অর্ডার">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h-2l-1 2v2h2l3.6 7.6-1.3 2.4c-.2.4-.3.8-.3 1.2 0 1.1.9 2 2 2h10v-2h-10l1.1-2h7.4c.8 0 1.5-.4 1.8-1.1l3.6-8.2c.1-.2.1-.4.1-.7 0-.8-.7-1.5-1.5-1.5h-16.1l-.8-2zm3 18c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm10 0c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg>
        </a>

        <button class="icon-btn" id="menuToggle" aria-label="মেনু" aria-expanded="false" aria-controls="mobileMenu">
          <svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/></svg>
        </button>
      </div>
    </div>

    <!-- Mobile menu -->
    <div class="mobile-menu" id="mobileMenu" role="dialog" aria-modal="false" aria-label="মোবাইল মেনু">
      <div class="menu-wrap wrap">
        <a href="#slider">ছবি <span>›</span></a>
        <a href="#desc">ফিচার <span>›</span></a>
        <a href="#checkout">অর্ডার <span>›</span></a>
        <a href="<?= $brand_phone_tel ?>">কল করুন <span>›</span></a>
      </div>
    </div>
  </header>

  <main>
    <!-- Slider + Compact Hero -->
    <section id="slider" class="wrap section">
      <div class="hero">
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        <p class="muted">ঘর/বিয়ে/জন্মদিন ডেকোরে পারফেক্ট ✨ • ক্যাশ অন ডেলিভারি</p>
        <div class="hero-badges">
          <span class="chip">শুরু: ৳<span id="basePriceRaw"><?= number_format((float)($minPrice ?? ($product['price'] ?? 0)),0) ?></span></span>
          <span class="chip">সারা দেশে ডেলিভারি</span>
          <span class="chip">হাতে পেয়ে পেমেন্ট</span>
        </div>
      </div>

      <div class="slider" style="margin-top:14px">
        <div class="slides" id="slides">
          <?php foreach($slider_images as $i=>$src): ?>
            <img
              src="<?= htmlspecialchars($src) ?>"
              alt="প্রোডাক্ট ছবি <?= $i+1 ?>"
              class="<?= $i===0?'active':''; ?>"
              width="1280" height="720"
              <?= $i===0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
              decoding="async"
            >
          <?php endforeach; ?>
        </div>
        <div class="slider-nav" id="dots"></div>
      </div>
    </section>

    <!-- Checkout + Summary -->
    <section id="checkout" class="wrap section">
      <div class="cards">
        <!-- Form -->
        <form class="card" id="orderForm" action="newprocessorder_light.php" method="post" novalidate>
          <div class="inner">
            <h3>অর্ডার</h3>
            <p class="muted" style="margin:0 0 10px">১ মিনিটে অর্ডার কনফার্ম করুন</p>

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <div class="two-col">
              <div class="field">
                <label for="name">নাম</label>
                <input id="name" name="name" placeholder="আপনার নাম" autocomplete="name" required>
                <div class="error" id="errName">নাম লিখুন</div>
              </div>

              <div class="field">
                <label for="phone">মোবাইল</label>
                <input id="phone" name="phone" inputmode="numeric" maxlength="11" placeholder="০১XXXXXXXXX" autocomplete="tel" required>
                <div class="hint">শুধু ১১ ডিজিট</div>
                <div class="error" id="errPhone">সঠিক নাম্বার দিন</div>
              </div>
            </div>

            <div class="field">
              <label for="address">ঠিকানা</label>
              <textarea id="address" name="address" rows="3" placeholder="বাড়ি/রোড/এলাকা/থানা/জেলা" autocomplete="street-address" required></textarea>
              <div class="error" id="errAddress">ঠিকানা লিখুন</div>
            </div>

            <div class="field">
              <label for="email">ইমেইল (ঐচ্ছিক)</label>
              <input id="email" name="email" type="email" placeholder="example@gmail.com" autocomplete="email">
              <div class="hint">অর্ডার আপডেট / ইনভয়েস পাঠাতে কাজে লাগতে পারে</div>
            </div>

            <div class="two-col">
              <div class="field">
                <label>ডিজাইন/সাইজ (ছবি দেখে)</label>

                <!-- Hidden input: backend will still receive as "notes" -->
                <input type="hidden" id="variantInput" name="notes" value="" required>

                <?php if (count($variants) === 0): ?>
                  <div class="muted" style="padding:12px;border:1px dashed var(--hairline);border-radius:14px;background:rgba(255,255,255,.04)">
                    দুঃখিত, এই মুহূর্তে কোনো ভ্যারিয়েন্ট Available নেই।
                  </div>
                <?php else: ?>
                  <div class="variant-grid" id="variantGrid" role="radiogroup" aria-label="ডিজাইন/সাইজ নির্বাচন করুন">
                    <?php foreach($variants as $idx=>$v): $vp = eff_price($v); ?>
                      <button
                        type="button"
                        class="v-tile"
                        role="radio"
                        aria-checked="false"
                        data-value="<?= htmlspecialchars($v['size']) ?>"
                        data-price="<?= (float)$vp ?>"
                        data-img="<?= htmlspecialchars($v['image_url'] ?? '') ?>"
                      >
                        <div class="v-thumb">
                          <?php if (!empty($v['image_url'])): ?>
                            <img src="<?= htmlspecialchars($v['image_url']) ?>" alt="<?= htmlspecialchars($v['size']) ?>" loading="lazy" decoding="async">
                          <?php else: ?>
                            <div class="v-thumb-fallback">No photo</div>
                          <?php endif; ?>
                        </div>

                        <div class="v-meta">
                          <div class="v-title"><?= htmlspecialchars($v['size']) ?></div>
                          <div class="v-price">৳<?= number_format((float)$vp,0) ?></div>

                          <?php
                            $sq = isset($v['stock_quantity']) ? (int)$v['stock_quantity'] : null;
                            $out = ($sq !== null && $sq <= 0);
                          ?>
                          <div class="v-badge <?= $out ? 'out' : 'in' ?>"><?= $out ? 'স্টক নাই' : 'Available' ?></div>
                        </div>

                        <div class="v-check">✓</div>
                      </button>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>

                <div class="error" id="errVariant">ডিজাইন/সাইজ সিলেক্ট করুন</div>
              </div>

              <div class="field">
                <label for="delivery">ডেলিভারি</label>
                <select id="delivery" name="delivery">
                  <option value="inside" data-fee="<?= $delivery_inside_fee ?>">ঢাকার মধ্যে — ৳<?= $delivery_inside_fee ?></option>
                  <option value="outside" data-fee="<?= $delivery_outside_fee ?>">ঢাকার বাইরে — ৳<?= $delivery_outside_fee ?></option>
                </select>
              </div>
            </div>

            <div class="two-col" style="align-items:end">
              <div class="field">
                <label>পরিমাণ</label>
                <div class="stepper">
                  <button type="button" id="qtyMinus" aria-label="একটি কমান">−</button>
                  <input type="text" id="qty" name="quantity" value="1" inputmode="numeric" aria-label="পরিমাণ">
                  <button type="button" id="qtyPlus" aria-label="একটি বাড়ান">+</button>
                </div>
                <div class="hint">সর্বোচ্চ ৫টি</div>
              </div>

              <button type="submit" class="cta-wide" id="submitBtn">
                অর্ডার কনফার্ম
              </button>
            </div>

            <p class="muted" style="margin:10px 0 0">
              ✓ হাতে পেয়ে পেমেন্ট • ✓ নিরাপদ অর্ডার
            </p>
          </div>
        </form>

        <!-- Summary -->
        <aside class="card sum" id="summaryCard">
          <div class="inner">
            <h3>সারাংশ</h3>
            <ul id="summaryList"></ul>
            <div class="sum-box">
              <div>ডেলিভারি: <strong id="sumDelivery">৳০</strong></div>
              <div class="total">মোট: <span id="grandTotal">৳০</span></div>
            </div>
            <p class="muted" style="margin-top:8px">সব ঠিক থাকলে “অর্ডার কনফার্ম” চাপুন।</p>
          </div>
        </aside>
      </div>
    </section>

    <!-- Features (short) + photos -->
    <section id="desc" class="wrap section">
      <article class="card">
        <div class="inner">
          <h3>ফিচার</h3>
          <div class="muted" style="display:grid;gap:6px;margin-bottom:10px">
            <div>✓ সুন্দর নরম আলো</div>
            <div>✓ সহজে লাগানো যায়</div>
            <div>✓ ঘর/উৎসব/বিয়ে ডেকোরে মানানসই</div>
          </div>

          <div class="grid-pics">
            <?php foreach($desc_photos as $p): ?>
              <img
                src="<?= htmlspecialchars($p['src']) ?>"
                alt="<?= htmlspecialchars($p['alt']) ?>"
                width="600" height="400"
                loading="lazy"
                decoding="async"
              >
            <?php endforeach; ?>
          </div>

          <div style="margin-top:12px;color:var(--muted)"><?= $product['description']; ?></div>
        </div>
      </article>
    </section>

    <!-- Trust -->
    <section class="wrap section">
      <div class="trust-grid">
        <div class="trust-item">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z"/></svg>
          <p>বিশ্বস্ত</p>
        </div>
        <div class="trust-item">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h13v10H3V7zm14 3h3l1 3v4h-4v-7z"/></svg>
          <p>ডেলিভারি</p>
        </div>
        <div class="trust-item">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1a7 7 0 017 7c0 3.9-3.1 7-7 7S5 11.9 5 8a7 7 0 017-7z"/></svg>
          <p>COD</p>
        </div>
        <div class="trust-item">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5V1L7 6l5 5V7c3.3 0 6 2.7 6 6a6 6 0 01-6 6v4l5-5-5-5v4a4 4 0 010-8z"/></svg>
          <p>রিটার্ন</p>
        </div>
      </div>
    </section>
  </main>

  <!-- Mobile sticky CTA -->
  <div class="sticky-cta" aria-hidden="true">
    <div class="wrap">
      <div class="inner">
        <div><strong id="stickyLabel">শুরু</strong> • <span id="miniPrice">৳<?= number_format((float)($minPrice ?? ($product['price'] ?? 0)),0) ?></span></div>
        <a class="cta" id="stickyBtn" href="#checkout">অর্ডার</a>
      </div>
    </div>
  </div>

  <script>
    const PRODUCT = {
      id: 1,
      name: <?= json_encode($product['name']) ?>,
      currency: 'BDT'
    };
    const PAGE_EVENT_ID = 'pg_' + Math.random().toString(16).slice(2) + '_' + Date.now();
  </script>

  <script>
    /******** Mobile menu ********/
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    let menuOpen = false;
    function setMenu(open){
      menuOpen = open;
      mobileMenu.classList.toggle('open', open);
      if (menuToggle){
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.innerHTML = open
          ? '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.3 5.7l-1.4-1.4L12 9.2 7.1 4.3 5.7 5.7 10.6 10.6 5.7 15.5l1.4 1.4 4.9-4.9 4.9 4.9 1.4-1.4-4.9-4.9 4.9-4.9z"/></svg>'
          : '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v2H3V6zm0 5h18v2H3v-2zm0 5h18v2H3v-2z"/></svg>';
      }
      mobileMenu.setAttribute('aria-modal', open ? 'true' : 'false');
    }
    if (menuToggle) menuToggle.addEventListener('click', ()=> setMenu(!menuOpen));
    if (mobileMenu) mobileMenu.querySelectorAll('a').forEach(a=> a.addEventListener('click', ()=> setMenu(false)));
    document.addEventListener('keydown', (e)=> { if(e.key === 'Escape' && menuOpen) setMenu(false); });

    /******** Bangla digits & currency ********/
    function bnDigits(input){
      const en = ['0','1','2','3','4','5','6','7','8','9'];
      const bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
      return String(input).split('').map(c => {
        const i = en.indexOf(c); return i !== -1 ? bn[i] : c;
      }).join('');
    }
    function bdt(n){ return '৳' + bnDigits(Number(n).toFixed(0)); }

    // Convert base hero start price digits
    const baseRaw = document.getElementById('basePriceRaw');
    if (baseRaw) baseRaw.textContent = bnDigits(baseRaw.textContent);

    /******** Slider ********/
    const slideEls = Array.from(document.querySelectorAll('#slides img'));
    const dotsWrap = document.getElementById('dots');
    let si = 0;
    function renderDots(){
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      slideEls.forEach((_, idx)=>{
        const d=document.createElement('div'); d.className='dot'+(idx===si?' active':'');
        d.addEventListener('click', ()=>{ si=idx; showSlide(); });
        dotsWrap.appendChild(d);
      });
    }
    function showSlide(){
      slideEls.forEach((img,idx)=> img.classList.toggle('active', idx===si));
      if (dotsWrap) Array.from(dotsWrap.children).forEach((d,idx)=> d.classList.toggle('active', idx===si));
    }
    function autoSlide(){
      if(!slideEls.length) return;
      si = (si+1)%slideEls.length; showSlide(); setTimeout(autoSlide, 3200);
    }

    /******** Form state & summary ********/
    // Variant tiles
    const variantGrid  = document.getElementById('variantGrid');
    const variantInput = document.getElementById('variantInput');
    let selectedVariantPrice = 0;

    const qtyInput  = document.getElementById('qty');
    const qtyMinus  = document.getElementById('qtyMinus');
    const qtyPlus   = document.getElementById('qtyPlus');
    const delivery  = document.getElementById('delivery');

    const summaryList= document.getElementById('summaryList');
    const sumDelivery= document.getElementById('sumDelivery');
    const grandTotal = document.getElementById('grandTotal');

    const stickyLabel = document.getElementById('stickyLabel');
    const miniPrice   = document.getElementById('miniPrice');
    const submitBtn   = document.getElementById('submitBtn');
    const stickyBtn   = document.getElementById('stickyBtn');

    const nameEl = document.getElementById('name');
    const phoneEl = document.getElementById('phone');
    const addrEl  = document.getElementById('address');

    const errName = document.getElementById('errName');
    const errPhone = document.getElementById('errPhone');
    const errAddress = document.getElementById('errAddress');
    const errVariant = document.getElementById('errVariant');

    function getSelectedVariant(){
      return (variantInput?.value || '').trim();
    }
    function priceFromVariant(){
      return Number(selectedVariantPrice || 0);
    }

    function deliveryFee(){
      const opt = delivery.options[delivery.selectedIndex];
      return Number(opt.getAttribute('data-fee') || 0);
    }

    function addLine(label, amount){
      const li = document.createElement('li');
      li.innerHTML = `<span style="opacity:.9">✓</span>
        <div style="display:flex;gap:8px;justify-content:space-between;width:100%">
          <span>${label}</span><strong>${bdt(amount)}</strong>
        </div>`;
      summaryList.appendChild(li);
    }

    function rebuildSummary(){
      summaryList.innerHTML = '';
      let subtotal = 0;

      const qty = Math.max(1, Math.min(5, parseInt(qtyInput.value||'1',10)));
      qtyInput.value = qty;

      const vlabel = getSelectedVariant();
      const vp = priceFromVariant();

      if (vlabel && vp > 0) {
        const line = vp * qty; subtotal += line;
        addLine(`${vlabel} × ${bnDigits(qty)}`, line);
        stickyLabel.textContent = 'মোট';
        miniPrice.textContent = bdt(subtotal + deliveryFee());
      } else {
        stickyLabel.textContent = 'শুরু';
        miniPrice.textContent = bdt(<?= (int)($minPrice ?? ($product['price'] ?? 0)) ?>);
      }

      const dfee = deliveryFee();
      sumDelivery.textContent = bdt(dfee);
      grandTotal.textContent  = bdt(subtotal + dfee);
    }

    // Variant tile selection
    function selectVariantTile(tile){
      if (!tile) return;

      // Prevent selecting out-of-stock tiles (optional)
      const badge = tile.querySelector('.v-badge');
      if (badge && badge.classList.contains('out')) return;

      variantGrid?.querySelectorAll('.v-tile').forEach(t=>{
        t.classList.remove('selected');
        t.setAttribute('aria-checked','false');
      });

      tile.classList.add('selected');
      tile.setAttribute('aria-checked','true');

      const val = (tile.getAttribute('data-value') || '').trim();
      const price = Number(tile.getAttribute('data-price') || 0);

      variantInput.value = val;
      selectedVariantPrice = price;

      errVariant.style.display = 'none';
      rebuildSummary();
    }

    if (variantGrid){
      variantGrid.addEventListener('click', (e)=>{
        const tile = e.target.closest('.v-tile');
        if (!tile) return;
        selectVariantTile(tile);
      });
    }

    // Qty stepper
    function setQty(n){
      const v = Math.max(1, Math.min(5, n));
      qtyInput.value = v;
      rebuildSummary();
    }
    if (qtyMinus) qtyMinus.addEventListener('click', ()=> setQty((parseInt(qtyInput.value||'1',10))-1));
    if (qtyPlus)  qtyPlus.addEventListener('click',  ()=> setQty((parseInt(qtyInput.value||'1',10))+1));
    if (qtyInput) qtyInput.addEventListener('input', rebuildSummary);

    if (delivery){
      delivery.addEventListener('change', rebuildSummary);
      delivery.addEventListener('input', rebuildSummary);
    }

    // Phone sanitize
    if (phoneEl){
      phoneEl.addEventListener('input', function(){
        this.value = this.value.replace(/[^0-9]/g,'').slice(0,11);
        errPhone.style.display = 'none';
      });
    }
    if (nameEl) nameEl.addEventListener('input', ()=> errName.style.display = 'none');
    if (addrEl) addrEl.addEventListener('input', ()=> errAddress.style.display = 'none');

    // Submit guard (show inline errors, less annoying)
    document.getElementById('orderForm').addEventListener('submit', (e)=>{
      let ok = true;

      if (!nameEl.value.trim()){ errName.style.display='block'; ok=false; }
      if (!phoneEl.value || phoneEl.value.length!==11){ errPhone.style.display='block'; ok=false; }
      if (!addrEl.value.trim()){ errAddress.style.display='block'; ok=false; }
      if (!(variantInput.value||'').trim()){ errVariant.style.display='block'; ok=false; }

      if (!ok){ e.preventDefault(); return; }

      // Disable + loading
      submitBtn.innerHTML = '<span style="display:inline-flex;gap:10px;align-items:center"><span style="width:18px;height:18px;border:2px solid rgba(0,0,0,.35);border-right-color:transparent;border-radius:999px;display:inline-block;animation:spin 1s linear infinite"></span> জমা হচ্ছে…</span>';
      submitBtn.setAttribute('disabled','disabled');

      if (stickyBtn) {
        stickyBtn.textContent = 'জমা হচ্ছে…';
        stickyBtn.style.pointerEvents = 'none';
        stickyBtn.style.opacity = '0.7';
      }
    });

    // Init
    document.addEventListener('DOMContentLoaded', ()=>{
      renderDots(); showSlide(); setTimeout(autoSlide, 3200);
      rebuildSummary();
      if (miniPrice) miniPrice.textContent = '৳' + bnDigits(miniPrice.textContent.replace(/[^\d]/g,''));
    });
  </script>

  <script>
    function sendToServer(eventName, payload, eventId){
      return fetch('/pixel2.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        keepalive:true,
        body: JSON.stringify({
          event_name: eventName,
          event_id: eventId,
          payload: payload
        })
      }).catch(()=>{});
    }

    function sendToBrowser(eventName, payload, eventId){
      try{
        if (window.fbq) fbq('track', eventName, payload, { eventID: eventId });
      }catch(_){}
    }

    function trackBoth(eventName, payload, eventId){
      sendToBrowser(eventName, payload, eventId);
      sendToServer(eventName, payload, eventId);
    }

    // InitiateCheckout (once)
    let checkoutTracked = false;
    function fireInitiateCheckout(){
      if (checkoutTracked) return;
      checkoutTracked = true;

      const qty = Math.max(1, Math.min(5, parseInt(document.getElementById('qty')?.value || '1',10)));
      const vPrice = Number(window.selectedVariantPrice || 0); // fallback (we also set local selectedVariantPrice)
      const dFee = (function(){
        const del = document.getElementById('delivery');
        if (!del) return 0;
        const opt = del.options[del.selectedIndex];
        return Number(opt?.getAttribute('data-fee') || 0);
      })();

      const value = (vPrice > 0 ? vPrice * qty : 0) + dFee;

      const payload = {
        content_type: 'product',
        content_ids: [String(PRODUCT.id)],
        contents: [{ id: String(PRODUCT.id), quantity: qty, item_price: vPrice || 0 }],
        num_items: qty,
        value: value || 0,
        currency: PRODUCT.currency
      };

      trackBoth('InitiateCheckout', payload, 'ic_' + PAGE_EVENT_ID);
    }

    // expose selectedVariantPrice to this script
    // (we keep it in window too so fireInitiateCheckout can read)
    window.selectedVariantPrice = 0;

    // sync on each selection (hook into DOM)
    document.addEventListener('click', function(e){
      const tile = e.target.closest('.v-tile');
      if (tile){
        const p = Number(tile.getAttribute('data-price') || 0);
        window.selectedVariantPrice = p;
      }
    });

    window.addEventListener('load', function () {
      setTimeout(function(){
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
          n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
          n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];
          t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];
          s.parentNode.insertBefore(t,s)}(window, document,'script','https://connect.facebook.net/en_US/fbevents.js');

        fbq('init','1331612731086222');

        // PageView
        trackBoth('PageView', {}, PAGE_EVENT_ID);

        // ViewContent
        const basePrice = Number(<?= (int)($minPrice ?? ($product['price'] ?? 0)) ?>);
        trackBoth('ViewContent', {
          content_name: PRODUCT.name,
          content_type: 'product',
          content_ids: [String(PRODUCT.id)],
          value: basePrice,
          currency: PRODUCT.currency
        }, 'vc_' + PAGE_EVENT_ID);

      }, 900);
    });

    // Track checkout when user scrolls to checkout
    const checkoutEl = document.getElementById('checkout');
    if (checkoutEl && 'IntersectionObserver' in window){
      const io = new IntersectionObserver((entries)=>{
        entries.forEach(en=>{
          if (en.isIntersecting) fireInitiateCheckout();
        });
      }, { threshold: 0.35 });
      io.observe(checkoutEl);
    }

    // Track on CTA clicks too (backup)
    document.addEventListener('click', function(e){
      const a = e.target.closest('.cta, .cta-wide');
      if (a) fireInitiateCheckout();
    });
  </script>

  <noscript>
    <img height="1" width="1" style="display:none"
         src="https://www.facebook.com/tr?id=1331612731086222&ev=PageView&noscript=1"/>
  </noscript>

</body>
</html>
