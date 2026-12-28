"""Legal & accounting — Sprint 135b: attorneys, accountants and business registration, redesigned. Three designs:

A  Law firm (Mokoena Dube Attorneys, Umhlanga) — Formal, oxblood and champagne: a brand-colour panel with a numbered
   "What do you need help with?" index that opens the consultation booking with the matter chosen, a full-height photo,
   practice areas, the first consultation, what to bring, fees, the attorneys and a secure document upload.
B  Accounting & tax practice (Ntsika Accounting & Tax, Hatfield) — Modern, teal and coral: "I need…" choices (personal
   tax, sole trader, small company), monthly packages with prices, one-off services, switching in three steps and a
   document drop-off.
C  Business registration & compliance (Vula Business Hub, Braamfontein) — Bold, royal blue and sunflower: three steps
   across the opening, a price list with turnaround times and an Order button on each, what you'll need, and reviews.

Judged against the ThemeForest law and accounting packs (scales, gavels and columns on dark navy), Xero-partner
accounting sites that hide their prices, and cheap-looking online CIPC agents. No scales, gavels or flags here; every
design says what to bring, how long it takes and how fees work. Prices, reviews, team and addresses are the example
business's and show only in previews; owners start with "Ask us", no reviews and their own name.
"""
from urllib.parse import quote as quote_url

from lib import *


def bookable(t, page, id, kicker, heading, rows, intro='', note='', book='/booking'):
    """A price list in groups with Book buttons: (group, name, description, duration, rand, from?)."""
    b = sig(priced(t, page, id, heading, [(n, d, du, r, f) for g, n, d, du, r, f in rows], intro=intro, note=note),
            layout='bookable', kicker=kicker, bookHref=book, **({'bookLabel': 'Order'} if book == '/order' else {}))
    for item, row in zip(b['props']['items'], rows):
        item['group'] = row[0]
    for item, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['items'], rows):
        item['group'] = row[0]
    return b


def members(t, page, heading, intro, rows):
    """Registrations and memberships: empty for owners (only their own real ones); the example shows (name, detail)."""
    b = blk('accreditations', 'Accreditations', heading=heading, intro=intro, items=[])
    t.sb(page, 'accreditations', items=[{'name': n, 'logo': '', 'detail': d} for n, d in rows])
    return b


def closing(id, kicker, heading, text, photo, label, href, second=('', '')):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


