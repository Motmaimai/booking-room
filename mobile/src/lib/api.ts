import Constants from 'expo-constants';
import { Platform } from 'react-native';

const PRODUCTION_URL = 'https://checkinnao.com';

function resolveBaseUrl(): string {
  const configured = process.env.EXPO_PUBLIC_API_URL;
  if (configured) return configured.replace(/\/$/, '');
  if (!__DEV__) return PRODUCTION_URL;
  // Điện thoại không hiểu "localhost" của máy tính: lấy IP mà Metro đang phục vụ
  const host = Constants.expoConfig?.hostUri?.split(':')[0] ?? 'localhost';
  return `http://${host}:8000`;
}

export const API_URL = resolveBaseUrl();

let token: string | null = null;
let onUnauthorized: () => void = () => {};

export const setToken = (value: string | null) => {
  token = value;
};
export const setUnauthorizedHandler = (handler: () => void) => {
  onUnauthorized = handler;
};

export class ApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly fields: Record<string, string[]> = {},
  ) {
    super(message);
  }
}

type Query = Record<string, string | number | null | undefined>;

function withQuery(path: string, query?: Query): string {
  const params = Object.entries(query ?? {})
    .filter(([, value]) => value !== null && value !== undefined && value !== '')
    .map(([key, value]) => `${key}=${encodeURIComponent(String(value))}`);
  return `${API_URL}/api/v1/${path}${params.length ? `?${params.join('&')}` : ''}`;
}

async function request<T>(method: string, path: string, options: { query?: Query; body?: object | FormData } = {}): Promise<T> {
  const isForm = options.body instanceof FormData;
  const headers: Record<string, string> = { Accept: 'application/json' };
  if (token) headers.Authorization = `Bearer ${token}`;
  if (options.body && !isForm) headers['Content-Type'] = 'application/json';

  let response: Response;
  try {
    response = await fetch(withQuery(path, options.query), {
      method,
      headers,
      body: isForm ? (options.body as FormData) : options.body ? JSON.stringify(options.body) : undefined,
    });
  } catch {
    throw new ApiError('Không kết nối được máy chủ. Kiểm tra mạng rồi thử lại nhé.', 0);
  }

  if (response.status === 204) return undefined as T;
  const data = await response.json().catch(() => null);
  if (response.ok) return data as T;

  if (response.status === 401 && token) onUnauthorized();
  const fields: Record<string, string[]> = data?.errors ?? {};
  const message =
    Object.values(fields)[0]?.[0] ??
    (response.status === 429 ? 'Bạn thao tác hơi nhanh, đợi một chút nhé.' : response.status >= 500 ? 'Máy chủ đang gặp sự cố. Thử lại sau nhé.' : data?.message);
  throw new ApiError(message ?? 'Có lỗi xảy ra.', response.status, fields);
}

export const api = {
  get: <T>(path: string, query?: Query) => request<T>('GET', path, { query }),
  post: <T>(path: string, body?: object | FormData) => request<T>('POST', path, { body }),
  delete: <T>(path: string, body?: object) => request<T>('DELETE', path, { body }),
};

/**
 * Khi phát triển, Laravel sinh link ảnh theo APP_URL (vd. booking-room.test) mà điện thoại không mở được,
 * nên đổi về đúng máy chủ API. Bản phát hành dùng nguyên link gốc.
 */
export function mediaUrl(url: string): string {
  return __DEV__ ? url.replace(/^https?:\/\/[^/]+(?=\/storage\/)/, API_URL) : url;
}

export async function appendImage(form: FormData, field: string, uri: string): Promise<void> {
  if (Platform.OS === 'web') {
    form.append(field, await (await fetch(uri)).blob(), 'photo.jpg');
    return;
  }
  const { File } = await import('expo-file-system');
  form.append(field, new File(uri) as unknown as Blob);
}
