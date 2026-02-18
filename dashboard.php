<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f1f4f9;
    }

    .sidebar {
      width: 250px;
      height: 100vh;
      position: fixed;
      background-color: #1e293b;
      color: white;
      padding-top: 60px;
    }

    .sidebar a {
      padding: 15px 20px;
      display: block;
      color: #cbd5e1;
      text-decoration: none;
      transition: 0.3s;
    }

    .sidebar a:hover, .sidebar a.active {
      background-color: #334155;
      color: white;
    }

    .sidebar a i {
      margin-right: 10px;
    }

    .navbar {
      margin-left: 250px;
      background-color: white;
      box-shadow: 0 0 5px rgba(0,0,0,0.1);
    }

    .main-content {
      margin-left: 250px;
      padding: 30px;
    }

    @media (max-width: 768px) {
      .sidebar {
        position: relative;
        height: auto;
        width: 100%;
      }

      .navbar, .main-content {
        margin-left: 0;
      }
    }

    .card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    }

    .card-title {
      font-weight: 600;
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <h4 class="text-center mb-4">Admin Panel</h4>
    <a href="#dashboard" class="active"><i class="bi bi-speedometer2"></i>Dashboard</a>
    <a href="#users"><i class="bi bi-people"></i>Users</a>
    <a href="/ordercheck.php"><i class="bi bi-box-seam"></i>Orders</a>
    <a href="/products.php"><i class="bi bi-bag-check"></i>Products</a>
    <a href="#settings"><i class="bi bi-gear"></i>Settings</a>
    <a href="logout.php"><i class="bi bi-box-arrow-right"></i>Logout</a>
  </div>

  <!-- Top Navbar -->
  <nav class="navbar navbar-expand navbar-light sticky-top">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h4">Welcome, Admin</span>
      <div class="d-flex">
        <button class="btn btn-outline-secondary me-2"><i class="bi bi-bell"></i></button>
        <button class="btn btn-outline-secondary"><i class="bi bi-person-circle"></i></button>
      </div>
    </div>
  </nav>

  <!-- Main Content -->
  <div class="main-content">
    <div class="container-fluid">
      <div class="row g-4">
        <div class="col-md-4">
          <div class="card p-4">
            <h5 class="card-title"><i class="bi bi-people-fill text-primary me-2"></i>Users</h5>
            <p class="card-text">Manage users and permissions.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4">
            <h5 class="card-title"><i class="bi bi-box text-success me-2"></i>Orders</h5>
            <p class="card-text">Track order status and history.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card p-4">
            <h5 class="card-title"><i class="bi bi-bag-plus-fill text-danger me-2"></i>Products</h5>
            <p class="card-text">Add or update product listings.</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
