@echo off
REM First-time setup (and safe to re-run after every git pull) on the server.
REM Run it inside the site folder, e.g.  D:\www\laravel_site\pqmtv\setup-server.bat
REM   - creates .env from .env.example and an APP_KEY if missing
REM   - creates the SQLite database file (it is not in git) and runs the migrations
REM   - creates public\uploads\music (drop MP3 files there for the music library)

setlocal
cd /d "%~dp0"

if not exist vendor\autoload.php (
  call composer install --no-dev --optimize-autoloader
  if errorlevel 1 exit /b 1
)

if not exist .env (
  copy .env.example .env >nul
  echo Created .env - edit APP_URL, APP_ENV=production, APP_DEBUG=false and ADMIN_PASSWORD.
)
findstr /r /c:"^APP_KEY=base64:" .env >nul || php artisan key:generate --force

if not exist database\database.sqlite (
  type nul > database\database.sqlite
  echo Created database\database.sqlite
)
php artisan migrate --force
if errorlevel 1 exit /b 1

if not exist public\uploads\music mkdir public\uploads\music

php artisan config:clear >nul
php artisan view:clear >nul

findstr /r /c:"^ADMIN_PASSWORD=..*" .env >nul || (
  echo.
  echo WARNING: ADMIN_PASSWORD is empty in .env - the admin pages are open to anyone. Set it now.
)
echo.
echo Done. The web server account needs write access to: database\  storage\  bootstrap\cache\  public\uploads\
