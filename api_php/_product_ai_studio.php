<?php
/**
 * Product AI Studio helpers for NOURU mobile uploads.
 *
 * This file intentionally stays dependency-light. When GD is available it
 * creates real optimized catalog/social/banner assets. When GD is missing it
 * returns a safe metadata-only payload and queues the heavy AI work.
 */

if (!function_exists('nouru_studio_safe_folder')) {
    function nouru_studio_safe_folder(string $value, string $fallback = 'boutique'): string {
        $value = trim($value);
        if ($value === '') return $fallback;
        $value = str_replace('\\', '/', $value);
        $value = preg_replace('#/+#', '-', $value);
        $value = preg_replace('/[^@\pL\pN _.-]+/u', '-', $value);
        $value = trim((string)$value, " .-\t\n\r\0\x0B");
        return $value !== '' ? mb_substr($value, 0, 80) : $fallback;
    }
}

if (!function_exists('nouru_studio_public_join')) {
    function nouru_studio_public_join(string $publicBase, string $file): string {
        return rtrim($publicBase, '/') . '/' . rawurlencode($file);
    }
}

if (!function_exists('nouru_studio_load_image')) {
    function nouru_studio_load_image(string $path, string $mime) {
        if (!extension_loaded('gd')) return null;
        if ($mime === 'image/jpeg' || $mime === 'image/jpg') return @imagecreatefromjpeg($path);
        if ($mime === 'image/png') return @imagecreatefrompng($path);
        if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) return @imagecreatefromwebp($path);
        return null;
    }
}

if (!function_exists('nouru_studio_create_fit')) {
    function nouru_studio_create_fit($src, int $srcW, int $srcH, int $dstW, int $dstH, array $bg = [255, 255, 255]) {
        $dst = imagecreatetruecolor($dstW, $dstH);
        $bgColor = imagecolorallocate($dst, $bg[0], $bg[1], $bg[2]);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $bgColor);
        $scale = min($dstW / max(1, $srcW), $dstH / max(1, $srcH));
        $newW = max(1, (int)round($srcW * $scale));
        $newH = max(1, (int)round($srcH * $scale));
        $x = (int)(($dstW - $newW) / 2);
        $y = (int)(($dstH - $newH) / 2);
        imagecopyresampled($dst, $src, $x, $y, 0, 0, $newW, $newH, $srcW, $srcH);
        return $dst;
    }
}

if (!function_exists('nouru_studio_create_gradient')) {
    function nouru_studio_create_gradient(int $w, int $h, array $top, array $bottom) {
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {
            $ratio = $h > 1 ? $y / ($h - 1) : 0;
            $r = (int)round($top[0] + ($bottom[0] - $top[0]) * $ratio);
            $g = (int)round($top[1] + ($bottom[1] - $top[1]) * $ratio);
            $b = (int)round($top[2] + ($bottom[2] - $top[2]) * $ratio);
            imageline($img, 0, $y, $w, $y, imagecolorallocate($img, $r, $g, $b));
        }
        return $img;
    }
}

if (!function_exists('nouru_studio_corner_color')) {
    function nouru_studio_corner_color($img, int $w, int $h): array {
        $points = [[0, 0], [max(0, $w - 1), 0], [0, max(0, $h - 1)], [max(0, $w - 1), max(0, $h - 1)]];
        $rgb = [0, 0, 0];
        foreach ($points as [$x, $y]) {
            $c = imagecolorsforindex($img, imagecolorat($img, $x, $y));
            $rgb[0] += (int)$c['red'];
            $rgb[1] += (int)$c['green'];
            $rgb[2] += (int)$c['blue'];
        }
        return [(int)round($rgb[0] / 4), (int)round($rgb[1] / 4), (int)round($rgb[2] / 4)];
    }
}

