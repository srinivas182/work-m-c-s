<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Wurk\Marketing\Models\Listing;
use Wurk\Security\Contracts\PlatformSettings;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Tenancy\Contracts\TenantProvisioner;
use Wurk\Website\Contracts\SampleSites;

/**
 * Sample businesses for the directory (Sprint 67), so a new server's directory has something to show before real
 * businesses join. Invented names in different trades and towns, each with a published website from its design.
 * Every one is marked "Sample" wherever the public sees it (handles start with `sample-`), never has real reviews (only its
 * design's example ones, marked as samples), and HQ
 * removes them all with one click.
 */
final readonly class SampleBusinesses
{
    public const PREFIX = 'sample-';

    /** Sprint 71: samples carry their design's full example business. */
    public const VERSION = 3; // 74: and a demo pin on the map

    /** [handle, name, design, suburb, city, lat, lng] — 74: a demo pin about the middle of its suburb */
    public const BUSINESSES = [
        ['thandis-braids', 'Thandi’s Braids & Beauty', 'salon-hair-braids', 'Orlando West', 'Soweto', -26.24, 27.909],
        ['sharp-lines-barbers', 'Sharp Lines Barbers', 'barbershop-classic', 'Site C', 'Khayelitsha', -34.03, 18.68],
        ['umoya-day-spa', 'Umoya Day Spa', 'spa-day-spa', 'Umhlanga', 'Durban', -29.726, 31.084],
        ['kasi-fit-studio', 'Kasi Fit Studio', 'fitness-gym-studio', 'Mamelodi East', 'Pretoria', -25.714, 28.4],
        ['mamas-kitchen-catering', 'Mama’s Kitchen Catering', 'catering-events', 'Mitchells Plain', 'Cape Town', -34.049, 18.617],
        ['corner-fresh-spaza', 'Corner Fresh Spaza', 'spaza-corner-shop', 'Tembisa', 'Ekurhuleni', -25.9964, 28.2268],
        ['ridge-auto-workshop', 'Ridge Auto Workshop', 'mechanics-workshop', 'Pinetown', 'Durban', -29.816, 30.858],
        ['sparkle-home-cleaning', 'Sparkle Home Cleaning', 'cleaning-home', 'Randburg', 'Johannesburg', -26.094, 28.001],
        ['bright-minds-tutoring', 'Bright Minds Tutoring', 'education-tutor', 'Hatfield', 'Pretoria', -25.748, 28.237],
        ['lens-and-light-photo', 'Lens & Light Photography', 'events-photographer', 'Observatory', 'Cape Town', -33.938, 18.472],
        ['green-valley-farm', 'Green Valley Family Farm', 'farm-produce', 'Tzaneen', 'Limpopo', -23.8332, 30.1635],
        ['safe-home-security', 'SafeHome Security', 'security-armed-response', 'Centurion', 'Pretoria', -25.86, 28.189],
        ['smile-dental', 'Smile Dental Practice', 'health-dental', 'Morningside', 'Durban', -29.827, 31.02],
        ['mzansi-shuttles', 'Mzansi Shuttles & Tours', 'transport-shuttles-tours', 'Sea Point', 'Cape Town', -33.918, 18.388],
        ['stitch-and-style', 'Stitch & Style Tailors', 'tailor-made-to-measure', 'Newtown', 'Johannesburg', -26.204, 28.033],
    ];

    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private Directory $directory) {}

    /** Creates the sample businesses that aren't there yet. Returns how many were added. */
    public function add(): int
    {
        $added = 0;
        foreach (self::BUSINESSES as [$handle, $name, $design, $suburb, $city, $lat, $lng]) {
            $handle = self::PREFIX.$handle;
            $existed = $this->tenants->findByHandle($handle) !== null;
            if (! $existed) {
                Artisan::call('tenants:create', ['name' => $name, '--handle' => $handle, '--no-interaction' => true]);
                $added++;
            }
            $tenant = $this->tenants->findByHandle($handle);
            if ($tenant === null) {
                continue;
            }
            $this->context->run($tenant, fn () => app(SampleSites::class)->publish($design, refill: $existed)); // 71: older samples get their design's example content too
            $this->directory->refresh($tenant);
            Listing::query()->whereKey($tenant->tenantId())->update(['suburb' => $suburb, 'city' => $city, 'owner_set' => true, 'lat' => $lat, 'lng' => $lng, 'pin_source' => 'sample']);
            $this->directory->refresh($tenant);
        }
        app(PlatformSettings::class)->set('directory.samples_version', self::VERSION, null);

        return $added;
    }

    /**
     * Sprint 71: every deploy — sample businesses made before they carried their design's photos, prices, team, hours
     * and reviews get them, once. Never brings back samples HQ removed.
     */
    public function needsUpgrade(): bool
    {
        return $this->count() > 0 && (int) app(PlatformSettings::class)->get('directory.samples_version', 1) < self::VERSION;
    }

    /** Removes every sample business and everything in it. Returns how many. */
    public function remove(): int
    {
        $removed = 0;
        foreach (DB::table('tenants')->where('handle', 'like', self::PREFIX.'%')->where('status', '!=', 'deleted')->pluck('id') as $id) {
            Listing::query()->whereKey((string) $id)->delete();
            app(TenantProvisioner::class)->archive((string) $id);
            app(TenantProvisioner::class)->purge((string) $id);
            $removed++;
        }

        return $removed;
    }

    public function count(): int
    {
        return DB::table('tenants')->where('handle', 'like', self::PREFIX.'%')->where('status', '!=', 'deleted')->count();
    }

    public static function isSample(?string $handle): bool
    {
        return $handle !== null && str_starts_with($handle, self::PREFIX);
    }
}
