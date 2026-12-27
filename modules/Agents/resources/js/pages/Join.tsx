import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/design-system/components/button';
import { Field } from '@/design-system/components/field';
import { Input } from '@/design-system/components/input';
import { OtpInput } from '@/design-system/components/otp-input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import { __ } from '@/i18n';

interface Props {
  sponsor: { name: string } | null;
  signedIn: boolean;
  step: 'details' | 'verify';
  masked: { email: string; phone: string } | null;
  confirmed: { email: boolean; phone: boolean };
  dialCodes: [string, string, string][];
  approval: boolean;
  testCode: string | null;
}

/**
 * Become a WURK agent (Sprint 132): from the public join link or an agent's recruit link. Signed in: one tap.
 * Otherwise an email and a mobile number, each confirmed with a code (like sign-up), and a password.
 */
export default function Join(props: Props) {
  return (
    <div data-theme="light" className="min-h-dvh bg-[#FFFBF5] text-[#1A1433]">
      <Head title={__('Become a WURK agent')}>
        <meta
          head-key="description"
          name="description"
          content="Earn with WURK: help South African businesses get online and earn commission every month they stay, plus on the team you build."
        />
      </Head>
      <main className="mx-auto grid max-w-5xl gap-10 px-5 py-10 sm:px-8 lg:grid-cols-[1fr_1.1fr] lg:py-16">
        <div>
          <a href="/" className="font-display text-xl font-bold">
            WURK
          </a>
          <h1 className="font-display mt-8 text-4xl font-extrabold tracking-[-0.03em] sm:text-5xl">
            {__('Earn with WURK')}
          </h1>
          {props.sponsor && (
            <p className="mt-4 inline-block rounded-full bg-[#EEE9FF] px-4 py-2 text-sm font-semibold text-[#4F2BD8]">
              {__(':name invited you to join their team', { name: props.sponsor.name })}
            </p>
          )}
          <ul className="mt-6 grid gap-3 text-[17px] leading-relaxed text-[#1A1433]/80">
            <li>
              ✓ {__('Share your own link and ready-made posts on WhatsApp and social media.')}
            </li>
            <li>✓ {__('Earn commission every month a business you bring stays on WURK.')}</li>
            <li>✓ {__('Build a team and earn on the businesses they bring too.')}</li>
            <li>✓ {__('Free to join. See your businesses, team and earnings in one place.')}</li>
          </ul>
          {props.approval && (
            <p className="mt-6 text-sm text-[#1A1433]/60">
              {__('WURK checks every new agent, usually within one working day.')}
            </p>
          )}
        </div>
        <div className="rounded-[22px] bg-white p-7 ring-1 ring-[#1A1433]/10">
          {props.signedIn ? (
            <SignedIn />
          ) : props.step === 'verify' && props.masked ? (
            <Verify masked={props.masked} confirmed={props.confirmed} testCode={props.testCode} />
          ) : (
            <Details dialCodes={props.dialCodes} />
          )}
        </div>
      </main>
    </div>
  );
}

function SignedIn() {
  const form = useForm({});
  return (
    <div className="grid gap-4">
      <h2 className="text-xl font-semibold">{__('Join with your WURK account')}</h2>
      <p className="text-[#1A1433]/70">
        {__('You’re signed in, so it’s one tap. You’ll get your own link straight away.')}
      </p>
      <Button
        size="lg"
        className="w-fit"
        loading={form.processing}
        onClick={() => form.post('/agent/join')}
      >
        {__('Become an agent')}
      </Button>
    </div>
  );
}

