<?php

declare(strict_types=1);

namespace Wurk\Money\Assistant;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Wurk\Ai\Contracts\AiActionRefused;
use Wurk\Ai\Contracts\AiUnavailable;
use Wurk\Money\Support\MoneyBook;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\ExpenseSlips;
use Wurk\Tenancy\Contracts\TenantContext;

/** A till slip sent to WURK's WhatsApp number (Sprint 88), read as Money → Expenses reads one. */
final readonly class WhatsAppSlips implements ExpenseSlips
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(private MoneyBook $book, private TenantContext $context) {}

    public function read(string $contents, string $mime, string $identityId): array
    {
        $user = Auth::getProvider()->retrieveById($identityId);
        if ($user === null || ! Gate::forUser($user)->allows('money.manage') || ! app(Entitlements::class)->entitled($this->context->id(), 'money')) {
            throw new AssistantRefused('Only people who look after the money can add expenses.');
        }
        if (strlen($contents) > self::MAX_BYTES) {
            throw new AssistantRefused('That photo is too big. Send a smaller one.');
        }
        $path = (string) tempnam(sys_get_temp_dir(), 'slip');
        file_put_contents($path, $contents);
        try {
            return $this->book->readSlip(new UploadedFile($path, 'slip', $mime, null, true), $identityId);
        } catch (ValidationException $e) {
            throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
        } catch (AiActionRefused $e) {
            throw new AssistantRefused($e->getMessage());
        } catch (AiUnavailable) {
            throw new AssistantRefused('WURK AI couldn’t read the slip right now. Try again in a minute, or type the expense.');
        } finally {
            @unlink($path);
        }
    }
}
