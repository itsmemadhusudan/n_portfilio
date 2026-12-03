<?php

namespace App\Console\Commands;

use App\Http\Controllers\PortfolioController;
use App\Support\Portfolio;
use App\Support\Sitemap;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class ExportStaticSite extends Command
{
    protected $signature = 'site:export
        {--base= : Absolute URL the export will be served from, e.g. https://user.github.io/repo}
        {--output=docs : Directory to write the static site into}';

    protected $description = 'Render every portfolio page to static HTML so a static host such as GitHub Pages can serve it';

    /**
     * Route name paired with the controller method that renders it.
     */
    private const PAGES = [
        'home' => 'home',
        'about' => 'about',
        'services' => 'services',
        'skills' => 'skills',
        'projects' => 'projects',
        'blog' => 'blog',
        'education' => 'education',
        'contact' => 'contact',
    ];

    // sitemap.xml and robots.txt are generated below so they always match the exported pages.
    private const COPIED_FILES = ['favicon.ico', 'favicon.png', '_headers'];

    private string $exportBase = '';

    public function handle(PortfolioController $controller): int
    {
        if (! File::exists(public_path('build/manifest.json'))) {
            $this->components->error('public/build/manifest.json is missing. Run "npm run build" first.');

            return self::FAILURE;
        }

        $base = rtrim($this->option('base') ?: config('app.url'), '/');
        $this->exportBase = $base;
        $output = base_path($this->option('output'));
        $cname = File::exists($output.'/CNAME') ? File::get($output.'/CNAME') : null;

        // GitHub Pages serves docs/about/index.html at /about/ and 301-redirects /about,
        // so canonical URLs, JSON-LD and the sitemap must use the trailing-slash form.
        config(['portfolio.seo.trailing_slash' => true]);

        // Ignore public/hot (left by "npm run dev") so the layout uses the production build.
        config(['portfolio.static_export' => true]);

        URL::forceRootUrl($base);
        URL::useAssetOrigin($base);
        if (str_starts_with($base, 'https://')) {
            URL::forceScheme('https');
        }

        // GitHub Pages cannot run PHP/Mailjet. Keep the form visible and post via FormSubmit.
        config([
            'portfolio.contact.form_enabled' => true,
            'portfolio.contact.form_static' => true,
            'portfolio.contact.form_action' => config('portfolio.contact.form_static_endpoint'),
        ]);

        // Blade @error needs an error bag; static rendering has no session.
        View::share('errors', new ViewErrorBag(new MessageBag([])));

        // A running "npm run dev" leaves public/hot behind, which would otherwise
        // point the exported pages at the local Vite server instead of the build.
        Vite::useHotFile(storage_path('framework/static-export-hot'));

        File::deleteDirectory($output);
        File::ensureDirectoryExists($output);

        // GitHub Pages custom domains live in docs/CNAME. Preserve it across exports.
        if (! empty($cname)) {
            File::put($output.'/CNAME', is_string($cname) ? trim($cname)."\n" : '');
        }

        foreach (self::PAGES as $routeName => $method) {
            $path = $routeName === 'home' ? '' : $routeName;

            $this->bindRequest($path, $routeName);

            $target = $output.'/'.($path === '' ? '' : $path.'/').'index.html';
            File::ensureDirectoryExists(dirname($target));
            File::put($target, $this->finalize($controller->{$method}()->render()));

            $this->components->twoColumnDetail($routeName, $this->relative($target));
        }

        $this->exportCollection($output, 'projects', Portfolio::projects(), fn (string $slug) => $controller->projectShow($slug));
        $this->exportCollection($output, 'services', Portfolio::services(), fn (string $slug) => $controller->serviceShow($slug));
        $this->exportCollection($output, 'blog', Portfolio::blogPosts(), fn (string $slug) => $controller->blogShow($slug));
        $this->exportCollection($output, 'stack', Portfolio::skills(), fn (string $slug) => $controller->stackShow($slug));

        // GitHub Pages serves /404.html for any unknown URL.
        $this->bindRequest('404', 'notfound');
        File::put($output.'/404.html', $this->finalize($controller->notFound()->render()));
        $this->components->twoColumnDetail('404', '404.html');

        File::copyDirectory(public_path('build'), $output.'/build');
        $this->components->twoColumnDetail('build', $this->relative($output.'/build'));

        if (File::isDirectory(public_path('images'))) {
            File::copyDirectory(public_path('images'), $output.'/images');
            $this->components->twoColumnDetail('images', $this->relative($output.'/images'));
        }

        // Planet textures and other static assets used by the WebGL landing scene
        if (File::isDirectory(public_path('assets'))) {
            File::copyDirectory(public_path('assets'), $output.'/assets');
            $this->components->twoColumnDetail('assets', $this->relative($output.'/assets'));
        }

        foreach (self::COPIED_FILES as $file) {
            if (File::exists(public_path($file))) {
                File::copy(public_path($file), $output.'/'.$file);
            }
        }

        File::put($output.'/sitemap.xml', Sitemap::xml());
        File::put($output.'/robots.txt', Sitemap::robots());
        $this->components->twoColumnDetail('sitemap.xml', count(Sitemap::entries()).' URLs');
        $this->components->twoColumnDetail('robots.txt', 'generated');

        // Without this, GitHub Pages runs the output through Jekyll and drops
        // directories and files whose names begin with an underscore.
        File::put($output.'/.nojekyll', '');

        $this->newLine();
        $this->components->info('Static site exported to '.$this->relative($output).' for '.$base);

        return self::SUCCESS;
    }

    /**
     * Export one page per item, e.g. /projects/{slug}/index.html.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  Closure(string): \Illuminate\View\View  $render
     */
    private function exportCollection(string $output, string $section, array $items, Closure $render): void
    {
        $routeName = $section.'.show';

        foreach ($items as $item) {
            $slug = $item['slug'] ?? null;
            if (! $slug) {
                continue;
            }

            $path = $section.'/'.$slug;
            $this->bindRequest($path, $routeName);

            $target = $output.'/'.$path.'/index.html';
            File::ensureDirectoryExists(dirname($target));
            File::put($target, $this->finalize($render($slug)->render()));

            $this->components->twoColumnDetail($section.'.'.$slug, $this->relative($target));
        }
    }

    /**
     * GitHub Pages redirects /about to /about/. Rewrite internal absolute links
     * (hrefs, canonical, og:url, JSON-LD) to the trailing-slash form so every
     * internal link points straight at the final URL.
     */
    private function finalize(string $html): string
    {
        $pattern = '~'.preg_quote($this->exportBase, '~').'(/[A-Za-z0-9_\-/]*)(?=["\'\s<>?#\\\\)])~';

        return preg_replace_callback($pattern, function (array $match) {
            $path = $match[1];

            if (str_ends_with($path, '/') || preg_match('~^/(build|images|assets)(/|$)~', $path)) {
                return $match[0];
            }

            return $this->exportBase.$path.'/';
        }, $html);
    }

    /**
     * Give the views a request that resolves to the page being exported, so
     * route() and the nav's active-link check behave as they do when served.
     */
    private function bindRequest(string $path, string $routeName): void
    {
        $base = rtrim($this->option('base') ?: config('app.url'), '/');
        $request = Request::create($base.'/'.$path, 'GET');

        if ($route = Route::getRoutes()->getByName($routeName)) {
            $request->setRouteResolver(fn () => $route);
        }

        $this->laravel->instance('request', $request);
        Facade::clearResolvedInstance('request');

        URL::forceRootUrl($base);
        if (str_starts_with($base, 'https://')) {
            URL::forceScheme('https');
        }
    }

    private function relative(string $path): string
    {
        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
    }
}
