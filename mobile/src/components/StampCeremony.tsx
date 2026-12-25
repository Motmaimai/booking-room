import * as Haptics from 'expo-haptics';
import { router } from 'expo-router';
import { createContext, type PropsWithChildren, useCallback, useContext, useEffect, useState } from 'react';
import { Modal, Platform, StyleSheet, View } from 'react-native';
import Animated, { Easing, useAnimatedStyle, useReducedMotion, useSharedValue, withDelay, withSequence, withTiming } from 'react-native-reanimated';

import { shortDate } from '@/lib/format';
import { colors } from '@/lib/theme';
import type { StampResult } from '@/lib/types';

import { Stamp } from './Stamp';
import { Button, T } from './ui';

const Context = createContext<(result: StampResult) => void>(() => {});
export const useStampCeremony = () => useContext(Context);

/** Khoảnh khắc đóng dấu: con dấu giáng xuống trang hộ chiếu, máy rung nhẹ, rồi báo tiến độ. */
export function StampCeremonyProvider({ children }: PropsWithChildren) {
  const [result, setResult] = useState<StampResult | null>(null);
  const show = useCallback((next: StampResult) => setResult(next), []);
  return (
    <Context.Provider value={show}>
      {children}
      <Modal visible={!!result} animationType="fade" onRequestClose={() => setResult(null)}>
        {result && <Ceremony result={result} close={() => setResult(null)} />}
      </Modal>
    </Context.Provider>
  );
}

function Ceremony({ result, close }: { result: StampResult; close: () => void }) {
  const still = useReducedMotion();
  const scale = useSharedValue(still ? 1 : 3.2);
  const opacity = useSharedValue(still ? 1 : 0);
  const details = useSharedValue(still ? 1 : 0);
  const { place } = result;

  useEffect(() => {
    if (!still) {
      opacity.value = withDelay(250, withTiming(1, { duration: 120 }));
      scale.value = withDelay(250, withSequence(withTiming(0.94, { duration: 260, easing: Easing.in(Easing.cubic) }), withTiming(1, { duration: 140 })));
      details.value = withDelay(750, withTiming(1, { duration: 300 }));
    }
    if (Platform.OS === 'web') return;
    const timer = setTimeout(() => void Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Heavy), still ? 0 : 500);
    return () => clearTimeout(timer);
  }, [still, scale, opacity, details]);

  const stampStyle = useAnimatedStyle(() => ({ opacity: opacity.value, transform: [{ scale: scale.value }] }));
  const detailStyle = useAnimatedStyle(() => ({ opacity: details.value }));

  return (
    <View style={styles.page}>
      <Animated.View style={stampStyle}>
        <Stamp name={place.province?.name ?? 'Việt Nam'} caption={shortDate(new Date().toISOString())} size={210} tilt={-9} />
      </Animated.View>
      <Animated.View style={[styles.details, detailStyle]}>
        <T v="title" style={{ textAlign: 'center' }}>{result.new_province ? 'Con dấu tỉnh mới!' : 'Đã đóng dấu!'}</T>
        <T style={{ textAlign: 'center' }}>
          {place.title}. Hộ chiếu của bạn đang có {result.provinces_visited}/{result.provinces_total} tỉnh thành
          {result.streak.weeks > 1 ? `, chuỗi ${result.streak.weeks} tuần xê dịch` : ''}.
        </T>
        {result.completed_collections.map((collection) => (
          <View key={collection.key} style={styles.collection}>
            <T style={{ fontSize: 28, lineHeight: 36 }}>{collection.icon}</T>
            <View style={{ flex: 1 }}>
              <T v="small" style={{ color: colors.goldDark }}>Hoàn thành bộ sưu tập</T>
              <T v="heading">{collection.name}</T>
            </View>
          </View>
        ))}
        <Button label="Xem hộ chiếu" onPress={() => { close(); router.dismissTo('/passport'); }} />
        <Button label="Đóng" tone="outline" onPress={close} />
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: colors.paper, alignItems: 'center', justifyContent: 'center', padding: 28, gap: 40 },
  details: { width: '100%', maxWidth: 420, gap: 14 },
  collection: { flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderWidth: 1.5, borderColor: colors.gold, borderRadius: 6, backgroundColor: colors.paperLight },
});
