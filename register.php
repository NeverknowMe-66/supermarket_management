<?php
session_start();
require 'connection.php';

if (!empty($_SESSION['id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $error = 'Username must be between 3-50 letters, numbers or underscores.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== ($_POST['confirm'] ?? '')) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, ['employee', 'customer'], true)) {
        $error = 'Choose a role.';
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
        $chk->execute([$username]);
        if ($chk->fetch()) {
            $error = 'Username already taken.';
        } else {
            $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)')
                ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $role]);

            $_SESSION['flash'] = 'Account created. You can log in now.';
            header('Location: login.php');
            exit;
        }
    }
}

$title = 'Register';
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

    .narrow form input,
    .narrow form select {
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

    .narrow form input:focus,
    .narrow form select:focus {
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
  <h2>Create account</h2>
  <?php if ($error): ?><div class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <form method="post">
    <label>Username</label>
    <input name="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required autofocus>
    <label>Password</label>
    <input type="password" name="password" required>
    <label>Confirm password</label>
    <input type="password" name="confirm" required>
    <label>Role</label>
    <select name="role" required>
      <option value="">-- choose --</option>
      <option value="employee" <?= $role === 'employee' ? 'selected' : '' ?>>Employee</option>
      <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>
    </select>
    <button type="submit">Register</button>
  </form>
  <p><a href="login.php">Back to login</a></p>
</div>
<?php include 'footer.php'; ?>
</body>
</html>