<?php

namespace App\Filament\Resources\Places;

use App\Exceptions\BusinessException;
use App\Jobs\GeocodePlace;
use App\Models\Place;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\Geocoding\GeocodingException;
use App\Services\Map\PlaceGeocodingService;
use App\Services\Map\PlaceLocationService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Công cụ quản lý vị trí địa điểm trong admin: trạng thái, bộ lọc, đặt tọa độ trên bản đồ,
 * gợi ý theo địa chỉ, chấp nhận gợi ý, xác minh, đưa vào hàng đợi geocoding.
 * Không gọi geocoding hàng loạt trong request — bulk action chỉ xếp hàng job.
 */
final class PlaceLocationAdmin
{
    public const STATES = [
        'verified' => ['Đã xác minh', 'success'],
        'auto' => ['Geocoding tự động', 'info'],
        'unchecked' => ['Chưa xác minh', 'gray'],
        'needs_review' => ['Chờ xác minh', 'warning'],
        'failed' => ['Geocoding thất bại', 'danger'],
        'missing' => ['Thiếu tọa độ', 'danger'],
        'invalid' => ['Tọa độ không hợp lệ', 'danger'],
    ];

    public static function state(Place $place): string
    {
        $class = app(CoordinateValidator::class)->classify($place->lat, $place->lng);

        return match (true) {
            in_array($place->location_status, [Place::LOCATION_NEEDS_REVIEW, Place::LOCATION_FAILED], true) => $place->location_status,
            $class === CoordinateValidator::MISSING => 'missing',
            $class !== CoordinateValidator::VALID => 'invalid',
            $place->location_status === Place::LOCATION_VERIFIED => 'verified',
            $place->location_status === Place::LOCATION_AUTO => 'auto',
            default => 'unchecked',
        };
    }

    public static function column(): TextColumn
    {
        return TextColumn::make('location_state')
            ->label('Vị trí')
            ->state(fn (Place $record) => self::state($record))
            ->formatStateUsing(fn (string $state) => self::STATES[$state][0])
            ->color(fn (string $state) => self::STATES[$state][1])
            ->badge()
            ->description(fn (Place $record) => \Illuminate\Support\Str::limit($record->geocode_candidate['reason'] ?? '', 32) ?: null)
            ->tooltip(fn (Place $record) => $record->geocode_candidate['reason'] ?? null);
    }

    public static function filter(): SelectFilter
    {
        return SelectFilter::make('location')
            ->label('Vị trí')
            ->options([
                'has' => 'Có tọa độ hợp lệ',
                'missing' => 'Thiếu tọa độ',
                'invalid' => 'Tọa độ không hợp lệ',
                'needs_review' => 'Chờ xác minh',
                'failed' => 'Geocoding thất bại',
                'auto' => 'Geocoding tự động (chưa xác minh)',
                'verified' => 'Đã xác minh',
            ])
            ->query(function (Builder $query, array $data) {
                $region = config('maps.service_region');

                return match ($data['value'] ?? null) {
                    'has' => tap($query, fn ($q) => app(CoordinateValidator::class)->scopeValid($q)),
                    'missing' => $query->where(fn ($q) => $q->whereNull('lat')->orWhereNull('lng')),
                    'invalid' => $query->whereNotNull('lat')->whereNotNull('lng')->where(fn ($q) => $q
                        ->whereNotBetween('lat', [$region['south'], $region['north']])
                        ->orWhereNotBetween('lng', [$region['west'], $region['east']])),
                    'needs_review', 'failed', 'auto', 'verified' => $query->where('location_status', $data['value']),
                    default => $query,
                };
            });
    }

