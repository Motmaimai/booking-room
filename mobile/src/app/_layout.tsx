import { BeVietnamPro_400Regular, BeVietnamPro_500Medium, BeVietnamPro_700Bold } from '@expo-google-fonts/be-vietnam-pro';
import { Fraunces_600SemiBold, Fraunces_600SemiBold_Italic } from '@expo-google-fonts/fraunces';
import { PatrickHand_400Regular } from '@expo-google-fonts/patrick-hand';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useFonts } from 'expo-font';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';

import { StampCeremonyProvider } from '@/components/StampCeremony';
import { ApiError } from '@/lib/api';
import { SessionProvider, useSession } from '@/lib/session';
import { colors } from '@/lib/theme';

void SplashScreen.preventAutoHideAsync();

const queries = new QueryClient({
  defaultOptions: {
    queries: { staleTime: 30_000, retry: (count, error) => count < 2 && (!(error instanceof ApiError) || error.status === 0 || error.status >= 500) },
  },
});

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <QueryClientProvider client={queries}>
        <SessionProvider>
          <Screens />
        </SessionProvider>
      </QueryClientProvider>
    </SafeAreaProvider>
  );
}

function Screens() {
  const { ready } = useSession();
  const [fontsLoaded, fontError] = useFonts({
    BeVietnamPro_400Regular, BeVietnamPro_500Medium, BeVietnamPro_700Bold, Fraunces_600SemiBold, Fraunces_600SemiBold_Italic, PatrickHand_400Regular,
  });
  const start = ready && (fontsLoaded || !!fontError);

  useEffect(() => {
    if (start) void SplashScreen.hideAsync();
  }, [start]);

  if (!start) return null;
  return (
    <StampCeremonyProvider>
      <StatusBar style="dark" />
      <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.paper } }}>
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="auth" options={{ presentation: 'modal' }} />
        <Stack.Screen name="post" options={{ presentation: 'modal' }} />
      </Stack>
    </StampCeremonyProvider>
  );
}
