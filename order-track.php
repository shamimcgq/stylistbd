<?php
// ============================
// order-track.php
// ============================
require_once 'header.php';

/*
  Expected table example:
  orders(id, phone, status, created_at, shipping_method, total_price, address, ...)

  This page will:
  - take order_id OR phone
  - show latest matching order
*/
require_once 'db.php';

$order = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $order_id = trim($_POST['order_id'] ?? '');
  $phone    = trim($_POST['phone'] ?? '');

  if ($order_id === '' && $phone === '') {
    $error = 'Please enter Order ID and Phone number.';
  } else {
    if ($order_id !== '') {
      $stmt = $conn->prepare("SELECT * FROM eightbd_orders WHERE order_code = ? LIMIT 1");
      $oid = (int)$order_id;
      $stmt->bind_param('i', $oid);
    } else {
      $stmt = $conn->prepare("SELECT * FROM eightbd_orders WHERE phone = ? ORDER BY id DESC LIMIT 1");
      $stmt->bind_param('s', $phone);
    }

    if ($stmt && $stmt->execute()) {
      $res = $stmt->get_result();
      $order = $res ? $res->fetch_assoc() : null;
      if (!$order) $error = 'No order found. Please check your Order ID / Phone.';
    } else {
      $error = 'Server error. Please try again later.';
    }
    if ($stmt) $stmt->close();
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Order Track | The Eight Shop</title>
  <meta name="description" content="Track your order status at The Eight Shop using your Order ID or Phone number.">

  <!-- Order Track page CSS (separate) -->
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
    form{display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end}
    label{font-weight:700;color:var(--text);font-size:14px}
    input{
      width:100%;
      padding:11px 12px;
      border:1px solid var(--border);
      border-radius:12px;
      outline:none;
      font-size:15px;
    }
    input:focus{border-color:#86efac; box-shadow:0 0 0 4px rgba(22,163,74,.12)}
    .btn{
      padding:11px 14px;
      border-radius:12px;
      border:1px solid #16a34a;
      background:#16a34a;
      color:#fff;
      font-weight:800;
      cursor:pointer;
      white-space:nowrap;
    }
    .btn:hover{filter:brightness(.98)}
    .alert{
      margin-top:14px;
      padding:12px 14px;
      border-radius:12px;
      border:1px solid var(--border);
      background:#f9fafb;
      color:var(--text);
    }
    .alert.error{
      border-color:#fecaca;
      background:#fff1f2;
      color:#991b1b;
      font-weight:700;
    }
    .status{
      display:inline-flex;align-items:center;gap:8px;
      padding:8px 12px;border-radius:999px;
      border:1px solid var(--border);
      background:#f9fafb;
      font-weight:800;
    }
    .dot{width:10px;height:10px;border-radius:50%;background:var(--accent)}
    .info-grid{
      display:grid;grid-template-columns:repeat(2,1fr);
      gap:12px;margin-top:12px;
    }
    .kv{
      border:1px solid var(--border);
      border-radius:12px;
      padding:12px;
      background:var(--card);
    }
    .kv b{display:block;margin-bottom:4px}
    @media (max-width: 860px){
      form{grid-template-columns:1fr;gap:10px}
      .btn{width:100%}
      .info-grid{grid-template-columns:1fr}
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
    <h1>Order Track</h1>
    <p class="muted">Enter your <b>Order ID</b> or <b>Phone</b> to see the latest status.</p>

    <form method="post" autocomplete="on">
      <div>
        <label for="order_id">Order ID</label>
        <input id="order_id" name="order_id" type="text" inputmode="numeric" placeholder="e.g. 1024" value="<?= htmlspecialchars($_POST['order_id'] ?? '', ENT_QUOTES) ?>">
      </div>
      <div>
        <label for="phone">Phone</label>
        <input id="phone" name="phone" type="text" inputmode="tel" placeholder="e.g. 017xxxxxxxx" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES) ?>">
      </div>
      <button class="btn" type="submit">Track</button>
    </form>

    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES) ?></div>
    <?php endif; ?>

    <?php if ($order): ?>
      <?php
        $status = $order['status'] ?? 'Processing';
        $created = $order['created_at'] ?? '';
        $total = $order['total_price'] ?? ($order['product_price'] ?? '');
        $ship  = $order['shipping_method'] ?? '';
        $addr  = $order['address'] ?? '';
        $prod  = $order['product_name'] ?? '';
      ?>
      <div class="alert">
        <div class="status"><span class="dot"></span> Status: <?= htmlspecialchars((string)$status, ENT_QUOTES) ?></div>

        <div class="info-grid">
          <div class="kv"><b>Order ID</b>#<?= htmlspecialchars((string)($order['id'] ?? ''), ENT_QUOTES) ?></div>
          <div class="kv"><b>Order Time</b><?= htmlspecialchars((string)$created, ENT_QUOTES) ?></div>
          <div class="kv"><b>Items</b><?= htmlspecialchars((string)$prod, ENT_QUOTES) ?></div>
          <div class="kv"><b>Total</b>৳<?= htmlspecialchars((string)$total, ENT_QUOTES) ?></div>
          <div class="kv"><b>Delivery</b><?= htmlspecialchars((string)$ship, ENT_QUOTES) ?></div>
          <div class="kv"><b>Address</b><?= htmlspecialchars((string)$addr, ENT_QUOTES) ?></div>
        </div>
      </div>
    <?php endif; ?>
  </section>
</main>

<footer>
  <div class="footer-inner">
    <div>© <span id="yearSpan"></span> The Eight Shop. All rights reserved.</div>
    <div>Need help? <a href="https://wa.me/8801761252150" target="_blank" rel="noopener">WhatsApp us</a></div>
  </div>
</footer>

<script>
  document.getElementById('yearSpan').textContent = new Date().getFullYear();
</script>
</body>
</html>
