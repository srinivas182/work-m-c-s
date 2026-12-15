<?php

declare(strict_types=1);

namespace Wurk\Help;

use Wurk\Help\Console\JobArticlesCommand;
use Wurk\Help\Contracts\HelpSearch;
use Wurk\Help\Contracts\VideoCaptions;
use Wurk\Help\Support\Captions;
use Wurk\Help\Support\HelpCentre;
use Wurk\Platform\Modules\ModuleServiceProvider;

final class HelpServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->modulePath('config/help.php'), 'help'); // 122.1
        parent::register();
        $this->app->bind(HelpSearch::class, HelpCentre::class);
        $this->app->bind(VideoCaptions::class, Captions::class); // 25.6: video subtitles
    }

    public function menu(): array
    {
        return [['label' => 'Help centre', 'route' => 'admin.help', 'icon' => 'book-open', 'section' => 'Platform', 'permission' => 'help.manage', 'order' => 60]];
    }

    public function permissions(): array
    {
        return [['key' => 'help.manage', 'label' => 'Write and publish help centre articles and videos', 'scope' => 'platform']];
    }

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath('resources/views'), 'help');
        if ($this->app->runningInConsole()) {
            $this->commands([JobArticlesCommand::class]); // 105
        }
    }
}
