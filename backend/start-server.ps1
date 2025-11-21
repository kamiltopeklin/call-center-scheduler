# Start Backend Server Script
# This script starts the PHP built-in server for development

Write-Host "🚀 Starting Call Center Scheduling Backend Server..." -ForegroundColor Cyan
Write-Host ""

# Check if PHP is installed
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "❌ PHP is not installed. Please install PHP 8.1+ first." -ForegroundColor Red
    exit 1
}

# Check if we're in the backend directory
if (-not (Test-Path "public/index.php")) {
    Write-Host "❌ Please run this script from the backend directory." -ForegroundColor Red
    Write-Host "   Current directory: $(Get-Location)" -ForegroundColor Yellow
    exit 1
}

# Check if .env exists
if (-not (Test-Path ".env")) {
    Write-Host "⚠️  Warning: .env file not found!" -ForegroundColor Yellow
    Write-Host "   The server may not work correctly without proper configuration." -ForegroundColor Yellow
    Write-Host ""
}

Write-Host "📡 Starting server on http://127.0.0.1:8000" -ForegroundColor Green
Write-Host "   Press Ctrl+C to stop the server" -ForegroundColor Yellow
Write-Host ""

# Start the PHP built-in server on IPv4
php -S 127.0.0.1:8000 -t public

