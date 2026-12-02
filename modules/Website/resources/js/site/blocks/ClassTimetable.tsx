import type { BlockDefinition } from '../types';
import { EmptyHint, Heading, Section, SignatureHeading } from './shared';

const DAYS = [
  'Monday',
  'Tuesday',
  'Wednesday',
  'Thursday',
  'Friday',
  'Saturday',
  'Sunday',
] as const;

export interface TimetableClass {
  day: (typeof DAYS)[number];
  start: string;
  end: string;
  name: string;
  instructor: string;
  level: string;
}

export interface ClassTimetableProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  classes: TimetableClass[];
  note: string;
  bookLabel: string;
  bookHref: string;
  /** Sprint 44 (Signature): `agenda` — the week as a printed programme, a day per row, the times set large. */
  layout?: 'grid' | 'agenda';
  kicker?: string;
}

/** Signature — agenda: each day with classes, its sessions in ruled rows (time, class, teacher, level). */
function Agenda({
  p,
  days,
}: {
  p: ClassTimetableProps;
  days: { day: string; classes: TimetableClass[] }[];
}) {
  return (
    <>
      <ol className="mt-14 border-t border-[var(--s-border)]">
        {days.map(({ day, classes }) => (
          <li
            key={day}
            className="grid gap-4 border-b border-[var(--s-border)] py-8 lg:grid-cols-[220px_1fr] lg:gap-10"
          >
            <h3 className="s-card-title">{day}</h3>
            <ul className="grid gap-5">
              {classes.map((c, i) => (
                <li
                  key={i}
                  className="grid grid-cols-[5.5rem_1fr] items-baseline gap-x-5 gap-y-1 sm:grid-cols-[7rem_1fr_auto]"
                >
                  <span className="s-menu-price">
                    {c.start}
                    {c.end && (
                      <span className="block text-sm font-normal text-[var(--s-fg-muted)]">
                        to {c.end}
                      </span>
                    )}
                  </span>
                  <span>
                    <span className="s-menu-name block">{c.name}</span>
                    {c.instructor && (
                      <span className="text-[var(--s-fg-muted)]">with {c.instructor}</span>
                    )}
                  </span>
                  {c.level && (
                    <span className="col-start-2 w-fit rounded-full border border-[var(--s-border)] px-3 py-1 text-xs font-semibold tracking-wide uppercase sm:col-start-auto">
                      {c.level}
                    </span>
                  )}
                </li>
              ))}
            </ul>
          </li>
        ))}
      </ol>
      {p.note && <p className="pt-6 text-[var(--s-fg-muted)]">{p.note}</p>}
    </>
  );
}

function ClassCard({ c }: { c: TimetableClass }) {
  return (
    <li className="rounded-[var(--s-radius)] border border-[var(--s-border)] bg-[var(--s-bg)] p-3">
      <span className="block text-sm font-semibold text-[var(--s-brand-text)] tabular-nums">
        {c.start}
        {c.end ? `–${c.end}` : ''}
      </span>
      <span className="block font-semibold">{c.name}</span>
      {(c.instructor || c.level) && (
        <span className="block text-sm text-[var(--s-fg-muted)]">
          {c.instructor}
          {c.instructor && c.level ? ' · ' : ''}
          {c.level}
        </span>
      )}
    </li>
  );
}

