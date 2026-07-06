<?php
require_once "auth.php";
require_once "../db.php";

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM companies WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$company = $result->fetch_assoc();

if (!$company) {
    die("Company not found");
}

$products = json_decode($company['products'] ?? '[]', true);
$services = json_decode($company['services'] ?? '[]', true);
$social = json_decode($company['social'] ?? '{}', true);
$seo = json_decode($company['seo_analysis'] ?? '{}', true);
?>

<!DOCTYPE html>
<html>
<head>
<title><?= htmlspecialchars($company['name']) ?></title>

<style>

body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f6f9;
}

.header{
    background:#111827;
    color:white;
    padding:15px 25px;
}

.header a{
    color:white;
    text-decoration:none;
}

.container{
    max-width:1200px;
    margin:20px auto;
    padding:20px;
}

.card{
    background:white;
    padding:20px;
    border-radius:10px;
    margin-bottom:20px;
    box-shadow:0 2px 8px rgba(0,0,0,.08);
}

h2,h3{
    margin-top:0;
}

.tag{
    display:inline-block;
    background:#e5e7eb;
    padding:8px 12px;
    margin:4px;
    border-radius:20px;
}

.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.row{
    margin-bottom:10px;
}

.label{
    font-weight:bold;
}

</style>
</head>
<body>

<div class="header">
    <a href="companies.php">← Back to Companies</a>
</div>

<div class="container">

<div class="card">
    <h2><?= htmlspecialchars($company['name']) ?></h2>

    <div class="row">
        <span class="label">Domain:</span>
        <?= htmlspecialchars($company['domain']) ?>
    </div>

    <div class="row">
        <span class="label">Industry:</span>
        <?= htmlspecialchars($company['industry']) ?>
    </div>

    <div class="row">
        <span class="label">Location:</span>
        <?= htmlspecialchars($company['location']) ?>
    </div>

    <div class="row">
        <span class="label">Email:</span>
        <?= htmlspecialchars($company['email']) ?>
    </div>

    <div class="row">
        <span class="label">Phone:</span>
        <?= htmlspecialchars($company['phone']) ?>
    </div>
</div>

<div class="card">
    <h3>Overview</h3>
    <p><?= nl2br(htmlspecialchars($company['overview'])) ?></p>
</div>

<div class="grid">

<div class="card">
    <h3>Products</h3>

    <?php
    if (!empty($products)) {
        foreach ($products as $item) {
            echo '<span class="tag">' .
                htmlspecialchars(is_array($item) ? ($item['name'] ?? 'Product') : $item)
                . '</span>';
        }
    } else {
        echo '<p>No products available</p>';
    }
    ?>
</div>

<div class="card">
    <h3>Services</h3>

    <?php
    if (!empty($services)) {
        foreach ($services as $item) {
            echo '<span class="tag">' .
                htmlspecialchars(is_array($item) ? ($item['name'] ?? 'Service') : $item)
                . '</span>';
        }
    } else {
        echo '<p>No services available</p>';
    }
    ?>
</div>

</div>

<div class="card">

<h3>Social Media</h3>

<?php
if (!empty($social)) {

    foreach ($social as $platform => $url) {

        if (!empty($url)) {

            echo '<p><b>' .
                htmlspecialchars(ucfirst($platform))
                . ':</b> ';

            echo '<a href="' .
                htmlspecialchars($url) .
                '" target="_blank">Open</a></p>';
        }
    }

} else {

    echo "<p>No social links available</p>";
}
?>

</div>

<div class="card">

<h3>SEO Analysis</h3>

<?php

if (!empty($seo)) {

    foreach ($seo as $key => $value) {

        echo '<p><b>' .
            htmlspecialchars(ucwords(str_replace('_',' ',$key)))
            . ':</b> ' .
            htmlspecialchars($value) .
            '</p>';
    }

} else {

    echo "<p>No SEO data available</p>";
}

?>

</div>

</div>

</body>
</html>