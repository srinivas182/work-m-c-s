<?php

declare(strict_types=1);

namespace Wurk\Platform\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Sprint 112: the step from a form on a business's site to the payment page (Paystack, Yoco…). A redirect straight
 * after the form posts is blocked by the page's own protection (Content-Security-Policy form-action 'self') — Pay did
 * nothing on /gift. So: our own page, which goes on to the payment page as an ordinary link, at once.
 */
final class OnToPayment
{
    public static function to(string $url): Response|RedirectResponse
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || $host === request()->getHost()) {
            return redirect()->to($url); // our own hand-off page: a redirect is fine
        }
        $e = e($url);
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            ."<meta http-equiv=\"refresh\" content=\"0;url={$e}\"><title>Taking you to pay…</title></head>"
            .'<body style="font-family:system-ui,sans-serif;max-width:32rem;margin:15vh auto;padding:0 1.5rem;text-align:center">'
            ."<p>Taking you to the secure payment page…</p><p><a href=\"{$e}\" style=\"font-weight:600\">Continue to pay</a></p></body></html>";

        return new Response($html, 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'"]);
    }
}
