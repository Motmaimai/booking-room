<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Settings\GeneralSettings;
use Filament\Support\Icons\Heroicon;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use App\Services\Media\ImageUploadService;
use BackedEnum;
use UnitEnum;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | UnitEnum | null $navigationGroup = 'Hệ thống';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Cài đặt chung';

    protected static ?string $title = 'Cài đặt chung';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Cog6Tooth;

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = app(GeneralSettings::class);

        $this->form->fill([
            'site_name'        => $settings->site_name,
            'site_email'       => $settings->site_email,
            'site_phone'       => $settings->site_phone,
            'site_address'     => $settings->site_address,
            'site_contact'     => $settings->site_contact,
            'logo'             => $settings->logo,
            'tax'              => $settings->tax,
            'floor_fee'        => $settings->floor_fee,
            'slogan'           => $settings->slogan,
            'google_map'       => $settings->google_map,

            'site_facebook'    => $settings->site_facebook,
            'site_twitter'     => $settings->site_twitter,
            'site_instagram'   => $settings->site_instagram,
            'site_pinterest'   => $settings->site_pinterest,

            'meta_title'       => $settings->meta_title,
            'meta_description' => $settings->meta_description,
            'meta_keywords'    => $settings->meta_keywords,

            'bank_name'                 => $settings->bank_name,
            'bank_account_name'         => $settings->bank_account_name,
            'bank_account_number'       => $settings->bank_account_number,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Settings')
                    ->tabs([

                        // TAB 1: CÀI ĐẶT CHUNG
                        Tab::make('General')
                            ->schema([
                                TextInput::make('site_name')
                                    ->label('Tên hệ thống')
                                    ->required()
                                    ->placeholder('Ví dụ: Checkin Nào')
                                    ->columnSpan(1),

                                TextInput::make('slogan')
                                    ->label('Slogan hệ thống')
                                    ->placeholder('Ví dụ: Khám phá và Đặt phòng nhanh chóng')
                                    ->columnSpan(1),

                                TextInput::make('site_email')
                                    ->label('Email hệ thống')
                                    ->email()
                                    ->required()
                                    ->placeholder('contact@checkinnao.com'),

                                TextInput::make('site_phone')
                                    ->label('Hotline liên hệ')
                                    ->tel()
                                    ->placeholder('090xxxxxxx'),

                                TextInput::make('site_contact')
                                    ->label('Người/Phòng ban đại diện')
                                    ->placeholder('Hỗ trợ khách hàng Checkin Nào')
                                    ->columnSpan(2),

                                TextInput::make('site_address')
                                    ->label('Địa chỉ văn phòng')
                                    ->placeholder('Nhập địa chỉ đầy đủ trụ sở chính')
                                    ->columnSpan(2),

                                FileUpload::make('logo')
                                    ->label('Logo hệ thống')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('settings')
                                    ->disk('public')
                                    ->maxSize(config('image.profiles.logo.kib'))
                                    ->saveUploadedFileUsing(fn (FileUpload $component, $file) => app(ImageUploadService::class)
                                        ->store($file, 'logo', $component->getStatePath(), $component->getDiskName(), $component->getDirectory(), $component->getVisibility()))
                                    ->columnSpan(2)
                                    ->multiple(false),

                            ])->columns(2),

                        // TAB 2: CẤU HÌNH PHÍ & TÀI CHÍNH (Mới thêm vào cho chuyên nghiệp)
                        Tab::make('Financials')
                            ->schema([
                                TextInput::make('tax')
                                    ->label('Thuế suất (VAT)')
                                    ->numeric()
                                    ->suffix('%')
                                    ->default(0)
                                    ->required(),

                                TextInput::make('floor_fee')
                                    ->label('Phí sàn hệ thống')
                                    ->numeric()
                                    ->suffix('%')
                                    ->helperText('Tỷ lệ % chiết khấu tính trên mỗi đơn đặt phòng thành công.')
                                    ->default(0)
                                    ->required(),
                            ])->columns(2),

                        // TAB 3: MẠNG XÃ HỘI & BẢN ĐỒ
                        Tab::make('Integrations')
                            ->label('Social & Maps')
                            ->schema([
                                TextInput::make('site_facebook')
                                    ->label('Facebook URL')
                                    ->url()
                                    ->prefix('https://facebook.com/'),

                                TextInput::make('site_twitter')
                                    ->label('Twitter URL')
                                    ->url()
                                    ->prefix('https://twitter.com/'),

                                TextInput::make('site_instagram')
                                    ->label('Instagram URL')
                                    ->url()
                                    ->prefix('https://instagram.com/'),

                                TextInput::make('site_pinterest')
                                    ->label('Pinterest URL')
                                    ->url()
                                    ->prefix('https://pinterest.com/'),

                                Textarea::make('google_map')
                                    ->label('Mã nhúng Google Map (Iframe)')
                                    ->placeholder('<iframe src="https://www.google.com/maps/embed..."></iframe>')
                                    ->rows(3)
                                    ->columnSpan(2),
                            ])->columns(2),

                        // TAB 4: CẤU HÌNH SEO HỆ THỐNG
                        Tab::make('SEO Cấu hình')
                            ->label('SEO')
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Meta Title')
                                    ->placeholder('Tiêu đề hiển thị trên Google search')
                                    ->columnSpan(2),

                                Textarea::make('meta_description')
                                    ->label('Meta Description')
                                    ->placeholder('Mô tả ngắn gọn nội dung website cho công cụ tìm kiếm')
                                    ->rows(3)
                                    ->columnSpan(2),

                                TextInput::make('meta_keywords')
                                    ->label('Meta Keywords')
                                    ->placeholder('Từ khóa hệ thống, cách nhau bằng dấu phẩy (,) (Ví dụ: dat phong, homestay...)')
                                    ->columnSpan(2),
                            ]),

                        // Trong hàm schema/form của trang Settings
                        Tab::make('Account')
                            ->label('Account')
                            ->schema([
                                TextInput::make('bank_name')
                                    ->label('Tên ngân hàng')
                                    ->placeholder('VD: Vietcombank, Techcombank...')
                                    ->required(),

                                TextInput::make('bank_account_name')
                                    ->label('Tên chủ tài khoản')
                                    ->placeholder('VD: CONG TY TNHH ABC')
                                    ->required(),

                                TextInput::make('bank_account_number')
                                    ->label('Số tài khoản')
                                    ->numeric()
                                    ->required()
                                    ->columnSpanFull(),
                            ]),

                    ])
            ])
            ->statePath('data');
    }

    public function save()
    {
        $group = 'general';
        $logoValue = $this->data['logo'];

        // CHỖ NÀY QUAN TRỌNG: Nếu logo là file mới upload (Object TemporaryUploadedFile)
        if ($logoValue instanceof TemporaryUploadedFile) {
            // Gọi hàm store() của Filament để lưu file vào disk public, thư mục settings
            $logoValue = app(ImageUploadService::class)->store($logoValue, 'logo', 'data.logo');
        }
        // Nếu Filament ném về dạng mảng chứa Object file tạm
        elseif (is_array($logoValue)) {
            $firstElement = reset($logoValue);
            if ($firstElement instanceof TemporaryUploadedFile) {
                $logoValue = app(ImageUploadService::class)->store($firstElement, 'logo', 'data.logo');
            } else {
                $logoValue = $firstElement; // Giữ nguyên chuỗi đường dẫn cũ nếu không thay đổi ảnh
            }
        }
        // Gom dữ liệu từ form thành mảng để lặp cho gọn
        $settingsData = [
            'site_name'        => $this->data['site_name'],
            'site_email'       => $this->data['site_email'],
            'logo'             => $logoValue,
            'site_phone'       => $this->data['site_phone'],
            'site_address'     => $this->data['site_address'],
            'site_contact'     => $this->data['site_contact'],
            'tax'              => $this->data['tax'],
            'floor_fee'        => $this->data['floor_fee'],
            'slogan'           => $this->data['slogan'],
            'google_map'       => $this->data['google_map'],
            'site_facebook'    => $this->data['site_facebook'],
            'site_twitter'     => $this->data['site_twitter'],
            'site_instagram'   => $this->data['site_instagram'],
            'site_pinterest'   => $this->data['site_pinterest'],
            'meta_title'       => $this->data['meta_title'],
            'meta_description' => $this->data['meta_description'],
            'meta_keywords'    => $this->data['meta_keywords'],
            'bank_name'                 => $this->data['bank_name'],
            'bank_account_name'         => $this->data['bank_account_name'],
            'bank_account_number'       => $this->data['bank_account_number'],
        ];

        foreach ($settingsData as $name => $value) {
            // Kiểm tra xem bản ghi (group + name) đã tồn tại chưa
            $exists = DB::table('settings')
                ->where('group', $group)
                ->where('name', $name)
                ->exists();

            if ($exists) {
                // Nếu đã có thì cập nhật payload
                DB::table('settings')
                    ->where('group', $group)
                    ->where('name', $name)
                    ->update([
                        'payload'    => json_encode($value, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
            } else {
                // Nếu chưa có (trường mới) thì insert kèm ULID
                DB::table('settings')->insert([
                    'id'         => (string) Str::ulid(), // Tự sinh ULID hợp lệ cho cột id char(26)
                    'group'      => $group,
                    'name'       => $name,
                    'locked'     => false,
                    'payload'    => json_encode($value, JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Xóa cache settings để hệ thống cập nhật lại giá trị mới ngay lập tức
        app(\Spatie\LaravelSettings\SettingsContainer::class)->clearCache();

        Notification::make()
            ->title('Đã lưu cấu hình thành công!')
            ->success()
            ->send();
    }
}
