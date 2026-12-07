<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\InteractsWithIdentity;
use Tests\Support\InteractsWithShards;
use Wurk\Access\Actions\Team;
use Wurk\Crm\Contracts\ContactBook;
use Wurk\Crm\Models\Contact;
use Wurk\Crm\Support\Birthdays;
use Wurk\Plans\Actions\PackageCatalog;
use Wurk\Plans\Contracts\Catalog;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AudienceSegments;
use Wurk\Platform\Contracts\MoneyFinders;
use Wurk\Shop\Growth\BoughtTogether;
use Wurk\Shop\Models\Order;
use Wurk\Shop\Models\OrderItem;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ProductCatalog;

/*
 * Sprint 89: birthdays and upsells. A customer's birthday (day and month) is kept on their record; those with a birthday
 * this week who agreed to hear from the business are a campaign audience and money waiting for a birthday treat. From
 * the business's own orders, what's often bought together shows on product pages, and customers who bought one but not
 * the other are money waiting for a suggestion.
 */

uses(InteractsWithIdentity::class, InteractsWithShards::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-05-05 10:00', 'Africa/Johannesburg')); // a Wednesday
    $this->createShards(1);
    $this->glow = $this->createTenant('glow-salon', name: 'Glow Salon');
    $pkg = app(PackageCatalog::class)->create([
        'key' => 'growth', 'name' => 'Growth', 'type' => 'self_managed', 'visibility' => 'public', 'display_order' => 1,
        'monthly_price_cents' => 59900, 'yearly_price_cents' => 599000, 'trial_days' => 14, 'storage_mb' => 1024, 'staff_limit' => 5,
        'multi_branch' => false, 'max_branches' => 1, 'custom_domain' => false, 'monthly_credits' => 0, 'referral_max_levels' => 7,
        'referral_max_commission_bp' => 3000, 'managed_fee_cents' => null, 'modules' => ['website', 'shop', 'crm', 'marketing', 'reports'],
    ], null);
    app(Catalog::class)->subscribe($this->glow->id, $pkg->id, 'monthly', allowTrial: true);
    app(Entitlements::class)->flush();
    $this->in = fn (callable $f) => app(TenantContext::class)->run($this->glow, $f);
    $this->owner = $this->person(['phone' => '+27831000000', 'email' => 'owner@glow.co.za']);
    $this->member($this->owner, $this->glow);
    ($this->in)(fn () => app(Team::class)->add($this->owner->id, 'Zodwa', 'owner'));
    $this->actingAs($this->owner);
});

it('keeps a customer’s birthday — day and month only, and only real days', function () {
    $id = ($this->in)(fn () => app(ContactBook::class)->remember('Thandi Mokoena', '082 555 0101', null, 'form', 'f1', null, 'Form'));
    $url = $this->app("/glow-salon/contacts/{$id}");
    $this->put($url, ['name' => 'Thandi Mokoena', 'phone' => '0825550101', 'birth_day' => 30, 'birth_month' => 2])->assertSessionHasErrors(['birth_day' => 'That day isn’t in that month.']);
    $this->put($url, ['name' => 'Thandi Mokoena', 'phone' => '0825550101', 'birth_day' => 29, 'birth_month' => 2])->assertSessionHasNoErrors();
    $this->get($url)->assertInertia(fn (Assert $p) => $p->where('contact.birth_day', 29)->where('contact.birth_month', 2));
    $this->put($url, ['name' => 'Thandi Mokoena', 'phone' => '0825550101'])->assertSessionHasNoErrors(); // cleared
    ($this->in)(fn () => expect(Contact::query()->find($id)->birth_month)->toBeNull());
});

