<?php
require 'connection.php';

if (empty($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'employee') {
    http_response_code(403);
    exit('Access denied.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$name = '';
$price = '';
$qty = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $price = trim((string)($_POST['price'] ?? ''));
        $qty = trim((string)($_POST['quantity'] ?? ''));

        $priceFloat = is_numeric($price) ? (float)$price : NAN;

        if (
            $name === ''
            || !is_finite($priceFloat)
            || $priceFloat < 0
            || !ctype_digit($qty)
        ) {
            $error = 'Enter a valid name, price (0 or more) and whole-number quantity.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name, price, quantity) VALUES (?, ?, ?)');
            $stmt->execute([$name, number_format($priceFloat, 2, '.', ''), (int)$qty]);

            $_SESSION['flash'] = "Product '{$name}' added.";
            header('Location: inventory.php');
            exit;
        }
    }
}

$title = 'Add Product';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
  <style>
    :root {
      --bg: #f4f6f8;
      --card: #ffffff;
      --text: #1f2937;
      --muted: #6b7280;
      --border: #d1d5db;
      --primary: #16a34a;
      --primary-hover: #15803d;
      --err-bg: #fef2f2;
      --err-border: #fca5a5;
      --err-text: #991b1b;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 24px 16px;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: var(--bg);
      color: var(--text);
    }

    .narrow {
      width: 100%;
      max-width: 440px;
      background: var(--card);
      padding: 28px 24px;
      border-radius: 10px;
      border: 1px solid var(--border);
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
    }

    .narrow h2 {
      margin: 0 0 20px;
      font-size: 1.5rem;
      font-weight: 700;
      text-align: center;
    }

    .alert.err {
      background: var(--err-bg);
      color: var(--err-text);
      border: 1px solid var(--err-border);
      padding: 10px 12px;
      border-radius: 6px;
      font-size: 0.92rem;
      margin-bottom: 16px;
    }

    .narrow form label {
      display: block;
      margin-bottom: 6px;
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--text);
    }

    .narrow form input {
      width: 100%;
      padding: 10px 12px;
      margin-bottom: 14px;
      font-size: 0.95rem;
      color: var(--text);
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 6px;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .narrow form input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
    }

    .narrow form button {
      width: 100%;
      padding: 11px 14px;
      margin-top: 4px;
      font-size: 1rem;
      font-weight: 600;
      color: #ffffff;
      background-color: var(--primary);
      border: none;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 0.15s ease;
    }

    .narrow form button:hover {
      background-color: var(--primary-hover);
    }

    .narrow p {
      margin: 18px 0 0;
      text-align: center;
      font-size: 0.9rem;
      color: var(--muted);
    }

    .narrow a {
      color: var(--primary);
      font-weight: 600;
      text-decoration: none;
    }

    .narrow a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
<div class="narrow">
  <h2>Add New Product</h2>
  <?php if ($error !== ''): ?>
    <div class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <label for="name">Product name</label>
    <input id="name" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required autofocus>

    <label for="price">Price (RWF)</label>
    <input id="price" type="number" step="0.01" min="0" name="price" value="<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?>" required>

    <label for="quantity">Quantity in stock</label>
    <input id="quantity" type="number" min="0" name="quantity" value="<?= htmlspecialchars($qty, ENT_QUOTES, 'UTF-8') ?>" required>

    <button type="submit">Add product</button>
  </form>
  <p><a href="inventory.php">Back to inventory</a></p>
</div>
</body>
</html>