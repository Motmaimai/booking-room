import { type InfiniteData, useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from './api';
import { useSession } from './session';
import type { AppNotification, Catalog, Comment, Itinerary, Leaderboard, Me, Page, Place, Traveler } from './types';

export type FeedFilters = {
  scope: 'latest' | 'nearby' | 'following';
  lat?: number;
  lng?: number;
  province_id?: string | null;
  category_id?: string | null;
  q?: string;
};

function usePages<T>(key: unknown[], path: string, query: Record<string, string | number | null | undefined> = {}, enabled = true) {
  const result = useInfiniteQuery({
    queryKey: key,
    queryFn: ({ pageParam }) => api.get<Page<T>>(path, { ...query, page: pageParam }),
    initialPageParam: 1,
    getNextPageParam: (last) => (last.links.next ? last.meta.current_page + 1 : undefined),
    enabled,
  });
  return { ...result, items: result.data?.pages.flatMap((page) => page.data) ?? [] };
}

export const useCatalog = () => useQuery({ queryKey: ['catalog'], queryFn: () => api.get<Catalog>('catalog'), staleTime: Infinity });

export const useFeed = (filters: FeedFilters, enabled = true) => usePages<Place>(['places', 'feed', filters], 'places', filters, enabled);
export const useSavedPlaces = () => usePages<Place>(['places', 'saved'], 'me/saved');
export const useTravelerPlaces = (id: string | undefined) => usePages<Place>(['places', 'traveler', id], `travelers/${id}/places`, {}, !!id);

export const usePlace = (slug: string) =>
  useQuery({ queryKey: ['place', slug], queryFn: () => api.get<{ data: Place }>(`places/${slug}`).then((r) => r.data) });
export const usePlaceComments = (slug: string) => usePages<Comment>(['comments', slug], `places/${slug}/comments`);
export const usePlaceVisits = (slug: string) => usePages<Comment>(['visits', slug], `places/${slug}/visits`);

export const useTraveler = (id: string | undefined) =>
  useQuery({ queryKey: ['traveler', id], queryFn: () => api.get<Traveler>(`travelers/${id}`), enabled: !!id });

export function useMe() {
  const { user } = useSession();
  return useQuery({ queryKey: ['me'], queryFn: () => api.get<Me>('me'), enabled: !!user });
}

export const useNotifications = () => usePages<AppNotification>(['notifications'], 'me/notifications');

export const useLeaderboard = (period: 'month' | 'all', provinceId: string | null) =>
  useQuery({
    queryKey: ['leaderboard', period, provinceId],
    queryFn: () => api.get<Leaderboard>('leaderboard', { period, province_id: provinceId }),
  });

export const useItineraries = () => usePages<Itinerary>(['itineraries'], 'itineraries');
export const useItinerary = (slug: string) =>
  useQuery({ queryKey: ['itinerary', slug], queryFn: () => api.get<{ data: Itinerary }>(`itineraries/${slug}`).then((r) => r.data) });

/** Thích / lưu: đổi ngay trên màn hình, hoàn lại nếu server từ chối. */
export function usePlaceReaction(place: Place, kind: 'like' | 'save') {
  const queries = useQueryClient();
  const { requireAuth } = useSession();

  const patch = (change: Partial<Place>) => {
    const apply = (item: Place) => (item.id === place.id ? { ...item, ...change } : item);
    queries.setQueriesData<InfiniteData<Page<Place>>>(
      { queryKey: ['places'] },
      (data) => data && { ...data, pages: data.pages.map((page) => ({ ...page, data: page.data.map(apply) })) },
    );
    queries.setQueriesData<Place>({ queryKey: ['place'] }, (item) => item && apply(item));
    queries.setQueriesData<Place[]>({ queryKey: ['suggest'] }, (items) => items?.map(apply));
  };

  const mutation = useMutation({
    mutationFn: () => api.post<Partial<Place>>(`places/${place.id}/${kind}`),
    onMutate: () =>
      patch(kind === 'like' ? { liked: !place.liked, likes: place.likes + (place.liked ? -1 : 1) } : { saved: !place.saved }),
    onSuccess: (result) => patch(result),
    onError: () => patch({ liked: place.liked, likes: place.likes, saved: place.saved }),
  });

  return () => {
    if (requireAuth() && !mutation.isPending) mutation.mutate();
  };
}
