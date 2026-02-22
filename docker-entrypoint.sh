#!/bin/bash
# Exit immediately on error, but handle expected failures gracefully
set -e

# If running as a queue worker, skip setup and go straight to the command.
# The php service runs setup first and its healthcheck gates this container via depends_on.
if [[ "$1 $2" == "php artisan" && "$3" == "queue:work" ]]; then
    echo "🔄 Starting queue worker..."
    exec "$@"
fi

echo "🚀 Starting LawnStarter App Backend Setup..."

# Function to handle non-critical failures gracefully
run_optional() {
    if "$@"; then
        return 0
    else
        echo "⚠️  Optional command failed (continuing): $*"
        return 0
    fi
}

# Install composer dependencies if missing (named volume empty on first run)
if [ ! -f "vendor/autoload.php" ]; then
    echo "📦 Installing Composer dependencies (first run)..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
    echo "✅ Composer dependencies installed"
fi

# Install npm dependencies if missing (named volume empty on first run)
if [ ! -d "node_modules/.bin" ]; then
    echo "📦 Installing NPM dependencies (first run)..."
    npm ci --prefer-offline --no-audit
    echo "✅ NPM dependencies installed"
fi

# Build frontend assets if missing (named volume empty on first run)
if [ ! -f "public/build/manifest.json" ]; then
    echo "🏗️  Building frontend assets (first run)..."
    npm run build
    echo "✅ Frontend assets built"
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
max_attempts=30
attempt=0
while ! php artisan tinker --execute="DB::connection()->getPdo();" 2>/dev/null; do
    attempt=$((attempt + 1))
    if [ $attempt -ge $max_attempts ]; then
        echo "❌ Database connection failed after $max_attempts attempts"
        exit 1
    fi
    sleep 1
done
echo "✅ Database connected successfully"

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
CLIENT_COUNT=$(php artisan tinker --execute="echo DB::table('oauth_clients')->where('personal_access_client', true)->count();" 2>/dev/null | tail -1 | tr -d '[:space:]' || echo "0")

if [ "$CLIENT_COUNT" = "0" ] || [ -z "$CLIENT_COUNT" ]; then
    echo "📝 Creating Passport personal access client..."
    run_optional php artisan passport:client --personal --name="LawnStarter App Personal Access Client" --no-interaction
    echo "✅ Personal access client created"
else
    echo "✅ Personal access client already exists (count: $CLIENT_COUNT)"
fi

# Generate Swagger API documentation (if endpoints are annotated)
run_optional php artisan l5-swagger:generate && echo "✅ API documentation generated" || echo "ℹ️  API documentation will be available once endpoints are annotated"

# Setup test database (non-critical, don't fail if it doesn't work)
echo "📦 Setting up test database..."
run_optional env DB_DATABASE=lawnapp_testing php artisan migrate --force

echo "🎉 Backend setup complete! Starting PHP-FPM..."
echo ""

# Execute the main container command
exec "$@"
