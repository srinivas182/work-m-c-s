<?php

declare(strict_types=1);

namespace Wurk\Ideas\Sales;

use Illuminate\Support\Facades\Cache;
use Wurk\Ideas\Models\Idea;
use Wurk\Ideas\Support\MatchIdea;
use Wurk\Platform\Contracts\SalesTool;

/**
 * Sprint 102: when a visitor asks WURK's website chat for something WURK doesn't do (or the assistant can't confirm),
 * the need goes to HQ's Owner ideas as "asked by a prospect", with the industry — no name or contact details.
 */
final readonly class NoteMissingFeatureTool implements SalesTool
{
    public const INDUSTRIES = ['salon-beauty', 'barbershop', 'spa-wellness', 'health', 'retail', 'fitness', 'professional-services', 'car-mechanics',
        'hospitality', 'trades-home', 'education-training', 'events-creative', 'transport-logistics', 'cleaning', 'car-wash', 'catering', 'spaza-grocery',
        'beauty-supplies', 'tailoring-fashion', 'agriculture', 'church-ngo', 'school', 'funeral-services', 'security', 'real-estate', 'legal-accounting'];

    public function name(): string
    {
        return 'note_missing_feature';
    }

    public function description(): string
    {
        return 'Whenever the visitor asks for something WURK doesn’t do, or that you can’t confirm from the packages and help centre, note it for WURK’s product team (no names or contact details). Then tell them honestly it isn’t available today and that WURK has noted it.';
    }

    public function parameters(): array
    {
        return ['type' => 'object', 'properties' => [
            'need' => ['type' => 'string', 'description' => 'What they want to do, in a sentence, in their words'],
            'industry' => ['type' => 'string', 'enum' => self::INDUSTRIES, 'description' => 'Their kind of business, if known'],
            'area' => ['type' => 'string', 'enum' => Idea::AREAS],
        ], 'required' => ['need']];
    }

    public function available(): bool
    {
        return true;
    }

    public function run(array $arguments, array $context): array
    {
        $need = mb_substr(trim((string) ($arguments['need'] ?? '')), 0, 1000);
        $key = 'ideas:prospect:'.($context['conversation'] ?? 'none');
        if (mb_strlen($need) < 10 || Cache::get($key, 0) >= 3) {
            return ['noted' => false];
        }
        Cache::put($key, Cache::get($key, 0) + 1, now()->addDay());
        $industry = in_array($arguments['industry'] ?? null, self::INDUSTRIES, true) ? (string) $arguments['industry'] : null;
        $idea = Idea::query()->create([
            'tenant_id' => null, 'source' => 'prospect', 'category_key' => $industry, 'need' => $need,
            'area' => in_array($arguments['area'] ?? null, Idea::AREAS, true) ? (string) $arguments['area'] : 'other',
        ]);
        MatchIdea::dispatch($idea->id)->afterCommit();

        return ['noted' => true, 'tell_the_visitor' => 'WURK has noted that they want this.'];
    }
}
