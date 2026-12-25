import * as Sharing from 'expo-sharing';
import { type ComponentRef, useRef, useState } from 'react';
import { Alert, Modal, Platform, StyleSheet, View } from 'react-native';
import { captureRef } from 'react-native-view-shot';

import { colors, fonts } from '@/lib/theme';
import type { Traveler } from '@/lib/types';

import { TileMap } from './TileMap';
import { Button, T } from './ui';

const CARD_WIDTH = 300;

/** Ảnh khoe hộ chiếu để đăng lên mạng xã hội khác: mỗi lần khoe là một lời mời về app. */
export function SharePassport({ traveler }: { traveler: Traveler }) {
  const card = useRef<ComponentRef<typeof View>>(null);
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const { passport, user } = traveler;

  // Chụp màn hình và bảng chia sẻ của hệ điều hành không có trên web
  if (Platform.OS === 'web') return null;

  const share = async () => {
    setBusy(true);
    try {
      const uri = await captureRef(card, { format: 'png', quality: 1 });
      await Sharing.shareAsync(uri, { mimeType: 'image/png', dialogTitle: 'Khoe hộ chiếu xê dịch' });
    } catch {
      Alert.alert('Chưa chia sẻ được', 'Thử lại giúp mình nhé.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <>
      <Button label="Khoe hộ chiếu" icon="share-outline" tone="gold" onPress={() => setOpen(true)} />
      <Modal visible={open} animationType="slide" onRequestClose={() => setOpen(false)}>
        <View style={styles.screen}>
          <View ref={card} collapsable={false} style={styles.card}>
            <T v="hand" style={{ color: colors.gold }}>Hộ chiếu xê dịch</T>
            <T v="heading" style={{ color: colors.white }} numberOfLines={1}>{user.name}</T>
            <View>
              <TileMap width={CARD_WIDTH - 40} stamps={passport.stamps} />
              <View style={{ position: 'absolute', left: 0, top: CARD_WIDTH * 0.52 }}>
                <T style={{ fontFamily: fonts.display, fontSize: 52, lineHeight: 64, color: colors.white }}>{passport.provinces_visited}/{passport.provinces_total}</T>
              </View>
            </View>
            <T v="small" style={{ color: 'rgba(255,255,255,0.8)' }}>Bạn đi được bao nhiêu tỉnh rồi? checkinnao.com</T>
          </View>
          <Button label="Chia sẻ ảnh" icon="share-outline" busy={busy} onPress={share} style={{ width: CARD_WIDTH }} />
          <Button label="Đóng" tone="outline" onPress={() => setOpen(false)} style={{ width: CARD_WIDTH }} />
        </View>
      </Modal>
    </>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.paper, alignItems: 'center', justifyContent: 'center', gap: 12 },
  card: { width: CARD_WIDTH, padding: 20, gap: 8, backgroundColor: colors.ink, marginBottom: 8 },
});
