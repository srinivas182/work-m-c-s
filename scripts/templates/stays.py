"""Stays — Sprint 133a: the guest-house redesign. Three designs, each built to win the booking:

A  Safari lodge (Marula Ridge, Greater Kruger) — the Dark look: the reserve across the whole screen with the dates bar
   straight under the promise, suites as photo cards with rates, days on the reserve as a photo mosaic, what's included,
   reviews as cards and a closing photo band with "Check availability" and "WhatsApp us".
B  Boutique guest house (The Fig Tree House, Stellenbosch) — the Luxury ground: words, a short dates form and reassurance
   beside a tall photo of the house; rooms with a "Most booked" label; the hosts' note; breakfast; the area.
C  Coastal self-catering (Bluewater Stays, Umhlanga) — Modern minimal, round corners: a booking card beside the view and
   the unit, quick facts (20 m to the beach, sleeps 2–6, solar backup), units to compare, gallery, check-in by WhatsApp.

Rates, reviews, hosts and addresses are the example business's and show only in previews; owners start with "Ask us",
no reviews (hidden until real ones are added) and their own name.
"""
from lib import *



def stay_hero(t, layout, kicker, heading, text, photos, facts, button=('Check availability', '/booking'), second=('', '')):
    return sig(hero(layout, heading, text, button, second, images=photos, facts=facts), kicker=kicker)


def showcase(t, page, id, kicker, heading, rows, intro='', note='', button=('Book this room', '/booking')):
    """Rooms as showcase cards: (name, photo, sleeps, rand, description, [features], badge)."""
    b = rooms(t, page, id, heading, [r[:6] for r in rows], intro=intro, note=note, button=button, layout='showcase', kicker=kicker)
    for room, row in zip(b['props']['rooms'], rows):
        room['badge'] = row[6] if len(row) > 6 else ''
    for room, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['rooms'], rows):
        room['badge'] = row[6] if len(row) > 6 else ''
    return b


