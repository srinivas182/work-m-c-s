/** Shared by the public influencer directory, the business's Influencers page and the creator back office (Sprint 69). */
export interface PublicInfluencer {
  slug: string;
  name: string;
  bio: string | null;
  photo: string | null;
  city: string | null;
  suburb: string | null;
  niches: string[];
  languages: string[];
  rates: string | null;
  verified: boolean;
  sample: boolean;
  platforms: { platform: string; handle: string; url: string; followers: number }[];
  followers: number;
  samples: { url: string; caption: string }[];
}

export const PLATFORM_NAMES: Record<string, string> = {
  instagram: 'Instagram',
  tiktok: 'TikTok',
  facebook: 'Facebook',
  youtube: 'YouTube',
  x: 'X',
  whatsapp: 'WhatsApp Channel',
};

export const NICHE_NAMES: Record<string, string> = {
  beauty: 'Beauty',
  hair: 'Hair',
  fashion: 'Fashion',
  food: 'Food',
  fitness: 'Fitness',
  health: 'Health',
  kids: 'Kids',
  family: 'Family',
  events: 'Events',
  weddings: 'Weddings',
  cars: 'Cars',
  home: 'Home & DIY',
  business: 'Business',
  faith: 'Faith',
  comedy: 'Comedy',
  music: 'Music',
  travel: 'Travel',
  tech: 'Tech',
};

/** 18400 → "18.4k" */
export function followers(n: number): string {
  if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1).replace(/\.0$/, '')}m`;
  if (n >= 1000) return `${(n / 1000).toFixed(1).replace(/\.0$/, '')}k`;
  return String(n);
}

export function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0]?.toUpperCase() ?? '')
    .join('');
}
