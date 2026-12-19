@echo off
REM DKM Hub — jalankan penjadwal Laravel (dipanggil Task Scheduler tiap 1 menit).
cd /d "%~dp0..\.."
"C:\xampp\php\php.exe" artisan schedule:run >> "storage\logs\scheduler.log" 2>&1