    /**
     * Đặt / chỉnh tọa độ: chọn trên bản đồ, kéo marker, tìm địa chỉ, hoặc nhập tay.
     */
    public static function editAction(): Action
    {
        return Action::make('editLocation')
            ->label('Cập nhật vị trí')
            ->icon('heroicon-m-map-pin')
            ->color('gray')
            ->modalHeading(fn (Place $record) => 'Vị trí: '.$record->title)
            ->modalWidth('4xl')
            ->modalSubmitActionLabel('Lưu vị trí')
            ->fillForm(fn (Place $record) => [
                'lat' => $record->lat ? (float) $record->lat : null,
                'lng' => $record->lng ? (float) $record->lng : null,
                'verified' => true,
            ])
            ->schema(fn (Place $record) => [
                ViewField::make('picker')
                    ->view('filament.forms.place-location-picker')
                    ->viewData([
                        'styleUrl' => config('maps.style_url'),
                        'defaultBounds' => config('maps.default_bounds'),
                        'archipelagoZones' => array_values(config('maps.archipelago_label_zones', [])),
                        'islandsUrl' => asset(config('maps.island_labels_url')),
                        'searchUrl' => route('admin.map.geocode'),
                        'address' => collect([$record->address, $record->province?->name])->filter()->implode(', '),
                        'candidates' => $record->geocode_candidate['candidates'] ?? [],
                    ])
                    ->dehydrated(false),
                Grid::make(2)->schema([
                    TextInput::make('lat')->label('Vĩ độ (latitude)')->numeric()->required()->minValue(-90)->maxValue(90),
                    TextInput::make('lng')->label('Kinh độ (longitude)')->numeric()->required()->minValue(-180)->maxValue(180),
                ]),
                Toggle::make('verified')->label('Đánh dấu đã xác minh (geocoding sẽ không bao giờ ghi đè)'),
            ])
            ->action(function (Place $record, array $data, Action $action) {
                try {
                    app(PlaceLocationService::class)->setByAdmin($record, (float) $data['lat'], (float) $data['lng'], (bool) $data['verified']);
                } catch (BusinessException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title('Đã cập nhật vị trí')->success()->send();
            });
    }

    /**
     * Tìm gợi ý theo địa chỉ cho MỘT địa điểm (một yêu cầu geocoding, tôn trọng giới hạn tần suất).
     */
    public static function suggestAction(): Action
    {
        return Action::make('suggestLocation')
            ->label('Tìm vị trí theo địa chỉ')
            ->icon('heroicon-m-magnifying-glass')
            ->color('gray')
            ->visible(fn (Place $record) => $record->location_status !== Place::LOCATION_VERIFIED)
            ->action(function (Place $record) {
                try {
                    $result = app(PlaceGeocodingService::class)->suggest($record);
                } catch (GeocodingException $e) {
                    Notification::make()->title('Chưa tra cứu được')->body($e->getMessage().' Thử lại sau ít phút.')->warning()->send();

                    return;
                }

                $count = count($record->fresh()->geocode_candidate['candidates'] ?? []);
                Notification::make()
                    ->title($count ? "Có {$count} gợi ý — mở “Chấp nhận gợi ý” hoặc “Cập nhật vị trí” để xác nhận" : 'Không tìm thấy vị trí phù hợp')
                    ->{$result === PlaceGeocodingService::NEEDS_REVIEW ? 'success' : 'warning'}()
                    ->send();
            });
    }

    public static function acceptSuggestionAction(): Action
    {
        return Action::make('acceptSuggestion')
            ->label('Chấp nhận gợi ý')
            ->icon('heroicon-m-check-badge')
            ->color('success')
            ->visible(fn (Place $record) => ! empty($record->geocode_candidate['candidates']))
            ->schema(fn (Place $record) => [
                Radio::make('index')
                    ->label('Chọn tọa độ đúng')
                    ->required()
                    ->default(0)
                    ->options(collect($record->geocode_candidate['candidates'] ?? [])->mapWithKeys(fn ($c, $i) => [
                        $i => $c['display_name'].' ('.round($c['lat'], 5).', '.round($c['lng'], 5).')',
                    ])->all()),
            ])
            ->action(function (Place $record, array $data) {
                app(PlaceLocationService::class)->acceptCandidate($record, (int) $data['index']);
                Notification::make()->title('Đã lưu và xác minh vị trí')->success()->send();
            });
    }

    public static function verifyAction(): Action
    {
        return Action::make('verifyLocation')
            ->label('Xác minh tọa độ hiện tại')
            ->icon('heroicon-m-shield-check')
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Place $record) => in_array(self::state($record), ['auto', 'unchecked', 'needs_review'], true)
                && app(CoordinateValidator::class)->isValid($record->lat, $record->lng))
            ->action(function (Place $record) {
                app(PlaceLocationService::class)->verifyCurrent($record);
                Notification::make()->title('Đã xác minh vị trí')->success()->send();
            });
    }

    /**
     * Xếp hàng geocoding cho các địa điểm đã chọn (job chạy nền, giới hạn tần suất).
     */
    public static function bulkGeocodeAction(): BulkAction
    {
        return BulkAction::make('queueGeocoding')
            ->label('Đưa vào hàng đợi geocoding')
            ->icon('heroicon-m-queue-list')
            ->requiresConfirmation()
            ->modalDescription('Chỉ địa điểm thiếu / sai tọa độ và chưa xác minh được xử lý. Lượt thử của địa điểm thất bại trước đó sẽ được đặt lại.')
            ->action(function (Collection $records) {
                $locations = app(PlaceLocationService::class);
                $geocoding = app(PlaceGeocodingService::class);
                $queued = 0;

                foreach ($records as $place) {
                    if ($place->location_status === Place::LOCATION_FAILED) {
                        $locations->resetGeocoding($place);
                    }

                    if ($geocoding->shouldProcess($place->fresh())) {
                        GeocodePlace::dispatch($place->id);
                        $queued++;
                    }
                }

                Notification::make()
                    ->title("Đã xếp hàng {$queued} địa điểm")
                    ->body('Kết quả sẽ cập nhật khi worker xử lý hàng đợi “geocoding”.')
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
