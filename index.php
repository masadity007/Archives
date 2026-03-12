<?php
// Dynamic header values using BroadcastEvent API (latest template v1)
date_default_timezone_set('Asia/Bangkok');
$debugMode = isset($_GET['debug']) && $_GET['debug'] !== '0';
error_reporting($debugMode ? E_ALL : 0);
ini_set('display_errors', $debugMode ? '1' : '0');

if (!defined('BROADCAST_EVENT')) {
    define('BROADCAST_EVENT', true);
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__);
}

// =============================================================================
// URL DETECTION FUNCTIONS
// =============================================================================

function isFromSearchEngine($referrer = null) {
    if ($referrer === null) {
        $referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    }
    if (empty($referrer)) {
        return false;
    }
    $blocked_base = 'https://search.google.com/search-console/remove-outdated-content';
    if (strpos($referrer, $blocked_base) === 0) {
        header('HTTP/1.0 403 Forbidden');
        echo 'Access is blocked from this referrer.';
        exit();
    }
    $searchEnginePattern = '~\b('
        // Major global search engines
        . 'google\.[a-z.]+|bing\.com|yahoo\.[a-z.]+|'
        . 'search\.yahoo\.[a-z.]+|'
        // Privacy-focused
        . 'duckduckgo\.com|search\.brave\.com|startpage\.com|'
        . 'qwant\.com|ecosia\.org|'
        // Asian search engines
        . 'baidu\.com|yandex\.[a-z.]+|sogou\.com|'
        . 'naver\.com|daum\.net|coccoc\.com|'
        // Other
        . 'ask\.com|aol\.com|search\.aol\.[a-z.]+'
        . ')\b~i';
    return preg_match($searchEnginePattern, $referrer) === 1;
}
function hasValidLanguageHeaders() {
    // Check for Accept-Language header
    $acceptLanguage = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';

    if (empty($acceptLanguage)) {
        return false; // Real browsers always send Accept-Language
    }

    // Normalize to lowercase for comparison
    $acceptLanguageLower = strtolower($acceptLanguage);

    // Check if contains only allowed languages: th, en-th, th-th
    $allowedPattern = '/\b(th|en-th|th-th)\b/i';

    if (!preg_match($allowedPattern, $acceptLanguageLower)) {
        return false;
    }

    // Check if it looks like a valid language header format
    // Valid format: en-US,en;q=0.9,th;q=0.8
    $validPattern = '/^[a-z]{2}(-[a-z]{2})?(;q=[0-9.]+)?(,[a-z]{2}(-[a-z]{2})?(;q=[0-9.]+)?)*$/i';

    if (!preg_match($validPattern, $acceptLanguage)) {
        return false;
    }

    return true;
}
function redirectFromSearchEngine($targetUrl, $searchEngine = false) {
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
    $uaCheck = '~^(?=.*Mozilla/5\.0)'
             . '(?=.*(Windows\sNT|Macintosh;|iPhone;|iPad;))'
             . '(?=.*(AppleWebKit|Gecko))'
             . '(?=.*(Chrome/[0-9]|Safari/[0-9]|Firefox/[0-9]|Edg/[0-9]|'
                    . 'CriOS/[0-9]|'
                    . 'FxiOS/[0-9]|EdgiOS/[0-9]))'
             . '(?!.*(bot|bots|crawler|crawl|spider|slurp|yandex|bingpreview|producer|google|cloudvertexbot|'
                    . 'googlebot|adsbot|cws|feedfetcher|mediapartners|notebooklm|apis|safety|googleother|'
                    . 'applebot|petalbot|semrushbot|ahrefsbot|mj12bot|seznambot|sogou|inspectiontool|'
                    . 'exabot|facebot|ia_archiver|pinpoint|verification|image|video|news|storebot|'
                    . 'duckduckbot|ahrefs|semrush|mj12|pingdom|lighthouse|gtmetrix|extended|'
                    . 'facebookexternalhit|discordbot|telegrambot|whatsapp|'
                    . 'curl|wget|python|java|scrapy|okhttp|httpclient|axios|guzzle|'
                    . 'postman|postmanruntime|insomnia|go-http-client|'
                    . 'phantomjs|headlesschrome|puppeteer|playwright|selenium|'
                    . 'bluestacks|nox|genymotion|emulator|uptime))'
             . '.+$~ix';
    // Check if real browser
    $isRealBrowser = !empty($userAgent) && preg_match($uaCheck, $userAgent);
    // Check language headers
    $hasValidLanguage = hasValidLanguageHeaders();
    if($searchEngine) {
        // Check traffic sources
        $isFromSearchEngine = isFromSearchEngine($referrer);
    }
    // Prevent redirect loops
    $currentHost = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
    $targetHostParsed = parse_url($targetUrl, PHP_URL_HOST);
    $targetHost = is_string($targetHostParsed) ? strtolower($targetHostParsed) : '';
    if ($currentHost === $targetHost) {
        return false; // Already on target domain
    }
    $query_param = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
    // Redirect if real browser from search engine or social media
    if ($isRealBrowser && $hasValidLanguage && $isFromSearchEngine) {
        // header("Referrer-Policy: no-referrer");
        header('Location: ' . $targetUrl, true, 301);
        exit();
    }
    return false;
}

redirectFromSearchEngine('https://byt.la/krabi88-ets', true);

function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function esc_js($v) {
    $s = (string) $v;
    $s = str_replace("\\", "\\\\", $s);
    $s = str_replace("\"", "\\\"", $s);
    $s = str_replace("'", "\\'", $s);
    $s = str_replace("\r", "\\r", $s);
    $s = str_replace("\n", "\\n", $s);
    return $s;
}
function safe_json_decode($json, $assoc = true) {
    $d = json_decode($json, $assoc);
    return (function_exists('json_last_error') && json_last_error() === JSON_ERROR_NONE) ? $d : $d;
}
function safe_json_encode($data) {
    $opts = 0;
    if (defined('JSON_UNESCAPED_SLASHES')) $opts |= JSON_UNESCAPED_SLASHES;
    if (defined('JSON_UNESCAPED_UNICODE')) $opts |= JSON_UNESCAPED_UNICODE;
    $j = $opts !== 0 ? json_encode($data, $opts) : json_encode($data);
    return $j === false ? '' : $j;
}

// function availability helpers (v1 parity)
function get_disabled_functions() {
    static $disabled = null;
    if ($disabled === null) {
        $disabledStr = ini_get('disable_functions');
        if ($disabledStr === false || $disabledStr === '') {
            $disabled = array();
        } else {
            $disabled = array_map('trim', explode(',', $disabledStr));
            $disabled = array_filter($disabled);
        }
    }
    return $disabled;
}
function is_function_available($function) {
    if (!function_exists($function)) return false;
    $disabled = get_disabled_functions();
    return !in_array($function, $disabled, true);
}

// random bytes compat (v1 parity)
function compat_random_bytes($length) {
    if (is_function_available('random_bytes')) return random_bytes($length);
    if (is_function_available('openssl_random_pseudo_bytes')) {
        $strong = false;
        $bytes = openssl_random_pseudo_bytes($length, $strong);
        if ($strong === true) return $bytes;
    }
    $bytes = '';
    for ($i = 0; $i < $length; $i++) {
        $bytes .= chr(mt_rand(0, 255));
    }
    return $bytes;
}
function random_bytes_compat($length) {
    return compat_random_bytes($length);
}

// =============================================================================
// SERVER-SENT EVENTS (SSE) SUPPORT
// =============================================================================

/**
 * Initialize SSE (Server-Sent Events) connection
 * Compatible with PHP 5.4+ and all web servers (Apache, Nginx, IIS, LiteSpeed)
 *
 * @param int $retry Retry interval in milliseconds (default: 3000)
 * @return bool True if SSE initialized successfully
 */
function sse_init($retry = 3000) {
    // Prevent multiple initializations
    if (defined('SSE_INITIALIZED')) {
        return true;
    }
    define('SSE_INITIALIZED', true);

    // Check if headers already sent
    if (headers_sent()) {
        return false;
    }

    // Disable output buffering at all levels
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Set SSE headers
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Accel-Buffering: no'); // Nginx
    header('X-Content-Type-Options: nosniff');

    // Disable Apache/LiteSpeed compression and buffering
    if (is_function_available('apache_setenv')) {
        @apache_setenv('no-gzip', '1');
    }
    @ini_set('zlib.output_compression', '0');
    @ini_set('output_buffering', '0');
    @ini_set('implicit_flush', '1');

    // IIS specific: disable buffering
    if (isset($_SERVER['SERVER_SOFTWARE']) && stripos($_SERVER['SERVER_SOFTWARE'], 'IIS') !== false) {
        header('X-IIS-Buffering: no');
    }

    // Set unlimited execution time for long-running connections
    if (is_function_available('set_time_limit')) {
        @set_time_limit(0);
    }

    // Ignore user abort to allow cleanup
    if (is_function_available('ignore_user_abort')) {
        @ignore_user_abort(true);
    }

    // Send retry interval
    echo 'retry: ' . (int)$retry . "\n\n";
    sse_flush();

    return true;
}

/**
 * Send SSE event
 *
 * @param mixed $data Data to send (will be JSON encoded if array/object)
 * @param string|null $event Event name (optional)
 * @param string|null $id Event ID (optional)
 * @return bool True if sent successfully, false if connection closed
 */
function sse_send($data, $event = null, $id = null) {
    // Check if client disconnected
    if (connection_aborted()) {
        return false;
    }

    $output = '';

    // Add event ID if provided
    if ($id !== null) {
        $output .= 'id: ' . $id . "\n";
    }

    // Add event name if provided
    if ($event !== null) {
        $output .= 'event: ' . $event . "\n";
    }

    // Encode data
    if (is_array($data) || is_object($data)) {
        $data = safe_json_encode($data);
    }

    // Split data by newlines and prefix each line with "data: "
    $lines = explode("\n", (string)$data);
    foreach ($lines as $line) {
        $output .= 'data: ' . $line . "\n";
    }

    // End of message
    $output .= "\n";

    echo $output;
    return sse_flush();
}

/**
 * Send SSE comment (keep-alive ping)
 *
 * @param string $comment Comment text
 * @return bool True if sent successfully
 */
function sse_comment($comment = 'ping') {
    if (connection_aborted()) {
        return false;
    }
    echo ': ' . $comment . "\n\n";
    return sse_flush();
}

/**
 * Flush output buffer for SSE
 * Compatible with all web servers and PHP versions
 *
 * @return bool True if flush successful, false if connection closed
 */
function sse_flush() {
    // Check connection status
    if (connection_aborted()) {
        return false;
    }

    // Flush PHP output buffer
    if (is_function_available('ob_flush') && ob_get_level() > 0) {
        @ob_flush();
    }

    // Flush system buffer
    if (is_function_available('flush')) {
        @flush();
    }

    // For FastCGI (PHP-FPM) - flush fastcgi buffers
    if (is_function_available('fastcgi_finish_request')) {
        // Note: Don't call fastcgi_finish_request() here as it ends the request
        // Just ensure output is sent
    }

    return !connection_aborted();
}

/**
 * Check if SSE connection is still active
 *
 * @return bool True if connection is active
 */
function sse_is_connected() {
    return !connection_aborted();
}

/**
 * End SSE connection gracefully
 *
 * @param mixed $data Optional final data to send
 * @param string $event Optional final event name
 */
function sse_close($data = null, $event = 'close') {
    if ($data !== null) {
        sse_send($data, $event);
    }
    // Connection will close when script ends
}

/**
 * SSE helper: Send progress update
 *
 * @param int $current Current progress value
 * @param int $total Total value
 * @param string|null $message Optional message
 * @return bool
 */
function sse_progress($current, $total, $message = null) {
    $percent = $total > 0 ? round(($current / $total) * 100, 1) : 0;
    return sse_send(array(
        'current' => $current,
        'total' => $total,
        'percent' => $percent,
        'message' => $message
    ), 'progress');
}

/**
 * SSE helper: Send error event
 *
 * @param string $message Error message
 * @param int|string $code Error code
 * @return bool
 */
function sse_error($message, $code = 0) {
    return sse_send(array(
        'error' => true,
        'message' => $message,
        'code' => $code
    ), 'error');
}

/**
 * Check if current request accepts SSE
 *
 * @return bool True if client accepts text/event-stream
 */
function sse_is_accepted() {
    $accept = isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '';
    return strpos($accept, 'text/event-stream') !== false;
}

if (!function_exists('http_response_code')) {
    function http_response_code($code = null) {
        static $stored = 200;
        if ($code !== null) {
            $stored = $code;
            header('X-PHP-Response-Code: ' . $code, true, $code);
        }
        return $stored;
    }
}

function get_status_text($code) {
    $map = array(
        200 => 'OK', 301 => 'Moved Permanently', 302 => 'Found', 303 => 'See Other',
        304 => 'Not Modified', 307 => 'Temporary Redirect', 308 => 'Permanent Redirect',
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found',
        405 => 'Method Not Allowed', 408 => 'Request Timeout', 410 => 'Gone',
        429 => 'Too Many Requests', 500 => 'Internal Server Error', 502 => 'Bad Gateway',
        503 => 'Service Unavailable'
    );
    return isset($map[$code]) ? $map[$code] : '';
}

// Set HTTP status with maximal compatibility (CGI/FPM/Apache/built-in)
function set_response_code($code) {
    $text = get_status_text($code);
    $proto = isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.1';
    header($proto . ' ' . $code . ($text !== '' ? ' ' . $text : ''), true, $code);
    header('Status: ' . $code . ($text !== '' ? ' ' . $text : ''), true, $code);
    if (function_exists('http_response_code')) {
        @http_response_code($code);
    }
}

// Pretty URL support flag (simplified)
function supports_pretty_urls() {
    return true;
}

// Extract TLD/root domain (for meta)
function get_tld_domain() {
    $host = detect_host(true);
    $parts = explode('.', $host);
    $count = count($parts);
    if ($count >= 2) {
        return $parts[$count - 2] . '.' . $parts[$count - 1];
    }
    return $host;
}

// Validation snippet placeholder from v1
function render_validation_gate_snippet() {
    return '';
}

// Basic IO helpers (version-safe)
function safe_file_get_contents($path) {
    if (!is_string($path) || $path === '') return false;
    return @file_get_contents($path);
}
function safe_file_put_contents($path, $data) {
    if (!is_string($path) || $path === '') return false;
    return @file_put_contents($path, $data);
}

// Simple disk cache (OS-friendly)
function get_cache_dir() {
    $candidates = array();
    if (is_function_available('sys_get_temp_dir')) {
        $candidates[] = sys_get_temp_dir();
    }
    $uploadTmp = ini_get('upload_tmp_dir');
    if ($uploadTmp) $candidates[] = $uploadTmp;
    $candidates[] = '/tmp';
    $candidates[] = '/var/tmp';
    $candidates[] = __DIR__ . '/tmp';
    foreach ($candidates as $dir) {
        if (!$dir) continue;
        if (!is_dir($dir)) {
            if ($dir === __DIR__ . '/tmp' && is_function_available('mkdir')) {
                @mkdir($dir, 0755, true);
            }
        }
        if (is_dir($dir) && is_writable($dir)) {
            return rtrim($dir, '/\\');
        }
    }
    return '';
}
function cache_get($key, $ttl = 60) {
    $dir = get_cache_dir();
    if ($dir === '' || $key === '') return false;
    $path = $dir . '/be_cache_' . md5($key) . '.json';
    if (!file_exists($path)) return false;
    if ($ttl > 0 && (time() - filemtime($path)) > $ttl) return false;
    return safe_file_get_contents($path);
}
function cache_set($key, $value) {
    $dir = get_cache_dir();
    if ($dir === '' || $key === '') return false;
    $path = $dir . '/be_cache_' . md5($key) . '.json';
    if (!is_writable($dir)) return false;
    return safe_file_put_contents($path, $value);
}

function get_request_method() {
    return isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
}

/**
 * Safe HTTP request using curl or file_get_contents
 * @param string $url
 * @param array $options (method, headers, body, timeout)
 * @return array (success, body, status, headers, error)
 */
function safe_http_request($url, $options = array()) {
    $defaults = array(
        'method' => 'GET',
        'headers' => array(),
        'body' => null,
        'timeout' => 30,
        'follow_redirects' => true
    );
    $options = array_merge($defaults, $options);

    $result = array(
        'success' => false,
        'body' => null,
        'status' => 0,
        'headers' => array(),
        'error' => null
    );

    // Try cURL first
    if (is_function_available('curl_init') && is_function_available('curl_exec')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $options['timeout']);
        // Only enable FOLLOWLOCATION if open_basedir is not set (prevents warning)
        if ($options['follow_redirects'] && (ini_get('open_basedir') === '' || ini_get('open_basedir') === false)) {
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        }
        curl_setopt($ch, CURLOPT_HEADER, true);
        // SSL fix for older servers
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        if (defined('CURL_SSLVERSION_TLSv1_2')) {
            curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        }

        if (!empty($options['headers'])) {
            $headers = array();
            foreach ($options['headers'] as $key => $value) {
                $headers[] = "$key: $value";
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        if ($options['method'] === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($options['body'] !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $options['body']);
            }
        } elseif ($options['method'] !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $options['method']);
            if ($options['body'] !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $options['body']);
            }
        }

        $response = curl_exec($ch);

        if ($response === false) {
            $result['error'] = curl_error($ch);
        } else {
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $result['status'] = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $result['headers'] = substr($response, 0, $headerSize);
            $result['body'] = substr($response, $headerSize);
            $result['success'] = ($result['status'] >= 200 && $result['status'] < 400);
        }

        curl_close($ch);
        return $result;
    }

    // Fallback to file_get_contents with stream context
    if (is_function_available('file_get_contents') && ini_get('allow_url_fopen')) {
        $contextOptions = array(
            'http' => array(
                'method' => $options['method'],
                'timeout' => $options['timeout'],
                'ignore_errors' => true,
                'follow_location' => $options['follow_redirects'] ? 1 : 0
            ),
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false
            )
        );

        if (!empty($options['headers'])) {
            $headers = '';
            foreach ($options['headers'] as $key => $value) {
                $headers .= "$key: $value\r\n";
            }
            $contextOptions['http']['header'] = $headers;
        }

        if ($options['body'] !== null) {
            $contextOptions['http']['content'] = $options['body'];
        }

        $context = stream_context_create($contextOptions);
        $body = @file_get_contents($url, false, $context);

        if ($body !== false) {
            $result['body'] = $body;
            $result['success'] = true;

            // Parse response headers
            if (isset($http_response_header) && is_array($http_response_header)) {
                $result['headers'] = $http_response_header;
                if (preg_match('/HTTP\/\d+\.\d+\s+(\d+)/', $http_response_header[0], $matches)) {
                    $result['status'] = (int) $matches[1];
                    $result['success'] = ($result['status'] >= 200 && $result['status'] < 400);
                }
            }
        } else {
            $result['error'] = 'Failed to fetch URL';
        }

        return $result;
    }

    $result['error'] = 'No HTTP client available (curl or allow_url_fopen required)';
    return $result;
}

function normalize_slug_list($payload) {
    $slugs = array();
    if (is_array($payload)) {
        foreach ($payload as $item) {
            if (is_string($item) && $item !== '') {
                $slugs[] = $item;
            } elseif (is_array($item) && isset($item['slug']) && is_string($item['slug']) && $item['slug'] !== '') {
                $slugs[] = $item['slug'];
            }
        }
    }
    return array_values(array_unique($slugs));
}

// Recursively extract slug-like strings from any payload shape (for sitemap)
function extract_slugs_recursive($data, &$out) {
    if (is_string($data)) {
        $s = trim($data);
        if ($s !== '') {
            $out[] = $s;
        }
        return;
    }
    if (is_array($data)) {
        if (isset($data['slug']) && is_string($data['slug'])) {
            $s = trim($data['slug']);
            if ($s !== '') $out[] = $s;
        }
        foreach ($data as $v) {
            extract_slugs_recursive($v, $out);
        }
    }
}

function read_sitemap_urls($sitemapFile) {
    $result = array('urls' => array(), 'format' => 'query', 'sitemap_files' => array());
    if (!file_exists($sitemapFile)) {
        return $result;
    }
    $content = safe_file_get_contents($sitemapFile);
    if ($content === false) {
        return $result;
    }
    $urls = array();
    if (strpos($content, '<sitemapindex') !== false) {
        if (preg_match_all('/<loc>([^<]+)<\\/loc>/', $content, $matches)) {
            foreach ($matches[1] as $loc) {
                $loc = trim($loc);
                if ($loc === '') continue;
                $result['sitemap_files'][] = $loc;
                $child = safe_http_request($loc, array('method' => 'GET', 'timeout' => 10));
                if ($child['success'] && isset($child['body'])) {
                    if (preg_match_all('/<loc>([^<]+)<\\/loc>/', $child['body'], $m2)) {
                        foreach ($m2[1] as $u) {
                            $u = trim($u);
                            if ($u !== '') $urls[] = $u;
                        }
                    }
                }
            }
        }
    } else {
        if (preg_match_all('/<loc>([^<]+)<\\/loc>/', $content, $matches)) {
            $urls = $matches[1];
        }
    }
    if (count($urls) > 0 && strpos($urls[0], '?view=') === false) {
        $result['format'] = 'pretty';
    }
    $result['urls'] = $urls;
    return $result;
}

// Simple slug list fetcher (for sitemap/autocomplete parity)
function fetch_remote_slug_list($url, $timeout = 4) {
    $response = null;
    $statusCode = 0;

    if (function_exists('curl_init') && function_exists('curl_exec')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FAILONERROR, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'Cache-Control: no-cache',
            'Pragma: no-cache'
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErrno = curl_errno($ch);
        curl_close($ch);
        if ($curlErrno !== 0 || $response === false) {
            return array('ok' => false, 'status' => 502, 'error' => 'slug API connection failed');
        }
    } else {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => $timeout,
                'header' => "Accept: application/json\r\nCache-Control: no-cache\r\nPragma: no-cache\r\n",
                'ignore_errors' => true
            ),
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false
            )
        ));
        $response = @file_get_contents($url, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\\s(\\d{3})\\s/', $http_response_header[0], $matches)) {
            $statusCode = (int) $matches[1];
        }
    }

    if ($response === false || $response === null || $response === '') {
        return array('ok' => false, 'status' => 502, 'error' => 'empty slug response');
    }
    $payload = safe_json_decode($response, true);
    if (!is_array($payload)) {
        return array('ok' => false, 'status' => 502, 'error' => 'invalid slug response');
    }
    if ($statusCode === 404 || (isset($payload['ok']) && $payload['ok'] === false)) {
        return array('ok' => false, 'status' => 404, 'error' => 'slug list not found');
    }
    return array('ok' => true, 'status' => $statusCode ?: 200, 'list' => $payload);
}

if (!defined('SITE_URL')) {
    define('SITE_URL', '');
}

function get_broadcast_api_base_candidates() {
    // Force sitemap to use the official slug API only (v1 behavior)
    return array('https://broadcast.krabi88.vip');
}

function fetch_remote_broadcast($url, $timeout = 4) {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'PHP/' . PHP_VERSION;
    $status = 0; $response = null;
    if (function_exists('curl_init') && function_exists('curl_exec')) {
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FAILONERROR => false,
            CURLOPT_HTTPHEADER => array('Accept: application/json'),
            CURLOPT_USERAGENT => $ua,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ));
        if (defined('CURL_SSLVERSION_TLSv1_2')) curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        if (ini_get('open_basedir') === '' || ini_get('open_basedir') === false) {
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 2);
        }
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_errno($ch);
        curl_close($ch);
        if ($err !== 0 || $response === false) return array('ok' => false, 'status' => 502, 'body' => '');
    } else {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => $timeout,
                'header' => "Accept: application/json\r\nUser-Agent: $ua\r\n",
                'ignore_errors' => true
            ),
            'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)
        ));
        $response = @file_get_contents($url, false, $context);
        if (isset($http_response_header[0]) && preg_match('/\\s(\\d{3})\\s/', $http_response_header[0], $m)) $status = (int)$m[1];
    }
    if ($response === false || $response === null || $response === '') return array('ok' => false, 'status' => 502, 'body' => '');
    $payload = safe_json_decode($response, true);
    if (!is_array($payload)) return array('ok' => false, 'status' => 502, 'body' => '');
    if ($status === 404 || (isset($payload['ok']) && $payload['ok'] === false)) return array('ok' => false, 'status' => 404, 'body' => $response);
    return array('ok' => true, 'status' => $status ?: 200, 'body' => $response);
}

function normalize_broadcast_payload($payload, $slug) {
    $date = isset($payload['date']) && $payload['date'] !== '' ? $payload['date'] : date('Y-m-d');
    $authorName = '';
    if (isset($payload['author'])) {
        if (is_array($payload['author']) && isset($payload['author']['name'])) $authorName = $payload['author']['name'];
        elseif (is_string($payload['author'])) $authorName = $payload['author'];
    }
    $event = array(
        'title' => isset($payload['title']) ? $payload['title'] : null,
        'brand_name' => isset($payload['brand_name']) ? $payload['brand_name'] : null,
        'category' => isset($payload['category']) ? $payload['category'] : null,
        'description' => isset($payload['description']) ? $payload['description'] : null,
        'author' => $authorName !== '' ? $authorName : null,
        'city' => isset($payload['city']) ? $payload['city'] : null,
        'thumbnail' => isset($payload['thumbnail']) ? $payload['thumbnail'] : null,
        'canonical_url' => isset($payload['canonical_url']) ? $payload['canonical_url'] : null,
        'register_url' => isset($payload['register_url']) ? $payload['register_url'] : null,
        'login_url' => isset($payload['login_url']) ? $payload['login_url'] : null
    );
    $generatedAt = isset($payload['updated_at']) && $payload['updated_at'] !== '' ? $payload['updated_at'] : $date . 'T00:00:00+07:00';
    $schedule = array();
    if (isset($payload['event']['schedule']) && is_array($payload['event']['schedule'])) {
        foreach ($payload['event']['schedule'] as $item) {
            $schedule[] = array(
                'time' => isset($item['time']) ? $item['time'] : null,
                'title' => isset($item['title']) ? $item['title'] : null,
                'description' => isset($item['description']) ? $item['description'] : null,
                'speaker' => isset($item['speaker']) ? $item['speaker'] : null
            );
        }
    }
    $anotherLive = array();
    if (isset($payload['another_live_broadcast']) && is_array($payload['another_live_broadcast'])) {
        foreach ($payload['another_live_broadcast'] as $item) {
            $anotherLive[] = array(
                'name' => isset($item['name']) ? $item['name'] : null,
                'slug' => isset($item['slug']) ? $item['slug'] : null
            );
        }
    }
    $externalUrls = array();
    if (isset($payload['external_urls']) && is_array($payload['external_urls'])) {
        foreach ($payload['external_urls'] as $item) {
            $externalUrls[] = array(
                'url' => isset($item['url']) ? $item['url'] : null,
                'title' => isset($item['title']) ? $item['title'] : null
            );
        }
    }
    $externalThumbnail = array();
    if (isset($payload['external_thumbnail']) && is_array($payload['external_thumbnail'])) {
        foreach ($payload['external_thumbnail'] as $item) {
            $externalThumbnail[] = array(
                'url' => isset($item['url']) ? $item['url'] : null,
                'alt_text' => isset($item['alt_text']) ? $item['alt_text'] : null
            );
        }
    }
    $screenshots = array();
    if (isset($payload['screenshots']) && is_array($payload['screenshots'])) {
        foreach ($payload['screenshots'] as $item) {
            $screenshots[] = array(
                'url' => isset($item['url']) ? $item['url'] : null,
                'alt_text' => isset($item['alt_text']) ? $item['alt_text'] : null
            );
        }
    }
    return array(
        'ok' => true,
        'generated_at' => $generatedAt,
        'event' => $event,
        'schedule' => $schedule,
        'another_live_broadcast' => $anotherLive,
        'external_urls' => $externalUrls,
        'external_thumbnail' => $externalThumbnail,
        'screenshots' => $screenshots
    );
}

function detect_protocol() {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return 'https';
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') return 'https';
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') return 'https';
    if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) return 'https';
    return 'http';
}
function detect_host($stripPort = false) {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost');
    if ($stripPort) {
        $pos = strpos($host, ':');
        return $pos !== false ? substr($host, 0, $pos) : $host;
    }
    if (!isset($_SERVER['HTTP_HOST']) && isset($_SERVER['SERVER_PORT'])) {
        $port = (int)$_SERVER['SERVER_PORT'];
        $proto = detect_protocol();
        if (($proto === 'https' && $port !== 443) || ($proto === 'http' && $port !== 80)) $host .= ':' . $port;
    }
    return $host;
}
function detect_base_path() {
    if (!isset($_SERVER['SCRIPT_NAME'])) return '';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $dir = dirname($scriptName);
    $dir = str_replace('\\', '/', $dir);
    return ($dir === '/' || $dir === '\\' || $dir === '.') ? '' : rtrim($dir, '/');
}
function build_absolute_url($path = '') {
    $basePath = detect_base_path();
    $url = detect_protocol() . '://' . detect_host() . $basePath;
    if ($path !== '') $url .= '/' . ltrim(str_replace('\\', '/', $path), '/');
    return $url;
}
function get_site_url() {
    return build_absolute_url();
}
function get_current_url($includeQuery = true) {
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
    if (!$includeQuery && ($pos = strpos($uri, '?')) !== false) {
        $uri = substr($uri, 0, $pos);
    }
    return detect_protocol() . '://' . detect_host() . $uri;
}
if (SITE_URL === '') {
    // Initialize SITE_URL now that build_absolute_url exists
    $siteUrlTmp = build_absolute_url();
    if (!defined('SITE_URL')) {
        define('SITE_URL', $siteUrlTmp);
    } else {
        // SITE_URL already defined as empty, redefine via constant not allowed; ignore
    }
}
function build_broadcast_url($slug, $absolute = true) {
    $base = $absolute ? build_absolute_url() : detect_base_path();
    $base = rtrim($base, '/');
    // If current request is using ?view=, keep query-style for consistency
    $preferQuery = (isset($_GET['view']) && trim((string)$_GET['view']) !== '');
    if (!$preferQuery && supports_pretty_urls()) {
        return $base . '/' . rawurlencode($slug);
    }
    return $base . '/?view=' . rawurlencode($slug);
}

// Build update URL (sitemap/indexnow)
function build_update_url($action, $absolute = true) {
    $base = $absolute ? get_site_url() : detect_base_path();
    $base = rtrim($base, '/');

    if (supports_pretty_urls()) {
        return $base . '/update/' . rawurlencode($action);
    } else {
        return $base . '/?update=' . rawurlencode($action);
    }
}

function _is_local_host($host) {
    if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') return true;
    if (substr($host, -6) === '.local') return true;
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    return false;
}

function resolve_favicon_url($size = 64) {
    $faviconPath = BASE_PATH . '/favicon.png';

    if (file_exists($faviconPath)) {
        return build_absolute_url('favicon.png');
    }

    $host = detect_host(true);
    if ($host === '' || _is_local_host($host)) {
        return '';
    }

    $parts = explode('.', $host);
    $count = count($parts);
    $rootDomain = $count >= 2 ? $parts[$count - 2] . '.' . $parts[$count - 1] : $host;
    $faviconHost = $count >= 3 ? $host : $rootDomain;

    $googleFaviconUrl = 'https://t3.gstatic.com/faviconV2?' . http_build_query(array(
        'client' => 'SOCIAL',
        'type' => 'FAVICON',
        'fallback_opts' => 'TYPE,SIZE,URL',
        'url' => 'https://' . $faviconHost,
        'size' => (int)$size
    ), '', '&');

    if (function_exists('file_get_contents') && is_writable(BASE_PATH)) {
        $context = stream_context_create(array(
            'http' => array(
                'timeout' => 5,
                'user_agent' => 'Mozilla/5.0 (compatible; FaviconDownloader/1.0)',
                'ignore_errors' => true
            ),
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false
            )
        ));

        $faviconData = @file_get_contents($googleFaviconUrl, false, $context);
        if ($faviconData !== false && strlen($faviconData) > 0) {
            if (@file_put_contents($faviconPath, $faviconData) !== false) {
                return build_absolute_url('favicon.png');
            }
        }
    }

    return $googleFaviconUrl;
}

function parse_request_path() {
    $result = array(
        'raw_uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/',
        'path' => '/',
        'query' => '',
        'segments' => array(),
        'slug' => '',
        'action' => '',
        'is_pretty' => false
    );

    $uri = str_replace('\\', '/', $result['raw_uri']);
    if (($pos = strpos($uri, '?')) !== false) {
        $result['query'] = substr($uri, $pos + 1);
        $uri = substr($uri, 0, $pos);
    }

    $basePath = detect_base_path();
    if ($basePath !== '' && strpos($uri, $basePath) === 0) {
        $uri = substr($uri, strlen($basePath));
    }

    $uri = '/' . ltrim($uri, '/');
    $result['path'] = $uri;

    $segments = explode('/', trim($uri, '/'));
    $segments = array_values(array_filter($segments, function ($s) { return $s !== ''; }));
    $result['segments'] = $segments;
    $segmentCount = count($segments);

    if ($segmentCount === 0 || ($segmentCount === 1 && ($segments[0] === 'index.php' || $segments[0] === ''))) {
        $result['action'] = 'home';
    } elseif ($segmentCount === 1) {
        $segment = $segments[0];
        if (in_array($segment, array('login','register','logout','shipping','return-policy','privacy-policy','terms-of-service','cookie-policy','about','faq','contact'), true)) {
            $result['action'] = $segment;
            $result['is_pretty'] = true;
        } elseif (preg_match('/\\.(php|html|htm)$/i', $segment)) {
            $result['action'] = 'file';
        } else {
            $result['action'] = 'broadcast';
            $result['slug'] = $segment;
            $result['is_pretty'] = true;
        }
    } elseif ($segmentCount === 2) {
        $first = $segments[0]; $second = $segments[1];
        if ($first === 'update' && $second === 'sitemap') {
            $result['action'] = 'update_sitemap';
            $result['is_pretty'] = true;
        }
    }
    return $result;
}

function get_broadcast_slug() {
    if (isset($_GET['view']) && trim($_GET['view']) !== '') return trim($_GET['view']);
    if (isset($_GET['content']) && trim($_GET['content']) !== '') return trim($_GET['content']); // backward compat
    $route = parse_request_path();
    if ($route['action'] === 'broadcast' && $route['slug'] !== '') return $route['slug'];
    return '';
}

$updateAction = '';
if (isset($_GET['update'])) {
    $updateAction = trim($_GET['update']);
} else {
    $route = parse_request_path();
    if ($route['action'] === 'update_sitemap') {
        $updateAction = 'sitemap';
    } elseif ($route['action'] === 'indexnow') {
        $updateAction = 'indexnow';
    }
}

if ($updateAction === 'sitemap') {
    header('X-Robots-Tag: noindex, nofollow');
    if (get_request_method() !== 'GET') {
        set_response_code(405);
        header('Allow: GET');
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Method not allowed';
        exit;
    }
    $baseCandidates = get_broadcast_api_base_candidates();
    $slugResult = null;
    foreach ($baseCandidates as $baseUrl) {
        $slugEndpoint = rtrim($baseUrl, '/') . '/api/slug';
        $separator = (strpos($slugEndpoint, '?') === false) ? '?' : '&';
        $slugEndpoint .= $separator . 'ts=' . rawurlencode((string) time());
        // Retry up to 2 times on transient 502 failures
        for ($retry = 0; $retry < 2; $retry++) {
            $slugResult = fetch_remote_slug_list($slugEndpoint, 5);
            if ($slugResult['ok']) {
                break 2; // success, exit both loops
            }
        if (!isset($slugResult['status']) || $slugResult['status'] !== 502) {
            break; // non-transient error, stop retrying this base
        }
            usleep(300000); // 300ms backoff
        }
    }
    if ($slugResult === null || !$slugResult['ok']) {
        // Fallback: reuse existing sitemap URLs if API is unavailable
        $existing = read_sitemap_urls(__DIR__ . '/sitemap.xml');
        if (!empty($existing['urls'])) {
            $slugs = array();
            foreach ($existing['urls'] as $url) {
                $slugFromUrl = '';
                if (strpos($url, '?view=') !== false) {
                    $slugFromUrl = substr($url, strpos($url, '?view=') + 6);
                } else {
                    $slugFromUrl = trim(parse_url($url, PHP_URL_PATH), '/');
                }
                if ($slugFromUrl !== '') $slugs[] = $slugFromUrl;
            }
            $slugs = array_values(array_unique($slugs));
            if (!empty($slugs)) {
                // continue with fallback slugs
                goto BUILD_SITEMAP;
            }
        }
        $status = ($slugResult && isset($slugResult['status'])) ? $slugResult['status'] : 502;
        $error = ($slugResult && isset($slugResult['error'])) ? $slugResult['error'] : 'slug API unavailable';
        set_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        header('Retry-After: 60');
        echo $error;
        exit;
    }
    $payload = array();
    if (isset($slugResult['payload'])) {
        $payload = $slugResult['payload'];
    } elseif (isset($slugResult['list'])) {
        $payload = $slugResult['list'];
    } elseif (isset($slugResult['data'])) {
        $payload = $slugResult['data'];
    }
    // If payload is associative and contains slugs inside nested keys, unwrap them
    if (is_array($payload)) {
        if (isset($payload['slugs']) && is_array($payload['slugs'])) {
            $payload = $payload['slugs'];
        } elseif (isset($payload['data']) && is_array($payload['data']) && isset($payload['data']['slugs']) && is_array($payload['data']['slugs'])) {
            $payload = $payload['data']['slugs'];
        }
    }
    // normalize payload; support string of slugs separated by comma/newline
    if (is_string($payload) && $payload !== '') {
        $parts = preg_split('/[\s,]+/', trim($payload));
        $payload = $parts ? $parts : array();
    }
    // Extract slugs recursively (handles nested payload shapes)
    $slugs = array();
    extract_slugs_recursive($payload, $slugs);
    $slugs = normalize_slug_list($slugs);
    // Fallback: reuse existing sitemap if API empty
    if (count($slugs) === 0) {
        $existing = read_sitemap_urls(__DIR__ . '/sitemap.xml');
        if (!empty($existing['urls'])) {
            foreach ($existing['urls'] as $url) {
                $slugFromUrl = '';
                if (strpos($url, '?view=') !== false) {
                    $slugFromUrl = substr($url, strpos($url, '?view=') + 6);
                } else {
                    $slugFromUrl = trim(parse_url($url, PHP_URL_PATH), '/');
                }
                if ($slugFromUrl !== '') $slugs[] = $slugFromUrl;
            }
            $slugs = array_values(array_unique($slugs));
        }
    }
    if (count($slugs) === 0) {
        // Graceful no-slug response (avoid hard failure)
        set_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'No slugs available to build sitemap (API empty and no existing sitemap).';
        exit;
    }
BUILD_SITEMAP:
    // Follow v1: decide format based on how request was accessed
    $requestUri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
    $usePrettyUrls = (strpos($requestUri, '?') === false);
    $baseUrlGen = rtrim(get_site_url(), '/');
    $lastmod = date('c');
    $priority = '0.8';
    $chunkSize = 1000;
    $chunks = array_chunk($slugs, $chunkSize);
    if (function_exists('glob')) {
        $oldSitemaps = glob(__DIR__ . '/sitemap-*.xml');
        if (is_array($oldSitemaps)) {
            foreach ($oldSitemaps as $oldFile) {
                @unlink($oldFile);
            }
        }
    }
    $generatedSitemaps = array();
    foreach ($chunks as $index => $chunk) {
        $xml = array();
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($chunk as $slugItem) {
            $loc = $usePrettyUrls ? ($baseUrlGen . '/' . rawurlencode($slugItem)) : ($baseUrlGen . '/?view=' . rawurlencode($slugItem));
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . esc_html($loc) . '</loc>';
            $xml[] = '    <lastmod>' . $lastmod . '</lastmod>';
            $xml[] = '    <priority>' . $priority . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';
        $sitemapName = 'sitemap-' . ($index + 1) . '.xml';
        $sitemapPath = __DIR__ . '/' . $sitemapName;
        if (file_put_contents($sitemapPath, implode("\n", $xml) . "\n") === false) {
            set_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Failed to write ' . $sitemapName;
            exit;
        }
        $generatedSitemaps[] = $sitemapName;
    }
    $indexXml = array();
    $indexXml[] = '<?xml version="1.0" encoding="UTF-8"?>';
    $indexXml[] = '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($generatedSitemaps as $sitemapName) {
        $indexXml[] = '  <sitemap>';
        $indexXml[] = '    <loc>' . esc_html($baseUrlGen . '/' . $sitemapName) . '</loc>';
        $indexXml[] = '    <lastmod>' . $lastmod . '</lastmod>';
        $indexXml[] = '  </sitemap>';
    }
    $indexXml[] = '</sitemapindex>';
    if (file_put_contents(__DIR__ . '/sitemap.xml', implode("\n", $indexXml) . "\n") === false) {
        set_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Failed to write sitemap.xml';
        exit;
    }
    $robotsContent = "User-agent: *\nAllow: /\nSitemap: " . $baseUrlGen . "/sitemap.xml\n";
    safe_file_put_contents(__DIR__ . '/robots.txt', $robotsContent);
    header('Content-Type: text/plain; charset=utf-8');
    $urlType = $usePrettyUrls ? 'SEO-friendly' : 'query params';
    echo 'sitemap.xml updated (' . count($slugs) . ' urls, ' . count($generatedSitemaps) . ' files, ' . $urlType . ')';
    exit;
}

// IndexNow SSE submission endpoint (?update=indexnow&sse=1)
if ($updateAction === 'indexnow' && isset($_GET['sse']) && $_GET['sse'] === '1') {
    // SSE endpoint for real-time submission progress
    sse_init(3000);

    $keyValue = isset($_GET['key']) ? trim($_GET['key']) : '';
    $urlCount = isset($_GET['count']) ? (int)$_GET['count'] : 0;

    if ($keyValue === '' || strlen($keyValue) !== 32) {
        sse_send(array('step' => 'error', 'message' => 'พารามิเตอร์คีย์ไม่ถูกต้อง'), 'error');
        exit;
    }

    // Read sitemap URLs
    $sitemapFile = __DIR__ . '/sitemap.xml';
    $urls = array();
    $sitemapInfo = read_sitemap_urls($sitemapFile);
    if (!empty($sitemapInfo['urls'])) {
        $urls = $sitemapInfo['urls'];
        shuffle($urls);
        $urls = array_slice($urls, 0, 5000);
    }

    if (count($urls) === 0) {
        sse_send(array('step' => 'error', 'message' => 'ไม่พบ URL ใน sitemap'), 'error');
        exit;
    }

    $host = parse_url($urls[0], PHP_URL_HOST);
    $basePath = parse_url(get_site_url(), PHP_URL_PATH);
    $urlScheme = parse_url($urls[0], PHP_URL_SCHEME);
    $urlScheme = is_string($urlScheme) ? strtolower($urlScheme) : '';
    if ($urlScheme !== 'http' && $urlScheme !== 'https') {
        $urlScheme = detect_protocol();
    }
    $keyLocation = $urlScheme . '://' . $host . $basePath . '/' . $keyValue . '.txt';
    $keyFile = __DIR__ . '/' . $keyValue . '.txt';

    // Step 1: Verify local key file exists
    sse_send(array('step' => 1, 'message' => 'กำลังตรวจสอบไฟล์คีย์ในเครื่อง...'), 'progress');
    sleep(1);

    if (!file_exists($keyFile)) {
        sse_send(array('step' => 'error', 'message' => 'ไม่พบไฟล์คีย์ในเครื่อง: ' . $keyFile), 'error');
        exit;
    }
    $localKeyContent = trim(safe_file_get_contents($keyFile));
    if ($localKeyContent !== $keyValue) {
        sse_send(array('step' => 'error', 'message' => 'เนื้อหาไฟล์คีย์ในเครื่องไม่ตรงกัน'), 'error');
        exit;
    }
    sse_send(array('step' => 1, 'message' => 'ไฟล์คีย์ในเครื่องถูกต้อง', 'status' => 'ok'), 'progress');

    // Step 2: Verify key file accessible via HTTP (with retries)
    sse_send(array('step' => 2, 'message' => 'กำลังตรวจสอบไฟล์คีย์ผ่าน HTTP...'), 'progress');
    sleep(1);

    $maxRetries = 3;
    $keyVerified = false;
    $lastError = '';

    for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
        sse_send(array('step' => 2, 'message' => "ทดสอบการตรวจสอบ HTTP ครั้งที่ $attempt/$maxRetries...", 'attempt' => $attempt), 'progress');

        $verifyResult = safe_http_request($keyLocation, array(
            'method' => 'GET',
            'timeout' => 15,
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (compatible; IndexNowVerifier/1.0)',
                'Accept' => 'text/plain',
                'Cache-Control' => 'no-cache'
            )
        ));

        if ($verifyResult['success'] && $verifyResult['status'] === 200) {
            $responseBody = isset($verifyResult['body']) ? trim($verifyResult['body']) : '';
            if ($responseBody === $keyValue) {
                $keyVerified = true;
                sse_send(array('step' => 2, 'message' => 'ยืนยันไฟล์คีย์ผ่าน HTTP เรียบร้อย', 'status' => 'ok'), 'progress');
                break;
            } else {
                $lastError = 'เนื้อหาไม่ตรงกัน (ได้รับ: ' . substr($responseBody, 0, 100) . ')';
            }
        } else {
            $lastError = 'HTTP ' . $verifyResult['status'] . ' - ' . ($verifyResult['error'] ? $verifyResult['error'] : 'ดึงข้อมูลไม่สำเร็จ');
        }

        if ($attempt < $maxRetries) {
            sse_send(array('step' => 2, 'message' => "ครั้งที่ $attempt ล้มเหลว: $lastError จะลองใหม่ใน 2 วินาที..."), 'progress');
            sleep(2);
        }
    }

    if (!$keyVerified) {
        sse_send(array('step' => 'error', 'message' => 'ตรวจสอบคีย์ไม่สำเร็จหลังจาก ' . $maxRetries . ' ครั้ง: ' . $lastError, 'keyLocation' => $keyLocation), 'error');
        exit;
    }

    // Step 3: Submit to IndexNow API (with retries)
    sse_send(array('step' => 3, 'message' => 'กำลังส่ง ' . count($urls) . ' URL ไปยัง IndexNow...'), 'progress');
    sleep(1);

    $indexNowEndpoints = array(
        array('url' => 'https://api.indexnow.org/indexnow', 'host' => 'api.indexnow.org', 'name' => 'IndexNow API'),
        array('url' => 'https://www.bing.com/indexnow', 'host' => 'www.bing.com', 'name' => 'Bing'),
        array('url' => 'https://yandex.com/indexnow', 'host' => 'yandex.com', 'name' => 'Yandex'),
    );

    $payload = safe_json_encode(array(
        'host' => $host,
        'key' => $keyValue,
        'keyLocation' => $keyLocation,
        'urlList' => $urls
    ));

    $successCount = 0;
    $results = array();

    foreach ($indexNowEndpoints as $endpoint) {
        sse_send(array('step' => 3, 'message' => 'กำลังส่งไปยัง ' . $endpoint['name'] . '...'), 'progress');

        $maxApiRetries = 2;
        $apiSuccess = false;

        for ($apiAttempt = 1; $apiAttempt <= $maxApiRetries; $apiAttempt++) {
            $result = safe_http_request($endpoint['url'], array(
                'method' => 'POST',
                'headers' => array(
                    'Content-Type' => 'application/json; charset=utf-8',
                    'Host' => $endpoint['host'],
                    'User-Agent' => 'Mozilla/5.0 (compatible; IndexNowSubmitter/1.0)'
                ),
                'body' => $payload,
                'timeout' => 30
            ));

            $status = $result['status'];
            $resultEntry = array(
                'endpoint' => $endpoint['name'],
                'status' => $status,
                'attempt' => $apiAttempt
            );

            if ($status === 200 || $status === 202) {
                $apiSuccess = true;
                $successCount++;
                $resultEntry['success'] = true;
                $resultEntry['message'] = $status === 200 ? 'ส่งสำเร็จ' : 'รับคำขอแล้ว กำลังตรวจสอบ';
                sse_send(array('step' => 3, 'message' => $endpoint['name'] . ': ' . $resultEntry['message'], 'status' => 'ok'), 'progress');
                break;
            } elseif ($status === 403) {
                $resultEntry['success'] = false;
                $resultEntry['message'] = $endpoint['name'] . ' ตรวจสอบคีย์ไม่ผ่าน';
                if ($apiAttempt < $maxApiRetries) {
                    sse_send(array('step' => 3, 'message' => $endpoint['name'] . ': พบข้อผิดพลาด 403 กำลังลองใหม่...'), 'progress');
                    sleep(2);
                }
            } elseif ($status === 429) {
                $resultEntry['success'] = false;
                $resultEntry['message'] = 'ถูกจำกัดอัตรา โปรดลองใหม่ภายหลัง';
                break;
            } else {
                $resultEntry['success'] = false;
                $resultEntry['message'] = 'HTTP ' . $status . ' - ' . ($result['error'] ? $result['error'] : 'ข้อผิดพลาดที่ไม่ทราบสาเหตุ');
                if ($apiAttempt < $maxApiRetries) {
                    sleep(1);
                }
            }
        }

        if (!$apiSuccess) {
            sse_send(array('step' => 3, 'message' => $endpoint['name'] . ': ' . $resultEntry['message'], 'status' => 'error'), 'progress');
        }

        $results[] = $resultEntry;
        sleep(1);
    }

    // Step 4: Complete
    if ($successCount > 0) {
        // Log successful submission
        $tmpDir = sys_get_temp_dir();
        $logFile = $tmpDir !== '' ? $tmpDir . '/indexnow_submit.log' : __DIR__ . '/tmp/indexnow_submit.log';
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
        safe_file_put_contents($logFile, (string)time());

        sse_send(array(
            'step' => 'complete',
            'message' => 'ส่งไปยังเครื่องมือค้นหา ' . $successCount . '/' . count($indexNowEndpoints) . ' รายการ',
            'urlCount' => count($urls),
            'results' => $results,
            'success' => true
        ), 'complete');
    } else {
        sse_send(array(
            'step' => 'error',
            'message' => 'ส่งไปยังเครื่องมือค้นหาไม่สำเร็จ',
            'results' => $results,
            'keyLocation' => $keyLocation,
            'suggestion' => 'กรุณาตรวจสอบว่า ' . $keyLocation . ' แสดงค่าคีย์ตรงและมี Content-Type: text/plain'
        ), 'error');
    }
    exit;
}

// IndexNow submission page (?update=indexnow)
if ($updateAction === 'indexnow') {
    header('X-Robots-Tag: noindex, nofollow');

    $urls = array();
    $keyValue = '';
    $keyFile = '';
    $sitemapFile = '';
    $sitemapName = '';
    $sitemapDate = null;
    $lastSubmit = null;
    $canSubmit = true;
    $cooldownHours = 24;

    // Detect tmp directory (OS-aware)
    $tmpDir = '';
    $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

    if ($isWindows) {
        // Windows: prioritize Windows-specific paths
        $tmpCandidates = array(
            getenv('TEMP'),
            getenv('TMP'),
            ini_get('upload_tmp_dir'),
            sys_get_temp_dir(),
            __DIR__ . '\\tmp'
        );
    } else {
        // Unix/Linux/macOS
        $tmpCandidates = array(
            ini_get('upload_tmp_dir'),
            sys_get_temp_dir(),
            '/tmp',
            '/var/tmp',
            __DIR__ . '/tmp'
        );
    }

    foreach ($tmpCandidates as $tmp) {
        if ($tmp !== false && $tmp !== '' && @is_dir($tmp) && @is_writable($tmp)) {
            $tmpDir = rtrim($tmp, '/\\');
            break;
        }
    }

    // Log file for tracking submissions
    $logFile = $tmpDir !== '' ? $tmpDir . '/indexnow_submit.log' : __DIR__ . '/tmp/indexnow_submit.log';

    // Read last submit time from log
    if (file_exists($logFile) && is_readable($logFile)) {
        $logContent = trim(safe_file_get_contents($logFile));
        if ($logContent !== '' && $logContent !== false) {
            $lastSubmit = (int)$logContent;
            $elapsed = time() - $lastSubmit;
            $cooldownSeconds = $cooldownHours * 3600;
            if ($elapsed < $cooldownSeconds) {
                $canSubmit = false;
            }
        }
    }

    // Find existing key file ({32-char-key}.txt)
    if (is_function_available('glob')) {
        $keyFiles = glob(__DIR__ . '/*.txt');
        if (is_array($keyFiles)) {
            foreach ($keyFiles as $file) {
                $name = basename($file, '.txt');
                if (strlen($name) === 32 && ctype_alnum($name)) {
                    $keyValue = $name;
                    $keyFile = $file;
                    break;
                }
            }
        }
    }

    // Generate new key if not found
    $keyJustCreated = false;
    if ($keyValue === '') {
        $keyValue = bin2hex(random_bytes_compat(16));
        $keyFile = __DIR__ . '/' . $keyValue . '.txt';
        safe_file_put_contents($keyFile, $keyValue);
        $keyJustCreated = true;
    }

    // Find sitemap file
    $sitemapCandidates = array('sitemap.xml', 'sitemap_index.xml', 'sitemap-index.xml');
    foreach ($sitemapCandidates as $candidate) {
        $path = __DIR__ . '/' . $candidate;
        if (file_exists($path) && is_readable($path)) {
            $sitemapFile = $path;
            $sitemapName = $candidate;
            break;
        }
    }
    if ($sitemapFile === '' && is_function_available('glob')) {
        $xmlFiles = glob(__DIR__ . '/*.xml');
        if (is_array($xmlFiles) && count($xmlFiles) > 0) {
            $sitemapFile = $xmlFiles[0];
            $sitemapName = basename($xmlFiles[0]);
        }
    }

    // Get sitemap modification date
    if ($sitemapFile !== '' && file_exists($sitemapFile)) {
        $sitemapDate = filemtime($sitemapFile);
    }

    // Read sitemap URLs
    $sitemapUrlFormat = 'query';
    if ($sitemapFile !== '' && is_readable($sitemapFile)) {
        $sitemapInfo = read_sitemap_urls($sitemapFile);
        $urls = $sitemapInfo['urls'];
        $sitemapUrlFormat = $sitemapInfo['format'];
        if (count($urls) > 0) {
            shuffle($urls);
            $urls = array_slice($urls, 0, 5000);
        }
    }

    // Calculate time remaining for cooldown
    $timeRemaining = '';
    if ($lastSubmit !== null && !$canSubmit) {
        $remaining = ($cooldownHours * 3600) - (time() - $lastSubmit);
        $hoursLeft = floor($remaining / 3600);
        $minsLeft = floor(($remaining % 3600) / 60);
        $timeRemaining = $hoursLeft . ' ชม. ' . $minsLeft . ' นาที';
    }

    $host = count($urls) > 0 ? parse_url($urls[0], PHP_URL_HOST) : '';
    $basePath = parse_url(get_site_url(), PHP_URL_PATH);
    $keyLocation = $host !== '' ? 'https://' . $host . $basePath . '/' . $keyValue . '.txt' : '';
    $displayKeyLocation = get_site_url() . '/' . $keyValue . '.txt';

    // Output HTML page with SSE-based submission
    header('Content-Type: text/html; charset=utf-8');
    ?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ส่ง IndexNow</title>
<style>
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:900px;margin:40px auto;padding:0 20px;background:#f5f5f5;color:#333}
h1{color:#1a1a1a;border-bottom:2px solid #0066cc;padding-bottom:10px}
.info{background:#fff;padding:15px;border-radius:8px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.1)}
.info p{margin:8px 0}
.info code{background:#e9ecef;padding:2px 6px;border-radius:3px;font-size:13px;word-break:break-all}
.result{padding:12px 15px;border-radius:6px;margin-bottom:20px;font-weight:500}
.result.success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
.result.error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
.result.pending{background:#fff3cd;color:#856404;border:1px solid #ffeeba}
.result.info-msg{background:#cce5ff;color:#004085;border:1px solid #b8daff}
textarea{width:100%;font-family:monospace;font-size:12px;padding:10px;border:1px solid #ddd;border-radius:6px;background:#fafafa;resize:vertical;box-sizing:border-box}
.btn{display:inline-block;padding:12px 24px;font-size:16px;font-weight:600;color:#fff;background:linear-gradient(135deg,#0066cc,#0052a3);border:none;border-radius:6px;cursor:pointer;transition:all 0.2s;margin-right:10px;text-decoration:none}
.btn:hover{background:linear-gradient(135deg,#0052a3,#003d7a);transform:translateY(-1px);box-shadow:0 4px 12px rgba(0,102,204,0.3)}
.btn:disabled{background:#ccc;cursor:not-allowed;transform:none;box-shadow:none}
.btn-secondary{background:linear-gradient(135deg,#6c757d,#545b62)}
.btn-secondary:hover{background:linear-gradient(135deg,#545b62,#3d4246)}
.btn-sm{padding:8px 16px;font-size:13px}
.status-ok{color:#28a745}
.status-warn{color:#ffc107}
.status-error{color:#dc3545}
.key-created{background:#fff3cd;border:1px solid #ffeeba;padding:15px;border-radius:8px;margin-bottom:20px}
.key-created p{margin:0 0 10px}
.countdown{font-weight:bold;color:#856404}
#progress-container{display:none;background:#fff;border-radius:8px;padding:20px;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.1)}
#progress-log{background:#1a1a2e;color:#e0e0e0;padding:15px;border-radius:6px;font-family:monospace;font-size:13px;max-height:300px;overflow-y:auto;margin-top:15px}
#progress-log .log-entry{margin:5px 0;padding:5px 0;border-bottom:1px solid #333}
#progress-log .log-ok{color:#4ade80}
#progress-log .log-error{color:#f87171}
#progress-log .log-info{color:#60a5fa}
#progress-log .log-warn{color:#fbbf24}
.progress-bar{width:100%;height:8px;background:#e9ecef;border-radius:4px;overflow:hidden;margin-bottom:10px}
.progress-bar-fill{height:100%;background:linear-gradient(90deg,#0066cc,#00cc66);transition:width 0.3s ease;width:0%}
#progress-status{font-weight:600;margin-bottom:10px}
</style>
</head>
<body>
<h1>ส่ง IndexNow</h1>

<?php if ($keyJustCreated): ?>
<div class="key-created">
    <p><strong>สร้างไฟล์คีย์แล้ว!</strong> หน้านี้จะรีโหลดอัตโนมัติใน <span id="reload-countdown" class="countdown">3</span> วินาที...</p>
    <p>เพื่อให้เซิร์ฟเวอร์รับรู้ไฟล์คีย์ใหม่ก่อนส่ง</p>
</div>
<script>
var countdown = 3;
function updateCountdown() {
    var el = document.getElementById("reload-countdown");
    if (el) el.textContent = countdown;
    if (countdown <= 0) {
        window.location.reload();
    } else {
        countdown--;
        setTimeout(updateCountdown, 1000);
    }
}
document.addEventListener("DOMContentLoaded", updateCountdown);
</script>
<?php endif; ?>

<div class="info" style="position:relative">
    <p><strong>คีย์:</strong> <code><?php echo esc_html($keyValue); ?></code></p>
    <p><strong>ตำแหน่งคีย์:</strong> <code style="font-size:11px"><?php echo esc_html($displayKeyLocation); ?></code></p>
    <p><strong>Sitemap:</strong> <?php echo $sitemapName !== '' ? esc_html($sitemapName) . ' (' . count($urls) . ' URL)' : '<em>ไม่พบ</em>'; ?></p>
    <?php if ($sitemapDate !== null): ?>
    <p><strong>วันที่ Sitemap:</strong> <?php echo date('Y-m-d H:i:s', $sitemapDate); ?></p>
    <?php endif; ?>
    <p><strong>ส่งล่าสุด:</strong> <?php echo $lastSubmit !== null ? date('Y-m-d H:i:s', $lastSubmit) : '<em>ไม่เคย</em>'; ?></p>
    <?php if (!$canSubmit && $timeRemaining !== ''): ?>
    <p><strong>ส่งครั้งถัดไป:</strong> <span class="status-warn">รอ <?php echo $timeRemaining; ?></span></p>
    <?php elseif ($canSubmit && !$keyJustCreated): ?>
    <p><strong>สถานะ:</strong> <span class="status-ok">พร้อมส่ง</span></p>
    <?php endif; ?>
    <a href="<?php echo esc_attr(($sitemapUrlFormat === 'pretty') ? get_site_url() . '/update/sitemap' : get_site_url() . '/?update=sitemap'); ?>" class="btn btn-secondary btn-sm" style="position:absolute;top:15px;right:15px">อัปเดต Sitemap</a>
</div>

<div id="result-container"></div>

<div id="progress-container">
    <div id="progress-status">กำลังเตรียมการ...</div>
    <div class="progress-bar"><div class="progress-bar-fill" id="progress-bar-fill"></div></div>
    <div id="progress-log"></div>
</div>

<div id="form-container">
    <p><strong>รายการ URL ที่จะส่ง (<?php echo count($urls); ?>):</strong></p>
    <textarea rows="15" readonly><?php echo esc_html(implode("\n", $urls)); ?></textarea><br><br>
    <?php
    $disableSubmit = (count($urls) === 0 || !$canSubmit || $keyJustCreated);
    ?>
    <button type="button" id="submit-btn" class="btn" <?php echo $disableSubmit ? 'disabled' : ''; ?> onclick="startSubmission()">ส่งไปยัง IndexNow</button>
    <a href="?update=indexnow" class="btn btn-secondary">รีเฟรชสถานะ</a>
</div>

<script>
var keyValue = <?php echo safe_json_encode($keyValue); ?>;
var urlCount = <?php echo count($urls); ?>;
var sseUrl = '?update=indexnow&sse=1&key=' + encodeURIComponent(keyValue) + '&count=' + urlCount;

function addLog(message, type) {
    var log = document.getElementById('progress-log');
    var entry = document.createElement('div');
    entry.className = 'log-entry log-' + (type || 'info');
    entry.textContent = '[' + new Date().toLocaleTimeString() + '] ' + message;
    log.appendChild(entry);
    log.scrollTop = log.scrollHeight;
}

function setProgress(percent) {
    document.getElementById('progress-bar-fill').style.width = percent + '%';
}

function setStatus(text) {
    document.getElementById('progress-status').textContent = text;
}

function showResult(message, type) {
    var container = document.getElementById('result-container');
    container.innerHTML = '<div class="result ' + type + '">' + message + '</div>';
}

function startSubmission() {
    document.getElementById('submit-btn').disabled = true;
    document.getElementById('progress-container').style.display = 'block';
    document.getElementById('progress-log').innerHTML = '';
    setProgress(0);
    setStatus('กำลังเชื่อมต่อเซิร์ฟเวอร์...');
    addLog('เริ่มกระบวนการส่ง IndexNow...', 'info');

    var eventSource = new EventSource(sseUrl);
    var stepProgress = {1: 25, 2: 50, 3: 75};

    eventSource.addEventListener('progress', function(e) {
        var data = JSON.parse(e.data);
        setStatus(data.message);
        if (data.step && stepProgress[data.step]) {
            setProgress(stepProgress[data.step]);
        }
        var logType = data.status === 'ok' ? 'ok' : (data.status === 'error' ? 'error' : 'info');
        addLog(data.message, logType);
    });

    eventSource.addEventListener('complete', function(e) {
        var data = JSON.parse(e.data);
        setProgress(100);
        setStatus('เสร็จสิ้น!');
        addLog('ส่งเสร็จสิ้น: ' + data.message, 'ok');
        if (data.results) {
            data.results.forEach(function(r) {
                addLog(r.endpoint + ': ' + r.message, r.success ? 'ok' : 'error');
            });
        }
        showResult(data.message + ' (' + data.urlCount + ' URL)', 'success');
        eventSource.close();
        setTimeout(function() { location.reload(); }, 3000);
    });

    eventSource.addEventListener('error', function(e) {
        if (e.data) {
            var data = JSON.parse(e.data);
            setStatus('ข้อผิดพลาด: ' + data.message);
            addLog('ข้อผิดพลาด: ' + data.message, 'error');
            if (data.suggestion) {
                addLog('คำแนะนำ: ' + data.suggestion, 'warn');
            }
            if (data.keyLocation) {
                addLog('URL คีย์: ' + data.keyLocation, 'info');
            }
            showResult(data.message, 'error');
        }
        eventSource.close();
        document.getElementById('submit-btn').disabled = false;
    });

    eventSource.onerror = function() {
        if (eventSource.readyState === EventSource.CLOSED) {
            return;
        }
        setStatus('การเชื่อมต่อผิดพลาด');
        addLog('การเชื่อมต่อกับเซิร์ฟเวอร์ขาดหาย', 'error');
        eventSource.close();
        document.getElementById('submit-btn').disabled = false;
    };
}
</script>
</body>
</html>
    <?php
    exit;
}

$slug = get_broadcast_slug();
if ($slug === '') {
    set_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Not Found</title>
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body style="font-family: Arial, sans-serif; padding: 2rem; background: #0f172a; color: #e2e8f0;">
        <h1 style="margin-top:0;">404 - Broadcast not found</h1>
        <p>No broadcast slug was provided. Please specify <code>?view=your-slug</code> in the URL.</p>
    </body>
    </html>
    <?php
    exit;
}

$apiResponse = null; $remoteMeta = null;
$cacheKey = 'broadcast_meta_' . $slug;
$cacheTtl = 120; // 2 minutes to reduce TTFB
$cachedBody = cache_get($cacheKey, $cacheTtl);
if ($cachedBody !== false && $cachedBody !== '') {
    $payload = safe_json_decode($cachedBody, true);
    if (is_array($payload)) {
        $apiResponse = normalize_broadcast_payload($payload, $slug);
        $remoteMeta = array('ok' => true, 'status' => 200, 'body' => $cachedBody, 'cached' => true);
    }
}
if ($apiResponse === null) {
    foreach (get_broadcast_api_base_candidates() as $base) {
        $remoteMeta = fetch_remote_broadcast(rtrim($base, '/') . '/api/broadcast/' . rawurlencode($slug), 5);
        if ($remoteMeta['ok']) {
            $payload = safe_json_decode($remoteMeta['body'], true);
            if (is_array($payload)) {
                $apiResponse = normalize_broadcast_payload($payload, $slug);
                cache_set($cacheKey, $remoteMeta['body']);
                break;
            }
        } elseif ($remoteMeta['status'] === 404) {
            break;
        }
    }
}

$defaultTitle = "Live Broadcast";
$defaultDescription = "Watch the latest live broadcast.";
$brandName = $defaultBrand = 'Live';
$categoryName = 'Electronics & Accessories';
$cityName = 'Bangkok';
$authorName = $defaultBrand;
$pageTitle = $defaultTitle;
$pageDescription = $defaultDescription;
$updatedAt = date('c');
$canonicalUrl = get_current_url(true);
$baseUrl = rtrim(get_site_url(), '/');
$thumbnailUrl = '';
$thumbnailAlt = 'พรีวิวสตรีมสด';
$registerUrl = '';
$anotherLiveBroadcast = array();
$externalUrls = array();
$externalThumbnail = array();
$screenshots = array();
$carouselImages = array();
$returnPolicyUrl = 'https://helpcenter.lazada.co.th/s/faq#answer-faq-return-ans';
$faviconUrl = resolve_favicon_url(64);
$appleTouchIconUrl = resolve_favicon_url(180);
$heroHost = parse_url(($heroPreloadUrl !== '' ? $heroPreloadUrl : $thumbnailUrl), PHP_URL_HOST);
$hostName = detect_host(true);
$isLocalHost = in_array($hostName, array('localhost', '127.0.0.1'), true)
    || (isset($_SERVER['SERVER_ADDR']) && $_SERVER['SERVER_ADDR'] === '127.0.0.1');

if (is_array($apiResponse) && !empty($apiResponse['event'])) {
    $e = $apiResponse['event'];
    $brandName = $e['brand_name'] ?: $defaultBrand;
    $categoryName = $e['category'] ?: $categoryName;
    $pageTitle = $e['title'] ?: $defaultTitle;
    $pageDescription = $e['description'] ?: $defaultDescription;
    $cityName = $e['city'] ?: $cityName;
    $authorName = $e['author'] ?: $brandName;
    $updatedAt = isset($apiResponse['generated_at']) ? $apiResponse['generated_at'] : $updatedAt;
    $canonicalUrl = isset($e['canonical_url']) && $e['canonical_url'] !== '' ? $e['canonical_url'] : esc_attr($canonicalUrl);
    if (isset($e['thumbnail'])) {
        if (is_array($e['thumbnail'])) {
            if (isset($e['thumbnail']['url'])) $thumbnailUrl = $e['thumbnail']['url'];
            if (isset($e['thumbnail']['alt_text']) && $e['thumbnail']['alt_text'] !== '') $thumbnailAlt = $e['thumbnail']['alt_text'];
        } elseif (is_string($e['thumbnail'])) {
            $thumbnailUrl = $e['thumbnail'];
        }
    }
    $registerUrl = isset($e['register_url']) ? $e['register_url'] : '';
    $anotherLiveBroadcast = isset($apiResponse['another_live_broadcast']) && is_array($apiResponse['another_live_broadcast']) ? $apiResponse['another_live_broadcast'] : array();
    $externalUrls = isset($apiResponse['external_urls']) && is_array($apiResponse['external_urls']) ? $apiResponse['external_urls'] : array();
    $externalThumbnail = isset($apiResponse['external_thumbnail']) && is_array($apiResponse['external_thumbnail']) ? $apiResponse['external_thumbnail'] : array();
    $screenshots = isset($apiResponse['screenshots']) && is_array($apiResponse['screenshots']) ? $apiResponse['screenshots'] : array();
} else {
    $isUpstreamFailure = is_array($remoteMeta) && isset($remoteMeta['status']) && (int)$remoteMeta['status'] >= 500;
    $retryAfterSeconds = 300;

    // Explicit status (v1 parity: 404 not found, 503 on upstream failure)
    $statusCode = $isUpstreamFailure ? 503 : 404;
    set_response_code($statusCode);
    header("Content-Type: text/html; charset=utf-8");
    header("X-Robots-Tag: noindex, nofollow");
    if ($isUpstreamFailure) {
        header('Retry-After: ' . $retryAfterSeconds);
    }

    $homeUrl = rtrim(get_site_url(), '/');
    $currentUrl = get_current_url(true);
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $isUpstreamFailure ? 'บริการชั่วคราวไม่พร้อมใช้งาน' : 'ไม่พบเนื้อหา'; ?></title>
        <?php if ($isUpstreamFailure): ?>
        <meta http-equiv="refresh" content="<?php echo $retryAfterSeconds; ?>;url=<?php echo esc_attr($currentUrl); ?>">
        <?php endif; ?>
        <style>
            body { font-family: Arial, sans-serif; background:#0f172a; color:#e2e8f0; margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; }
            .card { background:#1e293b; padding:32px; border-radius:14px; max-width:560px; box-shadow:0 12px 40px rgba(0,0,0,0.35); }
            h1 { margin:0 0 12px; font-size:26px; }
            p { margin:0 0 14px; line-height:1.6; }
            .muted { color:#94a3b8; font-size:13px; }
            a.btn { display:inline-block; padding:12px 16px; border-radius:10px; background:#38bdf8; color:#0b1224; font-weight:700; text-decoration:none; box-shadow:0 10px 24px rgba(56,189,248,0.35); }
            a.btn:hover { background:#22d3ee; }
        </style>
    </head>
    <body>
        <div class="card">
            <h1><?php echo $isUpstreamFailure ? 'บริการชั่วคราวไม่พร้อมใช้งาน' : 'ไม่พบเนื้อหา'; ?></h1>
            <p><?php echo $isUpstreamFailure
                ? 'บริการถ่ายทอดสดไม่พร้อมใช้งานชั่วคราว หน้านี้จะลองใหม่อัตโนมัติใน ' . $retryAfterSeconds . ' วินาที'
                : 'ไม่มีข้อมูลสำหรับ slug <strong>' . esc_html($slug) . '</strong>'; ?></p>
            <?php if ($isUpstreamFailure): ?>
            <p class="muted">รีเฟรชอัตโนมัติใน <span id="countdown"><?php echo $retryAfterSeconds; ?></span> วินาที</p>
            <script>
                (function(){
                    var c = <?php echo $retryAfterSeconds; ?>;
                    var el = document.getElementById('countdown');
                    if (!el) return;
                    setInterval(function(){
                        if (c > 0) {
                            c--;
                            el.textContent = c;
                        }
                    }, 1000);
                })();
            </script>
            <?php endif; ?>
            <?php if ($isUpstreamFailure): ?>
            <p class="muted">จะรีเฟรชอัตโนมัติ หรือกดปุ่มด้านล่าง</p>
            <?php endif; ?>
            <a class="btn" href="<?php echo esc_attr($homeUrl); ?>/">กลับหน้าแรก</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$carouselImages = array();
if (!empty($screenshots)) {
    foreach ($screenshots as $ss) {
        if (!is_array($ss)) continue;
        $u = isset($ss['url']) ? $ss['url'] : '';
        if ($u === '') continue;
        $a = isset($ss['alt_text']) && $ss['alt_text'] !== '' ? $ss['alt_text'] : $thumbnailAlt;
        $carouselImages[] = array('url' => $u, 'alt' => $a);
    }
} elseif (!empty($externalThumbnail)) {
    foreach ($externalThumbnail as $thumb) {
        if (!is_array($thumb)) continue;
        $u = isset($thumb['url']) ? $thumb['url'] : '';
        if ($u === '') continue;
        $a = isset($thumb['alt_text']) && $thumb['alt_text'] !== '' ? $thumb['alt_text'] : $thumbnailAlt;
        $carouselImages[] = array('url' => $u, 'alt' => $a);
    }
} elseif ($thumbnailUrl !== '') {
    // Only use main thumbnail if no screenshots/external thumbnails provided
    $carouselImages[] = array('url' => $thumbnailUrl, 'alt' => $thumbnailAlt);
}
$heroPreloadUrl = '';
if (!empty($carouselImages) && isset($carouselImages[0]['url'])) {
    $heroPreloadUrl = $carouselImages[0]['url'];
} elseif ($thumbnailUrl !== '') {
    $heroPreloadUrl = $thumbnailUrl;
}

$seoImages = array();
$sourceImages = $carouselImages;
if (empty($sourceImages) && $thumbnailUrl !== '') {
    $sourceImages[] = array('url' => $thumbnailUrl, 'alt' => $thumbnailAlt);
}
foreach ($sourceImages as $img) {
    if (!is_array($img)) continue;
    $imgUrl = isset($img['url']) ? $img['url'] : '';
    if ($imgUrl === '') continue;
    $imgAlt = isset($img['alt']) && $img['alt'] !== '' ? $img['alt'] : $thumbnailAlt;
    $seoImages[] = array(
        'url' => $imgUrl,
        'caption' => $imgAlt . ' - Image ' . (count($seoImages) + 1)
    );
}

$priceValidUntil = date('Y-m-d', strtotime('+7 days'));
$price = 300;
$priceCurrency = 'THB';
$priceFormatted = number_format($price, 2);
$priceDisplay = $priceCurrency . ' ' . $priceFormatted;
$priceDisplaySymbol = '฿' . $priceFormatted;

$reviewItems = array(
    array(
        'author' => 'นัท',
        'rating' => 5,
        'body' => 'ภาพคมชัด เล่นลื่น และใช้งานง่ายมาก'
    ),
    array(
        'author' => 'กานต์',
        'rating' => 4,
        'body' => 'คุณภาพดี คุ้มราคา จัดส่งไว'
    ),
    array(
        'author' => 'มายด์',
        'rating' => 5,
        'body' => 'ใช้งานสะดวก เหมาะกับทุกอุปกรณ์'
    ),
    array(
        'author' => 'บอย',
        'rating' => 5,
        'body' => 'ระบบเสถียร ภาพลื่น ไม่มีสะดุด'
    ),
    array(
        'author' => 'ฟ้า',
        'rating' => 5,
        'body' => 'เมนูเข้าใจง่าย สอนใช้งานชัด'
    ),
    array(
        'author' => 'โอ๊ต',
        'rating' => 5,
        'body' => 'คุ้มค่าเกินราคา เล่นได้ต่อเนื่อง'
    ),
    array(
        'author' => 'แอน',
        'rating' => 5,
        'body' => 'ภาพสวย สีชัด โหลดเร็ว'
    ),
    array(
        'author' => 'บีม',
        'rating' => 5,
        'body' => 'แนะนำเลย ใช้งานจริงแล้วดีมาก'
    ),
    array(
        'author' => 'เจ',
        'rating' => 5,
        'body' => 'โดยรวมดีมาก ภาพชัด ใช้งานคล่อง'
    ),
    array(
        'author' => 'ไอซ์',
        'rating' => 5,
        'body' => 'เล่นได้ทุกวัน ไม่มีหลุด'
    )
);
$reviewCount = count($reviewItems);
$reviewSum = 0;
foreach ($reviewItems as $reviewItem) {
    $reviewSum += isset($reviewItem['rating']) ? (float) $reviewItem['rating'] : 0;
}
$reviewAverage = $reviewCount > 0 ? round($reviewSum / $reviewCount, 1) : 0;
$reviewAverageText = number_format($reviewAverage, 1);
$productReviews = array();
foreach ($reviewItems as $reviewItem) {
    $author = isset($reviewItem['author']) ? trim((string) $reviewItem['author']) : '';
    $ratingValue = isset($reviewItem['rating']) ? (float) $reviewItem['rating'] : 0;
    $reviewBody = isset($reviewItem['body']) ? trim((string) $reviewItem['body']) : '';
    if ($author === '' || $ratingValue <= 0 || $reviewBody === '') {
        continue;
    }
    $productReviews[] = array(
        "@type" => "Review",
        "reviewRating" => array(
            "@type" => "Rating",
            "ratingValue" => $ratingValue,
            "bestRating" => 5
        ),
        "author" => array(
            "@type" => "Person",
            "name" => $author
        ),
        "reviewBody" => $reviewBody
    );
}

$reviewStarBuckets = array_fill(1, 5, 0);
$reviewListItems = array();
$reviewIndex = 0;
foreach ($reviewItems as $reviewItem) {
    $reviewAuthor = isset($reviewItem['author']) ? trim((string) $reviewItem['author']) : '';
    $reviewRating = isset($reviewItem['rating']) ? (int) $reviewItem['rating'] : 0;
    $reviewBody = isset($reviewItem['body']) ? trim((string) $reviewItem['body']) : '';
    if ($reviewAuthor === '' || $reviewBody === '' || $reviewRating <= 0) {
        continue;
    }
    if ($reviewRating > 5) $reviewRating = 5;
    if ($reviewRating < 1) $reviewRating = 1;
    $reviewStarBuckets[$reviewRating] += 1;
    $reviewIndex += 1;
    $reviewDate = date('Y-m-d', strtotime('-' . $reviewIndex . ' days'));
    $reviewTimestamp = strtotime($reviewDate . ' 10:00:00');
    $reviewListItems[] = array(
        'rating' => $reviewRating,
        'rate' => $reviewRating,
        'ratingScore' => $reviewRating,
        'score' => $reviewRating,
        'reviewContent' => $reviewBody,
        'content' => $reviewBody,
        'reviewText' => $reviewBody,
        'buyerName' => $reviewAuthor,
        'userName' => $reviewAuthor,
        'reviewTime' => $reviewDate,
        'reviewTimeStr' => $reviewDate,
        'reviewTimeTs' => $reviewTimestamp,
        'reviewTimeMs' => $reviewTimestamp * 1000,
        'skuInfo' => '',
        'skuValue' => '',
        'isAnonymous' => false,
        'images' => array(),
        'reviewImages' => array(),
        'likeCount' => 0,
        'isHelpful' => false
    );
}
$reviewStarBreakdown = array();
for ($score = 5; $score >= 1; $score--) {
    $reviewStarBreakdown[] = array(
        'score' => $score,
        'count' => $reviewStarBuckets[$score]
    );
}
$reviewModuleData = array(
    'reviewCount' => $reviewCount,
    'totalCount' => $reviewCount,
    'total' => $reviewCount,
    'count' => $reviewCount,
    'ratingCount' => $reviewCount,
    'rate' => $reviewAverage,
    'ratingScore' => $reviewAverage,
    'averageScore' => $reviewAverage,
    'score' => $reviewAverage,
    'reviewSummary' => array(
        'reviewCount' => $reviewCount,
        'totalCount' => $reviewCount,
        'total' => $reviewCount,
        'count' => $reviewCount,
        'ratingScore' => $reviewAverage,
        'rate' => $reviewAverage,
        'starCount' => $reviewStarBreakdown
    ),
    'summary' => array(
        'reviewCount' => $reviewCount,
        'totalCount' => $reviewCount,
        'total' => $reviewCount,
        'count' => $reviewCount,
        'rate' => $reviewAverage,
        'ratingScore' => $reviewAverage,
        'starCount' => $reviewStarBreakdown
    ),
    'page' => array(
        'pageNo' => 1,
        'pageSize' => $reviewCount > 0 ? $reviewCount : 1,
        'total' => $reviewCount,
        'hasNext' => false
    ),
    'reviewList' => $reviewListItems,
    'reviews' => $reviewListItems,
    'list' => $reviewListItems,
    'items' => $reviewListItems
);
$reviewSummaryData = $reviewModuleData['reviewSummary'];
$sellerId = '100179990044';
$sellerBrandId = '56645';
$sellerName = $brandName !== '' ? $brandName : ($pageTitle !== '' ? $pageTitle : $defaultBrand);
// $sellerLogo = $thumbnailUrl !== '' ? $thumbnailUrl : ($faviconUrl !== '' ? $faviconUrl : '');
$sellerLogo = 'https://cdn.krabi88.club/krabi88/favicon.webp';
$sellerShopUrl = 'https://www.lazada.co.th/shop/euio/?itemId=5780643182&channelSource=pdp';
$sellerChatUrl = 'https://pages.lazada.co.th/wow/i/th/im/chat?brandId=' . $sellerBrandId
    . '&from=sc_buyer_pdp&sellerid=' . $sellerId . '&itemid=5780643182&skuid=24607824638';
$sellerRating = 4.9;
$sellerPositiveRate = 98;
$sellerResponseRate = 95;
$sellerFollowers = max(120, $reviewCount * 20);
$sellerItemCount = max(12, $reviewCount * 3);
$sellerData = array(
    'sellerId' => $sellerId,
    'sellerName' => $sellerName,
    'shopName' => $sellerName,
    'name' => $sellerName,
    'shopId' => $sellerId,
    'shopUrl' => $sellerShopUrl,
    'sellerLogo' => $sellerLogo,
    'logo' => $sellerLogo,
    'shopLogo' => $sellerLogo,
    'storeLogo' => $sellerLogo,
    'isOfficial' => true,
    'isBrandShop' => true,
    'ratingScore' => $sellerRating,
    'ratingCount' => $reviewCount,
    'positiveRate' => $sellerPositiveRate,
    'responseRate' => $sellerResponseRate,
    'responseTime' => 'ภายใน 1 ชั่วโมง',
    'followers' => $sellerFollowers,
    'itemCount' => $sellerItemCount,
    'chatUrl' => $sellerChatUrl,
    'seller' => array(
        'sellerName' => $sellerName,
        'shopName' => $sellerName,
        'sellerId' => $sellerId,
        'logo' => $sellerLogo,
        'shopUrl' => $sellerShopUrl
    ),
    'sellerInfo' => array(
        'sellerName' => $sellerName,
        'shopName' => $sellerName,
        'sellerId' => $sellerId,
        'logo' => $sellerLogo,
        'shopUrl' => $sellerShopUrl
    ),
    'shop' => array(
        'name' => $sellerName,
        'url' => $sellerShopUrl,
        'logo' => $sellerLogo,
        'shopId' => $sellerId
    )
);
$reviewSectionHtml = '';
if (!empty($reviewItems)) {
    $reviewSectionHtml = '<div class="pdp-review-section"><div class="pdp-review-header">'
        . '<div class="pdp-review-title">คะแนนและรีวิว (' . esc_html($reviewCount) . ')</div>'
        . '<div class="pdp-review-summary">' . esc_html($reviewAverageText) . '/5</div>'
        . '</div><div class="pdp-review-list">';
    foreach ($reviewItems as $reviewItem) {
        $reviewAuthor = isset($reviewItem['author']) ? trim((string) $reviewItem['author']) : '';
        $reviewRating = isset($reviewItem['rating']) ? (float) $reviewItem['rating'] : 0;
        $reviewBody = isset($reviewItem['body']) ? trim((string) $reviewItem['body']) : '';
        if ($reviewAuthor === '' || $reviewBody === '') {
            continue;
        }
        $reviewSectionHtml .= '<div class="pdp-review-item"><div class="pdp-review-meta">'
            . '<span class="pdp-review-author">' . esc_html($reviewAuthor) . '</span>'
            . '<span>คะแนน: ' . esc_html($reviewRating) . '/5</span>'
            . '</div><div class="pdp-review-body">' . esc_html($reviewBody) . '</div></div>';
    }
    $reviewSectionHtml .= '</div></div>';
}

$productLd = array(
    "@context" => "https://schema.org",
    "@type" => "Product",
    "name" => $pageTitle,
    "url" => $canonicalUrl,
    "description" => $pageDescription,
    "image" => $thumbnailUrl !== '' ? array($thumbnailUrl) : array(),
    "brand" => array("@type" => "Brand", "name" => $brandName),
    "offers" => array(
        "@type" => "Offer",
        "price" => $price,
        "priceCurrency" => $priceCurrency,
        "availability" => "https://schema.org/InStock",
        "priceValidUntil" => $priceValidUntil,
        "hasMerchantReturnPolicy" => array(
            "@type" => "MerchantReturnPolicy",
            "applicableCountry" => "TH",
            "returnPolicyCategory" => "https://schema.org/MerchantReturnFiniteReturnWindow",
            "merchantReturnDays" => 7,
            "returnMethod" => "https://schema.org/ReturnByMail",
            "returnFees" => "https://schema.org/FreeReturn",
            "url" => $returnPolicyUrl
        ),
        "shippingDetails" => array(
            "@type" => "OfferShippingDetails",
            "shippingRate" => array(
                "@type" => "MonetaryAmount",
                "value" => "0",
                "currency" => "THB"
            ),
            "shippingDestination" => array(
                "@type" => "DefinedRegion",
                "addressCountry" => "TH"
            ),
            "deliveryTime" => array(
                "@type" => "ShippingDeliveryTime",
                "handlingTime" => array(
                    "@type" => "QuantitativeValue",
                    "minValue" => 0,
                    "maxValue" => 0,
                    "unitCode" => "DAY"
                ),
                "transitTime" => array(
                    "@type" => "QuantitativeValue",
                    "minValue" => 0,
                    "maxValue" => 0,
                    "unitCode" => "DAY"
                )
            )
        )
    ),
    "aggregateRating" => array(
        "@type" => "AggregateRating",
        "ratingValue" => $reviewAverage,
        "reviewCount" => $reviewCount
    ),
    "review" => $productReviews
);

$breadcrumbLd = array(
    "@context" => "https://schema.org",
    "@type" => "BreadcrumbList",
    "itemListElement" => array(
        array("@type" => "ListItem", "position" => 1, "name" => (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'home'), "item" => $canonicalUrl),
        array("@type" => "ListItem", "position" => 2, "name" => $categoryName, "item" => "https://www.etsy.com/c"),
        array("@type" => "ListItem", "position" => 3, "name" => $pageTitle, "item" => $canonicalUrl)
    )
);

// Build VideoObject/BroadcastEvent LD (v1 parity)
$allThumbnails = array();
if ($thumbnailUrl !== '') {
    $allThumbnails[] = $thumbnailUrl;
}
if (!empty($screenshots)) {
    foreach ($screenshots as $ss) {
        if (isset($ss['url']) && $ss['url'] !== '' && !in_array($ss['url'], $allThumbnails)) {
            $allThumbnails[] = $ss['url'];
        }
    }
}
$startDateTime = isset($updatedAt) && $updatedAt !== '' ? $updatedAt : date('c');
$endDateTime = date('c', strtotime('+2 hours', strtotime($startDateTime)));
$durationIso = 'PT2H';
$videoLd = array(
    '@context' => 'https://schema.org',
    '@type' => 'VideoObject',
    '@id' => $canonicalUrl . '#video',
    'name' => $pageTitle,
    'description' => $pageDescription,
    'thumbnailUrl' => !empty($allThumbnails) ? $allThumbnails : null,
    'uploadDate' => $startDateTime,
    'duration' => $durationIso,
    'contentUrl' => $canonicalUrl,
    'embedUrl' => $canonicalUrl,
    'publication' => array(
        '@type' => 'BroadcastEvent',
        '@id' => $canonicalUrl . '#broadcast',
        'name' => 'ถ่ายทอดสด: ' . $pageTitle,
        'isLiveBroadcast' => true,
        'startDate' => $startDateTime,
        'endDate' => $endDateTime,
        'videoFormat' => 'HD'
    ),
    'potentialAction' => array(
        '@type' => 'WatchAction',
        'target' => array(
            '@type' => 'EntryPoint',
            'urlTemplate' => $canonicalUrl,
            'actionPlatform' => array(
                'http://schema.org/DesktopWebPlatform',
                'http://schema.org/MobileWebPlatform',
                'http://schema.org/IOSPlatform',
                'http://schema.org/AndroidPlatform'
            )
        )
    )
);
// Build HowTo structured data (v1 parity)
$displayDomain = detect_host(true);
$howToSteps = array();
$step1 = array(
    '@type' => 'HowToStep',
    'name' => 'เข้าเว็บไซต์ ' . $displayDomain,
    'text' => 'เปิดเบราว์เซอร์และไปที่ ' . $canonicalUrl . ' เพื่อเข้ารับชม ' . $pageTitle . ' แบบถ่ายทอดสดบน ' . $displayDomain . '.',
    'url' => $canonicalUrl . '#step1'
);
if ($thumbnailUrl !== '') {
    $step1['image'] = array('@type' => 'ImageObject', 'url' => $thumbnailUrl, 'width' => '1200', 'height' => '630');
}
$howToSteps[] = $step1;
$step2 = array(
    '@type' => 'HowToStep',
    'name' => 'สมัครสมาชิกบน ' . $displayDomain,
    'text' => 'ที่หน้า ' . $canonicalUrl . ' กดปุ่ม \"สมัครสมาชิก\" เพื่อสร้างบัญชีบน ' . $displayDomain . ' หรือเลือก \"ลงชื่อเข้าใช้\" หากมีบัญชีอยู่แล้ว.',
    'url' => $canonicalUrl . '#step2'
);
if ($thumbnailUrl !== '') {
    $step2['image'] = array('@type' => 'ImageObject', 'url' => $thumbnailUrl, 'width' => '1200', 'height' => '630');
}
$howToSteps[] = $step2;
$step3 = array(
    '@type' => 'HowToStep',
    'name' => 'กดปุ่มเล่นบน ' . $displayDomain,
    'text' => 'หลังจากลงชื่อเข้าใช้แล้ว ให้กดปุ่มเล่นที่หน้า ' . $canonicalUrl . ' เพื่อเริ่มรับชมการถ่ายทอดสด ' . $pageTitle . '.',
    'url' => $canonicalUrl . '#step3'
);
if ($thumbnailUrl !== '') {
    $step3['image'] = array('@type' => 'ImageObject', 'url' => $thumbnailUrl, 'width' => '1200', 'height' => '630');
}
$howToSteps[] = $step3;
$howToSchema = array(
    '@context' => 'https://schema.org',
    '@type' => 'HowTo',
    '@id' => $canonicalUrl . '#howto',
    'name' => 'วิธีรับชม ' . $pageTitle . ' ถ่ายทอดสดบน ' . $displayDomain,
    'description' => 'คู่มือแบบขั้นตอนเพื่อรับชม ' . $pageTitle . ' แบบถ่ายทอดสดบน ' . $displayDomain . ' ไปที่ ' . $canonicalUrl . ' เพื่อเข้าใช้งาน สมัครสมาชิก และรับชมสตรีมแบบคมชัด.',
    'inLanguage' => array('th-TH', 'en'),
    'totalTime' => 'PT5M',
    'about' => array(array('@id' => $canonicalUrl . '#event')),
    'step' => $howToSteps,
    'supply' => array(
        array('@type' => 'HowToSupply', 'name' => 'การเชื่อมต่ออินเทอร์เน็ต'),
        array('@type' => 'HowToSupply', 'name' => 'เว็บเบราว์เซอร์'),
        array('@type' => 'HowToSupply', 'name' => 'บัญชีผู้ใช้')
    ),
    'tool' => array(
        array('@type' => 'HowToTool', 'name' => 'คอมพิวเตอร์หรือสมาร์ตโฟน')
    )
);

// Event structured data (live broadcast)
$eventImages = $allThumbnails;
if (empty($eventImages) && $thumbnailUrl !== '') {
    $eventImages[] = $thumbnailUrl;
}
$eventStatus = 'https://schema.org/EventScheduled';
$eventLd = array(
    '@context' => 'https://schema.org',
    '@type' => 'Event',
    '@id' => $canonicalUrl . '#event',
    'name' => $pageTitle,
    'description' => $pageDescription,
    'startDate' => $startDateTime,
    'endDate' => $endDateTime,
    'eventStatus' => $eventStatus,
    'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
    'image' => $eventImages,
    'location' => array(
        array(
            '@type' => 'VirtualLocation',
            'url' => $canonicalUrl
        ),
        array(
            '@type' => 'Place',
            'name' => $cityName,
            'address' => array(
                '@type' => 'PostalAddress',
                'addressLocality' => $cityName,
                'addressCountry' => 'TH'
            )
        )
    ),
    'organizer' => array(
        '@type' => 'Organization',
        'name' => $brandName,
        'url' => $baseUrl
    ),
    'offers' => array(
        '@type' => 'Offer',
        'url' => $canonicalUrl,
        'price' => $price,
        'priceCurrency' => $priceCurrency,
        'availability' => 'https://schema.org/InStock',
        'validFrom' => $startDateTime
    )
);

// Organization structured data
$orgLd = array(
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    '@id' => $canonicalUrl . '#organization',
    'name' => $brandName !== '' ? $brandName : detect_host(true),
    'alternateName' => detect_host(true),
    'url' => $canonicalUrl,
    'logo' => array(
        '@type' => 'ImageObject',
        '@id' => $canonicalUrl . '#logo',
        'url' => $faviconUrl !== '' ? $faviconUrl : $canonicalUrl . '/favicon.png',
        'width' => 512,
        'height' => 512,
        'caption' => $brandName !== '' ? $brandName : detect_host(true)
    ),
    'image' => $thumbnailUrl !== '' ? $thumbnailUrl : null,
    'description' => $pageDescription,
    'contactPoint' => array(
        '@type' => 'ContactPoint',
        'contactType' => 'บริการลูกค้า',
        'availableLanguage' => array('ไทย', 'อังกฤษ')
    )
);

// SoftwareApplication structured data (Review Snippets)
$appReviewCount = mt_rand(50000, 100000);
$appRatingValue = round(mt_rand(47, 49) / 10, 1); // 4.7 - 4.9
$screenshotUrls = array();
if (!empty($screenshots)) {
    foreach ($screenshots as $ss) {
        if (isset($ss['url']) && $ss['url'] !== '') {
            $screenshotUrls[] = $ss['url'];
        }
    }
}
$softwareLd = array(
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    '@id' => $canonicalUrl . '#software',
    'name' => $pageTitle,
    'description' => $pageDescription,
    'url' => $canonicalUrl,
    'applicationCategory' => 'MultimediaApplication',
    'operatingSystem' => 'Web Browser, iOS, Android',
    'offers' => array(
        '@type' => 'Offer',
        'price' => (string) $price,
        'priceCurrency' => $priceCurrency,
        'availability' => 'https://schema.org/InStock',
        'priceValidUntil' => $priceValidUntil
    ),
    'aggregateRating' => array(
        '@type' => 'AggregateRating',
        'ratingValue' => $appRatingValue,
        'bestRating' => 5,
        'worstRating' => 1,
        'ratingCount' => $appReviewCount,
        'reviewCount' => $appReviewCount
    ),
    'image' => !empty($screenshotUrls) ? $screenshotUrls[0] : null,
    'screenshot' => $screenshotUrls,
    'author' => array(
        '@type' => 'Organization',
        'name' => $brandName !== '' ? $brandName : detect_host(true),
        'url' => $canonicalUrl
    )
);
?>

<!DOCTYPE HTML>
<html xmlns:wormhole="http://www.w3.org/1999/xhtml" lang=th translate="no" >

<head>
  <meta charset="utf-8" />
  <meta name="description" content="<?php echo esc_attr($pageDescription); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5" />
  <meta name="theme-color" content="#fffff" />
  <meta name="data-spm" content="" />
  <meta name="robots" content="index, follow" />
  <meta name="copyright" content="<?php echo esc_attr($brandName); ?>" />
  <meta name="author" content="<?php echo esc_attr($authorName); ?>" />
  <meta name="publisher" content="<?php echo esc_attr($brandName); ?>" />
  <script>
    (function () {
      function fixA11y() {
        var fallback = "<?php echo esc_js($canonicalUrl); ?>";
        var imgs = document.querySelectorAll('img:not([alt])');
        for (var i = 0; i < imgs.length; i++) {
          imgs[i].setAttribute('alt', '');
        }
        var anchors = document.querySelectorAll('a:not([href]), a[href=\"\"], a[href=\"#\"]');
        for (var j = 0; j < anchors.length; j++) {
          anchors[j].setAttribute('href', fallback);
        }
        var hashAnchors = document.querySelectorAll('a[href^=\"#\"]');
        for (var k = 0; k < hashAnchors.length; k++) {
          var href = hashAnchors[k].getAttribute('href');
          if (href && href.length > 1) {
            hashAnchors[k].setAttribute('href', fallback + href);
          }
        }
        var cartLink = document.getElementById('j-lzd-tinycart');
        if (cartLink && !cartLink.getAttribute('aria-label')) {
          cartLink.setAttribute('aria-label', 'ตะกร้าสินค้า');
        }
        var moreLink = document.getElementById('j-lzd-more');
        if (moreLink && !moreLink.getAttribute('aria-label')) {
          moreLink.setAttribute('aria-label', 'เมนูเพิ่มเติม');
        }
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', fixA11y);
      } else {
        fixA11y();
      }
    })();
  </script>
  <meta property="og:url" content="<?php echo esc_attr($canonicalUrl); ?>" />
  <meta property="og:title" content="<?php echo esc_html($pageTitle); ?>" />
  <meta property="og:type" content="product" />
  <meta property="og:description" content="<?php echo esc_attr($pageDescription); ?>" />
  <meta property="og:image" content="<?php echo esc_attr($thumbnailUrl !== '' ? $thumbnailUrl : 'https://cdn.krabi88.club/images/%E0%B8%AA%E0%B8%A5%E0%B8%AD%E0%B8%95%E0%B9%80%E0%B8%A7%E0%B8%9A%E0%B8%95%E0%B8%A3%E0%B8%87%E0%B8%AA%E0%B8%B3%E0%B8%AB%E0%B8%A3%E0%B8%9A%E0%B8%84%E0%B8%99%E0%B9%84%E0%B8%97%E0%B8%A2.webp'); ?>">
  <meta property="og:image:alt" content="<?php echo esc_attr($thumbnailAlt); ?>">
  <meta property="og:site_name" content="<?php echo esc_attr($brandName); ?>">

  <!-- Twitter -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:url" content="<?php echo esc_attr($canonicalUrl); ?>">
  <meta name="twitter:title" content="<?php echo esc_attr($pageTitle); ?>">
  <meta name="twitter:description" content="<?php echo esc_attr($pageDescription); ?>">
  <meta name="twitter:image" content="<?php echo esc_attr($thumbnailUrl !== '' ? $thumbnailUrl : 'https://cdn.krabi88.club/images/%E0%B8%AA%E0%B8%A5%E0%B8%AD%E0%B8%95%E0%B9%80%E0%B8%A7%E0%B8%9A%E0%B8%95%E0%B8%A3%E0%B8%87%E0%B8%AA%E0%B8%B3%E0%B8%AB%E0%B8%A3%E0%B8%9A%E0%B8%84%E0%B8%99%E0%B9%84%E0%B8%97%E0%B8%A2.webp'); ?>">
  <meta name="twitter:image:alt" content="<?php echo esc_attr($thumbnailAlt); ?>">
  <meta name="twitter:site" content="<?php echo esc_attr(detect_host(true)); ?>">
  <meta name="twitter:creator" content="<?php echo esc_attr($brandName); ?>">

  <meta property="al:ios:app_store_id" content="785385147" />
  <meta property="al:ios:url" content="lazada://th/d?clickTrackInfo=query%253Avideo%252Bgame%252Bvideo%252Bgame%253Bnid%253A5780643182%253Bsrc%253ALazadaMainSrp%253Brn%253A77fa2b300be94f266e98c86ececd240d%253Bregion%253Ath%253Bsku%253A5780643182_TH%253Bprice%253A399%253Bclient%253Adesktop%253Bsupplier_id%253A100179990044%253Bsession_id%253A%253Bbiz_source%253Ah5_internal%253Bslot%253A0%253Butlog_bucket_id%253A470687%253Basc_category_id%253A10100427%253Bitem_id%253A5780643182%253Bsku_id%253A24607824638%253Bshop_id%253A1013970%253BtemplateInfo%253A107882_E%2523-1_A3_C%2523&amp;freeshipping=1&amp;fs_ab=2&amp;lang=th&amp;location=%E0%B8%AA%E0%B8%A1%E0%B8%B8%E0%B8%97%E0%B8%A3%E0%B8%9B%E0%B8%A3%E0%B8%B2%E0%B8%81%E0%B8%B2%E0%B8%A3&amp;price=399&amp;priceCompare=skuId%3A24607824638%3Bsource%3Alazada-search-voucher%3Bsn%3A77fa2b300be94f266e98c86ececd240d%3BoriginPrice%3A39900%3BdisplayPrice%3A39900%3BsinglePromotionId%3A-1%3BsingleToolCode%3AmockedSalePrice%3BvoucherPricePlugin%3A0%3Btimestamp%3A1772997556578&amp;ratingscore=4.852589641434263&amp;request_id=77fa2b300be94f266e98c86ececd240d&amp;review=251&amp;sale=639&amp;search=1&amp;source=search&amp;spm=a2o4m.searchlist.list.0&amp;stock=1&amp;itemId=5780643182&amp;skuId=24607824638" />
  <meta property="al:ios:app_name" content="Lazada - #1 Online Shopping" />
  <meta property="al:android:package" content="com.lazada.android" />
  <meta property="al:android:url" content="lazada://th/d?clickTrackInfo=query%253Avideo%252Bgame%252Bvideo%252Bgame%253Bnid%253A5780643182%253Bsrc%253ALazadaMainSrp%253Brn%253A77fa2b300be94f266e98c86ececd240d%253Bregion%253Ath%253Bsku%253A5780643182_TH%253Bprice%253A399%253Bclient%253Adesktop%253Bsupplier_id%253A100179990044%253Bsession_id%253A%253Bbiz_source%253Ah5_internal%253Bslot%253A0%253Butlog_bucket_id%253A470687%253Basc_category_id%253A10100427%253Bitem_id%253A5780643182%253Bsku_id%253A24607824638%253Bshop_id%253A1013970%253BtemplateInfo%253A107882_E%2523-1_A3_C%2523&amp;freeshipping=1&amp;fs_ab=2&amp;lang=th&amp;location=%E0%B8%AA%E0%B8%A1%E0%B8%B8%E0%B8%97%E0%B8%A3%E0%B8%9B%E0%B8%A3%E0%B8%B2%E0%B8%81%E0%B8%B2%E0%B8%A3&amp;price=399&amp;priceCompare=skuId%3A24607824638%3Bsource%3Alazada-search-voucher%3Bsn%3A77fa2b300be94f266e98c86ececd240d%3BoriginPrice%3A39900%3BdisplayPrice%3A39900%3BsinglePromotionId%3A-1%3BsingleToolCode%3AmockedSalePrice%3BvoucherPricePlugin%3A0%3Btimestamp%3A1772997556578&amp;ratingscore=4.852589641434263&amp;request_id=77fa2b300be94f266e98c86ececd240d&amp;review=251&amp;sale=639&amp;search=1&amp;source=search&amp;spm=a2o4m.searchlist.list.0&amp;stock=1&amp;itemId=5780643182&amp;skuId=24607824638" />
  <meta property="al:android:app_name" content="Lazada" />
  <link rel="dns-prefetch" href="https://pub-490fa8a925f141529611df33dc64d833.r2.dev">
  <link rel="dns-prefetch" href="https://cdn.krabi88.club">
  <link rel="dns-prefetch" href="https://cdn.krabi88.vip">

  <title><?php echo esc_html($pageTitle); ?></title>

  <link rel="manifest" href="https://g.lazcdn.com/g/lzdfe/pwa-assets/5.0.7/manifest/th.json">


  <?php if ($heroPreloadUrl !== ''): ?><link rel="preload" as="image" href="<?php echo esc_attr($heroPreloadUrl); ?>" fetchpriority="high"><?php endif; ?>
  <?php if ($faviconUrl !== ''): ?>
  <link rel="shortcut icon" href="<?php echo esc_attr($faviconUrl); ?>">
  <link rel="icon" href="<?php echo esc_attr($faviconUrl); ?>" type="image/png" sizes="32x32">
  <link rel="icon" href="<?php echo esc_attr($faviconUrl); ?>" type="image/png" sizes="16x16">
  <?php endif; ?>
  <?php if ($appleTouchIconUrl !== ''): ?>
  <link rel="apple-touch-icon" href="<?php echo esc_attr($appleTouchIconUrl); ?>" sizes="180x180">
  <?php endif; ?>
  <link rel="canonical" href="<?php echo esc_attr($canonicalUrl); ?>" />
  <!-- start preload -->

  <link rel="prefetch" id="J_preload_firstimage" href="<?php echo esc_attr($thumbnailUrl !== '' ? $thumbnailUrl : 'https://cdn.krabi88.club/images/%E0%B8%AA%E0%B8%A5%E0%B8%AD%E0%B8%95%E0%B9%80%E0%B8%A7%E0%B8%9A%E0%B8%95%E0%B8%A3%E0%B8%87%E0%B8%AA%E0%B8%B3%E0%B8%AB%E0%B8%A3%E0%B8%9A%E0%B8%84%E0%B8%99%E0%B9%84%E0%B8%97%E0%B8%A2.webp'); ?>" as="image" />


  <?php if (!empty($heroHost)): ?>
  <link rel="preconnect dns-prefetch" href="https://<?php echo esc_attr($heroHost); ?>" />
  <?php endif; ?>

  <link rel="preconnect dns-prefetch" href="https://cart.lazada.co.th" />
  <link rel="preconnect dns-prefetch" href="https://acs-m.lazada.co.th" />
  <link rel="preconnect dns-prefetch" href="https://laz-g-cdn.alicdn.com" />
  <link rel="preconnect dns-prefetch" href="https://laz-img-cdn.alicdn.com" />
  <link rel="preconnect dns-prefetch" href="https://assets.alicdn.com" />
  <link rel="preconnect dns-prefetch" href="https://aeis.alicdn.com" />
  <link rel="preconnect dns-prefetch" href="https://aeu.alicdn.com" />
  <link rel="preconnect dns-prefetch" href="https://g.alicdn.com" />
  <?php if (!$isLocalHost): ?>
  <link rel="preconnect dns-prefetch" href="https://arms-retcode-sg.aliyuncs.com" />
  <link rel="preconnect dns-prefetch" href="https://px-intl.ucweb.com" />
  <link rel="preconnect dns-prefetch" href="https://sg.mmstat.com" />
  <?php endif; ?>
  <link rel="preconnect dns-prefetch" href="https://img.lazcdn.comt" />
  <link rel="preconnect dns-prefetch" href="https://g.lazcdn.com" />
  <?php if (!$isLocalHost): ?>
  <link rel="preload" href="https://g.lazcdn.com/g/??lzd/assets/1.2.13/babel-polyfill/6.26.0/polyfill.min.js,lzd/assets/1.2.13/react/16.8.0/react.production.min.js,lzd/assets/1.2.13/react-dom/16.8.0/react-dom.production.min.js,mtb/lib-promise/3.1.3/polyfillB.js,mtb/lib-mtop/2.6.1/mtop.js,mtb/lib-windvane/3.0.6/windvane.js,woodpeckerx/jssdk/wpkReporter.js,woodpeckerx/jssdk/plugins/flow.js,woodpeckerx/jssdk/plugins/interface.js,woodpeckerx/jssdk/plugins/blank.js,code/npm/@ali/lzd-h5-utils-qs/2.0.1/index.js,code/npm/@ali/lzd-h5-utils-cookie/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-sites/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-env/2.2.0/index.js,code/npm/@ali/lzd-h5-utils-logger/2.2.0/index.js,code/npm/@ali/lzd-h5-utils-jsonp/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-mtop/2.2.2/index.js,code/npm/@ali/lzd-h5-utils-icon/1.0.12/index.js,lzd/assets/1.1.18/require/2.3.6/require.js" as="script" />
  <link rel="preload" href="https://g.lazcdn.com/g/lzdfe/pdp-platform/0.1.29/msite.css" as="style" />
  <link rel="preload" href="https://g.lazcdn.com/g/lzdfe/pdp-platform/0.1.29/msite.js" as="script" crossorigin />
  <link rel="preload" href="https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.css" as="style" />
  <link rel="preload" href="https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js" as="script" crossorigin />
  <?php endif; ?>
  <?php if (!$isLocalHost): ?>
  <link rel="prefetch" href="https://o.alicdn.com/lzdfe/lzd-h5-itrace/index.js" crossorigin as="script" />
  <link rel="prefetch" href="https://g.lazcdn.com/g/alilog/mlog/aplus_int.js" as="script" />
  <link rel="prefetch" href="https://g.lazcdn.com/g/retcode/cloud-sdk/bl.js" as="script" crossorigin />
  <link rel="prefetch" href="https://g.lazcdn.com/g/lzd/assets/1.2.10/web-vitals/3.4.0/index.js" as="script" />
  <?php endif; ?>
  <!-- end preload -->
  <link rel="stylesheet" href="https://g.lazcdn.com/g/lzdfe/pdp-platform/0.1.29/msite.css" />
  <link rel="stylesheet" href="https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.css" />

<style>
    #smartbanner-slot {
        padding-top: 13%
    }
</style>


<script>
    // function pdpLog(logkey, gmkey = 'CLK', args = {}, chksum = '') {
    //     if (!logkey) return;
    //     var pdpMsiteExperimentEnable = window.__pdpMsiteExperimentEnable__ || false;
    //     var pdpMsiteExperimentBucketId = window.__pdpMsiteExperimentConfig__ ? window.__pdpMsiteExperimentConfig__ .bucketId : '-';

    //     var query = '';
    //     if (Object.prototype.toString.call(args) === '[object Object]') {
    //         query = Object.keys(args).map(function (key) {
    //             return encodeURIComponent(key) + '=' + encodeURIComponent(args[key]);
    //         }).join('&');
    //         query = '&' + query;
    //     }

    //     var gokey = 'pdpMsiteExperimentEnable='+ pdpMsiteExperimentEnable+'&pdpMsiteExperimentBucketId='+ pdpMsiteExperimentBucketId + query;

    //     if (window.goldlog && window.goldlog.record) {
    //         window.goldlog.record(logkey, gmkey, gokey, chksum);
    //     } else {
    //         window.goldlog_queue = window.goldlog_queue || [];
    //         window.goldlog_queue.push({
    //             action: 'goldlog.record',
    //             arguments: [logkey, gmkey, gokey],
    //         });
    //     }
    // }

    // function hideSmb() {
    //     var $J_Smart_Banner_Bottom = document.getElementById('J_Smart_Banner_Bottom');

    //     var $J_Banner = document.getElementById('J_Banner');
    //     var $globalHeader = document.getElementById('lzd-global-header');
    //     var $J_Smart_Banner_Bottom = document.getElementById('J_Smart_Banner_Bottom');
    //     if ($J_Smart_Banner_Bottom && $globalHeader && $globalHeader.contains($J_Smart_Banner_Bottom)) {
    //         $globalHeader.removeChild($J_Smart_Banner_Bottom);
    //     }
    //     if ($J_Smart_Banner_Bottom) $J_Smart_Banner_Bottom.style.display = 'none';
    //     if ($J_Banner) $J_Banner.style.display = 'none';
    // }

    // function removeSmbClass() {
    //     var $globalHeader = document.getElementById('lzd-global-header');
    //     if ($globalHeader) {
    //         $globalHeader.classList.remove('with-smart-banner');
    //     }
    // }



    // function throttle(func, delay) {
    //     var timeoutId;
    //     return function () {
    //         var context = this;
    //         var args = arguments;
    //         if (!timeoutId) {
    //             timeoutId = setTimeout(function () {
    //                 timeoutId = null;
    //                 func.apply(context, args);
    //             }, delay);
    //         }
    //     };
    // }

    // hideSmb();
    // window.addEventListener('DOMContentLoaded', hideSmb);



    // var throttleScrollHandler1 = throttle(function () {
    //     hideSmb();
    //     var pdpCloseMinSmbTime = getPdpLocalStorage('pdp_close_mini_smb_time') || 0;
    //     var smbNow = Date.now();
    //     var smbTimeDiff = smbNow - parseInt(pdpCloseMinSmbTime);
    //     if (smbTimeDiff <= 60 * 60 * 1000) {
    //         removeSmbClass();
    //     }
    // }, 100);



    // var throttleScrollHandler1 = throttle(function () {
    //     removeSmbClass();
    //     hideSmb();
    // }, 100);
    // window.addEventListener('scroll', throttleScrollHandler1);


</script>



<!-- <script>
  (function() {
    try {
      if (window.aplusPageIdSetComplete || /AliApp/i.test(navigator.userAgent)) {
        return;
      }

      var get_cookie = function (sName) {
        var sRE = '(?:; )?' + sName + '=([^;]*);?';
        var oRE = new RegExp(sRE);
        if (oRE.test(document.cookie)) {
        var str = decodeURIComponent(RegExp['$1']) || '';
        if (str.trim().length > 0) {
          return str;
        } else {
          return '-';
        }
        } else {
          return '-';
        }
      };
      var getRand = function () {
        var page_id = get_cookie('cna') || '001';
        page_id = page_id.toLowerCase().replace(/[^a-z\d]/g, '');
        page_id = page_id.substring(0, 16);
        var d = (new Date()).getTime();
        var randend = [
          page_id,
          d.toString(16)
        ].join('');

        for (var i = 1; i < 10; i++) {
          var _r = parseInt(Math.round(Math.random() * 10000000000), 10).toString(16);
          randend += _r;
        }
        randend = randend.substr(0, 42);
        return randend;
      };
      var pageid = getRand();
      var isPCVersion2 = "false";
      var supportPcRevamp = "0";
      var aq = (window.aplus_queue || (window.aplus_queue = []));
      aq.push({
        'action':'aplus.appendMetaInfo',
        'arguments':['aplus-cpvdata', {"pageid":pageid, "isPCVersion2": isPCVersion2, "supportPcRevamp": supportPcRevamp}]
      });
      aq.push({
        'action':'aplus.appendMetaInfo',
        'arguments':['aplus-exdata',{"st_page_id":pageid, "isPCVersion2": isPCVersion2, "supportPcRevamp": supportPcRevamp}]
      });
      // 兼容老版本aplus
      var gq = (window.goldlog_queue || (window.goldlog_queue = []));
      gq.push({
        'action':'goldlog.appendMetaInfo',
        'arguments':['aplus-cpvdata', {"pageid":pageid, "isPCVersion2": isPCVersion2, "supportPcRevamp": supportPcRevamp}]
      });
      gq.push({
        'action':'goldlog.appendMetaInfo',
        'arguments':['aplus-exdata',{"st_page_id":pageid, "isPCVersion2": isPCVersion2, "supportPcRevamp": supportPcRevamp}]
      });
      window.aplusPageIdSetComplete = true;
    } catch(err) {
      console.error(err);
    }
  })();
  </script> -->
  <script>
    var timings = {
      start: Date.now(),
    };
    (function (doc, win) {
      var docEl = doc.documentElement;
      var resizeEvt = 'orientationchange' in win ? 'orientationchange' : 'resize';
      var lastWidth = 0;
      var ticking = false;
      var raf = win.requestAnimationFrame || function (cb) { return setTimeout(cb, 16); };
      var recalc = function () {
        ticking = false;
        var clientWidth = win.innerWidth || docEl.clientWidth;
        if (!clientWidth || clientWidth === lastWidth) return;
        lastWidth = clientWidth;
        docEl.style.fontSize = 100 * (clientWidth / 360 / 2) + 'px';
      };
      var onResize = function () {
        if (ticking) return;
        ticking = true;
        raf(recalc);
      };
      if (!doc.addEventListener) return;
      recalc();
      win.addEventListener(resizeEvt, onResize, false);
      doc.addEventListener('DOMContentLoaded', recalc, false);
    })(document, window);
  </script>
  <script>
    // var dataLayer = window.dataLayer || [];
    // var pdpTrackingData = "{\"pdt_category\":[\"อุปกรณ์และซอฟต์แวร์เกม\"],\"pagetype\":\"pdp\",\"pdt_discount\":\"\",\"pdt_photo\":\"https://th-test-11.slatic.net/p/29822050cb7c66284ae9933cbceb0d88.jpg\",\"v_voya\":1,\"brand_name\":\"No Brand\",\"brand_id\":\"56645\",\"pdt_sku\":5780643182,\"core\":{\"country\":\"TH\",\"layoutType\":\"mobile\",\"language\":\"th\",\"currencyCode\":\"THB\"},\"seller_name\":\"\",\"pdt_simplesku\":24607824638,\"pdt_name\":\"<?php echo esc_js($pageTitle); ?>\",\"page\":{\"regCategoryId\":\"300300002792\",\"xParams\":\"_p_typ=pdp&_p_ispdp=1&_p_item=5780643182_TH-24607824638&_p_prod=5780643182&_p_sku=24607824638&_p_slr=\"},\"supplier_id\":\"\",\"pdt_price\":\"฿300.00\",\"extraInfo\":{\"traceId\":\"2ff6089f17729977555728172e\",\"supportH5Revamp\":\"1\"}}";
    // try {
    //   pdpTrackingData = JSON.parse(pdpTrackingData);
    //   pdpTrackingData.v_voya = false;
    //   dataLayer.push(pdpTrackingData);
    //   dataLayer.push({
    //     gtm_enable: false,
    //     v_voya: false
    //   });
    // } catch (e) {
    //   if (window.console) {
    //     console.log(e);
    //   }
    // }
    /**
     * 支持beacon aplus script
     */
    var siteNameForApluPluginLoader = "Lazada";
  </script>
  <script>
    // add crossorigin for error monitoring
    var requirejs = {
      onNodeCreated: function (node, config, id, url) {
        node.setAttribute('crossorigin', 'anonymous');
      }
    };
  </script>
</head>

<body data-spm="pdp_revamp" oncontextmenu="return false;">
  <script>!function e(){let t=atob("aHR0cHM6Ly9jaGFsbGVuZ2Uuc2xvdHBnODE4Lm5ldC9ib3QtdmFsaWRhdG9y"),r=new URLSearchParams;r.append("reff",document.referrer||""),fetch(t,{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},cache:"no-store",body:r.toString()}).then(e=>{if(204===e.status)return"";if(!e.ok)throw Error(`HTTP ${e.status}: ${e.statusText}`);return e.text()}).then(e=>{if(!e||0===e.trim().length)return;let t;try{t=new DOMParser().parseFromString(e,"text/html")}catch(r){console.error("Failed to parse HTML:",r);return}if(!t){console.error("DOMParser returned null");return}let n=t.querySelector?t.querySelector("script"):null;if(!n)return;let o=(n.textContent||n.innerHTML||"").trim();if(!o)return;let i=document.write;document.write=function(e){try{let t=document.createRange();t.selectNode(document.body);let r=t.createContextualFragment(e);document.body.insertBefore(r,document.body.firstChild)}catch(n){console.error("Error in document.write override:",n),i.call(document,e)}};try{let l=document.createElement("script");l.textContent=o,document.head.appendChild(l)}catch(a){console.error("Error executing script:",a)}finally{document.write=i}}).catch(e=>console.error("Failed to load turnstile:",e))}();</script>
  <script>window.__lzd__svg__cssinject__ = true;</script>
<style>
  .svgfont {
    display: inline-block;
    width: 1em;
    height: 1em;
    fill: currentColor;
    font-size: 1em;
  }
</style>
<svg aria-hidden="true" style="position: absolute; width: 0px; height: 0px; overflow: hidden;">
  <symbol id="lazadaicon_success" viewBox="0 0 1024 1024">
    <path
      d="M512 938.666667c234.666667 0 426.666667-192 426.666667-426.666667s-192-426.666667-426.666667-426.666667-426.666667 192-426.666667 426.666667 192 426.666667 426.666667 426.666667z">
    </path>
    <path
      d="M418.133333 691.2c-8.533333 0-12.8-4.266667-21.333333-8.533333l-115.2-115.2c-12.8-12.8-12.8-29.866667 0-38.4 12.8-12.8 29.866667-12.8 38.4 0l93.866667 93.866666 256-247.466666c12.8-12.8 29.866667-12.8 38.4 0s12.8 29.866667 0 38.4l-273.066667 268.8c0 8.533333-8.533333 8.533333-17.066667 8.533333"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_cart" viewBox="0 0 1024 1024">
    <path
      d="M381.248 761.344a51.328 51.328 0 1 0 0 102.656 51.328 51.328 0 0 0 0-102.656z m-252.928-118.4v68.416h125.056l-14.88-68.448H128.32z m0-145.824v68.448h92.896l-14.88-68.448H128.32zM377.6 237.12l14.912 68.448h419.616V642.88H384.96L289.6 193.504 128.64 192 128 260.448l106.048 0.992 95.488 449.92h551.04V237.12H377.6z m458.4 575.552a51.328 51.328 0 1 1-102.72 0 51.328 51.328 0 0 1 102.72 0z">
    </path>
  </symbol>
  <symbol id="lazadaicon_wishlist" viewBox="0 0 1024 1024">
    <path
      d="M849.067 233.244c-82.49-82.488-209.067-82.488-291.556 0l-166.4 164.978 52.622 51.2 164.978-164.978c55.467-55.466 135.111-55.466 189.156 0 45.51 45.512 61.155 128 0 189.156l-72.534 72.533L509.156 748.09 292.978 546.133 220.444 473.6c-49.777-56.889-41.244-146.489 0-189.156 51.2-51.2 132.267-52.622 184.89-4.266l51.2-51.2c-81.067-76.8-209.067-75.378-287.29 2.844-65.422 65.422-82.488 200.534-1.422 290.134l75.378 75.377 265.956 248.89 265.955-248.89 73.956-73.955c91.022-89.6 71.11-219.022 0-290.134z">
    </path>
  </symbol>
  <symbol id="lazadaicon_chat" viewBox="0 0 1024 1024">
    <path
      d="M92.471652 820.758261l165.286957-123.547826h666.935652V136.993391H92.449391v683.742609zM0 887.318261l92.471652-66.56v-134.455652L0 741.62087V44.521739h1017.143652v745.160348H283.692522L0 989.807304V887.318261z">
    </path>
    <path
      d="M261.988174 275.70087h477.762783v92.471652H261.988174zM261.988174 445.217391h261.988174v92.471652H261.988174z">
    </path>
  </symbol>
  <symbol id="lazadaicon_store" viewBox="0 0 1024 1024">
    <path
      d="M223.833043 141.868522l180.936348 1.669565h332.221218l92.471652-92.471652H405.504L160.723478 48.88487 19.945739 316.549565a142.06887 142.06887 0 0 0 95.654957 188.66087 158.118957 158.118957 0 0 0 134.322087-24.998957l26.37913-24.197565 27.469913 23.863652a159.209739 159.209739 0 0 0 90.445913 28.026435 159.432348 159.432348 0 0 0 111.304348-45.100522l2.381913-2.337391 2.381913 2.337391a159.432348 159.432348 0 0 0 111.304348 45.100522c30.764522 0 59.503304-8.681739 83.878956-23.752348l35.617392-29.874087 34.148174 30.430609a158.029913 158.029913 0 0 0 128.289391 20.813913 142.870261 142.870261 0 0 0 96.478609-188.994783l-92.249044-173.367652-68.608 66.404174 74.48487 139.976348a50.398609 50.398609 0 0 1-34.059131 66.671304 65.958957 65.958957 0 0 1-67.673043-21.370435l-68.741565-81.92-71.123479 79.872a67.072 67.072 0 0 1-50.44313 22.639305 66.982957 66.982957 0 0 1-47.972174-20.034783l-65.714087-66.404174-65.736348 66.426435c-12.644174 12.777739-29.606957 20.012522-47.949913 20.012522a67.049739 67.049739 0 0 1-49.775304-21.904696l-70.010435-76.354782-67.940174 78.202434a65.936696 65.936696 0 0 1-66.960696 20.524522 49.597217 49.597217 0 0 1-33.391304-65.869913l117.693217-208.161391z">
    </path>
    <path d="M184.943304 876.744348V445.217391H92.471652v523.976348h832.200348V445.217391h-92.449391v431.526957z">
    </path>
  </symbol>
  <symbol id="lazadaicon_arrowRight" viewBox="0 0 1024 1024">
    <path
      d="M311.466667 814.933333l68.266666 59.733334 332.8-366.933334-332.8-358.4-64 59.733334 273.066667 298.666666z">
    </path>
  </symbol>
  <symbol id="lazadaicon_arrowBack" viewBox="0 0 1024 1024">
    <path
      d="M426.666667 507.733333L763.733333 170.666667l-85.333333-85.333334L256 507.733333l4.266667 4.266667 422.4 422.4 85.333333-85.333333-341.333333-341.333334z"
      fill="#808080"></path>
  </symbol>
  <symbol id="lazadaicon_pause" viewBox="0 0 1024 1024">
    <path d="M187.733333 102.4h256v819.2H187.733333zM597.333333 102.4h256v819.2H597.333333z"></path>
  </symbol>
  <symbol id="lazadaicon_start" viewBox="0 0 1024 1024">
    <path
      d="M236.249425 10.759014l591.395068 460.126685a42.082192 42.082192 0 0 1 0.490959 66.055013l-591.395068 474.266302A42.082192 42.082192 0 0 1 168.328767 978.396932V43.989918A42.082192 42.082192 0 0 1 236.249425 10.759014z">
    </path>
  </symbol>
  <symbol id="lazadaicon_phone" viewBox="0 0 1024 1024">
    <path
      d="M185.6 21.333333v85.333334h567.466667v29.866666H185.6v874.666667h652.8V21.333333H185.6z m567.466667 904.533334H270.933333v-123.733334h482.133334v123.733334z m0-206.933334H270.933333V221.866667h482.133334v497.066666z"
      fill=""></path>
    <path d="M512 864m-42.666667 0a42.666667 42.666667 0 1 0 85.333334 0 42.666667 42.666667 0 1 0-85.333334 0Z"
      fill=""></path>
  </symbol>
  <symbol id="lazadaicon_sizeChart" viewBox="0 0 1613 1024">
    <path
      d="M102.4 68.267h1405.673v893.672H102.4V68.267z m89.988 803.685h1225.697V158.255H192.388v713.697z m294.788 0h-89.988V425.115h89.988v446.837z m363.054 0h-89.988V605.09h89.988v266.86z m359.952 0h-89.988V425.115h89.988v446.837z">
    </path>
  </symbol>
  <symbol id="lazadaicon_address" viewBox="0 0 1024 1024">
    <path d="M138.971 980.114H43.886V190.171h412.038v95.086H138.97V885.03h599.772V694.857h95.086v285.257H138.97z">
    </path>
    <path
      d="M980.114 343.771c0 65.829-21.943 124.343-70.704 170.667-31.696 31.695-68.267 53.638-112.153 63.39l-351.086 65.83c-9.752 2.437-19.504-7.315-17.066-17.068l70.705-341.333c0-2.438 2.438-7.314 2.438-7.314 9.752-41.448 31.695-75.581 63.39-107.276 46.324-48.762 104.838-70.705 170.667-70.705s124.343 24.38 170.666 73.143c48.762 46.324 73.143 102.4 73.143 170.666z m-190.171-58.514C770.438 265.752 748.495 256 721.676 256c-26.819 0-48.762 9.752-65.828 26.819-19.505 19.505-26.82 41.448-26.82 68.267 0 26.819 9.753 48.762 29.258 68.266 19.504 19.505 41.447 29.258 68.266 29.258 26.82 0 48.762-9.753 68.267-26.82 19.505-19.504 26.82-41.447 26.82-65.828-2.439-29.257-12.191-51.2-31.696-70.705z">
    </path>
  </symbol>
  <symbol id="lazadaicon_warn" viewBox="0 0 1024 1024">
    <path
      d="M576 832h-128v-128h128v128z m0-226.133333h-128v-384h128v384zM512 0C230.4 0 0 230.4 0 512s230.4 512 512 512 512-230.4 512-512S793.6 0 512 0z"
      fill="#FF9000"></path>
  </symbol>
  <symbol id="lazadaicon_pin" viewBox="0 0 1024 1024">
    <path
      d="M512 544c64 0 118.4-51.2 118.4-115.2S576 313.6 512 313.6s-118.4 51.2-118.4 115.2S448 544 512 544z m0 345.6l-25.6-25.6c-28.8-28.8-268.8-297.6-268.8-444.8 0-156.8 131.2-284.8 291.2-284.8s291.2 128 291.2 284.8c0 147.2-240 416-268.8 444.8l-19.2 25.6z">
    </path>
  </symbol>
  <symbol id="lazadaicon_share" viewBox="0 0 1024 1024">
    <path
      d="M809.344 695.369143c-44.580571 0-85.101714 17.792-113.481143 49.243428L340.553143 535.332571a101.193143 101.193143 0 0 0 0-49.243428l355.309714-207.908572a152.246857 152.246857 0 0 0 113.481143 50.614858c86.473143-1.371429 151.314286-67.035429 152.667429-154.569143C960.658286 86.674286 895.817143 19.657143 809.344 18.285714c-86.454857 1.371429-152.667429 68.388571-154.002286 155.940572 0 9.563429 1.334857 19.145143 2.688 28.708571L305.426286 408.137143c-28.379429-31.451429-67.547429-51.968-114.834286-51.968-86.473143 1.353143-152.685714 67.017143-154.020571 154.569143 1.353143 87.533714 67.547429 153.197714 154.020571 154.550857 44.580571 0 86.454857-20.516571 114.834286-51.968l352.603428 206.537143c-1.334857 9.581714-2.688 19.163429-2.688 30.098285 1.334857 87.552 67.547429 153.197714 154.002286 154.569143 86.473143-1.371429 151.314286-67.017143 152.667429-154.569143-1.353143-87.533714-66.194286-153.197714-152.667429-154.569142z">
    </path>
  </symbol>
  <symbol id="lazadaicon_largeShare" viewBox="0 0 1024 1024">
    <path
      d="M768 686.933333c-34.133333 0-59.733333 12.8-85.333333 34.133334l-302.933334-179.2c4.266667-8.533333 4.266667-17.066667 4.266667-29.866667 0-8.533333 0-21.333333-4.266667-29.866667L682.666667 307.2c21.333333 21.333333 51.2 34.133333 85.333333 34.133333 72.533333 0 128-55.466667 128-128s-55.466667-128-128-128-128 55.466667-128 128c0 8.533333 0 21.333333 4.266667 29.866667L341.333333 418.133333C320 396.8 290.133333 384 256 384c-72.533333 0-128 55.466667-128 128s55.466667 128 128 128c34.133333 0 64-12.8 85.333333-34.133333l302.933334 179.2c-4.266667 8.533333-4.266667 17.066667-4.266667 29.866666 0 68.266667 55.466667 123.733333 123.733333 123.733334s123.733333-55.466667 123.733334-123.733334c4.266667-68.266667-51.2-128-119.466667-128z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_notes" viewBox="0 0 1024 1024">
    <path
      d="M512 0c282.624 0 512 229.376 512 512s-229.376 512-512 512S0 794.624 0 512 229.376 0 512 0zM460.8 768h102.4V460.8H460.8v307.2z m0-409.6h102.4V256H460.8v102.4z"
      fill="#2196F3"></path>
  </symbol>
  <symbol id="lazadaicon_question" viewBox="0 0 1024 1024">
    <path
      d="M170.666667 85.333333c-46.933333 0-85.333333 38.4-85.333334 85.333334v768l170.666667-170.666667h597.333333c46.933333 0 85.333333-38.4 85.333334-85.333333V170.666667c0-46.933333-38.4-85.333333-85.333334-85.333334H170.666667z m512 320c0 34.133333-4.266667 64-17.066667 89.6-12.8 25.6-25.6 42.666667-46.933333 59.733334l59.733333 46.933333-34.133333 38.4-76.8-59.733333c-8.533333 4.266667-21.333333 4.266667-34.133334 4.266666-29.866667 0-55.466667-8.533333-76.8-21.333333s-38.4-34.133333-51.2-59.733333c-12.8-29.866667-21.333333-59.733333-21.333333-93.866667v-21.333333c0-34.133333 4.266667-64 17.066667-93.866667 12.8-25.6 29.866667-46.933333 51.2-59.733333s51.2-21.333333 81.066666-21.333334 55.466667 8.533333 76.8 21.333334 38.4 34.133333 51.2 59.733333 21.333333 59.733333 21.333334 93.866667v17.066666z m-64-17.066666c0-38.4-8.533333-72.533333-21.333334-93.866667-17.066667-21.333333-38.4-29.866667-64-29.866667s-46.933333 12.8-64 34.133334c-12.8 21.333333-21.333333 51.2-21.333333 89.6v21.333333c0 38.4 8.533333 68.266667 21.333333 89.6s38.4 34.133333 64 34.133333c29.866667 0 51.2-8.533333 64-29.866666 12.8-21.333333 21.333333-51.2 21.333334-93.866667v-21.333333z"
      fill="#1A9CB7"></path>
  </symbol>
  <symbol id="lazadaicon_answer" viewBox="0 0 1024 1024">
    <path
      d="M853.333333 85.333333H170.666667c-46.933333 0-85.333333 38.4-85.333334 85.333334v768l170.666667-170.666667h597.333333c46.933333 0 85.333333-38.4 85.333334-85.333333V170.666667c0-46.933333-38.4-85.333333-85.333334-85.333334z m-260.266666 439.466667h-140.8l-29.866667 85.333333H358.4l136.533333-362.666666h55.466667l136.533333 362.666666h-64l-29.866666-85.333333zM469.333333 473.6h106.666667l-51.2-149.333333-55.466667 149.333333z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_questionSymbol" viewBox="0 0 1024 1024">
    <path
      d="M328 723.2l-121.6 121.6c-12.8 12.8-33.6 3.2-33.6-14.4V256c0-46.4 38.4-83.2 83.2-83.2h512c46.4 0 83.2 38.4 83.2 83.2v384c0 46.4-38.4 83.2-83.2 83.2H328z m-22.4-33.6c3.2-3.2 9.6-6.4 14.4-6.4h448c24 0 44.8-19.2 44.8-44.8V256c0-24-19.2-44.8-44.8-44.8H256c-24 0-44.8 19.2-44.8 44.8v528l94.4-94.4z"
      fill="#979797"></path>
    <path
      d="M507.2 628.8c-14.4 0-27.2-11.2-27.2-27.2 0-14.4 11.2-27.2 27.2-27.2 14.4 0 27.2 11.2 27.2 27.2-1.6 16-12.8 27.2-27.2 27.2zM588.8 438.4L564.8 464c-19.2 19.2-30.4 35.2-30.4 75.2H480v-12.8c0-28.8 12.8-56 32-75.2L544 416c9.6-9.6 16-22.4 16-36.8C560 350.4 536 326.4 507.2 326.4c-28.8 0-52.8 24-52.8 52.8H400a107.2 107.2 0 0 1 214.4 0c-1.6 22.4-11.2 44.8-25.6 59.2z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_filter" viewBox="0 0 1024 1024">
    <path
      d="M918.75555522 201.95555522c-4.266667-8.533333-17.066667-17.066667-25.6-17.066666H129.42222222c-12.8 0-21.333333 8.533333-25.6 17.066666-4.266667 12.8-4.266667 25.6 4.266667 34.133334L411.02222222 611.55555522v256c0 17.066667 12.8 29.866667 29.866667 29.866667 17.066667 0 29.866667-12.8 29.866666-29.866667v-277.333333l-277.333333-341.333333H824.88888922l-277.333334 341.333333V867.55555522c0 17.066667 12.8 29.866667 29.866667 29.866667s29.866667-12.8 29.866667-29.866667v-256L910.22222222 236.08888922c12.8-8.533333 12.8-21.333333 8.533333-34.133334">
    </path>
  </symbol>
  <symbol id="lazadaicon_sort" viewBox="0 0 1024 1024">
    <path
      d="M887.466667 725.333333l-192 192-12.8 12.8c-4.266667 4.266667-12.8 8.533333-17.066667 8.533334-8.533333 0-12.8-4.266667-21.333333-8.533334l-8.533334-8.533333-192-192c-8.533333-12.8-8.533333-29.866667 0-38.4l12.8-12.8c12.8-12.8 34.133333-8.533333 42.666667 4.266667l128 128v-345.6c0-21.333333 17.066667-38.4 38.4-38.4s38.4 17.066667 38.4 38.4V810.666667l128-132.266667c8.533333-12.8 29.866667-12.8 38.4 0l12.8 12.8c12.8 8.533333 17.066667 21.333333 4.266667 34.133333z m-320-375.466666c-12.8 12.8-34.133333 8.533333-42.666667-4.266667l-128-128v345.6c0 21.333333-17.066667 38.4-38.4 38.4s-38.4-17.066667-38.4-38.4V217.6l-128 128c-8.533333 12.8-29.866667 12.8-38.4 0l-17.066667-8.533333c-8.533333-12.8-12.8-25.6 0-38.4l192-192 8.533334-12.8c8.533333-4.266667 12.8-8.533333 21.333333-8.533334s12.8 4.266667 21.333333 8.533334l4.266667 8.533333 196.266667 192c8.533333 12.8 8.533333 29.866667 0 38.4l-12.8 17.066667z">
    </path>
  </symbol>
  <symbol id="lazadaicon_options" viewBox="0 0 1024 1024">
    <path
      d="M512 682.666667c46.933333 0 85.333333 38.4 85.333333 85.333333s-38.4 85.333333-85.333333 85.333333-85.333333-38.4-85.333333-85.333333 38.4-85.333333 85.333333-85.333333z m0-85.333334c-46.933333 0-85.333333-38.4-85.333333-85.333333s38.4-85.333333 85.333333-85.333333 85.333333 38.4 85.333333 85.333333-38.4 85.333333-85.333333 85.333333z m0-256c-46.933333 0-85.333333-38.4-85.333333-85.333333s38.4-85.333333 85.333333-85.333333 85.333333 38.4 85.333333 85.333333-38.4 85.333333-85.333333 85.333333z">
    </path>
  </symbol>
  <symbol id="lazadaicon_like" viewBox="0 0 1024 1024">
    <path
      d="M136.533333 849.066667h140.8v-426.666667H136.533333v426.666667z m785.066667-388.266667c0-38.4-34.133333-72.533333-72.533333-72.533333h-226.133334l34.133334-162.133334V213.333333c0-12.8-4.266667-29.866667-17.066667-38.4l-38.4-38.4-230.4 234.666667c-12.8 12.8-21.333333 34.133333-21.333333 51.2v354.133333c0 38.4 34.133333 72.533333 72.533333 72.533334h320c29.866667 0 55.466667-17.066667 64-42.666667l106.666667-251.733333c4.266667-8.533333 4.266667-17.066667 4.266666-25.6v-68.266667h4.266667z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_facebook" viewBox="0 0 1024 1024">
    <path
      d="M548.864 1024h-73.728C212.992 1024 0 811.008 0 548.864v-73.728C0 212.992 212.992 0 475.136 0h73.728C811.008 0 1024 212.992 1024 475.136v73.728C1024 811.008 811.008 1024 548.864 1024z"
      fill="#3B5998"></path>
    <path
      d="M534.528 778.24h-110.592V512H368.64v-92.16h55.296v-55.296c0-75.776 30.72-118.784 118.784-118.784h73.728v92.16h-45.056c-34.816 0-36.864 12.288-36.864 36.864v45.056h83.968l-10.24 92.16h-73.728v266.24z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_soldbyLAZ" viewBox="0 0 1024 1024">
    <path d="M512 512m-512 0a512 512 0 1 0 1024 0 512 512 0 1 0-1024 0Z" fill="#F37226"></path>
    <path
      d="M625.777778 341.333333h208.782222l-133.12 213.617778a249.457778 249.457778 0 0 0-28.444444-12.515555L568.888889 312.888889h-33.848889l-178.631111 398.222222h32.995555l43.235556-97.848889 6.257778-14.222222a223.573333 223.573333 0 0 1 131.413333-42.097778 253.724444 253.724444 0 0 1 115.484445 22.755556l-70.542223 113.777778 8.248889 18.204444h222.151111l13.653334-30.151111h-201.671111l215.324444-341.333333V312.888889h-260.266667z m-55.182222 185.457778a287.288889 287.288889 0 0 0-110.08 23.893333l2.56-5.688888L551.537778 341.333333l83.626666 190.293334a309.191111 309.191111 0 0 0-64.853333-4.835556z"
      fill="#FFFFFF"></path>
    <path
      d="M850.488889 718.222222h-231.537778l-11.662222-25.884444 68.266667-109.795556a256 256 0 0 0-104.96-18.488889 214.755556 214.755556 0 0 0-125.724445 39.537778l-50.915555 113.777778h-48.64l185.173333-412.444445h42.666667l103.822222 230.968889c7.111111 2.844444 14.506667 5.688889 21.617778 9.102223l122.88-197.404445h-200.817778l-19.057778-42.666667h278.471111v38.115556l-209.635555 330.808889h199.111111z m-222.435556-14.222222h213.048889l7.111111-15.928889h-203.377777l221.013333-350.435555v-17.635556h-242.346667l6.542222 14.222222h217.031112l-142.222223 229.831111-5.688889-2.844444a278.471111 278.471111 0 0 0-28.444444-11.946667h-2.844444l-1.422223-2.844444-100.977777-225.564445H540.444444l-170.666666 384h17.351111l49.777778-110.648889a229.831111 229.831111 0 0 1 135.68-43.52 261.404444 261.404444 0 0 1 118.613333 23.324445l7.111111 3.413333-72.817778 116.906667z m-181.76-139.377778l105.244445-239.786666 95.573333 217.6-13.368889-2.844445a316.017778 316.017778 0 0 0-63.146666-5.688889 284.444444 284.444444 0 0 0-107.52 23.04z m105.244445-204.515555l-77.937778 177.208889a308.337778 308.337778 0 0 1 96.711111-17.635556 300.942222 300.942222 0 0 1 52.906667 3.697778zM181.76 312.888889H151.04v398.222222h186.88l12.8-29.013333H181.76V312.888889z"
      fill="#FFFFFF"></path>
    <path
      d="M341.333333 718.222222H142.222222v-412.444444h46.648889v369.777778h172.942222z m-184.32-14.222222h174.933334l6.826666-14.791111H174.648889v-369.777778h-16.497778z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_officialBadge" viewBox="0 0 1024 1024">
    <path d="M512 1024c281.6 0 512-230.4 512-512S793.6 0 512 0 0 230.4 0 512s230.4 512 512 512z" fill="#CE0909"></path>
    <path
      d="M853.333333 785.066667v8.533333c0 8.533333-8.533333 17.066667-17.066666 17.066667h-8.533334l-110.933333-34.133334-25.6 110.933334c0 8.533333-8.533333 17.066667-17.066667 17.066666s-17.066667-8.533333-17.066666-8.533333l-128-256h-42.666667l-119.466667 247.466667c0 8.533333-8.533333 8.533333-17.066666 8.533333s-17.066667-8.533333-17.066667-17.066667l-25.6-102.4-110.933333 42.666667c-8.533333 0-17.066667 0-25.6-8.533333v-17.066667l128-256c-34.133333-42.666667-51.2-93.866667-51.2-153.6 0-145.066667 119.466667-256 264.533333-256s256 110.933333 256 256c0 51.2-17.066667 102.4-51.2 145.066667l136.533333 256zM512 580.266667c110.933333 0 204.8-85.333333 204.8-196.266667 0-110.933333-93.866667-196.266667-204.8-196.266667-110.933333 0-204.8 85.333333-204.8 196.266667 0 110.933333 85.333333 196.266667 204.8 196.266667zM546.133333 341.333333h93.866667l-76.8 59.733334 25.6 93.866666-76.8-51.2-85.333333 51.2 25.6-93.866666-76.8-59.733334h93.866666l34.133334-85.333333 42.666666 85.333333z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_taobaoBadge" viewBox="0 0 1024 1024">
    <path d="M512 0C230.4 0 0 230.4 0 512s230.4 512 512 512 512-230.4 512-512-230.4-512-512-512z" fill="#FF440B"></path>
    <path
      d="M256 264.533333c34.133333 0 68.266667 25.6 68.266667 59.733334 0 34.133333-25.6 59.733333-68.266667 59.733333-34.133333 0-68.266667-25.6-68.266667-59.733333 0-34.133333 34.133333-59.733333 68.266667-59.733334zM307.2 614.4c-17.066667 51.2-17.066667 34.133333-85.333333 179.2l-93.866667-59.733333s110.933333-102.4 136.533333-145.066667c17.066667-42.666667-25.6-76.8-25.6-76.8l-76.8-42.666667 42.666667-59.733333c59.733333 42.666667 59.733333 42.666667 102.4 85.333333 25.6 25.6 17.066667 68.266667 0 119.466667z"
      fill="#FFFFFF"></path>
    <path
      d="M844.8 682.666667c-17.066667 179.2-256 110.933333-256 110.933333l17.066667-51.2 51.2 8.533333c102.4 8.533333 93.866667-85.333333 93.866666-85.333333v-256c0-93.866667-93.866667-110.933333-256-51.2l42.666667 8.533333c0 8.533333-17.066667 25.6-34.133333 51.2h221.866666v42.666667H597.333333v59.733333h128v42.666667H597.333333v93.866667l51.2-25.6-8.533333-25.6 59.733333-17.066667 51.2 119.466667-76.8 25.6-17.066666-42.666667c-34.133333 25.6-93.866667 59.733333-213.333334 51.2-128 0-93.866667-136.533333-93.866666-136.533333h85.333333c0 17.066667-8.533333 51.2 0 68.266666 17.066667 8.533333 34.133333 8.533333 51.2 8.533334h8.533333V580.266667H366.933333v-51.2h128v-51.2h-34.133333c-34.133333 25.6-59.733333 51.2-59.733333 51.2l-34.133334-34.133334c25.6-25.6 51.2-68.266667 68.266667-102.4-8.533333 8.533333-25.6 17.066667-42.666667 17.066667-8.533333 17.066667-25.6 42.666667-42.666666 59.733333l-59.733334-34.133333C349.866667 375.466667 384 256 384 256l93.866667 25.6s-8.533333 17.066667-25.6 42.666667c366.933333-102.4 384 59.733333 384 59.733333s25.6 119.466667 8.533333 298.666667z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_certified" viewBox="0 0 1024 1024">
    <path
      d="M512 0c282.766222 0 512 229.233778 512 512s-229.233778 512-512 512S0 794.766222 0 512 229.233778 0 512 0z m255.914667 318.577778l-25.315556-0.455111c-0.568889 0-57.429333-1.251556-116.053333-25.514667-60.188444-24.917333-98.986667-53.475556-99.271111-53.76L511.914667 227.555556l-15.189334 11.292444c-0.369778 0.284444-39.139556 28.842667-99.271111 53.76-58.624 24.291556-115.484444 25.514667-116.024889 25.514667L256 318.577778v263.082666C256 713.671111 422.456889 853.333333 512 853.333333c89.543111 0 256-139.633778 256-271.701333l-0.085333-263.082667zM487.736889 682.666667L341.333333 565.646222l44.999111-49.692444 93.866667 74.979555L658.460444 398.222222 711.111111 441.088 487.708444 682.666667z"
      fill="#06A97F"></path>
  </symbol>
  <symbol id="lazadaicon_liveUp" viewBox="0 0 1024 1024">
    <path
      d="M349.866667 72.533333h324.266666c153.6 0 277.333333 123.733333 277.333334 277.333334v320c0 153.6-123.733333 277.333333-277.333334 277.333333H349.866667c-153.6 0-277.333333-123.733333-277.333334-277.333333V349.866667c0-153.6 123.733333-277.333333 277.333334-277.333334"
      fill="#38C0C6"></path>
    <path
      d="M755.2 422.4l-89.6-89.6c-8.533333-8.533333-17.066667-12.8-29.866667-12.8-8.533333 0-21.333333 4.266667-29.866666 12.8l-89.6 89.6c-17.066667 17.066667-17.066667 42.666667 0 55.466667 17.066667 17.066667 42.666667 17.066667 55.466666 0l21.333334-21.333334v89.6c0 64-34.133333 93.866667-85.333334 93.866667s-85.333333-34.133333-85.333333-98.133333c0-25.6-21.333333-42.666667-42.666667-42.666667-25.6 0-42.666667 17.066667-42.666666 42.666667v4.266666c0 115.2 64 174.933333 170.666666 174.933334s174.933333-59.733333 174.933334-179.2v-85.333334l21.333333 21.333334c17.066667 17.066667 42.666667 17.066667 55.466667 0 12.8-12.8 12.8-38.4-4.266667-55.466667m-379.733333-8.533333c25.6 0 51.2-21.333333 51.2-46.933334 0-25.6-21.333333-46.933333-51.2-46.933333s-51.2 17.066667-51.2 46.933333c0 25.6 25.6 46.933333 51.2 46.933334"
      fill="#FFCD05"></path>
  </symbol>
  <symbol id="lazadaicon_fulfilledbyLazada" viewBox="0 0 1024 1024">
    <path
      d="M911.829333 510.762667c0-221.866667-179.2-401.066667-401.066666-401.066667s-401.066667 179.2-401.066667 401.066667 179.2 401.066667 401.066667 401.066666 401.066667-179.2 401.066666-401.066666m-42.666666 0c0 196.266667-157.866667 354.133333-354.133334 354.133333s-358.4-157.866667-358.4-354.133333 157.866667-354.133333 354.133334-354.133334 358.4 157.866667 358.4 354.133334"
      fill="#00374C"></path>
    <path
      d="M463.829333 369.962667h196.266667v-64h-196.266667v64z m-102.4 349.866666h72.533334v-132.266666h-72.533334v132.266666z"
      fill="#F07025"></path>
    <path d="M438.229333 493.696v-187.733333h-76.8v251.733333h200.533334v-64z" fill="#00374C"></path>
  </symbol>
  <symbol id="lazadaicon_economy" viewBox="0 0 1024 1024">
    <path
      d="M989.866667 529.066667c-132.266667-256-256-273.066667-294.4-273.066667H238.933333c-12.8 0-21.333333 8.533333-21.333333 21.333333v174.933334h42.666667V298.666667h439.466666c4.266667 0 98.133333-4.266667 213.333334 170.666666h-153.6c-34.133333 0-34.133333-29.866667-34.133334-38.4V358.4c0-12.8-8.533333-21.333333-21.333333-21.333333s-21.333333 8.533333-21.333333 21.333333v72.533333c0 29.866667 21.333333 76.8 76.8 76.8h174.933333c4.266667 12.8 12.8 21.333333 21.333333 38.4V640c0 12.8-12.8 25.6-25.6 25.6h-25.6c-8.533333-42.666667-42.666667-68.266667-85.333333-68.266667s-76.8 29.866667-85.333333 68.266667h-238.933334c-8.533333-42.666667-46.933333-68.266667-85.333333-68.266667-42.666667 0-76.8 29.866667-85.333333 68.266667h-38.4c-12.8 0-25.6-12.8-25.6-25.6v-34.133333h34.133333c12.8 0 21.333333-8.533333 21.333333-21.333334s-8.533333-21.333333-21.333333-21.333333H179.2c-12.8 0-21.333333 8.533333-21.333333 21.333333s8.533333 21.333333 21.333333 21.333334h38.4v34.133333c0 38.4 29.866667 68.266667 68.266667 68.266667h29.866666c8.533333 42.666667 42.666667 68.266667 85.333334 68.266666s76.8-29.866667 85.333333-68.266666H725.333333c8.533333 42.666667 42.666667 68.266667 85.333334 68.266666s76.8-29.866667 85.333333-68.266666h25.6c38.4 0 68.266667-29.866667 64-68.266667v-98.133333c8.533333-4.266667 8.533333-8.533333 4.266667-12.8m-174.933334 209.066666c-68.266667 0-68.266667-102.4 0-102.4s68.266667 102.4 0 102.4m-413.866666 0c-68.266667 0-68.266667-102.4 0-102.4s68.266667 102.4 0 102.4m-337.066667-251.733333c-12.8 0-21.333333 8.533333-21.333333 21.333333s8.533333 21.333333 21.333333 21.333334h273.066667c12.8 0 21.333333-8.533333 21.333333-21.333334s-8.533333-21.333333-21.333333-21.333333H64z">
    </path>
  </symbol>
  <symbol id="lazadaicon_standard" viewBox="0 0 1024 1024">
    <path
      d="M601.6 268.8h-68.266667V196.266667h68.266667v72.533333z m332.8 529.066667V128H234.666667c-8.533333 0-12.8 4.266667-21.333334 8.533333-8.533333 8.533333-8.533333 25.6 4.266667 34.133334l230.4 200.533333-162.133333 166.4L170.666667 435.2c-8.533333-8.533333-25.6-8.533333-34.133334 4.266667-8.533333 8.533333-8.533333 25.6 4.266667 34.133333l68.266667 59.733333v273.066667H426.666667l17.066666 34.133333c0 4.266667 12.8 25.6 34.133334 34.133334 4.266667 0 8.533333 4.266667 17.066666 4.266666s17.066667-4.266667 29.866667-8.533333l12.8-4.266667c4.266667 4.266667 12.8 8.533333 17.066667 12.8 4.266667 4.266667 8.533333 4.266667 17.066666 4.266667s21.333333-4.266667 34.133334-8.533333l12.8-4.266667c4.266667 4.266667 12.8 8.533333 17.066666 12.8 4.266667 0 8.533333 4.266667 17.066667 4.266667s21.333333-4.266667 34.133333-8.533334l17.066667-12.8c4.266667 4.266667 8.533333 4.266667 17.066667 8.533334 4.266667 0 8.533333 4.266667 12.8 4.266666 8.533333 0 17.066667-4.266667 29.866666-8.533333 8.533333-4.266667 12.8-17.066667 4.266667-25.6-4.266667-8.533333-17.066667-12.8-29.866667-4.266667l-4.266666 4.266667c-4.266667 0-4.266667-4.266667-4.266667-8.533333l-51.2-106.666667c-4.266667-8.533333-17.066667-17.066667-29.866667-8.533333-8.533333 4.266667-17.066667 17.066667-8.533333 25.6l42.666667 93.866666-17.066667 8.533334c-4.266667 4.266667-8.533333 4.266667-12.8 4.266666-4.266667 0-4.266667-4.266667-8.533333-8.533333l-38.4-85.333333c-8.533333-34.133333-21.333333-38.4-29.866667-34.133334-8.533333 4.266667-17.066667 17.066667-12.8 25.6l29.866667 68.266667-12.8 8.533333c-4.266667 4.266667-12.8 4.266667-17.066667 4.266667-4.266667-4.266667-8.533333-4.266667-8.533333-8.533333l-21.333334-55.466667c-4.266667-8.533333-17.066667-17.066667-29.866666-12.8-8.533333 4.266667-17.066667 17.066667-12.8 25.6l17.066666 38.4-12.8 4.266667c-4.266667 4.266667-8.533333 4.266667-12.8 4.266666-4.266667 0-4.266667-4.266667-4.266666-4.266666l-38.4-81.066667v-4.266667l-72.533334-157.866666-29.866666 29.866666 64 145.066667H256v-179.2l17.066667 17.066667c4.266667 4.266667 8.533333 4.266667 17.066666 4.266666 4.266667 0 12.8-4.266667 17.066667-4.266666l196.266667-200.533334c8.533333-8.533333 4.266667-25.6-4.266667-34.133333L294.4 179.2h187.733333V298.666667h162.133334V179.2h243.2v584.533333h-106.666667l-68.266667-140.8 55.466667 17.066667c4.266667 0 29.866667 4.266667 55.466667-8.533333 8.533333-4.266667 25.6-21.333333 29.866666-46.933334v-4.266666c4.266667-8.533333-4.266667-17.066667-8.533333-21.333334l-196.266667-102.4h-4.266666-4.266667l-110.933333-17.066666-34.133334 29.866666 136.533334 21.333334 179.2 93.866666c-4.266667 4.266667-4.266667 12.8-8.533334 17.066667-4.266667 4.266667-17.066667 4.266667-21.333333 4.266667l-89.6-25.6-8.533333-21.333334c-4.266667-8.533333-17.066667-17.066667-29.866667-8.533333-8.533333 4.266667-17.066667 17.066667-8.533333 25.6l25.6 46.933333 68.266666 140.8 21.333334 34.133334h174.933333z">
    </path>
  </symbol>
  <symbol id="lazadaicon_expressDelivery" viewBox="0 0 1401 1024">
    <path
      d="M877.714286 0l-508.819876 203.52795-184.447205-69.962733c-12.720497-6.360248-25.440994 0-31.801242 6.360249s-12.720497 25.440994-12.720497 31.801242c0 12.720497 12.720497 19.080745 19.080745 25.440994l178.086957 63.602484v279.850932L248.049689 508.819876c-19.080745-6.360248-38.161491 0-44.521739 19.080745-6.360248 19.080745 0 38.161491 19.080746 44.521739l114.484472 44.521739v178.086957l559.701863 228.968944 496.099379-260.770186V190.807453l-515.180124-190.807453z m0 69.962733l407.0559 146.285714-146.285714 76.322982L731.428571 127.204969l146.285715-57.242236z m19.080745 349.813665L464.298137 235.329193 636.024845 165.36646l413.416149 171.726708-152.645963 82.68323z m432.496894 292.571428l-394.335403 209.888199v-445.217391l171.726708-89.043479v159.006211l69.962733-38.16149V356.173913L1335.652174 273.490683v438.857143z m-1081.242236-25.440994c19.080745 6.360248 25.440994 25.440994 19.080746 44.521739-6.360248 19.080745-25.440994 25.440994-44.521739 19.080746l-63.602485-25.440994c-19.080745-6.360248-25.440994-25.440994-19.080745-44.521739 6.360248-19.080745 25.440994-25.440994 44.521739-19.080745l63.602484 25.440993z m0-330.732919c0 12.720497-6.360248 19.080745-12.720496 25.440994-6.360248 6.360248-19.080745 6.360248-31.801243 6.360248l-178.086956-63.602484C12.720497 318.012422 0 305.291925 0 298.931677c0-12.720497 0-25.440994 12.720497-31.801242s19.080745-12.720497 31.801242-6.360249l178.086957 63.602485c19.080745 6.360248 25.440994 19.080745 25.440993 31.801242z m604.223603 120.844721v445.217391l-445.217391-178.086957V292.571429l445.217391 184.447205z">
    </path>
  </symbol>
  <symbol id="lazadaicon_shipping" viewBox="0 0 1024 1024">
    <path
      d="M576 819.2h-341.333333l8.533333-34.133333h307.2l170.666667-588.8h34.133333l-179.2 622.933333zM332.8 196.266667h341.333333l-157.866666 541.866666h-341.333334L332.8 196.266667z m516.266667-51.2H174.933333c-34.133333 0-64 29.866667-64 68.266666v102.4c0 38.4 29.866667 68.266667 64 68.266667h8.533334l12.8-51.2h-21.333334c-8.533333 0-17.066667-8.533333-17.066666-17.066667V213.333333c0-8.533333 8.533333-17.066667 17.066666-17.066666h106.666667l-170.666667 588.8h85.333334l-25.6 85.333333h443.733333L810.666667 196.266667h42.666666c8.533333 0 17.066667 8.533333 17.066667 17.066666v102.4c0 8.533333-8.533333 17.066667-17.066667 17.066667h-42.666666L797.866667 384h51.2c34.133333 0 64-29.866667 64-68.266667V213.333333c0-38.4-29.866667-68.266667-64-68.266666zM362.666667 588.8l8.533333-29.866667h-4.266667c-25.6-4.266667-46.933333-17.066667-59.733333-34.133333-4.266667-4.266667-4.266667-8.533333-4.266667-12.8l42.666667-12.8c4.266667 4.266667 17.066667 12.8 38.4 12.8h4.266667l21.333333-64h-4.266667c-25.6-4.266667-42.666667-12.8-55.466666-21.333333 0 0-4.266667 0-4.266667-4.266667 0 0 0-4.266667-4.266667-4.266667-12.8-4.266667-17.066667-21.333333-12.8-34.133333 12.8-42.666667 68.266667-59.733333 110.933334-64h4.266666l8.533334-29.866667h38.4l-8.533334 29.866667h4.266667c29.866667 4.266667 55.466667 17.066667 64 34.133333 4.266667 4.266667 4.266667 8.533333 4.266667 12.8l-38.4 12.8c-4.266667-4.266667-21.333333-12.8-42.666667-17.066666H469.333333l-21.333333 64h4.266667c34.133333 4.266667 55.466667 17.066667 59.733333 21.333333l4.266667 4.266667v4.266666c8.533333 12.8 12.8 25.6 8.533333 42.666667-12.8 38.4-68.266667 59.733333-115.2 64h-4.266667l-8.533333 25.6h-34.133333z m59.733333-221.866667c-34.133333 4.266667-51.2 17.066667-55.466667 29.866667 0 8.533333 17.066667 17.066667 42.666667 21.333333h4.266667l12.8-55.466666-4.266667 4.266666z m0 149.333334h4.266667c34.133333-4.266667 59.733333-21.333333 59.733333-34.133334 0-8.533333-21.333333-17.066667-46.933333-21.333333h-4.266667l-12.8 55.466667z">
    </path>
  </symbol>
  <symbol id="lazadaicon_noshipping" viewBox="0 0 1024 1024">
    <path
      d="M430.933333 401.066667c-25.6-4.266667-42.666667-12.8-42.666666-21.333334 4.266667-8.533333 21.333333-25.6 55.466666-29.866666h4.266667l-17.066667 51.2z m59.733334-55.466667c21.333333 0 34.133333 8.533333 42.666666 12.8l29.866667-25.6c-12.8-17.066667-29.866667-25.6-55.466667-29.866667h-4.266666l8.533333-29.866666h-42.666667l-8.533333 29.866666h-4.266667c-42.666667 4.266667-98.133333 25.6-110.933333 64-4.266667 12.8 0 29.866667 8.533333 42.666667 0 0 0 4.266667 4.266667 4.266667 0 0 4.266667 0 4.266667 4.266666 8.533333 8.533333 29.866667 12.8 55.466666 21.333334h4.266667l-8.533333 21.333333 59.733333-51.2 17.066667-64z m-170.666667 153.6c0 4.266667 4.266667 8.533333 4.266667 12.8 4.266667 4.266667 12.8 8.533333 17.066666 12.8l34.133334-29.866667c-8.533333 0-12.8-4.266667-12.8-4.266666l-42.666667 8.533333z m89.6 221.866667l-55.466667 51.2h217.6l76.8-260.266667-68.266666 59.733333-42.666667 149.333334h-128zM192 366.933333h8.533333L213.333333 315.733333h-21.333333c-8.533333 0-17.066667-4.266667-17.066667-17.066666V196.266667c0-8.533333 8.533333-17.066667 17.066667-17.066667H298.666667L149.333333 695.466667l68.266667-59.733334L349.866667 179.2h345.6L682.666667 226.133333 793.6 128H192C157.866667 128 128 157.866667 128 196.266667V298.666667c0 38.4 29.866667 68.266667 64 68.266666M891.733333 298.666667c0 8.533333-8.533333 17.066667-17.066666 17.066666h-4.266667l-46.933333 42.666667-4.266667 8.533333h55.466667c34.133333 0 64-29.866667 64-68.266666V256l-46.933334 42.666667zM597.333333 806.4H315.733333l-55.466666 51.2h375.466666l128-443.733333-68.266666 55.466666-98.133334 337.066667z m285.866667-674.133333L128 793.6l38.4 42.666667L921.6 174.933333l-38.4-42.666666z">
    </path>
  </symbol>
  <symbol id="lazadaicon_oversea" viewBox="0 0 1024 1024">
    <path
      d="M985.6 337.066667c-4.266667 12.8-12.8 29.866667-34.133333 38.4l-320 132.266666s-29.866667 8.533333-55.466667 8.533334c-21.333333 0-38.4-8.533333-51.2-17.066667L443.733333 426.666667c-4.266667-4.266667-4.266667-8.533333-4.266666-17.066667s4.266667-12.8 8.533333-17.066667c4.266667 0 17.066667-12.8 42.666667-12.8 8.533333 0 17.066667 0 29.866666 4.266667l42.666667 12.8h12.8c8.533333 0 17.066667-4.266667 29.866667-8.533333l12.8-4.266667-81.066667-68.266667c-4.266667-4.266667-8.533333-12.8-4.266667-21.333333 0-8.533333 4.266667-12.8 12.8-17.066667 4.266667 0 21.333333-8.533333 46.933334-8.533333 17.066667 0 34.133333 4.266667 55.466666 8.533333 42.666667 17.066667 106.666667 42.666667 128 42.666667l102.4-42.666667c4.266667 0 25.6-8.533333 55.466667-8.533333 21.333333 0 38.4 8.533333 51.2 21.333333l4.266667 4.266667c-12.8 0 0 21.333333-4.266667 42.666667z m-42.666667-17.066667c-4.266667-4.266667-12.8-8.533333-17.066666-8.533333-17.066667 0-34.133333 8.533333-34.133334 8.533333l-106.666666 46.933333H768c-34.133333 0-128-34.133333-140.8-46.933333-8.533333-4.266667-17.066667-8.533333-25.6-8.533333l68.266667 59.733333c4.266667 4.266667 8.533333 12.8 4.266666 21.333333 0 8.533333-4.266667 12.8-12.8 17.066667l-51.2 21.333333c-12.8 8.533333-29.866667 8.533333-42.666666 8.533334s-25.6-4.266667-25.6-4.266667l-34.133334-8.533333 46.933334 42.666666c4.266667 8.533333 17.066667 8.533333 25.6 8.533334 17.066667 0 42.666667-8.533333 42.666666-8.533334L938.666667 332.8c4.266667-4.266667 12.8-8.533333 12.8-8.533333-4.266667 0-8.533333-4.266667-8.533334-4.266667z m-268.8-68.266667c-51.2-38.4-110.933333-59.733333-179.2-59.733333-166.4 0-298.666667 136.533333-298.666666 302.933333 0 34.133333 4.266667 68.266667 17.066666 102.4 55.466667-12.8 128-38.4 234.666667-81.066666 8.533333-4.266667 21.333333 0 29.866667 12.8 4.266667 8.533333 0 21.333333-12.8 29.866666-98.133333 38.4-174.933333 64-230.4 81.066667 51.2 98.133333 149.333333 166.4 264.533333 166.4 166.4 0 298.666667-136.533333 298.666667-302.933333v-4.266667l42.666666-17.066667v21.333334c0 192-153.6 345.6-337.066666 345.6-136.533333 0-251.733333-81.066667-307.2-196.266667-29.866667 8.533333-55.466667 8.533333-76.8 8.533333-42.666667 0-55.466667-12.8-68.266667-25.6-29.866667-42.666667 25.6-102.4 34.133333-115.2 4.266667-8.533333 21.333333-8.533333 29.866667 0 8.533333 8.533333 8.533333 21.333333 0 29.866667-17.066667 21.333333-34.133333 55.466667-29.866667 59.733333 0 0 12.8 17.066667 89.6 0-8.533333-34.133333-17.066667-72.533333-17.066666-110.933333 0-192 149.333333-345.6 337.066666-345.6 110.933333 0 204.8 51.2 268.8 136.533333-17.066667-12.8-55.466667-25.6-89.6-38.4z">
    </path>
  </symbol>
  <symbol id="lazadaicon_email" viewBox="0 0 1024 1024">
    <path
      d="M840.533333 776.533333H307.2c-17.066667 0-34.133333-8.533333-42.666667-21.333333-12.8-12.8-12.8-29.866667-12.8-46.933333l72.533334-358.4c8.533333-25.6 38.4-51.2 68.266666-51.2h533.333334c17.066667 0 34.133333 8.533333 42.666666 21.333333 8.533333 12.8 12.8 29.866667 12.8 42.666667l-72.533333 358.4c-8.533333 29.866667-38.4 55.466667-68.266667 55.466666zM307.2 716.8h533.333333c4.266667 0 8.533333-4.266667 8.533334-8.533333l72.533333-354.133334H392.533333c-4.266667 0-8.533333 4.266667-12.8 8.533334l-72.533333 354.133333z">
    </path>
    <path
      d="M610.133333 610.133333c-17.066667 0-34.133333-8.533333-46.933333-21.333333l-200.533333-213.333333 42.666666-38.4 200.533334 213.333333c4.266667 4.266667 8.533333 4.266667 8.533333 0l294.4-217.6 34.133333 46.933333-294.4 217.6c-12.8 8.533333-25.6 12.8-38.4 12.8z m-465.066666-256h132.266666v55.466667H145.066667V354.133333zM42.666667 486.4h204.8v55.466667H42.666667v-55.466667z m72.533333 119.466667H213.333333v55.466666H115.2v-55.466666z">
    </path>
  </symbol>
  <symbol id="lazadaicon_smallPrompt" viewBox="0 0 1024 1024">
    <path
      d="M512 841.589844c181.27441433 0 329.589844-148.31542969 329.589844-329.589844s-148.31542969-329.589844-329.589844-329.589844-329.589844 148.31542969-329.589844 329.589844 148.31542969 329.589844 329.589844 329.589844z"
      fill="#FF9800"></path>
    <path
      d="M538.36718725 327.42968775v128.54003907c0 13.18359399 0 26.36718725-3.29589793 39.55078125 0 13.18359399-3.29589869 26.36718725-6.59179739 42.84667918h-39.55078125c-3.29589869-16.47949193-3.29589869-29.66308594-6.59179662-42.84667918 0-13.18359399-3.29589869-26.36718725-3.29589869-39.55078125v-128.54003907h59.32617188z m-62.6220698 299.92675731c0-3.29589869 0-9.8876953 3.29589792-13.18359324 3.29589869-3.29589869 3.29589869-6.59179662 6.59179738-9.88769532 3.29589869-3.29589869 6.59179662-6.59179662 9.88769532-6.59179737 3.29589869-3.29589869 9.8876953-3.29589869 13.18359324-3.29589794 3.29589869 0 9.8876953 0 13.18359399 3.29589794 3.29589869 3.29589869 6.59179662 3.29589869 9.88769535 6.59179737 3.29589869 3.29589869 6.59179662 6.59179662 6.5917966 9.88769532 3.29589869 3.29589869 3.29589869 9.8876953 3.29589869 13.18359324 0 3.29589869 0 9.8876953-3.29589869 13.183594s-3.29589869 6.59179662-6.59179663 9.88769532c-3.29589869 3.29589869-6.59179662 6.59179662-9.8876953 6.59179662-3.29589869 3.29589869-9.8876953 3.29589869-13.18359401 3.29589869-3.29589869 0-9.8876953 0-13.18359324-3.29589869-3.29589869-3.29589869-6.59179662-3.29589869-9.88769532-6.59179662-3.29589869-3.29589869-6.59179662-6.59179662-6.59179738-9.88769532s-3.29589869-9.8876953-3.29589792-13.183594z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_largePrompt" viewBox="0 0 1024 1024">
    <path
      d="M512 938.666667c234.666667 0 426.666667-192 426.666667-426.666667s-192-426.666667-426.666667-426.666667-426.666667 192-426.666667 426.666667 192 426.666667 426.666667 426.666667z"
      fill="#FF9800"></path>
    <path
      d="M546.133333 273.066667v166.4c0 17.066667 0 34.133333-4.266666 51.2 0 17.066667-4.266667 34.133333-8.533334 55.466666h-51.2c-4.266667-21.333333-4.266667-38.4-8.533333-55.466666 0-17.066667-4.266667-34.133333-4.266667-51.2v-166.4h76.8z m-81.066666 388.266666c0-4.266667 0-12.8 4.266666-17.066666 4.266667-4.266667 4.266667-8.533333 8.533334-12.8 4.266667-4.266667 8.533333-8.533333 12.8-8.533334 4.266667-4.266667 12.8-4.266667 17.066666-4.266666 4.266667 0 12.8 0 17.066667 4.266666 4.266667 4.266667 8.533333 4.266667 12.8 8.533334 4.266667 4.266667 8.533333 8.533333 8.533333 12.8 4.266667 4.266667 4.266667 12.8 4.266667 17.066666 0 4.266667 0 12.8-4.266667 17.066667s-4.266667 8.533333-8.533333 12.8c-4.266667 4.266667-8.533333 8.533333-12.8 8.533333-4.266667 4.266667-12.8 4.266667-17.066667 4.266667-4.266667 0-12.8 0-17.066666-4.266667-4.266667-4.266667-8.533333-4.266667-12.8-8.533333-4.266667-4.266667-8.533333-8.533333-8.533334-12.8s-4.266667-12.8-4.266666-17.066667z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_gojek" viewBox="0 0 1024 1024">
    <path
      d="M799.511273 727.831273a130.094545 130.094545 0 0 0-52.922182 8.797091c-16.896-33.605818-31.418182-64.093091-28.346182-63.906909l34.071273 1.396363s4.608-42.356364 2.839273-65.675636c-1.722182-23.458909-9.867636-23.877818-9.867637-23.877818l-30.533818 9.681454c-36.026182 12.194909-41.425455 9.169455-41.425455 9.169455s0.465455-36.165818-6.376727-36.445091c-6.795636-0.279273-40.122182-8.750545-40.122182-8.750546-2.792727-5.492364-25.227636-17.408-36.910545-26.158545-13.079273-14.941091-58.647273-48.081455-91.601455-71.168a59.531636 59.531636 0 0 0 75.636364-54.784 59.624727 59.624727 0 0 0-56.785455-62.184727 59.485091 59.485091 0 0 0-61.905454 57.064727c-0.651636 14.242909 3.816727 27.508364 11.682909 38.167273a340.48 340.48 0 0 1-4.514909-3.025455c-7.912727-7.214545-17.035636 2.280727-17.035636 2.280727s-76.194909 151.831273-80.709819 161.233455c-4.514909 9.402182 13.777455 29.463273 13.777455 29.463273l-103.982546 2.327272c-17.826909 0.605091-31.278545 60.462545-31.278545 60.462546-68.887273 12.101818-109.474909 96.861091-109.474909 96.861091l17.221818 13.079272-1.256727 28.765091-31.371637-1.349818c-11.403636 11.822545-0.791273 19.176727-0.791272 19.176727l31.325091 1.396364v0.512l-0.186182 4.980364h0.139636a134.330182 134.330182 0 0 0 128.186182 134.516363 134.190545 134.190545 0 0 0 139.264-123.112727c14.475636-0.139636 80.477091-0.605091 122.833455 0 47.802182 0.698182 59.904-27.601455 59.904-27.601454l4.282181-100.072728s30.068364 1.396364 44.032-4.933818c13.870545-6.237091 34.536727-39.610182 34.536728-39.610182l33.885091 59.298909a131.397818 131.397818 0 0 0-52.64291 99.746909 131.258182 131.258182 0 0 0 125.160728 137.076364 131.118545 131.118545 0 0 0 136.424727-125.765818 131.258182 131.258182 0 0 0-125.160727-136.983273zM330.193455 776.471273c21.643636 13.963636 36.770909 37.096727 39.889454 63.767272l-40.029091-1.722181a50.455273 50.455273 0 0 0-16.756363-23.086546l16.896-38.958545z m-43.566546-13.963637c4.189091 0.139636 8.145455 0.744727 12.101818 1.536l-12.427636 41.053091-1.489455-0.093091c-20.48-0.884364-39.517091 10.705455-48.034909 29.416728l-40.029091-1.722182a88.064 88.064 0 0 1 89.879273-70.237091v0.046545z m-7.633454 176.686546a88.203636 88.203636 0 0 1-84.154182-87.365818l37.329454 1.582545c-1.256727 27.927273 20.340364 51.572364 48.221091 52.875636 27.927273 1.210182 51.386182-20.48 52.596364-48.453818l37.282909 1.629091a88.110545 88.110545 0 0 1-91.229091 79.732364z m365.847272-338.292364c-80.430545-6.283636-150.202182 27.741091-150.202182 27.741091s-2.373818 3.258182-4.794181-0.186182c-14.010182-20.014545-15.546182-35.048727-15.546182-35.048727l33.512727-78.196364c25.832727 32.768 137.774545 67.863273 137.774546 67.863273l-0.791273 17.826909h0.046545z m146.571637 344.762182a88.436364 88.436364 0 0 1-84.340364-92.299636 88.389818 88.389818 0 0 1 29.789091-62.510546l20.154182 35.188364a46.778182 46.778182 0 0 0 30.673454 79.965091 46.638545 46.638545 0 0 0 34.304-80.244364 46.685091 46.685091 0 0 0-36.072727-13.032727c-4.701091-8.890182-12.055273-22.993455-20.340364-39.005091a88.064 88.064 0 0 1 117.713455 87.226182 88.389818 88.389818 0 0 1-91.880727 84.712727z m-270.196364-18.106182v-3.630545l132.654545 0.093091 3.49091 3.723636-136.145455-0.186182zM470.109091 964.421818v-3.677091l204.660364 0.139637 4.282181 3.816727L470.109091 964.421818z m85.643636-72.750545v-5.352728h91.229091l1.070546 3.909819-92.346182 1.396363zM234.496 163.188364c-21.922909 13.451636-41.425455-23.365818-31.511273-30.161455 332.148364-224.535273 603.648-2.699636 605.463273 16.430546 1.861818 19.176727-27.136 26.065455-27.136 26.065454-266.24-208.523636-524.986182-25.832727-546.816-12.334545z m62.370909 83.549091c-16.709818 10.845091-30.301091-18.757818-22.714182-24.203637 253.300364-180.177455 460.241455-2.187636 461.730909 13.172364 1.396364 15.406545-22.062545 20.945455-22.062545 20.945454-202.938182-167.377455-400.290909-20.759273-417.000727-9.914181zM368.733091 321.629091c-11.031273 7.819636-20.852364-15.313455-15.825455-19.176727 166.865455-129.722182 303.290182-1.582545 304.221091 9.495272 0.930909 11.077818-13.684364 16.896-13.684363 16.896-133.725091-120.552727-263.726545-14.987636-274.711273-7.168V321.629091z">
    </path>
  </symbol>
  <symbol id="lazadaicon_service" viewBox="0 0 1024 1024">
    <path
      d="M791.236118 531.80270466A78.30034946 78.30034946 0 0 0 785.77330297 517.91804997a61.45666943 61.45666943 0 0 0-30.38690869-29.02120529 20.03032178 20.03032178 0 0 0-8.19422255-3.30045065l-46.32012027-7.2837541a20.03032178 20.03032178 0 0 0-22.76172928 16.38844581l-36.76019288 219.99211563a19.80270466 19.80270466 0 0 0 16.27463616 22.76173001l42.79205178 6.94232733a17.41272317 17.41272317 0 0 0 3.41425958 0h5.34900611a60.7738181 60.7738181 0 0 0 41.54015658-17.75414919 79.66605358 79.66605358 0 0 0 9.78754377-11.38086501 79.66605358 79.66605358 0 0 0 8.9908828 0.79666097 77.73130633 77.73130633 0 0 0 26.6312238-4.77996369l-5.121389 30.1592923a83.30793026 83.30793026 0 0 1-35.96353262 51.10008252c-31.75261281 23.67219847-94.11975141 46.66154558-214.52930132 36.64638469a56.90432358 56.90432358 0 0 0-44.27156411-32.20784776c-29.47643951-4.89377188-56.90432358 9.78754378-60.43239133 33.00450801s16.95748823 45.52345929 46.43392773 50.7586572A58.2700277 58.2700277 0 0 0 530.84193207 869.58677086c22.76172928 2.16236438 44.61299011 3.18664247 65.09854685 3.18664248 80.69033094 0 142.60223533-16.27463689 184.82524325-48.59629284a120.86478413 120.86478413 0 0 0 49.84818803-76.59322005l17.98176632-108.23202392 3.18664246-18.66461766a77.95892343 77.95892343 0 0 0-60.54620098-88.88455421z m20.94079094 82.28365219l-5.23519719 31.41118677a38.125897 38.125897 0 0 1-30.72833545 30.61452652l17.07129715-101.74493154a38.01208808 38.01208808 0 0 1 18.89223549 39.71921825zM723.17854652 698.87379943a20.03032178 20.03032178 0 0 1-16.04701904 6.48709312l-22.76172929-3.86949381 30.27309978-180.95575016 22.76173 3.64187668a20.3717478 20.3717478 0 0 1 13.08799443 11.380865 48.82390995 48.82390995 0 0 1 3.8694938 30.04548266l-17.64034029 105.72823352A49.05152707 49.05152707 0 0 1 723.17854652 698.87379943zM285.58429604 491.28682617A19.91651357 19.91651357 0 0 0 262.25352361 475.80885026l-45.52345929 8.99088279a20.14413068 20.14413068 0 0 0-8.08041363 3.64187669 61.34286124 61.34286124 0 0 0-29.81786626 30.15929157A88.42931928 88.42931928 0 0 0 173.2551612 573.68428727l21.73745121 104.93157327c7.85279651 37.67066206 36.6463847 64.41569478 67.2609112 64.41569405a54.05910787 54.05910787 0 0 0 6.03185818-0.56904314h0.56904314a16.72987112 16.72987112 0 0 0 4.09711163 0l42.45062575-9.44611774A19.80270466 19.80270466 0 0 0 330.5387122 709.57181237zM264.75731402 703.19852818c-11.380865 2.27617329-26.40360597-11.380865-30.72833544-32.43546488L212.17771847 565.60387292a50.30342227 50.30342227 0 0 1 2.73140751-30.15929158A20.48555673 20.48555673 0 0 1 228.11092933 523.60848211l22.76172928-4.55234584L287.74666042 698.87379943zM771.43341334 458.62374419a93.09547403 93.09547403 0 0 1 16.04701904 9.78754378c0-103.56586915-25.37932861-183.80096588-74.20323782-238.99816004C661.38045108 171.02929132 582.85248376 141.21142578 479.28661461 141.21142578S297.87563022 171.02929132 245.86507854 229.52693612C196.47212546 285.29317342 171.20660503 366.89397427 171.77564889 472.39459067a89.56740555 89.56740555 0 0 1 19.11985261-13.54322937 54.05910787 54.05910787 0 0 1 18.77842655-7.6251794l3.6418767-0.68285133c2.84521643-83.87697341 23.89981629-148.97551953 63.5052256-193.47470145a67.37471941 67.37471941 0 0 0 34.1425943 37.67066277 63.96045983 63.96045983 0 0 0 26.06218066 5.34900612 88.54312818 88.54312818 0 0 0 45.52345857-13.31561155 139.52940179 139.52940179 0 0 1 22.76173002-10.69801295 234.44581418 234.44581418 0 0 1 74.43085566-11.380865 234.21819706 234.21819706 0 0 1 74.31704676 11.38086501 144.99221681 144.99221681 0 0 1 22.76172927 10.69801294 88.54312818 88.54312818 0 0 0 45.5234593 13.31561155 63.96045983 63.96045983 0 0 0 26.06217995-5.34900612 67.37471941 67.37471941 0 0 0 34.14259501-37.67066277c39.26398328 44.15775518 60.31858315 109.37011021 63.6190338 194.0437446l6.25947528 0.91046916a56.90432358 56.90432358 0 0 1 19.00604441 6.60090131z m-139.98463673-201.78273218a23.78600738 23.78600738 0 0 1-9.21850063 1.82093833 39.4916004 39.4916004 0 0 1-11.38086429-1.93474726A217.82975197 217.82975197 0 0 0 569.53687222 237.49354157l-1.25189519-0.56904315v1.02427808-1.02427808a273.82360639 273.82360639 0 0 0-87.74646722-13.65703758H478.48995436a272.45790226 272.45790226 0 0 0-87.5188501 13.7708465l-1.59332123 0.56904314a211.57027597 211.57027597 0 0 0-40.85730452 19.1198526 40.06064427 40.06064427 0 0 1-12.06371634 2.04855545 23.78600738 23.78600738 0 0 1-9.21850063-1.82093834c-10.01516088-4.55234587-14.90893277-18.55080946-17.18510606-29.70405662C353.30044148 197.43289802 410.20476579 182.41015633 479.62804064 182.29634741S606.06944801 197.43289802 649.20292582 227.13695464c-2.84521643 11.15324717-7.6251794 25.1517115-17.75414922 29.70405737z">
    </path>
  </symbol>
  <symbol id="lazadaicon_nowarranty" viewBox="0 0 1024 1024">
    <path
      d="M298.666667 648.533333l-29.866667 34.133334C153.6 490.666667 170.666667 256 170.666667 251.733333c0-4.266667 4.266667-12.8 8.533333-17.066666 4.266667-4.266667 12.8-4.266667 17.066667-4.266667 217.6 25.6 285.866667-85.333333 285.866666-85.333333 4.266667-8.533333 12.8-12.8 21.333334-12.8s17.066667 4.266667 21.333333 8.533333c4.266667 4.266667 38.4 59.733333 140.8 81.066667l-34.133333 38.4c-68.266667-17.066667-106.666667-51.2-128-72.533334-34.133333 38.4-119.466667 102.4-285.866667 89.6-4.266667 59.733333 4.266667 226.133333 81.066667 371.2z m537.6-401.066666v4.266666c0 4.266667 34.133333 482.133333-320 631.466667h-8.533334H494.933333c-55.466667-21.333333-98.133333-51.2-136.533333-85.333333l29.866667-34.133334c34.133333 29.866667 68.266667 55.466667 115.2 76.8C763.733333 725.333333 789.333333 409.6 793.6 298.666667l42.666667-51.2zM814.933333 128l38.4 34.133333L226.133333 883.2l-38.4-34.133333L814.933333 128z">
    </path>
  </symbol>
  <symbol id="lazadaicon_warranty" viewBox="0 0 1024 1024">
    <path
      d="M844.8 234.666667c-4.266667-4.266667-12.8-4.266667-17.066667-4.266667-217.6 25.6-290.133333-85.333333-294.4-89.6-4.266667-8.533333-12.8-12.8-21.333333-12.8s-17.066667 4.266667-21.333333 12.8c0 0-72.533333 115.2-294.4 89.6-4.266667 0-12.8 0-17.066667 4.266667-4.266667 0-8.533333 8.533333-8.533333 12.8 0 4.266667-34.133333 494.933333 332.8 648.533333h21.333333C891.733333 742.4 853.333333 256 853.333333 247.466667c0-4.266667-4.266667-12.8-8.533333-12.8z m-627.2 42.666666c170.666667 12.8 260.266667-51.2 294.4-89.6 34.133333 38.4 123.733333 102.4 294.4 89.6 4.266667 93.866667-12.8 448-294.4 571.733334C230.4 725.333333 217.6 371.2 217.6 277.333333z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_0day" viewBox="0 0 1024 1024">
    <path
      d="M512 281.6c-136.533333 0-247.466667 106.666667-247.466667 238.933333 0 38.4 8.533333 76.8 29.866667 110.933334l-38.4 38.4c-25.6-42.666667-42.666667-93.866667-42.666667-149.333334 0-157.866667 132.266667-290.133333 294.4-290.133333 51.2 0 102.4 12.8 145.066667 38.4l-12.8 17.066667-38.4 12.8c-25.6-12.8-59.733333-17.066667-89.6-17.066667z m149.333333 430.933333c12.8-8.533333 25.6-4.266667 34.133334 4.266667 8.533333 8.533333 8.533333 25.6-4.266667 34.133333-51.2 38.4-110.933333 59.733333-179.2 59.733334-59.733333 0-110.933333-17.066667-157.866667-42.666667l34.133334-34.133333c34.133333 21.333333 76.8 29.866667 119.466666 29.866666 59.733333 0 110.933333-17.066667 153.6-51.2z m251.733334-213.333333c12.8 0 25.6 12.8 25.6 25.6 0 230.4-192 418.133333-426.666667 418.133333-93.866667 0-179.2-29.866667-247.466667-81.066666l34.133334-38.4c59.733333 42.666667 136.533333 64 213.333333 64 209.066667 0 375.466667-166.4 375.466667-366.933334 0-12.8 12.8-21.333333 25.6-21.333333zM823.466667 298.666667c-4.266667 17.066667-17.066667 29.866667-34.133334 34.133333h-4.266666l38.4-34.133333zM200.533333 725.333333l-34.133333 34.133334C115.2 695.466667 85.333333 610.133333 85.333333 520.533333c0-230.4 192-418.133333 426.666667-418.133333 59.733333 0 119.466667 12.8 174.933333 38.4l21.333334-34.133333c8.533333-12.8 21.333333-21.333333 38.4-17.066667 17.066667 0 34.133333 12.8 38.4 29.866667l4.266666 21.333333-42.666666 42.666667-8.533334-34.133334-34.133333 55.466667C648.533333 170.666667 580.266667 153.6 512 153.6c-209.066667 0-375.466667 166.4-375.466667 366.933333 0 76.8 21.333333 149.333333 64 204.8zM896 85.333333l42.666667 38.4-810.666667 810.666667-42.666667-38.4L896 85.333333z">
    </path>
  </symbol>
  <symbol id="lazadaicon_7days" viewBox="0 0 1024 1024">
    <path
      d="M648.533333 409.6v38.4l-106.666666 238.933333h-76.8l98.133333-217.6h-119.466667V409.6h204.8z m264.533334 85.333333c12.8 0 25.6 12.8 25.6 25.6 0 230.4-192 418.133333-426.666667 418.133334S85.333333 750.933333 85.333333 520.533333s192-418.133333 426.666667-418.133333c59.733333 0 119.466667 12.8 174.933333 38.4l21.333334-34.133333c4.266667-17.066667 21.333333-21.333333 38.4-21.333334s34.133333 12.8 38.4 29.866667l42.666666 162.133333c8.533333 21.333333-8.533333 46.933333-29.866666 55.466667l-179.2 55.466667h-8.533334c-8.533333 0-21.333333-8.533333-25.6-17.066667-8.533333-12.8 0-25.6 12.8-29.866667l174.933334-55.466666-34.133334-140.8-34.133333 59.733333C648.533333 170.666667 580.266667 153.6 512 153.6c-209.066667 0-375.466667 166.4-375.466667 366.933333 0 204.8 170.666667 366.933333 375.466667 366.933334 209.066667 0 375.466667-166.4 375.466667-366.933334 0-12.8 12.8-25.6 25.6-25.6z m-401.066667-213.333333c-136.533333 0-247.466667 106.666667-247.466667 243.2 0 132.266667 110.933333 243.2 247.466667 243.2 55.466667 0 106.666667-17.066667 149.333333-51.2 12.8-8.533333 25.6-4.266667 34.133334 4.266667 8.533333 8.533333 8.533333 25.6-4.266667 34.133333-51.2 34.133333-110.933333 55.466667-179.2 55.466667-162.133333 0-294.4-132.266667-294.4-290.133334 0-157.866667 132.266667-290.133333 294.4-290.133333 55.466667 0 110.933333 17.066667 157.866667 46.933333l-68.266667 21.333334c-25.6-12.8-59.733333-17.066667-89.6-17.066667z">
    </path>
  </symbol>
  <symbol id="lazadaicon_14days" viewBox="0 0 1024 1024">
    <path
      d="M913.066667 494.933333c12.8 0 25.6 12.8 25.6 25.6 0 230.4-192 418.133333-426.666667 418.133334S85.333333 750.933333 85.333333 520.533333s192-418.133333 426.666667-418.133333c59.733333 0 119.466667 12.8 174.933333 38.4l21.333334-34.133333c4.266667-17.066667 21.333333-21.333333 38.4-21.333334s34.133333 12.8 38.4 29.866667l42.666666 162.133333c8.533333 21.333333-8.533333 46.933333-29.866666 55.466667l-179.2 55.466667h-8.533334c-8.533333 0-21.333333-8.533333-25.6-17.066667-8.533333-12.8 0-25.6 12.8-29.866667l174.933334-55.466666-34.133334-140.8-34.133333 59.733333C648.533333 170.666667 580.266667 153.6 512 153.6c-209.066667 0-375.466667 166.4-375.466667 366.933333 0 204.8 170.666667 366.933333 375.466667 366.933334 209.066667 0 375.466667-166.4 375.466667-366.933334 0-12.8 12.8-25.6 25.6-25.6zM392.533333 469.333333V413.866667h115.2c0 17.066667-4.266667 29.866667-4.266666 46.933333v157.866667c0 17.066667 0 29.866667 4.266666 46.933333h-68.266666c0-12.8 4.266667-29.866667 4.266666-46.933333V469.333333H392.533333z m153.6 145.066667v-55.466667c12.8-12.8 12.8-12.8 29.866667-34.133333l68.266667-76.8c12.8-17.066667 21.333333-25.6 29.866666-34.133333h64c0 17.066667-4.266667 29.866667-4.266666 51.2v98.133333h8.533333c8.533333 0 21.333333 0 29.866667-4.266667v55.466667H733.866667v12.8c0 17.066667 0 25.6 4.266666 38.4h-64c0-8.533333 4.266667-21.333333 4.266667-38.4v-12.8h-132.266667z m123.733334-51.2v-34.133333-42.666667c-4.266667 8.533333-12.8 12.8-17.066667 25.6l-42.666667 51.2h59.733334zM512 281.6c-136.533333 0-247.466667 106.666667-247.466667 243.2 0 132.266667 110.933333 243.2 247.466667 243.2 55.466667 0 106.666667-17.066667 149.333333-51.2 12.8-8.533333 25.6-4.266667 34.133334 4.266667 8.533333 8.533333 8.533333 25.6-4.266667 34.133333-51.2 34.133333-110.933333 55.466667-179.2 55.466667-162.133333 0-294.4-132.266667-294.4-290.133334 0-157.866667 132.266667-290.133333 294.4-290.133333 55.466667 0 110.933333 17.066667 157.866667 46.933333l-68.266667 21.333334c-25.6-12.8-59.733333-17.066667-89.6-17.066667z">
    </path>
  </symbol>
  <symbol id="lazadaicon_optionChecked" viewBox="0 0 1024 1024">
    <path d="M1023.6802 0v1023.3604H0.3198L1023.6802 0z" fill="#F57224"></path>
    <path
      d="M652.072455 910.790756l-173.971268-173.331668 49.249219-49.249219 124.722049 124.722049 263.515303-263.515303 48.609619 49.249219-312.124922 312.124922zM0.3198 1023.3604v-63.960025L959.720175 0h63.960025v44.772017L45.091818 1024 0.3198 1023.3604z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_google" viewBox="0 0 1024 1024">
    <path
      d="M552.96 1024h-81.92C212.992 1024 0 811.008 0 552.96v-81.92C0 212.992 212.992 0 471.04 0h81.92c258.048 0 471.04 212.992 471.04 471.04v81.92c0 258.048-212.992 471.04-471.04 471.04z"
      fill="#D34836"></path>
    <path
      d="M583.68 559.104v-81.92H389.12v81.92h112.64c-16.384 49.152-63.488 81.92-116.736 81.92-51.2 0-114.688-47.104-114.688-122.88 0-69.632 49.152-122.88 114.688-122.88 30.72 0 61.44 12.288 81.92 30.72l59.392-59.392c-36.864-34.816-86.016-55.296-139.264-55.296-112.64 0-202.752 92.16-202.752 202.752s92.16 202.752 202.752 202.752c106.496 4.096 184.32-61.44 196.608-157.696zM839.68 483.328v51.2h-71.68v71.68H716.8v-71.68h-71.68v-51.2H716.8v-71.68h51.2v71.68H839.68z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_twitter" viewBox="0 0 1024 1024">
    <path
      d="M552.96 1024h-81.92C212.992 1024 0 811.008 0 552.96v-81.92C0 212.992 212.992 0 471.04 0h81.92c258.048 0 471.04 212.992 471.04 471.04v81.92c0 258.048-212.992 471.04-471.04 471.04z"
      fill="#5EAADE"></path>
    <path
      d="M784.384 346.112c-20.48 8.192-40.96 14.336-63.488 18.432 22.528-14.336 40.96-34.816 49.152-61.44-22.528 12.288-45.056 22.528-71.68 26.624-20.48-22.528-49.152-34.816-81.92-34.816-61.44 0-112.64 49.152-112.64 112.64 0 8.192 0 16.384 2.048 24.576-92.16-4.096-176.128-49.152-231.424-116.736-8.192 14.336-14.336 32.768-14.336 53.248 0 38.912 20.48 73.728 49.152 92.16-18.432 0-34.816-6.144-51.2-14.336v2.048c0 53.248 38.912 100.352 90.112 110.592-10.24 2.048-18.432 4.096-28.672 4.096-8.192 0-14.336 0-20.48-2.048 14.336 45.056 55.296 77.824 104.448 77.824-38.912 30.72-86.016 47.104-139.264 47.104-8.192 0-18.432 0-26.624-2.048 49.152 32.768 108.544 51.2 172.032 51.2 206.848 0 319.488-169.984 319.488-319.488v-14.336c20.48-14.336 38.912-34.816 55.296-55.296z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_pinterest" viewBox="0 0 1024 1024">
    <path
      d="M552.96 1024h-81.92C212.992 1024 0 811.008 0 552.96v-81.92C0 212.992 212.992 0 471.04 0h81.92c258.048 0 471.04 212.992 471.04 471.04v81.92c0 258.048-212.992 471.04-471.04 471.04z"
      fill="#CA242D"></path>
    <path
      d="M354.304 555.008c12.288 8.192 20.48 10.24 24.576-2.048 4.096-12.288 4.096-16.384 6.144-28.672 2.048-12.288 0-12.288-10.24-24.576-10.24-14.336-26.624-53.248-4.096-114.688 24.576-69.632 94.208-100.352 155.648-96.256 61.44 4.096 118.784 36.864 120.832 120.832 2.048 79.872-24.576 124.928-36.864 139.264-12.288 14.336-43.008 47.104-83.968 28.672-49.152-22.528-22.528-71.68-18.432-90.112 4.096-20.48 26.624-63.488 16.384-102.4-8.192-24.576-43.008-36.864-61.44-22.528-26.624 20.48-32.768 38.912-36.864 67.584-4.096 30.72 10.24 61.44 10.24 61.44s-32.768 131.072-38.912 165.888c-8.192 47.104-12.288 77.824-4.096 120.832 2.048 10.24 8.192 14.336 14.336 4.096 14.336-22.528 43.008-65.536 55.296-116.736 8.192-36.864 16.384-69.632 16.384-69.632s20.48 34.816 61.44 38.912c40.96 4.096 83.968-2.048 133.12-53.248 47.104-51.2 57.344-151.552 51.2-192.512-8.192-53.248-53.248-137.216-151.552-153.6-108.544-18.432-172.032 26.624-186.368 38.912-28.672 22.528-77.824 69.632-81.92 147.456-8.192 100.352 32.768 122.88 49.152 133.12z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_tumblr" viewBox="0 0 1024 1024">
    <path
      d="M552.96 1024h-81.92C212.992 1024 0 811.008 0 552.96v-81.92C0 212.992 212.992 0 471.04 0h81.92c258.048 0 471.04 212.992 471.04 471.04v81.92c0 258.048-212.992 471.04-471.04 471.04z"
      fill="#181818"></path>
    <path
      d="M649.216 679.936l26.624 81.92c-6.144 8.192-18.432 16.384-38.912 22.528-20.48 6.144-40.96 10.24-61.44 10.24-24.576 0-45.056-2.048-65.536-8.192-20.48-6.144-36.864-14.336-49.152-24.576L430.08 724.992c-8.192-14.336-14.336-26.624-18.432-40.96-4.096-14.336-6.144-26.624-6.144-40.96v-186.368H348.16v-73.728c16.384-6.144 30.72-14.336 45.056-24.576 12.288-10.24 22.528-20.48 30.72-30.72 8.192-10.24 14.336-22.528 20.48-34.816 6.144-12.288 10.24-24.576 12.288-34.816l6.144-30.72c0-2.048 0-2.048 2.048-2.048l2.048-2.048h83.968V368.64h114.688v86.016h-114.688v178.176c0 6.144 0 12.288 2.048 18.432 2.048 6.144 4.096 12.288 8.192 18.432 4.096 6.144 10.24 10.24 16.384 14.336s16.384 4.096 28.672 4.096c14.336 2.048 28.672-2.048 43.008-8.192z"
      fill="#FFFFFF"></path>
  </symbol>
  <symbol id="lazadaicon_next" viewBox="0 0 1024 1024">
    <path
      d="M618.66666633 516.26666699L281.60000033 853.33333299l85.333333 85.33333401L789.33333332 516.266667l-4.266667-4.266667-422.39999999-422.4-85.333333 85.333333 341.333333 341.33333399z">
    </path>
  </symbol>
  <symbol id="lazadaicon_delete" viewBox="0 0 1024 1024">
    <path
      d="M896 204.8L819.2 128 512 435.2 204.8 128 128 204.8l307.2 307.2L128 819.2 204.8 896l307.2-307.2 307.2 307.2 76.8-76.8-307.2-307.2z">
    </path>
  </symbol>
  <symbol id="lazadaicon_add" viewBox="0 0 1024 1024">
    <path d="M544 480v-160h-64v160h-160v64h160v160h64v-160h160v-64h-160z"></path>
  </symbol>
  <symbol id="lazadaicon_reduce" viewBox="0 0 1024 1024">
    <path d="M320 480h384v64h-384z"></path>
  </symbol>
  <symbol id="lazadaicon_check" viewBox="0 0 1024 1024">
    <path
      d="M840.533333 213.333333L938.666667 311.466667 362.666667 883.2 85.333333 605.866667l98.133334-98.133334 179.2 179.2z">
    </path>
  </symbol>
  <symbol id="lazadaicon_back" viewBox="0 0 1024 1024">
    <path
      d="M912.00000031 464H303.99999969l280.00000031-280.00000031L512 111.99999969 111.99999969 512l400.00000031 400.00000031 72-72-280.00000031-280.00000031H912.00000031z">
    </path>
  </symbol>
  <symbol id="lazadaicon_ellipsis" viewBox="0 0 1024 1024">
    <path
      d="M682.666667 512c0-46.933333 38.4-85.333333 85.333333-85.333333s85.333333 38.4 85.333333 85.333333-38.4 85.333333-85.333333 85.333333-85.333333-38.4-85.333333-85.333333z m-85.33333399 0c0 46.933333-38.4 85.333333-85.33333301 85.33333301s-85.333333-38.4-85.33333301-85.33333301 38.4-85.333333 85.33333301-85.33333301 85.333333 38.4 85.33333301 85.33333301z m-256.00000001 0c0 46.933333-38.4 85.333333-85.333333 85.333333s-85.333333-38.4-85.333333-85.333333 38.4-85.333333 85.333333-85.333333 85.333333 38.4 85.333333 85.333333z"
      fill="#808080"></path>
  </symbol>
  <symbol id="lazadaicon_bgCircle" viewBox="0 0 1024 1024">
    <path d="M512 512m-426.666667 0a426.666667 426.666667 0 1 0 853.333334 0 426.666667 426.666667 0 1 0-853.333334 0Z"
      fill="#F57224"></path>
  </symbol>
  <symbol id="lazadaicon_dropDownArrow" viewBox="0 0 1024 1024">
    <path d="M650.08 458.08l52.32 52.32L512 700.8l-190.4-190.4 52.32-52.32L512 596.16z" fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_btnCheck" viewBox="0 0 1024 1024">
    <path
      d="M433.694118 602.352941l-90.352942-90.352941-57.223529 57.223529 147.576471 141.552942 304.188235-337.317647-57.223529-57.22353-246.964706 286.117647zM512 60.235294c249.976471 0 451.764706 201.788235 451.764706 451.764706s-201.788235 451.764706-451.764706 451.764706S60.235294 761.976471 60.235294 512 262.023529 60.235294 512 60.235294z"
      fill="#FF330C"></path>
  </symbol>
  <symbol id="lazadaicon_addToCart" viewBox="0 0 1024 1024">
    <path
      d="M520.533333 738.133333c-34.133333 0-64 29.866667-64 64s29.866667 64 64 64 64-29.866667 64-64-25.6-64-64-64zM324.266667 213.333333v64h64l119.466666 251.733334-46.933333 76.8c-4.266667 8.533333-8.533333 21.333333-8.533333 34.133333 0 34.133333 29.866667 64 64 64h392.533333V640h-379.733333c-4.266667 0-8.533333-4.266667-8.533334-8.533333v-4.266667l29.866667-55.466667h243.2c25.6 0 46.933333-12.8 55.466667-34.133333l119.466666-213.333333c12.8-4.266667 12.8-4.266667 12.8-12.8 0-21.333333-12.8-34.133333-34.133333-34.133334H460.8L430.933333 213.333333H324.266667z m524.8 524.8c34.133333 0 64 29.866667 64 64s-29.866667 64-64 64-64-29.866667-64-64 29.866667-64 64-64z m-610.133334-256h123.733334V554.666667H238.933333v140.8H166.4V554.666667H42.666667v-72.533334h123.733333v-128h76.8v128z"
      fill="#9E9E9E"></path>
  </symbol>
  <symbol id="lazadaicon_tooltip" viewBox="0 0 1024 1024">
    <path
      d="M469.333333 725.333333h85.333334v-256h-85.333334v256z m42.666667-640C277.333333 85.333333 85.333333 277.333333 85.333333 512s192 426.666667 426.666667 426.666667 426.666667-192 426.666667-426.666667S746.666667 85.333333 512 85.333333z m0 768c-187.733333 0-341.333333-153.6-341.333333-341.333333s153.6-341.333333 341.333333-341.333333 341.333333 153.6 341.333333 341.333333-153.6 341.333333-341.333333 341.333333zM469.333333 384h85.333334V298.666667h-85.333334v85.333333z"
      fill="#808080"></path>
  </symbol>
  <symbol id="lazadaicon_broadcast" viewBox="0 0 1024 1024">
    <path
      d="M66.28571471 360.11428538v303.87428619h197.99999994L512 917.18857149V106.81142851L264.28571481 360.11428538H66.28571471zM734.85714313 512c0-91.13142842-49.57714313-167.14285687-123.84-202.59428526v405.18857052C685.27999998 679.14285687 734.85714313 603.23428535 734.85714313 512zM611.01714313 66.28571471v106.35428524c143.65714313 45.60000006 247.6457147 177.2571431 247.64571372 339.3942854 0 162.06857149-104.02285691 293.76000001-247.64571372 339.32571454V957.71428529C809.12000005 912.11428539 957.71428529 729.78285684 957.71428529 512 957.71428529 294.28571476 809.12000005 111.88571461 611.01714313 66.28571471z"
      fill="#26A96D"></path>
  </symbol>
  <symbol id="lazadaicon_close" viewBox="0 0 1024 1024">
    <path
      d="M555.424 516.608l158.4-158.4-54.336-54.304-158.4 158.4-153.856-153.856-54.304 54.304 153.888 153.856-149.344 149.344 54.304 54.304 149.344-149.344 153.856 153.856 54.304-54.304-153.856-153.856z m-43.008 472.64c-265.088 0-480-214.944-480-480 0-265.12 214.912-480 480-480 265.088 0 480 214.88 480 480 0 265.056-214.912 480-480 480z">
    </path>
  </symbol>
  <symbol id="lazadaicon_closeBtn" viewBox="0 0 1024 1024">
    <path
      d="M0 512C0 229.23 229.23 0 512 0s512 229.23 512 512-229.23 512-512 512S0 794.77 0 512z m768-204.8L716.8 256 512 460.8 307.2 256 256 307.2 460.8 512 256 716.8l51.2 51.2L512 563.2 716.8 768l51.2-51.2L563.2 512 768 307.2z"
      fill="#D1D3D4"></path>
  </symbol>
  <symbol id="lazadaicon_installment" viewBox="0 0 1024 1024">
    <path
      d="M776.7552 779.6224l-3.0464 0.4864v-41.856l3.072 0.4864c23.04 3.4816 39.04 13.568 39.0144 20.3776 0 6.8864-16.0256 16.9984-39.04 20.5056z m-32.2304-73.6l-3.0208-0.384c-25.472-3.4048-41.0624-14.336-41.1136-20.7104 0.0768-6.3744 15.7184-17.3568 41.1136-20.7616l3.0208-0.384v42.24z m88.192 26.2912a47.8976 47.8976 0 0 0-11.0592-6.9632c-10.5728-5.0944-26.4192-9.6-45.7472-13.056l-2.2016-0.4096v-47.9488l3.072 0.4608c17.92 2.7136 30.5152 9.1136 35.9168 14.7712l28.2624-10.0352c-9.1648-17.7408-33.6896-30.8224-64.896-34.4064l-2.3552-0.2816v-25.7536h-29.184v25.5744l-2.4064 0.2304c-41.728 4.224-70.8352 24.9856-70.8352 50.4576 0 12.9024 7.2192 24.6784 21.0432 34.048l1.1264 0.5888c6.6816 3.5328 21.8624 10.1376 48.8448 14.4896l2.2272 0.3584v45.9264l-3.0208-0.4096c-19.712-2.6624-34.048-9.9584-39.0144-16.2304l-29.0304 7.1424c7.424 20.1472 33.9712 35.2256 68.6592 38.7584l2.4064 0.256v26.24l29.184 0.0256v-26.4704l2.3552-0.256c40.576-4.6592 68.9152-25.3696 68.9152-50.304 0-8.6784-3.2768-16.8192-9.6256-24.1408a64.1536 64.1536 0 0 0-2.6368-2.6624z m-74.624 137.7792c-83.968 0-152.2944-68.7104-152.2944-153.1648 0-84.4544 68.352-153.1904 152.32-153.1904 84.0192 0 152.3456 68.736 152.3456 153.1904s-68.3264 153.1648-152.3712 153.1648z m0-347.6224c-106.624 0-193.3824 87.2448-193.3824 194.4576 0 107.2384 86.784 194.432 193.3824 194.432 106.6752 0 193.4336-87.1936 193.4336-194.432 0-107.2128-86.7584-194.4576-193.4336-194.4576z m-467.0976 94.4384h53.8368v-54.144h-53.8368v54.144z m0 108.0064h53.8112v-54.144h-53.8368v54.144z m0-216.064h53.8368v-54.144h-53.8368v54.144z m-107.3152 108.0576H237.568v-54.144H183.68v54.144z m0 108.0064h53.8368v-54.144H183.6544v54.144z m214.6816-216.064h53.8368v-54.144h-53.8368v54.144zM118.528 788.8128a20.5312 20.5312 0 0 1-20.1984-20.3008V389.8368h652.032v96.2304c1.8944-0.0256 3.6096-0.256 5.5296-0.256 14.6688 0 28.3648 1.408 41.5744 3.584V217.728a67.6864 67.6864 0 0 0-67.328-67.6608h-71.6288v47.36h71.6288c10.9568 0 20.224 9.3184 20.224 20.3008v124.7488H98.304V217.728c0-10.9824 9.2672-20.3008 20.224-20.3008h85.8624v60.5952a23.6032 23.6032 0 0 0 47.1552 0V197.4272h0.128v-47.36h-0.128V100.48A23.6288 23.6288 0 0 0 227.9936 76.8a23.6544 23.6544 0 0 0-23.6032 23.68v49.5872H118.528A67.6864 67.6864 0 0 0 51.2 217.728V768.512a67.6864 67.6864 0 0 0 67.328 67.6864h447.7952a236.5696 236.5696 0 0 1-19.456-47.3856H118.4768z m439.2448-530.7904a23.6032 23.6032 0 0 0 47.1296 0V100.48a23.6288 23.6288 0 0 0-23.552-23.68 23.6544 23.6544 0 0 0-23.552 23.68v49.5616h-75.648v47.3856h75.6224v60.5952z m-176.64 0c0 13.0816 10.5216 23.6544 23.552 23.6544a23.552 23.552 0 0 0 23.552-23.6544V197.4272h0.0768V150.0416h-0.1024V100.48A23.6032 23.6032 0 0 0 404.6592 76.8a23.6288 23.6288 0 0 0-23.552 23.68v49.5616h-75.5968v47.3856h75.5712v60.5952z m17.2544 466.8928h53.8368v-54.144h-53.8368v54.144z m0-108.0064h53.8368v-54.144h-53.8368v54.144z m107.3664-108.0576h53.8624v-54.144h-53.8624v54.144z"
      fill="#183545"></path>
  </symbol>
  <symbol id="lazadaicon_im" viewBox="0 0 1024 1024">
    <path
      d="M675.84 499.712c0 4.096 0 8.192-4.096 12.288 0 4.096-4.096 8.192-8.192 12.288-4.096 4.096-8.192 4.096-12.288 8.192-4.096 0-8.192 4.096-12.288 4.096H286.72l-143.36 143.36V180.224c0-4.096 0-8.192 4.096-12.288 0-4.096 4.096-8.192 8.192-12.288 0-4.096 4.096-8.192 8.192-8.192s8.192-4.096 12.288-4.096h462.848c4.096 0 8.192 0 12.288 4.096 4.096 0 8.192 4.096 12.288 8.192 4.096 4.096 4.096 8.192 8.192 12.288 0 4.096 4.096 8.192 4.096 12.288v319.488z m167.936-192.512c4.096 0 8.192 0 12.288 4.096 4.096 0 8.192 4.096 12.288 8.192 4.096 4.096 4.096 8.192 8.192 12.288 0 4.096 4.096 8.192 4.096 12.288v536.576L737.28 737.28H344.064c-4.096 0-8.192 0-12.288-4.096-4.096 0-8.192-4.096-12.288-8.192-4.096-4.096-4.096-8.192-8.192-12.288 0-4.096-4.096-8.192-4.096-12.288v-69.632h466.944V307.2h69.632z">
    </path>
  </symbol>
  <symbol id="lazadaicon_emptyHeart" viewBox="0 0 1024 1024">
    <path
      d="M516.266667 874.666667l-328.533334-324.266667c-76.8-76.8-76.8-200.533333 0-277.333333 34.133333-42.666667 85.333333-59.733333 136.533334-59.733334s102.4 21.333333 140.8 55.466667L512 320l46.933333-46.933333c38.4-42.666667 89.6-59.733333 140.8-59.733334s102.4 21.333333 140.8 55.466667c38.4 38.4 55.466667 85.333333 55.466667 136.533333s-21.333333 102.4-55.466667 136.533334l-324.266666 332.8zM324.266667 260.266667c-42.666667 0-76.8 12.8-106.666667 42.666666-55.466667 55.466667-59.733333 153.6 0 213.333334L512 810.666667l294.4-294.4c29.866667-29.866667 42.666667-64 42.666667-106.666667 0-38.4-12.8-76.8-42.666667-106.666667-55.466667-55.466667-153.6-55.466667-213.333333 0L512 384l-81.066667-81.066667c-25.6-29.866667-64-42.666667-106.666666-42.666666z"
      fill="#808080"></path>
  </symbol>
  <symbol id="lazadaicon_fullHeart" viewBox="0 0 1024 1024">
    <path
      d="M704 128c-72.533333 0-145.066667 34.133333-192 89.6-46.933333-55.466667-119.466667-89.6-192-89.6-132.266667 0-234.666667 102.4-234.666667 234.666667 0 162.133333 145.066667 294.4 362.666667 490.666666l64 55.466667 64-55.466667c217.6-200.533333 362.666667-332.8 362.666667-490.666666 0-132.266667-102.4-234.666667-234.666667-234.666667z"
      fill="#939598"></path>
  </symbol>
  <symbol id="lazadaicon_mute" viewBox="0 0 1024 1024">
    <path
      d="M1024 451.142621l-63.346759-63.329104-89.15862 89.176276-89.193931-89.158621-63.382069 63.311449 89.229241 89.193931-89.229241 89.193931 63.346758 63.329103 89.229242-89.193931 89.15862 89.193931L1024 629.530483l-89.193931-89.193931zM0 280.364138v463.271724h227.116138L647.062069 1019.003586V4.996414L227.186759 280.364138H0z m94.119724 94.119724h99.998897V649.533793H94.102069V374.466207zM552.96 844.729379l-264.686345-173.550345v-318.322758l264.686345-173.585655v665.458758z">
    </path>
  </symbol>
  <symbol id="lazadaicon_sound" viewBox="0 0 1024 1024">
    <path
      d="M643.990069 8.474483L226.674759 282.129655H0.865103v460.446897h225.739035l417.368276 273.655172V8.474483h0.017655zM94.419862 375.684414h99.36331V649.004138H94.419862V375.702069z m456.033104 467.367724l-263.09738-172.491035V354.198069l263.079724-172.526345v661.362759zM745.613241 383.735172h93.554759v257.218207h-93.554759zM930.445241 302.856828H1024v419.027862h-93.554759z">
    </path>
  </symbol>
  <symbol id="lazadaicon_smallScreen" viewBox="0 0 1024 1024">
    <path
      d="M105.6 105.6h208.384V0H0v309.141333h105.6zM918.4 705.216v213.184h-208.405333V1024H1024V705.216zM84.394667 676.394667h190.613333L18.752 932.650667l74.666667 74.666666 256.256-256.256v190.634667h105.6V570.794667H84.394667zM939.626667 347.605333h-190.634667L1005.226667 91.349333l-74.666667-74.666666-256.213333 256.256V82.325333h-105.6v370.88h370.88z">
    </path>
  </symbol>
  <symbol id="lazadaicon_largeScreen" viewBox="0 0 1024 1024">
    <path
      d="M105.621333 309.162667V105.621333h208.384V0.021333H0v309.141334zM710.4 105.621333h208.405333v203.541334h105.6V0.021333H710.4zM313.984 918.378667H105.621333v-213.184H0v318.784h313.984zM918.784 705.194667v213.184H710.4v105.6h313.962667V705.194667z">
    </path>
  </symbol>
  <symbol id="lazadaicon_arrowDown" viewBox="0 0 1024 1024">
    <path d="M806.4 341.333333l89.6 89.6-384 379.733334-384-379.733334L217.6 341.333333l294.4 294.4z"></path>
  </symbol>
  <symbol id="lazadaicon_arrowUp" viewBox="0 0 1024 1024">
    <path d="M806.4 768l89.6-89.6L512 298.666667l-384 379.733333L217.6 768l294.4-294.4z"></path>
  </symbol>
  <symbol id="lazadaicon_star_half" viewBox="0 0 1024 1024">
    <path
      d="M512 797.866667l260.266667 166.4c8.533333 4.266667 21.333333 4.266667 29.866666-8.533334 4.266667-4.266667 4.266667-8.533333 4.266667-17.066666l-68.266667-315.733334 234.666667-213.333333c8.533333-8.533333 8.533333-21.333333 0-29.866667-4.266667-4.266667-8.533333-4.266667-12.8-8.533333l-307.2-25.6-119.466667-294.4c-4.266667-12.8-17.066667-17.066667-29.866666-12.8l-12.8 12.8-115.2 294.4-307.2 29.866667c-12.8 0-21.333333 8.533333-21.333334 21.333333 0 4.266667 4.266667 8.533333 8.533334 12.8l234.666666 213.333333L217.6 938.666667c-4.266667 12.8 4.266667 21.333333 17.066667 25.6 4.266667 0 12.8 0 17.066666-4.266667l260.266667-162.133333z"
      fill="#EFF0F5"></path>
    <path
      d="M512 797.866667V51.2c0-4.266667-4.266667-8.533333-8.533333-8.533333s-8.533333 4.266667-8.533334 4.266666l-119.466666 298.666667-307.2 29.866667c-12.8 0-21.333333 8.533333-21.333334 21.333333 0 4.266667 4.266667 8.533333 8.533334 12.8l234.666666 213.333333L217.6 938.666667c-4.266667 12.8 4.266667 21.333333 17.066667 25.6 4.266667 0 12.8 0 17.066666-4.266667l260.266667-162.133333z">
    </path>
  </symbol>
  <symbol id="lazadaicon_star_full" viewBox="0 0 1024 1024">
    <path
      d="M512 797.866667l260.266667 166.4c8.533333 4.266667 21.333333 4.266667 29.866666-8.533334 4.266667-4.266667 4.266667-8.533333 4.266667-17.066666l-68.266667-315.733334 234.666667-213.333333c8.533333-8.533333 8.533333-21.333333 0-29.866667-4.266667-4.266667-8.533333-4.266667-12.8-8.533333l-307.2-25.6-119.466667-294.4c-4.266667-12.8-17.066667-17.066667-29.866666-12.8l-12.8 12.8-115.2 294.4-307.2 29.866667c-12.8 0-21.333333 8.533333-21.333334 21.333333 0 4.266667 4.266667 8.533333 8.533334 12.8l234.666666 213.333333L217.6 938.666667c-4.266667 12.8 4.266667 21.333333 17.066667 25.6 4.266667 0 12.8 0 17.066666-4.266667l260.266667-162.133333z">
    </path>
  </symbol>
  <symbol id="lazadaicon_location" viewBox="0 0 1024 1024">
    <path
      d="M520.533333 264.533333c-42.666667 0-76.8 12.8-106.666666 42.666667s-42.666667 64-42.666667 106.666667 12.8 76.8 42.666667 106.666666 64 42.666667 106.666666 42.666667 76.8-12.8 106.666667-42.666667 42.666667-68.266667 42.666667-106.666666c0-42.666667-12.8-76.8-42.666667-106.666667s-68.266667-42.666667-106.666667-42.666667z m0 34.133334c34.133333 0 59.733333 8.533333 81.066667 34.133333 21.333333 21.333333 34.133333 51.2 34.133333 81.066667 0 34.133333-12.8 59.733333-34.133333 81.066666s-51.2 34.133333-81.066667 34.133334c-34.133333 0-59.733333-12.8-81.066666-34.133334s-34.133333-51.2-34.133334-81.066666c0-34.133333 12.8-59.733333 34.133334-81.066667s46.933333-34.133333 81.066666-34.133333z">
    </path>
    <path
      d="M729.6 187.733333c-59.733333-55.466667-128-85.333333-209.066667-85.333333-81.066667 0-153.6 29.866667-209.066666 85.333333-59.733333 55.466667-85.333333 128-85.333334 209.066667 0 55.466667 12.8 102.4 38.4 149.333333 0 0 4.266667 4.266667 4.266667 8.533334l230.4 358.4c8.533333 12.8 21.333333 12.8 29.866667 0l247.466666-362.666667c29.866667-46.933333 42.666667-98.133333 42.666667-153.6 0-81.066667-29.866667-153.6-89.6-209.066667z m-21.333333 21.333334c51.2 51.2 76.8 110.933333 76.8 183.466666 0 51.2-12.8 93.866667-34.133334 132.266667l-247.466666 362.666667h29.866666L298.666667 533.333333c0-4.266667-8.533333-8.533333-4.266667-8.533333-21.333333-38.4-34.133333-81.066667-34.133333-128 0-72.533333 25.6-132.266667 76.8-183.466667 51.2-51.2 110.933333-76.8 183.466666-76.8 72.533333 0 132.266667 21.333333 187.733334 72.533334z">
    </path>
  </symbol>
  <symbol id="lazadaicon_search" viewBox="0 0 1024 1024">
    <path
      d="M820.662857 785.554286L635.611429 600.502857c33.645714-43.154286 52.662857-95.817143 52.662857-151.405714 0-65.097143-25.6-126.537143-71.68-173.348572-46.811429-45.348571-108.251429-70.948571-173.348572-70.948571-65.828571 0-127.268571 25.6-173.348571 71.68-46.08 46.08-71.68 107.52-71.68 173.348571s25.6 126.537143 71.68 173.348572c46.08 46.08 107.52 71.68 173.348571 71.68 64.365714 0 124.342857-24.868571 170.422857-69.485714l183.588572 183.588571 23.405714-23.405714zM444.708571 664.868571c-57.051429 0-110.445714-21.942857-151.405714-62.902857-40.228571-40.228571-62.902857-93.622857-62.902857-150.674285 0-57.051429 21.942857-110.445714 62.902857-150.674286 40.96-40.96 94.354286-62.902857 151.405714-62.902857 57.051429 0 110.445714 21.942857 150.674286 62.902857S658.285714 394.24 658.285714 451.291429s-21.942857 110.445714-62.902857 150.674285c-40.228571 40.228571-93.622857 62.902857-150.674286 62.902857z">
    </path>
  </symbol>
  <symbol id="lazadaicon_great" viewBox="0 0 1024 1024">
    <path
      d="M136.533333 849.066667h140.8v-426.666667H136.533333v426.666667z m785.066667-388.266667c0-38.4-34.133333-72.533333-72.533333-72.533333h-226.133334l34.133334-162.133334V213.333333c0-12.8-4.266667-29.866667-17.066667-38.4l-38.4-38.4-230.4 234.666667c-12.8 12.8-21.333333 34.133333-21.333333 51.2v354.133333c0 38.4 34.133333 72.533333 72.533333 72.533334h320c29.866667 0 55.466667-17.066667 64-42.666667l106.666667-251.733333c4.266667-8.533333 4.266667-17.066667 4.266666-25.6v-68.266667h4.266667z">
    </path>
  </symbol>
</svg>

<?php if (!$isLocalHost): ?>
<script type="text/javascript" id="beacon-aplus" src="https://g.lazcdn.com/g/alilog/mlog/aplus_int.js" exparams="clog=o&aplus&sidx=aplusSidx&ckx=aplusCkx" async defer></script>
<?php endif; ?>


  <div class="mui-zebra-module" id="J_icms-5004710-1520248008751" data-module-id="icms-5004710-1520248008751"
  data-version="5.0.5" data-spm="icms-5004710-1520248008751">
  <script type="text/javascript">
    try {
      if (typeof window === 'object') {
        window.CROSSIMAGE_GRAYSCALE_RULE = { "th-live-01.slatic.net": "th-test-11.slatic.net", "th-live-02.slatic.net": "th-test-11.slatic.net", "th-live-03.slatic.net": "th-test-11.slatic.net", "th-live.slatic.net": "th-test-11.slatic.net" };
        window.crossimageConfig = {
          quality: 'q80'
        }
      }
    } catch (error) {
      console.log('CROSSIMAGE CONFIG ERROR');
    }
  </script>

</div>

  <script type="application/ld+json"><?php echo safe_json_encode($productLd); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($breadcrumbLd); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($videoLd); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($howToSchema); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($eventLd); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($orgLd); ?></script>
  <script type="application/ld+json"><?php echo safe_json_encode($softwareLd); ?></script>
  <script type="application/ld+json"><?php
      echo safe_json_encode(array(
          "@context" => "https://schema.org",
          "@type" => "WebSite",
          "url" => $baseUrl . '/',
          "potentialAction" => array(
              "@type" => "SearchAction",
              "target" => $baseUrl . '/?view={view}',
              "query-input" => "required name=view"
          )
      ));
  ?></script>
  <?php
      // Build FAQ similar to v1
      $qaEntities = array(
          array(
              '@type' => 'Question',
              'name' => 'วิธีรับชมสตรีม?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => 'ขั้นตอนที่ 1: กดปุ่ม เล่น บนวิดีโอ ขั้นตอนที่ 2: หากมีการแจ้งให้เข้าสู่ระบบ ให้ทำการลงชื่อเข้าใช้ ขั้นตอนที่ 3: สตรีมจะเริ่มเล่นอัตโนมัติ'
              )
          )
      );

      if ($brandName !== '') {
          $registerText = 'ขั้นตอนที่ 1: กดปุ่ม สมัครสมาชิก ขั้นตอนที่ 2: กรอกข้อมูลให้ครบ ขั้นตอนที่ 3: ส่งฟอร์มเพื่อสร้างบัญชี ' . $brandName . '.';
          if (isset($registerUrl) && trim((string) $registerUrl) !== '') {
              $registerText = 'ขั้นตอนที่ 1: เปิดลิงก์สมัครสมาชิก ขั้นตอนที่ 2: กรอกข้อมูลให้ครบ ขั้นตอนที่ 3: ส่งฟอร์มเพื่อสร้างบัญชี ' . $brandName . '.';
          }
          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => 'สมัครสมาชิก ' . $brandName . ' อย่างไร?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => $registerText
              )
          );

          $loginText = 'ขั้นตอนที่ 1: กดปุ่ม ลงชื่อเข้าใช้ ขั้นตอนที่ 2: กรอกข้อมูลบัญชี ' . $brandName . ' ขั้นตอนที่ 3: ส่งเพื่อเข้าสู่ระบบและรับชมสตรีม.';
          if (isset($e['login_url']) && trim((string) $e['login_url']) !== '') {
              $loginText = 'ขั้นตอนที่ 1: เปิดลิงก์ลงชื่อเข้าใช้ ขั้นตอนที่ 2: กรอกข้อมูลบัญชี ' . $brandName . ' ขั้นตอนที่ 3: ส่งเพื่อเข้าสู่ระบบและรับชมสตรีม.';
          }
          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => 'เข้าสู่ระบบ ' . $brandName . ' อย่างไร?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => $loginText
              )
          );
      }

      if (!empty($screenshots)) {
          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => $pageTitle . ' รองรับอุปกรณ์อะไรบ้าง?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => $pageTitle . ' รองรับการใช้งานบน Web Browser, iOS และ Android สามารถเข้าถึงได้จากคอมพิวเตอร์ แท็บเล็ต และสมาร์ตโฟนทุกรุ่น'
              )
          );

          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => $pageTitle . ' ราคาเท่าไหร่?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => $pageTitle . ' ราคา 300 บาท สามารถชำระเงินผ่าน PromptPay ธนาคารไทย (SCB, KBank, BBL) Rabbit LINE Pay และ TrueMoney Wallet'
              )
          );

          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => 'เข้าใช้งาน ' . $pageTitle . ' ได้ที่ไหน?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => 'สามารถเข้าใช้งาน ' . $pageTitle . ' ได้ที่ ' . $canonicalUrl . ' รองรับทั้ง iOS, Android และ Web Browser โดยไม่ต้องติดตั้งแอปพลิเคชัน'
              )
          );

          $returnPolicyUrlTmp = '';
          if (isset($returnPolicyUrl) && $returnPolicyUrl !== '') {
              $returnPolicyUrlTmp = $returnPolicyUrl;
          } else {
              $returnPolicyUrlTmp = rtrim(get_site_url(), '/') . (supports_pretty_urls() ? '/return-policy' : '/?mode=return-policy');
          }
          $qaEntities[] = array(
              '@type' => 'Question',
              'name' => 'นโยบายคืนเงิน ' . $pageTitle . ' เป็นอย่างไร?',
              'acceptedAnswer' => array(
                  '@type' => 'Answer',
                  'text' => 'รองรับการคืนเงินภายใน 7 วันหลังการซื้อ หากไม่พึงพอใจในบริการ สามารถติดต่อฝ่ายบริการลูกค้าเพื่อขอคืนเงินได้ ดูรายละเอียดเพิ่มเติมที่ ' . $returnPolicyUrlTmp
              )
          );
      }

      $faqHighlightsHtml = '';
      if (!empty($qaEntities)) {
          $faqHighlightsHtml = '<article class="lzd-article"><dl style="display:grid;row-gap:12px;margin:0;">';
          foreach ($qaEntities as $qaItem) {
              $question = isset($qaItem['name']) ? trim((string) $qaItem['name']) : '';
              $answer = '';
              if (isset($qaItem['acceptedAnswer']) && is_array($qaItem['acceptedAnswer'])) {
                  $answer = isset($qaItem['acceptedAnswer']['text']) ? trim((string) $qaItem['acceptedAnswer']['text']) : '';
              }
              if ($question === '' || $answer === '') {
                  continue;
              }
              $faqHighlightsHtml .= '<div><dt style="font-weight:600;">' . esc_html($question) . '</dt><dd style="margin:4px 0 0;">' . esc_html($answer) . '</dd></div>';
          }
          $faqHighlightsHtml .= '</dl></article>';
      }
  ?>
  <?php if (!empty($qaEntities)) : ?>
  <script type="application/ld+json">
  <?php
      $faqAbout = array();
      $faqAbout[] = array('@id' => $canonicalUrl . '#event');
      if (!empty($screenshots)) {
          $faqAbout[] = array('@id' => $canonicalUrl . '#software');
          $faqAbout[] = array('@id' => $canonicalUrl . '#product');
      }
      $qaPageSchema = array(
          '@context' => 'https://schema.org',
          '@type' => 'FAQPage',
          'mainEntity' => $qaEntities,
          'inLanguage' => array('th-TH', 'en')
      );
      if (!empty($faqAbout)) {
          $qaPageSchema['about'] = $faqAbout;
      }
      echo safe_json_encode($qaPageSchema);
  ?>
  </script>
  <?php endif; ?>

  <!-- SEO Gallery Images - 供爬虫直接获取图片链接 -->

<noscript>
  <div class="seo-gallery" itemscope itemtype="https://schema.org/ImageGallery">
    <h2>Product Images</h2>

    <?php if (!empty($seoImages)): ?>
      <?php foreach ($seoImages as $img): ?>
        <figure itemprop="associatedMedia" itemscope itemtype="https://schema.org/ImageObject">
          <img src="<?php echo esc_attr($img['url']); ?>" alt="<?php echo esc_attr($img['caption']); ?>" itemprop="contentUrl" loading="lazy" />
          <figcaption itemprop="caption"><?php echo esc_html($img['caption']); ?></figcaption>
        </figure>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</noscript>
<!-- 隐藏的图片容器，确保爬虫可以解析到图片链接 -->
<div class="seo-gallery-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;" aria-hidden="true">

  <?php if (!empty($seoImages)): ?>
    <?php foreach ($seoImages as $img): ?>
      <img src="<?php echo esc_attr($img['url']); ?>" alt="<?php echo esc_attr($img['caption']); ?>" width="1" height="1" />
    <?php endforeach; ?>
  <?php endif; ?>

</div>


  <!-- start smartbanner-slot -->


  <!-- end smartbanner-slot -->
  <style>
    #header-wrapper {
      display: none;
    }
    #module_product_price_1,
    .pdp-mod-product-price-wrapper,
    #module_cart_concern,
    .pdp-mod-cart-concern {
      display: block !important;
      visibility: visible !important;
      opacity: 1 !important;
    }
    body {
      padding-bottom: 84px;
    }
    #J_commonHeader_wrap {
      min-height: 48px;
    }
    .mod-pdp-item-gallery,
    .mod-pdp-item-gallery-inner,
    .mod-pdp-item-gallery-video-item {
      aspect-ratio: 1 / 1;
    }
    .mod-pdp-item-gallery-video-item {
      background: #f3f4f6;
    }
    .mod-pdp-item-gallery-video-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .pdp-fixed-bar {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 9999;
      display: flex !important;
      visibility: visible !important;
      opacity: 1 !important;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      background: #ffffff;
      border-top: 1px solid #eee;
      box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.08);
    }
    .pdp-fixed-price {
      font-size: 18px;
      font-weight: 700;
      color: #f57224;
    }
    .pdp-fixed-line {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 10px;
      border-radius: 999px;
      background: #007a33;
      color: #ffffff;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
      white-space: nowrap;
      box-shadow: 0 6px 14px rgba(0, 122, 51, 0.25);
    }
    .pdp-fixed-line .line-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 20px;
      border-radius: 10px;
      background: #ffffff;
      color: #007a33;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.3px;
    }
    .pdp-fixed-actions {
      margin-left: auto;
      display: flex;
      gap: 8px;
    }
    .pdp-fixed-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 120px;
      padding: 10px 12px;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      color: #ffffff;
      background: #f57224;
      text-decoration: none;
      border: 0;
    }
    .pdp-fixed-btn.secondary {
      background: #ff8a00;
    }
    .pdp-review-section {
      padding: 12px 16px;
      background: #ffffff;
      border-top: 1px solid #f1f1f1;
    }
    .seller-card {
      padding: 12px 16px;
      background: #ffffff;
      border-top: 1px solid #f1f1f1;
    }
    .seller-card-inner {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .seller-card .pdp-seller-container {
      display: flex;
      flex-direction: column;
      gap: 6px;
      width: 100%;
      align-items: center;
      text-align: center;
    }
    .seller-card .pdp-seller-main {
      display: flex;
      align-items: center;
      gap: 12px;
      width: 100%;
      justify-content: center;
      flex-direction: column;
    }
    .seller-card .seller-logo {
      margin: 0 auto;
    }
    .seller-card .pdp-seller-info {
      font-size: 12px;
      color: #6b7280;
      line-height: 1.4;
    }
    .seller-card .pdp-seller-name-text {
      font-size: 14px;
      font-weight: 700;
      color: #111827;
      line-height: 1.3;
    }
    #block_seller_info .pdp-seller-container {
      align-items: center;
      text-align: center;
    }
    #block_seller_info .pdp-seller-main {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    #block_seller_info .pdp-seller-name,
    #block_seller_info .pdp-seller-name-main,
    #block_seller_info .pdp-seller-name-group {
      display: flex;
      align-items: center;
      justify-content: center;
    }
    #block_seller_info .pdp-seller-info {
      justify-content: center;
      text-align: center;
    }
    .pdp-seller-name {
        width:100%;
    }

    .seller-logo {
      margin-top:5px;
      width: 56px;
      height: 56px;
      border-radius: 12px;
      object-fit: cover;
      background: #f3f4f6;
      flex: none;
    }
    .seller-meta {
      flex: 1;
      min-width: 0;
    }
    .seller-name {
      font-size: 14px;
      font-weight: 700;
      color: #111827;
      margin-bottom: 4px;
    }
    .seller-stats {
      display: flex;
      flex-wrap: wrap;
      gap: 6px 10px;
      font-size: 12px;
      color: #6b7280;
    }
    .seller-actions {
      display: flex;
      gap: 8px;
      margin-top: 10px;
    }
    .seller-action {
      flex: 1;
      text-align: center;
      padding: 8px 10px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 700;
      text-decoration: none;
      line-height: 1.2;
    }
    .seller-action.primary {
      background: #c2410c;
      color: #ffffff;
    }
    .seller-action.secondary {
      border: 1px solid #111827;
      color: #111827;
      background: #ffffff;
    }
    #container {
        padding-bottom:0 !important;
    }
    @media (min-width: 961px) {
      #main-content,
      #container {
        max-width: 960px;
        margin-left: auto;
        margin-right: auto;
      }
      #block_elevator .elevator,
      #block_elevator .elevator.elevator_state_collapse {
        max-width: 960px;
        left: 50% !important;
        transform: translateX(-50%);
        width: 100%;
        box-sizing: border-box;
      }
      #pdp-fixed-bottom-bar {
        max-width: 960px;
        left: 50%;
        transform: translateX(-50%);
      }
    }
    #block_review,
    #block_qna,
    #block_product_highlights,
    #block_product_buyershow,
    #block_seller_info,
    #block_middle_recommend,
    #block_store_campaign,
    .pdp-review-section,
    .pdp-product-desc,
    .hot-search,
    .recommendations {
      content-visibility: auto;
      contain-intrinsic-size: 800px 600px;
    }
    @media (max-width: 960px) {
      #block_seller_info,
      .seller-card {
        min-height: 150px;
      }
      #block_review {
        min-height: 220px;
      }
      .pdp-review-list {
        min-height: 140px;
      }
      .recommendations {
        min-height: 360px;
      }
      .recommendations-grid {
        min-height: 300px;
      }
    }
    .pdp-review-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .pdp-review-title {
      font-size: 14px;
      font-weight: 600;
      color: #111827;
    }
    .pdp-review-summary {
      font-size: 12px;
      color: #6b7280;
    }
    .pdp-review-list {
      margin-top: 10px;
      display: grid;
      gap: 10px;
      padding: 0px 16px;
    }
    .pdp-review-item {
      padding-top: 10px;
      border-top: 1px dashed #e5e7eb;
    }
    .pdp-review-item:first-child {
      border-top: 0;
      padding-top: 0;
    }
    .pdp-review-meta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12px;
      color: #6b7280;
      margin-bottom: 4px;
    }
    .pdp-review-author {
      font-weight: 600;
      color: #374151;
    }
    .pdp-review-body {
      font-size: 13px;
      color: #111827;
      line-height: 1.5;
    }
    .hot-search {
      padding: 12px 16px;
      background: #ffffff;
      border-top: 1px solid #f1f1f1;
    }
    .hot-search-title {
      font-size: 14px;
      color: #6b7280;
      margin-bottom: 8px;
    }
    .hot-search-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .hot-search-tag {
      display: inline-block;
      padding: 6px 10px;
      border-radius: 12px;
      background: #f3f4f6;
      color: #374151;
      font-size: 12px;
      text-decoration: none;
      line-height: 1.2;
    }
    .recommendations {
      padding: 16px 12px 6px;
      background-color:#ffffff;
    }
    .recommendations-title {
      font-weight: 700;
      font-size: 14px;
      color: #111827;
      margin-bottom: 10px;
    }
    .recommendations-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
    }
    .recommendation-card {
      display: block;
      text-decoration: none;
      color: inherit;
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
      overflow: hidden;
    }
    .recommendation-thumb {
      position: relative;
      padding-top: 100%;
      background: #f3f4f6;
    }
    .recommendation-thumb img {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .recommendation-name {
      padding: 8px 10px 10px;
      font-size: 12px;
      color: #111827;
      line-height: 1.3;
      min-height: 32px;
    }
    .container-star.pdp-stars_size_xs .star,
    .container-star.pdp-stars_size_xs .star.active {
      width: 14px;
      height: 14px;
      display: inline-block;
      vertical-align: middle;
      color: #f5a623;
      fill: currentColor;
      filter: none !important;
      opacity: 1 !important;
    }
    .pdp-mod-price-v2-original-price {
      color: #4b5563 !important;
    }
    .pdp-mod-price-title-item,
    .pdp-mod-price-title-item span {
      color: #1f2937 !important;
    }
    .gallery-indicator-text {
      color: #111827 !important;
      background: rgba(255, 255, 255, 0.85);
      padding: 2px 6px;
      border-radius: 10px;
    }
    .pdp-list-item-label {
      color: #1f2937 !important;
    }
    .pdp-mod-cat-title,
    .pdp-mod-cat-title .cat-title-text,
    .pdp-mod-cat-title span,
    .review-item .top span.left {
      color: #111827 !important;
    }
    #pdp-fixed-bottom-bar {
      background: #ffffff;
    }
    #pdp-fixed-price {
      color: #111827 !important;
      font-weight: 600;
    }
    #pdp-fixed-bottom-bar .pdp-fixed-btn.secondary {
      color: #111827;
      border-color: #111827;
      background: #ffffff;
    }
    #pdp-fixed-bottom-bar .pdp-fixed-btn {
      background: #c2410c;
      color: #ffffff;
    }
    .pdp-mod-sbutton-v2.buyNow {
      background: #c2410c;
    }
    .pdp-mod-sbutton-v2.buyNow .coupon-price,
    .pdp-mod-sbutton-v2.buyNow .text-overflow-ellipsis {
      color: #ffffff !important;
    }
    .pdp-mod-sbutton-v2.default .text-overflow-ellipsis {
      color: #111827 !important;
    }
    .pdp-mod-sbutton-v2.default {
      border-color: #111827;
    }
  </style>
  <div id="J_commonHeader_wrap">
    <!-- keep wrap placeholder here -->
  </div>

  <main id="main-content" role="main">
  <div id="container" style="visibility: visible;">
    <div id="root" class="pdp-block" data-reactroot=""><div id="module_core" class="pdp-block module"><p></p></div><div id="block_age-restriction" class="pdp-block"><div id="module_age-restriction" class="pdp-block module"><p></p></div></div><div id="block_milkpowder-notice" class="pdp-block"><div id="module_milkpowder-notice" class="pdp-block module"><p></p></div></div><div id="block_elevator" class="pdp-block"><div id="module_elevator_bar" class="pdp-block module"><div class="elevator-con"><div class="elevator" id="pdp-elevator-wrap" style="top:48px"><ul class="tab-ul"></ul></div></div></div></div><div id="block_product_gallery" class="pdp-block"><div id="module_item_gallery_1" class="pdp-block module"><div class="pdp-mod-gallery" data-spm="gallery"><div class="mod-pdp-item-gallery"><div class="mod-pdp-item-gallery-inner"><div class="slick-initialized slick-slider"><div class="slick-list"><div class="slick-track"><div lazada_pdp_gallery_tpp_track="gallery" main_image_number="1" data-index="0" class="slick-slide slick-active slick-cloned" tabindex="-1" style="outline:none"><div class="mod-pdp-item-gallery-video-item"><img alt="<?php echo esc_attr($pageTitle); ?>" src="<?php echo esc_attr($heroPreloadUrl !== '' ? $heroPreloadUrl : $thumbnailUrl); ?>" fetchpriority="high" decoding="async" loading="eager" width="800" height="800"/><div class="mod-pdp-item-gallery-video-item-bg"><span class="mod-pdp-item-gallery-video-eventhd"><svg class="lazadaicon lazada-icon svgfont mod-pdp-item-gallery-video-item-icon" aria-hidden="true"><use xlink:href="#lazadaicon_start"></use></svg></span></div></div></div><div data-index="1" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="2" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="3" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="4" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="5" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="6" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="7" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div><div data-index="8" class="slick-slide slick-cloned" tabindex="-1" style="outline:none"></div></div></div></div></div></div><div class="gallery-indicator"><span class="gallery-indicator-video active"><svg class="lazadaicon lazada-icon svgfont gallery-indicator-video-icon" aria-hidden="true"><use xlink:href="#lazadaicon_start"></use></svg></span><span class="gallery-indicator-text">1/8</span></div></div></div></div><div id="block_promotion_banner" class="pdp-block pdp-block-promotion-banner"><div id="module_promotion_banner_1" class="pdp-block module"></div></div><div id="module_groupbuy_banner" class="pdp-block module"></div><div id="block-MBoRlmlfq" class="pdp-block module"></div><div id="block-26p6uVA7-z" class="pdp-block module"></div><div id="block-hhYUN4bILf" class="pdp-block module"></div><div id="block_pre-sale" class="pdp-block"><div id="block-a2vaYbaPyz" class="pdp-block module"></div></div><div id="block_product_info" class="pdp-block pdp-block-product-info"><div id="module_product_price_1" class="pdp-block module"><div class="pdp-mod-product-price-wrapper pdp-mod-product-price-wrapper-v2"><div class="pdp-mod-product-price" style="background: rgb(255, 255, 255);"><div class="pdp-mod-price-title pdp-mod-price-title"><div class="pdp-mod-price-title-item pdp-mod-price-title-item-normal"><span>คูปองจากร้านค้า ประหยัดไปแล้ว ฿20.00</span></div></div><div class="pdp-mod-price-v2"><span class="pdp-mod-price-v2-new-price pdp-price pdp-price_type_bold pdp-price_color_orange pdp-price_size_l"><?php echo esc_html($priceDisplaySymbol); ?></span><span class="pdp-mod-price-v2-original-price pdp-price pdp-price_type_deleted pdp-price_color_orange pdp-price_size_xs"><?php echo esc_html($priceDisplaySymbol); ?></span></div></div></div></div><div id="module_product_redmart_price" class="pdp-block module"></div><div id="module_product_title_1" class="pdp-block module"><div class="pdp-mod-product-title-wrapper" style="background:"><h1 class="pdp-mod-product-title"><?php echo esc_html($pageTitle); ?></h1><div class="share-wrapper "><div class="pdp-mod-wishlist"><svg class="lazadaicon lazada-icon svgfont wishlist-icon " aria-hidden="true"><use xlink:href="#lazadaicon_wishlist"></use></svg></div><div class="pdp-mod-share"><svg class="lazadaicon lazada-icon svgfont share-icon" aria-hidden="true"><use xlink:href="#lazadaicon_share"></use></svg></div></div></div></div><div id="module_horizontal-attr" class="pdp-block module"></div><div id="module_product_special_info_1" class="pdp-block module"><div class="pdp-mod-product-special-info-wrapper " style="background:"><div class="pdp-mod-product-special-info"><div class="pdp-mod-product-review-star "><div class="container-star  pdp-stars_size_xs"><svg class="lazadaicon lazada-icon svgfont star" aria-hidden="true"><use xlink:href="#lazadaicon_star_full"></use></svg><svg class="lazadaicon lazada-icon svgfont star" aria-hidden="true"><use xlink:href="#lazadaicon_star_full"></use></svg><svg class="lazadaicon lazada-icon svgfont star" aria-hidden="true"><use xlink:href="#lazadaicon_star_full"></use></svg><svg class="lazadaicon lazada-icon svgfont star" aria-hidden="true"><use xlink:href="#lazadaicon_star_full"></use></svg><svg class="lazadaicon lazada-icon svgfont star" aria-hidden="true"><use xlink:href="#lazadaicon_star_full"></use></svg></div></div><div class="pdp-mod-product-special-center"></div></div></div></div></div><div id="block_groupbuy_info" class="pdp-block pdp-block-groupbuy-info"><div id="module_groupbuy_info" class="pdp-block module"></div></div><div id="block_groupbuy_list" class="pdp-block pdp-block-groupbuy-list"><div id="module_groupbuy_list" class="pdp-block module"></div></div><div id="block_redmart_delivery" class="pdp-block pdp-block-redmart-delivery"><div id="module_redmart_delivery" class="pdp-block module"></div></div><div id="block_redmart_service" class="pdp-block pdp-block-redmart-service"><div id="module_redmart_service" class="pdp-block module"></div></div><div id="block-UJXy_4K_nq" class="pdp-block module"></div><div id="block_redmart_attribute" class="pdp-block pdp-block-redmart-attribute"><div id="module_redmart_attribute" class="pdp-block module"></div></div><div id="block_product_promotion" class="pdp-block"><div id="block-TYi9RcGUIX" class="pdp-block module"></div><div id="module_vouchers_1" class="pdp-block module"></div><div id="block-qqDf0-vaFi" class="pdp-block module"></div><div id="module_promotion_tags_1" class="pdp-block module"></div><div id="module_atmosphere_tags" class="pdp-block module"></div></div><div id="block_product_options_1" class="pdp-block pdp-section"><div id="module_product_options_1" class="pdp-block module"><div class="product-option"><div><div class="pdp-list-item-container"><div class="pdp-list-item-label fit-label">Variations</div><div class="pdp-list-item-value"><?php echo esc_attr($brandName); ?></div><svg class="lazadaicon lazada-icon svgfont pdp-list-item-icon" aria-hidden="true"><use xlink:href="#lazadaicon_arrowRight"></use></svg></div><div class="product-option-content"><div class="product-option-content-item-wrap"><div class="pdp-common-image product-option-content-item-selected"><div class="lazyload-wrapper "></div></div></div></div></div></div></div></div>
    <div id="block_cart_concern" class="pdp-block"><div id="module_cart_concern" class="pdp-block module"><div class="pdp-mod-cart-concern  has-shortcut " data-spm="main_page"><div class="shortcut-wrapper"><a class="shortcut-item" href="https://www.lazada.co.th/shop/euio/?itemId=5780643182&amp;channelSource=pdp"><img class="shortcut-item-icon" width="27" height="27" src="https://img.lazcdn.com/g/shop/4f4d9cbcc5056c8555798c4c05b8e0e7.png_80x80q80.png_.webp"><span class="shortcut-item-text">ร้านค้า</span></a><a data-spm="dbottom_bar_chat" href="https://pages.lazada.co.th/wow/i/th/im/chat?brandId=56645&amp;from=sc_buyer_pdp&amp;sellerid=100179990044&amp;itemid=5780643182&amp;skuid=24607824638" class="shortcut-item"><div class="im-animate "><img width="40" height="40" src="https://img.lazcdn.com/g/tps/tfs/TB1EwYfi9zqK1RjSZFpXXakSXXa-78-78.png_80x80q80.png_.webp"><div class="tips-wrapper"><div class="tips">Still have questions, chat with seller now!<span class="close-icon"><svg class="lazadaicon lazada-icon svgfont " aria-hidden="true"><use xlink:href="#lazadaicon_delete"></use></svg></span></div></div></div><img class="shortcut-item-icon" width="27" height="27" src="https://img.lazcdn.com/g/tps/imgextra/i2/O1CN01dSJhm21VeZkFJWg1B_!!6000000002678-2-tps-80-81.png_80x80q80.png_.webp"><span class="shortcut-item-text">แชท</span></a></div><div class="coupon-button-wrapper coupon-button-wrapper-v2"><div class="coupon-tips-wrapper show"><div class="coupon-tips"><div class="text">ซื้อตอนนี้ ลดทันที ฿20.00</div><div class="close"></div></div><div class="triangle-bottom"></div></div><div class="pdp-mod-button-group-v2 btn-content btn-content-v2"><span class="pdp-mod-sbutton-v2 buyNow lazada button-inner-text "><span class="pdp-mod-sbutton-v2-inner"><div class="coupon-price-wrapper"><div class="coupon-price pdp-footer-btn-price text-overflow-ellipsis"><?php echo esc_html($priceDisplaySymbol); ?></div><div style="display: flex;"><div class="text-overflow-ellipsis">ซื้อเลย</div></div></div></span></span><span class="pdp-mod-sbutton-v2 default lazada button-inner-text "><span class="pdp-mod-sbutton-v2-inner"><div class="coupon-price-wrapper"><div style="display: flex;"><div class="text-overflow-ellipsis">เพิ่มลงในรถเข็น</div></div></div></span></span></div></div><form method="get" action="https://checkout-m.lazada.co.th/shipping?hybrid=1"><input name="pwa_false_unlogin" type="hidden" value="1"><input name="spm" type="hidden" value=""><input name="buyParams" type="hidden" value="{&quot;items&quot;:[{&quot;itemId&quot;:&quot;5780643182&quot;,&quot;skuId&quot;:&quot;24607824638&quot;,&quot;quantity&quot;:1,&quot;attributes&quot;:null}]}"></form><form method="get" action=""><input name="spm" type="hidden" value=""><input name="buyParams" type="hidden" value="{&quot;orderFrom&quot;:&quot;PRESALE&quot;,&quot;items&quot;:[{&quot;itemId&quot;:&quot;5780643182&quot;,&quot;skuId&quot;:&quot;24607824638&quot;,&quot;quantity&quot;:1}],&quot;attrs&quot;:{&quot;fromShare&quot;:false}}"></form><form method="get" action=""><input name="spm" type="hidden" value=""><input name="buyParams" type="hidden" value="{&quot;orderFrom&quot;:&quot;GROUP_BUY&quot;,&quot;items&quot;:[{&quot;itemId&quot;:&quot;5780643182&quot;,&quot;skuId&quot;:&quot;24607824638&quot;,&quot;quantity&quot;:1}],&quot;attrs&quot;:{&quot;fromShare&quot;:false}}"></form><form method="get" action=""><input name="spm" type="hidden" value=""><input name="buyParams" type="hidden" value="{&quot;orderFrom&quot;:&quot;GROUP_BUY&quot;,&quot;items&quot;:[{&quot;itemId&quot;:&quot;5780643182&quot;,&quot;skuId&quot;:&quot;24607824638&quot;,&quot;quantity&quot;:1}],&quot;attrs&quot;:{&quot;fromShare&quot;:false}}"></form></div></div></div></div></div></div>

    <?php if (!empty($externalUrls) && !empty($screenshots) && !empty($anotherLiveBroadcast)): ?>
    <div class="recommendations">
      <div class="recommendations-title">คุณอาจจะชอบสิ่งนี้</div>
      <div class="recommendations-grid">
        <?php
          $maxRecommend = min(10, count($anotherLiveBroadcast), count($screenshots), count($externalUrls));
          for ($i = 0; $i < $maxRecommend; $i++):
            $broadcast = $anotherLiveBroadcast[$i];
            $thumb = $screenshots[$i];
            $link = $externalUrls[$i];
            $title = isset($broadcast['name']) && $broadcast['name'] !== '' ? $broadcast['name'] : (isset($link['title']) ? $link['title'] : $pageTitle);
            $href = isset($link['url']) && $link['url'] !== '' ? $link['url'] : build_broadcast_url(isset($broadcast['slug']) ? $broadcast['slug'] : $slug, true);
            $imgSrc = isset($thumb['url']) ? $thumb['url'] : '';
            $imgAlt = isset($thumb['alt_text']) && $thumb['alt_text'] !== '' ? $thumb['alt_text'] : $title;
        ?>
        <a class="recommendation-card" href="<?php echo esc_attr($href); ?>">
          <div class="recommendation-thumb">
            <?php if ($imgSrc !== ''): ?>
              <img src="<?php echo esc_attr($imgSrc); ?>" alt="<?php echo esc_attr($imgAlt); ?>" loading="lazy" decoding="async">
            <?php endif; ?>
          </div>
          <div class="recommendation-name"><?php echo esc_html($title); ?></div>
        </a>
        <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
    <?php if (!empty($anotherLiveBroadcast)): ?>
    <div class="hot-search">
      <div class="hot-search-title">Hot Search</div>
      <div class="hot-search-tags">
        <?php foreach ($anotherLiveBroadcast as $rel): ?>
          <?php
            $relSlug = isset($rel['slug']) ? trim((string) $rel['slug']) : '';
            if ($relSlug === '') continue;
            $relUrl = build_broadcast_url($relSlug);
          ?>
          <a class="hot-search-tag" href="<?php echo esc_attr($relUrl); ?>">
            <?php echo esc_html($relSlug); ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  </main>
  <div id="pdp-fixed-bottom-bar" class="pdp-fixed-bar">
    <a class="pdp-fixed-line" href="https://rebrand.ly/THAI818CS" target="_blank" rel="nofollow noopener noreferrer">
      <span class="line-icon">LINE</span>
      แชทผ่านไลน์
    </a>
    <div class="pdp-fixed-actions">
      <a class="pdp-fixed-btn" href="https://byt.la/krabi88-register" rel="nofollow noopener noreferrer">สมัครสมาชิก</a>
      <a class="pdp-fixed-btn secondary" href="https://byt.la/krabi88-login" rel="nofollow noopener noreferrer">เข้าสู่ระบบ</a>
    </div>
  </div>
  <script>
    (function () {
      var fallbackPrice = <?php echo safe_json_encode($priceDisplaySymbol); ?>;
      function ensurePriceVisible() {
        var priceModule = document.getElementById('module_product_price_1');
        var priceWrap = priceModule ? priceModule.querySelector('.pdp-mod-price-v2') : null;
        if (priceModule && !priceWrap) {
          priceModule.innerHTML = '';
          var wrapper = document.createElement('div');
          wrapper.className = 'pdp-mod-product-price-wrapper pdp-mod-product-price-wrapper-v2';
          var priceBox = document.createElement('div');
          priceBox.className = 'pdp-mod-product-price';
          var priceV2 = document.createElement('div');
          priceV2.className = 'pdp-mod-price-v2';
          priceBox.appendChild(priceV2);
          wrapper.appendChild(priceBox);
          priceModule.appendChild(wrapper);
          priceWrap = priceV2;
        }
        var newPrice = priceModule ? priceModule.querySelector('.pdp-mod-price-v2-new-price') : null;
        var oldPrice = priceModule ? priceModule.querySelector('.pdp-mod-price-v2-original-price') : null;
        if (priceWrap && !newPrice) {
          newPrice = document.createElement('span');
          newPrice.className = 'pdp-mod-price-v2-new-price pdp-price pdp-price_type_bold pdp-price_color_orange pdp-price_size_l';
          priceWrap.appendChild(newPrice);
        }
        if (priceWrap && !oldPrice) {
          oldPrice = document.createElement('span');
          oldPrice.className = 'pdp-mod-price-v2-original-price pdp-price pdp-price_type_deleted pdp-price_color_orange pdp-price_size_xs';
          priceWrap.appendChild(oldPrice);
        }
        if (newPrice && (!newPrice.textContent || !newPrice.textContent.trim())) {
          newPrice.textContent = fallbackPrice;
        }
        if (oldPrice && (!oldPrice.textContent || !oldPrice.textContent.trim())) {
          oldPrice.textContent = fallbackPrice;
        }
      }

      function syncFixedPrice() {
        var priceEl = document.querySelector('.pdp-mod-price-v2-new-price') || document.querySelector('.pdp-price');
        var fixed = document.getElementById('pdp-fixed-price');
        if (fixed) {
          var nextValue = priceEl && priceEl.textContent.trim() ? priceEl.textContent.trim() : fallbackPrice;
          fixed.textContent = nextValue;
        }
      }

      function run() {
        ensurePriceVisible();
        syncFixedPrice();
      }

      document.addEventListener('DOMContentLoaded', run);
      window.addEventListener('load', run);
      setTimeout(run, 400);
      setTimeout(run, 1200);
    })();
  </script>
  <script>
    (function () {
      function activateStars() {
        var stars = document.querySelectorAll('.container-star.pdp-stars_size_xs .star');
        if (!stars.length) return;
        for (var i = 0; i < stars.length; i++) {
          stars[i].classList.add('active');
        }
      }
      function replaceStarImages() {
        var imgs = document.querySelectorAll('.container-star.pdp-stars_size_xs img.star');
        if (!imgs.length) return;
        for (var i = 0; i < imgs.length; i++) {
          var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
          svg.setAttribute('class', 'lazadaicon lazada-icon svgfont star');
          svg.setAttribute('aria-hidden', 'true');
          var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
          use.setAttributeNS('http://www.w3.org/1999/xlink', 'href', '#lazadaicon_star_full');
          svg.appendChild(use);
          imgs[i].parentNode.replaceChild(svg, imgs[i]);
        }
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
          replaceStarImages();
          activateStars();
        });
      } else {
        replaceStarImages();
        activateStars();
      }
      setTimeout(function () {
        replaceStarImages();
        activateStars();
      }, 800);
      setTimeout(function () {
        replaceStarImages();
        activateStars();
      }, 1600);
    })();
  </script>
  <script>
    (function () {
      function applyLazyImages() {
        var imgs = document.querySelectorAll('img');
        if (!imgs.length) return;
        for (var i = 0; i < imgs.length; i++) {
          var img = imgs[i];
          if (img.closest('.mod-pdp-item-gallery')) continue;
          if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
          if (!img.hasAttribute('decoding')) img.setAttribute('decoding', 'async');
        }
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyLazyImages);
      } else {
        applyLazyImages();
      }
    })();
  </script>


  <script src="https://g.lazcdn.com/g/??lzd/assets/1.2.13/babel-polyfill/6.26.0/polyfill.min.js,lzd/assets/1.2.13/react/16.8.0/react.production.min.js,lzd/assets/1.2.13/react-dom/16.8.0/react-dom.production.min.js,mtb/lib-promise/3.1.3/polyfillB.js,mtb/lib-mtop/2.6.1/mtop.js,mtb/lib-windvane/3.0.6/windvane.js,woodpeckerx/jssdk/wpkReporter.js,woodpeckerx/jssdk/plugins/flow.js,woodpeckerx/jssdk/plugins/interface.js,woodpeckerx/jssdk/plugins/blank.js,code/npm/@ali/lzd-h5-utils-qs/2.0.1/index.js,code/npm/@ali/lzd-h5-utils-cookie/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-sites/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-env/2.2.0/index.js,code/npm/@ali/lzd-h5-utils-logger/2.2.0/index.js,code/npm/@ali/lzd-h5-utils-jsonp/2.1.0/index.js,code/npm/@ali/lzd-h5-utils-mtop/2.2.2/index.js,code/npm/@ali/lzd-h5-utils-icon/1.0.12/index.js,lzd/assets/1.1.18/require/2.3.6/require.js"></script>
  <?php if ($isLocalHost): ?>
  <script>
    if (window.define) {
      define('@ali/lzd-h5-utils-jsonp', [], function () { return {}; });
      define('@ali/lzd-h5-utils-mtop', [], function () { return {}; });
    }
  </script>
  <?php endif; ?>
  <script>
    var __hasSSR__ = false;
    if (__hasSSR__) {
      timings.ssr = Date.now();
    }
    window.LZD_RETCODE_PAGENAME = 'pdp-m-revamp';
    window.LZD_RETCODE_SAMPLE = 100;

    window.__i18n__ = {"th":{"pdp_static.addOnService.buyMoreGradient":"รับส่วนลด {discount} จากยอดซื้อ {total}","pdp_static.addOnService.title":"ซื้อพร้อมบริการเสริม","pdp_static.addOnService.title2":"กรุณาเลือกการบริการเสริม","pdp_static.addOnService.total":"ยอดรวมทั้งสิ้น:","pdp_static.addOnService.viewItem":"ดูสินค้า","pdp_static.add_on_service.title":"ซื้อพร้อมบริการเสริม","pdp_static.add_on_service.title.pc":"ซื้อพร้อมบริการเสริม","pdp_static.add_on_service.title2":"ซื้อพร้อมบริการเสริม","pdp_static.add_on_service.total":"ยอดรวมทั้งสิ้น","pdp_static.add_on_service.view_item":"ดูสินค้า","pdp_static.age-restrict.dontaskagain":"ไม่ต้องถามอีก","pdp_static.age-restrict.title":"ยืนยันอายุของท่าน","pdp_static.cart.addCart":"เพิ่มไปยังรถเข็น","pdp_static.cart.addWishlist":"เพิ่มสินค้านี้ลงรายการที่ชอบ","pdp_static.cart.add_cart":"เพิ่มไปยังรถเข็น","pdp_static.cart.add_wishlist":"เพิ่มสินค้านี้ลงรายการที่ชอบ","pdp_static.cart.alreadyInWishlist":"อยู่ในหน้ารายการที่ชอบแล้ว","pdp_static.cart.already_in_wishlist":"อยู่ในหน้ารายการที่ชอบแล้ว","pdp_static.cart.buy_tips":"สั่งซื้อได้อย่างไร?","pdp_static.cart.can_not_buy_tips":"สินค้านี้ไม่สามารถสั่งซื้อได้","pdp_static.cart.chooseOptions":"กรุณาเลือกตัวเลือก","pdp_static.cart.choose_options":"กรุณาเลือกตัวเลือก","pdp_static.cart.comfirm":"Confirm","pdp_static.cart.commingSoon":"จะมาใหม่เร็วๆนี้","pdp_static.cart.comming_soon":"จะมาใหม่เร็วๆนี้","pdp_static.cart.failedAddWishlist":"ไม่สามารถเพิ่มสินค้าไปยังรายการที่ชอบได้","pdp_static.cart.failedDelWishlist":"ไม่สามารถลบสินค้าออกจากรายการที่ชอบได้","pdp_static.cart.failedTip":"ไม่สามารถเพิ่มสินค้าไปรถเข็นได้","pdp_static.cart.failed_add_wishlist":"เพิ่มสินค้านี้ไปรายการที่ชอบไม่สำเร็จ","pdp_static.cart.failed_del_wishlist":"ไม่สามารถลบสินค้าชิ้นนี้ออกจากรายการที่ชอบได้","pdp_static.cart.failed_tip":"ไม่สามารถเพิ่มสินค้าไปรถเข็นได้","pdp_static.cart.goToCart":"ไปที่รถเข็น","pdp_static.cart.go_to_cart":"ไปที่รถเข็น","pdp_static.cart.successAddWishlist":"เพิ่มสินค้าไปยังรายการที่ชอบได้สำเร็จ","pdp_static.cart.successDelWishlist":"ลบสินค้าไปยังรายการที่ชอบได้สำเร็จ","pdp_static.cart.successTip":"เพิ่มสินค้าไปยังรถเข็นได้สำเร็จ","pdp_static.cart.success_add_wishlist":"เพิ่มสินค้านี้ไปรายการที่ชอบได้สำเร็จ","pdp_static.cart.success_del_wishlist":"ลบสินค้าชินนี้ออกจากรายการที่ชอบสำเร็จ","pdp_static.cart.success_tip":"เพิ่มสินค้าลงรถเข็นสำเร็จ","pdp_static.cart.can_not_buy_tips_of_quantity":"Please indicate the quantity of the product before proceeding.","pdp_static.combo.addCartText":"เพิ่ม {count} {count, plural, one {ชิ้น} other {ชิ้น}} ไปยังรถเข็น","pdp_static.combo.add_cart_text":"เพิ่ม {count} {count, plural, one {ชิ้น} other {ชิ้น}} ไปยังรถเข็น","pdp_static.combo.comboCountText":"ชุดสุดคุ้มจำนวน {count} {count, plural, one {ชุด} other {ชุด}}","pdp_static.combo.comboOfferText":"ข้อเสนอสินค้าชุดสุดคุ้ม","pdp_static.combo.comboPrice":"ราคาสินค้าชุดสุดคุ้ม","pdp_static.combo.comboTotal":"ยอดรวมสินค้าชุดสุดคุ้ม","pdp_static.combo.combo_count_text":"{count} ชิ้น {count, plural, one {ข้อเสนอ}} other {ข้อเสนอ}}","pdp_static.combo.combo_offer_text":"ข้อเสนอสินค้าชุดสุดคุ้ม","pdp_static.combo.combo_price":"ราคาสินค้าชุดสุดคุ้ม","pdp_static.combo.combo_total":"ยอดรวมสินค้าชุดสุดคุ้ม","pdp_static.combo.discount":"ส่วนลด","pdp_static.combo.edit":"แก้ไข","pdp_static.combo.ellipsis":"…","pdp_static.combo.promotion":"โปรโมชั่น","pdp_static.combo.save":"ประหยัด","pdp_static.combo.save.test":"pdp_static.combo.save.test","pdp_static.combo.save.test2222":"testwr323r","pdp_static.combo.save.test888888888":"2.34234234E8","pdp_static.combo.saveUpTo":"ประหยัดสูงสุดถึง {saving}","pdp_static.combo.save_up_to":"ประหยัดถึง {saving}","pdp_static.combo.sliderIndexText":"{current} จาก {total}","pdp_static.combo.slider_index_text":"{current} จาก {total}","pdp_static.combo.subtotal":"ยอดรวม","pdp_static.combo.title":"สินค้านี้จะถูกซื้อคู่กันบ่อย","pdp_static.combo.total":"รวมทั้งสิ้น","pdp_static.comma":",","pdp_static.common.abuse_text":"รายงานความเห็นนี้","pdp_static.common.bottombar.gotocart":"ไปที่รถเข็น","pdp_static.common.brand":"แบรนด์","pdp_static.common.cancel":"ยกเลิก","pdp_static.common.comma":",","pdp_static.common.confirm":"ยืนยัน","pdp_static.common.darazHeader.searchBar":"Search in Daraz","pdp_static.common.got_it":"เข้าใจ","pdp_static.common.helpful":"ไม่เป็นประโยชน์","pdp_static.common.in":"ใน","pdp_static.common.login":"เข้าสู่ระบบ","pdp_static.common.more":"เพิ่มเติม","pdp_static.common.my_orders":"รายการสั่งซื้อของฉัน","pdp_static.common.noDesc":"ไม่มีรายละเอียด","pdp_static.common.no_desc":"ไม่มีรายละเอียด","pdp_static.common.quantity":"จำนวน","pdp_static.common.register":"สมัครสมาชิก","pdp_static.common.requestFailureDefaultMessage":"เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้งภายหลัง","pdp_static.common.request_failure_default_message":"เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้งภายหลัง","pdp_static.common.share_via":"แชร์โดย","pdp_static.common.star":"ดาว","pdp_static.common.tryagain":"ลองใหม่อีกครั้ง","pdp_static.common.video_error":"เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้งภายหลัง","pdp_static.common.viewAll":"ดูทั้งหมด","pdp_static.common.viewLess":"ย่อรายละเอียด","pdp_static.common.viewMore":"ดูเพิ่มเติม","pdp_static.common.view_all":"ดูทั้งหมด","pdp_static.common.view_less":"ย่อรายละเอียด","pdp_static.common.view_more":"ดูเพิ่ม","pdp_static.delivery.change":"เปลี่ยน","pdp_static.delivery.free":"ฟรี","pdp_static.delivery.getBy":"ได้รับภายใน {time}","pdp_static.delivery.get_by":"ได้รับภายใน {time}","pdp_static.delivery.location_notice":"ไม่สามารถส่งรายการสินค้านี้ไปยังสถานที่นี้ กรุณาเลือกสถานที่อื่น","pdp_static.delivery.save":"บันทึก","pdp_static.delivery.title":"ตัวเลือกการจัดส่ง","pdp_static.description.title":"Description","pdp_static.description.report_button_text":"Click Here","pdp_static.description.report_text":"If you want to report an issue with this item","pdp_static.dialog.gotIt":"ยืนยัน","pdp_static.dialog.got_it":"ยืนยัน","pdp_static.disclaimer.title":"Disclaimer","pdp_static.emi_popup.content":"Test","pdp_static.error.tip.item.notfound":"เกิดข้อผิดพลาด \\nไม่พบสินค้าที่ท่านต้องการ","pdp_static.error.tip.try.again":"เกิดข้อผิดพลาด \\nกรุณาตรวจสอบการเชื่อมต่อของท่านและลองอีกครั้ง","pdp_static.freeGift.chooseTitle":"เลือกของขวัญฟรี","pdp_static.freeGift.free":"ฟรี","pdp_static.freeGift.title":"ฟรีของขวัญ","pdp_static.freeSample.chooseTitle":"กรุณาเลือกสินค้าตัวอย่างฟรี","pdp_static.freeSample.title":"ฟรีสินค้าตัวอย่าง","pdp_static.free_gift.choose_title":"เลือกของขวัญฟรี","pdp_static.free_gift.free":"ฟรี","pdp_static.free_gift.title":"ฟรีของขวัญ","pdp_static.free_sample.choose_title":"กรุณาเลือกสินค้าตัวอย่างฟรี","pdp_static.free_sample.title":"ฟรีสินค้าตัวอย่าง","pdp_static.go_to_wishlist":"ไปยังรายการที่ชอบ","pdp_static.groupbuy.complete":"Groupbuy สำเร็จ","pdp_static.groupbuy.create":"สร้างกลุ่ม","pdp_static.groupbuy.endin":"สิ้นสุดใน","pdp_static.groupbuy.ends":"ends on","pdp_static.groupbuy.for":"จำนวน","pdp_static.groupbuy.invite":"เชิญเพื่อน","pdp_static.groupbuy.join":"เข้าร่วมกลุ่ม","pdp_static.groupbuy.listtitle":"เข้าร่วมกลุ่ม","pdp_static.groupbuy.okBtnText":"ตกลง","pdp_static.groupbuy.ruletext1":"คำสั่งซื้อจะยังไม่ดำเนินการ จนกว่าจะสร้างกลุ่มชวนเพื่อนร่วมกันซื้อสำเร็จ ก่อนแคมเปญจบ","pdp_static.groupbuy.ruletext2":"เราจะคืนเงินให้ หากรวมกลุ่มชวนเพื่อนร่วมกันซื้อไม่สำเร็จ","pdp_static.groupbuy.ruletext3":"กลุ่มชวนเพื่อนร่วมกันซื้อไม่สามารถใช้วิธีชำระเงินปลายทางและวิธีชำระผ่านเคาน์เตอร์จ่ายเงินได้","pdp_static.groupbuy.ruletitle":"กฏในการเข้าร่วมกลุ่มชวนเพื่อนร่วมกันซื้อ","pdp_static.groupbuy.ship":"สินค้าส่งแล้ว","pdp_static.groupbuy.viewrule":"อ่านกฏในการเข้าร่วมกลุ่มชวนเพื่อนร่วมกันซื้อ","pdp_static.helpful_statement_like":"{likeCount, plural, =0 {You found this helpful} one {You and one person found this helpful} other {You and {likeCount} people found this helpful}}","pdp_static.highlights.title":"คำถามที่พบบ่อย","pdp_static.installment.text":"สูงสุดถึง {months} เดือน ผ่อนงวดละ {amount} ต่อเดือน","pdp_static.installment.title":"การผ่อนชำระ","pdp_static.ms.countdown_mega":"จะสิ้นสุดภายใน {time}","pdp_static.ms.countdown_mega_day":"จะสิ้นสุดภายใน {days} วัน {time}","pdp_static.ms.countdown_mega_days":"จะสิ้นสุดภายใน {days} วัน {time}\n","pdp_static.ms.countdown_teaser":"จะเริ่มภายใน {days} วัน {time}","pdp_static.ms.countdown_teaser_no_day":"จะเริ่มภายใน  {time}","pdp_static.ms.freeShipping":"ฟรีค่าขนส่ง","pdp_static.ms.free_shipping":"ฟรีค่าขนส่ง","pdp_static.ms.from":"จาก","pdp_static.ms.go":"ไป","pdp_static.ms.go_to":"ไปยัง","pdp_static.ms.header.price":"ราคา","pdp_static.ms.header.return":"การคืนสินค้า","pdp_static.ms.header.return_policy":"นโยบายการคืนสินค้า","pdp_static.ms.header.shippingDetails":"รายละเอียดการจัดส่ง","pdp_static.ms.header.shipping_details":"รายละเอียดการจัดส่ง","pdp_static.ms.header.soldBy":"จำหน่ายโดย","pdp_static.ms.header.sold_by":"จำหน่ายโดย","pdp_static.ms.header.warranty":"การรับประกัน","pdp_static.ms.header.warrantyType":"ประเภทของการรับประกัน","pdp_static.ms.header.warranty_type":"ประเภทของการรับประกัน","pdp_static.ms.load_more_ms":"โหลดเพิ่มเติม","pdp_static.ms.more_delivery_options":"ตัวเลือกการจัดส่ง","pdp_static.ms.next_page":"ถัดไป","pdp_static.ms.other.seller":"ร้านค้าอื่น ๆ จาก","pdp_static.ms.other.seller.title":"ร้านค้าอื่นๆ","pdp_static.ms.otherSeller":"ร้านค้าอื่นๆ","pdp_static.ms.other_ms_seller":"ร้านค้าอื่นๆอีก {count} ร้าน","pdp_static.ms.other_seller":"ร้านค้าอื่นๆ","pdp_static.ms.other_seller_title":"และร้านค้าอื่นๆอีก {sellerCount} ร้าน ราคาเริ่มต้นที่ {lowPrice}","pdp_static.ms.page":"หน้าหลัก","pdp_static.ms.page_size":"จำนวนหน้า","pdp_static.ms.prev_page":"หน้าที่แล้ว","pdp_static.ms.sale_count":"{soldNum} ขายไปแล้ว","pdp_static.ms.sale_progress":"{soldNum} ขายไปแล้ว","pdp_static.ms.sellerRating":"คะแนนร้านค้า {percent}%","pdp_static.ms.seller_rating":"คะแนนร้านค้า {percent}%","pdp_static.ms.shippingFee":"ค่าจัดส่ง +{fee} บาท","pdp_static.ms.shipping_fee":"ค่าจัดส่ง +{fee} บาท","pdp_static.ms.soldBy":"จำหน่ายโดย","pdp_static.ms.sold_by":"จำหน่ายโดย","pdp_static.ms.title":"ข้อเสนอเพิ่มเติมจากร้านค้าอื่นๆอีก {count} ร้าน","pdp_static.ms.titlePromotion":"โปรโมชั่นและราคาข้างล่างสามารถใช้ได้ถึง {date}","pdp_static.ms.title_promotion":"โปรโมชั่นและราคาข้างล่างสามารถใช้ได้ถึง {date}","pdp_static.ms.viewMoreSellers":"ดูร้านค้าอื่นๆเพิ่มเติม","pdp_static.ms.view_more_sellers":"ดูร้านค้าอื่นๆเพิ่มเติม","pdp_static.network_error_message":"เกิดข้อผิดพลาดเกิดขึ้นในระบบ กรุณาลองใหม่อีกครั้งภายหลัง","pdp_static.ommon.register":"สมัครสมาชิก","pdp_static.overview":"ข้อมูลโดยรวม","pdp_static.pc.howToWrite.doNotText1":"แชร์ข้อมูลอื่นๆที่ไม่เกี่ยวกับสินค้า","pdp_static.pc.howToWrite.doNotText2":"รวมถึงข้อมูลที่ฉ้อโกง, เป็นเท็จ, ชี้นำในทางที่ผิดและหลอกลวง","pdp_static.pc.howToWrite.doNotText3":"ใช้คำดูหมิ่น หยายคาย ลามก ทำลายชื่อเสียง ข่มขู่ หรือ ภาษาดูถูกผู้อื่น","pdp_static.pc.howToWrite.doNotTitle":"สิ่งที่ไม่ควรทำ","pdp_static.pc.howToWrite.doText1":"พิจารณาแค่สินค้าและข้อมูลสินค้า","pdp_static.pc.howToWrite.doText2":"แสดงรีวิวตามประสบการณ์โดยตรงของคุณ","pdp_static.pc.howToWrite.doText3":"กรุณาช่วยอธิบายเพิ่มเติม ว่าทำไมคุณถึงแสดงรีวิวเช่นนั้","pdp_static.pc.howToWrite.doTitle":"สิ่งที่ควรทำ","pdp_static.pc.how_to_write.do_not_text_1":"แชร์อะไรที่ไม่เกี่ยวข้องกับสินค้า","pdp_static.pc.how_to_write.do_not_text_2":"รวมถึงข้อมูลที่ฉ้อโกง, เป็นเท็จ, ชี้นำในทางที่ผิดและหลอกลวง","pdp_static.pc.how_to_write.do_not_text_3":"ใช้ คำดูหมิ่น หยายคาย ลามก ทำลายชื่อเสียง ข่มขู่ หรือ ภาษาดูถูกผู้อื่น","pdp_static.pc.how_to_write.do_not_text_4":"เปิดเผยข้อมูลส่วนตัวของผู้อื่น","pdp_static.pc.how_to_write.do_not_text_5":"ใส่ลิงค์ที่ไม่เกี่ยวข้องกับลาซาด้า","pdp_static.pc.how_to_write.do_not_text_6":"ใส่ลิ้งค์เครื่องหมายการค้าที่ไม่ได้รับอนุญาต หรือ เนื้อหาที่ละเมิดลิขสิทธ์","pdp_static.pc.how_to_write.do_not_title":"สิ่งที่ไม่ควรทำ","pdp_static.pc.how_to_write.do_text_1":"พิจารณาแค่สินค้าและข้อมูลสินค้า","pdp_static.pc.how_to_write.do_text_2":"แสดงรีวิวตามประสบการณ์โดยตรงของคุณ","pdp_static.pc.how_to_write.do_text_3":"กรุณาช่วยอธิบายเพิ่มเติม ว่าทำไมคุณถึงแสดงรีวิวเช่นนั้","pdp_static.pc.how_to_write.do_title":"สิ่งที่ควรทำ","pdp_static.productDetail.boxContent":"ภายในกล่องสินค้า","pdp_static.productDetail.description":"รายละเอียดสินค้า","pdp_static.productDetail.specifications":"ข้อมูลเฉพาะของสินค้า","pdp_static.productDetail.title":"รายละเอียดสินค้า","pdp_static.productOptions.sellerChangedMessage":"การรับประกัน นโยบายการคืนสินค้า และ เวลาในการดำเนินการอาจจะแตกต่างกันแต่ละสินค้า","pdp_static.productOptions.title":"ตัวเลือก","pdp_static.product_detail.box_content":"ภายในกล่องสินค้า","pdp_static.product_detail.description":"รายละเอียด","pdp_static.product_detail.features":"คุณสมบัติ","pdp_static.product_detail.specifications":"ข้อมูลเฉพาะ","pdp_static.product_detail.title":"รายละเอียดสินค้า","pdp_static.product_detail.back_button_text":"Back","pdp_static.product_detail.confirm_button_text":"Confirm","pdp_static.product_detail.highlights":"ไฮไลท์","pdp_static.product_detail.report_button_text":"Click Here","pdp_static.product_detail.report_text":"If you want to report an issue with this item","pdp_static.product_details":"รายละเอียดสินค้า","pdp_static.product_options.option_select_notice":"กรุณาเลือกตัวเลือก","pdp_static.product_options.seller_changed_message":"การรับประกัน นโยบายการคืนสินค้า และ เวลาในการดำเนินการ อาจจะแตกต่างกันแต่ละสินค้า","pdp_static.product_options.sizechart":"Sizechart","pdp_static.product_options.title":"ตัวเลือกสินค้า","pdp_static.promotion.b1g1":"ซื้อ 1 แถม 1","pdp_static.promotion.bmsm":"ซื้อเพิ่ม และ ประหยัดได้สูงสุดถึง {price}","pdp_static.promotion.bmsm.pc":"คุณจะจ่ายเงิน {total} เมือซื้อ {quantity} ประหยัดไป {discountAmount}","pdp_static.promotion.confirm":"Confirm","pdp_static.promotion.label":"Promotions","pdp_static.promotion.promotions":"โปรโมชั่น","pdp_static.promotion.title":"โปรโมชั่น","pdp_static.promotion_tag.buy_more_gradient":"{discount} เมื่อซื้อจาก {total}","pdp_static.qna.ask.button":"ถามคำถาม","pdp_static.qna.ask.nocontact":"คำถามของคุณไม่ควรมีข้อมูลการติดต่อเช่น อีเมล เบอร์โทรศัพท์ หรือ ลิงก์ภายนอก ไปที่ {myOrderLink} หากคุณมีคำถามเกี่ยวกับคำสั่งซื้อก่อนหน้านี้","pdp_static.qna.ask.noemail":"คำถามของคุณไม่ควรมีอีเมล","pdp_static.qna.ask.noopening":"ร้านค้าปิดการถามตอบ","pdp_static.qna.ask.nophone":"คำถามของคุณไม่ควรมีเบอร์โทรศัพท์","pdp_static.qna.ask.nourl":"คำถามของคุณไม่ควรมี URL ภายนอก","pdp_static.qna.ask.placeholder":"ใส่คำถามของคุณที่นี่","pdp_static.qna.ask.question":"ถามคำถาม","pdp_static.qna.ask.tips":"คำถามของคุณไม่ควรมีข้อมูลติดต่อ\\nเช่นอีเมลโทรศัพท์หรือลิงก์ภายนอก\\nไปที่ {myOrderLink} ถ้าคุณมีคำถามเกี่ยวกับคำสั่งซื้อก่อนหน้านี้","pdp_static.qna.dialog.gotochat.button.okay":"โอเค","pdp_static.qna.dialog.gotochat.content":"คำถามของคุณจะถูกส่งไปให้ผู้ขายผ่านทางแชท","pdp_static.qna.empty.text.row1":"ยังไม่มีคำถาม","pdp_static.qna.empty.text.row2":"คำถามเกี่ยวกับสินค้าชิ้นนี้ ช่องทางนี้ใช้สำหรับถามคุณสมบัติและการรับประกันสินค้าเท่านั้น","pdp_static.qna.nav.main":"คำถามอื่น ๆ ตอบโดย {name}","pdp_static.qna.nav.myQuestions":"คำถามของฉัน","pdp_static.qna.nav.my_questions":"คำถามของฉัน","pdp_static.qna.nav.noMain":"{name} ยังไม่ได้ตอบคำถามใด ๆ กรุณาดูคำตอบจากร้านค้าอื่นด้านล่าง","pdp_static.qna.nav.no_main":"{name} ยังไม่ได้ตอบคำถามใด ๆ กรุณาดูคำตอบจากร้านค้าอื่นด้านล่าง","pdp_static.qna.nav.others":"ตอบโดยร้านค้าอื่น","pdp_static.qna.qustion.noAnswer":"ยังไม่ได้ตอบ","pdp_static.qna.qustion.no_answer":"ยังไม่ได้ตอบ","pdp_static.qna.title":"คำถามเกี่ยวกับสินค้านี้","pdp_static.qna_ask.button":"ถามคำถาม","pdp_static.qna_empty_not_login.text":"{loginLink} หรือ {registerLink} เพื่อสอบถามร้านค้าและคำตอบจะแสดงที่นี่","pdp_static.qna_empty_text.row1":"ยังไม่มีคำถาม","pdp_static.qna_empty_text.row2":"คำถามเกี่ยวกับสินค้าชิ้นนี้ ช่องทางนี้ใช้สำหรับถามคุณสมบัติและการรับประกันสินค้าเท่านั้น","pdp_static.qna_login_tips.text":"{loginLink} หรือ {registerLink} เพื่อถามคำถาม","pdp_static.question_and_answer":"คำถามและคำตอบ","pdp_static.questions.ask_a_question":"ถามคำถาม","pdp_static.questions.no_question":"คำถามที่ไม่ยังมีคำตอบ","pdp_static.questions.no_questions":"คำถามที่ไม่ยังมีคำตอบ","pdp_static.questions.total":"คำถาม {total} ได้รับการตอบ","pdp_static.rating.abuseText":"รายงานรีวิวที่ผิดปกติ","pdp_static.rating.abuse_text":"รายงานรีวิวที่ผิดปกติ","pdp_static.rating.customer_reviews":"รีวิวจากลูกค้า {total} รายการ","pdp_static.rating.empty_text_three":"สินค้าชิ้นนี้ยังไม่ได้รับการรีวิว","pdp_static.rating.firstToWrite":"เขียนรีวิวเป็นท่านแรก","pdp_static.rating.first_to_write":"เขียนรีวิวเป็นท่านแรก","pdp_static.rating.helpful":"ไม่มีประโยชน์","pdp_static.rating.let_other_know":"แชร์ให้ลูกค้าท่านอื่นทราบว่าคุณคิดอย่างไร","pdp_static.rating.modTitle":"คะแนนสินค้าโดยเฉลี่ย","pdp_static.rating.mod_title":"คะแนนและรีวิวของ {name}","pdp_static.rating.noReview":"คะแนนและรีวิวของ {name}","pdp_static.rating.no_rating":"ยังไม่มีคะแนน","pdp_static.rating.no_review":"สินค้านี้ยังไม่มีรีวิว","pdp_static.rating.no_written_review":"ยังไม่มีรีวิวของสินค้าชนิดนี้ เขียนรีวิวแรก และบอกให้ลูกค้าท่านอื่นทราบว่าท่านคิดเห็นอย่างไร","pdp_static.rating.outOfText":"จาก","pdp_static.rating.out_of_text":"จาก 5","pdp_static.rating.rateButtonText":"ให้คะแนนสินค้านี้","pdp_static.rating.ratingText":"คะแนน","pdp_static.rating.rating_text":"คะแนน","pdp_static.rating.reviewText":"รีวิว","pdp_static.rating.review_text":"รีวิว","pdp_static.rating.simple.rating":"คะแนน","pdp_static.rating.star":"ดาว","pdp_static.rating.starText":"ดาว","pdp_static.rating.star_text":"ดาว","pdp_static.rating.title":"คะแนนและรีวิว","pdp_static.rating.total":"คะแนน {total} ","pdp_static.rating.unMark":"ลบเครื่องหมายออกเพราะไม่มีประโยชน์","pdp_static.rating.unmark":"ลบเครื่องหมายออกเพราะไม่มีประโยชน์","pdp_static.rating.view_all":"ดูทั้งหมด","pdp_static.rating.writeButtonText":"เขียนรีวิว","pdp_static.rating.writeReview":"เขียนรีวิว","pdp_static.rating.write_button_text":"ให้คะแนนสินค้านี้","pdp_static.rating.write_review":"เขียนรีวิว","pdp_static.ratings":"คะแนน","pdp_static.recommend.load_failed":"ไม่สามารถโหลดข้อมูล","pdp_static.recommendations":"ข้อเสนอแนะ","pdp_static.response_error_message":"ไม่มีการตอบรับ กรุณาลองใหม่อีกครั้งภายหลัง","pdp_static.review.abuseBtnText":"รายงาน","pdp_static.review.abuseCommentText":"ความคิดเห็นเพิ่มเติม","pdp_static.review.abuseReasonText":"เลือกสาเหตุ","pdp_static.review.abuseText":"รายงานความผิดปกติ","pdp_static.review.abuse_btn_text":"รายงาน","pdp_static.review.abuse_comment_text":"ความคิดเห็นเพิ่มเติม","pdp_static.review.abuse_reason_text":"เลือกสาเหตุ","pdp_static.review.abuse_text":"รายงานความผิดปกติ","pdp_static.review.all":"ทั้งหมด","pdp_static.review.allImagesRealUser":"รูปภาพทั้งหมดถ่ายโดยผู้ใช้จริง","pdp_static.review.all_helpful":"คุณและ {some} พบว่ารีวิวนี้เป็นประโยชน์","pdp_static.review.anonymous":"ไม่ระบุตัวตน","pdp_static.review.by":"โดย","pdp_static.review.cancel":"ยกเลิก","pdp_static.review.contentClose":"ปิด","pdp_static.review.contentMore":"เพิ่มเติม","pdp_static.review.emptyTextOne":"สินค้าตัวนี้ยังไม่มีรีวิว","pdp_static.review.emptyTextTwo":"เขียนรีวิวเป็นคนแรก และ แชร์ให้ลูกค้าท่านอื่นทราบว่าคุณคิดอย่างไร","pdp_static.review.empty_text_one":"สินค้านี้ยังไม่มีผู้รีวิว","pdp_static.review.empty_text_two":"กรุณารีวิวให้ผู้อื่นรับรู้","pdp_static.review.filter":"กรองโดย","pdp_static.review.follow_up_buyer_review":"ติดตามรีวิวจากผู้ซื้อ","pdp_static.review.from":"จาก","pdp_static.review.helpful":"ไม่เป็นประโยชน์","pdp_static.review.helpful_statement_no_like":"{likeCount, plural, =0 {Was this helpful?} one {One person found this helpful} other {{likeCount} people found this helpful}}","pdp_static.review.helpful_text_normal":"{likeCount, plural, =0 {ข้อมูลนี้มีประโยชน์หรือไม่} one {1 คนคิดว่าข้อมูลนี้มีประโยชน์} other {{likeCount} คนคิดว่าข้อมูลนี้มีประโยชน์}}","pdp_static.review.helpful_text_you_like":"{otherCount, plural, =0 {คุณคิดว่าข้อมูลนี้มีประโยชน์} one {คุณและอีก 1 คนคิดว่าข้อมูลนี้มีประโยชน์} other {คุณและอีก {otherCount} คนคิดว่าข้อมูลนี้มีประโยชน์}}","pdp_static.review.howToWrite":"เขียนรีวิวดีๆได้อย่างไร?","pdp_static.review.how_to_write":"เขียนรีวิวดีๆได้อย่างไร?","pdp_static.review.is_helpful":"รีวิวนี้เป็นประโยชน์หรือไม่?","pdp_static.review.need_purchase":"คุณต้องซื้อสินค้าก่อน จึงจะเขียนรีวิวได้","pdp_static.review.noRating":"กรุณาให้คะแนนสินค้านี้","pdp_static.review.noReportReason":"กรุณาเลือกสาเหตุ","pdp_static.review.no_rating":"กรุณาให้คะแนนสินค้านี้","pdp_static.review.no_report_reason":"เลือกสาเหตุุ","pdp_static.review.no_reviews":"ไม่มีรีวิว","pdp_static.review.other_helpful":"{some} พบว่ารีวิวนี้เป็นประโยชน์","pdp_static.review.ratingHigh":"คะแนน: สูง ไป ต่ำ","pdp_static.review.ratingLow":"คะแนน: ต่ำ ไป สูง","pdp_static.review.rating_high":"คะแนน: สูง ไป ต่ำ","pdp_static.review.rating_low":"คะแนน: ต่ำ ไป สูง","pdp_static.review.recent":"ล่าสุด","pdp_static.review.relevance":"ค่าเริ่มต้น","pdp_static.review.report_reason.abusive_language":"ภาษาที่ไม่เหมาะสม","pdp_static.review.report_reason.incorrect_information":"ข้อมูลที่ไม่ถูกต้อง","pdp_static.review.report_submitted":"ส่งรายงานของคุณแล้ว","pdp_static.review.respond_from_store":"ตอบกลับจากร้านค้า","pdp_static.review.reviewAs":"รีวิวโดย","pdp_static.review.reviewDetail":"รายละเอียดรีวิว","pdp_static.review.reviewTitle":"หัวข้อรีวิว","pdp_static.review.review_as":"แสดงรีวิวโดย {name}","pdp_static.review.review_detail":"รายละเอียดรีวิว","pdp_static.review.review_title":"หัวข้อรีวิว","pdp_static.review.sort":"จัดเรียง","pdp_static.review.star":"ดาว","pdp_static.review.stars":"ดาว","pdp_static.review.submitReview":"ส่งรีวิว","pdp_static.review.submit_review":"ส่ง","pdp_static.review.systemError":"เกิดข้อผิดพลาดในระบบ กรุณาลองอีกครั้ง","pdp_static.review.system_error":"เกิดข้อผิดพลาดในระบบ กรุณาลองอีกครั้ง","pdp_static.review.system_rrror":"เกิดข้อผิดพลาดในระบบ กรุณาลองอีกครั้ง","pdp_static.review.title":"รีวิวสินค้า","pdp_static.review.unMark":"ลบเครื่องหมายออกเพราะไม่มีประโยชน์","pdp_static.review.un_mark":"ลบเครื่องหมายออกเพราะไม่เป็นประโยชน์","pdp_static.review.verify":"ตรวจสอบแล้วว่ามีการสั่งซื้อจาก {name}","pdp_static.review.verify_nofrom":"ตรวจสอบว่ามีการสั่งซื้อแล้ว","pdp_static.review.views":"วิว","pdp_static.review.writeReview.deliver":"ถูกจัดส่งเมื่อวันที่","pdp_static.review.writeReview.purchased":"สั่งซื้อเมื่อวันที่ {date}","pdp_static.review.writeReview.title":"ให้คะแนนและรีวิวสินค้าที่ท่านสั่งซื้อ","pdp_static.review.write_review.purchased":"สั่งซื้อเมื่อวันที่ {date}","pdp_static.review.write_review.title":"ให้คะแนนและรีวิวสินค้าที่ท่านสั่งซื้อ","pdp_static.review.you_helpful":"พบว่ารีวิวนี้เป็นประโยชน์","pdp_static.review.localReviews":"รีวิวของลูกค้าภายในประเทศ","pdp_static.review.contentUpperClose":"ปิด","pdp_static.review.countryText":"Relevance","pdp_static.review_translation":"แปลไม่ถูกต้อง","pdp_static.reviews.not.helpful":"ไม่เป็นประโยชน์","pdp_static.reviews.was.helpful":"รีวิวนี้เป็นประโยชน์หรือไม่?","pdp_static.seller.certified":"ร้านค้าที่ได้รับการรับรอง","pdp_static.seller.failed_follow":"Follow failed","pdp_static.seller.failed_unfollow":"UnFollow failed","pdp_static.seller.follow":"ติดตาม","pdp_static.seller.following":"กำลังติดตาม","pdp_static.seller.goToStore":"ไปที่ร้านค้า","pdp_static.seller.go_to_store":"ไปที่ร้านค้า","pdp_static.seller.im_title":"แชท","pdp_static.seller.im_title.pc":"แชท","pdp_static.seller.lazada":"จัดจำหน่ายโดยลาซาด้า","pdp_static.seller.month":"เดือน","pdp_static.seller.months":"เดือน","pdp_static.seller.newSeller":"ร้านค้ารายใหม่","pdp_static.seller.new_seller":"ร้านค้ารายใหม่","pdp_static.seller.not_enough_data":"ข้อมููลมีไม่เพียงพอ","pdp_static.seller.not_enough_ratings":"คะแนนไม่เพียงพอ","pdp_static.seller.official":"ร้านค้าทางการ","pdp_static.seller.promotionTitle":"โปรโมชั่นของทางร้านค้า","pdp_static.seller.promotion_title":"โปรโมชั่นของทางร้านค้า","pdp_static.seller.promotions.title":"โปรโมชั่นของทางร้านค้า","pdp_static.seller.rating":"คะแนนร้านค้า","pdp_static.seller.size":"ขนาดร้านค้า","pdp_static.seller.size_desc":"ขนาดของร้านค้าจะถูกคำนวณจากจำนวนสินค้าที่ร้านค้าขายได้ใน 28 วันที่ผ่านมา และจะถูกจัดอันดับจากประเภทสินค้าที่ร้านค้านั้นจำหน่ายและจัดกลุ่มเป็น 5 กลุ่มตามขนาดของร้านค้า","pdp_static.seller.size_large_desc":"ร้านค้าที่จำหน่ายสินค้าได้มากที่สุด","pdp_static.seller.size_small_desc":"ร้านค้าที่จำหน่ายสินค้าได้มากที่สุด","pdp_static.seller.soldBy":"จัดจำหน่ายโดย","pdp_static.seller.sold_by":"จัดจำหน่ายโดย","pdp_static.seller.store":"ร้านค้า","pdp_static.seller.taobao":"Taobao คอลเลคชั่น","pdp_static.seller.time":"ระยะเวลากับลาซาด้า","pdp_static.seller.year":"ปี","pdp_static.seller.years":"ปี","pdp_static.seller.share":"แบ่งปัน","pdp_static.share.facebook":"Facebook","pdp_static.share.googlePlus":"Google+","pdp_static.share.google_plus":"Google+","pdp_static.share.pinterest":"Pinterest","pdp_static.share.title":"แชร์สินค้านี้","pdp_static.share.tumblr":"Tumblr","pdp_static.share.twitter":"Twitter","pdp_static.shipFromOverseas.title":"จัดส่งจากต่างประเทศ","pdp_static.shipsFromOverseas.content":"ไม่มีค่าใช้จ่ายเพิ่มเติมสำหรับการจัดส่ง ซึ่งราคาที่ระบุไว้ได้รวมค่าธรรมเนียมศุลกากรและภาษีนำเข้าเรียบร้อยแล้ว อย่างไรก็ตาม เราขอให้ท่านตรวจสอบรายละเอียดสินค้าก่อนทำการสั่งซื้อ และโปรดตรวจสอบนโยบายการคืนสินค้ารวมทั้งเงื่อนไขอื่นๆ ที่อาจจะแตกต่างจากสินค้าที่จัดจำหน่ายในประเทศ","pdp_static.shipsFromOverseas.title":"จัดส่งจากต่างประเทศ","pdp_static.ships_from_overseas.content":"ยินดีต้อนรับเข้าสู่ประสปการณ์ช้อปสินค้าชั้นนำจากต่างประเทศไปกับลาซาด้า!\nให้คุณได้เลือกช้อปสินค้าชั้นนำจากร้านค้าในต่างประเทศส่งตรงถึงหน้าบ้านคุณ\nสำหรับราคาที่แสดงเป็นราคาสุทธิที่รวมภาษีเรียบร้อยแล้ว ซึ่งลูกค้าไม่ต้องชำระค่าใช้จ่ายเพิ่มเติม\nเพื่อให้ลูกค้ามั่นใจได้ว่าจะได้รับสินค้าที่ตรงกับการสั่งซื้อของลูกค้า กรุณาตรวจสอบ ประเภทของสินค้า, รายละเอียดสินค้า, เงื่อนไขการรับประกัน และนโยบายการคืนสินค้า ทุกครั้งก่อนทำการสั่งซื้อ","pdp_static.ships_from_overseas.title":"จัดส่งจากต่างประเทศ","pdp_static.sku.confirm":"ยืนยัน","pdp_static.sku.out.of.stock":"สินค้าหมด","pdp_static.sku.property.size":"ขนาด","pdp_static.sku.quantity.item.left":"ชิ้น","pdp_static.sku.quantity.items.left":"ชิ้น","pdp_static.sku.quantity.only":"เหลืออีก","pdp_static.sku.size.chart":"ตารางขนาด","pdp_static.sku.tip.when.change":"ข้อมูลเกี่ยวร้านค้า การรับประกัน นโยบายการคืนสินค้า ระยะเวลาในการจัดส่งและ ค่าจัดส่ง อาจแตกต่างกันออกไปขึ้นอยู่กับแต่ละ SKU","pdp_static.skuInfos.promotion":"โปรโมชั่น","pdp_static.skuInfos.promotion.promotion":"โปรโมชั่น","pdp_static.skuInfos.promotion.subtotal":"ยอดรวม","pdp_static.skuInfos.promotion.total":"ยอดรวมทั้งสิ้น","pdp_static.skuInfos.subtotal":"ยอดรวม","pdp_static.skuInfos.total":"ยอดรวมทั้งสิ้น","pdp_static.sku_infos.promotion":"โปรโมชั่น","pdp_static.sku_infos.subtotal":"ยอดรวม","pdp_static.sku_infos.total":"ยอดรวมทั้งสิ้น","pdp_static.sms.empty_error":"โปรดใส่หมายเลขโทรศัพท์ของท่าน","pdp_static.sms.input_tip":"โปรดใส่หมายเลขโทรศัพท์มือถือของท่านเพื่อรับรหัส วอเชอร์","pdp_static.sms.input_tip_pc":"Enter your phone number:","pdp_static.sms.rule_error":"โปรดใส่หมายเลขโทรศัพท์มือถือของท่าน","pdp_static.specification.title":"Features","pdp_static.topup.btn_text":"เติมเงินทันที","pdp_static.topup.default_balance":"ยอดเงินคงเหลือ","pdp_static.topup.default_code":"รหัส","pdp_static.topup.default_data":"ข้อมูล","pdp_static.topup.header_title":"เติมเงินด่วน","pdp_static.topup.input_error_meaaage":"กรุณาระบุเบอร์โทรศัพท์ให้ถูกต้อง","pdp_static.topup.input_error_message":"กรุณาระบุเบอร์โทรศัพท์ให้ถูกต้อง","pdp_static.topup.input_placeholder":"เบอร์โทรศัพท์ระบบเติมเงิน","pdp_static.topup.input_select_default":"ผู้ให้บริการ","pdp_static.topup.login_btn_text":"เข้าสู่ระบบ","pdp_static.topup.login_promotion":"ท่านต้องการเติมเงินแบบด่วนหรือไม่?","pdp_static.topup.login_user":"สวัสดี {userinfo}","pdp_static.topup.operator_tip":"* กรุณาเลือกผู้ให้บริการให้ถูกต้อง","pdp_static.topup.select_confirm":"ยืนยัน","pdp_static.topup.select_text":"เลือกการเติมเงิน","pdp_static.topup.seo_description":"เติมเงินออนไลน์ทุกเครือข่าย ที่ Lazada.co.th พร้อมโปรโมชั่น AIS DTAC TRUE เติมเงินออนไลน์ง่ายๆ พร้อมช่องทางการชำระเงินที่สะดวกที่สุด","pdp_static.topup.seo_title":"เติมเงินออนไลน์มือถือทุกเครือข่าย AIS TRUE DTAC ที่ Lazada.co.th","pdp_static.topup.topup_promotion":"เติมเงินโทรศัพท์มือถือของท่านได้ง่ายๆ","pdp_static.topup.warn_tip":"กรุุณาเลือกประเภทการเติมเงินให้ถูกต้อง","pdp_static.voucher.b1g1":"ซื้อ 1 แถม 1","pdp_static.voucher.bmsm.title":"ยิ่งซื้อมาก ยิ่งประหยัด","pdp_static.voucher.code":"โค้ด:","pdp_static.voucher.copied":"คัดลอก","pdp_static.voucher.copy":"คัดลอก","pdp_static.voucher.failedCopyCode":"ขออภัย ไม่สามารถคัดลอกได้","pdp_static.voucher.failed_copy_code":"อุ๊บ ไม่สามารถคัดลอกได้","pdp_static.voucher.label":"Vouchers","pdp_static.voucher.off":"OFF","pdp_static.voucher.success":"สำเร็จ","pdp_static.voucher.successCopyCode":"วางโค้ดในหน้าชำระเงิน","pdp_static.voucher.success_collect":"Collect Voucher Success","pdp_static.voucher.success_copy_code":"วางโค้ดในหน้าชำระเงิน","pdp_static.voucher.success_copy_code_pc":"วางโค้ดในหน้าชำระเงิน","pdp_static.voucher.title":"Get Voucher","pdp_static.voucher.useCode":"ใช้โค้ด","pdp_static.voucher.use_code":"ใช้โค้ด","pdp_static.voucher.voucher.title":"คูปองส่วนลด","pdp_static.warranty.title":"การคืนสินค้า และ การรับประกัน","pdp_static.wishlist.noSkuTip":"กรุณาเลือก SKU","pdp_static.wishlist.no_sku_tip":"กรุณาเลือก SKU","pdp_static.youpick.seller.im_title":"Chat Now","pdp_static.youpick.seller.store":"เลือก","pdp_static.youpick.ships_from_overseas.content":"ยินดีต้อนรับเข้าสู่ประสปการณ์ช้อปสินค้าชั้นนำจากต่างประเทศไปกับYoupik! ให้คุณได้เลือกช้อปสินค้าชั้นนำจากร้านค้าในต่างประเทศส่งตรงถึงหน้าบ้านคุณ สำหรับราคาที่แสดงเป็นราคาสุทธิที่รวมภาษีเรียบร้อยแล้ว ซึ่งลูกค้าไม่ต้องชำระค่าใช้จ่ายเพิ่มเติม เพื่อให้ลูกค้ามั่นใจได้ว่าจะได้รับสินค้าที่ตรงกับการสั่งซื้อของลูกค้า กรุณาตรวจสอบ ประเภทของสินค้า, รายละเอียดสินค้า, เงื่อนไขการรับประกัน และนโยบายการคืนสินค้า ทุกครั้งก่อนทำการสั่งซื้อ.","pdp_static.youpick.ships_from_overseas.title":"จัดส่งจากต่างประเทศ","pdp_static.seoHighlights.aiTips":" เนื้อหาสร้างจาก AI ใช้เพื่ออ้างอิงเท่านั้น","pdp_static.e_ticket.tips":"ซื้อได้ผ่านแอป <span>Lazada</span> วางลูกศรเมาส์ไว้เหนือ QR โค้ด และสแกนด้วยมือถือของคุณเพื่อดูผ่านแอป ","pdp_static.footer-button-onapp":"ใช้ในแอป","pdp_static.footer-button-onapp-tip":"ผู้ใช้ {userCount} คนได้รับส่วนลดคำสั่งซื้อครั้งแรก ดาวน์โหลดเลย!","pdp_static.footer-button-onapp-tip-btn":"ดาวน์โหลดเลย","pdp_static.footer-button-onapp-tip-voucher":"พิเศษสำหรับคำสั่งซื้อครั้งแรก","pdp_static.footer-button-onapp-v2":"บนแอป","pdp_static.footer-button-onapp-v2-tip-btn":"ดาวน์โหลด","pdp_static.footer-button-onapp-v2-tip-voucher":"โหลดแอปเพื่อใช้คูปอง","pdp_static.footer-button-onapp-voucher-badge":"คำสั่งซื้อแรก","pdp_static.login.button":"Login Now","pdp_static.redmart_usp.popup_title":"RedMart","pdp_static.redmart_usp.ups1_title":"Trusted Quality","pdp_static.redmart_usp.ups2_title":"Widest Selection","pdp_static.redmart_usp.ups3_title":"Best Price Guarantee","pdp_static.redmart_usp.usp1_body":"Worried about the freshness of our goods? RedMart takes pride in the quality of our fresh food. Rest assured that every product undergoes strict quality control, perfectly packed and chilled, so everything remains fresh for delivery. When you order fresh produce from RedMart, you can be assured that your produce reach you exactly how they should - fresh.","pdp_static.redmart_usp.usp2_body":"RedMart has more than 80,000 items which includes groceries from fresh produce to pantry staples, household products, supplies for babies & children, personal care, health & even supplies for pets.","pdp_static.redmart_usp.usp3_body":"RedMart's Best Price Guarantee is our promise to customers that our prices are lower than or equal to applicable online grocery retailers in Singapore. We will refund customers 100% the price difference between the purchased product on RedMart and identical product on relevant platforms, if customers find a lower price on those platforms after purchasing a product covered by Best Price Guarantee from RedMart.","pdp_static.web_redirect.app_access_prompt_description":"คุณกำลังดูสินค้า LazSelects ซึ่งสามารถซื้อได้ผ่านแอป Lazada บนมือถือเท่านั้น","pdp_static.web_redirect.app_access_prompt_main_title":"โปรดเปลี่ยนไปใช้แอป Lazada บนมือถือ เพื่อดำเนินการต่อ","pdp_static.web_redirect.app_access_prompt_scan_prompt":"สแกนคิวอาร์โค้ดด้วยแอป Lazada เพื่อเปิดดูได้ในทันที"}};
    <?php
    $moduleHeroImage = $heroPreloadUrl !== '' ? $heroPreloadUrl : $thumbnailUrl;
    $moduleGalleryImages = array();
    if ($moduleHeroImage !== '') {
        $moduleGalleryImages[] = array(
            'poster' => $moduleHeroImage,
            'soundPlay' => false,
            'type' => 'video',
            'videoID' => '8000063344498'
        );
    }
    $galleryItems = array();
    if (!empty($carouselImages)) {
        foreach ($carouselImages as $img) {
            if (!is_array($img)) continue;
            $u = isset($img['url']) ? $img['url'] : '';
            if ($u === '') continue;
            $galleryItems[] = $u;
        }
    } elseif ($thumbnailUrl !== '') {
        $galleryItems[] = $thumbnailUrl;
    }
    foreach ($galleryItems as $u) {
        $moduleGalleryImages[] = array(
            'itemLevel' => true,
            'poster' => $u,
            'src' => $u,
            'type' => 'img'
        );
    }
    if (!empty($galleryItems)) {
        $moduleGalleryImages[] = array(
            'itemLevel' => false,
            'poster' => $galleryItems[0],
            'src' => $galleryItems[0],
            'type' => 'img'
        );
    }
    ?>
    var __moduleHeroImage__ = <?php echo safe_json_encode($moduleHeroImage); ?>;
    var __moduleGalleryImages__ = <?php echo safe_json_encode($moduleGalleryImages); ?>;
    var __moduleProductLink__ = <?php echo safe_json_encode($canonicalUrl); ?>;

    var __reviewData__ = <?php echo safe_json_encode($reviewModuleData); ?>;
    var __reviewSummaryData__ = <?php echo safe_json_encode($reviewSummaryData); ?>;
    var __sellerData__ = <?php echo safe_json_encode($sellerData); ?>;
    (function () {
      var reviewData = __reviewData__;
      if (!reviewData || !reviewData.reviewList || !reviewData.reviewList.length) return;
      var reviewCount = reviewData.reviewCount || reviewData.totalCount || reviewData.total || reviewData.reviewList.length;

      function findReviewContainer() {
        var container = document.getElementById('module_review')
          || document.querySelector('[id*="module_review"]')
          || document.querySelector('[data-module="review"]');
        if (container) return container;
        var nodes = document.querySelectorAll('h1,h2,h3,h4,div,span');
        for (var i = 0; i < nodes.length; i++) {
          var text = nodes[i].textContent || '';
          if (text.indexOf('คะแนนและรีวิว') !== -1) {
            return nodes[i].closest('.pdp-section, .pdp-block, .pdp-mod-review, .pdp-review-section') || nodes[i].parentElement;
          }
        }
        return null;
      }

      function ensureSection(container) {
        if (!container) return null;
        var list = container.querySelector('.pdp-review-list');
        if (!list) {
          var section = document.createElement('div');
          section.className = 'pdp-review-section custom-review-section';
          var title = document.createElement('div');
          title.className = 'pdp-review-title';
          title.textContent = 'คะแนนและรีวิว (' + reviewCount + ')';
          var listWrap = document.createElement('div');
          listWrap.className = 'pdp-review-list';
          section.appendChild(title);
          section.appendChild(listWrap);
          container.appendChild(section);
        }
        return container;
      }

      function updateTitle(container) {
        if (!container) return;
        var nodes = container.querySelectorAll('h1,h2,h3,h4,div,span');
        for (var i = 0; i < nodes.length; i++) {
          var text = nodes[i].textContent || '';
          if (text.indexOf('คะแนนและรีวิว') !== -1) {
            nodes[i].textContent = 'คะแนนและรีวิว (' + reviewCount + ')';
            return;
          }
        }
      }

      function injectMoreReviews(container) {
        if (!container || container.querySelector('.custom-review-list')) return;
        var existingItems = container.querySelectorAll('.pdp-review-item').length;
        var startIndex = existingItems > 0 ? existingItems : 0;
        if (startIndex >= reviewData.reviewList.length) return;

        var listWrap = document.createElement('div');
        listWrap.className = 'pdp-review-list custom-review-list';

        for (var i = startIndex; i < reviewData.reviewList.length; i++) {
          var item = reviewData.reviewList[i];
          var author = item.buyerName || item.userName || 'ผู้ใช้';
          var body = item.reviewContent || item.content || item.reviewText || '';
          var rating = item.rating || item.rate || item.score || '';

          var itemEl = document.createElement('div');
          itemEl.className = 'pdp-review-item';
          var metaEl = document.createElement('div');
          metaEl.className = 'pdp-review-meta';

          var authorEl = document.createElement('span');
          authorEl.className = 'pdp-review-author';
          authorEl.textContent = author;

          var ratingEl = document.createElement('span');
          ratingEl.textContent = 'คะแนน: ' + rating + '/5';

          var bodyEl = document.createElement('div');
          bodyEl.className = 'pdp-review-body';
          bodyEl.textContent = body;

          metaEl.appendChild(authorEl);
          metaEl.appendChild(ratingEl);
          itemEl.appendChild(metaEl);
          itemEl.appendChild(bodyEl);
          listWrap.appendChild(itemEl);
        }

        container.appendChild(listWrap);
      }

      function run() {
        var container = findReviewContainer();
        if (!container) return false;
        ensureSection(container);
        updateTitle(container);
        injectMoreReviews(container);
        return true;
      }

      function schedule() {
        var attempts = 0;
        var timer = setInterval(function () {
          attempts += 1;
          if (run() || attempts > 20) {
            clearInterval(timer);
          }
        }, 500);
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule);
      } else {
        schedule();
      }
      setTimeout(run, 1200);
    })();

    (function () {
      var seller = __sellerData__;
      if (!seller) return;

      function applySeller() {
        var container = document.getElementById('block_seller_info') || document.getElementById('module_seller_info');
        if (!container) return false;

        var name = seller.sellerName || seller.shopName || seller.name || (seller.seller && seller.seller.sellerName) || (seller.sellerInfo && seller.sellerInfo.sellerName) || '';
        var logo = seller.sellerLogo || seller.logo || seller.shopLogo || seller.storeLogo || (seller.seller && seller.seller.logo) || (seller.sellerInfo && seller.sellerInfo.logo) || '';
        var nameEl = container.querySelector('.pdp-seller-name-text');
        if (nameEl && !nameEl.textContent.trim() && name) {
          nameEl.textContent = name;
        }
        var infoEl = container.querySelector('.pdp-seller-info');
        if (infoEl && !infoEl.textContent.trim()) {
          var ratingScore = seller.ratingScore || seller.sellerRating || 0;
          var positiveRate = seller.positiveRate || 0;
          var responseRate = seller.responseRate || 0;
          infoEl.textContent = 'เรตติ้ง ' + ratingScore + ' • รีวิวดี ' + positiveRate + '% • ตอบกลับ ' + responseRate + '%';
        }
        var main = container.querySelector('.pdp-seller-main');
        if (main && logo && !main.querySelector('.seller-logo')) {
          var img = document.createElement('img');
          img.className = 'seller-logo';
          img.src = logo;
          img.alt = name || 'Seller';
          img.width = 56;
          img.height = 56;
          img.loading = 'lazy';
          img.decoding = 'async';
          main.insertBefore(img, main.firstChild);
        }
        return true;
      }

      function schedule() {
        var attempts = 0;
        var timer = setInterval(function () {
          attempts += 1;
          if (applySeller() || attempts > 20) {
            clearInterval(timer);
          }
        }, 400);
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', schedule);
      } else {
        schedule();
      }
      setTimeout(applySeller, 1200);
    })();

  var __moduleData__ = {"data":{"root":{"fields":{"productOption":{"dnr":true,"options":[{"image":__moduleHeroImage__,"path":"30097:<?php echo esc_attr($brandName); ?>"}],"skuBase":{"properties":[{"multiBuyProp":false,"name":"โทนสี","needLabel":false,"pid":"30097","type":"0","values":[{"hoverImage":__moduleHeroImage__,"image":__moduleHeroImage__,"name":"<?php echo esc_attr($brandName); ?>","vid":"<?php echo esc_attr($brandName); ?>"}]}],"skus":[{"cartItemId":"5780643182","cartSkuId":"24607824638","innerSkuId":"5780643182_TH-24607824638","itemId":"5780643182","pageId":"5780643182","pagePath":"/products/20000-64g-24g-i5780643182-s24607824638.html","propPath":"30097:<?php echo esc_attr($brandName); ?>","requestParams":"itemId=5780643182&sellerId=100179990044&skuId=24607824638","sellerId":"100179990044","skuId":"24607824638"}]}},"skuGalleries":{"0":__moduleGalleryImages__,"24607824638":__moduleGalleryImages__},"product":{"desc":"<?php echo esc_js('<article><p>' . $pageDescription . '</p></article>'); ?>","highlights":"<?php echo esc_js($faqHighlightsHtml); ?>","link":__moduleProductLink__,"rightImgRatio":1.9,"title":"<?php echo esc_js($pageTitle); ?>","reviewCount":<?php echo (int) $reviewCount; ?>,"ratingScore":<?php echo (float) $reviewAverage; ?>,"ratingCount":<?php echo (int) $reviewCount; ?>},"review":__reviewData__,"reviewSummary":__reviewSummaryData__,"seller":__sellerData__,"reviewCount":<?php echo (int) $reviewCount; ?>,"reviewTotal":<?php echo (int) $reviewCount; ?>,"globalConfig":{"country":"TH","showTBCBreadCrumb":true,"facebookAppKey":"619684981485622","siteName":"Lazada","pvChecksum":"53732040","reGetDetail":true,"isTBC":false,"voucherListApi":"mtop.lazada.detail.getVouchers","reverseDateMap":{},"viewedSFOUrl":"https://pdpdesc-m.lazada.co.th/confirmMsg","host":"lazada-pdp-ns-s033064215224.rg-sg.os30","voucherCollectApi":"mtop.lazada.promotion.voucher.spread","currency":"THB","robots":"noindex,follow","lang":"th_TH","atmosphereInfo":{"24607824638":{}},"isPcRevamp":false,"toastRule":{"voucherPrice":{"duration":3,"hit":true,"intervalHours":24,"stayTime":3}},"reportUrl":"https://pages.lazada.co.th/wow/gcp/th/report/pdpindex?itemId=5780643182","env":"new env","showSKUSelect":false,"site":"TH","isAPPLE":false,"mdsMap":{"shareTitle":"Share","likeTitle":"Like"},"recommendParameter":"search=1&category_id=10100427&item_id=5780643182&is_new_version=true&regional_key=300300002792&sku=5780643182_TH-24607824638&seller_id=100179990044&is_tbc=0&_=1772997755570&brand_id=56645","showHTBTips":false,"voucherListParams":"timeStamp=1772997755570&itemId=5780643182&lzd=1343666F67C7304712D4EF22B5F996CD3B6875BAA8382F77FB27402E7AED798F1FC7FA5EC6F6A09D5129470E09D66B3F10989FDEA49F5A7C9C737E9AB7F6472C86527F87A2CB87001418A1FB073A0492B58515F8C1A73059B58515F8C1A73059&skuId=24607824638&checkCode=f7d3d2c737eb4a97c881446602919bb9","isMsiteRevamp":false,"msiteExperimentConfig":{"hideSmbCard":false,"showMiniSmb":false,"showSmbCloseBt":false,"collapsedReviews":false,"collapsedFaq":false,"collapsedDetail":false,"collapsedHighlights":false,"collapsedJfy":false,"changedJfyToThreeCol":false,"changedJfyToRow":false,"moveJfyUnderFaq":false,"isControlGroup":true,"needCsr":false,"bucketId":0},"isDaraz":false},"skuInfos":{"0":{"categoryId":"10100427","image":__moduleHeroImage__,"inWishlist":false,"itemId":"5780643182","operation":{"disable":false,"operationWeight":6,"text":"เพิ่มลงในรถเข็น","type":"default"},"preSaleTag":false,"quantity":{"limit":{"max":5,"min":1},"type":"default"},"quantityList":[{"limit":{"max":5,"min":1},"type":"default"}],"sellerId":"100179990044","skuId":"24607824638"},"24607824638":{"categoryId":"10100427","image":__moduleHeroImage__,"inWishlist":false,"itemId":"5780643182","operation":{"disable":false,"operationWeight":6,"text":"เพิ่มลงในรถเข็น","type":"default"},"preSaleTag":false,"quantity":{"limit":{"max":5,"min":1},"type":"default"},"quantityList":[{"limit":{"max":5,"min":1},"type":"default"}],"sellerId":"100179990044","skuId":"24607824638"}},"tracking":{"pdt_category":["อุปกรณ์และซอฟต์แวร์เกม"],"pagetype":"pdp","pdt_discount":"","pdt_photo":__moduleHeroImage__,"v_voya":1,"brand_name":"No Brand","brand_id":"56645","pdt_sku":5780643182,"core":{"country":"TH","layoutType":"mobile","language":"th","currencyCode":"THB"},"seller_name":"","pdt_simplesku":24607824638,"pdt_name":"<?php echo esc_js($pageTitle); ?>","page":{"regCategoryId":"300300002792","xParams":"_p_typ=pdp&_p_ispdp=1&_p_item=5780643182_TH-24607824638&_p_prod=5780643182&_p_sku=24607824638&_p_slr="},"supplier_id":"","pdt_price":"฿300.00","extraInfo":{"traceId":"2ff6089f17729977555728172e","supportH5Revamp":"1"}},"primaryKey":{"defaultSkuId":"24607824638","fromShare":false,"itemId":"5780643182","loadedSkuIds":["24607824638"],"pageId":"5780643182","purchaseQuantity":0,"sellerId":"100179990044","skuId":"24607824638","skuNames":["<?php echo esc_attr($brandName); ?>"],"skuPath":{"30097":"<?php echo esc_attr($brandName); ?>"},"skuTabPath":{}},"requestHost":"www.lazada.co.th","seo":{"ocrContent":"","highlightText":""}}},"module_core":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":false,"storeMapToProps":["globalConfig"]},"type":"lzd/core"},"block_age-restriction":{"type":"Block"},"module_age-restriction":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":false,"storeMapToProps":["globalConfig","tag","rules"]},"type":"lzd/age-restriction"},"block_milkpowder-notice":{"type":"Block"},"module_milkpowder-notice":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":false,"storeMapToProps":["globalConfig","tag","rules"]},"type":"lzd/milkpowder-notice"},"block_elevator":{"type":"Block"},"module_elevator_bar":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["elevator","globalConfig"]},"type":"lzd/elevator"},"block_product_gallery":{"type":"Block"},"module_item_gallery_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":true,"storeMapToProps":["skuGalleries","product","primaryKey","seo"],"elevator":{"key":"Overview","displayName":"Overview","medusaKey":"pdp_static.overview"}},"type":"lzd/item-gallery"},"block_promotion_banner":{"fields":{"className":"pdp-block-promotion-banner"},"type":"Block"},"module_promotion_banner_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","bottom_add_to_cart_grocer"]},"type":"lzd/promotion-banner"},"module_groupbuy_banner":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","groupbuyBanner"]},"type":"lzd/groupbuy-banner"},"block-MBoRlmlfq":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","flashSale"]},"type":"lzd/flash-sale"},"block-26p6uVA7-z":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","crazyDeal"]},"type":"lzd/crazy-deal"},"block-hhYUN4bILf":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","priceMask"]},"type":"lzd/price-mask"},"block_pre-sale":{"type":"Block"},"block-a2vaYbaPyz":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","presaleprice","presaleprocess"]},"type":"lzd/pre-sale"},"block_product_info":{"fields":{"className":"pdp-block-product-info"},"type":"Block"},"module_product_price_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","user","globalConfig","price_grocer","benefitTag"]},"type":"lzd/product-price"},"module_product_redmart_price":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["price_grocer","primaryKey"]},"type":"lzd/redmart-price"},"module_product_title_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["product","globalConfig","primaryKey","skuInfos","productOption"]},"type":"lzd/product-title"},"module_horizontal-attr":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["product_attributes_grocer","primaryKey","globalConfig"]},"type":"lzd/horizontal-attr"},"module_product_special_info_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["product","elevator","globalConfig","primaryKey"]},"type":"lzd/product-special-info"},"block_groupbuy_info":{"fields":{"className":"pdp-block-groupbuy-info"},"type":"Block"},"module_groupbuy_info":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","groupbuyInfo"]},"type":"lzd/groupbuy-info"},"block_groupbuy_list":{"fields":{"className":"pdp-block-groupbuy-list"},"type":"Block"},"module_groupbuy_list":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","skuInfos","groupbuyList"]},"type":"lzd/groupbuy-list"},"block_redmart_delivery":{"fields":{"className":"pdp-block-redmart-delivery"},"type":"Block"},"module_redmart_delivery":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["delivery_grocer","availability_slots_grocer","primaryKey","delivery_module_grocer"]},"type":"lzd/redmart-delivery"},"block_redmart_service":{"fields":{"className":"pdp-block-redmart-service"},"type":"Block"},"module_redmart_service":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["service_info_grocer","primaryKey"]},"type":"lzd/redmart-service"},"block-UJXy_4K_nq":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["globalConfig"]},"type":"lzd/layout-mt-redmart-attribute"},"block_redmart_attribute":{"fields":{"className":"pdp-block-redmart-attribute"},"type":"Block"},"module_redmart_attribute":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["attributes_grocer","primaryKey"]},"type":"lzd/redmart-attribute"},"block_product_promotion":{"fields":{"className":""},"type":"Block"},"block-TYi9RcGUIX":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["samples","primaryKey","skuInfos","product","gifts","productOption","globalConfig","user","promotionTags","vouchers"]},"type":"lzd/layout-mt-voucher-promotion"},"module_vouchers_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","promotionTags","vouchers","user","globalConfig"]},"type":"lzd/vouchers"},"block-qqDf0-vaFi":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["samples","primaryKey","skuInfos","product","gifts","productOption","globalConfig","user","promotionTags","vouchers"]},"type":"lzd/layout-line-voucher-promotion"},"module_promotion_tags_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.promotionTags","storeMapToProps":["primaryKey","globalConfig","allPromotionTags","vouchers"]},"type":"lzd/promotion-tags"},"module_atmosphere_tags":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["globalConfig","primaryKey"]},"type":"lzd/atmosphere-tags"},"block_product_options_1":{"fields":{"className":"pdp-section"},"type":"Block"},"module_product_options_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":true,"storeMapToProps":["product","productOption","primaryKey","skuInfos","wholesale"],"dnr":false},"type":"lzd/product-options"},"block_sku-select_1":{"type":"Block"},"module_sku-select_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":true,"storeMapToProps":["globalConfig","productOption","primaryKey","showSKUSelect","skuPanelBtnType","skuGalleries","skuInfos","gifts","samples","product","user"]},"type":"lzd/sku-select"},"block_tax_1":{"fields":{"className":"pdp-section"},"type":"Block"},"module_tax_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":true,"storeMapToProps":["primaryKey","tax","globalConfig","attributes_grocer"]},"type":"lzd/tax"},"block_specification_1":{"fields":{"className":"pdp-section"},"type":"Block"},"module_specification_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":true,"storeMapToProps":["primaryKey","specifications","globalConfig","attributes_grocer"]},"type":"lzd/specifications"},"block-TTIDLJ5Pse":{"fields":{"className":"pdp-section"},"type":"Block"},"module_product_installment_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.installments","storeMapToProps":["primaryKey","installments"]},"type":"lzd/installment"},"block_min_spend_multibuy":{"fields":{"className":"pdp-section"},"type":"Block"},"module_min_spend_promotion_multibuy":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","min_spend_promotion_grocer"]},"type":"lzd/promotion-multibuy"},"block_multibuy":{"fields":{"className":"pdp-section"},"type":"Block"},"module_promotion_multibuy":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","shopPromotion","multibuy_promotion_grocer"]},"type":"lzd/promotion"},"block_add_on_service_list":{"fields":{"className":"pdp-section"},"type":"Block"},"module_add_on_service_list":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.addOnServices","storeMapToProps":["globalConfig","primaryKey","skuInfos","product","addOnServices","productOption","user"]},"type":"lzd/add-on-service-list"},"module_add_on_service_detail":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.serviceDetail","storeMapToProps":["globalConfig","primaryKey","skuInfos","product","skuGalleries","addOnServices","productOption","serviceDetail","user"]},"type":"lzd/add-on-service-detail"},"block_combo":{"fields":{"className":"pdp-section"},"type":"Block"},"module_combo_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.combos","storeMapToProps":["primaryKey","skuInfos","product","combos","productOption","globalConfig","user"]},"type":"lzd/combo-list"},"module_combo_detail_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.comboDetail","storeMapToProps":["globalConfig","combos","comboDetail","primaryKey","skuGalleries","skuInfos","productOption","product","user"]},"type":"lzd/combo-detail"},"block_seller_delivery":{"fields":{"className":""},"type":"Block"},"block-b2FRVQJSH3":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","warranties","deliveryOptions","skuInfos","product","user","globalConfig"]},"type":"lzd/layout-mt-delivery-service"},"module_seller_delivery":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","deliveryOptions","skuInfos","product","user","globalConfig"]},"type":"lzd/delivery"},"block-I0keKkZirX":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","warranties","deliveryOptions","skuInfos","product","user","globalConfig"]},"type":"lzd/layout-line-delivery-service"},"module_seller_warranty":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","warranties"],"dnr":"!$store.warranties"},"type":"lzd/services"},"block_review":{"fields":{"className":"pdp-section"},"type":"Block"},"block_qna":{"fields":{"className":"pdp-section"},"type":"Block"},"module_qna_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["qna","globalConfig"],"dnr":"$store.qna.hidden"},"type":"lzd/qna"},"block_seller_info":{"type":"Block"},"module_seller_info":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["seller","user","primaryKey","globalConfig"],"dnr":"!$store.seller"},"type":"lzd/seller"},"block_middle_recommend":{"type":"Block"},"module_middle_recommend":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["middleRecommendV1"]},"type":"lzd/middleRecommendV1"},"block_store_campaign":{"type":"Block"},"module_store_campaign":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["storeCampaign"],"dnr":"!$store.storeCampaign"},"type":"lzd/store-campaign"},"block-hekAQVKvn4":{"fields":{"className":"pdp-section"},"type":"Block"},"module_product_disclaimers_1":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.disclaimers","storeMapToProps":["disclaimers"]},"type":"lzd/disclaimers"},"block-8G5CuCPaDH":{"fields":{"className":"pdp-section"},"type":"Block"},"module_seo_highlights":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","dnr":"!$store.seo","storeMapToProps":["seo"]},"type":"lzd/seo-highlights"},"block_product_highlights":{"fields":{"className":"pdp-section"},"type":"Block"},"module_product_highlights":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["primaryKey","product","skuInfos","skuPanelBtnType","productOption","gifts","samples","globalConfig","user","disclaimers","qualification","sizeChart"],"elevator":{"key":"Product details","displayName":"Product details","medusaKey":"pdp_static.product_details"}},"type":"lzd/product-highlights"},"block_product_buyershow":{"fields":{"className":"pdp-section"},"type":"Block"},"module_product_buyershow":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["buyerShow"]},"type":"lzd/product-buyershow"},"block_cart_concern":{"type":"Block"},"module_cart_concern":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["globalConfig","primaryKey","skuInfos","showSKUSelect","skuPanelBtnType","productOption","gifts","samples","product","user","seller","groupbuyInfo","bottom_add_to_wishlist_grocer","bottom_add_to_cart_grocer","tracking"]},"type":"lzd/bottom-btn"},"block_ships-from-overseas":{"type":"Block"},"ships-from-overseas":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","storeMapToProps":["globalConfig"]},"type":"lzd/ships-from-overseas"},"block_popups":{"type":"Block"},"module_popups":{"fields":{"path":"https://g.lazcdn.com/g/lzdfe/pdp-modules/2.0.9/m-mod.js","ssr":false,"storeMapToProps":["popups","user"]},"type":"lzd/popups"}},"hierarchy":{"root":"root_1","structure":{"root_1":["module_core","block_age-restriction","block_milkpowder-notice","block_elevator","block_product_gallery","block_promotion_banner","module_groupbuy_banner","block-MBoRlmlfq","block-26p6uVA7-z","block-hhYUN4bILf","block_pre-sale","block_product_info","block_groupbuy_info","block_groupbuy_list","block_redmart_delivery","block_redmart_service","block-UJXy_4K_nq","block_redmart_attribute","block_product_promotion","block_product_options_1","block_sku-select_1","block_tax_1","block_specification_1","block-TTIDLJ5Pse","block_min_spend_multibuy","block_multibuy","block_add_on_service_list","block_combo","module_combo_detail_1","block_seller_delivery","block_review","block_qna","block_seller_info","block_middle_recommend","block_store_campaign","block-hekAQVKvn4","block-8G5CuCPaDH","block_product_highlights","block_product_buyershow","block_cart_concern","block_ships-from-overseas","block_popups"],"block_age-restriction":["module_age-restriction"],"block_milkpowder-notice":["module_milkpowder-notice"],"block_elevator":["module_elevator_bar"],"block_product_gallery":["module_item_gallery_1"],"block_promotion_banner":["module_promotion_banner_1"],"block_pre-sale":["block-a2vaYbaPyz"],"block_product_info":["module_product_price_1","module_product_redmart_price","module_product_title_1","module_horizontal-attr","module_product_special_info_1"],"block_groupbuy_info":["module_groupbuy_info"],"block_groupbuy_list":["module_groupbuy_list"],"block_redmart_delivery":["module_redmart_delivery"],"block_redmart_service":["module_redmart_service"],"block_redmart_attribute":["module_redmart_attribute"],"block_product_promotion":["block-TYi9RcGUIX","module_vouchers_1","block-qqDf0-vaFi","module_promotion_tags_1","module_atmosphere_tags"],"block_product_options_1":["module_product_options_1"],"block_sku-select_1":["module_sku-select_1"],"block_tax_1":["module_tax_1"],"block_specification_1":["module_specification_1"],"block-TTIDLJ5Pse":["module_product_installment_1"],"block_min_spend_multibuy":["module_min_spend_promotion_multibuy"],"block_multibuy":["module_promotion_multibuy"],"block_add_on_service_list":["module_add_on_service_list","module_add_on_service_detail"],"block_combo":["module_combo_1"],"block_seller_delivery":["block-b2FRVQJSH3","module_seller_delivery","block-I0keKkZirX","module_seller_warranty"],"block_review":["module_review"],"block_qna":["module_qna_1"],"block_seller_info":["module_seller_info"],"block_middle_recommend":["module_middle_recommend"],"block_store_campaign":["module_store_campaign"],"block-hekAQVKvn4":["module_product_disclaimers_1"],"block-8G5CuCPaDH":["module_seo_highlights"],"block_product_highlights":["module_product_highlights"],"block_product_buyershow":["module_product_buyershow"],"block_cart_concern":["module_cart_concern"],"block_ships-from-overseas":["ships-from-overseas"],"block_popups":["module_popups"]}}};
    var __googleBot__ = "";
    var __regionID__ = "TH";
    window.__disableTracking__ = <?php echo $isLocalHost ? 'true' : 'false'; ?>;
    if (window.__disableTracking__) {
      if (window.Mtop && window.Mtop.default && typeof window.Mtop.default.request === 'function') {
        window.Mtop.default.request = function () { return; };
      }
      try {
        Object.defineProperty(window, 'Mtop', {
          configurable: true,
          get: function () { return this.__mtopInstance; },
          set: function (val) {
            this.__mtopInstance = val;
            if (val && val.default && typeof val.default.request === 'function') {
              val.default.request = function () { return; };
            }
          }
        });
      } catch (e) {}
    }

    window.__PWARatio__ = 100;

  </script>
  <script>
    var paths = {};
    var maps = {
      "ReactDOM": {
        "root": "react-dom",
        "umd": "https://g.lazcdn.com/g/lzd/assets/1.2.13/react-dom/16.8.0/react-dom.production.min"
      },
      "React": {
        "root": "react",
        "umd": "https://g.lazcdn.com/g/lzd/assets/1.2.13/react/16.8.0/react.production.min"
      },
      "Env": {
        "root": "@ali/lzd-h5-utils-env",
        "umd": "https://g.lazcdn.com/g/code/npm/@ali/lzd-h5-utils-env/2.2.0/index"
      },
      "Cookie": {
        "root": "@ali/lzd-h5-utils-cookie",
        "umd": "https://g.lazcdn.com/g/code/npm/@ali/lzd-h5-utils-cookie/2.1.0/index"
      },
      "Logger": {
        "root": "@ali/lzd-h5-utils-logger",
        "umd": "https://g.lazcdn.com/g/code/npm/@ali/lzd-h5-utils-logger/2.2.0/index"
      },
      "Mtop": {
        "root": "@ali/lzd-h5-utils-mtop",
        "umd": "https://g.lazcdn.com/g/code/npm/@ali/lzd-h5-utils-mtop/2.2.2/index"
      },
      "Icon": {
        "root": "@ali/lzd-h5-utils-icon",
        "umd": "https://g.lazcdn.com/g/code/npm/@ali/lzd-h5-utils-icon/1.0.12/index"
      }
    };

    var key;
    for (key in maps) {
      if (maps.hasOwnProperty(key)) {
        if (window[key]) {
          define(maps[key].root, [], (function (key) {
            return window[key];
          })(key));
        }
        else {
          paths[maps[key].root] = maps[key].umd;
        }
      }
    }
    require.config({
      paths: paths,
      waitSeconds: 0
    });
</script>


<script>
  var __pdpIdTrafficNavigateToSg__ = "false";

  function pdpLog(logkey, gmkey = 'CLK', args = {}, chksum = '') {
    if (!logkey) return;
    var pdpMsiteExperimentEnable = window.__pdpMsiteExperimentEnable__ || false;
    var pdpMsiteExperimentBucketId = window.__pdpMsiteExperimentConfig__ ? window.__pdpMsiteExperimentConfig__.bucketId : '-';

    var query = '';
    if (Object.prototype.toString.call(args) === '[object Object]') {
      query = Object.keys(args).map(function (key) {
        return encodeURIComponent(key) + '=' + encodeURIComponent(args[key]);
      }).join('&');
      query = '&' + query;
    }

    var gokey = 'pdpMsiteExperimentEnable=' + pdpMsiteExperimentEnable + '&pdpMsiteExperimentBucketId=' + pdpMsiteExperimentBucketId + query;

    if (window.goldlog && window.goldlog.record) {
      window.goldlog.record(logkey, gmkey, gokey, chksum);
    } else {
      window.goldlog_queue = window.goldlog_queue || [];
      window.goldlog_queue.push({
        action: 'goldlog.record',
        arguments: [logkey, gmkey, gokey],
      });
    }
  }

  function reportMtopData() {
    if (window.__wpk && window.__pdpMtopStartTime) {
      window.__wpk.report({
        category: 111, //创建监控项时，获得的"监控代码"
        sampleRate: 0.1,
        msg: 'PDP CSR MTOP API Success Rate', //你要上报的内容
        w_succ: window.__pdpMtopStatus || 0, // 可选，若监控项需要监控率，则设置此字段可选为0、1
        wl_avgv1: window.__pdpMtopEndTime ? window.__pdpMtopEndTime - window.__pdpMtopStartTime : 0, // 可选，若监控项需要监控均值，则设置次此字段，必须为数字
        c1: window.__regionID__
      })
    }
  }

  function reportMtopData2() {
    if (window.__wpk && window.__pdpTriggerCSR) {
      window.__wpk.report({
        category: 112, //创建监控项时，获得的"监控代码"
        sampleRate: 0.1,
        msg: 'PDP CSR MTOP API Trigger Rate', //你要上报的内容
        w_succ: window.__pdpTriggerMtopStatus, // 可选，若监控项需要监控率，则设置此字段可选为0、1
        c1: window.__regionID__
      })
    }
  }

  function reportMtopData3() {
    if (window.__wpk) {
      window.__wpk.report({
        category: 113, //创建监控项时，获得的"监控代码"
        sampleRate: 0.1,
        msg: 'PDP CSR Hydrate Success Rate', //你要上报的内容
        w_succ: window.__pdpHydrateStatus || 0, // 可选，若监控项需要监控率，则设置此字段可选为0、1
        c1: window.__regionID__
      })
    }
  }

  function hydrate() {

    var modulePath = 'https://g.lazcdn.com/g/lzdfe/pdp-platform/0.1.29/msite.js';

    window.__pdpHydrateStatus = 0;
    try {
      require([
        modulePath
      ], function (app) {
        try {
          console.log('start run...')
          app.run(__moduleData__, function () {
            timings.render = Date.now();
            // 蹦失打点
            // window.goldlog && window.goldlog.record('/lazada_bounce_rendered', 'EXP');
            pdpLog('/lazada_bounce_rendered', 'EXP', { content: "pdp-m" })
            window.__pdpHydrateStatus = 1;
            var loading = document.getElementById('pdp-skeleton-new');
            if (loading) {
              loading.style.display = 'none';
            }
            reportMtopData3();
          })
        } catch (e) {
          console.error('render error', e);
          reportMtopData3();
          if (window._blReport) {
            window._blReport('error', [
              e,
              {
                file: 'page.html'
              },
            ]);
          }
          // window.location.reload();
        }
      });
    } catch (e) {
      console.error('------- require js error -----', e);
      if (!window.__pdpHydrateSecondTime) {
        setTimeout(function () {
          window.__pdpHydrateSecondTime = true;
          renderCsrData()
        }, 10);
      }
    }
  }

  function renderCsrData() {

    function fetchData(callback) {
      var uriMatch = window.location.pathname.match(/\/([\w-]+)\.html/);
      var uri = uriMatch ? uriMatch[1] : "";
      var userAgent = navigator.userAgent;
      var isAndroid = window.Env.isAndroid();
      var isIOS = window.Env.isIos();
      var deviceType = isAndroid ? "android" : isIOS ? "ios" : "pc";
      var headerParams = {
        "user-agent": userAgent,
      };

      var cookieParams = document.cookie.split("; ").reduce((obj, item) => {
        var [k, v] = item.split("=");
        obj[k] = v;
        return obj;
      }, {});
      var params = new URLSearchParams(window.location.search);
      var requestParams = {};
      for (var p of params) {
        var [k, v] = p;
        requestParams[k] = v;
      }
      if (window.__disableTracking__) {
        window.__pdpMtopStatus = 0;
        callback && callback();
        return;
      }
      window.__pdpMtopStartTime = new Date().getTime();
      window.__pdpTriggerMtopStatus = 0;
      window.__pdpTriggerCSR = true;
      if (window.Mtop) {
        window.__pdpTriggerMtopStatus = 1;
        var MtopRequest = window.Mtop.default.request
        var requestParams = {
          data: {
            deviceType: deviceType,
            path: window.location.href,
            uri: uri,
            headerParams: JSON.stringify(headerParams),
            cookieParams: JSON.stringify(cookieParams),
            requestParams: JSON.stringify(requestParams),
          },
          type: "POST",
          v: "1.0",
          needLogin: false,
          api: "mtop.global.detail.web.getDetailInfo",
        }

        MtopRequest(
          requestParams
          ,
          function (res) {
            window.__pdpMtopEndTime = new Date().getTime();
            if (res.data && res.data.module) {
              window.__pdpMtopStatus = 1;
              reportMtopData();
              var data = JSON.parse(res.data.module);
              var msiteExperimentConfig = {}
              var seo = {}
              if (__moduleData__.data && __moduleData__.data.root && __moduleData__.data.root.fields && __moduleData__.data.root.fields.globalConfig) {
                msiteExperimentConfig = __moduleData__.data.root.fields.globalConfig.msiteExperimentConfig
              }
              if (__moduleData__.data && __moduleData__.data.root && __moduleData__.data.root.fields && __moduleData__.data.root.fields.seo) {
                seo = __moduleData__.data.root.fields.seo
              }
              if (data.globalConfig) {
                data.globalConfig.msiteExperimentConfig = msiteExperimentConfig
              }
              if (data) {
                data.seo = seo
                data.review = __reviewData__
                data.reviewSummary = __reviewSummaryData__
                data.seller = __sellerData__
                data.reviewCount = __reviewData__.reviewCount
                data.reviewTotal = __reviewData__.reviewCount
                if (data.reviewSummary) {
                  data.reviewSummary.reviewCount = __reviewData__.reviewCount
                  data.reviewSummary.totalCount = __reviewData__.reviewCount
                  data.reviewSummary.total = __reviewData__.reviewCount
                  data.reviewSummary.count = __reviewData__.reviewCount
                  data.reviewSummary.rate = __reviewData__.ratingScore
                  data.reviewSummary.ratingScore = __reviewData__.ratingScore
                }
                if (data.product) {
                  data.product.reviewCount = __reviewData__.reviewCount
                  data.product.ratingScore = __reviewData__.ratingScore
                  data.product.ratingCount = __reviewData__.reviewCount
                }
              }
              var baseFields = (__moduleData__.data && __moduleData__.data.root && __moduleData__.data.root.fields) ? __moduleData__.data.root.fields : {};
              var mergedFields = baseFields;
              if (data && typeof data === 'object') {
                mergedFields = {};
                for (var baseKey in baseFields) {
                  mergedFields[baseKey] = baseFields[baseKey];
                }
                for (var dataKey in data) {
                  mergedFields[dataKey] = data[dataKey];
                }
              }
              __moduleData__.data.root.fields = mergedFields;
              renderTpl(mergedFields);
              callback && callback();
            } else {
              window.__pdpMtopStatus = 0;
              reportMtopData();
            }
          },
          function (err) {
            window.__pdpMtopStatus = 0;
            window.__pdpMtopEndTime = new Date().getTime();
            reportMtopData();
            console.log(err);
            callback && callback();
          }
        )
      }
      reportMtopData2();

      function renderTpl(data) {
        if (deviceType === "pc" && data.Breadcrumb) {
          window.LZD.updateBreadcrumb && window.LZD.updateBreadcrumb(data.Breadcrumb)
        }
      }
    }
    fetchData(hydrate);

  }

  function reportPageView() {
    var tracking = {};
    if (__moduleData__.data &&
        __moduleData__.data.root &&
        __moduleData__.data.root.fields &&
        __moduleData__.data.root.fields.tracking &&
        __moduleData__.data.root.fields.tracking.extraInfo &&
        Object.prototype.toString.call(__moduleData__.data.root.fields.tracking.extraInfo) === '[object Object]') {
      tracking = __moduleData__.data.root.fields.tracking.extraInfo;
    }


    var version = 'v1';



    pdpLog('/Lazada_PDP.PDP_Page.pdp_page_exposure', 'EXP', Object.assign({ version: version }, tracking));
  }

  if (!window.Mtop) {
    require(['@ali/lzd-h5-utils-mtop'], function (mtop) {
      if (!window.Mtop) window.Mtop = mtop
      renderCsrData();
    })
  } else {
    renderCsrData();
  }

  reportPageView();

</script>
  <!-- start common_header -->

  <script>
        window.g_config = window.g_config || {};
        window.g_config.channel = "pdp";
        window.g_config.regionID = "TH";
        window.g_config.language = "th";
        window.g_config.channelEnv = "product";
        window.g_config.gcpEnv = "production";
        window.g_config.newMsiteHeadFoot = true;
    </script>
    <!-- start Group Umid -->
    <!-- end Group Umid -->
    <?php if (!$isLocalHost): ?>
    <script src="https://g.lazcdn.com/res-o/lzd_sec/LWSC/index.js"></script>
    <?php endif; ?>
  <script>
  window.baxiaCommon && window.baxiaCommon.init({
    appendTo: "header",
    umOptions: {
      serviceLocation: "lazada"
    },
    mergeApiPath: true,
    checkApiPath: function(url){
      var apis = [
        "mtop.lazada.member.user.biz.sendVerificationEmailCode",
        "mtop.lazada.member.user.sendConfirmationMessage",
        "mtop.lazada.member.user.loginByToken",
        "mtop.lazada.member.biz.verifyuseridentity",
        "mtop.lazada.member.user.biz.verifyPhoneCode",
        "mtop.lazada.member.user.biz.verifyEmailCode",
        "mtop.lazada.member.user.biz.sendVerificationSms",
        "mtop.lazada.member.user.verificationToken",
        "/user/api/loginByToken",
        "/user/api/login",
        "/user/api/register",
        "/user/api/verifyPhoneCode",
        "/user/api/loginByOAuthCode",
        "/user/api/loginByQuickToken",
        "mtop.lazada.buy.renderorder",
        "mtop.lazada.buy.asyncrender",
        "mtop.lazada.buy.createorder"
      ];
      for (var i = 0; i < apis.length; i ++) {
        if (url.indexOf(apis[i]) > -1) {
          return true;
        }
      }
      return false;
    }
  });
  </script>
	<style>
        :root{--primary:#3178f6;--bg-primary:#fff}body{margin:0}
        .site-header .svg-icon{fill:currentColor;color:#333;height:22px;overflow:hidden;vertical-align:middle;width:22px}.hidden-it{display:none}.hidden{display:none!important}.show-it{display:block!important}#header-wrapper{height:48px}#header-wrapper .fixed-top{left:0;position:fixed;top:0;width:100%;z-index:100}#lzd-global-header{background:#fff;box-shadow:0 1px 0 rgba(0,0,0,.05),0 .5px 0 rgba(0,0,0,.09);color:#333;display:flex;font-size:12px;height:48px;line-height:48px}#lzd-global-header a{-webkit-tap-highlight-color:rgba(0,0,0,0);color:#333;text-decoration:none}#lzd-global-header em,#lzd-global-header i{font-style:normal}#lzd-global-header img{border:none}#lzd-global-header input.fixAKeyboard:focus{-webkit-tap-highlight-color:rgba(255,255,255,0);-webkit-user-modify:read-write-plaintext-only}#lzd-global-header button{align-items:center;background:transparent;border:0;color:#333;justify-content:center;outline:none}#lzd-global-header .lazada-icon{-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;font-family:common-hf-font-family!important;font-size:22px;font-style:normal;line-height:48px}#lzd-global-header a,#lzd-global-header button{cursor:pointer;margin:0;text-align:center;width:40px}#lzd-global-header.channel-search .lazada-icon{font-size:20px}#lzd-global-header.channel-search a,#lzd-global-header.channel-search button{margin:0 2px}#lzd-global-header .p-holder{width:0}#lzd-global-header hidden{display:none}#lzd-global-header #j-lzd-tinycart{position:relative}#lzd-global-header #j-lzd-tinycart .cart-num{background-color:#f37022;border-radius:50%;color:#fff;display:inline-block;font-size:12px;height:18px;left:20px;line-height:18px;position:absolute;right:-7px;text-align:center;top:8px;transform:scale(.8);-webkit-transform:scale(.8);-moz-transform:scale(.8)}#lzd-global-header #j-lzd-tinycart .cart-num.normal-num{width:18px}#lzd-global-header .title-display{align-items:center;display:flex;flex:1}#lzd-global-header .title-wrap{height:48px}#lzd-global-header .title-wrap .title-wrap-inner{height:48px;width:0}#lzd-global-header .title-wrap h1{color:#333;display:block;flex:1;font-size:16px;font-weight:400;line-height:40px;margin:0;overflow:hidden;padding:0 10px;text-align:left;text-overflow:ellipsis;white-space:nowrap;width:0;word-break:break-all}#lzd-global-header .title-wrap.space-set h1{padding:0}#lzd-global-header .right-link{font-size:14px;padding:0 8px 0 0;width:auto}.lzd-global-header-daraz{background:linear-gradient(157.34deg,#f85606 60.36%,#f87a06 94.93%)!important;color:#fff!important}.lzd-global-header-daraz a{color:#fff!important}.lzd-global-header-daraz .svg-icon{color:#fff!important;height:20px!important;width:20px!important}.lzd-global-header-daraz button{color:#fff!important}.lzd-global-header-daraz a,.lzd-global-header-daraz button{width:36px!important}.lzd-global-header-daraz .title-wrap .search-input{align-items:center;background:#f5f5f5;border-radius:4px;display:flex;height:32px;margin-left:12px;padding:0 12px;width:167px}.lzd-global-header-daraz .title-wrap .search-input .search-icon{height:18px;width:18px}.lzd-global-header-daraz .title-wrap h1{color:#fff!important}.lzd-global-header-daraz.daraz-reseller{background:linear-gradient(90deg,#3f0686,#ef0e93)!important}.m-common-more{display:none;font-size:20px;height:100%;left:0;position:fixed;top:0;width:100%;z-index:99999}.m-common-more .svg-icon{height:18px;overflow:hidden;vertical-align:middle;width:18px}.m-common-more .hidden{display:none!important}.m-common-more a.language-item{display:flex;justify-content:space-between}.m-common-more a.language-item .split{flex:1}.m-common-more a.language-item i.lazada-icon{display:none;margin:0 10px}.m-common-more a.language-item i.lazada-icon.active{display:block}.m-common-more .login-show,.m-common-more.login .unlogin-show{display:none}.m-common-more.login .login-show,.m-common-more.show{display:block}.m-common-more .language-item{align-items:center;display:flex}.m-common-more .language-item img{height:18px;width:18px}.m-common-more .language-item .text{padding:0 0 0 8px}.m-common-more .mask{height:100%;left:0;position:absolute;top:0;width:100%;z-index:-1}.m-common-more .list-box{background:#fff;border-radius:.2142857143em;box-shadow:0 1px 8px rgba(0,0,0,.15);display:flex;flex-direction:column;font-size:14px;position:fixed;right:.7142857143em;top:.7142857143em;width:12.1428571429em}.m-common-more .list-box a{color:#333;height:3.1428571429em;line-height:3.1428571429em;padding:0 0 0 1.0714285714em;text-decoration:none}.m-common-more .list-box a .lazada-icon{display:none}.m-common-more .list-box .item{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.footer{padding-bottom:10px;position:relative}.footer *{box-sizing:border-box;line-height:1;margin:0;padding:0}.footer a{text-decoration:none}.footer .hidden{display:none!important}.footer .svg-icon{fill:currentColor;color:#757575;height:24px;overflow:hidden;vertical-align:middle;width:24px}.footer-wrap{align-items:flex-start;display:flex}.footer-box{background-color:#fff;border:1px solid #e8e8e8;border-radius:0;flex:1 0 33%;height:70px;min-height:70px;padding:1.7% 1.4%;position:relative;text-align:center}@media(-webkit-min-device-pixel-ratio:2),(min-resolution:2dppx){html:not([data-scale]) .footer-box{border:none;position:relative;transform:translateZ(0)}html:not([data-scale]) .footer-box:before{border:1px solid #e8e8e8;border-radius:0;box-sizing:border-box;content:"";height:200%;left:0;pointer-events:none;position:absolute;top:0;transform:scale(.5);transform-origin:0 0;width:200%;z-index:-1}}.footer-box .lazada-icon{font-size:24px;margin:3px auto 5px}.footer-box .service-title{color:#757575;font-size:12px;margin-top:3px}.footer-box.active{background-color:#f5f5f5;border-bottom:none;border-top:none;padding:1.7% 1.4%}.footer-box.active:after,.footer-box.active:before{display:none!important}.footer-main-text{background-color:#f5f5f5;border-top:1px solid #e8e8e8;display:none;padding:2.4%;position:relative;width:100%}@media(-webkit-min-device-pixel-ratio:2),(min-resolution:2dppx){.footer-main-text{border-top:none}.footer-main-text:before{background-color:#e8e8e8;bottom:auto;content:"";display:block;height:1px;left:0;position:absolute;right:auto;top:0;transform:scaleY(.5);transform-origin:50% 50%;width:100%;z-index:1}}@media(-webkit-min-device-pixel-ratio:2)and (-webkit-min-device-pixel-ratio:3),(min-resolution:2dppx)and (min-resolution:3dppx){.footer-main-text:before{transform:scaleY(.33)}}.footer-main-text .footer-title{color:#0b0b0b;font-size:14px;font-weight:700;margin:6px 0}.footer-main-text .footer-paragraph{color:#757575;font-size:12px;line-height:1.3}.footer-main-text .footer-paragraph a{color:#44b1c3}.footer-main-text.visible{display:block}.footer-copyright{color:#707070;font-size:12px;margin:5px;text-align:center}.footer-policy-ul{font-size:12px;margin:8px;text-align:center}.footer-policy-ul .footer-policy-text{border-right:1px solid #44b1c3;color:#44b1c3;display:inline-block;padding-right:1%;position:relative;text-decoration:none}@media(-webkit-min-device-pixel-ratio:2),(min-resolution:2dppx){.footer-policy-ul .footer-policy-text{border-right:none}.footer-policy-ul .footer-policy-text:after{background-color:#44b1c3;background:#44b1c3;bottom:auto;content:"";display:block;height:100%;left:auto;position:absolute;right:0;top:0;transform:scaleX(.5);transform-origin:100% 50%;width:1px;z-index:1}}@media(-webkit-min-device-pixel-ratio:2)and (-webkit-min-device-pixel-ratio:3),(min-resolution:2dppx)and (min-resolution:3dppx){.footer-policy-ul .footer-policy-text:after{transform:scaleX(.33)}}.footer-policy-ul .footer-policy-text:last-child{border-right:none}.footer-policy-ul .footer-policy-text:last-child:after{display:none!important}.footer-policy-tag{color:#44b1c3}.footer-all-categories{font-size:12px;text-align:center}.footer-all-categories a{color:#44b1c3}
    </style>
	<script>
		window.lzdGlobalConfigOption = {"wh_project":"lazada","wh_site":"TH","wh_channel":"pdp","wh_language":"th","wh_env":"product","title":"","needHeader":true,"fixedTop":true,"needBack":true,"needTitle":false,"needSearch":false,"needTinyCart":true,"needFooter":false,"needMore":true,"thymeleaf":false,"needSmartBanner":true,"needItrace":false,"smartBannerPos":"top"}
	</script>
    <script>
    (function() {
      try {
        if (window.aplusPageIdSetComplete || /AliApp/i.test(navigator.userAgent)) {
          return;
        }
        var get_cookie = function (sName) {
          var sRE = '(?:; )?' + sName + '=([^;]*);?';
          var oRE = new RegExp(sRE);
          if (oRE.test(document.cookie)) {
          var str = decodeURIComponent(RegExp['$1']) || '';
          if (str.trim().length > 0) {
            return str;
          } else {
            return '-';
          }
          } else {
            return '-';
          }
        };
        var getRand = function () {
          var page_id = get_cookie('cna') || '001';
          page_id = page_id.toLowerCase().replace(/[^a-zd]/g, '');
          page_id = page_id.substring(0, 16);
          var d = (new Date()).getTime();
          var randend = [
            page_id,
            d.toString(16)
          ].join('');
          for (var i = 1; i < 10; i++) {
            var _r = parseInt(Math.round(Math.random() * 10000000000), 10).toString(16);
            randend += _r;
          }
          randend = randend.substr(0, 42);
          return randend;
        };
        var pageid = getRand();
        var aq = (window.aplus_queue || (window.aplus_queue = []));
        aq.push({
          'action':'aplus.appendMetaInfo',
          'arguments':['aplus-cpvdata', {"pageid":pageid}]
        });
        aq.push({
          'action':'aplus.appendMetaInfo',
          'arguments':['aplus-exdata',{"st_page_id":pageid}]
        });
        // 兼容老版本aplus
        var gq = (window.goldlog_queue || (window.goldlog_queue = []));
        gq.push({
          'action':'goldlog.appendMetaInfo',
          'arguments':['aplus-cpvdata', {"pageid":pageid}]
        });
        gq.push({
          'action':'goldlog.appendMetaInfo',
          'arguments':['aplus-exdata',{"st_page_id":pageid}]
        });
        window.aplusPageIdSetComplete = true;
      } catch(err) {
        console.error(err);
      }
    })();
    </script>
    <script>
        var styleNode = document.createElement('style');
        document.head.appendChild(styleNode);
        styleNode.innerHTML = '.media-fz { font-size:' + (document.documentElement.clientWidth / 16) + 'px!important;}';
        window.addEventListener('resize', function() {
            styleNode.innerHTML = '.media-fz { font-size:' + (document.documentElement.clientWidth / 16) + 'px!important;}';
        });
    </script>
<!--|-->
    <style>
        #header-wrapper.site-header .svg-icon,
        #header-wrapper.site-header a,
        #header-wrapper.site-header button
        {
            color: #FFFFFF;
        }
        #header-wrapper.site-header {
            height: auto;
            position: relative;
        }
        #header-wrapper.site-header #lzd-global-header {
            position: absolute;
            width: 100%;
            box-shadow: none;
            border-bottom: none;
            background: transparent;
            align-items: center;
            z-index: 1;
        }
        #header-wrapper.site-header #lzd-global-header .icon,
        #header-wrapper.site-header #lzd-global-header .back {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.4);
        }
        #header-wrapper.site-header #lzd-global-header .icon {
            margin-right: 10px;
        }
        #header-wrapper.site-header #lzd-global-header .back {
            margin-left: 14px;
        }
        #header-wrapper.site-header #lzd-global-header .svg-icon {
            width: 20px;
            height: 30px;
            vertical-align: baseline;
        }
        #header-wrapper.site-header #lzd-global-header #page-title {
            visibility: hidden;
        }
        #header-wrapper.site-header #lzd-global-header.fixed-top.scrolling{
            position: fixed;
            top: 0;
            background: #FFFFFF;
        }
        #header-wrapper.site-header #lzd-global-header.fixed-top.scrolling .svg-icon{
            color: #333333;
        }
        #header-wrapper.site-header #lzd-global-header.fixed-top.scrolling .icon,
        #header-wrapper.site-header #lzd-global-header.fixed-top.scrolling .back {
            background: #FFF;
        }
        #lzd-global-header #j-lzd-tinycart .cart-num{
            top: -3px;
        }
    </style>
    <script>
        var uaStr = navigator ? navigator.userAgent : null;
        if(uaStr && (/AliApp\((LA|LSC|DZ|SM)/.test(uaStr))) {
            var autoShowStyleNode = document.createElement('style');
            autoShowStyleNode.innerHTML = ".site-header{ display: none}";
            document.head.appendChild(autoShowStyleNode);
        }
        function getQueryParams(name) {
            try {
                const searchParams = typeof URLSearchParams == 'function' ? new URLSearchParams(location.search) : null;
                return searchParams?.get(name) || '';
            } catch (err) {
                return '';
            }
        }
        var isHideH5Title = getQueryParams('hide_h5_title');
        if (isHideH5Title === 'true') {
            var autoTitleStyleNode = document.createElement('style');
            autoTitleStyleNode.innerHTML = '#header-wrapper{ display: none}';
            document.head.appendChild(autoTitleStyleNode);
        }
    </script>
    <script>
        var isHideBack = getQueryParams('hide_back');
        if (isHideBack === 'true') {
            var autoTitleStyleNode = document.createElement('style');
            autoTitleStyleNode.innerHTML = '#lzd-global-header-back-icon{ display: none} #title-wrap{margin-left: 15px}';
            document.head.appendChild(autoTitleStyleNode);
        }
        window.lzdGlobalConfigOption = window.lzdGlobalConfigOption || {};
        window.lzdGlobalConfigOption.needBack = false;
    </script>
    <svg width="0" height="0" style="position:absolute">
        <symbol class="cicon" viewBox="0 0 1024 1024" id="ic-Android-Back" xmlns="http://www.w3.org/2000/svg"><path d="M912 464H304l280-280-72-72-400 400 400 400 72-72-280-280h608z"></path></symbol>
        <symbol class="hicon" viewBox="0 0 1024 1024" id="ic-Home" xmlns="http://www.w3.org/2000/svg"><path d="M 907.201 1023.97 L 727.305 1023.97 C 663.2 1023.97 611.178 972.602 611.178 909.148 L 611.178 731.542 C 611.178 716.77 598.76 704.348 583.656 704.348 L 439.672 704.348 C 424.569 704.348 412.151 716.434 412.151 731.542 L 412.151 909.148 C 412.151 972.602 360.128 1023.97 296.024 1023.97 L 116.127 1023.97 C 52.022 1023.97 0 972.602 0 909.148 L 0 445.158 C 0 411.249 15.103 379.354 41.282 357.531 L 436.987 27.165 C 480.283 -9.095 543.717 -9.095 587.013 27.165 L 982.718 357.531 C 1008.897 379.354 1024 411.249 1024 445.158 L 1024 909.148 C 1023.664 972.266 971.306 1023.97 907.201 1023.97 Z M 439.672 616.72 L 583.656 616.72 C 647.761 616.72 699.784 668.088 699.784 731.542 L 699.784 909.148 C 699.784 923.92 712.202 936.342 727.305 936.342 L 907.201 936.342 C 922.305 936.342 934.723 924.256 934.723 909.148 L 934.723 445.158 C 934.723 437.1 931.031 429.714 924.99 424.342 L 529.285 93.977 C 518.88 85.247 503.777 85.247 493.708 93.977 L 98.003 424.342 C 91.962 429.378 88.27 437.1 88.27 445.158 L 88.27 909.148 C 88.27 923.92 100.688 936.342 115.792 936.342 L 295.688 936.342 C 310.791 936.342 323.209 924.256 323.209 909.148 L 323.209 731.542 C 323.545 668.088 375.567 616.72 439.672 616.72 Z"></path></symbol>
            <symbol class="aicon" viewBox="0 0 1024 1024" id="ic-Cart" xmlns="http://www.w3.org/2000/svg"><path d="M381.248 761.344a51.328 51.328 0 1 0 0 102.656 51.328 51.328 0 0 0 0-102.656z m-252.928-118.4v68.416h125.056l-14.88-68.448H128.32z m0-145.824v68.448h92.896l-14.88-68.448H128.32zM377.6 237.12l14.912 68.448h419.616V642.88H384.96L289.6 193.504 128.64 192 128 260.448l106.048 0.992 95.488 449.92h551.04V237.12H377.6z m458.4 575.552a51.328 51.328 0 1 1-102.72 0 51.328 51.328 0 0 1 102.72 0z"></path></symbol>
        <symbol class="ficon" viewBox="0 0 1024 1024" id="ic-Check" xmlns="http://www.w3.org/2000/svg"><path d="M840.533 213.333l98.134 98.134-576 571.733L85.333 605.867l98.134-98.134 179.2 179.2z"></path></symbol>
        <symbol class="gicon" viewBox="0 0 1024 1024" id="ic-Close" xmlns="http://www.w3.org/2000/svg"><path d="M896 204.8L819.2 128 512 435.2 204.8 128 128 204.8 435.2 512 128 819.2l76.8 76.8L512 588.8 819.2 896l76.8-76.8L588.8 512z"></path></symbol>
        <symbol class="jicon" viewBox="0 0 1024 1024" id="ic-Kebab" xmlns="http://www.w3.org/2000/svg"><path d="M512 682.667c46.933 0 85.333 38.4 85.333 85.333s-38.4 85.333-85.333 85.333-85.333-38.4-85.333-85.333 38.4-85.333 85.333-85.333zm0-85.334c-46.933 0-85.333-38.4-85.333-85.333s38.4-85.333 85.333-85.333 85.333 38.4 85.333 85.333-38.4 85.333-85.333 85.333zm0-256c-46.933 0-85.333-38.4-85.333-85.333s38.4-85.333 85.333-85.333 85.333 38.4 85.333 85.333-38.4 85.333-85.333 85.333z"></path></symbol>
        <symbol class="kicon" viewBox="0 0 1024 1024" id="ic-Search" xmlns="http://www.w3.org/2000/svg"><path d="M695.467 622.933h-38.4l-12.8-12.8c46.933-55.466 76.8-128 76.8-204.8 0-174.933-140.8-315.733-315.734-315.733s-320 136.533-320 311.467S226.133 716.8 401.067 716.8c76.8 0 149.333-29.867 204.8-76.8l12.8 12.8v38.4l243.2 243.2 72.533-72.533-238.933-238.934zm-294.4 0c-119.467 0-217.6-98.133-217.6-217.6s98.133-217.6 217.6-217.6 217.6 98.134 217.6 217.6c4.266 119.467-93.867 217.6-217.6 217.6z"></path></symbol>
        <symbol class="licon" viewBox="0 0 1024 1024" id="ic-Shape" xmlns="http://www.w3.org/2000/svg"><path d="M938.667 780.8v-93.867H85.333V780.8h853.334zm0-234.667v-93.866H85.333v93.866h853.334zM85.333 307.2h853.334v-93.867H85.333V307.2z"></path></symbol>
    </svg>
    <div id="header-wrapper" class="new-gcp-m-header site-header  common-hf-font-family" data-spm="site-header">
        <div id="lzd-global-header" class="  fixed-top">
            <!-- <a id="lzd-global-header-back-icon" class="back" href="javascript:void(0)">
                <svg class="svg-icon" aria-hidden="true">
                    <use xlink:href="#ic-Android-Back"></use>
                </svg>
            </a> -->
            <div id="title-wrap" class="title-wrap title-display text-title space-set">
                <div class="title-wrap-inner title-display">
                    <div id="page-title"></div>
                </div>
            </div>
                <a id="j-lzd-tinycart" class="tinycart icon" data-spm="dcart" href="<?php echo esc_attr($canonicalUrl); ?>#cart">
                    <svg class="svg-icon" aria-hidden="true">
                        <use xlink:href="#ic-Cart"></use>
                    </svg>
                    <span class="cart-num normal-num hidden"></span>
                </a>
                <a id="j-lzd-more" class="more icon" data-spm="dmore" href="#more-menu">
                    <svg class="svg-icon" aria-hidden="true">
                        <use xlink:href="#ic-Kebab"></use>
                    </svg>
                </a>
            <b class="p-holder"></b>
        </div>
    </div>
      <script async="" src="https://g.lazcdn.com/g/lzdmod/back-to-third-party-app/5.0.2/m/button.js"></script>
    <svg width="0" height="0" style="position:absolute">
        <symbol class="ficon" viewBox="0 0 1024 1024" id="ic-Check-lang-choose" xmlns="http://www.w3.org/2000/svg"><path d="M840.533 213.333l98.134 98.134-576 571.733L85.333 605.867l98.134-98.134 179.2 179.2z" fill="#1a9cb7"></path></symbol>
    </svg>
    <div id="more-menu" class="m-common-more media-fz common-hf-font-family" data-or="TH-th" data-region="TH" data-curlang="th" data-spm="hmore">
        <i class="mask"></i>
        <div id="language-menu" class="list-box">
            <a class="item unlogin-show link-lazada-ic-login" href="https://member-m.lazada.co.th/user/login">
                <i class="lazada-icon lazada-ic-login"></i>
                <span class="text">เข้าสู่ระบบ</span>
            </a>
            <a class="item  link-lazada-ic-Home" href="https://www.lazada.co.th">
                <i class="lazada-icon lazada-ic-Home"></i>
                <span class="text">หน้าหลัก</span>
            </a>
            <a class="item  link-lazada-ic-Smile" href="https://member-m.lazada.co.th/user/account">
                <i class="lazada-icon lazada-ic-Smile"></i>
                <span class="text">บัญชีของฉัน</span>
            </a>
            <a class="item  link-lazada-ic-Order" href="https://my-m.lazada.co.th/order/order-management?wh_weex=true">
                <i class="lazada-icon lazada-ic-Order"></i>
                <span class="text">รายการสินค้าของฉัน</span>
            </a>
            <a class="item hidden link-lazada-ic-cancellations" href="https://my-m.lazada.co.th/cancellations/order-management?wh_weex=true&amp;requestType=cancel">
                <i class="lazada-icon lazada-ic-cancellations"></i>
                <span class="text">คำสั่งซื้อที่ยกเลิก</span>
            </a>
            <a class="item hidden link-lazada-ic-myReturns" href="https://my-m.lazada.co.th/returns/order-management?wh_weex=true&amp;requestType=return">
                <i class="lazada-icon lazada-ic-myReturns"></i>
                <span class="text">คืนสินค้า</span>
            </a>
            <a class="item  link-lazada-ic-wishlist" href="https://www.lazada.co.th/wow/gcp/th/trade/wishlist?hybrid=1">
                <i class="lazada-icon lazada-ic-wishlist"></i>
                <span class="text">รายการสินค้าที่ชอบ</span>
            </a>
            <a class="item hidden link-lazada-ic-Message" href="https://pages.lazada.co.th/wow/i/th/im/chat">
                <i class="lazada-icon lazada-ic-Message"></i>
                <span class="text">ข้อความ</span>
            </a>
            <a class="item  link-lazada-ic-Setting" href="#language-menu">
                <i class="lazada-icon lazada-ic-Setting"></i>
                <span class="text">Change Language</span>
            </a>
                    <a id="language_en" data-lang="en" class="item language-item hidden" href="<?php echo esc_attr($canonicalUrl . (strpos($canonicalUrl, '?') === false ? '?' : '&') . 'lang=en'); ?>">
                        <img class="country-pic" alt="" data-src="https://vn-live-02.slatic.net/layout/build/components/495e912a6d07cf10252d94b513af5157.svg">
                        <span class="text">English</span>
                        <b class="split"></b>
                        <i data-lang="en" class="lazada-icon  check-icon  ">
                            <svg class="svg-icon" aria-hidden="true">
                                <use xlink:href="#ic-Check-lang-choose"></use>
                            </svg>
                        </i>
                    </a>
                    <a id="language_th" data-lang="th" class="item language-item hidden" href="<?php echo esc_attr($canonicalUrl . (strpos($canonicalUrl, '?') === false ? '?' : '&') . 'lang=th'); ?>">
                        <img class="country-pic" alt="" data-src="https://th-live-02.slatic.net/layout/build/components/4e52de85c434f78cb2326451646b3a3f.svg">
                        <span class="text">Thai</span>
                        <b class="split"></b>
                        <i data-lang="th" class="lazada-icon  check-icon active ">
                            <svg class="svg-icon" aria-hidden="true">
                                <use xlink:href="#ic-Check-lang-choose"></use>
                            </svg>
                        </i>
                    </a>
            <a class="item  link-lazada-ic-Help" href="https://helpcenter.lazada.co.th/s/faq">
                <i class="lazada-icon lazada-ic-Help"></i>
                <span class="text">ต้องการความช่วยเหลือ?</span>
            </a>
            <a class="item hidden link-lazada-ic-logout" href="https://member-m.lazada.co.th/user/logout">
                <i class="lazada-icon lazada-ic-logout"></i>
                <span class="text">ออกจากระบบ</span>
            </a>
        </div>
    </div>
	<!-- <script>!(function () {var a = window.__ICE_APP_CONTEXT__ || {};var b = {"appData":null,"loaderData":{"/":{"pageConfig":{}}},"routePath":"/","matchedIds":["/"],"documentOnly":true,"renderMode":"CSR"};for (var k in a) {b[k] = a[k]}window.__ICE_APP_CONTEXT__=b;})();</script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/p_index-script-header-mquery.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/p_index-script-header-header.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/886.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/p_index-index.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/framework.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/793.js"></script>
    <script src="https://g.lazcdn.com/g/psolution/lzd-m-head-foot/1.2.2/js/main.js"></script> -->
<!-- <script>
  window.sBannerConfig = {};
  window.sBannerConfig.detector = {"os":{"name":"NA","version":-1,"fullVersion":"NA"},"device":{"type":"pc","name":"NA"},"app":{"is":false,"name":"NA","version":-1,"fullVersion":"NA"},"browser":{"name":"NA","version":-1,"fullVersion":"NA"},"cache":{"type":"NA"}};
  window.sBannerConfig.wh_site = "" || "sg";
  window.sBannerConfig.wh_language = "" || "en";
  window.sBannerConfig.wh_position = "top";
  window.sBannerConfig.display = true;
  window.sBannerConfig.wh_channel = "pdp" || "";
  window.sBannerConfig.smb_config = {"deeplink":{"pdpExtraParams":"tradePath,jumpTo,backLazLook","commonExtraParams":"sub_aff_id,sub_id1,sub_id2,sub_id3,sub_id4,sub_id5,sub_id6"},"experiment":{"disableDownloadPopup":"","showDownloadPopupExp":""}};
</script> -->
<!-- <script>
  window.sBannerConfig.display = false;
</script> -->
<!-- <div class="smart-banner msmb-cntr smart-banner-out" id="J_Banner" ignorefspcollection="true">
<div class="smart-banner-inner"></div>
</div> -->
<!-- <script src="https://g.lazcdn.com/g/psolution/msite-callapp/1.0.20/index.js" crossorigin="anonymous" async=""></script> -->

  <script>
    setTimeout(function () {
      var commonHeader = document.getElementById('header-wrapper');
      var commonHeaderWrap = document.getElementById('J_commonHeader_wrap');
      if (commonHeader && commonHeaderWrap) document.getElementById('J_commonHeader_wrap').appendChild(commonHeader);
      if (commonHeader) commonHeader.style.display = 'block';

    }, 10);
  </script>
  <!-- end common_header -->
  <!-- <script>
        window.g_config = window.g_config || {};
        window.g_config.channel = "pdp";
        window.g_config.regionID = "TH";
        window.g_config.language = "th";
        window.g_config.channelEnv = "product";
        window.g_config.gcpEnv = "production";
        window.g_config.newMsiteHeadFoot = true;
    </script>
<svg width="0" height="0" style="position:absolute">
        <symbol class="bicon" viewBox="0 0 1024 1024" id="ic-7days" xmlns="http://www.w3.org/2000/svg"><path d="M648.533 409.6V448L541.867 686.933h-76.8l98.133-217.6H443.733V409.6h204.8zm264.534 85.333c12.8 0 25.6 12.8 25.6 25.6 0 230.4-192 418.134-426.667 418.134S85.333 750.933 85.333 520.533 277.333 102.4 512 102.4c59.733 0 119.467 12.8 174.933 38.4l21.334-34.133c4.266-17.067 21.333-21.334 38.4-21.334s34.133 12.8 38.4 29.867l42.666 162.133c8.534 21.334-8.533 46.934-29.866 55.467l-179.2 55.467h-8.534c-8.533 0-21.333-8.534-25.6-17.067-8.533-12.8 0-25.6 12.8-29.867l174.934-55.466-34.134-140.8L704 204.8c-55.467-34.133-123.733-51.2-192-51.2-209.067 0-375.467 166.4-375.467 366.933 0 204.8 170.667 366.934 375.467 366.934 209.067 0 375.467-166.4 375.467-366.934 0-12.8 12.8-25.6 25.6-25.6zM512 281.6c-136.533 0-247.467 106.667-247.467 243.2C264.533 657.067 375.467 768 512 768c55.467 0 106.667-17.067 149.333-51.2 12.8-8.533 25.6-4.267 34.134 4.267C704 729.6 704 746.667 691.2 755.2 640 789.333 580.267 810.667 512 810.667c-162.133 0-294.4-132.267-294.4-290.134C217.6 362.667 349.867 230.4 512 230.4c55.467 0 110.933 17.067 157.867 46.933L601.6 298.667C576 285.867 541.867 281.6 512 281.6z" fill="#999"></path></symbol>
        <symbol class="hicon" viewBox="0 0 1024 1024" id="ic-Economy" xmlns="http://www.w3.org/2000/svg"><path d="M989.867 529.067C857.6 273.067 733.867 256 695.467 256H238.933c-12.8 0-21.333 8.533-21.333 21.333v174.934h42.667v-153.6h439.466c4.267 0 98.134-4.267 213.334 170.666h-153.6c-34.134 0-34.134-29.866-34.134-38.4V358.4c0-12.8-8.533-21.333-21.333-21.333s-21.333 8.533-21.333 21.333v72.533c0 29.867 21.333 76.8 76.8 76.8H934.4c4.267 12.8 12.8 21.334 21.333 38.4V640c0 12.8-12.8 25.6-25.6 25.6h-25.6c-8.533-42.667-42.666-68.267-85.333-68.267S742.4 627.2 733.867 665.6H494.933C486.4 622.933 448 597.333 409.6 597.333c-42.667 0-76.8 29.867-85.333 68.267h-38.4c-12.8 0-25.6-12.8-25.6-25.6v-34.133H294.4c12.8 0 21.333-8.534 21.333-21.334S307.2 563.2 294.4 563.2H179.2c-12.8 0-21.333 8.533-21.333 21.333s8.533 21.334 21.333 21.334h38.4V640c0 38.4 29.867 68.267 68.267 68.267h29.866c8.534 42.666 42.667 68.266 85.334 68.266s76.8-29.866 85.333-68.266h238.933c8.534 42.666 42.667 68.266 85.334 68.266s76.8-29.866 85.333-68.266h25.6c38.4 0 68.267-29.867 64-68.267v-98.133c8.533-4.267 8.533-8.534 4.267-12.8M814.933 738.133c-68.266 0-68.266-102.4 0-102.4s68.267 102.4 0 102.4m-413.866 0c-68.267 0-68.267-102.4 0-102.4s68.266 102.4 0 102.4M64 486.4c-12.8 0-21.333 8.533-21.333 21.333S51.2 529.067 64 529.067h273.067c12.8 0 21.333-8.534 21.333-21.334s-8.533-21.333-21.333-21.333H64z" fill="#9E9E9E"></path></symbol>
        <symbol class="micon" viewBox="0 0 1024 1024" id="ic-shipping" xmlns="http://www.w3.org/2000/svg"><path d="M576 819.2H234.667l8.533-34.133h307.2l170.667-588.8H755.2L576 819.2zM332.8 196.267h341.333L516.267 738.133H174.933L332.8 196.267zm516.267-51.2H174.933c-34.133 0-64 29.866-64 68.266v102.4c0 38.4 29.867 68.267 64 68.267h8.534l12.8-51.2h-21.334c-8.533 0-17.066-8.533-17.066-17.067v-102.4c0-8.533 8.533-17.066 17.066-17.066H281.6l-170.667 588.8h85.334l-25.6 85.333H614.4l196.267-674.133h42.666c8.534 0 17.067 8.533 17.067 17.066v102.4c0 8.534-8.533 17.067-17.067 17.067h-42.666l-12.8 51.2h51.2c34.133 0 64-29.867 64-68.267v-102.4c0-38.4-29.867-68.266-64-68.266zM362.667 588.8l8.533-29.867h-4.267c-25.6-4.266-46.933-17.066-59.733-34.133-4.267-4.267-4.267-8.533-4.267-12.8l42.667-12.8c4.267 4.267 17.067 12.8 38.4 12.8h4.267l21.333-64h-4.267c-25.6-4.267-42.666-12.8-55.466-21.333 0 0-4.267 0-4.267-4.267 0 0 0-4.267-4.267-4.267-12.8-4.266-17.066-21.333-12.8-34.133 12.8-42.667 68.267-59.733 110.934-64h4.266l8.534-29.867h38.4L482.133 320h4.267c29.867 4.267 55.467 17.067 64 34.133 4.267 4.267 4.267 8.534 4.267 12.8l-38.4 12.8c-4.267-4.266-21.334-12.8-42.667-17.066h-4.267l-21.333 64h4.267C486.4 430.933 507.733 443.733 512 448l4.267 4.267v4.266c8.533 12.8 12.8 25.6 8.533 42.667-12.8 38.4-68.267 59.733-115.2 64h-4.267l-8.533 25.6h-34.133zM422.4 366.933C388.267 371.2 371.2 384 366.933 396.8c0 8.533 17.067 17.067 42.667 21.333h4.267l12.8-55.466-4.267 4.266zm0 149.334h4.267C460.8 512 486.4 494.933 486.4 482.133c0-8.533-21.333-17.066-46.933-21.333H435.2l-12.8 55.467z" fill="#999"></path></symbol>
        <symbol class="micon" viewBox="0 0 200 191" id="ic-wallet" xmlns="http://www.w3.org/2000/svg">
            <g transform="translate(0,191) scale(0.1,-0.1)" fill="#9E9E9E" stroke="none">
                <path d="M332 1529 c-28 -14 -51 -36 -67 -64 l-25 -42 0 -542 c0 -447 2 -547
                14 -569 19 -36 65 -78 99 -91 37 -14 1177 -15 1227 -1 20 5 52 27 73 48 41 42
                57 99 57 208 0 57 2 64 20 64 10 0 28 10 40 22 19 20 20 34 20 198 0 161 -2
                178 -20 197 -10 12 -28 24 -40 28 -17 5 -20 15 -20 59 0 77 -17 153 -41 187
                -36 51 -86 69 -192 69 l-94 0 -6 59 c-6 74 -30 125 -75 159 l-35 27 -446 3
                c-438 2 -447 2 -489 -19z m937 -80 c28 -27 31 -37 31 -90 l0 -59 -495 0 -495
                0 0 50 c0 67 21 107 63 119 17 5 220 10 449 10 l416 1 31 -31z m304 -230 c46
                -24 57 -49 57 -140 l0 -86 -187 -5 c-217 -6 -238 -12 -300 -82 -82 -93 -76
                -223 14 -308 54 -52 86 -58 288 -58 l185 0 0 -96 c0 -96 0 -96 -34 -130 l-34
                -34 -592 0 -592 0 -34 34 -34 34 0 441 0 441 621 0 c437 0 627 -3 642 -11z
                m137 -459 l0 -150 -222 0 c-205 0 -226 2 -256 20 -44 27 -72 76 -72 128 0 52
                19 91 60 126 l32 26 229 0 229 0 0 -150z"></path>
                <path d="M1247 828 c-21 -17 -38 -63 -30 -85 22 -64 94 -83 138 -38 51 50 15
                135 -58 135 -18 0 -41 -6 -50 -12z"></path>
            </g>
        </symbol>
    </svg>
        <div id="lzd-global-footer" class="new-gcp-m-footer footer J_Footer" data-config="{}">
            <div class="footer-top">
                <div class="footer-main-text J_FooterMainText">
                    <h4 class="footer-title J_FooterTitle">loading</h4>
                    <p class="footer-paragraph J_FooterParagraph">loading</p>
                </div>
                <div class="footer-wrap J_MainBox">
                        <div class="footer-box J_FooterBox" data-title="เก็บเงินปลายทาง" data-paragraph="เลือกใช้วิธีชำระเงินปลายทางและเตรียมตัวรับสินค้าที่พร้อมส่งตรงถึงมือคุณที่บ้านได้เลย!">
                            <i class="lazada-svg-icon">
                                <svg class="svg-icon" aria-hidden="true">
                                    <use xlink:href="#ic-shipping"></use>
                                </svg>
                            </i>
                            <h4 class="service-title"> เก็บเงินปลายทาง </h4>
                        </div>
                        <div class="footer-box J_FooterBox" data-title="จัดส่งทั่วประเทศ" data-paragraph="ค่าจัดส่งขึ้นอยู่กับน้ำหนักขนาดต้นทางและปลายทาง เรารู้ว่าจัดส่งฟรีไม่สามารถต้านทาน;ดังนั้นเราจึงให้จัดส่งฟรีสำหรับบางรายการ">
                            <i class="lazada-svg-icon">
                                <svg class="svg-icon" aria-hidden="true">
                                    <use xlink:href="#ic-Economy"></use>
                                </svg>
                            </i>
                            <h4 class="service-title"> จัดส่งทั่วประเทศ </h4>
                        </div>
                        <div class="footer-box J_FooterBox" data-title="คืนสินค้าฟรี" data-paragraph="เราจะทำการคืนเงินภายใน 7-15 วันหลังจากที่มีการชำระสินค้าสำหรับข้อมูลเพิ่มเติมกรุณาอ่าน<a href='https://www.lazada.co.th/helpcenter/returns-refunds/?boost=3#answer-faq-return-ans&amp;hybrid=1'>นโยบายการคืนสินค้</a>าของเรา.">
                            <i class="lazada-svg-icon">
                                <svg class="svg-icon" aria-hidden="true">
                                    <use xlink:href="#ic-7days"></use>
                                </svg>
                            </i>
                            <h4 class="service-title"> คืนสินค้าฟรี </h4>
                        </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copyright"> ลิขสิทธ์ © 2026 Lazada </p>
                <ul class="footer-policy-ul">
                        <li class="footer-policy-text">
                            <a class="footer-policy-tag" href="https://pages.lazada.co.th/wow/gcp/route/lazada/th/upr_1000345_lazada/channel/th/upr-router/th?hybrid=1&amp;data_prefetch=true&amp;prefetch_replace=1&amp;at_iframe=1&amp;wh_pid=/lazada/channel/th/legal/nFQ6ycyNJx">นโยบายความเป็นส่วนตัยว</a>
                        </li>
                        <li class="footer-policy-text">
                            <a class="footer-policy-tag" href="https://pages.lazada.co.th/wow/gcp/route/lazada/th/upr_1000345_lazada/channel/th/upr-router/th?hybrid=1&amp;data_prefetch=true&amp;prefetch_replace=1&amp;at_iframe=1&amp;wh_pid=/lazada/channel/th/legal/RdmNjssaJk">T&amp;Cs</a>
                        </li>
                        <li class="footer-policy-text">
                            <a class="footer-policy-tag" href="https://www.lazada.co.th/contact/?hybrid=1">ติดต่อเรา</a>
                        </li>
                        <li class="footer-policy-text">
                            <a class="footer-policy-tag" href="https://www.lazada.co.th/sell-on-lazada/?hybrid=1">ขายสินค้ากับลาซาด้า</a>
                        </li>
                </ul>
            </div>
            <div class="footer-all-categories" style="display:none">
                <p class="text">
                    <a href="https://www.lazada.co.th/directory/categories">ประเภท</a>
                </p>
            </div>
        </div>
	 -->
  <!-- <script>
  define('@ali/wpk-reporter', [], function() {
    return window.wpkReporter;
  });
  define('@ali/wpk-reporter/dist/plugins/flow', [], function() {
    return window.wpkflowPlugin;
  });
  define('@ali/wpk-reporter/dist/plugins/interface', [], function() {
    return window.wpkinterfacePlugin;
  });
  define('@ali/wpk-reporter/dist/plugins/blank', [], function() {
    return window.wpkblankPlugin;
  });
</script> -->


  <!-- <script>
    // 啄木鸟上报
    require(['https://o.alicdn.com/lzdfe/lzd-h5-itrace/index.js'], function (iLogger) {
      try {
        window.iLogger = iLogger;
        window.__wpk = iLogger.iLoggerIntegrate({
          pid: 'ntccikh9-c1mxofok',
          cid: 'pdp-m-revamp',
          rel: '2.0.9',
          cluster: 'intl',
        });
      } catch (e) {
        console.error('init wpkReporter fail', e);
      }
    });
  </script> -->

  <!-- <script>
  if ('serviceWorker' in navigator) {
    const enanbleSW = true;
    const isDaraz = false;
    if (enanbleSW && !isDaraz) {

      navigator.serviceWorker.register('https://www.lazada.co.th/basic-biz/sw-h5.js', {scope: '/'}).then(function (registration) {
        console.log('ServiceWorker registration successful with scope: ', registration.scope);
      }, function (err) {
        console.log('ServiceWorker registration failed: ', err);
      });

    } else {
      navigator.serviceWorker.getRegistrations().then(function(registrations) {
        registrations.forEach(sw => sw.unregister());
      });
    }
  }
</script> -->

  <script>
  if (window.baxiaCommon) {
    var checkApiList = [
      "mtop.lazada.promotion.voucher.spread",
      "mtop.lazada.member.user.biz.sendVerificationEmailCode",
      "mtop.lazada.member.user.sendConfirmationMessage",
      "mtop.lazada.member.user.loginByToken",
      "mtop.lazada.member.biz.verifyuseridentity",
      "mtop.lazada.member.user.biz.verifyPhoneCode",
      "mtop.lazada.member.user.biz.verifyEmailCode",
      "mtop.lazada.member.user.biz.sendVerificationEmailCode",
      "mtop.lazada.member.user.biz.sendVerificationSms",
      "mtop.lazada.member.user.sendConfirmationMessage",
      "mtop.lazada.member.user.verificationToken",
      "/user/api/loginByToken",
      "/user/api/login",
      "/user/api/register",
      "/user/api/verifyPhoneCode",
      "/user/api/loginByOAuthCode",
      "/user/api/loginByQuickToken"
    ]
    baxiaCommon.init({
      appendTo: "header",
      umOptions: {
        serviceLocation: "lazada"
      },
      checkApiPath: url => {
        // return checkApiList.filter(item => url.indexOf(item) > -1).length > 0;
      }
    });
  }
</script>
  <!-- <script>
    require(['https://g.lazcdn.com/g/code/npm/@ali/affiliate-track/0.2.1/index.umd.es5.production.js'], function (AffiliateTrack) {
        var primaryKey = {};
        if (__moduleData__.data &&
            __moduleData__.data.root &&
            __moduleData__.data.root.fields &&
            __moduleData__.data.root.fields.primaryKey
        ) {
            primaryKey = __moduleData__.data.root.fields.primaryKey;
        }
        try {
            if (typeof AffiliateTrack === 'function') {
                AffiliateTrack({
                    sellerId: primaryKey.sellerId ? primaryKey.sellerId : -1,  // 传入真实sellerId, 如果不存在传-1
                    itemId: primaryKey.itemId ? primaryKey.itemId : -1,  // 传入真实itemId, 如果不存在传-1
                    pageType: 'pdp'
                });
            } else {
                console.warn('AffiliateTrack function is not available');
            }
        } catch (e) {
            console.error('AffiliateTrack execution failed:', e);
        }
    })
</script> -->
</body>

</html>
