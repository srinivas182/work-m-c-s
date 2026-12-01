import type { BlockDefinition, SiteContext } from '../types';
import { EmptyHint, Heading, Section } from './shared';

export interface LatestPostsProps extends Record<string, unknown> {
  heading: string;
  intro: string;
  limit: string;
}

/** Shown only in the editor and template previews, so the section still looks right. */
const SAMPLE: NonNullable<SiteContext['posts']> = [
  {
    title: 'Your newest post',
    path: '#',
    excerpt: 'Posts you publish appear here, newest first.',
    date: null,
  },
  {
    title: 'An earlier post',
    path: '#',
    excerpt: 'WURK AI can write one for you every week — you check it first.',
    date: null,
  },
];

const when = (iso: string) =>
  new Date(iso).toLocaleDateString('en-ZA', { day: 'numeric', month: 'long', year: 'numeric' });

/** Latest posts (Sprint 32): the business's posts, newest first, kept up to date when one is published. */
export const LatestPosts: BlockDefinition<LatestPostsProps> = {
  type: 'LatestPosts',
  version: 1,
  label: 'Latest posts',
  description: 'Your newest posts, with a link to each — updated by itself when you publish one.',
  fields: {
    heading: { kind: 'text', inline: true, label: 'Heading', max: 60 },
    intro: { kind: 'text', inline: true, label: 'Introduction', max: 200 },
    limit: {
      kind: 'select',
      label: 'How many to show',
      options: [3, 6, 12].map((n) => ({ value: `up-to-${n}`, label: `Up to ${n}` })),
    },
  },
  defaults: { heading: 'Latest posts', intro: '', limit: 'up-to-3' },
  render: (p, site) => {
    const posts = site.posts ?? (site.editing || site.posts === undefined ? SAMPLE : []);
    if (posts.length === 0) {
      return site.editing ? (
        <Section>
          <Heading intro={p.intro}>{p.heading}</Heading>
          <EmptyHint editing>Posts you publish appear here, newest first.</EmptyHint>
        </Section>
      ) : null;
    }
    return (
      <Section>
        <Heading intro={p.intro}>{p.heading}</Heading>
        <ul className="mt-8 grid gap-4 md:grid-cols-3">
          {posts.slice(0, Number(p.limit.replace('up-to-', '')) || 3).map((post, i) => (
            <li
              key={i}
              className="grid content-start gap-2 rounded-[var(--s-radius)] bg-[var(--s-surface)] p-6"
            >
              {post.date && <p className="text-sm text-[var(--s-fg-muted)]">{when(post.date)}</p>}
              <a href={post.path} className="text-lg font-semibold hover:underline">
                {post.title}
              </a>
              {post.excerpt && (
                <p className="leading-relaxed text-[var(--s-fg-muted)]">{post.excerpt}</p>
              )}
            </li>
          ))}
        </ul>
      </Section>
    );
  },
};
