<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Image Forensics Service - Deteksi indikasi manipulasi visual
 * 
 * CATATAN PENTING:
 * - Screenshot normal BUKAN fraud
 * - Threshold bersifat konservatif (false positive lebih buruk dari false negative)
 * - Hasil adalah HEURISTIC, bukan bukti pasti
 * - Threshold teknis BUKAN requirement PRD
 * 
 * Requirements:
 * - PHP GD extension untuk EXIF reading
 * - PHP Imagick extension (optional) untuk advanced ELA
 * 
 * @package App\Services
 */
class ImageForensicsService
{
    /**
     * Analyze image untuk indikasi manipulasi visual
     * 
     * Returns decision levels:
     * - 'passed': No anomaly detected, proceed with verification
     * - 'warning': Anomaly detected but inconclusive, manual review recommended
     * - 'strong_manipulation': Strong indication of manipulation, reject
     * 
     * @param string $imagePath Path lengkap ke file image
     * @return array{
     *   decision: string,
     *   is_screenshot: bool,
     *   exif_data: array|null,
     *   anomaly_score: float,
     *   anomaly_details: array,
     *   processing_time: float
     * }
     */
    public function analyzeImage(string $imagePath): array
    {
        $startTime = microtime(true);
        
        if (!file_exists($imagePath)) {
            return [
                'decision' => 'warning',
                'is_screenshot' => false,
                'exif_data' => null,
                'anomaly_score' => 0,
                'anomaly_details' => ['error' => 'File not found'],
                'processing_time' => microtime(true) - $startTime,
            ];
        }

        $exifData = $this->extractExifData($imagePath);
        $isScreenshot = $this->isScreenshot($imagePath, $exifData);
        $anomalyScore = 0;
        $anomalyDetails = [];

        // Check 1: EXIF anomalies
        $exifAnomalies = $this->checkExifAnomalies($exifData);
        if (!empty($exifAnomalies)) {
            $anomalyScore += 0.2; // 20% weight for EXIF issues
            $anomalyDetails['exif_anomalies'] = $exifAnomalies;
        }

        // Check 2: Image metadata consistency
        $metadataAnomalies = $this->checkMetadataConsistency($imagePath, $exifData);
        if (!empty($metadataAnomalies)) {
            $anomalyScore += 0.15; // 15% weight
            $anomalyDetails['metadata_anomalies'] = $metadataAnomalies;
        }

        // Check 3: Error Level Analysis (ELA) - if GD available
        if (extension_loaded('gd')) {
            $elaResult = $this->performELA($imagePath);
            if ($elaResult['anomaly_detected']) {
                $anomalyScore += 0.35; // 35% weight for ELA
                $anomalyDetails['ela_anomaly'] = $elaResult['details'];
            }
        } else {
            Log::warning('GD extension not available, skipping ELA analysis');
            $anomalyDetails['ela_skipped'] = 'GD extension not available';
        }

        // Decision logic (conservative thresholds)
        $decision = 'passed';
        
        if ($anomalyScore >= 0.7) {
            // Strong indication: multiple high-confidence anomalies
            $decision = 'strong_manipulation';
        } elseif ($anomalyScore >= 0.35) {
            // Moderate indication: needs manual review
            $decision = 'warning';
        }
        
        // EXCEPTION: Screenshot normal BUKAN fraud
        // Jangan reject hanya karena screenshot
        if ($isScreenshot && $decision === 'strong_manipulation' && $anomalyScore < 0.8) {
            $decision = 'warning';
            $anomalyDetails['screenshot_exemption'] = 'Screenshot detected, lowering confidence';
        }

        Log::info('Image forensics analysis completed', [
            'file' => basename($imagePath),
            'decision' => $decision,
            'is_screenshot' => $isScreenshot,
            'anomaly_score' => $anomalyScore,
            'processing_time' => microtime(true) - $startTime,
        ]);

        return [
            'decision' => $decision,
            'is_screenshot' => $isScreenshot,
            'exif_data' => $exifData,
            'anomaly_score' => round($anomalyScore, 2),
            'anomaly_details' => $anomalyDetails,
            'processing_time' => microtime(true) - $startTime,
        ];
    }

