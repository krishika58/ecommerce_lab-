<?php
require 'db.php'; // connects to the database and starts the session

$idColumn = 'product_id'; // change if DESCRIBE Products shows another name, e.g. id

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // product id => quantity
}

$products = [];
foreach ($pdo->query("SELECT * FROM Products") as $row) {
    $products[$row[$idColumn]] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid request. Go back and refresh the page.');
    }

    $id = (int)($_POST['id'] ?? 0);

    if (isset($products[$id])) {
        $current = $_SESSION['cart'][$id] ?? 0;
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $qty = $current + 1;
        } elseif ($action === 'update') {
            $qty = (int)($_POST['qty'] ?? 0);
        } else {
            $qty = 0; // remove
        }

        $qty = min($qty, (int)$products[$id]['stock']); // can't exceed stock

        if ($qty > 0) {
            $_SESSION['cart'][$id] = $qty;
        } else {
            unset($_SESSION['cart'][$id]);
        }
    }

    header('Location: cart.php'); // stops refresh from adding twice
    exit;
}

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function hidden($id) {
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">'
         . '<input type="hidden" name="id" value="' . (int)$id . '">';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Skincare Store</title>
    <style>
        body { font-family: Verdana, sans-serif; max-width: 760px; margin: auto; padding: 16px; color: #1f3b33; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #cfe0d9; }
        form { display: inline; }
        input[type=number] { width: 60px; }
        button { background: #1f6f5b; color: white; border: 0; padding: 6px 12px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Products</h1>
    <table>
        <tr><th>Name</th><th>Price</th><th></th></tr>
        <?php foreach ($products as $id => $p): ?>
        <tr>
            <td><?= e($p['product_name']) ?></td>
            <td>Rs. <?= number_format($p['price'], 2) ?></td>
            <td>
                <form method="post">
                    <?= hidden($id) ?>
                    <button name="action" value="add">Add to cart</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h2>Your cart</h2>
    <?php if (empty($_SESSION['cart'])): ?>
        <p>Your cart is empty. Add a product above.</p>
    <?php else: ?>
        <table>
            <tr><th>Name</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
            <?php $total = 0; ?>
            <?php foreach ($_SESSION['cart'] as $id => $qty): ?>
                <?php
                if (!isset($products[$id])) continue;
                $subtotal = $products[$id]['price'] * $qty;
                $total += $subtotal;
                ?>
                <tr>
                    <td><?= e($products[$id]['product_name']) ?></td>
                    <td>
                        <form method="post">
                            <?= hidden($id) ?>
                            <input type="number" name="qty" value="<?= (int)$qty ?>" min="0" max="<?= (int)$products[$id]['stock'] ?>">
                            <button name="action" value="update">Update</button>
                        </form>
                    </td>
                    <td>Rs. <?= number_format($subtotal, 2) ?></td>
                    <td>
                        <form method="post">
                            <?= hidden($id) ?>
                            <button name="action" value="remove">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <h3>Total: Rs. <?= number_format($total, 2) ?></h3>
    <?php endif; ?>
</body>
</html>