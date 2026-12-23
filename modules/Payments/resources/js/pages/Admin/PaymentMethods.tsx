import { Head } from '@inertiajs/react';
import { PageHeader } from '@/design-system/components/feedback';
import { JumpNav } from '@/components/page-kit/JumpNav';
import { KeyNumbers } from '@/components/page-kit/KeyNumbers';
import AppShell from '@/layouts/AppShell';
import { type Method, MethodCard } from '../../components/MethodCard';
import { __ } from '@/i18n';

export default function PaymentMethods({ methods }: { methods: Method[] }) {
  const base = window.location.pathname.replace(/\/$/, '');
  return (
    <AppShell title={__('Payment methods')}>
      <Head title={__('Payment methods')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Payment methods')}
          description={__(
            'Which methods businesses may offer, and WURK’s own accounts for businesses paying WURK. Automatic monthly card charges and DebiCheck are set under Providers.',
          )}
        />
        {/* 126.1: the whole picture first, each method one tap away. */}
        <KeyNumbers
          items={[
            {
              label: __('Businesses may offer'),
              value: String(methods.filter((m) => m.available).length),
              hint: __('of :n methods', { n: methods.length }),
            },
            {
              label: __('WURK takes payments with'),
              value: String(methods.filter((m) => m.wurk?.active).length),
              hint: methods
                .filter((m) => m.wurk?.active)
                .map((m) => `${m.name}${m.wurk?.mode === 'test' ? ` (${__('test')})` : ''}`)
                .join(', '),
            },
          ]}
        />
        <JumpNav items={methods.map((m) => [`method-${m.provider}`, m.name])} />
        {methods.map((m) => (
          <div key={m.provider} id={`method-${m.provider}`} className="scroll-mt-32">
            <MethodCard m={m} base={base} admin />
          </div>
        ))}
      </div>
    </AppShell>
  );
}
