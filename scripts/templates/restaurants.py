"""Restaurants — Sprint 133c: the food redesign. Three designs, each built to fill tables and take orders:

A  Sit-down restaurant (Olive & Ember, Bree Street) — Dark: the room across the whole screen with "Find a table" (date
   and guests) under the promise, tonight's menu in tabs, private dining / chef's table / vouchers, reviews, hours.
B  Café & bakery (Rise Bakery, Melville) — Modern minimal: the promise beside the counter with small reassurance cards,
   today's bakes to order ahead, how ordering ahead works, celebration cakes, the menu board, visit.
C  Takeaway & delivery (Bite Box, Durban North) — Bold: "What are you craving?" choices that open the menu on that tab,
   the most-ordered dishes, order online, delivery zones and fees, the family deal.

Prices, reviews and addresses are the example business's and show only in previews; owners start with "Ask us",
no reviews and their own name. hospitality-restaurant and hospitality-cafe-bakery are rebuilt in place;
hospitality-takeaway is new.
"""
from lib import *


def closing(id, kicker, heading, text, photo, label, href, second):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def tabs(t, page, id, kicker, heading, sections, intro='', note='', link=('', '')):
    return carte(t, page, id, heading, sections, intro=intro, note=note, layout='tabs', kicker=kicker, link=link)


# ───────────────────────── A · Sit-down restaurant — Olive & Ember (Dark) ─────────────────────────
t = T('hospitality', 'hospitality-restaurant', 'Restaurant', 4,
      'A sit-down restaurant: the room across the whole screen with “Find a table” (date and guests) under the promise, '
      'tonight’s menu in tabs with dietary tags, private dining, the chef’s table and gift vouchers, reviews and hours.',
      '#D9622B', '#3A2A20', 'brasserie', 'soft')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'A wood-fired kitchen on Bree Street — seasonal plates from local farms, a short Cape wine list and a fire that’s been burning since 2015.'
t.button = ('Book a table', '/booking')
t.sample('Olive & Ember', 'Cape Town')
t.footer_contact = dict(address='112 Bree Street, Cape Town City Centre', phone='021 000 0333', whatsapp='074 000 0333',
                        instagram='oliveandember', hours='Tue–Sat 17:30–22:30\nSat & Sun lunch 12:00–15:00')
hero_r = t.img('hero', 'Friends laughing over dinner in a warm, busy dining room', 'The room at dinner (landscape)', 'restaurant diners warm light', 'utensils')
room = t.img('room', 'The dining room at night, low lights and full tables', 'The dining room (landscape)', 'restaurant interior night', 'store')
candle = t.img('candle', 'A candle and glasses on a dark table', 'Candlelight (portrait)', 'candle glasses table dark', 'sparkles')
chef = t.img('chef', 'The chef in her whites, holding a knife', 'The chef (portrait)', 'african chef portrait knife', 'users')
chicken = t.img('chicken', 'Fire-grilled chicken with yellow rice', 'A main course (landscape)', 'grilled chicken rice plate', 'utensils')
prawn = t.img('prawn', 'Prawns in a rich sauce in a blue bowl', 'A seafood dish (portrait)', 'prawn curry bowl', 'utensils')
dessert = t.img('dessert', 'A dessert being finished with a spoon of sauce', 'A dessert (portrait)', 'plated dessert sauce', 'utensils')
platter = t.img('platter', 'A sharing platter of grilled meat and salad', 'A sharing plate (landscape)', 'sharing platter grilled meat', 'utensils')
plating = t.img('plating', 'A chef plating a dish at the pass', 'At the pass (portrait)', 'chef plating dish', 'utensils')
couple = t.img('couple', 'A couple sharing dinner by the window', 'A table for two (landscape)', 'couple dinner restaurant window', 'heart')
prawns = t.img('prawns', 'Grilled prawns on a bed of rice', 'Prawns from the fire (landscape)', 'grilled prawns rice', 'utensils')
private = t.img('private', 'A warm private room with a long table', 'The private room (portrait)', 'private dining room warm', 'users')
hands = t.img('hands', 'Two people sharing a plate across the table', 'Sharing (landscape)', 'sharing plate hands table', 'heart')
wine = t.img('wine', 'Wine glasses on a table in a dark room', 'Wine (portrait)', 'wine glasses dark restaurant', 'wine')
garnish = t.img('garnish', 'A chef’s hand adding the last garnish', 'A finishing touch (landscape)', 'chef hand garnish plate', 'utensils')
waiter = t.img('waiter', 'A waiter carrying plates to a table', 'Service (landscape)', 'waiter serving plates', 'users')
red = t.img('red-room', 'Tables set in a red-walled dining room', 'The room set for dinner (landscape)', 'restaurant tables set red', 'store')
pass_ = t.img('pass', 'A chef finishing plates in the kitchen', 'The kitchen (portrait)', 'chef kitchen plating', 'utensils')

