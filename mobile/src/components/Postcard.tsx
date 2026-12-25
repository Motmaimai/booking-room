import Ionicons from '@expo/vector-icons/Ionicons';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { memo } from 'react';
import { Pressable, StyleSheet, View } from 'react-native';

import { mediaUrl } from '@/lib/api';
import { distance, shortDate, timeAgo } from '@/lib/format';
import { usePlaceReaction } from '@/lib/queries';
import { colors, radius } from '@/lib/theme';
import type { Place } from '@/lib/types';

import { Stamp } from './Stamp';
import { Avatar, type IconName, T } from './ui';

function Action({ icon, text, label, active, onPress }: { icon: IconName; text?: string; label: string; active?: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} accessibilityState={{ selected: active }} onPress={onPress} style={styles.action}>
      <Ionicons name={icon} size={22} color={active ? colors.rose : colors.ink} />
      {!!text && <T v="small" style={{ color: active ? colors.rose : colors.ink }}>{text}</T>}
    </Pressable>
  );
}

/** Một địa điểm dưới dạng bưu thiếp. Con số nổi bật là số người đã thật sự đến, không phải lượt thích. */
export const Postcard = memo(function Postcard({ place }: { place: Place }) {
  const like = usePlaceReaction(place, 'like');
  const save = usePlaceReaction(place, 'save');
  const open = () => router.push(`/place/${place.slug}`);
  const cover = place.images[0];

  return (
    <View style={styles.card}>
      <Pressable onPress={open} accessibilityRole="link" accessibilityLabel={`Xem ${place.title}`}>
        {cover ? (
          <Image source={mediaUrl(cover.url)} style={styles.image} contentFit="cover" transition={150} />
        ) : (
          <View style={[styles.image, styles.noImage]}><Ionicons name="image-outline" size={36} color={colors.muted} /></View>
        )}
        {place.province && (
          <View style={styles.stamp}>
            <Stamp
              name={place.province.name} size={86} fill="rgba(255,253,249,0.92)"
              color={place.visited ? colors.goldDark : colors.rose} caption={place.visited ? 'ĐÃ ĐẾN' : shortDate(place.created_at)}
            />
          </View>
        )}
      </Pressable>

      <View style={styles.body}>
        <Pressable onPress={open}>
          <T v="heading" numberOfLines={2}>{place.title}</T>
          <T v="small" numberOfLines={1}>
            {[place.distance_m !== null && `Cách bạn ${distance(place.distance_m)}`, place.address].filter(Boolean).join(' · ')}
          </T>
          {!!place.description && <T numberOfLines={2} style={{ marginTop: 6 }}>{place.description}</T>}
        </Pressable>

        <Pressable accessibilityRole="link" style={styles.author} onPress={() => router.push(`/traveler/${place.author.id}`)}>
          <Avatar user={place.author} size={26} />
          <T v="small" numberOfLines={1} style={{ flexShrink: 1, color: colors.ink }}>{place.author.name}</T>
          <T v="small">{timeAgo(place.created_at)}</T>
        </Pressable>

        <View style={styles.actions}>
          <Pressable onPress={open} accessibilityRole="link" style={styles.visits}>
            <Ionicons name="footsteps" size={17} color={colors.goldDark} />
            <T v="strong" style={{ color: colors.goldDark, fontSize: 13 }}>{place.visits ? `${place.visits} người đã đến` : 'Chờ người đầu tiên đến'}</T>
          </Pressable>
          <Action icon={place.liked ? 'heart' : 'heart-outline'} text={place.likes ? String(place.likes) : undefined} label={place.liked ? 'Bỏ thích' : 'Thích'} active={place.liked} onPress={like} />
          <Action icon="chatbubble-outline" text={place.comments ? String(place.comments) : undefined} label="Bình luận" onPress={open} />
          <Action icon={place.saved ? 'bookmark' : 'bookmark-outline'} label={place.saved ? 'Bỏ lưu' : 'Lưu vào Muốn đi'} active={place.saved} onPress={save} />
        </View>
      </View>
    </View>
  );
});

const styles = StyleSheet.create({
  card: { backgroundColor: colors.white, borderRadius: radius.card, borderWidth: 1, borderColor: colors.line, padding: 8, marginHorizontal: 14, marginBottom: 18 },
  image: { width: '100%', aspectRatio: 1.15, borderRadius: 3, backgroundColor: colors.paperDark },
  noImage: { alignItems: 'center', justifyContent: 'center' },
  stamp: { position: 'absolute', right: 10, bottom: -22 },
  body: { paddingHorizontal: 8, paddingTop: 14 },
  author: { flexDirection: 'row', alignItems: 'center', gap: 8, minHeight: 44, marginTop: 2 },
  actions: { flexDirection: 'row', alignItems: 'center', borderTopWidth: 1, borderTopColor: colors.paperDark },
  action: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 5, minWidth: 44, minHeight: 46, paddingHorizontal: 6 },
  visits: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 46 },
});
