<?php

declare(strict_types=1);

namespace Wurk\Onboarding\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Wurk\Tenancy\Contracts\CentralModel;

/**
 * @property string $id
 * @property string $fingerprint
 * @property string $step
 * @property array<string, mixed> $data
 * @property Carbon|null $verified_at
 * @property string|null $tenant_id
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 */
final class Signup extends Model implements CentralModel
{
    use HasUlids;

    /**
     * You (details, then the code) → Your business (name, industry, web address) → Go live (package, create).
     * Sprint 27: four steps instead of seven, the package last.
     */
    public const STEPS = ['details', 'verify', 'business', 'plan'];

    /** With designs on offer, Your look (design and style) comes before Go live. */
    public const STEPS_WITH_TEMPLATES = ['details', 'verify', 'business', 'template', 'plan'];

    /** Steps of the sign-up before Sprint 27, mapped to where an unfinished one carries on. */
    private const LEGACY = ['package' => 'business', 'category' => 'business', 'address' => 'business', 'finish' => 'plan'];

    protected $fillable = ['fingerprint', 'step', 'data', 'verified_at', 'tenant_id', 'completed_at', 'ip'];

    protected function casts(): array
    {
        return ['data' => 'encrypted:array', 'verified_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    /** The step to show: an unfinished sign-up from the old seven-step flow carries on at the nearest new step. */
    public function currentStep(): string
    {
        return self::LEGACY[$this->step] ?? $this->step;
    }

    public function isOpen(): bool
    {
        return $this->completed_at === null && $this->created_at->gt(now()->subDays(7));
    }
}
