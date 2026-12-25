<?php
include 'config.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    if ($full_name && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 4 && $phone && $location) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $stmt = $conn->prepare('INSERT INTO users (full_name,email,password,phone,location,role) VALUES (?,?,?,?,?,?)');
            $stmt->bind_param('ssssss', $full_name, $email, $hash, $phone, $location, $role);
            $stmt->execute();
            header('Location: login.php?registered=1'); exit;
        } catch (Throwable $e) { $message = 'Email already exists or database error.'; }
    } else { $message = 'Please fill all fields correctly.'; }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Register - Rosé</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"><style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif}body{min-height:100vh;display:flex;justify-content:center;align-items:center;background:#f8f8f8}.register-container{width:380px;background:rgb(243,228,233);padding:40px;border-radius:25px;text-align:left;box-shadow:0 20px 40px rgba(231,42,121,.15);transition:.4s ease}.register-container:hover{transform:translateY(-8px)}.register-container h2{text-align:center;margin-bottom:25px;color:#d94b78}.form-group{margin-bottom:18px}.form-group label{font-size:13px;color:#f3327c;margin-bottom:6px;display:block;font-weight:600}.form-group input{width:100%;padding:13px;border-radius:30px;border:1px solid #eee;outline:none;transition:.3s}.form-group input:focus{border-color:#fc2f8f;box-shadow:0 0 12px rgba(248,31,140,.25)}.register-btn{width:100%;padding:12px;margin-top:10px;border:none;border-radius:30px;cursor:pointer;background:linear-gradient(45deg,#f82b8b,#f15da7);color:white;font-size:16px;font-weight:600;transition:all .4s cubic-bezier(.175,.885,.32,1.275)}.register-btn:hover{transform:scale(1.05);box-shadow:0 10px 20px rgba(217,75,120,.4);background:#ff5d8f}.login-link{text-align:center;margin-top:15px;font-size:14px}.login-link a{color:#d94b78;text-decoration:none}.msg{background:#fff;color:#b83761;padding:10px;border-radius:12px;margin-bottom:15px;text-align:center}
</style></head><body><div class="register-container"><h2>Create Account</h2><?php if($message): ?><div class="msg"><?=e($message)?></div><?php endif; ?><form method="post"><div class="form-group"><label>Full Name</label><input name="full_name" type="text" placeholder="Enter your name" required></div><div class="form-group"><label>Email</label><input name="email" type="email" placeholder="Enter your email" required></div><div class="form-group"><label>Password</label><input name="password" type="password" placeholder="Enter your password" required></div><div class="form-group"><label>Phone</label><input name="phone" type="text" placeholder="Enter your phone number" required></div><div class="form-group"><label>Location</label><input name="location" type="text" placeholder="Enter your location" required></div><button type="submit" class="register-btn">Register</button></form><div class="login-link">Already have an account? <a href="login.php">Login</a></div></div></body></html>
