"""Legal & accounting — Signature (Sprint 53): law firm, accounting practice, business registration & compliance.

Judged against the leading law and finance themes on ThemeForest (Lawyer Base, Attorna, Avocado, Finance & Accounting
Pro): a dark slider, practice-area icon boxes, an attorney grid and a contact strip. Three looks, each its own: a law firm
in midnight blue and old gold opening on a full-screen photo with its practice areas along the bottom (Classic type, the
Luxury ground); an accounting practice in emerald and slate whose opening is a practice card of fixed fees (Modern type,
modern minimal); and a business registration service in signal red and charcoal with an order ticket — price, time and
what's included (Friendly type, the Bold ground).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Law firm — Signature editorial ─────────────────────────
t = T('legal-accounting', 'law-firm', 'Law firm', 1,
      'Signature editorial: a law firm — a full-screen photo with the practice areas along the bottom, how a first '
      'consultation works, fees explained, the attorneys and a consultation to book.',
      '#1E2A47', '#B8923B', 'classic', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Family, property, labour and estate law in Durban — practical advice from attorneys who explain things plainly.'
t.button = ('Book a consultation', '/consult')
t.sample('Dube Naidoo Attorneys', 'Durban')
t.footer_contact = dict(address='8th Floor, 2 Ncondo Place, Umhlanga Ridge, Durban', phone='031 000 0040', whatsapp='071 000 0040',
                        email='consult@dubenaidoo.co.za', hours='Mon–Fri 08:00–17:00')
hero_img = t.img('hero', 'An attorney at his desk with the scales of justice', 'An attorney at work (landscape)', 'black lawyer desk scales of justice', 'scale')
desk = t.img('desk', 'An attorney reviewing documents at her desk', 'An attorney (portrait)', 'woman lawyer documents office desk', 'scale')
documents = t.img('documents', 'Working through a client’s documents', 'Documents (portrait)', 'businessman documents tablet desk', 'file-text')
court = t.img('court', 'Two advocates preparing in court', 'In court (landscape)', 'female lawyers courtroom', 'landmark')
robe = t.img('robe', 'An advocate in court dress', 'Court dress (portrait)', 'woman lawyer court dress portrait', 'landmark')
partners = t.img('partners', 'Two attorneys discussing a matter', 'The partners (portrait)', 'black woman colleague law firm justice scale', 'users')
phone = t.img('phone', 'An attorney on a call with a client', 'On a call (portrait)', 'lawyer formal suit gavel netbook', 'phone')
flag = t.img('flag', 'An attorney at his desk in a book-lined office', 'In the office (portrait)', 'attorney blue suit documents', 'file-text')
deal = t.img('deal', 'Celebrating a settled matter with clients', 'A matter settled (portrait)', 'business professionals celebrate deal office', 'users')
scales = t.img('scales', 'Golden scales of justice on a dark desk', 'The scales (landscape)', 'scales of justice desk', 'scale')
statue = t.img('statue', 'A bronze Lady Justice statue', 'Lady Justice (portrait)', 'lady justice statue desk', 'scale')
pipe = t.img('pipe', 'Scales of justice on a lawyer’s desk', 'On the desk (landscape)', 'justice scales lawyer desk', 'scale')

AREAS = ('Family & divorce', 'Property & conveyancing', 'Labour & employment')

t.page('home', 'Home', [
    sig(hero('editorial', 'Clear legal advice, when it matters most.', 'Divorce and custody, property transfers, dismissals and estates — handled by attorneys who explain your options plainly and tell you what it will cost.',
             ('Book a consultation', '/consult'), ('Practice areas', '/family'), [hero_img], facts=AREAS),
        kicker='Attorneys · Umhlanga, Durban'),
    statement('promise', 'Our promise', 'You’ll understand your options before you decide anything, you’ll know the likely cost before we start, and you’ll get an answer to every message within one working day.',
              link=('About the firm', '/about')),
    cards(t, 'home', 'areas', 'Practice areas', 'How we can help', [
        ('Family & divorce', 'Divorce, custody, maintenance and protection orders.', partners, 0, '/family'),
        ('Property & conveyancing', 'Transfers, bonds and sectional title.', documents, 0, '/property'),
        ('Labour & employment', 'Dismissals, CCMA and contracts.', court, 0, '/labour'),
    ]),
    sig(image_text('first', 'Your first consultation', 'Thirty minutes with an attorney, in our office or on video. Bring any documents you have; we’ll explain where you stand, what your options are and what each would cost — so you can decide with a clear head.', desk, side='left',
                   button=('Book a consultation', '/consult')),
        layout='overlap', kicker='Getting started', image2=statue['src'], image2Alt=statue['alt']),
    sig(priced(t, 'home', 'fees', 'Fees, explained', [
        ('First consultation', '30 minutes, in person or video.', '', 850), ('Uncontested divorce', 'With a signed settlement, from.', '', 9500, True),
        ('Will', 'Drafted and signed.', '', 1800), ('CCMA representation', 'Per hearing, from.', '', 6500, True),
        ('Conveyancing', 'On the Law Society’s scale.', '', 0)],
        intro='Most matters are quoted as a fixed fee or a capped estimate before we start.'), layout='menu', kicker='Fees', image=scales['src'], imageAlt=scales['alt']),
    steps('process', 'How a matter runs', [('Consultation', 'Your options and their cost.'), ('Mandate & quote', 'In writing, before work starts.'),
                                          ('Progress', 'Updates at every step, by email or WhatsApp.'), ('Resolution', 'Settled, transferred or decided.')]),
    sig(said(t, 'home', 'Clients say', [('Ms Dube explained my divorce options in half an hour better than anyone had in a year.', 'Client', 'Family law', 5),
                                        ('Our transfer registered in seven weeks, with updates every step.', 'The Govenders', 'Conveyancing', 5),
                                        ('They won my CCMA case and never made me feel small.', 'Sipho N.', 'Unfair dismissal', 5)]), layout='band', kicker='Reviews'),
    sig(crew(t, 'home', 'Our attorneys', 'Admitted attorneys with a combined 45 years in practice.', [('Nokuthula Dube', 'Director', 'Family law and divorce.', 'desk'),
                                                                                                    ('Kevin Naidoo', 'Director', 'Conveyancing and property.', 'flag'),
                                                                                                    ('Thando Mkhize', 'Associate', 'Labour law and the CCMA.', 'phone')]),
        layout='portraits', kicker='Attorneys'),
    sig(faq('faq', 'Questions', [('Do you do legal aid?', 'No, but we offer fixed fees and payment plans for many matters.'),
                                 ('Can we meet online?', 'Yes — on video, anywhere in South Africa.'),
                                 ('Is the first consultation confidential?', 'Completely, whether or not you instruct us.')]),
        layout='split', kicker='Good to know', intro='Fees, online meetings and confidentiality.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Attorneys in Umhlanga, Durban — family law, conveyancing and labour law', seo_description='Divorce and custody, property transfers, dismissals and estates. Clear advice and fixed fees from Durban attorneys.')
t.sb('home', 'promise', signature='Nokuthula Dube, director')


def law_hero(heading, text, photo, button=('Book a consultation', '/consult')):
    return sig(hero('editorial', heading, text, button, images=[photo], facts=AREAS), kicker='Dube Naidoo Attorneys')


t.page('family', 'Family law', [
    law_hero('Family & divorce', 'Divorce, custody, maintenance and protection orders — handled with care.', partners),
    features('family', 'We help with', [('heart', 'Divorce', 'Contested and uncontested.'), ('smile', 'Custody & contact', 'Parenting plans that work.'),
                                         ('wallet', 'Maintenance', 'For children and spouses.'), ('shield', 'Protection orders', 'Urgent, the same day.')]),
    text('mediation', 'Mediation first', 'Where it’s safe, we suggest mediation before court. It’s faster, cheaper and kinder — especially for children — and our attorneys are accredited family mediators.'),
])

t.page('property', 'Property', [
    law_hero('Property & conveyancing', 'Transfers, bond registrations and sectional title — registered without surprises.', documents),
    steps('transfer', 'A property transfer', [('Offer signed', 'We receive the instruction.'), ('Documents & clearances', 'Rates, levies and compliance.'),
                                              ('Lodgement', 'At the Deeds Office.'), ('Registration', 'Usually 8 to 12 weeks.')]),
    text('fees', 'Transfer costs', 'Conveyancing fees follow the Law Society’s guideline tariff, and transfer duty is set by SARS. We send a full cost estimate on the day we’re instructed.'),
])

t.page('labour', 'Labour law', [
    law_hero('Labour & employment', 'Dismissals, CCMA cases and contracts — for employees and employers.', court),
    features('labour', 'We help with', [('shield', 'Unfair dismissal', 'CCMA and Labour Court.'), ('check', 'Disciplinary hearings', 'Chairing and representation.'),
                                        ('message', 'Contracts & policies', 'Drafted and reviewed.'), ('users', 'Retrenchments', 'Section 189 done properly.')]),
    text('time', 'Time limits', 'You have 30 days from a dismissal to refer it to the CCMA. If you’ve been dismissed, book a consultation now — don’t wait.'),
])

t.page('estates', 'Wills & estates', [
    law_hero('Wills & estates', 'Wills, estate administration and trusts.', robe),
    priced(t, 'estates', 'fees', 'Fees', [('Simple will', '', '', 1800), ('Mirror wills for a couple', '', '', 2900), ('Estate administration', 'Per the tariff, capped.', '', 0)]),
    text('keep', 'We keep your will safe', 'Your signed will is kept in our strongroom at no charge, and we send you a copy. We’ll remind you to review it every five years, or when your family changes.'),
])

t.page('about', 'About', [
    law_hero('About the firm', 'Independent attorneys in Umhlanga since 2009.', flag),
    statement('story', 'Our story', 'We started the firm to be the attorneys we wished our own families had found — clear, fair and on your side. Fifteen years later, most of our clients come from referrals.',
              signature='Nokuthula Dube & Kevin Naidoo'),
    accreditations('Admitted', [('Legal Practice Council', 'All attorneys admitted and registered'), ('Conveyancers', 'Admitted conveyancers'), ('Fidelity Fund', 'Current certificate')]),
    gallery('office', 'The firm', [pipe, statue, deal, robe]),
])

t.page('faqs', 'FAQs', [
    law_hero('FAQs', 'Fees, consultations, online meetings and time limits.', phone),
    faq('faq', 'Questions', [('What does a consultation cost?', 'R850 for 30 minutes.'), ('Can we meet online?', 'Yes.'), ('Do you offer payment plans?', 'For many matters, yes.'),
                             ('How quickly do you reply?', 'Within one working day.'), ('Do you handle criminal matters?', 'Bail and minor matters; we refer serious cases.'),
                             ('Which areas do you serve?', 'All of KwaZulu-Natal, and online nationally.')]),
])

t.page('consult', 'Consultation', [
    book('Book a consultation', '30 minutes with an attorney, in Umhlanga or on video.'),
    reach(t, 'consult', 'Contact the firm', 'For urgent matters, call.', '8th Floor, 2 Ncondo Place, Umhlanga Ridge, Durban', '071 000 0040'),
], menu=False)
menu_items(t, [('Family law', 'family'), ('Property', 'property'), ('Labour law', 'labour'), ('Wills & estates', 'estates'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Consultation', 'consult')])
t.write()

# ───────────────────────── Accounting practice — Signature practice ─────────────────────────
t = T('legal-accounting', 'accounting-practice', 'Accounting & tax practice', 2,
      'Signature practice: an accounting and tax practice — a practice card of fixed monthly fees, tax returns, '
      'bookkeeping and payroll, SARS deadlines, the accountants and an onboarding call.',
      '#047857', '#334155', 'modern', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Tax returns, bookkeeping, payroll and annual financials for individuals and small businesses in Pretoria — at fixed monthly fees.'
t.button = ('Book a free call', '/booking')
t.sample('Ledger & Co. Accountants', 'Hatfield')
t.footer_contact = dict(address='1st Floor, 1101 Burnett Street, Hatfield, Pretoria', phone='012 000 0041', whatsapp='071 000 0041',
                        email='hello@ledgerandco.co.za', hours='Mon–Fri 08:00–17:00\nTax season: Sat 09:00–12:00')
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

FEES = ('Personal tax returns from R650', 'Monthly bookkeeping from R1,850', 'SARS & CIPC handled for you')

t.page('home', 'Home', [
    promo('promo', 'Provisional tax is due on 28 February — send us your figures by the 15th.', 'Book a call', '/booking'),
    sig(hero('practice', 'Tax, books and SARS — off your plate.', 'Fixed monthly fees for small businesses and fixed prices for personal tax — with an accountant you can WhatsApp and no surprise invoices.',
             ('Book a free call', '/booking'), ('Our fees', '/fees'), [hero_img], facts=FEES),
        kicker='Accountants · Hatfield, Pretoria'),
    sig(features('services', 'What we do', [('calendar', 'Tax returns', 'Personal, company and provisional.'), ('check', 'Bookkeeping', 'Monthly, in Xero or Sage.'),
                                            ('users', 'Payroll', 'Payslips, PAYE, UIF and SDL.'), ('shield', 'SARS disputes', 'Audits, objections and penalties.'),
                                            ('award', 'Annual financials', 'Compiled or independently reviewed.'), ('home', 'CIPC & compliance', 'Annual returns and changes.')]),
        layout='numbered', kicker='Services'),
    sig(offers(t, 'home', 'plans', 'Fixed monthly fees', [
        ('Sole trader', ['Bookkeeping', 'Tax returns', 'Provisional tax'], 1850, False, 'Book a free call', '/booking'),
        ('Small company', ['Bookkeeping & VAT', 'Payroll up to 10 staff', 'Annual financials & tax'], 4200, True, 'Book a free call', '/booking'),
        ('Growing business', ['Everything in Small company', 'Management accounts', 'Quarterly review'], 7800, False, 'Book a free call', '/booking'),
    ], intro='Fees include VAT. No hourly billing, no surprises.')),
    sig(image_text('switch', 'Switching accountants is easy', 'We contact your previous accountant, collect your records and take over your SARS and CIPC profiles — usually within two weeks. You don’t have to have an awkward conversation.', woman, side='left',
                   button=('How switching works', '/switch')),
        layout='overlap', kicker='Switching', image2=review['src'], image2Alt=review['alt']),
    statement('promise', 'Our promise', 'You’ll never pay a SARS penalty because of us. If you do, we pay it.', link=('About us', '/about')),
    stats('numbers', 'Since 2012', [('650+', 'clients'), ('R0', 'penalties on our watch'), ('48 h', 'average reply on tax questions'), ('4.9', 'Google rating')]),
    sig(said(t, 'home', 'Clients say', [('They sorted four years of late returns and got me a refund. I could cry.', 'Lerato M.', 'Personal tax', 5),
                                        ('Fixed fee, fast answers, and they actually understand small businesses.', 'Pieter V.', 'Small company', 5),
                                        ('Our payroll runs itself now.', 'Naledi K.', 'Growing business', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'Your accountants', 'SAIPA and SAIT registered.', [('Kagiso Molefe', 'Professional accountant (SA)', 'Small companies and VAT.', 'suit'),
                                                                          ('Refilwe Nkosi', 'Tax practitioner', 'Personal tax and SARS disputes.', 'woman'),
                                                                          ('Busi Zungu', 'Senior bookkeeper', 'Monthly books and payroll.', 'plaid')]),
        layout='portraits', kicker='Team'),
    sig(faq('faq', 'Questions', [('Do you work with businesses outside Pretoria?', 'Yes — most of our clients never visit the office.'),
                                 ('Which software do you use?', 'Xero and Sage; we’ll move you if needed.'),
                                 ('Can you help with SARS debt?', 'Yes — payment arrangements and penalty remissions.')]),
        layout='split', kicker='Good to know', intro='Location, software and SARS debt.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Accountants in Pretoria — tax returns, bookkeeping and payroll at fixed fees', seo_description='Fixed monthly fees for small-business bookkeeping, payroll and tax, and fixed prices for personal tax returns. SAIPA and SAIT registered.')
t.sb('home', 'promise', signature='Kagiso Molefe, Professional Accountant (SA)')


def acc_hero(heading, text, photo, button=('Book a free call', '/booking')):
    return sig(hero('practice', heading, text, button, images=[photo], facts=FEES), kicker='Ledger & Co.')


t.page('tax', 'Tax returns', [
    acc_hero('Tax returns', 'Personal, provisional and company tax — filed on time, every time.', home),
    priced(t, 'tax', 'prices', 'Tax prices', [('Personal tax return', 'Salary and one other income.', '', 650), ('Personal, with rental income', '', '', 1250),
                                             ('Provisional tax', 'Per submission.', '', 850), ('Company tax return', 'With financials, from.', '', 3500, True),
                                             ('Late returns', 'Per year outstanding, from.', '', 650, True)]),
    text('deadlines', 'Key SARS deadlines', 'Personal returns: July to October (January for provisional taxpayers). Provisional tax: end of August and end of February. Company returns: twelve months after year-end. We remind you a month before each.'),
])

t.page('bookkeeping', 'Bookkeeping & payroll', [
    acc_hero('Bookkeeping & payroll', 'Monthly books, VAT and payroll — done by the 10th.', plaid),
    steps('month', 'Your month with us', [('Send', 'Bank statements and slips by the 3rd.'), ('We reconcile', 'In Xero or Sage.'),
                                          ('VAT & payroll', 'Submitted on time.'), ('Report', 'A one-page summary by the 10th.')]),
    priced(t, 'bookkeeping', 'payroll', 'Payroll', [('Payroll', 'Per employee, per month.', '', 120), ('EMP201 & EMP501', 'Included.', '', 0), ('UIF & COIDA', 'Registrations, from.', '', 650, True)]),
])

t.page('fees', 'Fees', [
    acc_hero('Our fees', 'Fixed monthly fees and fixed prices — no hourly billing.', calc),
    offers(t, 'fees', 'plans', 'Monthly plans', [('Sole trader', ['Books', 'Tax'], 1850, False, 'Book a call', '/booking'),
                                                 ('Small company', ['Books, VAT, payroll', 'Financials & tax'], 4200, True, 'Book a call', '/booking'),
                                                 ('Growing business', ['Management accounts', 'Quarterly review'], 7800, False, 'Book a call', '/booking')]),
])

t.page('switch', 'Switching', [
    acc_hero('Switching accountants', 'We do the awkward bits — usually within two weeks.', review),
    steps('switch', 'How switching works', [('Sign up', 'A short call and an engagement letter.'), ('We contact your old accountant', 'Professionally and politely.'),
                                            ('Profiles', 'SARS and CIPC transferred to us.'), ('Clean start', 'A catch-up review of your books.')]),
])

t.page('about', 'About', [
    acc_hero('About us', 'A team of nine accountants in Hatfield since 2012.', suit),
    statement('story', 'Our story', 'I trained at a big firm and watched small businesses get the least attention. So we built a practice just for them — fixed fees, plain language and an accountant who picks up.',
              signature='Kagiso Molefe'),
    accreditations('Registered', [('SAIPA', 'Professional Accountants (SA)'), ('SAIT', 'Registered tax practitioners'), ('SARS', 'Registered tax practitioners')]),
    gallery('office', 'The office', [phone, magnify, budget, review]),
])

t.page('faqs', 'FAQs', [
    acc_hero('FAQs', 'Fees, software, SARS and switching.', magnify),
    faq('faq', 'Questions', [('What’s included in the monthly fee?', 'Everything on your plan — no extras.'), ('Do you charge for calls?', 'Never.'),
                             ('Which software?', 'Xero and Sage.'), ('Can you help with SARS debt?', 'Yes.'), ('Do I have to visit?', 'No.'), ('How do I send documents?', 'Email, WhatsApp or our portal.')]),
])

t.page('booking', 'Book', [
    book('Book a free call', 'Twenty minutes with an accountant — no obligation.'),
    reach(t, 'booking', 'Contact the practice', 'WhatsApp for quick tax questions.', '1st Floor, 1101 Burnett Street, Hatfield, Pretoria', '071 000 0041'),
], menu=False)
menu_items(t, [('Tax returns', 'tax'), ('Bookkeeping & payroll', 'bookkeeping'), ('Fees', 'fees'), ('Switching', 'switch'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Business registration & compliance — Signature ticket ─────────────────────────
t = T('legal-accounting', 'business-services', 'Business registration & compliance', 3,
      'Signature ticket: a business registration service — an order ticket with the price, time and what’s included, '
      'company registration, tax and B-BBEE, tender-ready packs, annual returns and an order form.',
      '#DC2626', '#1F2937', 'friendly', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Company registration, tax numbers, B-BBEE affidavits and tender-ready packs — done online, fast, at fixed prices.'
t.button = ('Register my company', '/start')
t.sample('QuickStart Business Services', 'Johannesburg')
t.footer_contact = dict(address='Online, with an office at 16 Commissioner Street, Johannesburg', phone='010 000 0042', whatsapp='071 000 0042',
                        email='help@quickstartbiz.co.za', hours='Mon–Fri 08:00–18:00\nSat 09:00–13:00')
hero_img = t.img('hero', 'A new business owner reviewing her documents', 'A new business owner (landscape)', 'professional woman financial documents desk', 'briefcase')
tablet = t.img('tablet', 'Checking registration documents on a tablet', 'Documents on a tablet (portrait)', 'businessman tablet documents office', 'file-text')
young = t.img('young', 'A young entrepreneur working through her paperwork', 'Paperwork (portrait)', 'young woman calculator paperwork', 'file-text')
calc = t.img('calc', 'Working out the numbers for a tender', 'Tender pricing (portrait)', 'young woman office calculator', 'calculator')
caller = t.img('caller', 'A client on the phone with our team', 'On the phone (landscape)', 'businessman phone stylish office tablet', 'phone')
laptop = t.img('laptop', 'Completing an application online', 'Online application (landscape)', 'businessman suit documents laptop', 'file-text')
dakar = t.img('dakar', 'A business owner taking a call outdoors', 'On the move (portrait)', 'businessman formal attire phone outdoors', 'phone')
street = t.img('street', 'Two partners checking their new registration on a phone', 'Partners (landscape)', 'two businessmen suits mobile phone street', 'users')
outdoors = t.img('outdoors', 'Two founders comparing notes on their phones', 'Co-founders (landscape)', 'two professionals smartphones outdoors', 'users')
cafe = t.img('cafe', 'An entrepreneur working from a café', 'Working from anywhere (landscape)', 'entrepreneur phone coffee laptop cafe', 'briefcase')
lagos = t.img('lagos', 'Two founders smiling at their laptops', 'Founders at work (landscape)', 'african businesswomen smiling laptops', 'users')

ORDER = ('Company registered in 48 hours', 'R1,450 all-in, CIPC fees included', 'Online — no office visit')

t.page('home', 'Home', [
    promo('promo', 'Tender season: our Tender-Ready Pack (company, tax, B-BBEE, CSD) is R3,450 this month.', 'See the pack', '/tender'),
    sig(hero('ticket', 'Your company, registered by Friday.', 'Company registration, tax numbers, B-BBEE affidavits and tender-ready packs — done online at fixed prices, with a real person on WhatsApp the whole way.',
             ('Register my company', '/start'), ('All services & prices', '/services'), [hero_img], facts=ORDER),
        kicker='Business registration · online'),
    sig(priced(t, 'home', 'prices', 'Fixed prices', [
        ('Company registration (Pty) Ltd', 'Name, MOI, shares and certificate.', '48 h', 1450), ('Income tax & VAT registration', 'With SARS eFiling.', '3–5 days', 950),
        ('B-BBEE affidavit', 'EME or QSE, commissioned.', 'Same day', 350), ('CSD registration', 'Central Supplier Database.', '2 days', 650),
        ('Annual return', 'CIPC, per year.', 'Same day', 450), ('Director change', 'CoR39 filing.', '3 days', 850)],
        intro='Prices include CIPC and government fees.'), layout='board', kicker='Prices'),
    cards(t, 'home', 'packs', 'Popular packs', 'Everything for your next step', [
        ('Start-up pack', 'Company, tax number and bank letter.', lagos, 2250, '/start'),
        ('Tender-ready pack', 'Company, tax, B-BBEE and CSD.', calc, 3450, '/tender'),
        ('Compliance plan', 'Annual returns, B-BBEE and tax, every year.', laptop, 195, '/compliance'),
    ]),
    steps('how', 'How it works', [('Order online', 'Five minutes, from your phone.'), ('Send your ID', 'A clear photo is enough.'),
                                  ('We file', 'With CIPC, SARS and CSD.'), ('Done', 'Documents in your inbox and WhatsApp.')]),
    sig(image_text('real', 'Real people, not a portal', 'Every order has a named consultant who WhatsApps you when each step is done — and answers when you’re unsure which option is right for your business.', young, side='left',
                   button=('Talk to a consultant', '/start')),
        layout='overlap', kicker='Support', image2=tablet['src'], image2Alt=tablet['alt']),
    stats('numbers', 'Since 2016', [('18,000+', 'companies registered'), ('48 h', 'average registration'), ('4.8', 'Google rating'), ('9', 'provinces served')]),
    sig(said(t, 'home', 'Customers say', [('Registered on Monday, tax number on Thursday, first invoice out on Friday.', 'Sizwe M.', 'Start-up pack', 5),
                                          ('Our tender pack was perfect — we won the contract.', 'Precious N.', 'Tender-ready pack', 5),
                                          ('They remind us every year before anything is due.', 'Mr Pillay', 'Compliance plan', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need to visit an office?', 'No — everything is online.'), ('What do you need from me?', 'Your ID and up to four company names.'),
                                 ('Are CIPC fees included?', 'Yes, every price is all-in.')]),
        layout='split', kicker='Good to know', intro='Visits, documents and fees.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('go', 'Ready to make it official?', 'Order in five minutes — registered in 48 hours.', 'Register my company', '/start'),
        layout='photo', kicker='Start', image=outdoors['src'], imageAlt=outdoors['alt']),
], seo_title='Company registration online — CIPC, tax, B-BBEE and tender packs', seo_description='Register a company in 48 hours for R1,450 all-in, plus tax numbers, B-BBEE affidavits, CSD and annual returns. Online, with real support.')


def biz_hero(heading, text, photo, button=('Register my company', '/start')):
    return sig(hero('ticket', heading, text, button, images=[photo], facts=ORDER), kicker='QuickStart Business Services')


t.page('services', 'Services & prices', [
    biz_hero('Services & prices', 'Fixed, all-in prices — CIPC and government fees included.', laptop),
    priced(t, 'services', 'cipc', 'CIPC', [('Company registration', '', '48 h', 1450), ('Name reservation', '', '1 day', 150), ('Annual return', '', 'Same day', 450),
                                           ('Director change', '', '3 days', 850), ('Address change', '', '3 days', 450), ('Deregistration', '', '', 950)]),
    priced(t, 'services', 'sars', 'SARS & B-BBEE', [('Income tax registration', '', '3 days', 450), ('VAT registration', '', '3–5 days', 950), ('PAYE & UIF', '', '5 days', 850),
                                                   ('B-BBEE affidavit', '', 'Same day', 350), ('Tax clearance (TCS pin)', '', '1 day', 450)]),
])

t.page('tender', 'Tender-ready pack', [
    biz_hero('Tender-ready pack', 'Everything government and big buyers ask for, in one pack.', calc),
    offers(t, 'tender', 'packs', 'Packs', [('Start-up', ['Company', 'Tax number', 'Bank letter'], 2250, False, 'Order', '/start'),
                                           ('Tender-ready', ['Company & tax', 'B-BBEE affidavit', 'CSD registration'], 3450, True, 'Order', '/start'),
                                           ('Tender-ready plus', ['Everything in Tender-ready', 'COIDA & UIF', 'Company profile'], 4950, False, 'Order', '/start')]),
])

t.page('compliance', 'Compliance plan', [
    biz_hero('Compliance plan', 'Annual returns, B-BBEE and tax reminders — handled every year.', street),
    features('plan', 'Included', [('calendar', 'Annual returns', 'Filed before they’re due.'), ('award', 'B-BBEE', 'A new affidavit every year.'),
                                  ('shield', 'Tax compliance', 'TCS pin kept active.'), ('message', 'Reminders', 'A month before anything is due.')]),
])

t.page('about', 'About', [
    biz_hero('About us', 'Helping South Africans start businesses since 2016.', lagos),
    statement('story', 'Our story', 'We started QuickStart after spending three weeks — and three trips to an office — registering our own first company. Now it takes 48 hours, and nobody has to leave home.',
              signature='Zinhle & Tumi, founders'),
    gallery('clients', 'Our customers', [dakar, cafe, caller, outdoors]),
])

t.page('faqs', 'FAQs', [
    biz_hero('FAQs', 'Documents, timing, fees and support.', caller),
    faq('faq', 'Questions', [('Do I need to visit an office?', 'No.'), ('How long does registration take?', '48 hours, usually.'), ('Are government fees included?', 'Yes.'),
                             ('Can foreigners register a company?', 'Yes, with a passport.'), ('Do you open bank accounts?', 'We provide the letter banks need.'),
                             ('What if my name is rejected?', 'We resubmit free with your next choice.')]),
])

t.page('start', 'Start', [
    quote('Register my company', 'Tell us what you need — we’ll WhatsApp you within an hour.', ['Company registration', 'Start-up pack', 'Tender-ready pack', 'Compliance plan', 'Something else'],
          questions=[('Up to four company name ideas', 'long', [], False), ('A photo of your ID', 'file', [], False)], submit='Get started'),
    reach(t, 'start', 'Talk to a consultant', 'WhatsApp is quickest.', '16 Commissioner Street, Johannesburg', '071 000 0042'),
], menu=False)
t.page('guides', 'Guides', [
    biz_hero('Guides', 'Plain-language guides to running a compliant business.', dakar),
    text('pty', 'Sole trader or (Pty) Ltd?', 'A sole trader is simplest — you trade in your own name and pay personal tax. A private company costs a little more to run but protects your personal assets and is what most tenders and big customers require.'),
    text('vat', 'When do I need to register for VAT?', 'You must register once your turnover passes R1 million in twelve months. You may register voluntarily from R50,000 — useful if most of your customers are VAT-registered businesses.'),
])
menu_items(t, [('Services & prices', 'services'), ('Tender-ready', 'tender'), ('Compliance plan', 'compliance'), ('Guides', 'guides'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Start', 'start')])
t.write()

if __name__ == '__main__':
    write_slots()
