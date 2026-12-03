<?php

declare(strict_types=1);

namespace Wurk\Website\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Platform\Contracts\PushNotifications;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;
use Wurk\Website\Ai\PostWriter;
use Wurk\Website\Http\Controllers\PostsController;
use Wurk\Website\Models\Page;
use Wurk\Website\Models\Site;
use Wurk\Website\Support\Pages;

/**
 * Weekly (Sprint 32): for businesses that asked, WURK AI writes the next post as a draft and the owner is told. A draft
 * still waiting means no new one (they never pile up). Published only for owners who switched that on.
 */
final class WritePostsCommand extends Command
{
    protected $signature = 'website:write-posts';

    protected $description = 'Write this week’s post drafts for businesses that asked';

    public function handle(TenantDirectory $tenants, TenantContext $context): int
    {
        $written = 0;
        $ids = DB::table('tenants')->pluck('id')->map(fn ($id) => (string) $id)->all();
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($tenants->activeAmong($chunk) as $tenant) {
                try {
                    $written += (int) $context->run($tenant, function () use ($tenant): int {
                        $writer = app(PostWriter::class);
                        if (! Site::query()->whereKey($tenant->tenantId())->exists() || ! $writer->settings()['weekly'] || ! PostsController::aiIncluded()
                            || Page::query()->where('kind', 'post')->whereNull('published_version_id')->exists()) {
                            return 0;
                        }
                        $topic = $writer->ideas()[0] ?? null;
                        $page = $topic === null ? null : $writer->write($topic, null);
                        if ($page === null) {
                            return 0;
                        }
                        if ($writer->settings()['auto_publish']) {
                            app(Pages::class)->publish($page, 'Written by WURK AI', null);
                        }
                        app(PushNotifications::class)->notify('website', $writer->settings()['auto_publish'] ? 'A new post is on your website' : 'A new post is ready to check',
                            $page->title, 'https://'.config('wurk.domains.app').'/'.$tenant->handle().'/website/posts', 'website.edit');

                        return 1;
                    });
                } catch (AiUnavailable) {
                    // no credits or AI busy: next week
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("{$written} post(s) written.");

        return self::SUCCESS;
    }
}
