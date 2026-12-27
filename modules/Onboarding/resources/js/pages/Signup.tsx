import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
  Check,
  Eye,
  EyeOff,
  X,
  Search,
  Scissors,
  Stethoscope,
  Flower2,
  ShoppingBag,
  Dumbbell,
  Briefcase,
  Wrench,
  Utensils,
  Hammer,
  GraduationCap,
  Camera,
  Truck,
  Sparkles,
  Droplets,
  ChefHat,
  Store,
  Shirt,
  Sprout,
  Church,
  School,
  ShieldCheck,
  House,
  Scale,
  type LucideIcon,
} from 'lucide-react';
import { useEffect, useState, type Dispatch, type FormEvent, type SetStateAction } from 'react';
import { rand } from '@/lib/money';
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

/**
 * Signup (Sprint 27): four steps — You (details, then the code) → Your business (name, industry, web address) →
 * Your look (design and style) → Go live (package, then create). Beside the form, the owner's own website builds up
 * as they answer: the real design they chose, with their name, at their web address.
 */

interface Pkg {
  id: string;
  key: string;
  name: string;
  description: string;
  monthly_cents: number;
  yearly_cents: number;
  trial_days: number;
}

interface Design {
  key: string;
  name: string;
  description: string | null;
  colour: string | null;
  image: string | null;
}

interface Category {
  key: string;
  name: string;
  description: string | null;
  icon: string;
  templates: Design[];
}

type Style = 'luxury' | 'minimal' | 'bold' | 'dark';

interface Props {
  step: 'details' | 'verify' | 'business' | 'template' | 'plan';
  steps: string[];
  data: {
    business_name: string;
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    country: string;
    package_id: string;
    period: 'monthly' | 'yearly';
    handle: string;
    category: string;
    template: string;
    style: Style;
  };
  catalogue: Category[];
  maskedContact: string | null;
  testCode?: string | null;
  packages: Pkg[];
  countries: { code: string; name: string; vat: number }[];
  /** The page's title and description (131), for the industry the visitor came from. */
  meta: { title: string; description: string };
  /** 131: a second code goes to the mobile number. */
  maskedPhone: string | null;
  confirmed: { email: boolean; phone: boolean };
  /** [country, dial code, name] for the mobile number's country code. */
  dialCodes: [string, string, string][];
  trialAvailable: boolean;
  /** Sprint 30.1: the trial starts with a card (nothing charged until it ends). */
  trialCard: boolean;
  rootDomain: string;
  claim?: { business: string; site: string } | null; // Make it yours (14.8b)
}

/** What the live preview shows, updated as the owner types and chooses. */
interface Live {
  name: string;
  handle: string;
  category: string;
  template: string;
  style: Style;
}

/** The four parts of the progress bar; "You" covers the details and the code. */
const PARTS: { label: string; steps: string[] }[] = [
  { label: 'You', steps: ['details', 'verify'] },
  { label: 'Your business', steps: ['business'] },
  { label: 'Your look', steps: ['template'] },
  { label: 'Go live', steps: ['plan'] },
];

const slug = (s: string) =>
  s
    .toLowerCase()
    .normalize('NFKD')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 40);

const CATEGORY_ICONS: Record<string, LucideIcon> = {
  scissors: Scissors,
  stethoscope: Stethoscope,
  flower: Flower2,
  'shopping-bag': ShoppingBag,
  dumbbell: Dumbbell,
  briefcase: Briefcase,
  wrench: Wrench,
  utensils: Utensils,
  hammer: Hammer,
  'graduation-cap': GraduationCap,
  camera: Camera,
  truck: Truck,
  sparkles: Sparkles,
  droplets: Droplets,
  'chef-hat': ChefHat,
  store: Store,
  shirt: Shirt,
  sprout: Sprout,
  church: Church,
  school: School,
  'flower-2': Flower2,
  'shield-check': ShieldCheck,
  house: House,
  scale: Scale,
};

/** The looks every design comes in (Sprint 20.1; Dark added in Sprint 43). */
const STYLES: [Style, string, string][] = [
  ['minimal', 'Modern minimal', 'Clean and light'],
  ['luxury', 'Luxury', 'Refined and warm'],
  ['bold', 'Bold', 'Big and confident'],
  ['dark', 'Dark', 'Moody and dramatic'],
];

const choice = (selected: boolean) =>
  selected
    ? 'border-primary bg-[#EFEAFF] text-[#2E1C8C] ring-2 ring-primary/20'
    : 'border-[#E6DFD2] bg-white hover:border-[#BFB3E8]';

