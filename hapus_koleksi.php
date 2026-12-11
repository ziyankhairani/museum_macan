<?php
require "service/auth.php";
include "service/database.php";
require_once "service/koleksi_helper.php";

// DELETE only accepts POST (a plain link/GET must never delete data)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katalog.php");
    exit;
}

// Verify CSRF token
if (!hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    die("Invalid request.");
}

$id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header("Location: katalog.php");
    exit;
}

// Look up the title and photograph first (for the flash message and to remove the file)
$stmt = mysqli_prepare($koneksi, "SELECT judul_koleksi, file_foto FROM koleksi_museum WHERE id_koleksi = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($data) {
    // The tag links in koleksi_tag are removed automatically (ON DELETE CASCADE)
    $stmt = mysqli_prepare($koneksi, "DELETE FROM koleksi_museum WHERE id_koleksi = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1) {
        hapus_foto($data["file_foto"]);         // delete the photograph file too
        $_SESSION["flash"] = "Collection \"" . $data["judul_koleksi"] . "\" was deleted.";
    }
    mysqli_stmt_close($stmt);
}

header("Location: katalog.php");
exit;
