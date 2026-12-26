import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
// Direct imports keep the public site's JavaScript small (no full design-system bundle).
import { Button } from '@/design-system/components/button';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import { Site, type SiteProps } from '../components/Site';

/** wurk.co.za/report-abuse (Sprint 130): every business website links here as "Report this website". */
export default function ReportAbuse(
  props: SiteProps & { site: string; reasons: Record<string, string> },
) {
  const { flash } = usePage<{ flash: { status: string | null } }>().props;
  const form = useForm({ site: props.site, reason: '', message: '', contact: '', website: '' });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post('/report-abuse', { preserveScroll: true, onSuccess: () => form.reset() });
  };

  return (
    <Site
      {...props}
      title="Report a website"
      description="Tell WURK about a fake, scam or harmful website made with WURK."
    >
      <section className="mx-auto grid max-w-6xl gap-12 px-5 pt-10 sm:px-8 lg:grid-cols-[1fr_1.2fr]">
        <div className="text-[17px] leading-relaxed text-[#1A1433]/80">
          <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em] text-[#1A1433] sm:text-5xl">
            Report a website
          </h1>
          <p className="mt-4 max-w-md">
            If a website made with WURK looks fake, pretends to be a bank or another company, or
            asks for passwords or card details, tell us. We look at every report, usually within one
            working day, and take down sites that break our rules.
          </p>
          <p className="mt-4 max-w-md">
            Never type a password, PIN or card number into a site you’re not sure about. If you
            already have, contact your bank straight away.
          </p>
        </div>
        <form
          onSubmit={submit}
          className="grid gap-5 rounded-[22px] bg-white p-7 ring-1 ring-[#1A1433]/10"
          noValidate
        >
          {flash.status && (
            <p
              role="status"
              className="rounded-xl bg-[#E8F7EE] px-4 py-3 text-[15px] text-[#0F5132]"
            >
              {flash.status}
            </p>
          )}
          <Field label="Website address" error={form.errors.site} required>
            <Input
              value={form.data.site}
              onChange={(e) => form.setData('site', e.target.value)}
              placeholder="example.wurk.co.za"
              inputMode="url"
            />
          </Field>
          <fieldset className="grid gap-2">
            <legend className="mb-1 text-sm font-medium">
              What’s wrong with it? <span aria-hidden>*</span>
            </legend>
            {Object.entries(props.reasons).map(([key, text]) => (
              <label key={key} className="flex items-start gap-3 text-[15px]">
                <input
                  type="radio"
                  name="reason"
                  value={key}
                  checked={form.data.reason === key}
                  onChange={() => form.setData('reason', key)}
                  className="mt-1 size-4 accent-[#4F2BD8]"
                  required
                />
                <span>{text}</span>
              </label>
            ))}
            {form.errors.reason && (
              <p className="text-sm text-[#B42318]" role="alert">
                Choose what’s wrong with it.
              </p>
            )}
          </fieldset>
          <Field label="Anything else we should know?" error={form.errors.message}>
            <Textarea
              rows={4}
              value={form.data.message}
              onChange={(e) => form.setData('message', e.target.value)}
            />
          </Field>
          <Field
            label="Your email or mobile number (if you’d like to hear back)"
            error={form.errors.contact}
          >
            <Input
              value={form.data.contact}
              onChange={(e) => form.setData('contact', e.target.value)}
              autoComplete="email"
            />
          </Field>
          <div aria-hidden className="absolute -left-[9999px]">
            <label htmlFor="website">Website</label>
            <input
              id="website"
              tabIndex={-1}
              autoComplete="off"
              value={form.data.website}
              onChange={(e) => form.setData('website', e.target.value)}
            />
          </div>
          <Button type="submit" size="lg" loading={form.processing} className="w-fit">
            Send report
          </Button>
        </form>
      </section>
    </Site>
  );
}
