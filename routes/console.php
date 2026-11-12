<?php

use App\Models\Cart;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Maintenance commands
|--------------------------------------------------------------------------
*/
Artisan::command('carts:prune {--days=30}', function () {
    $cutoff = now()->subDays((int) $this->option('days'));
    $n = Cart::whereNull('user_id')->where('updated_at', '<', $cutoff)->delete();
    $this->info("Deleted {$n} abandoned guest carts older than {$this->option('days')} days.");
})->purpose('Delete abandoned guest carts (signed-in customers keep theirs)');

Artisan::command('mks:admin {email} {name}', function (string $email, string $name) {
    $email = \Illuminate\Support\Str::lower(trim($email));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('That email address is not valid.');

        return 1;
    }
    $password = $this->secret('Password (min. 8 characters)');
    if (mb_strlen((string) $password) < 8 || $password !== $this->secret('Repeat password')) {
        $this->error('Passwords must match and be at least 8 characters.');

        return 1;
    }
    $user = \App\Models\User::firstOrNew(['email' => $email]);
    $user->fill(['name' => $name, 'password' => $password]);
    $user->forceFill([
        'role' => \App\Enums\StaffRole::Admin,
        'staff_status' => \App\Enums\StaffStatus::Active,
        'email_verified_at' => now(),
    ])->save();
    $this->info("Admin account ready: {$email}. Sign in at ".route('admin.login'));

    return 0;
})->purpose('Create (or promote) the store admin account — use this on the live server instead of the sample staff');

/*
|--------------------------------------------------------------------------
| Scheduler — needs ONE cron entry on the server:
|   * * * * * cd /path/to/mks_fashion && php artisan schedule:run >> /dev/null 2>&1
|--------------------------------------------------------------------------
*/

// Sends queued emails. On a VPS you can run a Supervisor `queue:work` instead and remove this line.
Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=3')
    ->everyMinute()->withoutOverlapping()->runInBackground();

Schedule::command('carts:prune')->dailyAt('03:00');
Schedule::command('auth:clear-resets')->dailyAt('03:10');
Schedule::command('queue:prune-failed --hours=336')->weekly();
