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

// 2. Load the booking: it must belong to this visitor, be upcoming, and not be expired
$stmt = mysqli_prepare($koneksi,
    "SELECT kode_booking, tanggal_kunjungan, id_sesi, jumlah_orang, catatan, status_bayar
     FROM kunjungan
     WHERE id_kunjungan = ? AND id_pengunjung = ? AND tanggal_kunjungan >= ?
       AND (status_bayar = 'Paid' OR batas_bayar >= ?)");
mysqli_stmt_bind_param($stmt, "iiss", $id, $id_pengunjung, $hari_ini, $hari_ini);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {                       // not found, not yours, in the past, or expired
    header("Location: my_bookings.php");
    exit;
}

// A paid booking can only be rescheduled: the number of visitors is locked (the price is already paid)
$terkunci    = $data["status_bayar"] === "Paid";
$daftar_sesi = ambil_sesi($koneksi);
$galat       = [];
$input       = [
    "tanggal" => (string) $data["tanggal_kunjungan"],
    "id_sesi" => (string) $data["id_sesi"],
    "jumlah"  => (string) $data["jumlah_orang"],
    "catatan" => (string) $data["catatan"],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 3. Verify CSRF token
    if (!hash_equals($_SESSION["csrf_pengunjung"], $_POST["csrf"] ?? "")) {
        die("Invalid request.");
    }

    // 4. Keep what the visitor typed, then validate
    $post = $_POST;
    if ($terkunci) {
        $post["jumlah_orang"] = $data["jumlah_orang"];   // ignore any tampered value
    }
    $input["tanggal"] = trim($post["tanggal_kunjungan"] ?? "");
    $input["id_sesi"] = $post["id_sesi"] ?? "";
    $input["jumlah"]  = $post["jumlah_orang"] ?? "";
    $input["catatan"] = trim(strip_tags($post["catatan"] ?? ""));

    [$galat, $bersih] = validasi_booking($post, $daftar_sesi);

    // 5. Update with a prepared statement
    if (!$galat) {
        $catatan_db = $bersih["catatan"] === "" ? null : $bersih["catatan"];

        if ($terkunci) {
            $stmt = mysqli_prepare($koneksi,
                "UPDATE kunjungan
                 SET id_sesi = ?, tanggal_kunjungan = ?, catatan = ?
                 WHERE id_kunjungan = ? AND id_pengunjung = ? AND status_bayar = 'Paid' AND tanggal_kunjungan >= ?");
            mysqli_stmt_bind_param($stmt, "issiis",
                $bersih["id_sesi"], $bersih["tanggal"], $catatan_db, $id, $id_pengunjung, $hari_ini);
        } else {
            // Unpaid: the total and the payment deadline are recalculated
            $harga       = HARGA_TIKET;
            $total       = $harga * $bersih["jumlah"];
            $batas_bayar = hitung_batas_bayar($bersih["tanggal"]);
            $stmt = mysqli_prepare($koneksi,
                "UPDATE kunjungan
                 SET id_sesi = ?, tanggal_kunjungan = ?, jumlah_orang = ?, catatan = ?,
                     harga_per_orang = ?, total_harga = ?, batas_bayar = ?
                 WHERE id_kunjungan = ? AND id_pengunjung = ? AND status_bayar = 'Unpaid'
                   AND tanggal_kunjungan >= ? AND batas_bayar >= ?");
            mysqli_stmt_bind_param($stmt, "isisiisiiss",
                $bersih["id_sesi"], $bersih["tanggal"], $bersih["jumlah"], $catatan_db,
                $harga, $total, $batas_bayar, $id, $id_pengunjung, $hari_ini, $hari_ini);
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $_SESSION["flash_pengunjung"] = "Booking " . $data["kode_booking"] . " was updated successfully.";
            header("Location: my_bookings.php");
            exit;
        }

        if (mysqli_stmt_errno($stmt) === 1062) {
            $galat[] = "You already have another booking for this date and time slot.";
        } else {
            $galat[] = "Your booking could not be updated. Please try again.";
            error_log("UPDATE kunjungan failed: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    }
}

$judul_halaman = $terkunci ? "Reschedule Booking" : "Edit Booking";
include "layout/header.php";
?>

<section class="form-page">
    <h2><?php echo $terkunci ? "Reschedule Booking" : "Edit Booking"; ?></h2>
    <p>Change the details of booking <strong><?php echo htmlspecialchars($data["kode_booking"]); ?></strong>.
       <?php if ($terkunci): ?>This booking is paid, so the number of visitors cannot be changed.<?php endif; ?></p>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_booking.php?id=<?php echo (int) $id; ?>" class="metadata-form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf_pengunjung"]); ?>">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

        <div class="form-group">
            <label for="tanggal_kunjungan">Visit Date</label>
            <input type="date" id="tanggal_kunjungan" name="tanggal_kunjungan"
                   min="<?php echo date("Y-m-d"); ?>" max="<?php echo date("Y-m-d", strtotime("+90 days")); ?>"
                   value="<?php echo htmlspecialchars($input["tanggal"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="id_sesi">Time Slot</label>
            <select id="id_sesi" name="id_sesi" required>
                <option value="">-- Select time slot --</option>
                <?php foreach ($daftar_sesi as $id_s => $s): ?>
                    <option value="<?php echo (int) $id_s; ?>" <?php echo (string) $id_s === (string) $input["id_sesi"] ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars(label_sesi($s)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jumlah_orang">Number of Visitors (1 to 10)</label>
            <input type="number" id="jumlah_orang" name="jumlah_orang" min="1" max="10"
                   value="<?php echo htmlspecialchars((string) $input["jumlah"]); ?>"
                   <?php echo $terkunci ? "readonly" : "required"; ?>>
        </div>

        <div class="form-group">
            <label for="catatan">Notes (optional)</label>
            <textarea id="catatan" name="catatan" rows="3" maxlength="200"><?php echo htmlspecialchars($input["catatan"]); ?></textarea>
        </div>

        <div class="aksi-form">
            <button type="submit"><?php echo $terkunci ? "Reschedule" : "Update Booking"; ?></button>
            <a href="my_bookings.php">Cancel</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
