"""Cleaning — Signature (Sprint 55): home cleaning, office & commercial cleaning, carpet, upholstery & pressure washing.

Judged against the ThemeForest cleaning leaders (Cleanmate, Maid, Cleanex, Clenix, Justclean): a slider, service icon
boxes, a "book a clean" form, pricing tables by number of bedrooms, a vetted-team section, counters and testimonials.
Their weaknesses for our market: no price until you fill in a long form, nothing on vetting, insurance or what happens
if something breaks, no WhatsApp, and stock photos of the same European apartments. Three looks, each its own:
  · a home cleaner in fresh teal and butter, opening with a ticked checklist of what every clean includes (Friendly type);
  · an office & commercial cleaner in navy and lime, words on a solid panel beside the crew (Office type, the Bold ground);
  · a carpet, couch and pressure-washing specialist in deep violet and mint, results first with a before-and-after sweep.
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Home cleaning — Signature checklist ─────────────────────────
t = T('cleaning', 'cleaning-home', 'Home cleaning', 1,
      'Signature checklist: a home cleaner — what every clean includes, ticked off beside the opening photo, prices by '
      'number of bedrooms, regular, deep and move-out cleans, how cleaners are vetted and a booking form.',
      '#0F766E', '#FDE68A', 'friendly', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Regular, deep and move-out cleans across Bellville, Durbanville and the Northern Suburbs — vetted cleaners, our own products, and a re-clean if anything’s missed.'
t.button = ('Book a clean', '/booking')
t.sample('Ukhanyo Home Cleaning', 'Bellville')
t.footer_contact = dict(address='Serving Bellville, Durbanville and the Northern Suburbs', phone='021 000 0055', whatsapp='079 000 0055',
                        email='hello@ukhanyocleaning.co.za', hours='Mon–Sat 07:30–17:00')
h_hero = t.img('hero', 'Our cleaner wiping down a glass table in gloves', 'A cleaner at work (portrait)', 'black woman cleaning table gloves', 'sparkles')
h_dust = t.img('dust', 'Dusting a table in a bright living room', 'Dusting (landscape)', 'woman dusting table living room', 'sparkles')
h_bed = t.img('bed', 'Making a bed with fresh linen', 'Beds made (portrait)', 'woman making bed', 'bed-double')
h_wipe = t.img('wipe', 'Wiping a surface with a yellow glove', 'Surfaces (portrait)', 'woman wiping surface gloves', 'hand')
h_table = t.img('table', 'Cleaning the dining table', 'The lounge (landscape)', 'woman cleaning table lounge', 'home')
h_lounge = t.img('lounge', 'Finishing the lounge, cushions straightened', 'The lounge (landscape)', 'woman cleaning living room', 'sofa')
h_linen = t.img('linen', 'Smoothing fresh linen on the bed', 'Bedrooms (landscape)', 'woman smoothing bed linen', 'bed-double')
h_gloves = t.img('gloves', 'Rinsing glasses at the sink', 'Dishes (portrait)', 'washing glasses sink gloves', 'droplets')
h_kitchen = t.img('kitchen', 'Smiling while washing up in the kitchen', 'The kitchen (landscape)', 'woman washing dishes smiling', 'utensils')
h_sink = t.img('sink', 'Cleaning the kitchen sink and tap', 'Sink and tap (landscape)', 'woman cleaning kitchen sink', 'droplets')
h_pillow = t.img('pillow', 'Plumping the pillows', 'Pillows (portrait)', 'woman fixing pillows bed', 'bed-double')
h_bedroom = t.img('bedroom', 'Arranging the pillows in the bedroom', 'The bedroom (portrait)', 'woman arranging pillows bedroom', 'bed-double')
h_counter = t.img('counter', 'Wiping the kitchen counter', 'Counters (portrait)', 'woman cleaning kitchen counter', 'utensils')
h_fold = t.img('fold', 'Straightening the duvet in a bright bedroom', 'Finishing touches (landscape)', 'woman making bed bright room', 'sparkles')

INCLUDES = ('Kitchen wiped top to bottom', 'Bathrooms scrubbed and shined', 'Floors vacuumed and mopped', 'Beds made, linen changed',
            'Dusting, bins and windowsills')
t.page('home', 'Home', [
    sig(hero('checklist', 'Come home to clean.', 'Vetted, insured cleaners who arrive on time with their own products — weekly, every two weeks or once-off, from R420 a visit.',
             ('Book a clean', '/booking'), ('See prices', '/prices'), [h_hero], facts=INCLUDES),
        kicker='Home cleaning · Bellville', factsLabel='Every regular clean includes'),
    marquee('areas', ['Bellville', 'Durbanville', 'Brackenfell', 'Parow', 'Goodwood', 'Kuils River', 'Edgemead', 'Tygervalley']),
    sig(priced(t, 'home', 'prices', 'Prices', [
        ('1–2 bedrooms', 'Regular clean, about 4 hours.', '4 hrs', 420, False),
        ('3 bedrooms', 'Regular clean, about 5 hours.', '5 hrs', 520, False),
        ('4+ bedrooms', 'Regular clean, about 6 hours.', '6 hrs', 650, True),
        ('Deep clean', 'Inside cupboards, oven, fridge and windows.', '1 day', 1450, True)], intro='Products and equipment included. Weekly clients save 10%.'),
        layout='columns', kicker='Prices', ),
    cards(t, 'home', 'services', 'Our cleans', 'The right clean for your home', [
        ('Regular cleans', 'Weekly or fortnightly, same cleaner every time.', h_dust, 420, '/services'),
        ('Deep cleans', 'Ovens, fridges, cupboards and grout.', h_sink, 1450, '/services'),
        ('Move-in & move-out', 'Deposit-back cleans for tenants and landlords.', h_lounge, 1650, '/services'),
    ]),
    sig(features('trust', 'Peace of mind', [('shield', 'Vetted & insured', 'ID, references and a criminal check for every cleaner.'),
                                            ('users', 'The same cleaner', 'Someone who knows your home and how you like it.'),
                                            ('check', 'Re-clean guarantee', 'Missed something? We come back within 24 hours.')]), layout='numbered', kicker='Why Ukhanyo'),
    steps('how', 'How it works', [('Book', 'Online or on WhatsApp, in two minutes.'), ('Confirm', 'We send your cleaner’s name and photo.'),
                                  ('Clean', 'They bring everything; you don’t need to be home.'), ('Rate', 'Tell us how it went — every visit.')]),
    sig(image_text('cleaners', 'Cleaners we’re proud of', 'Every cleaner is interviewed, ID-checked, reference-checked and trained by us for two weeks before their first home. They’re employed by us — paid above minimum wage, registered for UIF and covered by our insurance.', h_kitchen, side='left',
                   button=('How we vet', '/cleaners')),
        layout='overlap', kicker='Our cleaners', image2=h_gloves['src'], image2Alt=h_gloves['alt']),
    stats('numbers', 'Since 2018', [('25,000+', 'homes cleaned'), ('38', 'cleaners on the team'), ('24 hrs', 're-clean guarantee'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Clients say', [('Thandeka has cleaned for us every Tuesday for three years. She knows our home better than we do.', 'The Jacobs family', 'Durbanville', 5),
                                        ('Our move-out clean got the full deposit back. The agent was impressed.', 'Ruan P.', 'Move-out, Bellville', 5),
                                        ('Booking on WhatsApp takes a minute and they never miss a week.', 'Ayanda N.', 'Brackenfell', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need to be home?', 'No — many clients leave a key or a gate code. Your cleaner checks in and out on WhatsApp.'),
                                 ('Do you bring products?', 'Yes, eco-friendly products and all equipment, including a vacuum.'),
                                 ('What if something breaks?', 'Tell us within 48 hours; our insurance covers accidental damage.')]),
        layout='split', kicker='Good to know', intro='Keys, products and breakages.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Book your first clean.', 'Choose a day — we confirm your cleaner on WhatsApp.', 'Book a clean', '/booking'),
        layout='photo', kicker='Booking', image=h_fold['src'], imageAlt=h_fold['alt']),
], seo_title='Home cleaning in Bellville and Durbanville — Ukhanyo Home Cleaning', seo_description='Vetted, insured home cleaners in Bellville, Durbanville and the Northern Suburbs: regular, deep and move-out cleans from R420, with a 24-hour re-clean guarantee.')


def hc_hero(heading, text, photo, button=('Book a clean', '/booking')):
    return sig(hero('checklist', heading, text, button, ('See prices', '/prices'), images=[photo], facts=INCLUDES),
               kicker='Ukhanyo Home Cleaning', factsLabel='Every regular clean includes')


t.page('services', 'Our cleans', [
    hc_hero('Regular, deep & move-out cleans', 'Weekly upkeep, a spring clean or a deposit-back clean.', h_dust),
    sig(features('types', 'Three kinds of clean', [('calendar', 'Regular', 'Weekly or fortnightly, the same cleaner each time.'), ('sparkles', 'Deep', 'Inside the oven, fridge and cupboards; grout and skirting.'),
                                                   ('home', 'Move-in & move-out', 'Empty homes, cleaned to an agent’s inspection list.')]), layout='numbered', kicker='Cleans'),
    text('deep', 'What a deep clean adds', 'Everything in a regular clean, plus the oven and extractor, inside the fridge and microwave, inside kitchen cupboards, tile grout, skirting boards, light switches, inside windows and sliding-door tracks. Most homes take a full day with two cleaners.'),
])

t.page('prices', 'Prices', [
    hc_hero('Prices', 'Fixed prices by number of bedrooms — products included.', h_table),
    sig(priced(t, 'prices', 'prices', 'Price list', [
        ('1–2 bedrooms', 'Regular clean.', '4 hrs', 420, False), ('3 bedrooms', 'Regular clean.', '5 hrs', 520, False),
        ('4+ bedrooms', 'Regular clean.', '6 hrs', 650, True), ('Deep clean', 'Two cleaners, a full day.', '1 day', 1450, True),
        ('Move-out clean', 'Empty home, agent’s checklist.', '1 day', 1650, True), ('Ironing', 'Added to any clean, per hour.', '1 hr', 90, False)]),
        layout='board', kicker='Prices'),
    sig(offers(t, 'prices', 'plans', 'Regular plans', [
        ('Fortnightly', ['Two cleans a month', 'Same cleaner', 'Pause any time'], 840, False, 'Start a plan', '/booking'),
        ('Weekly', ['Four cleans a month', 'Same cleaner', '10% off every clean'], 1510, True, 'Start a plan', '/booking')]), kicker='Plans'),
])

t.page('cleaners', 'Our cleaners', [
    hc_hero('Our cleaners', 'Employed, vetted, trained and insured — never a stranger from an app.', h_kitchen),
    steps('vetting', 'How we vet', [('Interview', 'In person, with two references called.'), ('Checks', 'ID verified and a criminal record check.'),
                                    ('Training', 'Two weeks with a senior cleaner.'), ('Reviews', 'Every visit rated by the client.')]),
    sig(crew(t, 'cleaners', 'Some of the team', 'Most of our cleaners have been with us for over three years.', [
        ('Thandeka M.', 'Senior cleaner', 'Trains every new cleaner.', 'hero'), ('Nomsa K.', 'Deep-clean lead', 'Ovens are her speciality.', 'kitchen'),
        ('Lindiwe S.', 'Regular cleans', 'Durbanville and Edgemead.', 'bedroom')]), layout='portraits', kicker='People'),
])

t.page('areas', 'Areas', [
    hc_hero('Where we clean', 'The Northern Suburbs of Cape Town.', h_lounge),
    where(t, 'areas', 'Areas we cover', 'No travel fee in these suburbs.', ['Bellville', 'Durbanville', 'Brackenfell', 'Parow', 'Goodwood', 'Kuils River', 'Edgemead', 'Tygervalley', 'Plattekloof', 'Welgemoed'],
          note='Elsewhere? Ask us — a small travel fee may apply.'),
])

t.page('about', 'About', [
    hc_hero('About Ukhanyo', 'Ukhanyo means “light” — the feeling of walking into a clean home.', h_fold),
    statement('story', 'Our story', 'I cleaned homes for eight years before starting Ukhanyo. I wanted cleaners to be employed properly and clients to have someone they could trust with their keys — so that’s what we built.',
              signature='Zanele Mbeki, founder'),
    gallery('homes', 'Clean homes', [h_dust, h_bed, h_linen, h_sink, h_pillow, h_counter]),
])

t.page('faqs', 'FAQs', [
    hc_hero('FAQs', 'Keys, products, pets and payments.', h_wipe),
    faq('faq', 'Questions', [('Do I need to be home?', 'No — leave a key or a gate code.'), ('Do you bring products?', 'Yes, and all equipment.'),
                             ('Do you clean with pets at home?', 'Yes — just tell us about them.'), ('What if something breaks?', 'Our insurance covers accidental damage.'),
                             ('How do I pay?', 'Card or EFT after each clean, or monthly for plans.'), ('Can I cancel?', 'Free up to 24 hours before.')]),
])

t.page('booking', 'Book', [
    quote('Book a clean', 'Tell us about your home — we confirm your cleaner on WhatsApp.', ['Regular clean', 'Deep clean', 'Move-in or move-out', 'Weekly plan', 'Fortnightly plan'],
          questions=[('Suburb', 'short', [], True), ('Bedrooms', 'choice', ['1–2', '3', '4+'], True), ('Preferred day', 'date', [], False),
                     ('Any pets?', 'yesno', [], False)], details='Anything we should know?', submit='Book my clean'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp is quickest.', 'Serving Bellville, Durbanville and the Northern Suburbs', '079 000 0055'),
], menu=False)
menu_items(t, [('Our cleans', 'services'), ('Prices', 'prices'), ('Our cleaners', 'cleaners'), ('Areas', 'areas'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Office & commercial cleaning — Signature panel ─────────────────────────
t = T('cleaning', 'cleaning-commercial', 'Office & commercial cleaning', 2,
      'Signature panel: a commercial cleaning company — the promise on a solid panel beside the crew, offices, schools, '
      'clinics and retail, washroom hygiene, compliance documents and a free site survey.',
      '#1E3A8A', '#84CC16', 'office', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Contract cleaning and hygiene for offices, schools, clinics and retail across Gauteng — trained, supervised teams and every compliance document your procurement team asks for.'
t.button = ('Book a site survey', '/quote')
t.sample('Ikhwezi Facility Cleaning', 'Midrand')
t.footer_contact = dict(address='Building 4, 9 New Road, Midrand', phone='011 000 0055', whatsapp='079 100 0055',
                        email='contracts@ikhwezicleaning.co.za', hours='Office: Mon–Fri 08:00–17:00\nCleaning teams: 24/7')
c_hero = t.img('hero', 'Our cleaning crew in uniform, ready for the shift', 'The crew (landscape)', 'cleaning crew uniform team', 'users')
c_lead = t.img('lead', 'A supervisor with his mop, ready to start', 'A supervisor (portrait)', 'black man cleaner uniform mop', 'user')
c_mop = t.img('mop', 'Mopping an office floor', 'Floors (landscape)', 'cleaner mopping office floor', 'sparkles')
c_window = t.img('window', 'Cleaning the office windows', 'Glass (portrait)', 'cleaner washing office window', 'sparkles')
c_wipe = t.img('wipe', 'Washing glass with a squeegee', 'Squeegee (portrait)', 'cleaner squeegee glass', 'sparkles')
c_kitchen = t.img('kitchen', 'The team cleaning an office kitchen', 'Kitchens (landscape)', 'cleaning team office kitchen', 'utensils')
c_floor = t.img('floor', 'Polishing the floor by the windows', 'Floor care (portrait)', 'cleaner mop office window', 'sparkles')
c_glass = t.img('glass', 'Cleaning a glass partition', 'Partitions (portrait)', 'cleaner glass partition', 'sparkles')
c_smile = t.img('smile', 'A cleaner smiling with her mop', 'Our people (portrait)', 'smiling black woman cleaner mop', 'smile')
c_face = t.img('face', 'Portrait of one of our cleaners', 'Our people (portrait)', 'black woman cleaner portrait', 'user')
c_vacuum = t.img('vacuum', 'Vacuuming in uniform', 'Vacuuming (landscape)', 'cleaning crew vacuum', 'sparkles')
c_office = t.img('office', 'A spotless open-plan office', 'An office we clean (landscape)', 'modern office interior', 'building-2')
c_board = t.img('board', 'A boardroom ready for the morning', 'A boardroom (landscape)', 'boardroom interior', 'building-2')
c_cart = t.img('cart', 'A cleaning trolley stocked for the shift', 'Equipment (portrait)', 'janitor cleaning cart', 'spray-can')

FACTS_C = ('Trained, supervised teams', 'All compliance documents', 'A site survey within 48 hours')
t.page('home', 'Home', [
    sig(hero('panel', 'Clean buildings. No excuses.', 'Contract cleaning and hygiene for offices, schools, clinics and retail across Gauteng — trained teams, a supervisor on every site and a monthly quality audit you can read.',
             ('Book a site survey', '/quote'), ('What we clean', '/sectors'), [c_hero], facts=FACTS_C),
        kicker='Commercial cleaning · Gauteng'),
    marquee('sectors', ['Offices', 'Schools', 'Clinics', 'Retail', 'Body corporates', 'Gyms', 'Warehouses', 'Churches']),
    cards(t, 'home', 'services', 'Services', 'Everything a building needs', [
        ('Contract cleaning', 'Daily, weekly or after-hours teams.', c_mop, 0, '/offices'),
        ('Washroom hygiene', 'Sanitary bins, dispensers and consumables.', c_cart, 0, '/hygiene'),
        ('Deep & specialised', 'Carpets, windows, floors and sanitising.', c_window, 0, '/sectors'),
    ], intro='Every contract is priced after a free site survey.'),
    sig(features('promise', 'How we run a contract', [('users', 'A supervisor per site', 'Your single contact, on site every day.'),
                                                       ('check', 'Monthly audits', 'Scored room by room and shared with you.'),
                                                       ('clock', '2-hour response', 'For spills, call-outs and absent staff.')]), layout='numbered', kicker='Our standard'),
    sig(image_text('people', 'People who are proud of the work', 'Our cleaners are employed by us, trained in chemical safety and infection control, and paid on time every month. Low staff turnover means the same faces in your building — people who know where everything goes.', c_smile, side='right',
                   button=('Our people', '/people')),
        layout='overlap', kicker='Our people', image2=c_face['src'], image2Alt=c_face['alt']),
    stats('numbers', 'Today', [('140+', 'sites cleaned daily'), ('620', 'employed cleaners'), ('98%', 'contracts renewed'), ('Level 1', 'B-BBEE contributor')]),
    sig(gallery('sites', 'Sites we look after', [c_office, c_board, c_kitchen, c_glass, c_floor, c_vacuum]), layout='strip', kicker='Our work'),
    sig(said(t, 'home', 'Clients say', [('Five years, three office moves, and not one complaint from staff about the washrooms.', 'Facilities manager', 'Financial services, Sandton', 5),
                                        ('Their monthly audit is the most useful report our school gets from any supplier.', 'Bursar', 'Independent school, Midrand', 5),
                                        ('When a cleaner is off sick, someone else is there before 7. Every time.', 'Practice manager', 'Medical centre, Centurion', 5)]), layout='band', kicker='Reviews'),
    accreditations('Compliance', [('B-BBEE', 'Level 1 contributor'), ('COIDA', 'Letter of good standing'), ('SARS', 'Tax compliant'), ('ISO 9001', 'Quality management')]),
    sig(faq('faq', 'Questions', [('How is a contract priced?', 'From a free site survey: floor area, foot traffic, hours and the service level you need.'),
                                 ('Do you supply consumables?', 'Yes — toilet paper, hand towels, soap and bin liners, billed at cost plus a handling fee.'),
                                 ('What notice do you need to start?', 'Usually two weeks; urgent starts in 72 hours.')]),
        layout='split', kicker='Good to know', intro='Pricing, consumables and start dates.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('survey', 'Book a free site survey.', 'A written proposal within five working days.', 'Book a site survey', '/quote'),
        layout='photo', kicker='Site survey', image=c_office['src'], imageAlt=c_office['alt']),
], seo_title='Office and commercial cleaning in Gauteng — Ikhwezi Facility Cleaning', seo_description='Contract cleaning and washroom hygiene for offices, schools, clinics and retail across Gauteng. Supervised teams, monthly audits and full compliance documents.')


def cc_hero(heading, text, photo, button=('Book a site survey', '/quote')):
    return sig(hero('panel', heading, text, button, images=[photo], facts=FACTS_C), kicker='Ikhwezi Facility Cleaning')


t.page('offices', 'Offices', [
    cc_hero('Office cleaning', 'Daily cleans before you arrive or after you leave.', c_mop),
    sig(features('scope', 'A typical office scope', [('sparkles', 'Every day', 'Desks, kitchens, washrooms, floors and bins.'), ('calendar', 'Every week', 'Glass, skirtings, fridges and high dusting.'),
                                                       ('star', 'Every quarter', 'Carpets extracted, hard floors stripped and sealed.')]), layout='numbered', kicker='Scope'),
    text('hours', 'When we clean', 'Most offices choose an early team (05:00–08:00) or an evening team (17:00–21:00) so cleaning never interrupts work. Larger sites keep a day cleaner on duty for kitchens, meeting rooms and spills.'),
])

t.page('sectors', 'Sectors', [
    cc_hero('Who we clean for', 'Offices, schools, clinics, retail and body corporates.', c_kitchen),
    sig(features('sectors', 'Sectors', [('home', 'Schools', 'Classrooms, halls and washrooms, cleaned after the last bell.'), ('shield', 'Clinics', 'Infection-control cleaning with colour-coded equipment.'),
                                         ('wallet', 'Retail', 'Floors and glass before opening; mall-compliant teams.')]), layout='numbered', kicker='Sectors'),
    text('clinics', 'Clinics and medical rooms', 'Our healthcare teams are trained in infection control, use colour-coded cloths and mops for each area, and follow your practice’s protocols for clinical waste and sharps.'),
])

t.page('hygiene', 'Washroom hygiene', [
    cc_hero('Washroom hygiene', 'Sanitary bins, dispensers and consumables — never run out again.', c_cart),
    sig(priced(t, 'hygiene', 'prices', 'Hygiene services', [
        ('Sanitary bin service', 'Per bin, per month, fortnightly exchange.', '', 85, True),
        ('Hand-towel dispenser', 'Supplied and installed, per month.', '', 45, True),
        ('Soap & sanitiser dispensers', 'Supplied and refilled, per month.', '', 40, True),
        ('Air fresheners', 'Automatic, refilled monthly.', '', 55, True)]), layout='columns', kicker='Prices'),
    text('consumables', 'Consumables', 'We stock toilet paper, hand towels, soap and bin liners on site and replenish them as part of the contract, so your team never has to order them.'),
])

t.page('people', 'Our people', [
    cc_hero('Our people', 'Employed, trained and supervised — and paid on time.', c_lead),
    steps('training', 'Every cleaner’s training', [('Induction', 'Site rules, security and reporting.'), ('Chemical safety', 'Dilution, storage and PPE.'),
                                                   ('Infection control', 'For clinics and schools.'), ('Refreshers', 'Every six months.')]),
    gallery('team', 'The team', [c_lead, c_smile, c_face, c_window, c_wipe, c_glass]),
])

t.page('about', 'About', [
    cc_hero('About Ikhwezi', 'A Black-owned cleaning company built one contract at a time since 2009.', c_board),
    statement('story', 'Our story', 'We started with two cleaners and one office park. We grew by doing what we said we would, every morning, and by treating our people well — most of our supervisors started as cleaners.',
              signature='Sibusiso Khumalo, managing director'),
    accreditations('Compliance', [('B-BBEE', 'Level 1'), ('COIDA', 'Good standing'), ('UIF', 'Registered'), ('Public liability', 'R10 million cover')]),
])

t.page('faqs', 'FAQs', [
    cc_hero('FAQs', 'Contracts, pricing, staff and compliance.', c_office),
    faq('faq', 'Questions', [('How long are contracts?', 'Usually 12 months, with a 3-month trial.'), ('Can you take over staff?', 'Yes, in line with section 197 of the LRA.'),
                             ('Do you work after hours?', 'Yes, early mornings, evenings and weekends.'), ('Do you supply equipment?', 'All equipment and chemicals.'),
                             ('Which documents can you supply?', 'B-BBEE, tax, COIDA, UIF and insurance.'), ('Do you clean outside Gauteng?', 'For national clients, yes.')]),
])

t.page('quote', 'Site survey', [
    quote('Book a free site survey', 'Tell us about the building — we’ll visit within 48 hours.', ['Office', 'School', 'Clinic', 'Retail', 'Body corporate', 'Other'],
          questions=[('Company name', 'short', [], True), ('Building address', 'short', [], True), ('Approximate floor area (m²)', 'short', [], False),
                     ('Cleaning hours', 'choice', ['Early morning', 'Daytime', 'Evening', 'Not sure'], False)], details='Anything else we should know?', submit='Book my survey'),
    reach(t, 'quote', 'Talk to us', 'Contracts and tenders.', 'Building 4, 9 New Road, Midrand', '079 100 0055'),
], menu=False)
menu_items(t, [('Offices', 'offices'), ('Sectors', 'sectors'), ('Washroom hygiene', 'hygiene'), ('Our people', 'people'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Site survey', 'quote')])
t.write()

# ───────────────────────── Carpet, upholstery & pressure washing — Signature reveal ─────────────────────────
t = T('cleaning', 'cleaning-specialist', 'Carpet, upholstery & pressure washing', 3,
      'Signature reveal: a carpet, couch and pressure-washing specialist — results first, a squeegee line sweeping the '
      'before and after; carpets, couches, mattresses and rugs, paving and walls, prices and a quote from photos.',
      '#5B21B6', '#34D399', 'bold', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Carpets, couches, mattresses, rugs, paving and walls — deep-cleaned in Pretoria East with hot-water extraction and pressure washing, dry in hours.'
t.button = ('Get a quote from photos', '/quote')
t.sample('Revive Deep Cleaning', 'Pretoria East')
t.footer_contact = dict(address='Serving Pretoria East, Centurion and Midrand', phone='012 000 0055', whatsapp='079 200 0055',
                        email='quotes@revivedeepcleaning.co.za', hours='Mon–Sat 07:30–17:30')
r_hero = t.img('hero', 'A carpet half-cleaned, the clean stripe showing', 'Carpet extraction (landscape)', 'carpet cleaning extraction', 'sparkles')
r_seat = t.img('seat', 'Extracting dirt from a fabric seat', 'Upholstery (landscape)', 'upholstery extraction cleaning', 'sofa')
r_stain = t.img('stain', 'A stained fabric seat before cleaning', 'A stain (landscape)', 'stained fabric seat', 'droplets')
r_couch = t.img('couch', 'Vacuuming a green couch with a crevice tool', 'Couches (landscape)', 'vacuuming couch crevice', 'sofa')
r_couch2 = t.img('couch2', 'Cleaning a grey couch by hand', 'Couches (landscape)', 'cleaning grey couch', 'sofa')
r_cushion = t.img('cushion', 'Vacuuming a scatter cushion', 'Cushions (landscape)', 'vacuum cushion couch', 'sofa')
r_arm = t.img('arm', 'Cleaning the arm of a couch', 'Arms and seams (landscape)', 'vacuum couch arm', 'sofa')
r_nozzle = t.img('nozzle', 'The upholstery tool on a grey couch', 'The tool (landscape)', 'upholstery tool couch', 'spray-can')
r_house = t.img('house', 'Pressure washing the walls of a house', 'Walls (portrait)', 'pressure washing house wall', 'droplets')
r_spray = t.img('spray', 'The pressure washer in action', 'Pressure washing (portrait)', 'pressure washer spray', 'droplets')
r_vac = t.img('vac', 'Vacuuming the lounge carpet before extraction', 'Carpets (landscape)', 'vacuuming carpet lounge', 'sparkles')
r_vac2 = t.img('vac2', 'Our technician working across a carpet', 'Carpets (landscape)', 'cleaner vacuum carpet living room', 'sparkles')
r_sanitise = t.img('sanitise', 'Sanitising a room in protective suits', 'Sanitising (landscape)', 'disinfection protective suits room', 'shield')
r_hose = t.img('hose', 'A close-up of the vacuum hose at work', 'Equipment (portrait)', 'vacuum hose close up', 'sparkles')

BA = ('Dry in 4–6 hours', 'Pet-safe products', 'Quotes from photos')
t.page('home', 'Home', [
    sig(hero('reveal', 'See the difference.', 'Hot-water extraction for carpets, couches, mattresses and rugs, and pressure washing for paving and walls — the dirt you didn’t know was there, gone.',
             ('Get a quote from photos', '/quote'), ('See prices', '/prices'), [r_hero], facts=BA),
        kicker='Deep cleaning · Pretoria East'),
    marquee('things', ['Carpets', 'Couches', 'Mattresses', 'Rugs', 'Car seats', 'Paving', 'Walls', 'Pool surrounds']),
    sig(priced(t, 'home', 'prices', 'Popular prices', [
        ('3-seater couch', 'Fabric, extracted and deodorised.', '1 hr', 650, False),
        ('Carpet, per room', 'Up to 16 m², hot-water extraction.', '45 min', 380, False),
        ('Double mattress', 'Both sides, sanitised.', '45 min', 450, False),
        ('Paving, per m²', 'Pressure washed and sanded.', '', 25, True)], intro='Call-out free in Pretoria East for jobs over R600.'), layout='board', kicker='Prices'),
    cards(t, 'home', 'services', 'What we clean', 'Inside and out', [
        ('Carpets & rugs', 'Hot-water extraction, stains treated.', r_vac, 380, '/carpets'),
        ('Couches & mattresses', 'Fabric and leather, dry the same day.', r_couch, 450, '/upholstery'),
        ('Paving & walls', 'Pressure washing, moss and oil removed.', r_house, 25, '/pressure-washing'),
    ]),
    sig(features('how', 'Why extraction works', [('droplets', 'Hot water', 'Lifts dirt from deep in the fibres.'), ('sparkles', 'Powerful suction', 'Pulls it — and most of the water — straight out.'),
                                                 ('leaf', 'Safe products', 'Pet- and child-safe, no sticky residue.')]), layout='numbered', kicker='The method'),
    sig(image_text('stains', 'Stains we see every week', 'Red wine, coffee, pet accidents, muddy paws, kids’ juice and that mystery mark under the couch. Most come out completely; for the rest we’ll tell you honestly before we start what to expect.', r_seat, side='left',
                   button=('Couches & mattresses', '/upholstery')),
        layout='overlap', kicker='Stains', image2=r_stain['src'], image2Alt=r_stain['alt']),
    stats('numbers', 'Since 2016', [('12,000+', 'couches and carpets cleaned'), ('4–6 hrs', 'drying time'), ('2', 'fully equipped vans'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Clients say', [('Our cream couch looked new again — even the dog’s corner.', 'Michelle V.', 'Couch, Faerie Glen', 5),
                                        ('The paving looks like the day it was laid. The neighbours asked for their number.', 'Sipho D.', 'Paving, Moreleta Park', 5),
                                        ('They sent a price from my photos in ten minutes and arrived the next morning.', 'Karabo L.', 'Carpets, Garsfontein', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('results', 'Recent jobs', [r_couch2, r_cushion, r_vac2, r_spray, r_arm, r_nozzle]), layout='editorial', kicker='Results', linkLabel='More results', linkHref='/results'),
    sig(faq('faq', 'Questions', [('How long until I can use the couch?', 'Usually four to six hours — open a window and it’s quicker.'),
                                 ('Will every stain come out?', 'Most do. We test first and tell you honestly before we start.'),
                                 ('Is pressure washing safe for my paving?', 'Yes — we adjust the pressure for the surface and re-sand the joints.')]),
        layout='split', kicker='Good to know', intro='Drying, stains and paving.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Send us photos — get a price in minutes.', 'Of the couch, carpet or paving, with rough sizes.', 'Get a quote from photos', '/quote'),
        layout='photo', kicker='Quote', image=r_cushion['src'], imageAlt=r_cushion['alt']),
], seo_title='Carpet, couch and paving cleaning in Pretoria East — Revive Deep Cleaning', seo_description='Hot-water extraction for carpets, couches, mattresses and rugs, and pressure washing for paving and walls in Pretoria East. Quotes from photos, dry in hours.')


def rv_hero(heading, text, photo, button=('Get a quote from photos', '/quote')):
    return sig(hero('reveal', heading, text, button, ('See prices', '/prices'), images=[photo], facts=BA), kicker='Revive Deep Cleaning')


t.page('carpets', 'Carpets & rugs', [
    rv_hero('Carpets & rugs', 'Hot-water extraction that reaches the base of the pile.', r_vac),
    steps('carpet', 'How we clean a carpet', [('Vacuum', 'Loose dirt and grit out first.'), ('Pre-treat', 'Stains and traffic lanes.'),
                                              ('Extract', 'Hot water in, dirt and water out.'), ('Groom', 'The pile brushed up to dry evenly.')]),
    sig(priced(t, 'carpets', 'prices', 'Carpet prices', [
        ('Room up to 16 m²', 'Hot-water extraction.', '45 min', 380, False), ('Lounge & dining', 'Open-plan, up to 35 m².', '1.5 hrs', 750, False),
        ('Rug, per m²', 'Collected and returned in 3 days.', '', 90, False), ('Stairs, per step', 'Extracted and groomed.', '', 35, False)]),
        layout='columns', kicker='Prices'),
])

t.page('upholstery', 'Couches & mattresses', [
    rv_hero('Couches & mattresses', 'Fabric and leather couches, mattresses, headboards and car seats.', r_couch),
    sig(priced(t, 'upholstery', 'prices', 'Upholstery prices', [
        ('2-seater couch', 'Fabric.', '45 min', 480, False), ('3-seater couch', 'Fabric.', '1 hr', 650, False), ('L-shaped couch', 'Fabric.', '1.5 hrs', 950, False),
        ('Leather couch', 'Cleaned and conditioned.', '1.5 hrs', 850, True), ('Double mattress', 'Both sides, sanitised.', '45 min', 450, False),
        ('Car seats', 'Five seats and carpets.', '2 hrs', 750, False)]), layout='menu', kicker='Prices'),
    text('mattress', 'Why clean a mattress?', 'A mattress collects skin, sweat and dust mites for years. Extraction and a sanitising rinse remove most of it — good news for anyone with allergies — and it’s dry by bedtime.'),
])

t.page('pressure-washing', 'Pressure washing', [
    rv_hero('Pressure washing', 'Paving, driveways, walls, roofs and pool surrounds.', r_house),
    sig(priced(t, 'pressure-washing', 'prices', 'Pressure washing prices', [
        ('Paving & driveways', 'Per m², re-sanded.', '', 25, True), ('Boundary walls', 'Per metre, one side.', '', 35, True),
        ('Pool surrounds', 'Including coping.', '3 hrs', 1200, True), ('Roof wash', 'Tiles, moss treated.', '1 day', 4500, True)]), layout='columns', kicker='Prices'),
    sig(image_text('sealer', 'Sealing after washing', 'Clean paving soaks up oil and stains again quickly. A clear sealer applied after washing keeps it looking good for two to three years.', r_spray, side='right'),
        layout='overlap', kicker='Add-on', image2=r_hose['src'], image2Alt=r_hose['alt']),
])

t.page('prices', 'Prices', [
    rv_hero('Prices', 'Fixed prices for the things we clean most.', r_nozzle),
    sig(priced(t, 'prices', 'prices', 'Price list', [
        ('3-seater couch', 'Fabric.', '1 hr', 650, False), ('Carpet, per room', 'Up to 16 m².', '45 min', 380, False),
        ('Double mattress', 'Both sides.', '45 min', 450, False), ('Rug, per m²', 'Collected and returned.', '', 90, False),
        ('Paving, per m²', 'Pressure washed.', '', 25, True), ('Sanitising', 'Per room, fogged.', '30 min', 350, False)]), layout='board', kicker='Prices'),
    sig(offers(t, 'prices', 'combos', 'Combos', [
        ('Lounge refresh', ['3-seater couch', 'Lounge carpet', 'Two scatter cushions'], 1250, True, 'Book it', '/quote'),
        ('Move-out', ['All carpets', 'Couches and mattresses', 'Agent-ready'], 2400, False, 'Get a quote', '/quote')]), kicker='Save'),
])

t.page('results', 'Results', [
    rv_hero('Results', 'Couches, carpets and paving from the last few weeks.', r_couch2),
    gallery('results', 'Recent jobs', [r_couch, r_couch2, r_cushion, r_arm, r_vac, r_vac2, r_house, r_spray]),
])

t.page('about', 'About', [
    rv_hero('About Revive', 'A Pretoria East family business with two vans and a lot of patience for stains.', r_sanitise),
    statement('story', 'Our story', 'I bought my first extraction machine after a cleaner ruined our couch. I wanted to do it properly — the right heat, the right products, and honesty about what will and won’t come out.',
              signature='Johannes Mahlangu, owner'),
    accreditations('Trained', [('IICRC-trained', 'Carpet and upholstery cleaning'), ('Pet-safe', 'Products safe for children and pets'), ('Insured', 'Public liability cover')]),
])

t.page('faqs', 'FAQs', [
    rv_hero('FAQs', 'Drying, stains, pets and paving.', r_stain),
    faq('faq', 'Questions', [('How long does drying take?', 'Four to six hours for most fabrics.'), ('Will all stains come out?', 'Most — we test first.'),
                             ('Are your products safe for pets?', 'Yes, and for children.'), ('Do you clean leather?', 'Yes, cleaned and conditioned.'),
                             ('Do you need water or power?', 'Power only; our vans carry water.'), ('How do I pay?', 'Card, EFT or SnapScan on the day.')]),
])

t.page('quote', 'Quote', [
    quote('Get a quote from photos', 'Send photos and rough sizes — we reply with a price in minutes.', ['Carpets', 'Couches', 'Mattresses', 'Rugs', 'Paving or walls', 'Combo'],
          questions=[('Suburb', 'short', [], True), ('Photos', 'file', [], False), ('Rough size (seats, rooms or m²)', 'short', [], False), ('Preferred day', 'date', [], False)],
          details='Any stains we should know about?', submit='Get my quote'),
    reach(t, 'quote', 'Talk to us', 'WhatsApp photos for the fastest price.', 'Serving Pretoria East, Centurion and Midrand', '079 200 0055'),
], menu=False)
menu_items(t, [('Carpets', 'carpets'), ('Couches', 'upholstery'), ('Paving & walls', 'pressure-washing'), ('Prices', 'prices'), ('Results', 'results')])
footer_links(t, [('About', 'about'), ('FAQs', 'faqs'), ('Quote', 'quote')])
t.write()

if __name__ == '__main__':
    write_slots()
