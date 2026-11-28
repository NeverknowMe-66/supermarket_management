<?php
require 'connection.php';

if (empty($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    http_response_code(403);
    exit('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: shop.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['flash'] = 'Invalid request. Please try again.';
    $_SESSION['flash_type'] = 'err';
    header('Location: shop.php');
    exit;
}

$pid = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 0);

try {
    if ($pid < 1 || $qty < 1) {
        throw new Exception('Invalid product or quantity.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, name, price, quantity FROM products WHERE id = ? FOR UPDATE');
    $stmt->execute([$pid]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$p) {
        throw new Exception('Product not found.');
    }

    $available = (int)$p['quantity'];
    if ($qty > $available) {
        throw new Exception("Only {$available} of {$p['name']} left in stock.");
    }

    $total = number_format((float)$p['price'] * $qty, 2, '.', '');
    $unitPrice = number_format((float)$p['price'], 2, '.', '');

    $pdo->prepare('INSERT INTO orders (user_id, total) VALUES (?, ?)')
        ->execute([(int)$_SESSION['id'], $total]);
    $orderId = (int)$pdo->lastInsertId();

    $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, qty, price) VALUES (?, ?, ?, ?, ?)')
        ->execute([$orderId, (int)$p['id'], $p['name'], $qty, $unitPrice]);

    $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ?')
        ->execute([$qty, (int)$p['id']]);

    $pdo->commit();

    header("Location: invoice.php?id={$orderId}");
    exit;
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash'] = $ex->getMessage();
    $_SESSION['flash_type'] = 'err';
    header('Location: shop.php');
    exit;
}