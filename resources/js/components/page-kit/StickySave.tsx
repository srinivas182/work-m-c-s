import { Button } from '@/design-system/components/button';
import { __ } from '@/i18n';

/**
 * The Save button of a long form, kept in view at the bottom of the screen so nobody has
 * to scroll back to find it. Says when there are changes that aren't saved yet.
 */
export function StickySave({
  label,
  processing,
  dirty,
  disabled,
}: {
  label: string;
  processing?: boolean;
  dirty?: boolean;
  disabled?: boolean;
}) {
  return (
    <div className="border-border bg-canvas/90 supports-[backdrop-filter]:bg-canvas/75 sticky bottom-0 z-20 -mx-1 flex flex-wrap items-center gap-3 border-t px-1 py-3 backdrop-blur">
      <Button type="submit" loading={processing} disabled={disabled}>
        {label}
      </Button>
      {dirty && (
        <span role="status" className="text-fg-muted text-sm">
          {__('You have changes that aren’t saved yet.')}
        </span>
      )}
    </div>
  );
}
