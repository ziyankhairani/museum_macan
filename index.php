<?php
include 'layout/header.php';

$collection_title = "";
$creator_name = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $collection_title = trim($_POST["collection_title"]);
    $creator_name = trim($_POST["creator_name"]);

    if ($collection_title != "") {
    $message = "Metadata successfully validated!";
} else {
    $message = "Collection Title is required. Please fill it in.";
}
}
?>

<section class="form-page">
    <h2>Metadata Collection Validation</h2>
    <p>Enter collection information to check metadata completeness.</p>

    <form method="POST" action="" class="metadata-form">
        <label>Collection Title</label><br>
        <input type="text" name="collection_title"
               value="<?php echo htmlspecialchars($collection_title); ?>">
        <br><br>

        <label>Creator Name</label><br>
        <input type="text" name="creator_name"
               value="<?php echo htmlspecialchars($creator_name); ?>">
        <br><br>

        <button type="submit">Validate Metadata</button>
    </form>

    <?php if ($message != ""): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>
</section>

<?php
include 'layout/footer.php';
?>
