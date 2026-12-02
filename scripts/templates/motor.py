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

# ───────────────────────── Workshop & service centre — Signature job card (ledger) ─────────────────────────
t = T('car-mechanics', 'mechanics-workshop', 'Workshop & service centre', 1,
      'Signature job card: a service workshop — the price of a service, the guarantee and the turnaround on a job card beside the photo, '
      'services and repairs, diagnostics, fleet accounts and a booking form that asks for your car.',
      '#B45309', '#F59E0B', 'technical', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Services, repairs and diagnostics for every make — fixed quotes before we start, a 12-month guarantee on our work and your car back the same day for most services.'
t.button = ('Book a service', '/booking')
t.sample('Mokoena Motor Works', 'Germiston')
t.footer_contact = dict(address='22 Victoria Street, Germiston', phone='011 000 0054', whatsapp='071 000 0054',
                        email='workshop@mokoenamotors.co.za', hours='Mon–Fri 07:30–17:30\nSat 08:00–13:00')
w_hero = t.img('hero', 'Our technician tightening a part on the bench', 'A mechanic at work (portrait)', 'african mechanic workshop', 'wrench')
w_pair = t.img('pair', 'Two technicians working on an engine together', 'Two mechanics (landscape)', 'two african mechanics engine', 'users')
w_engine = t.img('engine', 'Hands checking hoses on an engine', 'Engine work (landscape)', 'mechanic hands engine', 'cog')
w_engine2 = t.img('engine2', 'Tightening a bolt in the engine bay', 'Under the bonnet (portrait)', 'mechanic engine bay close up', 'wrench')
w_bay = t.img('bay', 'A technician working on a car in the workshop', 'In the bay (portrait)', 'black mechanic garage', 'car')
w_under = t.img('under', 'Working on the underside of a car on the lift', 'Under the car (landscape)', 'mechanic under car wrench', 'wrench')
w_floor = t.img('floor', 'The workshop floor with lifts and tool boards', 'The workshop (landscape)', 'auto workshop lifts tools', 'warehouse')
w_front = t.img('front', 'The workshop entrance from the street', 'Our workshop (portrait)', 'garage entrance street', 'warehouse')
w_team = t.img('team', 'The workshop team in their overalls', 'The team (landscape)', 'african mechanics team overalls', 'users')
w_happy = t.img('happy', 'A happy customer giving a thumbs up from the driver’s seat', 'A happy customer (landscape)', 'happy driver thumbs up', 'smile')
w_keys = t.img('keys', 'Handing back the keys after a service', 'Keys handed back (landscape)', 'car key handover', 'key')

FACTS_W = ('Minor service from R1,450', '12-month guarantee on our work', 'Most services same day')
t.page('home', 'Home', [
    promo('promo', 'Winter check: free battery and brake test with every service this month.', 'Book a service', '/booking'),
    sig(hero('ledger', 'Your car, fixed honestly.', 'Services, repairs and diagnostics for every make — a fixed quote before we touch a spanner, photos of anything that needs replacing, and your car back the same day for most services.',
             ('Book a service', '/booking'), ('See service prices', '/services'), [w_hero], facts=FACTS_W),
        kicker='Workshop · Germiston'),
    marquee('makes', ['Toyota', 'VW', 'Nissan', 'Ford', 'Hyundai', 'Isuzu', 'Suzuki', 'Kia', 'Renault', 'Mahindra']),
    cards(t, 'home', 'services', 'What we do', 'Everything your car needs, under one roof', [
        ('Services', 'Minor and major, to manufacturer schedule.', w_engine, 1450, '/services'),
        ('Repairs', 'Brakes, clutches, suspension, cooling and more.', w_under, 650, '/repairs'),
        ('Diagnostics', 'A computer scan and a plain-English report.', w_engine2, 450, '/diagnostics'),
    ], intro='Prices are a guide for a hatchback or sedan, including labour; parts are quoted before we start.'),
    sig(features('promise', 'How we work', [('wallet', 'A quote first', 'In writing, before any work starts — no surprises.'),
                                            ('camera', 'Photos of every part', 'Sent on WhatsApp before we replace anything.'),
                                            ('shield', '12-month guarantee', 'On parts and labour, nationwide.')]), layout='numbered', kicker='Our promise'),
    sig(image_text('why', 'Your service stamp stays valid', 'We service to the manufacturer’s schedule with OEM-quality parts and stamp your book, so your warranty and resale value are protected — at independent-workshop prices. We’re RMI accredited and our technicians are qualified on petrol and diesel.', w_bay, side='left',
                   button=('About the workshop', '/about')),
        layout='overlap', kicker='Dealer quality', image2=w_pair['src'], image2Alt=w_pair['alt']),
    stats('numbers', 'Since 2006', [('18,000+', 'cars serviced'), ('9', 'qualified technicians'), ('12 mo', 'guarantee on our work'), ('4.8', 'average Google rating')]),
    sig(said(t, 'home', 'Drivers say', [('They sent me a photo of my worn brake pads before replacing them. That’s why I keep coming back.', 'Nomvula K.', 'Polo Vivo, Primrose', 5),
                                        ('Quote was R3,200, invoice was R3,200. Car was ready by four.', 'Pieter V.', 'Hilux, Bedfordview', 5),
                                        ('They look after our six delivery bakkies and we’ve never missed a delivery day.', 'Lerato M.', 'Fleet client, Germiston', 5)]),
        layout='spotlight', kicker='Reviews'),
    sig(gallery('workshop', 'Inside the workshop', [w_floor, w_pair, w_engine, w_under, w_team, w_front]), layout='strip', kicker='The workshop'),
    sig(faq('faq', 'Questions', [('Will a service here keep my warranty?', 'Yes — we use OEM-quality parts, follow the manufacturer’s schedule and stamp your book.'),
                                 ('Can I wait for my car?', 'For a minor service, yes: there’s Wi-Fi and coffee. Most cars are ready the same day.'),
                                 ('Do you fetch and deliver?', 'Free within 10 km of the workshop for services over R2,000.')]),
        layout='split', kicker='Good to know', intro='Warranty, waiting and collection.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Book your service today.', 'Choose a day; we’ll confirm on WhatsApp within the hour.', 'Book a service', '/booking'),
        layout='photo', kicker='Booking', image=w_keys['src'], imageAlt=w_keys['alt']),
], seo_title='Car service and repairs in Germiston — Mokoena Motor Works', seo_description='RMI-accredited workshop in Germiston: services that keep your warranty, brakes, clutches, diagnostics and fleet accounts. Fixed quotes and a 12-month guarantee.')


