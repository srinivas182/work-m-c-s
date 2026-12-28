<?php

declare(strict_types=1);

namespace Wurk\Agents\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Wurk\Agents\Http\Controllers\Admin\AgentsController;
use Wurk\Agents\Models\Agent;
use Wurk\Agents\Models\AgentPost;
use Wurk\Agents\Support\AgentRoster;
use Wurk\Identity\Contracts\Accounts;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Identity\Contracts\PhoneNumbers;
use Wurk\Identity\Contracts\Verification;

/**
 * Become a WURK agent (Sprint 132): app.<root>/agent/join, from the public "Become an agent" page or an agent's
 * recruit link (wurk.co.za/a/CODE/join, which places the newcomer under that agent). Someone with a WURK ID joins in
 * one tap; anyone else confirms an email and a mobile number with codes, like sign-up. New agents wait for HQ's
 * approval unless HQ switched that off.
 */
final class AgentJoinController
{
    private const SESSION = 'agent_join';

    private const PURPOSE = 'agent-join';

    public function __construct(private AgentRoster $roster, private Verification $verification, private Accounts $accounts, private PhoneNumbers $phones) {}

    public function show(Request $request, PeopleDirectory $people): Response|RedirectResponse
    {
        if (Auth::check() && Agent::query()->where('identity_id', (string) Auth::id())->exists()) {
            return redirect('/agent');
        }
        if (is_string($ref = $request->query('ref')) && ($sponsor = $this->sponsor($ref)) !== null) {
            $request->session()->put(self::SESSION.'.ref', $sponsor->code);
            $post = $request->query('p'); // 134b: the post that brought them
            $request->session()->put(self::SESSION.'.post', is_string($post) && AgentPost::query()->whereKey($post)->exists() ? $post : null);
        }
        $sponsor = $this->sponsor((string) $request->session()->get(self::SESSION.'.ref', ''));
        $pending = (array) $request->session()->get(self::SESSION.'.pending', []);

        return Inertia::render('Agents::Join', [
            'sponsor' => $sponsor === null ? null : ['name' => $people->names([$sponsor->identity_id])[$sponsor->identity_id] ?? 'A WURK agent'],
            'signedIn' => Auth::check(),
            'step' => $pending === [] ? 'details' : 'verify',
            'masked' => $pending === [] ? null : ['email' => $pending['masked_email'], 'phone' => $pending['masked_phone']],
            'confirmed' => ['email' => (bool) ($pending['email_ok'] ?? false), 'phone' => (bool) ($pending['phone_ok'] ?? false)],
            'dialCodes' => $this->phones->dialCodes(),
            'approval' => AgentsController::approveJoins(),
            'testCode' => is_string($c = config('wurk.identity.otp.test_code')) && preg_match('/^\d{4,8}$/', $c) === 1 && ! app()->isProduction() ? $c : null,
        ]);
    }

    /** Someone signed in to WURK: one tap. */
    public function join(Request $request): RedirectResponse
    {
        $id = (string) (Auth::id() ?? abort(403));

        return $this->enrol($request, $id);
    }

