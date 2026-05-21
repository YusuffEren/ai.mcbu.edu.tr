<?php
// ============================================
// MCBÜ İnovasyon Atölyesi Chatbot - Ayarlar
// Bu dosyayı asla public erişime açmayın!
// ============================================

// .env dosyasını yükle
function loadEnv($path) {
    if (!file_exists($path)) {
        return false;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos(trim($line), '//') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!empty($key)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }
    }
    return true;
}

// .env dosyasını yükle (config.php ile aynı dizinde)
loadEnv(__DIR__ . '/.env');

// Groq API Anahtarınız — groq.com'dan alın
$envKey = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? '');
if (empty($envKey)) {
    die('API anahtarı tanımlanmamış. .env dosyasını kontrol edin.');
}
define('GROQ_API_KEY', $envKey);

// Groq API Endpoint
define('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions');

// Kullanılacak model (Türkçe için en iyi seçenek)
define('MODEL', 'llama-3.3-70b-versatile');

// IP başına saatlik maksimum istek sayısı (maliyet kontrolü)
$envMaxReq = getenv('MAX_REQUESTS_PER_HOUR') ?: ($_ENV['MAX_REQUESTS_PER_HOUR'] ?? 100);
define('MAX_REQUESTS_PER_HOUR', (int)$envMaxReq);

// Maksimum mesaj uzunluğu (karakter)
$envMaxLen = getenv('MAX_MESSAGE_LENGTH') ?: ($_ENV['MAX_MESSAGE_LENGTH'] ?? 400);
define('MAX_MESSAGE_LENGTH', (int)$envMaxLen);

// Çalışma ortamı: 'development' veya 'production'
$envEnv = getenv('ENVIRONMENT') ?: ($_ENV['ENVIRONMENT'] ?? 'production');
define('ENVIRONMENT', $envEnv);

// Production'da SSL doğrulama açık, development'ta isteğe bağlı
$envSsl = getenv('SSL_VERIFY') ?: ($_ENV['SSL_VERIFY'] ?? 'true');
define('SSL_VERIFY', strtolower($envSsl) === 'true' || $envSsl === '1');
