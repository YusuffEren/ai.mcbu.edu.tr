<?php
// ============================================
// MCBÜ Chatbot - Otomatik Güncelleme Sistemi
// Ayda bir kez scraper'ı otomatik çalıştırır
// ============================================

define('UPDATE_INTERVAL_DAYS', 30); // Güncelleme aralığı (gün)
define('LAST_UPDATE_FILE', __DIR__ . '/data/last_update.txt');

/**
 * Son güncelleme tarihini kontrol et
 * @return bool Güncelleme gerekli mi?
 */
function needsUpdate() {
    // data klasörü yoksa oluştur
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }
    
    // İlk çalıştırma - dosya yoksa güncelleme gerekli
    if (!file_exists(LAST_UPDATE_FILE)) {
        return true;
    }
    
    // Son güncelleme tarihini oku
    $lastUpdate = (int) file_get_contents(LAST_UPDATE_FILE);
    
    // Geçen süreyi hesapla
    $daysSinceUpdate = (time() - $lastUpdate) / (60 * 60 * 24);
    
    return $daysSinceUpdate >= UPDATE_INTERVAL_DAYS;
}

/**
 * Güncelleme tarihini kaydet
 */
function markUpdated() {
    file_put_contents(LAST_UPDATE_FILE, time(), LOCK_EX);
}

/**
 * Son güncelleme bilgisini al
 * @return array
 */
function getUpdateInfo() {
    if (!file_exists(LAST_UPDATE_FILE)) {
        return [
            'last_update' => null,
            'next_update' => 'Henüz güncelleme yapılmadı',
            'days_remaining' => 0
        ];
    }
    
    $lastUpdate = (int) file_get_contents(LAST_UPDATE_FILE);
    $nextUpdate = $lastUpdate + (UPDATE_INTERVAL_DAYS * 24 * 60 * 60);
    $daysRemaining = max(0, ceil(($nextUpdate - time()) / (60 * 60 * 24)));
    
    return [
        'last_update' => date('Y-m-d H:i:s', $lastUpdate),
        'next_update' => date('Y-m-d H:i:s', $nextUpdate),
        'days_remaining' => $daysRemaining
    ];
}

/**
 * Scraper'ı arka planda çalıştır (non-blocking)
 */
function runScraperAsync() {
    $scraperPath = __DIR__ . '/scraper.php';
    
    // Windows için
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        pclose(popen('start /B php "' . $scraperPath . '"', 'r'));
    } 
    // Linux/Mac için
    else {
        exec('php "' . $scraperPath . '" > /dev/null 2>&1 &');
    }
}

/**
 * Senkron olarak scraper'ı çalıştır
 */
function runScraperSync() {
    $scraperPath = __DIR__ . '/scraper.php';
    
    ob_start();
    include $scraperPath;
    $output = ob_get_clean();
    
    return $output;
}

/**
 * Güncelleme gerekiyorsa otomatik çalıştır
 * @param bool $async Arka planda çalıştır
 * @return bool Güncelleme başlatıldı mı?
 */
function checkAndUpdate($async = true) {
    if (!needsUpdate()) {
        return false;
    }
    
    // Güncelleme tarihini hemen işaretle (tekrar tetiklemeyi önle)
    markUpdated();
    
    if ($async) {
        runScraperAsync();
    } else {
        runScraperSync();
    }
    
    return true;
}

// Doğrudan çalıştırılırsa bilgi göster
if (php_sapi_name() === 'cli' || 
    (isset($_GET['action']) && $_GET['action'] === 'status')) {
    
    $info = getUpdateInfo();
    
    if (php_sapi_name() === 'cli') {
        echo "=== MCBÜ Chatbot Güncelleme Durumu ===\n";
        echo "Son güncelleme: " . ($info['last_update'] ?? 'Hiç') . "\n";
        echo "Sonraki güncelleme: " . $info['next_update'] . "\n";
        echo "Kalan gün: " . $info['days_remaining'] . "\n";
        echo "Güncelleme gerekli mi: " . (needsUpdate() ? 'EVET' : 'HAYIR') . "\n";
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'ok',
            'needs_update' => needsUpdate(),
            'info' => $info
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}

// Manuel güncelleme tetikleme
if (isset($_GET['action']) && $_GET['action'] === 'force_update') {
    header('Content-Type: application/json');
    
    markUpdated();
    runScraperAsync();
    
    echo json_encode([
        'status' => 'ok',
        'message' => 'Güncelleme başlatıldı'
    ], JSON_UNESCAPED_UNICODE);
}
