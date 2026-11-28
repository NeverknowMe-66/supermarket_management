<?php
require 'connection.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$perPage = 5;
$page = max(1, (int)($_GET['page'] ?? 1));

$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$pages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT * FROM products ORDER BY name ASC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$title = 'Shop';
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
      --danger-bg: #fef2f2;
      --danger-border: #fca5a5;
      --danger-text: #991b1b;
      --out-bg: #fee2e2;
      --out-text: #991b1b;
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
      max-width: 920px;
      margin: 0 auto;
    }

    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 18px;
      padding: 12px 16px;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }

    .top-bar h2 {
      margin: 0;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .user-actions {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-label {
      font-size: 0.9rem;
      color: var(--muted);
    }

    .btn-secondary {
      padding: 7px 13px;
      background: #f3f4f6;
      color: var(--text);
      border: 1px solid #d1d5db;
      border-radius: 6px;
      font-size: 0.86rem;
      font-weight: 600;
      text-decoration: none;
      transition: background-color 0.15s ease;
    }

    .btn-secondary:hover {
      background: #e5e7eb;
    }

    .logout-form {
      margin: 0;
    }

    .btn-logout {
      padding: 7px 13px;
      background: var(--danger-bg);
      color: var(--danger-text);
      border: 1px solid var(--danger-border);
      border-radius: 6px;
      font-size: 0.86rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.15s ease;
    }

    .btn-logout:hover {
      background: #fee2e2;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    }

    th,
    td {
      padding: 12px 14px;
      text-align: left;
      border-bottom: 1px solid var(--border);
      font-size: 0.94rem;
      vertical-align: middle;
    }

    th {
      background: #f9fafb;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      font-size: 0.78rem;
      letter-spacing: 0.04em;
    }

    tr:last-child td {
      border-bottom: none;
    }

    tbody tr:hover {
      background: #f9fafb;
    }

    td form {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0;
    }

    td input[type="number"] {
      width: 72px;
      padding: 7px 9px;
      font-size: 0.9rem;
      color: var(--text);
      background: #ffffff;
      border: 1px solid #d1d5db;
      border-radius: 6px;
    }

    td input[type="number"]:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
    }

    td button {
      padding: 8px 14px;
      background: var(--primary);
      color: #ffffff;
      border: none;
      border-radius: 6px;
      font-size: 0.88rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.15s ease;
    }

    td button:hover {
      background: var(--primary-hover);
    }

    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      line-height: 1.2;
    }

    .badge.out {
      background: var(--out-bg);
      color: var(--out-text);
    }

    .pagination {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 16px;
      flex-wrap: wrap;
    }

    .pagination a,
    .pagination span {
      padding: 7px 12px;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: var(--card);
      color: var(--text);
      text-decoration: none;
      font-size: 0.88rem;
      font-weight: 600;
    }

    .pagination a:hover {
      background: #f9fafb;
    }

    .pagination .active {
      background: var(--primary);
      color: #ffffff;
      border-color: var(--primary);
    }

    .pagination .info {
      border: none;
      background: transparent;
      color: var(--muted);
      font-weight: 500;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="top-bar">
    <h2>Products</h2>
    <div class="user-actions">
      <?php if (!empty($_SESSION['username'])): ?>
        <span class="user-label">Signed in as <strong><?= htmlspecialchars((string)$_SESSION['username'], ENT_QUOTES, 'UTF-8') ?></strong></span>
      <?php endif; ?>
      <a href="change_password.php" class="btn-secondary">Change Password</a>
      <form class="logout-form" method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn-logout">Logout</button>
      </form>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th>Price (RWF)</th>
        <th>In stock</th>
        <th>Buy</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p):
          $qty = (int)$p['quantity'];
      ?>
      <tr>
        <td><?= htmlspecialchars((string)$p['name'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= number_format((float)$p['price']) ?></td>
        <td><?= $qty ?></td>
        <td>
          <?php if ($qty > 0): ?>
            <form method="post" action="buy.php">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
              <input type="number" name="qty" min="1" max="<?= $qty ?>" value="1" required>
              <button type="submit">Buy</button>
            </form>
          <?php else: ?>
            <span class="badge out">Out of stock</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; if (!$products): ?>
      <tr><td colspan="4">No products available.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="pagination">
    <?php if ($page > 1): ?>
      <a href="?page=<?= $page - 1 ?>">Previous</a>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <?php if ($i === $page): ?>
        <span class="active"><?= $i ?></span>
      <?php else: ?>
        <a href="?page=<?= $i ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $pages): ?>
      <a href="?page=<?= $page + 1 ?>">Next</a>
    <?php endif; ?>

    <span class="info">Page <?= $page ?> of <?= $pages ?></span>
  </div>
</div>
</body>
</html>