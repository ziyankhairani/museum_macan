<?php
session_start();
include "service/database.php";

// Already logged in -> go straight to the catalog
if (isset($_SESSION["id_pengguna"])) {
    header("Location: katalog.php");
    exit;
}

$galat = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare($koneksi,
        "SELECT id_pengguna, password_hash, nama_lengkap FROM pengguna WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $user  = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user["password_hash"])) {
        session_regenerate_id(true);   // prevent session fixation
        $_SESSION["id_pengguna"]  = $user["id_pengguna"];
        $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
        header("Location: katalog.php");
        exit;
    }
    $galat = "Incorrect username or password.";
}
$judul_halaman = "Login";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Login</h2>
    <p>Sign in to manage the collection catalog.</p>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat"><?php echo htmlspecialchars($galat); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="metadata-form">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit">Sign In</button>
    </form>
</section>

<?php include "layout/footer.php"; ?>
