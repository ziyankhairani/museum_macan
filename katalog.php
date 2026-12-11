<?php
session_start();                    // the catalog is public; the session only tells whether staff is logged in
include "service/database.php";

$admin = isset($_SESSION["id_pengguna"]);

// CSRF token is only needed for the staff-only Delete buttons
if ($admin && empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Search keyword from the URL (?q=...)
$q = trim($_GET["q"] ?? "");
if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}

// Collections with category, medium, creator and tags (JOIN + subquery)
$sql = "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, kt.nama_kategori, m.nama_medium,
               k.tahun_perolehan, k.file_foto, p.nama_pembuat,
               (SELECT GROUP_CONCAT(t.nama_tag ORDER BY t.nama_tag SEPARATOR ', ')
                  FROM koleksi_tag AS x JOIN tag AS t ON x.id_tag = t.id_tag
                 WHERE x.id_koleksi = k.id_koleksi) AS daftar_tag
        FROM koleksi_museum AS k
        JOIN kategori AS kt ON k.id_kategori = kt.id_kategori
        JOIN medium   AS m  ON k.id_medium   = m.id_medium
        LEFT JOIN pembuat AS p ON k.id_pembuat = p.id_pembuat";

if ($q !== "") {
    $sql .= " WHERE k.judul_koleksi LIKE ? OR k.nomor_inventaris LIKE ?
                 OR kt.nama_kategori LIKE ? OR m.nama_medium LIKE ? OR p.nama_pembuat LIKE ?
                 OR EXISTS (SELECT 1 FROM koleksi_tag AS x2 JOIN tag AS t2 ON x2.id_tag = t2.id_tag
                             WHERE x2.id_koleksi = k.id_koleksi AND t2.nama_tag LIKE ?)";
}
$sql .= " ORDER BY k.tanggal_masuk DESC, k.id_koleksi DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!$stmt) {
    error_log("Catalog prepare failed: " . mysqli_error($koneksi));
    die("Data could not be loaded.");
}

if ($q !== "") {
    // Escape LIKE wildcards typed by the user, then wrap with % for a "contains" search
    $like = "%" . addcslashes($q, "%_\\") . "%";
    mysqli_stmt_bind_param($stmt, "ssssss", $like, $like, $like, $like, $like, $like);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log("Catalog query failed: " . mysqli_stmt_error($stmt));
    die("Data could not be loaded.");
}
$hasil  = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($hasil);

// One-time (flash) message shown after add / update / delete
$pesan = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

$judul_halaman = "Database Catalog";
include "layout/header.php";
?>

<section class="form-page">
    <h2>Photography Collection Catalog</h2>
    <p>Data loaded directly from the <strong>koleksi_museum</strong> table.</p>

    <form method="GET" action="katalog.php" class="form-cari">
        <input type="search" name="q" maxlength="100"
               placeholder="Search title, inventory no., creator, category, medium, or tag"
               value="<?php echo htmlspecialchars($q); ?>">
        <button type="submit">Search</button>
        <?php if ($q !== ""): ?><a href="katalog.php">Reset</a><?php endif; ?>
    </form>

    <p>
        <?php if ($q !== ""): ?>
            <strong><?php echo $jumlah; ?></strong> result(s) for "<strong><?php echo htmlspecialchars($q); ?></strong>".
        <?php else: ?>
            Total: <strong><?php echo $jumlah; ?></strong> items.
        <?php endif; ?>
    </p>

    <?php if ($pesan): ?>
        <div class="pesan pesan-ok"><?php echo htmlspecialchars($pesan); ?></div>
    <?php endif; ?>

    <div class="tabel-geser">
    <table class="tabel-katalog">
        <thead>
            <tr>
                <th>No</th>
                <th>Photo</th>
                <th>Inventory No.</th>
                <th>Title</th>
                <th>Category</th>
                <th>Medium</th>
                <th>Year</th>
                <?php if ($admin): ?><th>Action</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php $no = 1; while ($row = mysqli_fetch_assoc($hasil)): ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td>
                    <?php if (!empty($row["file_foto"])): ?>
                        <a href="<?php echo htmlspecialchars($row["file_foto"]); ?>" target="_blank">
                            <img class="thumb-koleksi" src="<?php echo htmlspecialchars($row["file_foto"]); ?>"
                                 alt="<?php echo htmlspecialchars($row["judul_koleksi"]); ?>">
                        </a>
                    <?php else: ?>-<?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row["nomor_inventaris"]); ?></td>
                <td>
                    <?php echo htmlspecialchars($row["judul_koleksi"]); ?>
                    <?php if (!empty($row["nama_pembuat"])): ?>
                        <span class="meta-kecil">by <?php echo htmlspecialchars($row["nama_pembuat"]); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($row["daftar_tag"])): ?>
                        <span class="meta-kecil"><?php echo htmlspecialchars($row["daftar_tag"]); ?></span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row["nama_kategori"]); ?></td>
                <td><?php echo htmlspecialchars($row["nama_medium"]); ?></td>
                <td><?php echo $row["tahun_perolehan"] !== null ? (int) $row["tahun_perolehan"] : "-"; ?></td>
                <?php if ($admin): ?>
                <td class="aksi-baris">
                    <a class="btn-kecil" href="edit_koleksi.php?id=<?php echo (int) $row["id_koleksi"]; ?>">Edit</a>
                    <form method="POST" action="hapus_koleksi.php"
                          onsubmit="return confirm('Delete this collection permanently?');">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $row["id_koleksi"]; ?>">
                        <button type="submit" class="btn-kecil btn-hapus">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        <?php if ($no === 1): ?>
            <tr>
                <td colspan="<?php echo $admin ? 8 : 7; ?>" class="kosong">
                    <?php echo $q !== "" ? "No collections match your search." : "No collections yet."; ?>
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php if ($admin): ?>
        <a href="tambah_koleksi.php" class="tautan-tambah">+ Add Collection</a>
    <?php endif; ?>
</section>

<?php
mysqli_free_result($hasil);
mysqli_stmt_close($stmt);
include "layout/footer.php";