def ws_hero(heading, text, photo, button=('Book a service', '/booking')):
    return sig(hero('ledger', heading, text, button, images=[photo], facts=FACTS_W), kicker='Mokoena Motor Works')


t.page('services', 'Services', [
    ws_hero('Services', 'Minor and major services to the manufacturer’s schedule — book stamped, warranty kept.', w_engine),
    sig(priced(t, 'services', 'prices', 'Service prices', [
        ('Minor service', 'Oil, filter, plugs check, 30-point inspection.', '2 hrs', 1450, True),
        ('Major service', 'Minor service plus air, fuel and cabin filters, plugs.', '4 hrs', 2950, True),
        ('Diesel service', 'For bakkies and SUVs, with fuel filter.', '4 hrs', 3400, True),
        ('Timing belt & water pump', 'Most four-cylinder engines.', '1 day', 4800, True),
        ('Brake fluid flush', 'Every two years, or 40,000 km.', '45 min', 550, False),
        ('Aircon regas', 'Leak test and regas.', '1 hr', 850, False)], intro=SIZES), layout='board', kicker='Price list'),
    steps('visit', 'Your service, step by step', [('Book', 'Online or on WhatsApp.'), ('Check-in', 'We note the mileage and your concerns.'),
                                                  ('Quote', 'Anything extra is photographed and quoted first.'), ('Collect', 'Book stamped, car washed.')]),
])

t.page('repairs', 'Repairs', [
    ws_hero('Repairs', 'Brakes, clutches, suspension, cooling and exhausts — quoted before we start.', w_under),
    sig(priced(t, 'repairs', 'prices', 'Common repairs', [
        ('Front brake pads', 'Pads fitted, discs checked.', '1 hr', 650, True),
        ('Brake pads & discs', 'Front axle.', '2 hrs', 1950, True),
        ('Clutch kit', 'Supplied and fitted, most hatchbacks.', '1 day', 4500, True),
        ('Shocks', 'Per pair, fitted.', '2 hrs', 1900, True),
        ('Radiator', 'Supplied and fitted, with coolant.', '3 hrs', 2400, True),
        ('CV joint', 'Per side.', '2 hrs', 1250, True)], intro=SIZES), layout='columns', kicker='Price guide'),
    text('parts', 'Your choice of parts', 'We quote two options where we can — original parts, and quality pattern parts with the same guarantee — and we give you the old parts back in a box if you’d like to see them.'),
])

t.page('diagnostics', 'Diagnostics', [
    ws_hero('Diagnostics', 'A warning light on? We scan, test and explain — in plain English.', w_engine2),
    sig(features('scan', 'What a diagnostic includes', [('eye', 'Computer scan', 'Every module, with fault codes saved.'), ('car', 'Road test', 'With a technician, to hear what you hear.'),
                                                       ('message', 'A written report', 'What’s urgent, what can wait, and what it costs.')]), layout='numbered', kicker='R450, credited to the repair'),
    text('lights', 'Common warning lights', 'Check engine, ABS, airbag, battery and oil-pressure lights all have different causes and some mean stop now. If the oil or temperature light comes on, pull over safely and call us — we’ll arrange a tow.'),
])

