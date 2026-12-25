<?php
include 'config.php';
require 'oauth_config.php';
if (empty($_GET['code'])) die('Facebook login failed: no code returned.');
$tokenUrl = 'https://graph.facebook.com/v19.0/oauth/access_token?client_id=' . urlencode($FACEBOOK_APP_ID)
    . '&redirect_uri=' . urlencode($FACEBOOK_REDIRECT_URI)
    . '&client_secret=' . urlencode($FACEBOOK_APP_SECRET)
    . '&code=' . urlencode($_GET['code']);
$token = json_decode(file_get_contents($tokenUrl), true);
if (empty($token['access_token'])) die('Facebook token error. Check oauth_config.php credentials and redirect URI.');
$infoUrl = 'https://graph.facebook.com/me?fields=id,name,email,picture&access_token=' . urlencode($token['access_token']);
$info = json_decode(file_get_contents($infoUrl), true);
if (empty($info['id']) || empty($info['email'])) die('Facebook did not return email. Add email permission and use an account with verified email.');
$avatar = $info['picture']['data']['url'] ?? '';
$user = upsert_oauth_user('facebook', $info['id'], $info['name'] ?? $info['email'], $info['email'], $avatar);
login_user($user, true);
header('Location: welcome.php'); exit;
?>
