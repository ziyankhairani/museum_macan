<?php
/**
 * api_koleksi.php - read-only JSON feed of the collection database.
 * Used by collection.html (list) and detail.html (?id=... or the old ?image=...).
 * Public on purpose: it only reads data that is already shown on the website.
 */
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
include "service/database.php";

// Short key of a category (used for the #anchor, the layout and the intro text)
function kunci_kategori(string $nama): string
{
    $n = strtolower($nama);
    foreach (["portrait", "documentary", "contemporary", "special"] as $k) {
        if (strpos($n, $k) !== false) {
            return $k;
        }
    }
    return "";
}

// Old exhibition links (detail.html?image=wony) are mapped to the collection title
$judul_lama = [
    "wony" => "Jang Wonyoung",
    "miyeon" => "Cho Miyeon",
    "hanni" => "Pham Hanni",
    "liz" => "Kim Jiwon",
    "sean" => "Eom Seonghyeon",
    "josh" => "Hong Jisoo",
    "culture1" => "Colors of Tradition",
    "culture2" => "Life on the Street",
    "culture3" => "Shared Ground",
    "culture4" => "Everyday Moments",
    "culture5" => "Working in Rhythm",
    "culture6" => "Still in Italy",
    "contemporary1" => "Fragments of Becoming",
    "contemporary2" => "Between Realities",
    "contemporary3" => "Where Light Falls",
    "contemporary4" => "Stillness in Motion",
    "contemporary5" => "Beneath the Vertical",
    "contemporary6" => "After the Image",
    "special1" => "4trio",
    "special2" => "duatiga",
    "special3" => "🧍🏻‍♀️🧍🏻‍♀️🧍🏻‍♀️",
    "special4" => "5+1",
    "special5" => "14.06",
    "special6" => "fourfold",
    "special7" => "do-fun",
    "special8" => "all here",
    "special9" => "sisterhood",
];

const SELECT_KOLEKSI =
    "SELECT k.id_koleksi, k.nomor_inventaris, k.judul_koleksi, k.tahun_perolehan, k.tgl_pembuatan,
            k.file_foto, k.orang_terkait, k.id_kategori, kt.nama_kategori, m.nama_medium, p.nama_pembuat,
            (SELECT GROUP_CONCAT(t.nama_tag ORDER BY t.id_tag SEPARATOR ', ')
               FROM koleksi_tag AS x JOIN tag AS t ON x.id_tag = t.id_tag
              WHERE x.id_koleksi = k.id_koleksi) AS daftar_tag
     FROM koleksi_museum AS k
     JOIN kategori AS kt ON k.id_kategori = kt.id_kategori
     JOIN medium   AS m  ON k.id_medium   = m.id_medium
     LEFT JOIN pembuat AS p ON k.id_pembuat = p.id_pembuat";

function bentuk_item(array $r): array
{
    return [
        "id"        => (int) $r["id_koleksi"],
        "inventaris"=> $r["nomor_inventaris"],
        "judul"     => $r["judul_koleksi"],
        "foto"      => $r["file_foto"],
        "medium"    => $r["nama_medium"],
        "kategori"  => $r["nama_kategori"],
        "kunci"     => kunci_kategori($r["nama_kategori"]),
        "pembuat"   => $r["nama_pembuat"],
        "tanggal"   => $r["tgl_pembuatan"] ? date("j F Y", strtotime($r["tgl_pembuatan"])) : (string) $r["tahun_perolehan"],
        "tags"      => $r["daftar_tag"],
        "people"    => $r["orang_terkait"],
    ];
}

function keluar(array $data, int $kode = 200): void
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- One collection: ?id=12 or ?image=wony ----
$id = filter_var($_GET["id"] ?? "", FILTER_VALIDATE_INT);
if ($id === false && isset($_GET["image"], $judul_lama[$_GET["image"]])) {
    $stmt = mysqli_prepare($koneksi, SELECT_KOLEKSI . " WHERE k.judul_koleksi = ? ORDER BY k.id_koleksi LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $judul_lama[$_GET["image"]]);
} elseif ($id !== false && $id > 0) {
    $stmt = mysqli_prepare($koneksi, SELECT_KOLEKSI . " WHERE k.id_koleksi = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
} else {
    $stmt = null;
}

if ($stmt) {
    mysqli_stmt_execute($stmt);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $r ? keluar(["ok" => true, "item" => bentuk_item($r)]) : keluar(["ok" => false], 404);
}

// ---- Whole collection, grouped by category ----
$kategori = [];
$hasil = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori");
while ($r = mysqli_fetch_assoc($hasil)) {
    $k = kunci_kategori($r["nama_kategori"]);
    $kategori[(int) $r["id_kategori"]] = ["id" => (int) $r["id_kategori"], "nama" => $r["nama_kategori"],
        "kunci" => $k, "rank" => ["portrait" => 1, "documentary" => 2, "contemporary" => 3, "special" => 4][$k] ?? 9,
        "items" => []];
}
$hasil = mysqli_query($koneksi, SELECT_KOLEKSI . " ORDER BY k.id_koleksi");
while ($r = mysqli_fetch_assoc($hasil)) {
    if (isset($kategori[(int) $r["id_kategori"]])) {
        $kategori[(int) $r["id_kategori"]]["items"][] = bentuk_item($r);
    }
}
usort($kategori, fn($a, $b) => [$a["rank"], $a["nama"]] <=> [$b["rank"], $b["nama"]]);
keluar(["ok" => true, "categories" => $kategori]);
