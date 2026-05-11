<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Schemas\Components\Section;
use App\Settings\GeneralSettings;
use Filament\Support\Icons\Heroicon;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use BackedEnum;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = app(GeneralSettings::class);

        $this->form->fill([
            'site_name' => $settings->site_name,
            'site_email' => $settings->site_email,
            'site_phone' => $settings->site_phone,
            'site_address' => $settings->site_address,
            'site_contact' => $settings->site_contact,
            'slogan' => $settings->slogan,
            'google_map' => $settings->google_map,

            'site_facebook' => $settings->site_facebook,
            'site_twitter' => $settings->site_twitter,
            'site_instagram' => $settings->site_instagram,
            'site_pinterest' => $settings->site_pinterest,

            'rate_adults' => $settings->rate_adults,
            'rate_children' => $settings->rate_children,
            'rate_dollar' => $settings->rate_dollar,

            'frequently' => $settings->frequently,

            'meta_title' => $settings->meta_title,
            'meta_description' => $settings->meta_description,
            'meta_keywords' => $settings->meta_keywords,

            'terms_conditions' => $settings->terms_conditions,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Settings')
                    ->tabs([

                        Tab::make('General')
                            ->schema([
                                TextInput::make('site_name')
                                    ->label('Site Name')
                                    ->required(),

                                TextInput::make('site_email')
                                    ->label('Site Email')
                                    ->email(),

                                TextInput::make('site_phone')
                                    ->label('Site Phone'),

                                TextInput::make('site_address')
                                    ->label('Site Address'),

                                TextInput::make('site_contact')
                                    ->label('Site Contact'),

                                TextInput::make('slogan')
                                    ->label('Slogan'),

                                TextInput::make('google_map')
                                    ->label('Google Map'),

                                FileUpload::make('logo')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('settings')
                                    ->disk('public'),
                            ])->columns(2),

                        Tab::make('Social Media')
                            ->schema([
                                TextInput::make('site_facebook')
                                    ->label('Facebook'),

                                TextInput::make('site_twitter')
                                    ->label('Twitter'),

                                TextInput::make('site_instagram')
                                    ->label('Instagram'),

                                TextInput::make('site_pinterest')
                                    ->label('Pinterest'),
                            ]),

                        Tab::make('Rate')
                            ->schema([
                                TextInput::make('rate_adults')
                                    ->numeric()
                                    ->label('Rate adults'),

                                TextInput::make('rate_children')
                                    ->numeric()
                                    ->label('Rate children'),

                                TextInput::make('rate_dollar')
                                    ->numeric()
                                    ->label('Rate dollar'),
                            ]),

                        Tab::make('Frequently')
                            ->schema([
                                Repeater::make('frequently')
                                    ->label('Frequently Asked Questions')
                                    ->schema([
                                        TextInput::make('questions')
                                            ->label('Questions')
                                            ->required(),

                                        RichEditor::make('asked')
                                            ->label('Content')
                                            ->json(false)
                                            ->columnSpanFull(),

                                    ])
                                    ->columns(1)
                                    ->reorderable()
                                    ->defaultItems(2)
                                    ->addActionLabel('Add frequently')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Terms & Conditions')
                            ->schema([
                                RichEditor::make('terms_conditions')
                                    ->label('Content')
                                    ->default([
                                        'type' => 'doc',
                                        'content' => [],
                                    ])
                                    ->columnSpanFull(),

                            ]),

                        Tab::make('SEO')
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Meta title'),

                                TextInput::make('meta_description')
                                    ->label('Meta description'),

                                TextInput::make('meta_keywords')
                                    ->label('Meta keywords'),
                            ]),

                    ])
            ])
            ->statePath('data');
    }

    public function save()
    {
        $settings = app(GeneralSettings::class);

        $settings->site_name = $this->data['site_name'];
        $settings->site_email = $this->data['site_email'];
        $settings->logo = $this->data['logo'];
        $settings->site_phone = $this->data['site_phone'];
        $settings->site_address = $this->data['site_address'];
        $settings->site_contact = $this->data['site_contact'];
        $settings->slogan = $this->data['slogan'];
        $settings->google_map = $this->data['google_map'];
        $settings->site_facebook = $this->data['site_facebook'];
        $settings->site_twitter = $this->data['site_twitter'];
        $settings->site_instagram = $this->data['site_instagram'];
        $settings->site_pinterest = $this->data['site_pinterest'];
        $settings->frequently = $this->data['frequently'];
        $settings->rate_adults = $this->data['rate_adults'];
        $settings->rate_children = $this->data['rate_children'];
        $settings->rate_dollar = $this->data['rate_dollar'];
        $settings->terms_conditions = $this->data['terms_conditions'];

        $settings->save();

        Notification::make()
            ->title('Saved successfully')
            ->success()
            ->send();
    }
}
