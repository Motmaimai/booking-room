<?php

namespace App\Filament\Resources\Places;

use App\Filament\Resources\Places\Pages\CreatePlace;
use App\Filament\Resources\Places\Pages\EditPlace;
use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Resources\Places\Pages\ViewPlace;
use App\Filament\Resources\Places\Schemas\PlaceInfolist;
use App\Filament\Resources\Places\Tables\PlacesTable;
use App\Models\Place;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlaceResource extends Resource
{
    protected static ?string $model = Place::class;

    protected static string | UnitEnum | null $navigationGroup = 'Cộng đồng check-in';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Địa điểm check-in';

    protected static ?string $modelLabel = 'địa điểm';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $pluralModelLabel = 'Địa điểm check-in';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::MapPin;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        // Resource chỉ có trang danh sách / xem (không có trang tạo / sửa); lớp PlaceForm chưa từng tồn tại
        // nên trả về schema rỗng thay vì gây lỗi khi Filament dựng form cho bản ghi.
        return $schema;
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlaceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlacesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlaces::route('/'),
            'view' => ViewPlace::route('/{record}'),
        ];
    }

    /**
     * Huy hiệu trên menu: số việc đang chờ xử lý (ẩn khi bằng 0).
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Place::query()->where('is_published', false)->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Địa điểm chờ duyệt';
    }
}
