import * as Location from 'expo-location';

export type Position = { lat: number; lng: number; accuracy: number | null; mocked: boolean };

export class LocationDenied extends Error {
  constructor() {
    super('Bạn chưa cho phép dùng vị trí. Bật quyền Vị trí cho Checkin Nào trong Cài đặt nhé.');
  }
}

export async function currentPosition(precise = false): Promise<Position> {
  const { granted } = await Location.requestForegroundPermissionsAsync();
  if (!granted) throw new LocationDenied();

  try {
    const { coords, mocked } = await Location.getCurrentPositionAsync({
      accuracy: precise ? Location.Accuracy.High : Location.Accuracy.Balanced,
    });
    return { lat: coords.latitude, lng: coords.longitude, accuracy: coords.accuracy, mocked: mocked ?? false };
  } catch {
    throw new Error('Chưa lấy được vị trí. Kiểm tra GPS rồi thử lại nhé.');
  }
}

/** Địa chỉ gợi ý từ dịch vụ bản đồ của điện thoại; rỗng nếu không có. */
export async function addressAt(position: Position): Promise<string> {
  try {
    const [found] = await Location.reverseGeocodeAsync({ latitude: position.lat, longitude: position.lng });
    if (!found) return '';
    const street = [found.streetNumber, found.street].filter(Boolean).join(' ');
    return [...new Set([street || found.name, found.district, found.subregion, found.city, found.region].filter(Boolean))].join(', ');
  } catch {
    return '';
  }
}
