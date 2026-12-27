import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, Section, photoSrcSet, SignatureHeading } from './shared';

export interface TeamProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  people: { name: string; role: string; bio: string; photo: string }[];
  /** Signature (Sprint 43): tall portraits with the name over the photo. */
  layout?: 'grid' | 'portraits';
  kicker?: string;
}

export const Team: BlockDefinition<TeamProps> = {
  type: 'Team',
  version: 1,
  label: 'Team',
  description: 'The people customers will meet.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'grid', label: 'Photo cards' },
        { value: 'portraits', label: 'Tall portraits (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
    people: {
      kind: 'list',
      label: 'People',
      max: 12,
      item: {
        name: { kind: 'text', label: 'Name', max: 60 },
        role: { kind: 'text', inline: true, label: 'Role', max: 60 },
        bio: { kind: 'text', inline: true, label: 'Short bio', multiline: true, max: 240 },
        photo: { kind: 'image', label: 'Photo' },
      },
    },
  },
  isEmpty: (p) => p.people.length === 0,
  defaults: { heading: 'Meet the team', intro: '', people: [], layout: 'grid', kicker: '' },
  render: (p, site) =>
    p.layout === 'portraits' && p.people.length > 0 ? (
      <Section>
        <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
          {p.heading}
        </SignatureHeading>
        <ul
          className={`mt-14 grid gap-x-6 gap-y-12 sm:grid-cols-2 ${p.people.length === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3'}`}
        >
          {p.people.map((m, i) => (
            <li key={i}>
              <div className="s-zoom relative overflow-hidden rounded-[var(--s-radius)] bg-[var(--s-surface-2)]">
                {m.photo ? (
                  <img
                    src={m.photo}
                    srcSet={photoSrcSet(m.photo)}
                    sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 90vw"
                    alt=""
                    loading="lazy"
                    className="aspect-[3/4] w-full object-cover object-[center_22%]"
                  />
                ) : (
                  <div
                    aria-hidden
                    className="s-display grid aspect-[3/4] place-items-center text-[var(--s-brand-text)]"
                  >
                    {m.name.trim().charAt(0).toUpperCase()}
                  </div>
                )}
                <div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-6 pt-20 text-white">
                  {m.role && <p className="s-kicker text-white/80">{m.role}</p>}
                  <h3 className="s-card-title mt-2">{m.name}</h3>
                </div>
              </div>
              {m.bio && <p className="mt-5 leading-relaxed text-[var(--s-fg-muted)]">{m.bio}</p>}
            </li>
          ))}
        </ul>
      </Section>
    ) : (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.people.length === 0 ? (
          <div className="mt-10">
            <EmptyHint editing={site.editing}>Add the people customers will meet.</EmptyHint>
          </div>
        ) : (
          <ul
            className={`mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2 ${p.people.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4'}`}
          >
            {p.people.map((m, i) => (
              <li key={i}>
                {m.photo ? (
                  <img
                    src={m.photo}
                    srcSet={photoSrcSet(m.photo)}
                    sizes="(min-width: 768px) 25vw, 50vw"
                    alt=""
                    loading="lazy"
                    className="aspect-[4/5] w-full rounded-[var(--s-radius)] object-cover"
                  />
                ) : (
                  <div
                    aria-hidden
                    className="grid aspect-[4/5] w-full place-items-center rounded-[var(--s-radius)] bg-[var(--s-brand-soft)] font-[family-name:var(--s-font-display)] text-5xl font-bold text-[var(--s-brand-text)]"
                  >
                    {m.name.trim().charAt(0).toUpperCase()}
                  </div>
                )}
                <h3 className="mt-5 text-lg font-semibold">{m.name}</h3>
                {m.role && <p className="text-[var(--s-brand-text)]">{m.role}</p>}
                {m.bio && (
                  <p className="mt-2 text-[15px] leading-relaxed text-[var(--s-fg-muted)]">
                    {m.bio}
                  </p>
                )}
              </li>
            ))}
          </ul>
        )}
      </Section>
    ),
};
