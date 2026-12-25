import { useMutation, useQueryClient } from '@tanstack/react-query';
import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';
import * as ImagePicker from 'expo-image-picker';
import { Redirect, router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Linking, Platform, ScrollView, View } from 'react-native';

import { Avatar, Button, ErrorNotice, Field, Header, Loading, T } from '@/components/ui';
import { api, API_URL, ApiError, appendImage } from '@/lib/api';
import { useMe } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { Me } from '@/lib/types';

export default function Settings() {
  const { user } = useSession();
  const me = useMe();
  if (!user) return <Redirect href="/passport" />;
  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Header title="Cài đặt" />
      {me.data ? <Form me={me.data} /> : me.error ? <ErrorNotice error={me.error} retry={me.refetch} /> : <Loading />}
    </KeyboardAvoidingView>
  );
}

function Form({ me }: { me: Me }) {
  const queries = useQueryClient();
  const { signOut } = useSession();
  const [name, setName] = useState(me.name);
  const [bio, setBio] = useState(me.bio ?? '');

  const onSaved = (next: Me) => {
    queries.setQueryData(['me'], next);
    for (const key of ['traveler', 'places', 'leaderboard']) void queries.invalidateQueries({ queryKey: [key] });
  };
  const save = useMutation({ mutationFn: () => api.post<Me>('me', { name: name.trim(), bio: bio.trim() || null }), onSuccess: onSaved });
  const changeAvatar = useMutation({
    mutationFn: async () => {
      const result = await ImagePicker.launchImageLibraryAsync({ mediaTypes: ['images'], allowsEditing: true, aspect: [1, 1], quality: 1 });
      if (result.canceled) return null;
      const image = await ImageManipulator.manipulate(result.assets[0].uri).resize({ width: 512 }).renderAsync();
      const form = new FormData();
      await appendImage(form, 'avatar', (await image.saveAsync({ format: SaveFormat.JPEG, compress: 0.85 })).uri);
      return api.post<Me>('me', form);
    },
    onSuccess: (next) => next && onSaved(next),
  });
  const fields = save.error instanceof ApiError ? save.error.fields : {};

  return (
    <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ padding: 16, paddingBottom: 60, gap: 16 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
        <Avatar user={me} size={72} />
        <Button label="Đổi ảnh" tone="outline" busy={changeAvatar.isPending} onPress={() => changeAvatar.mutate()} />
      </View>
      {changeAvatar.error && <T style={{ color: colors.rose }}>{changeAvatar.error.message}</T>}
      <Field label="Tên" value={name} onChangeText={setName} maxLength={255} error={fields.name?.[0]} />
      <Field label="Giới thiệu" value={bio} onChangeText={setBio} maxLength={500} multiline placeholder="Bạn thích biển, núi hay quán cà phê?" error={fields.bio?.[0]} />
      {save.error && <T style={{ color: colors.rose }}>{save.error.message}</T>}
      {save.isSuccess && <T style={{ color: colors.teal }}>Đã lưu.</T>}
      <Button label="Lưu thay đổi" busy={save.isPending} disabled={!name.trim()} onPress={() => save.mutate()} />

      <View style={{ gap: 10, marginTop: 20 }}>
        <T v="heading">Tài khoản</T>
        <T v="small">{me.email}. Đổi email, mật khẩu và quản lý đặt phòng trên web.</T>
        <Button label="Mở checkinnao trên web" tone="outline" icon="open-outline" onPress={() => void Linking.openURL(API_URL)} />
        <Button label="Đăng xuất" tone="outline" onPress={() => void signOut().then(() => router.dismissTo('/'))} />
      </View>
      <DeleteAccount />
    </ScrollView>
  );
}

function DeleteAccount() {
  const { forget } = useSession();
  const [open, setOpen] = useState(false);
  const [password, setPassword] = useState('');
  const remove = useMutation({
    mutationFn: () => api.delete('me', { password }),
    onSuccess: async () => {
      await forget();
      router.dismissTo('/');
    },
  });

  if (!open) return <Button label="Xóa tài khoản" tone="outline" style={{ borderColor: colors.rose }} onPress={() => setOpen(true)} />;
  return (
    <View style={{ gap: 12, padding: 14, borderWidth: 1.5, borderColor: colors.rose, borderRadius: 6 }}>
      <T v="heading">Xóa tài khoản vĩnh viễn?</T>
      <T>Hộ chiếu, địa điểm, lịch trình, ví và các con dấu của bạn sẽ mất và không khôi phục được.</T>
      <Field label="Nhập mật khẩu để xác nhận" value={password} onChangeText={setPassword} secureTextEntry autoComplete="current-password" error={remove.error?.message} />
      <Button label="Xóa vĩnh viễn" busy={remove.isPending} disabled={!password} onPress={() => remove.mutate()} />
      <Button label="Giữ tài khoản" tone="outline" onPress={() => { setOpen(false); setPassword(''); }} />
    </View>
  );
}
