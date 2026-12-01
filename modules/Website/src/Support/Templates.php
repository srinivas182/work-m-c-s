<?php

declare(strict_types=1);

namespace Wurk\Website\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Wurk\Audit\Contracts\AuditLog;
use Wurk\Website\Exceptions\DraftConflict;
use Wurk\Website\Models\SiteCategory;
use Wurk\Website\Models\SiteTemplate;
use Wurk\Website\Models\SiteTemplateVersion;

/** WURK staff manage templates: drafts, immutable published versions, retiring. */
final readonly class Templates
{
    /** Each published design's colour and first photo, for signup's design cards and live preview (Sprint 27.3). */
    private const LOOKS = 'website:template-looks';

    public function __construct(private AuditLog $audit, private TemplatePhotos $photos) {}

    public function create(SiteCategory $category, string $key, string $name, ?string $description, ?string $copyFrom, ?string $by): SiteTemplate
    {
        if (SiteTemplate::query()->where('key', $key)->exists()) {
            throw ValidationException::withMessages(['key' => 'Another template already uses that key.']);
        }
        $draft = $copyFrom !== null
            ? SiteTemplate::query()->where('key', $copyFrom)->firstOrFail()->draft
            : (string) json_encode(TemplateDefinition::blank());

        $template = SiteTemplate::query()->create([
            'category_id' => $category->id, 'key' => $key, 'name' => $name, 'description' => $description,
            'position' => (int) SiteTemplate::query()->where('category_id', $category->id)->max('position') + 1, 'draft' => $draft,
        ]);
        $this->audit->record('templates.created', 'site_template', $template->id, ['key' => $key, 'copied_from' => $copyFrom], ['platform' => true]);

        return $template;
    }

    /** Saves the draft only if nobody else saved since $expectedRevision. Returns the new revision. */
    public function saveDraft(SiteTemplate $template, mixed $definition, int $expectedRevision): int
    {
        $clean = TemplateDefinition::validate($definition);

        return DB::transaction(function () use ($template, $clean, $expectedRevision): int {
            $locked = SiteTemplate::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            if ($locked->draft_revision !== $expectedRevision) {
                throw new DraftConflict($locked->draft_revision, null);
            }
            $locked->update(['draft' => json_encode($clean), 'draft_revision' => $locked->draft_revision + 1]);

            return $locked->draft_revision;
        });
    }

    public function publish(SiteTemplate $template, ?string $note, ?string $by): SiteTemplateVersion
    {
        $definition = TemplateDefinition::validate(json_decode($template->draft, true)); // never publish an invalid draft

        $version = DB::transaction(function () use ($template, $definition, $note, $by): SiteTemplateVersion {
            $locked = SiteTemplate::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            $number = (int) SiteTemplateVersion::query()->where('template_id', $locked->id)->max('number') + 1;
            $version = SiteTemplateVersion::query()->create([
                'template_id' => $locked->id, 'number' => $number, 'definition' => json_encode($definition), 'note' => $note, 'published_by' => $by,
            ]);
            $locked->update(['status' => 'published', 'published_version' => $number]);

            return $version;
        });
        Cache::forget(self::LOOKS);
        $this->audit->record('templates.published', 'site_template', $template->id, ['key' => $template->key, 'version' => $version->number, 'note' => $note], ['platform' => true]);

        return $version;
    }

    public function retire(SiteTemplate $template, ?string $by): void
    {
        $template->update(['status' => 'retired']);
        Cache::forget(self::LOOKS);
        $this->audit->record('templates.retired', 'site_template', $template->id, ['key' => $template->key], ['platform' => true]);
    }

    /**
     * The published definition businesses receive.
     *
     * @return array{template: SiteTemplate, version: int, definition: array<string, mixed>}|null
     */
    public function published(string $key): ?array
    {
        $template = SiteTemplate::query()->with('category')->where('key', $key)->where('status', 'published')->first();
        if ($template === null || $template->published_version === null || ! $template->category?->active) {
            return null;
        }
        $definition = SiteTemplateVersion::query()->where('template_id', $template->id)->where('number', $template->published_version)->value('definition');

        // HQ's demo photos (20.3) replace the stand-ins wherever the design is shown or applied.
        return $definition === null ? null : ['template' => $template, 'version' => $template->published_version,
            'definition' => $this->photos->resolve($template, (array) json_decode((string) $definition, true))];
    }

    /** @return list<array{key: string, name: string, description: string|null, icon: string, templates: list<array{key: string, name: string, description: string|null, colour: string|null, image: string|null}>}> */
    public function catalogue(): array
    {
        $looks = $this->looks();
        /** @var list<array{key: string, name: string, description: string|null, icon: string, templates: list<array{key: string, name: string, description: string|null, colour: string|null, image: string|null}>}> */
        $catalogue = SiteCategory::query()->where('active', true)->orderBy('position')->get()
            ->map(fn (SiteCategory $c) => [
                'key' => $c->key, 'name' => $c->name, 'description' => $c->description, 'icon' => $c->icon,
                'templates' => SiteTemplate::query()->where('category_id', $c->id)->where('status', 'published')->orderBy('position')->get(['key', 'name', 'description'])
                    ->map(fn (SiteTemplate $t) => ['key' => $t->key, 'name' => $t->name, 'description' => $t->description,
                        'colour' => $looks[$t->key]['colour'] ?? null, 'image' => $looks[$t->key]['image'] ?? null])->all(),
            ])
            ->filter(fn (array $c) => $c['templates'] !== []) // a category appears only once it has a template
            ->values()->all();

        return $catalogue;
    }

    /**
     * Each published design's main colour and the first photo on its home page (HQ's photo where one is chosen).
     * Cached for ten minutes and cleared when a design is published or retired.
     *
     * @return array<string, array{colour: string|null, image: string|null}>
     */
    public function looks(): array
    {
        /** @var array<string, array{colour: string|null, image: string|null}> */
        return Cache::remember(self::LOOKS, 600, function (): array {
            $looks = [];
            foreach (SiteTemplate::query()->where('status', 'published')->pluck('key') as $key) {
                $published = $this->published((string) $key);
                if ($published === null) {
                    continue;
                }
                $definition = $published['definition'];
                $colour = $definition['branding']['primary'] ?? null;
                $looks[(string) $key] = ['colour' => is_string($colour) ? $colour : null, 'image' => self::firstImage($definition)];
            }

            return $looks;
        });
    }

    /** @param  array<string, mixed>  $definition */
    private static function firstImage(array $definition): ?string
    {
        $pages = (array) ($definition['pages'] ?? []);
        usort($pages, fn ($a, $b) => (int) (! ($a['is_home'] ?? false)) <=> (int) (! ($b['is_home'] ?? false))); // the home page first
        $found = null;
        array_walk_recursive($pages, function (mixed $value, int|string $key) use (&$found): void {
            if ($found === null && $key === 'src' && is_string($value) && $value !== '') {
                $found = $value;
            }
        });

        return $found;
    }
}
