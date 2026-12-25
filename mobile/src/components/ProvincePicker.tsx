import { useMemo, useState } from 'react';
import { FlatList, Modal, Pressable, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useCatalog } from '@/lib/queries';
import { colors, fonts } from '@/lib/theme';
import type { Province } from '@/lib/types';

import { IconButton, T } from './ui';

const plain = (text: string) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase();

type Props = { visible: boolean; close: () => void; onPick: (province: Province | null) => void; allowAll?: boolean };

export function ProvincePicker({ visible, close, onPick, allowAll }: Props) {
  const { top, bottom } = useSafeAreaInsets();
  const { data } = useCatalog();
  const [term, setTerm] = useState('');
  const provinces = useMemo(
    () => [...(data?.provinces ?? [])].sort((a, b) => a.name.localeCompare(b.name, 'vi')).filter((p) => plain(p.name).includes(plain(term.trim()))),
    [data, term],
  );
  const pick = (province: Province | null) => { onPick(province); setTerm(''); close(); };

  return (
    <Modal visible={visible} animationType="slide" onRequestClose={close}>
      <View style={{ flex: 1, backgroundColor: colors.paper, paddingTop: top }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', padding: 8, gap: 4 }}>
          <TextInput
            value={term} onChangeText={setTerm} placeholder="Tìm tỉnh thành" accessibilityLabel="Tìm tỉnh thành" placeholderTextColor="#747B8A"
            style={{ flex: 1, minHeight: 48, paddingHorizontal: 14, fontFamily: fonts.body, fontSize: 16, color: colors.ink, backgroundColor: colors.white, borderRadius: 12, borderWidth: 1, borderColor: colors.line }}
          />
          <IconButton icon="close" label="Đóng" onPress={close} />
        </View>
        <FlatList
          data={provinces} keyExtractor={(p) => p.id} keyboardShouldPersistTaps="handled" contentContainerStyle={{ paddingBottom: bottom + 16 }}
          ListHeaderComponent={allowAll && !term ? <Row name="Cả nước" onPress={() => pick(null)} /> : undefined}
          renderItem={({ item }) => <Row name={item.name} onPress={() => pick(item)} />}
        />
      </View>
    </Modal>
  );
}

const Row = ({ name, onPress }: { name: string; onPress: () => void }) => (
  <Pressable accessibilityRole="button" onPress={onPress} style={{ minHeight: 50, justifyContent: 'center', paddingHorizontal: 20, borderBottomWidth: 1, borderBottomColor: colors.paperDark }}>
    <T>{name}</T>
  </Pressable>
);
