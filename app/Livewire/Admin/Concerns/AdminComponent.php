<?php

namespace App\Livewire\Admin\Concerns;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Every admin Livewire component uses this trait. Livewire's follow-up requests don't
 * re-run route middleware, so the staff + permission check runs on EVERY request (boot).
 * Set `protected ?Permission $permission` in the component (null = any active staff).
 */
trait AdminComponent
{
    public function bootAdminComponent(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canAccessAdmin(), 403);
        $perm = $this->permission();
        abort_if($perm && ! $user->hasPermission($perm), 403);
    }

    protected function permission(): ?Permission
    {
        return null;
    }

    protected function staff(): User
    {
        return Auth::user();
    }

    protected function toast(string $message, string $type = 'success', ?array $action = null): void
    {
        $this->dispatch('toast', message: $message, type: $type, action: $action);
    }
}
