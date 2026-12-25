import Ionicons from '@expo/vector-icons/Ionicons';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, StyleSheet, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { PlaceList } from '@/components/PlaceList';
import { ProvincePicker } from '@/components/ProvincePicker';
import { Button, Chip, ChipRow, IconButton, Notice, T } from '@/components/ui';
import { currentPosition, type Position } from '@/lib/location';
import { type FeedFilters, useCatalog, useFeed, useMe } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors, fonts } from '@/lib/theme';
import type { Province } from '@/lib/types';

type Scope = FeedFilters['scope'];
const NEARBY_KM = 50;

export default function Feed() {
  const { top } = useSafeAreaInsets();
  const { user, requireAuth } = useSession();
  const { data: me } = useMe();
  const { data: catalog } = useCatalog();
  const params = useLocalSearchParams<{ province?: string }>();

  const [picked, setScope] = useState<Scope>('latest');
  const scope = !user && picked === 'following' ? 'latest' : picked;
  const [position, setPosition] = useState<Position | null>(null);
  const [locationError, setLocationError] = useState<string | null>(null);
  const [category, setCategory] = useState<string | null>(null);
  const [picking, setPicking] = useState(false);
  const [term, setTerm] = useState('');
  const [search, setSearch] = useState('');
  const [searching, setSearching] = useState(false);

  // Tỉnh nằm trên URL (/?province=hagiang) để con tem ở hộ chiếu mở thẳng được bảng tin của tỉnh đó
  const province = catalog?.provinces.find((p) => p.slug === params.province) ?? null;
  const setProvince = (next: Province | null) => router.setParams({ province: next?.slug });
  const [lastProvince, setLastProvince] = useState(params.province);
  if (params.province !== lastProvince) {
    setLastProvince(params.province);
    if (params.province) setScope('latest');
  }

  useEffect(() => {
    const timer = setTimeout(() => setSearch(term.trim()), 400);
    return () => clearTimeout(timer);
  }, [term]);

  const locate = () => {
    setLocationError(null);
    currentPosition().then(setPosition, (error: Error) => setLocationError(error.message));
  };

  const choose = (next: Scope) => {
    if (next === 'following' && !requireAuth()) return;
    setScope(next);
    if (next === 'nearby') {
      setProvince(null);
      locate();
    }
  };

  const toggleSearch = () => {
    if (searching) { setTerm(''); setCategory(null); }
    setSearching(!searching);
  };

  const feed = useFeed(
    { scope, province_id: province?.id, category_id: category, q: search, ...(scope === 'nearby' && position ? { lat: position.lat, lng: position.lng } : {}) },
    scope !== 'nearby' || !!position,
  );

  const empty =
    scope === 'nearby' && locationError ? <Notice icon="location-outline" title="Cần vị trí của bạn" body={locationError} action={{ label: 'Thử lại', onPress: locate }} />
    : scope === 'nearby' ? <Notice icon="compass-outline" title={`Chưa có địa điểm nào trong ${NEARBY_KM} km`} body="Bạn có thể là người đầu tiên đặt vùng này lên bản đồ." action={{ label: 'Đăng địa điểm', onPress: () => requireAuth() && router.push('/post') }} />
    : scope === 'following' ? <Notice icon="people-outline" title="Chưa có bưu thiếp nào" body="Theo dõi vài người trong bảng xếp hạng để xem họ đang đi đâu." action={{ label: 'Xem bảng xếp hạng', onPress: () => router.push('/quests') }} />
    : <Notice icon="search-outline" title="Không tìm thấy địa điểm" body="Thử bỏ bớt bộ lọc hoặc tìm bằng tên khác." />;

  return (
    <View style={{ flex: 1, paddingTop: top }}>
      <View style={styles.top}>
        <T v="title" style={{ flex: 1, fontFamily: fonts.displayItalic, color: colors.rose }}>Checkin Nào</T>
        <IconButton icon={searching ? 'close' : 'search'} label={searching ? 'Đóng tìm kiếm' : 'Tìm kiếm'} onPress={toggleSearch} />
        <IconButton icon="trail-sign-outline" label="Lịch trình của mọi người" onPress={() => router.push('/itineraries')} />
        <IconButton icon="notifications-outline" label="Thông báo" badge={me?.unread} onPress={() => requireAuth() && router.push('/notifications')} />
      </View>
      <PlaceList
        query={feed}
        empty={empty}
        header={
          <View style={{ gap: 12, paddingBottom: 16 }}>
            <Pressable accessibilityRole="button" onPress={() => requireAuth() && router.push('/go')} style={({ pressed }) => [styles.go, pressed && { opacity: 0.9 }]}>
              <View style={{ flex: 1 }}>
                <T v="heading" style={{ color: colors.white }}>Đi đâu giờ?</T>
                <T v="small" style={{ color: 'rgba(255,255,255,0.8)' }}>Rút 3 vé đến những nơi quanh đây bạn chưa từng ghé</T>
              </View>
              <View style={styles.compass}><Ionicons name="compass" size={30} color={colors.ink} /></View>
            </Pressable>

            {searching && (
              <>
                <TextInput autoFocus value={term} onChangeText={setTerm} placeholder="Tên địa điểm, địa chỉ" accessibilityLabel="Tìm địa điểm" placeholderTextColor="#747B8A" returnKeyType="search" style={styles.search} />
                <ChipRow>
                  {catalog?.categories.map((c) => (
                    <Chip key={c.id} label={`${c.icon} ${c.name}`} active={category === c.id} onPress={() => setCategory(category === c.id ? null : c.id)} />
                  ))}
                </ChipRow>
              </>
            )}

            <ChipRow>
              <Chip label="Mới nhất" active={scope === 'latest'} onPress={() => choose('latest')} />
              <Chip label="Gần tôi" active={scope === 'nearby'} onPress={() => choose('nearby')} />
              <Chip label="Đang theo dõi" active={scope === 'following'} onPress={() => choose('following')} />
              <Chip label={province ? `📍 ${province.name}  ✕` : '📍 Tỉnh thành'} active={!!province} onPress={() => (province ? setProvince(null) : setPicking(true))} />
            </ChipRow>

            {!user && (
              <View style={styles.welcome}>
                <T v="heading">Đi thật, đóng dấu thật.</T>
                <T>Mỗi nơi bạn đặt chân đến thành một con dấu trong hộ chiếu 63 tỉnh thành của riêng bạn.</T>
                <Button label="Nhận hộ chiếu của tôi" tone="ink" onPress={() => router.push('/auth')} />
              </View>
            )}
          </View>
        }
      />
      <ProvincePicker visible={picking} close={() => setPicking(false)} onPick={setProvince} />
    </View>
  );
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', paddingLeft: 16, paddingRight: 6, paddingVertical: 4 },
  go: { marginHorizontal: 14, padding: 16, borderRadius: 6, backgroundColor: colors.teal, flexDirection: 'row', alignItems: 'center', gap: 12 },
  compass: { width: 52, height: 52, borderRadius: 26, backgroundColor: colors.gold, alignItems: 'center', justifyContent: 'center' },
  search: { marginHorizontal: 14, minHeight: 48, paddingHorizontal: 14, fontFamily: fonts.body, fontSize: 15, color: colors.ink, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 12 },
  welcome: { marginHorizontal: 14, padding: 16, gap: 8, borderRadius: 6, borderWidth: 1.5, borderStyle: 'dashed', borderColor: colors.gold, backgroundColor: colors.paperLight },
});
