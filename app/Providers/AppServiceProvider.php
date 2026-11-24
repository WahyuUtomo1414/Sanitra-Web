<?php

namespace App\Providers;

use App\Models\MsClient;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use App\Models\TransServiceDailyHd;
use App\Observers\MsCompanyObserver;
use App\Observers\MsEmployeeObserver;
use App\Observers\TransProjectDtObserver;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MsCompany::observe(MsCompanyObserver::class);
        MsEmployee::observe(MsEmployeeObserver::class);
        TransProjectDt::observe(TransProjectDtObserver::class);

        Relation::morphMap([
            'client' => MsClient::class,
            'employee' => MsEmployee::class,
            'project' => TransProjectHd::class,
            'project_issue' => TransProjectIssue::class,
            'service_daily' => TransServiceDailyHd::class,
        ]);
    }
}
