<?php

namespace Tests\Feature;

use App\Http\Controllers\PortfolioController;
use App\Support\Sitemap;
use Tests\TestCase;

class PortfolioPagesTest extends TestCase
{
    public function test_home_uses_backend_positioning_title_and_seo(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('PHP and backend developer building web applications and APIs', false);
        $response->assertDontSee('heroTypewriter(', false);
        $response->assertDontSee('Full-stack', false);
        $response->assertSee('Madhusudan Timalsina | PHP & Backend Developer in Nepal');
        $response->assertSee('My Biography', false);
        $response->assertSee('My Success Work', false);
        $response->assertSee('areaServed', false);
    }

    public function test_home_has_one_h1_with_name_role_and_nepal(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $content));
        $this->assertStringContainsString('Madhusudan Timalsina', $this->h1Text($content));
        $this->assertStringContainsString('PHP & Backend Developer in Nepal', html_entity_decode($this->h1Text($content)));
    }

    public function test_person_schema_has_alternate_name_and_job_title(): void
    {
        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('"alternateName":["ssmartsarks"]', $content);
        $this->assertStringContainsString('"jobTitle":"PHP & Backend Developer"', $content);
    }

    public function test_home_intro_is_substantial_text(): void
    {
        $intro = config('portfolio.about_intro');
        $introText = is_array($intro) ? implode(' ', $intro) : $intro;

        $this->assertIsArray($intro);
        $this->assertCount(2, $intro);
        $this->assertGreaterThanOrEqual(100, str_word_count($introText));
        $this->assertLessThanOrEqual(150, str_word_count($introText));
        foreach (['Madhusudan Timalsina', 'Nepal', 'PHP', 'backend', 'database design', 'Laravel', 'MySQL'] as $word) {
            $this->assertStringContainsString($word, $introText);
        }
    }

    public function test_every_page_has_unique_title_and_description(): void
    {
        $titles = [];
        $descriptions = [];

        foreach (['/', '/about', '/skills', '/projects', '/services', '/blog', '/education', '/contact'] as $path) {
            $content = $this->get($path)->assertOk()->getContent();
            preg_match('/<title>(.*?)<\/title>/s', $content, $title);
            preg_match('/<meta name="description" content="(.*?)">/s', $content, $description);

            $titles[] = $title[1];
            $descriptions[] = $description[1];
        }

        $this->assertCount(count($titles), array_unique($titles));
        $this->assertCount(count($descriptions), array_unique($descriptions));
    }

    public function test_services_index_lists_every_service(): void
    {
        $response = $this->get('/services');

        $response->assertOk();
        $response->assertSee('PHP and backend development services in Nepal');
        foreach (config('portfolio.services') as $service) {
            $response->assertSee(route('services.show', $service['slug']), false);
        }
    }

    public function test_service_page_renders_with_service_schema(): void
    {
        $response = $this->get('/services/rest-api-development');

        $response->assertOk();
        $response->assertSee('REST API development in Nepal');
        $response->assertSee('"@type":"Service"', false);
        $response->assertSee('FAQPage', false);
    }

    public function test_every_service_page_returns_200_and_unknown_is_404(): void
    {
        foreach (config('portfolio.services') as $service) {
            $this->get('/services/'.$service['slug'])->assertOk();
        }

        $this->get('/services/does-not-exist')->assertNotFound();
    }

    public function test_blog_index_and_published_post_render(): void
    {
        $this->get('/blog')->assertOk()->assertSee('PHP, Laravel and MySQL blog');

        $response = $this->get('/blog/how-to-design-a-database-for-a-school-management-system');
        $response->assertOk();
        $response->assertSee('How to design a database for a school management system');
        $response->assertSee('BlogPosting', false);
        $response->assertSee('property="og:type" content="article"', false);
    }

    public function test_draft_blog_post_is_not_public(): void
    {
        $this->get('/blog/laravel-rest-api-tutorial')->assertNotFound();
    }

    public function test_sitemap_lists_all_published_urls_and_no_drafts(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $xml = $response->getContent();

        foreach (config('portfolio.projects') as $project) {
            $this->assertStringContainsString('/projects/'.$project['slug'].'</loc>', $xml);
        }
        foreach (config('portfolio.services') as $service) {
            $this->assertStringContainsString('/services/'.$service['slug'].'</loc>', $xml);
        }
        foreach (config('portfolio.skills') as $skill) {
            $this->assertStringContainsString('/stack/'.$skill['slug'].'</loc>', $xml);
        }
        $this->assertStringContainsString('/blog/how-to-design-a-database-for-a-school-management-system</loc>', $xml);
        $this->assertStringNotContainsString('laravel-rest-api-tutorial', $xml);
        $this->assertStringContainsString('<lastmod>', $xml);
    }

    public function test_sitemap_and_canonical_use_trailing_slash_when_enabled(): void
    {
        config(['portfolio.seo.trailing_slash' => true]);

        $this->assertStringContainsString('https://madhusudantimalsina.com.np/about/</loc>', Sitemap::xml());
        $this->get('/about')->assertSee('<link rel="canonical" href="https://madhusudantimalsina.com.np/about/">', false);
        $this->get('/')->assertSee('<link rel="canonical" href="https://madhusudantimalsina.com.np/">', false);
    }

    public function test_canonical_has_no_trailing_slash_on_php_hosting(): void
    {
        $this->get('/about')->assertSee('<link rel="canonical" href="https://madhusudantimalsina.com.np/about">', false);
    }

    public function test_robots_txt_points_to_sitemap(): void
    {
        $robots = Sitemap::robots();

        $this->assertStringContainsString('Sitemap: https://madhusudantimalsina.com.np/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /*?tech=', $robots);
    }

    public function test_not_found_page_is_noindex(): void
    {
        $html = app(PortfolioController::class)->notFound()->render();

        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('Page not found', $html);
    }

    private function h1Text(string $content): string
    {
        preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $content, $match);

        return trim(preg_replace('/\s+/', ' ', strip_tags($match[1] ?? '')));
    }

    public function test_projects_page_lists_case_studies(): void
    {
        $response = $this->get('/projects');

        $response->assertOk();
        $response->assertSee('Case studies', false);
        $response->assertDontSee('Filter by type', false);
        $response->assertDontSee('Filter by technology', false);
        $response->assertSee('View case study', false);
        $response->assertSee('Yfasma', false);
    }

    public function test_project_show_returns_200_for_known_slug(): void
    {
        $response = $this->get('/projects/yfasma');

        $response->assertOk();
        $response->assertSee('Yfasma', false);
        $response->assertSee('Case study', false);
        $response->assertSee('Tech stack', false);
        $response->assertSee('Approach', false);
        $response->assertSee('Challenges', false);
        $response->assertSee('More case studies', false);
    }

    public function test_project_show_returns_404_for_unknown_slug(): void
    {
        $this->get('/projects/does-not-exist')->assertNotFound();
    }

    public function test_stack_show_returns_200_for_known_skill(): void
    {
        $response = $this->get('/stack/laravel');

        $response->assertOk();
        $response->assertSee('Laravel', false);
        $response->assertSee('Yfasma', false);
    }

    public function test_php_stack_guide_renders_seo_content(): void
    {
        $response = $this->get('/stack/php');

        $response->assertOk();
        $response->assertSee('PHP developer guide', false);
        $response->assertSee('Popular PHP frameworks', false);
        $response->assertSee('Laravel', false);
        $response->assertSee('PHP Developer Guide', false);
        $response->assertSee('FAQPage', false);
    }

    public function test_backend_stack_guides_render(): void
    {
        foreach (['nodejs', 'express', 'nestjs', 'django', 'postgresql', 'laravel', 'react', 'vue'] as $slug) {
            $response = $this->get('/stack/'.$slug);
            $response->assertOk();
            $response->assertSee('FAQPage', false);
            $response->assertSee('TechArticle', false);
            $response->assertSee('developer guide', false);
        }

        $this->get('/stack/nodejs')->assertSee('Node.js developer guide', false);
        $this->get('/stack/express')->assertSee('Express.js developer guide', false);
        $this->get('/stack/nestjs')->assertSee('NestJS developer guide', false);
        $this->get('/stack/django')->assertSee('Django developer guide', false);
        $this->get('/stack/postgresql')->assertSee('PostgreSQL developer guide', false);
        $this->get('/stack/laravel')->assertSee('Laravel developer guide', false);
    }

    public function test_every_skill_stack_page_has_guide_content(): void
    {
        $response = $this->get('/stack/docker');

        $response->assertOk();
        $response->assertSee('Docker developer guide', false);
        $response->assertSee('What is Docker?', false);
        $response->assertSee('Related stack', false);
    }

    public function test_stack_show_returns_404_for_unknown_skill(): void
    {
        $this->get('/stack/does-not-exist')->assertNotFound();
    }

    public function test_skills_page_renders_stack(): void
    {
        $response = $this->get('/skills');

        $response->assertOk();
        $response->assertSee('Technology Stack', false);
        $response->assertSee('Frontend Technologies', false);
        $response->assertSee('Jump to', false);
        $response->assertSee('View guide', false);
        $response->assertDontSee('Search technology by name', false);
        $response->assertDontSee('Key advantage', false);
        $response->assertSee('Docker', false);
        $response->assertSee('Google Cloud Platform (GCP)', false);
        $response->assertDontSee('Kubernetes', false);
        $response->assertSee('JWT (JSON Web Token)', false);
        $response->assertSee('OAuth 2.0', false);
        $response->assertDontSee('Auth0', false);
        $response->assertSee('Tech Stack', false);
    }
}
