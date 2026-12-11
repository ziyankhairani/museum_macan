<?php
/**
 * service/booking_helper.php - shared functions for the Book a Visit pages.
 */
date_default_timezone_set("Asia/Jakarta");

// All time slots from the database, keyed by id_sesi
function ambil_sesi($koneksi): array
{
    $daftar = [];
    $hasil  = mysqli_query($koneksi,
        "SELECT id_sesi, nama_sesi, jam_mulai, jam_selesai FROM sesi_kunjungan ORDER BY jam_mulai");
    if ($hasil) {
        while ($r = mysqli_fetch_assoc($hasil)) {
            $daftar[(int) $r["id_sesi"]] = $r;
        }
    }
    return $daftar;
}

// Example: "Morning (10:00 - 13:00)"
function label_sesi(array $s): string
{
    return $s["nama_sesi"] . " (" . substr($s["jam_mulai"], 0, 5) . " - " . substr($s["jam_selesai"], 0, 5) . ")";
}

// Validates the booking form. Returns [list of errors, cleaned values].
function validasi_booking(array $post, array $daftar_sesi): array
{
    $galat   = [];
    $tanggal = trim($post["tanggal_kunjungan"] ?? "");
    $id_sesi = filter_var($post["id_sesi"] ?? "", FILTER_VALIDATE_INT);
    $jumlah  = filter_var($post["jumlah_orang"] ?? "", FILTER_VALIDATE_INT,
                          ["options" => ["min_range" => 1, "max_range" => 10]]);
    $catatan = trim(strip_tags($post["catatan"] ?? ""));

    $dt        = DateTime::createFromFormat("!Y-m-d", $tanggal);
    $tgl_valid = $dt && $dt->format("Y-m-d") === $tanggal;

    if (!$tgl_valid) {
        $galat[] = "Please choose a valid visit date.";
    } else {
        $hari_ini = new DateTime("today");
        $batas    = (new DateTime("today"))->modify("+90 days");
        if ($dt < $hari_ini) {
            $galat[] = "The visit date cannot be in the past.";
        } elseif ($dt > $batas) {
            $galat[] = "Bookings can only be made up to 90 days ahead.";
        } elseif ($dt->format("N") === "7") {
            $galat[] = "The museum is closed on Sundays. Please choose Monday to Saturday.";
        }
    }
    if ($id_sesi === false || !isset($daftar_sesi[$id_sesi])) {
        $galat[] = "Please select a time slot.";
    }
    if ($jumlah === false) {
        $galat[] = "Number of visitors must be between 1 and 10.";
    }
    if (mb_strlen($catatan) > 200) {
        $galat[] = "Notes may not exceed 200 characters.";
    }

    return [$galat, ["tanggal" => $tanggal, "id_sesi" => $id_sesi, "jumlah" => $jumlah, "catatan" => $catatan]];
}

// Example: "VB-4F9A1C"
function buat_kode_booking(): string
{
    return "VB-" . strtoupper(bin2hex(random_bytes(3)));
}

// ---------------------------------------------------------------------------
// Ticket price and payment rules (payment is a DEMO: no real money is processed)
// ---------------------------------------------------------------------------
const HARGA_TIKET      = 100000;                                  // ticket price per person (Rupiah)
const BATAS_BAYAR_HARI = 10;                                      // payment is due this many days before the visit
const METODE_BAYAR     = ["Bank Transfer", "QRIS", "Credit Card"];

// Example: "Rp 100.000"
function rupiah(int $angka): string
{
    return "Rp " . number_format($angka, 0, ",", ".");
}

// Payment deadline = visit date minus 10 days. If the visit is closer than that,
// payment is due today (the day the booking is made).
function hitung_batas_bayar(string $tanggal): string
{
    $batas    = (new DateTime($tanggal))->modify("-" . BATAS_BAYAR_HARI . " days");
    $hari_ini = new DateTime("today");
    return ($batas < $hari_ini ? $hari_ini : $batas)->format("Y-m-d");
}

// Display status of a booking row: Paid, Completed, Unpaid or Expired
function status_booking(array $row, string $hari_ini): string
{
    $lewat = $row["tanggal_kunjungan"] < $hari_ini;
    if ($row["status_bayar"] === "Paid") {
        return $lewat ? "Completed" : "Paid";
    }
    return ($lewat || $row["batas_bayar"] < $hari_ini) ? "Expired" : "Unpaid";
}
