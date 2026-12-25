import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';

import { PassportView } from '@/components/PassportView';
import { PlaceList } from '@/components/PlaceList';
import { Button, ErrorNotice, Header, Loading, T } from '@/components/ui';
import { api } from '@/lib/api';
import { useTraveler, useTravelerPlaces } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { Traveler } from '@/lib/types';

export default function TravelerScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const traveler = useTraveler(id);
  const places = useTravelerPlaces(id);
  const { requireAuth } = useSession();
  const queries = useQueryClient();

  const follow = useMutation({
    mutationFn: () => api.post<Pick<Traveler, 'is_following' | 'followers'>>(`travelers/${id}/follow`),
    onSuccess: (result) => {
      queries.setQueryData<Traveler>(['traveler', id], (old) => old && { ...old, ...result });
      void queries.invalidateQueries({ queryKey: ['places', 'feed'] });
    },
  });

  const { data } = traveler;
  return (
    <View style={{ flex: 1 }}>
      <Header title={data?.user.name ?? 'Hộ chiếu'} />
      {traveler.error ? <ErrorNotice error={traveler.error} retry={traveler.refetch} />
        : !data ? <Loading />
        : (
          <PlaceList
            query={places}
            empty={<T style={{ paddingHorizontal: 16, color: colors.muted }}>Chưa giới thiệu địa điểm nào.</T>}
            header={
              <View style={{ paddingVertical: 14, gap: 16 }}>
                <PassportView traveler={data} />
                <View style={{ paddingHorizontal: 16, gap: 12 }}>
                  <T v="small">{data.followers} người theo dõi, đang theo dõi {data.following}</T>
                  {!data.is_me && (
                    <Button label={data.is_following ? 'Đang theo dõi' : 'Theo dõi'} tone={data.is_following ? 'outline' : 'rose'} busy={follow.isPending} onPress={() => requireAuth() && follow.mutate()} />
                  )}
                  {follow.error && <T v="small" style={{ color: colors.rose }}>{follow.error.message}</T>}
                  <T v="heading">Địa điểm đã giới thiệu</T>
                </View>
              </View>
            }
          />
        )}
    </View>
  );
}
