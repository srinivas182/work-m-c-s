import { Head, useForm } from '@inertiajs/react';
import { Lightbulb } from 'lucide-react';
import { Badge } from '@/design-system/components/badge';
import { Button } from '@/design-system/components/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/design-system/components/card';
import { Checkbox } from '@/design-system/components/choice';
import { EmptyState, PageHeader } from '@/design-system/components/feedback';
import { Field, Label } from '@/design-system/components/field';
import { Textarea } from '@/design-system/components/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/design-system/components/select';
import AppShell from '@/layouts/AppShell';
import { __ } from '@/i18n';
import { useState } from 'react';

type Status = 'received' | 'answered' | 'new' | 'planned' | 'building' | 'live' | 'declined';

interface Idea {
  id: string;
  need: string;
  area: string;
  sent: string;
  status: Status;
  code: string | null;
  title: string | null;
  live_in: string | null;
  reply: string | null;
  follow_up: boolean;
}

interface Props {
  ideas: Idea[];
  questions: Record<string, { label: string; options: string[] }>;
  areas: string[];
  rewards: { first: number; also: number; earned: number };
}

const AREA_LABELS: Record<string, string> = {
  website: 'My website',
  bookings: 'Bookings',
  shop: 'Selling products',
  payments: 'Getting paid',
  marketing: 'Finding customers',
  other: 'Something else',
};

function StatusBadge({ status }: { status: Status }) {
  switch (status) {
    case 'live':
      return <Badge tone="success">{__('Live')}</Badge>;
    case 'building':
      return <Badge tone="brand">{__('Being built')}</Badge>;
    case 'planned':
      return <Badge tone="info">{__('Planned')}</Badge>;
    case 'answered':
      return <Badge tone="success">{__('Already in WURK')}</Badge>;
    case 'declined':
      return <Badge>{__('Not for now')}</Badge>;
    default:
      return <Badge>{__('Received')}</Badge>;
  }
}

