<?php
// ============================================
// MCBÜ Web Scraper - Üniversite Bilgileri
// Bu dosyayı manuel veya cron ile çalıştırın
// ============================================

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Çıktı dizini
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}

// Scrape edilecek sayfalar
$pages = [
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/',
        'title' => 'Öğrenci İşleri Daire Başkanlığı',
        'category' => 'ogrenci_isleri'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/akademik-takvim/',
        'title' => 'Akademik Takvim',
        'category' => 'akademik_takvim'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/kayit-islemleri/',
        'title' => 'Kayıt İşlemleri',
        'category' => 'kayit'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/burs-islemleri/',
        'title' => 'Burs İşlemleri',
        'category' => 'burs'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/mezuniyet-islemleri/',
        'title' => 'Mezuniyet İşlemleri',
        'category' => 'mezuniyet'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/yatay-gecis/',
        'title' => 'Yatay Geçiş',
        'category' => 'yatay_gecis'
    ],
    [
        'url' => 'https://ogrenciisleri.mcbu.edu.tr/iletisim/',
        'title' => 'İletişim Bilgileri',
        'category' => 'iletisim'
    ],
    [
        'url' => 'https://www.mcbu.edu.tr/',
        'title' => 'MCBÜ Ana Sayfa',
        'category' => 'genel'
    ],
    [
        'url' => 'https://www.mcbu.edu.tr/hakkinda',
        'title' => 'MCBÜ Hakkında',
        'category' => 'genel'
    ]
];

// HTTP isteği yapan fonksiyon
function fetchPage($url) {
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept: text/html,application/xhtml+xml',
                'Accept-Language: tr-TR,tr;q=0.9'
            ],
            'timeout' => 30,
            'follow_location' => true,
            'ignore_errors' => true
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ];
    
    $context = stream_context_create($options);
    $html = @file_get_contents($url, false, $context);
    
    // HTTP durum kodunu kontrol et
    $httpCode = 0;
    if (isset($http_response_header[0])) {
        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header[0], $matches);
        $httpCode = (int)($matches[1] ?? 0);
    }
    
    if ($html === false || $httpCode !== 200) {
        return null;
    }
    
    return $html;
}

// HTML'den metin çıkaran fonksiyon
function extractText($html) {
    // Script ve style etiketlerini kaldır
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
    $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
    $html = preg_replace('/<nav\b[^>]*>(.*?)<\/nav>/is', '', $html);
    $html = preg_replace('/<footer\b[^>]*>(.*?)<\/footer>/is', '', $html);
    $html = preg_replace('/<header\b[^>]*>(.*?)<\/header>/is', '', $html);
    
    // HTML etiketlerini kaldır
    $text = strip_tags($html);
    
    // Fazla boşlukları temizle
    $text = preg_replace('/\s+/', ' ', $text);
    $text = preg_replace('/\n\s*\n/', "\n", $text);
    
    // Trim ve temizle
    $text = trim($text);
    
    return $text;
}

// Metni parçalara ayır (chunk)
function chunkText($text, $chunkSize = 500) {
    $chunks = [];
    $sentences = preg_split('/(?<=[.!?])\s+/', $text);
    $currentChunk = '';
    
    foreach ($sentences as $sentence) {
        if (strlen($currentChunk . ' ' . $sentence) > $chunkSize && !empty($currentChunk)) {
            $chunks[] = trim($currentChunk);
            $currentChunk = $sentence;
        } else {
            $currentChunk .= ' ' . $sentence;
        }
    }
    
    if (!empty(trim($currentChunk))) {
        $chunks[] = trim($currentChunk);
    }
    
    return $chunks;
}

// Anahtar kelimeleri çıkar
function extractKeywords($text) {
    $text = mb_strtolower($text, 'UTF-8');
    
    // Türkçe stop words
    $stopWords = ['ve', 'ile', 'için', 'bir', 'bu', 'da', 'de', 'den', 'dan', 'ne', 'mi', 
                  'mu', 'mü', 'mı', 'ya', 'veya', 'ama', 'ancak', 'gibi', 'kadar', 'daha',
                  'en', 'çok', 'az', 'var', 'yok', 'olan', 'olarak', 'her', 'tüm', 'bütün'];
    
    // Kelimeleri ayır
    preg_match_all('/\b[\p{L}]+\b/u', $text, $matches);
    $words = $matches[0];
    
    // Stop words'leri ve kısa kelimeleri filtrele
    $keywords = array_filter($words, function($word) use ($stopWords) {
        return mb_strlen($word, 'UTF-8') > 2 && !in_array($word, $stopWords);
    });
    
    // Frekansa göre sırala
    $freq = array_count_values($keywords);
    arsort($freq);
    
    return array_slice(array_keys($freq), 0, 20);
}

// Ana scraping işlemi
echo "MCBÜ Web Scraper başlatılıyor...\n\n";

$allContent = [];
$successCount = 0;
$failCount = 0;

foreach ($pages as $page) {
    echo "Çekiliyor: {$page['title']} ({$page['url']})...\n";
    
    $html = fetchPage($page['url']);
    
    if ($html === null) {
        echo "  ❌ Hata: Sayfa alınamadı\n";
        $failCount++;
        continue;
    }
    
    $text = extractText($html);
    
    if (strlen($text) < 100) {
        echo "  ⚠️ Uyarı: İçerik çok kısa, atlanıyor\n";
        $failCount++;
        continue;
    }
    
    $chunks = chunkText($text);
    $keywords = extractKeywords($text);
    
    foreach ($chunks as $index => $chunk) {
        if (strlen($chunk) > 50) {
            $allContent[] = [
                'id' => md5($page['url'] . '_' . $index),
                'url' => $page['url'],
                'title' => $page['title'],
                'category' => $page['category'],
                'content' => $chunk,
                'keywords' => $keywords,
                'scraped_at' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    echo "  ✅ Başarılı: " . count($chunks) . " parça çıkarıldı\n";
    $successCount++;
    
    // Rate limiting - siteye nazik ol
    sleep(1);
}

// JSON dosyasına kaydet
$outputFile = $dataDir . '/mcbu_content.json';
file_put_contents($outputFile, json_encode($allContent, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

echo "\n============================================\n";
echo "Scraping tamamlandı!\n";
echo "Başarılı: $successCount sayfa\n";
echo "Başarısız: $failCount sayfa\n";
echo "Toplam içerik parçası: " . count($allContent) . "\n";
echo "Kayıt dosyası: $outputFile\n";
echo "============================================\n";
