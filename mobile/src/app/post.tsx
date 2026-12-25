import Ionicons from '@expo/vector-icons/Ionicons';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import { Redirect, router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { ProvincePicker } from '@/components/ProvincePicker';
import { useStampCeremony } from '@/components/StampCeremony';
import { Button, Chip, Field, IconButton, T } from '@/components/ui';
import { api, ApiError, appendImage } from '@/lib/api';
import { addressAt, currentPosition, type Position } from '@/lib/location';
import { useCatalog } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors, radius } from '@/lib/theme';
import type { Province, StampResult } from '@/lib/types';

const MAX_PHOTOS = 5;
const MAX_EDGE = 1920; // cùng giới hạn cạnh ảnh check-in với config/image.php

/** Thu nhỏ và chuyển sang JPEG ngay trên máy: tải lên nhanh hơn và xử lý được ảnh HEIC của iPhone. */
async function prepare({ uri, width, height }: ImagePicker.ImagePickerAsset): Promise<string> {
  const context = ImageManipulator.manipulate(uri);
  if (Math.max(width, height) > MAX_EDGE) context.resize(width >= height ? { width: MAX_EDGE } : { height: MAX_EDGE });
  const image = await context.renderAsync();
  return (await image.saveAsync({ format: SaveFormat.JPEG, compress: 0.82 })).uri;
}

export default function Post() {
  const { user } = useSession();
  return user ? <Form /> : <Redirect href="/auth" />;
}

