import { useQueryClient } from '@tanstack/react-query';
import { type Href, Redirect, router } from 'expo-router';
import { FlatList, Pressable, View } from 'react-native';

import { ErrorNotice, Header, Loading, Notice, T } from '@/components/ui';
import { api } from '@/lib/api';
import { timeAgo } from '@/lib/format';
import { useNotifications } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { AppNotification } from '@/lib/types';

/** Thông báo dùng chung với web nên lưu link web; đổi sang màn hình tương ứng trong app. */
function screenFor(url: string | null): Href | null {
  const [, kind, id] = url?.match(/\/(place|itinerary|user)\/([^/?#]+)/) ?? [];
  if (kind === 'place') return `/place/${id}`;
  if (kind === 'itinerary') return `/itinerary/${id}`;
  if (kind === 'user' && /^[0-9a-z]{26}$/i.test(id)) return `/traveler/${id}`;
  return null;
}

export default function Notifications() {
  const { user } = useSession();
  return user ? <List /> : <Redirect href="/auth" />;
}

function List() {
  const list = useNotifications();
  const queries = useQueryClient();

  const open = (item: AppNotification) => {
    if (!item.read) {
      void api.post(`me/notifications/${item.id}/read`).then(() => {
        void queries.invalidateQueries({ queryKey: ['notifications'] });
        void queries.invalidateQueries({ queryKey: ['me'] });
      }).catch(() => undefined);
    }
    const target = screenFor(item.action_url);
    if (target) router.push(target);
  };

  return (
    <View style={{ flex: 1 }}>
      <Header title="Thông báo" />
      <FlatList
        data={list.items} keyExtractor={(item) => item.id} contentContainerStyle={{ flexGrow: 1 }}
        onRefresh={list.refetch} refreshing={list.isRefetching && !list.isFetchingNextPage}
        onEndReached={() => list.hasNextPage && !list.isFetchingNextPage && void list.fetchNextPage()}
        ListEmptyComponent={
          list.error ? <ErrorNotice error={list.error} retry={list.refetch} /> : list.isPending ? <Loading />
          : <Notice icon="notifications-outline" title="Chưa có thông báo" body="Khi có người đến tận nơi bạn giới thiệu, bạn sẽ biết đầu tiên." />
        }
        renderItem={({ item }) => (
          <Pressable accessibilityRole="button" onPress={() => open(item)} style={{ padding: 16, gap: 2, borderBottomWidth: 1, borderBottomColor: colors.line, backgroundColor: item.read ? undefined : colors.white }}>
            <T v="strong">{item.read ? '' : '● '}{item.title}</T>
            <T>{item.content}</T>
            <T v="small">{timeAgo(item.created_at)}</T>
          </Pressable>
        )}
      />
    </View>
  );
}
