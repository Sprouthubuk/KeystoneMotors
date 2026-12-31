// Server-side client for the Laravel API.
const env = (k: string) => (typeof process !== 'undefined' ? process.env[k] : undefined) ?? (import.meta.env as any)[k];

export const API_URL = String(env('API_URL') || 'http://localhost:8000/api/v1').replace(/\/$/, '');
export const PUBLIC_API_URL = String(env('PUBLIC_API_URL') || API_URL).replace(/\/$/, '');

export type ImageSet = { original: string; sm: string; lg: string } | null;

export interface Car {
  id: number;
  slug: string;
  make: string;
  model: string;
  variant: string | null;
  title: string;
  year: number;
  mileage: number;
  fuel_type: string;
  transmission: string;
  body_type: string | null;
  price: number;
  was_price: number | null;
  badge: string | null;
  status: string;
  image: ImageSet;
  image_count: number;
  sold_at?: string | null;
}

export interface CarDetail extends Car {
  images: NonNullable<ImageSet>[];
  colour: string | null;
  engine_size_cc: number | null;
  doors: number | null;
  seats: number | null;
  previous_owners: number | null;
  keys: number | null;
  mot_expiry: string | null;
  service_history: string | null;
  road_tax: string | null;
  description: string | null;
  features: string[];
  updated_at: string;
}

export interface Facets {
  makes: { value: string; count: number }[];
  transmissions: string[];
  fuel_types: string[];
  body_types: string[];
  price: { min: number; max: number };
  total: number;
}

export interface Site {
  settings: {
    business: Record<string, any> & { opening_hours: { days: string; hours: string }[] };
    home: Record<string, any> & { stats: { value: string; label: string }[]; hero_image: ImageSet; why_image: ImageSet };
    about: Record<string, any> & { image: ImageSet };
    sell: Record<string, any> & { points: string[] };
    warranty: Record<string, any> & { covered: string[]; not_covered: string[]; steps: { title: string; text: string }[] };
    seo: { title: string; description: string; og_image: ImageSet };
  };
  reviews: { id: number; name: string; source: string; rating: number; body: string; context: string | null }[];
  faqs: Record<string, { id: number; question: string; answer: string }[]>;
  stock_count: number;
  recently_sold?: Car[];
}

export class ApiError extends Error {
  constructor(public status: number, message: string) {
    super(message);
  }
}

async function get<T>(path: string, params?: Record<string, string | number | undefined | null>): Promise<T> {
  const url = new URL(API_URL + path);
  for (const [k, v] of Object.entries(params ?? {})) if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, String(v));
  const res = await fetch(url, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(8000) });
  if (!res.ok) throw new ApiError(res.status, `API ${res.status} for ${url.pathname}`);
  return res.json() as Promise<T>;
}

// Site content changes rarely: keep it for a few seconds per server process.
let siteCache: { at: number; data: Site } | null = null;
export async function getSite(): Promise<Site> {
  if (siteCache && Date.now() - siteCache.at < 15_000) return siteCache.data;
  const data = await get<Site>('/site');
  siteCache = { at: Date.now(), data };
  return data;
}

export const getCars = (params: Record<string, string | number | undefined | null> = {}) =>
  get<{ data: Car[]; meta: { total: number; page: number; last_page: number }; facets: Facets }>('/cars', params);

export const getCar = (slug: string) => get<{ data: CarDetail; similar: Car[] }>(`/cars/${encodeURIComponent(slug)}`);

/** Public site address, read at runtime so it can be changed without rebuilding. */
export const siteBase = (fallback: URL | undefined, reqUrl: URL): string =>
  String(env('SITE_URL') || fallback?.href || reqUrl.origin).replace(/\/$/, '') + '/';
