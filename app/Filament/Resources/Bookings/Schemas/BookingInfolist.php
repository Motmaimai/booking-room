<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Infolists\Components\TextEntry;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Booking Information')
                    ->schema([

                        TextEntry::make('booking_code')
                            ->copyable()
                            ->weight('bold'),

                        TextEntry::make('status')
                            ->badge()
                            ->colors([
                                'gray' => 'pending',
                                'success' => 'confirmed',
                                'warning' => 'checked_in',
                                'info' => 'checked_out',
                                'danger' => 'cancelled',
                            ]),

                        TextEntry::make('hotel.name')
                            ->label('Hotel'),

                        TextEntry::make('roomType.name')
                            ->label('Room Type'),

                    ])
                    ->columns(2),

                Section::make('Customer Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('customer_name'),

                                TextEntry::make('customer_phone')
                                    ->copyable(),

                                TextEntry::make('customer_email')
                                    ->placeholder('-'),

                                TextEntry::make('user.name')
                                    ->label('Registered User')
                                    ->placeholder('-'),

                            ]),

                    ]),

                Section::make('Stay Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('check_in_date')
                                    ->label('Check In')
                                    ->date('d/m/Y'),

                                TextEntry::make('check_out_date')
                                    ->label('Check Out')
                                    ->date('d/m/Y'),

                            ]),

                        Grid::make(4)
                            ->schema([

                                TextEntry::make('total_nights')
                                    ->label('Nights')
                                    ->badge(),

                                TextEntry::make('adults')
                                    ->badge(),

                                TextEntry::make('children')
                                    ->badge(),

                                TextEntry::make('rooms')
                                    ->badge(),

                            ]),

                    ]),

                Section::make('Payment')
                    ->schema([

                        TextEntry::make('total_price')
                            ->money('VND')
                            ->weight('bold'),

                    ]),

                Section::make('Notes')
                    ->schema([

                        TextEntry::make('note')
                            ->placeholder('-')
                            ->columnSpanFull(),

                    ])
                    ->collapsed(),

                Section::make('System Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('created_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('updated_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('-'),

                            ]),

                    ])
                    ->collapsed(),

            ]);
    }
}
