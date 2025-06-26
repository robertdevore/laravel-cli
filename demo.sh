#!/bin/bash

# LaravelCLI WordPress Post Exporter - Demo Script
# This script demonstrates various ways to use the WordPress post exporter

echo "🚀 LaravelCLI WordPress Post Exporter Demo"
echo "=========================================="
echo ""

# Navigate to the project directory
cd /Users/robertdevore/Documents/LaravelCLI/LaravelCLI

echo "1. Basic export (5 posts for demo):"
echo "php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=5 --output=demo-basic.csv"
php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=5 --output=demo-basic.csv
echo ""

echo "2. Custom post types export:"
echo "php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=10 --post-types=post,page --output=posts-and-pages.csv"
php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=10 --post-types=post,page --output=posts-and-pages.csv
echo ""

echo "3. Large export with custom filename:"
echo "php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=15 --output=robertdevore-blog-export.csv --per-page=10"
php artisan app:export-wp-posts-to-csv https://robertdevore.com --limit=15 --output=robertdevore-blog-export.csv --per-page=10
echo ""

echo "4. Show available CSV files:"
echo "Files saved in storage/app/:"
ls -la storage/app/*.csv
echo ""

echo "5. Show help for the command:"
php artisan app:export-wp-posts-to-csv --help
echo ""

echo "✅ Demo complete! Check the CSV files in storage/app/"
