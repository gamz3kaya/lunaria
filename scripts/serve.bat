@echo off
rem Siteyi yerelde calistirir (PHP yerlesik sunucusu). Cift tikla, sonra tarayicida http://localhost:8080 ac.
rem Kapatmak icin bu pencereyi kapat.
cd /d "%~dp0.."
"tools\php\php.exe" -S localhost:8080 -t public
