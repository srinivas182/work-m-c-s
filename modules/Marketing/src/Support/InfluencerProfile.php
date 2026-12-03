<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Wurk\Marketing\Models\Influencer;

/** The influencer profile form (Sprint 69): the same rules whether HQ or the influencer fills it in. */
final class InfluencerProfile
{
    /** @return array<string, mixed> what to save */
    public static function validated(Request $request, Influencer $influencer, int $maxSamples): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:600'],
            'city' => ['nullable', 'string', 'max:80'],
            'suburb' => ['nullable', 'string', 'max:80'],
            'niches' => ['array', 'max:5'], 'niches.*' => [Rule::in(Influencer::NICHES)],
            'languages' => ['array', 'max:6'], 'languages.*' => ['string', 'max:30'],
            'platforms' => ['array', 'max:6'],
            'platforms.*.platform' => ['required', Rule::in(Influencer::PLATFORMS)],
            'platforms.*.handle' => ['required', 'string', 'max:80'],
            'platforms.*.url' => ['nullable', 'url:https', 'max:300'],
            'platforms.*.followers' => ['required', 'integer', 'min:0', 'max:500000000'],
            'rates' => ['nullable', 'string', 'max:200'],
            'samples' => ['array', 'max:'.($maxSamples === 0 ? 100 : $maxSamples)],
            'samples.*.url' => ['required', 'url:https', 'max:500'],
            'samples.*.caption' => ['nullable', 'string', 'max:160'],
            'payout' => ['nullable', 'array'],
            'payout.holder' => ['nullable', 'string', 'max:120'],
            'payout.bank' => ['nullable', 'string', 'max:80'],
            'payout.account' => ['nullable', 'string', 'regex:/^[0-9 ]{6,20}$/'],
            'payout.branch' => ['nullable', 'string', 'max:12'],
        ], ['samples.max' => $maxSamples === 0 ? 'Up to 100 samples.' : "Your plan allows {$maxSamples} samples of your work."]);
        $payout = array_filter((array) ($d['payout'] ?? []), fn ($v) => is_string($v) && trim($v) !== '');

        return [
            'name' => $d['name'], 'bio' => $d['bio'] ?? null, 'city' => $d['city'] ?? null, 'suburb' => $d['suburb'] ?? null,
            'niches' => array_values(array_unique($d['niches'] ?? [])), 'languages' => array_values($d['languages'] ?? []),
            'platforms' => array_values(array_map(fn ($p) => ['platform' => $p['platform'], 'handle' => ltrim(trim($p['handle']), '@'), 'url' => $p['url'] ?? '', 'followers' => (int) $p['followers']], $d['platforms'] ?? [])),
            'rates' => $d['rates'] ?? null,
            'samples' => array_values(array_map(fn ($s) => ['url' => $s['url'], 'caption' => (string) ($s['caption'] ?? '')], $d['samples'] ?? [])),
            // Bank details only replace what's saved when all of them are given (they're never sent back to the page).
            ...(isset($payout['holder'], $payout['bank'], $payout['account']) ? ['payout' => $payout] : []),
        ];
    }

    /** A photo uploaded by HQ or the influencer: kept on WURK's own file storage (nothing loaded from other sites). */
    public static function savePhoto(Influencer $i, UploadedFile $file): void
    {
        $disk = Storage::disk((string) config('wurk.site_assets_disk', 'public')); // the disk websites' photos are served from
        $path = $disk->putFile('influencers', $file);
        if ($path === false) {
            return;
        }
        $i->update(['photo' => $disk->url($path)]);
    }

    /** @return array<string, mixed> the profile for a form (never the bank details) */
    public static function forForm(Influencer $i): array
    {
        return ['id' => $i->id, 'slug' => $i->slug, 'name' => $i->name, 'phone' => $i->phone, 'email' => $i->email, 'bio' => $i->bio, 'photo' => $i->photo,
            'city' => $i->city, 'suburb' => $i->suburb, 'niches' => $i->niches ?? [], 'languages' => $i->languages ?? [], 'platforms' => $i->platforms ?? [],
            'rates' => $i->rates, 'samples' => $i->samples ?? [], 'hasPayout' => ($i->payout ?? []) !== [], 'status' => $i->status, 'plan' => $i->plan,
            'plan_until' => $i->plan_until?->toIso8601String(), 'plan_requested' => $i->plan_requested, 'verified' => $i->verified, 'sample' => $i->sample,
            'missing' => $i->missing(), 'completeness' => $i->completeness()];
    }

    /** @return array<string, mixed> what the public sees: never contact or bank details */
    public static function forPublic(Influencer $i): array
    {
        return ['slug' => $i->slug, 'name' => $i->name, 'bio' => $i->bio, 'photo' => $i->photo, 'city' => $i->city, 'suburb' => $i->suburb,
            'niches' => $i->niches ?? [], 'languages' => $i->languages ?? [], 'rates' => $i->rates, 'verified' => $i->verified, 'sample' => $i->sample,
            'platforms' => array_map(fn ($p) => ['platform' => $p['platform'], 'handle' => $p['handle'], 'url' => $p['url'] ?? '', 'followers' => (int) $p['followers']], $i->platforms ?? []),
            'followers' => $i->followers(), 'samples' => $i->samples ?? []];
    }
}
