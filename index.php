<?php
session_start();
if (!empty($_SESSION['id'])) {
    header('Location: ' . ($_SESSION['role'] === 'employee' ? 'inventory.php' : 'shop.php'));
} else {
    header('Location: login.php');
}
