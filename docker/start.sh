#!/bin/sh
# Runs every time the container starts on Render.

# Stop at the first error, so a broken version never goes live
set -e

if [ -z "$APP_KEY" ] || [ -z "$DB_URL" ]; then
    echo "Set APP_KEY and DB_URL in Render, under Environment."
    exit 1
fi

# Create or update the database tables. --force is needed because this is production.
php artisan migrate --force

# Fill the tables. Runs only while SEED_ON_START=true is set in Render, and is safe to repeat.
# SEED_CLASS=HomeSeeder fills only the homepage. Without SEED_CLASS, everything is seeded.
if [ "$SEED_ON_START" = "true" ]; then
    php artisan db:seed --force --class="${SEED_CLASS:-DatabaseSeeder}"
fi

# Save the settings and routes in one file each, so requests are faster
php artisan config:cache
php artisan route:cache

# Start the web server
exec apache2-foreground
