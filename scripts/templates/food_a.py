"""Sprint 42 — Food & hospitality, part A: restaurant, café & bakery, hotel / guesthouse.
Run: python3 food_a.py from scripts/templates (writes the designs, their photo places and stand-ins)."""
from lib import *

# ───────────────────────── Restaurant ─────────────────────────
t = T('hospitality', 'hospitality-restaurant', 'Restaurant', 2,
      'Rich and atmospheric, for restaurants and bistros: the menu, specials, functions and table bookings.',
      '#7F1D1D', '#CA8A04', 'editorial', 'soft')
t.button = ('Book a table', '/booking')
t.sample('Ember & Vine', 'Melville')
room = t.img('room', 'The dining room set for dinner', 'The dining room with guests or set tables', 'restaurant dining room evening', 'utensils')
d1 = t.img('dish-1', 'Flame-grilled sirloin with chimichurri', 'A signature dish, plated, close up', 'grilled steak plated restaurant', 'utensils')
d2 = t.img('dish-2', 'Sharing plates on the table', 'A second dish or a spread of food on the table', 'sharing plates restaurant table', 'utensils')
d3 = t.img('dish-3', 'Line fish with lemon butter', 'A fish or seafood dish, plated', 'grilled fish plated restaurant', 'fish')
kitchen = t.img('kitchen', 'The chef at the grill', 'A cook at work in the kitchen', 'chef cooking restaurant kitchen flames', 'flame')
chef = t.img('chef', 'Our head chef', 'The head chef, portrait in the kitchen', 'black chef portrait kitchen', 'chef-hat')
bar = t.img('bar', 'The bar at golden hour', 'The bar with drinks being poured', 'restaurant bar cocktails bartender', 'wine')
dessert = t.img('dessert', 'Malva pudding with custard', 'A dessert, plated', 'dessert plated restaurant', 'cake')
private = t.img('private', 'A long table set for a private function', 'A long table set for a private dinner or function', 'long table dinner party restaurant', 'users')
terrace = t.img('terrace', 'Dinner on the terrace', 'Guests on an outdoor terrace or patio', 'restaurant terrace outdoor dining friends', 'sun')
waiter = t.img('waiter', 'A waiter serving a table', 'A waiter serving guests at a table', 'waiter serving food restaurant', 'smile')

MENU = [
    ('To start', [
        ('Chicken livers peri-peri', 'Creamy peri-peri sauce, toasted ciabatta.', 95, ['Spicy']),
        ('Grilled halloumi', 'Honey, thyme and charred lemon.', 89, ['Vegetarian']),
        ('Salt & pepper calamari', 'Lemon aioli and a crisp salad.', 98),
        ('Roasted butternut soup', 'Toasted seeds and sourdough.', 75, ['Vegan']),
    ]),
    ('From the grill', [
        ('Sirloin 300 g', 'Aged 21 days, chimichurri or pepper sauce, hand-cut chips.', 245),
        ('Rump 250 g', 'Basted on the grill, with mash or chips.', 215),
        ('Half chicken', 'Lemon & herb or peri-peri, with savoury rice.', 165, ['Halaal']),
        ('Beef ribs', 'Slow-cooked, then flame-grilled with our sticky basting.', 235),
    ]),
    ('From the kitchen', [
        ('Line fish of the day', 'Lemon butter, crushed potatoes and greens.', 225, ['Gluten-free']),
        ('Lamb shank', 'Braised for six hours, with samp or mash.', 265),
        ('Mushroom risotto', 'Parmesan, truffle oil and rocket.', 165, ['Vegetarian']),
        ('Oxtail potjie', 'Our Sunday favourite, with steamed bread.', 255),
    ]),
    ('Something sweet', [
        ('Malva pudding', 'Warm, with vanilla custard.', 75),
        ('Chocolate fondant', 'With salted-caramel ice cream.', 85),
        ('Amarula crème brûlée', 'Shortbread on the side.', 79),
    ]),
]

