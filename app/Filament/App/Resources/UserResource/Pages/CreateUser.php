<?php

namespace App\Filament\App\Resources\UserResource\Pages;

use App\Filament\App\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Facades\Filament;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Data সেভ করার আগে tenant_id সেট করুন
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Tenant ID automatically set করা
        $data['tenant_id'] = Filament::getTenant()->id;

        // Super admin হতে পারবে না
        $data['is_super_admin'] = false;

        return $data;
    }

    /**
     * User তৈরির পর role assign করুন
     */
    protected function afterCreate(): void
    {
        $user = $this->getRecord();
        $tenant = Filament::getTenant();

        // যদি roles select করা থাকে form থেকে
        $roles = $this->data['roles'] ?? [];

        if (!empty($roles)) {
            // Team/Tenant context এ role assign করুন
            foreach ($roles as $roleId) {
                $role = \Spatie\Permission\Models\Role::find($roleId);
                if ($role) {
                    // setPermissionsTeamId দিয়ে team context set করুন
                    $user->assignRole($role->name);
                }
            }
        } else {
            // যদি কোনো role select না করা থাকে, default 'staff' role দিন
            $user->assignRole('staff');
        }

        // Notification
        \Filament\Notifications\Notification::make()
            ->success()
            ->title('Team member added')
            ->body($user->name . ' has been added to your team.')
            ->send();
    }

    /**
     * Redirect URL
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
