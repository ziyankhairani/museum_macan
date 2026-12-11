<?php
require "service/auth.php";
include "service/database.php";
require_once "service/koleksi_helper.php";

// Simple CSRF token
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Dropdown, checkbox data from the reference tables
$daftar_kategori = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
$daftar_medium   = mysqli_query($koneksi, "SELECT id_medium, nama_medium FROM medium ORDER BY nama_medium");
$semua_tag       = ambil_semua_tag($koneksi);

$galat = [];
$input = ["nomor_inventaris" => "", "judul_koleksi" => "", "tahun_perolehan" => "",
          "id_kategori" => "", "id_medium" => "", "pembuat" => "", "tgl_pembuatan" => ""];
$tag_dipilih = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Verify CSRF token
    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        die("Invalid request.");
    }

    // 2. Capture & sanitize input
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

    // 3. Validate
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

    // 4. Photograph (required when adding a collection)
    $path_foto = null;
    if (!$galat) {
        [$galat_foto, $path_foto] = proses_foto($_FILES["foto"] ?? [], true);
        if ($galat_foto !== "") {
            $galat[] = $galat_foto;
        }
    } elseif (empty($_FILES["foto"]["name"])) {
        $galat[] = "Please choose a photograph.";
    } else {
        $galat[] = "Please choose the photograph again after fixing the errors above.";
    }

    // 5. Save with prepared statements inside one transaction (Model)
    if (!$galat) {
        mysqli_begin_transaction($koneksi);
        $berhasil     = false;
        $id_pembuat   = ambil_id_pembuat($koneksi, $pembuat);
        $id_pencatat  = (int) $_SESSION["id_pengguna"];

        $sql  = "INSERT INTO koleksi_museum
                    (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk,
                     id_kategori, id_medium, id_pembuat, tgl_pembuatan, file_foto, dicatat_oleh)
                 VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ssiiiissi",
            $input["nomor_inventaris"], $input["judul_koleksi"], $tahun, $id_kat, $id_med,
            $id_pembuat, $tgl_db, $path_foto, $id_pencatat);

        if (mysqli_stmt_execute($stmt)) {
            $id_baru = (int) mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt);
            $berhasil = simpan_tag($koneksi, $id_baru, $tag_dipilih);
        } else {
            $errno = mysqli_stmt_errno($stmt);
            if ($errno === 1062) {
                $galat[] = "This inventory number is already used by another collection.";
            } else {
                $galat[] = "Data could not be saved. Please try again.";
                error_log("INSERT koleksi failed: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        }

        if ($berhasil) {
            mysqli_commit($koneksi);
            $_SESSION["flash"] = "Collection \"" . $input["judul_koleksi"] . "\" was added successfully.";
            header("Location: katalog.php");   // Post/Redirect/Get: prevents double submit on refresh
            exit;
        }

        mysqli_rollback($koneksi);
        hapus_foto($path_foto);                 // do not leave an orphan file behind
        if (!$galat) {
            $galat[] = "Data could not be saved. Please try again.";
        }
    }
}

$judul_halaman = "Add Collection";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Add Collection</h2>
    <p>Fill in the metadata below; the data will be saved to the database and shown in the Database Catalog.</p>

    <?php if ($galat): ?>
        <div class="pesan pesan-galat">
            <ul>
                <?php foreach ($galat as $g): ?><li><?php echo htmlspecialchars($g); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="tambah_koleksi.php" class="metadata-form" enctype="multipart/form-data" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">

        <div class="form-group">
            <label for="nomor_inventaris">Inventory Number *</label>
            <input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="30"
                   placeholder="MMC-PRT-005" value="<?php echo htmlspecialchars($input["nomor_inventaris"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="judul_koleksi">Collection Title *</label>
            <input type="text" id="judul_koleksi" name="judul_koleksi" maxlength="150"
                   value="<?php echo htmlspecialchars($input["judul_koleksi"]); ?>" required>
        </div>

        <div class="form-group">
            <label for="pembuat">Creator Name (Optional)</label>
            <input type="text" id="pembuat" name="pembuat" maxlength="100"
                   placeholder="Leave empty if the creator is not known"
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
            <label for="foto">Upload Photograph * (JPG, PNG or WebP, max 2 MB)</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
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
            <button type="submit">Save Collection</button>
            <a href="katalog.php">Cancel</a>
        </div>
    </form>
</section>

<?php include "layout/footer.php"; ?>
