<?php

namespace App\Providers;

use App\Mail\GraphTransport;
use App\Models\AccessRequest;
use App\Models\Department;
use App\Models\Person;
use App\Models\Review;
use App\Models\User;
use App\Services\HubLink;
use App\Services\Register;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\MicrosoftExtendSocialite;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->scoped(HubLink::class);
        $this->app->scoped(Register::class);
    }

    public function boot(): void
    {
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Short, stable names in polymorphic columns (audit subjects, notifications).
        Relation::enforceMorphMap([
            'user' => User::class,
            'department' => Department::class,
            'person' => Person::class,
            'request' => AccessRequest::class,
            'review' => Review::class,
        ]);

        Event::listen(SocialiteWasCalled::class, [MicrosoftExtendSocialite::class, 'handle']);

        Mail::extend('graph', fn () => new GraphTransport(
            (string) config('services.microsoft.tenant'),
            (string) config('services.microsoft.client_id'),
            (string) config('services.microsoft.client_secret'),
        ));
    }
}
