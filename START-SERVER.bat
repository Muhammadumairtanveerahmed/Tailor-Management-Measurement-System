@echo off
REM ============================================================
REM  TailorPro - local development server
REM  URL: http://localhost:8000
REM ============================================================
setlocal
set PHP_EXE=C:\xampp\php\php.exe
if not exist "%PHP_EXE%" set PHP_EXE=php

echo Starting TailorPro on http://localhost:8000
echo Press CTRL+C to stop.
"%PHP_EXE%" -S 0.0.0.0:8000 -t "%~dp0public" "%~dp0public\router.php"
pause
