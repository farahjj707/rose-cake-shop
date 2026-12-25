<?php
include 'config.php';
if (current_user()) {
    $uid = (int)current_user()['id'];
    $stmt = $conn->prepare('UPDATE users SET remember_token=NULL WHERE id=?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
}
setcookie('rose_remember', '', time() - 3600, '/', '', false, true);
session_destroy();
header('Location: login.php');
exit;
?>