function Details({ dialCodes }: { dialCodes: [string, string, string][] }) {
  const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone_code: dialCodes[0]?.[1] ?? '+27',
    phone: '',
    password: '',
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post('/agent/join/details', { preserveScroll: true });
  };
  const taken = [form.errors.email, form.errors.phone].some((m) =>
    m?.startsWith('You already have'),
  );
  return (
    <form onSubmit={submit} className="grid gap-5" noValidate>
      <h2 className="text-xl font-semibold">{__('Create your agent account')}</h2>
      <div className="grid gap-5 sm:grid-cols-2">
        <Field label={__('First name')} error={form.errors.first_name} required>
          <Input
            value={form.data.first_name}
            onChange={(e) => form.setData('first_name', e.target.value)}
            autoComplete="given-name"
          />
        </Field>
        <Field label={__('Last name')} error={form.errors.last_name} required>
          <Input
            value={form.data.last_name}
            onChange={(e) => form.setData('last_name', e.target.value)}
            autoComplete="family-name"
          />
        </Field>
      </div>
      <Field label={__('Email')} error={form.errors.email} required>
        <Input
          type="email"
          value={form.data.email}
          onChange={(e) => form.setData('email', e.target.value)}
          autoComplete="email"
        />
      </Field>
      <Field
        label={__('Mobile number')}
        error={form.errors.phone ?? form.errors.phone_code}
        required
      >
        {(control) => (
          <div className="flex gap-2">
            <Select
              value={form.data.phone_code}
              onValueChange={(v) => form.setData('phone_code', v)}
            >
              <SelectTrigger className="w-[6.5rem] shrink-0" aria-label={__('Country code')}>
                <SelectValue>{form.data.phone_code}</SelectValue>
              </SelectTrigger>
              <SelectContent>
                {dialCodes.map(([country, code, name]) => (
                  <SelectItem key={country} value={code}>
                    <span className="font-medium">{code}</span>{' '}
                    <span className="text-fg-muted">{name}</span>
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <Input
              {...control}
              type="tel"
              inputMode="tel"
              autoComplete="tel-national"
              placeholder="82 123 4567"
              value={form.data.phone}
              onChange={(e) => form.setData('phone', e.target.value)}
              className="min-w-0 flex-1"
            />
          </div>
        )}
      </Field>
      {taken && (
        <p className="-mt-3 text-sm">
          <a
            href="/agent/join/sign-in"
            className="font-semibold text-[#5B3FE8] underline underline-offset-4"
          >
            {__('Sign in, then join in one tap')}
          </a>
        </p>
      )}
      <Field
        label={__('Choose a password')}
        hint={__('At least 10 characters.')}
        error={form.errors.password}
        required
      >
        <Input
          type="password"
          value={form.data.password}
          onChange={(e) => form.setData('password', e.target.value)}
          autoComplete="new-password"
        />
      </Field>
      <Button type="submit" size="lg" className="w-fit" loading={form.processing}>
        {__('Send my codes')}
      </Button>
      <p className="text-sm text-[#1A1433]/60">
        {__('Already on WURK?')}{' '}
        <a href="/agent/join/sign-in" className="font-semibold text-[#5B3FE8] underline">
          {__('Sign in')}
        </a>
      </p>
    </form>
  );
}

function Verify({
  masked,
  confirmed,
  testCode,
}: {
  masked: { email: string; phone: string };
  confirmed: { email: boolean; phone: boolean };
  testCode: string | null;
}) {
  const form = useForm({ code: '', phone_code: '' });
  const ready =
    (confirmed.email || form.data.code.length === 6) &&
    (confirmed.phone || form.data.phone_code.length === 6);
  const send = (data: { code: string; phone_code: string }) => {
    form.transform(() => data);
    form.post('/agent/join/verify', {
      preserveScroll: true,
      onError: (errors) => {
        if (errors.code) form.setData('code', '');
        if (errors.phone_code) form.setData('phone_code', '');
      },
    });
  };
  const box = (field: 'code' | 'phone_code', label: string, to: string) => (
    <div role="group" aria-label={label} className="grid gap-2">
      <p className="text-[#1A1433]/75">
        {field === 'code' ? __('Code we emailed to') : __('Code we sent to your mobile')}{' '}
        <strong className="text-[#1A1433]">{to}</strong>
      </p>
      <OtpInput
        value={form.data[field]}
        onChange={(v) => form.setData(field, v)}
        onComplete={(v) => {
          const next = { ...form.data, [field]: v };
          if (
            (confirmed.email || next.code.length === 6) &&
            (confirmed.phone || next.phone_code.length === 6)
          )
            send(next);
        }}
        invalid={Boolean(form.errors[field])}
        describedBy={`${field}-error`}
      />
      {form.errors[field] && (
        <p id={`${field}-error`} role="alert" className="text-danger-11 text-sm">
          {form.errors[field]}
        </p>
      )}
      <button
        type="button"
        className="text-primary min-h-11 w-fit text-sm font-semibold underline-offset-4 hover:underline"
        onClick={() =>
          router.post(
            '/agent/join/resend',
            { to: field === 'code' ? 'email' : 'phone' },
            { preserveScroll: true },
          )
        }
      >
        {field === 'code' ? __('Email me a new code') : __('Text me a new code')}
      </button>
    </div>
  );
  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        send(form.data);
      }}
      className="grid gap-6"
    >
      <h2 className="text-xl font-semibold">{__('Check it’s you')}</h2>
      {testCode && (
        <p className="rounded-lg bg-[#FFF4E6] px-3 py-2 text-sm font-medium text-[#8A4B00]">
          {`Test server: the code is always ${testCode}.`}
        </p>
      )}
      {!confirmed.email && box('code', __('Email code'), masked.email)}
      {!confirmed.phone && box('phone_code', __('Mobile code'), masked.phone)}
      <Button type="submit" size="lg" className="w-fit" loading={form.processing} disabled={!ready}>
        {__('Verify and join')}
      </Button>
      <button
        type="button"
        className="min-h-11 w-fit text-sm text-[#1A1433]/70 underline-offset-4 hover:underline"
        onClick={() => router.post('/agent/join/restart')}
      >
        {__('Change my email or number')}
      </button>
    </form>
  );
}
