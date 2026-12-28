"""Trades & home services — Sprint 133d: the trades redesign. Three designs, each built to turn a problem into a job:

A  Plumber & electrician (Fix Right, Pretoria East) — Modern minimal: "What's wrong?" choices that open the call-out
   form with the problem chosen, what we fix, upfront prices, how a call-out works, track my job, areas, reviews.
B  Builder & renovations (Stone & Beam, Durban) — Bold: the promise with the numbers beneath, recent projects and a
   before & after, a free-quote form in plain questions, how we work week by week, the guarantee, track my job.
C  Solar & backup power (SunSure Solar, Gauteng) — Luxury: the promise beside an install with reassurance cards,
   packages with installed prices and monthly finance, how it works, what's in every install, track my job.

Prices, reviews, teams and addresses are the example business's and show only in previews; owners start with
"Ask us", no reviews and their own name. The three keys are rebuilt in place. "Track my job" opens the Jobs module's
page (/track), where a customer sees their job, approves the quote line by line and sees photos.
"""
from lib import *


def closing(id, kicker, heading, text, photo, label, href, second):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def track(photo, kicker='Already booked?'):
    """Track my job (the Jobs module's /track page): job number + the last digits of the phone."""
    return sig(cta('track', 'Track your job.', 'Enter your job number to see where we are, approve the quote line by line and see photos of the work — no phone calls needed.',
                   'Track my job', '/track'), kicker=kicker, image=photo['src'], imageAlt=photo['alt'])


