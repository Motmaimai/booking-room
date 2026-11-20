<?php

namespace App\Filament\Resources\Places\Pages;

use App\Filament\Resources\Places\PlaceLocationAdmin;
use App\Filament\Resources\Places\PlaceResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPlace extends ViewRecord
{
    protected static string $resource = PlaceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PlaceLocationAdmin::editAction(),
            PlaceLocationAdmin::suggestAction(),
            PlaceLocationAdmin::acceptSuggestionAction(),
            PlaceLocationAdmin::verifyAction(),
        ];
    }
}
