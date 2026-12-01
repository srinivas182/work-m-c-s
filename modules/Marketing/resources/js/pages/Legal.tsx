import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Site, type SiteProps } from '../components/Site';

interface Company {
  name: string;
  address: string | null;
  registration: string | null;
}

interface LegalProps extends SiteProps {
  page: 'terms' | 'privacy';
  company: Company;
  contact: { support: string; privacy: string; security: string };
  updated: string;
}

type Section = { id: string; title: string; body: ReactNode[] };

const TITLES = { terms: 'Terms of service', privacy: 'Privacy notice (POPIA)' } as const;

/** The terms a business accepts when it signs up (Sprint 28: default text, version 1.0). */
function terms({ company, contact }: LegalProps): Section[] {
  const mail = (address: string) => (
    <a className="underline" href={`mailto:${address}`}>
      {address}
    </a>
  );
  return [
    {
      id: 'who',
      title: '1. Who we are and what these terms cover',
      body: [
        <>
          WURK is provided by {company.name}
          {company.registration ? ` (registration number ${company.registration})` : ''}
          {company.address ? `, ${company.address}` : ''} (“WURK”, “we”). These terms are the
          agreement between WURK and the business that signs up (“you”). They cover the WURK app,
          your WURK website, and everything you use through them.
        </>,
        'By creating a business on WURK, or by using it, you agree to these terms on behalf of your business. The person who signs up must be allowed to bind the business.',
      ],
    },
    {
      id: 'trial',
      title: '2. Your free trial',
      body: [
        'New businesses get a free trial (14 days unless the package says otherwise) with the package they chose. You can change package or cancel at any time during the trial, and pay nothing.',
        'If we ask for a card (or a debit order) when your trial starts, nothing is charged until the trial ends. We show you the date and the amount of your first payment, remind you 3 days before, and then charge it automatically. Cancel any time before that date and you pay nothing.',
        'If you start without a card, or the first payment doesn’t go through, you choose to pay to carry on when the trial ends; until you do, your business can only open Billing. Your website and data are kept.',
        'During the trial you may use every feature of our most complete package; from your first payment, the package you chose applies.',
      ],
    },
    {
      id: 'packages',
      title: '3. Packages, prices and payment',
      body: [
        <>
          Prices are shown on our{' '}
          <Link href="/pricing" className="underline">
            pricing page
          </Link>{' '}
          in rand and include VAT. You pay monthly or yearly in advance, by card or another method
          we offer.
        </>,
        'Your price stays the same for as long as you stay on your package. If we change a package’s price, it applies to new sign-ups and to businesses that change package — never silently to you.',
        'WURK Credits pay for things that cost us money each time, such as SMS, WhatsApp messages and WURK AI. Each package includes some credits every month; you can buy more. Unused included credits don’t carry over; credits you bought do.',
        'If a payment fails we try again and tell you. If it still isn’t paid after the days shown on your billing page, we may limit your business to viewing until it’s paid, and later suspend it. Your data is kept while your business is suspended.',
      ],
    },
    {
      id: 'cancel',
      title: '4. Changing package and cancelling',
      body: [
        'You can move to a bigger package at any time; you pay the difference for the rest of the period. A move to a smaller package starts at the end of the period you’ve paid for.',
        'You can cancel at any time in Settings → Billing. Your business stays open until the end of the period you’ve paid for and is not renewed after that. Monthly payments are not refunded for part of a month; where the Consumer Protection Act applies to your business, you keep every right it gives you.',
        'Instead of cancelling, a business on a monthly package can pause for 1 to 3 months at the pause price shown on the Pricing page. The pause starts when the paid month ends; the website and chat stay on, other features rest, and nothing is deleted. You can resume at any time, and the package is charged again from then.',
        'You can add one feature to a package that doesn’t include it, at the add-on price shown when you add it. You pay for the rest of the current period straight away and the add-on renews with your package. Removing it stops it at the end of the period you’ve paid for.',
        'After a business closes, we keep its data for 90 days so you can download all of it or start again where you left off; we email you a week before the end. After that we delete your business and its data when you ask us to, or in our regular clean-up of closed businesses, except what the law requires us to keep (such as invoices and health records for the periods the law sets).',
      ],
    },
    {
      id: 'yours',
      title: '5. Your business, your data, your customers',
      body: [
        'Everything you put into WURK — your customers, bookings, orders, pages, photos and files — stays yours. You give WURK permission to store and process it only to run WURK for you.',
        <>
          For your customers’ personal information, your business is the responsible party under
          POPIA and WURK is your operator: we process it only on your instructions and keep it safe,
          as our{' '}
          <Link href="/legal/privacy" className="underline">
            privacy notice
          </Link>{' '}
          explains. You are responsible for having a lawful reason to collect it, and for getting
          your customers’ consent where the law requires it (for example before sending them
          marketing).
        </>,
        'Payments from your customers go straight to your own payment provider account. WURK takes no commission on your sales and never holds your customers’ money.',
      ],
    },
    {
      id: 'use',
      title: '6. Using WURK fairly',
      body: [
        'You must not use WURK to break the law, to mislead or harm people, to send messages people didn’t agree to receive, to sell goods or services that are illegal in South Africa, or to upload anything you don’t have the right to use.',
        'You must not try to get into other businesses’ data, overload WURK, or get around its security or limits.',
        'Content you publish on your website must be true and yours to publish. Health practitioners must follow their professional body’s rules on advertising.',
        'If you break these rules we may remove the content, limit your account or, if it’s serious or keeps happening, close it. Unless the law or urgency prevents it, we tell you first and give you a chance to fix it.',
      ],
    },
    {
      id: 'ai',
      title: '7. WURK AI',
      body: [
        'WURK AI writes drafts, answers customers and suggests replies. It can make mistakes. Check what it writes before you publish or send it; you are responsible for what your business publishes and sends.',
        'Your content is not used to train AI models.',
      ],
    },
    {
      id: 'service',
      title: '8. Keeping WURK running',
      body: [
        'We work hard to keep WURK available all day, every day, and back up your data every day. Sometimes we need short maintenance windows; we keep them outside business hours where we can and announce longer ones.',
        'We keep improving WURK. We may change or retire features; if a change takes away something you rely on, we tell you in good time.',
      ],
    },
    {
      id: 'liability',
      title: '9. Responsibility',
      body: [
        'We provide WURK with reasonable skill and care. To the extent the law allows, WURK is not responsible for indirect losses (such as lost profits) and our total responsibility to you in any 12 months is limited to what you paid us in those 12 months.',
        'Nothing in these terms limits responsibility that the law doesn’t allow to be limited, or your rights under the Consumer Protection Act where it applies to you.',
      ],
    },
    {
      id: 'changes',
      title: '10. Changes to these terms',
      body: [
        'If we change these terms, we tell you at least 30 days before the change takes effect (sooner only when the law requires it). If you don’t agree, you can cancel before then.',
      ],
    },
    {
      id: 'law',
      title: '11. Law and disputes',
      body: [
        'These terms are governed by the law of South Africa. If something goes wrong, please talk to us first — most things are sorted quickly. If we can’t agree, either of us may go to the South African courts.',
        <>Questions about these terms: {mail(contact.support)}.</>,
      ],
    },
    {
      id: 'ecta',
      title: '12. Information under the ECT Act (section 43)',
      body: [
        <>
          {company.name}
          {company.registration ? `, registration number ${company.registration}` : ''}
          {company.address ? `, ${company.address}` : ''}. Email: {mail(contact.support)}. Website:
          this site. Prices include VAT; payment is in advance as described in section 3; you can
          cancel as described in section 4.
        </>,
      ],
    },
  ];
}

