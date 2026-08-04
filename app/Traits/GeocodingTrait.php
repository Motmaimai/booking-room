<?php

namespace App\Traits;

use App\Models\Province;
use Illuminate\Support\Facades\Http;

trait GeocodingTrait
{
    public function getAddressFromCoordinates($lat, $lng)
    {
        $response = Http::withHeaders([
            'User-Agent' => 'CheckinNao/1.0'
        ])->get("https://nominatim.openstreetmap.org/reverse", [
            'lat' => $lat,
            'lon' => $lng,
            'format' => 'json',
            'accept-language' => 'vi'
        ]);

        $data = $response->json();

        if (isset($data['address'])) {
            $addr = $data['address'];
            $this->address = $data['display_name'] ?? '';

            $this->lat = $data['lat'];
            $this->lng = $data['lon'];

            $rawProvinceName = $addr['state'] ?? $addr['city'] ?? $addr['province'] ?? '';
            $cleanName = $this->cleanProvinceName($rawProvinceName);

            // Lấy danh sách tỉnh kèm translations từ Model Province
            $provinces = Province::with('translations')->get();

            foreach ($provinces as $province) {
                $provinceLabel = $province->name;
                if ($this->isMatch($cleanName, $provinceLabel)) {
                    $this->city = $province->slug;
                    if (property_exists($this, 'searchCity')) {
                        $this->searchCity = $provinceLabel;
                    }
                    break;
                }
            }
        }
    }

    private function cleanProvinceName($name) {
        $remove = ['Tỉnh ', 'Thành phố ', 'Phường ', 'Quận ', 'Xã '];
        return str_replace($remove, '', $name);
    }

    private function isMatch($name1, $name2) {
        return mb_strtolower($this->removeAccents($name1)) === mb_strtolower($this->removeAccents($name2));
    }

    private function removeAccents($str) {
        $str = preg_replace('/[áàảãạâấầẩẫậăắằẳẵặ]/u', 'a', $str);
        $str = preg_replace('/[éèẻẽẹêếềểễệ]/u', 'e', $str);
        $str = preg_replace('/[íìỉĩị]/u', 'i', $str);
        $str = preg_replace('/[óòỏõọôốồổỗộơớờởỡợ]/u', 'o', $str);
        $str = preg_replace('/[úùủũụưứừửữự]/u', 'u', $str);
        $str = preg_replace('/[ýỳỷỹỵ]/u', 'y', $str);
        $str = preg_replace('/[đ]/u', 'd', $str);
        return $str;
    }

    public function searchAddress($query)
    {
        if (empty($query)) return;

        $response = Http::withHeaders([
            'User-Agent' => 'CheckinNao/1.0'
        ])->get("https://nominatim.openstreetmap.org/search", [
            'q' => $query,
            'format' => 'json',
            'limit' => 1, // Lấy kết quả khớp nhất
            'addressdetails' => 1,
            'accept-language' => 'vi'
        ]);

        $data = $response->json();

        if (!empty($data) && isset($data[0])) {
            $result = $data[0];

            // Cập nhật lại tọa độ và địa chỉ từ kết quả tìm kiếm
            $this->lat = $result['lat'];
            $this->lng = $result['lon'];
            $this->address = $result['display_name'];

            // Cập nhật lại tỉnh thành nếu cần
            $this->updateCityFromAddress($result['address']);
        }
    }

    private function updateCityFromAddress($addr)
    {
        // Lấy tên tỉnh từ mảng address trả về khi search
        $rawProvinceName = $addr['state'] ?? $addr['city'] ?? $addr['province'] ?? '';
        $cleanName = $this->cleanProvinceName($rawProvinceName);

        // Lấy danh sách tỉnh kèm translations từ Model Province
        $provinces = Province::with('translations')->get();

        foreach ($provinces as $province) {
            $provinceLabel = $province->name;
            if ($this->isMatch($cleanName, $provinceLabel)) {
                $this->city = $province->slug; // Hoặc $province->id tùy theo cách lưu trữ cột city của bảng
                if (property_exists($this, 'searchCity')) {
                    $this->searchCity = $provinceLabel;
                }
                break;
            }
        }
    }
}
