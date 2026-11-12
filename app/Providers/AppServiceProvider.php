<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Enums\StaffStatus;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Catalog\CatalogQuery;
use App\Services\Pricing\PricingService;
use App\View\Composers\StorefrontComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request (rules + decorated catalogue are reused across components).
        $this->app->scoped(PricingService::class, fn () => new PricingService);
        $this->app->scoped(CatalogQuery::class, fn ($app) => new CatalogQuery($app->make(PricingService::class)));
        // One cart instance per request (memoises the current cart lookup)
        $this->app->scoped(CartService::class, fn ($app) => new CartService($app->make(PricingService::class)));
        // Scoped so header + footer share one memoised query set per request
        $this->app->scoped(StorefrontComposer::class);
    }

    public function boot(): void
    {
        View::composer(['partials.header', 'partials.footer'], StorefrontComposer::class);

        // Admin permissions: Gate::allows('pricing') / @can('orders') / ->can('quotes') middleware
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        // Password reset email doubles as the staff invitation (Settings → Invite staff).
        ResetPassword::toMailUsing(function (User $user, string $token) {
            $url = url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));
            $store = setting('store.storeName', 'MKS Fashion');
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            if ($user->role !== null && $user->staff_status === StaffStatus::Invited) {
                return (new MailMessage)
                    ->subject('You’re invited to the '.$store.' admin')
                    ->greeting('Hello '.strtok($user->name, ' ').',')
                    ->line('You’ve been added to the '.$store.' team as '.$user->role->label().'.')
                    ->line('Set your password to activate your account, then sign in at '.route('admin.login').'.')
                    ->action('Set my password', $url)
                    ->line('This link expires in '.$minutes.' minutes. If it has expired, use “Forgot password” on the sign-in page or ask the admin to resend the invite.');
            }

            return (new MailMessage)
                ->subject('Set or reset your '.$store.' password')
                ->greeting('Hello '.strtok($user->name, ' ').',')
                ->line('We received a request to set or reset the password for your account.')
                ->action('Choose a password', $url)
                ->line('This link expires in '.$minutes.' minutes.')
                ->line('If you didn’t ask for this, you can ignore this email — your password won’t change.');
        });

        // Keep sitemap.xml fresh when the catalogue changes.
        foreach ([\App\Models\Product::class, \App\Models\Category::class, \App\Models\Page::class] as $model) {
            $model::saved(fn () => \Illuminate\Support\Facades\Cache::forget('seo.sitemap'));
            $model::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('seo.sitemap'));
        }

        // Behind Cloudflare / a load balancer / cPanel proxy: trust X-Forwarded-* (TRUSTED_PROXIES in .env, "*" = any).
        if ($proxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        // Force https:// links in production (emails, sitemap) even if the proxy hides the scheme.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Production: refuse destructive DB commands (migrate:fresh, db:wipe…) by accident.
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
