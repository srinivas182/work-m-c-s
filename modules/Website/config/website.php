<?php

declare(strict_types=1);

return [
    // Curated, self-hosted pairings (no Google Fonts requests from public sites).
    'font_pairings' => [
        'modern' => ['label' => 'Modern — Plus Jakarta Sans & Inter', 'display' => 'Plus Jakarta Sans', 'body' => 'Inter'],
        'classic' => ['label' => 'Classic — Playfair Display & Source Sans 3', 'display' => 'Playfair Display', 'body' => 'Source Sans 3'],
        'friendly' => ['label' => 'Friendly — Nunito & Nunito Sans', 'display' => 'Nunito', 'body' => 'Nunito Sans'],
        'elegant' => ['label' => 'Elegant — Cormorant Garamond & Lato', 'display' => 'Cormorant Garamond', 'body' => 'Lato'],
        'bold' => ['label' => 'Bold — Archivo & Archivo', 'display' => 'Archivo', 'body' => 'Archivo'],
        'clean' => ['label' => 'Clean — DM Sans & DM Sans', 'display' => 'DM Sans', 'body' => 'DM Sans'],
        'editorial' => ['label' => 'Editorial — Fraunces & Work Sans', 'display' => 'Fraunces', 'body' => 'Work Sans'],
        'technical' => ['label' => 'Technical — Space Grotesk & IBM Plex Sans', 'display' => 'Space Grotesk', 'body' => 'IBM Plex Sans'],
        // Sprint 43: the Signature designs' pairings — fashion-magazine contrast and a quiet couture serif.
        'couture' => ['label' => 'Couture — Bodoni Moda & Jost', 'display' => 'Bodoni Moda', 'body' => 'Jost'],
        'atelier' => ['label' => 'Atelier — Cormorant Garamond & Manrope', 'display' => 'Cormorant Garamond', 'body' => 'Manrope'],
        // Sprint 44: a book-face serif with a crisp grotesque (apothecary brands), and a lively grotesque for busy shops.
        'apothecary' => ['label' => 'Apothecary — Newsreader & Instrument Sans', 'display' => 'Newsreader', 'body' => 'Instrument Sans'],
        'market' => ['label' => 'Market — Bricolage Grotesque & Figtree', 'display' => 'Bricolage Grotesque', 'body' => 'Figtree'],
        // Sprint 44: a condensed athletic display face for gyms and sport, with a neutral sans.
        'athletic' => ['label' => 'Athletic — Big Shoulders & Inter', 'display' => 'Big Shoulders', 'body' => 'Inter'],
        // Sprint 46 (hospitality): a fine modern serif for restaurants, a friendly bakery serif, and a heritage book face for lodges.
        'brasserie' => ['label' => 'Brasserie — Instrument Serif & Outfit', 'display' => 'Instrument Serif', 'body' => 'Outfit'],
        'bakehouse' => ['label' => 'Bakehouse — Young Serif & Karla', 'display' => 'Young Serif', 'body' => 'Karla'],
        'lodge' => ['label' => 'Lodge — EB Garamond & Mulish', 'display' => 'EB Garamond', 'body' => 'Mulish'],
        // Sprint 47 (catering): flared capitals for celebrations, a crisp grotesque for offices, and a round, homely face.
        'banquet' => ['label' => 'Banquet — Marcellus & Lexend', 'display' => 'Marcellus', 'body' => 'Lexend'],
        'office' => ['label' => 'Office — Sora & Public Sans', 'display' => 'Sora', 'body' => 'Public Sans'],
        'homely' => ['label' => 'Homely — Fredoka & Rubik', 'display' => 'Fredoka', 'body' => 'Rubik'],
    ],

    'corner_styles' => ['square', 'soft', 'round'],

    // Slugs that belong to the site engine (sitemaps, assets, feeds — Sprint 5).
    'reserved_slugs' => ['account', 'admin', 'job', 'track', 'api', 'assets', 'build', 'cart', 'checkout', 'records', 'feed', 'llms.txt', 'login', 'robots.txt', 'search', 'sitemap', 'stay-in-touch', 'sitemap.xml', 'static', 'wurk'],

    'max_document_bytes' => 512 * 1024,

    // Photo uploads (Sprint 4.3). Phone photos are often 4–8 MB; everything is
    // resized, so the limit is generous while the stored result stays small.
    'uploads' => [
        'max_kb' => 10 * 1024,
        'max_side' => 8000,
        'max_pixels' => 40_000_000,
        'widths' => [640, 1600],
        'webp_quality' => 80,
    ],
    // Short videos (Sprint 20.2) for the video hero and the Video section: re-encoded with ffmpeg, so only a clean,
    // light H.264 file is ever served, with a still poster for "reduce motion" and Save-Data.
    'videos' => [
        'max_mb' => 20,
        'max_seconds' => 30,
        'max_width' => 1280,
    ],
    'max_blocks' => 80,
    // Files visitors attach to forms: removed this many months after their enquiry, once it's archived (POPIA: no longer than needed).
    'form_files_months' => 12,
    // Sprint 133: designs replaced by the redesign. Their files are gone; each deploy's website:install-templates retires them
    // here, so new businesses no longer see them. Sites already built from one keep their pages — a site copies its design.
    'retired_templates' => ['hospitality-hotel', 'beauty-makeup-bridal'],
];
