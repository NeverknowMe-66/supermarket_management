<?php
require 'connection.php';

if (empty($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    http_response_code(403);
    exit('Access denied.');
}

$orderId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['id'];

$stmt = $pdo->prepare(
    'SELECT o.*, u.username
     FROM orders o
     JOIN users u ON u.id = o.user_id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash'] = 'Invoice not found.';
    $_SESSION['flash_type'] = 'err';
    header('Location: shop.php');
    exit;
}

$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemStmt->execute([(int)$order['id']]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Invoice #' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT);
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
      --border: #e5e7eb;
      --primary: #16a34a;
      --primary-hover: #15803d;
      --secondary-bg: #f3f4f6;
      --secondary-border: #d1d5db;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 28px 20px;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: var(--bg);
      color: var(--text);
    }

    .container {
      max-width: 820px;
      margin: 0 auto;
    }

    .invoice-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 24px;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    }

    h2 {
      margin: 0 0 12px;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .meta {
      margin: 0 0 20px;
      font-size: 0.94rem;
      color: var(--muted);
      line-height: 1.6;
    }

    .meta b {
      color: var(--text);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }

    th,
    td {
      padding: 12px 14px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      font-size: 0.94rem;
    }

    th {
      background: #f9fafb;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      font-size: 0.78rem;
      letter-spacing: 0.04em;
    }

    th.right,
    td.right {
      text-align: right;
    }

    tr:last-child th,
    tr:last-child td {
      border-bottom: none;
    }

    .actions {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0;
    }

    button {
      padding: 10px 16px;
      background: var(--secondary-bg);
      color: var(--text);
      border: 1px solid var(--secondary-border);
      border-radius: 6px;
      font-size: 0.92rem;
      font-weight: 600;
      cursor: pointer;
    }

    button:hover {
      background: #e5e7eb;
    }

    .btn {
      display: inline-block;
      padding: 10px 16px;
      background: var(--primary);
      color: #ffffff;
      text-decoration: none;
      font-size: 0.92rem;
      font-weight: 600;
      border-radius: 6px;
      transition: background-color 0.15s ease;
    }

    .btn:hover {
      background: var(--primary-hover);
    }

    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }

      .invoice-card {
        border: none;
        box-shadow: none;
        padding: 0;
      }

      .noprint {
        display: none !important;
      }
    }
  </style>
</head>
<body>
<div class="container">
<?php include 'header.php'; ?>
  <div class="invoice-card">
    <h2>Invoice #<?= htmlspecialchars(str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></h2>
    <p class="meta">
      Customer: <b><?= htmlspecialchars((string)$order['username'], ENT_QUOTES, 'UTF-8') ?></b><br>
      Date: <?= htmlspecialchars((string)$order['created_at'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>Unit price</th>
          <th>Qty</th>
          <th class="right">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i):
            $unitPrice = (float)$i['price'];
            $qty = (int)$i['qty'];
            $subtotal = $unitPrice * $qty;
        ?>
        <tr>
          <td><?= htmlspecialchars((string)$i['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= number_format($unitPrice) ?></td>
          <td><?= $qty ?></td>
          <td class="right"><?= number_format($subtotal) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <th colspan="3" class="right">TOTAL (RWF)</th>
          <th class="right"><?= number_format((float)$order['total']) ?></th>
        </tr>
      </tbody>
    </table>

    <p class="actions noprint">
      <button type="button" onclick="window.print()">Print invoice</button>
      <a class="btn" href="shop.php">Continue shopping</a>
    </p>
  </div>
<?php include 'footer.php'; ?>
</div>
</body>
</html>