<?php
/**
 * Imolites in Diaspora Social Club USA
 * Imo State News & Politics Visual Feed & Link Preview Aggregator API
 */
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

$cache_file = __DIR__ . '/data/imo_news_cache.json';
$cache_ttl  = 900; // 15 minutes
$force      = isset($_GET['refresh']) && $_GET['refresh'] === '1';

function fetch_urls_multi($urls, $timeout = 5, $max_bytes = 0) {
    $results = [];
    if (empty($urls)) return $results;

    if (function_exists('curl_multi_init')) {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($urls as $key => $url) {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 4,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ImolitesNewsBot/2.0; +https://imolites.org)',
                CURLOPT_SSL_VERIFYPEER => true
            ];
            if ($max_bytes > 0) {
                $opts[CURLOPT_RANGE] = '0-' . ($max_bytes - 1);
            }
            curl_setopt_array($ch, $opts);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }
        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running && curl_multi_select($mh, 0.25) === -1) {
                usleep(50000);
            }
        } while ($running && $status === CURLM_OK);

        foreach ($handles as $key => $ch) {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            $eff  = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            if ($body && $code >= 200 && $code < 400) {
                $results[$key] = ['body' => $body, 'final_url' => $eff ?: $urls[$key]];
            }
            curl_multi_remove_handle($mh, $ch);
            @curl_close($ch);
        }
        curl_multi_close($mh);
        return $results;
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => $timeout,
            'header'  => "User-Agent: Mozilla/5.0 (compatible; ImolitesNewsBot/2.0)\r\n"
        ]
    ]);
    foreach ($urls as $key => $url) {
        $out = @file_get_contents($url, false, $ctx);
        if ($out) {
            $results[$key] = ['body' => $out, 'final_url' => $url];
        }
    }
    return $results;
}

function is_imo_relevant($title, $summary, $feedImoScoped) {
    if ($feedImoScoped) return true;
    $hay = strtolower($title . ' ' . $summary);
    $terms = ['imo state', 'owerri', 'orlu', 'okigwe', 'uzodimma', 'mbaitoli', 'orodo', 'mbaise', 'ngor okpala', 'ohaji', 'oguta', 'ideato', 'nkwerre', 'ehime', 'ihitte', 'obowo', 'futo', 'imsu', 'imolites', 'imo govt', 'imo governor', 'imo assembly', 'imo police', 'imo residents'];
    foreach ($terms as $t) {
        if (strpos($hay, $t) !== false) return true;
    }
    return false;
}

function detect_publisher_domain($url, $sourceName) {
    $host = parse_url((string)$url, PHP_URL_HOST) ?: '';
    $host = strtolower(preg_replace('/^www\./i', '', $host));
    if ($host && strpos($host, 'news.google.') === false) {
        return $host;
    }
    $s = strtolower((string)$sourceName);
    $map = [
        'sun' => 'thesun.ng',
        'channels' => 'channelstv.com',
        'punch' => 'punchng.com',
        'vanguard' => 'vanguardngr.com',
        'daily post' => 'dailypost.ng',
        'dailypost' => 'dailypost.ng',
        'premium times' => 'premiumtimesng.com',
        'tvc' => 'tvcnews.tv',
        'nation' => 'thenationonlineng.net',
        'guardian' => 'guardian.ng',
        'thisday' => 'thisdaylive.com',
        'leadership' => 'leadership.ng',
        'arise' => 'arise.tv',
        'businessday' => 'businessday.ng',
        'tribune' => 'tribuneonlineng.com',
        'sahara' => 'saharareporters.com',
        'cable' => 'thecable.ng',
        'ripples' => 'ripplesnigeria.com',
        'youtube' => 'youtube.com'
    ];
    foreach ($map as $kw => $dom) {
        if (strpos($s, $kw) !== false) return $dom;
    }
    return '';
}

function detect_media_type($url, $sourceName, $title, $rawHtml) {
    $hay = strtolower($url . ' ' . $sourceName . ' ' . $title . ' ' . $rawHtml);
    if (strpos($hay, 'youtube.com') !== false || strpos($hay, 'youtu.be') !== false ||
        strpos($hay, 'channelstv') !== false || strpos($hay, 'channels television') !== false ||
        strpos($hay, 'tvc news') !== false || strpos($hay, 'tvcnews.tv') !== false ||
        strpos($hay, 'arise news') !== false || strpos($hay, 'arise.tv') !== false ||
        preg_match('/\b(watch|video|tv report|livestream)\b/i', $title)) {
        return 'video';
    }
    return 'article';
}

function extract_youtube_thumb($text) {
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', (string)$text, $m)) {
        return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
    }
    return '';
}

