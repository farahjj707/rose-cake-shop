<?php
include 'config.php';
if (empty($_SESSION['reset_email']) || empty($_SESSION['reset_verified'])) { header('Location: forgot_password.php'); exit; }
$error = '';
$email = $_SESSION['reset_email'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (strlen($pass) < 6) $error = 'Password must be at least 6 characters.';
    elseif ($pass !== $confirm) $error = 'Passwords do not match.';
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password=? WHERE email=?');
        $stmt->bind_param('ss', $hash, $email);
        $stmt->execute();
        $stmt = $conn->prepare('UPDATE password_resets SET used=1 WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        unset($_SESSION['reset_email'], $_SESSION['reset_verified'], $_SESSION['reset_id']);
        header('Location: login.php?reset=1'); exit;
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Rosé - New Password</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"><link rel="stylesheet" href="main.css"><link rel="stylesheet" href="shop.css"><style>.msg{padding:12px;border-radius:12px;margin-bottom:15px}.err{color:#b83761;background:#fff0f5}</style></head><body><nav><a href="P.HTML" class="logo" style="text-decoration:none;">Rosé</a><ul><li><a href="welcome.php">Home</a></li><li><a href="categories.php">Shop</a></li><li><a href="about.php">About</a></li><li><a href="contact.php">Contact</a></li></ul><div class="nav-right"><a href="login.php" class="login-btn">Login</a></div></nav><div class="breadcrumb"><a href="welcome.php">Home</a> / <span>New Password</span></div><section class="login-section"><form class="login-form" method="post"><h2 style="color:#d94b78;text-align:center;margin-bottom:15px;">Create New Password</h2><?php if($error): ?><p class="msg err"><?=e($error)?></p><?php endif; ?><label>New Password</label><input type="password" name="password" required><label>Confirm Password</label><input type="password" name="confirm_password" required><div class="action-row"><button type="submit" class="login-btn">Save Password</button></div></form></section></body></html>
