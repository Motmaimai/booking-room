import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { useLocalSearchParams } from 'expo-router';
import { ScrollView, Share, View } from 'react-native';

import { ErrorNotice, Header, IconButton, Loading, T, UserRow } from '@/components/ui';
import { api, mediaUrl } from '@/lib/api';
import { useItinerary } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { Itinerary } from '@/lib/types';

export default function ItineraryScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { data: trip, error, refetch } = useItinerary(slug);
  const { requireAuth } = useSession();
  const queries = useQueryClient();
  const react = useMutation({
    mutationFn: (kind: 'like' | 'save') => api.post<Partial<Itinerary>>(`itineraries/${slug}/${kind}`),
    onSuccess: (change) => {
      queries.setQueryData<Itinerary>(['itinerary', slug], (old) => old && { ...old, ...change });
      void queries.invalidateQueries({ queryKey: ['itineraries'] });
    },
  });
  const act = (kind: 'like' | 'save') => requireAuth() && !react.isPending && react.mutate(kind);

  return (
    <View style={{ flex: 1 }}>
      <Header title="Lịch trình" right={trip && <IconButton icon="share-social-outline" label="Chia sẻ" onPress={() => void Share.share({ message: `${trip.title}\n${trip.url}` })} />} />
      {error ? <ErrorNotice error={error} retry={refetch} /> : !trip ? <Loading /> : (
        <ScrollView contentContainerStyle={{ paddingBottom: 48 }}>
          {trip.thumbnail && <Image source={mediaUrl(trip.thumbnail)} style={{ width: '100%', aspectRatio: 1.6 }} contentFit="cover" />}
          <View style={{ padding: 16, gap: 14 }}>
            <T v="title">{trip.title}</T>
            <UserRow
              user={trip.author} detail={`${trip.total_days} ngày`}
              right={
                <>
                  <IconButton icon={trip.liked ? 'heart' : 'heart-outline'} label={trip.liked ? 'Bỏ thích' : 'Thích'} color={trip.liked ? colors.rose : colors.ink} onPress={() => act('like')} />
                  <T v="strong">{trip.likes}</T>
                  <IconButton icon={trip.saved ? 'bookmark' : 'bookmark-outline'} label={trip.saved ? 'Bỏ lưu' : 'Lưu lịch trình'} color={trip.saved ? colors.rose : colors.ink} onPress={() => act('save')} />
                </>
              }
            />
            {!!trip.description && <T>{trip.description}</T>}
            {trip.days?.map((day) => (
              <View key={day.day} style={{ gap: 12, marginTop: 10 }}>
                <T v="heading">Ngày {day.day}: {day.title}</T>
                {day.activities.map((activity, i) => (
                  <View key={i} style={{ flexDirection: 'row', gap: 12 }}>
                    <T v="strong" style={{ width: 52, color: colors.rose }}>{activity.time}</T>
                    <View style={{ flex: 1, gap: 6 }}>
                      {!!activity.type && <T v="strong">{activity.type}</T>}
                      {!!activity.content && <T>{activity.content}</T>}
                      {activity.images.map((url) => <Image key={url} source={mediaUrl(url)} style={{ width: '100%', aspectRatio: 1.5, borderRadius: 4 }} contentFit="cover" />)}
                    </View>
                  </View>
                ))}
              </View>
            ))}
          </View>
        </ScrollView>
      )}
    </View>
  );
}
