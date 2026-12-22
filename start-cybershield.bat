@echo off
REM Double-click to start CyberShield. Close this window to stop the server.
cd /d "%~dp0"
echo Starting CyberShield at http://127.0.0.1:8000 ...
start "" http://127.0.0.1:8000
php artisan serve
pause
