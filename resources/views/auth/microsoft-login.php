<?php
session_start();

$tenant_id     = 'df509e0b-5cf5-43e9-8394-be09380e7b7f'; 
$client_id     = '7e31fc3f-f792-4621-b5b2-75b7b7908cba'; 
$redirect_uri  = 'http://localhost:8000/auth/microsoft/callback'; 

$state = bin2hex(random_bytes(16));
$_SESSION['oauth2_state'] = $state;

$params = [
    'client_id'     => $client_id,
    'response_type' => 'code',
    'redirect_uri'  => $redirect_uri,
    'response_mode' => 'query',
    'scope'         => 'openid profile email User.Read',
    'state'         => $state
];

$auth_url = "https://login.microsoftonline.com/{$tenant_id}/oauth2/v2.0/authorize?" . http_build_query($params);

header("Location: " . $auth_url);
exit;