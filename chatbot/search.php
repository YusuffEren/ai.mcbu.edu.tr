<?php
// ============================================
// MCBÜ İçerik Arama Sistemi
// Keyword-based basit arama
// ============================================

// İçerik dosyasını yükle
function loadContent() {
    $file = __DIR__ . '/data/mcbu_content.json';
    
    if (!file_exists($file)) {
        return [];
    }
    
    $content = file_get_contents($file);
    return json_decode($content, true) ?: [];
}

// Türkçe karakterleri normalize et
function normalizeText($text) {
    // mb_strtolower yerine strtolower + strtr kullan (mbstring bağımsız)
    $text = strtolower($text);
    
    // Türkçe karakter dönüşümleri (arama için)
    $replacements = [
        'ı' => 'i', 'İ' => 'i',
        'ğ' => 'g', 'Ğ' => 'g',
        'ü' => 'u', 'Ü' => 'u',
        'ş' => 's', 'Ş' => 's',
        'ö' => 'o', 'Ö' => 'o',
        'ç' => 'c', 'Ç' => 'c'
    ];
    
    return strtr($text, $replacements);
}

// Sorgudan anahtar kelimeleri çıkar
function extractQueryKeywords($query) {
    $query = strtolower($query);
    
    // Türkçe stop words
    $stopWords = ['ve', 'ile', 'için', 'bir', 'bu', 'da', 'de', 'den', 'dan', 'ne', 'mi', 
                  'mu', 'mü', 'mı', 'ya', 'veya', 'ama', 'ancak', 'gibi', 'kadar', 'daha',
                  'en', 'çok', 'az', 'var', 'yok', 'olan', 'olarak', 'her', 'tüm', 'bütün',
                  'nasıl', 'nedir', 'nerede', 'hangi', 'kim', 'ne', 'kaç'];
    
    // Kelimeleri ayır
    preg_match_all('/\b[\p{L}]+\b/u', $query, $matches);
    $words = $matches[0];
    
    // Stop words'leri ve kısa kelimeleri filtrele
    $keywords = array_filter($words, function($word) use ($stopWords) {
        return strlen($word) > 2 && !in_array($word, $stopWords);
    });
    
    return array_values($keywords);
}

// Skor hesapla
function calculateScore($content, $queryKeywords) {
    $score = 0;
    $contentText = normalizeText($content['content']);
    $titleText = normalizeText($content['title']);
    $contentKeywords = array_map('normalizeText', $content['keywords'] ?? []);
    
    foreach ($queryKeywords as $keyword) {
        $normalizedKeyword = normalizeText($keyword);
        
        // Başlıkta eşleşme (yüksek puan)
        if (strpos($titleText, $normalizedKeyword) !== false) {
            $score += 10;
        }
        
        // Kayıtlı anahtar kelimelerde eşleşme
        if (in_array($normalizedKeyword, $contentKeywords)) {
            $score += 5;
        }
        
        // İçerikte eşleşme sayısı
        $count = substr_count($contentText, $normalizedKeyword);
        $score += min($count * 2, 10);
    }
    
    // Kategori bonusu (öğrenci işleri, kayıt vb. öncelikli)
    $priorityCategories = ['ogrenci_isleri', 'akademik_takvim', 'kayit', 'burs'];
    if (in_array($content['category'] ?? '', $priorityCategories)) {
        $score += 3;
    }
    
    return $score;
}

// Ana arama fonksiyonu
function searchContent($query, $limit = 3) {
    $allContent = loadContent();
    
    if (empty($allContent)) {
        return [];
    }
    
    $queryKeywords = extractQueryKeywords($query);
    
    if (empty($queryKeywords)) {
        return [];
    }
    
    // Her içerik parçası için skor hesapla
    $scored = [];
    foreach ($allContent as $content) {
        $score = calculateScore($content, $queryKeywords);
        if ($score > 0) {
            $scored[] = [
                'content' => $content,
                'score' => $score
            ];
        }
    }
    
    // Skora göre sırala
    usort($scored, function($a, $b) {
        return $b['score'] - $a['score'];
    });
    
    // En yüksek skorlu sonuçları döndür
    $results = array_slice($scored, 0, $limit);
    
    return array_map(function($item) {
        return $item['content'];
    }, $results);
}

// Sonuçları formatlı metin olarak döndür
function formatSearchResults($results) {
    if (empty($results)) {
        return '';
    }
    
    $formatted = [];
    foreach ($results as $result) {
        $formatted[] = "[{$result['title']}]\n{$result['content']}\nKaynak: {$result['url']}";
    }
    
    return implode("\n\n---\n\n", $formatted);
}

// Test için (doğrudan çalıştırılırsa)
if (php_sapi_name() === 'cli' && isset($argv[1])) {
    $query = implode(' ', array_slice($argv, 1));
    echo "Aranan: $query\n\n";
    
    $results = searchContent($query);
    
    if (empty($results)) {
        echo "Sonuç bulunamadı.\n";
    } else {
        echo formatSearchResults($results);
    }
}
