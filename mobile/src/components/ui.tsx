import Ionicons from '@expo/vector-icons/Ionicons';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import type { ComponentProps, PropsWithChildren, ReactNode } from 'react';
import {
  ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, TextInput, type TextInputProps, type TextProps, View, type ViewProps,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { mediaUrl } from '@/lib/api';
import { colors, fonts, radius } from '@/lib/theme';
import type { UserSummary } from '@/lib/types';

export type IconName = ComponentProps<typeof Ionicons>['name'];

const variants = StyleSheet.create({
  title: { fontFamily: fonts.display, fontSize: 28, lineHeight: 36, color: colors.ink },
  heading: { fontFamily: fonts.display, fontSize: 20, lineHeight: 27, color: colors.ink },
  body: { fontFamily: fonts.body, fontSize: 15, lineHeight: 23, color: colors.ink },
  strong: { fontFamily: fonts.bold, fontSize: 15, lineHeight: 22, color: colors.ink },
  small: { fontFamily: fonts.medium, fontSize: 13, lineHeight: 19, color: colors.muted },
  hand: { fontFamily: fonts.hand, fontSize: 19, lineHeight: 25, color: colors.ink },
});

export function T({ v = 'body', style, ...props }: TextProps & { v?: keyof typeof variants }) {
  return <Text {...props} style={[variants[v], style]} />;
}

export function Button({
  label, onPress, tone = 'rose', icon, busy, disabled, style,
}: {
  label: string; onPress: () => void; tone?: 'rose' | 'ink' | 'gold' | 'outline'; icon?: IconName; busy?: boolean; disabled?: boolean; style?: ViewProps['style'];
}) {
  const background = { rose: colors.rose, ink: colors.ink, gold: colors.gold, outline: 'transparent' }[tone];
  const color = tone === 'gold' || tone === 'outline' ? colors.ink : colors.white;
  const off = busy || disabled;
  return (
    <Pressable
      accessibilityRole="button" accessibilityState={{ disabled: off, busy }} disabled={off} onPress={onPress}
      style={({ pressed }) => [
        styles.button, { backgroundColor: background, opacity: disabled ? 0.45 : pressed ? 0.8 : 1 },
        tone === 'outline' && { borderWidth: 1.5, borderColor: colors.ink }, style,
      ]}>
      {busy ? <ActivityIndicator color={color} /> : icon && <Ionicons name={icon} size={19} color={color} />}
      <Text style={[styles.buttonLabel, { color }]} numberOfLines={1}>{label}</Text>
    </Pressable>
  );
}

export function IconButton({ icon, label, onPress, color = colors.ink, badge }: { icon: IconName; label: string; onPress: () => void; color?: string; badge?: number }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={label} onPress={onPress} style={({ pressed }) => [styles.iconButton, pressed && { opacity: 0.6 }]}>
      <Ionicons name={icon} size={24} color={color} />
      {!!badge && <View style={styles.badge}><Text style={styles.badgeText}>{badge > 9 ? '9+' : badge}</Text></View>}
    </Pressable>
  );
}

export function Chip({ label, active, onPress }: { label: string; active: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" accessibilityState={{ selected: active }} onPress={onPress} style={[styles.chip, active && styles.chipActive]}>
      <Text style={[styles.chipLabel, active && { color: colors.white }]}>{label}</Text>
    </Pressable>
  );
}

export function ChipRow({ children }: PropsWithChildren) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ flexGrow: 0 }} contentContainerStyle={{ gap: 8, paddingHorizontal: 16 }}>
      {children}
    </ScrollView>
  );
}

export function Avatar({ user, size = 40 }: { user: Pick<UserSummary, 'name'> & { avatar?: string | null }; size?: number }) {
  const shape = { width: size, height: size, borderRadius: size / 2 };
  if (user.avatar) return <Image source={mediaUrl(user.avatar)} style={shape} contentFit="cover" accessible={false} />;
  return (
    <View style={[shape, styles.initial]}>
      <Text style={{ fontFamily: fonts.display, fontSize: size * 0.42, color: colors.white }}>{user.name.trim().split(/\s+/).pop()?.[0]?.toUpperCase()}</Text>
    </View>
  );
}