function is_valid_article_image($imgUrl) {
    $u = trim((string)$imgUrl);
    if (!preg_match('/^https?:\/\//i', $u)) return false;
    if (preg_match('/(1x1|pixel|spacer|gravatar|emoji|smilies|feedburner|doubleclick|googleusercontent\.com\/.*\=s\d{2}-c)/i', $u)) {
        return false;
    }
    return true;
}

function extract_rss_item_image($item, $namespaces, $descRaw, $contentRaw) {
    // 1. media:content / media:thumbnail
    if (!empty($namespaces['media'])) {
        $media = $item->children($namespaces['media']);
        if (isset($media->content)) {
            foreach ($media->content as $mc) {
                $attrs = $mc->attributes();
                $url = (string)($attrs['url'] ?? '');
                $medium = strtolower((string)($attrs['medium'] ?? ''));
                $type = strtolower((string)($attrs['type'] ?? ''));
                if ($url && ($medium === '' || $medium === 'image' || strpos($type, 'image') !== false) && is_valid_article_image($url)) {
                    return $url;
                }
            }
        }
        if (isset($media->thumbnail)) {
            $attrs = $media->thumbnail->attributes();
            $url = (string)($attrs['url'] ?? '');
            if ($url && is_valid_article_image($url)) return $url;
        }
    }

    // 2. enclosure
    if (isset($item->enclosure)) {
        $attrs = $item->enclosure->attributes();
        $url = (string)($attrs['url'] ?? '');
        $type = strtolower((string)($attrs['type'] ?? ''));
        if ($url && ($type === '' || strpos($type, 'image') !== false) && is_valid_article_image($url)) {
            return $url;
        }
    }

    // 3. YouTube thumbnail from link/desc/content
    $yt = extract_youtube_thumb((string)$item->link . ' ' . $contentRaw . ' ' . $descRaw);
    if ($yt) return $yt;

    // 4. First <img> src inside content:encoded or description
    foreach ([$contentRaw, $descRaw] as $html) {
        if ($html && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m)) {
            $cand = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (is_valid_article_image($cand)) return $cand;
        }
    }

    return '';
}

function extract_og_image_from_html($html) {
    $patterns = [
        '/<meta[^>]+property=["\']og:image(?::secure_url)?["\'][^>]+content=["\']([^"\']+)["\']/i',
        '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image(?::secure_url)?["\']/i',
        '/<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']/i',
        '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']twitter:image["\']/i'
    ];
    foreach ($patterns as $pat) {
        if (preg_match($pat, (string)$html, $m)) {
            $img = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (is_valid_article_image($img)) return $img;
        }
    }
    return '';
}

