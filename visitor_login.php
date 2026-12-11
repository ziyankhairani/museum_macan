<?php
session_start();
include "service/database.php";

// Already logged in as a visitor -> go to My Bookings
if (isset($_SESSION["id_pengunjung"])) {
    header("Location: my_bookings.php");
    exit;
}

// One-time message from the sign up page
$pesan = $_SESSION["flash_pengunjung"] ?? "";
unset($_SESSION["flash_pengunjung"]);

$galat = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $sandi = $_POST["password"] ?? "";

    // Match the input with the visitor account stored in the database
    $stmt = mysqli_prepare($koneksi,
        "SELECT id_pengunjung, nama_lengkap, password_hash FROM pengunjung WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $user  = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if ($user && password_verify($sandi, $user["password_hash"])) {
        session_regenerate_id(true);   // prevent session fixation
        $_SESSION["id_pengunjung"]   = $user["id_pengunjung"];
        $_SESSION["nama_pengunjung"] = $user["nama_lengkap"];
        header("Location: my_bookings.php");
        exit;
    }
    $galat = "Incorrect email or password.";
}

$judul_halaman = "Visitor Login";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Visitor Login</h2>
    <p>Log in to book a visit and manage your bookings.</p>

    <?php if ($pesan): ?>
        <div class="pesan pesan-ok"><?php echo htmlspecialchars($pesan); ?></div>
    <?php endif; ?>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat"><?php echo htmlspecialchars($galat); ?></div>
    <?php endif; ?>

    <form method="POST" action="visitor_login.php" class="metadata-form">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="aksi-form">
            <button type="submit">Log In</button>
            <a href="visitor_signup.php">Create an account</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
