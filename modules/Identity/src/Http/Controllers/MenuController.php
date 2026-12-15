<?php

declare(strict_types=1);

namespace Wurk\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Platform\Navigation\MenuChoices;
use Wurk\Platform\Navigation\NavigationBuilder;

/**
 * Sprint 115.2: "Your menu" — the owner shows only what the business uses. Hiding takes an item out of everyone's menu
 * in the business; nothing is switched off, and it can be put back at any time.
 */
final readonly class MenuController
{
    public function __construct(private NavigationBuilder $navigation, private MenuChoices $choices) {}

    public function show(Request $request): Response
    {
        $items = $this->navigation->choosable($request);
        $groups = [];
        foreach ($items as $item) {
            $groups[$item['section']][] = $item;
        }

        return Inertia::render('Identity::Menu', [
            'groups' => array_map(fn (string $title, array $items) => ['title' => $title, 'items' => $items], array_keys($groups), array_values($groups)),
            'urls' => ['update' => route('tenant.menu.update'), 'basics' => route('tenant.menu.basics'), 'everything' => route('tenant.menu.everything')],
            'basics' => count(array_filter($items, fn (array $i) => $i['shown'] && in_array($i['route'], MenuChoices::ADVANCED, true))),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['route' => ['required', 'string', 'max:80'], 'shown' => ['required', 'boolean']]);
        $known = array_column($this->navigation->choosable($request), 'route');
        abort_unless(in_array($data['route'], $known, true), 404);
        abort_unless($this->choices->set($data['route'], (bool) $data['shown'], $this->by($request)), 422, __('This one always stays in the menu.'));

        return back()->with('status', $data['shown'] ? __('Back in your menu.') : __('Taken out of your menu. Its page still works — put it back here any time.'));
    }

    /** "Just the basics": leaves out what most small businesses don't need at the start. */
    public function basics(Request $request): RedirectResponse
    {
        $n = 0;
        foreach ($this->navigation->choosable($request) as $item) {
            if ($item['shown'] && in_array($item['route'], MenuChoices::ADVANCED, true) && $this->choices->set($item['route'], false, $this->by($request))) {
                $n++;
            }
        }

        return back()->with('status', trans_choice('{0} Your menu already shows just the basics.|{1} :count item taken out of your menu.|[2,*] :count items taken out of your menu.', $n, ['count' => $n]));
    }

    public function everything(Request $request): RedirectResponse
    {
        foreach ($this->navigation->choosable($request) as $item) {
            if (! $item['shown']) {
                $this->choices->set($item['route'], true, $this->by($request));
            }
        }

        return back()->with('status', __('Everything your package includes is back in your menu.'));
    }

    private function by(Request $request): ?string
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id === null ? null : (string) $id;
    }
}
