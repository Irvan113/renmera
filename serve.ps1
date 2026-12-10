$phpPath = "C:\Users\Irvan\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"
$nodePath = "C:\Program Files\nodejs"
$env:Path = "$phpPath;$nodePath;" + $env:Path

Set-Location "C:\Users\Irvan\.gemini\antigravity\scratch\camera-rental"
Write-Output "Starting server on http://127.0.0.1:8000..."
& "$phpPath\php.exe" artisan serve --host=127.0.0.1 --port=8000
