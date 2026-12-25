import { Pressable, StyleSheet, Text, View } from 'react-native';

import { useCatalog } from '@/lib/queries';
import { colors, fonts } from '@/lib/theme';
import type { ProvinceStamp } from '@/lib/types';
import { ARCHIPELAGOS, COLUMNS, ROWS, TILES } from '@/lib/vietnam';

const GAP = 3;

type Props = { width: number; stamps: ProvinceStamp[]; onPress?: (slug: string) => void; selected?: string | null };

/** Bản đồ Việt Nam ghép từ 63 con tem; đi tỉnh nào thì tem tỉnh đó lên màu. */
export function TileMap({ width, stamps, onPress, selected }: Props) {
  const { data: catalog } = useCatalog();
  const cell = width / COLUMNS;
  const height = cell * 0.74;
  const visited = new Map(stamps.map((stamp) => [stamp.slug, stamp]));
  const box = (row: number, column: number) => ({ left: column * cell, top: row * height, width: cell - GAP, height: height - GAP });

  return (
    <View style={{ width, height: ROWS * height }}>
      {Object.entries(TILES).map(([slug, [row, column, code]]) => {
        const stamp = visited.get(slug);
        return (
          <Pressable
            key={slug} disabled={!onPress} onPress={() => onPress?.(slug)} hitSlop={GAP}
            accessibilityRole="button" accessibilityLabel={`${catalog?.provinces.find((p) => p.slug === slug)?.name ?? code}, ${stamp ? 'đã đến' : 'chưa đến'}`}
            style={[
              styles.tile, box(row, column),
              stamp && { backgroundColor: stamp.verified ? colors.gold : colors.rose, borderColor: 'transparent' },
              selected === slug && { borderColor: colors.white, borderWidth: 2 },
            ]}>
            <Text allowFontScaling={false} style={[styles.code, { fontSize: cell * 0.27 }, stamp && { color: stamp.verified ? colors.ink : colors.white }]}>{code}</Text>
          </Pressable>
        );
      })}
      {ARCHIPELAGOS.map(({ name, row, column }) => (
        <View key={name} style={[box(row, column), { position: 'absolute', width: cell * 2 - GAP, height: height * 1.6, alignItems: 'center' }]}>
          <Text style={{ color: colors.gold, fontSize: cell * 0.3, letterSpacing: 3 }}>•∴•</Text>
          <Text allowFontScaling={false} style={[styles.code, { fontSize: cell * 0.27, color: colors.gold }]}>{name}</Text>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  tile: { position: 'absolute', borderRadius: 3, borderWidth: 1, borderColor: 'rgba(255,255,255,0.28)', alignItems: 'center', justifyContent: 'center' },
  code: { fontFamily: fonts.bold, color: 'rgba(255,255,255,0.72)' },
});
