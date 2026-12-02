"""Trades & home — Signature (Sprint 51): builder & renovations, home services, solar & electrical.

Judged against the ThemeForest construction and home-service leaders (BuildPress, Constructo, Fixyman, Solaz): a slider,
an emergency phone bar, service tiles, a projects grid and counting statistics. Three looks, each its own: a builder in
charcoal and safety yellow opening like a site poster, words above a wide photo (Technical type, the Bold ground); a
plumbing-and-electrical call-out team in sky blue and orange with reassurance cards on the photo — rating, arrival time,
certificates (Bold type, round corners); and a solar installer in deep green and sun gold opening on a drafting grid with a
spec sheet (Office type, the Luxury ground).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Builder & renovations — Signature poster ─────────────────────────
t = T('trades-home', 'trades-builder-renovations', 'Builder & renovations', 3,
      'Signature poster: a builder — the promise above a wide photo of the site, extensions, renovations and new homes, '
      'kitchens and bathrooms, the process, guarantees and a site visit to book.',
      '#27272A', '#FACC15', 'technical', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Extensions, renovations and new homes across Centurion and Midrand — NHBRC registered, fixed-price quotes and a site that’s clean every Friday.'
t.button = ('Book a site visit', '/quote')
t.sample('Khanyisa Builders', 'Centurion')
t.footer_contact = dict(address='Unit 9, 14 Lenchen Avenue North, Centurion', phone='012 000 0034', whatsapp='071 000 0034',
                        email='projects@khanyisabuilders.co.za', hours='Mon–Fri 07:00–17:00\nSite visits Sat 08:00–12:00')
hero_img = t.img('hero', 'Our builders on the scaffolding against a blue sky', 'The team on site (landscape)', 'construction workers scaffolding', 'hard-hat')
foundation = t.img('foundation', 'Laying the first courses of brick on a foundation', 'Foundations (portrait)', 'workers laying foundation bricks', 'hard-hat')
scaffold = t.img('scaffold', 'Digging the foundation trench for an extension', 'Groundworks (portrait)', 'workers foundation trench', 'hard-hat')
hammer = t.img('hammer', 'A carpenter fixing roof timbers', 'Roof timbers (portrait)', 'black man helmet hammer building house', 'hammer')
siteteam = t.img('crew', 'The site crew in high spirits at the end of the day', 'The crew (landscape)', 'construction workers group site', 'users')
foreman = t.img('foreman', 'Our foreman on site in his helmet', 'The site foreman (portrait)', 'smiling construction worker helmet', 'user')
ramp = t.img('ramp', 'Carrying materials up the ramp', 'Materials going up (portrait)', 'workers carrying materials ramp', 'truck')
tools = t.img('tools', 'A builder holding his tools', 'On the tools (portrait)', 'african man safety helmet tools', 'hammer')
team = t.img('team', 'The team smiling in hard hats and vests', 'The team (landscape)', 'smiling construction workers vests helmets', 'users')
bricks = t.img('bricks', 'Bricks and materials ready on site', 'Materials on site (landscape)', 'construction site bricks materials', 'hard-hat')
kitchen = t.img('kitchen', 'A finished kitchen with wooden floors and white cabinets', 'A finished kitchen (landscape)', 'renovated kitchen interior', 'home')
kitchen2 = t.img('kitchen2', 'A bright new kitchen in grey and white', 'A kitchen renovation (landscape)', 'modern kitchen interior', 'home')
island = t.img('island', 'A kitchen with an island and steel appliances', 'A kitchen with an island (landscape)', 'modern kitchen island', 'home')
hallway = t.img('hallway', 'A renovated room with new flooring', 'A finished room (portrait)', 'modern kitchen hallway interior', 'home')

t.page('home', 'Home', [
    sig(hero('poster', 'Built properly. Finished on time.', 'Extensions, renovations and new homes in Centurion and Midrand — with a fixed-price quote, a site manager who answers the phone and a site that’s swept every Friday.',
             ('Book a site visit', '/quote'), ('See our projects', '/projects'), [hero_img], facts=('NHBRC registered', 'Fixed-price quotes', '5-year workmanship guarantee')),
        kicker='Builders · Centurion'),
    marquee('trades', ['Extensions', 'Second storeys', 'Kitchens', 'Bathrooms', 'Paving', 'Roofing', 'New homes']),
    cards(t, 'home', 'services', 'What we build', 'From one room to a whole house', [
        ('Extensions & second storeys', 'More room without moving house.', scaffold, 4800, '/extensions'),
        ('Kitchens & bathrooms', 'Gutted, rebuilt and tiled in four weeks.', kitchen, 85000, '/renovations'),
        ('New homes', 'From plans to keys, NHBRC enrolled.', foundation, 7200, '/new-homes'),
    ], intro='Extension and new-home prices are per square metre, a guide before your site visit.'),
    sig(features('promise', 'Our promise', [('wallet', 'Fixed price', 'Agreed in writing before we start.'), ('calendar', 'A real programme', 'Week by week, shared with you.'),
                                            ('shield', 'Guaranteed', '5 years on workmanship.')]), layout='numbered', kicker='Why us'),
    sig(image_text('process', 'You’ll always know what’s happening', 'Every client gets a site manager, a week-by-week programme and a Friday WhatsApp with photos and the next week’s plan. Payments follow milestones — never ahead of the work.', foreman, side='left',
                   button=('How we work', '/process')),
        layout='overlap', kicker='The process', image2=ramp['src'], image2Alt=ramp['alt']),
    stats('numbers', 'Since 2008', [('300+', 'homes built or extended'), ('15', 'full-time builders'), ('5 yrs', 'workmanship guarantee'), ('4.8', 'average Google rating')]),
    sig(gallery('projects', 'Recent projects', [kitchen2, island, hallway, scaffold, siteteam, bricks]), layout='editorial', kicker='Projects', linkLabel='All projects', linkHref='/projects'),
    sig(said(t, 'home', 'Clients say', [('A double-storey extension in 14 weeks, on budget, and they swept the site every Friday.', 'The Mokoenas', 'Extension, Eldoraigne', 5),
                                        ('Our kitchen was gutted on Monday and cooked in four weeks later.', 'Priya S.', 'Kitchen, Midstream', 5),
                                        ('Honest about what we didn’t need. That’s rare.', 'Jacques B.', 'New home, Irene', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Are you NHBRC registered?', 'Yes — and new homes are enrolled before we start.'),
                                 ('Do you draw plans?', 'Our architect draws plans and submits them to council.'),
                                 ('How do payments work?', 'A deposit, then payments at agreed milestones.')]),
        layout='split', kicker='Good to know', intro='Registration, plans and payments.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('visit', 'Let’s walk your site.', 'A free site visit and a written, fixed-price quote within a week.', 'Book a site visit', '/quote'),
        layout='photo', kicker='Quote', image=team['src'], imageAlt=team['alt']),
], seo_title='Builder in Centurion — extensions, renovations and new homes', seo_description='NHBRC-registered builder for extensions, kitchens, bathrooms and new homes in Centurion and Midrand. Fixed-price quotes and a 5-year guarantee.')


def bd_hero(heading, text, photo, button=('Book a site visit', '/quote')):
    return sig(hero('poster', heading, text, button, images=[photo], facts=('NHBRC registered', 'Fixed-price quotes', '5-year workmanship guarantee')), kicker='Khanyisa Builders')


t.page('extensions', 'Extensions', [
    bd_hero('Extensions & second storeys', 'More room without moving — designed, approved and built.', scaffold),
    steps('ext', 'An extension, step by step', [('Site visit', 'We measure and listen.'), ('Plans & council', 'Drawn and submitted for you.'),
                                                ('Build', 'Usually 10–16 weeks.'), ('Handover', 'Snag list, certificates and a clean site.')]),
    priced(t, 'extensions', 'prices', 'Guide prices', [('Ground-floor extension', 'Per m², finished.', '', 9800, True), ('Second storey', 'Per m², finished.', '', 12500, True),
                                                      ('Garage conversion', 'Into a room, from.', '', 85000, True), ('Covered patio', 'Per m², from.', '', 4800, True)]),
])

t.page('renovations', 'Kitchens & bathrooms', [
    bd_hero('Kitchens & bathrooms', 'Gutted, rebuilt and tiled — in four weeks for most kitchens.', kitchen),
    gallery('rooms', 'Finished rooms', [kitchen, kitchen2, island, hallway]),
    text('trades', 'One team, every trade', 'Our own builders, plumbers, electricians and tilers do the work, so nobody waits for anyone else. Electrical work comes with a certificate of compliance.'),
])

t.page('new-homes', 'New homes', [
    bd_hero('New homes', 'From plans to keys — NHBRC enrolled and built to last.', foundation),
    steps('home', 'Building your home', [('Plans', 'Our architect, your brief.'), ('Approval & enrolment', 'Council and NHBRC.'),
                                         ('Build', 'Eight to ten months for most homes.'), ('Keys', 'Occupation certificate and a guarantee.')]),
    text('price', 'What a new home costs', 'Most homes we build cost R7,200 to R9,500 per square metre, depending on finishes. You’ll get a fixed price before we start, with allowances for the choices you haven’t made yet.'),
])

t.page('projects', 'Projects', [
    bd_hero('Our projects', 'Extensions, kitchens and new homes from the last two years.', siteteam),
    gallery('projects', 'Projects', [kitchen2, island, hallway, kitchen, scaffold, foundation, bricks, siteteam]),
])

t.page('process', 'How we work', [
    bd_hero('How we work', 'A site manager, a programme and a Friday update — every job.', foreman),
    steps('steps', 'Step by step', [('Site visit', 'Free, within a week.'), ('Fixed-price quote', 'Itemised, in writing.'),
                                    ('Programme', 'Week by week, shared with you.'), ('Friday updates', 'Photos and next week’s plan.')]),
    text('pay', 'Payments', 'A 10% deposit secures your start date. After that you pay at agreed milestones — foundations, wall plate, roof, finishes — and never ahead of the work.'),
])

t.page('about', 'About', [
    bd_hero('About us', 'A family building firm in Centurion since 2008.', tools),
    statement('story', 'Our story', 'I started as a bricklayer on my uncle’s sites. Now I run fifteen builders who have worked together for years — and I still visit every site every week.',
              signature='Sipho Khanyile, founder'),
    accreditations('Registered', [('NHBRC', 'Registered home builder'), ('CIDB', 'Grade 4 GB'), ('Master Builders', 'Member, North')]),
])

t.page('faqs', 'FAQs', [
    bd_hero('FAQs', 'Plans, council, payments and guarantees.', bricks),
    faq('faq', 'Questions', [('Are you NHBRC registered?', 'Yes.'), ('Do you draw plans?', 'Yes, with council submission.'), ('How long does an extension take?', '10 to 16 weeks.'),
                             ('Do I need to move out?', 'Not usually, except for kitchens.'), ('What guarantee do you give?', '5 years on workmanship.'), ('Do you work outside Centurion?', 'Pretoria and Midrand.')]),
])

t.page('quote', 'Site visit', [
    quote('Book a site visit', 'Tell us about the project — we’ll visit within a week.', ['Extension', 'Second storey', 'Kitchen or bathroom', 'New home', 'Other'],
          questions=[('Suburb', 'short', [], True), ('Do you have plans?', 'yesno', [], False), ('Rough budget', 'short', [], False)], submit='Book my visit'),
    reach(t, 'quote', 'Talk to us', 'WhatsApp for quick questions.', 'Unit 9, 14 Lenchen Avenue North, Centurion', '071 000 0034'),
], menu=False)
menu_items(t, [('Extensions', 'extensions'), ('Kitchens & bathrooms', 'renovations'), ('New homes', 'new-homes'), ('Projects', 'projects'), ('How we work', 'process'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Site visit', 'quote')])
t.write()

# ───────────────────────── Home services — Signature care ─────────────────────────
t = T('trades-home', 'trades-home-services', 'Home services', 2,
      'Signature care: a call-out team — the rating, arrival time and certificates resting on the opening photo, '
      'plumbing, electrical and handyman services with call-out fees, emergencies 24/7 and a booking form.',
      '#0369A1', '#F97316', 'bold', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Plumbers, electricians and handymen across Johannesburg North — on time, upfront prices, and emergencies 24/7.'
t.button = ('Book a call-out', '/booking')
t.sample('FixRight Home Services', 'Randburg')
t.footer_contact = dict(address='5 Bram Fischer Drive, Randburg', phone='011 000 0035', whatsapp='071 000 0035',
                        email='jobs@fixright.co.za', hours='Mon–Sat 07:00–18:00\nEmergencies 24/7')
hero_img = t.img('hero', 'Our technician smiling in her hard hat and vest', 'A friendly technician (portrait)', 'black woman technician helmet vest smiling', 'wrench')
plumber = t.img('plumber', 'A plumber holding her wrench, ready for work', 'A plumber (portrait)', 'female plumber wrench safety gear', 'wrench')
drill = t.img('drill', 'Fitting a socket with a cordless drill', 'Electrical work (portrait)', 'construction worker drill wall', 'zap')
smile = t.img('smile', 'A technician with a drill, smiling', 'A happy technician (portrait)', 'smiling woman safety gear drill', 'smile')
tools = t.img('tools', 'A technician holding a drill and hammer', 'Handyman jobs (portrait)', 'female engineer drill hammer', 'hammer')
senior = t.img('senior', 'Our senior technician with his tools', 'An experienced technician (portrait)', 'construction worker drill safety gear', 'user')
worker = t.img('worker', 'Our electrician in his hard hat', 'An electrician (portrait)', 'african american worker hard hat portrait', 'zap')
seated = t.img('seated', 'A technician in a hard hat between jobs', 'Between jobs (portrait)', 'construction worker hardhat seated', 'user')
hammer = t.img('hammer', 'A handywoman with a hammer, smiling', 'Handyman (portrait)', 'woman construction worker hammer smiling', 'hammer')
floor = t.img('floor', 'Drilling a wooden floor panel', 'Carpentry (landscape)', 'handyman drilling wood floor', 'hammer')
wrench = t.img('wrench', 'An adjustable wrench in a gloved hand', 'Plumbing tools (landscape)', 'gloved hand adjustable wrench', 'wrench')
toolbox = t.img('toolbox', 'An open toolbox with a spare light bulb', 'The toolbox (landscape)', 'open toolbox tools light bulb', 'wrench')
vest = t.img('vest', 'A technician in a reflective vest, ready to go', 'Ready to go (portrait)', 'smiling construction worker reflective vest', 'user')

t.page('home', 'Home', [
    promo('promo', 'Geyser burst? We’re on the road 24/7 — call-out from R450 after hours.', 'Call now', '/emergency'),
    sig(hero('care', 'Fixed today. Done properly.', 'Plumbers, electricians and handymen across Johannesburg North — with the price before we start and a 90-day guarantee on every job.',
             ('Book a call-out', '/booking'), ('Our prices', '/prices'), [hero_img], facts=('4.9 from 1,200 Google reviews', 'Most call-outs within 2 hours', 'COCs and plumbing certificates issued')),
        kicker='Home services · Randburg'),
    cards(t, 'home', 'services', 'Services', 'One call for the whole house', [
        ('Plumbing', 'Geysers, leaks, blocked drains and taps.', plumber, 450, '/plumbing'),
        ('Electrical', 'Faults, plugs, lights and compliance certificates.', worker, 450, '/electrical'),
        ('Handyman', 'Doors, shelves, curtains, small repairs.', tools, 380, '/handyman'),
    ], intro='Call-out fees include the first 30 minutes on site.'),
    sig(priced(t, 'home', 'prices', 'Upfront prices', [
        ('Call-out, weekdays', 'Includes the first 30 minutes.', '', 450), ('Burst geyser, replace', '150 L, with COC, from.', '', 9800, True),
        ('Blocked drain', 'Machine clearing, from.', '', 850, True), ('Electrical COC', 'Up to 3 bedrooms.', '', 1950),
        ('Plug or light point', 'New, from.', '', 650, True), ('After-hours call-out', 'Nights, weekends, holidays.', '', 750)],
        intro='Prices include VAT. You approve the price before we start.'), layout='columns', kicker='Prices'),
    steps('how', 'How it works', [('Book', 'Online, WhatsApp or phone.'), ('Live tracking', 'A WhatsApp when we’re on the way.'),
                                  ('Price first', 'You approve before we start.'), ('Guaranteed', '90 days on every job.')]),
    sig(image_text('emergency', 'Emergencies, day or night', 'Burst pipes, no power, a flooded geyser cupboard — our standby team is on the road around the clock. Turn off the water at the main and call us; we’ll talk you through what to do while we drive.', smile, side='left',
                   button=('Emergency help', '/emergency')),
        layout='overlap', kicker='24/7', image2=toolbox['src'], image2Alt=toolbox['alt']),
    sig(said(t, 'home', 'Customers say', [('Geyser burst at 23:00 — they were here by midnight and it was fixed by 2.', 'Thabo M.', 'Emergency, Ferndale', 5),
                                          ('The price they quoted was the price I paid. Refreshing.', 'Annelie K.', 'Blocked drain', 5),
                                          ('Nomsa sorted our whole snag list in one visit.', 'Kagiso P.', 'Handyman', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'Your technicians', 'Qualified, vetted and in uniform.', [('Nomsa Dlamini', 'Plumber', 'PIRB registered, geysers and leaks.', 'plumber'),
                                                                                 ('Bongani Zwane', 'Electrician', 'Wireman’s licence, COCs and faults.', 'worker'),
                                                                                 ('Lerato Mokoena', 'Handywoman', 'Carpentry, fixing and fitting.', 'hammer')]),
        layout='portraits', kicker='Team'),
    sig(faq('faq', 'Questions', [('Do you give a price before you start?', 'Always — you approve it on WhatsApp first.'),
                                 ('Are you registered?', 'Our plumbers are PIRB registered; our electricians hold wireman’s licences.'),
                                 ('Do you guarantee the work?', '90 days on labour; parts carry the maker’s warranty.')]),
        layout='split', kicker='Good to know', intro='Prices, registration and guarantees.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Book a technician today.', 'Most call-outs within two hours.', 'Book a call-out', '/booking'),
        layout='photo', kicker='Book', image=vest['src'], imageAlt=vest['alt']),
], seo_title='Plumber, electrician and handyman in Randburg — 24/7 call-outs', seo_description='Plumbers, electricians and handymen across Johannesburg North. Upfront prices, COCs, a 90-day guarantee and 24/7 emergencies.')


def hs_hero(heading, text, photo, button=('Book a call-out', '/booking')):
    return sig(hero('care', heading, text, button, images=[photo], facts=('4.9 from 1,200 Google reviews', 'Most call-outs within 2 hours', 'COCs and plumbing certificates issued')),
               kicker='FixRight Home Services')


t.page('plumbing', 'Plumbing', [
    hs_hero('Plumbing', 'Geysers, leaks, drains, taps and toilets — by PIRB-registered plumbers.', plumber),
    priced(t, 'plumbing', 'prices', 'Plumbing prices', [('Call-out', 'First 30 minutes.', '', 450), ('Replace a geyser', '150 L, from.', '', 9800, True),
                                                      ('Unblock a drain', 'From.', '', 850, True), ('Fix a leaking tap', '', '', 550), ('Toilet repair', 'From.', '', 650, True)]),
    text('geyser', 'Geyser insurance claims', 'We handle burst-geyser claims with most insurers: we send the report, photos and certificate directly, so your claim isn’t delayed.'),
])

t.page('electrical', 'Electrical', [
    hs_hero('Electrical', 'Faults, plugs, lights, DB boards and compliance certificates.', worker),
    priced(t, 'electrical', 'prices', 'Electrical prices', [('Call-out', 'First 30 minutes.', '', 450), ('Electrical COC', 'Up to 3 bedrooms.', '', 1950),
                                                          ('New plug point', 'From.', '', 650, True), ('DB board upgrade', 'From.', '', 4800, True), ('Fault finding', 'Per hour.', '', 550)]),
    text('coc', 'Selling your house?', 'You need an electrical certificate of compliance before transfer. We inspect, fix what’s needed at quoted prices, and issue the COC — usually within three days.'),
])

t.page('handyman', 'Handyman', [
    hs_hero('Handyman', 'Doors, shelves, curtain rails, TV mounts and the snag list you’ve been putting off.', tools),
    offers(t, 'handyman', 'packs', 'Handyman visits', [('One hour', ['Small jobs', 'Tools & fixings'], 380, False, 'Book', '/booking'),
                                                      ('Half day', ['Four hours', 'A whole snag list'], 1350, True, 'Book', '/booking'),
                                                      ('Full day', ['Eight hours', 'Two technicians'], 2400, False, 'Book', '/booking')]),
    gallery('jobs', 'Recent jobs', [floor, drill, toolbox, wrench]),
])

t.page('emergency', 'Emergencies', [
    hs_hero('Emergencies, 24/7', 'Burst pipes, no power, flooding — call us now.', smile, ('Call or WhatsApp us', '/booking')),
    steps('now', 'While you wait', [('Water: turn off the main', 'Usually by the meter at the gate.'), ('Electrical: switch off at the DB', 'And don’t touch wet plugs.'),
                                    ('Geyser: switch off its breaker', 'And open a hot tap to relieve pressure.'), ('Call us', 'We’ll talk you through it.')]),
    text('fees', 'After-hours fees', 'After-hours call-outs cost R750, including the first 30 minutes on site. You approve the repair price before we start.'),
])

t.page('prices', 'Prices', [
    hs_hero('Our prices', 'Upfront, all-inclusive, approved by you before we start.', senior),
    priced(t, 'prices', 'callouts', 'Call-outs', [('Weekdays, 07:00–18:00', '', '', 450), ('Evenings & Saturdays', '', '', 650), ('Nights, Sundays & holidays', '', '', 750)]),
    text('promise', 'Our price promise', 'If the job costs more than we quoted because of something we should have seen, we pay the difference.'),
])

t.page('about', 'About', [
    hs_hero('About us', 'A team of twelve technicians in Johannesburg North since 2014.', seated),
    statement('story', 'Our story', 'I was a plumber who got tired of hearing customers’ horror stories. So we started a company where the price comes first, the van is clean and the technician says hello.',
              signature='Michael Sithole, founder'),
    accreditations('Registered', [('PIRB', 'Licensed plumbers'), ('Department of Labour', 'Registered electricians'), ('Insured', 'R5 million public liability')]),
])

t.page('faqs', 'FAQs', [
    hs_hero('FAQs', 'Prices, guarantees, areas and certificates.', vest),
    faq('faq', 'Questions', [('Which areas do you cover?', 'Randburg, Sandton, Fourways, Northcliff and surrounds.'), ('Do you work on weekends?', 'Yes — and 24/7 for emergencies.'),
                             ('Do you give a price first?', 'Always.'), ('Do you issue COCs?', 'Yes, electrical and plumbing.'),
                             ('How do I pay?', 'Card, EFT or SnapScan on completion.'), ('What’s your guarantee?', '90 days on labour.')]),
])

t.page('booking', 'Book', [
    quote('Book a call-out', 'Tell us what’s wrong — we confirm a time within 15 minutes.', ['Plumbing', 'Electrical', 'Handyman', 'Emergency'],
          questions=[('Suburb', 'short', [], True), ('Photo of the problem', 'file', [], False), ('When suits you?', 'date', [], False)], submit='Book'),
    reach(t, 'booking', 'Call or WhatsApp', '24/7 for emergencies.', '5 Bram Fischer Drive, Randburg', '071 000 0035'),
], menu=False)
menu_items(t, [('Plumbing', 'plumbing'), ('Electrical', 'electrical'), ('Handyman', 'handyman'), ('Emergencies', 'emergency'), ('Prices', 'prices'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Solar & electrical — Signature blueprint ─────────────────────────
t = T('trades-home', 'trades-solar-electrical', 'Solar & electrical', 1,
      'Signature blueprint: a solar and backup-power installer — the words on a drafting grid with a spec sheet, '
      'systems with prices, how it works, finance, maintenance and a free site assessment.',
      '#14532D', '#EAB308', 'office', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Solar, inverters and batteries for homes and small businesses in Pretoria East — designed properly, installed with a COC and SSEG registration.'
t.button = ('Free site assessment', '/assessment')
t.sample('SunSure Solar', 'Pretoria East')
t.footer_contact = dict(address='Unit 3, 801 Jan Shoba Street, Pretoria East', phone='012 000 0036', whatsapp='071 000 0036',
                        email='design@sunsuresolar.co.za', hours='Mon–Fri 08:00–17:00\nSat 08:00–12:00')
hero_img = t.img('hero', 'An installer fixing a panel on a rooftop', 'Installing panels (landscape)', 'solar technician installing panel rooftop', 'sun')
mount = t.img('mount', 'Mounting a panel on the rails', 'Mounting the panels (portrait)', 'technician installs solar panel rooftop', 'sun')
array = t.img('array', 'Installing a row of panels', 'A rooftop array (landscape)', 'solar technician installing panels', 'sun')
check = t.img('check', 'Checking the wiring under a panel', 'Wiring check (portrait)', 'solar technician safety gear', 'zap')
rooftop = t.img('rooftop', 'Panels going up on a house roof', 'A house install (landscape)', 'solar technician inspecting panels', 'sun')
carry = t.img('carry', 'Carrying a panel across the roof', 'Panels on the roof (portrait)', 'worker installing solar panels rooftop', 'sun')
tighten = t.img('tighten', 'Tightening the panel clamps', 'Clamping (portrait)', 'technician installing solar panels sunny', 'sun')
ppe = t.img('ppe', 'An installer in full safety gear', 'Safety first (portrait)', 'solar technician ppe outdoors', 'shield')
service = t.img('service', 'Servicing panels on a sunny day', 'Maintenance (landscape)', 'solar technician performing maintenance', 'wrench')
team = t.img('team', 'Our team on a large rooftop install', 'A business install (landscape)', 'team installing solar panels', 'users')
red = t.img('red', 'Panels on a red tiled roof', 'A tiled-roof install (landscape)', 'solar panels red roof technician', 'sun')
engineers = t.img('engineers', 'Engineers testing the system', 'Testing the system (landscape)', 'electrical engineers testing solar', 'zap')
board = t.img('board', 'A neatly wired distribution board', 'The DB board (landscape)', 'circuit breaker panel wiring', 'zap')
cables = t.img('cables', 'Connecting cables on the roof', 'Cabling (portrait)', 'technician solar panel installation cables', 'zap')

SPECS = ('From R65,000 for a 5 kW backup system', 'Tier-1 panels, 10-year battery warranty', 'COC and SSEG registration included')

t.page('home', 'Home', [
    promo('promo', 'Book a free site assessment in December and get a battery-health check on your current system free.', 'Book now', '/assessment'),
    sig(hero('blueprint', 'Keep the lights on. Cut the bill.', 'Solar, inverters and batteries designed around how your home actually uses power — installed by our own team, certified and registered with the City.',
             ('Free site assessment', '/assessment'), ('See systems & prices', '/systems'), [hero_img], facts=SPECS),
        kicker='Solar & backup power · Pretoria East'),
    sig(offers(t, 'home', 'systems', 'Systems & prices', [
        ('Backup essentials', ['5 kW inverter, 5 kWh battery', 'Lights, Wi-Fi, TV, fridge', 'No panels — add later'], 65000, False, 'Get a quote', '/assessment'),
        ('Home hybrid', ['8 kW inverter, 10 kWh battery', '10 panels (5.5 kWp)', 'Most of the house, day and night'], 165000, True, 'Get a quote', '/assessment'),
        ('Business', ['From 15 kW three-phase', 'Panels sized to your bill', 'Finance available'], 320000, False, 'Get a quote', '/business'),
    ], intro='Installed prices including VAT, COC and SSEG registration; your quote follows the site assessment.')),
    sig(features('why', 'Why SunSure', [('award', 'Designed, not guessed', 'Sized from your real usage.'), ('shield', 'Certified', 'COC and SSEG registration on every install.'),
                                        ('wallet', 'Finance', 'From R1,650 a month over five years.')]), layout='numbered', kicker='Good to know'),
    steps('how', 'From assessment to switch-on', [('Assessment', 'We look at your roof, DB and bills.'), ('Design & quote', 'A system sized to your usage.'),
                                                  ('Install', 'One to two days for most homes.'), ('Monitor', 'Your system on your phone.')]),
    sig(image_text('install', 'Our own installers, start to finish', 'We don’t sub-contract. The same team that designs your system mounts the panels, wires the inverter and registers it with the City — and comes back for the six-month check.', array, side='left',
                   button=('How it works', '/how-it-works')),
        layout='overlap', kicker='Installation', image2=board['src'], image2Alt=board['alt']),
    stats('numbers', 'Since 2017', [('1,400+', 'systems installed'), ('9 MW', 'of panels on Pretoria roofs'), ('4.9', 'Google rating'), ('48 h', 'average fault response')]),
    sig(said(t, 'home', 'Customers say', [('Our bill dropped from R4,800 to R900, and we haven’t noticed load-shedding in two years.', 'The Pretoriuses', 'Home hybrid, Faerie Glen', 5),
                                          ('They talked us out of a system we didn’t need. Honest people.', 'Mpho K.', 'Backup essentials, Moreleta Park', 5),
                                          ('Our shop runs all day on the sun.', 'Ravi N.', 'Business, Garsfontein', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('installs', 'Recent installs', [red, team, rooftop, carry, service, mount]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [('Do I need panels for backup?', 'No — start with an inverter and battery, add panels later.'),
                                 ('Is registration needed?', 'Yes, with the City of Tshwane; we do it for you.'),
                                 ('What about hail?', 'Tier-1 panels are hail-rated; we also add them to your insurance schedule.')]),
        layout='split', kicker='Good to know', intro='Panels, registration and hail.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Solar and backup power installer in Pretoria East — inverters, batteries and panels', seo_description='Solar, inverters and batteries designed around your usage, from R65,000 installed with COC and SSEG registration. Free site assessment.')


def sol_hero(heading, text, photo, button=('Free site assessment', '/assessment')):
    return sig(hero('blueprint', heading, text, button, images=[photo], facts=SPECS), kicker='SunSure Solar')


t.page('systems', 'Systems & prices', [
    sol_hero('Systems & prices', 'Three starting points — every system is sized to your home.', rooftop),
    offers(t, 'systems', 'systems', 'Choose a starting point', [
        ('Backup essentials', ['5 kW inverter', '5 kWh battery'], 65000, False, 'Get a quote', '/assessment'),
        ('Home hybrid', ['8 kW inverter', '10 kWh battery', '10 panels'], 165000, True, 'Get a quote', '/assessment'),
        ('Whole home', ['12 kW inverter', '15 kWh battery', '16 panels'], 245000, False, 'Get a quote', '/assessment'),
    ]),
    text('included', 'Every installation includes', 'Tier-1 panels and mounting, the inverter and battery, all cabling and protection, a certificate of compliance, SSEG registration with the City, app monitoring and a six-month check.'),
])

t.page('how-it-works', 'How it works', [
    sol_hero('How it works', 'Assessment, design, install and monitoring — by one team.', check),
    steps('steps', 'Step by step', [('Assessment', 'Roof, DB board and twelve months of bills.'), ('Design', 'A system sized to your usage.'),
                                    ('Install', 'One to two days.'), ('Registration', 'COC and SSEG, done for you.')]),
    image_text('monitor', 'Your system on your phone', 'Every system comes with monitoring, so you can see what your panels are producing, how full the battery is and what the house is using — live.', service, side='left'),
])

t.page('business', 'For business', [
    sol_hero('Solar for business', 'Shops, offices and farms — sized to your bill, with finance.', team, ('Book an assessment', '/assessment')),
    features('biz', 'For business', [('wallet', 'Tax incentive', 'Section 12B allowances on renewable energy.'), ('calendar', 'Finance', 'Rent-to-own over five years.'),
                                     ('award', 'Three-phase', 'Up to 100 kW.'), ('shield', 'Maintenance', 'Annual service contracts.')]),
    gallery('installs', 'Business installs', [team, engineers, red, cables]),
])

t.page('finance', 'Finance', [
    sol_hero('Finance', 'Pay monthly — often less than you save.', tighten),
    priced(t, 'finance', 'monthly', 'Monthly options', [('Backup essentials', 'Over 60 months.', '', 1650), ('Home hybrid', 'Over 60 months.', '', 3950), ('Whole home', 'Over 60 months.', '', 5800)],
           note='Subject to credit approval. Ask us for the full terms.'),
    text('home-loan', 'Adding it to your bond', 'Many banks will add solar to your home loan at your bond rate. We provide the quote and paperwork your bank needs.'),
])

t.page('maintenance', 'Maintenance', [
    sol_hero('Maintenance & repairs', 'Six-month checks, panel cleaning and fault repairs — for any system.', service),
    priced(t, 'maintenance', 'service', 'Service prices', [('Six-month check', 'Inverter, battery, wiring.', '', 950), ('Panel cleaning', 'Up to 16 panels.', '', 1200),
                                                         ('Fault call-out', 'First hour.', '', 850), ('Battery health test', '', '', 650)]),
])

t.page('faqs', 'FAQs', [
    sol_hero('FAQs', 'Panels, batteries, registration and finance.', ppe),
    faq('faq', 'Questions', [('Do I need panels?', 'Not for backup only.'), ('How long do batteries last?', 'Ten years or 6,000 cycles.'),
                             ('Is registration required?', 'Yes — we handle it.'), ('Can I sell power back?', 'In Tshwane, on approved systems.'),
                             ('How long does installation take?', 'One to two days.'), ('Do you service other brands?', 'Yes.')]),
])

t.page('assessment', 'Site assessment', [
    quote('Book a free site assessment', 'We’ll look at your roof, DB board and bills — and send a design within a week.', ['Backup only', 'Solar & backup', 'Business', 'Service or repair'],
          questions=[('Suburb', 'short', [], True), ('Average monthly electricity bill', 'short', [], False), ('A photo of your DB board', 'file', [], False)], submit='Book my assessment'),
    reach(t, 'assessment', 'Talk to an engineer', 'WhatsApp for quick questions.', 'Unit 3, 801 Jan Shoba Street, Pretoria East', '071 000 0036'),
], menu=False)
menu_items(t, [('Systems & prices', 'systems'), ('How it works', 'how-it-works'), ('Business', 'business'), ('Finance', 'finance'), ('Maintenance', 'maintenance'), ('FAQs', 'faqs')])
footer_links(t, [('Site assessment', 'assessment')])
t.write()

if __name__ == '__main__':
    write_slots()
