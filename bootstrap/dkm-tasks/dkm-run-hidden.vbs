' DKM Hub — jalankan perintah tanpa jendela console (dipakai Task Scheduler).
' Pemakaian: wscript.exe dkm-run-hidden.vbs "C:\path\perintah.bat"
Set sh = CreateObject("WScript.Shell")
sh.Run """" & WScript.Arguments(0) & """", 0, False
