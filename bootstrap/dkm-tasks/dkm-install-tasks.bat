@echo off
REM DKM Hub — pasang 2 tugas terjadwal: penjadwal Laravel + worker antrean (tiap 1 menit).
setlocal
set HERE=%~dp0

echo [1/2] Membuat tugas DKM-Hub-Scheduler ...
schtasks /create /f /tn "DKM-Hub-Scheduler" /sc minute /mo 1 /tr "wscript.exe \"%HERE%dkm-run-hidden.vbs\" \"%HERE%dkm-scheduler.bat\""

echo [2/2] Membuat tugas DKM-Hub-Queue ...
schtasks /create /f /tn "DKM-Hub-Queue" /sc minute /mo 1 /tr "wscript.exe \"%HERE%dkm-run-hidden.vbs\" \"%HERE%dkm-queue.bat\""

echo.
echo === Hasil ===
schtasks /query /tn "DKM-Hub-Scheduler" /fo LIST | findstr /i "TaskName Status Next"
schtasks /query /tn "DKM-Hub-Queue" /fo LIST | findstr /i "TaskName Status Next"
endlocal