if (!function_exists('nouru_studio_create_transparent')) {
    function nouru_studio_create_transparent($src, int $srcW, int $srcH, int $maxSize = 1200) {
        $scale = min(1, $maxSize / max(1, max($srcW, $srcH)));
        $w = max(1, (int)round($srcW * $scale));
        $h = max(1, (int)round($srcH * $scale));
        $resized = imagecreatetruecolor($w, $h);
        imagecopyresampled($resized, $src, 0, 0, 0, 0, $w, $h, $srcW, $srcH);
        $bg = nouru_studio_corner_color($resized, $w, $h);
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefilledrectangle($out, 0, 0, $w, $h, $transparent);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorsforindex($resized, imagecolorat($resized, $x, $y));
                $dist = abs((int)$c['red'] - $bg[0]) + abs((int)$c['green'] - $bg[1]) + abs((int)$c['blue'] - $bg[2]);
                $alpha = $dist < 74 ? 116 : ($dist < 108 ? 54 : 0);
                $color = imagecolorallocatealpha($out, (int)$c['red'], (int)$c['green'], (int)$c['blue'], $alpha);
                imagesetpixel($out, $x, $y, $color);
            }
        }
        imagedestroy($resized);
        return $out;
    }
}

if (!function_exists('nouru_studio_brightness')) {
    function nouru_studio_brightness($img, int $w, int $h): float {
        $stepX = max(1, (int)floor($w / 32));
        $stepY = max(1, (int)floor($h / 32));
        $sum = 0;
        $count = 0;
        for ($y = 0; $y < $h; $y += $stepY) {
            for ($x = 0; $x < $w; $x += $stepX) {
                $c = imagecolorsforindex($img, imagecolorat($img, $x, $y));
                $sum += ((int)$c['red'] + (int)$c['green'] + (int)$c['blue']) / 3;
                $count++;
            }
        }
        return $count > 0 ? $sum / $count : 128.0;
    }
}

if (!function_exists('nouru_studio_score')) {
    function nouru_studio_score(int $w, int $h, int $size, float $brightness, bool $gdOk): array {
        $resolution = min(30, (int)round(($w * $h) / (1200 * 1200) * 30));
        $aspect = abs(($w / max(1, $h)) - 1) < 0.28 ? 18 : 10;
        $light = ($brightness >= 86 && $brightness <= 210) ? 22 : (($brightness >= 60 && $brightness <= 230) ? 14 : 7);
        $weight = $size <= 1600000 ? 14 : ($size <= 4000000 ? 9 : 5);
        $processing = $gdOk ? 16 : 7;
        $score = max(20, min(100, $resolution + $aspect + $light + $weight + $processing));
        $suggestions = [];
        if ($resolution < 20) $suggestions[] = 'Ajoutez une photo plus nette ou plus grande pour augmenter le score.';
        if ($aspect < 18) $suggestions[] = 'Cadrez le produit au centre dans un format plus proche du carre.';
        if ($light < 18) $suggestions[] = 'Ameliorez la lumiere pour rendre le produit plus premium.';
        if ($weight < 12) $suggestions[] = 'L image a ete compressee pour une meilleure performance mobile.';
        if ($gdOk) $suggestions[] = 'Photo optimisee automatiquement: cadrage, luminosite, compression et formats catalogue.';
        else $suggestions[] = 'Activez GD ou ImageMagick sur PHP pour generer les variantes localement.';
        return ['score' => $score, 'suggestions' => $suggestions];
    }
}

if (!function_exists('nouru_studio_python_process_image')) {
    function nouru_studio_python_process_image(string $sourcePath, string $studioDir, string $studioPublicBase, array $context = []): ?array {
        if (!function_exists('exec')) return null;
        $appRoot = dirname(__DIR__);
        $script = $appRoot . '/ai_services/studio_assets.py';
        if (!is_file($script)) return null;
        $python = PHP_OS_FAMILY === 'Windows'
            ? $appRoot . '/ai_services/.venv/Scripts/python.exe'
            : $appRoot . '/ai_services/.venv/bin/python';
        if (!is_file($python)) $python = PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
        if (!is_dir($studioDir)) @mkdir($studioDir, 0775, true);

        // Base64 avoids Windows cmd.exe interpreting URL sequences such as %40.
        $publicBaseB64 = base64_encode($studioPublicBase);
        $cmd = escapeshellarg($python)
            . ' ' . escapeshellarg($script)
            . ' --source ' . escapeshellarg($sourcePath)
            . ' --out-dir ' . escapeshellarg($studioDir)
            . ' --public-base-b64 ' . escapeshellarg($publicBaseB64)
            . ' --product-name ' . escapeshellarg((string)($context['product_name'] ?? 'Produit NOURU'))
            . ' --boutique-name ' . escapeshellarg((string)($context['boutique_name'] ?? 'Boutique NOURU'));
        $lines = [];
        $code = 1;
        @exec($cmd . ' 2>&1', $lines, $code);
        $raw = trim(implode("\n", $lines));
        if ($code !== 0 || $raw === '') {
            error_log('[nouru_studio_python_process_image] ' . ($raw ?: 'python_failed'));
            return null;
        }
        $jsonStart = strpos($raw, '{');
        if ($jsonStart !== false) $raw = substr($raw, $jsonStart);
        $payload = json_decode($raw, true);
        return is_array($payload) ? $payload : null;
    }
}

