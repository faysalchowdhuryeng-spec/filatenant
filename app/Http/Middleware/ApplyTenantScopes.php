<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

class ApplyTenantScopes
{
    public function handle(Request $request, Closure $next)
    {
        // কেবল app panel এ কাজ করবে
        if (Filament::getCurrentPanel()?->getId() === 'app') {
            // প্রথমে Filament tenant resolve করার চেষ্টা করুন
            $tenant = Filament::getTenant();

            // যদি tenant না থাকে, Auth user থেকে fallback নিন
            if (! $tenant && Auth::check()) {
                $tenant = Auth::user()->tenant;
            }

            // যদি tenant resolve হয়, global scopes apply করুন
            if ($tenant) {
                $this->applyGlobalScopes($tenant->id);

                // Spatie Permission team context সেট করুন
                app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
            }
        }

        return $next($request);
    }

    protected function applyGlobalScopes(int $tenantId): void
    {
        $models = [
            \App\Models\User::class,
            // অন্যান্য tenant-aware মডেল এখানে যোগ করুন
            // \App\Models\Invoice::class,
            // \App\Models\Customer::class,
        ];

        foreach ($models as $model) {
            $model::addGlobalScope('tenant', function (Builder $builder) use ($tenantId) {
                $builder->where('tenant_id', $tenantId);
            });
        }
    }
}