function Form() {
  const { top, bottom } = useSafeAreaInsets();
  const { data: catalog } = useCatalog();
  const queries = useQueryClient();
  const celebrate = useStampCeremony();

  const [photos, setPhotos] = useState<string[]>([]);
  const [here, setHere] = useState<Position | null>(null);
  const [title, setTitle] = useState('');
  const [address, setAddress] = useState('');
  const [description, setDescription] = useState('');
  const [province, setProvince] = useState<Province | null>(null);
  const [category, setCategory] = useState<string | null>(null);
  const [picking, setPicking] = useState(false);

  const addPhotos = useMutation({
    mutationFn: async (source: 'camera' | 'library') => {
      const room = MAX_PHOTOS - photos.length;
      if (source === 'camera') {
        const { granted } = await ImagePicker.requestCameraPermissionsAsync();
        if (!granted) throw new Error('Bạn chưa cho phép dùng máy ảnh. Bật quyền trong Cài đặt nhé.');
      }
      const result = source === 'camera'
        ? await ImagePicker.launchCameraAsync({ mediaTypes: ['images'], quality: 1 })
        : await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], quality: 1, allowsMultipleSelection: true, selectionLimit: room });
      return result.canceled ? [] : Promise.all(result.assets.slice(0, room).map(prepare));
    },
    onSuccess: (added) => setPhotos((current) => [...current, ...added].slice(0, MAX_PHOTOS)),
  });

  const locate = useMutation({
    mutationFn: async () => {
      const position = await currentPosition(true);
      const [found, located] = await Promise.all([
        addressAt(position),
        api.get<{ province_id: string | null }>('locate', { lat: position.lat, lng: position.lng }).catch(() => ({ province_id: null })),
      ]);
      return { position, found, provinceId: located.province_id };
    },
    onSuccess: ({ position, found, provinceId }) => {
      setHere(position);
      if (found) setAddress((current) => current || found);
      setProvince((current) => current ?? catalog?.provinces.find((p) => p.id === provinceId) ?? null);
    },
  });

  const submit = useMutation({
    mutationFn: async () => {
      const form = new FormData();
      const values = {
        title: title.trim(), address: address.trim(), description: description.trim(), province_id: province?.id, category_id: category,
        lat: here?.lat, lng: here?.lng,
      };
      for (const [key, value] of Object.entries(values)) if (value !== undefined && value !== null && value !== '') form.append(key, String(value));
      for (const uri of photos) await appendImage(form, 'images[]', uri);
      return api.post<StampResult>('places', form);
    },
    onSuccess: (result) => {
      for (const key of ['places', 'traveler', 'leaderboard']) void queries.invalidateQueries({ queryKey: [key] });
      router.dismissTo('/');
      celebrate(result);
    },
  });

  const fields = submit.error instanceof ApiError ? submit.error.fields : {};
  const missing = [!photos.length && 'ảnh', title.trim().length < 5 && 'tên (từ 5 ký tự)', !address.trim() && 'địa chỉ', !province && 'tỉnh thành', !category && 'loại địa điểm'].filter(Boolean);

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: colors.paper }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={[styles.top, { paddingTop: top + 6 }]}>
        <IconButton icon="close" label="Đóng" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
        <T v="heading">Giới thiệu một nơi</T>
      </View>
      <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ padding: 16, paddingBottom: bottom + 32, gap: 20 }}>
        <View style={{ gap: 10 }}>
          <View style={styles.photos}>
            {photos.map((uri, i) => (
              <View key={uri} style={styles.photo}>
                <Image source={uri} style={StyleSheet.absoluteFill} contentFit="cover" accessibilityLabel={`Ảnh ${i + 1}`} />
                <Pressable accessibilityRole="button" accessibilityLabel={`Bỏ ảnh ${i + 1}`} hitSlop={8} onPress={() => setPhotos(photos.filter((p) => p !== uri))} style={styles.remove}>
                  <Ionicons name="close" size={18} color={colors.white} />
                </Pressable>
              </View>
            ))}
          </View>
          {photos.length < MAX_PHOTOS && (
            <View style={{ flexDirection: 'row', gap: 10 }}>
              <Button label="Chụp ảnh" icon="camera-outline" tone="ink" style={{ flex: 1 }} busy={addPhotos.isPending} onPress={() => addPhotos.mutate('camera')} />
              <Button label="Thư viện" icon="images-outline" tone="outline" style={{ flex: 1 }} disabled={addPhotos.isPending} onPress={() => addPhotos.mutate('library')} />
            </View>
          )}
          <T v="small">Tối đa {MAX_PHOTOS} ảnh. Ảnh đầu tiên là ảnh bìa.</T>
          {addPhotos.error && <T v="small" style={{ color: colors.rose }}>{addPhotos.error.message}</T>}
        </View>

        <View style={[styles.here, here && { borderColor: colors.teal, borderStyle: 'solid' }]}>
          <T v="strong">{here ? 'Đã ghim vị trí hiện tại' : 'Bạn đang ở ngay đó?'}</T>
          <T v="small">{here ? 'Người đến sau sẽ tìm được đường và đóng dấu tại đây.' : 'Ghim GPS để người khác tìm được đường và đóng dấu. Nếu đăng lại chuyến đi cũ thì bỏ qua bước này.'}</T>
          <Button label={here ? 'Bỏ ghim' : 'Ghim vị trí hiện tại'} icon={here ? 'close' : 'location-outline'} tone="outline" busy={locate.isPending} onPress={() => (here ? setHere(null) : locate.mutate())} />
          {locate.error && <T v="small" style={{ color: colors.rose }}>{locate.error.message}</T>}
          {fields.lat && <T v="small" style={{ color: colors.rose }}>{fields.lat[0]}</T>}
        </View>

        <Field label="Tên địa điểm" placeholder="Đồi chè Cầu Đất lúc bình minh" value={title} onChangeText={setTitle} maxLength={255} error={fields.title?.[0]} />
        <Field label="Địa chỉ" placeholder="Số nhà, đường, xã phường" value={address} onChangeText={setAddress} maxLength={255} error={fields.address?.[0]} />
        <View style={{ gap: 8 }}>
          <T v="strong">Tỉnh thành</T>
          <Pressable accessibilityRole="button" accessibilityLabel={province ? `Tỉnh thành: ${province.name}` : 'Chọn tỉnh thành'} onPress={() => setPicking(true)} style={styles.select}>
            <T style={{ flex: 1, color: province ? colors.ink : '#747B8A' }}>{province?.name ?? 'Chọn tỉnh thành'}</T>
            <Ionicons name="chevron-down" size={20} color={colors.muted} />
          </Pressable>
        </View>
        <View style={{ gap: 8 }}>
          <T v="strong">Loại địa điểm</T>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            {catalog?.categories.map((c) => <Chip key={c.id} label={`${c.icon} ${c.name}`} active={category === c.id} onPress={() => setCategory(c.id)} />)}
          </View>
        </View>
        <Field label="Mách nhỏ cho người đến sau" placeholder="Giờ đẹp, đường đi, giá vé, chỗ gửi xe" value={description} onChangeText={setDescription} multiline maxLength={5000} error={fields.description?.[0]} />

        {submit.error && <T accessibilityLiveRegion="polite" style={{ color: colors.rose }}>{submit.error.message}</T>}
        {missing.length > 0 && <T v="small">Còn thiếu: {missing.join(', ')}.</T>}
        <Button label="Đăng và đóng dấu" busy={submit.isPending} disabled={missing.length > 0} onPress={() => submit.mutate()} />
      </ScrollView>
      <ProvincePicker visible={picking} close={() => setPicking(false)} onPick={setProvince} />
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', paddingHorizontal: 6, paddingBottom: 6, borderBottomWidth: 1, borderBottomColor: colors.line },
  photos: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  photo: { width: 100, height: 100, borderRadius: 4, overflow: 'hidden', backgroundColor: colors.paperDark },
  remove: { position: 'absolute', top: 5, right: 5, width: 28, height: 28, borderRadius: 14, backgroundColor: 'rgba(14,24,48,0.75)', alignItems: 'center', justifyContent: 'center' },
  here: { padding: 14, gap: 10, borderRadius: 6, borderWidth: 1.5, borderStyle: 'dashed', borderColor: colors.gold, backgroundColor: colors.paperLight },
  select: { minHeight: 50, flexDirection: 'row', alignItems: 'center', paddingHorizontal: 14, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: radius.button },
});
