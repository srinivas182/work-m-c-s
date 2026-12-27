import {
  BadgeCheck,
  CalendarCheck,
  Clock,
  Heart,
  MapPin,
  ShieldCheck,
  Sparkles,
  Star,
  Users,
} from 'lucide-react';
import { createElement, type SVGProps } from 'react';
import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, Section, SignatureHeading } from './shared';

/**
 * Trade icons (Sprint 41), drawn from Lucide's shapes (ISC licence) and kept as plain shape data: 18 Lucide modules
 * pushed the template preview over the data budget. Each shape is [element, attributes], fixed here in code.
 */
type Shape = [string, Record<string, string>];
const TRADE_SHAPES: Record<string, Shape[]> = {
  scissors: [
    ['circle', { cx: '6', cy: '6', r: '3' }],
    ['path', { d: 'M8.12 8.12 12 12' }],
    ['path', { d: 'M20 4 8.12 15.88' }],
    ['circle', { cx: '6', cy: '18', r: '3' }],
    ['path', { d: 'M14.8 14.8 20 20' }],
  ],
  gem: [
    ['path', { d: 'M10.5 3 8 9l4 13 4-13-2.5-6' }],
    [
      'path',
      {
        d: 'M17 3a2 2 0 0 1 1.6.8l3 4a2 2 0 0 1 .013 2.382l-7.99 10.986a2 2 0 0 1-3.247 0l-7.99-10.986A2 2 0 0 1 2.4 7.8l2.998-3.997A2 2 0 0 1 7 3z',
      },
    ],
    ['path', { d: 'M2 9h20' }],
  ],
  camera: [
    [
      'path',
      {
        d: 'M13.997 4a2 2 0 0 1 1.76 1.05l.486.9A2 2 0 0 0 18.003 7H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h1.997a2 2 0 0 0 1.759-1.048l.489-.904A2 2 0 0 1 10.004 4z',
      },
    ],
    ['circle', { cx: '12', cy: '13', r: '3' }],
  ],
  gift: [
    ['path', { d: 'M12 7v14' }],
    ['path', { d: 'M20 11v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8' }],
    ['path', { d: 'M7.5 7a1 1 0 0 1 0-5A4.8 8 0 0 1 12 7a4.8 8 0 0 1 4.5-5 1 1 0 0 1 0 5' }],
    ['rect', { x: '3', y: '7', width: '18', height: '4', rx: '1' }],
  ],
  message: [
    [
      'path',
      {
        d: 'M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719',
      },
    ],
  ],
  wallet: [
    [
      'path',
      {
        d: 'M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1',
      },
    ],
    ['path', { d: 'M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4' }],
  ],
  droplets: [
    [
      'path',
      {
        d: 'M7 16.3c2.2 0 4-1.83 4-4.05 0-1.16-.57-2.26-1.71-3.19S7.29 6.75 7 5.3c-.29 1.45-1.14 2.84-2.29 3.76S3 11.1 3 12.25c0 2.22 1.8 4.05 4 4.05z',
      },
    ],
    [
      'path',
      {
        d: 'M12.56 6.6A10.97 10.97 0 0 0 14 3.02c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a6.98 6.98 0 0 1-11.91 4.97',
      },
    ],
  ],
  leaf: [
    [
      'path',
      {
        d: 'M11 20a10 10 0 0010-10 25.9 25.9 0 00-1.04-7.281 1 1 0 00-1.755-.325C15.833 5.5 13 5.5 9.8 6.1A7 7 0 0011 20',
      },
    ],
    ['path', { d: 'M2 21a5 5 0 012.911-4.544C7.613 15.212 8.351 15.24 11 13' }],
  ],
  flower: [
    [
      'path',
      {
        d: 'M12 5a3 3 0 1 1 3 3m-3-3a3 3 0 1 0-3 3m3-3v1M9 8a3 3 0 1 0 3 3M9 8h1m5 0a3 3 0 1 1-3 3m3-3h-1m-2 3v-1',
      },
    ],
    ['circle', { cx: '12', cy: '8', r: '2' }],
    ['path', { d: 'M12 10v12' }],
    ['path', { d: 'M12 22c4.2 0 7-1.667 7-5-4.2 0-7 1.667-7 5Z' }],
    ['path', { d: 'M12 22c-4.2 0-7-1.667-7-5 4.2 0 7 1.667 7 5Z' }],
  ],
  hand: [
    ['path', { d: 'M18 11V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2' }],
    ['path', { d: 'M14 10V4a2 2 0 0 0-2-2a2 2 0 0 0-2 2v2' }],
    ['path', { d: 'M10 10.5V6a2 2 0 0 0-2-2a2 2 0 0 0-2 2v8' }],
    [
      'path',
      {
        d: 'M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15',
      },
    ],
  ],
  eye: [
    [
      'path',
      {
        d: 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0',
      },
    ],
    ['circle', { cx: '12', cy: '12', r: '3' }],
  ],
  palette: [
    [
      'path',
      {
        d: 'M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z',
      },
    ],
    ['circle', { cx: '13.5', cy: '6.5', r: '.5', fill: 'currentColor' }],
    ['circle', { cx: '17.5', cy: '10.5', r: '.5', fill: 'currentColor' }],
    ['circle', { cx: '6.5', cy: '12.5', r: '.5', fill: 'currentColor' }],
    ['circle', { cx: '8.5', cy: '7.5', r: '.5', fill: 'currentColor' }],
  ],
  smile: [
    ['path', { d: 'M15 10V9' }],
    ['path', { d: 'M16.472 15a6 6 0 01-8.943 0' }],
    ['path', { d: 'M9 10V9' }],
    ['circle', { cx: '12', cy: '12', r: '10' }],
  ],
  award: [
    [
      'path',
      {
        d: 'm15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526',
      },
    ],
    ['circle', { cx: '12', cy: '8', r: '6' }],
  ],
  home: [
    ['path', { d: 'M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8' }],
    [
      'path',
      {
        d: 'M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
      },
    ],
  ],
  car: [
    [
      'path',
      {
        d: 'M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2',
      },
    ],
    ['circle', { cx: '7', cy: '17', r: '2' }],
    ['path', { d: 'M9 17h6' }],
    ['circle', { cx: '17', cy: '17', r: '2' }],
  ],
  truck: [
    ['path', { d: 'M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2' }],
    ['path', { d: 'M15 18H9' }],
    [
      'path',
      { d: 'M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14' },
    ],
    ['circle', { cx: '17', cy: '18', r: '2' }],
    ['circle', { cx: '7', cy: '18', r: '2' }],
  ],
  phone: [
    [
      'path',
      {
        d: 'M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384',
      },
    ],
  ],
};

