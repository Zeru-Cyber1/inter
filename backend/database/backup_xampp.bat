@echo off
REM Database backup for XAMPP on Windows. Double-click it (or schedule it in Task Scheduler).
set BACKUPDIR=C:\interconnect_backups
if not exist "%BACKUPDIR%" mkdir "%BACKUPDIR%"
set STAMP=%date:~-4%-%date:~4,2%-%date:~7,2%
C:\xampp\mysql\bin\mysqldump.exe -uroot interconnect_db > "%BACKUPDIR%\interconnect_%STAMP%.sql"
echo Backup saved in %BACKUPDIR%
pause