t.page('fleet', 'Fleet accounts', [
    ws_hero('Fleet & taxi accounts', 'Bakkies, delivery vans and taxis — serviced fast, invoiced monthly.', w_team, ('Ask about an account', '/booking')),
    sig(offers(t, 'fleet', 'plans', 'Fleet plans', [
        ('Small fleet', ['2–5 vehicles', 'Priority bookings', 'Monthly statement'], 0, False, 'Ask about it', '/booking'),
        ('Business fleet', ['6–20 vehicles', 'Collection and delivery', 'Service reminders by vehicle'], 0, True, 'Ask about it', '/booking'),
        ('Taxi owners', ['Saturday and early slots', 'Diesel and petrol Quantums', 'Same-day turnaround'], 0, False, 'Ask about it', '/booking')]),
        kicker='Accounts'),
    text('why', 'Why fleets use us', 'A vehicle off the road costs you money every hour. Fleet clients get priority slots, a courtesy bakkie when we have one, and a monthly statement that shows every vehicle’s service history.'),
])

t.page('about', 'About', [
    ws_hero('About the workshop', 'A family workshop in Germiston since 2006.', w_front),
    statement('story', 'Our story', 'My father fixed cars under a tree in Katlehong. I trained at the dealership, then opened this workshop so people could get dealer-quality work without dealer prices — and be told the truth about their car.',
              signature='Thabo Mokoena, owner'),
    sig(crew(t, 'about', 'The team', 'Qualified technicians, most with us for over ten years.', [
        ('Thabo Mokoena', 'Owner & master technician', 'Twenty years on petrol and diesel.', 'hero'),
        ('Sbu Dlamini', 'Diagnostics', 'Our scanner whisperer.', 'bay'),
        ('Andile Zulu', 'Service advisor', 'Your WhatsApp, your quote, your updates.', 'pair')]), layout='portraits', kicker='People'),
    accreditations('Accredited', [('RMI', 'Accredited member'), ('MIWA', 'Motor Industry Workshop Association'), ('Bosch Car Service', 'Diagnostic partner')]),
])

t.page('faqs', 'FAQs', [
    ws_hero('FAQs', 'Warranties, quotes, waiting and payment.', w_floor),
    faq('faq', 'Questions', [('Will a service here keep my warranty?', 'Yes — manufacturer schedule, OEM-quality parts, book stamped.'),
                             ('Do you quote before you start?', 'Always, in writing, with photos of any worn part.'), ('Can I wait?', 'For a minor service, yes.'),
                             ('Do you collect my car?', 'Free within 10 km for services over R2,000.'), ('How can I pay?', 'Card, EFT or SnapScan on collection.'),
                             ('What’s your guarantee?', '12 months on parts and labour.')]),
])

