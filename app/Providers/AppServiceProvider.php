<?php

namespace App\Providers;

use App\Data\Purposes as ShopPurposes;
use App\Data\ShopTables;
use App\Models\User;
use App\Support\CurrentUser;
use App\Support\InstanceSettings;
use Carbon\CarbonImmutable;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Data\Purposes;
use EduKSX\Core\Database\TableKinds;
use EduKSX\Core\Security\PseudonymousKey;
use EduKSX\Core\Settings\Settings;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(Settings::class, LocalLogin::register(...));
        $this->app->afterResolving(Settings::class, InstanceSettings::define(...));
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands($this->app->isProduction());

        TableKinds::define(ShopTables::kinds());
        DataClasses::define(ShopTables::classes());
        Descriptions::define(ShopTables::descriptions());
        Purposes::define(ShopPurposes::all());

        DataChanges::resolveActorUsing(CurrentUser::actor(...));
        Abilities::registerGates(fn (mixed $user): array => $user instanceof User ? $user->roleNames() : []);

        // Der Mandant folgt erst aus dem Konto: Nur die Anmeldung selbst sucht ohne Filter
        Auth::provider('accounts', fn (Application $app, array $config): EloquentUserProvider => (new EloquentUserProvider($app->make('hash'), $config['model']))
            ->withQuery(fn (Builder $query): Builder => $query->withoutGlobalScope('organization')));

        // je Adresse und grosszügig, weil sich eine Schule oft eine Adresse teilt
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(120)->by('login:'.PseudonymousKey::of('shop-login', (string) $request->ip())));
        // je Konto: Hinter einer Adresse steht oft eine ganze Schule (API-Standard C5)
        RateLimiter::for('api-account', fn (Request $request): Limit => Limit::perMinute((int) config('eduksx.rate_limit.api'))->by('api:'.CurrentUser::id()));
        RateLimiter::for('api-orders', fn (Request $request): Limit => Limit::perMinute(10)->by('api-orders:'.CurrentUser::id()));
        RateLimiter::for('api-export', fn (Request $request): Limit => Limit::perMinute(5)->by('api-export:'.CurrentUser::id()));
    }
}
