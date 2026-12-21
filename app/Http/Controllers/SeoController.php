<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** Public pages only; nothing behind login. Each church page carries its last change, so Google sees updates. */
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('churches.index'), 'priority' => '0.8'],
        ]);

        foreach (Branch::query()->orderByDesc('is_main')->orderBy('name')->get(['id', 'slug', 'updated_at']) as $church) {
            $urls->push([
                'loc' => route('churches.show', $church),
                'lastmod' => $church->updated_at?->toAtomString(),
                'priority' => '0.8',
            ]);
        }

        foreach ([route('join.create'), route('serve'), route('app.get'), route('privacy'), route('terms')] as $url) {
            $urls->push(['loc' => $url]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>'
                .(isset($url['lastmod']) ? '<lastmod>'.e($url['lastmod']).'</lastmod>' : '')
                .(isset($url['priority']) ? '<priority>'.$url['priority'].'</priority>' : '')
                .'</url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        if (! app()->isProduction()) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $disallow = [
                '/admin', '/dashboard', '/roster', '/scan', '/e/', '/notifications', '/profile', '/settings', '/security',
                '/report-problem', '/my-reports', '/login', '/forgot-password', '/reset-password', '/join/thanks', '/join/inviters', '/verify/',
            ];
            $body = "User-agent: *\n".collect($disallow)->map(fn ($p) => "Disallow: $p\n")->implode('')."\nSitemap: ".route('sitemap')."\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