def closing(id, kicker, heading, text, photo, second=('Ask a question', '/booking')):
    """The closing photo band: “Check availability” and a quieter “Ask a question” (the booking page has WhatsApp and phone)."""
    b = sig(cta(id, heading, text, 'Check availability', '/booking'), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


# ───────────────────────── A · Safari lodge — Marula Ridge (Dark) ─────────────────────────
t = T('hospitality', 'stay-safari-lodge', 'Safari lodge', 1,
      'A private game lodge: the reserve across the whole screen with the dates bar under the promise, suites as photo cards '
      'with rates, game drives and sundowners as a photo mosaic, what’s included, guest reviews and a WhatsApp button.',
      '#C8893C', '#6B5B3E', 'lodge', 'soft')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A private game lodge in the Greater Kruger — eight thatched suites, two game drives a day and dinner under the stars.'
t.button = ('Check availability', '/booking')
t.sample('Marula Ridge Lodge', 'Greater Kruger')
t.footer_contact = dict(address='Klaserie Private Nature Reserve, Hoedspruit, Limpopo', phone='015 000 0133', whatsapp='071 000 0133',
                        email='stay@marularidge.co.za', hours='Reservations 07:00–20:00\nCheck-in from 14:00')
hero_a = t.img('hero', 'An elephant crossing a dry riverbed at sunset', 'The reserve at golden hour (landscape)', 'elephant sunset savanna', 'sunset')
pool = t.img('pool', 'The lodge pool beside the thatched main house', 'The lodge and its pool (landscape)', 'safari lodge pool thatch', 'waves')
lodge = t.img('lodge', 'The lodge deck and loungers under the trees', 'The lodge from the garden (landscape)', 'safari lodge deck loungers', 'trees')
deck = t.img('deck', 'Two chairs on a wooden deck above the bush', 'A private deck (portrait)', 'lodge deck chairs view', 'sun')
lounge = t.img('lounge', 'A shaded lounge under thatch beside the pool', 'The open-air lounge (landscape)', 'thatched outdoor lounge pool', 'sofa')
suite_river = t.img('suite-river', 'The River Suite, a king bed and arched windows', 'The best suite (landscape)', 'luxury lodge bedroom', 'bed-double')
suite_family = t.img('suite-family', 'A warm suite with a view of the bush', 'A family suite (landscape)', 'lodge bedroom bush view', 'bed-double')
suite_bath = t.img('suite-bath', 'A freestanding bath beside a window with a view', 'The bath with a view (landscape)', 'bath with a view', 'bath')
detail = t.img('detail', 'A soft robe laid on a freshly made bed', 'A small welcome detail (portrait)', 'hotel bed robe', 'bed-double')
drive = t.img('drive', 'A game-drive vehicle in the grassland at dusk', 'A game drive (landscape)', 'safari vehicle dusk south africa', 'binoculars')
rhino = t.img('rhino', 'Rhinos close to a safari vehicle', 'Rhinos on a drive (landscape)', 'rhino safari vehicle', 'binoculars')
sundowner = t.img('sundowner', 'Elephants silhouetted on a ridge at sunset', 'Sundowners (landscape)', 'elephants sunset silhouette', 'sunset')
herd = t.img('herd', 'A herd of elephants walking to the waterhole', 'Elephants on the move (landscape)', 'elephant herd waterhole', 'binoculars')
elephants = t.img('elephants', 'A family of elephants drinking at the river', 'Elephants at the water (landscape)', 'elephants drinking river', 'binoculars')
waterhole = t.img('waterhole', 'An elephant wading through shallow water', 'An elephant up close (landscape)', 'elephant river water', 'binoculars')
calf = t.img('calf', 'A mother elephant and her calf in the bush', 'Mother and calf (landscape)', 'elephant mother calf bush', 'binoculars')
savanna = t.img('savanna', 'Elephants gathered on the open savanna', 'The savanna (landscape)', 'elephants savanna south africa', 'trees')
ranger = t.img('ranger', 'A ranger standing calmly beside an elephant', 'A ranger in the bush (portrait)', 'african ranger elephant', 'users')

A_FACTS = ('Free cancellation up to 21 days before', 'Big Five reserve', 'Fly-in airstrip 20 minutes away')
SUITES = [
    ('River Suite', suite_river, '2 adults', 4950, 'A king bed, a lounge deck over the dry riverbed and a plunge pool for hot afternoons.',
     ['King bed', 'Plunge pool', 'Outdoor shower', 'River view'], 'Most booked'),
    ('Family Suite', suite_family, '2 adults + 2 children', 3850, 'Two bedrooms around a shared lounge, for families with children over six.',
     ['Two bedrooms', 'Shared lounge', 'Air-conditioning', 'Bush view'], 'Families'),
    ('Bath Suite', suite_bath, '2 adults', 4450, 'A freestanding bath at a wall of glass, for a long soak after the morning drive.',
     ['King bed', 'Bath with a view', 'Rain shower', 'Private deck'], 'Couples'),
]
DAYS = [
    ('Twice-daily game drives', 'Open vehicles, a ranger and a tracker, and never more than six guests.', drive, 0, '/safaris'),
    ('Sundowners on the ridge', 'Drinks and snacks where the elephants cross at dusk.', sundowner, 0, '/safaris'),
    ('Walking safaris', 'Three hours on foot with an armed guide — tracks, birds and trees.', rhino, 0, '/safaris'),
]

t.page('home', 'Home', [
    promo('promo', 'Winter special: stay four nights, pay for three — May to August.', 'Check dates', '/booking'),
    stay_hero(t, 'lodge', 'Greater Kruger · 8 suites · Fully inclusive', 'Wake up to elephants at the waterhole.',
              'Eight thatched suites on a private reserve, with every meal, drink and game drive included. Book direct for our best rate — the four-nights-for-three winter special is on now.',
              [hero_a], A_FACTS, ('Check availability', '/booking'), ('See the suites', '/suites')),
    statement('welcome', 'Welcome', 'A small lodge on a big reserve. Eight suites, one ranger for every six guests, and a team that has lived beside these animals all their lives. You come for the Big Five; you remember the quiet.',
              link=('Our story', '/about')),
    showcase(t, 'home', 'suites', 'Stay', 'Three ways to stay, all with a view of the bush.', SUITES,
             intro='Every suite has an outdoor shower, a private deck and a mini bar restocked daily.',
             note='Rates are per person per night sharing and include all meals, two game drives a day and local drinks.'),
    sig(cards(t, 'home', 'days', 'Days here', 'Mornings on the trail, evenings by the fire.', DAYS,
              intro='Your ranger plans each day around what the animals are doing — and what you’d like to see.'), layout='mosaic'),
    sig(features('included', 'Everything is included', [
        ('clock', 'All meals', 'Breakfast, lunch, high tea and a three-course dinner.'),
        ('car', 'Two drives a day', 'Dawn and dusk, with coffee and sundowner stops.'),
        ('truck', 'Airstrip transfers', 'From the Klaserie airstrip or Hoedspruit airport.'),
        ('message', 'Wi-Fi in every suite', 'Or switch off completely — your call.'),
        ('leaf', 'Local drinks', 'South African wines, beers and soft drinks.'),
        ('shield', 'Park fees', 'Conservation levies are in the rate — no surprises.')]),
        layout='icons', kicker='Included'),
    sig(image_text('evenings', 'Dinner in the boma', 'When the drive ends, the fire is already lit. Dinner is three courses of local, seasonal food — under the stars in the boma, or on the deck when the evenings are cool. Tell us about allergies and diets when you book and the kitchen will plan for you.',
                   lounge, side='left', button=('See dining', '/dining')),
        layout='overlap', kicker='Evenings', image2=deck['src'], image2Alt=deck['alt']),
    sig(said(t, 'home', 'Guests say', [
        ('We saw lions on the first drive and elephants from our deck at breakfast. The team remembered everything.', 'Thandi M.', 'Johannesburg · River Suite', 5),
        ('The family suite was perfect with two children. Our ranger made every drive an adventure.', 'Pieter & Lize', 'Cape Town · Family Suite', 5),
        ('Small, quiet and properly wild. Dinner in the boma was the highlight of our trip.', 'Amelia R.', 'London · Bath Suite', 5)]),
        layout='cards', kicker='Reviews'),
    sig(gallery('reserve', 'On the reserve', [elephants, herd, waterhole, calf, savanna, pool]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [
        ('How do we get to the lodge?', 'Fly to Hoedspruit (an hour from Johannesburg) and we collect you, or drive — about six hours from Johannesburg.'),
        ('Are children welcome?', 'Children over six are welcome on drives; the Family Suite sleeps two adults and two children.'),
        ('What’s included in the rate?', 'All meals, two game drives a day, local drinks, park fees and Wi-Fi.')]),
        layout='split', kicker='Good to know', intro='Getting here, children and what’s included.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Dates fill fast in winter', 'Check your dates — it takes ten seconds.', 'Book online, or ask us anything — a person answers within the hour.', ranger),
], seo_title='Private game lodge in the Greater Kruger — Marula Ridge Lodge', seo_description='Eight thatched suites on a private Big Five reserve. All meals, two game drives a day and local drinks included.')
t.sb('home', 'welcome', signature='Lerato & James Mahlangu, your hosts')


def a_hero(heading, text, photo, button=('Check availability', '/booking')):
    return stay_hero(t, 'lodge', 'Marula Ridge Lodge', heading, text, [photo], A_FACTS, button)


t.page('suites', 'Suites', [
    a_hero('Our suites', 'Eight thatched suites, each with a private deck and an outdoor shower.', suite_river),
    showcase(t, 'suites', 'suites', 'Suites', 'Choose your suite', SUITES + [
        ('Honeymoon Suite', detail, '2 adults', 5650, 'Our most private suite, at the end of the boardwalk — a deck bed for stargazing and a bath for two.',
         ['King bed', 'Deck bed', 'Bath for two', 'Private plunge pool'], 'Most private')],
             note='Check-in from 14:00, check-out by 11:00 (after the morning drive and brunch).'),
    sig(features('in-suite', 'In every suite', [
        ('droplets', 'Outdoor shower', 'Hot water, open to the sky.'), ('home', 'Private deck', 'Loungers and a view of the bush.'),
        ('clock', 'Coffee station', 'Fresh coffee and rusks for early drives.'), ('shield', 'Safe & mosquito nets', 'For your valuables and your sleep.')]),
        layout='numbered', kicker='Details'),
    text('policies', 'Good to know before you book', 'A 30% deposit secures your suite; the balance is due 30 days before arrival. Cancel up to 21 days before for a full refund of the deposit.\n\nChildren over six are welcome on game drives. The lodge is unfenced, so children under twelve stay with an adult at all times.'),
])

t.page('safaris', 'Safaris', [
    a_hero('Days on the reserve', 'Game drives at dawn and dusk, walks with a tracker and sundowners on the ridge.', drive, ('Plan my stay', '/booking')),
    sig(cards(t, 'safaris', 'days', 'Experiences', 'Choose how you spend your days', DAYS + [
        ('Star beds', 'A night on a raised deck under the stars, with a ranger nearby.', savanna, 0, '/booking')]), layout='mosaic'),
    steps('day', 'A day at Marula Ridge', [('05:30 — coffee', 'Coffee and rusks at the fire.'), ('06:00 — morning drive', 'Three hours on the reserve.'),
                                            ('10:00 — brunch', 'A long brunch on the deck.'), ('16:00 — afternoon drive', 'Out again, with sundowners at the ridge.'),
                                            ('20:00 — dinner', 'Three courses in the boma.')]),
    image_text('rangers', 'Rangers who grew up here', 'Our rangers and trackers come from the villages around the reserve. They read tracks like a newspaper and know where the lions slept last night — and every story on the way there.', ranger, side='left'),
])

t.page('dining', 'Dining', [
    a_hero('Dinner under the stars', 'Three courses in the boma, brunch on the deck and high tea before the afternoon drive.', lounge, ('Book your stay', '/booking')),
    features('meals', 'Every meal is included', [('clock', 'Early coffee', 'Coffee, tea and rusks before the morning drive.'), ('heart', 'Brunch', 'A long brunch on the deck after the drive.'),
                                                 ('gift', 'High tea', 'Cakes and savouries before the afternoon drive.'), ('star', 'Dinner', 'Three courses in the boma or on the deck.')]),
    image_text('kitchen', 'Cooked for you', 'Our chef cooks with what’s fresh from Hoedspruit’s farms — and plans around you. Vegetarian, halaal, gluten-free and children’s meals are no trouble; just tell us when you book.', deck, side='right'),
    text('drinks', 'Drinks', 'South African wines, local beers, soft drinks and house spirits are included. Premium wines and imported spirits are on a short list, charged to your bill.'),
])

t.page('about', 'Our story', [
    a_hero('Our story', 'A family lodge on a private reserve, opened in 2011.', lodge),
    statement('story', 'Our story', 'We opened with four suites and one game-drive vehicle. Today there are eight suites, the same family runs them, and a share of every stay funds the anti-poaching team that protects this reserve.',
              signature='Lerato & James Mahlangu'),
    gallery('lodge', 'The lodge', [pool, lodge, lounge, deck, detail, suite_bath]),
    accreditations('Recognised', [('Graded', 'Tourism Grading Council of South Africa'), ('Member', 'Associated Private Nature Reserves'),
                                  ('Conservation', 'A levy from every stay funds anti-poaching')]),
])

t.page('getting-here', 'Getting here', [
    a_hero('Getting here', 'An hour’s flight from Johannesburg, or six hours by road.', pool),
    steps('drive', 'By road from Johannesburg', [('N4 to Belfast', 'About two and a half hours on the toll road.'), ('R540 and R36 to Hoedspruit', 'Through Lydenburg and the Abel Erasmus Pass.'),
                                                 ('R40 north to the reserve gate', '20 minutes from Hoedspruit.'), ('Gravel to the lodge', '25 km — a normal car is fine.')]),
    text('fly', 'Flying in', 'Daily flights land at Hoedspruit Eastgate Airport from Johannesburg and Cape Town. We collect you there, or from the Klaserie airstrip if you fly in by light aircraft — transfers are included.'),
    directions('Find us', 'In the Klaserie Private Nature Reserve, north of Hoedspruit'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Getting here, children, malaria and what to pack.', waterhole),
    faq('faq', 'Questions', [
        ('What are check-in and check-out times?', 'Check-in from 14:00, in time for the afternoon drive; check-out by 11:00.'),
        ('Is it a malaria area?', 'The reserve is a low-risk malaria area. Speak to your doctor or a travel clinic before you come.'),
        ('What should we pack?', 'Neutral colours, a warm jacket for early drives (even in summer), a hat, sunscreen and binoculars.'),
        ('Do you take children?', 'Children over six are welcome on drives. The Family Suite sleeps two adults and two children.'),
        ('Is there Wi-Fi?', 'Yes, in every suite and the main lodge.'),
        ('What’s your cancellation policy?', 'Full refund of the deposit up to 21 days before arrival.')]),
])

t.page('booking', 'Book', [
    quote('Check availability', 'Tell us your dates — we reply within the hour with a quote and a link to pay the deposit.',
          ['River Suite', 'Family Suite', 'Bath Suite', 'Honeymoon Suite'],
          questions=[('Arriving', 'date', [], True), ('Leaving', 'date', [], True), ('Guests', 'choice', ['1', '2', '3', '4', '5', '6 or more'], True),
                     ('Would you like a transfer from Hoedspruit?', 'yesno', [], False)],
          details='Celebrating something? Any diets we should know about?', submit='Check availability'),
    reach(t, 'booking', 'Talk to us', 'Reservations answer from 07:00 to 20:00, every day.', 'Klaserie Private Nature Reserve, Hoedspruit, Limpopo', '015 000 0133', '071 000 0133', 'stay@marularidge.co.za'),
])
menu_items(t, [('Suites', 'suites'), ('Safaris', 'safaris'), ('Dining', 'dining'), ('Our story', 'about'), ('Getting here', 'getting-here'), ('Book', 'booking')])
footer_links(t, [('Suites', 'suites'), ('Getting here', 'getting-here'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Boutique guest house — The Fig Tree House (Luxury) ─────────────────────────
t = T('hospitality', 'stay-boutique-guesthouse', 'Boutique guest house', 2,
      'A small guest house run by its hosts: the words and a dates form beside a tall photo of the house, rooms with a '
      '“Most booked” label and “Book this room”, breakfast, the hosts’ note, the area and how to get there.',
      '#2F3B2F', '#C9A96E', 'elegant', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A restored 1920s farmhouse a short walk from town — six quiet rooms, breakfast under the fig tree.'
t.button = ('Book a room', '/booking')
t.sample('The Fig Tree House', 'Stellenbosch')
t.footer_contact = dict(address='12 Fig Lane, Stellenbosch, Western Cape', phone='021 000 0133', whatsapp='072 000 0133',
                        email='hello@figtreehouse.co.za', hours='Reception 07:00–20:00\nCheck-in 14:00–19:00')
house = t.img('house', 'The whitewashed gable of the house behind an old tree', 'The house (portrait)', 'cape dutch house tree', 'home')
manor = t.img('manor', 'The house among the vines', 'The house and the vines (landscape)', 'cape dutch manor vineyard', 'home')
garden_b = t.img('garden', 'A garden path between roses and a wine barrel', 'The garden (landscape)', 'garden path roses vineyard', 'flower')
breakfast = t.img('breakfast', 'Breakfast on a wooden table in the garden', 'Breakfast outside (portrait)', 'breakfast table garden', 'coffee')
patio = t.img('patio', 'A rustic breakfast laid on the patio', 'Breakfast on the patio (portrait)', 'rustic breakfast patio', 'coffee')
coffee = t.img('coffee', 'Coffee and a vine on a sunlit table', 'A quiet morning (portrait)', 'coffee vine table sunlight', 'coffee')
room_garden = t.img('room-garden', 'A calm room with a wooden bed and garden light', 'The Garden Room (landscape)', 'guest bedroom wooden bed light', 'bed-double')
room_vine = t.img('room-vineyard', 'A spacious suite with a king bed and soft light', 'The Vineyard Suite (landscape)', 'spacious bedroom king bed', 'bed-double')
room_loft = t.img('room-loft', 'A bright room with wooden furniture and green walls', 'The Loft (landscape)', 'bedroom wooden furniture green', 'bed-double')
room_cottage = t.img('room-cottage', 'A warm room with a carved bed and a rocking chair', 'The Cottage (landscape)', 'cosy bedroom wooden bed', 'bed-double')
pool_b = t.img('pool', 'The pool with the mountains beyond', 'The pool (landscape)', 'pool mountain view winelands', 'waves')
vines = t.img('vines', 'Vineyards beneath the mountains in summer', 'The vineyards (landscape)', 'vineyard mountains franschhoek', 'grape')
wine = t.img('wine', 'Glasses of red wine beside a protea', 'Wine tasting (portrait)', 'red wine protea', 'wine')
cellar = t.img('cellar', 'A glass of red on an oak barrel in a cellar', 'A cellar (portrait)', 'wine glass barrel cellar', 'wine')
dinner = t.img('dinner', 'A table set for dinner under the trees', 'Dinner outside (portrait)', 'dinner table under trees', 'utensils')
entrance = t.img('entrance', 'Benches at the arched entrance of an old wine estate', 'A wine estate (portrait)', 'wine estate entrance benches', 'home')
mountain = t.img('mountain', 'The town beneath the mountain', 'The town and mountain (landscape)', 'stellenbosch mountain town', 'mountain')

B_FACTS = ('Breakfast included', 'Free cancellation up to 7 days before', '9 minutes’ walk to town')
ROOMS_B = [
    ('Garden Room', room_garden, '2', 1650, 'Opens onto the lawn and the old fig tree. Our most-booked room for couples.',
     ['King bed', 'Garden patio', 'Rain shower'], 'Most booked'),
    ('Vineyard Suite', room_vine, '2', 2250, 'Upstairs, with a private balcony over the vines and a deep bath for two.',
     ['King bed', 'Balcony', 'Bath & shower'], 'Best view'),
    ('The Loft', room_loft, '2 + 1 child', 1850, 'Under the old roof beams, with a sleeper couch for a child.',
     ['Queen bed', 'Sleeper couch', 'Air-conditioning'], ''),
]

t.page('home', 'Home', [
    promo('promo', 'Book direct for our best rate — breakfast always included.', 'Book a room', '/booking'),
    stay_hero(t, 'host', 'Guest house · Stellenbosch', 'Stellenbosch’s quietest weekend away.',
              'Six rooms in a restored 1920s farmhouse, breakfast under the fig tree and a pool for the afternoon. Book direct and we’ll reserve your wine tastings — free.',
              [house], B_FACTS, ('Check availability', '/booking'), ('See the rooms', '/rooms')),
    showcase(t, 'home', 'rooms', 'Rooms', 'Choose your room.', ROOMS_B,
             intro='Every room has air-conditioning, fast Wi-Fi, a good coffee machine and breakfast in the rate.',
             note='Rates per room per night, breakfast for two included.'),
    statement('hosts', 'Your hosts', 'We bought this house in 2019 and run it ourselves. We’ll show you to your room, tell you where the locals eat, book the tastings worth doing — and then leave you in peace.',
              link=('Our story', '/about')),
    sig(image_text('breakfast', 'Breakfast under the fig tree', 'Every morning from 07:30: bread from the bakery down the road, fruit from the market, eggs any way you like them and proper coffee. In winter we light the fire and serve it in the kitchen.',
                   breakfast, side='right', button=('See breakfast', '/breakfast')),
        layout='overlap', kicker='Mornings', image2=coffee['src'], image2Alt=coffee['alt']),
    sig(features('included', 'Included with every stay', [
        ('heart', 'Cooked breakfast', 'Local bread, fruit and eggs your way.'), ('droplets', 'Saltwater pool', 'With loungers and a mountain view.'),
        ('car', 'Secure parking', 'Behind the gate, with EV charging.'), ('calendar', 'Tastings booked', 'And dinner tables, when they’re hard to get.'),
        ('clock', 'Late check-out', 'Until 12:00, whenever we can.'), ('message', 'Fast Wi-Fi', 'In every room and the garden.')]),
        layout='numbered', kicker='The little things'),
    sig(cards(t, 'home', 'area', 'The area', 'Stay a while — there’s plenty to do.', [
        ('Wine tastings', 'Over 150 estates within half an hour — we’ll book the best.', wine, 0, '/area'),
        ('Dorp Street & the village', 'Galleries, cafés and oak-lined streets, nine minutes’ walk.', mountain, 0, '/area'),
        ('Long lunches', 'Estate restaurants among the vines, booked for you.', dinner, 0, '/area')],
        intro='Tell us what you enjoy and we’ll plan your days.'), layout='cards'),
    sig(said(t, 'home', 'Guests say', [
        ('The breakfast alone is worth the trip. Spotless room, lovely garden.', 'Lerato', 'Pretoria · Garden Room', 5),
        ('Walking distance to town but so peaceful. Anna booked us three tastings.', 'James', 'Durban · The Loft', 5),
        ('Our third stay. The Vineyard Suite at sunset is perfect.', 'Nadia', 'Cape Town · Vineyard Suite', 5)]),
        layout='cards', kicker='Reviews'),
    sig(gallery('house', 'The house', [manor, garden_b, pool_b, patio, room_cottage, vines]), layout='editorial', kicker='Gallery', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [
        ('What time is check-in?', 'From 14:00 to 19:00. Arriving later? Message us and we’ll leave a key in a lockbox.'),
        ('Is breakfast included?', 'Always — cooked to order, from 07:30 to 10:00.'),
        ('How far is the airport?', '45 minutes to Cape Town International. We can arrange a transfer.')]),
        layout='split', kicker='Good to know', intro='Check-in, breakfast and getting here.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book direct', 'Your room under the fig tree is waiting.', 'Our best rate is always here — and a person answers WhatsApp within the hour.', entrance),
], seo_title='Boutique guest house in Stellenbosch — The Fig Tree House', seo_description='Six quiet rooms in a restored farmhouse, a short walk from town. Breakfast included, wine tastings booked for you.')
t.sb('home', 'hosts', signature='Anna & Marco, your hosts')


def b_hero(heading, text, photo, button=('Check availability', '/booking')):
    return stay_hero(t, 'host', 'The Fig Tree House', heading, text, [photo], B_FACTS, button)


t.page('rooms', 'Rooms', [
    b_hero('Our rooms', 'Six rooms, each different — all quiet, all with breakfast included.', room_vine),
    showcase(t, 'rooms', 'rooms', 'Rooms', 'Choose your room', ROOMS_B + [
        ('The Cottage', room_cottage, '2 + 2 children', 2450, 'A cottage at the bottom of the garden with its own kitchenette and stoep — for families or longer stays.',
         ['Queen bed', 'Bunk room', 'Kitchenette'], 'Families')],
             note='Check-in 14:00–19:00, check-out by 10:30. Rates per room per night, breakfast for two included.'),
    sig(features('in-room', 'In every room', [
        ('star', 'Good beds', 'Pocket-sprung mattresses and cotton linen.'), ('clock', 'Coffee machine', 'And a tin of homemade rusks.'),
        ('shield', 'Air-conditioning', 'And heated blankets in winter.'), ('droplets', 'Rain shower', 'Local, refillable soaps.')]),
        layout='numbered', kicker='Details'),
    text('policies', 'Good to know before you book', 'A 50% deposit secures your room; the rest is paid on arrival. Cancel up to 7 days before for a full refund of the deposit.\n\nThe house is not suitable for children under 4, except in The Cottage. Sorry — no pets.'),
])

t.page('breakfast', 'Breakfast', [
    b_hero('Breakfast', 'Served under the fig tree from 07:30 — or by the fire in winter.', breakfast, ('Book a room', '/booking')),
    image_text('table', 'What’s on the table', 'Sourdough from the bakery down the road, butter, preserves we make in summer, fruit from the Saturday market, yoghurt and granola. Then eggs any way you like them, a full farm breakfast, or our French toast with figs from the tree.', patio, side='left'),
    features('diets', 'Every diet, gladly', [('leaf', 'Vegetarian & vegan', 'Tell us when you book.'), ('heart', 'Gluten-free', 'Bread and granola, made for you.'),
                                            ('clock', 'Early starts', 'A packed breakfast for early tastings or flights.'), ('star', 'Celebrations', 'Bubbles with breakfast, on request.')]),
    text('coffee', 'Coffee, properly', 'Beans roasted in Stellenbosch, ground fresh every morning, and a machine in every room for your second cup.'),
])

t.page('area', 'The area', [
    b_hero('The area', 'Wine estates, mountain walks and the oak-lined village — all close by.', vines, ('Plan my stay', '/booking')),
    sig(cards(t, 'area', 'do', 'Things to do', 'Our favourite days out', [
        ('Wine tastings', 'From big estates to tiny cellars — we know the people.', wine, 0, '/booking'),
        ('Estate lunches', 'Long tables among the vines; we’ll book.', dinner, 0, '/booking'),
        ('Old cellars', 'Tours of cellars dug in the 1700s.', cellar, 0, '/booking'),
        ('Historic estates', 'Gables, oaks and gardens open to visitors.', entrance, 0, '/booking'),
        ('The village', 'Dorp Street’s galleries and cafés, nine minutes’ walk.', mountain, 0, '/booking'),
        ('Mountain walks', 'Trails on Stellenbosch Mountain, from an hour to a day.', manor, 0, '/booking')]), layout='mosaic'),
    text('plan', 'Let us plan it', 'Tell us what you enjoy when you book — wine, food, walking, art — and we’ll suggest a plan for each day and make the bookings that need making.'),
])

t.page('about', 'Our story', [
    b_hero('Our story', 'A 1920s farmhouse, restored room by room.', manor),
    statement('story', 'Our story', 'We found the house empty in 2019, the fig tree already old. Two years of weekends later it had six rooms, a pool and a kitchen that smells of coffee by seven. We still live here, and we still make breakfast ourselves.',
              signature='Anna & Marco'),
    gallery('house', 'The house', [house, garden_b, pool_b, room_garden, coffee, patio]),
    accreditations('Recognised', [('Graded', 'Tourism Grading Council of South Africa'), ('Member', 'Stellenbosch Wine Routes'),
                                  ('Green', 'Solar power and water-wise garden')]),
])

t.page('getting-here', 'Getting here', [
    b_hero('Getting here', '45 minutes from Cape Town airport, 9 minutes’ walk from the village.', mountain),
    steps('drive', 'From Cape Town International', [('N2 towards Somerset West', 'About 15 minutes.'), ('R310 to Stellenbosch', 'Through the vines, 25 minutes.'),
                                                    ('Into town', 'Follow Merriman Avenue towards the mountain.'), ('Fig Lane', 'Third gate on the left — we’ll open it for you.')]),
    text('parking', 'Parking & transfers', 'Free, secure parking behind the gate, with an EV charger. We can book an airport transfer, or a driver for wine tastings so nobody has to drive.'),
    directions('Find us', 'Fig Lane, off Merriman Avenue, a short walk from Dorp Street'),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Check-in, breakfast, children and getting around.', garden_b),
    faq('faq', 'Questions', [
        ('What time is check-in?', 'From 14:00 to 19:00. Arriving later? We’ll leave a key in a lockbox.'),
        ('What time is check-out?', 'By 10:30 — later when we can.'),
        ('Do you welcome children?', 'Children over 4 in the main house; any age in The Cottage.'),
        ('Do we need a car?', 'Not for town. For tastings, we can book a driver or a wine tram.'),
        ('Is there load-shedding backup?', 'Yes — solar power and batteries keep the lights, Wi-Fi and coffee going.'),
        ('What’s your cancellation policy?', 'Full refund of the deposit up to 7 days before.')]),
])

t.page('booking', 'Book', [
    quote('Book a room', 'Tell us your dates and which room you’d like — we reply within the hour.', ['Garden Room', 'Vineyard Suite', 'The Loft', 'The Cottage'],
          questions=[('Arriving', 'date', [], True), ('Leaving', 'date', [], True), ('Guests', 'choice', ['1', '2', '3', '4'], True),
                     ('Would you like us to book wine tastings?', 'yesno', [], False)],
          details='Anything we should know?', submit='Check availability'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp is quickest — we answer from 07:00 to 20:00.', '12 Fig Lane, Stellenbosch, Western Cape', '021 000 0133', '072 000 0133', 'hello@figtreehouse.co.za'),
])
menu_items(t, [('Rooms', 'rooms'), ('Breakfast', 'breakfast'), ('The area', 'area'), ('Our story', 'about'), ('Getting here', 'getting-here'), ('Book', 'booking')])
footer_links(t, [('Rooms', 'rooms'), ('Getting here', 'getting-here'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── C · Coastal self-catering — Bluewater Stays (Modern minimal) ─────────────────────────
t = T('hospitality', 'stay-coastal', 'Coastal self-catering', 3,
      'Self-catering units by the sea: a booking card beside the view and the unit, quick facts (beach, sleeps, backup power), '
      'units to compare with “Most booked” labels, a gallery, check-in by WhatsApp and booking direct with no fees.',
      '#0E6E8C', '#F2C14E', 'clean', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Four self-catering units on the promenade — ocean decks, braai areas and fast Wi-Fi, 20 steps from the sand.'
t.button = ('Book now', '/booking')
t.sample('Bluewater Stays', 'Umhlanga')
t.footer_contact = dict(address='Lagoon Drive, Umhlanga, KwaZulu-Natal', phone='031 000 0133', whatsapp='073 000 0133',
                        email='book@bluewaterstays.co.za', hours='WhatsApp 07:00–21:00\nSelf check-in from 14:00')
beach = t.img('beach', 'The beach and lighthouse from the promenade', 'The beach (portrait)', 'umhlanga beach lighthouse', 'waves')
unit_view = t.img('unit-view', 'A bright room opening onto a sea-view balcony', 'A unit and its view (portrait)', 'apartment room sea view balcony', 'sofa')
lighthouse = t.img('lighthouse', 'The lighthouse and beachfront on a sunny day', 'The beachfront (landscape)', 'umhlanga lighthouse beachfront', 'waves')
coast = t.img('coast', 'Bush-covered dunes running down to the sea', 'The coastline (portrait)', 'umhlanga coastline dunes', 'waves')
promenade = t.img('promenade', 'The boardwalk along the bush above the beach', 'The promenade (landscape)', 'beach boardwalk greenery', 'footprints')
pier = t.img('pier', 'The pier’s arches at sunset', 'The pier at sunset (landscape)', 'umhlanga pier sunset', 'sunset')
dawn = t.img('dawn', 'The pier lit up at dawn', 'Sunrise (landscape)', 'pier sunrise ocean', 'sun')
deck_c = t.img('deck', 'A balcony with chairs facing the sea and the city', 'A sea-facing deck (portrait)', 'balcony chairs ocean view', 'sun')
balcony = t.img('balcony', 'A sliding door open to a sea-view balcony', 'A balcony (portrait)', 'balcony curtains ocean view', 'sun')
lounge_c = t.img('lounge', 'A lounge on a covered balcony above the sea', 'A lounge (portrait)', 'covered balcony lounge sea', 'sofa')
studio = t.img('studio', 'A studio with a king bed and a balcony', 'The Ocean Studio (landscape)', 'studio apartment bed balcony', 'bed-double')
suite_c = t.img('suite', 'A living room with an open deck and the sea beyond', 'The Deck Suite (landscape)', 'living room open deck sea', 'sofa')
family = t.img('family', 'A pool with loungers and umbrellas in the sun', 'The Family House pool (landscape)', 'pool loungers umbrellas', 'waves')
sunset_c = t.img('sunset', 'A deck at sunset looking out to sea', 'Sunset from a deck (portrait)', 'seaside deck sunset', 'sunset')
dusk = t.img('dusk', 'The lighthouse at dusk over a calm sea', 'Dusk on the beach (landscape)', 'lighthouse dusk beach', 'moon')
window = t.img('window', 'Sunlight through floor-to-ceiling windows over the sea', 'Morning light (portrait)', 'window sea view sunlight', 'sun')

C_FACTS = ('You won’t pay yet', 'Free cancellation up to 7 days before', 'Book direct — no booking fees')
UNITS = [
    ('Ocean Studio', studio, '2', 1250, 'A queen bed, a kitchenette and a balcony facing the sea. Perfect for couples or working away.',
     ['Queen bed', 'Sea view', 'Kitchenette', 'Desk'], 'Most booked'),
    ('Deck Suite', suite_c, '2', 1650, 'A king bed and a big private deck with an outdoor shower and a braai.',
     ['King bed', 'Private deck', 'Outdoor shower', 'Braai'], 'Couples'),
    ('Family House', family, '6', 2900, 'Three bedrooms, two bathrooms, a pool and a braai — the beach is across the road.',
     ['3 bedrooms', 'Pool', 'Braai', 'Washing machine'], 'Families'),
]

t.page('home', 'Home', [
    promo('promo', 'Stay 7 nights, pay for 6 — outside school holidays.', 'Check dates', '/booking'),
    stay_hero(t, 'coast', 'Umhlanga · 4 units · Self-catering', 'Wake up 20 steps from the sea.',
              'Four self-catering units on the promenade, with ocean decks, braai areas and fast Wi-Fi. Book direct and save the booking-site fees — summer weekends go first.',
              [beach, unit_view], C_FACTS, ('Check availability', '/booking'), ('See the units', '/units')),
    stats('facts', 'At a glance', [('20 m', 'to the beach'), ('2–6', 'guests per unit'), ('4', 'units'), ('Solar', 'backup power')],
          note='Free, secure parking inside the gate. Pet-friendly ground-floor units on request.'),
    showcase(t, 'home', 'units', 'Units', 'Something for every trip.', UNITS,
             intro='Every unit has a full kitchen, a smart TV, a washing machine and a deck facing the sea.',
             note='Rates per unit per night. Linen, towels and beach towels included.', button=('Book', '/booking')),
    sig(gallery('gallery', 'See it before you come.', [lighthouse, deck_c, balcony, lounge_c, pier, promenade]), layout='editorial', kicker='Gallery', linkLabel='', linkHref=''),
    sig(features('included', 'Everything you need', [
        ('home', 'Full kitchen', 'Oven, hob, fridge, kettle, coffee plunger.'), ('droplets', 'Washing machine', 'In every unit, with pegs and a line.'),
        ('message', 'Fast Wi-Fi', 'Fibre, fast enough for video calls.'), ('shield', 'Solar backup', 'No load-shedding worries.'),
        ('car', 'Secure parking', 'One bay per unit, inside the gate.'), ('gift', 'Beach kit', 'Towels, an umbrella and two chairs.')]),
        layout='icons', kicker='Included'),
    steps('checkin', 'Check-in is simple', [('Book', 'Choose your dates and unit — you won’t pay yet.'), ('Confirm', 'We send a quote; pay 50% to confirm.'),
                                             ('Arrive', 'Your door code comes by WhatsApp on the day.'), ('Relax', 'The beach is across the road.')]),
    sig(said(t, 'home', 'Guests say', [
        ('Fell asleep to the waves every night. The kitchen had everything we needed.', 'Sipho N.', 'Family House · February', 5),
        ('Check-in by WhatsApp was so easy. Spotless, and right on the promenade.', 'Megan K.', 'Deck Suite · January', 5),
        ('Solar meant no load-shedding worries. We’ve booked again for July.', 'Ravi P.', 'Ocean Studio · January', 5)]),
        layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Questions guests ask', [
        ('How do I check in?', 'Self check-in from 14:00, with a code we send by WhatsApp on the day.'),
        ('Do I pay a deposit?', '50% to confirm, the rest 7 days before. Cancel free until then.'),
        ('Are towels and linen included?', 'Yes — plus beach towels and an umbrella for each unit.')]),
        layout='split', kicker='Good to know', intro='Check-in, deposits and what’s included.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Your dates might still be free', 'Check in seconds.', 'Or ask us anything on WhatsApp — we answer from 07:00 to 21:00.', sunset_c),
], seo_title='Self-catering by the beach in Umhlanga — Bluewater Stays', seo_description='Four self-catering units 20 m from the beach, with sea-facing decks, braais, fast Wi-Fi and solar backup. Book direct, no fees.')


def c_hero(heading, text, photos, button=('Check availability', '/booking')):
    return stay_hero(t, 'coast', 'Bluewater Stays', heading, text, photos, C_FACTS, button)


t.page('units', 'Units', [
    c_hero('Our units', 'Four units on the promenade — from a studio for two to a house for six.', [unit_view, studio]),
    showcase(t, 'units', 'units', 'Units', 'Compare the units', UNITS + [
        ('Garden Flat', lounge_c, '4', 1850, 'Two bedrooms on the ground floor, with a garden and a gate to the promenade. Pets welcome.',
         ['2 bedrooms', 'Garden', 'Pet-friendly', 'Braai'], 'Pet-friendly')],
             note='Rates per unit per night; minimum two nights, five in December.', button=('Book', '/booking')),
    sig(features('in-unit', 'In every unit', [
        ('home', 'Full kitchen', 'Cook a feast, or just make coffee.'), ('star', 'Smart TV', 'Sign in to your own streaming.'),
        ('droplets', 'Washing machine', 'Sand-proof holidays.'), ('shield', 'Safe & alarm', 'And 24-hour security on the gate.')]),
        layout='numbered', kicker='Details'),
    text('rules', 'Good to know', 'Check-in from 14:00, check-out by 10:00. No parties or events, and quiet after 22:00 — the neighbours are on holiday too. Smoking on the decks only.'),
])

t.page('gallery', 'Gallery', [
    c_hero('Gallery', 'The units, the decks and the beach across the road.', [lighthouse, deck_c]),
    gallery('photos', 'The units', [studio, suite_c, family, lounge_c, balcony, window]),
    gallery('beach', 'The beach', [beach, coast, promenade, pier, dawn, dusk]),
])

t.page('area', 'The area', [
    c_hero('The area', 'The promenade, the pier, rock pools and good coffee — all on foot.', [coast, promenade]),
    sig(cards(t, 'area', 'do', 'Things to do', 'Out the door and onto the sand', [
        ('The promenade', 'Three kilometres of boardwalk for walks, runs and prams.', promenade, 0, '/booking'),
        ('The pier at sunset', 'Five minutes’ walk — bring a camera.', pier, 0, '/booking'),
        ('Rock pools & the lighthouse', 'Best at low tide, with children.', lighthouse, 0, '/booking')]), layout='mosaic'),
    text('eat', 'Eat & shop', 'Cafés and restaurants on Lighthouse Road are a five-minute walk; a supermarket is 400 m away for your first shop. Gateway mall is a ten-minute drive.'),
])

t.page('long-stays', 'Long stays', [
    c_hero('Long stays & remote work', 'Weekly and monthly rates, fibre Wi-Fi and a desk with a view.', [window, studio], ('Ask about long stays', '/booking')),
    sig(features('work', 'Made for working away', [
        ('message', 'Fibre Wi-Fi', 'Fast enough for video calls, all day.'), ('shield', 'Solar backup', 'Your calls don’t drop when the power does.'),
        ('home', 'A real desk', 'And a proper chair, facing the sea.'), ('droplets', 'Weekly clean', 'Fresh linen and towels every week.')]),
        layout='icons', kicker='Work'),
    offers(t, 'long-stays', 'rates', 'Long-stay rates', [
        ('A week', ['7 nights for the price of 6', 'Mid-stay clean', 'Any unit'], 7500, False, 'Ask about a week', '/booking'),
        ('A month', ['30 nights at a monthly rate', 'Weekly clean & linen', 'Ocean Studio or Garden Flat'], 22500, True, 'Ask about a month', '/booking'),
        ('Three months', ['Our best monthly rate', 'Weekly clean & linen', 'Parking for a second car'], 19500, False, 'Ask about three months', '/booking')],
           intro='Outside school holidays. Prices are a guide — ask for your dates.'),
    text('how', 'How long stays work', 'Pay a month’s deposit to confirm and then month by month. Utilities, Wi-Fi and a weekly clean are included; we only ask that you give us two weeks’ notice if your plans change.'),
])

t.page('getting-here', 'Getting here', [
    c_hero('Getting here', '15 minutes from King Shaka International Airport.', [lighthouse, window]),
    steps('drive', 'From King Shaka International', [('M4 south', 'Along the coast, about 12 minutes.'), ('Umhlanga Rocks Drive', 'Towards the lighthouse.'),
                                                     ('Lagoon Drive', 'Our gate is on the left, before the lagoon.'), ('Your bay', 'Your parking number comes with your door code.')]),
    text('transfers', 'Transfers', 'We can book an airport transfer for you — about R450 each way for up to four people with luggage.'),
    directions('Find us', 'On Lagoon Drive, across the road from the beach'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Check-in, deposits, parking and pets.', [dusk, balcony]),
    faq('faq', 'Questions', [
        ('How do I check in?', 'Self check-in from 14:00 — your door code comes by WhatsApp on the day.'),
        ('Do I pay a deposit?', '50% to confirm, the rest 7 days before. Cancel for free until then.'),
        ('Is there parking?', 'Yes — one secure bay per unit, inside the gate.'),
        ('Are pets allowed?', 'In the Garden Flat, by arrangement.'),
        ('Is there backup power?', 'Yes — solar and batteries run the lights, Wi-Fi, fridge and TV.'),
        ('Are towels and linen included?', 'Yes, plus beach towels, an umbrella and two chairs per unit.')]),
])

t.page('booking', 'Book', [
    quote('Book your stay', 'Choose your dates and unit — you won’t pay yet. We reply within the hour with a quote.', ['Ocean Studio', 'Deck Suite', 'Family House', 'Garden Flat'],
          questions=[('Arriving', 'date', [], True), ('Leaving', 'date', [], True), ('Guests', 'choice', ['1', '2', '3', '4', '5', '6'], True),
                     ('Bringing a pet?', 'yesno', [], False)],
          details='Anything we should know?', submit='Check availability'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp is quickest — we answer from 07:00 to 21:00.', 'Lagoon Drive, Umhlanga, KwaZulu-Natal', '031 000 0133', '073 000 0133', 'book@bluewaterstays.co.za'),
])
menu_items(t, [('Units', 'units'), ('Gallery', 'gallery'), ('Long stays', 'long-stays'), ('The area', 'area'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Units', 'units'), ('Long stays', 'long-stays'), ('Getting here', 'getting-here'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
