<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Slim\Views\Twig;
use Twig\TwigFunction;

class SchedulerServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $this->registerTimestampTask();
        $this->registerViewListener();
    }

    protected function registerTimestampTask()
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule
                ->call(fn () => $this->app->get(CacheRepository::class)
                    ->put('scheduler_last_invocation', Carbon::now()))
                ->description('[Core] Cache scheduler invocation timestamp')
                ->evenInMaintenanceMode()
                ->everyMinute();
        });
    }

    /**
     * Adds a global to the view for admins if the task scheduler is inactive.
     */
    protected function registerViewListener()
    {
        $this->callAfterResolving(Twig::class, function (Twig $view) {
            $schedulerInactiveFn = function () {
                if (($lastExecution = $this->app->get(CacheRepository::class)
                        ->get('scheduler_last_invocation')) &&
                    Carbon::now()->subMinutes(2)->gte($lastExecution)
                )
                    return $lastExecution;
            };

            $view->getEnvironment()->addFunction(
                new TwigFunction('scheduler_inactive', $schedulerInactiveFn)
            );
        });
    }
}
