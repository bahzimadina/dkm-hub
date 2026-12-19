<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

/**
 * OCR Service - Tesseract wrapper untuk ekstraksi teks dari bukti transfer
 * 
 * Requirements:
 * - Tesseract OCR harus terinstall dan tersedia di PATH
 * - PHP GD extension harus enabled untuk image preprocessing
 * 
 * @package App\Services
 */
class OcrService
{
    /**
     * Check apakah Tesseract tersedia
     */
    public function isTesseractAvailable(): bool
    {
        try {
            $output = [];
            $returnCode = 0;
            
            // Try common installation paths in order of priority:
            // 1. Config TESSERACT_PATH (from .env or config cache)
            // 2. System PATH
            // 3. Common installation directories
            $tesseractPaths = array_filter([
                config('services.tesseract.path'), // From config/services.php
                'tesseract', // From system PATH
                'C:\\Program Files\\Tesseract-OCR\\tesseract.exe', // Windows 64-bit
                'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe', // Windows 32-bit
                '/usr/bin/tesseract', // Linux
                '/usr/local/bin/tesseract', // macOS/Linux
                '/opt/homebrew/bin/tesseract', // macOS Homebrew (Apple Silicon)
            ]);
            
            foreach ($tesseractPaths as $path) {
                if ($this->testTesseractPath($path)) {
                    // Store working path for later use
                    $this->tesseractPath = $path;
                    return true;
                }
            }
            
            return false;
        } catch (\Exception $e) {
            Log::error('Failed to check Tesseract availability', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Test if tesseract is available at given path
     */
    private function testTesseractPath(string $path): bool
    {
        try {
            $output = [];
            $returnCode = 0;
            
            $command = DIRECTORY_SEPARATOR === '\\' 
                ? "\"$path\" --version 2>nul"
                : "$path --version 2>/dev/null";
            
            exec($command, $output, $returnCode);
            
            return $returnCode === 0 && !empty($output);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get tesseract executable path
     */
    private function getTesseractPath(): string
    {
        return $this->tesseractPath ?? 'tesseract';
    }

    private $tesseractPath = null;

    /**
     * Extract text dari image bukti transfer menggunakan Tesseract OCR
     * 
     * @param string $imagePath Path lengkap ke file image
     * @return array{success: bool, text: string|null, error: string|null, processing_time: float}
     */
    public function extractText(string $imagePath): array
    {
        $startTime = microtime(true);
        
        // Validate Tesseract availability
        if (!$this->isTesseractAvailable()) {
            return [
                'success' => false,
                'text' => null,
                'error' => 'Tesseract OCR not available. Please install Tesseract and ensure it is in system PATH.',
                'processing_time' => microtime(true) - $startTime,
            ];
        }

        // Validate image file exists
        if (!file_exists($imagePath)) {
            return [
                'success' => false,
                'text' => null,
                'error' => "Image file not found: {$imagePath}",
                'processing_time' => microtime(true) - $startTime,
            ];
        }

        // Validate file is readable image
        if (!$this->isValidImage($imagePath)) {
            return [
                'success' => false,
                'text' => null,
                'error' => 'Invalid or unreadable image file',
                'processing_time' => microtime(true) - $startTime,
            ];
        }

        try {
            // Preprocess image untuk improve OCR accuracy
            $preprocessedPath = $this->preprocessImage($imagePath);
            
            // Run Tesseract OCR
            // Using Indonesian + English language data
            $tesseractPath = $this->getTesseractPath();
            $command = sprintf(
                '%s %s stdout -l ind+eng --psm 6',
                DIRECTORY_SEPARATOR === '\\' ? "\"$tesseractPath\"" : escapeshellarg($tesseractPath),
                escapeshellarg($preprocessedPath ?? $imagePath)
            );
            
            $output = [];
            $returnCode = 0;
            exec($command . ' 2>&1', $output, $returnCode);
            
            // Clean up preprocessed temp file
            if ($preprocessedPath && $preprocessedPath !== $imagePath) {
                @unlink($preprocessedPath);
            }
            
            if ($returnCode !== 0) {
                Log::error('Tesseract OCR failed', [
                    'command' => $command,
                    'return_code' => $returnCode,
                    'output' => $output,
                ]);
                
                return [
                    'success' => false,
                    'text' => null,
                    'error' => 'OCR extraction failed: ' . implode("\n", $output),
                    'processing_time' => microtime(true) - $startTime,
                ];
            }
            
            $extractedText = implode("\n", $output);
            
            Log::info('OCR extraction successful', [
                'image' => basename($imagePath),
                'text_length' => strlen($extractedText),
                'processing_time' => microtime(true) - $startTime,
            ]);
            
            return [
                'success' => true,
                'text' => $extractedText,
                'error' => null,
                'processing_time' => microtime(true) - $startTime,
            ];
            
        } catch (\Exception $e) {
            Log::error('OCR Service exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return [
                'success' => false,
                'text' => null,
                'error' => 'OCR processing exception: ' . $e->getMessage(),
                'processing_time' => microtime(true) - $startTime,
            ];
        }
    }

    /**
     * Validate apakah file adalah image yang valid
     */
    private function isValidImage(string $path): bool
    {
        $imageInfo = @getimagesize($path);
        return $imageInfo !== false;
    }

    /**
     * Preprocess image untuk improve OCR accuracy
     * 
     * Preprocessing steps:
     * - Convert to grayscale
     * - Increase contrast
     * - Remove noise
     * 
     * @return string|null Path to preprocessed image, or null if preprocessing failed
     */
    private function preprocessImage(string $imagePath): ?string
    {
        // Check GD extension
        if (!extension_loaded('gd')) {
            Log::warning('GD extension not available, skipping image preprocessing');
            return null;
        }

        try {
            $imageInfo = getimagesize($imagePath);
            $mimeType = $imageInfo['mime'] ?? null;
            
            // Load image based on type
            $image = null;
            switch ($mimeType) {
                case 'image/jpeg':
                    $image = @imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $image = @imagecreatefrompng($imagePath);
                    break;
                case 'image/gif':
                    $image = @imagecreatefromgif($imagePath);
                    break;
                default:
                    Log::warning('Unsupported image type for preprocessing', ['mime' => $mimeType]);
                    return null;
            }
            
            if (!$image) {
                return null;
            }
            
            // Convert to grayscale
            imagefilter($image, IMG_FILTER_GRAYSCALE);
            
            // Increase contrast
            imagefilter($image, IMG_FILTER_CONTRAST, -20);
            
            // Save to temp file
            $tempPath = sys_get_temp_dir() . '/ocr_' . uniqid() . '.png';
            imagepng($image, $tempPath);
            imagedestroy($image);
            
            return $tempPath;
            
        } catch (\Exception $e) {
            Log::warning('Image preprocessing failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Parse transfer details dari OCR text
     * 
     * Expected patterns dalam bukti transfer:
     * - Nominal: Rp 500.752 atau Rp500.752 atau 500752
     * - Rekening tujuan: 1234567890 (10-16 digit)
     * - Waktu: 03/09/2026 14:30 atau 2026-09-03 14:30:00
     * - Nomor referensi: berbagai format (REF123456, TRX20260903...)
     * 
     * @param string $ocrText Raw OCR text
     * @return array{nominal: float|null, rekening: string|null, waktu: string|null, referensi: string|null}
     */
    public function parseTransferDetails(string $ocrText): array
    {
        return [
            'nominal' => $this->extractNominal($ocrText),
            'rekening' => $this->extractRekening($ocrText),
            'waktu' => $this->extractWaktu($ocrText),
            'referensi' => $this->extractReferensi($ocrText),
        ];
    }

    /**
     * Extract nominal dari OCR text
     */
    private function extractNominal(string $text): ?float
    {
        // Pattern: Rp 500.752 atau Rp500.752 atau 500,752 atau 500752
        // Look for numbers after "Rp" or "nominal" or standalone large numbers
        $patterns = [
            '/(?:Rp\.?\s*|nominal\s*:?\s*)([0-9]{1,3}(?:[.,][0-9]{3})*(?:[.,][0-9]{2})?)/i',
            '/\b([0-9]{5,})\b/', // Standalone 5+ digit numbers
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                // Clean the number: remove dots/commas used as thousand separators
                $cleaned = preg_replace('/[.,]/', '', $matches[1]);
                $nominal = (float) $cleaned;
                
                // Validate reasonable range (100 - 1 billion)
                if ($nominal >= 100 && $nominal <= 1000000000) {
                    return $nominal;
                }
            }
        }
        
        return null;
    }

    /**
     * Extract nomor rekening dari OCR text
     */
    private function extractRekening(string $text): ?string
    {
        // Pattern: 10-16 digit account numbers
        // Look for "rekening", "ke", "tujuan" followed by numbers
        if (preg_match('/(?:rekening|ke|tujuan|account)\s*:?\s*([0-9]{10,16})/i', $text, $matches)) {
            return $matches[1];
        }
        
        // Fallback: find any 10-16 digit sequence
        if (preg_match('/\b([0-9]{10,16})\b/', $text, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * Extract waktu transaksi dari OCR text
     */
    private function extractWaktu(string $text): ?string
    {
        // Pattern: DD/MM/YYYY HH:MM:SS atau YYYY-MM-DD HH:MM:SS
        $patterns = [
            '/(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}\s+\d{1,2}:\d{2}(?::\d{2})?)/',
            '/(\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}\s+\d{1,2}:\d{2}(?::\d{2})?)/',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                try {
                    $dateStr = $matches[1];
                    
                    // Try DD/MM/YYYY format first
                    $date = \DateTime::createFromFormat('d/m/Y H:i:s', $dateStr);
                    if (!$date) {
                        $date = \DateTime::createFromFormat('d/m/Y H:i', $dateStr);
                    }
                    // Try YYYY-MM-DD format
                    if (!$date) {
                        $date = \DateTime::createFromFormat('Y-m-d H:i:s', $dateStr);
                    }
                    if (!$date) {
                        $date = \DateTime::createFromFormat('Y-m-d H:i', $dateStr);
                    }
                    // Try DD-MM-YYYY format
                    if (!$date) {
                        $date = \DateTime::createFromFormat('d-m-Y H:i:s', $dateStr);
                    }
                    if (!$date) {
                        $date = \DateTime::createFromFormat('d-m-Y H:i', $dateStr);
                    }
                    
                    if ($date) {
                        return $date->format('Y-m-d H:i:s');
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        }
        
        return null;
    }

    /**
     * Extract nomor referensi dari OCR text
     */
    private function extractReferensi(string $text): ?string
    {
        // Pattern: REF, TRX, TRANS, followed by alphanumeric
        $patterns = [
            '/(?:ref(?:erensi)?|reference)\s*:?\s*([A-Z0-9\-]+)/i',
            '/(?:trx|trans(?:action)?)\s*:?\s*([A-Z0-9\-]+)/i',
            '/\b(REF[A-Z0-9\-]{6,})\b/i', // Format like REF123456
            '/\b(TRX[A-Z0-9\-]{6,})\b/i', // Format like TRX123456
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $ref = strtoupper(trim($matches[1]));
                // Validate: at least 6 characters
                if (strlen($ref) >= 6) {
                    return $ref;
                }
            }
        }
        
        return null;
    }
}
