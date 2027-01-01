<?php
$page_title = $page_title ?? 'Sglasses';
$base_url = $base_url ?? '/sglasses';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css">
</head>
<body>
<header>
    <div class="header">
        <a href="<?= $base_url ?>/index.php" class="logo">
    Sglass
</a>
        <?php include __DIR__ . '/navbar.php'; ?>
    </div>


</header>