t.page('home', 'Home', [
    hero('slideshow', 'Fire, flavour and long evenings',
         'Flame-grilled steaks, slow-cooked favourites and a wine list made for sharing — in the heart of the neighbourhood.',
         ('Book a table', '/booking'), ('See the menu', '/menu'), [room, d1, terrace, bar],
         facts=('Open Tuesday to Sunday', 'Private dining for up to 40', 'Halaal and vegan options')),
    facts_bar('numbers', 'A neighbourhood favourite', [('4.7★', '1,200+ reviews'), ('12 years', 'on the same corner'), ('180', 'wines on the list'), ('40', 'seats for functions')]),
    features('why', 'Why people keep booking', [
        ('flame', 'Cooked over fire', 'Steaks, chops and line fish grilled over hardwood coals, the way they should be.'),
        ('leaf', 'Local and seasonal', 'Beef from the Karoo, vegetables from growers we know by name.'),
        ('heart', 'Warm, unhurried service', 'Stay as long as you like — the table is yours for the evening.'),
        ('users', 'Made for groups', 'Long tables, set menus and a private room for birthdays and work dinners.'),
        ('award', 'A wine list worth reading', 'South African wines from small cellars, many by the glass.'),
        ('calendar', 'Easy to book', 'Book online in a minute, with a reminder on WhatsApp.'),
    ]),
    dishes(t, 'home', 'signature', 'Signature dishes', [('Most ordered', MENU[1][1][:2] + MENU[2][1][:2])], intro='The plates our regulars order again and again.',
           note='Full menu, with dietary tags, on our menu page.'),
    image_text('story', 'A kitchen built around the fire', 'Our head chef grew up cooking over coals at family gatherings in Limpopo. That’s still the heart of the kitchen: hardwood fire, honest ingredients and recipes that taste like home, just a little sharper.\n\nWe change the specials every week with whatever is best at the market.', kitchen, button=('Our story', '/about')),
    gallery('food', 'From our kitchen', [d1, d2, d3, dessert, bar, terrace], intro='Every photo is our own food.'),
    steps('how', 'Booking a table', [
        ('Choose a time', 'Pick the day, time and number of guests online.'),
        ('Tell us the occasion', 'Birthdays and anniversaries get a little extra.'),
        ('Get a reminder', 'We confirm on WhatsApp the day before.'),
        ('Enjoy your evening', 'Your table is yours — no rushing.'),
    ]),
    said(t, 'home', 'What our guests say', [
        ('The best sirloin in Joburg, and the waiters remember our names.', 'Kabelo M.', 'Regular since 2019', 5),
        ('We had my mom’s 60th in the private room. They handled everything.', 'Lindiwe S.', 'Private function', 5),
        ('Sunday oxtail potjie is worth the drive across town.', 'Pieter V.', 'Sunday lunch', 5),
    ]),
    promo('promo', 'Tuesday steak night: 300 g sirloin, chips and a glass of red for R199.', 'Book Tuesday', '/booking'),
    faq('faq', 'Before you visit', [
        ('Do you take walk-ins?', 'Yes, when we have space — but weekends fill up, so booking is safer.'),
        ('Is there parking?', 'Secure parking behind the restaurant, with a car guard in the evenings.'),
        ('Do you cater for dietary needs?', 'Our menu marks vegetarian, vegan, halaal and gluten-free dishes. Tell your waiter about any allergies.'),
        ('Can I bring my own wine?', 'Yes, R60 corkage per bottle, one bottle per two guests.'),
    ]),
    open_hours(t, 'home', [('', ''), ('12:00', '22:00'), ('12:00', '22:00'), ('12:00', '22:00'), ('12:00', '23:00'), ('12:00', '23:00'), ('12:00', '16:00')], note='Kitchen closes an hour before we do.'),
    cta('book', 'Your table is waiting', 'Book online in a minute — we’ll keep the fire going.', 'Book a table', '/booking'),
], seo_title='Flame-grilled steaks and slow-cooked food in Melville', seo_description='Steaks over hardwood fire, slow-cooked favourites, a local wine list and private dining. Book a table online.')

t.page('menu', 'Menu', [
    hero('split', 'The menu', 'Grilled over fire, cooked with care. Ask about today’s specials.', ('Book a table', '/booking'), images=[d2]),
    dishes(t, 'menu', 'menu', 'Food', MENU, note='Please tell us about allergies. A 10% service charge is added for tables of eight or more.'),
    features('diets', 'Eating your way', [
        ('leaf', 'Vegetarian & vegan', 'Marked on the menu, with a vegan main every day.'),
        ('check', 'Halaal', 'Our chicken is halaal-certified; ask about other dishes.'),
        ('shield', 'Allergies', 'Tell us — the kitchen will adjust or advise honestly.'),
    ]),
    cta('book', 'Hungry yet?', 'Book a table, or call for takeaways.', 'Book a table', '/booking'),
], seo_title='Menu — steaks, grills, line fish and desserts', seo_description='Our full menu with vegetarian, vegan, halaal and gluten-free options marked.')

t.page('drinks', 'Wine & drinks', [
    hero('split', 'Wine & drinks', 'South African wines from small cellars, classic cocktails and alcohol-free choices.', ('Book a table', '/booking'), images=[bar]),
    dishes(t, 'drinks', 'drinks', 'By the glass', [
        ('Wine', [('Chenin blanc, Swartland', 'Crisp and fresh.', 65), ('Pinotage, Stellenbosch', 'Ripe and smoky — great with steak.', 75),
                  ('Cabernet sauvignon, Paarl', 'Full-bodied.', 85), ('Méthode Cap Classique', 'Our house bubbly.', 70)]),
        ('Cocktails', [('Rooibos old fashioned', 'Bourbon, rooibos syrup, orange.', 95), ('Passion fruit mojito', 'Rum, mint, granadilla.', 85)]),
        ('Without alcohol', [('Homemade ginger beer', 'Our own recipe.', 40), ('Rooibos iced tea', 'With lemon and honey.', 38, ['Vegan'])]),
    ]),
    text('pairing', 'Ask about pairing', 'Not sure what to order? Our team tastes every wine on the list and will happily suggest a glass to go with your meal — whether you like something light with fish or something bold with a sirloin. Corkage is R60 a bottle if you bring your own.'),
], seo_title='Wine list and cocktails', seo_description='South African wines by the glass and bottle, cocktails and alcohol-free drinks.')

