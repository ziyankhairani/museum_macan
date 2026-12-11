<?php
require "service/visitor_auth.php";
include "service/database.php";
require_once "service/booking_helper.php";

$id_pengunjung = (int) $_SESSION["id_pengunjung"];
$hari_ini      = date("Y-m-d");

// Search keyword from the URL (?q=...)
$q = trim($_GET["q"] ?? "");
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

// The visitor's own bookings (JOIN with the time slot table)
$sql = "SELECT k.id_kunjungan, k.kode_booking, k.tanggal_kunjungan, s.nama_sesi, s.jam_mulai, s.jam_selesai,
               k.jumlah_orang, k.total_harga, k.batas_bayar, k.status_bayar, k.metode_bayar, k.catatan
        FROM kunjungan AS k
        JOIN sesi_kunjungan AS s ON k.id_sesi = s.id_sesi
        WHERE k.id_pengunjung = ?";

if ($q !== "") {
    $sql .= " AND (k.kode_booking LIKE ? OR k.tanggal_kunjungan LIKE ? OR s.nama_sesi LIKE ?
                   OR k.status_bayar LIKE ? OR k.catatan LIKE ?)";
}
$sql .= " ORDER BY k.tanggal_kunjungan ASC, s.jam_mulai ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!$stmt) {
    error_log("My bookings prepare failed: " . mysqli_error($koneksi));
    die("Your bookings could not be loaded.");
}

if ($q !== "") {
    // Escape LIKE wildcards typed by the visitor, then search for "contains"
    $like = "%" . addcslashes($q, "%_\\") . "%";
    mysqli_stmt_bind_param($stmt, "isssss", $id_pengunjung, $like, $like, $like, $like, $like);
} else {
    mysqli_stmt_bind_param($stmt, "i", $id_pengunjung);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log("My bookings query failed: " . mysqli_stmt_error($stmt));
    die("Your bookings could not be loaded.");
}
$hasil  = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($hasil);

// One-time (flash) message shown after book / update / pay / cancel
$pesan = $_SESSION["flash_pengunjung"] ?? "";
unset($_SESSION["flash_pengunjung"]);

$judul_halaman = "My Bookings";
include "layout/header.php";
?>

<section class="form-page">
    <h2>My Bookings</h2>
    <p>Welcome, <span class="nama-pengunjung"><?php echo htmlspecialchars($_SESSION["nama_pengunjung"]); ?></span>.
       Search, pay, change, or cancel your visits here.</p>

    <form method="GET" action="my_bookings.php" class="form-cari">
        <input type="search" name="q" maxlength="100"
               placeholder="Search booking code, date (YYYY-MM-DD), time slot, status, or notes"
               value="<?php echo htmlspecialchars($q); ?>">
        <button type="submit">Search</button>
        <?php if ($q !== ""): ?><a href="my_bookings.php">Reset</a><?php endif; ?>
    </form>

    <p>
        <?php if ($q !== ""): ?>
            <strong><?php echo $jumlah; ?></strong> result(s) for "<strong><?php echo htmlspecialchars($q); ?></strong>".
        <?php else: ?>
            You have <strong><?php echo $jumlah; ?></strong> booking(s).
        <?php endif; ?>
    </p>

    <?php if ($pesan): ?>
        <div class="pesan pesan-ok"><?php echo htmlspecialchars($pesan); ?></div>
    <?php endif; ?>

    <div class="tabel-geser">
    <table class="tabel-katalog">
        <thead>
            <tr>
                <th>Booking Code</th>
                <th>Date</th>
                <th>Time Slot</th>
                <th>Visitors</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Notes</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php $no = 0; while ($row = mysqli_fetch_assoc($hasil)): $no++; ?>
            <?php $status = status_booking($row, $hari_ini); ?>
            <tr>
                <td class="kode-booking"><?php echo htmlspecialchars($row["kode_booking"]); ?></td>
                <td><?php echo htmlspecialchars(date("D, d M Y", strtotime($row["tanggal_kunjungan"]))); ?></td>
                <td><?php echo htmlspecialchars(label_sesi($row)); ?></td>
                <td><?php echo (int) $row["jumlah_orang"]; ?></td>
                <td><?php echo rupiah((int) $row["total_harga"]); ?></td>
                <td>
                    <span class="badge badge-<?php echo strtolower($status); ?>"><?php echo $status; ?></span>
                    <?php if ($status === "Unpaid"): ?>
                        <small class="info-bayar">
                            <?php echo $row["batas_bayar"] === $hari_ini ? "Pay today" : "Pay by " . date("d M Y", strtotime($row["batas_bayar"])); ?>
                        </small>
                    <?php elseif ($status === "Paid" || $status === "Completed"): ?>
                        <small class="info-bayar">via <?php echo htmlspecialchars((string) $row["metode_bayar"]); ?></small>
                    <?php endif; ?>
                </td>
                <td><?php echo $row["catatan"] !== null && $row["catatan"] !== "" ? htmlspecialchars($row["catatan"]) : "-"; ?></td>
                <td class="aksi-baris">
                    <?php if ($status === "Unpaid"): ?>
                        <a class="btn-kecil btn-bayar" href="pay_booking.php?id=<?php echo (int) $row["id_kunjungan"]; ?>">Pay</a>
                        <a class="btn-kecil" href="edit_booking.php?id=<?php echo (int) $row["id_kunjungan"]; ?>">Edit</a>
                    <?php elseif ($status === "Paid"): ?>
                        <a class="btn-kecil" href="edit_booking.php?id=<?php echo (int) $row["id_kunjungan"]; ?>">Reschedule</a>
                    <?php endif; ?>
                    <?php if ($status === "Unpaid" || $status === "Expired"): ?>
                        <form method="POST" action="cancel_booking.php"
                              onsubmit="return confirm('Cancel this booking permanently?');">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf_pengunjung"]); ?>">
                            <input type="hidden" name="id" value="<?php echo (int) $row["id_kunjungan"]; ?>">
                            <button type="submit" class="btn-kecil btn-hapus">Cancel</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($status === "Completed"): ?>
                        <span class="tag-selesai">Visited</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 0): ?>
            <tr>
                <td colspan="8" class="kosong">
                    <?php echo $q !== "" ? "No bookings match your search." : "You have no bookings yet."; ?>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <p class="catatan-kebijakan">
        Payment is due <?php echo BATAS_BAYAR_HARI; ?> days before your visit. Paid tickets are non-refundable but can be rescheduled.
    </p>

    <p><a href="book_visit.php" class="tautan-tambah">+ Book a new visit</a></p>
</section>

<?php
mysqli_free_result($hasil);
mysqli_stmt_close($stmt);
include "layout/footer.php";
