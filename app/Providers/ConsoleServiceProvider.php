<?php

namespace App\Providers;

use App\Console\Database\CliCommand;
use App\Console\Database\MigrateCommand;
use App\Console\Database\RollbackCommand;
use App\Console\DownCommand;
use App\Console\UpCommand;
use App\Foundation\Exceptions\Handler;
use Illuminate\Cache\Console\ClearCommand;
use Illuminate\Console\Application as ConsoleApp;
use Illuminate\Console\Scheduling\ScheduleClearCacheCommand;
use Illuminate\Console\Scheduling\ScheduleFinishCommand;
use Illuminate\Console\Scheduling\ScheduleListCommand;
use Illuminate\Console\Scheduling\ScheduleRunCommand;
use Illuminate\Console\Scheduling\ScheduleTestCommand;
use Illuminate\Console\Scheduling\ScheduleWorkCommand;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Console\WipeCommand;

class ConsoleServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ConsoleApp::class, function (Container $container) {
            $dispatcher = $container->get(Dispatcher::class);

            $consoleApp = new ConsoleApp($container, $dispatcher, \CORE_VERSION);
            $consoleApp->setName(\CORE_NAME);

            return $consoleApp;
        });

        $this->app->singleton(ExceptionHandler::class, Handler::class);

        $this->commands([
            CliCommand::class,
            ClearCommand::class,
            DownCommand::class,
            MigrateCommand::class,
            RollbackCommand::class,
            ScheduleClearCacheCommand::class,
            ScheduleFinishCommand::class,
            ScheduleListCommand::class,
            ScheduleRunCommand::class,
            ScheduleTestCommand::class,
            ScheduleWorkCommand::class,
            UpCommand::class,
            WipeCommand::class,
        ]);

        $this->app->register(SeedingServiceProvider::class);
    }
}
