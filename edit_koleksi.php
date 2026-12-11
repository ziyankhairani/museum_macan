<?php
require "service/auth.php";
include "service/database.php";
require_once "service/koleksi_helper.php";

// Simple CSRF token (same key as tambah_koleksi.php)
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// 1. Read the collection id (URL on first load, hidden field on submit)
$id = filter_var($_GET["id"] ?? $_POST["id"] ?? "", FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header("Location: katalog.php");
    exit;
}

// 2. Load the current data of this collection (with the creator name)
$stmt = mysqli_prepare($koneksi,
    "SELECT k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan, k.id_kategori, k.id_medium,
            k.tgl_pembuatan, k.file_foto, p.nama_pembuat
     FROM koleksi_museum AS k
     LEFT JOIN pembuat AS p ON k.id_pembuat = p.id_pembuat
     WHERE k.id_koleksi = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {                       // id does not exist
    header("Location: katalog.php");
    exit;
}

// Dropdown, checkbox data from the reference tables
$daftar_kategori = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
$daftar_medium   = mysqli_query($koneksi, "SELECT id_medium, nama_medium FROM medium ORDER BY nama_medium");
$semua_tag       = ambil_semua_tag($koneksi);

$galat = [];
$input = [
    "nomor_inventaris" => (string) $data["nomor_inventaris"],
    "judul_koleksi"    => (string) $data["judul_koleksi"],
    "tahun_perolehan"  => (string) $data["tahun_perolehan"],
    "id_kategori"      => (string) $data["id_kategori"],
    "id_medium"        => (string) $data["id_medium"],
    "pembuat"          => (string) $data["nama_pembuat"],
    "tgl_pembuatan"    => (string) $data["tgl_pembuatan"],
];
$tag_dipilih = ambil_tag_koleksi($koneksi, $id);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 3. Verify CSRF token
    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        die("Invalid request.");
    }

    // 4. Capture & sanitize input
    $input["nomor_inventaris"] = strtoupper(trim($_POST["nomor_inventaris"] ?? ""));
    $input["judul_koleksi"]    = trim(strip_tags($_POST["judul_koleksi"] ?? ""));
    $input["tahun_perolehan"]  = trim($_POST["tahun_perolehan"] ?? "");
    $input["id_kategori"]      = $_POST["id_kategori"] ?? "";
    $input["id_medium"]        = $_POST["id_medium"] ?? "";
    $input["pembuat"]          = trim(strip_tags($_POST["pembuat"] ?? ""));
    $input["tgl_pembuatan"]    = trim($_POST["tgl_pembuatan"] ?? "");
    $tag_dipilih               = bersihkan_tag($_POST["tags"] ?? [], $semua_tag);

    $tahun_maks = (int) date("Y") + 1;
    $tahun      = filter_var($input["tahun_perolehan"], FILTER_VALIDATE_INT,
                             ["options" => ["min_range" => 1800, "max_range" => $tahun_maks]]);
    $id_kat     = filter_var($input["id_kategori"], FILTER_VALIDATE_INT);
    $id_med     = filter_var($input["id_medium"], FILTER_VALIDATE_INT);

    // 5. Validate
    if (!preg_match('/^[A-Z0-9-]{3,30}$/', $input["nomor_inventaris"])) {
        $galat[] = "Inventory number is required (capital letters, digits, hyphen), e.g. MMC-PRT-005.";
    }
    if ($input["judul_koleksi"] === "" || mb_strlen($input["judul_koleksi"]) > 150) {
        $galat[] = "Title is required (maximum 150 characters).";
    }
    if ($tahun === false) {
        $galat[] = "Acquisition year must be a number between 1800 and $tahun_maks.";
    }
    if ($id_kat === false || $id_med === false) {
        $galat[] = "Category and medium must be selected.";
    }
    [$galat_meta, $pembuat, $tgl_db] = validasi_metadata($_POST);
    $galat = array_merge($galat, $galat_meta);

    // 6. New photograph is optional when editing (the old one is kept if nothing is chosen)
    $foto_baru = null;
    if (!$galat) {
        [$galat_foto, $foto_baru] = proses_foto($_FILES["foto"] ?? [], false);
        if ($galat_foto !== "") {
            $galat[] = $galat_foto;
        }
    }

    // 7. Update with prepared statements inside one transaction
    if (!$galat) {
        mysqli_begin_transaction($koneksi);
        $berhasil   = false;
        $id_pembuat = ambil_id_pembuat($koneksi, $pembuat);

        $stmt = mysqli_prepare($koneksi,
            "UPDATE koleksi_museum
             SET nomor_inventaris = ?, judul_koleksi = ?, tahun_perolehan = ?,
                 id_kategori = ?, id_medium = ?, id_pembuat = ?, tgl_pembuatan = ?,
                 file_foto = COALESCE(?, file_foto)
             WHERE id_koleksi = ?");
        mysqli_stmt_bind_param($stmt, "ssiiiissi",
            $input["nomor_inventaris"], $input["judul_koleksi"], $tahun, $id_kat, $id_med,
            $id_pembuat, $tgl_db, $foto_baru, $id);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $berhasil = simpan_tag($koneksi, $id, $tag_dipilih);
        } else {
            if (mysqli_stmt_errno($stmt) === 1062) {
                $galat[] = "This inventory number is already used by another collection.";
            } else {
                $galat[] = "Data could not be updated. Please try again.";
                error_log("UPDATE koleksi failed: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        }

        if ($berhasil) {
            mysqli_commit($koneksi);
            if ($foto_baru !== null) {
                hapus_foto($data["file_foto"]);         // the replaced photograph is no longer needed
            }
            $_SESSION["flash"] = "Collection \"" . $input["judul_koleksi"] . "\" was updated successfully.";
            header("Location: katalog.php");
            exit;
        }

        mysqli_rollback($koneksi);
        hapus_foto($foto_baru);
        if (!$galat) {
            $galat[] = "Data could not be updated. Please try again.";
        }
    }
}

$judul_halaman = "Edit Collection";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Edit Collection</h2>
    <p>Change the data below; the record in the <strong>koleksi_museum</strong> table will be updated.</p>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_koleksi.php?id=<?php echo (int) $id; ?>" class="metadata-form" enctype="multipart/form-data" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
        <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

        <div class="form-group">
            <label for="nomor_inventaris">Inventory Number *</label>
            <input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="30"
                   value="<?php echo htmlspecialchars($input["nomor_inventaris"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="judul_koleksi">Collection Title *</label>
            <input type="text" id="judul_koleksi" name="judul_koleksi" maxlength="150"
                   value="<?php echo htmlspecialchars($input["judul_koleksi"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="pembuat">Creator Name (Optional)</label>
            <input type="text" id="pembuat" name="pembuat" maxlength="100"
                   value="<?php echo htmlspecialchars($input["pembuat"]); ?>">
        </div>

        <div class="form-group">
            <label for="tgl_pembuatan">Creation Date (Optional)</label>
            <input type="date" id="tgl_pembuatan" name="tgl_pembuatan" max="<?php echo date("Y-m-d"); ?>"
                   value="<?php echo htmlspecialchars($input["tgl_pembuatan"]); ?>">
        </div>

        <div class="form-group">
            <label for="tahun_perolehan">Acquisition Year *</label>
            <input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1800" max="<?php echo date("Y") + 1; ?>"
                   value="<?php echo htmlspecialchars($input["tahun_perolehan"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="foto">Photograph (Optional: choose a file only to replace the current one)</label>
            <?php if (!empty($data["file_foto"])): ?>
                <img class="foto-saat-ini" src="<?php echo htmlspecialchars($data["file_foto"]); ?>" alt="Current photograph">
            <?php endif; ?>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="form-group">
            <label for="id_kategori">Photography Category *</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- Select category --</option>
                <?php while ($r = mysqli_fetch_assoc($daftar_kategori)): ?>
                    <option value="<?php echo (int) $r["id_kategori"]; ?>" <?php echo (string) $r["id_kategori"] === (string) $input["id_kategori"] ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($r["nama_kategori"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <p>Collection Tags</p>
            <?php foreach ($semua_tag as $id_tag => $nama_tag): ?>
                <label>
                    <input type="checkbox" name="tags[]" value="<?php echo (int) $id_tag; ?>"
                           <?php echo in_array($id_tag, $tag_dipilih, true) ? "checked" : ""; ?>><?php echo htmlspecialchars($nama_tag); ?>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="form-group">
            <label for="id_medium">Media Type *</label>
            <select id="id_medium" name="id_medium" required>
                <option value="">-- Select medium --</option>
                <?php while ($r = mysqli_fetch_assoc($daftar_medium)): ?>
                    <option value="<?php echo (int) $r["id_medium"]; ?>" <?php echo (string) $r["id_medium"] === (string) $input["id_medium"] ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($r["nama_medium"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="aksi-form">
            <button type="submit">Update Collection</button>
            <a href="katalog.php">Cancel</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
