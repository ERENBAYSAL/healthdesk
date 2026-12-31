<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Arama motorlarinin gezmemesi gereken, giris isteyen ve islevsel yollar.
     * Bu bir guvenlik onlemi degil, yalnizca dizin temizligidir; koruma giris ve yetki kontrolundedir.
     */
    private const DISALLOW = [
        '/admin', '/staff', '/doctor/', '/doctors/', '/patient/', '/appointments/', '/medical-records',
        '/invoices/', '/prescriptions/', '/lab-results/', '/notifications', '/profile', '/triage',
        '/health-tools', '/dashboard', '/api/', '/login', '/register', '/forgot-password',
        '/reset-password/', '/verify-email', '/confirm-password', '/locale/', '/waitlist/',
    ];

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        foreach (self::DISALLOW as $path) {
            $lines[] = 'Disallow: ' . $path;
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . url('/sitemap.xml');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [url('/'), route('doctors.index'), route('legal.privacy'), route('legal.terms')];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>' . e($url) . '</loc></url>' . "\n";
        }

        $xml .= '</urlset>' . "\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
