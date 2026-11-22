@echo off
REM ===== Setup daily backup task (run once at the client PC) =====
REM Creates a Windows scheduled task that runs backup.bat every day at 14:00.
REM If the PC was off at 14:00, it runs as soon as the PC is on.
REM If it fails (e.g. MySQL not running), it retries 3 times every 10 minutes.

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$action = New-ScheduledTaskAction -Execute '%~dp0backup.bat';" ^
  "$trigger = New-ScheduledTaskTrigger -Daily -At 14:00;" ^
  "$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 10);" ^
  "Register-ScheduledTask -TaskName 'CarRental Daily Backup' -Action $action -Trigger $trigger -Settings $settings -Force | Out-Null;" ^
  "Write-Host 'OK: Daily backup task created (14:00).'"

pause
