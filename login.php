<?php
session_start();
require 'connection.php';

if (!empty($_SESSION['id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
$title = 'Login';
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

    .narrow form br {
      display: none;
    }

    .narrow form button[type="submit"] {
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

    .narrow form button[type="submit"]:hover {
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
<h2>Login</h2>
<?php if ($error): ?><div class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="POST">
  <label>Username</label><input name="username" required autofocus><br>
  <label>Password</label><input type="password" name="password" required><br>
  <button type="submit">Login</button>
</form>
<p>No account? <a href="register.php">Register</a></p>
</div>
<?php include 'footer.php'; ?>
</body>
</html>