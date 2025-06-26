<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use League\Csv\Writer;
use Carbon\Carbon;

class ExportWpPostsToCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-wp-posts-to-csv 
                            {url : The WordPress site URL (e.g., https://robertdevore.com)} 
                            {--limit=100 : Maximum number of posts to export} 
                            {--output=posts.csv : Output CSV file name}
                            {--per-page=100 : Posts per API request}
                            {--post-types=post : Comma-separated list of post types (e.g., post,page,product)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export WordPress posts and custom post types from a website to CSV format using the WordPress REST API';

    private Client $httpClient;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->httpClient = new Client([
            'timeout' => 30,
            'headers' => [
                'User-Agent' => 'LaravelCLI WordPress Exporter/1.0'
            ]
        ]);

        $url = $this->argument('url');
        $limit = (int) $this->option('limit');
        $output = $this->option('output');
        $perPage = min((int) $this->option('per-page'), 100); // WordPress API max is 100
        $postTypes = $this->parsePostTypes($this->option('post-types'));

        $this->info("Starting export from: {$url}");
        $this->info("Post types: " . implode(', ', $postTypes));
        $this->info("Limit: {$limit} posts per type");
        $this->info("Output file: {$output}");

        try {
            // Validate the WordPress site and get API base URL
            $apiBase = $this->getApiBase($url);
            
            if (!$apiBase) {
                $this->error('Could not find WordPress REST API endpoint. Make sure the site is a WordPress site with REST API enabled.');
                return Command::FAILURE;
            }

            $this->info("Found WordPress API at: {$apiBase}");

            // Fetch posts from all specified post types
            $allPosts = $this->fetchPostsFromAllTypes($apiBase, $postTypes, $limit, $perPage);

            if (empty($allPosts)) {
                $this->warn('No posts found to export.');
                return Command::SUCCESS;
            }

            // Export to CSV
            $this->exportToCsv($allPosts, $output);

            $this->info("Successfully exported " . count($allPosts) . " posts to {$output}");

            return Command::SUCCESS;

        } catch (RequestException $e) {
            $this->error("HTTP request failed: " . $e->getMessage());
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error("Export failed: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Parse the post types option into an array
     */
    private function parsePostTypes(string $postTypesOption): array
    {
        $postTypes = array_map('trim', explode(',', $postTypesOption));
        
        // Remove empty values and ensure we have at least 'post'
        $postTypes = array_filter($postTypes, function($type) {
            return !empty($type);
        });
        
        return empty($postTypes) ? ['post'] : $postTypes;
    }

    /**
     * Get the WordPress REST API base URL
     */
    private function getApiBase(string $url): ?string
    {
        $baseUrl = rtrim($url, '/');
        
        // Common WordPress REST API base URLs to try
        $baseUrls = [
            $baseUrl . '/wp-json/wp/v2',
            $baseUrl . '/index.php/wp-json/wp/v2',
        ];

        foreach ($baseUrls as $base) {
            try {
                // Test with posts endpoint
                $response = $this->httpClient->head($base . '/posts');
                if ($response->getStatusCode() === 200) {
                    return $base;
                }
            } catch (RequestException $e) {
                // Continue to next base URL
                continue;
            }
        }

        return null;
    }

    /**
     * Fetch posts from all specified post types
     */
    private function fetchPostsFromAllTypes(string $apiBase, array $postTypes, int $limit, int $perPage): array
    {
        $allPosts = [];
        $limitPerType = max(1, intval($limit / count($postTypes)));
        
        $this->info("Fetching up to {$limitPerType} posts per post type...");

        foreach ($postTypes as $postType) {
            $this->line("Fetching {$postType} posts...");
            
            try {
                $posts = $this->fetchPostsForType($apiBase, $postType, $limitPerType, $perPage);
                
                if (!empty($posts)) {
                    $this->info("Found " . count($posts) . " {$postType} posts");
                    $allPosts = array_merge($allPosts, $posts);
                } else {
                    $this->warn("No {$postType} posts found or post type not available");
                }
                
            } catch (RequestException $e) {
                $this->warn("Failed to fetch {$postType} posts: " . $e->getMessage());
                continue;
            }
        }

        // If we have more posts than the total limit, trim to limit
        if (count($allPosts) > $limit) {
            $allPosts = array_slice($allPosts, 0, $limit);
            $this->info("Trimmed results to {$limit} total posts");
        }

        return $allPosts;
    }

    /**
     * Fetch posts for a specific post type
     */
    private function fetchPostsForType(string $apiBase, string $postType, int $limit, int $perPage): array
    {
        $allPosts = [];
        $page = 1;
        $totalFetched = 0;
        
        // Determine the correct endpoint for the post type
        $endpoint = $this->getEndpointForPostType($apiBase, $postType);

        do {
            $response = $this->httpClient->get($endpoint, [
                'query' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'status' => 'publish',
                    '_embed' => true, // Include embedded data like featured images
                ]
            ]);

            $posts = json_decode($response->getBody()->getContents(), true);
            
            if (empty($posts)) {
                break;
            }

            foreach ($posts as $post) {
                if ($totalFetched >= $limit) {
                    break 2;
                }
                
                // Add post type to the post data
                $post['post_type'] = $postType;
                $allPosts[] = $this->formatPost($post);
                $totalFetched++;
            }

            $page++;
            
            // Check if we've reached the last page
            $totalPages = (int) ($response->getHeader('X-WP-TotalPages')[0] ?? 1);
            if ($page > $totalPages) {
                break;
            }

        } while ($totalFetched < $limit);

        return $allPosts;
    }

    /**
     * Get the correct API endpoint for a post type
     */
    private function getEndpointForPostType(string $apiBase, string $postType): string
    {
        // Handle special WordPress post types
        switch ($postType) {
            case 'post':
                return $apiBase . '/posts';
            case 'page':
                return $apiBase . '/pages';
            case 'media':
            case 'attachment':
                return $apiBase . '/media';
            default:
                // For custom post types, try the pluralized form first
                return $apiBase . '/' . $postType . 's';
        }
    }

    /**
     * Format a WordPress post for CSV export
     */
    private function formatPost(array $post): array
    {
        return [
            'id' => $post['id'] ?? '',
            'post_type' => $post['post_type'] ?? 'post',
            'title' => html_entity_decode(strip_tags($post['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'slug' => $post['slug'] ?? '',
            'content' => $this->cleanContent($post['content']['rendered'] ?? ''),
            'excerpt' => $this->cleanContent($post['excerpt']['rendered'] ?? ''),
            'status' => $post['status'] ?? '',
            'date' => $this->formatDate($post['date'] ?? ''),
            'modified' => $this->formatDate($post['modified'] ?? ''),
            'author_id' => $post['author'] ?? '',
            'featured_image' => $this->getFeaturedImageUrl($post),
            'categories' => $this->getTermNames($post, 'category'),
            'tags' => $this->getTermNames($post, 'post_tag'),
            'url' => $post['link'] ?? '',
            'comment_count' => $post['comment_status'] === 'open' ? 'enabled' : 'disabled',
            'word_count' => str_word_count(strip_tags($post['content']['rendered'] ?? '')),
        ];
    }

    /**
     * Clean HTML content for CSV
     */
    private function cleanContent(string $content): string
    {
        // Remove HTML tags and decode entities
        $cleaned = html_entity_decode(strip_tags($content), ENT_QUOTES, 'UTF-8');
        
        // Remove extra whitespace and line breaks
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
        
        return trim($cleaned);
    }

    /**
     * Format date for CSV
     */
    private function formatDate(string $date): string
    {
        if (empty($date)) {
            return '';
        }
        
        try {
            return Carbon::parse($date)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return $date;
        }
    }

    /**
     * Get featured image URL from post data
     */
    private function getFeaturedImageUrl(array $post): string
    {
        if (isset($post['_embedded']['wp:featuredmedia'][0]['source_url'])) {
            return $post['_embedded']['wp:featuredmedia'][0]['source_url'];
        }
        
        return '';
    }

    /**
     * Get term names (categories or tags) from post data
     */
    private function getTermNames(array $post, string $taxonomy): string
    {
        $terms = [];
        
        if (isset($post['_embedded']['wp:term'])) {
            foreach ($post['_embedded']['wp:term'] as $termGroup) {
                foreach ($termGroup as $term) {
                    if ($term['taxonomy'] === $taxonomy) {
                        $terms[] = $term['name'];
                    }
                }
            }
        }
        
        return implode(', ', $terms);
    }

    /**
     * Export posts to CSV file
     */
    private function exportToCsv(array $posts, string $filename): void
    {
        $csv = Writer::createFromPath(storage_path("app/{$filename}"), 'w+');
        
        // Add CSV headers
        $headers = [
            'ID',
            'Post Type',
            'Title',
            'Slug',
            'Content',
            'Excerpt',
            'Status',
            'Date Published',
            'Date Modified',
            'Author ID',
            'Featured Image',
            'Categories',
            'Tags',
            'URL',
            'Comments',
            'Word Count'
        ];
        
        $csv->insertOne($headers);
        
        // Add posts data
        foreach ($posts as $post) {
            $csv->insertOne($post);
        }
        
        $this->info("CSV file saved to: " . storage_path("app/{$filename}"));
    }
}
