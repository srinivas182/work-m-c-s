<?php

declare(strict_types=1);

namespace Wurk\Calls;

use Wurk\Platform\Modules\ModuleServiceProvider;

/** Missed calls (Sprint 35). */
final class CallsServiceProvider extends ModuleServiceProvider
{
    public function permissions(): array
    {
        return [
            ['key' => 'calls.manage', 'label' => 'Missed calls: the business’s WURK number, follow-ups and voice messages'],
            ['key' => 'calls.numbers', 'label' => 'Assign WURK’s phone numbers to businesses', 'scope' => 'platform'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, entitlement?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Missed calls', 'route' => 'tenant.calls', 'icon' => 'phone', 'section' => 'Customers', 'permission' => 'calls.manage', 'entitlement' => 'missed-calls', 'order' => 438],
            ['label' => 'Call numbers', 'route' => 'admin.call-numbers', 'icon' => 'phone', 'section' => 'Platform', 'permission' => 'calls.numbers', 'order' => 62],
        ];
    }
}