A_MENU = [
    ('Small plates', [('Charred flatbread', 'Whipped feta, honey, za’atar.', 85, [['Vegetarian']]),
                      ('Fire-roasted peppers', 'Burrata, basil oil, sourdough.', 115, [['Vegetarian']]),
                      ('Calamari', 'From the grill, chilli, lemon, aioli.', 125)]),
    ('From the fire', [('Karoo lamb shoulder', 'Eight hours over vine cuttings, salsa verde, charred lemon.', 245),
                       ('Line fish of the day', 'From Kalk Bay, brown butter, capers, crushed potatoes.', 210),
                       ('Flame-grilled cauliflower', 'Tahini, dukkah, pomegranate, flatbread.', 165, [['Vegan']]),
                       ('Sirloin on the bone', 'Grass-fed, 400 g, bone-marrow butter, fries.', 295)]),
    ('Pasta', [('Hand-cut tagliatelle', 'Wild mushrooms, parmesan, truffle oil.', 185, [['Vegetarian']]),
               ('Prawn linguine', 'Chilli, garlic, cherry tomatoes.', 225)]),
    ('Desserts', [('Malva pudding', 'Amarula custard.', 85), ('Dark chocolate tart', 'Salted caramel, crème fraîche.', 95, [['Vegetarian']])]),
]

