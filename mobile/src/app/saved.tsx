import { Redirect, router } from 'expo-router';
import { View } from 'react-native';

import { PlaceList } from '@/components/PlaceList';
import { Header, Notice } from '@/components/ui';
import { useSavedPlaces } from '@/lib/queries';
import { useSession } from '@/lib/session';

export default function Saved() {
  const { user } = useSession();
  return user ? <List /> : <Redirect href="/auth" />;
}

function List() {
  const places = useSavedPlaces();
  return (
    <View style={{ flex: 1 }}>
      <Header title="Nơi muốn đi" />
      <PlaceList
        query={places} header={<View style={{ height: 14 }} />}
        empty={<Notice icon="bookmark-outline" title="Danh sách đang trống" body="Bấm dấu trang trên một bưu thiếp để dành nó cho chuyến sau." action={{ label: 'Xem bưu thiếp', onPress: () => router.dismissTo('/') }} />}
      />
    </View>
  );
}
