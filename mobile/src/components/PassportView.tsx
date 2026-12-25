import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, StyleSheet, useWindowDimensions, View } from 'react-native';

import { shortDate } from '@/lib/format';
import { useCatalog } from '@/lib/queries';
import { colors, fonts } from '@/lib/theme';
import type { Traveler } from '@/lib/types';

import { Stamp } from './Stamp';
import { TileMap } from './TileMap';
import { Avatar, T } from './ui';

const STAMP_COLORS = [colors.rose, colors.teal, colors.goldDark, colors.ink];

/** Trang hộ chiếu: danh tính, bản đồ tem 63 tỉnh, sức ảnh hưởng và các con dấu. Dùng cho mình và người khác. */
export function PassportView({ traveler }: { traveler: Traveler }) {
  const { passport, user } = traveler;
  const { data: catalog } = useCatalog();
  const width = Math.min(useWindowDimensions().width, 480) - 56;
  const [selected, setSelected] = useState<string | null>(null);
  const stamp = passport.stamps.find((s) => s.slug === selected);
  const province = catalog?.provinces.find((p) => p.slug === selected);

  return (
    <View style={{ gap: 24 }}>
      <View style={styles.page}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
          <Avatar user={user} size={64} />
          <View style={{ flex: 1 }}>
            <T v="heading" style={{ color: colors.white }} numberOfLines={2}>{user.name}</T>
            <T v="small" style={{ color: colors.gold }}>{passport.rank}</T>
            <T v="small" style={styles.soft}>Cấp {passport.level.level}, {passport.level.title}</T>
          </View>
        </View>
        {!!user.bio && <T style={{ color: colors.white }}>{user.bio}</T>}

        <View style={{ marginTop: 8 }}>
          <TileMap width={width} stamps={passport.stamps} selected={selected} onPress={(slug) => setSelected(slug === selected ? null : slug)} />
          {/* Con số nằm trong khoảng trống bên trái eo đất miền Trung */}
          <View style={[styles.count, { top: width * 0.62 }]} pointerEvents="none">
            <T style={{ fontFamily: fonts.display, fontSize: 60, lineHeight: 74, color: colors.white }}>{passport.provinces_visited}</T>
            <T v="small" style={styles.soft}>trên {passport.provinces_total}{'\n'}tỉnh thành</T>
          </View>
        </View>

        {province ? (
          <Pressable accessibilityRole="button" onPress={() => router.navigate({ pathname: '/', params: { province: province.slug } })} style={styles.selected}>
            <View style={{ flex: 1 }}>
              <T v="strong" style={{ color: colors.white }}>{province.name}</T>
              <T v="small" style={styles.soft}>{stamp ? `Đến lần đầu ${shortDate(stamp.first_at)}, ${stamp.count} dấu chân` : 'Chưa có con dấu nào'}</T>
            </View>
            <T v="strong" style={{ color: colors.gold }}>Xem địa điểm</T>
          </Pressable>
        ) : (
          <T v="small" style={styles.soft}>Tem đỏ: đã đăng địa điểm. Tem vàng: đã đóng dấu bằng GPS.</T>
        )}
      </View>

      <View style={styles.inspired}>
        <T style={{ fontFamily: fonts.display, fontSize: 40, lineHeight: 50, color: colors.rose }}>{passport.inspired_count}</T>
        <T style={{ flex: 1 }}>
          {passport.inspired_count
            ? `lần có người lên đường và đến tận nơi ${traveler.is_me ? 'bạn' : user.name} giới thiệu`
            : `Khi có người đến tận nơi ${traveler.is_me ? 'bạn' : user.name} giới thiệu, con số này sẽ tăng`}
        </T>
      </View>

      {passport.stamps.length > 0 && (
        <View style={{ paddingHorizontal: 16, gap: 14 }}>
          <T v="heading">Con dấu</T>
          <View style={styles.stamps}>
            {passport.stamps.map((s, i) => <Stamp key={s.slug} name={s.name} caption={shortDate(s.first_at)} size={96} color={STAMP_COLORS[i % STAMP_COLORS.length]} />)}
          </View>
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  page: { marginHorizontal: 12, padding: 16, borderRadius: 10, backgroundColor: colors.ink, gap: 12 },
  soft: { color: 'rgba(255,255,255,0.72)' },
  count: { position: 'absolute', left: 0 },
  selected: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 52, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.18)', paddingTop: 10 },
  inspired: { marginHorizontal: 16, flexDirection: 'row', alignItems: 'center', gap: 16 },
  stamps: { flexDirection: 'row', flexWrap: 'wrap', gap: 14, justifyContent: 'center' },
});
