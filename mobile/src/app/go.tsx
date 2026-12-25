import Ionicons from '@expo/vector-icons/Ionicons';
import { useMutation } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { Redirect, router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, StyleSheet, View } from 'react-native';
import Animated, { cancelAnimation, Easing, FadeInDown, useAnimatedStyle, useReducedMotion, useSharedValue, withRepeat, withTiming } from 'react-native-reanimated';

import { Button, Chip, Header, T } from '@/components/ui';
import { api, mediaUrl } from '@/lib/api';
import { distance } from '@/lib/format';
import { currentPosition } from '@/lib/location';
import { useCatalog } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { Place } from '@/lib/types';

const TRIPS = [
  { km: 5, label: 'Dạo một vòng, 5 km' },
  { km: 30, label: 'Đi nửa ngày, 30 km' },
  { km: 150, label: 'Đi cuối tuần, 150 km' },
];

/** "Đi đâu giờ?": trả lời câu hỏi mà bảng tin cuộn vô tận không trả lời được. */
export default function Go() {
  const { user } = useSession();
  const { data: catalog } = useCatalog();
  const still = useReducedMotion();
  const [km, setKm] = useState(TRIPS[1].km);
  const [category, setCategory] = useState<string | null>(null);

  const draw = useMutation({
    mutationFn: async () => {
      const { lat, lng } = await currentPosition();
      const { data } = await api.get<{ data: Place[] }>('places/suggest', { lat, lng, radius_km: km, category_id: category });
      return data;
    },
  });

  const spin = useSharedValue(0);
  useEffect(() => {
    if (draw.isPending && !still) spin.value = withRepeat(withTiming(spin.value + 360, { duration: 800, easing: Easing.linear }), -1);
    else cancelAnimation(spin);
  }, [draw.isPending, still, spin]);
  const needle = useAnimatedStyle(() => ({ transform: [{ rotate: `${spin.value}deg` }] }));

  if (!user) return <Redirect href="/auth" />;

  return (
    <View style={{ flex: 1 }}>
      <Header title="Đi đâu giờ?" />
      <ScrollView contentContainerStyle={{ padding: 16, paddingBottom: 48, gap: 18 }}>
        <View style={{ gap: 8, alignItems: 'flex-start' }}>
          <T v="strong">Bạn có bao nhiêu thời gian?</T>
          {TRIPS.map((trip) => <Chip key={trip.km} label={trip.label} active={km === trip.km} onPress={() => setKm(trip.km)} />)}
        </View>
        <View style={{ gap: 8 }}>
          <T v="strong">Muốn đến chỗ nào?</T>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            <Chip label="Đâu cũng được" active={!category} onPress={() => setCategory(null)} />
            {catalog?.categories.map((c) => <Chip key={c.id} label={`${c.icon} ${c.name}`} active={category === c.id} onPress={() => setCategory(c.id)} />)}
          </View>
        </View>

        <View style={{ alignItems: 'center', gap: 14 }}>
          <Animated.View style={needle}><Ionicons name="compass" size={92} color={colors.teal} /></Animated.View>
          <Button label={draw.data ? 'Rút lại' : 'Rút 3 vé'} busy={draw.isPending} onPress={() => draw.mutate()} style={{ alignSelf: 'stretch' }} />
        </View>

        {draw.error && <T accessibilityLiveRegion="polite" style={{ color: colors.rose }}>{draw.error.message}</T>}
        {draw.data?.length === 0 && <T>Quanh đây chưa có nơi nào bạn chưa ghé. Thử đi xa hơn, hoặc tự mình giới thiệu một nơi mới.</T>}
        {draw.data?.map((place, i) => (
          <Animated.View key={place.id} entering={still ? undefined : FadeInDown.delay(i * 120)}>
            <Pressable accessibilityRole="link" onPress={() => router.push(`/place/${place.slug}`)} style={styles.ticket}>
              {place.images[0] && <Image source={mediaUrl(place.images[0].thumb)} style={styles.photo} contentFit="cover" />}
              <View style={styles.info}>
                <T v="heading" numberOfLines={2}>{place.title}</T>
                <T v="small" numberOfLines={1}>{place.address}</T>
              </View>
              <View style={styles.stub}><T v="strong" style={{ textAlign: 'center', color: colors.rose }}>{distance(place.distance_m ?? 0)}</T></View>
            </Pressable>
          </Animated.View>
        ))}
      </ScrollView>
    </View>
  );
}

const styles = StyleSheet.create({
  ticket: { flexDirection: 'row', alignItems: 'stretch', minHeight: 104, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 8, overflow: 'hidden' },
  photo: { width: 96 },
  info: { flex: 1, padding: 12, justifyContent: 'center', gap: 2 },
  stub: { width: 76, justifyContent: 'center', borderLeftWidth: 1.5, borderStyle: 'dashed', borderColor: colors.line },
});
