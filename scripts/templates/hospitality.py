"""Hospitality — Signature (Sprint 46): guesthouse & lodge, restaurant, café & bakery.

Judged side by side with the live demos of the leading ThemeForest hospitality themes (Hoteller, Bellevue, Laurent,
Dolcino). Three looks, each its own: a lodge on the Sabie River in red earth and sage with a booking bar on its opening
photo (Lodge type, the Luxury ground); a Pan-African dining room by candlelight in wine and brass, opening on a
reservation strip, its menu set like a printed card (Brasserie type, the Dark look); and a bakehouse in cocoa and honey
with round photos, a turning stamp and a counter-board menu (Bakehouse type, round corners).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Guesthouse & lodge — Signature stay ─────────────────────────
t = T('hospitality', 'hospitality-hotel', 'Guesthouse & lodge', 1,
      'Signature stay: a guesthouse or lodge — a wide opening photo with a booking bar (dates and guests), rooms with '
      'large photos, experiences, breakfast on the deck, and an enquiry form that arrives with the dates filled in.',
      '#8C4A2F', '#9DB08A', 'lodge', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A riverside guesthouse ten minutes from Kruger’s Phabeni Gate — eight rooms, breakfast on the deck, and safaris arranged for you.'
t.button = ('Check availability', '/booking')
t.sample('Ndlovu River Lodge', 'Hazyview')
t.footer_contact = dict(address='R536, Sabie River, Hazyview, Mpumalanga', phone='013 000 0019', whatsapp='071 000 0019',
                        email='stay@ndlovuriverlodge.co.za', hours='Reception 07:00–21:00\nCheck-in from 14:00')
hero_img = t.img('hero', 'The lodge’s thatched roofs and pool beside the water', 'The lodge, its pool and the view (landscape)', 'safari lodge pool thatch', 'waves')
lodge = t.img('lodge', 'The lodge deck with loungers under the trees', 'The lodge from the garden (landscape)', 'safari lodge deck loungers', 'trees')
deck = t.img('deck', 'Breakfast chairs on the deck above the bush', 'The deck in the morning (portrait)', 'lodge deck chairs view', 'sun')
river = t.img('room-river', 'The River Suite, a king bed and the view', 'The best room, with its view (landscape)', 'hotel bedroom view windows', 'bed-double')
garden = t.img('room-garden', 'The Garden Room in warm afternoon light', 'A warm, simple room (landscape)', 'lodge bedroom south africa', 'bed-double')
bath = t.img('room-bath', 'A freestanding bath beside a window with a view', 'The bath with a view (landscape)', 'bath with a view', 'bath')
detail = t.img('detail', 'A soft robe laid out on a freshly made bed', 'A small welcome detail (portrait)', 'hotel bed robe', 'bed-double')
elephants = t.img('elephants', 'A family of elephants drinking at a waterhole', 'Elephants at the water (landscape)', 'elephants waterhole family', 'binoculars')
sunset = t.img('sunset', 'Elephants on the riverbank at sunset', 'Sunset over the river (landscape)', 'elephants sunset silhouette', 'sunset')
waterhole = t.img('waterhole', 'An elephant cooling off in the river', 'An elephant up close (landscape)', 'elephant river water', 'binoculars')
drive = t.img('drive', 'A game-drive vehicle in the grassland at dusk', 'A game drive (landscape)', 'safari vehicle dusk south africa', 'binoculars')
rhino = t.img('rhino', 'Rhinos close to a safari vehicle', 'Rhinos on a game drive (landscape)', 'rhino safari vehicle', 'binoculars')
herd = t.img('herd', 'A herd of elephants crossing the open bush', 'Elephants on the move (landscape)', 'elephant herd kruger', 'binoculars')
calf = t.img('calf', 'A mother elephant and her calf in the bush', 'A mother and calf (landscape)', 'elephant mother calf bush', 'binoculars')
savanna = t.img('savanna', 'Elephants gathered on the open savanna', 'The savanna (landscape)', 'elephants savanna south africa', 'trees')
ranger = t.img('ranger', 'A ranger standing calmly beside an elephant', 'A guide in the bush (portrait)', 'african ranger elephant', 'users')

FACTS = ('10 min from Kruger’s Phabeni Gate', 'Breakfast included', 'Free Wi-Fi & secure parking')

ROOMS = [
    ('River Suite', river, '2 adults', 2450, 'Our largest room, with a private stoep over the Sabie River — elephants often come down to drink at dusk.',
     ['King bed', 'River view', 'Private stoep', 'Air-conditioning']),
    ('Bush Bath Suite', bath, '2 adults', 2650, 'A freestanding bath by a wall of glass, for a long soak after an early game drive.',
     ['King bed', 'Bath with a view', 'Rain shower', 'Coffee station']),
    ('Garden Room', garden, '2 adults + 1 child', 1650, 'A warm, quiet room opening onto the garden, a few steps from the pool.',
     ['Queen bed', 'Garden patio', 'Fan & heater', 'Walk-in shower']),
]

t.page('home', 'Home', [
    promo('promo', 'Stay three nights, pay for two — Sunday to Thursday until 31 January.', 'Check dates', '/booking'),
    sig(hero('stay', 'Wake up to elephants at the river.', 'A small guesthouse on the Sabie River, ten minutes from Kruger — eight rooms, breakfast on the deck, and safaris arranged for you.',
             ('Check availability', '/booking'), ('See the rooms', '/rooms'), [hero_img], facts=FACTS),
        kicker='Guesthouse · Hazyview'),
    statement('welcome', 'Welcome', 'Eight rooms, one river, and a team who know the park by heart. We’ll book your game drives, pack your breakfast for the gate, and have a fire going when you get back.',
              link=('Our story', '/about')),
    rooms(t, 'home', 'rooms', 'Rooms & suites', ROOMS, intro='Every room has its own entrance, a good bed and breakfast on the deck.',
          note='Rates are per room per night, breakfast included. Children under 4 stay free.', kicker='Stay'),
    cards(t, 'home', 'experiences', 'Experiences', 'Days you’ll talk about for years', [
        ('Kruger day safari', 'An open vehicle, a guide who grew up here, and a picnic breakfast in the park.', drive, 1450, '/safaris'),
        ('Sunset on the river', 'A short guided walk to the water as the elephants come down to drink.', sunset, 380, '/safaris'),
        ('Rhino & big-five drive', 'An early start for the best chance of rhino, lion and leopard.', rhino, 1650, '/safaris'),
    ], intro='Arranged at reception — tell us when you book and we’ll plan your days.'),
    sig(image_text('breakfast', 'Breakfast on the deck', 'Every morning from 06:30: filter coffee, fresh fruit, eggs the way you like them and a view of the river. Leaving for the park at dawn? We’ll pack breakfast for you to eat at the gate.', deck, side='left',
                   button=('Plan your stay', '/booking')),
        layout='overlap', kicker='Mornings', image2=lodge['src'], image2Alt=lodge['alt']),
    sig(features('included', 'Every stay includes', [
        ('clock', 'Breakfast', 'On the deck, or packed for the park.'), ('shield', 'Secure parking', 'Behind the gate, under shade.'),
        ('message', 'Free Wi-Fi', 'Fast enough for a video call.'), ('droplets', 'Pool', 'Salt-water, beside the river.'),
        ('leaf', 'Braai & boma', 'Firewood on the house.'), ('calendar', 'Safaris arranged', 'Gate times, guides and permits.')]),
        layout='numbered', kicker='Included'),
    sig(said(t, 'home', 'Guests say', [('We watched elephants from our stoep with a coffee. Then Sipho found us a leopard in the park.', 'Anna & Mark', 'River Suite, March', 5),
                                       ('Warm, unfussy and spotless. The packed breakfast at the gate was genius.', 'Kagiso M.', 'Garden Room', 5),
                                       ('The best base for Kruger — close to the gate but completely peaceful.', 'The Pillays', 'Family stay', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('lodge', 'At the lodge', [elephants, detail, waterhole, herd, calf, savanna]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [('How far are you from Kruger?', 'Ten minutes to Phabeni Gate and twenty to Paul Kruger Gate.'),
                                 ('Is breakfast included?', 'Yes — on the deck, or packed for the park if you leave early.'),
                                 ('Can you book game drives for us?', 'Yes. Tell us your dates and we’ll arrange guides and gate times.')]),
        layout='split', kicker='Good to know', intro='Kruger, breakfast and safaris.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Your room by the river is waiting.', 'Choose your dates — we reply within the hour.', 'Check availability', '/booking'),
        layout='photo', kicker='Book', image=ranger['src'], imageAlt=ranger['alt']),
], seo_title='Guesthouse near Kruger in Hazyview — rooms on the Sabie River', seo_description='A riverside guesthouse ten minutes from Kruger’s Phabeni Gate. Breakfast included, safaris arranged.')
t.sb('home', 'welcome', signature='Thabo & Naledi Mokoena, your hosts')


def lodge_hero(heading, text, photo, button=('Check availability', '/booking')):
    return sig(hero('stay', heading, text, button, images=[photo], facts=FACTS), kicker='Ndlovu River Lodge')


t.page('rooms', 'Rooms', [
    lodge_hero('Rooms & suites', 'Eight rooms, each with its own entrance — three with views of the river.', river),
    rooms(t, 'rooms', 'rooms', 'Choose your room', ROOMS + [
        ('Family Cottage', detail, '2 adults + 2 children', 2950, 'Two bedrooms, a lounge and a kitchenette in the garden — room for everyone.',
         ['Two bedrooms', 'Kitchenette', 'Private garden', 'Braai']),
    ], note='Check-in from 14:00, check-out by 10:00. Rates per room per night, breakfast included.', kicker='Rooms'),
    text('policies', 'Good to know before you book', 'A 30% deposit secures your booking; the balance is due on arrival. Cancel up to 14 days before for a full refund of the deposit.\n\nChildren of all ages are welcome. We’re sorry, but we can’t accept pets.'),
])

t.page('safaris', 'Safaris', [
    lodge_hero('Safaris & experiences', 'Game drives in Kruger, sunset walks and the Panorama Route — planned for you.', drive, ('Plan my safari', '/booking')),
    cards(t, 'safaris', 'experiences', 'Experiences', 'Choose your days', [
        ('Kruger day safari', 'Gate at opening, a picnic breakfast, back for a swim.', drive, 1450, '/booking'),
        ('Rhino & big-five drive', 'The best chance of the big five, with a specialist guide.', rhino, 1650, '/booking'),
        ('Sunset on the river', 'A guided walk to the water at golden hour.', sunset, 380, '/booking'),
    ]),
    steps('day', 'A day in Kruger', [('05:15 — coffee', 'Rusks and coffee on the deck.'), ('05:30 — the gate', 'First in line at Phabeni.'),
                                     ('08:30 — breakfast', 'A picnic stop inside the park.'), ('13:00 — home', 'Lunch, a swim and a rest.')]),
    image_text('guides', 'Guides who grew up here', 'Our guides were born in the villages around the park. They know where the lions slept last night — and the story of every tree on the way.', ranger, side='left'),
])

t.page('about', 'Our story', [
    lodge_hero('Our story', 'A family home on the river, opened to guests in 2014.', lodge),
    statement('story', 'Our story', 'We built the first two rooms ourselves, on land Thabo’s grandfather farmed. Ten years later there are eight, the same family runs them, and the elephants still come down to the river every evening.',
              signature='Thabo & Naledi Mokoena'),
    gallery('lodge', 'The lodge', [hero_img, deck, detail, lodge]),
    accreditations('Recognised', [('Graded', 'Tourism Grading Council of South Africa'), ('Member', 'Hazyview Tourism Association'),
                                  ('Sustainable', 'Solar power and rainwater harvesting')]),
])

t.page('faqs', 'FAQs', [
    lodge_hero('FAQs', 'Getting here, rooms, children and safaris.', waterhole),
    faq('faq', 'Questions', [('How far are you from Kruger?', 'Ten minutes to Phabeni Gate.'), ('What are check-in and check-out times?', 'Check-in from 14:00; check-out by 10:00.'),
                             ('Do you take children?', 'Yes — under 4s stay free.'), ('Is there secure parking?', 'Yes, behind the gate.'),
                             ('Can we have dinner at the lodge?', 'Yes, a set menu or a braai at the boma — book by noon.'), ('What’s your cancellation policy?', 'Full refund of the deposit up to 14 days before.')]),
])

t.page('dining', 'Dining', [
    lodge_hero('Dinner at the lodge', 'A set menu on the deck, or a braai under the stars at the boma.', deck, ('Book dinner with your stay', '/booking')),
    features('dinner', 'Evenings at the lodge', [('star', 'Set menu', 'Three courses, changing daily — local and seasonal.'), ('leaf', 'Boma braai', 'Wednesdays and Saturdays around the fire.'),
                                                 ('heart', 'Dietary needs', 'Vegetarian, halaal and children’s plates.'), ('clock', 'Book by noon', 'So the kitchen can plan.')]),
    image_text('deck', 'Breakfast, packed or plated', 'Breakfast is served on the deck from 06:30. Leaving for the park before then? Order a packed breakfast the night before — coffee in a flask, muffins, fruit and boiled eggs for the gate.', lodge, side='left'),
    text('wine', 'Wine and drinks', 'Our small bar stocks South African wines, local craft beer and soft drinks; you’re welcome to bring your own wine for a corkage of R50 a bottle.'),
])

t.page('getting-here', 'Getting here', [
    lodge_hero('Getting here', 'Four hours from Johannesburg, forty minutes from Kruger Mpumalanga airport.', hero_img, ('Check availability', '/booking')),
    steps('drive', 'By road from Johannesburg', [('N4 to Mbombela', 'About three and a half hours on a good toll road.'), ('R40 to Hazyview', 'Through White River, 45 minutes.'),
                                                 ('R536 towards Kruger', 'We’re 8 km along, on the left.'), ('Through our gate', 'Ring the bell — we’ll meet you at the car.')]),
    text('fly', 'Flying in', 'Kruger Mpumalanga International Airport (MQP) is 40 minutes away, with daily flights from Johannesburg and Cape Town. We can arrange a transfer, or hire a car at the airport — the roads are good and well signposted.'),
    directions('Find us', 'On the R536, 8 km from Hazyview towards Paul Kruger Gate'),
])

t.page('booking', 'Book', [
    quote('Check availability', 'Tell us your dates — we reply within the hour, with a quote and a link to pay the deposit.', ['River Suite', 'Bush Bath Suite', 'Garden Room', 'Family Cottage'],
          questions=[('Arriving', 'date', [], True), ('Leaving', 'date', [], True), ('Guests', 'choice', ['1', '2', '3', '4', '5', '6 or more'], True),
                     ('Would you like us to book safaris?', 'yesno', [], False)],
          details='Anything we should know?', submit='Check availability'),
    reach(t, 'booking', 'Contact the lodge', 'WhatsApp is quickest.', 'R536, Sabie River, Hazyview', '071 000 0019'),
    directions('Find us', 'On the R536, 8 km from Hazyview towards Paul Kruger Gate'),
], menu=False)
menu_items(t, [('Rooms', 'rooms'), ('Safaris', 'safaris'), ('Dining', 'dining'), ('Our story', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Rooms', 'rooms'), ('Getting here', 'getting-here'), ('Book', 'booking')])
t.write()

# ───────────────────────── Restaurant — Signature table ─────────────────────────
t = T('hospitality', 'hospitality-restaurant', 'Restaurant', 2,
      'Signature table: a restaurant by candlelight — the room across the whole screen with a reservation strip, the menu '
      'set like a printed card, the chef’s table, private dining, live music and table booking.',
      '#7B1E2B', '#D6A85C', 'brasserie', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Pan-African cooking in Maboneng — dinner Tuesday to Saturday, Sunday lunch, and live jazz on Fridays.'
t.button = ('Book a table', '/booking')
t.sample('Kwela Dining Room', 'Maboneng')
t.footer_contact = dict(address='272 Fox Street, Maboneng, Johannesburg', phone='011 000 0020', whatsapp='071 000 0020',
                        email='table@kweladining.co.za', hours='Tue–Sat 17:30–22:30\nSun 12:00–16:00')
hero_img = t.img('hero', 'Guests laughing over dinner in the warm dining room', 'The room full of happy guests (landscape)', 'couple dinner upscale restaurant', 'utensils')
room = t.img('room', 'The dining room with carved masks on the wall', 'The dining room, empty and ready (portrait)', 'restaurant interior african art', 'utensils')
bar = t.img('bar', 'The bar glowing under woven lampshades', 'The bar (portrait)', 'cozy bar warm lighting', 'wine')
table = t.img('table', 'A table laid with wine glasses by candlelight', 'A table ready for the evening (portrait)', 'restaurant table wine candle', 'wine')
candle = t.img('candle', 'Candlelight on glasses at a table for two', 'A table for two (portrait)', 'romantic dinner candles', 'wine')
chef = t.img('chef', 'Chef Ayanda in her whites in the kitchen', 'The chef (portrait)', 'black female chef portrait', 'chef-hat')
plating = t.img('plating', 'Seasoning a plate at the pass', 'Plating at the pass (landscape)', 'chef seasoning plate', 'chef-hat')
garnish = t.img('garnish', 'The final pinch of salt before a plate goes out', 'Finishing a plate (portrait)', 'chef finishing dish', 'chef-hat')
dessert = t.img('dessert', 'A dessert finished with a spoonful of berry coulis', 'A dessert being finished (portrait)', 'chef plating dessert', 'cake')
chicken = t.img('chicken', 'Flame-grilled chicken with jollof rice and peppers', 'A main course (landscape)', 'grilled chicken jollof plate', 'flame')
fish = t.img('fish', 'Grilled fish with peppers, onions and rice', 'A fish main (landscape)', 'grilled fish plate rice', 'flame')
prawns = t.img('prawns', 'Peri-peri prawns on spiced rice', 'A seafood dish (landscape)', 'grilled prawns spiced rice', 'flame')
curry = t.img('curry', 'Prawn curry with rice and raita', 'A curry (portrait)', 'prawn curry bowl', 'cooking-pot')
guests = t.img('guests', 'Friends sharing dinner and laughing', 'Guests enjoying dinner (landscape)', 'couple sharing dinner restaurant', 'users')
share = t.img('share', 'Two hands reaching for the same plate', 'Sharing a plate (landscape)', 'couple sharing food restaurant', 'users')

MENU = [
    ('To start', [('Suya beef skewers', 'Peanut spice, pickled onion, chilli oil.', 115, [['Spicy']]),
                  ('Rooibos-smoked trout', 'Buttermilk, cucumber, dill and seed crackers.', 125),
                  ('Chakalaka arancini', 'With amasi and smoked paprika.', 95, [['Vegetarian']])]),
    ('From the fire', [('Flame-grilled chicken', 'Jollof rice, roast peppers, yaji butter.', 225, [['Halaal']]),
                       ('Karoo lamb rump', 'Samp and beans, umngqusho jus, greens.', 295),
                       ('Grilled kingklip', 'Coconut and lemongrass broth, charred onion.', 265)]),
    ('From the sea', [('Peri-peri prawns', 'Twelve prawns, spiced rice, lemon.', 285, [['Spicy']]),
                      ('Cape Malay prawn curry', 'Rice, sambals and roti.', 255)]),
    ('To finish', [('Malva pudding', 'Amarula custard.', 85), ('Dark chocolate & baobab', 'Berry coulis, toasted coconut.', 95),
                   ('Koeksister ice cream', 'Spiced syrup, crumble.', 75, [['Vegetarian']])]),
]

t.page('home', 'Home', [
    sig(hero('table', 'Pan-African cooking, by candlelight.', 'From the fire, the sea and our grandmothers’ kitchens — a menu that changes with the season, a room that feels like a long dinner with friends.',
             ('Book a table', '/booking'), ('See the menu', '/menu'), [hero_img],
             facts=('Tonight 17:30 – 22:30', 'Tasting menu R650', 'Live jazz on Fridays')),
        kicker='Maboneng · Johannesburg'),
    marquee('dishes', ['Suya', 'Peri-peri prawns', 'Jollof', 'Karoo lamb', 'Cape Malay curry', 'Malva pudding']),
    statement('promise', 'The kitchen', 'We cook the food we grew up on — West African grills, Cape Malay spice, Karoo lamb — with the care of a fine-dining kitchen and the generosity of a family table.',
              link=('Meet the chef', '/about')),
    carte(t, 'home', 'menu', 'Tonight’s menu', MENU, intro='Our à la carte menu — the tasting menu is six courses from the same kitchen.',
          note='Please tell us about allergies when you book. A 10% service charge applies to tables of eight or more.', kicker='À la carte', link=('Wine & cocktails', '/menu')),
    sig(image_text('chef', 'Chef Ayanda Zulu', 'Ayanda trained in Cape Town and cooked in Lagos and Accra before opening Kwela in 2019. Her menu follows the seasons and the markets — and always finishes at the fire.', chef, side='left',
                   button=('Book the chef’s table', '/tasting')),
        layout='overlap', kicker='The chef', image2=plating['src'], image2Alt=plating['alt']),
    cards(t, 'home', 'ways', 'Ways to dine', 'More than dinner', [
        ('The chef’s table', 'Six courses at the pass, cooked and served by the chef.', garnish, 650, '/tasting'),
        ('Private dining', 'The back room for up to 24 — birthdays, launches, weddings.', table, 450, '/private'),
        ('Friday jazz', 'A live trio from 19:30, and a late kitchen.', bar, 0, '/booking'),
    ]),
    sig(said(t, 'home', 'Guests say', [('The suya and the lamb were the best things I’ve eaten this year. The room is pure warmth.', 'Lerato N.', 'Dinner for two', 5),
                                       ('We booked the chef’s table for my mother’s 60th — every course had a story.', 'Femi A.', 'Chef’s table', 5),
                                       ('Friday jazz, a bottle of Swartland chenin and those prawns. Perfect.', 'Michelle & Dean', 'Friday night', 5)]), layout='band', kicker='Reviews'),
    sig(gallery('room', 'The room', [fish, prawns, curry, dessert, guests, chicken]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(open_hours(t, 'home', [('', ''), ('17:30', '22:30'), ('17:30', '22:30'), ('17:30', '22:30'), ('17:30', '23:30'), ('17:30', '23:30'), ('12:00', '16:00')],
                   note='Kitchen closes 30 minutes before. Closed Mondays.'),
        layout='visit', kicker='Visit us', heading='On Fox Street, in the heart of Maboneng', image=room['src'], imageAlt=room['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'Reserve your table.', 'Book online in under a minute — or WhatsApp us for groups.', 'Book a table', '/booking'),
        layout='photo', kicker='Book', image=candle['src'], imageAlt=candle['alt']),
], seo_title='Pan-African restaurant in Maboneng, Johannesburg — dinner, tasting menu and live jazz', seo_description='Pan-African cooking by candlelight: suya, Karoo lamb, peri-peri prawns and a six-course chef’s table. Book a table online.')
t.sb('home', 'promise', signature='Ayanda Zulu, chef & owner')
t.sb('home', 'hours', address='272 Fox Street\nMaboneng, Johannesburg')


def table_hero(heading, text, photo, button=('Book a table', '/booking')):
    return sig(hero('table', heading, text, button, images=[photo], facts=('Tonight 17:30 – 22:30', 'Tasting menu R650', 'Live jazz on Fridays')),
               kicker='Kwela Dining Room')


t.page('menu', 'Menu', [
    table_hero('The menu', 'À la carte, Tuesday to Saturday from 17:30 — and Sunday lunch.', chicken),
    carte(t, 'menu', 'menu', 'À la carte', MENU, note='Please tell us about allergies when you book.', kicker='Dinner'),
    carte(t, 'menu', 'drinks', 'Wine & cocktails', [
        ('Cocktails', [('Rooibos old fashioned', 'Bourbon, rooibos syrup, orange.', 105), ('Hibiscus spritz', 'Zobo, sparkling wine, lime.', 95),
                       ('Amarula espresso martini', 'Vodka, Amarula, espresso.', 110)]),
        ('By the glass', [('Swartland chenin blanc', 'Bright and textured.', 85), ('Stellenbosch cabernet', 'Dark fruit, firm.', 95),
                          ('Méthode Cap Classique', 'Brut, Franschhoek.', 110)]),
    ], kicker='Drinks', note='Corkage R80 per bottle; one bottle per table of four.'),
])

t.page('tasting', 'Chef’s table', [
    table_hero('The chef’s table', 'Six courses at the pass, cooked and served by Chef Ayanda. Thursday to Saturday, eight seats.', garnish, ('Book the chef’s table', '/booking')),
    steps('courses', 'The evening', [('19:00 — welcome', 'A cocktail and the first bite at the pass.'), ('Six courses', 'From the fire, the sea and the garden.'),
                                     ('The story', 'Each dish explained by the cook who made it.'), ('To finish', 'Coffee, petits fours and the recipe card.')]),
    offers(t, 'tasting', 'packages', 'Choose your evening', [
        ('Six courses', ['Welcome cocktail', 'Six courses', 'Coffee & petits fours'], 650, False, 'Book', '/booking'),
        ('With wine pairing', ['Everything in six courses', 'A paired glass with each course'], 1050, True, 'Book', '/booking'),
        ('Non-alcoholic pairing', ['Everything in six courses', 'House-made pairings'], 850, False, 'Book', '/booking'),
    ]),
    image_text('dessert', 'Dietary needs', 'Vegetarian, halaal and pescatarian menus are available with 48 hours’ notice. Tell us about any allergy when you book and the kitchen will plan around it.', dessert, side='left'),
])

t.page('private', 'Private dining', [
    table_hero('Private dining & events', 'The back room for up to 24, or the whole restaurant for up to 80.', table, ('Enquire about a date', '/private')),
    features('includes', 'What’s included', [('users', 'Your own room', 'Up to 24 seated, 40 standing.'), ('star', 'A set menu', 'Planned with the chef.'),
                                             ('gift', 'Your cake', 'Bring one — no cake fee.'), ('message', 'A host', 'One person looks after you all night.')]),
    quote('Enquire about private dining', 'Tell us about the occasion — we reply within a day with menus and a quote.', ['Birthday', 'Corporate dinner', 'Launch', 'Wedding or engagement', 'Other'],
          questions=[('Date', 'date', [], True), ('Number of guests', 'short', [], True)], submit='Send my enquiry'),
])

t.page('about', 'About', [
    table_hero('About Kwela', 'A dining room in Maboneng since 2019.', room),
    statement('story', 'Our story', 'Kwela is named for the penny-whistle music that filled Johannesburg’s streets in the fifties — joyful, home-grown and made to share. That’s how we want dinner to feel.',
              signature='Ayanda Zulu'),
    gallery('room', 'The room and the kitchen', [bar, room, plating, share]),
])

t.page('music', 'Live music', [
    table_hero('Live jazz on Fridays', 'A trio from 19:30, the late kitchen until 23:00, and the best seat in the house by the bar.', bar),
    steps('friday', 'A Friday at Kwela', [('17:30 — doors', 'Cocktails at the bar.'), ('19:30 — first set', 'Standards and South African jazz.'),
                                          ('21:00 — second set', 'Requests welcome.'), ('23:00 — last orders', 'Dessert and a nightcap.')]),
    text('acts', 'Who plays', 'Our resident trio plays most Fridays; once a month we invite a guest — from Soweto’s young players to the old hands of Johannesburg jazz. There’s no cover charge: just book a table, and tell us if you’d like to sit near the band.'),
])

t.page('vouchers', 'Gift vouchers', [
    table_hero('Gift vouchers', 'Dinner for two, the chef’s table, or an amount of your choice.', candle, ('Buy a voucher', '/vouchers')),
    offers(t, 'vouchers', 'vouchers', 'Choose a voucher', [
        ('Dinner for two', ['Three courses each', 'A bottle of house wine'], 1200, False, 'Buy', '/vouchers'),
        ('Chef’s table for two', ['Six courses each', 'Wine pairing'], 2100, True, 'Buy', '/vouchers'),
        ('Your amount', ['From R250', 'Valid for a year'], 250, False, 'Buy', '/vouchers'),
    ]),
    quote('Buy a voucher', 'We’ll send a payment link and email the voucher to you or the lucky person.', ['Dinner for two', 'Chef’s table for two', 'Your amount'],
          questions=[('Who is it for?', 'short', [], True), ('A message for them', 'long', [], False)], submit='Request my voucher'),
])

t.page('booking', 'Book', [
    book('Book a table', 'Choose a date, a time and how many of you. For eight or more, please WhatsApp us.', mode='tables'),
    reach(t, 'booking', 'Contact the restaurant', 'Groups, allergies and special occasions.', '272 Fox Street, Maboneng, Johannesburg', '071 000 0020'),
    open_hours(t, 'booking', [('', ''), ('17:30', '22:30'), ('17:30', '22:30'), ('17:30', '22:30'), ('17:30', '23:30'), ('17:30', '23:30'), ('12:00', '16:00')]),
    directions('Find us', 'Secure parking at the Fox Street garage, opposite'),
], menu=False)
menu_items(t, [('Menu', 'menu'), ('Chef’s table', 'tasting'), ('Private dining', 'private'), ('Live music', 'music'), ('About', 'about'), ('Book', 'booking')])
footer_links(t, [('Menu', 'menu'), ('Gift vouchers', 'vouchers'), ('Book', 'booking')])
t.write()

# ───────────────────────── Café & bakery — Signature bakery ─────────────────────────
t = T('hospitality', 'hospitality-cafe-bakery', 'Café & bakery', 3,
      'Signature bakery: a bakehouse and café — round photos and a turning “baked fresh daily” stamp, today’s bakes to '
      'order ahead, a counter-board menu, celebration cakes and the bakers.',
      '#4A2C1D', '#E8A93A', 'bakehouse', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Sourdough, croissants, celebration cakes and good coffee in Parkhurst — baked here, from dawn, every day.'
t.button = ('Order a cake', '/cakes')
t.sample('Honeycomb Bakehouse', 'Parkhurst')
t.footer_contact = dict(address='4th Avenue, Parkhurst, Johannesburg', phone='011 000 0021', whatsapp='071 000 0021',
                        email='hello@honeycombbakehouse.co.za', hours='Mon–Fri 06:30–16:00\nSat–Sun 07:00–15:00')
hero_img = t.img('hero', 'Flaky croissants and a nut-filled danish, fresh from the oven', 'Fresh pastries up close (landscape)', 'croissants danish pastries close', 'croissant')
coffee = t.img('coffee', 'A cappuccino with a leaf of latte art', 'A cup of coffee (landscape)', 'cappuccino latte art', 'coffee')
baker = t.img('baker', 'Lindiwe with a flower-topped celebration cake', 'The baker with a cake (portrait)', 'black woman baker cake', 'cake')
cakes = t.img('cakes', 'A pastry student proudly showing her decorated cake', 'A celebration cake being shown (portrait)', 'baker decorated cake proud', 'cake')
dough = t.img('dough', 'A tray of rolls proved and ready for the oven', 'A baker with a tray (portrait)', 'african baker tray dough', 'croissant')
bread = t.img('bread', 'Slicing a fresh loaf in the kitchen', 'Bread being sliced (portrait)', 'woman slicing bread kitchen', 'croissant')
barista = t.img('barista', 'Our barista brewing a pour-over', 'The barista at work (portrait)', 'barista brewing coffee', 'coffee')
display = t.img('display', 'Croissants and pains au chocolat in the cabinet', 'The pastry cabinet (portrait)', 'croissants bakery display', 'croissant')
muffins = t.img('muffins', 'Muffins and croissants on the counter', 'The morning counter (portrait)', 'muffins croissants counter', 'croissant')
natas = t.img('natas', 'A croissant and a pastel de nata on a plate', 'Pastries on a plate (landscape)', 'croissant pastel de nata', 'croissant')
cream = t.img('cream', 'Cream-filled croissants on a tray', 'Filled croissants (portrait)', 'cream filled croissants', 'croissant')
berry = t.img('berry', 'Danishes topped with berries and almonds', 'Fruit pastries (portrait)', 'berry almond pastries', 'croissant')
basket = t.img('basket', 'A woven basket of glazed pastries', 'A bakers’ basket (landscape)', 'basket of pastries', 'croissant')
tray = t.img('tray', 'Pastries and two coffees on a wooden board', 'Breakfast for two (portrait)', 'pastries coffee wooden tray', 'coffee')
flaky = t.img('flaky', 'Golden, flaky puff pastries', 'Puff pastry (landscape)', 'golden flaky pastries', 'croissant')
inside = t.img('inside', 'The café under its woven pendant lamps', 'Inside the café (portrait)', 'cafe interior pendant lamps', 'coffee')
friends = t.img('friends', 'Two friends talking over coffee', 'Customers enjoying coffee (landscape)', 'two people coffee cafe', 'users')

t.page('home', 'Home', [
    promo('promo', 'Croissants out of the oven at 07:00 and 10:00 — order a box by 18:00 for tomorrow.', 'Order ahead', '/order'),
    sig(hero('bakery', 'Baked at dawn. Gone by lunch.', 'Sourdough, croissants and celebration cakes baked here from 04:00 — with good coffee, a sunny corner and a seat for your laptop.',
             ('Order a cake', '/cakes'), ('See the menu', '/menu'), [hero_img, coffee],
             facts=('Baked fresh daily', 'Open from 06:30', 'Free Wi-Fi')),
        kicker='Bakehouse & café · Parkhurst'),
    sig(shop(t, 'home', 'bakes', 'Today’s bakes, boxed for you', [
        ('Butter croissants, box of 6', 120, None, 'display'), ('Pastéis de nata, box of 4', 96, None, 'natas'),
        ('Cream croissants, box of 4', 140, None, 'cream'), ('Berry & almond danish, box of 4', 130, 150, 'berry'),
        ('Morning muffins, box of 6', 110, None, 'muffins'), ('The bakers’ basket', 260, None, 'basket')],
        intro='Order by 18:00 and collect from 07:00 the next morning.'), layout='shelf', kicker='Order ahead', linkLabel='Everything to order', linkHref='/order'),
    carte(t, 'home', 'menu', 'At the counter', [
        ('Breakfast', [('Croissant & coffee', 'Any coffee and a butter croissant.', 55), ('Eggs on sourdough', 'Scrambled or poached, with tomato.', 85),
                       ('Granola bowl', 'Yoghurt, honey and fruit.', 75, [['Vegetarian']])], tray),
        ('Bakery', [('Butter croissant', '', 26), ('Pastel de nata', '', 24), ('Carrot cake', 'Per slice.', 48), ('Milk tart', 'Per slice.', 38)], flaky),
        ('Coffee & tea', [('Flat white', '', 36), ('Rooibos latte', 'With honey.', 38), ('Pour-over', 'Single origin, ask us.', 45),
                          ('Iced honey latte', '', 46)], coffee),
    ], intro='Breakfast until 11:30, bakes until they’re gone.', layout='board', kicker='Menu', link=('The full menu', '/menu')),
    sig(image_text('cakes', 'Cakes for every celebration', 'Birthdays, weddings, baby showers and Friday afternoons. Tell us the date, how many people and what they love — Lindiwe will sketch your cake and send a quote the same day.', cakes, side='left',
                   button=('Order a cake', '/cakes')),
        layout='overlap', kicker='Celebration cakes', image2=berry['src'], image2Alt=berry['alt']),
    steps('order', 'How cake orders work', [('Tell us', 'Date, size and flavours.'), ('Your sketch', 'A drawing and a quote the same day.'),
                                            ('Pay a deposit', 'Half to confirm, by card or EFT.'), ('Collect', 'Boxed and ready, or delivered nearby.')]),
    sig(said(t, 'home', 'Regulars say', [('The best croissant in Johannesburg — I’d know, I’ve tried them all.', 'Busi K.', 'Every Saturday', 5),
                                         ('Lindiwe made my daughter’s unicorn cake and she still talks about it.', 'Pieter J.', 'Birthday cake', 5),
                                         ('My office for two hours every morning. Great coffee, kind people.', 'Tumi R.', 'Regular', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'The bakers', 'Up at 04:00 so you don’t have to be.', [('Lindiwe Ndlovu', 'Owner & cake maker', 'Trained in pastry in Johannesburg and Paris.', 'baker'),
                                                                           ('Grace Mensah', 'Head baker', 'Sourdough, croissants and the 04:00 shift.', 'dough'),
                                                                           ('Kabelo Sithole', 'Barista', 'Pour-overs and the perfect flat white.', 'barista')]),
        layout='portraits', kicker='Team'),
    sig(gallery('cafe', 'The café', [friends, bread, tray, flaky]), layout='editorial', kicker='Gallery'),
    sig(open_hours(t, 'home', [('06:30', '16:00')] * 5 + [('07:00', '15:00')] * 2, note='Open every day except Christmas Day.'),
        layout='visit', kicker='Visit us', heading='On 4th Avenue, under the jacarandas', image=inside['src'], imageAlt=inside['alt'], linkLabel='Get directions', linkHref='/visit'),
], seo_title='Bakery and café in Parkhurst — croissants, sourdough and celebration cakes', seo_description='Croissants, sourdough and celebration cakes baked daily, with good coffee. Order a cake or a box of bakes online.')
t.sb('home', 'hours', address='4th Avenue\nParkhurst, Johannesburg')


def bake_hero(heading, text, photos, button=('Order a cake', '/cakes')):
    return sig(hero('bakery', heading, text, button, images=photos, facts=('Baked fresh daily', 'Open from 06:30', 'Free Wi-Fi')), kicker='Honeycomb Bakehouse')


t.page('menu', 'Menu', [
    bake_hero('The menu', 'Breakfast until 11:30, lunch until 14:30, bakes until they’re gone.', [tray, coffee], ('Order ahead', '/order')),
    carte(t, 'menu', 'menu', 'Menu', [
        ('Breakfast', [('Croissant & coffee', 'Any coffee and a butter croissant.', 55), ('Eggs on sourdough', 'Scrambled or poached.', 85),
                       ('Vetkoek & mince', 'The weekend favourite.', 78), ('Granola bowl', 'Yoghurt, honey and fruit.', 75, [['Vegetarian']])], tray),
        ('Lunch', [('Chicken mayo croissant', 'With rocket.', 82), ('Roast veg sourdough toastie', 'Pesto and mozzarella.', 79, [['Vegetarian']]),
                   ('Soup of the day', 'With bread from the oven.', 65)], bread),
        ('Bakery', [('Butter croissant', '', 26), ('Pain au chocolat', '', 30), ('Pastel de nata', '', 24), ('Carrot cake', 'Per slice.', 48)], flaky),
        ('Coffee & tea', [('Flat white', '', 36), ('Cappuccino', '', 34), ('Rooibos latte', '', 38), ('Pour-over', '', 45)], coffee),
        ('Cold drinks', [('Iced honey latte', '', 46), ('Fresh orange juice', '', 42), ('Homemade ginger beer', '', 38)], None),
    ], layout='board', kicker='Menu', note='Ask us about allergies. Gluten-free bakes on Saturdays.'),
])

t.page('order', 'Order ahead', [
    bake_hero('Order ahead', 'Boxes of today’s bakes — order by 18:00, collect from 07:00.', [display, natas], ('See the menu', '/menu')),
    sig(shop(t, 'order', 'bakes', 'Boxes to order', [
        ('Butter croissants, box of 6', 120, None, 'display'), ('Pastéis de nata, box of 4', 96, None, 'natas'),
        ('Cream croissants, box of 4', 140, None, 'cream'), ('Berry & almond danish, box of 4', 130, 150, 'berry'),
        ('Morning muffins, box of 6', 110, None, 'muffins'), ('The bakers’ basket', 260, None, 'basket')], limit='up-to-12'),
        layout='shelf', kicker='Order ahead'),
    text('office', 'Office orders', 'Breakfast for a meeting? We make platters of mini croissants, muffins and fruit for 10 to 60 people, delivered in Parkhurst, Parktown North and Rosebank. Order by 14:00 the day before.'),
])

t.page('cakes', 'Celebration cakes', [
    bake_hero('Celebration cakes', 'Sketched for you, baked the day before, boxed and ready.', [baker, cakes], ('Order a cake', '/cakes')),
    offers(t, 'cakes', 'sizes', 'Sizes & prices', [
        ('20 cm — serves 12', ['Two layers', 'One flavour', 'Simple decoration'], 650, False, 'Order', '/cakes'),
        ('25 cm — serves 20', ['Three layers', 'Two flavours', 'Flowers or a theme'], 980, True, 'Order', '/cakes'),
        ('Tiered — serves 50+', ['Two or three tiers', 'A tasting first', 'Delivery included'], 2800, False, 'Order', '/cakes'),
    ]),
    quote('Order a cake', 'Tell us about the celebration — we’ll send a sketch and a quote the same day.', ['Birthday', 'Wedding', 'Baby shower', 'Cupcakes', 'Other'],
          questions=[('Date needed', 'date', [], True), ('Number of people', 'short', [], True), ('Flavours', 'choice', ['Vanilla', 'Chocolate', 'Red velvet', 'Carrot', 'Lemon'], False),
                     ('A photo of a cake you like', 'file', [], False)], submit='Ask for my sketch'),
])

t.page('about', 'About', [
    bake_hero('About the bakehouse', 'A small bakery on 4th Avenue since 2017.', [dough, bread], ('See the menu', '/menu')),
    statement('story', 'Our story', 'I started baking for my neighbours from my kitchen in Soweto. Now there are six of us, two ovens and a queue on Saturday mornings — but every croissant is still rolled by hand.',
              signature='Lindiwe Ndlovu, owner'),
    crew(t, 'about', 'The bakers', '', [('Lindiwe Ndlovu', 'Owner & cake maker', 'Pastry-trained, cake-obsessed.', 'baker'), ('Grace Mensah', 'Head baker', 'Sourdough and croissants.', 'dough'),
                                        ('Kabelo Sithole', 'Barista', 'The perfect flat white.', 'barista')]),
    gallery('kitchen', 'In the kitchen', [dough, bread, flaky, cream]),
])

t.page('catering', 'Office & events', [
    bake_hero('Office & event platters', 'Mini croissants, muffins and fruit for 10 to 60 — delivered.', [basket, muffins], ('Order platters', '/catering')),
    offers(t, 'catering', 'platters', 'Platters', [
        ('Morning meeting — serves 10', ['20 mini croissants & muffins', 'Fruit platter', 'Napkins & plates'], 690, False, 'Order', '/catering'),
        ('Team breakfast — serves 25', ['Mini pastries & muffins', 'Yoghurt & granola cups', 'Fruit platter'], 1650, True, 'Order', '/catering'),
        ('Celebration — serves 40', ['A 25 cm cake', 'Mini pastries', 'Delivery & set-up'], 2900, False, 'Order', '/catering'),
    ]),
    quote('Order platters', 'Order by 14:00 the day before — we deliver in Parkhurst, Parktown North and Rosebank.', ['Morning meeting', 'Team breakfast', 'Celebration'],
          questions=[('Date', 'date', [], True), ('Delivery time', 'short', [], True), ('Number of people', 'short', [], True)], submit='Order my platters'),
])

t.page('faqs', 'FAQs', [
    bake_hero('FAQs', 'Cakes, orders, allergies and parking.', [natas, coffee], ('Order a cake', '/cakes')),
    faq('faq', 'Questions', [('How far ahead should I order a cake?', 'Three days for most cakes; two weeks for tiered wedding cakes.'),
                             ('Do you make gluten-free or vegan bakes?', 'Gluten-free bakes on Saturdays; vegan cakes to order.'),
                             ('Can I order bakes for tomorrow morning?', 'Yes — order by 18:00 and collect from 07:00.'),
                             ('Do you deliver?', 'Cakes and platters, within 5 km.'), ('Is there Wi-Fi?', 'Yes, free — and plenty of plugs.'),
                             ('Where do I park?', 'On 4th Avenue or 5th Street; it’s safe and free.')]),
])

t.page('visit', 'Visit', [
    bake_hero('Visit the bakehouse', 'On 4th Avenue, under the jacarandas.', [inside, friends], ('See the menu', '/menu')),
    reach(t, 'visit', 'Contact the bakehouse', 'WhatsApp for cakes and orders.', '4th Avenue, Parkhurst, Johannesburg', '071 000 0021'),
    open_hours(t, 'visit', [('06:30', '16:00')] * 5 + [('07:00', '15:00')] * 2),
    directions('Find us', 'Next to the bookshop, parking on the street'),
])
menu_items(t, [('Menu', 'menu'), ('Order ahead', 'order'), ('Cakes', 'cakes'), ('Office & events', 'catering'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('FAQs', 'faqs'), ('Cakes', 'cakes'), ('Visit', 'visit')])
t.write()

if __name__ == '__main__':
    write_slots()