export function UserRow({ user, detail, right }: { user: UserSummary; detail?: string; right?: ReactNode }) {
  return (
    <View style={styles.userRow}>
      <Pressable accessibilityRole="link" onPress={() => router.push(`/traveler/${user.id}`)} style={[styles.userRow, { flex: 1 }]}>
        <Avatar user={user} />
        <View style={{ flex: 1 }}>
          <T v="strong" numberOfLines={1}>{user.name}{user.is_verified ? '  ✓' : ''}</T>
          {!!detail && <T v="small" numberOfLines={1}>{detail}</T>}
        </View>
      </Pressable>
      {right}
    </View>
  );
}

export function Field({ label, error, style, ...props }: TextInputProps & { label: string; error?: string }) {
  return (
    <View style={{ gap: 6 }}>
      <T v="strong">{label}</T>
      <TextInput
        accessibilityLabel={label} placeholderTextColor="#747B8A" {...props}
        style={[styles.input, props.multiline && { minHeight: 104, textAlignVertical: 'top' }, !!error && { borderColor: colors.rose }, style]}
      />
      {!!error && <T v="small" style={{ color: colors.rose }} accessibilityLiveRegion="polite">{error}</T>}
    </View>
  );
}

/** Thanh tiêu đề cho màn hình con. */
export function Header({ title, right }: { title: string; right?: ReactNode }) {
  const { top } = useSafeAreaInsets();
  return (
    <View style={[styles.header, { paddingTop: top + 6 }]}>
      <IconButton icon="chevron-back" label="Quay lại" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
      <T v="heading" numberOfLines={1} style={{ flex: 1 }}>{title}</T>
      {right}
    </View>
  );
}

export function Loading() {
  return <View style={styles.center} accessibilityLabel="Đang tải"><ActivityIndicator color={colors.rose} size="large" /></View>;
}

export function Notice({ icon, title, body, action }: { icon: IconName; title: string; body?: string; action?: { label: string; onPress: () => void } }) {
  return (
    <View style={styles.center}>
      <Ionicons name={icon} size={40} color={colors.goldDark} />
      <T v="heading" style={{ textAlign: 'center' }}>{title}</T>
      {!!body && <T style={{ textAlign: 'center', color: colors.muted }}>{body}</T>}
      {action && <Button label={action.label} onPress={action.onPress} style={{ marginTop: 8 }} />}
    </View>
  );
}

export const ErrorNotice = ({ error, retry }: { error: Error; retry: () => void }) => (
  <Notice icon="cloud-offline-outline" title="Chưa tải được" body={error.message} action={{ label: 'Thử lại', onPress: retry }} />
);

const styles = StyleSheet.create({
  button: { minHeight: 50, borderRadius: radius.button, paddingHorizontal: 20, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  buttonLabel: { fontFamily: fonts.bold, fontSize: 15 },
  iconButton: { width: 44, height: 44, alignItems: 'center', justifyContent: 'center' },
  badge: { position: 'absolute', top: 4, right: 2, minWidth: 18, height: 18, borderRadius: 9, backgroundColor: colors.rose, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 4 },
  badgeText: { fontFamily: fonts.bold, fontSize: 10, color: colors.white },
  chip: { minHeight: 40, justifyContent: 'center', paddingHorizontal: 14, borderRadius: 20, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.paperLight },
  chipActive: { backgroundColor: colors.ink, borderColor: colors.ink },
  chipLabel: { fontFamily: fonts.medium, fontSize: 14, color: colors.ink },
  initial: { backgroundColor: colors.teal, alignItems: 'center', justifyContent: 'center' },
  userRow: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 48 },
  input: { fontFamily: fonts.body, fontSize: 16, color: colors.ink, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: radius.button, paddingHorizontal: 14, paddingVertical: 12 },
  header: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 6, paddingBottom: 6, backgroundColor: colors.paper, borderBottomWidth: 1, borderBottomColor: colors.line },
  center: { flexGrow: 1, alignItems: 'center', justifyContent: 'center', padding: 32, gap: 10 },
});
