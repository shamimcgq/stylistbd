<?php
// about.php
require_once 'header.php'; // common header / navbar
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>About Us | The Eight Shop</title>

  <!-- SEO -->
  <meta name="description" content="The Eight Shop is a Bangladesh-based online shopping platform offering useful and lucrative products at the most reasonable price with reliable service.">
  <meta name="keywords" content="The Eight Shop, online shopping Bangladesh, affordable products BD, utility products Bangladesh">

  <style>
    :root{
      --text:#1f2937;
      --muted:#6b7280;
      --border:#e5e7eb;
      --accent:#16a34a;
      --card:#f9fafb;
      --radius:14px;
    }
    *{box-sizing:border-box}
    /*body{*/
    /*  margin:0;*/
    /*  background:var(--bg);*/
    /*  color:var(--text);*/
    /*  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;*/
    /*}*/
    .wrap{
      max-width:1000px;
      margin:0 auto;
      padding:28px 16px 56px;
    }
    h1{
      margin:0 0 12px;
      font-size:30px;
      line-height:1.2;
    }
    p{
      margin:0;
      color:var(--muted);
      line-height:1.7;
      font-size:16px;
    }
    .about-box{
      border:1px solid var(--border);
      border-radius:var(--radius);
      padding:24px 22px;
    }
    .grid{
      display:grid;
      grid-template-columns:repeat(3,1fr);
      gap:16px;
      margin-top:20px;
    }
    .card{
      border:1px solid var(--border);
      border-radius:var(--radius);
      padding:16px;
      background:var(--card);
    }
    .card strong{
      display:block;
      margin-bottom:6px;
      font-size:15px;
      color:var(--text);
    }
    .tagline{
      margin-top:18px;
      display:inline-block;
      padding:10px 16px;
      border-radius:999px;
      background:#ecfdf5;
      color:#065f46;
      font-weight:600;
      font-size:14px;
      border:1px solid #bbf7d0;
    }
    @media (max-width: 860px){
      h1{font-size:24px}
      .grid{grid-template-columns:1fr}
    }
  </style>
</head>
<body>

<main class="wrap">
  <section class="about-box">
    <h1>About The Eight Shop</h1>
    <p>
      <strong>The Eight Shop</strong> is a Bangladesh-based online shopping platform that offers useful,
      lucrative products at the most reasonable price. We focus on quality, value, and reliable service
      so customers can shop with confidence.
    </p>

    <div class="grid">
      <div class="card">
        <strong>Affordable Pricing</strong>
        <p>Fair and transparent prices without hidden costs.</p>
      </div>
      <div class="card">
        <strong>Useful Products</strong>
        <p>Handpicked items designed for everyday needs.</p>
      </div>
      <div class="card">
        <strong>Bangladesh Focused</strong>
        <p>Local delivery and customer support you can trust.</p>
      </div>
    </div>

    <span class="tagline">Shop smart. Shop with The Eight Shop.</span>
  </section>
</main>

<!-- FOOTER -->
<footer>
    <div class="footer-inner">
        <div>© <span id="yearSpan"></span> The Eight Shop. All rights reserved.</div>
        <div>Need help? <a href="https://wa.me/8801761252150" target="_blank" rel="noopener">WhatsApp us</a></div>
    </div>
</footer>

</body>
</html>
