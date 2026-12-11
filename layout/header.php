<?php
// layout/header.php - reusable header component (Museum MACAN design)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$judul_halaman = $judul_halaman ?? "Museum MACAN";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($judul_halaman); ?> - Museum MACAN</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="katalog.css">
</head>

<body>
    <header>
        <div class="logo">
            <img src="logo museum macan.jpeg" alt="Museum MACAN logo">
            <h1>Museum MACAN</h1>
        </div>
        <nav>
            <a href="index.html">Home</a>
            <a href="collection.html">Photography Collection</a>
            <a href="exhibitions.html">Exhibitions</a>
            <a href="katalog.php">Database Catalog</a>
            <a href="book_visit.php">Book a Visit</a>
            <?php if (isset($_SESSION["id_pengunjung"])): ?>
                <a href="my_bookings.php">My Bookings</a>
                <a href="visitor_logout.php">Logout (<?php echo htmlspecialchars((string) strtok($_SESSION["nama_pengunjung"], " ")); ?>)</a>
            <?php endif; ?>
            <?php if (isset($_SESSION["id_pengguna"])): ?>
                <a href="tambah_koleksi.php">Add Collection</a>
                <a href="logout.php">Logout (<?php echo htmlspecialchars($_SESSION["nama_lengkap"]); ?>)</a>
            <?php elseif (!isset($_SESSION["id_pengunjung"])): ?>
                <a href="login.php">Staff Login</a>
            <?php endif; ?>
        </nav>

        <div class="search-box">
            <input type="text" id="search-input" placeholder="Search collection...">
            <button type="button" id="search-button">⌕</button>
        </div>
        <div class="header-info">
            <p>DIGITAL ARCHIVE</p>
            <p>MODERN & CONTEMPORARY ART</p>
            <p>2026</p>
        </div>
    </header>

    <main>
