# Call Center Scheduling System - Setup Script (PowerShell)

Write-Host "🚀 Setting up Call Center Scheduling System Backend..." -ForegroundColor Cyan

# Check if composer is installed
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Write-Host "❌ Composer is not installed. Please install Composer first." -ForegroundColor Red
    exit 1
}

# Check if PHP is installed
if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "❌ PHP is not installed. Please install PHP 8.1+ first." -ForegroundColor Red
    exit 1
}

# Install dependencies
Write-Host "📦 Installing PHP dependencies..." -ForegroundColor Yellow
composer install

# Check if .env exists
if (-not (Test-Path .env)) {
    Write-Host "📝 Creating .env file from .env.example..." -ForegroundColor Yellow
    if (Test-Path .env.example) {
        Copy-Item .env.example .env
        Write-Host "⚠️  Please edit .env file with your database credentials!" -ForegroundColor Yellow
    } else {
        Write-Host "❌ .env.example not found. Please create .env manually." -ForegroundColor Red
        exit 1
    }
}

# Create database
Write-Host "🗄️  Creating database..." -ForegroundColor Yellow
php bin/console doctrine:database:create --if-not-exists

# Run migrations
Write-Host "🔄 Running database migrations..." -ForegroundColor Yellow
php bin/console doctrine:migrations:migrate --no-interaction

# Load fixtures
Write-Host "📊 Loading sample data..." -ForegroundColor Yellow
php bin/console doctrine:fixtures:load --no-interaction

Write-Host "✅ Backend setup complete!" -ForegroundColor Green
Write-Host ""
Write-Host "To start the server, run:" -ForegroundColor Cyan
Write-Host "  php bin/console server:start"
Write-Host ""
Write-Host "Or use Symfony CLI:" -ForegroundColor Cyan
Write-Host "  symfony server:start"

