@echo off
REM ============================================================
REM  TailorPro - local development server (run from any folder)
REM  URL: http://127.0.0.1:8000/
REM ============================================================
setlocal
set PHP_EXE=C:\xampp\php\php.exe
if not exist "%PHP_EXE%" set PHP_EXE=php

echo Starting TailorPro on http://127.0.0.1:8000/
echo Press CTRL+C to stop.
"%PHP_EXE%" -S 127.0.0.1:8000 -t "%~dp0..\public" "%~dp0router.php"
pause
