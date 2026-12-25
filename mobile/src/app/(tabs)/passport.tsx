import { router } from 'expo-router';
import { ImageBackground, ScrollView, StyleSheet, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import cover from '@assets/ha-giang.jpg';
import { PassportView } from '@/components/PassportView';
import { PlaceList } from '@/components/PlaceList';
import { SharePassport } from '@/components/SharePassport';
import { Button, ErrorNotice, IconButton, Loading, T } from '@/components/ui';
import { useTraveler, useTravelerPlaces } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors } from '@/lib/theme';

export default function PassportTab() {
  const { user } = useSession();
  return user ? <MyPassport id={user.id} /> : <Cover />;
}

function MyPassport({ id }: { id: string }) {
  const { top } = useSafeAreaInsets();
  const traveler = useTraveler(id);
  const places = useTravelerPlaces(id);

  if (traveler.error) return <ErrorNotice error={traveler.error} retry={traveler.refetch} />;
  if (!traveler.data) return <Loading />;

  return (
    <PlaceList
      query={{ ...places, refetch: () => Promise.all([places.refetch(), traveler.refetch()]) }}
      header={
        <View style={{ paddingTop: top + 4, paddingBottom: 20, gap: 12 }}>
          <View style={styles.top}>
            <T v="title" style={{ flex: 1 }}>Hộ chiếu của tôi</T>
            <IconButton icon="bookmark-outline" label="Nơi muốn đi" onPress={() => router.push('/saved')} />
            <IconButton icon="settings-outline" label="Cài đặt" onPress={() => router.push('/settings')} />
          </View>
          <PassportView traveler={traveler.data} />
          <View style={{ paddingHorizontal: 16, gap: 16, marginTop: 8 }}>
            <SharePassport traveler={traveler.data} />
            <T v="heading">Địa điểm tôi giới thiệu</T>
          </View>
        </View>
      }
      empty={
        <View style={{ paddingHorizontal: 16, gap: 12 }}>
          <T>Con dấu đầu tiên có thể là quán cà phê bạn đang ngồi.</T>
          <Button label="Đăng địa điểm đầu tiên" icon="camera" onPress={() => router.push('/post')} />
        </View>
      }
    />
  );
}

function Cover() {
  return (
    <ImageBackground source={cover} style={{ flex: 1 }} resizeMode="cover">
      <ScrollView contentContainerStyle={styles.cover}>
        <View style={styles.panel}>
          <T v="title" style={{ color: colors.white }}>63 tỉnh thành, bạn đã đến bao nhiêu?</T>
          <T style={{ color: colors.white }}>Đến nơi, đóng dấu bằng GPS và tô màu tấm bản đồ Việt Nam của riêng bạn.</T>
          <Button label="Nhận hộ chiếu" onPress={() => router.push('/auth')} />
        </View>
      </ScrollView>
    </ImageBackground>
  );
}

const styles = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', paddingLeft: 16, paddingRight: 6 },
  cover: { flexGrow: 1, justifyContent: 'flex-end' },
  panel: { backgroundColor: 'rgba(14,24,48,0.88)', padding: 22, gap: 12 },
});