function trade(name: keyof typeof TRADE_SHAPES) {
  const Icon = (props: SVGProps<SVGSVGElement>) => (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      strokeLinecap="round"
      strokeLinejoin="round"
      {...props}
    >
      {(TRADE_SHAPES[name] ?? []).map(([tag, attrs], i) =>
        createElement(tag, { key: i, ...attrs }),
      )}
    </svg>
  );
  Icon.displayName = `TradeIcon(${name})`;
  return Icon;
}

const ICONS = {
  sparkles: Sparkles,
  heart: Heart,
  shield: ShieldCheck,
  clock: Clock,
  calendar: CalendarCheck,
  star: Star,
  users: Users,
  pin: MapPin,
  check: BadgeCheck,
  scissors: trade('scissors'),
  gem: trade('gem'),
  camera: trade('camera'),
  gift: trade('gift'),
  message: trade('message'),
  wallet: trade('wallet'),
  droplets: trade('droplets'),
  leaf: trade('leaf'),
  flower: trade('flower'),
  hand: trade('hand'),
  eye: trade('eye'),
  palette: trade('palette'),
  smile: trade('smile'),
  award: trade('award'),
  home: trade('home'),
  car: trade('car'),
  truck: trade('truck'),
  phone: trade('phone'),
} as const;
type IconName = keyof typeof ICONS;

export interface FeatureGridProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  items: { icon: IconName; title: string; text: string }[];
  /** Signature (Sprint 43): numbered reasons under hairlines instead of icon tiles. */
  layout?: 'icons' | 'numbered';
  kicker?: string;
}

export const FeatureGrid: BlockDefinition<FeatureGridProps> = {
  type: 'FeatureGrid',
  version: 1,
  label: 'Why choose us',
  description: 'Three to six reasons customers pick you, each with an icon.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', multiline: true, max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'icons', label: 'With icons' },
        { value: 'numbered', label: 'Numbered (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    items: {
      kind: 'list',
      label: 'Reasons',
      max: 6,
      item: {
        icon: {
          kind: 'select',
          label: 'Icon',
          options: (Object.keys(ICONS) as IconName[]).map((k) => ({ value: k, label: k })),
        },
        title: { kind: 'text', inline: true, label: 'Title', max: 40 },
        text: { kind: 'text', inline: true, label: 'Text', multiline: true, max: 160 },
      },
    },
  },
  isEmpty: (p) => p.items.length === 0,
  defaults: {
    heading: 'Why customers choose us',
    intro: '',
    items: [],
    layout: 'icons',
    kicker: '',
  },
  render: (p, site) =>
    p.layout === 'numbered' && p.items.length > 0 ? (
      <Section>
        <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
          {p.heading}
        </SignatureHeading>
        <ol
          className={`mt-14 grid gap-x-12 gap-y-12 sm:grid-cols-2 ${p.items.length === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3'}`}
        >
          {p.items.map((item, i) => (
            <li key={i} className="border-t border-[var(--s-fg)]/20 pt-7">
              <span aria-hidden className="s-numeral text-[var(--s-brand-text)]">
                {String(i + 1).padStart(2, '0')}
              </span>
              <h3 className="s-card-title mt-4">{item.title}</h3>
              <p className="mt-3 leading-relaxed text-[var(--s-fg-muted)]">{item.text}</p>
            </li>
          ))}
        </ol>
      </Section>
    ) : (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.items.length === 0 ? (
          <div className="mt-10">
            <EmptyHint editing={site.editing}>
              Add three to six reasons customers choose you.
            </EmptyHint>
          </div>
        ) : (
          <ul
            className={`mt-12 grid gap-x-10 gap-y-12 sm:grid-cols-2 ${p.items.length === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3'}`}
          >
            {p.items.map((item, i) => {
              const Icon = ICONS[item.icon] ?? Sparkles;
              return (
                <li key={i}>
                  <span className="grid size-12 place-items-center rounded-[var(--s-radius)] bg-[var(--s-brand-soft)] text-[var(--s-brand-text)]">
                    <Icon className="size-6" aria-hidden />
                  </span>
                  <h3 className="mt-5 text-lg font-semibold">{item.title}</h3>
                  <p className="mt-2 leading-relaxed text-[var(--s-fg-muted)]">{item.text}</p>
                </li>
              );
            })}
          </ul>
        )}
      </Section>
    ),
};
