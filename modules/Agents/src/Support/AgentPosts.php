<?php

declare(strict_types=1);

namespace Wurk\Agents\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Models\AgentPost;

/** Sprint 132: the share library as one agent sees it — each post with their own link in it, ready to share, and its clicks. */
final class AgentPosts
{
    /** Counts a visit to an agent's link, by the post it came from (if any), per day. */
    public static function click(Agent $agent, ?string $postId): void
    {
        $postId = $postId !== null && AgentPost::query()->whereKey($postId)->exists() ? $postId : null;
        DB::table('agent_post_clicks')->upsert([['agent_id' => $agent->id, 'post_id' => $postId, 'day' => now()->toDateString(), 'clicks' => 1]],
            ['agent_id', 'post_id', 'day'], ['clicks' => DB::raw('clicks + 1')]);
    }

    /**
     * @return list<array{id: string, title: string, audience: string, caption: string, link: string, image: string|null, clicks: int,
     *     share: array{whatsapp: string, facebook: string, linkedin: string, x: string}}>
     */
    public function forAgent(Agent $agent): array
    {
        $clicks = DB::table('agent_post_clicks')->where('agent_id', $agent->id)->where('day', '>=', now()->subDays(30)->toDateString())
            ->whereNotNull('post_id')->selectRaw('post_id, sum(clicks) as n')->groupBy('post_id')->pluck('n', 'post_id');

        return array_values(AgentPost::query()->where('published', true)->orderBy('position')->orderBy('created_at')->get()->map(function (AgentPost $p) use ($agent, $clicks): array {
            $link = route($p->audience === 'agents' ? 'agents.recruit' : 'agents.link', ['code' => $agent->code]).'?p='.$p->id;
            $caption = str_contains($p->caption, '{link}') ? str_replace('{link}', $link, $p->caption) : rtrim($p->caption)."\n\n".$link;

            return ['id' => $p->id, 'title' => $p->title, 'audience' => $p->audience, 'caption' => $caption, 'link' => $link,
                'image' => $p->image_path === null ? null : Storage::disk('public')->url($p->image_path), 'clicks' => (int) ($clicks[$p->id] ?? 0),
                'share' => [
                    'whatsapp' => 'https://wa.me/?text='.rawurlencode($caption),
                    'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($link),
                    'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($link),
                    'x' => 'https://x.com/intent/post?text='.rawurlencode($caption),
                ]];
        })->all());
    }
}
