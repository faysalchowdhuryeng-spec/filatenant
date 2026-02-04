<?php

namespace App\Filament\App\Resources\TenantRegistrationResource\Pages;

use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Tenancy\RegisterTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class TenantRegistration extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Register Your Company';
    }

    public static function canAccess(): bool
    {
        return true; // Guest allowed
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Company Information')
                ->schema([
                    TextInput::make('name')->required(),
                    TextInput::make('email')->email()->required()->unique(Tenant::class, 'email'),
                    TextInput::make('phone'),
                ])
                ->columns(2),

            Section::make('Admin Information')
                ->schema([
                    TextInput::make('admin_name')->required(),
                    TextInput::make('admin_email')->email()->required()->unique(User::class, 'email'),
                    TextInput::make('admin_password')->password()->required()->minLength(8),
                ])
                ->columns(2),
        ]);
    }

    protected function handleRegistration(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {

            $tenant = Tenant::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => 'active',
                'trial_ends_at' => now()->addDays(14),
            ]);

            $user = User::create([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'tenant_id' => $tenant->id,
                'email_verified_at' => now(),
            ]);

            // ✅ Shield team context MUST be before assignRole
            app(PermissionRegistrar::class)
                ->setPermissionsTeamId($tenant->id);

            $user->assignRole('panel_admin');

            Auth::login($user);
            request()->session()->regenerate();

            Filament::setTenant($tenant);

            Notification::make()
                ->success()
                ->title("Welcome to {$tenant->name}")
                ->body('Tenant and admin account created successfully.')
                ->send();

            return $tenant;
        });
    }

    protected function getRedirectUrl(): ?string
    {
        return route('filament.app.pages.dashboard', [
            'tenant' => Filament::getTenant()?->slug,
        ]);
    }
}