function Progress({ step, steps }: { step: string; steps: string[] }) {
  const parts = PARTS.filter((p) => p.steps.some((s) => steps.includes(s)));
  const current = parts.findIndex((p) => p.steps.includes(step));
  return (
    <ol
      aria-label={__('Signup progress')}
      className="mt-10 grid gap-2"
      style={{ gridTemplateColumns: `repeat(${parts.length}, minmax(0, 1fr))` }}
    >
      {parts.map((p, i) => (
        <li
          key={p.label}
          aria-current={i === current ? 'step' : undefined}
          className="grid gap-2 text-[13px]"
        >
          <span
            aria-hidden
            className={`block h-1.5 rounded-full ${i <= current ? 'bg-primary' : 'bg-[#EFE9DE]'}`}
          />
          <span
            className={
              i < current
                ? 'text-primary font-semibold'
                : i === current
                  ? 'font-bold text-[#1A1433]'
                  : 'text-[#1A1433]/60'
            }
          >
            {i < current && <Check className="mr-1 inline size-3.5" aria-hidden />}
            {__(p.label)}
            <span className="sr-only">{i < current ? ' (done)' : ''}</span>
          </span>
        </li>
      ))}
    </ol>
  );
}

function Details({ data, countries, dialCodes }: Pick<Props, 'data' | 'countries' | 'dialCodes'>) {
  // 131: the mobile number keeps its country code apart, so "082 123 4567" and "+27 82 123 4567" both work.
  const known = dialCodes.find(([, code]) => data.phone.startsWith(code));
  const byCountry = dialCodes.find(([c]) => c === data.country) ?? dialCodes[0];
  const form = useForm({
    first_name: data.first_name,
    last_name: data.last_name,
    email: data.email,
    phone_code: (known ?? byCountry)?.[1] ?? '+27',
    phone: known ? data.phone.slice(known[1].length) : data.phone,
    country: data.country,
    password: '',
  });
  const [show, setShow] = useState(false);
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post('/signup/details', { preserveScroll: true });
  };
  const taken = [form.errors.email, form.errors.phone].some((m) =>
    m?.startsWith('An account already exists'),
  );
  return (
    <form onSubmit={submit} className="grid gap-5" noValidate>
      <div className="grid gap-5 sm:grid-cols-2">
        <Field label={__('First name')} error={form.errors.first_name} required>
          <Input
            value={form.data.first_name}
            onChange={(e) => form.setData('first_name', e.target.value)}
            autoComplete="given-name"
            autoFocus
            className="h-12 text-base"
          />
        </Field>
        <Field label={__('Last name')} error={form.errors.last_name} required>
          <Input
            value={form.data.last_name}
            onChange={(e) => form.setData('last_name', e.target.value)}
            autoComplete="family-name"
            className="h-12 text-base"
          />
        </Field>
      </div>
      <Field
        label={__('Email')}
        hint={__('We’ll email you a code to check it’s you')}
        error={form.errors.email}
        required
      >
        <Input
          type="email"
          value={form.data.email}
          onChange={(e) => form.setData('email', e.target.value)}
          autoComplete="email"
          inputMode="email"
          className="h-12 text-base"
        />
      </Field>
      <Field
        label={__('Mobile number')}
        hint={__(
          'We’ll send a code to this number too. Choose your country code, then your number.',
        )}
        error={form.errors.phone ?? form.errors.phone_code}
        required
      >
        {(control) => (
          <div className="flex gap-2">
            <Select
              value={form.data.phone_code}
              onValueChange={(v) => form.setData('phone_code', v)}
            >
              <SelectTrigger
                className="h-12 w-[6.5rem] shrink-0 text-base"
                aria-label={__('Country code')}
              >
                <SelectValue>{form.data.phone_code}</SelectValue>
              </SelectTrigger>
              <SelectContent>
                {dialCodes.map(([country, code, name]) => (
                  <SelectItem key={country} value={code} textValue={`${name} ${code}`}>
                    <span className="font-medium">{code}</span>{' '}
                    <span className="text-fg-muted">{name}</span>
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <Input
              {...control}
              type="tel"
              value={form.data.phone}
              onChange={(e) => form.setData('phone', e.target.value)}
              autoComplete="tel-national"
              inputMode="tel"
              placeholder="82 123 4567"
              className="h-12 min-w-0 flex-1 text-base"
            />
          </div>
        )}
      </Field>
      {taken && (
        <p className="-mt-3 text-sm">
          <a href="/sign-in" className="font-semibold text-[#5B3FE8] underline underline-offset-4">
            {__('Sign in to your account')}
          </a>
        </p>
      )}
      <Field
        label={__('Choose a password')}
        hint={__(
          'At least 10 characters. You’ll use it with your email or mobile number to sign in.',
        )}
        error={form.errors.password}
        required
      >
        {(control) => (
          <div className="relative">
            <Input
              {...control}
              type={show ? 'text' : 'password'}
              value={form.data.password}
              onChange={(e) => form.setData('password', e.target.value)}
              autoComplete="new-password"
              className="h-12 pr-12 text-base"
            />
            <button
              type="button"
              onClick={() => setShow((v) => !v)}
              aria-label={show ? __('Hide password') : __('Show password')}
              className="absolute inset-y-0 right-0 grid w-12 cursor-pointer place-items-center text-[#1A1433]/60 hover:text-[#1A1433]"
            >
              {show ? (
                <EyeOff className="size-5" aria-hidden />
              ) : (
                <Eye className="size-5" aria-hidden />
              )}
            </button>
          </div>
        )}
      </Field>
      {countries.length > 1 && (
        <Field label={__('Country')} error={form.errors.country}>
          {(control) => (
            <Select value={form.data.country} onValueChange={(v) => form.setData('country', v)}>
              <SelectTrigger {...control}>
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {countries.map((c) => (
                  <SelectItem key={c.code} value={c.code}>
                    {c.name}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          )}
        </Field>
      )}
      <Button type="submit" size="lg" className="w-full sm:w-fit" loading={form.processing}>
        {__('Send my codes')}
      </Button>
    </form>
  );
}

function Verify({
  maskedContact,
  maskedPhone,
  confirmed,
  testCode,
  onEdit,
}: {
  maskedContact: string | null;
  maskedPhone: string | null;
  confirmed: { email: boolean; phone: boolean };
  testCode?: string | null;
  onEdit: () => void;
}) {
  // 131: one code to the email and one to the mobile; a code already accepted isn't asked for again.
  const needEmail = !confirmed.email;
  const needPhone = maskedPhone !== null && !confirmed.phone;
  const form = useForm({ code: '', phone_code: '' });
  const ready =
    (!needEmail || form.data.code.length === 6) &&
    (!needPhone || form.data.phone_code.length === 6);
  const send = (next: { code: string; phone_code: string }) => {
    form.transform(() => next);
    form.post('/signup/verify', {
      preserveScroll: true,
      onError: (errors) => {
        if (errors.code) form.setData('code', '');
        if (errors.phone_code) form.setData('phone_code', '');
      },
    });
  };
  const complete = (next: { code: string; phone_code: string }) => {
    if ((!needEmail || next.code.length === 6) && (!needPhone || next.phone_code.length === 6))
      send(next);
  };
  const box = (
    field: 'code' | 'phone_code',
    label: string,
    to: string | null,
    autoFocus: boolean,
  ) => (
    <div role="group" aria-label={label} className="grid gap-2">
      <p className="text-[17px] text-[#1A1433]/75">
        {field === 'code' ? __('Code we emailed to') : __('Code we sent to your mobile')}{' '}
        <strong className="font-semibold text-[#1A1433]">{to}</strong>
      </p>
      <OtpInput
        value={form.data[field]}
        onChange={(v) => form.setData(field, v)}
        onComplete={(v) => complete({ ...form.data, [field]: v })}
        invalid={Boolean(form.errors[field])}
        describedBy={`${field}-error`}
        autoFocus={autoFocus}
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
            '/signup/resend',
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
      {maskedPhone === null ? (
        <p className="text-[17px] text-[#1A1433]/75">
          {__('Enter the 6-digit code we sent to')}{' '}
          <strong className="font-semibold text-[#1A1433]">{maskedContact}</strong>.
        </p>
      ) : (
        <p className="text-[17px] text-[#1A1433]/75">
          {__('We sent a 6-digit code to your email and another to your mobile. Enter both.')}
        </p>
      )}
      {testCode && (
        <p className="rounded-lg bg-[#FFF4E6] px-3 py-2 text-sm font-medium text-[#8A4B00]">
          {`Test server: the code is always ${testCode}.`}
        </p>
      )}
      {needEmail && box('code', __('Email code'), maskedContact, true)}
      {!needEmail && maskedPhone !== null && (
        <p className="text-success-11 text-sm font-medium">{__('Email confirmed.')}</p>
      )}
      {needPhone && box('phone_code', __('Mobile code'), maskedPhone, !needEmail)}
      {maskedPhone !== null && confirmed.phone && (
        <p className="text-success-11 text-sm font-medium">{__('Mobile number confirmed.')}</p>
      )}
      <Button
        type="submit"
        size="lg"
        className="w-full sm:w-fit"
        loading={form.processing}
        disabled={!ready}
      >
        {__('Verify')}
      </Button>
      <button
        type="button"
        className="min-h-11 w-fit text-sm text-[#1A1433]/70 underline-offset-4 hover:underline"
        onClick={onEdit}
      >
        {__('Change my email or number')}
      </button>
    </form>
  );
}

function Business({
  data,
  catalogue,
  rootDomain,
  setLive,
}: Pick<Props, 'data' | 'catalogue' | 'rootDomain'> & { setLive: Dispatch<SetStateAction<Live>> }) {
  const form = useForm({
    business_name: data.business_name,
    category: data.category,
    handle: data.handle || slug(data.business_name),
  });
  // The address follows the name until the owner types one of their own.
  const [ownHandle, setOwnHandle] = useState(Boolean(data.handle));
  const [query, setQuery] = useState('');
  const [check, setCheck] = useState<{
    handle: string;
    available: boolean;
    problem: string | null;
  } | null>(null);

  useEffect(() => {
    const handle = form.data.handle;
    if (!handle) return;
    const t = setTimeout(async () => {
      const r = await fetch(`/signup/check-handle?handle=${encodeURIComponent(handle)}`, {
        headers: { Accept: 'application/json' },
      });
      if (r.ok) setCheck({ handle, ...(await r.json()) });
    }, 300);
    return () => clearTimeout(t);
  }, [form.data.handle]);
  const shown = check && check.handle === form.data.handle ? check : null;

  const setName = (name: string) => {
    form.setData((d) => ({ ...d, business_name: name, handle: ownHandle ? d.handle : slug(name) }));
    setLive((l) => ({ ...l, name, handle: ownHandle ? l.handle : slug(name) }));
  };
  const setCategory = (key: string) => {
    form.setData('category', key);
    setLive((l) => {
      const designs = catalogue.find((c) => c.key === key)?.templates ?? [];
      const keep = designs.some((d) => d.key === l.template);
      return { ...l, category: key, template: keep ? l.template : (designs[0]?.key ?? '') };
    });
  };

  const q = query.trim().toLowerCase();
  const shownCategories = q
    ? catalogue.filter(
        (c) =>
          c.name.toLowerCase().includes(q) ||
          (c.description ?? '').toLowerCase().includes(q) ||
          c.templates.some((t) => t.name.toLowerCase().includes(q)),
      )
    : catalogue;

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.post('/signup/business', { preserveScroll: true });
      }}
      className="grid gap-7"
      noValidate
    >
      <Field label={__('Business name')} error={form.errors.business_name} required>
        <Input
          value={form.data.business_name}
          onChange={(e) => setName(e.target.value)}
          autoComplete="organization"
          autoFocus
          className="h-12 text-base"
        />
      </Field>

      {catalogue.length > 0 && (
        <fieldset className="grid gap-3">
          <legend className="mb-1 text-sm font-medium">
            {__('What kind of business is it?')}
            <span className="text-danger-11 ml-0.5" aria-hidden>
              *
            </span>
          </legend>
          {catalogue.length > 8 && (
            <div className="relative">
              <Search
                className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[#1A1433]/55"
                aria-hidden
              />
              <Input
                type="search"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                placeholder={__('Search, e.g. salon, tuck shop, panel beater')}
                aria-label={__('Search kinds of business')}
                className="h-11 pl-10 text-base"
              />
            </div>
          )}
          <div
            role="radiogroup"
            aria-label={__('Kind of business')}
            aria-describedby={form.errors.category ? 'category-error' : undefined}
            className="grid max-h-[360px] grid-cols-2 gap-2.5 overflow-y-auto p-0.5 sm:grid-cols-3"
          >
            {shownCategories.map((c) => {
              const Icon = CATEGORY_ICONS[c.icon] ?? Briefcase;
              const selected = form.data.category === c.key;
              return (
                <button
                  key={c.key}
                  type="button"
                  role="radio"
                  aria-checked={selected}
                  onClick={() => setCategory(c.key)}
                  className={`flex min-h-[92px] flex-col items-start gap-2 rounded-2xl border p-3.5 text-left text-sm font-semibold transition ${choice(selected)}`}
                >
                  <span
                    className={`grid size-9 place-items-center rounded-xl ${selected ? 'bg-primary text-white' : 'bg-[#F5F1EA] text-[#5A39D8]'}`}
                  >
                    <Icon className="size-[18px]" aria-hidden />
                  </span>
                  {c.name}
                </button>
              );
            })}
            {shownCategories.length === 0 && (
              <p className="col-span-full py-4 text-sm text-[#1A1433]/70">
                {__('Nothing matches. Try another word, or choose the closest one.')}
              </p>
            )}
          </div>
          {form.errors.category && (
            <p id="category-error" role="alert" className="text-danger-11 text-sm">
              {form.errors.category}
            </p>
          )}
        </fieldset>
      )}

      <Field
        label={__('Your web address')}
        hint={__('Letters, numbers and dashes. You can add your own domain any time.')}
        error={
          form.errors.handle ??
          (shown && !shown.available ? (shown.problem ?? undefined) : undefined)
        }
        required
      >
        {(control) => (
          <div
            className={`flex items-center overflow-hidden rounded-xl border bg-white focus-within:ring-2 focus-within:ring-[#6D4AFF]/25 ${shown?.available ? 'border-[#1F9D55]' : shown ? 'border-danger-9' : 'border-[#DCD3C4]'}`}
          >
            <Input
              {...control}
              value={form.data.handle}
              onChange={(e) => {
                const handle = e.target.value.toLowerCase();
                setOwnHandle(true);
                form.setData('handle', handle);
                setLive((l) => ({ ...l, handle }));
              }}
              className="h-12 min-w-0 flex-1 rounded-none border-0 bg-transparent text-base shadow-none outline-none focus-visible:ring-0 focus-visible:outline-none"
              autoCapitalize="none"
              spellCheck={false}
            />
            <span className="shrink-0 pr-3 text-[#1A1433]/60">.{rootDomain}</span>
            {shown && (
              <span className="shrink-0 pr-3.5" aria-live="polite">
                {shown.available ? (
                  <Check className="size-5 text-[#1F9D55]" aria-label={__('Available')} />
                ) : (
                  <X className="text-danger-11 size-5" aria-label={__('Not available')} />
                )}
              </span>
            )}
          </div>
        )}
      </Field>

      <div className="flex flex-wrap items-center gap-3">
        <Button
          type="submit"
          size="lg"
          loading={form.processing}
          disabled={Boolean(shown && !shown.available)}
        >
          {__('Continue')}
        </Button>
      </div>
    </form>
  );
}

function Look({
  data,
  catalogue,
  setLive,
}: Pick<Props, 'data' | 'catalogue'> & { setLive: Dispatch<SetStateAction<Live>> }) {
  const category = catalogue.find((c) => c.key === data.category);
  const designs = category?.templates ?? [];
  const form = useForm({
    template: data.template || designs[0]?.key || '',
    style: data.style || 'minimal',
  });
  const pick = (template: string) => {
    form.setData('template', template);
    setLive((l) => ({ ...l, template }));
  };
  const pickStyle = (style: Style) => {
    form.setData('style', style);
    setLive((l) => ({ ...l, style }));
  };
  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.post('/signup/template', { preserveScroll: true });
      }}
      className="grid gap-7"
    >
      <div
        role="radiogroup"
        aria-label={__('Website design')}
        className="grid gap-3 sm:grid-cols-3"
      >
        {designs.map((t) => {
          const selected = form.data.template === t.key;
          const full = `/templates/${t.key}/preview?style=${form.data.style}&name=${encodeURIComponent(data.business_name || '')}`;
          return (
            <div key={t.key} className="grid content-start gap-1.5">
              <button
                type="button"
                role="radio"
                aria-checked={selected}
                onClick={() => pick(t.key)}
                className={`overflow-hidden rounded-2xl border text-left transition ${choice(selected)}`}
              >
                <span
                  aria-hidden
                  className="block h-36 bg-cover bg-top"
                  style={{
                    backgroundColor: t.colour ?? '#5A39D8',
                    backgroundImage: t.image ? `url(${t.image})` : undefined,
                  }}
                />
                <span className="block p-3">
                  <span className="block font-semibold text-[#1A1433]">{t.name}</span>
                  {t.description && (
                    <span className="block text-[13px] font-normal text-[#1A1433]/70">
                      {t.description}
                    </span>
                  )}
                </span>
              </button>
              <a
                href={full}
                target="_blank"
                rel="noopener"
                className="text-primary justify-self-start px-1 text-sm font-semibold underline-offset-4 hover:underline"
              >
                {__('See the whole design')}
                <span className="sr-only">
                  {' '}
                  {t.name} {__('(opens in a new tab)')}
                </span>
              </a>
            </div>
          );
        })}
      </div>
      {form.errors.template && (
        <p role="alert" className="text-danger-11 text-sm">
          {form.errors.template}
        </p>
      )}
      <fieldset className="grid gap-3">
        <legend className="mb-1 text-sm font-medium">{__('Style')}</legend>
        <div
          role="radiogroup"
          aria-label={__('Style')}
          className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4"
        >
          {STYLES.map(([key, label, hint]) => (
            <button
              key={key}
              type="button"
              role="radio"
              aria-checked={form.data.style === key}
              onClick={() => pickStyle(key)}
              className={`rounded-2xl border p-3 text-left transition ${choice(form.data.style === key)}`}
            >
              <span className="block font-semibold">{__(label)}</span>
              <span className="text-[13px] text-[#1A1433]/70">{__(hint)}</span>
            </button>
          ))}
        </div>
      </fieldset>
      <p className="text-sm text-[#1A1433]/70">
        {__('You can switch to another design or style later and keep everything you add.')}
      </p>
      <div className="flex flex-wrap gap-3">
        <Button
          type="button"
          variant="secondary"
          size="lg"
          onClick={() => router.post('/signup/back/business', {}, { preserveScroll: true })}
        >
          {__('Back')}
        </Button>
        <Button type="submit" size="lg" loading={form.processing} disabled={!form.data.template}>
          {__('Continue')}
        </Button>
      </div>
    </form>
  );
}