t.page('functions', 'Functions & private dining', [
    hero('split', 'Birthdays, work dinners and celebrations', 'Our private room seats up to 40, with set menus and someone to look after every detail.', ('Ask about your date', '/booking'), images=[private]),
    offers(t, 'functions', 'menus', 'Set menus for groups', [
        ('Two courses', ['Starter or dessert', 'Choice of three mains', 'Bread for the table'], 320, False, 'Ask about a date', '/booking'),
        ('Three courses', ['Starter, main and dessert', 'Choice of three mains', 'Welcome drink'], 395, True, 'Ask about a date', '/booking'),
        ('Sharing feast', ['Platters for the table', 'Grills, sides and salads', 'Dessert platter'], 450, False, 'Ask about a date', '/booking'),
    ], intro='Per person, for groups of 12 or more.'),
    steps('plan', 'Planning your function', [
        ('Tell us the date', 'And roughly how many guests.'),
        ('Choose a menu', 'We adjust for dietary needs.'),
        ('Pay a deposit', 'R1,000 secures the room.'),
        ('Celebrate', 'We handle the cake, décor and speeches timing.'),
    ]),
    image_text('room', 'The private room', 'A long table under warm lights, with its own sound system for speeches and playlists. Bring your own décor, or let us arrange flowers and a cake.', private, side='left'),
    cta('ask', 'Planning something special?', 'Send us your date and number of guests.', 'Enquire now', '/booking'),
], seo_title='Private dining and functions for up to 40', seo_description='Set menus, a private room and help with every detail for birthdays and work dinners.')

t.page('specials', 'Weekly specials', [
    hero('centered', 'Every week at Ember & Vine', 'Good reasons to come back on a weeknight.', ('Book a table', '/booking')),
    features('week', 'This week', [
        ('flame', 'Tuesday — steak night', '300 g sirloin, chips and a glass of red.'),
        ('fish', 'Wednesday — fish & chips', 'Beer-battered hake with homemade tartare.'),
        ('users', 'Thursday — date night', 'Two courses for two with a bottle of wine.'),
        ('award', 'Sunday — potjie lunch', 'Slow-cooked oxtail potjie with steamed bread.'),
    ]),
    text('note', 'Good to know', 'Specials are for dine-in only and can’t be combined with other offers. They change with the seasons — follow us or check this page before you visit.'),
    cta('book', 'Which night suits you?', 'Book online and mention the special.', 'Book a table', '/booking'),
], seo_title='Weekly specials — steak night, fish Friday and Sunday potjie', seo_description='Steak night on Tuesdays, date night on Thursdays and potjie lunch on Sundays.')

t.page('about', 'About', [
    hero('split', 'Our story', 'Twelve years on the same corner, and still cooking over fire.', ('Book a table', '/booking'), images=[chef]),
    text('story', 'How it started', 'Ember & Vine began as a small grill house with eight tables and a second-hand braai. The neighbourhood kept coming back, and so did their friends. Today we seat 90, but the cooking hasn’t changed: hardwood coals, good meat and vegetables, and recipes from home.\n\nMost of our team have been with us for more than five years. Ask your waiter what they’d order — they’ll tell you honestly.'),
    crew(t, 'about', 'The people behind the food', '', [
        ('Chef Tumi', 'Head chef', 'Cooks the way his grandmother taught him, with better knives.', 'chef'),
        ('Lerato', 'Front of house', 'Knows every regular by name — and their usual order.', 'waiter'),
    ]),
    gallery('inside', 'The restaurant', [room, terrace, bar, kitchen]),
], seo_title='About us — twelve years of cooking over fire', seo_description='A neighbourhood restaurant built around a hardwood fire and a team that’s been here for years.')

t.page('faqs', 'FAQs', [
    hero('centered', 'Questions', 'Everything you might want to know before you visit.', ('Book a table', '/booking')),
    faq('faq', 'Good to know', [
        ('Do you take walk-ins?', 'Yes, when we have space. Book for Friday and Saturday evenings.'),
        ('Are children welcome?', 'Yes — there’s a kids’ menu and high chairs. Our terrace is great for families at lunch.'),
        ('Is there wheelchair access?', 'Yes, with a step-free entrance and an accessible bathroom.'),
        ('Do you do takeaways?', 'Yes, call or WhatsApp your order and collect at the bar.'),
        ('What’s the corkage?', 'R60 per bottle.'),
        ('How do I cancel a booking?', 'Reply to your reminder or call us — please let us know 24 hours ahead for groups.'),
    ]),
], seo_title='FAQs — bookings, parking, children and dietary needs', seo_description='Answers about walk-ins, parking, children, accessibility, takeaways and corkage.', menu=False)

t.page('booking', 'Book a table', [
    book('Book a table', 'Choose a day, time and number of guests.', mode='tables'),
    reach(t, 'booking', 'Contact the restaurant', 'Call or WhatsApp for groups bigger than 10.', '7th Street, Melville, Johannesburg', '011 000 0042', email='hello@example.co.za'),
    open_hours(t, 'booking', [('', ''), ('12:00', '22:00'), ('12:00', '22:00'), ('12:00', '22:00'), ('12:00', '23:00'), ('12:00', '23:00'), ('12:00', '16:00')]),
    directions('Find us', 'On 7th Street, opposite the bookshop'),
], seo_title='Book a table', seo_description='Book a table online in a minute.')
menu_items(t, [('Menu', [('Food', 'menu'), ('Wine & drinks', 'drinks')]), ('Specials', 'specials'), ('Functions', 'functions'), ('About', 'about'), ('Book', 'booking')])
footer_links(t, [('Menu', 'menu'), ('Functions', 'functions'), ('FAQs', 'faqs'), ('Book a table', 'booking')])
t.write()

# ───────────────────────── Café & bakery ─────────────────────────
t = T('hospitality', 'hospitality-cafe-bakery', 'Café & bakery', 3,
      'Cosy and appetising: the menu, fresh bakes, celebration cakes to order, platters and opening hours.',
      '#78350F', '#DB2777', 'friendly', 'round')
