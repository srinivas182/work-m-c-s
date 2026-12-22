<?php

declare(strict_types=1);

namespace Wurk\Shop\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Wurk\Messaging\Contracts\Messenger;
use Wurk\Shop\Mail\BackInStockMail;
use Wurk\Shop\Models\Product;
use Wurk\Shop\Models\StockAlert;
use Wurk\Shop\Models\Variant;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/** 123.5: a sold-out choice is back — everyone who asked is told once, by email (or SMS when that's all they gave). */
final class NotifyBackInStock implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public function __construct(public string $tenantId, public string $variantId) {}

    public function handle(TenantDirectory $tenants, TenantContext $context): void
    {
        $tenant = $tenants->find($this->tenantId);
        if ($tenant === null || ! $tenant->isActive()) {
            return;
        }
        $context->run($tenant, function () use ($tenant): void {
            $variant = Variant::query()->find($this->variantId);
            $product = $variant === null ? null : Product::query()->find($variant->product_id);
            if ($variant === null || $product === null || $product->status !== 'published' || ($variant->stock !== null && $variant->stock <= 0)) {
                return;
            }
            $name = $product->name.($variant->label ? " ({$variant->label})" : '');
            $link = (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$tenant->handle().'.'.config('wurk.domains.root').'/shop/'.$product->slug;
            foreach (StockAlert::query()->where('variant_id', $variant->id)->whereNull('notified_at')->limit(500)->get() as $alert) {
                try {
                    if ($alert->email !== null) {
                        Mail::to($alert->email)->send(new BackInStockMail($tenant->displayName(), $name, $link));
                    } elseif ($alert->phone !== null && app(Messenger::class)->channelActive('sms')) {
                        app(Messenger::class)->sms($alert->phone, "{$name} is back at {$tenant->displayName()}: {$link}", 'back_in_stock');
                    }
                    $alert->update(['notified_at' => now()]);
                } catch (\Throwable $e) {
                    report($e); // the rest are still told; this one is tried again next time it comes back
                }
            }
        });
    }
}
