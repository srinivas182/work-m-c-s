"""Car mechanics & car wash — Signature (Sprint 54): workshop, panel & auto electrical, tyres; drive-in wash, detailing, mobile wash.

Judged against the ThemeForest and TemplateMonster automotive leaders (Autrics, CarFix, Mechanicum, Garage Master; Auto Spa,
Aqualine, AutoWash): a slider, a "book a service" form, service tiles, a pricing table, counters, testimonials and a team.
Their weaknesses for our market: European garages in the photos, prices that ignore car size, no WhatsApp, no word on
insurance claims, fleet or taxi accounts, and heavy sliders that crawl on a phone. Six looks, each its own:
  · a service workshop in graphite and amber, opening on a job card (ledger) — the price of a service, the guarantee;
  · a panel beater & auto electrician in deep cyan and coral, two photos side by side (diptych) — before and after;
  · a tyre centre in black and racing yellow with a "what does your car need?" chooser (athletic type);
  · a drive-in wash in sky blue and sunshine yellow, a poster with the wash board (homely type);
  · a detailing studio in near-black and champagne, editorial and quiet (couture type);
  · a mobile wash in fresh green and water blue, a full-bleed photo at home (clean type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

SIZES = 'Prices for a hatchback or sedan; SUVs, bakkies and 7-seaters add 20%.'

# ───────────────────────── Tyres & fitment centre — Signature chooser ─────────────────────────
t = T('car-mechanics', 'mechanics-tyres-fitment', 'Tyres & fitment centre', 3,
      'Signature chooser: a tyre and fitment centre — “what does your car need?” beside the opening photo, tyres by size, '
      'alignment, batteries, shocks and exhausts while you wait, fleet accounts and a quote form that asks your tyre size.',
      '#0A0A0A', '#FACC15', 'athletic', 'square')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Tyres, alignment, batteries, shocks and exhausts in Polokwane — fitted while you wait, priced before we start.'
t.button = ('Get a tyre quote', '/quote')
t.sample('Tread Tyre & Fitment', 'Polokwane')
t.footer_contact = dict(address='41 Grobler Street, Polokwane', phone='015 000 0054', whatsapp='073 000 0054',
                        email='quotes@treadtyres.co.za', hours='Mon–Fri 07:30–17:30\nSat 07:30–14:00\nSun 09:00–13:00')
y_hero = t.img('hero', 'Loosening the wheel nuts to change a tyre', 'Changing a tyre (portrait)', 'black man changing car tire', 'circle-dot')
y_fit = t.img('fit', 'Fitting a new wheel and tightening the nuts', 'Fitting a wheel (landscape)', 'changing tire wheel wrench', 'circle-dot')
y_wrench = t.img('wrench', 'A wheel spanner on the nuts of an alloy wheel', 'Wheel nuts (landscape)', 'lug wrench alloy wheel', 'wrench')
y_kneel = t.img('kneel', 'A technician kneeling at the wheel', 'At the wheel (portrait)', 'man kneeling car wheel', 'circle-dot')
y_tools = t.img('tools', 'Tools ready beside the car', 'Tools (portrait)', 'car tools toolbox wheel', 'wrench')
y_side = t.img('side', 'Checking the tyre before fitting', 'Checking a tyre (portrait)', 'man checking car tyre', 'gauge')
y_team = t.img('team', 'Two technicians at a car on the forecourt', 'The forecourt (landscape)', 'men changing tire parking lot', 'users')
y_check = t.img('check', 'A final check before the car goes', 'Final check (portrait)', 'man checking car wheel', 'check')
y_wheel = t.img('wheel', 'A technician holding a new wheel', 'A new wheel (landscape)', 'mechanic hands wheel tyre', 'circle-dot')
y_machine = t.img('machine', 'A tyre on the changing machine', 'The tyre machine (portrait)', 'tyre changing machine', 'cog')
y_bay = t.img('bay', 'Fitting a tyre in the bay', 'In the bay (landscape)', 'mechanic changing tire indoors', 'warehouse')
y_van = t.img('van', 'Our mobile tyre van', 'The mobile van (portrait)', 'mobile tyre service truck', 'truck')
y_happy = t.img('happy', 'A driver smiling, ready to go', 'Ready to go (landscape)', 'smiling driver car window', 'smile')

NEEDS = ('New tyres', 'Puncture repair', 'Wheel alignment', 'Battery', 'Shocks', 'Exhaust')
t.page('home', 'Home', [
    sig(hero('chooser', 'Tyres fitted while you wait.', 'New and part-worn tyres in every size, with alignment, balancing, batteries, shocks and exhausts — priced before we start, done in about 45 minutes.',
             ('Get a tyre quote', '/quote'), ('Tyre prices', '/tyres'), [y_hero], facts=NEEDS),
        kicker='Tyres & fitment · Polokwane', factsLabel='What does your car need?'),
    marquee('brands', ['Budget', 'Mid-range', 'Premium', 'Run-flats', 'All-terrain', '4x4', 'Taxi', 'Truck']),
    sig(priced(t, 'home', 'tyres', 'Popular sizes', [
        ('175/65 R14', 'Polo Vivo, Etios, i10 — fitted and balanced.', '', 950, True),
        ('185/65 R15', 'Corolla, Polo, Yaris — fitted and balanced.', '', 1150, True),
        ('205/55 R16', 'Golf, Corolla Cross — fitted and balanced.', '', 1450, True),
        ('265/65 R17', 'Hilux, Fortuner — all-terrain, fitted.', '', 2650, True)], intro='Per tyre, mid-range brand. Budget and premium options for every size.'),
        layout='board', kicker='Tyre prices', ),
    sig(features('promise', 'Why Tread', [('clock', 'About 45 minutes', 'Four tyres, balanced and aligned.'), ('wallet', 'Price first', 'Every option on one quote.'),
                                          ('shield', 'Road-hazard cover', 'Free on premium tyres for a year.')]), layout='numbered', kicker='Our promise'),
    cards(t, 'home', 'services', 'More than tyres', 'While your car’s on the lift', [
        ('Wheel alignment', 'Computerised, with a printout.', y_bay, 350, '/services'),
        ('Batteries', 'Free test; supplied and fitted.', y_tools, 1350, '/services'),
        ('Shocks & exhausts', 'Checked free, quoted on the spot.', y_kneel, 1900, '/services'),
    ]),
    sig(image_text('alignment', 'Alignment pays for itself', 'Potholes knock your wheels out of line, and a car out of alignment wears through its tyres up to twice as fast. A computerised alignment takes twenty minutes and you get a before-and-after printout.', y_fit, side='left',
                   button=('Alignment & balancing', '/services')),
        layout='overlap', kicker='Save your tyres', image2=y_wrench['src'], image2Alt=y_wrench['alt']),
    stats('numbers', 'Since 2014', [('40,000+', 'tyres fitted'), ('45 min', 'average fitment'), ('7 days', 'a week'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Drivers say', [('In and out in forty minutes with four new tyres and an alignment.', 'Kagiso M.', 'Corolla, Bendor', 5),
                                        ('They showed me the bulge on my tyre before selling me anything.', 'Mpho R.', 'Polo, Westenburg', 5),
                                        ('Our taxis are back on the road the same morning.', 'Mr Sebola', 'Taxi owner, Seshego', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Where do I find my tyre size?', 'On the side of the tyre — three numbers like 185/65 R15.'),
                                 ('Do I need to book?', 'No. Drive in seven days a week; book online to skip the queue.'),
                                 ('Do you sell part-worn tyres?', 'Yes, checked and with at least 5 mm of tread.')]),
        layout='split', kicker='Good to know', intro='Sizes, booking and part-worns.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Tell us your tyre size — get a price in minutes.', 'On WhatsApp, with every option on one quote.', 'Get a tyre quote', '/quote'),
        layout='photo', kicker='Quote', image=y_happy['src'], imageAlt=y_happy['alt']),
], seo_title='Tyres and wheel alignment in Polokwane — Tread Tyre & Fitment', seo_description='Tyres fitted while you wait in Polokwane: every size, wheel alignment, balancing, batteries, shocks and exhausts. Prices before we start, open seven days.')


def ty_hero(heading, text, photo, button=('Get a tyre quote', '/quote')):
    return sig(hero('chooser', heading, text, button, ('Tyre prices', '/tyres'), images=[photo], facts=NEEDS), kicker='Tread Tyre & Fitment', factsLabel='What does your car need?')


t.page('tyres', 'Tyres', [
    ty_hero('Tyres', 'Budget, mid-range and premium in every size — fitted and balanced.', y_wheel),
    sig(priced(t, 'tyres', 'prices', 'Tyre prices', [
        ('175/65 R14', 'Budget R780 · mid-range R950 · premium R1,250.', '', 950, True),
        ('185/65 R15', 'Budget R890 · mid-range R1,150 · premium R1,450.', '', 1150, True),
        ('195/65 R15', 'Budget R950 · mid-range R1,250 · premium R1,550.', '', 1250, True),
        ('205/55 R16', 'Budget R1,150 · mid-range R1,450 · premium R1,900.', '', 1450, True),
        ('265/65 R17', 'All-terrain, for bakkies and SUVs.', '', 2650, True),
        ('195 R15C', 'Taxi and light-delivery tyres.', '', 1350, True)], intro='Per tyre, fitted, balanced and with a new valve.'), layout='menu', kicker='Prices'),
    text('size', 'Reading your tyre size', 'Look on the side of your tyre for something like 185/65 R15 88H. The first number is the width in millimetres, the second the height as a percentage of the width, and R15 is the rim size. Send us a photo of it and we’ll do the rest.'),
])

t.page('services', 'Services', [
    ty_hero('Alignment, batteries & more', 'Everything under the car, while you wait.', y_bay),
    sig(priced(t, 'services', 'prices', 'Service prices', [
        ('Wheel alignment', 'Computerised, front axle.', '20 min', 350, False),
        ('Balancing', 'Per wheel.', '10 min', 80, False),
        ('Puncture repair', 'Plug and patch, from the inside.', '15 min', 150, False),
        ('Battery', 'Supplied and fitted, free test.', '15 min', 1350, True),
        ('Shocks', 'Per pair, fitted.', '1 hr', 1900, True),
        ('Exhaust', 'Repairs and replacements.', '1 hr', 650, True)]), layout='columns', kicker='Prices'),
    steps('visit', 'Your visit', [('Drive in', 'Or book online to skip the queue.'), ('Free check', 'Tyres, battery and shocks.'),
                                  ('Quote', 'Every option, on one page.'), ('Go', 'In about 45 minutes.')]),
])

t.page('fleet', 'Fleet & taxi', [
    ty_hero('Fleet & taxi accounts', 'Taxis, delivery vans and bakkies — priority bays and monthly invoices.', y_team, ('Ask about an account', '/quote')),
    sig(offers(t, 'fleet', 'plans', 'Accounts', [
        ('Taxi owners', ['Early-morning priority', 'Taxi-rated tyres in stock', 'Pay weekly'], 0, True, 'Ask about it', '/quote'),
        ('Business fleet', ['Monthly invoice', 'Tyre records per vehicle', 'Mobile van to your depot'], 0, False, 'Ask about it', '/quote')])),
    sig(image_text('van', 'Our van comes to your depot', 'For fleets of five or more, our mobile tyre van fits tyres at your depot after hours, so no vehicle misses a shift.', y_van, side='right'),
        layout='overlap', kicker='Mobile fitment', image2=y_machine['src'], image2Alt=y_machine['alt']),
])

t.page('about', 'About', [
    ty_hero('About Tread', 'A Polokwane tyre centre, open seven days since 2014.', y_check),
    statement('story', 'Our story', 'I sold tyres from the back of a bakkie in Seshego before we opened on Grobler Street. The rule hasn’t changed: show the customer the tyre, tell them the truth, and get them back on the road fast.',
              signature='Lesiba Mathebula, owner'),
    gallery('centre', 'The centre', [y_bay, y_machine, y_team, y_wheel, y_side, y_check]),
])

t.page('care', 'Tyre care', [
    ty_hero('Tyre care', 'Five minutes a month that make your tyres last years longer.', y_side),
    sig(features('tips', 'Look after your tyres', [('calendar', 'Check pressures monthly', 'Cold, at the numbers on the driver’s door pillar.'),
                                                   ('eye', 'Watch the tread', 'The legal minimum is 1 mm; we replace at 3 mm.'),
                                                   ('car', 'Rotate every 10,000 km', 'Free with any alignment.')]), layout='numbered', kicker='Care'),
    text('potholes', 'After a pothole', 'Look for bulges on the sidewall and listen for a new vibration at speed. A bulge means the tyre’s structure is damaged and it can fail without warning — come in and we’ll check it free of charge.'),
])

t.page('faqs', 'FAQs', [
    ty_hero('FAQs', 'Sizes, part-worns, punctures and guarantees.', y_side),
    faq('faq', 'Questions', [('Where’s my tyre size?', 'On the side of the tyre.'), ('Do I need to book?', 'No — but booking skips the queue.'),
                             ('Do you sell part-worn tyres?', 'Yes, with at least 5 mm of tread.'), ('Can every puncture be repaired?', 'Not in the sidewall — we’ll show you.'),
                             ('Is there a guarantee?', 'Manufacturer guarantee, plus road-hazard cover on premium tyres.'), ('How can I pay?', 'Card, cash, EFT or SnapScan.')]),
])

t.page('quote', 'Tyre quote', [
    quote('Get a tyre quote', 'Send your tyre size (it’s on the side of the tyre) — we’ll reply with every option.', ['Tyres', 'Alignment', 'Battery', 'Shocks', 'Exhaust', 'Fleet account'],
          questions=[('Tyre size (e.g. 185/65 R15)', 'short', [], False), ('How many?', 'choice', ['1', '2', '3', '4'], False), ('Make and model', 'short', [], False)],
          details='Anything else?', submit='Get my quote'),
    reach(t, 'quote', 'Talk to us', 'Open seven days.', '41 Grobler Street, Polokwane', '073 000 0054'),
    open_hours(t, 'quote', [('07:30', '17:30')] * 5 + [('07:30', '14:00'), ('09:00', '13:00')]),
], menu=False)
menu_items(t, [('Tyres', 'tyres'), ('Services', 'services'), ('Fleet & taxi', 'fleet'), ('Tyre care', 'care'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Tyre quote', 'quote')])
t.write()

# ───────────────────────── Detailing studio — Signature editorial ─────────────────────────
t = T('car-wash', 'carwash-detailing', 'Detailing studio', 2,
      'Signature editorial: a detailing studio — quiet, dark and precise, paint correction, ceramic coating, PPF and interior detailing, '
      'packages, the process, aftercare and a booking calendar.',
      '#0C0A09', '#C0A062', 'couture', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Paint correction, ceramic coating, paint protection film and interior detailing in Umhlanga — by appointment, one car at a time.'
t.button = ('Book a consultation', '/booking')
t.sample('Obsidian Detailing Studio', 'Umhlanga')
t.footer_contact = dict(address='Unit 3, 12 Palm Boulevard, Umhlanga Ridge', phone='031 000 0254', whatsapp='076 000 0054',
                        email='studio@obsidiandetailing.co.za', hours='Tue–Sat 08:00–17:00\nBy appointment')
s_hero = t.img('hero', 'A detailer working foam into the paint by hand', 'The detailer at work (landscape)', 'black man detailing car foam', 'sparkles')
s_cabin = t.img('cabin', 'Cleaning the steering wheel and dashboard', 'The cabin (landscape)', 'detailing car interior steering', 'car')
s_seats = t.img('seats', 'Detailing the seats and centre console', 'Interior detail (landscape)', 'car interior detailing seats', 'car')
s_wipe = t.img('wipe', 'Wiping down the door cards', 'Door cards (landscape)', 'detailer cleaning car door interior', 'sparkles')
s_floor = t.img('floor', 'Cleaning the footwell by hand', 'Footwells (landscape)', 'detailer cleaning car footwell', 'car')
s_door = t.img('door', 'Cleaning around the door seals', 'Door seals (landscape)', 'detailer car door seals', 'sparkles')
s_polish = t.img('polish', 'Kneeling to polish the lower door', 'Polishing (landscape)', 'detailer polishing car door', 'sparkles')
s_wheel = t.img('wheel', 'A soft brush working into a wheel', 'Wheels (landscape)', 'detailing brush car wheel', 'circle-dot')
s_foam = t.img('foam', 'Hand-washing a foamed car with a mitt', 'The hand wash (landscape)', 'hand wash car foam mitt', 'droplets')
s_bottle = t.img('bottle', 'A foam sprayer ready in the bay', 'Products (portrait)', 'detailing foam sprayer', 'spray-can')
s_lamp = t.img('lamp', 'A rear light glowing under the studio lights', 'The finish (portrait)', 'car tail light studio', 'sparkles')
s_bay = t.img('bay', 'A finished car under the studio lights', 'The studio (landscape)', 'car detailing studio bay', 'warehouse')
s_glass = t.img('glass', 'Water beading on coated glass', 'Coated glass (portrait)', 'car glass water beading', 'droplets')
s_kit = t.img('kit', 'Polishing pads and products laid out', 'The kit (portrait)', 'car detailing products pads', 'spray-can')
s_buff = t.img('buff', 'Buffing the paint with a microfibre cloth', 'The final wipe (landscape)', 'polishing car microfibre', 'sparkles')

t.page('home', 'Home', [
    sig(hero('editorial', 'Better than the day you bought it.', 'Paint correction, ceramic coating, paint protection film and interior detailing — by appointment, one car at a time, in a studio lit to show every swirl.',
             ('Book a consultation', '/booking'), ('Packages', '/packages'), [s_hero], facts=('Ceramic coatings from R6,500', 'Up to 5 years’ protection', 'One car at a time')),
        kicker='Detailing studio · Umhlanga'),
    statement('intro', 'The studio', 'Most car washes put swirls into paint. We take them out. Every car is inspected under studio light, measured with a paint-depth gauge and corrected by hand before it’s protected.',
              signature='Siyabonga Ngcobo, master detailer'),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Enhancement', ['Decontamination wash', 'Single-stage polish', '6-month sealant'], 2800, False, 'Book', '/booking'),
        ('Correction & ceramic', ['Two-stage paint correction', '3-year ceramic coating', 'Wheels and glass coated'], 9500, True, 'Book', '/booking'),
        ('Interior detail', ['Steam-cleaned seats and carpets', 'Leather cleaned and conditioned', 'Odour treatment'], 1900, False, 'Book', '/booking')])),
    sig(image_text('process', 'Corrected by hand, protected for years', 'We decontaminate the paint, measure it, then machine-polish in stages until the swirls and scratches are gone. A ceramic coating then bonds to the clear coat: deeper gloss, water that beads straight off, and dirt that washes away with a hose.', s_polish, side='left',
                   button=('The process', '/process')),
        layout='overlap', kicker='The process', image2=s_wheel['src'], image2Alt=s_wheel['alt']),
    sig(features('promise', 'The Obsidian standard', [('eye', 'Inspected under light', 'Every panel, before and after.'), ('award', 'Certified coatings', 'Applied by accredited installers.'),
                                                       ('shield', 'Warranty registered', 'Coatings registered against your VIN.')]), layout='numbered', kicker='Standards'),
    sig(gallery('work', 'Recent work', [s_foam, s_cabin, s_lamp, s_seats, s_bay, s_glass]), layout='editorial', kicker='The work', linkLabel='Gallery', linkHref='/gallery'),
    stats('numbers', 'The studio', [('1,200+', 'cars detailed'), ('1', 'car at a time'), ('5 yrs', 'longest coating warranty'), ('5.0', 'average Google rating')]),
    sig(said(t, 'home', 'Clients say', [('Eight years old and the paint looks deeper than when it left the showroom.', 'Dr Naidoo', 'Correction & ceramic, Mercedes', 5),
                                        ('They found and fixed things I didn’t know were there — and explained every step.', 'Lindiwe Z.', 'Enhancement, Range Rover', 5),
                                        ('The interior smells new again. Worth every rand.', 'Craig M.', 'Interior detail, Fortuner', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('How long does a ceramic coating last?', 'Two to five years depending on the coating, with a yearly inspection.'),
                                 ('How long do you keep the car?', 'One day for an enhancement, two to three for correction and ceramic.'),
                                 ('Can I wash it myself afterwards?', 'Yes — we show you how, and give you a pH-neutral shampoo.')]),
        layout='split', kicker='Good to know', intro='Coatings, timing and aftercare.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Bring your car for a paint inspection.', 'Twenty minutes under studio light, free of charge.', 'Book a consultation', '/booking'),
        layout='photo', kicker='Consultation', image=s_bay['src'], imageAlt=s_bay['alt']),
], seo_title='Ceramic coating and paint correction in Umhlanga — Obsidian Detailing', seo_description='Detailing studio in Umhlanga: paint correction, ceramic coatings, paint protection film and interior detailing. By appointment, one car at a time.')


def sd_hero(heading, text, photo, button=('Book a consultation', '/booking')):
    return sig(hero('editorial', heading, text, button, images=[photo]), kicker='Obsidian Detailing Studio')


t.page('packages', 'Packages', [
    sd_hero('Packages', 'From a one-day enhancement to a full correction and coating.', s_foam),
    sig(priced(t, 'packages', 'prices', 'Detailing menu', [
        ('Enhancement detail', 'Decontamination, single-stage polish, sealant.', '1 day', 2800, True),
        ('Paint correction', 'Two-stage machine polish.', '2 days', 5500, True),
        ('Ceramic coating', '3-year coating, with an enhancement.', '2 days', 6500, True),
        ('Correction & ceramic', 'Two-stage correction, 5-year coating.', '3 days', 12500, True),
        ('PPF — front end', 'Bonnet, bumper, mirrors and lights.', '2 days', 14500, True),
        ('Interior detail', 'Steam, extraction and leather care.', '1 day', 1900, True)], intro=SIZES), layout='menu', kicker='Prices'),
    text('choose', 'Which package?', 'If your paint has swirls you can see in sunlight, start with a correction. If it’s new or already corrected, a coating locks in the gloss. Driving the N2 every day? Paint protection film on the front stops stone chips before they happen.'),
])

t.page('ceramic', 'Ceramic & PPF', [
    sd_hero('Ceramic coating & PPF', 'Gloss you can see, protection you can’t.', s_glass),
    sig(features('compare', 'Coating or film?', [('droplets', 'Ceramic coating', 'Gloss, water-beading and easy washing; 2–5 years.'),
                                                  ('shield', 'Paint protection film', 'A clear, self-healing film that stops stone chips.'),
                                                  ('star', 'Both together', 'Film on the front, coating everywhere.')]), layout='numbered', kicker='Protection'),
    sig(image_text('glass', 'Glass, wheels and trim too', 'Coated glass sheds rain at speed; coated wheels lose brake dust with a rinse; coated trim stays black instead of fading grey.', s_lamp, side='right'),
        layout='overlap', kicker='Everything coated', image2=s_kit['src'], image2Alt=s_kit['alt']),
])

t.page('interior', 'Interior', [
    sd_hero('Interior detailing', 'Seats, carpets, leather and headlining — cleaned, not just covered up.', s_cabin),
    gallery('inside', 'Inside the car', [s_cabin, s_seats, s_wipe, s_floor, s_door, s_bottle]),
    text('how', 'How we do it', 'We steam and extract fabric, clean leather with a pH-balanced cleaner and condition it, detail every vent and seam by brush, and treat odours at the source rather than masking them.'),
])

t.page('process', 'The process', [
    sd_hero('The process', 'Inspect, decontaminate, correct, protect.', s_polish),
    steps('steps', 'Step by step', [('Inspect', 'Under studio light, with a paint-depth gauge.'), ('Decontaminate', 'Foam, hand wash, iron and tar removal, clay.'),
                                    ('Correct', 'Machine polishing in stages.'), ('Protect', 'Coating or film, then cured overnight.')]),
    text('aftercare', 'Aftercare', 'Wait a week before the first wash. Then use two buckets, a pH-neutral shampoo and a clean mitt — we’ll give you all three. Come back once a year for a free inspection and top-up to keep your warranty valid.'),
])

t.page('gallery', 'Gallery', [
    sd_hero('Gallery', 'Recent cars from the studio.', s_bay),
    gallery('work', 'Recent work', [s_foam, s_lamp, s_bay, s_glass, s_wheel, s_cabin, s_polish, s_buff]),
])

t.page('about', 'About', [
    sd_hero('About the studio', 'One detailer’s obsession, now a studio of four.', s_buff),
    statement('story', 'Our story', 'I learnt to polish on my uncle’s taxi. Twelve years and every certification later, the idea is the same: take your time, measure everything, and hand back a car the owner falls in love with again.',
              signature='Siyabonga Ngcobo, founder'),
    accreditations('Certified', [('Certified installer', 'Ceramic coatings'), ('PPF installer', 'Paint protection film'), ('IDA', 'International Detailing Association member')]),
])

t.page('faqs', 'FAQs', [
    sd_hero('FAQs', 'Coatings, film, timing and aftercare.', s_kit),
    faq('faq', 'Questions', [('How long does a coating last?', 'Two to five years.'), ('How long do you keep my car?', 'One to three days.'),
                             ('Do you collect?', 'Yes, within Umhlanga and Ballito.'), ('Can a coating fix scratches?', 'No — correction first, then coating.'),
                             ('Is there a warranty?', 'Yes, registered against your VIN.'), ('How do I pay?', 'A deposit to book, the rest on collection.')]),
])

t.page('booking', 'Book', [
    book('Book a consultation', 'A free twenty-minute paint inspection — choose a time.'),
    reach(t, 'booking', 'The studio', 'By appointment only.', 'Unit 3, 12 Palm Boulevard, Umhlanga Ridge', '076 000 0054'),
], menu=False)
menu_items(t, [('Packages', 'packages'), ('Ceramic & PPF', 'ceramic'), ('Interior', 'interior'), ('The process', 'process'), ('Gallery', 'gallery'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Mobile car wash — Signature bleed ─────────────────────────
t = T('car-wash', 'carwash-mobile', 'Mobile car wash', 3,
      'Signature bleed: a mobile car wash — a full-bleed photo of a car being washed at home, washes by car size, '
      'waterless and eco washes, office-park plans, the areas we cover and a booking form with your address.',
      '#15803D', '#0EA5E9', 'clean', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'We wash your car at home or at the office in Midrand, Fourways and Centurion — using about 5 litres of water, and nothing that harms your garden.'
t.button = ('Book a wash', '/booking')
t.sample('Splash & Go Mobile Wash', 'Midrand')
t.footer_contact = dict(address='Serving Midrand, Fourways and Centurion', phone='010 000 0054', whatsapp='078 000 0054',
                        email='bookings@splashandgo.co.za', hours='Mon–Sat 07:00–18:00\nSun 08:00–14:00')
m_hero = t.img('hero', 'A car being rinsed on a sunny lawn', 'A wash at home (landscape)', 'washing car garden hose sunny', 'droplets')
m_hose = t.img('hose', 'A gentle rinse along the side of the car', 'The rinse (landscape)', 'hose rinsing car door', 'droplets')
m_lawn = t.img('lawn', 'A car parked on the grass, being washed', 'At your home (portrait)', 'car washing garden', 'home')
m_mitt = t.img('mitt', 'Washing a window with a soapy mitt', 'Hand wash (landscape)', 'washing car window sponge', 'hand')
m_grille = t.img('grille', 'Washing the grille by hand', 'The front (landscape)', 'washing car grille sponge', 'car-front')
m_window = t.img('window', 'Cleaning the side window', 'Windows (portrait)', 'washing car window hand', 'sparkles')
m_wheel = t.img('wheel', 'Washing an alloy wheel by hand', 'Wheels (landscape)', 'washing car wheel sponge', 'circle-dot')
m_rim = t.img('rim', 'Cleaning a wheel on the grass', 'Wheels (portrait)', 'cleaning car wheel grass', 'circle-dot')
m_mirror = t.img('mirror', 'A freshly rinsed side mirror', 'The finish (landscape)', 'wet car side mirror', 'sparkles')
m_inside = t.img('inside', 'Washing a window from the inside', 'Inside the car (landscape)', 'cleaning car window inside', 'car')
m_drops = t.img('drops', 'Water running off a clean car', 'Clean and wet (landscape)', 'water drops car paint', 'droplets')
m_wagon = t.img('wagon', 'A clean car on the driveway', 'Done (landscape)', 'clean car driveway', 'car')
m_vacuum = t.img('vacuum', 'Cleaning the windscreen from inside', 'Inside the glass (landscape)', 'cleaning car windscreen inside', 'sparkles')

AREAS = ['Midrand', 'Kyalami', 'Fourways', 'Lonehill', 'Centurion', 'Irene', 'Waterfall', 'Sunninghill']
t.page('home', 'Home', [
    sig(hero('bleed', 'We wash it where you park it.', 'At home, at the office or at the gym — a hand wash and vacuum using about 5 litres of water and biodegradable products that are kind to your garden and your paint.',
             ('Book a wash', '/booking'), ('Prices', '/prices'), [m_hero], facts=('Wash & vac from R180', 'About 5 litres of water', 'Midrand, Fourways & Centurion')),
        kicker='Mobile car wash · Midrand'),
    marquee('where', AREAS),
    sig(priced(t, 'home', 'prices', 'Washes', [
        ('Waterless wash', 'Outside, by hand, almost no water.', '30 min', 180, False),
        ('Wash & vac', 'Outside wash, vacuum, windows and dashboard.', '45 min', 250, False),
        ('Mini valet', 'Wash & vac plus tyre shine and wax.', '1 hr 15', 420, False),
        ('Full valet', 'Seats shampooed, inside and out.', '3 hrs', 850, True)], intro=SIZES), layout='columns', kicker='Prices'),
    sig(features('green', 'Clean car, clean conscience', [('droplets', 'About 5 litres', 'Instead of 150 at a hose-and-bucket wash.'), ('leaf', 'Biodegradable', 'Safe on paving, grass and gardens.'),
                                                           ('car', 'No driving', 'We come to you — no queue, no fuel.')]), layout='numbered', kicker='Eco wash'),
    steps('how', 'How it works', [('Book', 'Pick a time and tell us where the car is.'), ('We arrive', 'With everything we need — no water or power from you.'),
                                  ('We wash', 'By hand, while you work, shop or relax.'), ('Pay', 'Card, EFT or SnapScan when we’re done.')]),
    sig(image_text('office', 'Your car, washed while you work', 'Office parks book us for a weekly wash day: staff book their slot online, we wash in the parking lot, and everyone drives home in a clean car. The company pays nothing — or treats the team.', m_inside, side='right',
                   button=('Office-park plans', '/office')),
        layout='overlap', kicker='At the office', image2=m_mitt['src'], image2Alt=m_mitt['alt']),
    stats('numbers', 'So far', [('9,000+', 'washes at home and work'), ('5 L', 'water per wash'), ('14', 'office parks every week'), ('4.9', 'average Google rating')]),
    sig(offers(t, 'home', 'plans', 'Monthly plans', [
        ('Every fortnight', ['Two wash & vacs a month', 'Same day, same time', 'Skip a wash any time'], 440, False, 'Start a plan', '/booking'),
        ('Every week', ['Four wash & vacs a month', 'A free mini valet every quarter', 'Priority slots'], 820, True, 'Start a plan', '/booking')])),
    sig(said(t, 'home', 'Customers say', [('They wash my car in the office parking every Wednesday. I forget I ever went to a car wash.', 'Zinhle D.', 'Waterfall office park', 5),
                                          ('No water mess on my paving and the car looks great.', 'Johan K.', 'Kyalami', 5),
                                          ('On time, polite and they fold the mats back in perfectly.', 'Fatima A.', 'Centurion', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('washes', 'On the driveway', [m_grille, m_wheel, m_window, m_mirror, m_drops, m_wagon]), layout='strip', kicker='Our work'),
    sig(cta('book', 'Book a wash at your door.', 'Choose a time — we confirm on WhatsApp.', 'Book a wash', '/booking'),
        layout='photo', kicker='Booking', image=m_lawn['src'], imageAlt=m_lawn['alt']),
], seo_title='Mobile car wash in Midrand, Fourways and Centurion — Splash & Go', seo_description='Mobile car wash at your home or office in Midrand, Fourways and Centurion: waterless washes, wash & vac, valets and monthly plans, using about 5 litres of water.')


def mw_hero(heading, text, photo, button=('Book a wash', '/booking')):
    return sig(hero('bleed', heading, text, button, images=[photo], facts=('Wash & vac from R180', 'About 5 litres of water', 'Midrand, Fourways & Centurion')), kicker='Splash & Go Mobile Wash')


t.page('prices', 'Prices', [
    mw_hero('Prices', 'Every wash, for every size of car.', m_hose),
    sig(priced(t, 'prices', 'prices', 'Washes & valets', [
        ('Waterless wash', 'Outside only.', '30 min', 180, False), ('Wash & vac', 'Outside, vacuum, windows, dashboard.', '45 min', 250, False),
        ('Mini valet', 'Plus tyre shine and wax.', '1 hr 15', 420, False), ('Full valet', 'Seats shampooed.', '3 hrs', 850, True),
        ('Seat shampoo', 'Fabric seats, all rows.', '1 hr', 380, True), ('Engine bay', 'Dry-cleaned and dressed.', '30 min', 200, False)], intro=SIZES),
        layout='menu', kicker='Prices'),
    text('callout', 'Call-out', 'There’s no call-out fee in our areas for one car. Outside them, it’s R60 — or free if we wash two or more cars at the same address.'),
])

t.page('eco', 'Eco wash', [
    mw_hero('The eco wash', 'About 5 litres of water — and nothing that harms your garden.', m_drops),
    sig(features('how', 'How we use so little water', [('droplets', 'Rinseless products', 'Lift dirt into the mitt, not into the drain.'),
                                                       ('leaf', 'Plant-based', 'Biodegradable shampoos and dressings.'), ('sparkles', 'Microfibre', 'Dozens of clean cloths per car, washed after every day.')]),
        layout='numbered', kicker='Eco'),
    text('safe', 'Is it safe for my paint?', 'Yes. Rinseless products encapsulate the dirt so it lifts away in a soft microfibre rather than being dragged across the paint. For very muddy cars, we pre-rinse with a pump sprayer — still under ten litres.'),
])

t.page('office', 'Office parks', [
    mw_hero('Office-park washes', 'A weekly wash day in your parking lot — staff book their own slots.', m_inside, ('Ask about your office', '/booking')),
    sig(offers(t, 'office', 'plans', 'For offices', [
        ('Staff wash day', ['Weekly, same day', 'Staff book and pay online', 'No cost to the company'], 0, True, 'Ask us', '/booking'),
        ('Company fleet', ['Pool cars and bakkies', 'Monthly invoice', 'Washed in the parking'], 0, False, 'Ask us', '/booking')])),
    text('how', 'What we need from you', 'Just permission from the building manager and a parking bay to set up in. We bring our own water, power and products, and we leave the parking exactly as we found it.'),
])

t.page('areas', 'Areas', [
    mw_hero('Where we wash', 'Midrand, Fourways and Centurion — and nearby.', m_wagon),
    where(t, 'areas', 'Areas we cover', 'No call-out fee in these areas.', AREAS, note='Elsewhere? Ask us — a small call-out fee may apply.'),
])

t.page('about', 'About', [
    mw_hero('About Splash & Go', 'Started with a bucket and a bakkie in 2019.', m_lawn),
    statement('story', 'Our story', 'During the drought I couldn’t bear watching car washes run hoses all day. So I learnt to wash a car properly with a bucket of water, bought a bakkie and started knocking on doors in Midrand. Now there are eight of us.',
              signature='Palesa Mokoena, founder'),
    gallery('team', 'On the job', [m_grille, m_wheel, m_rim, m_vacuum, m_window, m_mirror]),
])

t.page('faqs', 'FAQs', [
    mw_hero('FAQs', 'Water, power, weather and payments.', m_mirror),
    faq('faq', 'Questions', [('Do you need my water or power?', 'No — we bring everything.'), ('Do I need to be home?', 'No, just leave the car unlocked or the keys with someone.'),
                             ('What if it rains?', 'We’ll move your wash to the next dry day.'), ('Is it safe on my paving?', 'Yes, our products are biodegradable.'),
                             ('How do I pay?', 'Card, EFT or SnapScan.'), ('Can I cancel?', 'Free up to two hours before.')]),
])

t.page('booking', 'Book', [
    quote('Book a wash', 'Tell us where the car will be — we confirm the time on WhatsApp.', ['Waterless wash', 'Wash & vac', 'Mini valet', 'Full valet', 'Monthly plan', 'Office park'],
          questions=[('Address or office park', 'short', [], True), ('Car make and model', 'short', [], False), ('Preferred day', 'date', [], False),
                     ('Time of day', 'choice', ['Morning', 'Midday', 'Afternoon'], False)], details='Anything we should know? Gate codes, parking bay…', submit='Book my wash'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp for same-day washes.', 'Serving Midrand, Fourways and Centurion', '078 000 0054'),
], menu=False)
menu_items(t, [('Prices', 'prices'), ('Eco wash', 'eco'), ('Office parks', 'office'), ('Areas', 'areas'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