function classify_imo_article($title, $summary) {
    $hay = strtolower($title . ' ' . $summary);
    $polWords = ['uzodimma', 'governor', 'house of assembly', 'election', 'inec', 'apc', 'pdp', 'labour party', 'tribunal', 'senate', 'minister', 'commissioner', 'government house', 'cabinet', 'lawmaker', 'speaker', 'political', 'politics', 'lga', 'bill', 'judgment', 'supreme court', 'policy', 'civic'];
    foreach ($polWords as $w) {
        if (strpos($hay, $w) !== false) return 'politics';
    }
    $ecoWords = ['road', 'infrastructure', 'airport', 'power', 'electricity', 'gas', 'oil', 'orashi', 'investment', 'economy', 'budget', 'contract', 'market', 'tech', 'business', 'hospital', 'university', 'futo', 'imsu', 'water', 'bridge', 'flyover', 'skillup'];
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
    $txt = preg_replace('/The post .* appeared first on .*$/i', '', $txt);
    if (strlen($txt) > 210) {
        $txt = substr(trim($txt), 0, 207) . '...';
    }
    return trim($txt);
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

// Mix of direct Imo State tag feeds (with rich WordPress article thumbnails), filtered top Nigerian dailies (The Sun, Channels, Vanguard, Daily Post, Punch), and Google News Imo queries
$feedConfigs = [
    ['url' => 'https://thesun.ng/tag/imo-state/feed/',                                                                 'imo' => true,  'source' => 'The Sun Nigeria'],
    ['url' => 'https://dailypost.ng/tag/imo-state/feed/',                                                             'imo' => true,  'source' => 'Daily Post Nigeria'],
    ['url' => 'https://www.vanguardngr.com/tag/imo-state/feed/',                                                      'imo' => true,  'source' => 'Vanguard News'],
    ['url' => 'https://www.channelstv.com/tag/imo-state/feed/',                                                       'imo' => true,  'source' => 'Channels TV'],
    ['url' => 'https://thesun.ng/feed/',                                                                              'imo' => false, 'source' => 'The Sun Nigeria'],
    ['url' => 'https://dailypost.ng/feed/',                                                                          'imo' => false, 'source' => 'Daily Post Nigeria'],
    ['url' => 'https://www.channelstv.com/feed/',                                                                     'imo' => false, 'source' => 'Channels TV'],
    ['url' => 'https://www.vanguardngr.com/feed/',                                                                    'imo' => false, 'source' => 'Vanguard News'],
    ['url' => 'https://rss.punchng.com/v1/category/latest_news',                                                      'imo' => false, 'source' => 'Punch Newspapers'],
    ['url' => 'https://news.google.com/rss/search?q=Imo+State+politics+OR+government+OR+Uzodimma&hl=en-NG&gl=NG&ceid=NG:en', 'imo' => true, 'source' => ''],
    ['url' => 'https://news.google.com/rss/search?q=%22Imo+State%22+OR+%22Owerri%22+Nigeria+news&hl=en-NG&gl=NG&ceid=NG:en', 'imo' => true, 'source' => '']
];

$feedUrls = array_column($feedConfigs, 'url');
$fetchedFeeds = fetch_urls_multi($feedUrls, 5);

$articles = [];
$seenKeys = [];

@libxml_use_internal_errors(true);
foreach ($feedConfigs as $idx => $cfg) {
    $xmlStr = $fetchedFeeds[$idx]['body'] ?? '';
    if (!$xmlStr) continue;
    $xml = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NOERROR);
    if (!$xml || !isset($xml->channel->item)) continue;

    $namespaces = $xml->getNamespaces(true);
    foreach ($xml->channel->item as $item) {
        $title = trim(html_entity_decode((string)$item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $link  = trim((string)$item->link);
        if (!$title || !$link) continue;

        $source = $cfg['source'];
        if (!$source && isset($item->source)) {
            $source = trim((string)$item->source);
        }
        if (!$source) $source = 'Imo State Desk';

        $cleanTitle = $title;
        if ($source && preg_match('/\s+-\s+' . preg_quote($source, '/') . '$/i', $cleanTitle)) {
            $cleanTitle = trim(preg_replace('/\s+-\s+' . preg_quote($source, '/') . '$/i', '', $cleanTitle));
        }

        $descRaw = (string)$item->description;
        $contentRaw = '';
        if (!empty($namespaces['content'])) {
            $contentChildren = $item->children($namespaces['content']);
            $contentRaw = (string)($contentChildren->encoded ?? '');
        }
        $summary = clean_summary_text($contentRaw ?: $descRaw);
        if (!is_imo_relevant($cleanTitle, $summary, $cfg['imo'])) continue;

        $dedupKey = preg_replace('/[^a-z0-9]/', '', strtolower($cleanTitle));
        if (!$dedupKey || isset($seenKeys[$dedupKey])) continue;
        $seenKeys[$dedupKey] = true;

        $pubRaw = trim((string)$item->pubDate);
        $ts = $pubRaw ? (strtotime($pubRaw) ?: time()) : time();
        $img = extract_rss_item_image($item, $namespaces, $descRaw, $contentRaw);
        $domain = detect_publisher_domain($link, $source);
        $mediaType = detect_media_type($link, $source, $cleanTitle, $descRaw . ' ' . $contentRaw);

        if ($summary === '' || strcasecmp($summary, $cleanTitle) === 0 || strpos(strtolower($summary), strtolower($cleanTitle)) === 0) {
            $summary = "Report from {$source} covering latest developments in Imo State and the diaspora.";
        }

        $articles[] = [
            'title'      => $cleanTitle,
            'link'       => $link,
            'source'     => $source,
            'domain'     => $domain,
            'image'      => $img,
            'media_type' => $mediaType,
            'category'   => classify_imo_article($cleanTitle, $summary),
            'summary'    => $summary,
            'pubDate'    => date('M j, Y · g:i A', $ts),
            'timestamp'  => $ts
        ];
    }
}
@libxml_clear_errors();

usort($articles, function($a, $b) {
    // Prefer rich articles with pictures slightly among equal dates, while preserving chronological freshness
    return ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0);
});
if (count($articles) > 45) {
    $articles = array_slice($articles, 0, 45);
}

// Fast OpenGraph thumbnail resolver for up to 12 direct articles that lacked a thumbnail in RSS XML
$ogTargets = [];
foreach ($articles as $i => $art) {
    if (empty($art['image']) && strpos($art['link'], 'news.google.') === false) {
        $ogTargets[$i] = $art['link'];
        if (count($ogTargets) >= 12) break;
    }
}
if (!empty($ogTargets)) {
    $ogPages = fetch_urls_multi($ogTargets, 3, 40960);
    foreach ($ogPages as $i => $pageData) {
        $foundImg = extract_og_image_from_html($pageData['body']);
        if ($foundImg) {
            $articles[$i]['image'] = $foundImg;
        }
    }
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
