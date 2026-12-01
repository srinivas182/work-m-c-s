/** One block of an article in WURK's plain-text format (Sprint 32: ArticleText on the server). */
export type ArticleBlock =
  | { type: 'heading'; text: string }
  | { type: 'paragraph'; text: string }
  | { type: 'list'; items: string[] };

/** Parses the plain-text format in the browser (for previews while editing): "## " headings, blank-line paragraphs, "- " lists. */
export function articleBlocks(text: string): ArticleBlock[] {
  const out: ArticleBlock[] = [];
  for (const chunk of text.replace(/\r\n?/g, '\n').split(/\n\s*\n/)) {
    let lines = chunk
      .split('\n')
      .map((l) => l.trim())
      .filter(Boolean);
    const first = lines[0];
    if (first === undefined) continue;
    if (first.startsWith('## ')) {
      out.push({ type: 'heading', text: first.slice(3).trim() });
      lines = lines.slice(1);
      if (lines.length === 0) continue;
    }
    if (lines.every((l) => l.startsWith('- ')))
      out.push({ type: 'list', items: lines.map((l) => l.slice(2).trim()) });
    else out.push({ type: 'paragraph', text: lines.join(' ') });
  }
  return out;
}

/** Shows an article as text (never as HTML), with the heading level the page needs. */
export function ArticleBody({
  blocks,
  headingClass = 'mt-10 text-2xl font-bold',
}: {
  blocks: ArticleBlock[];
  headingClass?: string;
}) {
  return (
    <>
      {blocks.map((b, i) =>
        b.type === 'heading' ? (
          <h2 key={i} className={headingClass}>
            {b.text}
          </h2>
        ) : b.type === 'list' ? (
          <ul key={i} className="mt-4 list-disc space-y-2 pl-6">
            {b.items.map((item, j) => (
              <li key={j}>{item}</li>
            ))}
          </ul>
        ) : (
          <p key={i} className="mt-4 leading-relaxed">
            {b.text}
          </p>
        ),
      )}
    </>
  );
}
