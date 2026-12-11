<?php
/**
 * service/koleksi_helper.php - shared functions for the collection forms
 * (photo upload, creator, tags).
 */
const FOLDER_FOTO      = "uploads/koleksi/";        // relative to the project root
const MAKS_UKURAN_FOTO = 2 * 1024 * 1024;           // 2 MB
const MIME_FOTO        = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

// Validates an uploaded photo and saves it with a random name.
// Returns [error message ("" when fine), relative path or null].
function proses_foto(array $berkas, bool $wajib): array
{
    $kode = $berkas["error"] ?? UPLOAD_ERR_NO_FILE;

    if ($kode === UPLOAD_ERR_NO_FILE) {
        return [$wajib ? "Please choose a photograph." : "", null];
    }
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        return ["The photograph is too large (maximum 2 MB).", null];
    }
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($berkas["tmp_name"])) {
        return ["The photograph could not be uploaded. Please try again.", null];
    }
    if ($berkas["size"] > MAKS_UKURAN_FOTO) {
        return ["The photograph is too large (maximum 2 MB).", null];
    }

    // Check the real content of the file, not the name or type sent by the browser
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($berkas["tmp_name"]);
    if (!isset(MIME_FOTO[$mime]) || @getimagesize($berkas["tmp_name"]) === false) {
        return ["Only JPG, PNG, or WebP images are allowed.", null];
    }

    $folder = __DIR__ . "/../" . FOLDER_FOTO;
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return ["The upload folder could not be created.", null];
    }

    $nama = bin2hex(random_bytes(12)) . "." . MIME_FOTO[$mime];
    if (!move_uploaded_file($berkas["tmp_name"], $folder . $nama)) {
        return ["The photograph could not be saved.", null];
    }
    return ["", FOLDER_FOTO . $nama];
}

// Deletes a stored photo (only files inside the upload folder)
function hapus_foto(?string $path): void
{
    if ($path && strpos($path, FOLDER_FOTO) === 0) {
        $file = __DIR__ . "/../" . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

// Finds the creator by name or creates a new one. Returns id_pembuat (null if the name is empty).
function ambil_id_pembuat($koneksi, string $nama): ?int
{
    if ($nama === "") {
        return null;
    }
    $stmt = mysqli_prepare($koneksi, "SELECT id_pembuat FROM pembuat WHERE nama_pembuat = ?");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($baris) {
        return (int) $baris["id_pembuat"];
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO pembuat (nama_pembuat) VALUES (?)");
    mysqli_stmt_bind_param($stmt, "s", $nama);
    $ok = mysqli_stmt_execute($stmt);
    $id = $ok ? (int) mysqli_insert_id($koneksi) : null;
    mysqli_stmt_close($stmt);
    return $id;
}

// All tags, keyed by id_tag
function ambil_semua_tag($koneksi): array
{
    $daftar = [];
    $hasil  = mysqli_query($koneksi, "SELECT id_tag, nama_tag FROM tag ORDER BY id_tag");
    if ($hasil) {
        while ($r = mysqli_fetch_assoc($hasil)) {
            $daftar[(int) $r["id_tag"]] = $r["nama_tag"];
        }
    }
    return $daftar;
}

// The tag ids of one collection
function ambil_tag_koleksi($koneksi, int $id_koleksi): array
{
    $ids  = [];
    $stmt = mysqli_prepare($koneksi, "SELECT id_tag FROM koleksi_tag WHERE id_koleksi = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_koleksi);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($hasil)) {
        $ids[] = (int) $r["id_tag"];
    }
    mysqli_stmt_close($stmt);
    return $ids;
}

// Keeps only tag ids that really exist (the form data is never trusted)
function bersihkan_tag($mentah, array $semua_tag): array
{
    $hasil = [];
    foreach ((array) $mentah as $nilai) {
        $id = filter_var($nilai, FILTER_VALIDATE_INT);
        if ($id !== false && isset($semua_tag[$id])) {
            $hasil[$id] = $id;
        }
    }
    return array_values($hasil);
}

// Replaces all tags of a collection. Returns true when everything was saved.
function simpan_tag($koneksi, int $id_koleksi, array $id_tag): bool
{
    $stmt = mysqli_prepare($koneksi, "DELETE FROM koleksi_tag WHERE id_koleksi = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_koleksi);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    foreach ($id_tag as $tag) {
        if (!$ok) {
            break;
        }
        $stmt = mysqli_prepare($koneksi, "INSERT INTO koleksi_tag (id_koleksi, id_tag) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $id_koleksi, $tag);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return $ok;
}

// Validates the optional creator name and creation date. Returns [errors, creator, date or null].
function validasi_metadata(array $post): array
{
    $galat   = [];
    $pembuat = trim(strip_tags($post["pembuat"] ?? ""));
    $tanggal = trim($post["tgl_pembuatan"] ?? "");

    if (mb_strlen($pembuat) > 100) {
        $galat[] = "Creator name may not exceed 100 characters.";
    }

    $tgl_db = null;
    if ($tanggal !== "") {
        $dt = DateTime::createFromFormat("!Y-m-d", $tanggal);
        if (!$dt || $dt->format("Y-m-d") !== $tanggal || $dt > new DateTime("today")) {
            $galat[] = "Creation date must be a valid date that is not in the future.";
        } else {
            $tgl_db = $tanggal;
        }
    }
    return [$galat, $pembuat, $tgl_db];
}
