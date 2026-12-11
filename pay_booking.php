<?php
require "service/visitor_auth.php";
include "service/database.php";
require_once "service/booking_helper.php";

$id_pengunjung = (int) $_SESSION["id_pengunjung"];
$hari_ini      = date("Y-m-d");

// 1. Booking id (URL on first load, hidden field on submit)
$id = filter_var($_GET["id"] ?? $_POST["id"] ?? "", FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header("Location: my_bookings.php");
    exit;
}

// 2. Load the booking: it must be the visitor's own, unpaid, within the deadline and still upcoming
$stmt = mysqli_prepare($koneksi,
    "SELECT k.kode_booking, k.tanggal_kunjungan, k.jumlah_orang, k.harga_per_orang, k.total_harga,
            k.batas_bayar, s.nama_sesi, s.jam_mulai, s.jam_selesai
     FROM kunjungan AS k
     JOIN sesi_kunjungan AS s ON k.id_sesi = s.id_sesi
     WHERE k.id_kunjungan = ? AND k.id_pengunjung = ? AND k.status_bayar = 'Unpaid'
       AND k.batas_bayar >= ? AND k.tanggal_kunjungan >= ?");
mysqli_stmt_bind_param($stmt, "iiss", $id, $id_pengunjung, $hari_ini, $hari_ini);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {                       // not found, not yours, already paid, expired, or in the past
    header("Location: my_bookings.php");
    exit;
}

$galat  = [];
$metode = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 3. Verify CSRF token
    if (!hash_equals($_SESSION["csrf_pengunjung"], $_POST["csrf"] ?? "")) {
        die("Invalid request.");
    }

    // 4. Validate the payment method against the allowed list
    $metode = $_POST["metode"] ?? "";
    if (!in_array($metode, METODE_BAYAR, true)) {
        $galat[] = "Please choose a payment method.";
    }

    // 5. Mark as paid (DEMO: no real payment is processed)
    if (!$galat) {
        $stmt = mysqli_prepare($koneksi,
            "UPDATE kunjungan
             SET status_bayar = 'Paid', metode_bayar = ?, dibayar_pada = NOW()
             WHERE id_kunjungan = ? AND id_pengunjung = ? AND status_bayar = 'Unpaid'
               AND batas_bayar >= ? AND tanggal_kunjungan >= ?");
        mysqli_stmt_bind_param($stmt, "siiss", $metode, $id, $id_pengunjung, $hari_ini, $hari_ini);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
            mysqli_stmt_close($stmt);
            $_SESSION["flash_pengunjung"] = "Payment received for booking " . $data["kode_booking"]
                . ". Your visit is confirmed. (Demo payment)";
            header("Location: my_bookings.php");
            exit;
        }
        error_log("UPDATE pembayaran failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        $galat[] = "The payment could not be processed. Please try again.";
    }
}

$judul_halaman = "Pay Booking";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Pay for Your Visit</h2>
    <p>Booking <strong><?php echo htmlspecialchars($data["kode_booking"]); ?></strong>:
       <?php echo htmlspecialchars(date("D, d M Y", strtotime($data["tanggal_kunjungan"]))); ?>,
       <?php echo htmlspecialchars(label_sesi($data)); ?>.</p>

    <div class="pesan pesan-info">
        <?php echo (int) $data["jumlah_orang"]; ?> visitor(s) x <?php echo rupiah((int) $data["harga_per_orang"]); ?>
        = <strong><?php echo rupiah((int) $data["total_harga"]); ?></strong><br>
        Pay before: <strong><?php echo htmlspecialchars(date("d M Y", strtotime($data["batas_bayar"]))); ?></strong>.
        This is a demonstration: no real payment is processed.
    </div>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="pay_booking.php?id=<?php echo (int) $id; ?>" class="metadata-form">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf_pengunjung"]); ?>">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

        <div class="form-group">
            <p>Payment Method</p>
            <?php foreach (METODE_BAYAR as $m): ?>
                <label>
                    <input type="radio" name="metode" value="<?php echo htmlspecialchars($m); ?>"
                           <?php echo $m === $metode ? "checked" : ""; ?> required><?php echo htmlspecialchars($m); ?>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="aksi-form">
            <button type="submit">Confirm Payment</button>
            <a href="my_bookings.php">Back</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
