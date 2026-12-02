<?php
/**
 * Imolites in Diaspora Social Club USA
 * Imo State News & Politics Live Feed Aggregator API
 */
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

$cache_file = __DIR__ . '/data/imo_news_cache.json';
$cache_ttl  = 900; // 15 minutes
$force      = isset($_GET['refresh']) && $_GET['refresh'] === '1';

function fetch_rss_xml($url) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ImolitesNewsBot/1.0; +https://imolites.org)',
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        $out  = @curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);
        if ($out && $code >= 200 && $code < 400) {
            return $out;
        }
    }
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 6,
            'header'  => "User-Agent: Mozilla/5.0 (compatible; ImolitesNewsBot/1.0)\r\n"
        ]
    ]);
    $out = @file_get_contents($url, false, $ctx);
    return $out ?: '';
}

function classify_imo_article($title, $summary) {
    $hay = strtolower($title . ' ' . $summary);
    $polWords = ['uzodimma', 'governor', 'house of assembly', 'election', 'inec', 'apc', 'pdp', 'labour party', 'tribunal', 'senate', 'minister', 'commissioner', 'government house', 'cabinet', 'lawmaker', 'speaker', 'political', 'politics', 'lga', 'bill', 'judgment', 'supreme court', 'policy', 'civic'];
    foreach ($polWords as $w) {
        if (strpos($hay, $w) !== false) return 'politics';
    }
    $ecoWords = ['road', 'infrastructure', 'airport', 'power', 'electricity', 'gas', 'oil', 'orashi', 'investment', 'economy', 'budget', 'contract', 'market', 'tech', 'business', 'hospital', 'university', 'futo', 'imsu', 'water', 'bridge'];
    foreach ($ecoWords as $w) {
        if (strpos($hay, $w) !== false) return 'economy';
    }
    $comWords = ['orlu', 'okigwe', 'owerri', 'mbaitoli', 'orodo', 'ehime', 'mbaise', 'ngor okpala', 'ohaji', 'oguta', 'eze', 'traditional', 'community', 'town union', 'cultural', 'festival', 'diaspora', 'security', 'police', 'youth', 'education', 'school'];
    foreach ($comWords as $w) {
        if (strpos($hay, $w) !== false) return 'community';
    }
    return 'politics';
}

function clean_summary_text($html) {
    $txt = html_entity_decode(strip_tags((string)$html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $txt = trim(preg_replace('/\s+/', ' ', $txt));
    if (strlen($txt) > 220) {
        $txt = substr($txt, 0, 217) . '...';
    }
    return $txt;
}

function load_cached_news($cache_file) {
    if (!file_exists($cache_file)) return null;
    $raw = @file_get_contents($cache_file);
    $dec = $raw ? json_decode($raw, true) : null;
    return is_array($dec) ? $dec : null;
}

$cached = load_cached_news($cache_file);
if (!$force && $cached && !empty($cached['articles']) && (time() - intval($cached['updated_at'] ?? 0) < $cache_ttl)) {
    echo json_encode([
        'success'    => true,
        'cached'     => true,
        'updated_at' => $cached['updated_at'],
        'articles'   => $cached['articles']
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$feeds = [
    'https://news.google.com/rss/search?q=Imo+State+politics+OR+government+OR+Uzodimma&hl=en-NG&gl=NG&ceid=NG:en',
    'https://news.google.com/rss/search?q=%22Imo+State%22+OR+%22Owerri%22+Nigeria+news&hl=en-NG&gl=NG&ceid=NG:en',
    'https://news.google.com/rss/search?q=Owerri+OR+Orlu+OR+Okigwe+Imo+State&hl=en-NG&gl=NG&ceid=NG:en'
];

$articles = [];
$seenKeys = [];

@libxml_use_internal_errors(true);
foreach ($feeds as $feedUrl) {
    $xmlStr = fetch_rss_xml($feedUrl);
    if (!$xmlStr) continue;
    $xml = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NOERROR);
    if (!$xml || !isset($xml->channel->item)) continue;

    foreach ($xml->channel->item as $item) {
        $title = trim(html_entity_decode((string)$item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $link  = trim((string)$item->link);
        if (!$title || !$link) continue;

        $source = 'Imo News Wire';
        if (isset($item->source)) {
            $s = trim((string)$item->source);
            if ($s !== '') $source = $s;
        }
        // Strip trailing " - Source Name" added by Google News titles
        $cleanTitle = $title;
        if ($source && preg_match('/\s+-\s+' . preg_quote($source, '/') . '$/i', $cleanTitle)) {
            $cleanTitle = trim(preg_replace('/\s+-\s+' . preg_quote($source, '/') . '$/i', '', $cleanTitle));
        }

        $dedupKey = preg_replace('/[^a-z0-9]/', '', strtolower($cleanTitle));
        if (!$dedupKey || isset($seenKeys[$dedupKey])) continue;
        $seenKeys[$dedupKey] = true;

        $pubRaw = trim((string)$item->pubDate);
        $ts = $pubRaw ? (strtotime($pubRaw) ?: time()) : time();
        $summary = clean_summary_text((string)$item->description);
        if ($summary === '' || strcasecmp($summary, $cleanTitle) === 0 || strpos(strtolower($summary), strtolower($cleanTitle)) === 0) {
            $summary = "Latest coverage from {$source} on developments affecting Imo State and residents across the 27 LGAs.";
        }

        $articles[] = [
            'title'     => $cleanTitle,
            'link'      => $link,
            'source'    => $source,
            'category'  => classify_imo_article($cleanTitle, $summary),
            'summary'   => $summary,
            'pubDate'   => date('M j, Y · g:i A', $ts),
            'timestamp' => $ts
        ];
    }
}
@libxml_clear_errors();

usort($articles, function($a, $b) {
    return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
});
if (count($articles) > 45) {
    $articles = array_slice($articles, 0, 45);
}

if (!empty($articles)) {
    @file_put_contents($cache_file, json_encode([
        'updated_at' => time(),
        'articles'   => $articles
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
} elseif ($cached && !empty($cached['articles'])) {
    $articles = $cached['articles'];
}

echo json_encode([
    'success'    => true,
    'cached'     => false,
    'updated_at' => time(),
    'articles'   => $articles
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
