@echo off
REM Starts the Welcome Display server for the whole LAN (TV box connects to http://<this PC IP>:8000)
cd /d "%~dp0"
php artisan serve --host=0.0.0.0 --port=8000
