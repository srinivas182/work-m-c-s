"""Car services — Sprint 133g: the car redesign. Three designs, each built to book the car in, with job cards:

A  Mechanic & car service (Gear Up Auto, Midrand) — Bold: "What does your car need?" choices that open the booking with
   the service chosen, fixed service prices, how a job card works (photos, approve line by line), track my job, reviews.
B  Panel beater & auto body (Prime Body Repairs, Gqeberha) — Dark: insurance claims handled, quote from photos, the repair
   process, private repairs, guarantee, track my job.
C  Car wash & detailing (Shine Lab, Rosebank) — Modern minimal: wash packages with times and Book buttons, live free
   times, detailing, mobile valet, the wash club and track my job for detailing work.

Prices, reviews and addresses are the example business's and show only in previews; owners start with "Ask us",
no reviews and their own name. The three keys are rebuilt in place and keep "Track my job" in the footer.
"""
from lib import *


def closing(id, kicker, heading, text, photo, label, href, second):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def track(photo, kicker='Car in with us?'):
    return sig(cta('track', 'Track your car.', 'Enter your job number and the last digits of your phone or registration to see where your car is, approve extra work line by line and see photos — no phone calls needed.',
                   'Track my job', '/track'), kicker=kicker, image=photo['src'], imageAlt=photo['alt'])


def bookable(t, page, id, kicker, heading, rows, intro='', note=''):
    b = sig(priced(t, page, id, heading, [(n, d, du, r, f) for g, n, d, du, r, f in rows], intro=intro, note=note),
            layout='bookable', kicker=kicker, bookHref='/booking')
    for item, row in zip(b['props']['items'], rows):
        item['group'] = row[0]
    for item, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['items'], rows):
        item['group'] = row[0]
    return b


TRACK_LINK = {'label': 'Track my job', 'type': 'link', 'href': '/track'}  # the Jobs module's page (Sprint 112)


