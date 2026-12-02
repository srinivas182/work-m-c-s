"""Spaza & grocery — Signature (Sprint 50): corner shop, fresh produce market, wholesale & bulk.

Judged against the grocery leaders' patterns (Checkers Sixty60 and Pick n Pay asap: specials first, delivery promise in
the first screen, categories as big tiles; ThemeForest's Grogin and Bacola: dense product grids). Three looks, each its
own: a corner shop in raspberry and sunshine yellow opening on a block of colour beside the shopkeeper (Friendly type,
modern minimal); a fresh produce market in leaf green and tomato with the photo running to the edge (Bakehouse type, the
Luxury ground); and a wholesaler in royal blue and orange with huge words across the warehouse (Office type, the Bold
ground).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Corner shop — Signature panel ─────────────────────────
t = T('spaza-grocery', 'spaza-corner-shop', 'Corner shop', 1,
      'Signature panel: a corner shop — the shopkeeper beside a block of colour, what’s always in stock, this week’s '
      'specials, airtime and electricity, WhatsApp orders and delivery round the block.',
      '#BE185D', '#FACC15', 'friendly', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Bread, milk, airtime, electricity and the groceries you run out of — open early, open late, in Zola, Soweto.'
t.button = ('WhatsApp an order', '/order')
t.sample('Mama Zodwa’s Shop', 'Zola')
t.footer_contact = dict(address='1245 Ntshona Street, Zola, Soweto', phone='011 000 0031', whatsapp='071 000 0031',
                        email='orders@mamazodwas.co.za', hours='Every day 06:00–21:00')
hero_img = t.img('hero', 'Our shopkeeper resting his chin on the counter', 'A friendly face at the counter (portrait)', 'young man small shop counter africa', 'store')
owners = t.img('owners', 'The two shopkeepers smiling behind the counter', 'The people behind the counter (landscape)', 'happy store owners aprons grocery', 'users')
door = t.img('door', 'Our second shopkeeper arranging stock', 'Arranging the shelves (landscape)', 'shopkeeper organizing products store', 'clock')
stall = t.img('stall', 'A shopkeeper sitting by the fan in the shop', 'A quiet afternoon (portrait)', 'street vendor traditional attire fan', 'store')
sweets = t.img('sweets', 'Jars of sweets and snacks on the counter', 'The sweets counter (portrait)', 'street vendor candy jars', 'store')
shopkeeper = t.img('shopkeeper', 'The shopkeeper among the stock', 'The shopkeeper (portrait)', 'man market stall abuja', 'user')
fridge = t.img('fridge', 'Sitting by the cold-drinks fridge', 'Cold drinks (portrait)', 'man shop refrigerated display', 'store')
veg = t.img('veg', 'Fresh vegetables in a box', 'Fresh vegetables (landscape)', 'fresh vegetables cardboard box', 'carrot')
basics = t.img('basics', 'Corn, beans, peppers and tomatoes', 'Fresh basics (landscape)', 'fresh vegetables corn peppers', 'carrot')
groceries = t.img('groceries', 'Fresh carrots and greens', 'Greens and carrots (portrait)', 'fresh vegetables carrots greens market', 'carrot')

t.page('home', 'Home', [
    promo('promo', 'Fresh bread and milk in by 06:00 every morning — order on WhatsApp and we’ll put yours aside.', 'Order now', '/order'),
    sig(hero('panel', 'Everything you run out of, around the corner.', 'Bread, milk, airtime, electricity and the groceries you need tonight — open from six till nine, every day, with delivery round the block.',
             ('WhatsApp an order', '/order'), ('What we stock', '/stock'), [hero_img], facts=('Open 06:00–21:00 daily', 'Airtime & electricity', 'Delivery round the block')),
        kicker='Corner shop · Zola, Soweto'),
    sig(features('counter', 'At the counter', [('clock', 'Open early, open late', 'From 06:00 to 21:00, every day.'), ('phone', 'Airtime & data', 'All networks.'),
                                               ('home', 'Prepaid electricity', 'Bring your meter number.'), ('message', 'WhatsApp orders', 'Send your list; we pack it.'),
                                               ('truck', 'Delivery round the block', 'Free within 1 km.'), ('wallet', 'Pay your way', 'Cash, card or SnapScan.')]),
        layout='numbered', kicker='Services'),
    sig(shop(t, 'home', 'specials', 'This week’s specials', [
        ('Veg pack for a family stew', 45, 55, 'veg'), ('Carrots & greens bundle', 35, None, 'groceries'),
        ('Mealies, peppers & tomatoes', 40, None, 'basics'), ('Sweets mix', 15, None, 'sweets')],
        intro='Prices valid this week, while stock lasts.'), layout='shelf', kicker='Specials', linkLabel='Everything we stock', linkHref='/stock'),
    statement('promise', 'Our promise', 'If we haven’t got it, we’ll get it — usually by tomorrow. And if you’re short at month-end, come and talk to us.',
              link=('About the shop', '/about')),
    cards(t, 'home', 'stock', 'Always in stock', 'The things you need most', [
        ('Bread & milk', 'In fresh every morning by 06:00.', fridge, 0, '/stock'),
        ('Fresh veg', 'Tomatoes, onions, potatoes and greens.', basics, 0, '/fresh'),
        ('Snacks & cold drinks', 'From the fridge, for the walk home.', sweets, 0, '/stock'),
    ]),
    sig(image_text('order', 'Order on WhatsApp, collect or we deliver', 'Send your list on WhatsApp — we’ll pack it, tell you the total and have it ready in fifteen minutes. Within a kilometre, our son brings it to your door for free.', owners, side='left',
                   button=('WhatsApp an order', '/order')),
        layout='overlap', kicker='WhatsApp', image2=stall['src'], image2Alt=stall['alt']),
    sig(said(t, 'home', 'Neighbours say', [('I send my list on the way home from work and it’s ready when I get off the taxi.', 'Nomsa K.', 'Neighbour', 5),
                                           ('Electricity at 20:30 on a Sunday — Mama Zodwa saved us.', 'Thabo M.', 'Neighbour', 5),
                                           ('Best kota bread in Zola, warm at six.', 'Sipho D.', 'Every morning', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do you deliver?', 'Free within a kilometre; R15 further in Zola.'),
                                 ('Can I pay by card?', 'Yes — card, cash or SnapScan.'),
                                 ('Do you sell electricity on Sundays?', 'Yes, every day until 21:00.')]),
        layout='split', kicker='Good to know', intro='Delivery, payment and hours.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('06:00', '21:00')] * 7, note='Open every day, including public holidays.'), layout='visit', kicker='Visit us', heading='On Ntshona Street, opposite the school',
        image=shopkeeper['src'], imageAlt=shopkeeper['alt'], linkLabel='Get directions', linkHref='/about'),
], seo_title='Corner shop in Zola, Soweto — groceries, airtime, electricity and WhatsApp orders', seo_description='Bread, milk, groceries, airtime and electricity, open 06:00 to 21:00 every day. Order on WhatsApp; free delivery within 1 km.')
t.sb('home', 'promise', signature='Zodwa Khumalo')
t.sb('home', 'hours', address='1245 Ntshona Street\nZola, Soweto')


def sp_hero(heading, text, photo, button=('WhatsApp an order', '/order')):
    return sig(hero('panel', heading, text, button, images=[photo], facts=('Open 06:00–21:00 daily', 'Airtime & electricity', 'Delivery round the block')), kicker='Mama Zodwa’s Shop')


t.page('stock', 'What we stock', [
    sp_hero('What we stock', 'Bread, milk, staples, cold drinks, household basics — and anything else you ask for.', fridge),
    priced(t, 'stock', 'stock', 'Everyday prices', [('White bread', 'Loaf', '', 20), ('Milk', '2 L', '', 34), ('Maize meal', '5 kg', '', 65),
                                                    ('Sugar', '2.5 kg', '', 52), ('Cooking oil', '2 L', '', 69), ('Paraffin', '1 L', '', 28)],
           note='Prices change with our suppliers; ask in the shop.'),
    text('special', 'Special orders', 'If we don’t stock it, ask — we go to the cash-and-carry every Tuesday and Friday, and most special orders are on the shelf the next day.'),
])

t.page('fresh', 'Fresh veg', [
    sp_hero('Fresh veg', 'Tomatoes, onions, potatoes, spinach and fruit — in from the market twice a week.', basics),
    priced(t, 'fresh', 'veg', 'Fresh this week', [('Tomatoes', '1 kg', '', 22), ('Onions', '2 kg bag', '', 35), ('Potatoes', '2 kg bag', '', 39),
                                                 ('Spinach', 'Bunch', '', 15), ('Bananas', '1 kg', '', 24), ('Veg pack', 'For a family stew', '', 45)]),
    gallery('fresh', 'In the shop', [veg, groceries, basics, stall]),
])

t.page('services', 'Airtime & services', [
    sp_hero('Airtime, data & electricity', 'All networks, prepaid electricity and bill payments at the counter.', owners),
    features('services', 'At the counter', [('phone', 'Airtime & data', 'All networks, any amount.'), ('home', 'Electricity', 'Eskom and City Power.'),
                                            ('wallet', 'Bill payments', 'DStv, accounts and more.'), ('message', 'Lotto', 'Tickets until 20:30.')]),
    text('hours', 'Service hours', 'Airtime and electricity are available every hour the shop is open. Bring your meter number or show it on your phone.'),
])

t.page('about', 'About the shop', [
    sp_hero('About the shop', 'A family shop on Ntshona Street since 2009.', shopkeeper),
    statement('story', 'Our story', 'I opened the shop in our front room with bread, milk and paraffin. Now we have a proper shop on the corner, my son does the deliveries, and the neighbours’ children who bought sweets from me now bring their own children.',
              signature='Zodwa Khumalo'),
    gallery('shop', 'The shop', [hero_img, door, sweets, fridge]),
])

t.page('faqs', 'FAQs', [
    sp_hero('FAQs', 'Delivery, payment, hours and special orders.', door),
    faq('faq', 'Questions', [('Do you deliver?', 'Free within 1 km.'), ('How do I pay?', 'Cash, card or SnapScan.'), ('Do you open on public holidays?', 'Every day of the year.'),
                             ('Can I order something special?', 'Yes — usually on the shelf the next day.'), ('Do you sell on credit?', 'Ask us at the counter.'),
                             ('Do you sell electricity?', 'Yes — Eskom and City Power.')]),
])

t.page('order', 'Order', [
    quote('WhatsApp us your list', 'We’ll confirm the total and when it’s ready.', ['Collect', 'Deliver nearby'],
          questions=[('Your list', 'long', [], True), ('Your street', 'short', [], False)], details='Anything else?', submit='Send my order'),
    reach(t, 'order', 'Contact the shop', 'WhatsApp is quickest.', '1245 Ntshona Street, Zola, Soweto', '071 000 0031'),
    directions('Find us', 'Opposite the primary school'),
], menu=False)
t.page('specials', 'Specials', [
    sp_hero('This week’s specials', 'Month-end deals on the things you buy most.', veg),
    sig(shop(t, 'specials', 'specials', 'Specials', [
        ('Veg pack for a family stew', 45, 55, 'veg'), ('Carrots & greens bundle', 35, None, 'groceries'),
        ('Mealies, peppers & tomatoes', 40, None, 'basics'), ('Sweets mix', 15, None, 'sweets')], limit='up-to-12'), layout='feature', kicker='Shop'),
])
menu_items(t, [('What we stock', 'stock'), ('Specials', 'specials'), ('Fresh veg', 'fresh'), ('Airtime & services', 'services'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Specials', 'specials'), ('Order', 'order')])
t.write()

# ───────────────────────── Fresh produce market — Signature bleed ─────────────────────────
t = T('spaza-grocery', 'grocery-fresh-market', 'Fresh produce market', 2,
      'Signature bleed: a fresh produce market — the stalls running to the edge of the screen, what’s in season, veg '
      'boxes delivered, bulk for restaurants and spaza shops, and market days.',
      '#2F7D32', '#E4572E', 'bakehouse', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Fruit and vegetables straight from KwaZulu-Natal farms, sold at the market and delivered in boxes across Pietermaritzburg.'
t.button = ('Order a veg box', '/boxes')
t.sample('Green Valley Fresh Market', 'Pietermaritzburg')
t.footer_contact = dict(address='Market Square, 12 Boshoff Street, Pietermaritzburg', phone='033 000 0032', whatsapp='071 000 0032',
                        email='boxes@greenvalleyfresh.co.za', hours='Tue–Sat 06:00–16:00\nSun 07:00–12:00')
hero_img = t.img('hero', 'A customer choosing oranges at the fruit stall', 'The fruit stall (portrait)', 'woman selecting oranges market stall', 'apple')
peanuts = t.img('peanuts', 'Traders selling fruit and peanuts', 'Market traders (portrait)', 'street market africa fruit peanuts', 'store')
umbrellas = t.img('umbrellas', 'Produce under colourful umbrellas', 'Under the umbrellas (landscape)', 'market fresh produce umbrellas africa', 'store')
tomatoes = t.img('tomatoes', 'Fresh tomatoes at a street stall', 'Tomatoes (landscape)', 'street market tomatoes vendors', 'apple')
busy = t.img('busy', 'A busy morning at the market', 'Market morning (landscape)', 'bustling african market produce', 'users')
traders = t.img('traders', 'Traders in bright dresses selling produce', 'The traders (portrait)', 'african market vendors traditional attire produce', 'users')
crowd = t.img('crowd', 'A fruit trader with a crowd behind', 'A fruit trader (portrait)', 'african market fruit vendor crowd', 'apple')
stalls = t.img('stalls', 'Rows of stalls under umbrellas', 'The stalls (landscape)', 'african market merchants umbrellas', 'store')
ilorin = t.img('ilorin', 'A colourful produce stall', 'A produce stall (portrait)', 'colorful market produce nigeria', 'apple')
fruit = t.img('fruit', 'Baskets of fruit at an outdoor stall', 'Fruit display (landscape)', 'colorful fruit outdoor market baskets', 'apple')
onions = t.img('onions', 'A boy with a basket beside sacks of onions', 'Onions by the sack (portrait)', 'boy basket onions market', 'apple')
delivery = t.img('delivery', 'Delivering a box of vegetables', 'A veg box delivered (landscape)', 'man carrying box vegetables delivery', 'truck')
crate = t.img('crate', 'A wooden crate of fresh vegetables', 'A veg box (landscape)', 'fresh vegetables wooden crate', 'package')
carrots = t.img('carrots', 'A pile of orange and yellow carrots', 'Carrots (landscape)', 'carrots market pile', 'carrot')

t.page('home', 'Home', [
    promo('promo', 'Avocado season: a tray of eight for R60 this week only.', 'Order a box', '/boxes'),
    sig(hero('bleed', 'Picked this week. Sold this morning.', 'Fruit and vegetables straight from KwaZulu-Natal farms — at the market from 06:00, or in a box at your door on Friday.',
             ('Order a veg box', '/boxes'), ('What’s in season', '/season'), [hero_img], facts=('Market open from 06:00', 'Veg boxes delivered on Friday', 'Bulk prices for restaurants')),
        kicker='Fresh produce · Pietermaritzburg'),
    marquee('season', ['Avocados', 'Mangoes', 'Litchis', 'Butternut', 'Spinach', 'Sweet potatoes', 'Green mealies']),
    sig(offers(t, 'home', 'boxes', 'Veg boxes', [
        ('Small box', ['Feeds two for a week', '8 kinds of veg & fruit'], 220, False, 'Order', '/boxes'),
        ('Family box', ['Feeds four for a week', '12 kinds of veg & fruit'], 360, True, 'Order', '/boxes'),
        ('Fruit box', ['Seasonal fruit for the week', 'For the lunchboxes'], 240, False, 'Order', '/boxes'),
    ], intro='Order by Wednesday 18:00 for Friday delivery in Pietermaritzburg.')),
    statement('promise', 'Our promise', 'Everything in your box was on a farm less than a week ago. If anything isn’t right, send us a photo and we’ll replace it in the next box.',
              link=('Our farmers', '/about')),
    cards(t, 'home', 'ways', 'Ways to buy', 'At the market, at your door, or by the crate', [
        ('Market days', 'Tuesday to Sunday from 06:00.', umbrellas, 0, '/market'),
        ('Veg boxes', 'Delivered every Friday.', crate, 220, '/boxes'),
        ('Bulk & trade', 'For restaurants, caterers and spaza shops.', onions, 0, '/bulk'),
    ]),
    sig(image_text('farmers', 'From twelve farms, not a warehouse', 'We buy from twelve small farms within 100 km — the Mkhizes’ avocados in Richmond, Mr Ndlovu’s spinach in Edendale, Mrs Pillay’s chillies in Camperdown. You’ll find their names on the board at the stall.', traders, side='left',
                   button=('Meet our farmers', '/about')),
        layout='overlap', kicker='The farmers', image2=carrots['src'], image2Alt=carrots['alt']),
    steps('box', 'How the boxes work', [('Order', 'By Wednesday 18:00.'), ('We pack', 'Thursday afternoon, from that week’s harvest.'),
                                        ('Delivered', 'Friday, between 08:00 and 14:00.'), ('Skip or pause', 'Any week, on WhatsApp.')]),
    sig(said(t, 'home', 'Customers say', [('The tomatoes taste like the ones my grandmother grew.', 'Gugu N.', 'Family box', 5),
                                          ('Our restaurant’s produce bill dropped by a third — and it’s better.', 'Chef Vusi', 'Bulk customer', 5),
                                          ('Friday box, Sunday lunch sorted.', 'The Naidoos', 'Every week', 5)]), layout='band', kicker='Reviews'),
    sig(gallery('market', 'Market mornings', [busy, tomatoes, fruit, crowd, stalls, ilorin]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [('Where do you deliver?', 'Pietermaritzburg, Hilton and Howick.'), ('Can I change what’s in my box?', 'Swap up to three items on WhatsApp.'),
                                 ('Do you sell in bulk?', 'Yes — crates and bags at trade prices.')]),
        layout='split', kicker='Good to know', intro='Delivery, swaps and bulk.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Fresh produce market in Pietermaritzburg — veg boxes and bulk fruit and vegetables', seo_description='Fruit and vegetables from KwaZulu-Natal farms: market days from 06:00, veg boxes delivered every Friday, and bulk prices for restaurants.')
t.sb('home', 'promise', signature='Sanele Mkhize, Green Valley')


def fm_hero(heading, text, photo, button=('Order a veg box', '/boxes')):
    return sig(hero('bleed', heading, text, button, images=[photo], facts=('Market open from 06:00', 'Veg boxes delivered on Friday', 'Bulk prices for restaurants')), kicker='Green Valley Fresh Market')


t.page('boxes', 'Veg boxes', [
    fm_hero('Veg boxes', 'This week’s harvest, packed on Thursday, at your door on Friday.', crate),
    offers(t, 'boxes', 'boxes', 'Choose a box', [('Small box', ['Feeds two', '8 kinds'], 220, False, 'Order', '/order'),
                                                 ('Family box', ['Feeds four', '12 kinds'], 360, True, 'Order', '/order'),
                                                 ('Fruit box', ['Seasonal fruit'], 240, False, 'Order', '/order')]),
    text('inbox', 'What’s in this week’s family box', 'Tomatoes, onions, potatoes, butternut, spinach, carrots, green peppers, cabbage, avocados, bananas, oranges and a surprise from the farm. Swap up to three items on WhatsApp by Wednesday.'),
])

t.page('season', 'In season', [
    fm_hero('What’s in season', 'December in KwaZulu-Natal: litchis, mangoes, green mealies and avocados.', fruit),
    priced(t, 'season', 'prices', 'This week’s prices', [('Avocados', 'Tray of 8', '', 60), ('Mangoes', 'Each', '', 12), ('Litchis', '1 kg', '', 75),
                                                        ('Green mealies', '5 cobs', '', 35), ('Tomatoes', '1 kg', '', 22), ('Spinach', 'Bunch', '', 15)]),
    gallery('season', 'At the stall', [tomatoes, carrots, fruit, ilorin]),
])

t.page('market', 'Market days', [
    fm_hero('Market days', 'Tuesday to Sunday on Market Square, from 06:00.', umbrellas),
    open_hours(t, 'market', [('', ''), ('06:00', '16:00'), ('06:00', '16:00'), ('06:00', '16:00'), ('06:00', '16:00'), ('06:00', '16:00'), ('07:00', '12:00')]),
    text('early', 'Come early', 'The best of the day — litchis, avocados, fresh herbs — is usually gone by 09:00. Bring a bag; we sell sturdy market bags for R20 at the till.'),
    directions('Find us', 'Market Square, behind the taxi rank'),
])

t.page('bulk', 'Bulk & trade', [
    fm_hero('Bulk & trade', 'Crates and bags at trade prices for restaurants, caterers and spaza shops.', onions, ('Open a trade account', '/order')),
    priced(t, 'bulk', 'trade', 'Trade prices', [('Potatoes', '10 kg pocket', '', 95), ('Onions', '10 kg pocket', '', 110), ('Tomatoes', '8 kg crate', '', 140),
                                               ('Cabbage', 'Bag of 10', '', 120), ('Butternut', '10 kg', '', 90), ('Spinach', '10 bunches', '', 110)]),
    text('account', 'Trade accounts', 'Restaurants and shops can order by 16:00 for delivery the next morning, and pay weekly by EFT. WhatsApp us your business name to open an account.'),
])

t.page('about', 'Our farmers', [
    fm_hero('Our farmers', 'Twelve farms within 100 km of Pietermaritzburg.', traders),
    statement('story', 'Our story', 'My father sold vegetables from a bakkie on this square in 1994. We still buy from some of the same families — and now we deliver their harvest to two thousand homes a week.',
              signature='Sanele Mkhize'),
    gallery('farms', 'The market', [peanuts, busy, stalls, crowd]),
])

t.page('faqs', 'FAQs', [
    fm_hero('FAQs', 'Boxes, delivery, swaps and bulk orders.', delivery),
    faq('faq', 'Questions', [('Where do you deliver?', 'Pietermaritzburg, Hilton and Howick.'), ('When do orders close?', 'Wednesday 18:00.'),
                             ('Can I pause my box?', 'Any week, on WhatsApp.'), ('How do I pay?', 'Card, EFT or cash on delivery.'),
                             ('Is it organic?', 'Some farms are; all are spray-free in the last two weeks before harvest.'), ('Do you take card at the market?', 'Yes.')]),
])

t.page('order', 'Order', [
    quote('Order a box', 'Choose your box — we’ll confirm on WhatsApp.', ['Small box', 'Family box', 'Fruit box', 'Bulk order'],
          questions=[('Your suburb', 'short', [], True), ('Every week?', 'yesno', [], False)], submit='Order'),
    reach(t, 'order', 'Contact the market', 'WhatsApp is quickest.', 'Market Square, 12 Boshoff Street, Pietermaritzburg', '071 000 0032'),
], menu=False)
menu_items(t, [('Veg boxes', 'boxes'), ('In season', 'season'), ('Market days', 'market'), ('Bulk & trade', 'bulk'), ('Our farmers', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Veg boxes', 'boxes'), ('Order', 'order')])
t.write()

# ───────────────────────── Wholesale & bulk — Signature impact ─────────────────────────
t = T('spaza-grocery', 'grocery-wholesale', 'Wholesale & bulk', 3,
      'Signature impact: a cash-and-carry wholesaler — huge words across the warehouse with the delivery promise, '
      'trade prices, spaza and stokvel packs, trade accounts, delivery runs and an order form.',
      '#1D4ED8', '#F97316', 'office', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Cash-and-carry and delivered wholesale groceries for spaza shops, stokvels, schools and caterers across Limpopo.'
t.button = ('Open a trade account', '/accounts')
t.sample('Ikhaya Wholesale', 'Polokwane')
t.footer_contact = dict(address='22 Nikkel Street, Superbia, Polokwane', phone='015 000 0033', whatsapp='071 000 0033',
                        email='trade@ikhayawholesale.co.za', hours='Mon–Fri 06:30–17:00\nSat 06:30–13:00')
hero_img = t.img('hero', 'Looking down an aisle of stocked racking', 'The warehouse floor (landscape)', 'warehouse aisle overhead', 'warehouse')
aisle = t.img('aisle', 'A long aisle of stocked racking', 'The aisles (portrait)', 'warehouse aisle shelves boxes', 'warehouse')
overhead = t.img('overhead', 'The team planning the day’s runs among the pallets', 'Planning the runs (landscape)', 'team warehouse pallets', 'warehouse')
forklift = t.img('forklift', 'Staff discussing an order beside a forklift', 'On the floor (landscape)', 'workers warehouse forklift above', 'truck')
tablet = t.img('tablet', 'Our manager checking stock on a tablet', 'Stock control (portrait)', 'woman warehouse tablet', 'clipboard')
customer = t.img('customer', 'A spaza owner who buys from us weekly', 'A customer (portrait)', 'local shopkeeper abuja market', 'store')
partners = t.img('partners', 'Two shop owners stocking up', 'Shop owners (landscape)', 'two men aprons grocery store', 'users')
jack = t.img('jack', 'Moving a pallet of boxes', 'Moving stock (landscape)', 'warehouse pallet jack boxes', 'truck')
produce = t.img('produce', 'Crates of vegetables ready for trade customers', 'Produce in crates (landscape)', 'plastic crates vegetables field', 'package')
fresh = t.img('fresh', 'Fresh vegetables for resale', 'Fresh produce (portrait)', 'market fresh vegetables shoppers', 'apple')

t.page('home', 'Home', [
    promo('promo', 'Stokvel season: pre-order December hampers by 15 November and lock in today’s prices.', 'Stokvel packs', '/stokvel'),
    sig(hero('impact', 'Stock up. Save more.', 'Groceries, cold drinks and household goods at wholesale prices — cash-and-carry in Polokwane, or delivered to your shop on our weekly runs.',
             ('Open a trade account', '/accounts'), ('See trade prices', '/prices'), [hero_img], facts=('Free delivery over R5,000', 'Next-day runs across Limpopo', '30-day trade accounts')),
        kicker='Cash & carry · Polokwane'),
    sig(priced(t, 'home', 'prices', 'Trade prices this week', [
        ('Maize meal', '10 × 5 kg', 'bale', 579), ('Sugar', '10 × 2.5 kg', 'bale', 469), ('Cooking oil', '6 × 2 L', 'case', 379),
        ('Cold drinks', '24 × 440 ml', 'case', 189), ('Bread flour', '10 × 2.5 kg', 'bale', 389), ('Rice', '10 × 2 kg', 'bale', 399)],
        intro='Prices exclude VAT and change weekly; trade customers see live prices on WhatsApp.'), layout='columns', kicker='Prices'),
    cards(t, 'home', 'customers', 'Who we serve', 'Built for people who buy by the bale', [
        ('Spaza & corner shops', 'Weekly runs, credit terms and small minimums.', customer, 0, '/spaza'),
        ('Stokvels & groups', 'Year-end hampers, packed per member.', partners, 0, '/stokvel'),
        ('Schools, caterers & NGOs', 'Feeding-scheme and kitchen supplies.', produce, 0, '/accounts'),
    ]),
    sig(features('why', 'Why trade with us', [('truck', 'Delivered next day', 'Order by 14:00, on your door tomorrow.'), ('wallet', '30-day accounts', 'For registered businesses.'),
                                              ('check', 'Full cases, fair splits', 'Mixed cases for small shops.')]), layout='numbered', kicker='Good to know'),
    sig(image_text('runs', 'Our delivery runs', 'Five trucks cover Limpopo every week — Seshego and Mankweng daily, Tzaneen and Lebowakgomo on Tuesdays and Thursdays, Giyani on Fridays. Order by 14:00 the day before.', overhead, side='left',
                   button=('See the run schedule', '/delivery')),
        layout='overlap', kicker='Delivery', image2=jack['src'], image2Alt=jack['alt']),
    steps('account', 'Opening a trade account', [('Apply', 'Your shop’s name and an ID or CIPC number.'), ('Approved', 'Within a day.'),
                                                 ('Order', 'WhatsApp, phone or in store.'), ('Pay', 'Cash, EFT or on 30-day terms.')]),
    statement('promise', 'Our promise', 'We stand behind the small shop. Our prices are the same whether you buy one bale or a truckload — and our team will help you plan your stock for month-end.',
              link=('About us', '/about')),
    sig(said(t, 'home', 'Shop owners say', [('Since they started delivering to Mankweng I don’t close the shop on Mondays.', 'Mr Mabunda', 'Spaza owner', 5),
                                            ('Our stokvel’s hampers were packed per member, with names on. Brilliant.', 'Mma Ledwaba', 'Stokvel chair', 5),
                                            ('The 30-day account helped us grow from one shop to two.', 'Precious R.', 'Two shops in Seshego', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Is there a minimum order?', 'R1,500 for delivery; none in store.'), ('Can I mix a case?', 'Yes — mixed cases for small shops.'),
                                 ('Do I need a business to buy?', 'No — anyone can buy cash-and-carry; accounts are for businesses.')]),
        layout='split', kicker='Good to know', intro='Minimums, mixed cases and accounts.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('apply', 'Open your trade account today.', 'Approved within a day.', 'Open a trade account', '/accounts'),
        layout='photo', kicker='Trade', image=aisle['src'], imageAlt=aisle['alt']),
], seo_title='Wholesale groceries in Polokwane — cash-and-carry, delivery and trade accounts', seo_description='Wholesale groceries and household goods for spaza shops, stokvels and caterers, with next-day delivery across Limpopo and 30-day trade accounts.')
t.sb('home', 'promise', signature='David Maluleke, managing director')


def ws_hero(heading, text, photo, button=('Open a trade account', '/accounts')):
    return sig(hero('impact', heading, text, button, images=[photo], facts=('Free delivery over R5,000', 'Next-day runs across Limpopo', '30-day trade accounts')), kicker='Ikhaya Wholesale')


t.page('prices', 'Trade prices', [
    ws_hero('Trade prices', 'Updated every Monday — live prices on WhatsApp for account holders.', aisle),
    priced(t, 'prices', 'staples', 'Staples', [('Maize meal', '10 × 5 kg', 'bale', 579), ('Sugar', '10 × 2.5 kg', 'bale', 469), ('Rice', '10 × 2 kg', 'bale', 399),
                                              ('Cooking oil', '6 × 2 L', 'case', 379), ('Bread flour', '10 × 2.5 kg', 'bale', 389), ('Samp', '10 × 2 kg', 'bale', 289)]),
    priced(t, 'prices', 'drinks', 'Drinks & household', [('Cold drinks', '24 × 440 ml', 'case', 189), ('Juice', '6 × 2 L', 'case', 165), ('Washing powder', '6 × 2 kg', 'case', 459),
                                                        ('Bath soap', '48 bars', 'case', 299), ('Candles', '10 packs', 'case', 189), ('Matches', '100 boxes', 'case', 79)]),
])

t.page('spaza', 'For spaza shops', [
    ws_hero('For spaza & corner shops', 'Weekly delivery runs, mixed cases and help with your month-end stock.', customer),
    features('help', 'How we help small shops', [('truck', 'Weekly runs', 'Your area, the same day each week.'), ('check', 'Mixed cases', 'Buy what sells in your shop.'),
                                                 ('wallet', 'Credit terms', 'After three months of trading.'), ('message', 'Stock advice', 'What sells at month-end and mid-month.')]),
    text('starter', 'Starter packs for new shops', 'Opening a spaza? Our starter pack has the 60 lines that sell in most neighbourhoods, in the right quantities for your first month — with a stock list you can reorder from on WhatsApp.'),
])

t.page('stokvel', 'Stokvel packs', [
    ws_hero('Stokvel & group packs', 'December hampers packed per member, delivered on the day you choose.', partners),
    offers(t, 'stokvel', 'packs', 'Popular hampers', [('Basic hamper', ['Maize meal, rice, sugar, oil', 'For a family of four'], 850, False, 'Pre-order', '/order'),
                                                     ('Family hamper', ['Staples, tins & cleaning', 'Packed per member'], 1450, True, 'Pre-order', '/order'),
                                                     ('Festive hamper', ['Everything in Family', 'Plus drinks & treats'], 2100, False, 'Pre-order', '/order')]),
    text('how', 'How stokvel orders work', 'Send your member list and hamper choice by 15 November. We hold that day’s prices, pack each member’s hamper with their name on it and deliver on your chosen day in December.'),
])

t.page('delivery', 'Delivery runs', [
    ws_hero('Delivery runs', 'Five trucks, every week, across Limpopo.', overhead),
    steps('runs', 'The weekly schedule', [('Daily', 'Polokwane, Seshego and Mankweng.'), ('Tuesday & Thursday', 'Tzaneen and Lebowakgomo.'),
                                          ('Wednesday', 'Mokopane and Lephalale.'), ('Friday', 'Giyani and Thohoyandou.')]),
    text('rules', 'Delivery terms', 'Order by 14:00 the day before your run. Delivery is free over R5,000, and R250 below that (minimum order R1,500).'),
])

t.page('accounts', 'Trade accounts', [
    ws_hero('Trade accounts', '30-day terms, live prices on WhatsApp and one statement a month.', tablet, ('Apply now', '/accounts')),
    quote('Apply for a trade account', 'We’ll call you within a day.', ['Spaza or corner shop', 'Stokvel', 'School or NGO', 'Caterer', 'Other business'],
          questions=[('Business name', 'short', [], True), ('ID or CIPC number', 'short', [], True), ('Area', 'short', [], True)], submit='Apply'),
])

t.page('about', 'About us', [
    ws_hero('About us', 'A family wholesaler in Polokwane since 2004.', forklift),
    statement('story', 'Our story', 'My father supplied spaza shops from the back of a bakkie. Twenty years later we have a 6,000 m² warehouse, five trucks and 1,400 shops on our books — and we still answer every WhatsApp ourselves.',
              signature='David Maluleke'),
    gallery('warehouse', 'The warehouse', [hero_img, aisle, jack, fresh]),
])

t.page('faqs', 'FAQs', [
    ws_hero('FAQs', 'Minimums, delivery, accounts and payment.', jack),
    faq('faq', 'Questions', [('Is there a minimum?', 'R1,500 for delivery.'), ('Can anyone buy?', 'Yes, cash-and-carry.'), ('How do I pay?', 'Cash, card, EFT or on account.'),
                             ('Do you deliver on Saturdays?', 'Polokwane only.'), ('Can I return stock?', 'Damaged stock within 48 hours.'), ('Do you sell fresh produce?', 'Potatoes, onions and tomatoes by the pocket.')]),
])

t.page('order', 'Order', [
    quote('Send an order', 'Send your list — we confirm stock, total and delivery day.', ['Delivery', 'Collect at the warehouse', 'Stokvel pre-order'],
          questions=[('Shop or group name', 'short', [], True), ('Your list', 'long', [], True)], submit='Send my order'),
    reach(t, 'order', 'Contact the warehouse', 'WhatsApp for orders and prices.', '22 Nikkel Street, Superbia, Polokwane', '071 000 0033'),
    open_hours(t, 'order', [('06:30', '17:00')] * 5 + [('06:30', '13:00'), ('', '')]),
], menu=False)
menu_items(t, [('Trade prices', 'prices'), ('Spaza shops', 'spaza'), ('Stokvel packs', 'stokvel'), ('Delivery', 'delivery'), ('Accounts', 'accounts'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Order', 'order')])
t.write()

if __name__ == '__main__':
    write_slots()
