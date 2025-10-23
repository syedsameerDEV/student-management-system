<?php
require_once "../vendor/autoload.php";
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "YOUR_SECRET_KEY"; // change to a strong secret

// Generate JWT
function generateJWT($user_id) {
    global $secret_key;
    $payload = [
        "iss" => "http://localhost",
        "iat" => time(),
        "exp" => time() + 3600, // 1 hour
        "user_id" => $user_id
    ];
    return JWT::encode($payload, $secret_key, 'HS256');
}

// Verify JWT
function verifyJWT($jwt) {
    global $secret_key;
    try {
        $decoded = JWT::decode($jwt, new Key($secret_key, 'HS256'));
        return $decoded;
    } catch (Exception $e) {
        return false;
    }
}
?>
