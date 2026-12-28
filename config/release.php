<?php

declare(strict_types=1);

/*
 * Sprint 17.2: steps a release runs after migrating, once per environment (`php artisan release:tasks`).
 *
 * - `every`: run on every deploy.
 * - `once`: keyed by the version that introduced them. They are the commands from docs/deployment/docker.md's
 *   version-specific steps, and each must be safe to run again. Steps that need a person (adding agents, evaluating the
 *   receptionist with real keys, importing photos) stay in docker.md.
 */
return [
    'every' => [
        'permissions:sync',
        'packages:install-defaults', // Sprint 66: Start, Grow and Pro on a new installation; nothing once any package exists
        'directory:samples --if-empty', // Sprint 67: sample businesses on a new server's directory, once; HQ removes them in Admin
        'directory:samples --upgrade', // Sprint 71: older samples get their design's photos, prices, team, hours and reviews, once
        'help:job-articles', // Sprint 105: the help articles on job cards, once (skipped when the Jobs category exists)
        'agents:library', // Sprint 134b: new Share & Earn library posts (never restores ones HQ deleted)
        'influencers:samples --if-empty', // Sprint 69: twelve sample influencers (71: the influencer directory starts open; HQ can close it)
    ],
    'once' => [
        '0.14.0' => ['crm:link-existing'],
        '0.15.0' => ['portal:index-memberships'],
        '0.16.0' => ['website:install-templates'],
        '0.17.0' => ['credits:rollup-usage --since=2026-01-01', 'plans:snapshot-mrr'],
        '0.18.0' => ['success:score'],
        '0.21.0' => ['website:install-templates'],
        '1.0.0-rc.4' => ['website:install-templates'], // 29.2: photos replaced in 23 designs
        '1.0.0-rc.11' => ['website:install-templates'], // photos that didn't fit their trade replaced in 11 designs
        '1.0.0-rc.12' => ['website:install-templates'], // Sprint 41: the 12 beauty & wellness designs rebuilt, 82 new photos
        '1.0.0-rc.13' => ['website:install-templates'], // Sprint 43: the three salon designs rebuilt in the Signature look, 51 new photos
        '1.0.0-rc.14' => ['website:install-templates'], // Sprint 44: barbershops, spas and beauty supplies rebuilt in the Signature look
        '1.0.0-rc.15' => ['website:install-templates'], // Sprint 45: fitness and health rebuilt in the Signature look
        '1.0.0-rc.16' => ['website:install-templates'], // Sprint 46: hospitality (guesthouse, restaurant, café) rebuilt in the Signature look
        '1.0.0-rc.17' => ['website:install-templates'], // Sprint 47: catering (events, office, home kitchen) rebuilt in the Signature look
        '1.0.0-rc.18' => ['website:install-templates'], // Sprint 48: tailoring & fashion rebuilt in the Signature look
        '1.0.0-rc.19' => ['website:install-templates'], // Sprint 49: retail (boutique, general dealer, gifts) rebuilt in the Signature look
        '1.0.0-rc.20' => ['website:install-templates'], // Sprint 50: spaza & grocery (corner shop, fresh market, wholesale) rebuilt in the Signature look
        '1.0.0-rc.21' => ['website:install-templates'], // Sprint 51: trades & home (builder, home services, solar) rebuilt in the Signature look
        '1.0.0-rc.22' => ['website:install-templates'], // Sprint 52: professional services (advisory, agency, coach) rebuilt in the Signature look
        '1.0.0-rc.23' => ['website:install-templates'], // Sprint 53: legal & accounting (law firm, accountants, registrations) rebuilt in the Signature look
        '1.0.0-rc.24' => ['website:install-templates'], // Sprint 54: car mechanics and car wash (workshop, panel & electrical, tyres; drive-in, detailing, mobile) rebuilt in the Signature look
        '1.0.0-rc.25' => ['website:install-templates'], // Sprint 55: cleaning (home, commercial, carpet & pressure washing) rebuilt in the Signature look
        '1.0.0-rc.26' => ['website:install-templates'], // Sprint 56: real estate (agency, new development, rentals & management) rebuilt in the Signature look
        '1.0.0-rc.27' => ['website:install-templates'], // Sprint 57: education & training (tutor, early learning, driving school) rebuilt in the Signature look
        '1.0.0-rc.28' => ['website:install-templates'], // Sprint 58: schools (primary, high school, skills academy) rebuilt in the Signature look
        '1.0.0-rc.29' => ['website:install-templates'], // Sprint 59: church & NGO (community church, charity, youth ministry) rebuilt in the Signature look
        '1.0.0-rc.30' => ['website:install-templates'], // Sprint 60: events & creative (photographer, venue & planner, DJ & sound) rebuilt in the Signature look
        '1.0.0-rc.31' => ['website:install-templates'], // Sprint 61: funeral services (funeral home, funeral cover, tombstones) rebuilt in the Signature look
        '1.0.0-rc.32' => ['website:install-templates'], // Sprint 62: security (armed response, guarding, installations) rebuilt in the Signature look
        '1.0.0-rc.33' => ['website:install-templates'], // Sprint 63: transport & logistics (shuttles & tours, couriers & removals, freight) rebuilt in the Signature look
        '1.0.0-rc.34' => ['website:install-templates'], // Sprint 64: agriculture (family farm, agri supplies, co-operative) rebuilt in the Signature look — every category is now Signature
        '1.0.0-rc.35' => ['website:install-templates', 'website:footer-links'], // Sprints 105–110: "Track my job" and "My account" in footers (new sites and existing ones), a street address on on-site quote forms
        '1.0.0-rc.36' => ['website:install-templates', 'website:footer-links'], // Sprint 112: the braids design without sample hours or claims; "Track my job" again now that a business with jobs on its board counts as using jobs
        '1.0.0-rc.37' => ['jobs:repair-switched-off', 'website:footer-links', 'website:retire-sample-claims'], // Sprint 113: workshops stored as "jobs off" by mistake get jobs back (quote form, "Track my job"); old design claims (hours, "hair included") leave existing sites; on-site quote forms ask for the street address
        '1.0.0-rc.38' => ['website:retire-sample-claims'], // Sprint 114: again — 113 corrected drafts but couldn't change live pages (published versions are kept as they were), and missed the braids menu; the corrected copy now goes live as a new version
        '1.0.0-rc.39' => ['website:install-templates'], // Sprints 133–134a: the 21 redesigned designs (stays, salons, food, trades, health, retail, car services), the two replaced ones retired, the solar calculator, takeaway order box and boutique sizes
        '1.0.0-rc.40' => ['website:install-templates'], // Sprint 135a: consultant & coach, advisory practice and agency redesigned (session, trust and showreel openings)
        '1.0.0-rc.41' => ['website:install-templates'], // Sprint 135b: attorneys, accounting & tax and business registration redesigned (counsel, plans and express openings); memberships strips and the coach's welcome video place
        '1.0.0-rc.42' => ['website:install-templates'], // Sprint 135c: estate agency, new development and rentals redesigned (finder, launch and paths openings)
        '1.0.0-rc.43' => ['website:install-templates'], // Sprint 136: each redesigned design gets its own page background (sage, sky, butter…)
        '1.0.0-rc.44' => ['website:install-templates'], // Sprint 143: the instant estimate on the home-services design
    ],
];