t.page('booking', 'Book', [
    quote('Book a service', 'Tell us about your car — we confirm the day on WhatsApp within the hour.', ['Minor service', 'Major service', 'Repair', 'Diagnostic', 'Fleet account'],
          questions=[('Make and model', 'short', [], True), ('Registration', 'short', [], False), ('Mileage', 'short', [], False), ('Preferred day', 'date', [], False)],
          details='Anything we should know? Noises, warning lights…', submit='Book my service'),
    reach(t, 'booking', 'Talk to the workshop', 'WhatsApp is fastest.', '22 Victoria Street, Germiston', '071 000 0054'),
    open_hours(t, 'booking', [('07:30', '17:30')] * 5 + [('08:00', '13:00'), ('', '')]),
], menu=False)
menu_items(t, [('Services', 'services'), ('Repairs', 'repairs'), ('Diagnostics', 'diagnostics'), ('Fleet', 'fleet'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Panel beater & auto electrician — Signature diptych ─────────────────────────
t = T('car-mechanics', 'mechanics-panel-auto-electrical', 'Panel beater & auto electrician', 2,
      'Signature diptych: a panel shop and auto electrician — two photos side by side, insurance claims handled for you, '
      'dents, resprays, wiring and batteries, how a claim works and a quote from photos.',
      '#0E7490', '#F43F5E', 'modern', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Panel beating, spray painting and auto electrical work in Pinetown — approved by the major insurers, with a lifetime guarantee on paint.'
t.button = ('Get a quote from photos', '/quote')
t.sample('Voltz Panel & Auto Electrical', 'Pinetown')
t.footer_contact = dict(address='8 Josiah Gumede Road, Pinetown', phone='031 000 0054', whatsapp='072 000 0054',
                        email='quotes@voltzpanel.co.za', hours='Mon–Fri 07:30–17:00\nSat 08:00–12:00')
p_front = t.img('front', 'A technician working on a vehicle’s front end', 'Front-end repair (landscape)', 'african mechanic truck radiator', 'car-front')
p_wire = t.img('wiring', 'Hands tracing wiring in an engine bay', 'Wiring (landscape)', 'mechanic hands engine wiring', 'cable')
p_panel = t.img('panel', 'Repairing the front panel of a red car', 'Panel work (portrait)', 'mechanic red car front panel', 'car-front')
p_wheel = t.img('wheel', 'Two technicians refitting a wheel after repairs', 'Repairs in progress (landscape)', 'mechanics fitting wheel workshop', 'wrench')
p_engine = t.img('engine', 'Checking connections under the bonnet', 'Under the bonnet (landscape)', 'mechanic hands engine', 'zap')
p_fleet = t.img('fleet', 'A row of white vans ready for collection', 'Fleet vehicles (landscape)', 'white vans parked fleet', 'truck')
p_head = t.img('headlight', 'A headlight, restored and refitted', 'Lights (landscape)', 'car headlight close up', 'lightbulb')
p_tail = t.img('taillight', 'A rear light glowing after a wiring repair', 'Rear lights (landscape)', 'car tail light glowing', 'lightbulb')
p_dash = t.img('dash', 'A dashboard and instrument cluster', 'The dashboard (portrait)', 'car dashboard interior', 'gauge')
p_console = t.img('console', 'A car’s centre console and gear lever', 'The console (portrait)', 'car centre console interior', 'cable')
p_road = t.img('roadside', 'Helping a driver at the roadside', 'Roadside help (landscape)', 'african roadside car repair', 'truck')
p_happy = t.img('happy', 'A driver smiling behind the wheel', 'A happy customer (portrait)', 'happy black man driving car', 'smile')

t.page('home', 'Home', [
    sig(hero('diptych', 'Back on the road looking like nothing happened.', 'Panel beating, spray painting and auto electrical repairs — we handle your insurance claim from assessment to collection, and match your paint by computer.',
             ('Get a quote from photos', '/quote'), ('How a claim works', '/insurance'), [p_wire, p_front]),
        kicker='Panel & auto electrical · Pinetown'),
    marquee('work', ['Dents', 'Scratches', 'Resprays', 'Bumpers', 'Windscreens', 'Wiring', 'Batteries', 'Alternators', 'Alarms']),
    cards(t, 'home', 'services', 'Two trades, one workshop', 'Body and electrics, done right', [
        ('Panel beating', 'Dents, bumpers and accident repairs.', p_panel, 1200, '/panel'),
        ('Spray painting', 'Computer-matched paint, baked on.', p_wheel, 2800, '/panel'),
        ('Auto electrical', 'Wiring, starters, alternators, alarms.', p_engine, 450, '/electrical'),
    ], intro='Small dents from R1,200 per panel; resprays from R2,800 per panel. Insurance work at your insurer’s agreed rates.'),
    sig(features('claims', 'Insurance? We do the paperwork', [('check', 'Approved by insurers', 'On the panel of the major insurers.'),
                                                              ('camera', 'Assessed on site', 'Your assessor comes to us.'),
                                                              ('car', 'Courtesy car', 'For claims, while yours is with us.')]), layout='numbered', kicker='Claims'),
    sig(image_text('paint', 'Paint you can’t tell from the factory', 'We scan your car’s colour with a spectrophotometer, mix it in our own paint room and bake it on in a heated booth — so the repaired panel weathers like the rest of the car. Paint carries a lifetime guarantee for as long as you own the car.', p_head, side='right',
                   button=('Panel & paint', '/panel')),
        layout='overlap', kicker='The paint shop', image2=p_tail['src'], image2Alt=p_tail['alt']),
    stats('numbers', 'The workshop', [('6,500+', 'cars repaired'), ('5', 'insurers we’re approved by'), ('Lifetime', 'guarantee on paint'), ('3 days', 'average dent repair')]),
    sig(said(t, 'home', 'Customers say', [('They dealt with my insurer, gave me a courtesy car and the bumper looks brand new.', 'Ayesha P.', 'Insurance claim, Westville', 5),
                                          ('Two other places couldn’t find why my battery kept dying. Voltz found a faulty relay in an hour.', 'Musa N.', 'Auto electrical, Pinetown', 5),
                                          ('Fixed the scratch on my door — I honestly can’t see where it was.', 'Grace T.', 'Spray painting, Kloof', 5)]),
        layout='band', kicker='Reviews'),
    sig(gallery('recent', 'Recent work', [p_panel, p_head, p_engine, p_fleet, p_tail, p_wheel]), layout='editorial', kicker='Recent work', linkLabel='See more', linkHref='/work'),
    sig(faq('faq', 'Questions', [('Can I choose my own panel beater for an insurance claim?', 'Usually, yes — tell your insurer you’d like to use us; we’re approved by the major ones.'),
                                 ('Can you quote from photos?', 'For most dents and scratches, yes. Send four photos: the damage close up, and the car from each side.'),
                                 ('Do you come out for flat batteries?', 'Yes, within 15 km of Pinetown on weekdays.')]),
        layout='split', kicker='Good to know', intro='Claims, quotes and call-outs.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Send us four photos — get a quote today.', 'The damage close up, and the car from each side.', 'Get a quote from photos', '/quote'),
        layout='photo', kicker='Quote', image=p_happy['src'], imageAlt=p_happy['alt']),
], seo_title='Panel beater and auto electrician in Pinetown — Voltz', seo_description='Insurance-approved panel beater and auto electrician in Pinetown: dents, resprays with computer-matched paint, wiring, batteries and alternators. Quotes from photos.')


def pa_hero(heading, text, photos, button=('Get a quote from photos', '/quote')):
    return sig(hero('diptych', heading, text, button, images=photos), kicker='Voltz Panel & Auto Electrical')


t.page('panel', 'Panel & paint', [
    pa_hero('Panel beating & spray painting', 'Dents, bumpers, scratches and accident damage — repaired and colour-matched.', [p_panel, p_wheel]),
    sig(priced(t, 'panel', 'prices', 'Price guide', [
        ('Dent repair', 'Per panel, no respray needed.', '1 day', 1200, True),
        ('Scratch & respray', 'Per panel, colour-matched.', '2 days', 2800, True),
        ('Bumper repair & paint', 'Plastic welding where possible.', '2 days', 2400, True),
        ('Headlight restoration', 'Both lights, sealed.', '2 hrs', 650, False),
        ('Full respray', 'Same colour, most hatchbacks.', '2 weeks', 28000, True)], intro=SIZES), layout='menu', kicker='Prices'),
    text('match', 'How we match your paint', 'Your paint code is a starting point, not the answer: sun and age change every car. We scan the panel next to the repair and tint the mix until it matches — then blend into the neighbouring panels so there’s no line.'),
])

t.page('electrical', 'Auto electrical', [
    pa_hero('Auto electrical', 'Batteries, starters, alternators, wiring, lights and alarms — found and fixed.', [p_engine, p_dash]),
    sig(priced(t, 'electrical', 'prices', 'Price guide', [
        ('Electrical fault finding', 'First hour, credited to the repair.', '1 hr', 450, False),
        ('Battery', 'Supplied and fitted, with a free test.', '20 min', 1450, True),
        ('Alternator', 'Rebuilt or replaced.', '3 hrs', 2200, True),
        ('Starter motor', 'Rebuilt or replaced.', '3 hrs', 1900, True),
        ('Alarm & immobiliser', 'Supplied and fitted, insurance approved.', '3 hrs', 2600, True),
        ('Reverse camera', 'Supplied and fitted.', '2 hrs', 1800, True)]), layout='columns', kicker='Prices'),
    sig(features('callout', 'Flat battery? We come to you', [('truck', 'Mobile call-out', 'Within 15 km of Pinetown.'), ('clock', 'Within the hour', 'On most weekday mornings.'),
                                                            ('shield', 'Tested, not guessed', 'We test the charging system before selling a battery.')]), layout='numbered', kicker='Call-outs'),
])

t.page('insurance', 'Insurance claims', [
    pa_hero('Insurance claims', 'From the accident to the keys — we deal with your insurer.', [p_road, p_console]),
    steps('claim', 'How a claim works', [('Report it', 'Call your insurer and ask for Voltz.'), ('Assessment', 'The assessor sees your car at our workshop.'),
                                         ('Repair', 'We order parts and keep you updated on WhatsApp.'), ('Collect', 'Paint guaranteed for as long as you own the car.')]),
    text('excess', 'Your excess', 'You pay only your excess to us on collection — the rest is settled by your insurer. If the damage is small, we’ll tell you honestly whether it’s cheaper to pay privately.'),
])

t.page('work', 'Our work', [
    pa_hero('Our work', 'Repairs from the last few months.', [p_head, p_tail]),
    gallery('work', 'Recent work', [p_panel, p_head, p_tail, p_engine, p_wheel, p_fleet, p_front, p_dash]),
])

t.page('about', 'About', [
    pa_hero('About Voltz', 'Two brothers, two trades, one workshop — since 2011.', [p_fleet, p_happy]),
    statement('story', 'Our story', 'I’m the panel beater, my brother Sifiso is the auto electrician. Customers kept needing both after an accident, so we put them under one roof — one quote, one guarantee, one place to collect your car.',
              signature='Bongani Mthembu, co-owner'),
    accreditations('Approved', [('SAMBRA', 'Accredited body repairer'), ('RMI', 'Member'), ('Insurer panels', 'Approved by five major insurers')]),
])

t.page('faqs', 'FAQs', [
    pa_hero('FAQs', 'Claims, paint, batteries and call-outs.', [p_console, p_engine]),
    faq('faq', 'Questions', [('Can I choose you for my insurance claim?', 'Usually yes — ask your insurer for Voltz.'), ('Do you quote from photos?', 'For most dents and scratches.'),
                             ('Do you give a courtesy car?', 'For insurance claims, yes.'), ('How long does paint take?', 'Two days per panel, including curing.'),
                             ('Do you come out for batteries?', 'Within 15 km on weekdays.'), ('What’s the guarantee?', 'Lifetime on paint, 12 months on electrical work.')]),
])

t.page('quote', 'Quote', [
    quote('Get a quote from photos', 'Four photos: the damage close up, and the car from each side.', ['Dent or scratch', 'Accident repair', 'Insurance claim', 'Electrical fault', 'Battery'],
          questions=[('Make and model', 'short', [], True), ('Photos of the damage', 'file', [], False), ('Is this an insurance claim?', 'yesno', [], False)],
          details='What happened?', submit='Get my quote'),
    reach(t, 'quote', 'Talk to us', 'WhatsApp photos for the fastest quote.', '8 Josiah Gumede Road, Pinetown', '072 000 0054'),
], menu=False)
menu_items(t, [('Panel & paint', 'panel'), ('Auto electrical', 'electrical'), ('Insurance claims', 'insurance'), ('Our work', 'work'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Quote', 'quote')])
t.write()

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
        ('Business fleet', ['Monthly invoice', 'Tyre records per vehicle', 'Mobile van to your depot'], 0, False, 'Ask about it', '/quote')]), kicker='Fleet'),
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

# ───────────────────────── Drive-in car wash — Signature poster ─────────────────────────
t = T('car-wash', 'carwash-drive-in', 'Drive-in car wash', 1,
      'Signature poster: a drive-in car wash — the promise above a wide photo, the wash board by car size, '
      'a loyalty card, valet extras, fleet washes and opening hours.',
      '#0284C7', '#FACC15', 'homely', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Hand washes, valets and quick vacuums in Mamelodi — no booking, seven days a week, and every tenth wash on us.'
t.button = ('See the wash board', '/prices')
t.sample('Shine Time Car Wash', 'Mamelodi')
t.footer_contact = dict(address='Corner Tsamaya Road & Stanza Bopape Street, Mamelodi', phone='012 000 0154', whatsapp='074 000 0054',
                        email='hello@shinetime.co.za', hours='Mon–Sat 07:00–18:00\nSun 08:00–16:00')
d_hero = t.img('hero', 'Rinsing a car with the pressure washer', 'Rinsing a car (landscape)', 'black man pressure washing car', 'droplets')
d_foam = t.img('foam', 'A car covered in snow foam', 'Snow foam (landscape)', 'car snow foam wash', 'droplets')
d_spray = t.img('spray', 'Spraying foam onto a car', 'Foam going on (landscape)', 'spraying foam car wash', 'droplets')
d_rinse = t.img('rinse', 'Rinsing the side of a car', 'The rinse (landscape)', 'pressure washer car rinse', 'droplets')
d_side = t.img('side', 'Washing the side of a white car', 'Hand wash (landscape)', 'car wash worker white car', 'droplets')
d_kneel = t.img('kneel', 'Washing the wheels by hand', 'Wheels (landscape)', 'washing car wheels hand', 'circle-dot')
d_front = t.img('front', 'Washing the bonnet', 'The bonnet (landscape)', 'washing car bonnet', 'car-front')
d_studio = t.img('studio', 'Foaming the front of a car in the wash bay', 'The wash bay (landscape)', 'car wash bay foam', 'warehouse')
d_bonnet = t.img('bonnet', 'Wiping down a freshly washed car', 'Wipe down (landscape)', 'drying car after wash', 'sparkles')
d_wide = t.img('wide', 'A car in the bay being rinsed', 'Rinse bay (portrait)', 'car wash rinse bay', 'droplets')
d_bay = t.img('bay', 'A clean car parked in the bay', 'Ready to go (landscape)', 'clean car wash bay', 'car')
d_shine = t.img('shine', 'A gleaming rear light after the wash', 'The shine (portrait)', 'shiny car tail light', 'sparkles')

t.page('home', 'Home', [
    sig(hero('poster', 'Drive in dusty. Drive out shining.', 'Hand washes, valets and quick vacuums — no booking, seven days a week, and back on the road in about 20 minutes.',
             ('See the wash board', '/prices'), ('Find us', '/visit'), [d_hero], facts=('Wash & vac from R90', 'Ready in about 20 minutes', 'Every 10th wash free')),
        kicker='Car wash · Mamelodi'),
    marquee('washes', ['Wash & go', 'Wash & vac', 'Full valet', 'Engine wash', 'Tyre shine', 'Wax', 'Taxis welcome']),
    sig(priced(t, 'home', 'board', 'The wash board', [
        ('Wash & go', 'Outside hand wash and dry.', '15 min', 70, False),
        ('Wash & vac', 'Outside wash, inside vacuum and windows.', '20 min', 90, False),
        ('Full house', 'Wash & vac, dashboard, tyre shine and air freshener.', '35 min', 150, False),
        ('Full valet', 'Seats shampooed, carpets, the works.', '3 hrs', 650, True)], intro=SIZES), layout='board', kicker='Prices'),
    sig(offers(t, 'home', 'loyalty', 'Loyalty & specials', [
        ('Loyalty card', ['A stamp every wash', 'The 10th wash is free', 'Ask for a card at the counter'], 0, True, 'How it works', '/specials'),
        ('Tuesday special', ['Wash & vac R75 all day', 'Every Tuesday', 'All car sizes'], 75, False, 'See specials', '/specials'),
        ('Taxi wash', ['Quantum wash & vac', 'From 06:30 weekdays', 'Monthly accounts'], 140, False, 'Fleet washes', '/fleet')])),
    sig(features('why', 'Why Shine Time', [('droplets', 'Recycled water', 'Most of our water is filtered and used again.'), ('clock', 'No booking', 'Drive in, seven days a week.'),
                                           ('users', 'Local team', 'Twelve washers from Mamelodi, paid properly.')]), layout='numbered', kicker='Why us'),
    sig(image_text('valet', 'A full valet, while you shop', 'Drop the car at 09:00 and fetch it at 12:00: seats shampooed, carpets extracted, the dashboard, door pockets and boot cleaned, and the outside washed, dried and waxed.', d_bonnet, side='right',
                   button=('Valets & extras', '/valet')),
        layout='overlap', kicker='Valets', image2=d_kneel['src'], image2Alt=d_kneel['alt']),
    stats('numbers', 'Since 2017', [('250', 'cars on a busy Saturday'), ('20 min', 'average wash & vac'), ('12', 'washers on the team'), ('4.7', 'average Google rating')]),
    sig(gallery('bay', 'In the bay', [d_foam, d_spray, d_side, d_front, d_rinse, d_shine]), layout='strip', kicker='The wash'),
    sig(said(t, 'home', 'Drivers say', [('Best wash & vac in Mamelodi, and the guys are friendly.', 'Tumi S.', 'Every Saturday', 5),
                                        ('They got the red dust out of my seats. I thought it was permanent.', 'Neo P.', 'Full valet', 5),
                                        ('Our taxis are washed before the first trip.', 'Mr Masilela', 'Taxi owner', 5)]), layout='spotlight', kicker='Reviews'),
    open_hours(t, 'home', [('07:00', '18:00')] * 6 + [('08:00', '16:00')]),
    sig(cta('visit', 'No booking. Just drive in.', 'Corner Tsamaya Road & Stanza Bopape Street, Mamelodi.', 'Get directions', '/visit'),
        layout='photo', kicker='Find us', image=d_bay['src'], imageAlt=d_bay['alt']),
], seo_title='Car wash in Mamelodi — Shine Time Car Wash', seo_description='Hand car wash in Mamelodi: wash & vac from R90, full valets, engine washes and taxi washes. No booking, open seven days, every 10th wash free.')


def dw_hero(heading, text, photo, button=('See the wash board', '/prices')):
    return sig(hero('poster', heading, text, button, images=[photo], facts=('Wash & vac from R90', 'Ready in about 20 minutes', 'Every 10th wash free')), kicker='Shine Time Car Wash')


t.page('prices', 'Prices', [
    dw_hero('The wash board', 'Every price, for every size of car.', d_studio),
    sig(priced(t, 'prices', 'board', 'Washes', [
        ('Wash & go', 'Outside hand wash and dry.', '15 min', 70, False), ('Wash & vac', 'Plus vacuum and windows.', '20 min', 90, False),
        ('Full house', 'Plus dashboard, tyre shine, air freshener.', '35 min', 150, False), ('Engine wash', 'Degreased and dressed.', '20 min', 120, False),
        ('Underbody wash', 'For mud and gravel roads.', '15 min', 80, False), ('Taxi wash & vac', 'Quantum or Sprinter.', '30 min', 140, False)], intro=SIZES),
        layout='board', kicker='Prices'),
    text('sizes', 'Car sizes', 'Hatchbacks and sedans pay the board price. SUVs, double-cab bakkies and 7-seaters add 20%, and minibuses are on the taxi price. Not sure? Ask at the counter before we start.'),
])

t.page('valet', 'Valets & extras', [
    dw_hero('Valets & extras', 'Seats shampooed, carpets extracted, the works — in about three hours.', d_bonnet),
    sig(priced(t, 'valet', 'extras', 'Valets & extras', [
        ('Full valet', 'Inside and out, seats shampooed.', '3 hrs', 650, True), ('Seat shampoo', 'Fabric seats, all rows.', '1 hr', 350, True),
        ('Hand wax', 'Applied and buffed by hand.', '45 min', 250, True), ('Headlight polish', 'Both lights.', '30 min', 200, False),
        ('Pet hair removal', 'Seats and carpets.', '30 min', 150, False), ('Boot clean', 'Vacuumed and wiped.', '15 min', 60, False)]),
        layout='columns', kicker='Extras'),
    steps('valet', 'A full valet', [('Drop off', 'Any time before 10:00.'), ('Inside', 'Seats, carpets, dashboard and door pockets.'),
                                    ('Outside', 'Washed, dried and waxed.'), ('Collect', 'We WhatsApp when it’s ready.')]),
])

t.page('specials', 'Specials', [
    dw_hero('Specials & loyalty', 'The tenth wash is on us — and Tuesdays are cheaper.', d_spray),
    sig(offers(t, 'specials', 'deals', 'This month', [
        ('Loyalty card', ['A stamp every wash', '10th wash free', 'Never expires'], 0, True, 'Find us', '/visit'),
        ('Tuesday special', ['Wash & vac R75', 'All day, every Tuesday'], 75, False, 'Find us', '/visit'),
        ('Month-end valet', ['Full valet R550', 'Last week of the month'], 550, False, 'Valets', '/valet')])),
    text('cards', 'How the loyalty card works', 'Ask for a card at the counter on your first wash. Every wash — any size, any package — gets a stamp, and your tenth wash & vac is free. Lost your card? We keep a copy against your number plate.'),
])

t.page('fleet', 'Fleet & taxi', [
    dw_hero('Fleet & taxi washes', 'Taxis, delivery vans and company cars — washed early and invoiced monthly.', d_rinse, ('Ask about an account', '/visit')),
    sig(offers(t, 'fleet', 'plans', 'Accounts', [
        ('Taxi owners', ['From 06:30 weekdays', 'Wash & vac R140', 'Pay weekly'], 140, True, 'Ask us', '/visit'),
        ('Company fleet', ['Monthly invoice', 'Number-plate records', 'Weekly or fortnightly'], 0, False, 'Ask us', '/visit')]), kicker='Accounts'),
    text('how', 'How fleet accounts work', 'Register your vehicles once. Drivers give the number plate at the counter, we record the wash, and you get one invoice at month-end with every wash listed by vehicle and date.'),
])

t.page('about', 'About', [
    dw_hero('About Shine Time', 'A Mamelodi car wash with a cool-drink counter and a radio that’s always on.', d_side),
    statement('story', 'Our story', 'We started with two buckets and a hose outside my mother’s house. Now there are twelve of us, a proper wash bay and water we recycle — but the welcome is the same.',
              signature='Kabelo Ntuli, owner'),
    sig(features('team', 'The team', [('users', 'Twelve washers', 'All from Mamelodi, paid properly.'), ('award', 'Trained on every car', 'From Polos to Quantums.'),
                                      ('smile', 'Friendly, always', 'The radio’s on and the cool drinks are cold.')]), layout='numbered', kicker='People'),
])

t.page('faqs', 'FAQs', [
    dw_hero('FAQs', 'Booking, sizes, payment and loyalty.', d_wide),
    faq('faq', 'Questions', [('Do I need to book?', 'No — drive in any time we’re open.'), ('How long is the wait on a Saturday?', 'Usually 20 to 40 minutes; mornings are quietest.'),
                             ('Do you wash bakkies and taxis?', 'Yes — bakkies add 20%, taxis are on the taxi price.'), ('How do I pay?', 'Cash, card or SnapScan.'),
                             ('Is my car safe while I wait?', 'Yes — the bay is fenced and watched by camera.'), ('How does the loyalty card work?', 'A stamp every wash; the 10th wash & vac is free.')]),
])

t.page('visit', 'Visit', [
    dw_hero('Find us', 'Corner Tsamaya Road & Stanza Bopape Street — look for the yellow sign.', d_bay, ('Get directions', '/visit')),
    open_hours(t, 'visit', [('07:00', '18:00')] * 6 + [('08:00', '16:00')]),
    directions('Find us', 'Next to the taxi rank, opposite the shopping centre.'),
    reach(t, 'visit', 'Questions?', 'WhatsApp us — fleet and valet bookings too.', 'Corner Tsamaya Road & Stanza Bopape Street, Mamelodi', '074 000 0054'),
])
menu_items(t, [('Prices', 'prices'), ('Valets', 'valet'), ('Specials', 'specials'), ('Fleet & taxi', 'fleet'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('FAQs', 'faqs')])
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
        ('Interior detail', ['Steam-cleaned seats and carpets', 'Leather cleaned and conditioned', 'Odour treatment'], 1900, False, 'Book', '/booking')]),
        kicker='Packages'),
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
m_vacuum = t.img('vacuum', 'Vacuuming a fabric seat', 'The vacuum (landscape)', 'vacuum car seat', 'sparkles')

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
        ('Every week', ['Four wash & vacs a month', 'A free mini valet every quarter', 'Priority slots'], 820, True, 'Start a plan', '/booking')]),
        kicker='Plans'),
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
