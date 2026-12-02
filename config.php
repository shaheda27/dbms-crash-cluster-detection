<?php
// Application tier -> Enterprise tier connection (XAMPP defaults; change if needed)
session_start();
$pdo = new PDO('mysql:host=127.0.0.1;dbname=crash_db;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
if (!empty($_POST['user'])) $_SESSION['user'] = $_POST['user'];   // session management
$user = $_SESSION['user'] ?? 'Member A';

function head($t) { global $user; ?>
<!doctype html><meta charset="utf-8"><title><?= $t ?></title>
<style>body{font:14px Arial;margin:0;background:#eef3f8}nav{background:#1F3864;padding:8px 16px;color:#fff;display:flex;gap:16px;align-items:center}nav a{color:#fff;text-decoration:none}nav form{margin-left:auto}main{max-width:980px;margin:16px auto;padding:0 12px}.win{background:#fff;border:2px solid #333;max-width:640px;margin:auto}.bar{background:#ddd;border-bottom:2px solid #333;padding:6px 10px;display:flex;justify-content:space-between}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 24px;padding:16px}label{display:flex;flex-direction:column;font-weight:bold;gap:3px}input,select{padding:5px;font:inherit}.navb,.acts{display:flex;justify-content:center;gap:6px;padding:10px;border-top:2px solid #333}button,.btn{padding:6px 14px;border:2px solid #333;background:#fff;font-weight:bold;cursor:pointer;color:#000;text-decoration:none}.err{color:#b00}.ok{color:#2a7a2a}table{border-collapse:collapse;width:100%;background:#fff;margin:8px 0}td,th{border:1px solid #bbb;padding:4px 8px;text-align:left}th{background:#1F3864;color:#fff}.cards{display:flex;gap:12px}.cards div{flex:1;background:#fff;padding:10px;border:1px solid #bbb}.charts{display:grid;grid-template-columns:1fr 1fr;gap:16px}.charts div{background:#fff;padding:8px;border:1px solid #bbb}</style>
<nav><b>Crash Cluster System</b><a href="index.php">Input form</a><a href="results.php">Results</a><a href="dictionary.php">Data dictionary</a>
<form method="post">User <select name="user" onchange="this.form.submit()"><?php foreach (['Member A','Member B','Member C'] as $u) echo '<option' . ($u == $user ? ' selected' : '') . ">$u</option>"; ?></select></form></nav><main>
<?php }
