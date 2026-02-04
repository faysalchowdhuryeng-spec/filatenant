<?php

namespace App\Filament\App\Resources\TenantProfileResource\Pages;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Pages\Tenancy\EditTenantProfile;

class TenantProfile extends EditTenantProfile
{
    /**
     * টেন্যান্ট প্রোফাইল এডিট পেজ
     * টেন্যান্ট এডমিন তাদের কোম্পানির তথ্য আপডেট করতে পারবে
     */
    public static function getLabel(): string
    {
        return 'Company Profile';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Company Information')
                    ->description('Update your company details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Company Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Company Email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label('Phone Number')
                            ->tel()
                            ->maxLength(20),

                        Textarea::make('address')
                            ->label('Address')
                            ->rows(3)
                            ->maxLength(500),
                    ])
                    ->columns(2),

                Section::make('Branding')
                    ->description('Customize your dashboard appearance')
                    ->schema([
                        FileUpload::make('settings.logo')
                            ->label('Company Logo')
                            ->image()
                            ->directory('tenant-logos')
                            ->maxSize(2048)
                            ->helperText('Upload your company logo (max 2MB)')
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                null,
                                '16:9',
                                '4:3',
                                '1:1',
                            ]),

                        TextInput::make('settings.tagline')
                            ->label('Tagline')
                            ->maxLength(100)
                            ->placeholder('Your company tagline'),
                    ])
                    ->columns(1),
            ]);
    }
}
