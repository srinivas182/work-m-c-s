<?php

declare(strict_types=1);

namespace Wurk\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Wurk\Identity\Auth\SessionRegistry;
use Wurk\Identity\Models\Identity;

/**
 * Dec 2026 security: "Not you? Secure my account" in every security email. One tap signs the account out on every
 * device (a thief's session too) and opens "Set a new password". The link is signed, lasts a day, and does nothing
 * else — it can't sign anyone in or change anything but sessions.
 */
final class SecureAccountController
{
    public function __invoke(Request $request, string $identity, SessionRegistry $sessions): RedirectResponse
    {
        $who = Identity::query()->findOrFail($identity);
        $sessions->revokeAll($who);
        if (Auth::id() === $who->getKey()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        logger()->warning('identity.secured_from_email', ['identity' => $who->getKey()]);

        return redirect()->route('identity.forgot')->with('status', 'You’re signed out on every device. Now set a new password, and turn on two-step sign-in.');
    }
}