it('finds birthdays this week among customers who agreed to hear from the business — across New Year, and 29 February', function () {
    ($this->in)(function () {
        $add = function (string $name, string $phone, int $month, int $day, bool $consent) {
            $id = app(ContactBook::class)->remember($name, $phone, null, 'form', $phone, null, 'Form', $consent ? 'form' : null);
            app(ContactBook::class)->setBirthday($id, $month, $day);

            return $id;
        };
        $thandi = $add('Thandi', '0825550101', 5, 7, true);
        $add('Sipho', '0825550102', 5, 9, false); // no consent: never in a birthday campaign
        $add('Lerato', '0825550103', 5, 20, true); // not this week
        $leap = $add('Ayanda', '0825550104', 2, 29, true);
        $newYear = $add('Bongani', '0825550105', 1, 2, true);

        $b = app(Birthdays::class);
        expect(array_column($b->upcoming(7), 'id'))->toBe([$thandi])
            ->and(array_column($b->upcoming(7, CarbonImmutable::parse('2027-02-26')), 'id'))->toBe([$leap]) // 2027 has no 29 Feb: celebrated on the 28th
            ->and(array_column($b->upcoming(7, CarbonImmutable::parse('2027-12-29')), 'id'))->toBe([$newYear])
            ->and(fn () => app(ContactBook::class)->setBirthday($thandi, 4, 31))->toThrow(InvalidArgumentException::class);

        expect(app(AudienceSegments::class)->available())->toHaveKey('birthdays', 'Birthdays in the next 7 days')
            ->and(app(AudienceSegments::class)->contacts('birthdays'))->toBe([$thandi]);
        $found = collect(app(MoneyFinders::class)->all())->firstWhere('key', 'birthdays');
        expect($found['title'])->toBe('1 customer has a birthday this week')->and($found['detail'])->toStartWith('Thandi.')
            ->and($found['ask'])->toBe('Create a 15% birthday coupon that ends in 30 days, then draft an SMS with it to customers whose birthday is in the next 7 days.');
    });
});

it('learns what’s bought together from real orders, shows it on product pages, and finds customers to suggest it to', function () {
    ($this->in)(function () {
        $product = function (string $name, int $cents) {
            $p = Product::query()->create(['name' => $name, 'slug' => Str::slug($name), 'status' => 'published', 'options' => [], 'photos' => ['/photos/'.Str::slug($name).'.jpg']]);

            return [$p, Variant::query()->create(['product_id' => $p->id, 'price_cents' => $cents, 'stock' => null])];
        };
        [$hair, $hairV] = $product('Braiding hair', 12000);
        [$edge, $edgeV] = $product('Edge control', 8000);
        [$comb, $combV] = $product('Wide comb', 3000);
        $n = 0;
        $order = function (string $phone, array $variants, string $status = 'done', int $daysAgo = 10) use (&$n) {
            $o = Order::query()->create(['number' => ++$n, 'status' => $status, 'payment_method' => 'online', 'fulfilment' => 'collection', 'customer_name' => 'C'.$n,
                'customer_phone' => $phone, 'subtotal_cents' => 1, 'total_cents' => 1, 'paid_at' => now()->subDays($daysAgo)]);
            $o->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
            foreach ($variants as $v) {
                OrderItem::query()->create(['order_id' => $o->id, 'variant_id' => $v->id, 'product_name' => 'x', 'unit_cents' => $v->price_cents, 'quantity' => 1,
                    'stock_tracked' => false, 'line_cents' => $v->price_cents]);
            }
        };
        foreach (['+27825550201', '+27825550202', '+27825550203'] as $p) {
            $order($p, [$hairV, $edgeV]); // bought together three times
        }
        foreach (['+27825550211', '+27825550212', '+27825550213', '+27825550214'] as $p) {
            $order($p, [$hairV]); // hair alone: four customers who could use edge control
        }
        $order('+27825550221', [$hairV, $combV]); // once only: not a pair
        $order('+27825550231', [$hairV, $edgeV], 'cancelled'); // not paid: doesn't count

        expect(app(BoughtTogether::class)->pairs())->toBe([
            $hair->id => [['product_id' => $edge->id, 'together' => 3, 'share' => 0.38]], // 3 of hair's 8 paid orders
            $edge->id => [['product_id' => $hair->id, 'together' => 3, 'share' => 1.0]],
        ]);

        $page = collect(app(ProductCatalog::class)->pages())->firstWhere('slug', 'braiding-hair');
        expect($page['together'])->toBe([['name' => 'Edge control', 'slug' => 'edge-control', 'price_cents' => 8000, 'photo' => '/photos/edge-control.jpg']]);

        $found = collect(app(MoneyFinders::class)->all())->firstWhere('key', 'upsell');
        expect($found['title'])->toBe('5 customers bought Braiding hair but not Edge control') // the four, and the one who bought hair with the comb
            ->and($found['cents'])->toBe(6000) // 5 × R80 × 0.15
            ->and($found['ask'])->toBe('Draft an SMS to customers who bought Braiding hair but not Edge control yet, suggesting Edge control with a link to it in my shop.');
        expect(app(AudienceSegments::class)->available())->toHaveKey('upsell');
    });
});

it('finds no pairs when there aren’t enough orders', function () {
    ($this->in)(function () {
        expect(app(BoughtTogether::class)->pairs())->toBe([])->and(app(BoughtTogether::class)->finding())->toBeNull();
    });
});
