<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\RoomType;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

use Illuminate\Support\Str;
use Carbon\Carbon;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Wizard::make([

                    /*
                    |--------------------------------------------------------------------------
                    | Step 1
                    |--------------------------------------------------------------------------
                    */

                    Step::make('Room Information')
                        ->schema([

                            Select::make('hotel_id')
                                ->relationship('hotel', 'name')
                                ->searchable()
                                ->preload()
                                ->live()
                                ->required(),

                            Select::make('room_type_id')
                                ->label('Room Type')
                                ->options(fn (callable $get) =>
                                    RoomType::query()
                                        ->where('hotel_id', $get('hotel_id'))
                                        ->pluck('name', 'id')
                                )
                                ->searchable()
                                ->live()
                                ->required(),

                        ]),

                    /*
                    |--------------------------------------------------------------------------
                    | Step 2
                    |--------------------------------------------------------------------------
                    */

                    Step::make('Booking Dates')
                        ->schema([

                            Grid::make(2)
                                ->schema([

                                    DatePicker::make('check_in_date')
                                        ->native(false)
                                        ->closeOnDateSelection()
                                        ->minDate(now())
                                        ->live()
                                        ->required(),

                                    DatePicker::make('check_out_date')
                                        ->native(false)
                                        ->closeOnDateSelection()
                                        ->minDate(now()->addDay())
                                        ->live()
                                        ->required(),

                                ]),

                            Placeholder::make('total_nights')
                                ->label('Total Nights')
                                ->content(function (callable $get) {

                                    if (!$get('check_in_date') || !$get('check_out_date')) {
                                        return '-';
                                    }

                                    return Carbon::parse($get('check_in_date'))
                                        ->diffInDays(
                                            Carbon::parse($get('check_out_date'))
                                        ) . ' nights';
                                }),

                        ]),

                    /*
                    |--------------------------------------------------------------------------
                    | Step 3
                    |--------------------------------------------------------------------------
                    */

                    Step::make('Guest Information')
                        ->schema([

                            Grid::make(2)
                                ->schema([

                                    TextInput::make('customer_name')
                                        ->required()
                                        ->maxLength(255),

                                    TextInput::make('customer_phone')
                                        ->tel()
                                        ->required(),

                                    TextInput::make('customer_email')
                                        ->email(),

                                    Select::make('user_id')
                                        ->relationship('user', 'name')
                                        ->searchable()
                                        ->preload(),

                                ]),

                            Grid::make(3)
                                ->schema([

                                    TextInput::make('adults')
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(1)
                                        ->required(),

                                    TextInput::make('children')
                                        ->numeric()
                                        ->default(0)
                                        ->minValue(0),

                                    TextInput::make('rooms')
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(1)
                                        ->required(),

                                ]),

                        ]),

                    /*
                    |--------------------------------------------------------------------------
                    | Step 4
                    |--------------------------------------------------------------------------
                    */

                    Step::make('Payment & Status')
                        ->schema([

                            TextInput::make('booking_code')
                                ->default(fn () => 'BK-' . strtoupper(Str::random(8)))
                                ->disabled()
                                ->dehydrated()
                                ->required(),

                            TextInput::make('total_price')
                                ->numeric()
                                ->prefix('VND')
                                ->required(),

                            Select::make('status')
                                ->options([
                                    'pending' => 'Pending',
                                    'confirmed' => 'Confirmed',
                                    'checked_in' => 'Checked In',
                                    'checked_out' => 'Checked Out',
                                    'cancelled' => 'Cancelled',
                                ])
                                ->default('pending')
                                ->native(false)
                                ->required(),

                            Textarea::make('note')
                                ->rows(4)
                                ->columnSpanFull(),

                        ]),

                ])
                ->columnSpanFull(),

            ]);
    }
}