# ───────────────────────── A · Plumber & electrician — Fix Right (Modern minimal) ─────────────────────────
t = T('trades-home', 'trades-home-services', 'Plumber & electrician', 1,
      'A plumbing and electrical call-out team: “What’s wrong?” choices that open the booking with the problem chosen, '
      'what we fix, upfront prices, how a call-out works, track my job, the areas we cover and reviews.',
      '#0B5CAD', '#F59E0B', 'bold', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Qualified plumbers and electricians in Pretoria East — an upfront call-out fee, a written quote before we start, and a guarantee on every job.'
t.button = ('Book a call-out', '/booking')
t.sample('Fix Right', 'Pretoria East')
t.footer_contact = dict(address='Garsfontein Road, Pretoria East', phone='012 000 0433', whatsapp='077 000 0433',
                        email='jobs@fixright.co.za', hours='Mon–Sat 07:00–18:00\nEmergencies 24/7')
hero_img = t.img('hero', 'Our technician smiling in her hard hat and vest', 'A friendly technician (portrait)', 'technician helmet vest smiling', 'wrench')
plumber = t.img('plumber', 'A plumber holding her wrench, ready for work', 'A plumber (portrait)', 'female plumber wrench', 'wrench')
drill = t.img('drill', 'Fitting a socket with a cordless drill', 'Electrical work (portrait)', 'worker drill wall', 'zap')
smile = t.img('smile', 'A technician with a drill, smiling', 'A happy technician (portrait)', 'smiling technician drill', 'smile')
tools = t.img('tools', 'A technician holding a drill and hammer', 'Small jobs (portrait)', 'technician drill hammer', 'hammer')
senior = t.img('senior', 'Our senior technician with his tools', 'An experienced technician (portrait)', 'technician tools portrait', 'user')
worker = t.img('worker', 'Our electrician in his hard hat', 'An electrician (portrait)', 'electrician hard hat portrait', 'zap')
seated = t.img('seated', 'A technician in a hard hat between jobs', 'Between jobs (portrait)', 'worker hardhat seated', 'user')
hammer = t.img('hammer', 'A technician with a hammer, smiling', 'On the job (portrait)', 'woman worker hammer smiling', 'hammer')
floor = t.img('floor', 'Drilling a wooden floor panel', 'Repairs (landscape)', 'drilling wood floor', 'hammer')
wrench = t.img('wrench', 'An adjustable wrench in a gloved hand', 'Plumbing tools (landscape)', 'gloved hand wrench', 'wrench')
toolbox = t.img('toolbox', 'An open toolbox with a spare light bulb', 'The toolbox (landscape)', 'open toolbox light bulb', 'wrench')
vest = t.img('vest', 'A technician in a reflective vest, ready to go', 'Ready to go (portrait)', 'worker reflective vest smiling', 'user')
pipes = t.img('pipes', 'Fixing an insulated pipe with a wrench', 'A leak repair (landscape)', 'plumber fixing pipe', 'wrench')
geyser = t.img('geyser', 'Valves and a pump on a hot-water system', 'A geyser installation (landscape)', 'hot water valves pump', 'droplets')

A_PROBLEMS = ['Burst geyser', 'No power or tripping', 'Leak or blocked drain', 'New point or COC']

t.page('home', 'Home', [
    promo('promo', 'Burst geyser or no power? Our emergency team is on the road 24/7.', 'Book now', '/booking'),
    sig(hero('picker', 'Plumbing & electrical, fixed today.', 'Qualified plumbers and electricians in Pretoria East. An upfront call-out fee, a written quote before we start, and a guarantee on every job.',
             ('Book a call-out', '/booking'), ('See our prices', '/prices'), images=[hero_img], facts=A_PROBLEMS),
        kicker='Plumbing · Electrical · 24/7 emergencies', factsLabel='What’s wrong?'),
    stats('facts', 'Why people call us first', [('Upfront', 'call-out fee, first 30 min included'), ('Written', 'quote before we start'), ('COC', 'certificates issued'), ('24/7', 'emergency team')]),
    sig(cards(t, 'home', 'fix', 'What we fix', 'Most jobs done in one visit.', [
        ('Geysers', 'Burst, leaking or no hot water — repairs and same-day replacements, insurance quotes.', geyser, 450, '/plumbing'),
        ('Electrical faults', 'Tripping, no power, DB boards, plugs and lights — and COCs for selling your home.', drill, 450, '/electrical'),
        ('Leaks & blockages', 'Taps, toilets, drains and pipes, with leak detection that doesn’t break walls.', pipes, 450, '/plumbing')],
        intro='Our vans carry the common parts, so we can usually fix it on the spot.'), layout='mosaic'),
    sig(priced(t, 'home', 'prices', 'No surprises on the bill.', [
        ('Call-out', 'Includes the first 30 minutes on site.', '', 450), ('After-hours call-out', 'Nights, weekends and public holidays.', '', 750),
        ('Labour, per extra hour', '', '', 380), ('Electrical COC', 'Up to three bedrooms.', '', 1200, True),
        ('Geyser replacement (150 L)', 'With certificate.', '', 6900, True), ('Blocked drain', 'Machine clearing.', '', 850, True)],
        intro='Prices include VAT. You approve the quote before we start.'), layout='columns', kicker='Prices'),
    steps('how', 'How a call-out works', [('Tell us what’s wrong', 'Online, WhatsApp a photo, or call.'), ('We confirm a time', 'Usually within the hour.'),
                                          ('Written quote first', 'You approve on WhatsApp before we start.'), ('Fixed & guaranteed', 'Photos of the work, and a guarantee on parts and labour.')]),
    track(seated),
    sig(where(t, 'home', 'Do we come to you?', 'We cover Pretoria East and surrounds — usually within the hour.',
              ['Garsfontein', 'Faerie Glen', 'Moreleta Park', 'Lynnwood', 'Menlo Park', 'Waterkloof', 'Silver Lakes', 'Mooikloof'],
              note='Outside these areas? Ask — we often still help.')),
    estimate(t, 'home', 'estimate', 'What will it cost?', [('Call-out (first 30 min)', 450), ('Blocked drain', 850), ('Electrical COC', 1200), ('Geyser replacement (150 L)', 6900)],
             extras=[('After hours (nights, weekends)', 300), ('Each extra hour of labour', 380)],
             intro='Pick the job for a price straight away — then send it to us and we confirm a time.'),  # 143
    sig(said(t, 'home', 'Customers say', [
        ('Geyser burst at 23:00 — they were here before midnight and it was fixed by two.', 'Thabo M.', 'Garsfontein · Emergency', 5),
        ('The quote came on WhatsApp before they started, and that’s what I paid.', 'Annelie K.', 'Faerie Glen · Blocked drain', 5),
        ('I followed my job online and approved the extra plug from my desk.', 'Kagiso P.', 'Lynnwood · Electrical', 5)]),
        layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Do you give a price before you start?', 'Always — a written quote you approve on WhatsApp.'),
                                    ('Are you registered?', 'Our plumbers are PIRB registered and our electricians hold wireman’s licences.'),
                                    ('Do you guarantee the work?', 'Six months on labour; parts carry the maker’s warranty.')]),
        layout='split', kicker='Questions', intro='Prices, registration and guarantees.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book', 'Book a technician today.', 'Tell us what’s wrong — we confirm a time, usually within the hour.', vest, 'Book a call-out', '/booking', ('Track my job', '/track')),
], seo_title='Plumber & electrician in Pretoria East — Fix Right', seo_description='Qualified plumbers and electricians. An upfront call-out fee, a written quote before we start, COCs and 24/7 emergencies.')


def a_hero(heading, text, photo):
    return sig(hero('picker', heading, text, ('Book a call-out', '/booking'), images=[photo], facts=A_PROBLEMS), kicker='Fix Right', factsLabel='What’s wrong?')


