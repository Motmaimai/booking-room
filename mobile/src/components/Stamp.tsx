import { StyleSheet, Text, View } from 'react-native';

import { colors, fonts } from '@/lib/theme';

const TILTS = [-12, 7, -4, 11, 3, -8];

/** Góc nghiêng cố định theo tên, để cùng một con dấu luôn nằm như nhau. */
const tiltOf = (text: string) => TILTS[[...text].reduce((sum, char) => sum + char.charCodeAt(0), 0) % TILTS.length];

type Props = { name: string; caption: string; size?: number; color?: string; tilt?: number; fill?: string };

/** Con dấu bưu điện: hai vòng tròn, tên tỉnh ở giữa, ngày hoặc trạng thái bên dưới. */
export function Stamp({ name, caption, size = 84, color = colors.rose, tilt, fill }: Props) {
  return (
    <View
      accessible accessibilityLabel={`Con dấu ${name}, ${caption}`}
      style={[styles.ring, { width: size, height: size, borderRadius: size / 2, borderColor: color, borderWidth: Math.max(2, size * 0.03), backgroundColor: fill, transform: [{ rotate: `${tilt ?? tiltOf(name)}deg` }] }]}>
      <View style={[styles.ring, { width: size * 0.84, height: size * 0.84, borderRadius: size, borderColor: color, borderWidth: 1, borderStyle: 'dashed', padding: size * 0.05 }]}>
        <Text style={[styles.mark, { color, fontSize: size * 0.1 }]}>CHECK-IN</Text>
        <Text numberOfLines={2} adjustsFontSizeToFit style={[styles.name, { color, fontSize: size * 0.165, lineHeight: size * 0.2 }]}>{name}</Text>
        <Text style={[styles.mark, { color, fontSize: size * 0.105 }]}>{caption}</Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  ring: { alignItems: 'center', justifyContent: 'center' },
  name: { fontFamily: fonts.display, textAlign: 'center' },
  mark: { fontFamily: fonts.bold },
});
