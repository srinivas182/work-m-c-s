import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Skeleton } from '@/design-system/components/feedback';
import { __ } from '@/i18n';

/**
 * Sprint 128.4: when a page takes more than a moment to open, its shape shows straight away — a heading, a row of
 * numbers and a list — instead of the old page sitting there looking stuck. Only for opening another page, not for
 * saving, filtering in place or refreshing a part of the page.
 */
export function usePageLoading(): boolean {
  const [loading, setLoading] = useState(false);
  useEffect(() => {
    let timer: number | undefined;
    const offStart = router.on('start', (e) => {
      const v = e.detail.visit;
      if (v.method !== 'get' || v.preserveState === true || (v.only?.length ?? 0) > 0) return;
      timer = window.setTimeout(() => setLoading(true), 300);
    });
    const offFinish = router.on('finish', () => {
      window.clearTimeout(timer);
      setLoading(false);
    });
    return () => {
      offStart();
      offFinish();
      window.clearTimeout(timer);
    };
  }, []);
  return loading;
}

export function PageSkeleton() {
  return (
    <div className="grid gap-6" role="status" aria-live="polite">
      <span className="sr-only">{__('Loading…')}</span>
      <div className="grid gap-2">
        <Skeleton className="h-8 w-64 max-w-full" />
        <Skeleton className="h-4 w-96 max-w-full" />
      </div>
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[0, 1, 2, 3].map((i) => (
          <Skeleton key={i} className="h-24" />
        ))}
      </div>
      <div className="grid gap-2">
        {[0, 1, 2, 3, 4, 5].map((i) => (
          <Skeleton key={i} className="h-14" />
        ))}
      </div>
    </div>
  );
}
