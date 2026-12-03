<?php

declare(strict_types=1);

namespace Wurk\Marketing\Support;

use Wurk\Audit\Contracts\AuditLog;
use Wurk\Marketing\Models\Influencer;
use Wurk\Marketing\Models\InfluencerRequest;

/**
 * Sample influencers (Sprint 69) so a new server's influencer directory isn't empty. Invented names, no photos (the
 * directory shows initials), no phone, email, bank details or links to real accounts; marked "Sample" everywhere, kept
 * out of search engines and the sitemap, on the Free plan, and removed in one click before launch.
 */
final readonly class SampleInfluencers
{
    /** @var list<array{0: string, 1: string, 2: string, 3: list<string>, 4: list<array{0: string, 1: int}>, 5: list<string>, 6: string}> */
    public const PEOPLE = [
        ['Lerato M.', 'Johannesburg', 'Soweto', ['beauty', 'hair'], [['instagram', 18400], ['tiktok', 26100]], ['English', 'isiZulu', 'Sesotho'], 'Braids, wigs and honest salon reviews from Soweto. I visit, I try, I tell my followers straight.'],
        ['Thabo K.', 'Pretoria', 'Mamelodi', ['food', 'events'], [['tiktok', 41200], ['instagram', 9800]], ['English', 'Sepedi'], 'Shisanyama, kotas and Sunday lunches — short food videos of places worth the drive in Tshwane.'],
        ['Ayesha P.', 'Durban', 'Umhlanga', ['food', 'family'], [['instagram', 22700], ['facebook', 12300]], ['English'], 'Curries, family days out and kid-friendly restaurants on the KZN coast.'],
        ['Sipho N.', 'Cape Town', 'Khayelitsha', ['fitness', 'health'], [['tiktok', 15300], ['youtube', 4100]], ['English', 'isiXhosa'], 'Home workouts, local gyms and running clubs. Fitness that costs less than a taxi fare.'],
        ['Naledi D.', 'Bloemfontein', 'Mangaung', ['fashion', 'beauty'], [['instagram', 12900], ['tiktok', 8800]], ['English', 'Sesotho', 'Afrikaans'], 'Local designers, thrift finds and boutique try-ons in the Free State.'],
        ['Johan V.', 'Gqeberha', 'Walmer', ['cars', 'home'], [['youtube', 9600], ['facebook', 14200]], ['English', 'Afrikaans'], 'Workshops, detailers and DIY at home — I review the people who fix things.'],
        ['Zanele B.', 'Johannesburg', 'Sandton', ['weddings', 'events'], [['instagram', 33500], ['tiktok', 19800]], ['English', 'isiZulu'], 'Wedding venues, décor, cakes and caterers — planning tips from someone who has done fifty weddings.'],
        ['Kagiso T.', 'Polokwane', 'Seshego', ['comedy', 'business'], [['tiktok', 57400], ['facebook', 21000]], ['English', 'Sepedi', 'Xitsonga'], 'Skits about small-business life. Local shops love the shout-outs; customers love the jokes.'],
        ['Fatima A.', 'Cape Town', 'Bo-Kaap', ['food', 'travel'], [['instagram', 27300], ['tiktok', 11600]], ['English', 'Afrikaans'], 'Cape Malay cooking, bakeries and hidden coffee spots for visitors and locals.'],
        ['Mpho S.', 'Mbombela', 'White River', ['travel', 'family'], [['instagram', 10400], ['facebook', 16800]], ['English', 'siSwati'], 'Lodges, day trips and family weekends in the Lowveld.'],
        ['Ruan L.', 'Stellenbosch', 'Idas Valley', ['food', 'music'], [['instagram', 8700], ['youtube', 6300]], ['English', 'Afrikaans'], 'Live music nights, wine farms and the restaurants that host them.'],
        ['Precious O.', 'East London', 'Quigney', ['kids', 'family', 'health'], [['facebook', 19100], ['instagram', 7400]], ['English', 'isiXhosa'], 'Mom of three: crèches, kids’ parties, doctors and dentists we trust in Buffalo City.'],
    ];

    public function __construct(private Influencers $influencers, private AuditLog $audit) {}

    /** Adds the samples that aren't there yet. @return int how many were added */
    public function add(): int
    {
        $n = 0;
        foreach (self::PEOPLE as [$name, $city, $suburb, $niches, $platforms, $languages, $bio]) {
            if (Influencer::query()->where('sample', true)->where('name', $name)->exists()) {
                continue;
            }
            $i = $this->influencers->create($name, null, null, null, true);
            $i->update(['bio' => $bio, 'city' => $city, 'suburb' => $suburb, 'niches' => $niches, 'languages' => $languages,
                'platforms' => array_map(fn ($p) => ['platform' => $p[0], 'handle' => 'sample', 'url' => '', 'followers' => $p[1]], $platforms),
                'rates' => 'Sample profile — not a real person', 'samples' => [], 'status' => 'live', 'approved_at' => now()]);
            $n++;
        }

        return $n;
    }

    public function count(): int
    {
        return Influencer::query()->where('sample', true)->count();
    }

    /** @return int how many were removed (with any requests businesses sent them) */
    public function remove(): int
    {
        $ids = Influencer::query()->where('sample', true)->pluck('id');
        InfluencerRequest::query()->whereIn('influencer_id', $ids)->delete();
        $n = Influencer::query()->whereIn('id', $ids)->delete();
        $this->audit->record('influencers.samples_removed', 'directory', 'influencers', ['removed' => $n], ['platform' => true]);

        return (int) $n;
    }
}
