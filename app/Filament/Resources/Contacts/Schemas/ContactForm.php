<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact Information')
                ->schema([

                    Select::make('gender')
                        ->options([
                            '1' => 'Mr',
                            '2' => 'Ms',
                        ])
                        ->native(false),

                    TextInput::make('full_name')
                        ->required(),

                    TextInput::make('email')
                        ->email()
                        ->required(),

                    TextInput::make('phone')
                        ->label('Phone Number'),

                    TextInput::make('country'),

                    TextInput::make('city'),

                    TextInput::make('social_media')
                        ->label('Social Media')
                        ->placeholder('WhatsApp, Viber...'),

                    ])
                    ->columns(2),

                Section::make('Subject')
                    ->schema([

                        Radio::make('subject')
                            ->options([
                                'info' => 'Information on besthalongcruises.com',
                                'special_request' => 'Special Request',
                                'rate_claim' => 'Rate Guarantee Claim',
                                'feedback' => 'Feedback',
                                'other' => 'Other',
                            ])
                            ->columns(2)
                            ->required(),

                        Textarea::make('special_requests')
                            ->rows(5),

                        Toggle::make('is_read')
                            ->label('Mark as read')
                            ->default(false),

                    ]),
            ])->columns(1);
    }
}
