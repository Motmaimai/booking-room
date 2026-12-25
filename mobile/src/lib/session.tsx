import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import * as SecureStore from 'expo-secure-store';
import { createContext, type PropsWithChildren, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { Platform } from 'react-native';

import { api, setToken, setUnauthorizedHandler } from './api';
import type { UserSummary } from './types';

const KEY = 'checkinnao.session';

// SecureStore không có trên web; bản web chỉ dùng để xem trước khi phát triển.
const storage = {
  get: () => (Platform.OS === 'web' ? Promise.resolve(localStorage.getItem(KEY)) : SecureStore.getItemAsync(KEY)),
  set: (value: string) => (Platform.OS === 'web' ? Promise.resolve(localStorage.setItem(KEY, value)) : SecureStore.setItemAsync(KEY, value)),
  clear: () => (Platform.OS === 'web' ? Promise.resolve(localStorage.removeItem(KEY)) : SecureStore.deleteItemAsync(KEY)),
};

type Session = { token: string; user: Pick<UserSummary, 'id' | 'name'> };
type SessionContext = {
  user: Session['user'] | null;
  ready: boolean;
  signIn: (session: { token: string; user: UserSummary }) => Promise<void>;
  signOut: () => Promise<void>;
  /** Xóa phiên trên máy mà không gọi server (tài khoản đã bị xóa hoặc token hết hạn). */
  forget: () => Promise<void>;
  /** Trả về true nếu đã đăng nhập; nếu chưa thì mở màn hình đăng nhập. */
  requireAuth: () => boolean;
};

const Context = createContext<SessionContext | null>(null);

export function SessionProvider({ children }: PropsWithChildren) {
  const queries = useQueryClient();
  const [session, setSession] = useState<Session | null>(null);
  const [ready, setReady] = useState(false);

  const apply = useCallback(
    (next: Session | null) => {
      setToken(next?.token ?? null);
      setSession(next);
      // Trạng thái đã thích / đã lưu / đã đến khác nhau theo người xem
      queries.clear();
    },
    [queries],
  );

  const forget = useCallback(async () => {
    apply(null);
    await storage.clear();
  }, [apply]);

  useEffect(() => {
    setUnauthorizedHandler(() => void forget());
    storage
      .get()
      .then((raw) => raw && apply(JSON.parse(raw) as Session))
      .catch(() => storage.clear())
      .finally(() => setReady(true));
  }, [apply, forget]);

  const value = useMemo<SessionContext>(
    () => ({
      user: session?.user ?? null,
      ready,
      forget,
      signIn: async ({ token, user }) => {
        const next = { token, user: { id: user.id, name: user.name } };
        apply(next);
        await storage.set(JSON.stringify(next));
      },
      signOut: async () => {
        // Mất mạng vẫn đăng xuất được trên máy này
        await api.post('auth/logout').catch(() => undefined);
        await forget();
      },
      requireAuth: () => {
        if (session) return true;
        router.push('/auth');
        return false;
      },
    }),
    [session, ready, apply, forget],
  );

  return <Context.Provider value={value}>{children}</Context.Provider>;
}

export function useSession(): SessionContext {
  const value = useContext(Context);
  if (!value) throw new Error('useSession phải nằm trong SessionProvider');
  return value;
}