/** The day a trial that starts now ends: the first payment's date (Sprint 30.2). */
function chargeDate(days: number): string {
  const d = new Date();
  d.setDate(d.getDate() + days);
  return d.toLocaleDateString('en-ZA', { day: 'numeric', month: 'long', year: 'numeric' });
}

function GoLive({
  data,
  packages,
  trialAvailable,
  trialCard,
  rootDomain,
  catalogue,
  hasLook,
}: Pick<
  Props,
  'data' | 'packages' | 'trialAvailable' | 'trialCard' | 'rootDomain' | 'catalogue'
> & {
  hasLook: boolean;
}) {
  const form = useForm({
    package_id: data.package_id || packages[0]?.id || '',
    period: data.period,
  });
  const { errors } = usePage<{ errors: Record<string, string> }>().props;
  const pkg = packages.find((p) => p.id === form.data.package_id);
  const trial = trialAvailable && (pkg?.trial_days ?? 0) > 0;
  const design = catalogue
    .find((c) => c.key === data.category)
    ?.templates.find((t) => t.key === data.template);
  const rows: [string, string][] = [
    ['Business', data.business_name],
    ['Web address', `${data.handle}.${rootDomain}`],
    ...(design ? ([['Design', design.name]] as [string, string][]) : []),
  ];

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        form.post('/signup/complete');
      }}
      className="grid gap-6"
    >
      <div
        role="radiogroup"
        aria-label={__('Billing period')}
        className="inline-flex w-fit rounded-full bg-[#F3EEE6] p-1"
      >
        {(['monthly', 'yearly'] as const).map((p) => (
          <button
            key={p}
            type="button"
            role="radio"
            aria-checked={form.data.period === p}
            onClick={() => form.setData('period', p)}
            className={`min-h-11 rounded-full px-5 text-sm font-semibold ${form.data.period === p ? 'bg-[#1A1433] text-white' : 'text-[#1A1433]/75'}`}
          >
            {p === 'monthly' ? __('Monthly') : __('Yearly')}
          </button>
        ))}
      </div>
      {packages.length === 0 && (
        // Nothing on sale yet (WURK's staff add packages in Admin → Packages): say so rather than a silent dead end.
        <p
          role="status"
          className="rounded-2xl border border-[#F3BC76] bg-[#FFF0DE] p-4 text-[15px] text-[#1A1433]"
        >
          {__(
            'Packages are being set up, so sign-up can’t finish just yet. Please try again a little later.',
          )}
        </p>
      )}
      <div role="radiogroup" aria-label={__('Package')} className="grid gap-3">
        {packages.map((p) => {
          const selected = form.data.package_id === p.id;
          return (
            <button
              key={p.id}
              type="button"
              role="radio"
              aria-checked={selected}
              onClick={() => form.setData('package_id', p.id)}
              className={`flex items-start justify-between gap-4 rounded-2xl border p-4 text-left transition ${choice(selected)}`}
            >
              <span>
                <span className="font-display block text-lg font-bold text-[#1A1433]">
                  {p.name}
                </span>
                {p.description && (
                  <span className="block text-sm font-normal text-[#1A1433]/70">
                    {p.description}
                  </span>
                )}
                {p.trial_days > 0 && trialAvailable && (
                  <span className="mt-1 block text-sm font-semibold text-[#1F7A47]">
                    {p.trial_days}
                    {trialCard ? __('-day free trial') : __('-day free trial, no card needed')}
                  </span>
                )}
              </span>
              <span className="shrink-0 text-right text-[#1A1433]">
                <span className="block font-semibold">
                  {rand(
                    Math.round(
                      (form.data.period === 'monthly' ? p.monthly_cents : p.yearly_cents) * 1.15,
                    ),
                  )}
                </span>
                <span className="block text-xs font-normal text-[#1A1433]/65">
                  / {form.data.period === 'monthly' ? __('month') : __('year')} {__('incl. VAT')}
                </span>
              </span>
            </button>
          );
        })}
      </div>
      {form.errors.package_id && (
        <p role="alert" className="text-danger-11 text-sm">
          {form.errors.package_id}
        </p>
      )}
      <dl className="grid gap-2.5 rounded-2xl bg-[#FBF8F3] p-4 text-[15px]">
        {rows.map(([k, v]) => (
          <div key={k} className="flex justify-between gap-4">
            <dt className="text-[#1A1433]/65">{__(k)}</dt>
            <dd className="text-right font-medium">{v}</dd>
          </div>
        ))}
      </dl>
      <p className={packages.length === 0 ? 'hidden' : 'text-[15px] text-[#1A1433]/75'}>
        {trial
          ? trialCard
            ? `Your ${pkg?.trial_days}-day free trial starts now. Next, add a card: nothing is charged until ${chargeDate(pkg?.trial_days ?? 0)}, we’ll remind you 3 days before, and you can cancel any time before then.`
            : `Your ${pkg?.trial_days}-day free trial starts now. No card needed — we’ll remind you before it ends.`
          : trialAvailable
            ? 'This package has no free trial, so you’ll pay for your first period next — by card.'
            : 'You’ve already had a free trial with this email or number, so you’ll pay for your first period next — by card.'}
      </p>
      {errors.finish && (
        <p role="alert" className="text-danger-11 text-sm">
          {errors.finish}
        </p>
      )}
      <div className="flex flex-wrap gap-3">
        <Button
          type="button"
          variant="secondary"
          size="lg"
          onClick={() =>
            router.post(
              `/signup/back/${hasLook ? 'template' : 'business'}`,
              {},
              { preserveScroll: true },
            )
          }
        >
          {__('Back')}
        </Button>
        <Button type="submit" size="lg" loading={form.processing} disabled={!form.data.package_id}>
          {__('Create my business')}
        </Button>
      </div>
    </form>
  );
}

