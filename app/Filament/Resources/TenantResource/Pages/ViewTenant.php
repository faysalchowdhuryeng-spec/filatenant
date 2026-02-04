<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTenant extends ViewRecord
{
       protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            Actions\Action::make('suspend')
                ->label('Suspend Tenant')
                ->icon('heroicon-o-pause')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Suspend Tenant')
                ->modalDescription('Are you sure you want to suspend this tenant? They will not be able to access their dashboard.')
                ->visible(fn () => $this->getRecord()->status === 'active')
                ->action(function () {
                    $this->getRecord()->update(['status' => 'suspended']);

                    \Filament\Notifications\Notification::make()
                        ->warning()
                        ->title('Tenant suspended')
                        ->send();
                }),

            Actions\Action::make('activate')
                ->label('Activate Tenant')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => $this->getRecord()->status !== 'active')
                ->action(function () {
                    $this->getRecord()->update(['status' => 'active']);

                    \Filament\Notifications\Notification::make()
                        ->success()
                        ->title('Tenant activated')
                        ->send();
                }),
        ];
    }
}
