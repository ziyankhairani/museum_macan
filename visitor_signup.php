<?php
session_start();
include "service/database.php";

// Already logged in as a visitor -> go to My Bookings
if (isset($_SESSION["id_pengunjung"])) {
    header("Location: my_bookings.php");
    exit;
}

$galat = [];
$input = ["nama" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Capture & sanitize input
    $input["nama"]  = trim(strip_tags($_POST["nama"] ?? ""));
    $input["email"] = strtolower(trim($_POST["email"] ?? ""));
    $sandi          = $_POST["password"] ?? "";
    $konfirmasi     = $_POST["password_confirm"] ?? "";

    // 2. Validate
    if (mb_strlen($input["nama"]) < 2 || mb_strlen($input["nama"]) > 100) {
        $galat[] = "Full name is required (2 to 100 characters).";
    }
    if (!filter_var($input["email"], FILTER_VALIDATE_EMAIL) || mb_strlen($input["email"]) > 120) {
        $galat[] = "Please enter a valid email address.";
    }
    if (strlen($sandi) < 8 || !preg_match('/[A-Za-z]/', $sandi) || !preg_match('/[0-9]/', $sandi)) {
        $galat[] = "Password must be at least 8 characters and contain letters and numbers.";
    }
    if ($sandi !== $konfirmasi) {
        $galat[] = "Password confirmation does not match.";
    }

    // 3. Save with a prepared statement (the password is stored as a bcrypt hash)
    if (!$galat) {
        $hash = password_hash($sandi, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO pengunjung (nama_lengkap, email, password_hash) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $input["nama"], $input["email"], $hash);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $_SESSION["flash_pengunjung"] = "Your account has been created. Please log in.";
            header("Location: visitor_login.php");
            exit;
        }

        if (mysqli_stmt_errno($stmt) === 1062) {
            $galat[] = "This email address is already registered.";
        } else {
            $galat[] = "Your account could not be created. Please try again.";
            error_log("INSERT pengunjung failed: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    }
}

$judul_halaman = "Visitor Sign Up";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Create Visitor Account</h2>
    <p>Sign up to book a visit to Museum MACAN and manage your bookings.</p>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="visitor_signup.php" class="metadata-form" autocomplete="off">
        <div class="form-group">
            <label for="nama">Full Name</label>
            <input type="text" id="nama" name="nama" maxlength="100"
                   value="<?php echo htmlspecialchars($input["nama"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="120"
                   value="<?php echo htmlspecialchars($input["email"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" required>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm Password</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
        </div>

        <div class="aksi-form">
            <button type="submit">Create Account</button>
            <a href="visitor_login.php">I already have an account</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
