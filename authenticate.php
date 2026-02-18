<?php
session_start();

// Define valid credentials (replace with database validation if needed)
$valid_user = "Shamim";
$valid_pass = "DearJohn@2024";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];
    $redirect = isset($_POST["redirect"]) ? $_POST["redirect"] : "protected_page.php";

    if ($username === $valid_user && $password === $valid_pass) {
        $_SESSION["logged_in"] = true;

        // Redirect to the originally requested page
        header("Location: " . htmlspecialchars($redirect));
        exit;
    } else {
        // Redirect back to login page with error message
        header("Location: login.php?error=1&redirect=" . urlencode($redirect));
        exit;
    }
}

// If accessed directly, deny access
http_response_code(403);
echo "Access to this resource on the server is denied!";
exit;
