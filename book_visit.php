<?php
require "service/visitor_auth.php";
include "service/database.php";
require_once "service/booking_helper.php";

$daftar_sesi = ambil_sesi($koneksi);
$galat       = [];
$input       = ["tanggal" => "", "id_sesi" => "", "jumlah" => "1", "catatan" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Verify CSRF token
    if (!hash_equals($_SESSION["csrf_pengunjung"], $_POST["csrf"] ?? "")) {
        die("Invalid request.");
    }

    // 2. Keep what the visitor typed, then validate
    $input["tanggal"] = trim($_POST["tanggal_kunjungan"] ?? "");
    $input["id_sesi"] = $_POST["id_sesi"] ?? "";
    $input["jumlah"]  = $_POST["jumlah_orang"] ?? "";
    $input["catatan"] = trim(strip_tags($_POST["catatan"] ?? ""));

    [$galat, $bersih] = validasi_booking($_POST, $daftar_sesi);

    // 3. Save with a prepared statement (Create)
    if (!$galat) {
        $id_pengunjung = (int) $_SESSION["id_pengunjung"];
        $catatan_db    = $bersih["catatan"] === "" ? null : $bersih["catatan"];
        $harga         = HARGA_TIKET;
        $total         = $harga * $bersih["jumlah"];
        $batas_bayar   = hitung_batas_bayar($bersih["tanggal"]);
        $berhasil      = false;
        $slot_ganda    = false;

        // A new booking code is generated; retry in the unlikely case of a duplicate code
        for ($i = 0; $i < 5 && !$berhasil && !$slot_ganda; $i++) {
            $kode = buat_kode_booking();
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO kunjungan
                    (kode_booking, id_pengunjung, id_sesi, tanggal_kunjungan, jumlah_orang, catatan,
                     harga_per_orang, total_harga, batas_bayar)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "siisisiis",
                $kode, $id_pengunjung, $bersih["id_sesi"], $bersih["tanggal"], $bersih["jumlah"],
                $catatan_db, $harga, $total, $batas_bayar);

            $berhasil = mysqli_stmt_execute($stmt);
            $errno    = mysqli_stmt_errno($stmt);
            $pesan_db = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);

            if (!$berhasil) {
                if ($errno === 1062 && strpos($pesan_db, "uq_kode_booking") === false) {
                    $slot_ganda = true;                 // same visitor, same date and slot
                } elseif ($errno !== 1062) {
                    error_log("INSERT kunjungan failed: " . $pesan_db);
                    break;
                }
            }
        }

        if ($berhasil) {
            $tenggat = $batas_bayar === date("Y-m-d")
                ? "Please pay today to keep this booking."
                : "Please pay before " . date("d M Y", strtotime($batas_bayar)) . ".";
            $_SESSION["flash_pengunjung"] = "Your visit has been booked. Booking code: " . $kode
                . ". Total: " . rupiah($total) . ". " . $tenggat;
            header("Location: my_bookings.php");        // Post/Redirect/Get
            exit;
        }
        $galat[] = $slot_ganda
            ? "You already have a booking for this date and time slot."
            : "Your booking could not be saved. Please try again.";
    }
}

$judul_halaman = "Book a Visit";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Book a Visit</h2>
    <p>Open Monday to Saturday, 10.00 to 19.00 (last entry 18.30). Choose a date and time slot for your visit.</p>

    <div class="pesan pesan-info">
        Ticket price: <strong><?php echo rupiah(HARGA_TIKET); ?></strong> per person.
        Payment is due <strong><?php echo BATAS_BAYAR_HARI; ?> days before your visit</strong>
        (or on the day you book, if your visit is sooner). Unpaid bookings expire after the deadline.
    </div>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="book_visit.php" class="metadata-form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf_pengunjung"]); ?>">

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
                <?php foreach ($daftar_sesi as $id => $s): ?>
                    <option value="<?php echo (int) $id; ?>" <?php echo (string) $id === (string) $input["id_sesi"] ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars(label_sesi($s)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="jumlah_orang">Number of Visitors (1 to 10)</label>
            <input type="number" id="jumlah_orang" name="jumlah_orang" min="1" max="10"
                   value="<?php echo htmlspecialchars((string) $input["jumlah"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="catatan">Notes (optional)</label>
            <textarea id="catatan" name="catatan" rows="3" maxlength="200"
                      placeholder="For example: wheelchair access, school group, guided tour"><?php echo htmlspecialchars($input["catatan"]); ?></textarea>
        </div>

        <p class="total-harga">Total: <strong id="total-harga"><?php echo rupiah(HARGA_TIKET); ?></strong></p>

        <div class="aksi-form">
            <button type="submit">Book Visit</button>
            <a href="my_bookings.php">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            var harga = <?php echo (int) HARGA_TIKET; ?>;
            var input = document.getElementById('jumlah_orang');
            var total = document.getElementById('total-harga');

            function format(n) {
                return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }
            function update() {
                var v = parseInt(input.value, 10);
                total.textContent = format(isNaN(v) || v < 1 ? 0 : v * harga);
            }
            input.addEventListener('input', update);
            update();
        })();
    </script>
</section>

<?php include "layout/footer.php"; ?>
