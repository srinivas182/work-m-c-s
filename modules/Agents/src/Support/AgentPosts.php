<?php

declare(strict_types=1);

namespace Wurk\Agents\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Models\AgentPost;

/**
 * The share library as one agent sees it (Sprint 132; 134b tabs, industries, designs and spotlight): each post with
 * their own link in it, ready to share, with its clicks and sign-ups.
 */
final class AgentPosts
{
    /** Counts a visit to an agent's link, by the post it came from (if any), per day. Returns the post, if it's a real one. */
    public static function click(Agent $agent, ?string $postId): ?string
    {
        $postId = $postId !== null && AgentPost::query()->whereKey($postId)->exists() ? $postId : null;
        DB::table('agent_post_clicks')->upsert([['agent_id' => $agent->id, 'post_id' => $postId, 'day' => now()->toDateString(), 'clicks' => 1]],
            ['agent_id', 'post_id', 'day'], ['clicks' => DB::raw('clicks + 1')]);

        return $postId;
    }

    /** @return array{whatsapp: string, facebook: string, linkedin: string, x: string} */
    public static function shareLinks(string $caption, string $link): array
    {
        return [
            'whatsapp' => 'https://wa.me/?text='.rawurlencode($caption),
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($link),
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($link),
            'x' => 'https://x.com/intent/post?text='.rawurlencode($caption),
        ];
    }

    /**
     * @return list<array{id: string, key: string|null, title: string, audience: string, tab: string, group: string|null, industries: list<string>,
     *     caption: string, reply: string|null, link: string, image: string|null, design: array<string, mixed>|null, clicks: int, joined: int,
     *     share: array{whatsapp: string, facebook: string, linkedin: string, x: string}}>
     */
    public function forAgent(Agent $agent): array
    {
        $clicks = DB::table('agent_post_clicks')->where('agent_id', $agent->id)->where('day', '>=', now()->subDays(30)->toDateString())
            ->whereNotNull('post_id')->selectRaw('post_id, sum(clicks) as n')->groupBy('post_id')->pluck('n', 'post_id');
        $joined = $this->joinedByPost($agent->id);

        $posts = array_values(AgentPost::query()->where('published', true)->orderBy('position')->orderBy('created_at')->get()->map(function (AgentPost $p) use ($agent, $clicks, $joined): array {
            $link = route($p->audience === 'agents' ? 'agents.recruit' : 'agents.link', ['code' => $agent->code]).'?p='.$p->id;
            $caption = str_contains($p->caption, '{link}') ? str_replace('{link}', $link, $p->caption) : rtrim($p->caption)."\n\n".$link;

            return ['id' => $p->id, 'key' => $p->seed_key, 'title' => $p->title, 'audience' => $p->audience, 'tab' => $p->tab, 'group' => $p->industry_group,
                'industries' => array_values($p->industries ?? []), 'caption' => $caption, 'reply' => $p->reply, 'link' => $link,
                'image' => $p->image_path === null ? null : Storage::disk('public')->url($p->image_path), 'design' => $p->image_path === null ? $p->design : null,
                'clicks' => (int) ($clicks[$p->id] ?? 0), 'joined' => $joined[$p->id] ?? 0, 'share' => self::shareLinks($caption, $link)];
        })->all());

        // Local spotlight: businesses whose owners said yes.
        $link = route('agents.link', ['code' => $agent->code]);
        foreach (app(AgentSpotlight::class)->forAgent($agent) as $b) {
            $site = 'https://'.$b['site'];
            $caption = "🎉 Proud moment! {$b['name']} now has its own website — see what they offer and book or order online.\nGive them some love and share with someone who'd use them 👇 {$site}\n\n(Want one for your business? {$link})";
            $posts[] = ['id' => 'spot-'.$b['tenant'], 'key' => null, 'title' => 'Just launched: '.$b['name'], 'audience' => 'businesses', 'tab' => 'spotlight', 'group' => null,
                'industries' => [], 'caption' => $caption, 'reply' => 'Share & tag a friend', 'link' => $site, 'image' => null,
                'design' => ['layout' => 'spotlight', 'theme' => 'violet', 'kicker' => 'Local spotlight', 'headline' => 'Just launched: ['.$b['name'].']',
                    'sub' => 'Now taking bookings and orders online. Go show some love.', 'site' => $b['site']],
                'clicks' => 0, 'joined' => 0, 'share' => self::shareLinks($caption, $site)];
        }

        return $posts;
    }

    /** @return array<string, int> post id => businesses and team members its links brought (all time) */
    public function joinedByPost(?string $agentId = null): array
    {
        $out = [];
        $q1 = DB::table('agent_businesses')->whereNotNull('post_id');
        $q2 = DB::table('agents')->whereNotNull('via_post_id');
        if ($agentId !== null) {
            $q1->where('agent_id', $agentId);
            $q2->where('sponsor_id', $agentId);
        }
        foreach ($q1->selectRaw('post_id as p, count(*) as n')->groupBy('post_id')->get() as $r) {
            $out[(string) $r->p] = ($out[(string) $r->p] ?? 0) + (int) $r->n;
        }
        foreach ($q2->selectRaw('via_post_id as p, count(*) as n')->groupBy('via_post_id')->get() as $r) {
            $out[(string) $r->p] = ($out[(string) $r->p] ?? 0) + (int) $r->n;
        }

        return $out;
    }
}
