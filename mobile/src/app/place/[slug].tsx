import Ionicons from '@expo/vector-icons/Ionicons';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Image } from 'expo-image';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, KeyboardAvoidingView, Linking, Platform, ScrollView, Share, StyleSheet, TextInput, useWindowDimensions, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useStampCeremony } from '@/components/StampCeremony';
import { Avatar, Button, ErrorNotice, Field, Header, IconButton, Loading, T, UserRow } from '@/components/ui';
import { api, mediaUrl } from '@/lib/api';
import { timeAgo } from '@/lib/format';
import { currentPosition } from '@/lib/location';
import { useCatalog, usePlace, usePlaceComments, usePlaceReaction, usePlaceVisits } from '@/lib/queries';
import { useSession } from '@/lib/session';
import { colors, fonts } from '@/lib/theme';
import type { Comment, Place, StampResult } from '@/lib/types';

export default function PlaceScreen() {
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const { data: place, error, refetch } = usePlace(slug);
  return (
    <View style={{ flex: 1 }}>
      {place ? <Detail place={place} /> : (
        <>
          <Header title="Địa điểm" />
          {error ? <ErrorNotice error={error} retry={refetch} /> : <Loading />}
        </>
      )}
    </View>
  );
}

function Detail({ place }: { place: Place }) {
  const { width } = useWindowDimensions();
  const { bottom } = useSafeAreaInsets();
  const { user } = useSession();
  const queries = useQueryClient();
  const like = usePlaceReaction(place, 'like');
  const save = usePlaceReaction(place, 'save');
  const [photo, setPhoto] = useState(0);
  const mine = user?.id === place.author.id;

  const remove = useMutation({
    mutationFn: () => api.delete(`places/${place.id}`),
    onSuccess: () => {
      router.back();
      void queries.invalidateQueries({ queryKey: ['places'] });
      void queries.invalidateQueries({ queryKey: ['traveler'] });
    },
    onError: (error) => Alert.alert('Chưa xóa được', error.message),
  });
  const confirmRemove = () =>
    Alert.alert('Xóa địa điểm này?', 'Ảnh, bình luận và con dấu của những người đã đến cũng mất theo.', [
      { text: 'Giữ lại', style: 'cancel' },
      { text: 'Xóa', style: 'destructive', onPress: () => remove.mutate() },
    ]);

  return (
    <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <Header
        title={place.province?.name ?? 'Địa điểm'}
        right={
          <>
            {mine && <IconButton icon="trash-outline" label="Xóa địa điểm" onPress={confirmRemove} />}
            <IconButton icon="share-social-outline" label="Chia sẻ" onPress={() => void Share.share({ message: `${place.title}\n${place.url}` })} />
          </>
        }
      />
      <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ paddingBottom: bottom + 24 }}>
        <View>
          <ScrollView horizontal pagingEnabled showsHorizontalScrollIndicator={false} onScroll={(e) => setPhoto(Math.round(e.nativeEvent.contentOffset.x / width))} scrollEventThrottle={64}>
            {place.images.map((image, i) => (
              <Image key={image.url} source={mediaUrl(image.url)} style={{ width, height: width * 0.95, backgroundColor: colors.paperDark }} contentFit="cover" accessibilityLabel={`Ảnh ${i + 1} của ${place.title}`} />
            ))}
          </ScrollView>
          {place.images.length > 1 && <View style={styles.counter}><T v="small" style={{ color: colors.white }}>{photo + 1}/{place.images.length}</T></View>}
        </View>

        <View style={styles.section}>
          <View>
            <T v="title">{place.title}</T>
            <T v="small">{[place.category && `${place.category.icon} ${place.category.name}`, place.address].filter(Boolean).join(' · ')}</T>
          </View>
          <UserRow
            user={place.author} detail={`Giới thiệu ${timeAgo(place.created_at)}`}
            right={
              <>
                <IconButton icon={place.liked ? 'heart' : 'heart-outline'} label={place.liked ? 'Bỏ thích' : 'Thích'} color={place.liked ? colors.rose : colors.ink} onPress={like} />
                <T v="strong">{place.likes}</T>
                <IconButton icon={place.saved ? 'bookmark' : 'bookmark-outline'} label={place.saved ? 'Bỏ lưu' : 'Lưu vào Muốn đi'} color={place.saved ? colors.rose : colors.ink} onPress={save} />
              </>
            }
          />
          {!!place.description && <T>{place.description}</T>}
          {place.lat !== null && (
            <Button label="Chỉ đường" icon="navigate-outline" tone="outline" onPress={() => void Linking.openURL(`https://www.google.com/maps/dir/?api=1&destination=${place.lat},${place.lng}`)} />
          )}
        </View>

        <Guestbook place={place} mine={mine} />
        <Comments place={place} />
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

