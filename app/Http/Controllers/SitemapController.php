<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Event;
use App\Support\CaseStudies;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $paths = [
            '/',
            '/about',
            '/services',
            '/services/market-entry',
            '/market-entry/nigeria',
            '/market-entry/ghana',
            '/distributor-partner-development',
            '/services/market-demand-testing',
            '/services/after-sales-support',
            '/services/commercial-sales-team',
            '/contact',
            '/case-studies',
            '/events',
            '/all-events',
            '/resource-hub',
            '/noel54',
            '/noel54/interest-form',
            '/student',
            '/founders-playbook',
            '/playbook/funding-readiness',
            '/playbook/ultimate-funding',
            '/quiz',
            '/quiz/start',
            '/quiz/result/fragile-funnel',
            '/quiz/result/hidden-powerhouse',
            '/quiz/result/cloudy-climber',
            '/book-consultation/form',
            '/privacy-policy',
            '/terms-and-conditions',
        ];

        foreach (CaseStudies::all() as $study) {
            if (!empty($study['slug'])) {
                $paths[] = '/case-studies/'.$study['slug'];
            }
        }

        foreach ($this->values(Blog::class, 'slug') as $slug) {
            $paths[] = '/resource/'.$slug;
        }

        foreach ($this->values(Event::class, 'slug') as $slug) {
            $paths[] = '/events/'.$slug;
        }

        foreach ($this->values(Category::class, 'name') as $name) {
            if (preg_match('/^[A-Za-z0-9\-]+$/', $name)) {
                $paths[] = '/res/category/'.$name;
            }
        }

        $paths = array_values(array_unique($paths));
        $today = now()->toDateString();
        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($paths as $path) {
            $enUrl = url($path);
            $alternates = [
                'en' => $enUrl,
                'fr' => url('/fr'.($path === '/' ? '' : $path)),
                'de' => url('/de'.($path === '/' ? '' : $path)),
                'nl' => url('/nl'.($path === '/' ? '' : $path)),
                'x-default' => $enUrl,
            ];

            $altXml = '';
            foreach ($alternates as $hreflang => $href) {
                $altXml .= '<xhtml:link rel="alternate" hreflang="'.$hreflang.'" href="'.e($href).'"/>';
            }

            foreach (['en', 'fr', 'de', 'nl'] as $locale) {
                $xml[] = '<url><loc>'.e($alternates[$locale]).'</loc>'.$altXml.'<lastmod>'.$today.'</lastmod></url>';
            }
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * @param  class-string  $model
     * @return array<int, string>
     */
    private function values(string $model, string $column): array
    {
        try {
            return $model::query()
                ->whereNotNull($column)
                ->pluck($column)
                ->filter(fn ($value) => is_string($value) && $value !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }
}
