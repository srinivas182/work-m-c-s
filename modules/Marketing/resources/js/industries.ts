/**
 * The 26 industries WURK has designs for (Website → SeedCategoriesCommand, same keys), grouped the way owners look
 * for them. The marketing site's menu, the home page and (Sprint 29) the industry pages all read from here.
 */
export interface Industry {
  key: string;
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

export const GROUPS: IndustryGroup[] = [
  {
    key: 'beauty',
    name: 'Beauty & wellness',
    photo: 'group-beauty',
    industries: [
      { key: 'salon-beauty', name: 'Salons', hint: 'Hair, braids, nails, lashes' },
      { key: 'barbershop', name: 'Barbers', hint: 'Barbershops and mobile barbers' },
      { key: 'spa-wellness', name: 'Spas & wellness', hint: 'Day spas, massage, therapists' },
      {
        key: 'beauty-supplies',
        name: 'Beauty supplies',
        hint: 'Beauty stores and skin care brands',
      },
    ],
  },
  {
    key: 'health',
    name: 'Health & fitness',
    photo: 'hero-clinic',
    industries: [
      { key: 'health', name: 'Doctors & dentists', hint: 'Practices, clinics, physio' },
      { key: 'fitness', name: 'Gyms & trainers', hint: 'Gyms, studios, personal trainers' },
    ],
  },
  {
    key: 'food',
    name: 'Food & shops',
    photo: 'group-shops',
    industries: [
      {
        key: 'spaza-grocery',
        name: 'Spaza & grocery',
        hint: 'Corner shops, fresh produce, wholesale',
      },
      {
        key: 'hospitality',
        name: 'Restaurants & guesthouses',
        hint: 'Restaurants, takeaways, B&Bs',
      },
      { key: 'catering', name: 'Catering', hint: 'Events, offices, home kitchens' },
      { key: 'retail', name: 'Retail', hint: 'Boutiques and general stores' },
      {
        key: 'tailoring-fashion',
        name: 'Tailoring & fashion',
        hint: 'Tailors, labels, alterations',
      },
      { key: 'agriculture', name: 'Agriculture', hint: 'Farms, agri supplies, co-ops' },
    ],
  },
  {
    key: 'services',
    name: 'Car & home services',
    photo: 'hero-mechanic',
    industries: [
      {
        key: 'car-mechanics',
        name: 'Mechanics',
        hint: 'Workshops, panel beaters, auto electricians',
      },
      { key: 'car-wash', name: 'Car wash', hint: 'Car washes and detailing' },
      { key: 'cleaning', name: 'Cleaning', hint: 'Home, office and specialist cleaning' },
      { key: 'trades-home', name: 'Trades', hint: 'Plumbing, electrical, solar, building' },
      { key: 'security', name: 'Security', hint: 'Armed response, guarding, installations' },
      {
        key: 'transport-logistics',
        name: 'Transport',
        hint: 'Shuttles, tours, couriers, removals',
      },
    ],
  },
  {
    key: 'community',
    name: 'Schools & community',
    photo: 'group-schools',
    industries: [
      { key: 'school', name: 'Schools & colleges', hint: 'Schools and skills academies' },
      {
        key: 'education-training',
        name: 'Tutors & training',
        hint: 'Tutors, classes, crèches, early learning',
      },
      { key: 'church-ngo', name: 'Churches & NGOs', hint: 'Ministries, charities, NGOs' },
      { key: 'funeral-services', name: 'Funeral services', hint: 'Funeral homes and cover' },
      {
        key: 'events-creative',
        name: 'Events & creative',
        hint: 'Photographers, venues, planners',
      },
    ],
  },
  {
    key: 'professional',
    name: 'Professional & property',
    photo: 'group-professional',
    industries: [
      {
        key: 'professional-services',
        name: 'Consultants & agencies',
        hint: 'Advisers, agencies, consultants',
      },
      {
        key: 'legal-accounting',
        name: 'Legal & accounting',
        hint: 'Attorneys, accountants, bookkeepers',
      },
      { key: 'real-estate', name: 'Real estate', hint: 'Estate agents, rentals, developments' },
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
