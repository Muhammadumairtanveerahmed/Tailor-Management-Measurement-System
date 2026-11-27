@echo off
title Start TailorPro - Tailor Management System

cd /d C:\xampp\apache\bin

tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I "httpd.exe" >NUL
if %ERRORLEVEL% EQU 0 goto ALREADY_RUNNING

echo Starting Apache web server...
start "" httpd.exe
timeout /t 3 /nobreak >NUL

:ALREADY_RUNNING
echo Opening TailorPro website...
start "" http://localhost/tailor/public/
exit
