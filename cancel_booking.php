<?php
require "service/visitor_auth.php";
include "service/database.php";
require_once "service/booking_helper.php";

// DELETE only accepts POST (a plain link/GET must never delete data)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my_bookings.php");
    exit;
}

// Verify CSRF token
if (!hash_equals($_SESSION["csrf_pengunjung"], $_POST["csrf"] ?? "")) {
    die("Invalid request.");
}

$id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header("Location: my_bookings.php");
    exit;
}

$id_pengunjung = (int) $_SESSION["id_pengunjung"];

// Delete the row from the database: only the visitor's own booking, and only if it is NOT paid
// (paid tickets are non-refundable, so they can be rescheduled but not cancelled)
$stmt = mysqli_prepare($koneksi,
    "DELETE FROM kunjungan WHERE id_kunjungan = ? AND id_pengunjung = ? AND status_bayar = 'Unpaid'");
mysqli_stmt_bind_param($stmt, "ii", $id, $id_pengunjung);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
    $_SESSION["flash_pengunjung"] = "Your booking was cancelled.";
} else {
    $_SESSION["flash_pengunjung"] = "This booking could not be cancelled. Paid tickets are non-refundable, but you can reschedule them.";
}
mysqli_stmt_close($stmt);

header("Location: my_bookings.php");
exit;
