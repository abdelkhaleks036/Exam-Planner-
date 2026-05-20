<?php
$host = 'localhost';
$dbname = 'exam_planner1';
$username = 'root';  // ton user MySQL (par défaut root sur XAMPP)
$password = '';      // mot de passe (vide par défaut)
define('ANTHROPIC_API_KEY', 'sk-ant-xxxxx xxxxxxxxxxx');

// Chatbase configuration
define('CHATBASE_SECRET', '3jjwk50d4pt31j97v6jfizo8o249tmyv'); // Replace with your actual secret
define('CHATBASE_BOT_ID', '3jjwk50d4pt31j97v6jfizo8o249tmyv');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Function to generate JWT token for Chatbase
function generateChatbaseToken($user) {
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload = json_encode([
        'user_id' => $user['id'],
        'email' => $user['email'],
        'iat' => time(),
        'exp' => time() + 3600 // 1 hour
    ]);

    $headerEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $payloadEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

    $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, CHATBASE_SECRET, true);
    $signatureEncoded = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

    return $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
}
?>