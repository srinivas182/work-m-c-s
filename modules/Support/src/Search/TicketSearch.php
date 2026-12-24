<?php

declare(strict_types=1);

namespace Wurk\Support\Search;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Wurk\Support\Models\SupportTicket;

/** 128.2: support tickets in WURK HQ's top bar search — by number or subject. */
final class TicketSearch
{
    /** @return list<array{title: string, detail: string|null, href: string}> */
    public function __invoke(string $q, Request $request): array
    {
        if (! Gate::forUser($request->user())->allows('support.manage')) {
            return [];
        }
        $number = preg_match('/^#?0*(\d{1,9})$/', trim($q), $m) === 1 ? (int) $m[1] : null;

        return array_values(SupportTicket::query()
            ->where(fn ($w) => $w->where('subject', 'like', '%'.$q.'%')->when($number !== null, fn ($w) => $w->orWhere('number', $number)))
            ->orderByDesc('created_at')->limit(5)->get()
            ->map(fn (SupportTicket $t) => ['title' => '#'.$t->number.' · '.$t->subject, 'detail' => ucfirst(str_replace('_', ' ', $t->status)),
                'href' => route('admin.support.show', ['number' => $t->number], false)])->all());
    }
}