# ───────────────────────── A · Law firm — Mokoena Dube Attorneys (Formal) ─────────────────────────
t = T('legal-accounting', 'law-firm', 'Law firm', 1,
      'A law firm: a numbered “What do you need help with?” index beside a full-height photo, practice areas, the first '
      'consultation, what to bring, fees, the attorneys and a secure document upload.',
      '#5A1E2B', '#D8C3A5', 'atelier', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Family, property, estates, labour and business law in Durban — practical advice from attorneys who explain things plainly.'
t.button = ('Book a consultation', '/booking')
t.sample('Mokoena Dube Attorneys', 'Umhlanga')
t.footer_contact = dict(address='8th Floor, 2 Ncondo Place, Umhlanga Ridge, Durban', phone='031 000 0040', whatsapp='071 000 0040',
                        email='consult@mokoenadube.co.za', hours='Mon–Fri 08:00–17:00')
robe = t.img('robe', 'An advocate in court dress', 'Court dress (portrait)', 'woman lawyer court dress portrait', 'landmark')
desk = t.img('desk', 'An attorney reviewing documents at her desk', 'An attorney (portrait)', 'woman lawyer documents office desk', 'scale')
documents = t.img('documents', 'Working through a client’s documents', 'Documents (portrait)', 'businessman documents tablet desk', 'file-text')
court = t.img('court', 'Two advocates preparing in court', 'In court (landscape)', 'female lawyers courtroom', 'landmark')
partners = t.img('counsel', 'An attorney on a call outside the courts', 'On the move (portrait)', 'businessman formal attire phone outdoors', 'phone')
deal = t.img('deal', 'Celebrating a settled matter with clients', 'A matter settled (portrait)', 'business professionals celebrate deal office', 'users')
consult = t.img('consult', 'An attorney listening to a client in a first consultation', 'A consultation (landscape)', 'lawyer client consultation table', 'message-circle')
listen = t.img('listen', 'Taking notes while a client explains', 'Taking notes (landscape)', 'consultant notes client table', 'message-circle')
notes = t.img('notes', 'An attorney thinking through a client’s matter', 'Thinking it through (portrait)', 'woman consultant thinking client', 'file-text')
office = t.img('office', 'An attorney talking a client through her options', 'Options explained (landscape)', 'consultant explaining client table', 'message-circle')

A_MATTERS = ['Family & divorce', 'Property & transfers', 'Wills & estates', 'Labour & employment', 'Business & contracts']

t.page('home', 'Home', [
    sig(hero('counsel', 'Know where you stand — and the cost — after one meeting.',
             'Family, property, estates, labour and business law in Durban. Your options in plain language and a written fee estimate before you commit to anything.',
             ('Book a consultation', '/booking'), ('How our fees work', '/fees'), images=[robe], facts=A_MATTERS),
        kicker='Attorneys · Umhlanga, Durban', factsLabel='What do you need help with?'),
    stats('facts', 'Before you call', [('30 min', 'first consultation'), ('48 hrs', 'to a written fee estimate'), ('Online', 'or in Umhlanga'), ('Secure', 'document upload')]),
    sig(cards(t, 'home', 'areas', 'Practice areas', 'How we can help.', [
        ('Family & divorce', 'Divorce, maintenance, custody and parenting plans.', listen, 0, '/family'),
        ('Property & transfers', 'Transfers, bonds, leases and disputes.', documents, 0, '/property'),
        ('Wills & estates', 'Wills, trusts and winding up an estate.', notes, 0, '/estates'),
        ('Labour & employment', 'Dismissals, CCMA, contracts and policies.', court, 0, '/labour'),
        ('Business & contracts', 'Agreements, company matters and debt recovery.', partners, 0, '/business')],
        intro='Tap an area to see what to expect, what to bring and how fees work.'), layout='mosaic'),
    steps('first', 'Your first consultation', [('Book', 'Online, by phone or WhatsApp — in person or on video.'), ('Tell us', 'What happened, what you want, and your questions.'),
                                                ('Your options', 'In plain language, with the risks.'), ('A fee estimate', 'In writing, within 48 hours.')]),
    sig(image_text('plain', 'Plain language, from day one', 'Legal problems are stressful enough. We tell you where you stand, what it will cost and how long it takes — and we answer your messages.',
                   consult, side='right', button=('Book a consultation', '/booking')),
        layout='overlap', kicker='How we work', image2=desk['src'], image2Alt=desk['alt']),
    sig(features('bring', 'What to bring to your consultation', [
        ('check', 'Your ID', 'And the other person’s details, if there is one.'), ('message', 'Letters & messages', 'Anything you’ve received or sent.'),
        ('calendar', 'Dates', 'When things happened, roughly is fine.'), ('star', 'Your questions', 'Write them down so nothing is missed.')]),
        layout='icons', kicker='Be prepared', intro='You can also upload documents before we meet.'),
    members(t, 'home', 'Admitted and regulated', 'Check our registrations with each body.', [('Legal Practice Council', 'Admitted attorneys'), ('KwaZulu-Natal Law Society', 'Members'), ('Conveyancer & notary', 'Admitted by the High Court')]),
    crew(t, 'home', 'Our attorneys', 'Admitted attorneys who explain, and answer.', [
        ('Lindiwe Mokoena', 'Director · Family & estates', 'Twenty years in family law and estates.', 'notes'),
        ('Sipho Dube', 'Director · Property & business', 'Conveyancer and notary.', 'documents'),
        ('Zinhle Ndlovu', 'Associate · Labour', 'CCMA and Labour Court matters.', 'robe')]),
    sig(said(t, 'home', 'Clients say', [
        ('They explained my divorce options so clearly that I finally slept that night.', 'Nomsa K.', 'Family law', 5),
        ('Our transfer went through on time and they kept us updated every week.', 'The Govender family', 'Property transfer', 5),
        ('Honest about my CCMA chances, and right.', 'Bongani M.', 'Labour', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('What does a first consultation cost?', 'We tell you the fee when you book — and it’s deducted if you instruct us.'),
                                     ('Can we meet online?', 'Yes, on video, anywhere in South Africa.'),
                                     ('Do you do legal aid or contingency work?', 'Ask us — some matters qualify, and we’ll tell you honestly.')]),
        layout='split', kicker='Questions', intro='Fees, online meetings and contingency.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Talk to an attorney', 'Start with one consultation.', 'Thirty minutes to understand where you stand. Upload documents beforehand if you like.',
            office, 'Book a consultation', '/booking', ('Send documents', '/documents')),
], seo_title='Attorneys in Durban and Umhlanga — Mokoena Dube Attorneys',
   seo_description='Family, property, wills and estates, labour and business law. Plain-language advice, written fee estimates and secure document upload.')


def a_hero(heading, text, photo, facts=A_MATTERS, label='What do you need help with?'):
    return sig(hero('counsel', heading, text, ('Book a consultation', '/booking'), ('How our fees work', '/fees'), images=[photo], facts=facts),
               kicker='Mokoena Dube Attorneys', factsLabel=label)


def area(key, title, heading, text, photo, helps, expect, bring):
    t.page(key, title, [
        a_hero(heading, text, photo, facts=[h for h, _ in helps][:5], label='We help with'),
        features('help', 'How we help', [('check', h, d) for h, d in helps]),
        steps('expect', 'What to expect', expect),
        image_text('bring', 'What to bring', bring, consult if photo is not consult else listen, side='right', button=('Book a consultation', '/booking?service=' + quote_url(title))),
    ])


area('family', 'Family & divorce', 'Family & divorce', 'Divorce, maintenance and children — handled with care, and with your future in mind.', listen,
     [('Divorce', 'Uncontested and contested.'), ('Maintenance', 'Claims, increases and enforcement.'), ('Children', 'Custody, contact and parenting plans.'), ('Protection orders', 'Urgent help when you need it.')],
     [('Consultation', 'Your situation and options.'), ('Strategy', 'Settle or go to court — your choice.'), ('Papers', 'Drafted, served and filed.'), ('Outcome', 'A settlement or an order.')],
     'Your ID, your marriage certificate, any court orders, and a list of income and expenses. If there are children, their birth certificates.')
area('property', 'Property & transfers', 'Property & transfers', 'Transfers, bonds and leases — on time, with updates every week.', documents,
     [('Transfers', 'Buying or selling, start to registration.'), ('Bonds', 'Registration and cancellation.'), ('Leases', 'Drafted and checked.'), ('Disputes', 'Evictions and defects.')],
     [('Instruction', 'From the estate agent or you.'), ('Documents', 'FICA, rates and clearances.'), ('Lodgement', 'At the Deeds Office.'), ('Registration', 'Keys and a final statement.')],
     'Your ID, proof of address, the offer to purchase and your bond approval, if you have one.')
area('estates', 'Wills & estates', 'Wills & estates', 'Your wishes in writing, and help for families when someone passes away.', notes,
     [('Wills', 'Drafted and kept safe.'), ('Trusts', 'Family and testamentary trusts.'), ('Winding up estates', 'From reporting to final account.'), ('Disputes', 'When a will is challenged.')],
     [('Talk', 'What you have and who it’s for.'), ('Draft', 'Your will, in plain language.'), ('Sign', 'With witnesses, at our office.'), ('Safekeeping', 'We keep the original safe.')],
     'Your ID, a list of what you own and owe, and the names of the people you want to look after things.')
area('labour', 'Labour & employment', 'Labour & employment', 'For employees and employers — dismissals, the CCMA and contracts.', court,
     [('Unfair dismissal', 'At the CCMA and Labour Court.'), ('Disciplinary hearings', 'Representation and chairing.'), ('Contracts & policies', 'For employers.'), ('Retrenchments', 'Done fairly and lawfully.')],
     [('Consultation', 'Your case, and your chances.'), ('Papers', 'Referral or response.'), ('CCMA', 'Conciliation and arbitration.'), ('Outcome', 'Settlement or award.')],
     'Your contract, payslips, any warnings or letters, and the dismissal letter if you have one.')
area('business', 'Business & contracts', 'Business & contracts', 'Agreements, company matters and getting paid what you’re owed.', partners,
     [('Contracts', 'Drafted, checked and negotiated.'), ('Shareholders', 'Agreements and disputes.'), ('Debt recovery', 'Letters of demand to judgment.'), ('Compliance', 'POPIA and consumer law.')],
     [('Consultation', 'What you need and why.'), ('Quote', 'A fixed fee where we can.'), ('Draft', 'Clear terms, negotiated.'), ('Sign', 'And we keep a copy.')],
     'Any existing agreements, your company documents and the correspondence so far.')

t.page('fees', 'Fees', [
    a_hero('How our fees work', 'A written estimate before we start, and fixed fees where we can.', office),
    text('fees', 'Clear fees', 'We tell you the consultation fee when you book. After it, you get a written fee estimate within 48 hours — a fixed fee for wills, transfers and many contracts, and an hourly estimate with a cap for litigation.'),
    faq('feeq', 'Fee questions', [('Do I pay a deposit?', 'For litigation, yes — shown in your estimate.'), ('Can I pay in instalments?', 'Ask us; we often agree a plan.'), ('Will costs change?', 'Only after we’ve told you why, in writing.')]),
])

t.page('team', 'Our team', [
    a_hero('Our team', 'Admitted attorneys, a conveyancer and a notary.', partners),
    crew(t, 'team', 'The team', 'The people who’ll handle your matter.', [
        ('Lindiwe Mokoena', 'Director · Family & estates', 'Twenty years in family law and estates.', 'notes'),
        ('Sipho Dube', 'Director · Property & business', 'Conveyancer and notary.', 'documents'),
        ('Zinhle Ndlovu', 'Associate · Labour', 'CCMA and Labour Court matters.', 'robe')]),
    sig(gallery('office', 'Our offices', [court, consult, deal, notes]), layout='strip'),
])

t.page('documents', 'Send documents', [
    a_hero('Send us your documents', 'Letters, contracts or court papers — sent safely, straight to your attorney.', notes, facts=['Sent only to your attorney', 'Photos or PDFs', 'We confirm we’ve received them'], label='Good to know'),
    quote('Send your documents', 'Attach photos or PDFs. Only your attorney sees them.', A_MATTERS, questions=[('Your documents', 'file', '', 'yes')],
          details='Anything we should know?', submit='Send securely'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Fees, consultations, online meetings and confidentiality.', desk),
    faq('faq', 'Questions', [('What does a consultation cost?', 'We tell you when you book.'), ('Can we meet online?', 'Yes, on video.'), ('Is what I tell you confidential?', 'Yes — protected by attorney–client privilege.'),
                             ('How long will my matter take?', 'We give you a realistic timeline in your fee estimate.'), ('Do you work outside Durban?', 'Yes, across KwaZulu-Natal, and online.'),
                             ('Can I pay in instalments?', 'Often — ask us.')]),
])

t.page('booking', 'Book', [
    book('Book a consultation', 'Choose the matter and a time — in Umhlanga or on video.'),
    reach(t, 'booking', 'Contact us', 'Urgent? Call or WhatsApp.', '8th Floor, 2 Ncondo Place, Umhlanga Ridge, Durban', '031 000 0040', '071 000 0040', 'consult@mokoenadube.co.za'),
], menu=False)
menu_items(t, [('Practice areas', [('Family & divorce', 'family'), ('Property & transfers', 'property'), ('Wills & estates', 'estates'), ('Labour & employment', 'labour'), ('Business & contracts', 'business')]),
               ('Fees', 'fees'), ('Team', 'team'), ('FAQs', 'faqs')])
footer_links(t, [('Send documents', 'documents'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Accounting & tax — Ntsika Accounting & Tax (Modern) ─────────────────────────
t = T('legal-accounting', 'accounting-practice', 'Accounting & tax practice', 2,
      'An accounting and tax practice: “I need…” choices, monthly packages with prices, one-off services, switching in '
      'three steps, a document drop-off and the team.',
      '#0B5563', '#F28C6B', 'office', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Tax, bookkeeping and accounts for individuals, sole traders and small companies in Pretoria — fixed monthly fees.'
t.button = ('Get started', '/packages')
t.sample('Ntsika Accounting & Tax', 'Hatfield')
t.footer_contact = dict(address='1st Floor, 1066 Burnett Street, Hatfield, Pretoria', phone='012 000 0041', whatsapp='071 000 0041',
                        email='hello@ntsikatax.co.za', hours='Mon–Fri 08:00–17:00\nFeb & Oct: Sat 09:00–12:00')
hero_img = t.img('hero', 'Our accountant working through a client’s books', 'An accountant at work (landscape)', 'businessman calculator documents office', 'calculator')
calc = t.img('calc', 'Checking figures with a calculator', 'Checking the numbers (portrait)', 'businessman suit calculator desk', 'calculator')
review = t.img('review', 'Two accountants reviewing a file', 'A file review (landscape)', 'two professionals financial documents', 'file-text')
home = t.img('home', 'Working through expenses at a home desk', 'Personal tax (landscape)', 'man calculates expenses laptop', 'calculator')
budget = t.img('budget', 'Budgeting with a calculator and notepad', 'Budgeting (landscape)', 'african american woman calculator budgeting', 'wallet')
woman = t.img('woman', 'Our tax practitioner at her desk', 'A tax practitioner (portrait)', 'african american woman calculations desk', 'user')
phone = t.img('phone', 'Answering a client call between files', 'On a call (portrait)', 'black accountant documents phone', 'phone')
suit = t.img('suit', 'A senior accountant at his laptop', 'A senior accountant (portrait)', 'man suit laptop calculator', 'user')
magnify = t.img('magnify', 'Checking a document closely', 'Attention to detail (portrait)', 'man paperwork magnifying glass', 'search')
plaid = t.img('plaid', 'Our bookkeeper reconciling the month', 'Bookkeeping (portrait)', 'businesswoman calculations desk plaid blazer', 'calculator')

B_NEEDS = ['Personal tax', 'Sole trader', 'Small company']
B_ONCE = [
    ('Tax', 'Personal tax return', 'Your return filed with SARS, and any refund followed up.', '5 days', 950, False),
    ('Tax', 'Tax number & e-filing set-up', 'Registered and ready to file.', '2 days', 450, False),
    ('Business', 'VAT registration', 'Application and SARS verification.', '3 weeks', 1800, False),
    ('Business', 'Annual financial statements', 'For small companies, signed off.', '3 weeks', 6500, True),
    ('Payroll', 'Payroll', 'Payslips, PAYE, UIF and SDL, every month — per employee.', 'Monthly', 180, False),
    ('Payroll', 'UIF & COIDA registration', 'Registered with the Department of Labour.', '2 weeks', 1200, False),
]

t.page('home', 'Home', [
    sig(hero('plans', 'Tax and accounts, sorted. One fixed monthly fee.',
             'For individuals, sole traders and small companies in Pretoria — your returns, books and SARS deadlines handled, with an accountant you can WhatsApp.',
             ('See packages', '/packages'), ('Switching accountants? It takes three steps', '/switch'), images=[hero_img], facts=B_NEEDS),
        kicker='Accounting & tax · Hatfield, Pretoria', factsLabel='What do you need?'),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Personal tax', ['Your annual tax return', 'Provisional tax if you need it', 'SARS letters handled'], 1450, False, 'Choose Personal tax', '/booking?service=Personal%20tax'),
        ('Sole trader', ['Monthly bookkeeping', 'Tax returns and provisional tax', 'VAT returns if registered', 'WhatsApp your accountant'], 950, True, 'Choose Sole trader', '/booking?service=Sole%20trader'),
        ('Small company', ['Bookkeeping and payroll for up to 5 staff', 'VAT, PAYE and company tax', 'Annual financial statements', 'A quarterly check-in'], 2450, False, 'Choose Small company', '/booking?service=Small%20company')],
        intro='Personal tax is per year; Sole trader and Small company are per month. Prices include VAT.')),
    steps('switch', 'Switch to us in three steps', [('Say hello', 'A free 20-minute call about your business.'), ('Sign up', 'We take over your SARS profile and books.'),
                                                    ('Relax', 'We contact your old accountant and handle the rest.')], intro='Most clients switch within a week, and nothing gets missed.'),
    sig(priced(t, 'home', 'once', 'Once-off services', [(n, d, du, r, f) for g, n, d, du, r, f in B_ONCE], intro='Not ready for a package? Pay for just what you need.'),
        layout='columns', kicker='Once-off'),
    sig(features('every', 'Every client gets', [
        ('users', 'Your own accountant', 'One person who knows your business.'), ('message', 'WhatsApp access', 'Quick questions, quick answers.'),
        ('calendar', 'Deadline reminders', 'Before every SARS due date.'), ('shield', 'Secure drop-off', 'Send documents safely, any time.')]),
        layout='numbered', kicker='Included'),
    sig(image_text('season', 'Tax season, without the stress', 'We remind you what we need, collect it online, and file early — so refunds come sooner and penalties never come at all.',
                   budget, side='left', button=('Send documents', '/documents')),
        layout='overlap', kicker='Tax season', image2=woman['src'], image2Alt=woman['alt']),
    stats('facts', 'Working with us', [('20 min', 'free first call'), ('1 week', 'to switch over'), ('Fixed', 'monthly fees'), ('Online', 'or in Hatfield')]),
    sig(said(t, 'home', 'Clients say', [
        ('I used to dread SARS letters. Now I forward them on WhatsApp and forget about them.', 'Thabo M.', 'Sole trader', 5),
        ('Our books are finally up to date, and the monthly fee means no surprises.', 'Leanne & Sipho D.', 'Small company', 5),
        ('Refund paid in two weeks. First time ever.', 'Precious N.', 'Personal tax', 5)]), layout='spotlight', kicker='Reviews'),
    members(t, 'home', 'Registered with', 'Our professional registrations — ask to see our numbers.', [('SARS registered tax practitioners', 'Through a recognised controlling body'), ('SAIPA', 'Professional accountants'), ('SAIBA', 'Bookkeepers')]),
    crew(t, 'home', 'Your accountants', 'Registered tax practitioners and bookkeepers.', [
        ('Ntsika Dlamini', 'Founder · Tax practitioner', 'Personal and small-business tax.', 'suit'), ('Naledi Sithole', 'Accountant', 'Companies, VAT and financial statements.', 'woman'),
        ('Karabo Molefe', 'Bookkeeper', 'Monthly books and payroll.', 'plaid')]),
    faq('faq', 'Good to know', [('Do you work with businesses outside Pretoria?', 'Yes — everything works online.'), ('What software do you use?', 'Whatever suits you; we’ll recommend one if you have none.'),
                                ('Can you fix years of late returns?', 'Yes. We sort out the past, then keep you up to date.')]),
    sig(cta('start', 'Start with a free 20-minute call.', 'Tell us about your tax or business — we’ll suggest the right package, no obligation.', 'Book a free call', '/booking?service=Free%20call'),
        layout='card', kicker='Get started'),
], seo_title='Accountant and tax practitioner in Pretoria — Ntsika Accounting & Tax',
   seo_description='Tax returns, bookkeeping, payroll and annual financials for individuals, sole traders and small companies. Fixed monthly fees and WhatsApp access.')


def b_hero(heading, text, photo, facts=B_NEEDS, label='What do you need?'):
    return sig(hero('plans', heading, text, ('See packages', '/packages'), ('Switching accountants? It takes three steps', '/switch'), images=[photo], facts=facts),
               kicker='Ntsika Accounting & Tax', factsLabel=label)


t.page('packages', 'Packages', [
    b_hero('Packages', 'One fixed fee for your tax, books and deadlines.', review),
    sig(offers(t, 'packages', 'packages', 'Choose a package', [
        ('Personal tax', ['Your annual tax return', 'Provisional tax if needed', 'SARS letters handled'], 1450, False, 'Choose Personal tax', '/booking?service=Personal%20tax'),
        ('Sole trader', ['Monthly bookkeeping', 'Tax and provisional tax', 'VAT if registered', 'WhatsApp access'], 950, True, 'Choose Sole trader', '/booking?service=Sole%20trader'),
        ('Small company', ['Bookkeeping and payroll (5 staff)', 'VAT, PAYE and company tax', 'Annual financials', 'Quarterly check-in'], 2450, False, 'Choose Small company', '/booking?service=Small%20company')],
        intro='Bigger business? We quote for more staff and branches.')),
    faq('pq', 'Package questions', [('Is there a contract?', 'Month to month, with one month’s notice.'), ('What if I need more?', 'Once-off services at the prices on our site.'), ('Can I change package?', 'Any month.')]),
])

t.page('tax', 'Personal tax', [
    b_hero('Personal tax', 'Returns, provisional tax and SARS letters — handled.', home, facts=['Tax return', 'Provisional tax', 'A SARS letter'], label='I need help with'),
    bookable(t, 'tax', 'tax', 'Prices', 'Personal tax services', B_ONCE[:2] + [('Tax', 'SARS dispute or objection', 'We respond to SARS for you.', '2–6 weeks', 1500, True)]),
    image_text('docs', 'What we need from you', 'Your IRP5, medical aid certificate, retirement annuity certificates and any other income. Snap them on your phone and send them to us.', magnify, side='right', button=('Send documents', '/documents')),
])

t.page('business', 'Business', [
    b_hero('For businesses', 'Bookkeeping, payroll, VAT and annual financials.', calc, facts=['Bookkeeping', 'Payroll', 'VAT'], label='I need help with'),
    bookable(t, 'business', 'services', 'Prices', 'Business services', B_ONCE[2:]),
    features('biz', 'We take care of', [('calendar', 'Every deadline', 'VAT, PAYE, provisional and company tax.'), ('wallet', 'Your books', 'Up to date every month.'),
                                         ('users', 'Payroll', 'Payslips and submissions.'), ('star', 'Your numbers', 'A quarterly chat about what they mean.')]),
])

t.page('switch', 'Switch to us', [
    b_hero('Switching accountants', 'It takes three steps, and we do most of the work.', phone, facts=['Free first call', 'We take over SARS', 'Nothing missed'], label='How it works'),
    steps('steps', 'Three steps', [('Say hello', 'A free 20-minute call.'), ('Sign up', 'We get access to your SARS profile and books.'), ('Relax', 'We contact your old accountant.')]),
    text('why', 'Why clients switch', 'Slow replies, surprise invoices and missed deadlines. We fix all three: an accountant you can WhatsApp, a fixed monthly fee and reminders before every due date.'),
])

t.page('documents', 'Send documents', [
    b_hero('Send us your documents', 'IRP5s, invoices, statements or SARS letters — sent safely.', magnify, facts=['Sent only to your accountant', 'Photos or PDFs', 'We confirm we’ve got them'], label='Good to know'),
    quote('Send your documents', 'Attach photos or PDFs. Only your accountant sees them.', ['Personal tax', 'Bookkeeping', 'Payroll', 'VAT', 'A SARS letter'],
          questions=[('Your documents', 'file', '', 'yes')], details='Anything we should know?', submit='Send securely'),
])

t.page('team', 'Our team', [
    b_hero('Our team', 'Registered tax practitioners and bookkeepers you can talk to.', suit),
    crew(t, 'team', 'The team', 'Meet your accountants.', [
        ('Ntsika Dlamini', 'Founder · Tax practitioner', 'Fifteen years in tax.', 'suit'), ('Naledi Sithole', 'Accountant', 'Companies, VAT and financials.', 'woman'),
        ('Karabo Molefe', 'Bookkeeper', 'Monthly books and payroll.', 'plaid')]),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Packages, switching, SARS and working online.', woman),
    faq('faq', 'Questions', [('Is there a contract?', 'Month to month.'), ('Do you work online?', 'Yes — everything can be done online.'), ('Can you fix late returns?', 'Yes.'),
                             ('Do you deal with SARS for me?', 'Yes, as your registered tax practitioner.'), ('How do I send documents?', 'On our Send documents page, or WhatsApp.'),
                             ('When is tax season?', 'SARS announces the dates each year — we remind every client.')]),
])

t.page('booking', 'Book', [
    book('Book a call or meeting', 'Free 20-minute call, or a meeting in Hatfield.'),
    reach(t, 'booking', 'Contact us', 'Call or WhatsApp.', '1st Floor, 1066 Burnett Street, Hatfield, Pretoria', '012 000 0041', '071 000 0041', 'hello@ntsikatax.co.za'),
], menu=False)
menu_items(t, [('Packages', 'packages'), ('Personal tax', 'tax'), ('Business', 'business'), ('Switch to us', 'switch'), ('Team', 'team'), ('FAQs', 'faqs')])
footer_links(t, [('Send documents', 'documents'), ('Book', 'booking')])
t.write()


# ───────────────────────── C · Business registration & compliance — Vula Business Hub (Bold) ─────────────────────────
t = T('legal-accounting', 'business-services', 'Business registration & compliance', 3,
      'A business registration and compliance service: three steps across the opening, a price list with turnaround '
      'times and an Order button on each, what you’ll need, how it works and reviews.',
      '#2F4BFF', '#FFC83D', 'clean', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Company registration, tax and compliance for new and growing businesses — fixed prices, done online from Braamfontein.'
t.button = ('Order now', '/order')
t.sample('Vula Business Hub', 'Braamfontein')
t.footer_contact = dict(address='Office 12, 73 Juta Street, Braamfontein, Johannesburg', phone='011 000 0042', whatsapp='071 000 0042',
                        email='orders@vulahub.co.za', hours='Mon–Fri 08:00–17:00\nSat 09:00–12:00')
hero_img = t.img('hero', 'A new business owner reviewing her documents', 'A new business owner (landscape)', 'professional woman financial documents desk', 'briefcase')
tablet = t.img('tablet', 'Checking registration documents on a tablet', 'Documents on a tablet (portrait)', 'businessman tablet documents office', 'file-text')
young = t.img('young', 'A young entrepreneur working through her paperwork', 'Paperwork (portrait)', 'young woman calculator paperwork', 'file-text')
calc = t.img('calc', 'Working out the numbers for a tender', 'Tender pricing (portrait)', 'young woman office calculator', 'calculator')
caller = t.img('caller', 'A client on the phone with our team', 'On the phone (landscape)', 'businessman phone stylish office tablet', 'phone')
laptop = t.img('laptop', 'Completing an application online', 'Online application (landscape)', 'businessman suit documents laptop', 'file-text')
street = t.img('street', 'Two partners checking their new registration on a phone', 'Partners (landscape)', 'two businessmen suits mobile phone street', 'users')
outdoors = t.img('outdoors', 'Two founders comparing notes on their phones', 'Co-founders (landscape)', 'two professionals smartphones outdoors', 'users')
cafe = t.img('cafe', 'An entrepreneur working from a café', 'Working from anywhere (landscape)', 'entrepreneur phone coffee laptop cafe', 'briefcase')
lagos = t.img('lagos', 'Two founders smiling at their laptops', 'Founders at work (landscape)', 'african businesswomen smiling laptops', 'users')

C_PRICES = [
    ('Start', 'Company registration (Pty) Ltd', 'Name reservation, registration and your CIPC documents.', '3–5 days', 950, False),
    ('Start', 'Name reservation', 'Up to four name choices checked.', '1–2 days', 250, False),
    ('Start', 'Business bank account help', 'The documents your bank asks for, ready to go.', 'Same day', 350, False),
    ('Tax', 'SARS tax number', 'Income tax registration for your company.', '3 days', 450, False),
    ('Tax', 'VAT registration', 'Application and SARS verification.', '3 weeks', 1500, False),
    ('Compliance', 'CIPC annual return', 'Filed on time, every year.', '1 day', 450, False),
    ('Compliance', 'Beneficial ownership filing', 'Who owns and controls the company, filed with CIPC.', '2 days', 550, False),
    ('Compliance', 'BEE affidavit', 'For businesses under R10 million turnover, commissioned.', 'Same day', 350, False),
    ('Tenders', 'Central Supplier Database (CSD)', 'Registered and verified to sell to government.', '3 days', 650, False),
    ('Tenders', 'Tender pack', 'Your documents checked and the forms completed.', '5 days', 2500, True),
]

t.page('home', 'Home', [
    promo('promo', 'Register your company this month and get your BEE affidavit free.', 'Order now', '/order?service=Company%20registration%20%28Pty%29%20Ltd'),
    sig(hero('express', 'Register your business. Get compliant. Start trading.',
             'Company registration, tax numbers, BEE affidavits and CIPC returns at fixed prices — order online, send your documents from your phone, and we do the rest.',
             ('Register my company', '/order?service=Company%20registration%20%28Pty%29%20Ltd'), ('See all prices', '/prices'), images=[lagos],
             facts=('Choose what you need', 'Send your ID and details', 'We register and send your documents')),
        kicker='Business registration · Braamfontein & online', factsLabel='How it works'),
    bookable(t, 'home', 'prices', 'Prices', 'Fixed prices. Clear turnaround times.', C_PRICES[:6], book='/order',
             intro='Prices include our fee and the CIPC or SARS fees, with VAT. Times are working days once we have your documents.'),
    sig(features('need', 'What you’ll need', [
        ('check', 'ID copies', 'For every director.'), ('home', 'Proof of address', 'Not older than three months.'),
        ('sparkles', 'Name ideas', 'Up to four, in order of preference.'), ('users', 'Directors’ details', 'Names, phone numbers and emails.')]),
        layout='icons', kicker='Checklist', intro='Snap them on your phone — that’s all we need to start.'),
    steps('how', 'How ordering works', [('Order', 'Choose a service and pay online or by EFT.'), ('Send', 'Upload your documents or WhatsApp them.'),
                                        ('We file', 'With CIPC or SARS, and keep you updated.'), ('Done', 'Your documents by email and WhatsApp.')]),
    stats('facts', 'Why use us', [('Fixed', 'prices, all fees included'), ('Online', 'from anywhere in SA'), ('Updates', 'on WhatsApp at every step'), ('Sat', 'mornings open')]),
    sig(image_text('people', 'Real people, not a website', 'Every order has a named person who checks your documents before anything is filed — and answers your WhatsApps.',
                   caller, side='right', button=('Talk to us', '/contact')),
        layout='overlap', kicker='Our team', image2=young['src'], image2Alt=young['alt']),
    sig(cards(t, 'home', 'more', 'More services', 'Growing? We’ve got the next step.', [
        ('Tax & VAT', 'Tax numbers, VAT and payroll registration.', laptop, 450, '/tax'),
        ('Compliance', 'Annual returns, ownership filings and BEE.', tablet, 350, '/compliance'),
        ('Tenders', 'CSD registration and tender packs.', calc, 650, '/tenders')]), layout='cards'),
    sig(said(t, 'home', 'Clients say', [
        ('Registered in four days, and they answered every question on WhatsApp.', 'Palesa M.', 'Hair salon owner', 5),
        ('Sorted three years of missed annual returns in a week.', 'Kabelo T.', 'Construction company', 5),
        ('My CSD and tender pack were done properly the first time.', 'Musa N.', 'Cleaning business', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Do I have to come to your office?', 'No — everything works online and on WhatsApp.'),
                                     ('What if my name is taken?', 'We check up to four names and help you choose.'),
                                     ('Are CIPC fees included?', 'Yes, our prices include government fees.')]),
        layout='split', kicker='Questions', intro='Online orders, names and fees.', linkLabel='All questions', linkHref='/faqs'),
    closing('order', 'Ready?', 'Your company, registered this week.', 'Order online, send your documents from your phone, and we’ll WhatsApp you at every step.',
            street, 'Register my company', '/order?service=Company%20registration%20%28Pty%29%20Ltd', ('See all prices', '/prices')),
], seo_title='Company registration and compliance in Johannesburg — Vula Business Hub',
   seo_description='Register a Pty Ltd, get your tax number, VAT, BEE affidavit and CIPC annual returns at fixed prices. Order online with WhatsApp updates.')


def c_hero(heading, text, photo, facts=('Choose what you need', 'Send your documents', 'We file and send your documents')):
    return sig(hero('express', heading, text, ('Order now', '/order'), ('See all prices', '/prices'), images=[photo], facts=facts), kicker='Vula Business Hub', factsLabel='How it works')


t.page('prices', 'Prices', [
    c_hero('All prices', 'Fixed prices, government fees included.', laptop),
    bookable(t, 'prices', 'all', 'Prices', 'Every service', C_PRICES, book='/order', note='Times are working days once we have your documents.'),
])

t.page('register', 'Register a company', [
    c_hero('Register a company', 'A (Pty) Ltd, registered in about three to five working days.', hero_img),
    bookable(t, 'register', 'start', 'Prices', 'Getting started', C_PRICES[:3], book='/order'),
    image_text('what', 'What you get', 'Your registration certificate, memorandum of incorporation, share certificates and a letter for your bank — by email and WhatsApp.', young, side='right'),
])

t.page('tax', 'Tax & VAT', [
    c_hero('Tax & VAT', 'Registered with SARS, properly, the first time.', laptop),
    bookable(t, 'tax', 'tax', 'Prices', 'Tax registrations', C_PRICES[3:5] + [('Tax', 'PAYE & UIF registration', 'For your first employees.', '2 weeks', 850, False)], book='/order'),
])

t.page('compliance', 'Compliance', [
    c_hero('Stay compliant', 'Annual returns, ownership filings and BEE — on time, every year.', tablet),
    bookable(t, 'compliance', 'comp', 'Prices', 'Compliance', C_PRICES[5:8], book='/order'),
    text('late', 'Behind on annual returns?', 'Companies that miss annual returns can be deregistered. We file the missing years, restore your status and remind you every year after.'),
])

t.page('tenders', 'Tenders', [
    c_hero('Ready for tenders', 'CSD registration and tender packs, checked before you submit.', calc),
    bookable(t, 'tenders', 'tend', 'Prices', 'Tender services', C_PRICES[8:], book='/order'),
    features('pack', 'In a tender pack', [('check', 'Documents checked', 'Tax, CSD, BEE and company papers.'), ('star', 'Forms completed', 'SBD forms filled in with you.'),
                                           ('calendar', 'Deadline plan', 'Everything ready before the closing date.'), ('message', 'Questions answered', 'Before you submit.')]),
])

t.page('need', 'What you’ll need', [
    c_hero('What you’ll need', 'A short checklist for every service.', young, facts=('ID copies', 'Proof of address', 'Directors’ details')),
    faq('lists', 'Checklists', [('Company registration', 'ID copies and proof of address for each director, up to four name choices, and everyone’s phone and email.'),
                                ('Tax number', 'Your company documents and the public officer’s ID.'), ('VAT registration', 'Bank statement, a lease or proof of address, and recent invoices.'),
                                ('BEE affidavit', 'Your company documents, ownership details and annual turnover.'), ('CSD registration', 'Tax number, bank letter and company documents.')]),
])

t.page('about', 'About', [
    c_hero('About Vula', 'A small team helping new businesses get started properly.', outdoors),
    statement('story', 'Our story', 'We started Vula after watching friends lose money to fly-by-night agents. Our rule is simple: fixed prices, real people, and documents in your hands.', signature='The Vula team'),
    sig(gallery('team', 'At work', [caller, young, lagos, cafe]), layout='strip'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Orders, documents, fees and timelines.', tablet),
    faq('faq', 'Questions', [('Do I have to visit?', 'No — all online.'), ('Are government fees included?', 'Yes.'), ('How long does registration take?', 'Usually three to five working days.'),
                             ('How do I pay?', 'Online or by EFT.'), ('What if CIPC rejects something?', 'We fix it and resubmit at no extra cost.'), ('Can you help with an existing company?', 'Yes — changes, returns and compliance.')]),
])

t.page('order', 'Order', [
    quote('Order a service', 'Choose a service and send your details — we’ll confirm the price and what we need.', [n for g, n, *_ in C_PRICES],
          questions=[('Your documents (optional)', 'file', '', 'no')], details='Anything we should know?', submit='Place my order'),
    reach(t, 'order', 'Questions first?', 'WhatsApp us — we reply within the hour on working days.', 'Office 12, 73 Juta Street, Braamfontein, Johannesburg', '011 000 0042', '071 000 0042', 'orders@vulahub.co.za'),
], menu=False)

t.page('contact', 'Contact', [
    c_hero('Contact', 'WhatsApp, call or visit us in Braamfontein.', cafe),
    reach(t, 'contact', 'Get in touch', 'We reply within the hour on working days.', 'Office 12, 73 Juta Street, Braamfontein, Johannesburg', '011 000 0042', '071 000 0042', 'orders@vulahub.co.za'),
])
menu_items(t, [('Prices', 'prices'), ('Register', 'register'), ('Tax & VAT', 'tax'), ('Compliance', 'compliance'), ('Tenders', 'tenders'), ('What you’ll need', 'need'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Order', 'order')])
t.write()

if __name__ == '__main__':
    write_slots()