/** Whether the screen is wide enough for the preview beside the form (Tailwind's lg). */
function useWide() {
  const query = '(min-width: 1024px)';
  const [wide, setWide] = useState(() =>
    typeof window === 'undefined' ? true : window.matchMedia(query).matches,
  );
  useEffect(() => {
    const m = window.matchMedia(query);
    const on = () => setWide(m.matches);
    m.addEventListener('change', on);
    return () => m.removeEventListener('change', on);
  }, []);
  return wide;
}

/**
 * Scales a page laid out at a laptop's width down to fit its box, so the preview shows the whole width of the design.
 * A callback ref: the box appears only once a design is chosen, after the first render.
 */
function useFit(width: number) {
  const [el, ref] = useState<HTMLDivElement | null>(null);
  const [scale, setScale] = useState(0.35);
  useEffect(() => {
    if (!el) return;
    const ro = new ResizeObserver(([entry]) => entry && setScale(entry.contentRect.width / width));
    ro.observe(el);
    return () => ro.disconnect();
  }, [el, width]);
  return { ref, scale };
}

/** The owner's website as they build it: the real design they chose, with their name, at their address. */
function LivePreview({
  live,
  catalogue,
  rootDomain,
  claim,
}: {
  live: Live;
  catalogue: Category[];
  rootDomain: string;
  claim: Props['claim'];
}) {
  const { ref, scale } = useFit(1024); // the design at a laptop's width
  const design =
    live.template || catalogue.find((c) => c.key === live.category)?.templates[0]?.key || '';
  // Wait until typing pauses before reloading the preview.
  const [name, setName] = useState(live.name);
  useEffect(() => {
    const t = setTimeout(() => setName(live.name), 600);
    return () => clearTimeout(t);
  }, [live.name]);
  const src = design
    ? `/templates/${design}/preview?embed=1&style=${live.style}&name=${encodeURIComponent(name || 'Your business')}`
    : null;
  const address = `${live.handle || slug(live.name) || 'your-business'}.${rootDomain}`;

  return (
    <div className="grid gap-5">
      <p className="text-sm font-semibold text-[#1A1433]/70">
        {src ? __('Your website, live as you build it') : __('What you get')}
      </p>
      <div className="overflow-hidden rounded-[20px] bg-white shadow-[0_40px_80px_-30px_rgba(26,20,51,0.45)] ring-1 ring-[#1A1433]/8">
        <div className="flex items-center gap-1.5 bg-[#F4EFE7] px-3.5 py-2.5 text-xs text-[#1A1433]/65">
          <span aria-hidden className="size-2.5 rounded-full bg-[#DCD3C4]" />
          <span aria-hidden className="size-2.5 rounded-full bg-[#DCD3C4]" />
          <span aria-hidden className="size-2.5 rounded-full bg-[#DCD3C4]" />
          <span className="ml-2 truncate rounded-md bg-white px-3 py-1">{address}</span>
        </div>
        {src ? (
          // A picture of the site, not a second page to use: it can't be clicked or tabbed into.
          <div ref={ref} inert className="relative h-[520px] overflow-hidden">
            <iframe
              key={src}
              src={src}
              title={__('Preview of your website')}
              scrolling="no"
              className="pointer-events-none absolute top-0 left-0 origin-top-left border-0"
              style={{ width: 1024, height: 520 / scale, transform: `scale(${scale})` }}
            />
          </div>
        ) : (
          <div className="grid gap-3 bg-[#1A1433] px-7 py-10 text-white">
            <p className="font-display text-2xl font-extrabold">
              {live.name || claim?.business || __('Your business')}
            </p>
            <p className="text-white/80">
              {__('A website made for your kind of business, ready in minutes.')}
            </p>
          </div>
        )}
      </div>
      <ul className="grid gap-2.5 text-[15px] text-[#1A1433]/85">
        {[
          'Services, prices and pages filled in for your kind of business',
          'Bookings, payments and WhatsApp reminders switched on',
          'Live in minutes. Change anything later',
        ].map((t) => (
          <li key={t} className="flex gap-2.5">
            <Check className="mt-0.5 size-4 shrink-0 text-[#1F9D55]" aria-hidden />
            {__(t)}
          </li>
        ))}
      </ul>
    </div>
  );
}