t.page('plumbing', 'Plumbing', [
    a_hero('Plumbing', 'Geysers, leaks, drains, taps and toilets — by registered plumbers.', plumber),
    priced(t, 'plumbing', 'prices', 'Plumbing prices', [('Call-out', 'First 30 minutes.', '', 450), ('Replace a geyser', '150 L, with certificate.', '', 6900, True),
                                                      ('Unblock a drain', 'Machine clearing.', '', 850, True), ('Fix a leaking tap', '', '', 550), ('Toilet repair', '', '', 650, True)]),
    image_text('geysers', 'Geysers, sorted the same day', 'We carry common geyser sizes, so a burst geyser is usually replaced the same day — with the certificate your insurer asks for, and photos for your claim.', geyser, side='right', button=('Book a geyser call-out', '/booking?service=Burst%20geyser')),
    image_text('leaks', 'Leaks found without breaking walls', 'Acoustic and thermal leak detection finds the leak first, so we open one tile, not the whole wall.', pipes, side='left'),
])

t.page('electrical', 'Electrical', [
    a_hero('Electrical', 'Faults, DB boards, plugs, lights and COCs — by licensed electricians.', worker),
    priced(t, 'electrical', 'prices', 'Electrical prices', [('Call-out', 'First 30 minutes.', '', 450), ('Electrical COC', 'Up to three bedrooms.', '', 1200, True),
                                                          ('New plug or light point', '', '', 650, True), ('DB board replacement', '', '', 4500, True), ('Fault finding', 'Per hour after the first 30 min.', '', 380)]),
    image_text('coc', 'COCs for selling your home', 'We inspect, fix what’s needed and issue the Certificate of Compliance — usually within two days, so your transfer isn’t held up.', drill, side='right', button=('Book a COC', '/booking?service=New%20point%20or%20COC')),
])

t.page('prices', 'Prices', [
    a_hero('Prices', 'Every call-out fee and common job price, upfront.', toolbox),
    priced(t, 'prices', 'all', 'All prices', [('Call-out', 'Includes 30 minutes.', '', 450), ('After-hours call-out', '', '', 750), ('Labour per extra hour', '', '', 380),
                                             ('Electrical COC', '', '', 1200, True), ('Geyser replacement', '', '', 6900, True), ('Blocked drain', '', '', 850, True),
                                             ('Leaking tap', '', '', 550), ('New plug point', '', '', 650, True)], note='All prices include VAT. Parts are quoted before we fit them.'),
    text('pay', 'Paying', 'Pay by card on site, EFT or a payment link on WhatsApp. Insurance jobs: we send the quote and photos straight to your insurer.'),
])

t.page('areas', 'Areas', [
    a_hero('Areas we cover', 'Pretoria East and surrounds — usually within the hour.', vest),
    where(t, 'areas', 'Where we work', 'Our vans are based in Garsfontein.', ['Garsfontein', 'Faerie Glen', 'Moreleta Park', 'Lynnwood', 'Menlo Park', 'Waterkloof', 'Silver Lakes', 'Mooikloof', 'Olympus', 'Woodhill'],
          note='Outside these areas? Ask — a travel fee may apply.'),
])

