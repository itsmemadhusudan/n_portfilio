<?php

namespace App\Support;

/**
 * Builds sitemap.xml and robots.txt from the real routes and config so they
 * never drift from the pages that are actually published.
 */
class Sitemap
{
    /**
     * @return array<int, array{path: string, lastmod: string}>
     */
    public static function entries(): array
    {
        $today = now()->toDateString();
        $posts = Portfolio::blogPosts();

        $entries = [['path' => '/', 'lastmod' => $today]];

        foreach (['about', 'services', 'skills', 'projects'] as $page) {
            $entries[] = ['path' => '/'.$page, 'lastmod' => $today];
        }

        if ($posts !== []) {
            $entries[] = ['path' => '/blog', 'lastmod' => $posts[0]['updated'] ?? $posts[0]['date'] ?? $today];
        }

        foreach (['education', 'contact'] as $page) {
            $entries[] = ['path' => '/'.$page, 'lastmod' => $today];
        }

        foreach (Portfolio::services() as $service) {
            if (! empty($service['slug'])) {
                $entries[] = ['path' => '/services/'.$service['slug'], 'lastmod' => $today];
            }
        }

        foreach (Portfolio::projects() as $project) {
            if (! empty($project['slug'])) {
                $entries[] = ['path' => '/projects/'.$project['slug'], 'lastmod' => $today];
            }
        }

        foreach ($posts as $post) {
            $entries[] = ['path' => '/blog/'.$post['slug'], 'lastmod' => $post['updated'] ?? $post['date'] ?? $today];
        }

        foreach (Portfolio::skills() as $skill) {
            if (! empty($skill['slug'])) {
                $entries[] = ['path' => '/stack/'.$skill['slug'], 'lastmod' => $today];
            }
        }

        return $entries;
    }

    public static function xml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach (self::entries() as $entry) {
            $xml .= '  <url><loc>'.e(Portfolio::pageUrl($entry['path'])).'</loc>'
                .'<lastmod>'.e($entry['lastmod']).'</lastmod></url>'."\n";
        }

        return $xml.'</urlset>'."\n";
    }

    public static function robots(): string
    {
        $sitemap = Portfolio::siteUrl().'/sitemap.xml';

        // Block old filter query URLs (/projects?tech=...) that Soft-404 in Search Console.
        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /*?tech=',
            'Disallow: /*?*tech=',
            'Disallow: /*?type=',
            'Disallow: /*?*type=',
            'Disallow: /*?category=',
            'Disallow: /*?*category=',
            'Disallow: /*?q=',
            'Disallow: /*?*q=',
            '',
            'Sitemap: '.$sitemap,
            '',
        ]);
    }
}
