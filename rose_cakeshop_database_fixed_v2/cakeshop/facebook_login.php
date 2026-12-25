<?php
session_start();
require 'oauth_config.php';
$url = 'https://www.facebook.com/v19.0/dialog/oauth?client_id=' . urlencode($FACEBOOK_APP_ID)
     . '&redirect_uri=' . urlencode($FACEBOOK_REDIRECT_URI)
     . '&scope=' . urlencode('email,public_profile')
     . '&auth_type=rerequest';
header('Location: ' . $url);
exit;
?>
