<?php
include 'config.php';
require 'oauth_config.php';
if (empty($_GET['code'])) die('Google login failed: no code returned.');
function post_form($url, $data) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query($data)]);
    $res = curl_exec($ch);
    if ($res === false) die('cURL error: ' . curl_error($ch));
    curl_close($ch);
    return json_decode($res, true);
}
$token = post_form('https://oauth2.googleapis.com/token', [
    'code'=>$_GET['code'], 'client_id'=>$GOOGLE_CLIENT_ID, 'client_secret'=>$GOOGLE_CLIENT_SECRET,
    'redirect_uri'=>$GOOGLE_REDIRECT_URI, 'grant_type'=>'authorization_code'
]);
if (empty($token['access_token'])) die('Google token error. Check oauth_config.php credentials and redirect URI.');
$ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HTTPHEADER=>['Authorization: Bearer ' . $token['access_token']]]);
$info = json_decode(curl_exec($ch), true); curl_close($ch);
if (empty($info['email']) || empty($info['sub'])) die('Google did not return email/profile.');
$user = upsert_oauth_user('google', $info['sub'], $info['name'] ?? $info['email'], $info['email'], $info['picture'] ?? '');
login_user($user, true);
header('Location: welcome.php'); exit;
?>
