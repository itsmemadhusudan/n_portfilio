<?php

namespace App\Http\Controllers;

use App\Support\Portfolio;
use App\Support\Sitemap;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PortfolioController extends Controller
{
    public function home(): View
    {
        return $this->page('portfolio.home', 'home', [
            'skillsByCategory' => Portfolio::skillsByCategory(),
            'heroTech' => Portfolio::heroTechSkills(),
            'featuredProjects' => Portfolio::featuredProjects(),
            'skillMap' => Portfolio::skillMap(),
        ]);
    }

    public function about(): View
    {
        return $this->page('portfolio.about', 'about');
    }

    public function skills(): View
    {
        $technologyStack = config('technology_stack', []);

        return $this->page('portfolio.skills', 'skills', [
            'technologyStack' => $technologyStack,
            'stackCategories' => $technologyStack['categories'] ?? [],
        ]);
    }

    public function projects(): View
    {
        return $this->page('portfolio.projects', 'projects', [
            'projects' => Portfolio::projects(),
            'skills' => Portfolio::skills(),
            'skillMap' => Portfolio::skillMap(),
        ]);
    }

    public function projectShow(string $slug): View
    {
        $project = Portfolio::project($slug);
        if (! $project) {
            throw new NotFoundHttpException;
        }

        $name = $project['name'] ?? 'Project';
        $summary = $project['summary'] ?? ($project['desc'] ?? config('portfolio.seo.default_description'));
        $canonical = Portfolio::pageUrl('/projects/'.$slug);

        $schema = [
            '@type' => 'CreativeWork',
            '@id' => $canonical.'#project',
            'name' => $name,
            'description' => $project['long_desc'] ?? $summary,
            'url' => $canonical,
            'creator' => ['@id' => Portfolio::siteUrl().'/#person'],
            'keywords' => implode(', ', $project['stack'] ?? []),
            'inLanguage' => 'en',
        ];
        if (! empty($project['live_url'])) {
            $schema['sameAs'] = $project['live_url'];
        }

        $relatedProjects = array_values(array_filter(
            Portfolio::projects(),
            fn ($item) => ($item['slug'] ?? null) !== $slug
        ));
        $relatedProjects = array_slice($relatedProjects, 0, 3);

        return $this->page('portfolio.project-show', 'projects', [
            'project' => $project,
            'skillMap' => Portfolio::skillMap(),
            'relatedServices' => array_values(array_filter(
                Portfolio::services(),
                fn ($service) => in_array($slug, $service['projects'] ?? [], true)
            )),
            'relatedProjects' => $relatedProjects,
        ], [
            'title' => $name.' Case Study | Madhusudan Timalsina',
            'description' => $summary.' Case study by Madhusudan Timalsina, a PHP and backend developer in Nepal.',
            'path' => '/projects/'.$slug,
            'h1' => $name,
            'faqs' => $project['faqs'] ?? [],
            'parent' => ['name' => 'Case studies', 'path' => '/projects'],
            'extra_schema' => [$schema],
        ]);
    }

    public function stackShow(string $slug): View
    {
        $skill = Portfolio::skill($slug);
        if (! $skill) {
            throw new NotFoundHttpException;
        }

        $projects = Portfolio::projectsForSkill($slug);
        $guide = Portfolio::stackGuideForSkill($skill);
        $name = $skill['name'];
        $skillMap = Portfolio::skillMap();
        $relatedSkills = Portfolio::relatedSkillsFor($skill);

        $seoOverride = [
            'title' => $guide['seo_title'],
            'description' => $guide['seo_description'],
            'path' => '/stack/'.$slug,
            'h1' => $guide['h1'],
            'faqs' => $guide['faqs'] ?? [],
            'parent' => ['name' => 'Technology Stack', 'path' => '/skills'],
        ];

        return $this->page('portfolio.stack-show', 'skills', [
            'skill' => $skill,
            'projects' => $projects,
            'guide' => $guide,
            'relatedSkills' => $relatedSkills,
            'skillMap' => $skillMap,
        ], $seoOverride);
    }

    public function services(): View
    {
        return $this->page('portfolio.services', 'services', [
            'services' => Portfolio::services(),
        ]);
    }

    public function serviceShow(string $slug): View
    {
        $service = Portfolio::service($slug);
        if (! $service) {
            throw new NotFoundHttpException;
        }

        $skillMap = Portfolio::skillMap();
        $canonical = Portfolio::pageUrl('/services/'.$slug);

        $schema = [
            '@type' => 'Service',
            '@id' => $canonical.'#service',
            'name' => $service['title'],
            'serviceType' => $service['title'],
            'description' => $service['seo_description'],
            'url' => $canonical,
            'provider' => ['@id' => Portfolio::siteUrl().'/#person'],
            'areaServed' => [
                ['@type' => 'Country', 'name' => 'Nepal'],
                ['@type' => 'City', 'name' => 'Kathmandu'],
                ['@type' => 'City', 'name' => 'Lalitpur'],
            ],
        ];

        return $this->page('portfolio.service-show', 'services', [
            'service' => $service,
            'otherServices' => array_values(array_filter(
                Portfolio::services(),
                fn ($other) => ($other['slug'] ?? '') !== $slug
            )),
            'stackSkills' => array_values(array_filter(array_map(
                fn ($skillSlug) => $skillMap[$skillSlug] ?? null,
                $service['stack'] ?? []
            ))),
            'serviceProjects' => array_values(array_filter(array_map(
                fn ($projectSlug) => Portfolio::project($projectSlug),
                $service['projects'] ?? []
            ))),
        ], [
            'title' => $service['seo_title'].' | Madhusudan Timalsina',
            'description' => $service['seo_description'],
            'path' => '/services/'.$slug,
            'h1' => $service['h1'],
            'faqs' => $service['faqs'] ?? [],
            'primary_keyword' => $service['primary_keyword'] ?? null,
            'secondary_keywords' => $service['secondary_keywords'] ?? [],
            'parent' => ['name' => 'Services', 'path' => '/services'],
            'extra_schema' => [$schema],
        ]);
    }

    public function blog(): View
    {
        return $this->page('portfolio.blog', 'blog', [
            'posts' => Portfolio::blogPosts(),
            'drafts' => Portfolio::blogDrafts(),
        ]);
    }

    public function blogShow(string $slug): View
    {
        $post = Portfolio::blogPost($slug);
        if (! $post) {
            throw new NotFoundHttpException;
        }

        $canonical = Portfolio::pageUrl('/blog/'.$slug);
        $siteUrl = Portfolio::siteUrl();
        $imagePath = $post['image'] ?? (config('portfolio.seo.image') ?? '/images/portrait.jpg');
        $image = str_starts_with($imagePath, 'http') ? $imagePath : $siteUrl.'/'.ltrim($imagePath, '/');

        $schema = [
            '@type' => 'BlogPosting',
            '@id' => $canonical.'#post',
            'headline' => $post['title'],
            'description' => $post['description'],
            'image' => $image,
            'datePublished' => $post['date'],
            'dateModified' => $post['updated'] ?? $post['date'],
            'author' => ['@id' => $siteUrl.'/#person'],
            'publisher' => ['@id' => $siteUrl.'/#person'],
            'mainEntityOfPage' => $canonical,
            'keywords' => $post['primary_keyword'] ?? null,
            'inLanguage' => 'en',
        ];

        return $this->page('portfolio.blog-show', 'blog', [
            'post' => $post,
            'skillMap' => Portfolio::skillMap(),
            'morePosts' => array_values(array_filter(
                Portfolio::blogPosts(),
                fn ($other) => ($other['slug'] ?? '') !== $slug
            )),
        ], [
            'title' => $post['title'].' | Madhusudan Timalsina',
            'description' => $post['description'],
            'path' => '/blog/'.$slug,
            'h1' => $post['title'],
            'primary_keyword' => $post['primary_keyword'] ?? null,
            'og_type' => 'article',
            'article' => ['published' => $post['date'], 'modified' => $post['updated'] ?? $post['date']],
            'parent' => ['name' => 'Blog', 'path' => '/blog'],
            'extra_schema' => [array_filter($schema, fn ($value) => $value !== null)],
        ]);
    }

    public function education(): View
    {
        return $this->page('portfolio.education', 'education');
    }

    public function contact(): View
    {
        return $this->page('portfolio.contact', 'contact');
    }

    public function notFound(): View
    {
        return $this->page('portfolio.not-found', 'notfound', [], [
            'title' => 'Page not found | Madhusudan Timalsina',
            'description' => 'This page does not exist. Go back to the home page, projects or contact page of Madhusudan Timalsina, PHP and backend developer in Nepal.',
            'path' => '/404',
            'h1' => 'Page not found',
            'robots' => 'noindex, follow',
        ]);
    }

    public function sitemap(): Response
    {
        return response(Sitemap::xml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function page(string $view, string $pageKey, array $extra = [], array $seoOverride = []): View
    {
        $portfolio = config('portfolio');
        $seo = $portfolio['seo'] ?? [];
        $page = $seo['pages'][$pageKey] ?? [];

        $siteUrl = Portfolio::siteUrl();
        $path = $seoOverride['path'] ?? ($page['path'] ?? '/');
        $canonical = Portfolio::pageUrl($path);
        $imagePath = $seo['image'] ?? '/favicon.png';
        $ogImage = str_starts_with($imagePath, 'http')
            ? $imagePath
            : $siteUrl.'/'.ltrim($imagePath, '/');

        $parent = $seoOverride['parent'] ?? null;
        if ($parent) {
            $parent['url'] = Portfolio::pageUrl($parent['path']);
        }

        return view($view, array_merge([
            'portfolio' => $portfolio,
            'pageKey' => $pageKey,
            'seo' => [
                'site_url' => $siteUrl,
                'site_name' => $seo['site_name'] ?? $portfolio['brand'],
                'title' => $seoOverride['title'] ?? ($page['title'] ?? ($seo['default_title'] ?? $portfolio['brand'])),
                'description' => $seoOverride['description'] ?? ($page['description'] ?? ($seo['default_description'] ?? $portfolio['bio'])),
                'keywords' => implode(', ', $seo['keywords'] ?? []),
                'primary_keyword' => $seoOverride['primary_keyword'] ?? ($page['primary_keyword'] ?? null),
                'secondary_keywords' => $seoOverride['secondary_keywords'] ?? ($page['secondary_keywords'] ?? []),
                'canonical' => $canonical,
                'path' => $path,
                'h1' => $seoOverride['h1'] ?? ($page['h1'] ?? null),
                'robots' => $seoOverride['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
                'og_type' => $seoOverride['og_type'] ?? ($pageKey === 'about' ? 'profile' : 'website'),
                'article' => $seoOverride['article'] ?? null,
                'parent' => $parent,
                'extra_schema' => $seoOverride['extra_schema'] ?? [],
                'og_image' => $ogImage,
                'og_image_alt' => $seo['image_alt'] ?? $portfolio['full_name'],
                'locale' => $seo['locale'] ?? 'en_US',
                'theme_color' => $seo['theme_color'] ?? '#0a0a1f',
                'twitter' => $seo['twitter'] ?? null,
                'faqs' => $seoOverride['faqs'] ?? ($seo['faqs'] ?? []),
                'knows_about' => $seo['knows_about'] ?? [],
                'area_served' => $seo['area_served'] ?? [],
                'alternate_names' => $seo['alternate_names'] ?? [],
                'same_as' => $seo['same_as'] ?? [],
            ],
        ], $extra));
    }
}
