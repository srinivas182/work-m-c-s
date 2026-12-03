/**
 * The 26 industries WURK has designs for (Website → SeedCategoriesCommand, same keys), grouped the way owners look
 * for them. The marketing site's menu, the home page and (Sprint 29) the industry pages all read from here.
 */
export interface Industry {
  key: string;
  /** The industry page's address on the marketing site (Sprint 29.1), e.g. /salons. */
  slug: string;
  name: string;
  /** Who it's for, in the owner's words (shown in the menu and searched). */
  hint: string;
}

export interface IndustryGroup {
  key: string;
  name: string;
  /** A photo of real people doing this work (public/images/marketing). */
  photo: string;
  industries: Industry[];
}

// Six groups of four or five (Dec 2026): the menu's three columns stay level, two rows of three groups.
export const GROUPS: IndustryGroup[] = [
  {
    key: 'beauty',
    name: 'Beauty & wellness',
    photo: 'group-beauty',
    industries: [
      { key: 'salon-beauty', slug: 'salons', name: 'Salons', hint: 'Hair, braids, nails, lashes' },
      {
        key: 'barbershop',
        slug: 'barbers',
        name: 'Barbers',
        hint: 'Barbershops and mobile barbers',
      },
      {
        key: 'spa-wellness',
        slug: 'spas',
        name: 'Spas & wellness',
        hint: 'Day spas, massage, therapists',
      },
      {
        key: 'fitness',
        slug: 'gyms',
        name: 'Gyms & trainers',
        hint: 'Gyms, studios, personal trainers',
      },
    ],
  },
  {
    key: 'shops',
    name: 'Shops & suppliers',
    photo: 'group-shops',
    industries: [
      {
        key: 'spaza-grocery',
        slug: 'spaza-shops',
        name: 'Spaza & grocery',
        hint: 'Corner shops, fresh produce, wholesale',
      },
      { key: 'retail', slug: 'retail-shops', name: 'Retail', hint: 'Boutiques and general stores' },
      {
        key: 'tailoring-fashion',
        slug: 'tailors',
        name: 'Tailoring & fashion',
        hint: 'Tailors, labels, alterations',
      },
      {
        key: 'beauty-supplies',
        slug: 'beauty-supplies',
        name: 'Beauty supplies',
        hint: 'Beauty stores and skin care brands',
      },
      {
        key: 'agriculture',
        slug: 'farms',
        name: 'Agriculture',
        hint: 'Farms, agri supplies, co-ops',
      },
    ],
  },
  {
    key: 'hospitality',
    name: 'Hospitality & events',
    photo: 'hero-food',
    industries: [
      {
        key: 'hospitality',
        slug: 'restaurants',
        name: 'Restaurants & guesthouses',
        hint: 'Restaurants, takeaways, B&Bs',
      },
      {
        key: 'catering',
        slug: 'caterers',
        name: 'Catering',
        hint: 'Events, offices, home kitchens',
      },
      {
        key: 'events-creative',
        slug: 'events',
        name: 'Events & creative',
        hint: 'Photographers, venues, planners',
      },
      {
        key: 'transport-logistics',
        slug: 'transport',
        name: 'Transport',
        hint: 'Shuttles, tours, couriers, removals',
      },
    ],
  },
  {
    key: 'services',
    name: 'Car & home services',
    photo: 'hero-mechanic',
    industries: [
      {
        key: 'car-mechanics',
        slug: 'mechanics',
        name: 'Mechanics',
        hint: 'Workshops, panel beaters, auto electricians',
      },
      { key: 'car-wash', slug: 'car-washes', name: 'Car wash', hint: 'Car washes and detailing' },
      {
        key: 'cleaning',
        slug: 'cleaning-services',
        name: 'Cleaning',
        hint: 'Home, office and specialist cleaning',
      },
      {
        key: 'trades-home',
        slug: 'trades',
        name: 'Trades',
        hint: 'Plumbing, electrical, solar, building',
      },
      {
        key: 'security',
        slug: 'security-companies',
        name: 'Security',
        hint: 'Armed response, guarding, installations',
      },
    ],
  },
  {
    key: 'professional',
    name: 'Professional practices',
    photo: 'group-professional',
    industries: [
      {
        key: 'health',
        slug: 'doctors-and-dentists',
        name: 'Doctors & dentists',
        hint: 'Practices, clinics, physio',
      },
      {
        key: 'professional-services',
        slug: 'consultants',
        name: 'Consultants & agencies',
        hint: 'Advisers, agencies, consultants',
      },
      {
        key: 'legal-accounting',
        slug: 'attorneys-and-accountants',
        name: 'Legal & accounting',
        hint: 'Attorneys, accountants, bookkeepers',
      },
      {
        key: 'real-estate',
        slug: 'estate-agents',
        name: 'Real estate',
        hint: 'Estate agents, rentals, developments',
      },
    ],
  },
  {
    key: 'community',
    name: 'Schools & community',
    photo: 'group-schools',
    industries: [
      {
        key: 'school',
        slug: 'schools',
        name: 'Schools & colleges',
        hint: 'Schools and skills academies',
      },
      {
        key: 'education-training',
        slug: 'tutors',
        name: 'Tutors & training',
        hint: 'Tutors, classes, crèches, early learning',
      },
      {
        key: 'church-ngo',
        slug: 'churches-and-ngos',
        name: 'Churches & NGOs',
        hint: 'Ministries, charities, NGOs',
      },
      {
        key: 'funeral-services',
        slug: 'funeral-services',
        name: 'Funeral services',
        hint: 'Funeral homes and cover',
      },
    ],
  },
];

export const INDUSTRIES: Industry[] = GROUPS.flatMap((g) => g.industries);

/** Remembers the owner's industry for sign-up on app.<root> (Sprint 27.2 reads the `wurk_industry` cookie). */
export function rememberIndustry(key: string): void {
  if (typeof document === 'undefined') return;
  const host = window.location.hostname;
  const domain = host.includes('.') ? `; domain=.${host.replace(/^www\./, '')}` : '';
  const secure = window.location.protocol === 'https:' ? '; secure' : '';
  try {
    document.cookie = `wurk_industry=${encodeURIComponent(key)}; path=/; max-age=${60 * 60 * 24 * 90}; samesite=lax${domain}${secure}`;
  } catch {
    // cookies blocked: sign-up still gets the industry from the link
  }
}

/** Sign-up, already pointed at the owner's industry (and package, when chosen). */
export function signupFor(signupUrl: string, industry?: string, extra = ''): string {
  const q = [industry ? `industry=${encodeURIComponent(industry)}` : '', extra]
    .filter(Boolean)
    .join('&');
  return q ? `${signupUrl}?${q}` : signupUrl;
}

/** The industry's own page on the marketing site (Sprint 29.1). */
export function industryPage(slug: string): string {
  return `/${slug}`;
}
