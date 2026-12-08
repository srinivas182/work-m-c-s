import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/design-system/components/button';
import { Dialog, DialogContent } from '@/design-system/components/dialog';
import { __ } from '@/i18n';

interface Notice {
  id: string;
  kind: string;
  title: string;
  body: string;
}

/**
 * Sprint 102: thank-you pop-ups for owners' ideas — answered, planned, live, credits paid. Shown once to each person in
 * the business's back office (owner and staff); closing it marks it read for that person only.
 */
export function IdeaNotices() {
  const { props } = usePage<{ notices?: { items: Notice[]; read_url: string } | null }>();
  const items = props.notices?.items ?? [];
  const [closed, setClosed] = useState<string[]>([]);
  const notice = items.find((n) => !closed.includes(n.id));
  const readUrl = props.notices?.read_url;
  if (!notice || !readUrl) return null;

  const read = () => {
    setClosed((c) => [...c, notice.id]);
    router.post(`${readUrl}/${notice.id}/read`, {}, { preserveScroll: true, preserveState: true });
  };
  const emoji = notice.kind === 'rewarded' ? '🎁' : notice.kind === 'live' ? '🎉' : '💡';

  return (
    <Dialog open onOpenChange={(open) => !open && read()}>
      <DialogContent title={`${emoji} ${notice.title}`} description={__('Ideas for WURK')}>
        <p className="whitespace-pre-line">{notice.body}</p>
        <div className="mt-5 flex flex-wrap justify-end gap-2">
          {notice.kind === 'rewarded' && (
            <Button variant="secondary" asChild>
              <a href={`${readUrl.replace(/\/ideas\/notices$/, '')}/credits`} onClick={read}>
                {__('See my credits')}
              </a>
            </Button>
          )}
          <Button onClick={read}>{__('Thank you')}</Button>
        </div>
      </DialogContent>
    </Dialog>
  );
}
export default IdeaNotices;
