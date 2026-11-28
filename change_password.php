<?php
require 'connection.php';

if (empty($_SESSION['id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $old = $_POST['old'] ?? '';
        $new = $_POST['new'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($old, $row['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['id']]);

            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['flash'] = 'Password changed successfully.';
            $_SESSION['flash_type'] = 'ok';
            header('Location: index.php');
            exit;
        }
    }
}

$title = 'Change Password';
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
      max-width: 400px;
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
  <h2>Change Password</h2>
  <?php if ($error !== ''): ?>
    <div class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <label for="old">Current password</label>
    <input id="old" type="password" name="old" required autofocus>

    <label for="new">New password</label>
    <input id="new" type="password" name="new" required>

    <label for="confirm">Confirm new password</label>
    <input id="confirm" type="password" name="confirm" required>

    <button type="submit">Update password</button>
  </form>
  <p><a href="index.php">Back to home</a></p>
</div>
<?php include 'footer.php'; ?>
</body>
</html>