t.button = ('Order a cake', '/order')
t.sample('Crumb & Co.', 'Glenwood')
hero_img = t.img('hero', 'Coffee and pastries on a café table', 'Coffee and fresh pastries on a café table', 'coffee croissant cafe table', 'coffee')
cakes = t.img('cakes', 'A celebration cake', 'A celebration cake from the bakery', 'birthday cake bakery', 'cake')
inside = t.img('inside', 'Inside the café', 'Inside the café, warm and busy', 'cosy cafe interior people', 'store')
barista = t.img('barista', 'A barista pouring latte art', 'A barista making coffee, latte art', 'barista latte art', 'coffee')
croissant = t.img('croissant', 'Fresh croissants', 'A tray of fresh croissants or pastries', 'fresh croissants tray bakery', 'croissant')
bread = t.img('bread', 'Sourdough loaves', 'Fresh sourdough and bread loaves', 'sourdough bread loaves bakery', 'wheat')
cupcakes = t.img('cupcakes', 'Cupcakes for a party', 'Decorated cupcakes', 'decorated cupcakes', 'cake')
breakfast = t.img('breakfast', 'A café breakfast', 'A café breakfast plate', 'cafe breakfast eggs avocado toast', 'egg')
platter = t.img('platter', 'A platter of pastries for a meeting', 'A platter of pastries or sandwiches for an office', 'pastry platter catering', 'utensils')
baker = t.img('baker', 'Our baker shaping dough', 'A baker shaping dough early in the morning', 'baker kneading dough', 'chef-hat')
wedding = t.img('wedding', 'A tiered wedding cake', 'A tiered wedding cake', 'wedding cake tiers', 'gem')

CAFE_MENU = [
    ('Breakfast (until 11:30)', [
        ('Crumb breakfast', 'Two eggs, bacon or mushrooms, toast and grilled tomato.', 89),
        ('Avo on sourdough', 'Smashed avocado, feta, chilli and lemon.', 85, ['Vegetarian']),
        ('Flapjack stack', 'Bacon and syrup, or berries and cream.', 79),
        ('Granola bowl', 'Our own granola, yoghurt and seasonal fruit.', 72, ['Vegetarian']),
    ]),
    ('Lunch', [
        ('Chicken & mayo croissant', 'On a fresh butter croissant.', 75),
        ('Toasted cheese & tomato', 'On our sourdough, with a side salad.', 65, ['Vegetarian']),
        ('Soup of the day', 'With a sourdough roll.', 69),
    ]),
    ('Coffee', [
        ('Cappuccino', 'Single origin, roasted in Durban.', 34), ('Flat white', '', 36), ('Red cappuccino', 'Rooibos, caffeine-free.', 34),
        ('Iced latte', '', 42),
    ]),
    ('From the bakery', [
        ('Butter croissant', '', 28), ('Cinnamon bun', '', 32), ('Lemon meringue slice', '', 45), ('Carrot cake slice', 'Cream cheese icing.', 48, ['Contains nuts']),
    ]),
]

