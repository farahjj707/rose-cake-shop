<?php
session_start();
require 'oauth_config.php';
$scope = urlencode('openid email profile');
$url = 'https://accounts.google.com/o/oauth2/v2/auth?response_type=code'
     . '&client_id=' . urlencode($GOOGLE_CLIENT_ID)
     . '&redirect_uri=' . urlencode($GOOGLE_REDIRECT_URI)
     . '&scope=' . $scope
     . '&access_type=online&prompt=select_account';
header('Location: ' . $url);
exit;
?>
