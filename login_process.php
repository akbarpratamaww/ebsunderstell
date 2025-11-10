<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        header("Location: login.php?error=Username dan password harus diisi!");
        exit();
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Cek apakah admin ditemukan dan password cocok (plain text)
        if ($admin && $admin['password'] === $password) {
            // Login berhasil
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];
            
            header("Location: admin_dashboard.php");
            exit();
        } else {
            header("Location: login.php?error=Username atau password salah!");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: login.php?error=Terjadi kesalahan sistem: " . $e->getMessage());
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}
?>