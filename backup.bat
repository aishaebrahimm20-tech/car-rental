@echo off
REM ===== Daily database backup - Car Rental System =====
REM Run daily by Windows Task Scheduler. Output goes to storage\logs\backup.log

cd /d "%~dp0"
C:\xampp\php\php.exe artisan backup:run >> storage\logs\backup.log 2>&1