export const ClassTimetable: BlockDefinition<ClassTimetableProps> = {
  type: 'ClassTimetable',
  version: 1,
  label: 'Class timetable',
  description: 'Your weekly classes. Bookable once Appointments is switched on.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    classes: {
      kind: 'list',
      label: 'Classes',
      max: 60,
      item: {
        day: { kind: 'select', label: 'Day', options: DAYS.map((d) => ({ value: d, label: d })) },
        start: { kind: 'text', label: 'Starts (e.g. 06:00)', max: 5 },
        end: { kind: 'text', label: 'Ends (e.g. 07:00)', max: 5 },
        name: { kind: 'text', inline: true, label: 'Class', max: 40 },
        instructor: { kind: 'text', inline: true, label: 'Instructor', max: 40 },
        level: {
          kind: 'select',
          label: 'Level',
          options: ['All levels', 'Beginner', 'Intermediate', 'Advanced'].map((l) => ({
            value: l,
            label: l,
          })),
        },
      },
    },
    note: { kind: 'text', inline: true, label: 'Note (e.g. public holiday times)', max: 160 },
    bookLabel: { kind: 'text', label: 'Booking button text', max: 30 }, // panel only: the button is hidden until it has a link
    bookHref: { kind: 'link', label: 'Booking button goes to (leave empty to hide it)' },
    layout: {
      kind: 'select',
      label: 'Look',
      options: [
        { value: 'grid', label: 'The week at a glance' },
        { value: 'agenda', label: 'A printed programme, a day per row (Signature)' },
      ],
    },
    kicker: { kind: 'text', label: 'Small line above the heading', max: 48 },
  },
  isEmpty: (p) => p.classes.length === 0,
  defaults: {
    heading: 'Class timetable',
    intro: '',
    classes: [],
    note: '',
    bookLabel: 'Book a place',
    bookHref: '',
    layout: 'grid',
    kicker: '',
  },
  render: (p, site) => {
    const byDay = DAYS.map((day) => ({
      day,
      classes: p.classes
        .filter((c) => c.day === day)
        .sort((a, b) => String(a.start).localeCompare(String(b.start))),
    }));
    if (p.layout === 'agenda' && p.classes.length > 0) {
      return (
        <Section>
          <SignatureHeading kicker={p.kicker} intro={p.intro} align="split">
            {p.heading}
          </SignatureHeading>
          <Agenda p={p} days={byDay.filter((d) => d.classes.length > 0)} />
          {p.bookHref && (
            <a
              href={site.editing ? undefined : p.bookHref}
              className="s-btn mt-10 inline-flex min-h-13 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-8 font-semibold text-[var(--s-on-brand)]"
            >
              {p.bookLabel || 'Book a place'}
            </a>
          )}
        </Section>
      );
    }
    return (
      <Section tone="surface">
        <Heading intro={p.intro}>{p.heading}</Heading>
        {p.classes.length === 0 ? (
          <div className="mt-8">
            <EmptyHint editing={site.editing}>Add your weekly classes.</EmptyHint>
          </div>
        ) : (
          <>
            {/* Desktop: the whole week at a glance. */}
            <div className="mt-10 hidden grid-cols-7 gap-3 lg:grid">
              {byDay.map(({ day, classes }) => (
                <div key={day}>
                  <h3 className="mb-3 text-sm font-semibold tracking-wide text-[var(--s-fg-muted)] uppercase">
                    {day.slice(0, 3)}
                  </h3>
                  <ul className="grid gap-2">
                    {classes.map((c, i) => (
                      <ClassCard key={i} c={c} />
                    ))}
                  </ul>
                </div>
              ))}
            </div>
            {/* Phones: only days with classes, one after another. */}
            <div className="mt-8 grid gap-6 lg:hidden">
              {byDay
                .filter((d) => d.classes.length > 0)
                .map(({ day, classes }) => (
                  <div key={day}>
                    <h3 className="mb-2 font-semibold">{day}</h3>
                    <ul className="grid gap-2">
                      {classes.map((c, i) => (
                        <ClassCard key={i} c={c} />
                      ))}
                    </ul>
                  </div>
                ))}
            </div>
          </>
        )}
        {p.note && <p className="mt-6 text-[var(--s-fg-muted)]">{p.note}</p>}
        {p.bookHref && p.classes.length > 0 && (
          <a
            href={p.bookHref}
            className="s-btn mt-6 inline-flex min-h-11 items-center rounded-[var(--s-radius)] bg-[var(--s-brand)] px-6 font-semibold text-[var(--s-on-brand)]"
          >
            {p.bookLabel || 'Book a place'}
          </a>
        )}
      </Section>
    );
  },
};
