<?php

declare(strict_types=1);

namespace Wurk\Ideas\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Support\IdeaBoard;
use Wurk\Ideas\Support\IdeaNotices;
use Wurk\Ideas\Support\OwnerIdeas;
use Wurk\Tenancy\Contracts\TenantContext;

/** Account → Ideas for WURK (Sprint 102): tell WURK what the business needs, and see where each idea stands. */
final class IdeasController
{
    public function __construct(private OwnerIdeas $ideas) {}

    public function index(): Response
    {
        return Inertia::render('Ideas::Ideas', [
            'ideas' => $this->ideas->mine(),
            'questions' => $this->ideas->questions(),
            'areas' => Idea::AREAS,
            'rewards' => ['first' => IdeaBoard::firstCredits(), 'also' => IdeaBoard::alsoCredits(), 'earned' => $this->ideas->creditsEarned()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'need' => ['required', 'string', 'min:10', 'max:2000'],
            'why' => ['nullable', 'string', 'max:1000'],
            'area' => ['required', Rule::in(Idea::AREAS)],
            'answers' => ['nullable', 'array'],
            'may_name' => ['boolean'],
            'name_as' => ['nullable', Rule::in(['business', 'first_name'])],
            'follow_up_of' => ['nullable', 'string', 'size:26'],
        ], ['need.min' => __('Tell us a little more — at least a sentence.')]);
        if ($this->ideas->sentToday() >= OwnerIdeas::DAILY_LIMIT) {
            throw ValidationException::withMessages(['need' => __('That’s plenty for today — thank you! Send more tomorrow.')]);
        }
        $this->ideas->send($data['need'], $data['why'] ?? null, $data['area'], (array) ($data['answers'] ?? []), (bool) ($data['may_name'] ?? false),
            (string) ($data['name_as'] ?? 'business'), (string) $request->user()?->getAuthIdentifier(), $data['follow_up_of'] ?? null);

        return back()->with('status', __('Thank you! Your idea is with the WURK team.'));
    }

    /** Dismisses a thank-you pop-up, for this person only. */
    public function read(Request $request, TenantContext $context): RedirectResponse
    {
        IdeaNotices::read($context->id(), (string) $request->route('notice'), (string) $request->user()?->getAuthIdentifier());

        return back();
    }
}