    /**
     * Extract EXIF data dari image
     */
    private function extractExifData(string $imagePath): ?array
    {
        if (!function_exists('exif_read_data')) {
            return null;
        }

        try {
            $exif = @exif_read_data($imagePath, null, true);
            return $exif ?: null;
        } catch (\Exception $e) {
            Log::debug('Failed to read EXIF data', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Detect apakah image adalah screenshot
     */
    private function isScreenshot(string $imagePath, ?array $exifData): bool
    {
        // Check filename patterns
        $filename = basename($imagePath);
        $screenshotPatterns = [
            '/screenshot/i',
            '/screen[_\-]?shot/i',
            '/scr[0-9]{8}/i',
            '/capture/i',
            '/snap/i',
        ];
        
        foreach ($screenshotPatterns as $pattern) {
            if (preg_match($pattern, $filename)) {
                return true;
            }
        }

        // Check EXIF software field
        if ($exifData && isset($exifData['IFD0']['Software'])) {
            $software = strtolower($exifData['IFD0']['Software']);
            $screenshotSoftware = ['snagit', 'greenshot', 'lightshot', 'screenshot', 'screenpresso'];
            
            foreach ($screenshotSoftware as $tool) {
                if (strpos($software, $tool) !== false) {
                    return true;
                }
            }
        }

        // Check image dimensions (common screen resolutions)
        $imageInfo = @getimagesize($imagePath);
        if ($imageInfo) {
            $width = $imageInfo[0];
            $height = $imageInfo[1];
            
            // Common screen resolutions
            $commonResolutions = [
                [1920, 1080], [1366, 768], [1440, 900], [1536, 864],
                [1280, 720], [2560, 1440], [3840, 2160],
            ];
            
            foreach ($commonResolutions as [$resWidth, $resHeight]) {
                if (abs($width - $resWidth) < 50 && abs($height - $resHeight) < 50) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check EXIF data untuk anomalies
     */
    private function checkExifAnomalies(?array $exifData): array
    {
        $anomalies = [];

        if (!$exifData) {
            // Missing EXIF bukan anomaly (banyak editing software strip EXIF)
            return $anomalies;
        }

        // Check for inconsistent timestamps
        if (isset($exifData['EXIF']['DateTimeOriginal']) && isset($exifData['FILE']['FileDateTime'])) {
            $originalTime = strtotime($exifData['EXIF']['DateTimeOriginal']);
            $fileTime = $exifData['FILE']['FileDateTime'];
            
            // If file modified BEFORE original capture, possible manipulation
            if ($fileTime < $originalTime - 86400) { // 1 day tolerance
                $anomalies[] = 'File timestamp predates original capture time';
            }
        }

        // Check for suspicious software
        if (isset($exifData['IFD0']['Software'])) {
            $software = strtolower($exifData['IFD0']['Software']);
            $editingSoftware = ['photoshop', 'gimp', 'paint.net', 'pixlr'];
            
            foreach ($editingSoftware as $editor) {
                if (strpos($software, $editor) !== false) {
                    // NOT an anomaly by itself, just note it
                    // Many legitimate bukti transfer are edited (crop, brightness)
                    break;
                }
            }
        }

        return $anomalies;
    }

    /**
     * Check metadata consistency
     */
    private function checkMetadataConsistency(string $imagePath, ?array $exifData): array
    {
        $anomalies = [];

        $imageInfo = @getimagesize($imagePath);
        if (!$imageInfo) {
            return ['Cannot read image dimensions'];
        }

        // Check aspect ratio extremes (very stretched/squashed images)
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $aspectRatio = $width / $height;
        
        if ($aspectRatio < 0.3 || $aspectRatio > 3.5) {
            $anomalies[] = sprintf('Unusual aspect ratio: %.2f', $aspectRatio);
        }

        // Check file size vs dimensions (extremely small file for large dimensions = heavy compression)
        $fileSize = filesize($imagePath);
        $pixelCount = $width * $height;
        $bytesPerPixel = $fileSize / $pixelCount;
        
        if ($bytesPerPixel < 0.05) {
            // Extreme compression might hide artifacts
            $anomalies[] = sprintf('Very high compression detected (%.4f bytes/pixel)', $bytesPerPixel);
        }

        return $anomalies;
    }

    /**
     * Perform Error Level Analysis (ELA)
     * 
     * ELA dapat mendeteksi area yang di-edit dengan membandingkan compression levels.
     * Threshold disesuaikan konservatif.
     */
    private function performELA(string $imagePath): array
    {
        if (!extension_loaded('gd')) {
            return ['anomaly_detected' => false, 'details' => 'GD not available'];
        }

        try {
            $imageInfo = getimagesize($imagePath);
            $mimeType = $imageInfo['mime'] ?? null;

            // Load original image
            $original = null;
            switch ($mimeType) {
                case 'image/jpeg':
                    $original = @imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    // Convert PNG to JPEG for ELA (PNG lossless, ELA needs JPEG artifacts)
                    $original = @imagecreatefrompng($imagePath);
                    break;
                default:
                    return ['anomaly_detected' => false, 'details' => 'Unsupported format for ELA'];
            }

            if (!$original) {
                return ['anomaly_detected' => false, 'details' => 'Cannot load image'];
            }

            // Re-compress at known quality level (95%)
            $tempPath = sys_get_temp_dir() . '/ela_' . uniqid() . '.jpg';
            imagejpeg($original, $tempPath, 95);
            
            $recompressed = @imagecreatefromjpeg($tempPath);
            @unlink($tempPath);

            if (!$recompressed) {
                imagedestroy($original);
                return ['anomaly_detected' => false, 'details' => 'ELA processing failed'];
            }

            // Calculate pixel differences
            $width = imagesx($original);
            $height = imagesy($original);
            $totalDiff = 0;
            $maxDiff = 0;
            $pixelCount = 0;

            for ($y = 0; $y < $height; $y += 5) { // Sample every 5th pixel for performance
                for ($x = 0; $x < $width; $x += 5) {
                    $origColor = imagecolorat($original, $x, $y);
                    $recompColor = imagecolorat($recompressed, $x, $y);

                    $origR = ($origColor >> 16) & 0xFF;
                    $origG = ($origColor >> 8) & 0xFF;
                    $origB = $origColor & 0xFF;

                    $recompR = ($recompColor >> 16) & 0xFF;
                    $recompG = ($recompColor >> 8) & 0xFF;
                    $recompB = $recompColor & 0xFF;

                    $diff = abs($origR - $recompR) + abs($origG - $recompG) + abs($origB - $recompB);
                    $totalDiff += $diff;
                    $maxDiff = max($maxDiff, $diff);
                    $pixelCount++;
                }
            }

            imagedestroy($original);
            imagedestroy($recompressed);

            $avgDiff = $pixelCount > 0 ? $totalDiff / $pixelCount : 0;

            // Conservative thresholds (higher = more anomaly)
            // Avg diff > 20 AND max diff > 100 indicates possible manipulation
            $anomalyDetected = ($avgDiff > 20 && $maxDiff > 100);

            return [
                'anomaly_detected' => $anomalyDetected,
                'details' => sprintf(
                    'ELA: avg_diff=%.2f, max_diff=%d (threshold: avg>20 AND max>100)',
                    $avgDiff,
                    $maxDiff
                ),
            ];

        } catch (\Exception $e) {
            Log::warning('ELA analysis failed', ['error' => $e->getMessage()]);
            return ['anomaly_detected' => false, 'details' => 'ELA exception: ' . $e->getMessage()];
        }
    }
}