/** Sổ lưu bút: chỉ người đã đứng tại địa điểm mới viết được. */
function Guestbook({ place, mine }: { place: Place; mine: boolean }) {
  const { requireAuth } = useSession();
  const { data: catalog } = useCatalog();
  const queries = useQueryClient();
  const celebrate = useStampCeremony();
  const visits = usePlaceVisits(place.slug);
  const [note, setNote] = useState('');

  const stamp = useMutation({
    mutationFn: async () => {
      const position = await currentPosition(true);
      return api.post<StampResult>(`places/${place.id}/visits`, { ...position, note: note.trim() || null });
    },
    onSuccess: (result) => {
      queries.setQueryData(['place', place.slug], result.place);
      for (const key of ['places', 'visits', 'traveler', 'leaderboard']) void queries.invalidateQueries({ queryKey: [key] });
      celebrate(result);
    },
  });

  return (
    <View style={styles.guestbook}>
      <View>
        <T v="heading">Sổ lưu bút</T>
        <T v="small">{place.visits ? `${place.visits} người đã đến tận nơi` : 'Chưa có con dấu nào'}</T>
      </View>

      {place.visited ? <T v="hand" style={{ color: colors.goldDark }}>Bạn đã đóng dấu ở đây.</T>
        : mine ? null
        : place.lat === null ? <T v="small">Địa điểm này chưa có tọa độ chính xác nên chưa thể đóng dấu.</T>
        : (
          <View style={{ gap: 10 }}>
            <Field label="Lời nhắn cho người đến sau" placeholder="Nên đến lúc 6 giờ sáng, gửi xe ở cổng sau" value={note} onChangeText={setNote} maxLength={280} multiline style={{ minHeight: 72 }} />
            <Button label="Tôi đang ở đây" icon="footsteps" busy={stamp.isPending} onPress={() => requireAuth() && stamp.mutate()} />
            {stamp.error
              ? <T accessibilityLiveRegion="polite" style={{ color: colors.rose }}>{stamp.error.message}</T>
              : <T v="small">Đóng dấu được khi bạn cách nơi này không quá {catalog?.visit_radius_m ?? 300} m. Vị trí của bạn không được lưu lại.</T>}
          </View>
        )}

      {visits.items.map((visit) => (
        <View key={visit.id} style={styles.entry}>
          <Avatar user={visit.user} size={34} />
          <View style={{ flex: 1 }}>
            {!!visit.content && <T v="hand">{visit.content}</T>}
            <T v="small">{visit.user.name}, {timeAgo(visit.created_at)}</T>
          </View>
        </View>
      ))}
      {visits.hasNextPage && <Button label="Xem thêm" tone="outline" busy={visits.isFetchingNextPage} onPress={() => void visits.fetchNextPage()} />}
    </View>
  );
}

function Comments({ place }: { place: Place }) {
  const { requireAuth } = useSession();
  const queries = useQueryClient();
  const comments = usePlaceComments(place.slug);
  const [content, setContent] = useState('');
  const send = useMutation({
    mutationFn: () => api.post<{ data: Comment }>(`places/${place.id}/comments`, { content: content.trim() }),
    onSuccess: () => {
      setContent('');
      void queries.invalidateQueries({ queryKey: ['comments', place.slug] });
      queries.setQueryData<Place>(['place', place.slug], (old) => old && { ...old, comments: old.comments + 1 });
    },
  });

  return (
    <View style={styles.section}>
      <T v="heading">Hỏi đáp và bình luận</T>
      <View style={styles.composer}>
        <TextInput
          value={content} onChangeText={setContent} placeholder="Hỏi đường, hỏi giá, hỏi giờ đẹp" accessibilityLabel="Viết bình luận" placeholderTextColor="#747B8A" multiline maxLength={1000} style={styles.composerInput}
        />
        <IconButton icon={send.isPending ? 'hourglass-outline' : 'send'} label="Gửi bình luận" color={colors.rose} onPress={() => requireAuth() && content.trim() && !send.isPending && send.mutate()} />
      </View>
      {send.error && <T v="small" style={{ color: colors.rose }}>{send.error.message}</T>}
      {comments.items.map((comment) => (
        <View key={comment.id} style={styles.entry}>
          <Avatar user={comment.user} size={34} />
          <View style={{ flex: 1 }}>
            <T v="small">{comment.user.name}, {timeAgo(comment.created_at)}</T>
            <T>{comment.content}</T>
          </View>
        </View>
      ))}
      {!comments.isPending && comments.items.length === 0 && (
        <View style={{ flexDirection: 'row', gap: 8, alignItems: 'center' }}><Ionicons name="chatbubble-outline" size={18} color={colors.muted} /><T v="small">Chưa có câu hỏi nào.</T></View>
      )}
      {comments.hasNextPage && <Button label="Xem thêm bình luận" tone="outline" busy={comments.isFetchingNextPage} onPress={() => void comments.fetchNextPage()} />}
    </View>
  );
}

const styles = StyleSheet.create({
  counter: { position: 'absolute', right: 12, bottom: 12, backgroundColor: 'rgba(14,24,48,0.72)', borderRadius: 12, paddingHorizontal: 10, paddingVertical: 3 },
  section: { padding: 16, gap: 14 },
  guestbook: { margin: 12, padding: 16, gap: 14, backgroundColor: colors.white, borderRadius: 6, borderWidth: 1.5, borderColor: colors.gold },
  entry: { flexDirection: 'row', gap: 10, alignItems: 'flex-start' },
  composer: { flexDirection: 'row', alignItems: 'center', backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 12, paddingLeft: 14 },
  composerInput: { flex: 1, minHeight: 48, maxHeight: 120, paddingVertical: 12, fontFamily: fonts.body, fontSize: 15, color: colors.ink },
});
