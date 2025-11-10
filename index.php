<?php
session_start();

// Cek apakah admin sudah login
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    // Jika sudah login, redirect ke dashboard
    header("Location: admin_dashboard.php");
    exit();
} else {
    // Jika belum login, redirect ke halaman login
    header("Location: login.php");
    exit();
}
?>