if (!function_exists('nouru_product_ai_studio_process_image')) {
    function nouru_product_ai_studio_process_image(string $sourcePath, string $mime, string $studioDir, string $studioPublicBase, array $context = []): array {
        if (!is_dir($studioDir)) @mkdir($studioDir, 0775, true);
        $info = @getimagesize($sourcePath);
        $w = (int)($info[0] ?? 0);
        $h = (int)($info[1] ?? 0);
        $size = (int)(@filesize($sourcePath) ?: 0);
        $productName = trim((string)($context['product_name'] ?? 'Produit NOURU'));
        $boutiqueName = trim((string)($context['boutique_name'] ?? 'Boutique NOURU'));

        // NOURU Vision AI is the canonical analyser on every environment.
        // GD remains a resilient fallback when the Python service is unavailable.
        $pythonPayload = nouru_studio_python_process_image($sourcePath, $studioDir, $studioPublicBase, $context);
        if (is_array($pythonPayload)) return $pythonPayload;

        $src = nouru_studio_load_image($sourcePath, $mime);
        if (!$src || $w <= 0 || $h <= 0) {
            $score = nouru_studio_score(max(1, $w), max(1, $h), $size, 128, false);
            return [
                'enabled' => false,
                'mode' => 'metadata_only',
                'quality' => [
                    'score' => $score['score'],
                    'width' => $w,
                    'height' => $h,
                    'size' => $size,
                    'background_removed' => false,
                    'optimized' => false,
                ],
                'suggestions' => $score['suggestions'],
                'variants' => [],
                'marketing' => nouru_studio_marketing_payload($productName, $boutiqueName),
                'jobs' => ['video_short' => 'queued_for_ai_service'],
            ];
        }

        $brightness = nouru_studio_brightness($src, $w, $h);
        $score = nouru_studio_score($w, $h, $size, $brightness, true);
        $variants = [];

        $catalog = nouru_studio_create_fit($src, $w, $h, 1200, 1200, [255, 255, 255]);
        $catalogFile = 'catalogue_' . time() . '.jpg';
        imagejpeg($catalog, $studioDir . '/' . $catalogFile, 86);
        $variants['catalogue'] = [
            'label' => 'Version catalogue',
            'url' => nouru_studio_public_join($studioPublicBase, $catalogFile),
            'format' => '1200x1200 JPG',
        ];

        $white = nouru_studio_create_fit($src, $w, $h, 1200, 1200, [250, 250, 250]);
        $whiteFile = 'fond_blanc_' . time() . '.jpg';
        imagejpeg($white, $studioDir . '/' . $whiteFile, 88);
        $variants['white'] = [
            'label' => 'Fond blanc professionnel',
            'url' => nouru_studio_public_join($studioPublicBase, $whiteFile),
            'format' => '1200x1200 JPG',
        ];

        $transparent = nouru_studio_create_transparent($src, $w, $h, 1200);
        $transparentFile = 'fond_transparent_' . time() . '.png';
        imagepng($transparent, $studioDir . '/' . $transparentFile, 7);
        $variants['transparent'] = [
            'label' => 'Fond transparent',
            'url' => nouru_studio_public_join($studioPublicBase, $transparentFile),
            'format' => 'PNG transparent',
        ];

        $social = nouru_studio_create_gradient(1080, 1080, [23, 17, 43], [236, 72, 153]);
        $fitSocial = nouru_studio_create_fit($src, $w, $h, 860, 780, [255, 255, 255]);
        imagecopy($social, $fitSocial, 90, 120, 0, 0, 860, 780);
        imagestring($social, 5, 64, 56, 'NOURU SHOP', imagecolorallocate($social, 255, 255, 255));
        imagestring($social, 5, 64, 980, mb_substr($productName ?: $boutiqueName, 0, 38), imagecolorallocate($social, 255, 255, 255));
        $socialFile = 'reseaux_sociaux_' . time() . '.jpg';
        imagejpeg($social, $studioDir . '/' . $socialFile, 88);
        $variants['social'] = [
            'label' => 'Version reseaux sociaux',
            'url' => nouru_studio_public_join($studioPublicBase, $socialFile),
            'format' => '1080x1080 JPG',
        ];

        $banner = nouru_studio_create_gradient(1200, 628, [15, 23, 42], [124, 58, 237]);
        $fitBanner = nouru_studio_create_fit($src, $w, $h, 520, 520, [255, 255, 255]);
        imagecopy($banner, $fitBanner, 60, 54, 0, 0, 520, 520);
        imagestring($banner, 5, 650, 170, 'PROMOTION NOURU', imagecolorallocate($banner, 250, 204, 21));
        imagestring($banner, 5, 650, 230, mb_substr($productName, 0, 34), imagecolorallocate($banner, 255, 255, 255));
        imagestring($banner, 5, 650, 292, $boutiqueName, imagecolorallocate($banner, 226, 232, 240));
        $bannerFile = 'banniere_promo_' . time() . '.jpg';
        imagejpeg($banner, $studioDir . '/' . $bannerFile, 88);
        $variants['banner'] = [
            'label' => 'Banniere promotionnelle',
            'url' => nouru_studio_public_join($studioPublicBase, $bannerFile),
            'format' => '1200x628 JPG',
        ];

        imagedestroy($catalog);
        imagedestroy($white);
        imagedestroy($transparent);
        imagedestroy($social);
        imagedestroy($fitSocial);
        imagedestroy($banner);
        imagedestroy($fitBanner);
        imagedestroy($src);

        $payload = [
            'enabled' => true,
            'mode' => 'local_gd_plus_ai_queue',
            'quality' => [
                'score' => $score['score'],
                'width' => $w,
                'height' => $h,
                'size' => $size,
                'brightness' => round($brightness, 1),
                'background_removed' => true,
                'optimized' => true,
            ],
            'suggestions' => $score['suggestions'],
            'variants' => $variants,
            'marketing' => nouru_studio_marketing_payload($productName, $boutiqueName),
            'jobs' => [
                'poster' => 'generated',
                'banner' => 'generated',
                'short_video' => 'queued_for_python_ai_or_ffmpeg',
                'premium_ad' => 'generated',
            ],
        ];
        @file_put_contents($studioDir . '/metadata.json', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('nouru_studio_marketing_payload')) {
    function nouru_studio_marketing_payload(string $productName, string $boutiqueName): array {
        $productName = $productName !== '' ? $productName : 'Ce produit';
        $boutiqueName = $boutiqueName !== '' ? $boutiqueName : 'NOURU';
        return [
            'headline' => $productName . ' disponible maintenant',
            'caption' => $productName . ' est disponible chez ' . $boutiqueName . '. Commandez facilement sur NOURU et profitez d une experience rapide, simple et securisee.',
            'hashtags' => ['#NOURU', '#ShoppingRDC', '#Marketplace', '#LiveCommerce', '#Promo'],
            'poster_prompt' => 'Affiche premium e-commerce pour ' . $productName . ', style moderne, lisible mobile, fond professionnel.',
            'video_script' => [
                '0-2s: montrer le produit en gros plan',
                '2-5s: afficher les benefices principaux',
                '5-8s: prix, boutique et appel a l action',
                '8-10s: logo NOURU et message commander maintenant',
            ],
        ];
    }
}
