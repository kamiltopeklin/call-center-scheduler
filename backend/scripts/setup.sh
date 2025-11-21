#!/bin/bash

# Call Center Scheduling System - Setup Script

echo "🚀 Setting up Call Center Scheduling System Backend..."

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    echo "❌ Composer is not installed. Please install Composer first."
    exit 1
fi

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "❌ PHP is not installed. Please install PHP 8.1+ first."
    exit 1
fi

# Install dependencies
echo "📦 Installing PHP dependencies..."
composer install

# Check if .env exists
if [ ! -f .env ]; then
    echo "📝 Creating .env file from .env.example..."
    if [ -f .env.example ]; then
        cp .env.example .env
        echo "⚠️  Please edit .env file with your database credentials!"
    else
        echo "❌ .env.example not found. Please create .env manually."
        exit 1
    fi
fi

# Create database
echo "🗄️  Creating database..."
php bin/console doctrine:database:create --if-not-exists

# Run migrations
echo "🔄 Running database migrations..."
php bin/console doctrine:migrations:migrate --no-interaction

# Load fixtures
echo "📊 Loading sample data..."
php bin/console doctrine:fixtures:load --no-interaction

echo "✅ Backend setup complete!"
echo ""
echo "To start the server, run:"
echo "  php bin/console server:start"
echo ""
echo "Or use Symfony CLI:"
echo "  symfony server:start"

