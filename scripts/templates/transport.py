"""Transport & logistics — Signature (Sprint 63): shuttles & tours, couriers & removals, freight & trucking.

Judged against the ThemeForest logistics and tour leaders (Transportex, Logisco, Cargo, Trucking; Travel Tour, Tourio,
Safari): a slider, service tiles, a "track your shipment" box, counters, a quote form and tour cards. Their weaknesses
for our market: tracking boxes that track nothing, prices never shown, no cross-border detail (permits, borders, SADC),
nothing on insurance (goods-in-transit) or load-shedding, and tours with no inclusions or departure point. Three looks:
  · a shuttle and safari operator in savanna green and sunset amber, pinned trip photos with a note (Lodge type);
  · a courier and removals firm in electric blue and sunshine, a waybill ticket with price and timing (Bold type);
  · a freight company in midnight and safety orange, the name huge over a truck at dusk (Technical type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Shuttles & tours — Signature polaroid ─────────────────────────
t = T('transport-logistics', 'transport-shuttles-tours', 'Shuttles & tours', 1,
      'Signature polaroid: a shuttle and tour operator — trip photos pinned up with a note of the facts, airport '
      'transfers with prices, day tours and safaris with inclusions, the fleet and online booking.',
      '#3F6212', '#F59E0B', 'lodge', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Airport shuttles, day tours and safaris from Hoedspruit — air-conditioned vehicles, registered guides and pick-ups from your lodge or the airport.'
t.button = ('Book a transfer', '/booking')
t.sample('Mopane Shuttles & Safaris', 'Hoedspruit')
t.footer_contact = dict(address='Shop 4, Kamogelo Centre, Hoedspruit', phone='015 000 0063', whatsapp='079 000 0063',
                        email='bookings@mopaneshuttles.co.za', hours='Office 07:00–19:00, every day\nTransfers 24 hours by booking')
s_vehicle = t.img('vehicle', 'Our open safari vehicle on a game drive', 'Game drives (landscape)', 'safari vehicle bush', 'car')
s_track = t.img('track', 'The safari vehicle on a sandy track', 'On the track (portrait)', 'safari vehicle sandy track', 'car')
s_giraffe = t.img('giraffe', 'A giraffe crossing the track', 'Wildlife (portrait)', 'giraffe african bush', 'binoculars')
s_buffalo = t.img('buffalo', 'Buffalo in the thick bush', 'Wildlife (landscape)', 'buffalo african bush', 'binoculars')
s_open = t.img('open', 'The vehicle crossing open grassland', 'The bush (landscape)', 'safari vehicle grassland', 'trees')
s_road = t.img('road', 'A dirt road through the acacias', 'The road ahead (portrait)', 'dirt road acacia', 'map')
s_buck = t.img('buck', 'Waterbuck under the trees', 'Wildlife (landscape)', 'waterbuck trees', 'binoculars')
s_herd = t.img('herd', 'A herd of buffalo in the morning', 'Wildlife (landscape)', 'buffalo herd morning', 'binoculars')
s_tall = t.img('tall', 'A giraffe among the trees', 'Wildlife (landscape)', 'giraffe trees landscape', 'binoculars')
s_wart = t.img('wart', 'A warthog resting in the grass', 'Wildlife (landscape)', 'warthog grass', 'binoculars')
s_bus = t.img('bus', 'Our minibus on a mountain road', 'Transfers (landscape)', 'minibus mountain road africa', 'bus')
s_rank = t.img('rank', 'A minibus on the road beside the hills', 'On the road (landscape)', 'minibus road hills africa', 'bus')
s_sky = t.img('sky', 'Sunrise above the clouds', 'Early starts (landscape)', 'sunrise above clouds', 'sunrise')

FACTS_S = ('Airport transfers from R650', 'Registered guides', 'Pick-up from your lodge')
t.page('home', 'Home', [
    sig(hero('polaroid', 'Every trip, a story.', 'Airport shuttles, Kruger day tours and private safaris from Hoedspruit — air-conditioned vehicles, registered guides, and a driver waiting with your name on a board.',
             ('Book a transfer', '/booking'), ('See tours', '/tours'), [s_vehicle, s_giraffe, s_bus], facts=FACTS_S),
        kicker='Shuttles & safaris · Hoedspruit'),
    marquee('places', ['Hoedspruit', 'Kruger Park', 'Blyde River Canyon', 'Eastgate Airport', 'Kruger Mpumalanga Airport', 'Phalaborwa', 'Graskop']),
    sig(priced(t, 'home', 'transfers', 'Transfers', [
        ('Eastgate Airport ↔ Hoedspruit lodges', 'Up to 4 passengers.', '20 min', 650, False),
        ('Kruger Mpumalanga Airport ↔ Hoedspruit', 'Up to 4 passengers.', '2 hrs', 2850, False),
        ('O. R. Tambo ↔ Hoedspruit', 'Up to 7 passengers, with a stop.', '6 hrs', 7500, False),
        ('Lodge to lodge', 'Within Hoedspruit and the reserves.', '', 450, True)], intro='Prices per vehicle, one way.'), layout='board', kicker='Transfers'),
    sig(offers(t, 'home', 'tours', 'Tours', [
        ('Kruger day safari', ['Open vehicle, 05:30–17:00', 'Park fees and lunch included', 'Registered guide'], 2450, True, 'Book', '/booking'),
        ('Panorama Route', ['Blyde Canyon, God’s Window, Bourke’s Luck', 'Lunch in Graskop', 'Full day'], 1650, False, 'Book', '/booking'),
        ('Sunset drive', ['Three hours in a private reserve', 'Sundowners in the bush', 'Night drive back'], 950, False, 'Book', '/booking')])),
    sig(features('why', 'Why Mopane', [('shield', 'Licensed & insured', 'Operating licences and passenger insurance on every vehicle.'), ('users', 'Registered guides', 'Who know the bush and its stories.'),
                                       ('clock', 'Always on time', 'We track your flight — late landings cost you nothing.')]), layout='numbered', kicker='Why us'),
    sig(image_text('safari', 'A day in Kruger, done properly', 'We leave Hoedspruit at 05:30 to be at the gate when it opens, spend the morning on the quiet routes, stop for lunch at a rest camp and come back through the best afternoon loops. Most guests see four of the Big Five.', s_track, side='left',
                   button=('Tours', '/tours')),
        layout='overlap', kicker='Day safaris', image2=s_buffalo['src'], image2Alt=s_buffalo['alt']),
    stats('numbers', 'Since 2013', [('18,000+', 'guests driven'), ('12', 'vehicles'), ('4 of 5', 'Big Five seen on most Kruger days'), ('4.9', 'average Google rating')]),
    sig(gallery('sightings', 'Recent sightings', [s_open, s_tall, s_herd, s_buck, s_wart, s_road]), layout='editorial', kicker='Sightings', linkLabel='Day tours', linkHref='/tours'),
    sig(said(t, 'home', 'Guests say', [('Our driver was waiting with a sign and cold water. Perfect after a long flight.', 'The Okafor family', 'Airport transfer', 5),
                                       ('Lions, elephants and a leopard in one day — and a guide who knew every bird.', 'Ruth & Mike', 'Kruger day safari', 5),
                                       ('They waited two hours when our flight was delayed, for no extra charge.', 'Thabo N.', 'O. R. Tambo transfer', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Are park fees included?', 'On the Kruger day safari, yes. Other tours list what’s included.'),
                                 ('What if my flight is late?', 'We track every flight; waiting is free.'),
                                 ('Can you take a group?', 'Yes — vehicles from 4 to 22 seats.')]),
        layout='split', kicker='Good to know', intro='Park fees, flights and groups.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Your driver will be waiting.', 'Book online or on WhatsApp — confirmed within the hour.', 'Book a transfer', '/booking'),
        layout='photo', kicker='Book', image=s_open['src'], imageAlt=s_open['alt']),
], seo_title='Airport shuttles and Kruger safaris from Hoedspruit — Mopane Shuttles', seo_description='Airport transfers, Kruger day safaris and Panorama Route tours from Hoedspruit. Licensed, insured vehicles, registered guides, and free waiting for late flights.')


def sh_hero(heading, text, photos, button=('Book a transfer', '/booking')):
    return sig(hero('polaroid', heading, text, button, ('See tours', '/tours'), images=photos, facts=FACTS_S), kicker='Mopane Shuttles & Safaris')


t.page('transfers', 'Transfers', [
    sh_hero('Airport transfers', 'From every airport to every lodge.', [s_bus, s_rank, s_sky]),
    sig(priced(t, 'transfers', 'prices', 'Transfer prices', [
        ('Eastgate ↔ Hoedspruit', 'Up to 4.', '20 min', 650, False), ('KMIA ↔ Hoedspruit', 'Up to 4.', '2 hrs', 2850, False),
        ('O. R. Tambo ↔ Hoedspruit', 'Up to 7.', '6 hrs', 7500, False), ('Phalaborwa ↔ Hoedspruit', 'Up to 4.', '1 hr', 1450, False),
        ('Lodge to lodge', 'In Hoedspruit.', '', 450, True), ('Child seat', 'Per seat.', '', 0, False)], note='Child seats are free on request.'), layout='menu', kicker='Prices'),
])

t.page('tours', 'Tours', [
    sh_hero('Day tours & safaris', 'Kruger, the Panorama Route and private reserves.', [s_vehicle, s_giraffe, s_buck]),
    steps('day', 'A Kruger day', [('05:30', 'Pick-up from your lodge.'), ('06:00', 'Through the gate as it opens.'),
                                  ('12:30', 'Lunch at a rest camp.'), ('17:00', 'Back at your lodge.')]),
    text('bring', 'What to bring', 'A hat, sunscreen, a warm layer for the morning, binoculars if you have them, and your ID or passport for the gate. We bring water, coffee and blankets.'),
])

t.page('fleet', 'Fleet', [
    sh_hero('Our fleet', 'Open safari vehicles, sedans and minibuses.', [s_track, s_bus, s_open]),
    sig(features('veh', 'Vehicles', [('car', 'Open safari vehicles', '9 seats, every one with a view.'), ('truck', 'Minibuses', '14 and 22 seats, air-conditioned.'),
                                     ('star', 'Executive sedans', 'For business travellers and couples.')]), layout='numbered', kicker='Fleet'),
])

t.page('groups', 'Groups', [
    sh_hero('Groups & events', 'Weddings, conferences and school tours.', [s_rank, s_herd, s_road]),
    text('groups', 'Moving groups', 'We move wedding guests between airport, lodge and venue, run conference shuttles on a timetable, and take school groups on curriculum-linked safaris. One coordinator for the whole booking.'),
])

t.page('about', 'About', [
    sh_hero('About Mopane', 'A Hoedspruit family business since 2013.', [s_tall, s_wart, s_sky]),
    statement('story', 'Our story', 'I grew up in Acornhoek and started driving tourists to Kruger in my uncle’s bakkie. Now we run twelve vehicles — and I still drive the first safari of the season myself.',
              signature='Given Mathebula, founder'),
    accreditations('Licensed', [('Operating licence', 'National Public Transport Regulator'), ('FGASA', 'Registered guides'), ('Insurance', 'Passenger liability cover')]),
])

t.page('faqs', 'FAQs', [
    sh_hero('FAQs', 'Park fees, flights, children and payment.', [s_road, s_track, s_buck]),
    faq('faq', 'Questions', [('Park fees?', 'Included on the Kruger day safari.'), ('Late flight?', 'Waiting is free.'), ('Children?', 'Six and up on open vehicles.'),
                             ('Payment?', 'Card, EFT or cash.'), ('Cancellation?', 'Free up to 24 hours before.'), ('Groups?', 'Up to 22 per vehicle.')]),
])

t.page('booking', 'Book', [
    quote('Book a transfer or tour', 'Tell us where and when — we confirm within the hour.', ['Airport transfer', 'Kruger day safari', 'Panorama Route', 'Sunset drive', 'Group transport'],
          questions=[('Date', 'date', [], True), ('Passengers', 'short', [], True), ('Flight number (transfers)', 'short', [], False), ('Pick-up place', 'short', [], False)], submit='Book'),
    reach(t, 'booking', 'Talk to us', 'Every day, 07:00–19:00.', 'Shop 4, Kamogelo Centre, Hoedspruit', '079 000 0063'),
], menu=False)
menu_items(t, [('Transfers', 'transfers'), ('Tours', 'tours'), ('Fleet', 'fleet'), ('Groups', 'groups'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

# ───────────────────────── Couriers & removals — Signature ticket ─────────────────────────
t = T('transport-logistics', 'transport-couriers-removals', 'Couriers & removals', 2,
      'Signature ticket: a courier and removals firm — a waybill ticket with price and timing beside the van, same-day '
      'and overnight couriers, home and office moves, packing, insurance and a quote form.',
      '#1D4ED8', '#FACC15', 'bold', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Same-day couriers and home and office removals across Johannesburg and Pretoria — careful movers, goods-in-transit insurance and a fixed price before we lift a box.'
t.button = ('Get a quote', '/quote')
t.sample('Hamba Couriers & Removals', 'Johannesburg')
t.footer_contact = dict(address='Unit 12, 4 Electron Avenue, Isando', phone='011 000 0063', whatsapp='074 000 0063',
                        email='move@hambamoves.co.za', hours='Mon–Fri 07:00–18:00\nSat 08:00–14:00')
c_van = t.img('van', 'Our mover smiling from the van window', 'The van (landscape)', 'mover van window smiling', 'truck')
c_wave = t.img('wave', 'A thumbs-up from the driver’s seat', 'Ready to go (landscape)', 'driver van thumbs up', 'truck')
c_box = t.img('box', 'A mover carrying a box marked fragile', 'Careful hands (landscape)', 'mover fragile box', 'package')
c_hold = t.img('hold', 'Holding a box ready to load', 'Packing (landscape)', 'mover holding box', 'package')
c_lean = t.img('lean', 'A mover resting on packed boxes', 'All packed (landscape)', 'mover leaning boxes', 'package')
c_check = t.img('check', 'Checking the inventory on a clipboard', 'Inventory (landscape)', 'mover clipboard inventory', 'clipboard-list')
c_team = t.img('team', 'Two movers ready with their boxes', 'The team (portrait)', 'two movers boxes', 'users')
c_label = t.img('label', 'Sealing a box with a caution label', 'Labelled (landscape)', 'box caution label hands', 'tag')
c_couch = t.img('couch', 'Carrying a couch through the doorway', 'Furniture (portrait)', 'movers carrying couch', 'sofa')
c_street = t.img('street', 'Moving a couch across the street', 'On the street (landscape)', 'mover couch street', 'truck')
c_happy = t.img('happy', 'A customer handing a box to the mover', 'Happy customers (landscape)', 'customer mover box hand', 'smile')
c_new = t.img('new', 'Unpacking in the new home', 'Moved in (landscape)', 'couple unpacking new home', 'home')
c_load = t.img('load', 'Loading the last box', 'Loading (landscape)', 'loading box van', 'package')

t.page('home', 'Home', [
    sig(hero('ticket', 'Moved with care. Delivered on time.', 'Same-day couriers and home and office removals across Johannesburg and Pretoria — careful movers, goods-in-transit insurance, and a fixed price before we lift a box.',
             ('Get a quote', '/quote'), ('Courier prices', '/couriers'), [c_van], facts=('Same-day courier · from R95', 'Collected within 2 hours', 'Insured in transit')),
        kicker='Couriers & removals · Johannesburg'),
    marquee('words', ['Same-day courier', 'Overnight', 'Home removals', 'Office moves', 'Packing', 'Storage', 'Student moves', 'Furniture delivery']),
    cards(t, 'home', 'services', 'What we do', 'From one parcel to a whole house', [
        ('Same-day courier', 'Collected in 2 hours, delivered today.', c_load, 95, '/couriers'),
        ('Home removals', 'Packed, moved and unpacked.', c_couch, 2950, '/removals'),
        ('Office moves', 'Over a weekend, ready on Monday.', c_check, 0, '/office'),
    ], intro='Prices from; removals priced after a free survey.'),
    sig(features('promise', 'Our promise', [('wallet', 'Fixed prices', 'A quote in writing — no surprises on the day.'), ('shield', 'Insured', 'Goods-in-transit cover on every job.'),
                                            ('clock', 'On time', 'A two-hour arrival window, and we call ahead.')]), layout='numbered', kicker='Why us'),
    steps('move', 'Moving house with us', [('Survey', 'Video call or a visit — free.'), ('Quote', 'Fixed, in writing.'), ('Pack', 'Boxes, wrap and labels — or we pack for you.'), ('Move', 'Loaded, moved and placed room by room.')]),
    sig(image_text('care', 'Careful people, not just strong ones', 'Our movers are trained to wrap furniture, pack glass and carry heavy things up narrow stairs without a scratch. They’re employed by us, insured, and they arrive in uniform.', c_box, side='right',
                   button=('Removals', '/removals')),
        layout='overlap', kicker='The team', image2=c_label['src'], image2Alt=c_label['alt']),
    stats('numbers', 'Last year', [('42,000', 'parcels delivered'), ('1,100', 'homes moved'), ('99.4%', 'on time'), ('4.8', 'average Google rating')]),
    sig(gallery('moves', 'Moving days', [c_team, c_lean, c_street, c_happy, c_new, c_hold]), layout='strip', kicker='On the job'),
    sig(said(t, 'home', 'Customers say', [('Three-bedroom house packed and moved in a day. Not one broken glass.', 'Ayanda & Sipho', 'Home removal, Randburg', 5),
                                          ('We use Hamba for every same-day courier. They’ve never let a client down.', 'Office manager', 'Law firm, Sandton', 5),
                                          ('Fixed price meant fixed price — even when the lift broke.', 'Mrs Naidoo', 'Apartment move, Rosebank', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Are my things insured?', 'Yes — goods-in-transit cover is included; extra cover for valuables is available.'),
                                 ('Do you supply boxes?', 'Yes, delivered before your move, and collected afterwards.'),
                                 ('How far ahead should I book a move?', 'Two weeks; month-end gets busy, so book earlier.')]),
        layout='split', kicker='Good to know', intro='Insurance, boxes and booking.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Get a fixed price today.', 'Send a list or a video of your home — we’ll quote within hours.', 'Get a quote', '/quote'),
        layout='photo', kicker='Quote', image=c_wave['src'], imageAlt=c_wave['alt']),
], seo_title='Couriers and removals in Johannesburg — Hamba Couriers & Removals', seo_description='Same-day couriers from R95 and home and office removals across Johannesburg and Pretoria. Fixed prices, careful movers and goods-in-transit insurance.')


def cr_hero(heading, text, photo, facts=('Same-day courier · from R95', 'Collected within 2 hours', 'Insured in transit'), button=('Get a quote', '/quote')):
    return sig(hero('ticket', heading, text, button, ('Courier prices', '/couriers'), images=[photo], facts=facts), kicker='Hamba Couriers & Removals')


t.page('couriers', 'Couriers', [
    cr_hero('Couriers', 'Same-day, overnight and scheduled runs.', c_load),
    sig(priced(t, 'couriers', 'prices', 'Courier prices', [
        ('Same-day, within 20 km', 'Up to 5 kg.', '4 hrs', 95, False), ('Same-day, Johannesburg ↔ Pretoria', 'Up to 5 kg.', '4 hrs', 195, False),
        ('Overnight, major centres', 'Up to 2 kg.', 'next day', 145, False), ('Express, 2 hours', 'Within 20 km.', '2 hrs', 220, False),
        ('Scheduled runs', 'Daily or weekly, for businesses.', '', 0, False), ('Extra kg', 'Per kilogram.', '', 12, False)],
        note='Scheduled runs are priced per route.'), layout='board', kicker='Prices'),
])

t.page('removals', 'Removals', [
    cr_hero('Home removals', 'Packed, moved and unpacked — at a fixed price.', c_couch, facts=('Studio from R2,950', 'Three bedrooms from R9,500', 'Packing service available')),
    sig(priced(t, 'removals', 'prices', 'Guide prices', [
        ('Studio or bachelor', 'Within 20 km.', 'half day', 2950, True), ('Two bedrooms', 'Within 20 km.', '1 day', 6500, True),
        ('Three bedrooms', 'Within 20 km.', '1 day', 9500, True), ('Packing service', 'Per room.', '', 850, True),
        ('Long distance', 'Per km, shared or dedicated truck.', '', 18, True), ('Storage', 'Per month, per cubic metre.', '', 180, False)]), layout='columns', kicker='Prices'),
])

t.page('office', 'Office moves', [
    cr_hero('Office moves', 'Over a weekend — your team back at work on Monday.', c_check),
    steps('office', 'An office move', [('Plan', 'Floor plans and a labelled seating chart.'), ('Pack', 'Crates delivered the week before.'),
                                       ('Move', 'Friday night to Sunday.'), ('Set up', 'Desks placed and IT crates at each seat.')]),
])

t.page('packing', 'Packing & boxes', [
    cr_hero('Packing & boxes', 'Boxes, wrap and tape — or let us pack for you.', c_label, facts=('Box pack from R650', 'Wrap and tape included', 'Collected after your move')),
    sig(offers(t, 'packing', 'packs', 'Box packs', [
        ('Small pack', ['20 boxes', 'Tape and wrap', 'For a studio'], 650, False, 'Order', '/quote'),
        ('House pack', ['60 boxes', 'Wardrobe boxes', 'For three bedrooms'], 1650, True, 'Order', '/quote')])),
])

t.page('about', 'About', [
    cr_hero('About Hamba', '“Hamba” means go. We’ve been on the move since 2012.', c_team),
    statement('story', 'Our story', 'We started with one bakkie delivering parcels in Alexandra. Today we run 18 vehicles — and we still train every mover ourselves, because the way you carry someone’s things is the way you treat them.',
              signature='Lucky Dube, founder'),
    accreditations('Insured', [('Goods in transit', 'Cover on every job'), ('Public liability', 'R5 million'), ('PMA', 'Professional Movers Association')]),
])

t.page('faqs', 'FAQs', [
    cr_hero('FAQs', 'Insurance, boxes, timing and payment.', c_lean),
    faq('faq', 'Questions', [('Insured?', 'Yes, goods in transit.'), ('Boxes?', 'Yes, delivered and collected.'), ('Book how far ahead?', 'Two weeks for moves.'),
                             ('Payment?', 'Deposit to book, balance on delivery.'), ('Weekends?', 'Saturdays, and Sundays for offices.'), ('Pianos?', 'Yes, with a specialist crew.')]),
])

t.page('quote', 'Quote', [
    quote('Get a quote', 'Tell us what’s moving — we’ll send a fixed price within hours.', ['Same-day courier', 'Overnight courier', 'Home removal', 'Office move', 'Boxes only'],
          questions=[('From (suburb)', 'short', [], True), ('To (suburb)', 'short', [], True), ('Date', 'date', [], False), ('Video or photos (optional)', 'file', [], False)], submit='Get my quote'),
    reach(t, 'quote', 'Talk to us', 'WhatsApp is quickest.', 'Unit 12, 4 Electron Avenue, Isando', '074 000 0063'),
], menu=False)
menu_items(t, [('Couriers', 'couriers'), ('Removals', 'removals'), ('Office moves', 'office'), ('Packing', 'packing'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Quote', 'quote')])
t.write()

# ───────────────────────── Freight & trucking — Signature impact ─────────────────────────
t = T('transport-logistics', 'transport-freight', 'Freight & trucking', 3,
      'Signature impact: a freight company — the name huge over a truck at dusk, FTL and part loads, cross-border routes, '
      'the fleet and tracking, safety and insurance, and a freight quote.',
      '#0F172A', '#F97316', 'technical', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Full and part loads across South Africa and into Botswana, Namibia, Zimbabwe, Zambia and Mozambique — tracked 24/7, insured, and run by drivers who know the borders.'
t.button = ('Get a freight quote', '/quote')
t.sample('Ndlela Freight', 'Germiston')
t.footer_contact = dict(address='38 Dekema Road, Wadeville, Germiston', phone='011 000 0163', whatsapp='075 000 0063',
                        email='ops@ndlelafreight.co.za', hours='Operations 24/7\nOffice Mon–Fri 07:00–17:00')
f_dusk = t.img('dusk', 'Our truck on the road at sunset', 'On the road (landscape)', 'truck road sunset', 'truck')
f_sky = t.img('sky', 'A truck under a big sky', 'Long haul (landscape)', 'truck big sky road', 'truck')
f_lights = t.img('lights', 'A truck with its lights on at dusk', 'Night runs (landscape)', 'truck lights dusk', 'truck')
f_desert = t.img('desert', 'A truck crossing open country', 'Cross-border (landscape)', 'truck open country', 'map')
f_dawn = t.img('dawn', 'A truck at dawn on the shoulder', 'Early starts (landscape)', 'truck dawn road', 'sunrise')
f_night = t.img('night', 'A truck lit up at night', 'At night (portrait)', 'truck night lights', 'moon')
f_red = t.img('red', 'A truck’s red marker lights at night', 'Night (portrait)', 'truck red lights night', 'moon')
f_glow = t.img('glow', 'A driver beside his truck at night', 'Drivers (landscape)', 'truck driver night', 'user')
f_side = t.img('side', 'A refrigerated truck on the highway', 'Refrigerated (landscape)', 'refrigerated truck highway', 'snowflake')
f_road = t.img('road', 'A truck on a highway under the sun', 'The highway (landscape)', 'truck highway sun', 'truck')
f_hills = t.img('hills', 'A truck on a mountain road in Africa', 'Into Africa (landscape)', 'truck mountain road africa', 'mountain')
f_yard = t.img('yard', 'Trucks lined up in the yard from above', 'The fleet (landscape)', 'trucks yard aerial', 'warehouse')
f_wide = t.img('wide', 'A road train at sunset', 'Road trains (landscape)', 'road train sunset', 'truck')

t.page('home', 'Home', [
    sig(hero('impact', 'Ndlela', 'Full and part loads across South Africa and into Botswana, Namibia, Zimbabwe, Zambia and Mozambique — tracked 24/7, insured, and driven by people who know every border post.',
             ('Get a freight quote', '/quote'), ('Routes', '/routes'), [f_dusk], facts=('86 trucks, tracked 24/7', 'Cross-border into 5 countries', 'R2 million cover per load')),
        kicker='Freight & trucking · Germiston'),
    marquee('routes', ['Johannesburg', 'Durban', 'Cape Town', 'Gaborone', 'Windhoek', 'Harare', 'Lusaka', 'Maputo', 'Beitbridge']),
    cards(t, 'home', 'services', 'Services', 'Freight that arrives', [
        ('Full truckload', '34-ton interlinks and tautliners.', f_sky, 0, '/services'),
        ('Part loads', 'Share a truck on scheduled routes.', f_road, 0, '/services'),
        ('Cross-border', 'Into SADC, with clearing and permits.', f_hills, 0, '/routes'),
    ]),
    sig(features('promise', 'Why Ndlela', [('eye', 'Tracked 24/7', 'Live location and ETAs on your phone.'), ('shield', 'Insured', 'Goods-in-transit cover up to R2 million per load.'),
                                           ('clock', 'On time', '97% of loads delivered on the promised day.')]), layout='numbered', kicker='Why us'),
    sig(image_text('border', 'Borders, handled', 'Our cross-border team prepares the documents before the truck leaves the yard — permits, clearing, insurance and escorts where needed — so trucks spend hours, not days, at Beitbridge and Kazungula.', f_desert, side='left',
                   button=('Cross-border routes', '/routes')),
        layout='overlap', kicker='Cross-border', image2=f_dawn['src'], image2Alt=f_dawn['alt']),
    stats('numbers', 'Last year', [('86', 'trucks'), ('14,000', 'loads delivered'), ('97%', 'on time'), ('0.02%', 'claims ratio')]),
    sig(gallery('fleet', 'On the road', [f_lights, f_night, f_side, f_wide, f_red, f_glow]), layout='editorial', kicker='The fleet', linkLabel='Fleet', linkHref='/fleet'),
    sig(said(t, 'home', 'Clients say', [('Twelve loads a week to Gaborone and they’ve never missed a delivery window.', 'Logistics manager', 'FMCG distributor', 5),
                                        ('Their border team saved us two days a trip into Zambia.', 'Supply chain director', 'Mining supplier', 5),
                                        ('Live tracking means my customers know exactly when to expect stock.', 'Operations manager', 'Building supplies', 5)]), layout='spotlight', kicker='Clients'),
    accreditations('Accredited', [('RTMS', 'Road Transport Management System'), ('ISO 9001', 'Quality management'), ('SADC permits', 'Cross-border road transport')]),
    sig(faq('faq', 'Questions', [('What can you carry?', 'General freight, palletised goods, building materials and refrigerated loads. No hazardous goods.'),
                                 ('How do I track my load?', 'A tracking link by SMS and email, with live ETAs.'),
                                 ('How is freight priced?', 'Per load or per pallet, by route, weight and volume.')]),
        layout='split', kicker='Good to know', intro='Cargo, tracking and pricing.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Need a truck this week?', 'Send the route, the load and the date — we quote the same day.', 'Get a freight quote', '/quote'),
        layout='photo', kicker='Quote', image=f_wide['src'], imageAlt=f_wide['alt']),
], seo_title='Freight and cross-border trucking from Johannesburg — Ndlela Freight', seo_description='Full and part-load freight across South Africa and into Botswana, Namibia, Zimbabwe, Zambia and Mozambique. Tracked 24/7, insured, and on time.')


def fr_hero(heading, text, photo, button=('Get a freight quote', '/quote')):
    return sig(hero('impact', heading, text, button, ('Routes', '/routes'), images=[photo], facts=('86 trucks, tracked 24/7', 'Cross-border into 5 countries', 'R2 million cover per load')),
               kicker='Ndlela Freight')


t.page('services', 'Services', [
    fr_hero('Services', 'Full loads, part loads, refrigerated and dedicated fleets.', f_sky),
    sig(features('serv', 'Services', [('truck', 'Full truckload', '34-ton interlinks and tautliners.'), ('wallet', 'Part loads', 'Pay per pallet on scheduled routes.'),
                                      ('star', 'Dedicated fleet', 'Trucks and drivers branded for your business.')]), layout='numbered', kicker='Services'),
])

t.page('routes', 'Routes', [
    fr_hero('Routes', 'Daily across South Africa; weekly into SADC.', f_hills),
    sig(priced(t, 'routes', 'routes', 'Guide rates, full load', [
        ('Johannesburg → Durban', 'Daily, 34 tons.', '1 day', 18500, True), ('Johannesburg → Cape Town', 'Daily, 34 tons.', '2 days', 32000, True),
        ('Johannesburg → Gaborone', 'Daily.', '1 day', 16500, True), ('Johannesburg → Harare', 'Twice weekly.', '3 days', 52000, True),
        ('Johannesburg → Lusaka', 'Weekly.', '4 days', 78000, True), ('Johannesburg → Maputo', 'Daily.', '1 day', 21000, True)]), layout='board', kicker='Routes'),
])

t.page('fleet', 'Fleet & tracking', [
    fr_hero('Fleet & tracking', '86 trucks, every one tracked and maintained in-house.', f_yard),
    sig(features('track', 'Tracking', [('eye', 'Live map', 'Every truck, every minute.'), ('phone', 'ETA alerts', 'By SMS and email.'), ('check', 'Proof of delivery', 'Signed and photographed.')]),
        layout='numbered', kicker='Tracking'),
    gallery('trucks', 'The fleet', [f_yard, f_road, f_side, f_sky]),
])

t.page('safety', 'Safety', [
    fr_hero('Safety', 'RTMS-accredited, with drivers trained every year.', f_glow),
    sig(features('safe', 'Safety', [('users', 'Trained drivers', 'Defensive driving and fatigue management.'), ('clock', 'Rest rules', 'Enforced by tracking, not trust.'),
                                     ('shield', 'Maintained', 'Every truck serviced in our own workshop.')]), layout='numbered', kicker='Safety'),
])

t.page('about', 'About', [
    fr_hero('About Ndlela', '“Ndlela” means road. We’ve been on it since 2003.', f_red),
    statement('story', 'Our story', 'My father drove trucks to Zambia for thirty years. I started Ndlela with two of his old trucks and his rule: know the road, respect the driver, and never make a promise you can’t keep.',
              signature='Mandla Khoza, managing director'),
])

t.page('faqs', 'FAQs', [
    fr_hero('FAQs', 'Cargo, tracking, insurance and pricing.', f_dawn),
    faq('faq', 'Questions', [('What cargo?', 'General, palletised, building and refrigerated.'), ('Hazardous goods?', 'No.'), ('Tracking?', 'Live link by SMS and email.'),
                             ('Insurance?', 'Up to R2 million per load.'), ('Cross-border?', 'Botswana, Namibia, Zimbabwe, Zambia, Mozambique.'), ('Pricing?', 'Per load or pallet.')]),
])

t.page('quote', 'Quote', [
    quote('Get a freight quote', 'Send the route, load and date — we quote the same day.', ['Full truckload', 'Part load', 'Refrigerated', 'Cross-border', 'Dedicated fleet'],
          questions=[('From', 'short', [], True), ('To', 'short', [], True), ('Weight (tons) or pallets', 'short', [], False), ('Collection date', 'date', [], False)], submit='Get my quote'),
    reach(t, 'quote', 'Operations', '24/7.', '38 Dekema Road, Wadeville, Germiston', '075 000 0063'),
], menu=False)
menu_items(t, [('Services', 'services'), ('Routes', 'routes'), ('Fleet & tracking', 'fleet'), ('Safety', 'safety'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Quote', 'quote')])
t.write()

if __name__ == '__main__':
    write_slots()
