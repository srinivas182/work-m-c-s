<?php

declare(strict_types=1);

namespace Wurk\Website\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\ProductCatalog;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\PageVersion;
use Wurk\Website\Support\Menus;
use Wurk\Website\Support\Pages;
use Wurk\Website\Support\ScheduledPublishing;
use Wurk\Website\Support\SiteCheck;

/**
 * Easy edit (Sprint 80): the page as visitors see it, with words to tap and sections to edit — for owners on a phone
 * who'd rather not learn an editor. Saving and publishing go through the same draft endpoints as the full editor.
 */
final class EasyEditController
{
    public function show(Request $request, Pages $pages, TenantContext $context, ?string $page = null): Response|RedirectResponse
    {
        $site = $pages->ensureSite();
        $model = $page === null ? Page::query()->where('kind', 'page')->where('is_home', true)->first() : Page::query()->find($page);
        if ($model === null) {
            abort_if($page !== null, 404);

            return redirect()->route('tenant.website.pages');
        }
        $base = route('tenant.website.pages', [], false).'/'.$model->id;
        $live = $model->published_version_id === null ? null : (string) PageVersion::query()->whereKey($model->published_version_id)->value('content');

        return Inertia::render('Website::EasyEdit', [
            'page' => ['id' => $model->id, 'title' => $model->title, 'slug' => $model->slug, 'is_home' => (bool) $model->is_home],
            'revision' => $model->draft_revision,
            'content' => json_decode($model->draft, true),
            'published' => $model->published_version_id !== null,
            'unpublishedChanges' => $live === null || json_decode($live, true) !== json_decode($model->draft, true),
            'canPublish' => (bool) $request->user()?->can('website.publish'),
            'scheduledAt' => app(ScheduledPublishing::class)->when($model->id)?->toIso8601String(), // 81
            'kind' => $model->kind,
            'businessName' => $context->current()->displayName(),
            'branding' => $site->branding,
            'menus' => app(Menus::class)->resolve($site),
            'products' => app(ProductCatalog::class)->published(),
            'pages' => Page::query()->where(fn ($q) => $q->where('kind', 'page')->orWhereKey($model->id))->orderBy('position')->get(['id', 'title', 'is_home'])->toArray(),
            'urls' => [
                'pages' => route('tenant.website.pages', [], false),
                'easy' => route('tenant.website.easy', [], false),
                'draft' => $base.'/draft',
                'publish' => $base.'/publish',
                'schedule' => $base.'/schedule',
                'photos' => route('tenant.website.photos', [], false),
                'advanced' => route('tenant.website.editor', ['page' => $model->id], false),
                'check' => route('tenant.website.check', [], false),
                'headlines' => route('tenant.website.headlines', [], false), // 137
                'live' => route('tenant.website.preview', ['page' => $model->is_home ? '' : $model->slug, 'mode' => 'published'], false),
            ],
        ]);
    }

    public function check(SiteCheck $check): JsonResponse
    {
        return new JsonResponse($check->run());
    }
}
