@echo off
cd /d "%~dp0"

for /f "usebackq delims=" %%E in (`php -r "echo dirname(PHP_BINARY) . '\\ext';"`) do set "PHP_EXT=%%E"

echo.
echo Employee Burnout System
echo   Open: http://localhost:8000/login.php
echo   Stop: Ctrl+C
echo.

php -d "extension_dir=%PHP_EXT%" -d extension=mysqli -d extension=pdo_mysql ^
  -c "%~dp0php.ini" -S localhost:8000 -t "%~dp0"