/** How WURK handles personal information under POPIA (Sprint 28: default text, version 1.0). */
function privacy({ company, contact }: LegalProps): Section[] {
  const mail = (address: string) => (
    <a className="underline" href={`mailto:${address}`}>
      {address}
    </a>
  );
  return [
    {
      id: 'summary',
      title: 'In short',
      body: [
        'WURK keeps business owners’ and their customers’ information in South Africa, uses it only to run WURK, never sells it, and never uses it to advertise to anyone. You can see, download, correct or delete your information at any time.',
      ],
    },
    {
      id: 'roles',
      title: '1. Who is responsible',
      body: [
        <>
          {company.name} is the responsible party for the personal information of people who sign up
          for and use WURK: business owners and their teams, agents, and visitors to this website.
        </>,
        'For the customers of businesses that use WURK, the business is the responsible party and WURK is its operator: we process that information only for the business, on its instructions. If you are a customer of a business on WURK, contact that business about your information — or use “My information” in your account on its website.',
      ],
    },
    {
      id: 'what',
      title: '2. What we collect',
      body: [
        'Your name, email address, mobile number and business details when you sign up; your package and payment history (card numbers are held by the payment provider, never by WURK).',
        'What you and your team put into WURK to run your business.',
        'How WURK is used — sign-ins, the pages you open and errors — to keep it secure and working well. On this website we count visits without advertising trackers or third-party cookies.',
      ],
    },
    {
      id: 'why',
      title: '3. Why we use it',
      body: [
        'To provide WURK under our agreement with your business; to bill you; to keep WURK secure and prevent fraud; to give support; to meet legal duties (such as tax records); and to tell you about WURK — you can stop those messages at any time.',
        'We never sell personal information and never use it to advertise to anyone.',
      ],
    },
    {
      id: 'share',
      title: '4. Who we share it with',
      body: [
        'Only service providers that help us run WURK, under written agreements that require them to protect it: hosting in South Africa, payment providers, and SMS, WhatsApp and email delivery.',
        'WURK AI uses AI providers that may process the text you ask about outside South Africa. We use only providers that do not train their models on your information and that protect it at least as well as POPIA requires (section 72). WhatsApp messages pass through Meta’s systems, which may be outside South Africa.',
        'We share information with authorities only when the law requires it.',
      ],
    },
    {
      id: 'where',
      title: '5. Where it is kept and how it is protected',
      body: [
        'Your data is stored in South Africa, each business’s data kept apart from every other’s. It is encrypted when sent, and sensitive records (such as health records) are encrypted when stored. Access is limited to what each person’s role needs and recorded.',
        <>
          Read more on{' '}
          <Link href="/trust" className="underline">
            how we look after your data
          </Link>
          .
        </>,
      ],
    },
    {
      id: 'keep',
      title: '6. How long we keep it',
      body: [
        'While your business uses WURK, and for 90 days after it closes (so it can download everything or start again). After that it is deleted when the business asks, or in our regular clean-up of closed businesses, except what the law requires us to keep: invoices and tax records for 5 years, and health records for the periods health law sets (at least 6 years).',
        'Backups are kept for a limited time and then overwritten.',
      ],
    },
    {
      id: 'rights',
      title: '7. Your rights',
      body: [
        'You can ask to see the personal information we hold about you, have it corrected or deleted, object to how we use it, and withdraw consent you gave (for example to marketing). Business owners can do most of this themselves in WURK; customers can use “My information” on the business’s website.',
        <>
          To ask us, email our Information Officer at {mail(contact.privacy)}. We answer within 30
          days.
        </>,
        <>
          If you’re not happy with our answer, you may complain to the Information Regulator (South
          Africa):{' '}
          <a
            className="underline"
            href="https://inforegulator.org.za"
            rel="noopener"
            target="_blank"
          >
            inforegulator.org.za
          </a>
          , complaints.IR@inforegulator.org.za.
        </>,
      ],
    },
    {
      id: 'breach',
      title: '8. If something goes wrong',
      body: [
        <>
          If personal information is accessed by someone who shouldn’t have it, we tell the
          Information Regulator and the people affected as soon as we reasonably can, as POPIA
          requires — and, for customers of a business, we tell the business straight away. Found a
          security problem? See{' '}
          <Link href="/security" className="underline">
            reporting a security problem
          </Link>{' '}
          or email {mail(contact.security)}.
        </>,
      ],
    },
    {
      id: 'children',
      title: '9. Children',
      body: [
        'WURK is for businesses and is not meant for children. Businesses that keep information about children (for example a tutoring centre) must have a parent’s or guardian’s consent, as POPIA requires.',
      ],
    },
    {
      id: 'changes',
      title: '10. Changes to this notice',
      body: [
        'If we change this notice in a way that matters, we tell business owners by email at least 30 days before. The date at the top shows when it last changed.',
      ],
    },
  ];
}