t.page('home', 'Home', [
    sig(hero('reserve', 'Tonight’s fire is lit. Your table is waiting.',
             'Wood-fired, seasonal plates from local farms and a short Cape wine list on Bree Street. Book in 30 seconds — Fridays and Saturdays fill by Wednesday.',
             ('Book a table', '/booking'), ('See the menu', '/menu'), images=[hero_r], facts=('Open tonight 17:30–22:30', 'Vegetarian & vegan on every course', 'Private room for 24')),
        kicker='Wood-fired kitchen · Bree Street'),
    statement('kitchen', 'The kitchen', 'Everything that leaves our kitchen has met the fire — vegetables from farms we know by name, lamb from the Karoo, fish from Kalk Bay that morning. Simple food, cooked slowly, meant to be shared.',
              link=('Meet the chef', '/about')),
    tabs(t, 'home', 'menu', 'The menu', 'Tonight’s menu.', A_MENU,
         intro='We change a few dishes every week with what the farms send us. Vegetarian and gluten-free options on every course.',
         note='Please tell us about allergies when you book.', link=('See the full menu', '/menu')),
    sig(image_text('fire', 'Cooked over the fire', 'Our grill burns vine cuttings from Stellenbosch farms — hot, fragrant and clean. Lamb sits over the embers for eight hours; vegetables are charred to order; bread is baked in the same oven every afternoon.', plating, side='left', button=('Meet the chef', '/about')),
        layout='overlap', kicker='The fire', image2=garnish['src'], image2Alt=garnish['alt']),
    sig(cards(t, 'home', 'celebrate', 'More than dinner', 'Celebrate with us.', [
        ('Private dining', 'The back room seats 24, with set menus for birthdays and teams.', private, 450, '/private-dining'),
        ('Chef’s table', 'Six courses at the pass, Thursday to Saturday.', pass_, 850, '/chefs-table'),
        ('Gift vouchers', 'Any amount, sent by WhatsApp or email in minutes.', candle, 250, '/vouchers')]), layout='mosaic'),
    sig(said(t, 'home', 'Guests say', [
        ('The lamb is the best thing I’ve eaten in Cape Town. Book ahead on Fridays.', 'Ayanda', 'Gardens', 5),
        ('Brilliant for a birthday — the private room and set menu made it easy.', 'Michelle', 'Sea Point', 5),
        ('Warm service, a great short wine list, and the cauliflower converted my husband.', 'Priya', 'Observatory', 5)]),
        layout='cards', kicker='Reviews'),
    sig(gallery('room', 'The room', [room, couple, prawns, platter, wine, waiter]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(open_hours(t, 'home', [('', '')] + [('17:30', '22:30')] * 4 + [('12:00', '22:30'), ('12:00', '15:00')]),
        layout='visit', kicker='Visit', heading='Find us on Bree Street', image=red['src'], imageAlt=red['alt'], linkLabel='Get directions', linkHref='/find-us'),
    sig(faq('faq', 'Good to know', [
        ('Do you take walk-ins?', 'Yes, at the bar and on the terrace — but book for Friday and Saturday.'),
        ('Do you cater for vegetarians and vegans?', 'Every course has a vegetarian and a vegan dish.'),
        ('Can I bring my own wine?', 'Yes, R80 corkage per bottle — one bottle per two guests.')]),
        layout='split', kicker='Questions', intro='Walk-ins, diets and corkage.', linkLabel='Book a table', linkHref='/booking'),
    closing('book', 'Book', 'Your table by the fire.', 'Book online in a minute — or message us for groups and celebrations.', hands, 'Find a table', '/booking', ('Private dining', '/private-dining')),
], seo_title='Wood-fired restaurant on Bree Street, Cape Town — Olive & Ember', seo_description='Seasonal plates cooked over the fire, a short Cape wine list and a private room for 24. Book a table online.')
t.sb('home', 'kitchen', signature='Thandeka Nkosi, chef & owner')
t.sb('home', 'hours', address='112 Bree Street\nCape Town City Centre')


def a_hero(heading, text, photo, button=('Find a table', '/booking')):
    return sig(hero('reserve', heading, text, button, images=[photo], facts=('Open Tue–Sun', 'Book online in a minute')), kicker='Olive & Ember')


t.page('menu', 'Menu', [
    a_hero('The menu', 'Seasonal, wood-fired, shared at the table.', platter),
    tabs(t, 'menu', 'menu', 'Menu', 'Dinner', A_MENU + [
        ('Sides', [('Fries', 'Rosemary salt.', 45, [['Vegan']]), ('Charred greens', 'Lemon, chilli.', 55, [['Vegan']]), ('Crushed potatoes', 'Herb butter.', 50, [['Vegetarian']])])],
         note='A 10% service charge applies to tables of eight or more.'),
    tabs(t, 'menu', 'drinks', 'Drinks', 'Wine & drinks', [
        ('Wine', [('House white', 'Chenin blanc, Swartland.', 55), ('House red', 'Cinsault, Stellenbosch.', 60), ('Méthode Cap Classique', 'Franschhoek.', 95)]),
        ('Cocktails', [('Ember negroni', 'Smoked rosemary.', 95), ('Rooibos spritz', 'Low alcohol.', 75)]),
        ('Soft', [('Homemade lemonade', 'Mint and ginger.', 40, [['Vegan']]), ('Craft ginger beer', 'Local.', 38)])],
         intro='A short list from the Cape, by the glass or the bottle.'),
])

t.page('private-dining', 'Private dining', [
    a_hero('Private dining', 'The back room seats 24 — birthdays, teams and family dinners.', private, ('Ask about a date', '/booking')),
    offers(t, 'private-dining', 'menus', 'Set menus', [
        ('Sharing feast', ['Small plates to share', 'Lamb shoulder & fish of the day', 'Dessert platter'], 450, False, 'Ask about a date', '/booking'),
        ('From the fire', ['Three small plates', 'Choice of four mains', 'Dessert & coffee'], 595, True, 'Ask about a date', '/booking'),
        ('Celebration', ['Welcome bubbles', 'Five courses', 'Cake from our kitchen'], 750, False, 'Ask about a date', '/booking')],
           intro='Per person. Vegetarian and vegan versions of every menu.'),
    text('room', 'The room', 'A private room behind the kitchen, with its own sound system and a long table for up to 24. Minimum spend applies on Fridays and Saturdays; ask us for your date.'),
])

t.page('chefs-table', 'Chef’s table', [
    a_hero('The chef’s table', 'Six courses at the pass, Thursday to Saturday — six seats a night.', pass_, ('Book the chef’s table', '/booking')),
    steps('evening', 'The evening', [('19:00 — arrive', 'A drink at the pass.'), ('Six courses', 'Cooked in front of you, explained by the chef.'),
                                     ('Wine pairing', 'Optional, from the Cape.'), ('Dessert by the fire', 'And a tour of the kitchen.')]),
    text('book', 'Booking', 'Six seats a night, Thursday to Saturday. Tell us about allergies when you book — the menu is planned around you.'),
])

t.page('about', 'About', [
    a_hero('About Olive & Ember', 'A family restaurant on Bree Street since 2015.', chef),
    statement('story', 'Our story', 'We opened with one grill, eight tables and a chef who wouldn’t cook on gas. Ten years later the fire still hasn’t gone out, and most of the farms that supplied us on day one still do.',
              signature='Thandeka Nkosi, chef & owner'),
    image_text('chef', 'The chef', 'Thandeka trained in Johannesburg and cooked in Lisbon and Marrakech before coming home to cook over the fire. Her menu changes with the farms and the season.', chef, side='right'),
    sig(gallery('kitchen', 'In the kitchen', [plating, garnish, dessert, prawn, chicken, pass_]), layout='editorial', kicker='Kitchen'),
])

t.page('vouchers', 'Gift vouchers', [
    a_hero('Gift vouchers', 'Dinner by the fire — the gift for anyone who loves to eat.', candle, ('Buy a voucher', '/booking')),
    steps('how', 'How it works', [('Choose an amount', 'From R250, or a set menu.'), ('Add a message', 'Sent by WhatsApp or email.'), ('They book', 'Using the voucher code.')]),
    text('terms', 'The small print', 'Vouchers are valid for 12 months on food and drinks. Any balance stays on the voucher.'),
])

t.page('find-us', 'Find us', [
    a_hero('Find us', '112 Bree Street — parking on Bree or in the Heritage Square garage.', room),
    reach(t, 'find-us', 'Contact', 'Groups and private dining: WhatsApp is quickest.', '112 Bree Street, Cape Town City Centre', '021 000 0333', '074 000 0333', 'hello@oliveandember.co.za'),
    open_hours(t, 'find-us', [('', '')] + [('17:30', '22:30')] * 4 + [('12:00', '22:30'), ('12:00', '15:00')]),
    directions('Directions', 'Between Shortmarket and Church Street'),
])

t.page('booking', 'Book', [
    blk('book-online', 'BookOnline', mode='tables', heading='Book a table', intro='Choose a date and how many — then a free time.',
        fallbackText='Call or message us to book.', fallbackLabel='Contact us', fallbackHref='/find-us'),
    reach(t, 'booking', 'Groups of 9 or more', 'Message us — we’ll suggest the private room or a set menu.', '112 Bree Street, Cape Town City Centre', '021 000 0333', '074 000 0333'),
])
menu_items(t, [('Menu', 'menu'), ('Private dining', 'private-dining'), ('Chef’s table', 'chefs-table'), ('About', 'about'), ('Vouchers', 'vouchers'), ('Find us', 'find-us')])
footer_links(t, [('Menu', 'menu'), ('Vouchers', 'vouchers'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Café & bakery — Rise Bakery (Modern minimal) ─────────────────────────
t = T('hospitality', 'hospitality-cafe-bakery', 'Café & bakery', 5,
      'A café and bakery: the promise beside the counter with reassurance cards, today’s bakes to order ahead, how ordering '
      'ahead works, celebration cakes, the menu board and a visit section with parking and Wi-Fi.',
      '#3B2A1E', '#E8A93A', 'bakehouse', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Fresh bread, good coffee and celebration cakes on 7th Street, Melville — baking since 05:00 every day.'
t.button = ('Order ahead', '/order')
t.sample('Rise Bakery', 'Melville')
t.footer_contact = dict(address='7th Street, Melville, Johannesburg', phone='011 000 0334', whatsapp='075 000 0334',
                        instagram='risebakery', hours='Mon–Fri 06:30–16:00\nSat 07:00–15:00 · Sun 08:00–13:00')
croissants = t.img('hero', 'Golden croissants fresh from the oven', 'Today’s bakes (portrait)', 'croissants bakery fresh', 'croissant')
latte = t.img('latte', 'A flat white with latte art on a dark table', 'Coffee (landscape)', 'flat white latte art', 'coffee')
pastries = t.img('pastries', 'A tray of glazed pastries and buns', 'Pastries (portrait)', 'pastries tray glazed', 'croissant')
basket = t.img('basket', 'A basket of breads and twists', 'Bread (landscape)', 'bread basket bakery', 'croissant')
tarts = t.img('tarts', 'Fruit tarts and pastries in the counter', 'The counter (portrait)', 'fruit tarts counter', 'cake')
cake = t.img('cake', 'A baker proudly showing a pink celebration cake', 'A celebration cake (portrait)', 'baker celebration cake', 'cake')
baker = t.img('baker', 'A baker carrying a tray of fresh buns', 'Baking (portrait)', 'baker tray buns', 'users')
barista = t.img('barista', 'A barista making coffee at the counter', 'The barista (portrait)', 'barista making coffee', 'coffee')
shelf = t.img('shelf', 'Croissants and muffins on the bakery shelves', 'The shelves (portrait)', 'bakery shelves croissants muffins', 'croissant')
plate = t.img('plate', 'A croissant and a custard tart on a plate', 'A pastry plate (landscape)', 'croissant custard tart plate', 'croissant')
puff = t.img('puff', 'Flaky pastries on a wooden board', 'Pastries on a board (portrait)', 'flaky pastries board', 'croissant')
inside = t.img('inside', 'The café with warm lamps and wooden tables', 'Inside the café (portrait)', 'cafe interior lamps', 'store')
flat = t.img('flat-white', 'A cappuccino on a dark saucer', 'A coffee (portrait)', 'cappuccino dark saucer', 'coffee')
pancakes = t.img('pancakes', 'A stack of pancakes with fruit and syrup', 'Breakfast (landscape)', 'pancakes fruit syrup', 'utensils')
bowl = t.img('bowl', 'A colourful fruit bowl from above', 'A smoothie bowl (landscape)', 'fruit bowl colourful top view', 'utensils')
owner = t.img('owner', 'The owner smiling at the counter', 'The owner (portrait)', 'cafe owner smiling', 'smile')
twist = t.img('twist', 'Close-up of a flaky croissant', 'A croissant up close (landscape)', 'croissant close up flaky', 'croissant')
friends = t.img('friends', 'Two friends chatting over coffee', 'Coffee with a friend (landscape)', 'friends coffee cafe chatting', 'heart')

t.page('home', 'Home', [
    promo('promo', 'Order by 18:00, collect from 07:00 — tomorrow’s bakes, ready when you are.', 'Order ahead', '/order'),
    sig(hero('care', 'Fresh bread, good coffee, no queue.', 'Order ahead and your flat white and croissant are waiting at the counter. Sourdough out of the oven by seven.',
             ('Order ahead for collection', '/order'), ('Order a cake', '/cakes'), [croissants],
             facts=('Baking since 05:00', 'Ready in 10 minutes', 'Free Wi-Fi, laptops welcome')), kicker='Bakery & café · Melville'),
    sig(shop(t, 'home', 'today', 'What’s fresh this morning.', [
        ('Butter croissant', 28, None, 'twist'), ('Pain au chocolat', 32, None, 'plate'), ('Sourdough loaf', 75, None, 'basket'),
        ('Cinnamon bun', 35, None, 'pastries'), ('Flat white', 36, None, 'flat-white'), ('Fruit tart', 48, None, 'tarts')],
        intro='Tap to add. Pay online or at the counter when you collect.'), layout='shelf', kicker='Today at the counter'),
    steps('how', 'Skip the morning queue.', [('Pick your coffee and food', 'From today’s counter.'), ('Choose a time', 'From 10 minutes away.'),
                                             ('Collect at the counter', 'We WhatsApp you when it’s ready.')]),
    sig(cta('cakes', 'Birthday cakes, made to order.', 'Order 48 hours ahead. Choose the size, flavour and a message — we’ll WhatsApp you a photo before collection.', 'Order a cake', '/cakes'),
        kicker='Celebration cakes', image=cake['src'], imageAlt=cake['alt']),
    carte(t, 'home', 'menu', 'The menu', [
        ('Coffee', [('Flat white', 'Our house blend; oat milk +R6.', 36), ('Cappuccino', '', 34), ('Americano', '', 28)], flat),
        ('Breakfast', [('Buttermilk pancakes', 'Berries, salted caramel.', 89), ('Brunch plate', 'Eggs, sweet potato, salsa.', 115)], pancakes),
        ('Bakes', [('Croissant', 'Butter, laminated for three days.', 28), ('Sourdough toast', 'Butter and jam.', 45)], twist),
        ('Bowls', [('Smoothie bowl', 'Mango, granola, coconut.', 78, [['Vegan']]), ('Yoghurt & granola', 'Honey and fruit.', 65, [['Vegetarian']])], bowl)],
          layout='board', kicker='All day', link=('See the full menu', '/menu')),
    sig(image_text('dough', 'Baked here, every morning', 'Our bakers start at five: sourdough fermented for 36 hours, croissants laminated over three days, and buns glazed while they’re warm. Whatever’s left at four goes to the shelter down the road.', baker, side='left', button=('Our story', '/about')),
        layout='overlap', kicker='The bakery', image2=shelf['src'], image2Alt=shelf['alt']),
    sig(said(t, 'home', 'Regulars say', [
        ('Ordered on the way and walked straight out with my coffee. Life-changing on weekdays.', 'Kagiso', 'Melville', 5),
        ('Best sourdough in Joburg, and the cake for my son’s birthday was perfect.', 'Liesl', 'Linden', 5),
        ('Lovely spot to work from, with great coffee and kind staff.', 'Tumi', 'Auckland Park', 5)]),
        layout='cards', kicker='Reviews'),
    sig(open_hours(t, 'home', [('06:30', '16:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
        layout='visit', kicker='Visit', heading='Come in, stay a while', image=inside['src'], imageAlt=inside['alt'], linkLabel='Get directions', linkHref='/visit'),
    sig(faq('faq', 'Good to know', [
        ('How does ordering ahead work?', 'Order online, choose a time from 10 minutes away, and collect at the counter.'),
        ('How far ahead should I order a cake?', '48 hours for most cakes; two weeks for tiered cakes.'),
        ('Is there parking?', 'Street parking on 7th Street, with a guard on duty.')]),
        layout='split', kicker='Questions', intro='Ordering, cakes and parking.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Bakery & café in Melville — Rise Bakery', seo_description='Sourdough, croissants and good coffee. Order ahead and collect, or order a celebration cake 48 hours ahead.')
t.sb('home', 'hours', address='7th Street\nMelville, Johannesburg')


def b_hero(heading, text, photo, button=('Order ahead', '/order')):
    return sig(hero('care', heading, text, button, images=[photo], facts=('Baking since 05:00', 'Order ahead', 'Open daily')), kicker='Rise Bakery')


t.page('menu', 'Menu', [
    b_hero('The menu', 'Coffee, breakfast, bakes and bowls — all day.', pancakes),
    tabs(t, 'menu', 'menu', 'Menu', 'All day', [
        ('Coffee', [('Flat white', 'House blend.', 36), ('Cappuccino', '', 34), ('Americano', '', 28), ('Chai latte', 'Spiced, with honey.', 38)]),
        ('Breakfast', [('Buttermilk pancakes', 'Berries, salted caramel.', 89), ('Brunch plate', 'Eggs, sweet potato, salsa.', 115), ('Eggs on sourdough', 'Any style.', 75)]),
        ('Bakes', [('Butter croissant', '', 28), ('Pain au chocolat', '', 32), ('Cinnamon bun', '', 35), ('Sourdough loaf', 'To take home.', 75)]),
        ('Bowls', [('Smoothie bowl', 'Mango, granola, coconut.', 78, [['Vegan']]), ('Yoghurt & granola', 'Honey and fruit.', 65, [['Vegetarian']])])],
         note='Oat and almond milk available. Ask about allergens — we bake with nuts.'),
])

t.page('order', 'Order ahead', [
    b_hero('Order ahead', 'Choose your order and a pickup time — we WhatsApp you when it’s ready.', latte),
    sig(shop(t, 'order', 'shop', 'Order for collection', [
        ('Butter croissant', 28, None, 'twist'), ('Pain au chocolat', 32, None, 'plate'), ('Sourdough loaf', 75, None, 'basket'),
        ('Cinnamon bun', 35, None, 'pastries'), ('Flat white', 36, None, 'flat-white'), ('Fruit tart', 48, None, 'tarts')], limit='all'), layout='grid'),
    text('times', 'Collection times', 'From 10 minutes after you order, during opening hours. Order by 18:00 for collection from 07:00 the next morning.'),
])

t.page('cakes', 'Cakes', [
    b_hero('Celebration cakes', 'Made to order — 48 hours ahead.', cake, ('Order a cake', '/order')),
    offers(t, 'cakes', 'sizes', 'Sizes & prices', [
        ('6-inch', ['Serves 8–10', 'Two layers', 'A message on top'], 380, False, 'Order a 6-inch', '/order'),
        ('8-inch', ['Serves 14–16', 'Three layers', 'A message on top'], 560, True, 'Order an 8-inch', '/order'),
        ('Tiered', ['Serves 30+', 'Two or three tiers', 'Designed with you'], 1450, False, 'Ask about tiered', '/visit')],
           intro='Chocolate, vanilla, carrot or red velvet. Gluten-free sponges on request.'),
    steps('how', 'How cake orders work', [('Choose', 'Size, flavour and message.'), ('Confirm', 'Pay a 50% deposit.'), ('Photo', 'We WhatsApp a photo the day before.'), ('Collect', 'From the counter, boxed.')]),
])

t.page('about', 'About', [
    b_hero('About Rise', 'A neighbourhood bakery on 7th Street since 2018.', owner),
    statement('story', 'Our story', 'Rise started with one oven, a sourdough starter called Tannie and a queue out the door on the first Saturday. We still bake everything here, still start at five, and still give away what’s left.',
              signature='Naledi, owner and baker'),
    sig(gallery('bakery', 'The bakery', [baker, shelf, puff, tarts, barista, friends]), layout='editorial', kicker='Gallery'),
])

t.page('catering', 'Office & events', [
    b_hero('Office & events', 'Pastry platters, sandwiches and coffee for meetings and celebrations.', basket, ('Ask for a quote', '/visit')),
    features('platters', 'Platters', [('star', 'Breakfast platter', 'Croissants, muffins and fruit.'), ('heart', 'Sandwich platter', 'On our sourdough.'),
                                      ('gift', 'Sweet platter', 'Tarts, brownies and buns.'), ('truck', 'Delivery', 'Within 5 km, from 07:00.')]),
    text('order', 'How to order', 'Order 24 hours ahead for platters for up to 30 people; larger events need a week. Message us with the date, the number of people and any diets.'),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Ordering, cakes, allergens and parking.', plate),
    faq('faq', 'Questions', [
        ('How does ordering ahead work?', 'Order online, pick a time, collect at the counter.'), ('How far ahead for a cake?', '48 hours; two weeks for tiered cakes.'),
        ('Do you have gluten-free bakes?', 'Gluten-free sponges to order, and a gluten-free loaf on Saturdays.'), ('Is there Wi-Fi?', 'Yes, free — and plenty of plugs.'),
        ('Can I bring my dog?', 'On the stoep, yes.'), ('Do you deliver?', 'Platters and cakes, within 5 km.')]),
])

t.page('visit', 'Visit', [
    b_hero('Visit us', '7th Street, Melville — street parking with a guard.', inside),
    reach(t, 'visit', 'Contact', 'Cakes and platters: WhatsApp is quickest.', '7th Street, Melville, Johannesburg', '011 000 0334', '075 000 0334'),
    open_hours(t, 'visit', [('06:30', '16:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    directions('Find us', 'Next to the bookshop on 7th Street'),
])
menu_items(t, [('Menu', 'menu'), ('Order ahead', 'order'), ('Cakes', 'cakes'), ('Office & events', 'catering'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('FAQs', 'faqs'), ('Cakes', 'cakes'), ('Visit', 'visit')])
t.write()


# ───────────────────────── C · Takeaway & delivery — Bite Box (Bold) ─────────────────────────
t = T('hospitality', 'hospitality-takeaway', 'Takeaway & delivery', 6,
      'A takeaway and delivery kitchen: “What are you craving?” choices that open the menu on that tab, the most-ordered '
      'dishes, order online for delivery or collection, delivery zones and fees, and the family deal.',
      '#E63946', '#FFB703', 'bold', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Smash burgers, wraps and curries made fresh in Durban North — delivered hot or ready to collect.'
t.button = ('Order now', '/order')
t.sample('Bite Box', 'Durban North')
t.footer_contact = dict(address='Broadway, Durban North, KwaZulu-Natal', phone='031 000 0335', whatsapp='076 000 0335',
                        instagram='biteboxdbn', hours='Every day 11:00–22:00')
burger = t.img('hero', 'A double burger and fries on a dark board', 'The best seller (landscape)', 'burger fries dark board', 'utensils')
smash = t.img('smash', 'A tall burger with all the toppings', 'A burger (portrait)', 'burger toppings tall', 'utensils')
cheese = t.img('cheeseburger', 'A cheeseburger and fries on a plate', 'A cheeseburger (landscape)', 'cheeseburger fries plate', 'utensils')
wrap = t.img('wrap', 'A chicken wrap cut in half', 'A wrap (landscape)', 'chicken wrap halves', 'utensils')
curry = t.img('curry', 'Curry with crispy rolls', 'A curry (portrait)', 'curry bowl rolls', 'utensils')
curries = t.img('curries', 'Bowls of curry and rice on a table', 'Curries (landscape)', 'curry bowls rice table', 'utensils')
salad = t.img('salad', 'A chicken salad with dressing', 'A salad (portrait)', 'chicken salad bowl', 'leaf')
bowl_c = t.img('bowl', 'A colourful bowl with sweet potato and salad', 'A bowl (landscape)', 'healthy bowl sweet potato', 'leaf')
chicken_c = t.img('chicken', 'Fried chicken and chips in a takeaway box', 'Chicken in a box (landscape)', 'fried chicken takeaway box', 'utensils')
fries = t.img('fries', 'Boxes of fries with sauces', 'Fries (portrait)', 'fries boxes sauces', 'utensils')
box = t.img('box', 'A burger and fries in a takeaway box', 'Packed to go (portrait)', 'burger fries takeaway box gloves', 'package')
packing = t.img('packing', 'An order packed into a paper bag', 'Packing an order (portrait)', 'takeaway order paper bag', 'package')
family = t.img('family', 'Friends sharing food around a table', 'Sharing (landscape)', 'friends sharing food table', 'users')
kitchen_c = t.img('kitchen', 'The cook smiling in the kitchen', 'The kitchen (landscape)', 'chef smiling kitchen', 'users')
pasta = t.img('pasta', 'A bowl of pasta with prawns', 'Pasta (landscape)', 'pasta prawns bowl', 'utensils')
counter = t.img('counter', 'The counter and kitchen at night', 'The shop (landscape)', 'takeaway counter night', 'store')

C_MENU = [
    ('Burgers', [('Double smash burger', 'Two patties, cheese, pickles, house sauce, chips.', 119), ('Classic cheeseburger', 'Beef patty, cheddar, tomato, lettuce, chips.', 95),
                 ('Crispy chicken burger', 'Buttermilk chicken, slaw, chips.', 99)]),
    ('Wraps', [('Peri-peri chicken wrap', 'Grilled chicken, slaw, peri-peri mayo.', 89, [['Spicy']]), ('Falafel wrap', 'Hummus, pickles, salad.', 79, [['Vegan']])]),
    ('Curries', [('Chicken curry & naan', 'Slow-cooked, with sambals and rice.', 109, [['Spicy']]), ('Veg curry & rolls', 'Mixed vegetables, buttered rolls.', 79, [['Vegetarian']]),
                 ('Mutton bunny chow', 'Quarter loaf, Durban style.', 115, [['Spicy']])]),
    ('Sides', [('Chips', 'Regular or large.', 30), ('Onion rings', '', 35), ('Chicken caesar salad', 'Croutons, parmesan.', 85)]),
]

t.page('home', 'Home', [
    promo('promo', 'Free delivery over R350 within 5 km — every day.', 'Order now', '/order'),
    sig(hero('picker', 'Hungry? Order in three taps.', 'Smash burgers, wraps and curries made fresh in Durban North. Delivered hot or ready to collect — pay online, by card or cash on delivery.',
             ('Start my order', '/order'), ('See the menu', '/menu'), images=[burger],
             facts=('Burgers', 'Wraps', 'Curries', 'Sides')), kicker='Open daily · Delivery 25–35 min', factsLabel='What are you craving?',
        orderBox='yes'),  # 134a: delivery or collect, and the address, before the menu
    stats('facts', 'Fast facts', [('25–35', 'minutes to your door'), ('15', 'minutes to collect'), ('8 km', 'delivery area'), ('Cash', 'or card on delivery')]),
    sig(shop(t, 'home', 'popular', 'Most ordered this week.', [
        ('Double smash burger', 119, None, 'smash'), ('Peri-peri chicken wrap', 89, None, 'wrap'), ('Chicken curry & naan', 109, None, 'curry'),
        ('Classic cheeseburger', 95, None, 'cheeseburger'), ('Chicken caesar salad', 85, None, 'salad'), ('Fried chicken box', 99, None, 'chicken')],
        intro='Add to your order and check out in seconds.'), layout='feature', kicker='Popular right now'),
    tabs(t, 'home', 'menu', 'The menu', 'Pick a tab, pick a meal.', C_MENU, intro='Made fresh to order — no heat lamps.', link=('Order now', '/order')),
    sig(cta('family', 'The family deal', '4 burgers, 4 chips and a 2 L cooldrink. Feeds four, every day after 16:00.', 'Add the family deal', '/order'),
        kicker='Feeds four', image=family['src'], imageAlt=family['alt']),
    sig(where(t, 'home', 'Where we deliver', 'Up to 8 km from Broadway. Free over R350 within 5 km.',
              ['Durban North', 'Glenashley', 'La Lucia', 'Broadway', 'Umhlanga', 'Morningside', 'Greenwood Park'],
              note='Up to 5 km: R25 · 5–8 km: R40 · free over R350 within 5 km.')),
    steps('how', 'How ordering works', [('Choose', 'Burgers, wraps, curries — add what you like.'), ('Delivery or collect', 'Enter your address, or pick a time to collect.'),
                                        ('Pay', 'Online, by card, or cash on delivery.'), ('Track', 'We WhatsApp you when it leaves the kitchen.')]),
    sig(said(t, 'home', 'People are talking', [
        ('Best smash burger in Durban. Arrived hot in 25 minutes.', 'Sibusiso', 'Glenashley', 5),
        ('The family deal saves our Friday nights. Kids love it.', 'Fatima', 'Durban North', 5),
        ('Proper bunny chow, ordered in three taps. Cash on delivery is a bonus.', 'Kevin', 'La Lucia', 5)]),
        layout='cards', kicker='Reviews'),
    sig(open_hours(t, 'home', [('11:00', '22:00')] * 7), layout='visit', kicker='Collect', heading='Collect on Broadway', image=counter['src'], imageAlt=counter['alt'], linkLabel='Get directions', linkHref='/find-us'),
    closing('order', 'Order now', 'Hungry already?', 'Order online in three taps — delivered hot, or ready to collect in 15 minutes.', box, 'Order now', '/order', ('See the menu', '/menu')),
], seo_title='Burgers, wraps and curries delivered in Durban North — Bite Box', seo_description='Smash burgers, wraps and curries made fresh. Delivery in 25–35 minutes or collect in 15. Card or cash on delivery.')
t.sb('home', 'hours', address='Broadway\nDurban North')


def c_hero(heading, text, photo, chips=('Burgers', 'Wraps', 'Curries', 'Sides')):
    return sig(hero('picker', heading, text, ('Order now', '/order'), images=[photo], facts=chips), kicker='Bite Box', factsLabel='What are you craving?')


t.page('menu', 'Menu', [
    c_hero('The menu', 'Burgers, wraps, curries and sides — made fresh to order.', curries),
    tabs(t, 'menu', 'menu', 'Menu', 'Everything we make', C_MENU + [
        ('Drinks', [('Cooldrink 440 ml', '', 22), ('2 L cooldrink', '', 35), ('Milkshake', 'Chocolate, vanilla or strawberry.', 45)])],
         note='Spicy dishes can be made mild — just ask in your order notes.', link=('Order now', '/order')),
])

t.page('order', 'Order', [
    c_hero('Order online', 'Delivery or collection — pay online, by card or cash on delivery.', box),
    sig(shop(t, 'order', 'shop', 'Order now', [
        ('Double smash burger', 119, None, 'smash'), ('Classic cheeseburger', 95, None, 'cheeseburger'), ('Peri-peri chicken wrap', 89, None, 'wrap'),
        ('Chicken curry & naan', 109, None, 'curry'), ('Chicken caesar salad', 85, None, 'salad'), ('Fried chicken box', 99, None, 'chicken'),
        ('Chips', 30, None, 'fries'), ('Family deal', 399, None, 'family')], limit='all'), layout='grid'),
    text('notes', 'Good to know', 'Delivery 25–35 minutes, collection in about 15. Add notes for allergies or to make a dish mild.'),
])

t.page('deals', 'Deals', [
    c_hero('Deals', 'Feed the family, feed the office, feed yourself for less.', family, ('Family deal', 'Lunch combo', 'Office order')),
    offers(t, 'deals', 'deals', 'This week’s deals', [
        ('Family deal', ['4 burgers', '4 chips', '2 L cooldrink'], 399, True, 'Add to order', '/order'),
        ('Lunch combo', ['Any wrap or burger', 'Chips', 'A cooldrink'], 119, False, 'Add to order', '/order'),
        ('Office order', ['10+ meals', 'Free delivery within 5 km', 'Invoice for your company'], 0, False, 'Ask us', '/find-us')],
           intro='Family deal every day after 16:00. Lunch combo 11:00–15:00 on weekdays.'),
])

t.page('delivery', 'Delivery', [
    c_hero('Delivery', 'Up to 8 km from Broadway, in 25–35 minutes.', packing, ('Burgers', 'Curries')),
    sig(where(t, 'delivery', 'Where we deliver', 'Enter your address at checkout to see your fee.',
              ['Durban North', 'Glenashley', 'La Lucia', 'Broadway', 'Umhlanga', 'Morningside', 'Greenwood Park'],
              note='Up to 5 km: R25 · 5–8 km: R40 · free over R350 within 5 km.')),
    text('pay', 'Paying', 'Pay online with card, Instant EFT or SnapScan — or pay the driver by card or cash.'),
])

t.page('about', 'About', [
    c_hero('About Bite Box', 'A small kitchen on Broadway, cooking to order since 2020.', kitchen_c),
    statement('story', 'Our story', 'We started in lockdown with one grill, one bike and a family curry recipe. Now there are six of us, four bikes and a burger people drive across town for — but every order is still cooked when you place it.',
              signature='Yusuf & Ama, owners'),
    sig(gallery('food', 'The food', [smash, cheese, wrap, curries, bowl_c, pasta]), layout='editorial', kicker='Gallery'),
])

t.page('find-us', 'Find us', [
    c_hero('Find us', 'Broadway, Durban North — collect in about 15 minutes.', counter),
    reach(t, 'find-us', 'Contact', 'WhatsApp orders welcome.', 'Broadway, Durban North, KwaZulu-Natal', '031 000 0335', '076 000 0335'),
    open_hours(t, 'find-us', [('11:00', '22:00')] * 7),
    directions('Directions', 'On Broadway, next to the petrol station'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Delivery, payment, allergies and collection.', fries),
    faq('faq', 'Questions', [
        ('How long does delivery take?', 'Usually 25–35 minutes; longer on Friday nights.'), ('Can I pay cash?', 'Yes — cash or card on delivery.'),
        ('Do you have vegetarian options?', 'Yes — the falafel wrap, veg curry and salads.'), ('Is the food halaal?', 'Ask us about each dish — we’ll tell you honestly.'),
        ('What’s the minimum order?', 'R80 for delivery; none for collection.'), ('Can you make it mild?', 'Yes — add a note to your order.')]),
])
menu_items(t, [('Menu', 'menu'), ('Order', 'order'), ('Deals', 'deals'), ('Delivery', 'delivery'), ('About', 'about'), ('Find us', 'find-us')])
footer_links(t, [('Menu', 'menu'), ('FAQs', 'faqs'), ('Find us', 'find-us')])
t.write()

if __name__ == '__main__':
    write_slots()
