<?php

declare(strict_types=1);

namespace Wurk\Identity;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Wurk\Identity\Console\CreateIdentityCommand;
use Wurk\Identity\Console\SetPasswordCommand;
use Wurk\Identity\Contracts\Accounts;
use Wurk\Identity\Contracts\Invitations;
use Wurk\Identity\Contracts\PeopleDirectory;
use Wurk\Identity\Contracts\PhoneNumbers;
use Wurk\Identity\Contracts\TeamActivity;
use Wurk\Identity\Contracts\TextMessenger;
use Wurk\Identity\Contracts\Verification;
use Wurk\Identity\Events\MfaDisabled;
use Wurk\Identity\Events\MfaEnabled;
use Wurk\Identity\Events\NewDeviceSignedIn;
use Wurk\Identity\Events\PasswordChanged;
use Wurk\Identity\Http\Middleware\EnsurePlatformStaff;
use Wurk\Identity\Http\Middleware\RequireRecentConfirmation;
use Wurk\Identity\Invites\InvitationService;
use Wurk\Identity\Listeners\InviteBusinessOwner;
use Wurk\Identity\Listeners\SendSecurityNotice;
use Wurk\Identity\Onboarding\AccountService;
use Wurk\Identity\Onboarding\VerificationService;
use Wurk\Identity\Otp\LogTextMessenger;
use Wurk\Identity\People\EloquentPeopleDirectory;
use Wurk\Identity\People\EloquentTeamActivity;
use Wurk\Identity\People\SignInSignal;
use Wurk\Identity\Support\PhoneNumberBook;
use Wurk\Identity\Support\TenantMenuChoices;
use Wurk\Platform\Contracts\HealthSignals;
use Wurk\Platform\Contracts\MenuChoices;
use Wurk\Platform\Modules\ModuleServiceProvider;
use Wurk\Tenancy\Events\OwnerInvitationRequested;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(MenuChoices::class, TenantMenuChoices::class); // 115.2: "Your menu"
        $this->app->bind(TeamActivity::class, EloquentTeamActivity::class); // 15.6
        $this->app->singleton(Invitations::class, InvitationService::class);
        $this->app->singleton(PeopleDirectory::class, EloquentPeopleDirectory::class);
        $this->app->singletonIf(TextMessenger::class, LogTextMessenger::class);
        $this->app->singleton(Verification::class, VerificationService::class);
        $this->app->singleton(Accounts::class, AccountService::class);
        $this->app->singleton(PhoneNumbers::class, PhoneNumberBook::class); // 131–132
    }

    protected function bootModule(): void
    {
        $this->callAfterResolving(HealthSignals::class, fn (HealthSignals $s) => $s->register('identity', fn (string $t) => $this->app->make(SignInSignal::class)($t))); // business health (16.5)
        $this->loadViewsFrom($this->modulePath('resources/views'), 'identity');
        Event::listen(OwnerInvitationRequested::class, InviteBusinessOwner::class);
        // "Was this you?" emails (18.2b).
        Event::listen([NewDeviceSignedIn::class, PasswordChanged::class, MfaEnabled::class, MfaDisabled::class], SendSecurityNotice::class);
        // Published for other modules' admin routes: active WURK staff with an authenticator.
        $this->app->make(Router::class)->aliasMiddleware('staff', EnsurePlatformStaff::class);
        // Published for other modules: "confirm it's you" before something sensitive (18.2b).
        $this->app->make(Router::class)->aliasMiddleware('confirmed', RequireRecentConfirmation::class);

        if ($this->app->runningInConsole()) {
            $this->commands([CreateIdentityCommand::class, SetPasswordCommand::class]);
        }
    }

    /**
     * @return list<string|array<string, string>>
     */
    public function permissions(): array
    {
        return [
            ['key' => 'staff.manage', 'label' => 'Manage WURK staff accounts', 'scope' => 'platform'],
            ['key' => 'team.view', 'label' => 'See the team'],
            ['key' => 'team.manage', 'label' => 'Invite and manage team members'],
        ];
    }

    /**
     * @return list<array{label: string, route: string, icon?: string, section?: string, permission?: string, order?: int}>
     */
    public function menu(): array
    {
        return [
            ['label' => 'Dashboard', 'route' => 'tenant.home', 'icon' => 'layout-dashboard', 'section' => 'Dashboard', 'order' => 0], // 99: the back office's front page
            ['label' => 'Today', 'route' => 'tenant.today', 'icon' => 'sun', 'section' => 'Overview', 'order' => 1], // 26.2: where the app opens
            ['label' => 'Your menu', 'route' => 'tenant.menu', 'icon' => 'list-checks', 'section' => 'Account', 'permission' => 'team.manage', 'order' => 795], // 115.2
        ];
    }
}