t.page('home', 'Home', [
    hero('split', 'Fresh from the oven, every morning',
         'Coffee roasted down the road, bread and pastries baked at dawn, and celebration cakes made to order.',
         ('Order a cake', '/order'), ('See the menu', '/menu'), [hero_img],
         facts=('Open daily from 06:30', 'Cakes from 2 days’ notice', 'Office platters delivered')),
    facts_bar('numbers', 'Baked with love', [('06:30', 'doors open'), ('3,000+', 'cakes made'), ('4.8★', 'Google rating'), ('100%', 'butter, no shortcuts')]),
    features('why', 'Why locals start their day here', [
        ('coffee', 'Proper coffee', 'Single-origin beans, roasted in Durban, made by baristas who care.'),
        ('wheat', 'Baked at dawn', 'Sourdough, croissants and buns made fresh every morning.'),
        ('cake', 'Cakes for every occasion', 'Birthdays, weddings and baby showers, decorated by hand.'),
        ('heart', 'A place to slow down', 'Free Wi-Fi, comfy corners and a garden table in the sun.'),
        ('leaf', 'Something for everyone', 'Vegetarian, vegan and gluten-free bakes every day.'),
        ('truck', 'Platters to your office', 'Breakfast and lunch platters delivered for meetings.'),
    ]),
    dishes(t, 'home', 'favourites', 'Our favourites', [('Most loved', CAFE_MENU[0][1][:2] + CAFE_MENU[3][1][:2])], note='Full menu on our menu page.'),
    image_text('cakes', 'Cakes that make the party', 'Tell us the occasion, the number of guests and the look you love — we’ll design a cake that tastes as good as it looks. Order at least two days ahead, or two weeks for wedding cakes.', cakes, button=('Order a cake', '/order')),
    gallery('bakes', 'Today at the counter', [croissant, bread, cupcakes, breakfast, barista, inside]),
    steps('how', 'Ordering a cake', [
        ('Tell us the details', 'Date, flavour, size and any photos you love.'),
        ('Get a quote', 'We reply within a few hours with a design and price.'),
        ('Pay a 50% deposit', 'Your date is booked.'),
        ('Collect or delivery', 'Collect in store, or we deliver nearby.'),
    ]),
    said(t, 'home', 'What our regulars say', [
        ('The croissants are as good as Paris. I’m not exaggerating.', 'Thandeka N.', 'Regular', 5),
        ('Our wedding cake was perfect, and so was the service.', 'Ryan & Megan', 'Wedding cake', 5),
        ('Best cappuccino in Glenwood and they know my order.', 'Sipho D.', 'Every morning', 5),
    ]),
    promo('promo', 'Fresh bread Fridays: buy two sourdough loaves, get a third free.', 'See the bakery', '/bakery'),
    open_hours(t, 'home', [('06:30', '16:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    cta('order', 'Celebrating something?', 'Order your cake online — we’ll reply with a design and quote.', 'Order a cake', '/order'),
], seo_title='Café and bakery in Glenwood — coffee, fresh bread and cakes', seo_description='Coffee roasted in Durban, bread baked at dawn and celebration cakes made to order.')

t.page('menu', 'Menu', [
    hero('split', 'The menu', 'Breakfast until 11:30, lunch until 15:00 and coffee all day.', ('Order a cake', '/order'), images=[breakfast]),
    dishes(t, 'menu', 'menu', 'Eat & drink', CAFE_MENU, note='Oat and almond milk available. Please tell us about allergies.'),
    cta('visit', 'Come in or call ahead', 'Phone your order and collect at the counter.', 'Visit us', '/order'),
], seo_title='Café menu — breakfast, lunch, coffee and bakes', seo_description='Breakfast, light lunches, specialty coffee and fresh bakes.')

t.page('cakes', 'Celebration cakes', [
    hero('split', 'Celebration cakes', 'Designed for your day, baked from scratch and decorated by hand.', ('Order a cake', '/order'), images=[cakes]),
    offers(t, 'cakes', 'sizes', 'Cake sizes', [
        ('Small — 15 cm', ['Serves 8–10', 'Two layers', 'Simple decoration'], 450, False, 'Order', '/order'),
        ('Medium — 20 cm', ['Serves 15–20', 'Three layers', 'Custom decoration'], 750, True, 'Order', '/order'),
        ('Large — 25 cm', ['Serves 30', 'Three layers', 'Custom decoration'], 1100, False, 'Order', '/order'),
    ], intro='Flavours: vanilla, chocolate, red velvet, carrot, lemon. Toppers and figurines priced separately.'),
    image_text('wedding', 'Wedding cakes', 'Tiered cakes with fresh flowers, buttercream or fondant. Book a tasting of three flavours (R250, off your order) at least a month before your wedding.', wedding, side='left', button=('Ask about a tasting', '/order')),
    gallery('cupcakes', 'Cupcakes & party treats', [cupcakes, cakes, wedding]),
    faq('faq', 'Cake questions', [
        ('How far ahead must I order?', 'Two days for standard cakes, a week for custom designs and two weeks for weddings.'),
        ('Do you do eggless or vegan cakes?', 'Yes — eggless and vegan chocolate and vanilla.'),
        ('Can you deliver?', 'Yes, within 10 km for R80. Wedding cakes are delivered and set up.'),
    ]),
], seo_title='Celebration and wedding cakes to order', seo_description='Birthday, baby shower and wedding cakes designed for you. Order two days ahead.')

t.page('bakery', 'Bread & pastries', [
    hero('split', 'Bread & pastries', 'Baked before sunrise, gone by the afternoon.', ('Visit the bakery', '/order'), images=[bread]),
    dishes(t, 'bakery', 'bread', 'Baked daily', [
        ('Bread', [('Country sourdough', '48-hour ferment.', 65), ('Seeded rye', '', 70), ('Ciabatta', '', 45), ('Farm loaf', '', 38)]),
        ('Pastries', [('Butter croissant', '', 28), ('Pain au chocolat', '', 34), ('Cinnamon bun', '', 32), ('Koeksister (2)', 'On Saturdays.', 25)]),
    ]),
    image_text('baker', 'Up before the sun', 'Our bakers start at 03:30 so the first loaves come out as we open the doors. We use stoneground flour, real butter and time — no premixes.', baker, side='left'),
    text('preorder', 'Reserve your loaf', 'Popular loaves sell out by 10:00 on Saturdays. WhatsApp us the day before and we’ll put yours aside.'),
], seo_title='Sourdough, croissants and fresh bread daily', seo_description='Sourdough and pastries baked every morning. Reserve your loaf on WhatsApp.')

t.page('platters', 'Office platters', [
    hero('split', 'Platters for meetings and events', 'Breakfast and lunch platters, delivered to your office.', ('Order a platter', '/order'), images=[platter]),
    offers(t, 'platters', 'platters', 'Popular platters', [
        ('Breakfast platter', ['Mini croissants and muffins', 'Fresh fruit', 'Serves 10'], 650, False, 'Order', '/order'),
        ('Sandwich platter', ['Four fillings', 'Wraps and rolls', 'Serves 10'], 780, True, 'Order', '/order'),
        ('Sweet treats', ['Brownies, slices and cookies', 'Serves 12'], 520, False, 'Order', '/order'),
    ], intro='Order by 15:00 the day before. Delivery within 10 km.'),
], seo_title='Office breakfast and lunch platters delivered', seo_description='Pastry, sandwich and sweet platters for meetings, delivered next day.')

t.page('faqs', 'FAQs', [
    hero('centered', 'Questions', 'Good to know before you visit or order.', ('Order a cake', '/order')),
    faq('faq', 'FAQs', [
        ('Do you have Wi-Fi?', 'Yes, free for customers. Ask for the password at the counter.'),
        ('Is there seating outside?', 'Yes, a small garden at the back.'),
        ('Do you cater for gluten-free?', 'We bake gluten-free brownies and banana bread daily, but our kitchen uses wheat flour.'),
        ('Can I book a table?', 'We don’t take bookings for under six people; groups can WhatsApp us.'),
    ]),
], menu=False)

t.page('order', 'Order & visit', [
    hero('centered', 'Order a cake or visit us', 'Send the details and we’ll reply with a design and quote.', ('Order on WhatsApp', '/order')),
    quote('Order a cake or platter', 'We reply within a few hours, during opening times.', ['Celebration cake', 'Wedding cake', 'Cupcakes', 'Office platter'],
          questions=[('Date needed', 'date', '', True), ('Number of guests', 'short', '', True), ('Flavour', 'choice', ['Vanilla', 'Chocolate', 'Red velvet', 'Carrot', 'Lemon'], False)]),
    reach(t, 'order', 'Visit the café', 'Parking in the street out front.', '120 Bulwer Road, Glenwood, Durban', '031 000 0017'),
    open_hours(t, 'order', [('06:30', '16:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    directions('Find us', 'Next to the bookshop on Bulwer Road'),
], seo_title='Order a cake, platter or visit the café', seo_description='Order a celebration cake or office platter, or find our café.')
t.page('about', 'About', [
    hero('split', 'Our story', 'A neighbourhood café that started with one oven.', ('Visit us', '/order'), images=[baker]),
    text('story', 'How it started', 'We opened with one oven, four tables and a coffee machine we couldn’t really afford. The croissants sold out by nine every morning, so we bought a second oven, then a third. Today we bake more than 600 pastries a day — still by hand, still with real butter.\n\nOur coffee is roasted in Durban by a small roastery we visit every month, and our cakes are decorated by two cake artists who trained with us from school.'),
    image_text('inside', 'A place to stay a while', 'Come for breakfast, stay for a second cup. We have plug points at the long table, a quiet corner for reading and a garden that’s perfect for slow Saturday mornings.', inside, side='left'),
    features('values', 'What we believe', [('wheat', 'Real ingredients', 'Butter, stoneground flour, free-range eggs.'), ('heart', 'Kindness', 'Everyone is welcome, laptops included.'), ('leaf', 'Less waste', 'Day-old bread goes to the shelter down the road.')]),
], seo_title='About the café', seo_description='A neighbourhood café and bakery that bakes everything by hand.')
menu_items(t, [('Menu', 'menu'), ('Cakes', 'cakes'), ('Bakery', 'bakery'), ('Platters', 'platters'), ('Order & visit', 'order')])
footer_links(t, [('Menu', 'menu'), ('Cakes', 'cakes'), ('About', 'about'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

# ───────────────────────── Hotel / guesthouse ─────────────────────────
t = T('hospitality', 'hospitality-hotel', 'Hotel / guesthouse', 1,
      'Warm and inviting, for guesthouses, B&Bs and small hotels: rooms and rates, breakfast, things to do and enquiries.',
      '#78350F', '#15803D', 'elegant', 'round')
t.button = ('Check availability', '/booking')
t.sample('Acacia Lodge', 'Clarens')
hero_img = t.img('hero', 'The lodge at sunset', 'The guesthouse or lodge from outside, in good light', 'guesthouse exterior sunset', 'home')
r1 = t.img('room-1', 'A king room with mountain views', 'A made-up bedroom, bright and inviting', 'hotel bedroom bright', 'bed')
r2 = t.img('room-2', 'A twin room', 'A second room type or bathroom detail', 'hotel twin room', 'bed')
r3 = t.img('room-3', 'A family suite', 'A family room with extra beds', 'hotel family room', 'users')
bath = t.img('bathroom', 'A bathroom with a freestanding bath', 'A bathroom with a bath or shower', 'hotel bathroom bathtub', 'droplets')
garden = t.img('garden', 'The garden and pool', 'The garden, pool or view guests enjoy', 'guesthouse garden pool', 'trees')
lounge = t.img('lounge', 'The lounge with a fireplace', 'A comfortable lounge or breakfast area', 'guesthouse lounge fireplace', 'armchair')
breakfast = t.img('breakfast', 'Breakfast on the stoep', 'A cooked breakfast or breakfast spread', 'hotel breakfast table', 'coffee')
area = t.img('area', 'The mountains nearby', 'The landscape or attraction near the lodge', 'mountains landscape south africa golden', 'mountain')
events = t.img('events', 'A small wedding in the garden', 'A small wedding or function at the venue', 'small garden wedding reception', 'gem')
host = t.img('host', 'Your hosts', 'The owners or hosts, welcoming', 'guesthouse hosts couple welcome', 'smile')
hike = t.img('hike', 'Guests on a hiking trail', 'Guests hiking or cycling nearby', 'hiking trail mountains people', 'footprints')

ROOMS = [
    ('Mountain king room', 'room-1', '2 adults', 1450, 'Our most popular room, with a king bed and a view of the Maluti mountains.',
     ['King bed', 'Mountain view', 'Fireplace', 'Breakfast included']),
    ('Garden twin room', 'room-2', '2 adults', 1250, 'Two single beds that can join, opening onto the garden.', ['Twin or king beds', 'Garden patio', 'Breakfast included']),
    ('Family suite', 'room-3', '2 adults, 2 children', 1950, 'A double room and a children’s room with bunks, sharing a bathroom.', ['Two rooms', 'Kitchenette', 'Breakfast included']),
]

t.page('home', 'Home', [
    hero('slideshow', 'Slow mornings, mountain views',
         'A family-run guesthouse with eight rooms, hearty breakfasts and the mountains on your doorstep.',
         ('Check availability', '/booking'), ('See the rooms', '/rooms'), [hero_img, r1, garden, breakfast],
         facts=('Breakfast included', 'Free Wi-Fi and secure parking', '5 minutes to the village')),
    facts_bar('numbers', 'Why guests return', [('9.4', 'guest rating'), ('8', 'rooms'), ('2 min', 'walk to the trails'), ('Since 2011', 'family-run')]),
    rooms(t, 'home', 'rooms', 'Our rooms', ROOMS, intro='Rates per room per night, breakfast included.'),
    features('why', 'Everything you need, nothing you don’t', [
        ('coffee', 'Hearty breakfasts', 'Farm eggs, homemade bread and jam, served on the stoep.'),
        ('home', 'Quiet and private', 'Eight rooms only, set around a big garden.'),
        ('shield', 'Secure parking', 'Off-street parking behind a gate, with backup power.'),
        ('trees', 'Garden and pool', 'Lie in the sun or swim with a view of the mountains.'),
        ('pin', 'Close to everything', 'Walk to the village, restaurants and galleries.'),
        ('smile', 'Hosts who care', 'Ask us anything — hikes, wine farms or where to eat.'),
    ]),
    image_text('breakfast', 'Breakfast worth getting up for', 'Every morning we serve a full farm breakfast or a lighter continental spread: fresh fruit, yoghurt, homemade muesli and bread baked in our kitchen.\n\nVegetarian, gluten-free or early breakfast for hikers? Tell us when you book.', breakfast, button=('About dining', '/dining')),
    gallery('lodge', 'Around the lodge', [garden, lounge, bath, r2, area, events]),
    steps('how', 'Booking your stay', [
        ('Send your dates', 'Tell us who’s coming and which room you like.'),
        ('Get a quote', 'We reply within a few hours with availability and price.'),
        ('Pay a 50% deposit', 'Your room is held for you.'),
        ('Arrive and unwind', 'Check in from 14:00 — we’ll have the kettle on.'),
    ]),
    said(t, 'home', 'What guests say', [
        ('The view from the king room is unreal, and breakfast kept us full until dinner.', 'Nandi & Craig', 'Anniversary weekend', 5),
        ('Our kids loved the garden and the hosts’ dogs. We’re coming back in winter.', 'The Mokoena family', 'Family suite', 5),
        ('Spotless, quiet and so close to the village.', 'Anja K.', 'Business trip', 5),
    ]),
    promo('promo', 'Midweek escape: stay 3 nights Sunday–Thursday and pay for 2.', 'Check dates', '/booking'),
    faq('faq', 'Good to know', [
        ('What time is check-in?', 'From 14:00 to 20:00. Check-out is by 10:00.'),
        ('Are children welcome?', 'Yes, in the family suite. Under-2s stay free.'),
        ('Do you allow pets?', 'Not in the rooms, sorry — we can suggest kennels nearby.'),
        ('Is there load-shedding backup?', 'Yes — an inverter for lights and Wi-Fi, and gas for cooking.'),
    ]),
    cta('book', 'Ready for a slow weekend?', 'Send us your dates and we’ll reply within a few hours.', 'Check availability', '/booking'),
], seo_title='Guesthouse in Clarens — mountain views and farm breakfasts', seo_description='A family-run guesthouse with eight rooms, breakfast included, a garden pool and the mountains nearby.')

t.page('rooms', 'Rooms & rates', [
    hero('split', 'Rooms & rates', 'Eight rooms, each with its own bathroom, fresh linen and heating for winter nights.', ('Check availability', '/booking'), images=[r1]),
    rooms(t, 'rooms', 'rooms', 'Choose your room', ROOMS, note='Rates include breakfast. Long-weekend and December rates may differ.'),
    features('inroom', 'In every room', [('check', 'Fresh linen & towels', 'Daily servicing.'), ('wallet', 'Free Wi-Fi', 'Fast fibre, backed by an inverter.'),
                                         ('coffee', 'Tea & coffee', 'With rusks from our kitchen.'), ('droplets', 'Own bathroom', 'Shower or bath.')]),
    image_text('bath', 'Little luxuries', 'Fluffy gowns, local toiletries and electric blankets in winter. Some rooms have a freestanding bath with a view.', bath, side='left'),
    faq('faq', 'Room questions', [
        ('Can I choose my room?', 'Yes — tell us when you book and we’ll do our best.'),
        ('What’s your cancellation policy?', 'Free cancellation up to 7 days before arrival. After that, the deposit is kept or moved to another date.'),
    ]),
], seo_title='Rooms and rates — king, twin and family suites', seo_description='Eight en-suite rooms with breakfast included. See rates and features.')

t.page('dining', 'Breakfast & dining', [
    hero('split', 'Breakfast & dining', 'Breakfast is included; dinners on request.', ('Check availability', '/booking'), images=[breakfast]),
    dishes(t, 'dining', 'breakfast', 'Breakfast menu', [
        ('Full farm breakfast', [('Eggs your way', 'With bacon, boerewors, mushrooms and tomato.', 0), ('Vegetarian plate', 'Eggs, halloumi, mushrooms and spinach.', 0, ['Vegetarian'])]),
        ('Continental', [('Fruit, yoghurt and muesli', 'Homemade muesli.', 0, ['Vegetarian']), ('Fresh bread and preserves', 'Baked in our kitchen.', 0, ['Vegetarian'])]),
        ('Dinner on request', [('Three-course dinner', 'Order by noon, served at 19:00.', 295), ('Braai pack', 'Meat, salads and pap for your own braai.', 195)]),
    ]),
    text('local', 'Eating out nearby', 'The village has more than twenty restaurants within walking distance — from wood-fired pizza to fine dining. Ask us for our favourites and we’ll book a table for you.'),
], seo_title='Breakfast included and dinner on request', seo_description='A full farm breakfast or continental spread every morning, with dinner on request.')

t.page('explore', 'Things to do', [
    hero('split', 'Things to do nearby', 'Hikes, wine, art and stars — all within half an hour.', ('Plan your stay', '/booking'), images=[area]),
    features('do', 'Our favourite days out', [
        ('footprints', 'Hiking trails', 'Gentle walks and full-day hikes starting near the lodge.'),
        ('palette', 'Galleries & shops', 'Art galleries and craft shops in the village square.'),
        ('award', 'Wine & craft beer', 'Tastings at local breweries and nearby farms.'),
        ('car', 'Scenic drives', 'Mountain passes and national park drives.'),
        ('camera', 'Photography', 'Sunrise over the sandstone cliffs.'),
        ('star', 'Stargazing', 'Clear skies, especially in winter.'),
    ]),
    image_text('hike', 'Walk straight from the gate', 'A trail starts two minutes from the lodge and climbs to a viewpoint over the valley. We’ll pack you a picnic for R120.', hike, side='left'),
], seo_title='Things to do nearby — hikes, galleries and drives', seo_description='Our favourite hikes, galleries, tastings and drives near the lodge.')

t.page('events', 'Small weddings & groups', [
    hero('split', 'Small weddings & group stays', 'Book the whole lodge for up to 18 guests.', ('Ask about dates', '/booking'), images=[events]),
    offers(t, 'events', 'packages', 'Packages', [
        ('Whole-lodge weekend', ['All 8 rooms for 2 nights', 'Breakfasts', 'Sleeps 18'], 28000, True, 'Ask about dates', '/booking'),
        ('Garden ceremony', ['Garden for 50 guests', 'Chairs and arch', 'Setup and cleanup'], 6500, False, 'Ask about dates', '/booking'),
    ]),
    text('details', 'We’ll help with the details', 'We work with local caterers, florists and photographers and can put you in touch. Bring your own planner, or let us suggest a simple timeline for the day.'),
], seo_title='Small weddings and whole-lodge group stays', seo_description='Book the whole lodge for a wedding or group weekend for up to 18 guests.')

t.page('about', 'About us', [
    hero('split', 'Meet your hosts', 'We moved here for the mountains and stayed for the people.', ('Check availability', '/booking'), images=[host]),
    text('story', 'Our story', 'We bought an old farmhouse in 2011 with plans for three guest rooms. Today there are eight, a pool and a very spoilt pair of dogs. We still cook breakfast ourselves most mornings and love sharing the area with our guests.'),
    gallery('lodge', 'The lodge', [hero_img, lounge, garden, r3]),
], seo_title='About your hosts', seo_description='A family-run guesthouse since 2011.')

t.page('booking', 'Check availability', [
    hero('centered', 'Check availability', 'Send your dates and we’ll reply within a few hours.', ('Call us', '/booking')),
    quote('Ask about your dates', 'No payment now — we’ll confirm availability and price first.', ['Mountain king room', 'Garden twin room', 'Family suite', 'Whole lodge'],
          questions=[('Arrival date', 'date', '', True), ('Departure date', 'date', '', True), ('Number of guests', 'short', '', True)]),
    reach(t, 'booking', 'Contact the lodge', 'We reply fastest on WhatsApp.', '14 Naauwpoort Street, Clarens', '058 000 0021', email='stay@example.co.za'),
    directions('Find us', 'Two blocks from the village square'),
], seo_title='Check availability and book your stay', seo_description='Send your dates and we’ll confirm availability and price.')
t.page('getting-here', 'Getting here', [
    hero('split', 'Getting here & policies', 'Directions, check-in times and the small print.', ('Check availability', '/booking'), images=[area]),
    text('directions', 'Getting here', 'From Johannesburg, the drive takes about three and a half hours via Bethlehem; from Durban, about four hours via Harrismith. The last 200 metres are on a good gravel road. We’ll send a pin on WhatsApp when you book, and you’re welcome to call if you get lost.'),
    steps('arrival', 'Your arrival', [('Check in from 14:00', 'Until 20:00 — tell us if you’ll be later.'), ('Park inside the gate', 'Secure parking with a remote.'), ('Welcome tea', 'And a quick tour of the lodge.'), ('Check out by 10:00', 'Late check-out on request.')]),
    faq('policies', 'Policies', [
        ('Deposits and cancellations', '50% deposit to book. Free cancellation up to 7 days before arrival.'),
        ('Smoking', 'Only outside, in the garden.'),
        ('Children', 'Welcome in the family suite; under-2s stay free.'),
        ('Pets', 'Not allowed, sorry.'),
    ]),
], seo_title='Getting here and policies', seo_description='Directions, check-in times and policies for your stay.')
menu_items(t, [('Rooms', 'rooms'), ('Dining', 'dining'), ('Things to do', 'explore'), ('Weddings & groups', 'events'), ('About', 'about'), ('Book', 'booking')])
footer_links(t, [('Rooms & rates', 'rooms'), ('Getting here', 'getting-here'), ('Book', 'booking')])
t.write()

write_slots()
print('ok')