export default function Signup(props: Props) {
  const [editing, setEditing] = useState(false);
  const step = editing ? 'details' : props.step;
  const saved: Live = {
    name: props.data.business_name,
    handle: props.data.handle,
    category: props.data.category,
    template: props.data.template,
    style: props.data.style,
  };
  const [live, setLive] = useState<Live>(saved);
  // Each step's page brings what's saved: the preview follows it, so its address, name and design are always the
  // owner's (adjusted while rendering, React's pattern for state that follows props).
  const stamp = [props.step, ...Object.values(saved)].join('|');
  const [seen, setSeen] = useState(stamp);
  if (seen !== stamp) {
    setSeen(stamp);
    setLive(saved);
  }
  const { errors, flash } = usePage<{
    errors: Record<string, string>;
    flash?: { warning?: string | null };
  }>().props;
  const titles: Record<string, string> = {
    details: 'Start your free trial',
    verify: 'Check it’s you',
    business: 'Tell us about your business',
    template: 'Choose your look',
    plan: 'Choose a package and go live',
  };
  const intros: Record<string, string> = {
    details: 'Set up in minutes. No card needed.',
    verify: '',
    business: 'We’ll set up your website and tools to match. You can change anything later.',
    template: 'Designs made for your kind of business, already filled in.',
    plan: 'Your free trial starts now. Pick the package that fits; you can change it later.',
  };
  const hasLook = props.steps.includes('template');
  const preview = (
    <LivePreview
      live={live}
      catalogue={props.catalogue}
      rootDomain={props.rootDomain}
      claim={props.claim}
    />
  );
  const showPreview = step !== 'details' && step !== 'verify';
  const wide = useWide();
  const [previewOpen, setPreviewOpen] = useState(false); // on a phone, loaded only when asked for

  return (
    // Always light (Sprint 18.5a): the marketing design is light-only.
    <div data-theme="light" className="flex min-h-dvh flex-wrap bg-[#FFFBF5] text-[#1A1433]">
      <Head title={step === 'details' ? props.meta.title : `Sign up — ${titles[step] ?? ''}`}>
        <meta head-key="description" name="description" content={props.meta.description} />
        <meta head-key="og:title" property="og:title" content={`${props.meta.title} · WURK`} />
        <meta
          head-key="og:description"
          property="og:description"
          content={props.meta.description}
        />
        <meta head-key="og:type" property="og:type" content="website" />
      </Head>
      <main className="flex min-w-0 flex-[999_1_560px] flex-col bg-white px-5 pt-7 pb-10 sm:px-12 lg:px-20">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <a
            href="/"
            className="font-display flex items-center gap-2.5 text-xl font-extrabold tracking-[-0.02em]"
          >
            <span
              aria-hidden
              className="bg-primary grid size-8 place-items-center rounded-[10px] text-sm text-white"
            >
              W
            </span>
            {__('WURK')}
          </a>
          <p className="text-sm text-[#1A1433]/70">
            {__('Already on WURK?')}{' '}
            <a
              href="/sign-in"
              className="text-primary font-semibold underline-offset-4 hover:underline"
            >
              {__('Sign in')}
            </a>
          </p>
        </div>

        <div className="w-full max-w-[580px]">
          <Progress step={step} steps={props.steps} />
          <h1 className="font-display mt-9 text-[34px] leading-tight font-extrabold tracking-[-0.03em] sm:text-[40px]">
            {__(titles[step] ?? '')}
          </h1>
          {intros[step] && (
            <p className="mt-2.5 text-[17px] text-[#1A1433]/70">{__(intros[step])}</p>
          )}
          {props.claim && (
            <p role="note" className="mt-5 rounded-xl bg-[#FFF1D6] px-4 py-3 text-[15px]">
              {__('You’re making')}{' '}
              <a
                className="font-semibold underline"
                href={props.claim.site}
                target="_blank"
                rel="noopener noreferrer"
              >
                {props.claim.business}
              </a>{' '}
              {__('yours — its site stays exactly as it is.')}
            </p>
          )}
          {(errors.signup || flash?.warning) && (
            <p
              role="alert"
              className="mt-5 rounded-xl bg-[#FDECEC] px-4 py-3 text-[15px] text-[#8A1C1C]"
            >
              {errors.signup ?? flash?.warning}
            </p>
          )}
          <div className="mt-8">
            {step === 'details' && (
              <Details data={props.data} countries={props.countries} dialCodes={props.dialCodes} />
            )}
            {step === 'verify' && (
              <Verify
                maskedContact={props.maskedContact}
                maskedPhone={props.maskedPhone}
                confirmed={props.confirmed}
                testCode={props.testCode}
                onEdit={() => setEditing(true)}
              />
            )}
            {step === 'business' && (
              <Business
                data={props.data}
                catalogue={props.catalogue}
                rootDomain={props.rootDomain}
                setLive={setLive}
              />
            )}
            {step === 'template' && (
              <Look data={props.data} catalogue={props.catalogue} setLive={setLive} />
            )}
            {step === 'plan' && (
              <GoLive
                data={props.data}
                packages={props.packages}
                trialAvailable={props.trialAvailable}
                trialCard={props.trialCard}
                rootDomain={props.rootDomain}
                catalogue={props.catalogue}
                hasLook={hasLook}
              />
            )}
          </div>

          {showPreview && !wide && (
            <details
              className="mt-10 rounded-2xl bg-[#FFFBF5] p-4 ring-1 ring-[#1A1433]/8"
              onToggle={(e) => setPreviewOpen(e.currentTarget.open)}
            >
              <summary className="min-h-11 cursor-pointer content-center font-semibold">
                {__('Preview your website')}
              </summary>
              {previewOpen && <div className="mt-4">{preview}</div>}
            </details>
          )}
        </div>

        <p className="mt-auto pt-12 text-[13px] text-[#1A1433]/65">
          {__('Free trial · No card needed · Your details are protected under POPIA')}
        </p>
      </main>
      {wide && (
        <aside
          aria-label={__('Your website')}
          className="flex min-w-0 flex-[1_1_480px] flex-col border-l border-[#ECE5D8] px-10 py-14 xl:px-14"
        >
          {preview}
        </aside>
      )}
    </div>
  );
}