/** Account → Ideas for WURK (Sprint 102): what this business needs, and where each idea stands. */
export default function Ideas({ ideas, questions, areas, rewards }: Props) {
  const form = useForm({
    need: '',
    why: '',
    area: 'other',
    answers: {} as Record<string, string>,
    may_name: false,
    name_as: 'business',
    follow_up_of: null as string | null,
  });
  const [followUp, setFollowUp] = useState<Idea | null>(null);
  const questionList = Object.entries(questions);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    form.post(window.location.pathname, {
      preserveScroll: true,
      onSuccess: () => {
        form.reset();
        setFollowUp(null);
      },
    });
  };

  const tellMore = (idea: Idea) => {
    setFollowUp(idea);
    form.setData({ ...form.data, follow_up_of: idea.id, area: idea.area });
    document.querySelector<HTMLTextAreaElement>('#idea-form textarea')?.focus();
  };

  return (
    <AppShell title={__('Ideas for WURK')}>
      <Head title={__('Ideas for WURK')} />
      <div className="grid max-w-3xl gap-6">
        <PageHeader
          title={__('Ideas for WURK')}
          description={__(
            'What does your business need that WURK doesn’t do yet? We read every idea and build the best into WURK and its templates for your industry.',
          )}
        />
        <Card>
          <CardContent className="grid gap-1 pt-5 text-sm">
            <p>
              {__(
                'When your idea becomes part of WURK, you get :first WURK credits as a thank-you (:also if someone asked first).',
                { first: String(rewards.first), also: String(rewards.also) },
              )}
            </p>
            {rewards.earned > 0 && (
              <p className="text-success-11 font-medium">
                {__('You’ve earned :n credits for your ideas so far — thank you!', {
                  n: String(rewards.earned),
                })}
              </p>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{followUp ? __('Tell us more') : __('Share an idea')}</CardTitle>
          </CardHeader>
          <CardContent>
            <form id="idea-form" onSubmit={submit} className="grid gap-5">
              {followUp && (
                <p className="bg-surface-sunken rounded-lg p-3 text-sm">
                  {__('About:')} “{followUp.title ?? followUp.need}”{' '}
                  <button
                    type="button"
                    className="underline"
                    onClick={() => {
                      setFollowUp(null);
                      form.setData('follow_up_of', null);
                    }}
                  >
                    {__('Cancel')}
                  </button>
                </p>
              )}
              <Field
                label={__('What do you need?')}
                hint={__('In your own words — what would you like to do in WURK?')}
                error={form.errors.need}
                required
              >
                {(control) => (
                  <Textarea
                    {...control}
                    rows={4}
                    maxLength={2000}
                    value={form.data.need}
                    onChange={(e) => form.setData('need', e.target.value)}
                  />
                )}
              </Field>
              <Field
                label={__('Why does it matter to your business?')}
                hint={__('Optional — e.g. it would stop no-shows, or save an hour a day.')}
                error={form.errors.why}
              >
                <Textarea
                  rows={2}
                  maxLength={1000}
                  value={form.data.why}
                  onChange={(e) => form.setData('why', e.target.value)}
                />
              </Field>
              <Field label={__('Which part of your business?')} error={form.errors.area}>
                {(control) => (
                  <Select value={form.data.area} onValueChange={(v) => form.setData('area', v)}>
                    <SelectTrigger {...control}>
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      {areas.map((a) => (
                        <SelectItem key={a} value={a}>
                          {__(AREA_LABELS[a] ?? a)}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                )}
              </Field>

              {questionList.length > 0 && !followUp && (
                <fieldset className="grid gap-4">
                  <legend className="mb-1 text-sm font-semibold">
                    {__('A few quick questions about your business (optional)')}
                  </legend>
                  {questionList.map(([key, q]) => (
                    <Field key={key} label={__(q.label)}>
                      {(control) => (
                        <Select
                          value={form.data.answers[key] ?? ''}
                          onValueChange={(v) =>
                            form.setData('answers', { ...form.data.answers, [key]: v })
                          }
                        >
                          <SelectTrigger {...control}>
                            <SelectValue placeholder={__('Choose…')} />
                          </SelectTrigger>
                          <SelectContent>
                            {q.options.map((o) => (
                              <SelectItem key={o} value={o}>
                                {__(o)}
                              </SelectItem>
                            ))}
                          </SelectContent>
                        </Select>
                      )}
                    </Field>
                  ))}
                </fieldset>
              )}

              <div className="grid gap-2">
                <div className="flex items-start gap-2">
                  <Checkbox
                    id="idea-may-name"
                    checked={form.data.may_name}
                    onCheckedChange={(v) => form.setData('may_name', v === true)}
                  />
                  <Label htmlFor="idea-may-name" className="leading-snug font-normal">
                    {__(
                      'When it’s built, WURK may thank my business by name in its announcements.',
                    )}
                  </Label>
                </div>
                {form.data.may_name && (
                  <Field label={__('Thank us as')} className="pl-6">
                    {(control) => (
                      <Select
                        value={form.data.name_as}
                        onValueChange={(v) => form.setData('name_as', v)}
                      >
                        <SelectTrigger {...control}>
                          <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="business">{__('My business’s name')}</SelectItem>
                          <SelectItem value="first_name">{__('My first name')}</SelectItem>
                        </SelectContent>
                      </Select>
                    )}
                  </Field>
                )}
              </div>
              <div>
                <Button type="submit" disabled={form.processing}>
                  {__('Send to WURK')}
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>

        <section className="grid gap-3" aria-labelledby="your-ideas">
          <h2 id="your-ideas" className="font-display text-lg font-semibold">
            {__('Your ideas')}
          </h2>
          {ideas.length === 0 ? (
            <EmptyState
              icon={Lightbulb}
              title={__('No ideas yet')}
              description={__('Your ideas and what happens to them show here.')}
            />
          ) : (
            <ul className="grid gap-3">
              {ideas.map((idea) => (
                <li key={idea.id}>
                  <Card>
                    <CardContent className="grid gap-2 pt-5">
                      <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={idea.status} />
                        {idea.code && <span className="text-fg-muted text-xs">{idea.code}</span>}
                        <span className="text-fg-muted text-xs">{idea.sent}</span>
                      </div>
                      <p className="break-words whitespace-pre-line">{idea.need}</p>
                      {idea.title && idea.status !== 'received' && (
                        <p className="text-sm">
                          <span className="font-medium">{__('WURK calls it:')}</span> {idea.title}
                        </p>
                      )}
                      {idea.reply && (
                        <p className="bg-surface-sunken rounded-lg p-3 text-sm whitespace-pre-line">
                          {idea.reply}
                        </p>
                      )}
                      {idea.status === 'answered' && (
                        <div>
                          <Button variant="secondary" size="sm" onClick={() => tellMore(idea)}>
                            {__('It doesn’t cover what I need — tell WURK more')}
                          </Button>
                        </div>
                      )}
                    </CardContent>
                  </Card>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </AppShell>
  );
}
