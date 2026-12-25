import { Image } from 'expo-image';
import { router } from 'expo-router';
import { useCallback, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, Pressable, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { MapCanvas } from '@/components/MapCanvas';
import { type MapCommand, mapHtml, type MapMessage } from '@/components/mapHtml';
import { Chip, ChipRow, ErrorNotice, IconButton, Loading, T } from '@/components/ui';
import { mediaUrl } from '@/lib/api';
import { currentPosition } from '@/lib/location';
import { useCatalog, usePlace } from '@/lib/queries';
import { colors } from '@/lib/theme';

export default function MapScreen() {
  const { top } = useSafeAreaInsets();
  const catalog = useCatalog();
  const canvas = useRef<{ send: (command: MapCommand) => void }>(null);
  const [category, setCategory] = useState<string | null>(null);
  const [selected, setSelected] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const html = useMemo(() => (catalog.data ? mapHtml(catalog.data.map) : null), [catalog.data]);

  const onMessage = useCallback((event: MapMessage) => {
    if (event.type === 'select') setSelected(event.slug);
    if (event.type === 'ready') setMessage(null);
    if (event.type === 'error') setMessage('Chưa tải được bản đồ. Kiểm tra mạng nhé.');
    if (event.type === 'dataError') setMessage('Chưa tải được địa điểm trong khu vực này.');
  }, []);

  if (catalog.error) return <ErrorNotice error={catalog.error} retry={catalog.refetch} />;
  if (!catalog.data || !html) return <Loading />;

  const filter = (id: string | null) => {
    setCategory(id);
    canvas.current?.send({ type: 'filters', filters: { category_id: id } });
  };
  const locate = () =>
    currentPosition().then(({ lat, lng }) => { setMessage(null); canvas.current?.send({ type: 'me', lat, lng }); }, (error: Error) => setMessage(error.message));

  return (
    <View style={{ flex: 1 }}>
      <MapCanvas ref={canvas} html={html} onMessage={onMessage} />
      <View style={[styles.filters, { top: top + 10 }]}>
        <ChipRow>
          <Chip label="Tất cả" active={!category} onPress={() => filter(null)} />
          {catalog.data.categories.map((c) => <Chip key={c.id} label={`${c.icon} ${c.name}`} active={category === c.id} onPress={() => filter(c.id)} />)}
        </ChipRow>
        {!!message && <View style={styles.message}><T v="small" style={{ color: colors.ink }}>{message}</T></View>}
      </View>
      <View style={[styles.locate, { bottom: selected ? 150 : 44 }]}><IconButton icon="locate" label="Vị trí của tôi" onPress={locate} /></View>
      {selected && <Preview slug={selected} />}
    </View>
  );
}

function Preview({ slug }: { slug: string }) {
  const { data: place, error } = usePlace(slug);
  return (
    <Pressable accessibilityRole="link" disabled={!place} onPress={() => router.push(`/place/${slug}`)} style={styles.preview}>
      {place ? (
        <>
          {place.images[0] && <Image source={mediaUrl(place.images[0].thumb)} style={styles.thumb} contentFit="cover" />}
          <View style={{ flex: 1 }}>
            <T v="heading" numberOfLines={1}>{place.title}</T>
            <T v="small" numberOfLines={1}>{place.address}</T>
            <T v="strong" style={{ color: colors.goldDark, fontSize: 13 }}>{place.visits ? `${place.visits} người đã đến` : 'Chờ người đầu tiên đến'}</T>
          </View>
        </>
      ) : error ? <T>{error.message}</T> : <ActivityIndicator color={colors.rose} style={{ flex: 1 }} />}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  filters: { position: 'absolute', left: 0, right: 0, gap: 8 },
  message: { alignSelf: 'center', backgroundColor: colors.paperLight, paddingHorizontal: 14, paddingVertical: 8, borderRadius: 8, borderWidth: 1, borderColor: colors.line },
  locate: { position: 'absolute', right: 14, backgroundColor: colors.paperLight, borderRadius: 24, borderWidth: 1, borderColor: colors.line },
  preview: { position: 'absolute', left: 14, right: 14, bottom: 36, minHeight: 100, flexDirection: 'row', alignItems: 'center', gap: 12, padding: 8, backgroundColor: colors.white, borderRadius: 6, borderWidth: 1, borderColor: colors.line },
  thumb: { width: 84, height: 84, borderRadius: 3 },
});
