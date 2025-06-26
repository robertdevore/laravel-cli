# CLI Scraper for WordPress®

A Laravel-based command-line tool for exporting WordPress® blog posts and custom post types to CSV format via the WordPress® REST API.

<p align="center">
<img src="https://img.shields.io/badge/Laravel-12.x-red.svg" alt="Laravel Version">
<img src="https://img.shields.io/badge/PHP-8.2+-blue.svg" alt="PHP Version">
<img src="https://img.shields.io/badge/License-MIT-green.svg" alt="License">
</p>

## Features

- **Multi-Post Type Support**: Export posts, pages, and custom post types
- **Batch Processing**: Configurable limits and pagination for large datasets
- **Progress Tracking**: Resumable exports with visual progress indicators
- **Comprehensive Data**: Extracts 16 data points per post including metadata
- **Error Handling**: Robust network and API error management
- **Flexible Output**: Customizable CSV filenames and batch sizes

## Data Exported

Each WordPress® post includes:
- Post ID, Type, Title, Slug, and URL
- Full content and excerpt (HTML cleaned)
- Publication and modification dates
- Author ID and featured image URL
- Categories and tags
- Comment status and word count

## Installation

```bash
git clone <your-repo-url>
cd LaravelCLI
composer install
cp .env.example .env
php artisan key:generate
```

## Usage

### Basic Command
```bash
php artisan app:export-wp-posts-to-csv https://example.com
```

### With Options
```bash
php artisan app:export-wp-posts-to-csv https://example.com \
  --limit=50 \
  --output=my-blog.csv \
  --post-types=post,page
```

## Command Options

| Option | Default | Description |
|--------|---------|-------------|
| `url` | *required* | WordPress® site URL |
| `--limit` | `100` | Maximum posts to export |
| `--output` | `posts.csv` | Output CSV filename |
| `--per-page` | `100` | Posts per API request (max: 100) |
| `--post-types` | `post` | Comma-separated post types |

## Examples

```bash
# Export posts and pages
php artisan app:export-wp-posts-to-csv https://example.com --post-types=post,page --limit=50

# Export WooCommerce products
php artisan app:export-wp-posts-to-csv https://shop.example.com --post-types=product,post --limit=100

# Large export with custom filename
php artisan app:export-wp-posts-to-csv https://blog.example.com \
  --limit=500 \
  --output=blog-backup.csv \
  --per-page=50 \
  --post-types=post,page,event
```

## Requirements

- PHP 8.2+ with cURL extension
- Composer
- Laravel 12 (included)
- Internet connection

**Target WordPress® sites must have:**
- WordPress® REST API enabled (default since WordPress® 4.7)
- Publicly accessible posts
- Standard API endpoints (`/wp-json/wp/v2/`)

## Output

CSV files are saved to `storage/app/[filename].csv` with the following columns:

- ID, Post Type, Title, Slug, Content, Excerpt
- Status, Date Published, Date Modified, Author ID
- Featured Image, Categories, Tags, URL
- Comments, Word Count

## Dependencies

- [Laravel Framework 12](https://laravel.com) - PHP application framework
- [Guzzle HTTP](https://docs.guzzlephp.org/) - HTTP client for API requests
- [League CSV](https://csv.thephpleague.com/) - CSV file handling

## Troubleshooting

**"Could not find WordPress® REST API endpoint"**
- Verify the site is WordPress®
- Check REST API is enabled
- Try with/without trailing slashes

**"HTTP request failed"**
- Check internet connection
- Verify website accessibility
- Some sites block automated requests

**Memory issues with large exports**
- Reduce `--limit` parameter
- Use smaller `--per-page` values
- Process in smaller batches

## License

MIT License - see [LICENSE](LICENSE) file for details.

---

Built with ❤️ using Laravel 12 and modern PHP practices.
