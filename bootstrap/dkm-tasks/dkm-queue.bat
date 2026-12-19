@echo off
REM DKM Hub — proses antrean WhatsApp tiap 1 menit, berhenti saat kosong.
REM PENTING: job broadcast masuk queue 'whatsapp' (bukan 'default'), jadi
REM --queue wajib disebut — kalau tidak, job menumpuk selamanya.
cd /d "%~dp0..\.."
echo [%date% %time%] --- queue:work start --- >> "storage\logs\queue.log"
"C:\xampp\php\php.exe" artisan queue:work --queue=whatsapp,default --stop-when-empty --tries=3 --timeout=60 >> "storage\logs\queue.log" 2>&1
echo [%date% %time%] --- queue:work selesai (exit %ERRORLEVEL%) --- >> "storage\logs\queue.log"