# ───────────────────────── A · Mechanic & car service — Gear Up Auto (Bold) ─────────────────────────
t = T('car-mechanics', 'mechanics-workshop', 'Mechanic & car service', 1,
      'A workshop and service centre: “What does your car need?” choices that open the booking, fixed service prices with '
      'Book buttons, how the job card works (photos, approve extra work line by line), track my job and reviews.',
      '#1D4ED8', '#F97316', 'bold', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'All makes and models in Midrand — service book stamped, photos of anything we find, and never extra work without your OK.'
t.button = ('Book a service', '/booking')
t.sample('Gear Up Auto', 'Midrand')
t.footer_contact = dict(address='New Road, Midrand', phone='011 000 0733', whatsapp='087 000 0733',
                        email='workshop@gearupauto.co.za', hours='Mon–Fri 07:30–17:30\nSat 08:00–12:00')
hero_a = t.img('hero', 'A mechanic working under a car', 'A mechanic at work (portrait)', 'mechanic under car', 'wrench')
pair = t.img('pair', 'Two mechanics checking an engine', 'Two mechanics (landscape)', 'mechanics engine', 'users')
engine = t.img('engine', 'Engine work in the bay', 'Engine work (landscape)', 'mechanic engine bay', 'wrench')
engine2 = t.img('engine2', 'Under the bonnet', 'Under the bonnet (portrait)', 'under bonnet mechanic', 'wrench')
bay = t.img('bay', 'A car in the service bay', 'In the bay (portrait)', 'car service bay', 'car')
under = t.img('under', 'Working under a car on the lift', 'Under the car (landscape)', 'car lift mechanic', 'wrench')
floor = t.img('floor', 'The workshop floor', 'The workshop (landscape)', 'workshop floor cars', 'store')
front = t.img('front', 'The workshop from the street', 'Our workshop (portrait)', 'workshop front', 'store')
team = t.img('team', 'The workshop team', 'The team (landscape)', 'mechanics team', 'users')
happy = t.img('happy', 'A happy customer collecting her car', 'A happy customer (landscape)', 'customer collecting car', 'smile')
keys = t.img('keys', 'Car keys handed back', 'Keys handed back (landscape)', 'car keys handover', 'key')
diag = t.img('diag', 'A diagnostic tablet plugged into a car', 'Diagnostics (landscape)', 'car diagnostic tablet', 'gauge')
report = t.img('report', 'A mechanic writing up a job card on a tablet', 'The job card (portrait)', 'mechanic tablet job card', 'clipboard')
lift = t.img('lift', 'Cars on lifts in the workshop', 'On the lifts (landscape)', 'cars on lifts workshop', 'car')
wheel = t.img('wheel', 'Removing a wheel to check the brakes', 'Brakes (landscape)', 'mechanic wheel brakes', 'wrench')
bonnet = t.img('bonnet', 'Two mechanics under an open bonnet', 'Repairs (landscape)', 'mechanics open bonnet', 'wrench')

A_NEEDS = ['Minor service', 'Major service', 'Brakes', 'Diagnostics']
A_SERVICES = [
    ('Services', 'Minor service', 'Oil, filters, checks and a stamped service book.', '2 hrs', 1650, True),
    ('Services', 'Major service', 'Everything in a minor service plus plugs, fuel filter and more.', '4 hrs', 3450, True),
    ('Repairs', 'Brakes', 'Pads and discs, front or back, with a road test.', '2 hrs', 1450, True),
    ('Repairs', 'Clutch', 'Supplied and fitted.', '1 day', 6500, True),
    ('Checks', 'Diagnostics', 'Computer scan and a written report.', '1 hr', 550, False),
    ('Checks', 'Pre-purchase inspection', 'Buying a used car? We check it first.', '1½ hrs', 850, False),
]

t.page('home', 'Home', [
    promo('promo', 'Free collection and drop-off within 10 km.', 'Book a service', '/booking'),
    sig(hero('picker', 'Car serviced today. Price agreed before we start.', 'All makes and models in Midrand. We keep your service book valid, send photos of anything we find, and never do extra work without your OK.',
             ('Book a service', '/booking'), ('See prices', '/services'), images=[hero_a], facts=A_NEEDS),
        kicker='Workshop · Midrand', factsLabel='What does your car need?'),
    stats('facts', 'Why drivers choose us', [('Stamped', 'service book, warranty-safe'), ('12 months', 'guarantee on parts & labour'), ('17:00', 'ready, most services'), ('Photos', 'of anything we find')]),
    bookable(t, 'home', 'services', 'Services & prices', 'Fixed prices for most cars.', A_SERVICES,
             intro='Prices for a typical hatchback or sedan, including VAT. Your quote confirms the price for your car.'),
    steps('jobcard', 'Your job card, on your phone', [('Drop off', 'Or we collect within 10 km.'), ('Photos & quote', 'We send photos of anything we find, with a price.'),
                                                       ('You approve', 'Line by line — nothing extra without your OK.'), ('Collect', 'Invoice, service book and keys.')]),
    track(report),
    sig(cards(t, 'home', 'work', 'What we do', 'One workshop for the whole car.', [
        ('Services', 'Minor and major services for all makes.', engine, 1650, '/services'),
        ('Brakes & suspension', 'Pads, discs, shocks and alignment.', wheel, 1450, '/repairs'),
        ('Diagnostics', 'Warning lights read and explained.', diag, 550, '/diagnostics')]), layout='mosaic'),
    sig(image_text('honest', 'No surprises on the bill', 'Find something during the service? We stop, send you photos and a price on your job card, and wait for your yes. You can approve one item and decline another.', bonnet, side='left', button=('How it works', '/services')),
        layout='overlap', kicker='Our promise', image2=keys['src'], image2Alt=keys['alt']),
    sig(said(t, 'home', 'Drivers say', [('They sent photos of my worn brake pads and I approved them from my desk.', 'Lerato M.', 'Midrand · Service', 5),
                                        ('Service book stamped, car washed, ready at four. Easy.', 'Pieter V.', 'Kyalami · Major service', 5),
                                        ('Honest diagnosis — it was a sensor, not the gearbox.', 'Ahmed K.', 'Halfway House · Diagnostics', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Will a service here keep my warranty?', 'Yes — we use approved parts and stamp your book.'), ('Do you collect my car?', 'Free within 10 km.'),
                                    ('Can I see what you found?', 'Yes — photos on your job card.')]), layout='split', kicker='Questions', intro='Warranty, collection and job cards.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book', 'Book your service today.', 'Most services ready by 17:00 — collection within 10 km is free.', happy, 'Book a service', '/booking', ('Track my job', '/track')),
], seo_title='Car service and repairs in Midrand — Gear Up Auto', seo_description='Services, brakes and diagnostics for all makes. Fixed prices, photos of anything we find, and a 12-month guarantee.')


def a_hero(heading, text, photo):
    return sig(hero('picker', heading, text, ('Book a service', '/booking'), images=[photo], facts=A_NEEDS), kicker='Gear Up Auto', factsLabel='What does your car need?')


t.page('services', 'Services & prices', [
    a_hero('Services & prices', 'Fixed prices for services, brakes and checks.', engine),
    bookable(t, 'services', 'services', 'Prices', 'All services', A_SERVICES + [('Repairs', 'Shocks (pair)', 'Supplied and fitted.', '2 hrs', 2800, True), ('Checks', 'Aircon re-gas', 'Test and re-gas.', '1 hr', 850, False)],
             note='Prices for a hatchback or sedan; SUVs and bakkies may cost more.'),
])

t.page('repairs', 'Repairs', [
    a_hero('Repairs', 'Brakes, clutches, suspension and cooling.', wheel),
    features('rep', 'What we repair', [('shield', 'Brakes', 'Pads, discs and fluid.'), ('car', 'Clutch & gearbox', 'Supplied and fitted.'), ('check', 'Suspension', 'Shocks and bushes.'), ('droplets', 'Cooling', 'Radiators and water pumps.')]),
    image_text('lift', 'Done properly, on the lift', 'Every repair is road-tested before we hand back your keys, with a 12-month guarantee on parts and labour.', lift, side='right'),
])

t.page('diagnostics', 'Diagnostics', [
    a_hero('Diagnostics', 'Warning lights read, explained and priced.', diag),
    image_text('scan', 'More than a code', 'A scan tells us where to look; a good mechanic finds the cause. You get a written report and a quote on your job card.', report, side='right', button=('Book diagnostics', '/booking?service=Diagnostics')),
])

t.page('fleet', 'Fleet', [
    a_hero('Fleet servicing', 'Bakkies, vans and company cars — kept on the road.', floor),
    features('fleet', 'For fleets', [('calendar', 'Booked in for you', 'Reminders when services are due.'), ('wallet', 'Monthly invoice', 'One statement for all vehicles.'), ('truck', 'Collection', 'We collect and return.'), ('check', 'Job cards', 'Approve work per vehicle online.')]),
])

t.page('about', 'About', [
    a_hero('About Gear Up Auto', 'A family workshop in Midrand since 2010.', team),
    statement('story', 'Our story', 'We opened with two bays and a rule: show the customer before you charge the customer. Fourteen years and six bays later, every job card still comes with photos.', signature='Sipho & Danie, owners'),
    sig(gallery('workshop', 'The workshop', [floor, front, lift, pair, under, engine2]), layout='editorial', kicker='Workshop'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Warranty, collection, job cards and payment.', bay),
    faq('faq', 'Questions', [('Will my warranty stay valid?', 'Yes — approved parts and a stamped book.'), ('How do I approve extra work?', 'On your job card, line by line.'),
                             ('Can I track my car?', 'Yes — on our Track my job page.'), ('Do you collect?', 'Free within 10 km.'), ('How do I pay?', 'Card, EFT or a payment link.'), ('Is there a guarantee?', '12 months on parts and labour.')]),
])

t.page('booking', 'Book', [
    book('Book a service', 'Choose a service and a drop-off time.'),
    reach(t, 'booking', 'Contact', 'Call or WhatsApp the workshop.', 'New Road, Midrand', '011 000 0733', '087 000 0733', 'workshop@gearupauto.co.za'),
])
menu_items(t, [('Services', 'services'), ('Repairs', 'repairs'), ('Diagnostics', 'diagnostics'), ('Fleet', 'fleet'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Services', 'services'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.footer_extra.append(TRACK_LINK)
t.write()


# ───────────────────────── B · Panel beater & auto body — Prime Body Repairs (Dark) ─────────────────────────
t = T('car-mechanics', 'mechanics-panel-auto-electrical', 'Panel beater & auto body', 2,
      'A panel beater and auto body shop: insurance claims handled, a quote from photos, the repair process step by step, '
      'private repairs, paint guarantee and track my job.',
      '#DC2626', '#1F2937', 'technical', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Insurance-approved panel beaters in Gqeberha — dents, scratches and collision repairs, with the claim handled for you.'
t.button = ('Get a quote', '/quote')
t.sample('Prime Body Repairs', 'Gqeberha')
t.footer_contact = dict(address='Korsten, Gqeberha', phone='041 000 0734', whatsapp='088 000 0734',
                        email='quotes@primebody.co.za', hours='Mon–Fri 07:30–17:00\nSat 08:00–12:00')
front_b = t.img('front', 'A front-end being repaired', 'Front-end repair (landscape)', 'car front end repair', 'car')
wiring = t.img('wiring', 'Wiring being checked', 'Wiring (landscape)', 'car wiring check', 'zap')
panel = t.img('panel', 'Panel work on a door', 'Panel work (portrait)', 'panel beater door', 'hammer')
wheel_b = t.img('wheel', 'Repairs in progress', 'Repairs (landscape)', 'car repairs progress', 'wrench')
engine_b = t.img('engine', 'Under the bonnet', 'Under the bonnet (landscape)', 'under bonnet', 'wrench')
fleet_b = t.img('fleet', 'Fleet vehicles waiting', 'Fleet (landscape)', 'fleet vehicles', 'truck')
headlight = t.img('headlight', 'A new headlight fitted', 'Lights (landscape)', 'car headlight', 'car')
taillight = t.img('taillight', 'A repaired rear light', 'Rear lights (landscape)', 'car taillight', 'car')
dash = t.img('dash', 'The dashboard', 'Dashboard (portrait)', 'car dashboard', 'gauge')
console = t.img('console', 'The console', 'Console (portrait)', 'car console', 'gauge')
roadside = t.img('roadside', 'Help at the roadside', 'Towing (landscape)', 'roadside help car', 'truck')
happy_b = t.img('happy', 'A happy customer with her repaired car', 'A happy customer (portrait)', 'happy customer car', 'smile')
bodywork = t.img('bodywork', 'A technician working underneath a car', 'Underneath the car (landscape)', 'mechanic underneath car', 'hammer')
engine3 = t.img('engine3', 'A technician working in the engine bay', 'Engine bay (landscape)', 'technician engine bay', 'wrench')

t.page('home', 'Home', [
    sig(hero('care', 'Had an accident? We handle the claim and the repair.', 'Dents, scratches or major collision repairs. Send photos for a quick quote, and we’ll deal with your insurer, the assessor and a courtesy car.',
             ('Get a quote from photos', '/quote'), ('Insurance claims', '/insurance'), [front_b], facts=('Insurance-approved repairer', 'Lifetime guarantee on paintwork', 'Courtesy car for insurance repairs')),
        kicker='Panel beating · Auto body — Gqeberha'),
    steps('claim', 'Insurance claim? Leave it to us.', [('Send photos', 'From your phone, any angle.'), ('We call your insurer', 'And book the assessor.'),
                                                        ('Courtesy car', 'While we repair, for insured claims.'), ('Repaired & guaranteed', 'Colour-matched, with a lifetime paint guarantee.')]),
    sig(cards(t, 'home', 'work', 'What we repair', 'From a scratch to a write-off rebuild.', [
        ('Collision repairs', 'Chassis straightening and panel replacement.', bodywork, 0, '/insurance'),
        ('Dents & scratches', 'Smart repairs, often in a day.', panel, 0, '/private'),
        ('Lights & electrics', 'Headlights, sensors and wiring after a knock.', headlight, 0, '/private')]), layout='mosaic'),
    sig(features('trust', 'Why insurers and drivers trust us', [('shield', 'Insurance-approved', 'Accredited by major insurers.'), ('award', 'Lifetime paint guarantee', 'In writing.'),
                                                                ('palette', 'Computer colour-matching', 'Invisible repairs.'), ('car', 'Courtesy cars', 'For insured repairs.'),
                                                                ('camera', 'Progress photos', 'On your job card.'), ('clock', 'On time', 'A date you can plan around.')]), layout='numbered', kicker='Trust'),
    track(engine3, 'Car with us?'),
    sig(image_text('private', 'Paying privately?', 'Small dents and scratches often cost less than your excess. Send photos and we’ll give you a private price — many smart repairs are done in a day.', wheel_b, side='left', button=('Private repairs', '/private')),
        layout='overlap', kicker='Private repairs', image2=taillight['src'], image2Alt=taillight['alt']),
    before_after('Before & after', 'Slide to see the repair — your own before and after photos go here.'),  # 134a: slider for the owner's own photos
    sig(said(t, 'home', 'Customers say', [('They dealt with my insurer from start to finish — I just collected my car.', 'Nomsa P.', 'Walmer · Insurance claim', 5),
                                          ('You can’t see where the dent was. Done in a day.', 'Grant L.', 'Summerstrand · Dent repair', 5),
                                          ('Photos on the job card every day. Very reassuring.', 'Ayesha M.', 'Newton Park · Collision', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Can I choose my own panel beater?', 'Usually, yes — ask your insurer to send the assessor to us.'), ('How long do repairs take?', 'From a day for dents to two weeks for major repairs.'),
                                    ('Do I get a courtesy car?', 'For insured repairs, yes.')]), layout='split', kicker='Questions', intro='Insurers, timing and courtesy cars.', linkLabel='All questions', linkHref='/faqs'),
    closing('quote', 'Quote', 'Get a quote from photos.', 'Send three or four photos — we reply within two hours in working hours.', happy_b, 'Get a quote', '/quote', ('Track my job', '/track')),
], seo_title='Panel beaters in Gqeberha — Prime Body Repairs', seo_description='Insurance-approved panel beating and collision repairs. Quote from photos, claim handled, courtesy car, lifetime paint guarantee.')


def b_hero(heading, text, photo):
    return sig(hero('care', heading, text, ('Get a quote from photos', '/quote'), images=[photo], facts=('Insurance-approved', 'Lifetime paint guarantee', 'Courtesy cars')), kicker='Prime Body Repairs')


t.page('insurance', 'Insurance claims', [
    b_hero('Insurance claims', 'We deal with your insurer, the assessor and the paperwork.', front_b),
    steps('steps', 'How a claim works', [('Report it', 'To your insurer, and tell them you’d like us.'), ('Assessment', 'The assessor sees the car here.'), ('Approval', 'We start as soon as it’s approved.'), ('Repair', 'With progress photos.'), ('Collect', 'Clean, checked and guaranteed.')]),
    text('excess', 'Your excess', 'You pay your excess to us when you collect. We’ll tell you the amount upfront.'),
])

t.page('private', 'Private repairs', [
    b_hero('Private repairs', 'Dents, scratches, bumpers and lights — priced from photos.', panel),
    features('smart', 'Smart repairs', [('sparkles', 'Scratches', 'Polished or resprayed.'), ('check', 'Dents', 'Paintless where possible.'), ('car', 'Bumpers', 'Repaired, not replaced.'), ('eye', 'Lights', 'Restored or replaced.')]),
    image_text('lights', 'Lights and sensors', 'After a knock, parking sensors and lights often need resetting. We test everything before you collect.', headlight, side='right'),
])

t.page('work', 'Our work', [
    b_hero('Our work', 'Recent repairs, from scratches to rebuilds.', wheel_b),
    sig(gallery('work', 'Recent repairs', [front_b, panel, wheel_b, headlight, taillight, bodywork]), layout='editorial', kicker='Gallery'),
])

t.page('electrical', 'Auto electrical', [
    b_hero('Auto electrical', 'Wiring, lights, sensors and batteries.', wiring),
    features('elec', 'We fix', [('star', 'Lights', 'Head, tail and indicators.'), ('shield', 'Sensors', 'Parking and safety sensors.'), ('clock', 'Batteries', 'Tested and replaced.'), ('check', 'Wiring', 'Faults traced and repaired.')]),
    image_text('dash', 'Warning lights after a repair?', 'We scan and reset systems after every repair, so you don’t drive away with a dashboard full of lights.', dash, side='right'),
])

t.page('about', 'About', [
    b_hero('About Prime Body Repairs', 'A family body shop in Gqeberha since 2005.', engine_b),
    statement('story', 'Our story', 'We started repairing taxis in a single bay. Today we’re approved by most major insurers — and every repair still gets a final check from one of the family.', signature='The Naidoo family'),
    gallery('shop', 'The shop', [engine_b, console, fleet_b, roadside]),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Insurers, timing, guarantees and tracking.', taillight),
    faq('faq', 'Questions', [('Do you work with my insurer?', 'With most major insurers.'), ('How long will it take?', 'We give you a date after the assessment.'), ('Is the paint guaranteed?', 'For life, in writing.'),
                             ('Can I track the repair?', 'Yes — on our Track my job page.'), ('Do you tow?', 'Yes, we arrange towing.'), ('Can I pay privately?', 'Yes — often cheaper than your excess.')]),
])

t.page('quote', 'Get a quote', [
    quote('Get a quote from photos', 'Add three or four photos of the damage — we reply within two hours in working hours.', ['Insurance claim', 'Private repair', 'Dent or scratch', 'Lights or electrics'],
          questions=[('Car (make, model, year)', 'short', [], True), ('Photos of the damage', 'file', [], True), ('Is it an insurance claim?', 'yesno', [], False), ('Insurer (if claiming)', 'short', [], False)],
          details='What happened?', submit='Get my quote'),
    reach(t, 'quote', 'Rather talk?', 'Call or WhatsApp during working hours.', 'Korsten, Gqeberha', '041 000 0734', '088 000 0734', 'quotes@primebody.co.za'),
])
menu_items(t, [('Insurance claims', 'insurance'), ('Private repairs', 'private'), ('Auto electrical', 'electrical'), ('Our work', 'work'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Insurance', 'insurance'), ('FAQs', 'faqs'), ('Get a quote', 'quote')])
t.footer_extra.append(TRACK_LINK)
t.write()


# ───────────────────────── C · Car wash & detailing — Shine Lab (Modern minimal) ─────────────────────────
t = T('car-wash', 'carwash-drive-in', 'Car wash & detailing', 1,
      'A car wash and detailing studio: wash packages with times, prices and Book buttons, live free times, detailing, '
      'mobile valet, the wash club and track my job for detailing work.',
      '#0891B2', '#FDE047', 'clean', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Hand wash, valet and full detailing in Rosebank — book a time, grab a coffee, and we’ll WhatsApp you when it’s ready.'
t.button = ('Book a wash', '/booking')
t.sample('Shine Lab', 'Rosebank')
t.footer_contact = dict(address='Jellicoe Avenue, Rosebank', phone='011 000 0735', whatsapp='089 000 0735',
                        hours='Every day 07:00–18:00')
hero_c = t.img('hero', 'Rinsing a car with a pressure washer', 'Rinsing a car (landscape)', 'car wash rinse', 'droplets')
foam = t.img('foam', 'Snow foam covering a car', 'Snow foam (landscape)', 'car snow foam', 'droplets')
spray = t.img('spray', 'Foam going on', 'Foam going on (landscape)', 'car foam spray', 'droplets')
rinse = t.img('rinse', 'The rinse', 'The rinse (landscape)', 'car rinse', 'droplets')
side = t.img('side', 'Washing the side by hand', 'Hand wash (landscape)', 'hand wash car', 'droplets')
kneel = t.img('kneel', 'Cleaning the wheels', 'Wheels (landscape)', 'car wheels cleaning', 'droplets')
front_c = t.img('front', 'Wiping the bonnet', 'The bonnet (landscape)', 'car bonnet wipe', 'droplets')
studio = t.img('studio', 'The wash bay', 'The wash bay (landscape)', 'car wash bay', 'store')
bonnet_c = t.img('bonnet', 'A final wipe down', 'Wipe down (landscape)', 'car wipe down', 'droplets')
wide = t.img('wide', 'The rinse bay', 'Rinse bay (portrait)', 'car rinse bay', 'droplets')
bay_c = t.img('bay', 'A clean car ready to go', 'Ready to go (landscape)', 'clean car ready', 'car')
shine = t.img('shine', 'A shiny bonnet reflecting the lights', 'The shine (portrait)', 'car shine reflection', 'sparkles')
steam = t.img('steam', 'A white car in steam and light', 'Detailing (landscape)', 'car steam detailing', 'sparkles')
washbay = t.img('washbay', 'Washing a silver car in a dark studio', 'The studio (landscape)', 'car wash studio dark', 'droplets')
lights = t.img('lights', 'A car under bright studio lights', 'Studio lights (landscape)', 'car detailing studio lights', 'sparkles')

C_PACKS = [
    ('Washes', 'Express wash', 'Hand wash & dry, tyre shine, windows outside.', '20 min', 120, False),
    ('Washes', 'Wash & vac', 'Everything in Express, full vacuum, dash wipe, windows in & out.', '40 min', 180, False),
    ('Valet', 'Full valet', 'Everything in Wash & vac, seats shampooed, leather conditioned.', '2 hrs', 450, False),
    ('Detailing', 'Machine polish', 'Swirls and light scratches removed.', '5 hrs', 1800, True),
    ('Detailing', 'Ceramic coating', 'Up to two years of protection.', '1 day', 4500, True),
]

t.page('home', 'Home', [
    promo('promo', 'Join the wash club: four washes a month for the price of three.', 'Join the club', '/club'),
    sig(hero('picker', 'Skip the queue. Drive out shining.', 'Hand wash, valet and full detailing in Rosebank. Book a time, grab a coffee in our lounge, and we’ll WhatsApp you when it’s ready.',
             ('Book a wash', '/booking'), ('See packages', '/packages'), images=[hero_c], facts=['Express wash', 'Wash & vac', 'Full valet', 'Machine polish']),
        kicker='Car wash & detailing · Rosebank', factsLabel='Pick your shine'),
    bookable(t, 'home', 'packages', 'Packages', 'Pick your shine.', C_PACKS, intro='Prices for a hatch or sedan. SUVs and bakkies cost a little more.'),
    book('Free times today', 'Choose a package to see the times still free.'),
    sig(cards(t, 'home', 'more', 'More than a wash', 'Detailing, valets and mobile.', [
        ('Detailing', 'Polish, correction and ceramic coatings.', steam, 1800, '/detailing'),
        ('Full valet', 'Seats shampooed, leather conditioned.', side, 450, '/packages'),
        ('Mobile valet', 'We come to your home or office.', bay_c, 350, '/mobile')]), layout='mosaic'),
    steps('how', 'How it works', [('Book a time', 'Online in seconds.'), ('Coffee in the lounge', 'Free Wi-Fi.'), ('WhatsApp when ready', 'No waiting around.'), ('Drive out shining', 'Pay by card or SnapScan.')]),
    track(lights, 'Detailing booked?'),
    sig(features('club', 'The wash club', [('star', '4 washes a month', 'For the price of three.'), ('calendar', 'Priority times', 'Book before everyone else.'),
                                           ('gift', 'Birthday valet', 'Free in your birthday month.'), ('wallet', 'Monthly debit', 'Cancel any time.')]), layout='icons', kicker='Members'),
    before_after('Before & after', 'Slide to see the shine — your own before and after photos go here.'),  # 134a: slider for the owner's own photos
    sig(said(t, 'home', 'Drivers say', [('Booked, had a coffee, car was ready in 40 minutes. No queue.', 'Kagiso', 'Wash & vac', 5),
                                        ('The polish made my five-year-old car look new.', 'Leigh', 'Machine polish', 5),
                                        ('They come to the office every Friday. Brilliant.', 'Imraan', 'Mobile valet', 5)]), layout='cards', kicker='Reviews'),
    sig(open_hours(t, 'home', [('07:00', '18:00')] * 7), layout='visit', kicker='Visit', heading='Find us in Rosebank', image=studio['src'], imageAlt=studio['alt'], linkLabel='Get directions', linkHref='/visit'),
    closing('book', 'Book', 'Book your wash.', 'Skip the queue — it takes ten seconds.', shine, 'Book a wash', '/booking', ('Join the club', '/club')),
], seo_title='Car wash & detailing in Rosebank — Shine Lab', seo_description='Hand wash, valet, polish and ceramic coating. Book a time, skip the queue, and get a WhatsApp when your car is ready.')


def c_hero(heading, text, photo):
    return sig(hero('picker', heading, text, ('Book a wash', '/booking'), images=[photo], facts=['Express wash', 'Wash & vac', 'Full valet']), kicker='Shine Lab', factsLabel='Pick your shine')


t.page('packages', 'Packages', [
    c_hero('Packages', 'Washes, valets and detailing — every price.', foam),
    bookable(t, 'packages', 'packages', 'Prices', 'All packages', C_PACKS + [('Valet', 'Interior only', 'Vacuum, shampoo and wipe-down.', '90 min', 350, False), ('Detailing', 'Headlight restore', 'Cloudy lights made clear.', '1 hr', 450, False)],
             note='SUVs and bakkies cost a little more.'),
])

t.page('detailing', 'Detailing', [
    c_hero('Detailing', 'Polish, paint correction and ceramic coatings.', steam),
    image_text('polish', 'Paint correction', 'We remove swirls and light scratches by machine, then protect the finish — your car looks better than when it left the showroom.', washbay, side='right'),
    sig(gallery('detail', 'Detailing', [steam, washbay, lights, shine, front_c, bonnet_c]), layout='editorial', kicker='Gallery'),
])

t.page('mobile', 'Mobile valet', [
    c_hero('Mobile valet', 'We come to your home or office.', bay_c),
    steps('how', 'How mobile valet works', [('Book', 'Choose a time and address.'), ('We arrive', 'With water, power and products.'), ('You carry on', 'Working or relaxing.'), ('Done', 'WhatsApp when it’s finished.')]),
    text('areas', 'Where we go', 'Rosebank, Parktown, Melrose, Illovo and Sandton. Offices with five or more cars get a group price.'),
])

t.page('club', 'Wash club', [
    c_hero('The wash club', 'Four washes a month for the price of three.', kneel),
    features('perks', 'Members get', [('star', 'Four washes', 'Every month.'), ('calendar', 'Priority times', 'Early booking.'), ('gift', 'Birthday valet', 'On us.'), ('wallet', 'Monthly debit', 'Cancel any time.')]),
    text('join', 'Joining', 'Join online or at the counter. The monthly debit starts the day you join; unused washes don’t roll over.'),
])

t.page('about', 'About', [
    c_hero('About Shine Lab', 'A Rosebank wash since 2016.', studio),
    statement('story', 'Our story', 'We started with two buckets and a gazebo in a parking lot. Today there are twelve of us, a lounge with good coffee, and the same rule: no car leaves until it shines.', signature='Thabo, owner'),
    gallery('bay', 'The bay', [spray, rinse, side, wide]),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Bookings, prices, detailing and the club.', rinse),
    faq('faq', 'Questions', [('Do I need to book?', 'Walk-ins are welcome, but bookings go first.'), ('How long does a wash take?', '20–40 minutes.'), ('Do you do bakkies?', 'Yes, at a slightly higher price.'),
                             ('Can I track my detailing?', 'Yes — on our Track my job page.'), ('How do I pay?', 'Card or SnapScan.'), ('Is the coffee free?', 'For every booked wash.')]),
])

t.page('visit', 'Visit', [
    c_hero('Visit us', 'Jellicoe Avenue, Rosebank — open every day.', studio),
    reach(t, 'visit', 'Contact', 'WhatsApp for bookings and detailing quotes.', 'Jellicoe Avenue, Rosebank', '011 000 0735', '089 000 0735'),
    open_hours(t, 'visit', [('07:00', '18:00')] * 7),
    directions('Find us', 'Behind the mall, entrance on Jellicoe Avenue'),
])
t.page('booking', 'Book', [
    book('Book a wash', 'Choose a package and a time — skip the queue.'),
    reach(t, 'booking', 'Detailing quotes', 'WhatsApp a photo of your car for a polish or coating quote.', 'Jellicoe Avenue, Rosebank', '011 000 0735', '089 000 0735'),
])
menu_items(t, [('Packages', 'packages'), ('Detailing', 'detailing'), ('Mobile valet', 'mobile'), ('Wash club', 'club'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('Packages', 'packages'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.footer_extra.append(TRACK_LINK)
t.write()

if __name__ == '__main__':
    write_slots()
