@echo off
title WISEWORDS — Setup
echo ============================================
echo   WISEWORDS AI Post Generator — Setup
echo ============================================
echo.

:: Check Python
python --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Python not found. Please install Python 3.9+ from https://python.org
    pause
    exit /b 1
)
echo [OK] Python found:
python --version

echo.
echo Installing Python dependencies...
cd /d "%~dp0python"
pip install -r requirements.txt
if %errorlevel% neq 0 (
    echo [ERROR] pip install failed. Make sure pip is available.
    pause
    exit /b 1
)

echo.
echo Creating required directories...
if not exist "%~dp0output\posts"  mkdir "%~dp0output\posts"
if not exist "%~dp0logs"          mkdir "%~dp0logs"
if not exist "%~dp0assets\fonts"  mkdir "%~dp0assets\fonts"

echo.
echo ============================================
echo   Setup complete!
echo.
echo   Next steps:
echo   1. Open http://localhost/pgenerator/ in your browser
echo   2. Go to Settings and enter your API keys
echo   3. Go to Setup Guide for detailed instructions
echo   4. Click "Generate & Publish Now" to test
echo ============================================
echo.
pause
