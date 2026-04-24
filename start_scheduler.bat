@echo off
title WISEWORDS Scheduler
echo Starting WISEWORDS Daily Scheduler...
echo Posts will be published at the time configured in Settings.
echo Press Ctrl+C to stop.
echo.
cd /d "%~dp0python"
python scheduler.py
pause
