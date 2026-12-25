import type { ReactElement } from 'react';
import { ActivityIndicator, FlatList, RefreshControl } from 'react-native';

import { colors } from '@/lib/theme';
import type { Place } from '@/lib/types';

import { Postcard } from './Postcard';
import { ErrorNotice, Loading, T } from './ui';

type Props = {
  query: {
    items: Place[]; error: Error | null; isPending: boolean; isRefetching: boolean; hasNextPage: boolean; isFetchingNextPage: boolean;
    refetch: () => Promise<unknown>; fetchNextPage: () => unknown;
  };
  header?: ReactElement;
  empty: ReactElement;
};

export function PlaceList({ query, header, empty }: Props) {
  return (
    <FlatList
      data={query.items}
      keyExtractor={(place) => place.id}
      renderItem={({ item }) => <Postcard place={item} />}
      ListHeaderComponent={header}
      ListEmptyComponent={query.error ? <ErrorNotice error={query.error} retry={query.refetch} /> : query.isPending ? <Loading /> : empty}
      ListFooterComponent={
        query.isFetchingNextPage ? <ActivityIndicator color={colors.rose} style={{ padding: 20 }} />
        : query.items.length > 2 && !query.hasNextPage ? <T v="hand" style={{ textAlign: 'center', padding: 20 }}>Hết bưu thiếp rồi. Ra ngoài đi thôi!</T>
        : undefined
      }
      onEndReached={() => query.hasNextPage && !query.isFetchingNextPage && query.fetchNextPage()}
      onEndReachedThreshold={0.6}
      refreshControl={<RefreshControl refreshing={query.isRefetching && !query.isFetchingNextPage} onRefresh={() => void query.refetch()} tintColor={colors.rose} />}
      contentContainerStyle={{ flexGrow: 1, paddingBottom: 24 }}
    />
  );
}
