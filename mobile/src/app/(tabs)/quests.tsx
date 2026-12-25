import { useState } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { ProvincePicker } from '@/components/ProvincePicker';
import { Avatar, Button, Chip, ChipRow, ErrorNotice, Loading, T, UserRow } from '@/components/ui';
import { useCatalog, useLeaderboard, useTraveler } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors, fonts } from '@/lib/theme';
import type { Collection, Province, Streak } from '@/lib/types';

export default function Quests() {
  const { top } = useSafeAreaInsets();
  const { user, requireAuth } = useSession();
  const traveler = useTraveler(user?.id);
  const passport = traveler.data?.passport;

  return (
    <ScrollView contentContainerStyle={{ paddingTop: top + 12, paddingBottom: 40, gap: 28 }}>
      <View style={styles.section}>
        <T v="title">Thử thách</T>
        {passport ? <StreakCard streak={passport.streak} />
          : user ? (traveler.error ? <ErrorNotice error={traveler.error} retry={traveler.refetch} /> : <Loading />)
          : (
            <View style={styles.card}>
              <T>Đăng nhập để theo dõi chuỗi tuần xê dịch và các bộ sưu tập của bạn.</T>
              <Button label="Đăng nhập" onPress={requireAuth} style={{ marginTop: 10 }} />
            </View>
          )}
      </View>
      {passport && (
        <View style={styles.section}>
          <T v="heading">Bộ sưu tập</T>
          {[...passport.collections].sort((a, b) => b.done / b.total - a.done / a.total).map((c) => (
            <CollectionRow key={c.key} collection={c} visited={new Set(passport.stamps.map((s) => s.slug))} />
          ))}
        </View>
      )}
      <Leaderboard />
    </ScrollView>
  );
}

function StreakCard({ streak }: { streak: Streak }) {
  return (
    <View style={[styles.card, { flexDirection: 'row', alignItems: 'center', gap: 16, backgroundColor: colors.ink }]}>
      <T style={{ fontFamily: fonts.display, fontSize: 46, lineHeight: 58, color: colors.gold }}>{streak.weeks}</T>
      <View style={{ flex: 1 }}>
        <T v="strong" style={{ color: colors.white }}>tuần xê dịch liên tiếp</T>
        <T v="small" style={{ color: 'rgba(255,255,255,0.75)' }}>
          {streak.active_this_week ? 'Tuần này xong rồi. Nghỉ chân thôi!' : 'Một địa điểm trước Chủ nhật là đủ cho tuần này. Quán cà phê gần nhà cũng tính.'}
        </T>
      </View>
    </View>
  );
}

function CollectionRow({ collection, visited }: { collection: Collection; visited: Set<string> }) {
  const { data: catalog } = useCatalog();
  const nameOf = (slug: string) => catalog?.provinces.find((p) => p.slug === slug)?.name ?? slug;
  const complete = collection.done === collection.total;
  const missing = collection.provinces.filter((slug) => !visited.has(slug)).map(nameOf);
  return (
    <View style={[styles.card, complete && { borderColor: colors.gold, borderWidth: 2 }]}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <T style={{ fontSize: 28, lineHeight: 36 }}>{collection.icon}</T>
        <View style={{ flex: 1 }}>
          <T v="strong">{collection.name}</T>
          <T v="small">{collection.tagline}</T>
        </View>
        <T v="heading" style={{ color: complete ? colors.goldDark : colors.ink }}>{collection.done}/{collection.total}</T>
      </View>
      <View style={styles.dots}>
        {collection.provinces.map((slug) => (
          <View key={slug} style={[styles.dot, visited.has(slug) && { backgroundColor: colors.gold, borderColor: colors.gold }]} />
        ))}
      </View>
      <T v="small">{complete ? 'Đã hoàn thành' : `Còn ${missing.join(', ')}`}</T>
    </View>
  );
}

function Leaderboard() {
  const [period, setPeriod] = useState<'month' | 'all'>('month');
  const [province, setProvince] = useState<Province | null>(null);
  const [picking, setPicking] = useState(false);
  const board = useLeaderboard(period, province?.id ?? null);

  return (
    <View style={{ gap: 12 }}>
      <View style={styles.section}>
        <T v="heading">Bảng xếp hạng xê dịch</T>
        <T v="small">3 điểm khi giới thiệu một nơi mới, 1 điểm khi đóng dấu tại chỗ. Lượt thích không được tính.</T>
      </View>
      <ChipRow>
        <Chip label="Tháng này" active={period === 'month'} onPress={() => setPeriod('month')} />
        <Chip label="Từ trước đến nay" active={period === 'all'} onPress={() => setPeriod('all')} />
        <Chip label={province ? `📍 ${province.name}  ✕` : '📍 Cả nước'} active={!!province} onPress={() => (province ? setProvince(null) : setPicking(true))} />
      </ChipRow>
      <View style={styles.section}>
        {board.data?.local_guide && province && (
          <View style={[styles.card, { flexDirection: 'row', alignItems: 'center', gap: 12, borderColor: colors.gold }]}>
            <Avatar user={board.data.local_guide} size={52} />
            <View style={{ flex: 1 }}>
              <T v="hand" style={{ color: colors.goldDark }}>Thổ địa {province.name}</T>
              <T v="strong">{board.data.local_guide.name}</T>
            </View>
          </View>
        )}
        {board.error ? <ErrorNotice error={board.error} retry={board.refetch} />
          : board.isPending ? <Loading />
          : board.data.items.length === 0 ? <T style={{ color: colors.muted }}>Chưa ai ghi điểm. Một địa điểm là đủ để dẫn đầu.</T>
          : board.data.items.map((row, index) => (
            <View key={row.user.id} style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
              <T v="heading" style={{ width: 30, color: index < 3 ? colors.goldDark : colors.muted }}>{index + 1}</T>
              <View style={{ flex: 1 }}>
                <UserRow user={row.user} detail={`${row.places} địa điểm, ${row.visits} con dấu`} right={<T v="strong">{row.points} điểm</T>} />
              </View>
            </View>
          ))}
      </View>
      <ProvincePicker visible={picking} close={() => setPicking(false)} onPick={setProvince} allowAll />
    </View>
  );
}

const styles = StyleSheet.create({
  section: { paddingHorizontal: 16, gap: 12 },
  card: { backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 6, padding: 14 },
  dots: { flexDirection: 'row', gap: 5, marginVertical: 10 },
  dot: { flex: 1, height: 8, borderRadius: 2, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.paperDark },
});
