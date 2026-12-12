<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** Public pages only; nothing behind login. */
    public function sitemap(): Response
    {
        $urls = [route('home'), route('join.create'), route('serve'), route('app.get'), route('privacy'), route('terms')];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url).'</loc></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        if (! app()->isProduction()) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $disallow = ['/admin', '/dashboard', '/roster', '/scan', '/e/', '/notifications', '/profile', '/login', '/forgot-password', '/reset-password', '/join/thanks'];
            $body = "User-agent: *\n".collect($disallow)->map(fn ($p) => "Disallow: $p\n")->implode('')."\nSitemap: ".route('sitemap')."\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