/** /legal/terms and /legal/privacy (Sprint 28): WURK's default terms and POPIA notice, version 1.0. */
export default function Legal(props: LegalProps) {
  const title = TITLES[props.page];
  const sections = props.page === 'terms' ? terms(props) : privacy(props);
  return (
    <Site
      {...props}
      title={title}
      description={
        props.page === 'terms'
          ? 'The terms for using WURK: free trial, packages and prices, cancelling, your data and fair use.'
          : 'How WURK collects, uses, protects and keeps personal information under POPIA, and your rights.'
      }
    >
      <article className="mx-auto max-w-3xl px-5 pt-10 sm:px-8">
        <h1 className="font-display text-4xl font-extrabold tracking-[-0.03em]">{title}</h1>
        <p className="mt-3 text-sm text-[#1A1433]/70">Version 1.0 · Last updated {props.updated}</p>
        <nav
          aria-label="On this page"
          className="mt-8 rounded-xl bg-white p-5 ring-1 ring-[#1A1433]/10"
        >
          <p className="font-display font-bold">On this page</p>
          <ol className="mt-2 grid gap-1 text-[15px]">
            {sections.map((s) => (
              <li key={s.id}>
                <a className="underline-offset-2 hover:underline" href={`#${s.id}`}>
                  {s.title}
                </a>
              </li>
            ))}
          </ol>
        </nav>
        {sections.map((s) => (
          <section
            key={s.id}
            id={s.id}
            aria-labelledby={`${s.id}-h`}
            className="mt-10 scroll-mt-24"
          >
            <h2 id={`${s.id}-h`} className="font-display text-2xl font-bold">
              {s.title}
            </h2>
            <div className="mt-3 grid gap-3 text-[17px] leading-relaxed text-[#1A1433]/80">
              {s.body.map((b, i) => (
                <p key={i}>{b}</p>
              ))}
            </div>
          </section>
        ))}
      </article>
    </Site>
  );
}
