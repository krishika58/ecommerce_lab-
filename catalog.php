<?php
require 'db.php';

// Change these if DESCRIBE Categories shows different column names
$catId = 'category_id';
$catName = 'category_name';

$search = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);

$categories = $pdo->query("SELECT * FROM Categories ORDER BY $catName")->fetchAll();

$sql = "SELECT p.*, c.$catName AS category
        FROM Products p
        JOIN Categories c ON p.category_id = c.$catId
        WHERE 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($category > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}
$sql .= " ORDER BY c.$catName, p.product_name";

$stmt = $pdo->prepare($sql); // prepared statement blocks SQL injection
$stmt->execute($params);

$grouped = [];
foreach ($stmt as $row) {
    $grouped[$row['category']][] = $row;
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Skincare Catalog</title>
    <style>
        body { font-family: Verdana, sans-serif; max-width: 900px; margin: auto; padding: 16px; color: #1f3b33; }
        input, select, button { padding: 8px; }
        button { background: #1f6f5b; color: white; border: 0; cursor: pointer; }
        h2 { border-bottom: 2px solid #1f6f5b; padding-bottom: 4px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
        .product { border: 1px solid #cfe0d9; padding: 12px; }
    </style>
</head>
<body>
    <h1>Skincare Catalog</h1>

    <form method="get">
        <input type="text" name="search" placeholder="Search products" value="<?= e($search) ?>">
        <select name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c[$catId] ?>" <?= $category === (int)$c[$catId] ? 'selected' : '' ?>>
                    <?= e($c[$catName]) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button>Search</button>
        <a href="catalog.php">Clear</a>
    </form>

    <?php if (empty($grouped)): ?>
        <p>No products found. Try another word or category.</p>
    <?php endif; ?>

    <?php foreach ($grouped as $name => $items): ?>
        <h2><?= e($name) ?></h2>
        <div class="grid">
            <?php foreach ($items as $p): ?>
                <div class="product">
                    <h3><?= e($p['product_name']) ?></h3>
                    <p><?= e($p['description']) ?></p>
                    <p><strong>Rs. <?= number_format($p['price'], 2) ?></strong></p>
                    <p><?= $p['stock'] > 0 ? 'In stock: ' . (int)$p['stock'] : 'Out of stock' ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</body>
</html>