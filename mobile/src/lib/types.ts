// Khớp với app/Http/Resources/Mobile của backend.
export type UserSummary = { id: string; name: string; avatar: string | null; is_verified: boolean };

export type Province = { id: string; slug: string; name: string };
export type Category = { id: string; icon: string; name: string };

export type Place = {
  id: string;
  slug: string;
  title: string;
  description: string | null;
  address: string;
  lat: number | null;
  lng: number | null;
  distance_m: number | null;
  province: Province | null;
  category: Category | null;
  images: { url: string; thumb: string; ratio: number | null }[];
  author: UserSummary;
  likes: number;
  comments: number;
  visits: number;
  liked: boolean;
  saved: boolean;
  visited: boolean;
  url: string;
  created_at: string;
};

export type Comment = { id: string; user: UserSummary; content: string | null; created_at: string };

export type ProvinceStamp = { slug: string; name: string; first_at: string; count: number; verified: boolean };
export type Collection = { key: string; name: string; icon: string; tagline: string; provinces: string[]; done: number; total: number };
export type Streak = { weeks: number; active_this_week: boolean };

export type Passport = {
  stamps: ProvinceStamp[];
  provinces_visited: number;
  provinces_total: number;
  progress: number;
  rank: string;
  level: { level: number; title: string };
  places_count: number;
  visits_count: number;
  inspired_count: number;
  streak: Streak;
  collections: Collection[];
};

export type Traveler = {
  user: UserSummary & { bio: string | null };
  followers: number;
  following: number;
  is_me: boolean;
  is_following: boolean;
  passport: Passport;
};

export type Me = UserSummary & { email: string; bio: string | null; unread: number };

export type StampResult = {
  place: Place;
  new_province: boolean;
  completed_collections: Collection[];
  provinces_visited: number;
  provinces_total: number;
  streak: Streak;
};

export type LeaderboardRow = { user: UserSummary; points: number; places: number; visits: number };
export type Leaderboard = { local_guide: UserSummary | null; items: LeaderboardRow[] };

export type AppNotification = { id: string; title: string; content: string; action_url: string | null; read: boolean; created_at: string };

export type Itinerary = {
  id: string;
  slug: string;
  title: string;
  description: string | null;
  thumbnail: string | null;
  total_days: number;
  author: UserSummary;
  likes: number;
  liked: boolean;
  saved: boolean;
  url: string;
  days?: { day: number; title: string; activities: { time: string | null; type: string | null; content: string | null; images: string[] }[] }[];
};

export type Catalog = {
  provinces: Province[];
  categories: Category[];
  visit_radius_m: number;
  map: { style_url: string; bounds: number[]; archipelago_zones: number[][]; archipelago_labels: object };
};

export type Page<T> = { data: T[]; links: { next: string | null }; meta: { current_page: number } };
