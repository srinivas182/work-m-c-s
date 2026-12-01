<?php

declare(strict_types=1);

namespace Wurk\Social\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Platform\Contracts\SitePhotos;
use Wurk\Social\Models\SocialAccount;
use Wurk\Social\Models\SocialPost;
use Wurk\Social\Support\Calendar;
use Wurk\Social\Support\MetaError;
use Wurk\Social\Support\MetaGraph;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Tenancy\Contracts\TenantDirectory;

/**
 * Marketing → Social media (Sprint 33): connect Facebook and Instagram, set the tone and goals, plan a month with
 * WURK AI, change and approve posts on the calendar; approved posts publish themselves on time.
 */
final readonly class SocialController
{
    public function __construct(private Calendar $calendar, private MetaGraph $meta, private TenantContext $context, private AuditLog $audit) {}

    public function show(Request $request, SitePhotos $photos): Response
    {
        $month = $this->month((string) $request->query('month', ''));
        $a = $this->calendar->account();
        $posts = SocialPost::query()->whereBetween('scheduled_at', [$month->startOfMonth()->setTimezone((string) config('app.timezone')), $month->endOfMonth()->setTimezone((string) config('app.timezone'))])->orderBy('scheduled_at')->get();

        return Inertia::render('Social::Calendar', [
            'month' => $month->format('Y-m'),
            'monthLabel' => $month->format('F Y'),
            'connected' => $a->page_id === null ? null : ['page' => $a->page_name, 'instagram' => $a->ig_username],
            'available' => $this->meta->available(),
            'choosePages' => $request->session()->has('social_pages') ? array_map(fn (array $p) => ['id' => $p['id'], 'name' => $p['name'], 'instagram' => $p['ig_username']],
                (array) (((array) Crypt::decrypt((string) $request->session()->get('social_pages')))['pages'] ?? [])) : [],
            'plan' => $this->calendar->plan(),
            'tones' => Calendar::TONES,
            'occasions' => Calendar::occasions($month),
            'photos' => $photos->list(40),
            'posts' => $posts->map(fn (SocialPost $p) => ['id' => $p->id, 'at' => $p->scheduled_at->toIso8601String(), 'caption' => $p->caption, 'image_url' => $p->image_url,
                'image_idea' => $p->image_idea, 'kind' => $p->kind, 'status' => $p->status, 'channels' => $p->channels, 'results' => $p->results ?? []])->all(),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        abort_unless($this->meta->available(), 404);
        $nonce = Str::random(40);
        $request->session()->put('social_oauth', $nonce);
        $state = Crypt::encryptString((string) json_encode(['tenant' => $this->context->id(), 'nonce' => $nonce, 'exp' => now()->addMinutes(10)->getTimestamp()]));

        return redirect()->away($this->meta->loginUrl(route('social.callback'), $state));
    }

    /** Back from Facebook: the Pages to choose from wait (encrypted) in the session; tokens aren't kept until one is chosen. */
    public function callback(Request $request, TenantDirectory $tenants): RedirectResponse
    {
        try {
            $state = (array) json_decode(Crypt::decryptString((string) $request->query('state')), true);
        } catch (\Throwable) {
            abort(403, 'This connection link isn’t valid. Please try connecting again.');
        }
        $expected = $request->session()->pull('social_oauth');
        if (! is_string($expected) || ! hash_equals($expected, (string) ($state['nonce'] ?? '')) || (int) ($state['exp'] ?? 0) < now()->getTimestamp()) {
            abort(403, 'This connection link has expired or wasn’t started here. Please try connecting again.');
        }
        $tenant = $tenants->find((string) ($state['tenant'] ?? '')) ?? abort(404);
        $back = '/'.$tenant->handle().'/social';
        if (! is_string($request->query('code'))) {
            return redirect($back)->with('status', 'Facebook wasn’t connected.');
        }
        try {
            $pages = $this->meta->pages($this->meta->userToken($request->query('code'), route('social.callback')));
        } catch (MetaError $e) {
            return redirect($back)->with('warning', $e->getMessage());
        }
        if ($pages === []) {
            return redirect($back)->with('warning', 'No Facebook Page came back. Create a Page for your business on Facebook (or tick it on Facebook’s screen), then connect again.');
        }
        $request->session()->put('social_pages', Crypt::encrypt(['tenant' => $tenant->tenantId(), 'pages' => $pages]));

        return redirect($back)->with('status', count($pages) === 1 ? 'Nearly there: confirm your Page.' : 'Choose your business’s Page.');
    }

    public function choose(Request $request): RedirectResponse
    {
        $id = (string) $request->validate(['page' => ['required', 'string', 'max:40']])['page'];
        $stash = (array) Crypt::decrypt((string) $request->session()->pull('social_pages', Crypt::encrypt([])));
        abort_unless(($stash['tenant'] ?? null) === $this->context->id(), 403);
        $page = collect((array) ($stash['pages'] ?? []))->first(fn ($p) => is_array($p) && ($p['id'] ?? null) === $id) ?? abort(404);
        SocialAccount::query()->updateOrCreate(['tenant_id' => $this->context->id()], ['page_id' => $page['id'], 'page_name' => $page['name'], 'page_token' => $page['token'],
            'ig_user_id' => $page['ig_id'], 'ig_username' => $page['ig_username'], 'connected_at' => now(), 'connected_by' => (string) $request->user()?->getAuthIdentifier()]);
        $this->audit->record('social.connected', 'social_account', $this->context->id(), ['page' => $page['name'], 'instagram' => $page['ig_username']]);

        return back()->with('status', $page['ig_id'] === null
            ? 'Connected to '.$page['name'].'. To post on Instagram too, link a professional Instagram account to this Page in Meta Business Suite, then connect again.'
            : 'Connected to '.$page['name'].' and @'.$page['ig_username'].'.');
    }

    public function savePlan(Request $request): RedirectResponse
    {
        $d = $request->validate(['tone' => ['required', Rule::in(array_keys(Calendar::TONES))], 'goals' => ['nullable', 'string', 'max:300'],
            'per_week' => ['required', 'integer', 'min:1', 'max:7'], 'auto_approve' => ['required', 'boolean']]);
        $this->calendar->savePlan(['tone' => $d['tone'], 'goals' => trim(strip_tags((string) ($d['goals'] ?? ''))), 'per_week' => (int) $d['per_week'], 'auto_approve' => (bool) $d['auto_approve']],
            (string) $request->user()?->getAuthIdentifier());

        return back()->with('status', 'Saved.');
    }

    public function planMonth(Request $request): RedirectResponse
    {
        $month = $this->month((string) $request->validate(['month' => ['required', 'date_format:Y-m']])['month']);
        try {
            $n = $this->calendar->planMonth($month, (string) $request->user()?->getAuthIdentifier());
        } catch (AiUnavailable) {
            return back()->with('warning', 'WURK AI couldn’t plan it just now. Try again in a minute.');
        }

        return back()->with($n === 0 ? 'warning' : 'status', $n === 0 ? 'Nothing was planned — try again, or add some goals for the month.'
            : ($this->calendar->plan()['auto_approve'] ? "{$n} posts planned and approved." : "{$n} posts planned. Check them, change anything, and approve."));
    }

    public function update(Request $request, string $post): RedirectResponse
    {
        $p = SocialPost::query()->findOrFail($post);
        abort_if($p->status === 'published', 422, 'This post is already published.');
        $d = $request->validate(['caption' => ['required', 'string', 'max:2200'], 'at' => ['required', 'date', 'after:now'],
            'image_url' => ['nullable', 'url:https', 'max:1000'], 'channels' => ['required', 'array', 'min:1'], 'channels.*' => [Rule::in(SocialPost::CHANNELS)]],
            ['at.after' => 'Choose a time that’s still to come.']);
        $channels = array_values(array_unique((array) $d['channels']));
        if (in_array('instagram', $channels, true) && ($d['image_url'] ?? null) === null) {
            throw ValidationException::withMessages(['channels' => 'Instagram posts need a photo. Choose one, or post on Facebook only.']);
        }
        $p->update(['caption' => trim(strip_tags($d['caption'])), 'scheduled_at' => CarbonImmutable::parse($d['at'])->setTimezone((string) config('app.timezone')), 'image_url' => $d['image_url'] ?? null,
            'channels' => $channels, 'status' => $p->status === 'failed' ? 'draft' : $p->status]);

        return back()->with('status', 'Saved.');
    }

    public function approve(Request $request, string $post): RedirectResponse
    {
        $p = SocialPost::query()->findOrFail($post);
        abort_if($p->kind === 'reel', 422, 'A reel idea is for you to film; post it from your phone.');
        $p->update(['status' => 'approved', 'approved_by' => (string) $request->user()?->getAuthIdentifier()]);

        return back()->with('status', 'Approved. It goes out '.$p->scheduled_at->timezone(Calendar::ZONE)->format('D j M \a\t H:i').'.');
    }

    public function approveMonth(Request $request): RedirectResponse
    {
        $month = $this->month((string) $request->validate(['month' => ['required', 'date_format:Y-m']])['month']);
        $n = SocialPost::query()->where('status', 'draft')->where('kind', 'post')->where('scheduled_at', '>', now())
            ->whereBetween('scheduled_at', [$month->startOfMonth()->setTimezone((string) config('app.timezone')), $month->endOfMonth()->setTimezone((string) config('app.timezone'))])->update(['status' => 'approved', 'approved_by' => (string) $request->user()?->getAuthIdentifier()]);

        return back()->with('status', "{$n} posts approved.");
    }

    public function unapprove(string $post): RedirectResponse
    {
        SocialPost::query()->whereKey($post)->where('status', 'approved')->update(['status' => 'draft']);

        return back()->with('status', 'Back to draft: it won’t go out until you approve it again.');
    }

    public function destroy(string $post): RedirectResponse
    {
        SocialPost::query()->whereKey($post)->where('status', '!=', 'published')->delete();

        return back()->with('status', 'Deleted.');
    }

    public function disconnect(): RedirectResponse
    {
        SocialAccount::query()->whereKey($this->context->id())->update(['page_token' => null, 'page_id' => null, 'page_name' => null, 'ig_user_id' => null, 'ig_username' => null]);
        $this->audit->record('social.disconnected', 'social_account', $this->context->id(), []);

        return back()->with('status', 'Disconnected. Approved posts won’t go out until you connect again.');
    }

    private function month(string $ym): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', $ym) === 1 ? CarbonImmutable::createFromFormat('Y-m-d H:i', $ym.'-01 00:00', Calendar::ZONE) ?: CarbonImmutable::now(Calendar::ZONE)->startOfMonth()
            : CarbonImmutable::now(Calendar::ZONE)->startOfMonth();
    }
}
