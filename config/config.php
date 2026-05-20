<?php
declare(strict_types=1);

function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            if (!empty($key)) {
                putenv("$key=$value");
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}

$envPath = dirname(__DIR__) . '/.env';
loadEnv($envPath);

// OpenAI (غير مستخدم لكن نبقيه)
if (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', $_ENV['OPENAI_API_KEY'] ?? '');
}

// ✅ Gemini — هذا المهم
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', $_ENV['GEMINI_API_KEY'] ?? '');
}
if (!defined('GROQ_API_KEY')) {
    define('GROQ_API_KEY', $_ENV['GROQ_API_KEY'] ?? '');
}
