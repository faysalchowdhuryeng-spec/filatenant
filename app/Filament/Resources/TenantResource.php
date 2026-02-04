<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TenantResource\Pages;
use App\Filament\Resources\TenantResource\RelationManagers;
use App\Models\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Tenants';

    protected static ?string $modelLabel = 'Tenant';

    protected static ?string $pluralModelLabel = 'Tenants';

    protected static ?string $navigationGroup = 'Tenant Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Forms\Components\TextInput::make('name')
                //     ->required()
                //     ->maxLength(255),
                // Forms\Components\TextInput::make('slug')
                //     ->required()
                //     ->maxLength(255),
                // Forms\Components\TextInput::make('domain')
                //     ->maxLength(255)
                //     ->default(null),
                // Forms\Components\TextInput::make('email')
                //     ->email()
                //     ->required()
                //     ->maxLength(255),
                // Forms\Components\TextInput::make('phone')
                //     ->tel()
                //     ->maxLength(255)
                //     ->default(null),
                // Forms\Components\Textarea::make('address')
                //     ->columnSpanFull(),
                // Forms\Components\Textarea::make('settings')
                //     ->columnSpanFull(),
                // Forms\Components\TextInput::make('status')
                //     ->required(),
                // Forms\Components\DateTimePicker::make('trial_ends_at'),
                // Forms\Components\DateTimePicker::make('subscription_ends_at'),
                                Forms\Components\Section::make('Company Information')
                    ->description('Basic information about the tenant company')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Company Name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->unique(Tenant::class, 'slug', ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('URL-friendly name (auto-generated from company name)')
                            ->alphaDash()
                            ->disabled(fn (string $operation) => $operation === 'edit'),

                        Forms\Components\TextInput::make('email')
                            ->label('Company Email')
                            ->email()
                            ->required()
                            ->unique(Tenant::class, 'email', ignoreRecord: true)
                            ->maxLength(255)
                            ->prefixIcon('heroicon-o-envelope'),

                        Forms\Components\TextInput::make('phone')
                            ->label('Phone Number')
                            ->tel()
                            ->maxLength(20)
                            ->prefixIcon('heroicon-o-phone'),

                        Forms\Components\Textarea::make('address')
                            ->label('Address')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('domain')
                            ->label('Custom Domain')
                            ->maxLength(255)
                            ->helperText('Optional: Custom domain for this tenant (e.g., tenant.yourdomain.com)')
                            ->prefixIcon('heroicon-o-globe-alt')
                            ->placeholder('tenant.example.com')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Subscription & Status')
                    ->description('Manage subscription and account status')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Account Status')
                            ->options([
                                'active' => 'Active',
                                'suspended' => 'Suspended',
                                'cancelled' => 'Cancelled',
                            ])
                            ->required()
                            ->default('active')
                            ->native(false)
                            ->helperText('Active: Full access | Suspended: Login disabled | Cancelled: Marked for deletion'),

                        Forms\Components\DateTimePicker::make('trial_ends_at')
                            ->label('Trial Ends At')
                            ->nullable()
                            ->native(false)
                            ->helperText('Leave empty for no trial period')
                            ->minDate(now())
                            ->displayFormat('d/m/Y H:i'),

                        Forms\Components\DateTimePicker::make('subscription_ends_at')
                            ->label('Subscription Ends At')
                            ->nullable()
                            ->native(false)
                            ->helperText('Leave empty for lifetime subscription')
                            ->minDate(now())
                            ->displayFormat('d/m/Y H:i'),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Branding Settings')
                    ->description('Customize tenant dashboard appearance')
                    ->schema([
                        Forms\Components\FileUpload::make('settings.logo')
                            ->label('Company Logo')
                            ->image()
                            ->directory('tenant-logos')
                            ->maxSize(2048)
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                null,
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->helperText('Upload company logo (max 2MB, recommended: 200x60px)'),

                        Forms\Components\TextInput::make('settings.tagline')
                            ->label('Company Tagline')
                            ->maxLength(100)
                            ->placeholder('Your company tagline'),

                        Forms\Components\ColorPicker::make('settings.primary_color')
                            ->label('Primary Brand Color')
                            ->helperText('This color will be used in the tenant dashboard'),
                    ])
                    ->columns(1)
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Company Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Tenant $record): string => $record->slug),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copied!')
                    ->icon('heroicon-o-envelope'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable()
                    ->toggleable()
                    ->icon('heroicon-o-phone'),

                Tables\Columns\TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->alignCenter(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'suspended',
                        'danger' => 'cancelled',
                    ])
                    ->icons([
                        'heroicon-o-check-circle' => 'active',
                        'heroicon-o-exclamation-circle' => 'suspended',
                        'heroicon-o-x-circle' => 'cancelled',
                    ]),

                Tables\Columns\TextColumn::make('trial_ends_at')
                    ->label('Trial Ends')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('No trial')
                    ->description(fn (Tenant $record) =>
                        $record->trial_ends_at && $record->trial_ends_at->isFuture()
                            ? $record->trial_ends_at->diffForHumans()
                            : null
                    ),

                Tables\Columns\TextColumn::make('subscription_ends_at')
                    ->label('Subscription Ends')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('Lifetime'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Joined')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'cancelled' => 'Cancelled',
                    ])
                    ->native(false),

                Tables\Filters\Filter::make('trial')
                    ->label('On Trial')
                    ->query(fn ($query) => $query->whereNotNull('trial_ends_at')
                        ->where('trial_ends_at', '>', now())),

                Tables\Filters\Filter::make('expired')
                    ->label('Subscription Expired')
                    ->query(fn ($query) => $query->whereNotNull('subscription_ends_at')
                        ->where('subscription_ends_at', '<', now())),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('impersonate')
                    ->label('Login as Tenant')
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('warning')
                    ->url(fn (Tenant $record): string => route('filament.app.pages.dashboard', ['tenant' => $record->slug]))
                    ->openUrlInNewTab()
                    ->visible(fn (Tenant $record) => $record->isActive()),

                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),

                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'active'])),

                    Tables\Actions\BulkAction::make('suspend')
                        ->label('Suspend Selected')
                        ->icon('heroicon-o-exclamation-circle')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'suspended'])),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

        /**
     * Infolist - Tenant বিস্তারিত দেখানোর জন্য
     */
    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Company Overview')
                    ->schema([
                        Infolists\Components\Split::make([
                            Infolists\Components\Grid::make(2)
                                ->schema([
                                    Infolists\Components\Group::make([
                                        Infolists\Components\TextEntry::make('name')
                                            ->label('Company Name'),
                                        Infolists\Components\TextEntry::make('slug')
                                            ->label('Slug')
                                            ->badge(),
                                        Infolists\Components\TextEntry::make('email')
                                            ->label('Email')
                                            ->icon('heroicon-o-envelope')
                                            ->copyable(),
                                        Infolists\Components\TextEntry::make('phone')
                                            ->label('Phone')
                                            ->icon('heroicon-o-phone'),
                                    ]),

                                    Infolists\Components\Group::make([
                                        Infolists\Components\TextEntry::make('status')
                                            ->badge()
                                            ->color(fn (string $state): string => match ($state) {
                                                'active' => 'success',
                                                'suspended' => 'warning',
                                                'cancelled' => 'danger',
                                            }),
                                        Infolists\Components\TextEntry::make('users_count')
                                            ->label('Total Users')
                                            ->state(fn (Tenant $record): int => $record->users()->count()),
                                        Infolists\Components\TextEntry::make('created_at')
                                            ->label('Joined')
                                            ->dateTime(),
                                        Infolists\Components\TextEntry::make('trial_ends_at')
                                            ->label('Trial Ends')
                                            ->dateTime()
                                            ->placeholder('No trial'),
                                    ]),
                                ]),
                        ]),

                        Infolists\Components\TextEntry::make('address')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
           RelationManagers\UsersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'view' => Pages\ViewTenant::route('/{record}'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