t.page('about', 'About', [
    a_hero('About Fix Right', 'A family business in Pretoria East since 2012.', senior),
    statement('story', 'Our story', 'We started with one bakkie and a promise to give the price before we pick up a tool. Twelve years later there are six vans, and the promise hasn’t changed.',
              signature='Johan & Thandi, owners'),
    sig(crew(t, 'about', 'The team', 'Qualified, vetted and in uniform.', [('Thandi', 'Plumber', 'PIRB registered.', 'plumber'), ('Sipho', 'Electrician', 'Wireman’s licence.', 'worker'),
                                                                           ('Lerato', 'Handywoman', 'Fixing and fitting.', 'hammer')]), layout='portraits', kicker='Team'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Prices, certificates, guarantees and tracking your job.', smile),
    faq('faq', 'Questions', [('Do you charge a call-out fee?', 'Yes — it includes the first 30 minutes on site.'), ('Will I get a quote first?', 'Always, in writing, before we start.'),
                             ('Can I track my job?', 'Yes — use your job number on our Track my job page.'), ('Do you do insurance work?', 'Yes, with quotes and photos for your insurer.'),
                             ('Do you work weekends?', 'Saturdays as normal; emergencies 24/7.'), ('How do I pay?', 'Card, EFT or a WhatsApp payment link.')]),
])

t.page('booking', 'Book', [
    quote('Book a call-out', 'Tell us what’s wrong — we confirm a time, usually within the hour.', A_PROBLEMS + ['Something else'],
          questions=[('Suburb', 'short', [], True), ('Street address', 'short', [], True), ('Is it an emergency?', 'yesno', [], False), ('Photo of the problem', 'file', [], False)],
          details='What’s happening?', submit='Book my call-out'),
    reach(t, 'booking', 'Rather call?', 'Emergencies: call or WhatsApp any time.', 'Garsfontein Road, Pretoria East', '012 000 0433', '077 000 0433', 'jobs@fixright.co.za'),
])
menu_items(t, [('Plumbing', 'plumbing'), ('Electrical', 'electrical'), ('Prices', 'prices'), ('Areas', 'areas'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Prices', 'prices'), ('Areas', 'areas'), ('Book', 'booking')])
t.footer_extra.append({'label': 'Track my job', 'type': 'link', 'href': '/track'})  # the Jobs module's page (Sprint 112)
t.write()


# ───────────────────────── B · Builder & renovations — Stone & Beam (Bold) ─────────────────────────
t = T('trades-home', 'trades-builder-renovations', 'Builder & renovations', 2,
      'A builder for renovations and extensions: the promise with the numbers beneath, recent projects and a before & after, '
      'a free-quote form in plain questions, how we work week by week, the guarantee and track my job.',
      '#1F2937', '#D97706', 'bold', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Renovations, kitchens and extensions in Durban — one team from plans to final clean, a fixed price and weekly photo updates.'
t.button = ('Get a free quote', '/quote')
t.sample('Stone & Beam', 'Durban')
t.footer_contact = dict(address='Umgeni Road, Durban', phone='031 000 0434', whatsapp='078 000 0434',
                        email='projects@stoneandbeam.co.za', hours='Mon–Fri 07:30–17:00\nSat site visits by appointment')
hero_b = t.img('hero', 'An open-plan kitchen with an island and pendant lights', 'A finished renovation (landscape)', 'open plan kitchen island renovation', 'home')
crew_b = t.img('crew', 'The crew on site', 'The crew (landscape)', 'construction crew site', 'users')
foreman = t.img('foreman', 'The site foreman on site', 'The foreman (portrait)', 'site foreman portrait', 'user')
tools_b = t.img('tools', 'A builder on the tools', 'On the tools (portrait)', 'builder tools site', 'hammer')
team_b = t.img('team', 'The team on site', 'The team (landscape)', 'construction team site', 'users')
bricks = t.img('bricks', 'Materials stacked on site', 'Materials (landscape)', 'bricks materials site', 'package')
kitchen = t.img('kitchen', 'A finished kitchen with timber cabinets', 'A kitchen (landscape)', 'finished kitchen timber', 'home')
kitchen2 = t.img('kitchen2', 'A kitchen renovation finished in white', 'A kitchen (landscape)', 'white kitchen renovation', 'home')
island = t.img('island', 'A kitchen with an island and stools', 'A kitchen island (landscape)', 'kitchen island stools', 'home')
hallway = t.img('hallway', 'A finished room with new floors', 'A finished room (portrait)', 'finished room new floors', 'home')
lounge = t.img('lounge', 'A bright lounge with big windows', 'A lounge refit (landscape)', 'bright lounge windows', 'sofa')
facade = t.img('facade', 'A house with a new stoep and painted facade', 'A facade (portrait)', 'house facade stoep', 'home')
gutted = t.img('gutted', 'A room stripped back with ladders, ready for work', 'Before (landscape)', 'room stripped renovation ladders', 'hammer')
dining = t.img('dining', 'An open dining room with timber floors', 'Dining (landscape)', 'dining room timber floors', 'home')
ceiling = t.img('ceiling', 'Plastering a new ceiling', 'Ceilings (portrait)', 'plastering ceiling', 'hammer')
plaster = t.img('plaster', 'Finishing a wall before paint', 'Plaster & paint (landscape)', 'plaster wall finishing', 'hammer')
planning = t.img('planning', 'Two builders checking the plans', 'Planning (landscape)', 'builders checking plans', 'clipboard')

t.page('home', 'Home', [
    sig(hero('ledger', 'Renovations finished on time and on budget.', 'One team from plans to final clean. A fixed price after a free site visit, weekly photo updates, and a 5-year workmanship guarantee.',
             ('Get a free quote', '/quote'), ('See our projects', '/projects'), images=[hero_b], facts=('Fixed price', 'Weekly photo updates', '5-year guarantee')),
        kicker='Renovations · Kitchens · Extensions — Durban'),
    sig(cards(t, 'home', 'projects', 'Recent projects', 'Homes we’ve transformed.', [
        ('Open-plan kitchen, Umhlanga', 'Walls out, island in — six weeks.', island, 280000, '/projects'),
        ('Kitchen & dining, Berea', 'New layout and timber floors — five weeks.', dining, 0, '/projects'),
        ('Lounge refit, Ballito', 'Bigger windows, new ceiling — three weeks.', lounge, 0, '/projects')]), layout='mosaic'),
    steps('how', 'No chasing. No surprises.', [('Week 0 — free site visit', 'We measure, listen and suggest options that fit your budget.'),
                                               ('Within 5 days — fixed quote', 'An itemised price and timeline that only changes if you change the plan.'),
                                               ('Build — weekly updates', 'Photos and next week’s plan on WhatsApp every Friday.'),
                                               ('Handover — final clean', 'A snag walk-through, a clean house and your guarantee.')]),
    sig(image_text('promise', 'A fixed price that stays fixed', 'Your quote lists every item, so you can see where the money goes. If something unexpected comes up behind a wall, we show you photos and a price before we do anything — and nothing changes without your yes.', planning, side='left', button=('How we work', '/how-we-work')),
        layout='overlap', kicker='Our promise', image2=plaster['src'], image2Alt=plaster['alt']),
    sig(features('trust', 'Why homeowners choose us', [
        ('shield', 'NHBRC registered', 'For new builds and extensions.'), ('award', '5-year guarantee', 'On our workmanship, in writing.'),
        ('camera', 'Weekly photos', 'See progress without visiting.'), ('calendar', 'A real timeline', 'Week by week, from day one.'),
        ('users', 'Our own team', 'No strangers on your site.'), ('home', 'Clean every day', 'Dust sheets, tidy site, final clean.')]), layout='numbered', kicker='Trust'),
    track(foreman, 'Building with us?'),
    before_after('Before & after', 'Slide to see the difference — your own before and after photos go here.'),  # 134a: slider for the owner's own photos
    sig(said(t, 'home', 'Homeowners say', [
        ('Finished a week early and exactly on the quote. The Friday photos meant we never had to chase.', 'Priya & Dev', 'Umhlanga · Kitchen', 5),
        ('They found rot behind the wall, showed us photos and a price, and waited for our yes. Honest people.', 'Mark T.', 'Berea · Bathroom', 5),
        ('The extension looks like it was always there.', 'Zanele N.', 'Westville · Extension', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Is the site visit really free?', 'Yes — and there’s no obligation.'), ('Do you handle plans and approvals?', 'Yes, with our architect, for extensions.'),
                                 ('How do payments work?', 'A deposit, then stage payments as work is signed off.')]),
        layout='split', kicker='Good to know', intro='Site visits, plans and payments.', linkLabel='All questions', linkHref='/faqs'),
    closing('quote', 'Free quote', 'Tell us about your project.', 'A free site visit and a fixed quote within five days.', kitchen, 'Get a free quote', '/quote', ('See our projects', '/projects')),
], seo_title='Renovations, kitchens and extensions in Durban — Stone & Beam', seo_description='One team from plans to final clean. A fixed price after a free site visit, weekly photo updates and a 5-year guarantee.')


def b_hero(heading, text, photo, button=('Get a free quote', '/quote')):
    return sig(hero('ledger', heading, text, button, images=[photo], facts=('Fixed price', 'Weekly photo updates', '5-year guarantee')), kicker='Stone & Beam')


t.page('projects', 'Projects', [
    b_hero('Projects', 'Kitchens, bathrooms, extensions and whole homes.', island),
    sig(gallery('kitchens', 'Kitchens', [hero_b, kitchen, kitchen2, island, dining, hallway]), layout='editorial', kicker='Kitchens'),
    sig(gallery('homes', 'Rooms & extensions', [lounge, facade, hallway, ceiling, plaster, gutted]), layout='editorial', kicker='Homes'),
])

t.page('kitchens', 'Kitchens', [
    b_hero('Kitchens', 'New layouts, islands, cabinets and tiling — in four to six weeks.', kitchen2),
    image_text('layout', 'A layout that works', 'We start with how you cook and live — then move walls, plumbing and lights to suit, not the other way round.', kitchen, side='right'),
    features('include', 'Every kitchen includes', [('home', 'Design', '3D drawings before we start.'), ('droplets', 'Plumbing & electrics', 'Moved and certified.'),
                                                   ('sparkles', 'Finishes', 'Tiles, tops and paint.'), ('check', 'Final clean', 'Ready to cook in.')]),
])

t.page('extensions', 'Extensions', [
    b_hero('Extensions', 'More room without moving — plans, approvals and the build.', facade),
    steps('steps', 'From idea to keys', [('Site visit', 'Free.'), ('Plans', 'Drawn by our architect.'), ('Approval', 'We submit to the council.'), ('Build', 'With weekly photos.'), ('Handover', 'With your guarantee.')]),
    image_text('team', 'Our own team, start to finish', 'Foundations, brickwork, roofing and finishes by the same crew — no handovers between strangers.', team_b, side='left'),
])

t.page('how-we-work', 'How we work', [
    b_hero('How we work', 'Week by week, with no surprises.', planning),
    steps('weeks', 'Your project, step by step', [('Free site visit', 'We measure and listen.'), ('Fixed quote', 'Itemised, within five days.'), ('Plan', 'A start date and a weekly timeline.'),
                                                  ('Build', 'Photos every Friday on WhatsApp.'), ('Handover', 'Snag list, final clean, guarantee.')]),
    text('pay', 'Payments', 'A 20% deposit books your start date. The rest is paid in stages as each part of the work is signed off by you — never upfront for work not yet done.'),
])

t.page('about', 'About', [
    b_hero('About Stone & Beam', 'A Durban building company since 2009.', crew_b),
    statement('story', 'Our story', 'We started as two brothers with a bakkie and a cement mixer. Today we run three crews — and still visit every site ourselves.',
              signature='Sibusiso & Themba Ndlovu, founders'),
    sig(gallery('team', 'On site', [crew_b, team_b, foreman, tools_b, bricks, ceiling]), layout='strip', kicker='Team', linkLabel='', linkHref=''),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Site visits, quotes, payments and timelines.', gutted),
    faq('faq', 'Questions', [('Is the site visit free?', 'Yes, with no obligation.'), ('Will the price change?', 'Only if you change the plan.'),
                             ('How long does a kitchen take?', 'Usually four to six weeks.'), ('Do you need plans?', 'For extensions, yes — we arrange them.'),
                             ('Can I track progress?', 'Weekly photos on WhatsApp, and your job page online.'), ('What’s the guarantee?', 'Five years on workmanship, in writing.')]),
])

t.page('quote', 'Free quote', [
    quote('Tell us about your project', 'Answer a few quick questions — we call within one working day to book a free site visit.',
          ['Kitchen', 'Bathroom', 'Extension', 'Whole home', 'Roof & waterproofing', 'Something else'],
          questions=[('Suburb', 'short', [], True), ('Street address', 'short', [], True), ('Budget', 'choice', ['Under R100 000', 'R100 000–R300 000', 'R300 000–R700 000', 'Over R700 000'], False),
                     ('When would you like to start?', 'choice', ['As soon as possible', 'In 1–3 months', 'Later this year'], False), ('Photos or plans', 'file', [], False)],
          details='What are you planning?', submit='Get my free quote'),
    reach(t, 'quote', 'Rather talk?', 'Call or WhatsApp — we answer during office hours.', 'Umgeni Road, Durban', '031 000 0434', '078 000 0434', 'projects@stoneandbeam.co.za'),
])
menu_items(t, [('Projects', 'projects'), ('Kitchens', 'kitchens'), ('Extensions', 'extensions'), ('How we work', 'how-we-work'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Projects', 'projects'), ('How we work', 'how-we-work'), ('Free quote', 'quote')])
t.footer_extra.append({'label': 'Track my job', 'type': 'link', 'href': '/track'})  # the Jobs module's page (Sprint 112)
t.write()


# ───────────────────────── C · Solar & backup power — SunSure Solar (Luxury) ─────────────────────────
t = T('trades-home', 'trades-solar-electrical', 'Solar & backup power', 3,
      'Solar and backup power: the promise beside an install with reassurance cards, packages with installed prices and '
      'monthly finance, how it works, what’s in every install, track my job and a free site assessment.',
      '#14532D', '#EAB308', 'clean', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Solar and battery backup for homes and small businesses in Gauteng — accredited installers, tier-1 panels and finance available.'
t.button = ('Get my quote', '/assessment')
t.sample('SunSure Solar', 'Gauteng')
t.footer_contact = dict(address='Midrand, Gauteng', phone='011 000 0435', whatsapp='079 000 0435',
                        email='hello@sunsure.co.za', hours='Mon–Fri 08:00–17:00\nSat 08:00–12:00')
hero_c = t.img('hero', 'Installers fitting solar panels on a roof', 'Installing panels (landscape)', 'installing solar panels roof', 'sun')
mount = t.img('mount', 'Mounting panels on the rails', 'Mounting (portrait)', 'mounting solar panels', 'sun')
array = t.img('array', 'A rooftop solar array in the sun', 'An array (landscape)', 'rooftop solar array', 'sun')
check = t.img('check', 'Checking the wiring on a panel', 'Wiring check (portrait)', 'solar wiring check', 'zap')
rooftop = t.img('rooftop', 'A home with solar panels on the roof', 'A home install (landscape)', 'house solar roof', 'home')
carry = t.img('carry', 'Carrying a panel across the roof', 'On the roof (portrait)', 'carrying solar panel roof', 'sun')
tighten = t.img('tighten', 'Clamping a panel in place', 'Clamping (portrait)', 'clamping solar panel', 'wrench')
ppe = t.img('ppe', 'An installer in safety gear on the roof', 'Safety (portrait)', 'solar installer safety harness', 'shield')
service = t.img('service', 'A technician servicing an installation', 'Maintenance (landscape)', 'solar maintenance technician', 'wrench')
team_c = t.img('team', 'Installers on a business roof', 'A business install (landscape)', 'solar business install team', 'users')
red = t.img('red', 'Panels on a red tiled roof', 'A tiled roof (landscape)', 'solar panels tiled roof', 'home')
engineers = t.img('engineers', 'Engineers testing the system', 'Testing (landscape)', 'engineers testing solar', 'zap')
board = t.img('board', 'A neat new DB board', 'The DB board (landscape)', 'electrical db board', 'zap')
cables = t.img('cables', 'Cables neatly run along a wall', 'Cabling (portrait)', 'neat electrical cables', 'zap')
panel = t.img('panel', 'An installer lifting a panel into place', 'A panel going on (portrait)', 'installer lifting solar panel', 'sun')
survey = t.img('survey', 'Two engineers checking a site', 'A site assessment (portrait)', 'engineers site assessment hard hat', 'clipboard')

t.page('home', 'Home', [
    promo('promo', 'Free site assessment this month — we check your roof, DB board and bills.', 'Book yours', '/assessment'),
    sig(hero('care', 'Keep the lights on and cut your bill.', 'Solar and battery backup for homes and small businesses in Gauteng. Accredited installers, tier-1 panels, and finance available.',
             ('Get my quote', '/assessment'), ('See packages', '/packages'), [hero_c], facts=('Accredited installers, COC included', 'Battery warranty in writing', 'Most homes installed in a day')),
        kicker='Solar · Batteries · Backup — Gauteng'),
    sig(offers(t, 'home', 'packages', 'Pick a package, or let us size it for you.', [
        ('Backup Lite', ['Lights, Wi-Fi, TV and laptops', '3 kW inverter', '5 kWh lithium battery', 'Panel-ready for later'], 38900, False, 'Choose Backup Lite', '/assessment'),
        ('Home Solar', ['Most family homes', '5 kW inverter', '10 kWh lithium battery', '8 × 550 W panels', 'App to track savings'], 89500, True, 'Choose Home Solar', '/assessment'),
        ('Business Pro', ['Shops, salons and offices', '8 kW inverter', '15 kWh lithium battery', '14 × 550 W panels'], 165000, False, 'Choose Business Pro', '/assessment')],
        intro='Installed prices including VAT, COC and a free follow-up check after three months. Final price after a free site assessment.')),
    blk('savings', 'Savings', heading='How much could solar save you?', intro='Slide to your monthly electricity bill — see the system you’d need and what you could save.',
        rate='3.40', sunHours='5', costPerKw='', note='An estimate only, based on Gauteng sun and today’s tariffs. We confirm the size and price at your free site assessment.',
        ctaLabel='Get my exact quote', ctaHref='/assessment'),  # 134a: the savings calculator
    steps('how', 'From quote to power in a week', [('Free site assessment', 'We check your roof, DB board and bills.'), ('Your design', 'A system sized to what must keep running.'),
                                                   ('Installed in a day', 'Most homes, with a COC.'), ('Track your savings', 'On the app, from day one.')]),
    sig(image_text('install', 'Installed properly, by our own team', 'Accredited electricians, neat cabling, a new DB board where it’s needed and a COC on handover. We never subcontract — the team that quotes is the team that installs.', engineers, side='left', button=('How it works', '/how-it-works')),
        layout='overlap', kicker='Installation', image2=board['src'], image2Alt=board['alt']),
    sig(features('every', 'In every install', [
        ('shield', 'COC included', 'Signed off by an accredited electrician.'), ('award', 'Tier-1 panels', 'From manufacturers with a track record.'),
        ('clock', 'Follow-up check', 'Free, three months after install.'), ('phone', 'App monitoring', 'See what you generate and save.'),
        ('wallet', 'Finance available', 'Monthly options through our partners.'), ('check', 'Insurance letter', 'For your insurer, on handover.')]), layout='numbered', kicker='Included'),
    track(service, 'Install booked?'),
    sig(said(t, 'home', 'Customers say', [
        ('Installed in a day, and we haven’t noticed load-shedding since.', 'Neo M.', 'Midrand · Home Solar', 5),
        ('They sized it honestly — we didn’t need the biggest system and they said so.', 'Riaan V.', 'Centurion · Backup Lite', 5),
        ('Our salon stays open through every outage now.', 'Ayanda K.', 'Sandton · Business Pro', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Do I need panels, or just a battery?', 'A battery alone keeps you running; panels cut your bill too. We’ll show you both.'),
                                    ('Is finance available?', 'Yes, through our partners, with monthly options.'),
                                    ('Do you register the system?', 'Yes, with your municipality where required.')]),
        layout='split', kicker='Questions', intro='Batteries, panels, finance and registration.', linkLabel='All questions', linkHref='/faqs'),
    closing('quote', 'Free assessment', 'Find out what you could save.', 'Book a free site assessment — we’ll design a system for what must keep running.', rooftop, 'Get my quote', '/assessment', ('See packages', '/packages')),
], seo_title='Solar and battery backup installers in Gauteng — SunSure Solar', seo_description='Solar panels and battery backup for homes and businesses. Accredited installers, COC included, finance available.')


def c_hero(heading, text, photo, button=('Get my quote', '/assessment')):
    return sig(hero('care', heading, text, button, images=[photo], facts=('Accredited installers', 'COC included', 'Finance available')), kicker='SunSure Solar')


t.page('packages', 'Packages', [
    c_hero('Packages', 'Three starting points — sized for you after a free assessment.', array),
    offers(t, 'packages', 'packages', 'Packages', [
        ('Backup Lite', ['Lights, Wi-Fi, TV and laptops', '3 kW inverter', '5 kWh lithium battery'], 38900, False, 'Choose Backup Lite', '/assessment'),
        ('Home Solar', ['Most family homes', '5 kW inverter', '10 kWh battery', '8 × 550 W panels'], 89500, True, 'Choose Home Solar', '/assessment'),
        ('Business Pro', ['Shops and offices', '8 kW inverter', '15 kWh battery', '14 × 550 W panels'], 165000, False, 'Choose Business Pro', '/assessment')],
           intro='Installed prices including VAT and COC.'),
    blk('size', 'Savings', heading='Not sure which?', intro='Slide to your monthly bill for a first idea — we confirm it at your free site assessment.',
        rate='3.40', sunHours='5', costPerKw='', note='An estimate only. Batteries are sized to what must keep running in an outage.', ctaLabel='Book my free assessment', ctaHref='/assessment'),
])

t.page('how-it-works', 'How it works', [
    c_hero('How it works', 'From a free assessment to power in about a week.', survey),
    steps('steps', 'Step by step', [('Assessment', 'Roof, DB board and bills — free.'), ('Design & quote', 'Within three working days.'), ('Install', 'Usually one day.'),
                                    ('Handover', 'COC, app set-up and insurance letter.'), ('Follow-up', 'A free check after three months.')]),
    image_text('safety', 'Safety first', 'Harnesses on every roof, isolators fitted, and every connection tested before we switch on.', ppe, side='right'),
])

t.page('business', 'Business', [
    c_hero('Solar for business', 'Stay open through outages, and cut your daytime bill.', team_c),
    image_text('why', 'Built for daytime use', 'Shops, salons and offices use most power when the sun is up — the best fit for solar. We size it to your trading hours.', team_c, side='right'),
    features('biz', 'For businesses', [('clock', 'No lost trading', 'Tills, Wi-Fi and lights stay on.'), ('wallet', 'Tax benefits', 'Ask your accountant about allowances.'),
                                       ('phone', 'Monitoring', 'See usage by the hour.'), ('calendar', 'Service plans', 'Annual checks and cleaning.')]),
])

t.page('service', 'Service', [
    c_hero('Service & repairs', 'Checks, cleaning and repairs — for our installs and others.', service),
    offers(t, 'service', 'plans', 'Service plans', [('Once-off check', ['Inspection and report', 'Panel clean', 'Firmware update'], 1450, False, 'Book a check', '/assessment'),
                                                    ('Annual plan', ['Two visits a year', 'Panel cleaning', 'Priority call-outs'], 2400, True, 'Choose annual', '/assessment')]),
    text('others', 'Installed by someone else?', 'We service most inverter and battery brands. We’ll tell you honestly what’s working and what isn’t.'),
])

t.page('about', 'About', [
    c_hero('About SunSure', 'Accredited installers in Gauteng since 2015.', engineers),
    statement('story', 'Our story', 'We started installing geysers and DB boards, and moved to solar when our own customers asked for it. Today our own teams install every system — we never subcontract — and we come back after three months to check it.',
              signature='Kabelo Mokoena, founder'),
    sig(gallery('installs', 'Recent installs', [rooftop, red, array, mount, carry, cables]), layout='editorial', kicker='Installs'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Batteries, panels, finance and warranties.', panel),
    faq('faq', 'Questions', [('How long does installation take?', 'Most homes in one day.'), ('Do you include a COC?', 'Always.'),
                             ('Can I add panels later?', 'Yes — Backup Lite is panel-ready.'), ('What warranties do I get?', 'Manufacturer warranties on equipment, plus our workmanship guarantee.'),
                             ('Is finance available?', 'Yes, through our partners.'), ('Can I track my install?', 'Yes — on our Track my job page with your job number.')]),
])

t.page('assessment', 'Free assessment', [
    quote('Book a free site assessment', 'We check your roof, DB board and bills — and send a design within three working days.', ['Backup only', 'Solar & backup', 'Business', 'Service or repair'],
          questions=[('Suburb', 'short', [], True), ('Street address', 'short', [], True), ('Monthly electricity bill', 'choice', ['Under R1 000', 'R1 000–R2 500', 'R2 500–R5 000', 'Over R5 000'], False),
                     ('What must keep running?', 'choice', ['Lights & Wi-Fi', 'Plus fridge & TV', 'The whole home'], False), ('Photo of your DB board', 'file', [], False)],
          details='Anything we should know?', submit='Book my assessment'),
    reach(t, 'assessment', 'Rather talk?', 'Call or WhatsApp during office hours.', 'Midrand, Gauteng', '011 000 0435', '079 000 0435', 'hello@sunsure.co.za'),
])
menu_items(t, [('Packages', 'packages'), ('How it works', 'how-it-works'), ('Business', 'business'), ('Service', 'service'), ('About', 'about'), ('Free assessment', 'assessment')])
footer_links(t, [('Packages', 'packages'), ('FAQs', 'faqs'), ('Free assessment', 'assessment')])
t.footer_extra.append({'label': 'Track my job', 'type': 'link', 'href': '/track'})  # the Jobs module's page (Sprint 112)
t.write()

if __name__ == '__main__':
    write_slots()
