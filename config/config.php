<?php
declare(strict_types=1);

// ─── Fuseau horaire Maroc ───
date_default_timezone_set('Africa/Casablanca');

function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) return; 
    foreach ($lines as $line) {
        $line = trim($line);      
        if ($line === '' || strpos($line, '#') === 0) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key   = trim($parts[0]);
            $value = trim($parts[1]);
            $value = trim($value, "\"'");    
            if ($key !== '') {
                putenv("$key=$value");
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

$envPath = dirname(__DIR__) . '/.env';
loadEnv($envPath);

if (!defined('GROQ_API_KEY')) {
    define('GROQ_API_KEY', $_ENV['GROQ_API_KEY'] ?? '');
}