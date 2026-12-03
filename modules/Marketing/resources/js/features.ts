/**
 * Every feature on the pricing page (Sprint 67, agreed with WURK on 3 Dec 2026), grouped the way owners think, each with
 * the business outcome as its tip. Ticks come from the packages themselves (Admin → Packages): a row with a `module`
 * is ticked where the package includes that module, so the table can never promise what a package doesn't have.
 */
import type { SalePackage } from './components/PriceCards';

export interface FeatureRow {
  label: string;
  /** What it does for the business, in one sentence (the ⓘ tip). */
  tip: string;
  /** Ticked where the package includes this module; no module = every package. */
  module?: string;
  /** A value instead of a tick (branches, credits, storage …). */
  value?: (p: SalePackage) => string | null;
}

export interface FeatureGroup {
  key: string;
  name: string;
  rows: FeatureRow[];
}

const gb = (mb: number) => `${Math.round(mb / 1024)} GB`;

export const FEATURE_GROUPS: FeatureGroup[] = [
  {
    key: 'found',
    name: 'Get found online',
    rows: [
      {
        label: 'Website from a design made for your trade',
        module: 'website',
        tip: 'Look professional from day one — customers trust a real website more than a Facebook page.',
      },
      {
        label: 'Your own domain (yourname.co.za)',
        tip: 'Your own web address that’s yours to keep, and looks established on cards and signage.',
      },
      {
        label: 'Google business profile',
        module: 'reviews',
        tip: 'Show up on Google Maps with your hours, photos and reviews — where most local customers search first.',
      },
      {
        label: 'Directory listing on WURK',
        tip: 'Free extra visibility: people searching “braids in Soweto” find you. No commission, nobody pays to be first.',
      },
      {
        label: 'Verified business badge',
        tip: 'Customers see you’re a checked, real business — so they book and pay with confidence.',
      },
      {
        label: 'Search-ready pages (Google rich results)',
        tip: 'Your services, prices and reviews show up in Google’s results, not just your name.',
      },
      {
        label: 'Fast, low-data website (lite mode)',
        tip: 'Loads quickly on slow connections and small data bundles, so fewer customers give up.',
      },
      {
        label: 'Blog posts written by AI (you approve)',
        module: 'ai-posts',
        tip: 'A fresh post every week that brings people from Google — without you writing a word.',
      },
    ],
  },
  {
    key: 'setup',
    name: 'Easy setup',
    rows: [
      {
        label: 'Set up from what you already have online',
        tip: 'Your website filled in from your Facebook page or Google listing in minutes — nothing to retype.',
      },
      {
        label: 'Set up by talking (voice note or WhatsApp)',
        tip: 'Just talk about your business; WURK AI builds your website from it.',
      },
      {
        label: 'Write with AI, and a “before you publish” check',
        tip: 'Words for every page written for you, and nothing important forgotten before you go live.',
      },
    ],
  },
  {
    key: 'booked',
    name: 'Get booked',
    rows: [
      {
        label: 'Online bookings with deposits',
        module: 'bookings',
        tip: 'Fill your diary while you sleep — deposits cut no-shows.',
      },
      {
        label: 'WhatsApp reminders',
        module: 'bookings',
        tip: 'Fewer forgotten appointments: customers confirm or move with one reply.',
      },
      {
        label: 'Classes and table bookings',
        module: 'bookings',
        tip: 'Customers book a spot in a class or a table without calling you.',
      },
      {
        label: 'Online consultations (Google Meet, Zoom)',
        module: 'bookings',
        tip: 'See clients anywhere, paid in advance.',
      },
      {
        label: 'Missed calls → WhatsApp',
        module: 'missed-calls',
        tip: 'Never lose a customer because you were busy: they get a message back with a link to book.',
      },
      {
        label: 'Next free time shown in the directory',
        module: 'bookings',
        tip: 'People searching see when you can take them — and book on the spot.',
      },
      {
        label: 'Bookings by phone (USSD, no data needed)',
        module: 'phone-bookings',
        tip: 'Reach customers without smartphones or data: they book from any phone.',
      },
    ],
  },
  {
    key: 'ai',
    name: 'WURK AI and WhatsApp',
    rows: [
      {
        label: 'AI receptionist on your website and WhatsApp',
        module: 'chatbot',
        tip: 'Answers prices and questions and takes bookings 24/7 — you stop typing the same replies.',
      },
      {
        label: 'Voice notes understood',
        module: 'chatbot',
        tip: 'Customers can send a voice note; WURK AI understands it and books them.',
      },
      {
        label: 'Book, pay and reorder inside WhatsApp',
        module: 'chatbot',
        tip: 'Customers never leave WhatsApp — fewer steps, more sales.',
      },
      {
        label: 'Your own WhatsApp Business number connected',
        tip: 'Messages come from your number, and customers chat to book or order.',
      },
      {
        label: 'Tell WURK what to do on WhatsApp',
        module: 'whatsapp-commands',
        tip: '“Block Friday 2pm” — run your diary by message while you’re busy with a customer.',
      },
      {
        label: 'Evening WhatsApp summary',
        module: 'owner-summary',
        tip: 'Tomorrow’s bookings, today’s takings and what needs a yes — in one message every evening.',
      },
      {
        label: 'AI credits a month',
        value: (p) => `${p.monthly_credits}`,
        tip: 'Credits cover AI replies, SMS and WhatsApp messages. Top up any time.',
      },
    ],
  },
  {
    key: 'customers',
    name: 'Customers and CRM',
    rows: [
      {
        label: 'Customer list, built for you',
        module: 'crm',
        tip: 'Every customer from bookings, orders and chats in one place — know who your regulars are.',
      },
      {
        label: 'Leads and sales pipeline',
        module: 'crm',
        tip: 'Track every enquiry from first message to paying customer, so no lead slips through.',
      },
      {
        label: 'Forms and enquiries',
        module: 'crm',
        tip: 'Quote requests land as leads, sorted and ready to follow up — no more lost emails.',
      },
      {
        label: 'One inbox for website and WhatsApp chats',
        module: 'crm',
        tip: 'Every conversation in one place, so you reply faster and win more work.',
      },
      {
        label: 'Customer notes and history',
        module: 'crm',
        tip: 'Remember preferences and past visits; give a personal service every time.',
      },
      {
        label: 'Review requests',
        module: 'reviews',
        tip: 'More 5-star Google reviews: every happy customer is asked once, at the right moment.',
      },
      {
        label: 'Customer accounts on your website',
        module: 'customer-portal',
        tip: 'Customers see their bookings, orders and rewards without calling you.',
      },
      {
        label: 'Loyalty cards on WhatsApp',
        module: 'loyalty',
        tip: 'Bring customers back more often — “every 10th cut free”, no paper cards to lose.',
      },
    ],
  },
  {
    key: 'partners',
    name: 'Partners and affiliates',
    rows: [
      {
        label: 'Referral rewards (you set the % and levels)',
        module: 'referrals',
        value: (p) =>
          p.modules.includes('referrals')
            ? `${p.referral_max_levels ?? 1} ${(p.referral_max_levels ?? 1) === 1 ? 'level' : 'levels'}`
            : null,
        tip: 'Turn happy customers into your sales team — they earn when friends buy, and you only pay on real sales.',
      },
      {
        label: 'Affiliates, influencers and staff earn too',
        module: 'referrals',
        tip: 'Local influencers and your own team send you customers — and are only paid when it works.',
      },
      {
        label: '“Earn with us” page — you approve each one',
        module: 'referrals',
        tip: 'People apply to promote you from your website; nobody earns until you say yes.',
      },
      {
        label: 'Fixed reward per new customer, rates per kind of sale',
        module: 'referrals',
        tip: 'R50 for every new customer, or more for bookings than for products — whatever works for you.',
      },
      {
        label: 'Top partners, payouts and their own earnings page',
        module: 'referrals',
        tip: 'See who brings the most business; partners see their own earnings, so they keep sharing.',
      },
      {
        label: 'Partner businesses',
        module: 'partner-businesses',
        tip: 'Businesses that serve the same customers send each other work — a salon, a photographer and a venue.',
      },
      {
        label: 'Local influencer directory',
        module: 'influencer-directory',
        tip: 'Find creators in your town approved by WURK and ask them to promote you — they earn only when they bring sales.',
      },
    ],
  },
  {
    key: 'sell',
    name: 'Sell more',
    rows: [
      {
        label: 'Record in-store sales',
        module: 'crm',
        tip: 'Every walk-in sale counts toward rewards and your reports.',
      },
      {
        label: 'Counter payments (SnapScan, Zapper QR)',
        tip: 'Get paid the exact amount by QR — no card machine needed.',
      },
      {
        label: 'Online shop with stock',
        module: 'shop',
        tip: 'Sell day and night, with stock that updates itself.',
      },
      {
        label: 'Stock by scan, running-low alerts and reorders',
        module: 'shop',
        tip: 'Count stock in minutes with your phone camera, and never run out of best sellers.',
      },
      {
        label: 'Shipping (Bob Go, Pargo)',
        module: 'shipping',
        tip: 'Deliver anywhere in SA at live courier rates, with tracking sent to the customer.',
      },
      {
        label: 'Memberships, vouchers and session packs',
        module: 'memberships',
        tip: 'Money in every month, paid up front — steadier income, less chasing.',
      },
      {
        label: 'Coupons and specials',
        module: 'marketing',
        tip: 'Fill quiet days with a special for the customers most likely to come.',
      },
    ],
  },
  {
    key: 'marketing',
    name: 'Marketing',
    rows: [
      {
        label: 'Share kit (QR posters, links)',
        module: 'website',
        tip: 'Your booking link everywhere: in-store poster, WhatsApp status, Instagram bio.',
      },
      {
        label: 'Email and SMS campaigns',
        module: 'marketing',
        tip: 'Reach all your customers in one go — only those who said yes.',
      },
      {
        label: 'Social media calendar by AI',
        module: 'social',
        tip: 'A month of posts in your voice — stay visible without the daily effort.',
      },
    ],
  },
  {
    key: 'money',
    name: 'Money',
    rows: [
      {
        label: 'Card, EFT, mobile money and QR to your own account',
        tip: 'Customers pay you directly the way they like to pay. WURK takes 0% of your sales.',
      },
      {
        label: 'Cash recorded, with VAT slips',
        tip: 'Every cash sale accounted for, with slips customers and SARS accept.',
      },
      {
        label: 'Invoices, who owes me and cash-up',
        module: 'money',
        tip: 'Know what’s owed and where every rand went at closing time.',
      },
      {
        label: 'Expenses, profit, tax and VAT dates',
        module: 'money',
        tip: 'See your real profit and never miss a SARS deadline.',
      },
      {
        label: 'Funding from partners',
        tip: 'Your WURK records help you get funding to grow — with your consent.',
      },
    ],
  },
  {
    key: 'team',
    name: 'Team and branches',
    rows: [
      {
        label: 'Unlimited staff, each with their own diary',
        value: (p) => (p.staff_limit > 0 ? `${p.staff_limit}` : 'Unlimited'),
        tip: 'Add your whole team at no extra cost.',
      },
      {
        label: 'Two-step sign-in for your team',
        tip: 'Your business stays safe even if a password leaks.',
      },
      {
        label: 'Shifts, clock-in, earnings and payslips',
        module: 'shifts',
        tip: 'A roster built from your bookings, and pay and commission worked out for you.',
      },
      {
        label: 'Branches',
        value: (p) => `${p.multi_branch ? p.max_branches : 1}`,
        tip: 'Run every branch from one login, with one customer list.',
      },
    ],
  },
  {
    key: 'insight',
    name: 'Insight',
    rows: [
      {
        label: 'Reports (sales, bookings, customers)',
        module: 'reports',
        tip: 'See what’s working and what isn’t at a glance.',
      },
      {
        label: '“Needs you now” and a weekly “How did I do?”',
        tip: 'The few things that need you every morning, and your week in one message.',
      },
      {
        label: 'Weekly coach and prices near you',
        tip: 'One clear tip a week from your own numbers, and how your prices compare locally.',
      },
    ],
  },
  {
    key: 'health',
    name: 'For health practices',
    rows: [
      {
        label: 'Patient records (encrypted, every view logged)',
        module: 'patient-records',
        tip: 'Patient files kept safely, with every access logged — as health law requires.',
      },
    ],
  },
  {
    key: 'trust',
    name: 'Trust and your data',
    rows: [
      {
        label: 'Hosted in South Africa, POPIA compliant',
        tip: 'Your customers’ data stays in SA, handled the way the law requires.',
      },
      {
        label: 'Tamper-proof activity log',
        tip: 'See who changed what and when — nothing can be quietly edited.',
      },
      {
        label: 'Customer data requests and “recently deleted”',
        tip: 'Answer “what do you hold about me?” in a few clicks, and undo a mistaken delete.',
      },
      {
        label: 'Download all your data, any time',
        tip: 'Your data is always yours to take with you.',
      },
      {
        label: 'Works offline in load-shedding, catches up later',
        tip: 'Keep working when the signal or power drops — nothing is lost.',
      },
    ],
  },
  {
    key: 'account',
    name: 'Your plan',
    rows: [
      {
        label: 'Storage',
        value: (p) => (p.storage_mb ? gb(p.storage_mb) : null),
        tip: 'Room for your photos, videos and documents.',
      },
      {
        label: 'Free trial',
        value: (p) => (p.trial_days > 0 ? `${p.trial_days} days` : null),
        tip: 'Try everything before you pay.',
      },
      {
        label: 'Help centre with short videos, and support in the app',
        tip: 'Get unstuck in minutes, without waiting on hold.',
      },
    ],
  },
];

/** What a package gets for a row: true / false, or a value to show. */
export function cell(row: FeatureRow, p: SalePackage): boolean | string {
  if (row.value) {
    const v = row.value(p);
    return v === null ? false : v;
  }
  return row.module === undefined || p.modules.includes(row.module);
}
