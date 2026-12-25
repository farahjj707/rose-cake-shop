<?php
include 'config.php';

$error = '';
$email = $_SESSION['reset_email'] ?? '';

if (!$email) {
    header("Location: forgot_password.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');

    $stmt = $conn->prepare("
        SELECT id 
        FROM password_resets
        WHERE email = ?
          AND code = ?
          AND used = 0
          AND expires_at > NOW()
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();

    if (!$reset) {
        $error = "Wrong or expired code.";
    } else {
        $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
        $stmt->bind_param("i", $reset['id']);
        $stmt->execute();

        $_SESSION['reset_verified'] = true;
        $_SESSION['reset_id'] = $reset['id'];
        $_SESSION['verified_reset_email'] = $email;

        header("Location: reset_password.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rosé - Verify Code</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="main.css">
<link rel="stylesheet" href="shop.css">

<style>
.msg {
    padding: 12px;
    border-radius: 12px;
    margin-bottom: 15px;
}
.err {
    color: #b83761;
    background: #fff0f5;
}
.ok {
    color: #2c7a2c;
    background: #eef9ee;
}
</style>
</head>

<body>

<nav>
    <a href="P.HTML" class="logo" style="text-decoration:none;">Rosé</a>

    <ul>
        <li><a href="welcome.php">Home</a></li>
        <li><a href="categories.php">Shop</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>

    <div class="nav-right">
        <a href="login.php" class="login-btn">Login</a>
    </div>
</nav>

<div class="breadcrumb">
    <a href="welcome.php">Home</a> / <span>Verify Code</span>
</div>

<section class="login-section">
    <form class="login-form" method="post">
        <h2 style="color:#d94b78;text-align:center;margin-bottom:15px;">Verify Code</h2>

        <?php if (isset($_GET['sent'])): ?>
            <p class="msg ok">We sent a confirmation code to <?= e($email) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="msg err"><?= e($error) ?></p>
        <?php endif; ?>

        <label>Confirmation Number</label>
        <input type="text" name="code" maxlength="6" pattern="[0-9]{6}" placeholder="6 numbers" required>

        <div class="action-row">
            <button type="submit" class="login-btn">Confirm</button>
            <a href="forgot_password.php">Send Again</a>
        </div>
    </form>
</section>

</body>
</html>