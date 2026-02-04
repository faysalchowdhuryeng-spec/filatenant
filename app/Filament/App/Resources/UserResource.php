<?php

namespace App\Filament\App\Resources;

use App\Filament\App\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth; // ⭐ এটি ছিল
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Team Members';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Team Members';

    protected static ?string $navigationGroup = 'User Management';

    protected static ?int $navigationSort = 1;

    /**
     * Eloquent Query - শুধুমাত্র বর্তমান tenant এর users দেখাবে
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', Filament::getTenant()->id)
            ->where('is_super_admin', false)
            ->with('roles');
    }

    /**
     * Form Schema - User তৈরি এবং এডিট করার ফর্ম
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Personal Information')
                    ->description('Basic user information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('John Doe'),

                        Forms\Components\TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->required()
                            ->unique(User::class, 'email', ignoreRecord: true)
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-envelope')
                            ->placeholder('john@example.com'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Security')
                    ->description('Password and authentication settings')
                    ->schema([
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->minLength(8)
                            ->maxLength(255)
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->revealable()
                            ->confirmed()
                            ->helperText('Minimum 8 characters. Leave blank to keep current password.')
                            ->autocomplete('new-password'),

                        Forms\Components\TextInput::make('password_confirmation')
                            ->label('Confirm Password')
                            ->password()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(false)
                            ->revealable(),
                    ])
                    ->columns(2)
                    ->visible(fn (string $operation) => $operation === 'create' || Auth::user()->can('update_users')), // ⭐ Auth::user()

                Forms\Components\Section::make('Roles & Permissions')
                    ->description('Assign roles to control user access')
                    ->schema([
                        Forms\Components\Select::make('roles')
                            ->label('User Role')
                            ->relationship(
                                'roles',
                                'name',
                                fn (Builder $query) => $query->where('name', '!=', 'super_admin')
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->native(false)
                            ->helperText('Select one or more roles for this user')
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Forms\Components\Section::make('Additional Settings')
                    ->description('Email verification and account status')
                    ->schema([
                        Forms\Components\Toggle::make('email_verified')
                            ->label('Email Verified')
                            ->helperText('Mark this email as verified')
                            ->default(false)
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $set('email_verified_at', now());
                                } else {
                                    $set('email_verified_at', null);
                                }
                            })
                            ->dehydrated(false),

                        Forms\Components\DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At')
                            ->hidden()
                            ->dehydrated(),
                    ])
                    ->columns(2)
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    /**
     * Table Schema - User লিস্ট দেখানোর টেবিল
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (User $record): string => $record->email),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-envelope')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(',')
                    ->colors([
                        'success' => 'panel_admin',
                        'info' => 'manager',
                        'warning' => 'staff',
                    ])
                    ->formatStateUsing(fn (string $state): string =>
                        str_replace('_', ' ', ucwords($state, '_'))
                    )
                    ->default('No role'),

                Tables\Columns\IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->tooltip(fn (User $record): string =>
                        $record->email_verified_at
                            ? 'Verified on ' . $record->email_verified_at->format('d M Y')
                            : 'Not verified'
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Joined')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable()
                    ->description(fn (User $record): string =>
                        $record->created_at->diffForHumans()
                    ),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->native(false),

                Tables\Filters\TernaryFilter::make('email_verified_at')
                    ->label('Email Verified')
                    ->placeholder('All users')
                    ->trueLabel('Verified only')
                    ->falseLabel('Unverified only')
                    ->nullable(),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('Joined from'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Joined until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),

                    Tables\Actions\Action::make('verify')
                        ->label('Verify Email')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (User $record) => !$record->email_verified_at)
                        ->action(function (User $record) {
                            $record->update(['email_verified_at' => now()]);

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Email verified')
                                ->body($record->name . '\'s email has been verified.')
                                ->send();
                        }),

                    Tables\Actions\Action::make('reset_password')
                        ->label('Reset Password')
                        ->icon('heroicon-o-key')
                        ->color('warning')
                        ->form([
                            Forms\Components\TextInput::make('new_password')
                                ->label('New Password')
                                ->password()
                                ->required()
                                ->minLength(8)
                                ->revealable(),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->update([
                                'password' => Hash::make($data['new_password'])
                            ]);

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Password reset successful')
                                ->body('New password has been set for ' . $record->name)
                                ->send();
                        }),

                    Tables\Actions\DeleteAction::make()
                        ->visible(fn (User $record) =>
                            $record->id !== Auth::id() // ⭐ Auth::id()
                        ),
                ])
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records) {
                            // নিজেকে ডিলিট হতে দেবে না
                            $records = $records->filter(fn ($record) => $record->id !== Auth::id()); // ⭐ Auth::id()
                            $records->each->delete();
                        }),

                    Tables\Actions\BulkAction::make('verify')
                        ->label('Verify Selected')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function ($records) {
                            $count = $records->each(fn ($record) =>
                                $record->update(['email_verified_at' => now()])
                            )->count();

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Users verified')
                                ->body("{$count} users have been verified.")
                                ->send();
                        }),

                    Tables\Actions\BulkAction::make('assign_role')
                        ->label('Assign Role')
                        ->icon('heroicon-o-shield-check')
                        ->color('info')
                        ->form([
                            Forms\Components\Select::make('role')
                                ->label('Select Role')
                                ->options(function () {
                                    return Role::where('name', '!=', 'super_admin')
                                        ->pluck('name', 'name');
                                })
                                ->required()
                                ->native(false),
                        ])
                        ->action(function ($records, array $data) {
                            $records->each(fn ($record) =>
                                $record->syncRoles([$data['role']])
                            );

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Roles assigned')
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No team members yet')
            ->emptyStateDescription('Add team members to collaborate in your workspace.')
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Add First Member')
                    ->icon('heroicon-o-plus'),
            ]);
    }

    /**
     * Pages
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * Navigation Badge - কতজন user আছে
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('tenant_id', Filament::getTenant()->id)
            ->where('is_super_admin', false)
            ->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }
}
