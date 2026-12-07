<?php

declare(strict_types=1);

namespace Wurk\Website\Assistant;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Wurk\Plans\Contracts\Entitlements;
use Wurk\Platform\Contracts\AssistantRefused;
use Wurk\Platform\Contracts\SitePhotoUploads;
use Wurk\Tenancy\Contracts\TenantContext;
use Wurk\Website\Contracts\MediaLibrary;

/** A photo sent to WURK's WhatsApp number (Sprint 88), added to the website's photos and described, ready to place. */
final readonly class WhatsAppPhotos implements SitePhotoUploads
{
    public const MAX_BYTES = 15 * 1024 * 1024;

    public function __construct(private MediaLibrary $library, private TenantContext $context) {}

    public function add(string $contents, string $mime, string $identityId, string $caption = ''): array
    {
        $user = Auth::getProvider()->retrieveById($identityId);
        if ($user === null || ! Gate::forUser($user)->allows('website.edit') || ! app(Entitlements::class)->entitled($this->context->id(), 'website')) {
            throw new AssistantRefused('Only people who may edit the website can add photos.');
        }
        if (strlen($contents) > self::MAX_BYTES || ! str_starts_with($mime, 'image/')) {
            throw new AssistantRefused('Send a photo (not a file), under 15 MB.');
        }
        $ext = ['image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? 'jpg';
        $path = (string) tempnam(sys_get_temp_dir(), 'wa');
        file_put_contents($path, $contents);
        try {
            $photo = $this->library->upload(new UploadedFile($path, 'whatsapp.'.$ext, $mime, null, true), $identityId, mb_substr(trim($caption), 0, 200), true);
        } catch (ValidationException $e) {
            throw new AssistantRefused((string) collect($e->errors())->flatten()->first());
        } finally {
            @unlink($path);
        }

        return ['alt' => (string) ($photo['alt'] ?? '')];
    }
}
