#!/bin/bash
set -e

echo "🚀 Starting LawnStarter App Backend Setup..."

# Install composer dependencies if missing
if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ]; then
    echo "📦 Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
    echo "✅ Composer dependencies installed"
else
    echo "✅ Composer dependencies already installed"
fi

# Install npm dependencies if missing
if [ ! -d "node_modules" ]; then
    echo "📦 Installing NPM dependencies..."
    npm install --prefer-offline --no-audit
    echo "✅ NPM dependencies installed"
else
    echo "✅ NPM dependencies already installed"
fi

# Build frontend assets if missing or outdated
if [ ! -d "public/build" ] || [ ! -f "public/build/manifest.json" ]; then
    echo "🏗️  Building frontend assets..."
    npm run build
    echo "✅ Frontend assets built"
else
    echo "✅ Frontend assets already built"
fi

# Copy .env if it doesn't exist
if [ ! -f ".env" ]; then
    echo "📄 Creating .env file..."
    cp .env.example .env
fi

# Generate APP_KEY if not set
if ! grep -q "^APP_KEY=base64:" .env; then
    echo "🔑 Generating application key..."
    php artisan key:generate --force
    echo "✅ Application key generated"
fi

# Wait for database to be ready
echo "⏳ Waiting for database connection..."
until php artisan tinker --execute="DB::connection()->getPdo();" 2>/dev/null; do
    echo "   Database not ready yet, waiting..."
    sleep 2
done
echo "✅ Database connected successfully"

# Wait a bit more to ensure MySQL init scripts have completed
sleep 3

# Run migrations on main database
echo "📦 Running database migrations..."
php artisan migrate --force

# Setup Passport keys if they don't exist
if [ ! -f "storage/oauth-private.key" ] || [ ! -f "storage/oauth-public.key" ]; then
    echo "🔐 Generating Passport encryption keys..."
    php artisan passport:keys --force
    echo "✅ Passport keys generated"
else
    echo "✅ Passport keys already exist"
fi

# Check if personal access client exists
echo "🔍 Checking for Passport personal access client..."
CLIENT_COUNT=$(php artisan tinker --execute="echo DB::table('oauth_clients')->where('personal_access_client', true)->count();" 2>/dev/null | tail -1 | tr -d '[:space:]')

if [ "$CLIENT_COUNT" = "0" ] || [ -z "$CLIENT_COUNT" ]; then
    echo "📝 Creating Passport personal access client..."
    php artisan passport:client --personal --name="LawnStarter App Personal Access Client" --no-interaction
    echo "✅ Personal access client created"
else
    echo "✅ Personal access client already exists (count: $CLIENT_COUNT)"
fi

# Generate Swagger API documentation (if endpoints are annotated)
if php artisan l5-swagger:generate 2>/dev/null; then
    echo "✅ API documentation generated"
else
    echo "ℹ️  API documentation will be available once endpoints are annotated with OpenAPI attributes"
fi

# Setup test database
echo "📦 Setting up test database..."
DB_DATABASE=lawnapp_testing php artisan migrate --force 2>/dev/null || echo "   Test database migration skipped"

echo "🎉 Backend setup complete! Starting PHP-FPM..."
echo ""

# Execute the main container command
exec "$@"
