<?php

namespace App\Services;

use App\Models\TransaksiTransfer;
use Illuminate\Support\Facades\Cache;

class KodeUnikGenerator
{
    /**
     * Generate kode unik 3 digit yang unique among pending transactions
     * Using Cache Lock for concurrency safety
     * 
     * NOTE: This method only generates and reserves the code.
     * The caller MUST create TransaksiTransfer within a DB transaction
     * immediately after calling this method to prevent race conditions.
     * 
     * @param int $maxRetries Maximum retry attempts
     * @return string Kode unik 3 digit (001-999)
     * @throws \RuntimeException if pool exhausted or timeout
     */
    public function generate(int $maxRetries = 10): string
    {
        // Atomic lock for 10 seconds
        $lock = Cache::lock('kode_unik_generation', 10);
        
        try {
            // Wait up to 5 seconds to acquire lock
            $lock->block(5);
            
            // Inside lock: safe to check and generate
            for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
                $kodeUnik = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
                
                // Check uniqueness among ACTIVE (pending) transactions only
                // Completed transactions (terverifikasi/ditolak) do not block codes
                $exists = TransaksiTransfer::where('kode_unik', $kodeUnik)
                    ->where('status_verifikasi', 'pending')
                    ->exists();
                
                if (!$exists) {
                    return $kodeUnik;
                }
                
                // Collision detected, retry with small random delay
                usleep(rand(10000, 50000)); // 10-50ms
            }
            
            // Max retries exceeded - pool likely exhausted
            throw new \RuntimeException(
                'Tidak dapat menghasilkan kode unik setelah ' . $maxRetries . ' percobaan. ' .
                'Pool kode transaksi pending mungkin penuh. Silakan coba beberapa saat lagi.'
            );
            
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            throw new \RuntimeException(
                'Timeout saat generate kode unik (sistem sibuk). Silakan coba beberapa saat lagi.'
            );
        } finally {
            optional($lock)->release();
        }
    }
    
    /**
     * Generate kode unik AND create TransaksiTransfer atomically
     * This is the SAFE method that prevents race conditions
     * 
     * @param array $attributes TransaksiTransfer attributes
     * @param int $maxRetries Maximum retry attempts
     * @return TransaksiTransfer
     * @throws \RuntimeException if pool exhausted or timeout
     */
    public function generateAndCreate(array $attributes, int $maxRetries = 10): TransaksiTransfer
    {
        // Atomic lock for 10 seconds
        $lock = Cache::lock('kode_unik_generation', 10);
        
        try {
            // Wait up to 5 seconds to acquire lock
            $lock->block(5);
            
            // Inside lock: safe to check, generate, AND create
            for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
                $kodeUnik = str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
                
                // Check uniqueness among ACTIVE (pending) transactions only
                $exists = TransaksiTransfer::where('kode_unik', $kodeUnik)
                    ->where('status_verifikasi', 'pending')
                    ->exists();
                
                if (!$exists) {
                    // Create immediately while still holding lock
                    $attributes['kode_unik'] = $kodeUnik;
                    return TransaksiTransfer::create($attributes);
                }
                
                // Collision detected, retry with small random delay
                usleep(rand(10000, 50000)); // 10-50ms
            }
            
            // Max retries exceeded - pool likely exhausted
            throw new \RuntimeException(
                'Tidak dapat menghasilkan kode unik setelah ' . $maxRetries . ' percobaan. ' .
                'Pool kode transaksi pending mungkin penuh. Silakan coba beberapa saat lagi.'
            );
            
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
            throw new \RuntimeException(
                'Timeout saat generate kode unik (sistem sibuk). Silakan coba beberapa saat lagi.'
            );
        } finally {
            optional($lock)->release();
        }
    }
    
    /**
     * Get available pool size
     * 
     * @return int Number of available codes (0-999)
     */
    public function getAvailablePoolSize(): int
    {
        $usedCount = TransaksiTransfer::where('status_verifikasi', 'pending')
            ->distinct('kode_unik')
            ->count('kode_unik');
        
        return 999 - $usedCount;
    }
}
