<?php
// ============================================
// Rate Limiter — IP bazlı saatlik istek sınırı
// Daha robust: proje dizininde saklanır, sunucu restartında silinmez
// ============================================

function checkRateLimit($ip) {
    $dataDir   = __DIR__ . '/data';
    $limitFile = $dataDir . '/rate_limits.json';
    $now       = time();
    $window    = 3600; // 1 saat (saniye)
    $ipHash    = md5($ip);

    // data dizini yoksa oluştur
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    // Tüm limitleri yükle
    $allData = [];
    if (file_exists($limitFile)) {
        $raw = file_get_contents($limitFile);
        $allData = json_decode($raw, true) ?: [];
    }

    // Bu IP'nin kaydını bul
    $ipData = $allData[$ipHash] ?? ['count' => 0, 'window_start' => $now];

    // Zaman penceresi dolmuşsa sıfırla
    if ($now - $ipData['window_start'] > $window) {
        $ipData = ['count' => 0, 'window_start' => $now];
    }

    if ($ipData['count'] >= MAX_REQUESTS_PER_HOUR) {
        return false;
    }

    $ipData['count']++;
    $allData[$ipHash] = $ipData;

    // Güncelle (file lock ile race condition önleme)
    $fp = fopen($limitFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        fwrite($fp, json_encode($allData));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    return true;
}