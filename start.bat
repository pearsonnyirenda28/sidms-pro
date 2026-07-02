@echo off
title SIDMS Pro - Startup Script
echo ================================================
echo    Starting SIDMS Pro Services
echo ================================================
echo.

:: Navigate to project directory
cd /d C:\xampp\htdocs\sidms-pro

:: 1. Start Laravel development server (accessible on network)
echo [1/5] Starting Laravel server on http://0.0.0.0:8000 ...
start "Laravel Server" cmd /k php artisan serve --host=0.0.0.0 --port=8000
timeout /t 2 /nobreak >nul

:: 2. Start Vite dev server (accessible on network, for hot reload)
echo [2/5] Starting Vite dev server on http://0.0.0.0:5173 ...
start "Vite Dev Server" cmd /k npm run dev -- --host
timeout /t 2 /nobreak >nul

:: 3. Start Reverb WebSocket server (real-time notifications + meeting alerts)
echo [3/5] Starting Reverb WebSocket server on port 8080 ...
start "Reverb WebSocket Server" cmd /k php artisan reverb:start --host=0.0.0.0
timeout /t 2 /nobreak >nul

:: 4. Start queue worker (using PM2 if available, otherwise Artisan)
echo [4/5] Starting queue worker (OCR processing) ...
where pm2 >nul 2>nul
if %errorlevel% equ 0 (
    echo Using PM2 to start worker...
    pm2 start ecosystem.config.cjs --only sidms-worker 2>nul || pm2 start sidms-worker
    pm2 save
) else (
    echo PM2 not found, using Artisan queue:work in a new window...
    start "Queue Worker" cmd /k php artisan queue:work --sleep=3 --tries=3
)
timeout /t 2 /nobreak >nul

:: 5. Optional: Build frontend assets once (uncomment if you prefer production build)
:: echo [5/5] Building frontend assets...
:: call npm run build
:: timeout /t 2 /nobreak >nul

echo.
echo ================================================
echo All services started!
echo.
echo Access SIDMS Pro from this machine:
echo   http://localhost:8000
echo.
echo Access from other devices on the same network:
echo   http://YOUR_IP_ADDRESS:8000
echo (Find your IP with 'ipconfig' or 'hostname -I')
echo.
echo To stop: close the command windows or press Ctrl+C in each.
echo ================================================
pause