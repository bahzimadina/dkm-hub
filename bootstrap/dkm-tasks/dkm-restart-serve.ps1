# DKM Hub — restart `php artisan serve` (agar php.ini baru terbaca).
# Menampilkan proses php + command line, lalu menghentikan HANYA artisan serve.
$ErrorActionPreference = 'SilentlyContinue'

$proses = Get-CimInstance Win32_Process -Filter "Name='php.exe'"
Write-Output "=== Proses php.exe ==="
foreach ($p in $proses) {
    Write-Output ("PID {0} :: {1}" -f $p.ProcessId, $p.CommandLine)
}

foreach ($p in $proses) {
    if ($p.CommandLine -like '*artisan serve*') {
        Write-Output ("Menghentikan artisan serve PID {0}" -f $p.ProcessId)
        Stop-Process -Id $p.ProcessId -Force
    }
}

Start-Sleep -Seconds 2

$proj = 'C:\Users\margo\OneDrive\File_M\PKL\System Masjid\Project 1\DKM-HUB'
$php = 'C:\xampp\php\php.exe'
Write-Output "=== Menjalankan ulang artisan serve ==="
$proc = Start-Process -FilePath $php -ArgumentList @('artisan','serve','--host=127.0.0.1','--port=8000') `
    -WorkingDirectory $proj -WindowStyle Minimized -PassThru
Write-Output ("serve PID baru: {0}" -f $proc.Id)

Start-Sleep -Seconds 6
Write-Output "=== Proses php.exe setelah restart ==="
foreach ($p in (Get-CimInstance Win32_Process -Filter "Name='php.exe'")) {
    Write-Output ("PID {0} :: {1}" -f $p.ProcessId, $p.CommandLine)
}
