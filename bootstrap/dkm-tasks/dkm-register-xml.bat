@echo off
REM DKM Hub — daftarkan ulang 2 tugas terjadwal dari definisi XML (kokoh: IgnoreNew + batas 5 menit).
setlocal
set HERE=%~dp0

echo [1/2] DKM-Hub-Scheduler ...
schtasks /create /f /tn "DKM-Hub-Scheduler" /xml "%HERE%task-scheduler16.xml"

echo [2/2] DKM-Hub-Queue ...
schtasks /create /f /tn "DKM-Hub-Queue" /xml "%HERE%task-queue16.xml"

echo.
echo === Hasil ===
schtasks /query /tn "DKM-Hub-Scheduler" /fo LIST | findstr /i "TaskName Status Next"
schtasks /query /tn "DKM-Hub-Queue" /fo LIST | findstr /i "TaskName Status Next"
endlocal
