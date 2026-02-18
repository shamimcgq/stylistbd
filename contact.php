<?php
// ============================
// contact.php
// ============================
require_once 'header.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact | The Eight Shop</title>
  <meta name="description" content="Contact The Eight Shop for product support, order help, and delivery information.">

  <!-- Contact page CSS (separate) -->
  <style>
    .wrap{max-width:1000px;margin:0 auto;padding:28px 16px 56px}
    .box{
      border:1px solid var(--border);
      border-radius:var(--radius);
      padding:22px;
      background:#fff;
    }
    h1{margin:0 0 10px;font-size:28px;line-height:1.2;color:var(--text)}
    .muted{color:var(--muted);line-height:1.7;margin:0 0 16px}
    .grid{display:grid;grid-template-columns:1.1fr .9fr;gap:16px}
    .card{
      border:1px solid var(--border);
      border-radius:var(--radius);
      padding:16px;
      background:var(--card);
    }
    .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px}
    .pill{
      display:inline-flex;align-items:center;gap:8px;
      padding:10px 12px;border-radius:999px;
      border:1px solid var(--border);
      background:#fff;
      color:var(--text);
      text-decoration:none;
      font-weight:800;
    }
    .pill:hover{background:#f9fafb}
    .pill span{font-size:18px}
    ul{margin:10px 0 0 18px;color:var(--muted);line-height:1.7}
    @media (max-width: 860px){
      .grid{grid-template-columns:1fr}
    }

    footer{border-top:1px solid var(--border);background:#fff}
    .footer-inner{
      max-width:1100px;margin:0 auto;
      padding:14px 16px;
      display:flex;gap:12px;flex-wrap:wrap;
      justify-content:space-between;
      color:var(--muted);
      font-size:14px;
    }
    footer a{color:var(--text);font-weight:700;text-decoration:none}
    footer a:hover{text-decoration:underline}
  </style>
</head>
<body>

<main class="wrap">
  <section class="box">
    <h1>Contact</h1>
    <p class="muted">Need help with an order, delivery, or product info? Reach us anytime.</p>

    <div class="grid">
      <div class="card">
        <b style="font-size:16px;color:var(--text)">Quick Contact</b>

        <div class="row">
          <a class="pill" href="tel:+8801711590717"><span>📞</span>Call: 01711590717</a>
          <a class="pill" href="https://wa.me/8801711590717" target="_blank" rel="noopener"><span>💬</span>WhatsApp</a>
          <a class="pill" href="mailto:support@theeightshop.com"><span>✉️</span>Email</a>
        </div>

        <ul>
          <li>Order support &amp; tracking</li>
          <li>Delivery information</li>
          <li>Product questions</li>
        </ul>
      </div>

      <div class="card">
        <b style="font-size:16px;color:var(--text)">Business Hours</b>
        <ul>
          <li>Everyday: 10:00 AM – 10:00 PM</li>
          <li>Response time: Usually within 30–60 minutes</li>
        </ul>

        <div class="row">
          <a class="pill" href="about.php"><span>ℹ️</span>About Us</a>
          <a class="pill" href="order-track.php"><span>📦</span>Track Order</a>
        </div>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="footer-inner">
    <div>© <span id="yearSpan"></span> The Eight Shop. All rights reserved.</div>
    <div>Need help? <a href="https://wa.me/8801711590717" target="_blank" rel="noopener">WhatsApp us</a></div>
  </div>
</footer>

<script>
  document.getElementById('yearSpan').textContent = new Date().getFullYear();
</script>
</body>
</html>
