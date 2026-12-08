<?php

declare(strict_types=1);

namespace Wurk\Ideas\Support;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Ideas\Mail\IdeaMail;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Models\IdeaReward;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Platform\Contracts\BusinessFacts;
use Wurk\Tenancy\Contracts\TenantContext;

/**
 * Ideas for WURK, the owner's side (Sprint 102): what the business needs, saved with its industry and template so HQ
 * can improve the right templates. Owners see their own ideas and where each one stands.
 */
final readonly class OwnerIdeas
{
    /** A business can send this many ideas a day: plenty for real needs, not enough to farm rewards. */
    public const DAILY_LIMIT = 10;

    public function __construct(private TenantContext $context, private BusinessFacts $facts, private AuditLog $audit, private PeopleDirectory $people) {}

    /**
     * @param  array<mixed>  $answers
     */
    public function send(string $need, ?string $why, string $area, array $answers, bool $mayName, string $nameAs, ?string $by, ?string $followUpOf = null): Idea
    {
        if ($followUpOf !== null && ! Idea::query()->whereKey($followUpOf)->where('tenant_id', $this->context->id())->exists()) {
            $followUpOf = null;
        }
        $category = $this->facts->category();
        $idea = Idea::query()->create([
            'tenant_id' => $this->context->id(),
            'identity_id' => $by,
            'category_key' => $category,
            'template_key' => $this->facts->template(),
            'area' => in_array($area, Idea::AREAS, true) ? $area : 'other',
            'need' => trim($need),
            'why' => $why !== null && trim($why) !== '' ? trim($why) : null,
            'answers' => IndustryQuestions::clean($category, $answers) ?: null,
            'may_name' => $mayName,
            'name_as' => $nameAs === 'first_name' ? 'first_name' : 'business',
            'follow_up_of' => $followUpOf,
        ]);
        $this->audit->record('ideas.sent', 'idea', $idea->id, ['area' => $idea->area]);
        $this->thank($idea, $by);
        if ($followUpOf === null) {
            MatchIdea::dispatch($idea->id)->afterCommit(); // "tell us more" always reaches HQ
        }

        return $idea;
    }

    /** The thank-you email, straight away: the idea is with the WURK team. */
    private function thank(Idea $idea, ?string $by): void
    {
        $contact = $by !== null ? ($this->people->contacts([$by])[$by] ?? null) : null;
        if ($contact === null || $contact['email'] === null) {
            return;
        }
        $first = trim(strtok($contact['name'], ' ') ?: '');
        try {
            Mail::to($contact['email'])->queue(new IdeaMail('Thank you for your idea', [
                'Thank you'.($first !== '' ? ", {$first}" : '').'! Your idea is with the WURK team:',
                '“'.Str::limit($idea->need, 300).'”',
                '',
                'We read every idea. We’ll tell you when it’s planned and when it’s live — and when an idea becomes part of WURK, the businesses that asked for it get WURK credits as a thank-you.',
            ], route('tenant.ideas', ['tenant' => $this->context->current()->handle()])));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function sentToday(): int
    {
        return Idea::query()->where('tenant_id', $this->context->id())->where('created_at', '>=', now()->startOfDay())->count();
    }

    /**
     * This business's ideas, newest first, with where each stands.
     *
     * @return list<array{id: string, need: string, area: string, sent: string, status: string, code: string|null, title: string|null, live_in: string|null, reply: string|null, follow_up: bool}>
     */
    public function mine(): array
    {
        return array_values(Idea::query()->with('theme')->where('tenant_id', $this->context->id())->latest('created_at')->limit(100)->get()
            ->map(fn (Idea $i) => [
                'id' => $i->id,
                'need' => $i->need,
                'area' => $i->area,
                'sent' => (string) $i->created_at?->toDateString(),
                'status' => match (true) {
                    $i->state === 'answered' => 'answered',
                    $i->theme === null || $i->theme->status === 'new' => 'received',
                    default => $i->theme->status,
                },
                'code' => $i->theme?->code,
                'title' => $i->theme?->title,
                'live_in' => $i->theme?->live_in,
                'reply' => $i->reply,
                'follow_up' => $i->follow_up_of !== null,
            ])->all());
    }

    /** @return array<string, array{label: string, options: list<string>}> */
    public function questions(): array
    {
        return IndustryQuestions::for($this->facts->category());
    }

    /**
     * The credits this business has been given for its ideas.
     */
    public function creditsEarned(): int
    {
        return (int) IdeaReward::query()->where('tenant_id', $this->context->id())->where('status', 'paid')->sum('credits');
    }
}
