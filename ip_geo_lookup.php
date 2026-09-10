<?php
function geo_lookup($ip) {
    // Ensure filepath uses directory separator
    $file = __DIR__ . '/IP2LOCATION-LITE-DB11.CSV';

    // Basic validation
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return ['country' => 'Unknown', 'city' => 'Unknown', 'continent' => 'Unknown', 'isp' => 'Unknown'];
    }

    // If IP is private/reserved (localhost, RFC1918), return a Local result
    // FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE returns false for private/reserved
    $is_public = (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    if (!$is_public) {
        return ['country' => 'Local', 'city' => 'Local', 'continent' => 'Local', 'isp' => 'Local'];
    }

    // Convert ip to unsigned long representation (works for IPv4)
    $ipLong = sprintf('%u', ip2long($ip));

    // Use a simple per-request cache to avoid opening the file repeatedly
    static $cache = [];
    if (isset($cache[$ipLong])) return $cache[$ipLong];

    if (!is_readable($file)) {
        // Try lowercase variant (some systems/filesystems)
        $fileAlt = __DIR__ . '/IP2LOCATION-LITE-DB11.csv';
        if (is_readable($fileAlt)) {
            $file = $fileAlt;
        } else {
            // log missing file for debugging
            @file_put_contents(__DIR__ . '/analytics_debug.log', date('c') . " IP_GEO_FILE_MISSING tried={$file},alt={$fileAlt}\n", FILE_APPEND);
            return ['country' => 'Unknown', 'city' => 'Unknown', 'continent' => 'Unknown', 'isp' => 'Unknown'];
        }
    }

    $handle = fopen($file, 'r');
    if (!$handle) return ['country' => 'Unknown', 'city' => 'Unknown', 'continent' => 'Unknown', 'isp' => 'Unknown'];

    while (($data = fgetcsv($handle)) !== FALSE) {
        // Some CSVs may have headers or unexpected columns; guard with count checks
        if (count($data) < 5) continue;

        // Typical DB11 format: start_ip_num, end_ip_num, country_code, region, city
        $start = trim($data[0]);
        $end = trim($data[1]);
        $country = trim($data[2]);
        $region = trim($data[3] ?? '');
        $city = trim($data[4] ?? '');

        // Skip header rows where start is non-numeric
        if (!is_numeric($start) || !is_numeric($end)) continue;

        // Compare as floats/strings to avoid 32-bit signed issues
        if ($ipLong >= (float)$start && $ipLong <= (float)$end) {
            fclose($handle);

            // Simple continent mapping from country code
            $country_up = strtoupper($country);
            // Normalize CSV placeholder values
            if ($country_up === '-' || $country_up === '0' || $country_up === 'N/A') $country_up = '';
            if ($city === '-' || $city === '0' || $city === 'N/A') $city = '';
            $continent = 'Unknown';
            $europe = ['FR','BE','DE','IT','ES','GB','NL','PT','SE'];
            $africa = ['CD','ZA','NG','KE','CM'];
            $asia = ['CN','JP','IN','SG','AE','VN'];
            $north = ['US','CA','MX'];
            if (in_array($country_up, $europe)) $continent = 'Europe';
            elseif (in_array($country_up, $africa)) $continent = 'Africa';
            elseif (in_array($country_up, $asia)) $continent = 'Asia';
            elseif (in_array($country_up, $north)) $continent = 'North America';

            $result = [
                'country'   => $country_up ?: 'Unknown',
                'city'      => $city ?: 'Unknown',
                'continent' => $continent,
                'isp'       => 'Unknown'
            ];

            $cache[$ipLong] = $result;
            return $result;
        }
    }

    fclose($handle);
    $res = ['country' => 'Unknown', 'city' => 'Unknown', 'continent' => 'Unknown', 'isp' => 'Unknown'];

    // If CSV lookup failed, try a lightweight external API fallback (cached)
    // Cache directory
    $cacheDir = __DIR__ . '/geo_cache';
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
    $cacheFile = $cacheDir . '/' . $ipLong . '.json';

    // Use cache if fresh (7 days)
    if (is_readable($cacheFile) && (time() - filemtime($cacheFile) < 7 * 24 * 3600)) {
        $json = @file_get_contents($cacheFile);
        if ($json) {
            $data = json_decode($json, true);
            if (is_array($data) && !empty($data['country'])) {
                $cache[$ipLong] = $data;
                return $data;
            }
        }
    }

    // Perform external lookup with short timeout (ipapi.co)
    $apiUrl = 'https://ipapi.co/' . urlencode($ip) . '/json/';
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    curl_setopt($ch, CURLOPT_USERAGENT, 'EVANTO-GeoLookup/1.0');
    $body = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body && $httpCode === 200) {
        $d = json_decode($body, true);
        if (is_array($d)) {
            $countryCode = strtoupper($d['country_code'] ?? ($d['country'] ?? ''));
            $city = $d['city'] ?? ($d['region'] ?? '');
            // Simple continent guess by country code
            $continent = 'Unknown';
            $europe = ['FR','BE','DE','IT','ES','GB','NL','PT','SE'];
            $africa = ['CD','ZA','NG','KE','CM'];
            $asia = ['CN','JP','IN','SG','AE','VN'];
            $north = ['US','CA','MX'];
            if (in_array($countryCode, $europe)) $continent = 'Europe';
            elseif (in_array($countryCode, $africa)) $continent = 'Africa';
            elseif (in_array($countryCode, $asia)) $continent = 'Asia';
            elseif (in_array($countryCode, $north)) $continent = 'North America';

            $res = [
                'country' => $countryCode ?: 'Unknown',
                'city' => $city ?: 'Unknown',
                'continent' => $continent,
                'isp' => $d['org'] ?? 'Unknown'
            ];

            // write cache (best-effort)
            @file_put_contents($cacheFile, json_encode($res));
            $cache[$ipLong] = $res;
            return $res;
        }
    }

    // log when external API didn't provide country for diagnostics
    @file_put_contents(__DIR__ . '/analytics_debug.log', date('c') . " IP_GEO_API_NO_DATA ip={$ip} httpCode={$httpCode} body=" . substr(($body?:''),0,500) . "\n", FILE_APPEND);

    $cache[$ipLong] = $res;
    return $res;
}
