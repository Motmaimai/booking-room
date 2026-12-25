import { useMutation } from '@tanstack/react-query';
import Constants from 'expo-constants';
import { Image } from 'expo-image';
import { router } from 'expo-router';
import { useState } from 'react';
import { KeyboardAvoidingView, Linking, Platform, Pressable, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import logo from '@assets/logo.png';
import { Button, Field, IconButton, T } from '@/components/ui';
import { api, API_URL, ApiError } from '@/lib/api';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';
import type { UserSummary } from '@/lib/types';

export default function Auth() {
  const { top, bottom } = useSafeAreaInsets();
  const { signIn } = useSession();
  const [creating, setCreating] = useState(false);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  const close = () => (router.canGoBack() ? router.back() : router.replace('/'));
  const submit = useMutation({
    mutationFn: () => {
      const body = { email: email.trim().toLowerCase(), password, device_name: Constants.deviceName ?? Platform.OS };
      return api.post<{ token: string; user: UserSummary }>(
        creating ? 'auth/register' : 'auth/login',
        creating ? { ...body, name: name.trim(), password_confirmation: password } : body,
      );
    },
    onSuccess: async (session) => {
      await signIn(session);
      close();
    },
  });
  const fields = submit.error instanceof ApiError ? submit.error.fields : {};
  const general = submit.error && Object.keys(fields).length === 0 ? submit.error.message : null;
  const open = (path: string) => void Linking.openURL(`${API_URL}/${path}`);

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: colors.paper }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ flexGrow: 1, paddingTop: top + 6, paddingBottom: bottom + 24, paddingHorizontal: 20, gap: 16 }}>
        <View style={{ alignItems: 'flex-end' }}><IconButton icon="close" label="Đóng" onPress={close} /></View>
        <Image source={logo} style={{ width: 64, height: 64 }} accessibilityLabel="Checkin Nào" />
        <View style={{ gap: 6 }}>
          <T v="title">{creating ? 'Nhận hộ chiếu của bạn' : 'Mừng bạn quay lại'}</T>
          <T style={{ color: colors.muted }}>{creating ? '63 tỉnh thành đang chờ con dấu đầu tiên.' : 'Hôm nay đi đâu?'}</T>
        </View>
        {creating && <Field label="Tên của bạn" value={name} onChangeText={setName} error={fields.name?.[0]} autoComplete="name" textContentType="name" />}
        <Field label="Email" value={email} onChangeText={setEmail} error={fields.email?.[0]} autoCapitalize="none" keyboardType="email-address" autoComplete="email" textContentType="emailAddress" />
        <Field label="Mật khẩu" value={password} onChangeText={setPassword} error={fields.password?.[0]} secureTextEntry autoComplete={creating ? 'new-password' : 'current-password'} textContentType={creating ? 'newPassword' : 'password'} />
        {general && <T style={{ color: colors.rose }} accessibilityLiveRegion="polite">{general}</T>}
        <Button label={creating ? 'Tạo tài khoản' : 'Đăng nhập'} busy={submit.isPending} disabled={!email.trim() || !password || (creating && !name.trim())} onPress={() => submit.mutate()} />
        <Button label={creating ? 'Tôi đã có tài khoản' : 'Tạo tài khoản mới'} tone="outline" onPress={() => { submit.reset(); setCreating(!creating); }} />
        {creating ? (
          <T v="small">
            Khi tạo tài khoản, bạn đồng ý với <T v="small" accessibilityRole="link" style={{ textDecorationLine: 'underline' }} onPress={() => open('terms')}>Điều khoản</T> và{' '}
            <T v="small" accessibilityRole="link" style={{ textDecorationLine: 'underline' }} onPress={() => open('privacy')}>Chính sách bảo mật</T>.
          </T>
        ) : (
          <Pressable accessibilityRole="link" onPress={() => open('forgot-password')} style={{ minHeight: 44, justifyContent: 'center' }}><T v="small" style={{ textDecorationLine: 'underline' }}>Quên mật khẩu</T></Pressable>
        )}
      </ScrollView>
    </KeyboardAvoidingView>
  );
}
