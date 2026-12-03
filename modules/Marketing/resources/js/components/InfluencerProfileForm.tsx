import { router, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { Button } from '@/design-system/components/button';
import { Checkbox } from '@/design-system/components/choice';
import { Field } from '@/design-system/components/field';
import { Input, Textarea } from '@/design-system/components/input';
import { __ } from '@/i18n';
import { NICHE_NAMES, PLATFORM_NAMES } from '../influencers';
import { InfluencerAvatar } from './InfluencerAvatar';

export interface ProfileFormData {
  id: string;
  slug: string;
  name: string;
  phone: string | null;
  email: string | null;
  bio: string | null;
  photo: string | null;
  city: string | null;
  suburb: string | null;
  niches: string[];
  languages: string[];
  platforms: { platform: string; handle: string; url: string; followers: number }[];
  rates: string | null;
  samples: { url: string; caption: string }[];
  hasPayout: boolean;
  status: string;
  plan: string;
  plan_until: string | null;
  plan_requested: string | null;
  verified: boolean;
  sample: boolean;
  missing: string[];
  completeness: number;
}

/**
 * The influencer profile (Sprint 69), the same for HQ and the influencer. Bank details are write-only: never sent back
 * to the page, replaced only when all three are filled in.
 */
export function InfluencerProfileForm({
  profile,
  niches,
  platforms,
  action,
  photoAction,
  maxSamples,
}: {
  profile: ProfileFormData;
  niches: string[];
  platforms: string[];
  action: string;
  photoAction: string;
  /** 0 = no limit */
  maxSamples: number;
}) {
  const form = useForm({
    name: profile.name,
    bio: profile.bio ?? '',
    city: profile.city ?? '',
    suburb: profile.suburb ?? '',
    niches: profile.niches,
    languages: profile.languages.join(', '),
    platforms: profile.platforms,
    rates: profile.rates ?? '',
    samples: profile.samples,
    payout: { holder: '', bank: '', account: '', branch: '' },
  });
  const errors = form.errors as Record<string, string | undefined>;
  const canAddSample = maxSamples === 0 || form.data.samples.length < maxSamples;
  return (
    <div className="grid gap-6">
      <div className="flex flex-wrap items-center gap-4">
        <InfluencerAvatar name={profile.name} photo={profile.photo} size="lg" />
        <label className="grid gap-1 text-sm font-medium">
          {profile.photo ? __('Change photo') : __('Add a photo')}
          <input
            type="file"
            accept="image/jpeg,image/png,image/webp"
            className="text-sm"
            onChange={(e) => {
              const file = e.target.files?.[0];
              if (file)
                router.post(
                  photoAction,
                  { photo: file },
                  { forceFormData: true, preserveScroll: true },
                );
            }}
          />
          <span className="text-fg-muted text-xs">
            {__('A clear photo of your face. JPG or PNG, up to 4 MB.')}
          </span>
        </label>
      </div>
      <form
        className="grid gap-5"
        onSubmit={(e) => {
          e.preventDefault();
          form.transform((d) => ({
            ...d,
            languages: d.languages
              .split(',')
              .map((l) => l.trim())
              .filter(Boolean),
          }));
          form.put(action, { preserveScroll: true });
        }}
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={__('Name people know you by')} error={errors.name} required>
            <Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
          </Field>
          <Field
            label={__('Your rates, in your words')}
            hint={__('e.g. From R500 a post, or commission only')}
            error={errors.rates}
          >
            <Input
              value={form.data.rates}
              onChange={(e) => form.setData('rates', e.target.value)}
            />
          </Field>
          <Field label={__('Town or city')} error={errors.city} required>
            <Input value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} />
          </Field>
          <Field label={__('Suburb or area')} error={errors.suburb}>
            <Input
              value={form.data.suburb}
              onChange={(e) => form.setData('suburb', e.target.value)}
            />
          </Field>
        </div>
        <Field
          label={__('About you')}
          hint={__('At least 40 characters: what you post and who follows you.')}
          error={errors.bio}
          required
        >
          <Textarea
            rows={3}
            maxLength={600}
            value={form.data.bio}
            onChange={(e) => form.setData('bio', e.target.value)}
          />
        </Field>
        <fieldset className="grid gap-2">
          <legend className="text-sm font-medium">{__('What you post about (up to 5)')}</legend>
          <div className="flex flex-wrap gap-3">
            {niches.map((n) => (
              <label key={n} className="flex items-center gap-2 text-sm">
                <Checkbox
                  checked={form.data.niches.includes(n)}
                  onCheckedChange={(on) =>
                    form.setData(
                      'niches',
                      on
                        ? [...form.data.niches, n].slice(0, 5)
                        : form.data.niches.filter((x) => x !== n),
                    )
                  }
                />
                {NICHE_NAMES[n] ?? n}
              </label>
            ))}
          </div>
          {errors.niches && <p className="text-danger-11 text-sm">{errors.niches}</p>}
        </fieldset>
        <Field
          label={__('Languages')}
          hint={__('Separate with commas, e.g. English, isiZulu')}
          error={errors.languages}
        >
          <Input
            value={form.data.languages}
            onChange={(e) => form.setData('languages', e.target.value)}
          />
        </Field>
        <fieldset className="grid gap-3">
          <legend className="text-sm font-medium">{__('Where you post')}</legend>
          {form.data.platforms.map((p, idx) => (
            <div
              key={idx}
              className="grid gap-2 sm:grid-cols-[9rem_1fr_1fr_8rem_auto] sm:items-end"
            >
              <Field label={__('Platform')}>
                <select
                  className="border-border bg-surface h-10 rounded-md border px-2 text-sm"
                  value={p.platform}
                  onChange={(e) =>
                    form.setData(
                      'platforms',
                      form.data.platforms.map((x, i) =>
                        i === idx ? { ...x, platform: e.target.value } : x,
                      ),
                    )
                  }
                >
                  {platforms.map((pl) => (
                    <option key={pl} value={pl}>
                      {PLATFORM_NAMES[pl] ?? pl}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label={__('Handle')} error={errors[`platforms.${idx}.handle`]}>
                <Input
                  value={p.handle}
                  onChange={(e) =>
                    form.setData(
                      'platforms',
                      form.data.platforms.map((x, i) =>
                        i === idx ? { ...x, handle: e.target.value } : x,
                      ),
                    )
                  }
                />
              </Field>
              <Field label={__('Link (https://…)')} error={errors[`platforms.${idx}.url`]}>
                <Input
                  value={p.url}
                  onChange={(e) =>
                    form.setData(
                      'platforms',
                      form.data.platforms.map((x, i) =>
                        i === idx ? { ...x, url: e.target.value } : x,
                      ),
                    )
                  }
                />
              </Field>
              <Field label={__('Followers')} error={errors[`platforms.${idx}.followers`]}>
                <Input
                  inputMode="numeric"
                  value={String(p.followers)}
                  onChange={(e) =>
                    form.setData(
                      'platforms',
                      form.data.platforms.map((x, i) =>
                        i === idx
                          ? { ...x, followers: Number(e.target.value.replace(/\D/g, '')) || 0 }
                          : x,
                      ),
                    )
                  }
                />
              </Field>
              <Button
                type="button"
                variant="ghost"
                aria-label={__('Remove')}
                onClick={() =>
                  form.setData(
                    'platforms',
                    form.data.platforms.filter((_, i) => i !== idx),
                  )
                }
              >
                <Trash2 />
              </Button>
            </div>
          ))}
          {form.data.platforms.length < 6 && (
            <Button
              type="button"
              variant="secondary"
              className="justify-self-start"
              onClick={() =>
                form.setData('platforms', [
                  ...form.data.platforms,
                  { platform: platforms[0] ?? 'instagram', handle: '', url: '', followers: 0 },
                ])
              }
            >
              <Plus /> {__('Add a platform')}
            </Button>
          )}
        </fieldset>
        <fieldset className="grid gap-3">
          <legend className="text-sm font-medium">
            {__('Samples of your work (at least 3)')}
            {maxSamples > 0 && (
              <span className="text-fg-muted font-normal">
                {' '}
                · {__('your plan allows :n', { n: String(maxSamples) })}
              </span>
            )}
          </legend>
          {form.data.samples.map((s, idx) => (
            <div key={idx} className="grid gap-2 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
              <Field
                label={__('Link to the post (https://…)')}
                error={errors[`samples.${idx}.url`]}
              >
                <Input
                  value={s.url}
                  onChange={(e) =>
                    form.setData(
                      'samples',
                      form.data.samples.map((x, i) =>
                        i === idx ? { ...x, url: e.target.value } : x,
                      ),
                    )
                  }
                />
              </Field>
              <Field label={__('What it was')}>
                <Input
                  value={s.caption}
                  onChange={(e) =>
                    form.setData(
                      'samples',
                      form.data.samples.map((x, i) =>
                        i === idx ? { ...x, caption: e.target.value } : x,
                      ),
                    )
                  }
                />
              </Field>
              <Button
                type="button"
                variant="ghost"
                aria-label={__('Remove')}
                onClick={() =>
                  form.setData(
                    'samples',
                    form.data.samples.filter((_, i) => i !== idx),
                  )
                }
              >
                <Trash2 />
              </Button>
            </div>
          ))}
          {errors.samples && <p className="text-danger-11 text-sm">{errors.samples}</p>}
          {canAddSample && (
            <Button
              type="button"
              variant="secondary"
              className="justify-self-start"
              onClick={() =>
                form.setData('samples', [...form.data.samples, { url: '', caption: '' }])
              }
            >
              <Plus /> {__('Add a sample')}
            </Button>
          )}
        </fieldset>
        <fieldset className="grid gap-3">
          <legend className="text-sm font-medium">
            {__('Where your earnings are paid')}
            <span className="text-fg-muted font-normal">
              {' · '}
              {profile.hasPayout
                ? __('saved — fill in all three only to change them')
                : __('not added yet')}
            </span>
          </legend>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label={__('Account holder')} error={errors['payout.holder']}>
              <Input
                autoComplete="off"
                value={form.data.payout.holder}
                onChange={(e) =>
                  form.setData('payout', { ...form.data.payout, holder: e.target.value })
                }
              />
            </Field>
            <Field label={__('Bank')} error={errors['payout.bank']}>
              <Input
                autoComplete="off"
                value={form.data.payout.bank}
                onChange={(e) =>
                  form.setData('payout', { ...form.data.payout, bank: e.target.value })
                }
              />
            </Field>
            <Field label={__('Account number')} error={errors['payout.account']}>
              <Input
                autoComplete="off"
                inputMode="numeric"
                value={form.data.payout.account}
                onChange={(e) =>
                  form.setData('payout', { ...form.data.payout, account: e.target.value })
                }
              />
            </Field>
            <Field label={__('Branch code')} error={errors['payout.branch']}>
              <Input
                autoComplete="off"
                inputMode="numeric"
                value={form.data.payout.branch}
                onChange={(e) =>
                  form.setData('payout', { ...form.data.payout, branch: e.target.value })
                }
              />
            </Field>
          </div>
        </fieldset>
        <Button type="submit" className="justify-self-start" loading={form.processing}>
          {__('Save profile')}
        </Button>
      </form>
    </div>
  );
}

/** "85% complete — still needs: a photo, …" */
export function Completeness({
  profile,
}: {
  profile: Pick<ProfileFormData, 'completeness' | 'missing'>;
}) {
  return (
    <div className="grid gap-2">
      <div className="flex items-center justify-between text-sm font-medium">
        <span>{__('Profile complete')}</span>
        <span className="tabular-nums">{profile.completeness}%</span>
      </div>
      <div
        className="bg-sunken h-2 overflow-hidden rounded-full"
        role="progressbar"
        aria-valuenow={profile.completeness}
        aria-valuemin={0}
        aria-valuemax={100}
        aria-label={__('Profile complete')}
      >
        <div className="bg-brand-9 h-full" style={{ width: `${profile.completeness}%` }} />
      </div>
      {profile.missing.length > 0 && (
        <p className="text-fg-muted text-sm">
          {__('Still needs:')} {profile.missing.join(', ')}
        </p>
      )}
    </div>
  );
}
