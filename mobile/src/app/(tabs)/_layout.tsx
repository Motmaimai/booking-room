import Ionicons from '@expo/vector-icons/Ionicons';
import { router } from 'expo-router';
import { Tabs } from 'expo-router/js-tabs';
import { Pressable, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import type { IconName } from '@/components/ui';
import { useSession } from '@/lib/session';
import { colors, fonts } from '@/lib/theme';

const icon = (name: IconName) =>
  function TabIcon({ focused }: { focused: boolean }) {
    return <Ionicons name={name} size={23} color={focused ? colors.rose : colors.muted} />;
  };

export default function TabsLayout() {
  const { requireAuth } = useSession();
  const { bottom } = useSafeAreaInsets();
  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.rose,
        tabBarInactiveTintColor: colors.muted,
        tabBarLabelStyle: { fontFamily: fonts.medium, fontSize: 11 },
        tabBarStyle: { height: 62 + bottom, paddingTop: 4, backgroundColor: colors.paperLight, borderTopColor: colors.line },
        sceneStyle: { backgroundColor: colors.paper },
      }}>
      <Tabs.Screen name="index" options={{ title: 'Bưu thiếp', tabBarIcon: icon('images-outline') }} />
      <Tabs.Screen name="map" options={{ title: 'Bản đồ', tabBarIcon: icon('map-outline') }} />
      <Tabs.Screen
        name="check-in"
        options={{
          title: 'Check-in',
          tabBarButton: () => (
            <View style={styles.slot}>
              <Pressable accessibilityRole="button" accessibilityLabel="Đăng địa điểm check-in" onPress={() => requireAuth() && router.push('/post')} style={({ pressed }) => [styles.stamp, pressed && { transform: [{ scale: 0.94 }] }]}>
                <View style={styles.inner}><Ionicons name="camera" size={25} color={colors.white} /></View>
              </Pressable>
            </View>
          ),
        }}
      />
      <Tabs.Screen name="quests" options={{ title: 'Thử thách', tabBarIcon: icon('trophy-outline') }} />
      <Tabs.Screen name="passport" options={{ title: 'Hộ chiếu', tabBarIcon: icon('book-outline') }} />
    </Tabs>
  );
}

const styles = StyleSheet.create({
  slot: { flex: 1, alignItems: 'center' },
  stamp: { width: 62, height: 62, borderRadius: 31, marginTop: -18, backgroundColor: colors.rose, alignItems: 'center', justifyContent: 'center', borderWidth: 4, borderColor: colors.paperLight },
  inner: { width: 46, height: 46, borderRadius: 23, borderWidth: 1.5, borderStyle: 'dashed', borderColor: 'rgba(255,255,255,0.8)', alignItems: 'center', justifyContent: 'center' },
});
