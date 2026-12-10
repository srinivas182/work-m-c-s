<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithShards;
use Wurk\Platform\Contracts\JobRequests;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\SiteBuilder;

uses(InteractsWithShards::class);

/** Sprint 108: existing websites of businesses that use jobs get "Track my job" in the footer, once. */
it('adds Track my job to the footer of businesses that use jobs, once, and leaves the rest alone', function () {
    $this->artisan('website:install-templates', ['--only' => ['salon-hair-braids']]);
    $this->createShards(1);
    $motors = $this->createTenant('zulu-motors');
    $salon = $this->createTenant('glow-salon');
    $ctx = app(TenantContext::class);
    foreach ([$motors, $salon] as $t) {
        $ctx->run($t, fn () => app(SiteBuilder::class)->apply('salon-hair-braids'));
    }
    $usesJobs = ['zulu-motors' => true, 'glow-salon' => false];
    app()->instance(JobRequests::class, new class($usesJobs) implements JobRequests
    {
        /** @param array<string, bool> $uses */
        public function __construct(private array $uses) {}

        public function fromWebsite(string $name, ?string $phone, ?string $email, string $subject, string $problem, array $answers = []): ?array
        {
            return null;
        }

        public function usesJobs(): bool
        {
            return $this->uses[app(TenantContext::class)->current()->handle()] ?? false;
        }
    });
    Queue::fake();

    $this->artisan('website:footer-links')->expectsOutputToContain('Footer links added to 1 website')->assertSuccessful();
    $this->artisan('website:footer-links')->expectsOutputToContain('Footer links added to 0 websites')->assertSuccessful();

    $footer = fn ($t) => $ctx->run($t, fn () => collect(Site::query()->first()->menus['footer'] ?? [])->pluck('href')->all());
    expect($footer($motors))->toContain('/track', '/account')->and($footer($salon))->not->toContain('/track')->and($footer($salon))->toContain('/account'); // My account (110): customer accounts are on
});
