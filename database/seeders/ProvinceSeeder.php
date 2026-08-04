<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Province;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        $provinces = [
            'hanoi'         => ['vi' => 'Hà Nội', 'en' => 'Hanoi'],
            'saigon'        => ['vi' => 'Hồ Chí Minh', 'en' => 'Ho Chi Minh City'],
            'danang'        => ['vi' => 'Đà Nẵng', 'en' => 'Da Nang'],
            'dalat'         => ['vi' => 'Đà Lạt', 'en' => 'Da Lat'],
            'haiphong'      => ['vi' => 'Hải Phòng', 'en' => 'Hai Phong'],
            'cantho'        => ['vi' => 'Cần Thơ', 'en' => 'Can Tho'],
            'angiang'       => ['vi' => 'An Giang', 'en' => 'An Giang'],
            'vungtau'       => ['vi' => 'Bà Rịa - Vũng Tàu', 'en' => 'Ba Ria - Vung Tau'],
            'baclieu'       => ['vi' => 'Bạc Liêu', 'en' => 'Bac Lieu'],
            'bacgiang'      => ['vi' => 'Bắc Giang', 'en' => 'Bac Giang'],
            'backan'        => ['vi' => 'Bắc Kạn', 'en' => 'Bac Kan'],
            'bacninh'       => ['vi' => 'Bắc Ninh', 'en' => 'Bac Ninh'],
            'bentre'        => ['vi' => 'Bến Tre', 'en' => 'Ben Tre'],
            'binhduong'     => ['vi' => 'Bình Dương', 'en' => 'Binh Duong'],
            'binhdinh'      => ['vi' => 'Bình Định', 'en' => 'Binh Dinh'],
            'binhphuoc'     => ['vi' => 'Bình Phước', 'en' => 'Binh Phuoc'],
            'binhthuan'     => ['vi' => 'Bình Thuận', 'en' => 'Binh Thuan'],
            'camau'         => ['vi' => 'Cà Mau', 'en' => 'Ca Mau'],
            'caobang'       => ['vi' => 'Cao Bằng', 'en' => 'Cao Bang'],
            'daklak'        => ['vi' => 'Đắk Lắk', 'en' => 'Dak Lak'],
            'daknong'       => ['vi' => 'Đắk Nông', 'en' => 'Dak Nong'],
            'dienbien'      => ['vi' => 'Điện Biên', 'en' => 'Dien Bien'],
            'dongnai'       => ['vi' => 'Đồng Nai', 'en' => 'Dong Nai'],
            'dongthap'      => ['vi' => 'Đồng Tháp', 'en' => 'Dong Thap'],
            'gialai'        => ['vi' => 'Gia Lai', 'en' => 'Gia Lai'],
            'hagiang'       => ['vi' => 'Hà Giang', 'en' => 'Ha Giang'],
            'hanam'         => ['vi' => 'Hà Nam', 'en' => 'Ha Nam'],
            'hatinh'        => ['vi' => 'Hà Tĩnh', 'en' => 'Ha Tinh'],
            'haiduong'      => ['vi' => 'Hải Dương', 'en' => 'Hai Duong'],
            'haugiang'      => ['vi' => 'Hậu Giang', 'en' => 'Hau Giang'],
            'hoabinh'       => ['vi' => 'Hòa Bình', 'en' => 'Hoa Binh'],
            'hungyen'       => ['vi' => 'Hưng Yên', 'en' => 'Hung Yen'],
            'khanhhoa'      => ['vi' => 'Khánh Hòa', 'en' => 'Khanh Hoa'],
            'kiengiang'     => ['vi' => 'Kiên Giang', 'en' => 'Kien Giang'],
            'kontum'        => ['vi' => 'Kon Tum', 'en' => 'Kon Tum'],
            'laichau'       => ['vi' => 'Lai Châu', 'en' => 'Lai Chau'],
            'langson'       => ['vi' => 'Lạng Sơn', 'en' => 'Lang Son'],
            'laocai'        => ['vi' => 'Lào Cai', 'en' => 'Lao Cai'],
            'longan'        => ['vi' => 'Long An', 'en' => 'Long An'],
            'namdinh'       => ['vi' => 'Nam Định', 'en' => 'Nam Dinh'],
            'nghean'        => ['vi' => 'Nghệ An', 'en' => 'Nghe An'],
            'ninhbinh'      => ['vi' => 'Ninh Bình', 'en' => 'Ninh Binh'],
            'ninhthuan'     => ['vi' => 'Ninh Thuận', 'en' => 'Ninh Thuan'],
            'phutho'        => ['vi' => 'Phú Thọ', 'en' => 'Phu Tho'],
            'phuyen'        => ['vi' => 'Phú Yên', 'en' => 'Phu Yen'],
            'quangbinh'     => ['vi' => 'Quảng Bình', 'en' => 'Quang Binh'],
            'quangnam'      => ['vi' => 'Quảng Nam', 'en' => 'Quang Nam'],
            'quangngai'     => ['vi' => 'Quảng Ngãi', 'en' => 'Quang Ngai'],
            'quangninh'     => ['vi' => 'Quảng Ninh', 'en' => 'Quang Ninh'],
            'quangtri'      => ['vi' => 'Quảng Trị', 'en' => 'Quang Tri'],
            'soctrang'      => ['vi' => 'Sóc Trăng', 'en' => 'Soc Trang'],
            'sonla'         => ['vi' => 'Sơn La', 'en' => 'Son La'],
            'tayninh'       => ['vi' => 'Tây Ninh', 'en' => 'Tay Ninh'],
            'thaibinh'      => ['vi' => 'Thái Bình', 'en' => 'Thai Binh'],
            'thainguyen'    => ['vi' => 'Thái Nguyên', 'en' => 'Thai Nguyen'],
            'thanhhoa'      => ['vi' => 'Thanh Hóa', 'en' => 'Thanh Hoa'],
            'hue'           => ['vi' => 'Thừa Thiên Huế', 'en' => 'Thua Thien Hue'],
            'tiengiang'     => ['vi' => 'Tiền Giang', 'en' => 'Tien Giang'],
            'travinh'       => ['vi' => 'Trà Vinh', 'en' => 'Tra Vinh'],
            'tuyenquang'    => ['vi' => 'Tuyên Quang', 'en' => 'Tuyen Quang'],
            'vinhlong'      => ['vi' => 'Vĩnh Long', 'en' => 'Vinh Long'],
            'vinhphuc'      => ['vi' => 'Vĩnh Phúc', 'en' => 'Vinh Phuc'],
            'yenbai'        => ['vi' => 'Yên Bái', 'en' => 'Yen Bai'],
        ];

        foreach ($provinces as $slug => $names) {
            $province = Province::updateOrCreate(['slug' => $slug]);

            foreach ($names as $locale => $name) {
                $province->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['name' => $name]
                );
            }
        }
    }
}
