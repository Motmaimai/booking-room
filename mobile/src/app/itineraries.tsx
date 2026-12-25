import { Image } from 'expo-image';
import { router } from 'expo-router';
import { FlatList, Pressable, View } from 'react-native';

import { ErrorNotice, Header, Loading, Notice, T } from '@/components/ui';
import { mediaUrl } from '@/lib/api';
import { useItineraries } from '@/lib/queries';
import { colors } from '@/lib/theme';

export default function Itineraries() {
  const list = useItineraries();
  return (
    <View style={{ flex: 1 }}>
      <Header title="Lịch trình của mọi người" />
      <FlatList
        data={list.items} keyExtractor={(item) => item.id} contentContainerStyle={{ flexGrow: 1, padding: 14, gap: 14 }}
        onRefresh={list.refetch} refreshing={list.isRefetching && !list.isFetchingNextPage}
        onEndReached={() => list.hasNextPage && !list.isFetchingNextPage && void list.fetchNextPage()}
        ListEmptyComponent={list.error ? <ErrorNotice error={list.error} retry={list.refetch} /> : list.isPending ? <Loading /> : <Notice icon="map-outline" title="Chưa có lịch trình nào" />}
        renderItem={({ item }) => (
          <Pressable accessibilityRole="link" onPress={() => router.push(`/itinerary/${item.slug}`)} style={{ backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 6, overflow: 'hidden' }}>
            {item.thumbnail && <Image source={mediaUrl(item.thumbnail)} style={{ width: '100%', aspectRatio: 1.9 }} contentFit="cover" />}
            <View style={{ padding: 14, gap: 2 }}>
              <T v="heading" numberOfLines={2}>{item.title}</T>
              <T v="small">{item.total_days} ngày, {item.author.name}, {item.likes} lượt thích</T>
            </View>
          </Pressable>
        )}
      />
    </View>
  );
}