    public function details(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'first_name' => ['required', 'string', 'max:80'], 'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', 'max:255', 'email:rfc'], 'phone_code' => ['required', 'string', 'regex:/^\+[1-9]\d{0,3}$/'],
            'phone' => ['required', 'string', 'max:30'], 'password' => ['required', 'string', ...$this->accounts->passwordRules()],
        ], ['email.email' => 'Enter a valid email address, like name@example.com.', 'phone_code.*' => 'Choose your country code.']);
        $email = mb_strtolower(trim((string) $d['email']));
        $phone = $this->phones->international((string) $d['phone_code'], (string) $d['phone']);
        $taken = [];
        foreach (['email' => $email, 'phone' => $phone] as $field => $value) {
            try {
                if ($this->accounts->identityFor($value) !== null) {
                    $taken[$field] = 'You already have a WURK account with this '.($field === 'email' ? 'email' : 'number').'. Sign in, then join in one tap.';
                }
            } catch (ValidationException) {
                // checked again when the code is sent
            }
        }
        if ($taken !== []) {
            throw ValidationException::withMessages($taken);
        }
        $e = $this->verification->send($email, self::PURPOSE, $request->ip(), 'email');
        $p = $this->verification->send($phone, self::PURPOSE, $request->ip(), 'phone');
        $request->session()->put(self::SESSION.'.pending', ['first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'email' => $e['value'], 'phone' => $p['value'],
            'masked_email' => $e['masked'], 'masked_phone' => $p['masked'], 'password_hash' => Hash::make((string) $d['password']), 'email_ok' => false, 'phone_ok' => false, 'at' => now()->timestamp]);

        return back();
    }

    public function resend(Request $request): RedirectResponse
    {
        $p = $this->pending($request);
        $to = $request->input('to') === 'phone' ? 'phone' : 'email';
        $this->verification->send((string) $p[$to], self::PURPOSE, $request->ip(), $to === 'phone' ? 'phone_code' : 'code');

        return back()->with('status', $to === 'phone' ? 'We sent a new code to your mobile.' : 'We sent a new code to your email.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $p = $this->pending($request);
        $codes = $request->validate(['code' => ['nullable', 'string', 'max:12'], 'phone_code' => ['nullable', 'string', 'max:12']]);
        $errors = [];
        foreach (['email' => 'code', 'phone' => 'phone_code'] as $contact => $field) {
            if ($p[$contact.'_ok'] === true) {
                continue;
            }
            $code = (string) ($codes[$field] ?? '');
            if ($code !== '' && $this->verification->confirm((string) $p[$contact], $code, self::PURPOSE)) {
                $p[$contact.'_ok'] = true;
            } else {
                $errors[$field] = $code === '' ? ($contact === 'email' ? 'Enter the code we emailed you.' : 'Enter the code we sent to your mobile.') : 'That code isn’t right or has expired. Check it, or ask for a new one.';
            }
        }
        $request->session()->put(self::SESSION.'.pending', $p);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $id = $this->accounts->forVerifiedContact((string) $p['email'], (string) $p['first_name'], (string) $p['last_name']);
        if (! $this->accounts->addVerifiedPhone($id, (string) $p['phone'])) {
            throw ValidationException::withMessages(['phone_code' => 'Another WURK account now uses this mobile number. Start again with a different number.']);
        }
        $this->accounts->setPassword($id, (string) $p['password_hash']); // already a hash
        $request->session()->forget(self::SESSION.'.pending');
        $this->enrol($request, $id);

        return $this->accounts->signIn($request, $id, '/agent');
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION.'.pending');

        return redirect('/agent/join');
    }

    private function enrol(Request $request, string $identityId): RedirectResponse
    {
        $sponsor = $this->sponsor((string) $request->session()->get(self::SESSION.'.ref', ''));
        $agent = $this->roster->enrol($identityId, $sponsor?->id, 'joined', AgentsController::approveJoins() ? 'pending' : 'active');
        if ($sponsor !== null && is_string($post = $request->session()->get(self::SESSION.'.post'))) {
            $agent->forceFill(['via_post_id' => $post])->save(); // 134b: sign-ups per post
        }
        $request->session()->forget([self::SESSION.'.ref', self::SESSION.'.post']);

        return redirect('/agent');
    }

    /** @return array<string, mixed> */
    private function pending(Request $request): array
    {
        $p = (array) $request->session()->get(self::SESSION.'.pending', []);
        if ($p === [] || (int) ($p['at'] ?? 0) < now()->subHour()->timestamp) {
            $request->session()->forget(self::SESSION.'.pending');
            throw ValidationException::withMessages(['code' => 'This has expired. Please start again.']);
        }

        return $p;
    }

    private function sponsor(string $code): ?Agent
    {
        $code = mb_strtoupper(trim($code));

        return $code === '' ? null : Agent::query()->where('code', $code)->where('status', 'active')->first();
    }
}
