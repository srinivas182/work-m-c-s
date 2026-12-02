"""Sprint 42 — Food & shops, part C: fresh produce market, wholesale & bulk, corner shop (spaza).
Run: python3 food_c.py from scripts/templates."""
from lib import *

# ───────────────────────── Fresh produce market ─────────────────────────
t = T('spaza-grocery', 'grocery-fresh-market', 'Fresh produce market', 2,
      'Fresh and colourful: fruit, vegetables and the day’s specials, with order-ahead boxes and delivery.',
      '#15803D', '#F97316', 'editorial', 'soft')
t.button = ('Order a box', '/boxes')
t.sample('Green Valley Fresh', 'Polokwane')
produce = t.img('produce', 'Crates of fresh fruit and vegetables', 'Crates of fresh, colourful fruit and vegetables', 'fresh vegetables market crates', 'carrot')
stall = t.img('stall', 'Customers choosing produce', 'The stall or shop with customers choosing produce', 'fresh produce market shoppers', 'store')
box = t.img('box', 'A packed box of fruit and veg', 'A packed box of mixed fruit and vegetables', 'vegetable box delivery', 'package')
farmer = t.img('farmer', 'A farmer in the field', 'A local farmer harvesting vegetables', 'african farmer harvesting vegetables', 'sprout')
fruit = t.img('fruit', 'A pile of ripe mangoes and oranges', 'Ripe seasonal fruit on display', 'mangoes oranges fruit market', 'apple')
greens = t.img('greens', 'Bunches of spinach and herbs', 'Leafy greens and herbs', 'spinach herbs bunches market', 'leaf')
potatoes = t.img('potatoes', 'Bags of potatoes and onions', 'Bags of potatoes and onions', 'potatoes onions sacks market', 'package')
delivery = t.img('delivery', 'A box being delivered to a door', 'A fresh box being delivered to a home', 'grocery box delivery door', 'truck')
juice = t.img('juice', 'Fresh juice and smoothies', 'Fresh juices or smoothies', 'fresh fruit juice bottles', 'cup-soda')
restaurant = t.img('restaurant', 'Produce delivered to a restaurant kitchen', 'Bulk produce for a restaurant or school kitchen', 'restaurant kitchen vegetables delivery', 'utensils')

t.page('home', 'Home', [
    hero('split', 'Fresh from the farm, every morning',
         'Fruit and vegetables picked this week by local farmers — on our tables at the market, or packed in a box for your door.',
         ('Order a box', '/boxes'), ('This week’s specials', '/specials'), [produce],
         facts=('Delivery on Tuesdays and Fridays', 'Farmers within 80 km', 'Bulk prices for restaurants')),
    facts_bar('numbers', 'Fresh, local, fair', [('40+', 'local farmers'), ('2 days', 'farm to table'), ('1,500', 'boxes a month'), ('4.8★', 'customer rating')]),
    features('why', 'Why shop with us', [
        ('leaf', 'Picked this week', 'Most produce reaches us within two days of harvest.'),
        ('heart', 'Local farmers paid fairly', 'We buy direct, so more of your rand goes to the grower.'),
        ('wallet', 'Better than supermarket prices', 'Fewer middlemen means lower prices.'),
        ('package', 'Boxes to your door', 'Choose a box size and we pack the best of the week.'),
        ('truck', 'Bulk for businesses', 'Restaurants, schools and caterers get trade prices.'),
        ('check', 'Freshness promise', 'Not happy with something? We’ll replace it.'),
    ]),
    shop(t, 'home', 'specials', 'This week’s specials', [
        ('Tomatoes, 1 kg', 22, 29, 'produce'), ('Spinach, bunch', 15, None, 'greens'), ('Potatoes, 7 kg', 79, 95, 'potatoes'),
        ('Mangoes, 4 pack', 35, None, 'fruit'), ('Mixed veg box, medium', 220, 260, 'box'), ('Orange juice, 2 L', 42, None, 'juice'),
    ]),
    image_text('farmers', 'Meet the farmers', 'We work with more than forty small farmers around Limpopo. We visit their farms, agree fair prices upfront and collect twice a week, so their vegetables reach you at their best.', farmer, button=('Our farmers', '/farmers')),
    offers(t, 'home', 'boxes', 'Fresh boxes', [
        ('Small box', ['8–10 seasonal items', 'Feeds 1–2 for a week'], 150, False, 'Order', '/boxes'),
        ('Medium box', ['12–15 items', 'Feeds a family of 4'], 260, True, 'Order', '/boxes'),
        ('Large box', ['18–20 items', 'For big families'], 380, False, 'Order', '/boxes'),
    ], intro='Free delivery within 10 km on orders over R250.'),
    gallery('market', 'At the market', [stall, fruit, greens, potatoes, juice, produce]),
    steps('how', 'How boxes work', [('Choose a box', 'Small, medium or large.'), ('Pick a day', 'Tuesday or Friday.'),
                                    ('We pack it fresh', 'The morning of delivery.'), ('Delivered to you', 'Or collect at the market.')]),
    said(t, 'home', 'What customers say', [
        ('The tomatoes taste like tomatoes again. My family won’t go back to the supermarket.', 'Refilwe M.', 'Weekly medium box', 5),
        ('We buy all our restaurant veg here — better quality and better prices.', 'Chef Tshepo', 'Restaurant client', 5),
        ('Love that I can see which farm my food comes from.', 'Hannah V.', 'Market regular', 5),
    ]),
    promo('promo', 'Mango season: 4 mangoes for R35 while they last.', 'See specials', '/specials'),
    open_hours(t, 'home', [('06:00', '17:00')] * 5 + [('06:00', '14:00'), ('07:00', '12:00')]),
    cta('order', 'Fresh food at your door', 'Order a box by Monday or Thursday at 18:00.', 'Order a box', '/boxes'),
], seo_title='Fresh fruit and vegetables in Polokwane — boxes delivered', seo_description='Fresh local produce at fair prices, with fruit and veg boxes delivered on Tuesdays and Fridays.')

t.page('specials', 'Specials', [
    hero('split', 'This week’s specials', 'The freshest picks at the best prices — changes every Monday.', ('Order a box', '/boxes'), images=[fruit]),
    shop(t, 'specials', 'products', 'Specials', [
        ('Tomatoes, 1 kg', 22, 29, 'produce'), ('Spinach, bunch', 15, None, 'greens'), ('Potatoes, 7 kg', 79, 95, 'potatoes'),
        ('Mangoes, 4 pack', 35, None, 'fruit'), ('Orange juice, 2 L', 42, None, 'juice'), ('Mixed veg box', 220, 260, 'box'),
    ], limit='up-to-12'),
    text('season', 'What’s in season now', 'In summer: mangoes, litchis, tomatoes, green beans and sweetcorn. In winter: citrus, butternut, cabbage and sweet potatoes. Eating in season means better flavour and better prices.'),
], seo_title='Weekly fruit and vegetable specials', seo_description='This week’s best prices on fresh, local fruit and vegetables.')

t.page('boxes', 'Fresh boxes', [
    hero('split', 'Fresh boxes', 'A box of the week’s best, packed the morning it’s delivered.', ('Order now', '/boxes'), images=[box]),
    offers(t, 'boxes', 'boxes', 'Choose your box', [
        ('Small box', ['8–10 seasonal items', 'Feeds 1–2'], 150, False, 'Order', '/boxes'),
        ('Medium box', ['12–15 items', 'Feeds 4'], 260, True, 'Order', '/boxes'),
        ('Large box', ['18–20 items', 'Feeds 6+'], 380, False, 'Order', '/boxes'),
        ('Fruit box', ['Seasonal fruit only', 'Great for lunchboxes'], 180, False, 'Order', '/boxes'),
    ]),
    quote('Order a box', 'We confirm on WhatsApp with payment details.', ['Small box', 'Medium box', 'Large box', 'Fruit box'],
          questions=[('Delivery day', 'choice', ['Tuesday', 'Friday'], True), ('Address', 'short', '', True), ('Every week?', 'yesno', '', False)]),
    image_text('delivery', 'Delivered fresh', 'Boxes are packed the morning of delivery and reach you by 15:00. Not home? We’ll leave it with security or a neighbour.', delivery, side='left'),
], seo_title='Fruit and vegetable boxes delivered', seo_description='Small, medium, large and fruit boxes delivered on Tuesdays and Fridays.')

t.page('farmers', 'Our farmers', [
    hero('split', 'Our farmers', 'Small farms, fair prices, fresh food.', ('Order a box', '/boxes'), images=[farmer]),
    text('how', 'How we work with farmers', 'We agree prices with farmers before they plant, so they know what they’ll earn. We collect twice a week, pay within seven days and help with packaging and transport. Many of our farmers have doubled their planting since joining us.'),
    where(t, 'farmers', 'Where your food grows', 'Farms within 80 km of the market.', ['Moletjie', 'Mankweng', 'Haenertsburg', 'Tzaneen', 'Dendron']),
], seo_title='Our local farmers', seo_description='We buy direct from more than forty small farmers around Limpopo.')

t.page('trade', 'Restaurants & schools', [
    hero('split', 'Bulk produce for restaurants, schools and caterers', 'Trade prices, daily delivery and a dedicated account manager.', ('Open a trade account', '/visit'), images=[restaurant]),
    priced(t, 'trade', 'prices', 'Trade prices (sample)', [('Tomatoes, 10 kg crate', '', '', 180), ('Onions, 10 kg pocket', '', '', 95),
                                                           ('Potatoes, 10 kg', '', '', 105), ('Cabbage, each', '', '', 14)], note='Prices change weekly. Accounts get a price list every Monday.'),
    steps('how', 'How trade orders work', [('Open an account', 'Takes a day.'), ('Order by 16:00', 'On WhatsApp or email.'), ('Delivered by 08:00', 'The next morning.'), ('Pay in 14 days', 'Weekly statements.')]),
], seo_title='Bulk produce for restaurants and schools', seo_description='Trade prices and next-morning delivery for restaurants, schools and caterers.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Boxes, delivery and freshness.', ('Order a box', '/boxes')),
    faq('faq', 'FAQs', [
        ('Can I choose what goes in my box?', 'Boxes are packed with the week’s best, but tell us what you don’t like and we’ll swap it.'),
        ('Where do you deliver?', 'Within 15 km of the market; free over R250.'),
        ('How do I pay?', 'EFT, card on delivery or cash at the market.'),
        ('What if something isn’t fresh?', 'Send a photo on WhatsApp and we’ll replace it with your next order.'),
    ]),
], menu=False)

t.page('visit', 'Visit us', [
    hero('centered', 'Visit the market', 'Come early for the best choice.', ('Get directions', '/visit')),
    reach(t, 'visit', 'Contact us', 'Order on WhatsApp.', 'Corner of Rissik & Thabo Mbeki Streets, Polokwane', '015 000 0015'),
    open_hours(t, 'visit', [('06:00', '17:00')] * 5 + [('06:00', '14:00'), ('07:00', '12:00')]),
    directions('Find us', 'Next to the taxi rank'),
], seo_title='Visit the market', seo_description='Opening hours, address and directions.')
t.page('recipes', 'Cook with the season', [
    hero('split', 'Cook with the season', 'Simple ideas for what’s in your box this week.', ('Order a box', '/boxes'), images=[greens]),
    text('spinach', 'Creamed spinach in ten minutes', 'Wash and chop a bunch of spinach. Fry an onion in butter until soft, add the spinach and a pinch of salt, and stir until it wilts. Add two tablespoons of cream or a spoon of cream cheese, a grating of nutmeg and black pepper. Serve with pap and wors, or stir through pasta.'),
    text('tomato', 'Tomato and onion relish', 'Fry two sliced onions slowly until golden. Add six chopped tomatoes, a teaspoon of sugar, a little chilli and salt. Simmer for twenty minutes until thick. It keeps for a week in the fridge and goes with everything from eggs to braai meat.'),
    text('storage', 'Keeping produce fresh', 'Store tomatoes, potatoes and onions out of the fridge, away from sunlight. Wrap greens in a damp cloth in the fridge. Keep bananas away from other fruit — they make everything ripen faster. Most of your box will last a week; eat the soft fruit and greens first.'),
], seo_title='Seasonal recipes and storage tips', seo_description='Simple recipes and storage tips for the fruit and vegetables in your box.')
menu_items(t, [('Specials', 'specials'), ('Fresh boxes', 'boxes'), ('Our farmers', 'farmers'), ('For businesses', 'trade'), ('Visit', 'visit')])
footer_links(t, [('Specials', 'specials'), ('Boxes', 'boxes'), ('Recipes', 'recipes'), ('FAQs', 'faqs')])
t.write()

# ───────────────────────── Wholesale & bulk ─────────────────────────
t = T('spaza-grocery', 'grocery-wholesale', 'Wholesale & bulk', 3,
      'Practical and price-led: bulk buying for spaza owners, schools, churches and events, with deliveries and accounts.',
      '#1E40AF', '#F59E0B', 'technical', 'square')
t.button = ('Get a price list', '/order')
t.sample('Kasi Cash & Carry', 'Tembisa')
hero_img = t.img('hero', 'A warehouse with pallets of groceries', 'A warehouse floor with pallets of bulk groceries', 'warehouse pallets groceries', 'warehouse')
loading = t.img('loading', 'Stock being loaded onto a bakkie', 'Bulk stock being loaded onto a bakkie or truck', 'loading bakkie boxes warehouse', 'truck')
maize = t.img('maize', 'Bags of maize meal', 'Stacked bags of maize meal / mealie meal', 'maize meal bags stacked', 'wheat')
oil = t.img('oil', 'Cooking oil in bulk', 'Cases of cooking oil', 'cooking oil bottles bulk', 'droplets')
drinks = t.img('drinks', 'Cases of cold drinks', 'Cases of soft drinks stacked', 'soft drink cases stacked', 'cup-soda')
spaza = t.img('spaza', 'A spaza owner stocking up', 'A small shop owner with a trolley of stock', 'shop owner trolley wholesale', 'store')
counter = t.img('counter', 'Our team at the till', 'Staff at the wholesale till or counter', 'wholesale store cashier', 'smile')
rice = t.img('rice', 'Bags of rice and sugar', 'Bags of rice and sugar in bulk', 'rice sugar bags bulk', 'package')
cleaning = t.img('cleaning', 'Cleaning products on shelves', 'Bulk cleaning products and toiletries', 'cleaning products shelves bulk', 'sparkles')
event = t.img('event', 'Stock for a big event', 'Bulk food and drinks for a wedding or funeral', 'catering supplies bulk event', 'users')

PRODUCTS = [('Maize meal, 10 kg', 89, 99, 'maize'), ('Sunflower oil, 5 L', 135, 149, 'oil'), ('Rice, 10 kg', 159, None, 'rice'),
            ('Cold drinks, 24 × 300 ml', 120, 135, 'drinks'), ('Sugar, 10 kg', 185, None, 'rice'), ('Dishwashing liquid, 5 L', 75, None, 'cleaning')]

t.page('home', 'Home', [
    hero('split', 'Buy in bulk. Save every week.',
         'Wholesale prices on groceries, drinks and cleaning stock for spaza shops, schools, churches and events — delivered or collected.',
         ('Get a price list', '/order'), ('See this week’s deals', '/deals'), [hero_img],
         facts=('Open to everyone — no card needed', 'Delivery from R1,500', 'Accounts for regular buyers')),
    facts_bar('numbers', 'Wholesale made simple', [('2,000+', 'products'), ('600', 'spaza shops supplied'), ('Same day', 'delivery in Tembisa'), ('15%', 'average saving')]),
    features('why', 'Why shop owners buy here', [
        ('wallet', 'Real wholesale prices', 'Case and bag prices that leave you a margin.'),
        ('truck', 'We deliver', 'Same-day delivery in Tembisa, next day across Ekurhuleni.'),
        ('package', 'Everything in one place', 'Groceries, drinks, snacks, toiletries and cleaning.'),
        ('message', 'Order on WhatsApp', 'Send your list; we pack it and send the total.'),
        ('check', 'Accounts for regulars', '7-day accounts for shops that buy weekly.'),
        ('users', 'Events and bulk orders', 'Funerals, weddings and school functions sorted.'),
    ]),
    shop(t, 'home', 'deals', 'This week’s deals', PRODUCTS),
    image_text('spaza', 'Built for spaza owners', 'Most of our customers run small shops. Send your stock list on WhatsApp before 10:00 and we’ll deliver the same day, so you never close for a trip to town.', spaza, button=('For shops', '/shops')),
    gallery('store', 'Inside the warehouse', [hero_img, maize, oil, drinks, cleaning, counter]),
    steps('how', 'Ordering for delivery', [('Send your list', 'On WhatsApp or the order form.'), ('Get the total', 'We confirm stock and price.'),
                                           ('Pay', 'EFT, card or cash on delivery.'), ('We deliver', 'Same day in Tembisa.')]),
    said(t, 'home', 'What customers say', [
        ('Delivery saves me a whole day every week. My shop stays open.', 'Sibusiso K.', 'Spaza owner', 5),
        ('Catered my mother’s funeral for 300 people from here — fair prices and they helped plan quantities.', 'Mpho L.', 'Bulk order', 5),
        ('School feeding scheme stock, delivered on time every month.', 'School principal', 'Account customer', 5),
    ]),
    logos('brands', 'Brands we stock'),
    open_hours(t, 'home', [('07:00', '18:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    cta('order', 'Get this week’s price list', 'Sent to your WhatsApp every Monday.', 'Get a price list', '/order'),
], seo_title='Wholesale groceries and bulk buying in Tembisa', seo_description='Wholesale prices for spaza shops, schools, churches and events, with same-day delivery.')

t.page('deals', 'Deals', [
    hero('split', 'This week’s deals', 'Prices valid Monday to Sunday while stocks last.', ('Order now', '/order'), images=[maize]),
    shop(t, 'deals', 'products', 'Deals', PRODUCTS, limit='up-to-12'),
    text('note', 'Price list', 'Our full price list of more than 2,000 products is sent on WhatsApp every Monday. Prices include VAT.'),
], seo_title='Wholesale deals this week', seo_description='This week’s best bulk prices on maize meal, oil, rice, drinks and more.')

t.page('shops', 'For spaza shops', [
    hero('split', 'Stock your shop without closing it', 'Same-day delivery, 7-day accounts and stock advice.', ('Open an account', '/order'), images=[spaza]),
    steps('start', 'Getting started', [('Register your shop', 'Name, address and ID.'), ('Get our price list', 'Every Monday on WhatsApp.'),
                                       ('Order by 10:00', 'Delivered the same day.'), ('Pay weekly', 'Once you’ve bought for a month.')]),
    text('tips', 'Stock that sells', 'Our team sees what sells in hundreds of shops each week. Ask us which fast-moving lines you’re missing — bread, airtime, cold drinks and paraffin usually pay the rent.'),
    image_text('loading', 'Delivered to your door', 'Our bakkies deliver across Tembisa every afternoon, and to Ekurhuleni the next morning. Free delivery on orders over R3,000.', loading, side='left'),
], seo_title='Wholesale for spaza shops — same-day delivery', seo_description='Same-day stock delivery, weekly accounts and stock advice for spaza shops.')

t.page('bulk', 'Events & organisations', [
    hero('split', 'Funerals, weddings, schools and churches', 'We help you work out quantities and deliver everything.', ('Ask for a quote', '/order'), images=[event]),
    priced(t, 'bulk', 'guide', 'Planning guide for 100 guests', [('Rice', 'About 10 kg', '', 159), ('Maize meal', 'About 12.5 kg', '', 115),
                                                                  ('Chicken', 'About 30 kg', '', 1650), ('Cold drinks', '4 cases of 24', '', 480)], note='A guide only — we’ll quote for your menu.'),
    text('schools', 'Schools and feeding schemes', 'We supply schools, crèches and NGOs on monthly accounts, with delivery notes and tax invoices for your records.'),
], seo_title='Bulk groceries for events, schools and churches', seo_description='Quantities, quotes and delivery for funerals, weddings, schools and churches.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Buying, delivery and accounts.', ('Get a price list', '/order')),
    faq('faq', 'FAQs', [
        ('Do I need a trade card?', 'No — anyone can buy at wholesale prices.'),
        ('What’s the minimum for delivery?', 'R1,500. Free delivery over R3,000.'),
        ('Can I pay on account?', 'Yes, after a month of regular orders.'),
        ('Do you give tax invoices?', 'Yes, with your business name and VAT number.'),
    ]),
], menu=False)

t.page('order', 'Order', [
    hero('centered', 'Order or get a price list', 'We reply within an hour during business hours.', ('WhatsApp us', '/order')),
    quote('Your order', 'Paste your list or tell us what you need.', ['Spaza stock', 'Event / funeral', 'School / NGO', 'Price list'],
          questions=[('Shop or organisation', 'short', '', False), ('Delivery address', 'short', '', True), ('Delivery or collect', 'choice', ['Delivery', 'Collect'], True)]),
    reach(t, 'order', 'Contact us', 'WhatsApp is quickest.', '12 Andrew Mapheto Drive, Tembisa', '011 000 0090'),
    open_hours(t, 'order', [('07:00', '18:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    directions('Find us', 'Opposite the Tembisa Plaza taxi rank'),
], seo_title='Order wholesale stock', seo_description='Send your list for delivery or collection, or get our weekly price list.')
t.page('delivery', 'Delivery', [
    hero('split', 'Delivery', 'Same day in Tembisa, next day across Ekurhuleni.', ('Order now', '/order'), images=[loading]),
    priced(t, 'delivery', 'rates', 'Delivery rates', [('Tembisa — over R3,000', 'Same day if ordered by 10:00.', '', 0), ('Tembisa — R1,500 to R3,000', '', '', 80),
                                                      ('Ekurhuleni', 'Next day.', '', 150), ('Further', 'Quoted per trip.', '', 0)]),
    text('how', 'How deliveries work', 'Our bakkies leave the warehouse at 12:00 and 15:00. You’ll get a WhatsApp when your order is on the way, with the driver’s name. Count your stock when it arrives and sign the delivery note — if anything is short or damaged, tell the driver and we’ll credit or replace it.'),
    where(t, 'delivery', 'Where we deliver', '', ['Tembisa', 'Kempton Park', 'Ivory Park', 'Rabie Ridge', 'Olifantsfontein', 'Midrand']),
], seo_title='Wholesale delivery rates and areas', seo_description='Same-day delivery in Tembisa and next-day across Ekurhuleni.')
t.page('about', 'About', [
    hero('split', 'About us', 'A family wholesaler that started with one truck.', ('Get a price list', '/order'), images=[counter]),
    text('story', 'Our story', 'We started in 2005 selling maize meal and cooking oil from the back of a truck to spaza shops in Tembisa. Shop owners kept asking for more lines, so we rented a small warehouse, then a bigger one. Today we stock more than 2,000 products and still deliver to many of the same shops we served on day one.\n\nWe believe small shops are the heart of the township economy, and our job is to help them stay stocked and competitive.'),
    gallery('warehouse', 'The warehouse', [hero_img, rice, cleaning, loading]),
], seo_title='About our wholesale business', seo_description='A family wholesaler supplying spaza shops since 2005.')
menu_items(t, [('Deals', 'deals'), ('For shops', 'shops'), ('Events & schools', 'bulk'), ('Order', 'order')])
footer_links(t, [('Deals', 'deals'), ('Delivery', 'delivery'), ('About', 'about'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

# ───────────────────────── Corner shop ─────────────────────────
t = T('spaza-grocery', 'spaza-corner-shop', 'Corner shop', 1,
      'Friendly and local: what’s in stock, specials, opening hours, airtime and electricity at the counter.',
      '#B91C1C', '#FACC15', 'friendly', 'round')
t.button = ('Order on WhatsApp', '/order')
t.sample('Mama Joy’s Shop', 'Khayelitsha')
hero_img = t.img('hero', 'The shopkeeper at the counter', 'A friendly shopkeeper at the counter of a local shop', 'shopkeeper counter local shop africa', 'store')
shelves = t.img('shelves', 'Well-stocked shelves', 'Neat, well-stocked shelves of everyday groceries', 'grocery shelves small shop', 'package')
bread = t.img('bread', 'Fresh bread on the counter', 'Fresh loaves of bread', 'fresh bread loaves shop', 'wheat')
airtime = t.img('airtime', 'Buying airtime at the till', 'A customer paying at the till with a phone', 'customer paying phone shop counter', 'phone')
drinks = t.img('drinks', 'A fridge of cold drinks', 'A fridge full of cold drinks', 'drinks fridge shop', 'cup-soda')
snacks = t.img('snacks', 'Snacks and sweets', 'Snacks, chips and sweets on display', 'snacks chips sweets display shop', 'candy')
fruit = t.img('fruit', 'Fruit and veg at the door', 'Fresh fruit and veg at the shop entrance', 'fruit vegetables shop entrance', 'apple')
kids = t.img('kids', 'Children buying sweets', 'Children buying something at the shop', 'children buying sweets shop', 'smile')
outside = t.img('outside', 'The shop from the street', 'The front of a small neighbourhood shop', 'township shop front', 'home')
delivery = t.img('delivery', 'A delivery to a neighbour', 'A small grocery delivery being carried to a home', 'grocery bag delivery home', 'truck')

STOCK = [('Bread, white loaf', 18, None, 'bread'), ('Milk, 2 L', 34, 38, 'shelves'), ('Cold drink, 2 L', 25, None, 'drinks'),
         ('Maize meal, 5 kg', 59, 65, 'shelves'), ('Eggs, 6', 24, None, 'shelves'), ('Chips & sweets', 10, None, 'snacks')]

t.page('home', 'Home', [
    hero('split', 'Your shop around the corner',
         'Bread, milk, airtime and electricity — open early, open late, and happy to deliver to your door.',
         ('Order on WhatsApp', '/order'), ('What’s in stock', '/stock'), [hero_img],
         facts=('Open 06:00 to 21:00 every day', 'Airtime, data and electricity', 'Free delivery nearby')),
    facts_bar('numbers', 'Part of the neighbourhood', [('15 years', 'on this corner'), ('06:00', 'fresh bread'), ('7 days', 'a week'), ('Free', 'delivery within 1 km')]),
    features('why', 'Why neighbours shop here', [
        ('clock', 'Open early and late', 'Bread from 06:00 and open until 21:00.'),
        ('phone', 'Airtime, data, electricity', 'All networks, plus prepaid electricity tokens.'),
        ('truck', 'Delivery to your door', 'Free within 1 km — send your list on WhatsApp.'),
        ('wallet', 'Fair prices', 'Specials every week, posted here and on the door.'),
        ('heart', 'Friendly faces', 'We know your name and your usual.'),
        ('check', 'Card and cash', 'Pay by card, cash or a quick EFT.'),
    ]),
    shop(t, 'home', 'stock', 'Everyday basics', STOCK),
    image_text('services', 'More than groceries', 'Buy airtime and data for any network, prepaid electricity, and send or collect money — all at the counter. Ask us about paying your accounts.', airtime, button=('Services', '/services')),
    gallery('shop', 'In the shop', [shelves, bread, drinks, snacks, fruit, outside]),
    steps('how', 'Order on WhatsApp', [('Send your list', 'Or a voice note.'), ('We pack it', 'And send the total.'), ('Pay on delivery', 'Cash or card.'), ('Delivered', 'Usually within the hour.')]),
    said(t, 'home', 'What neighbours say', [
        ('Mama Joy delivers my bread and milk before work. What would we do without her?', 'Sindiswa N.', 'Neighbour', 5),
        ('Always has airtime and electricity, even at 20:00.', 'Lwazi P.', 'Regular', 5),
    ]),
    promo('promo', 'Weekend special: 2 loaves and 2 L milk for R65.', 'See specials', '/stock'),
    open_hours(t, 'home', [('06:00', '21:00')] * 7),
    cta('order', 'Need something now?', 'Send your list on WhatsApp — delivered within the hour.', 'Order on WhatsApp', '/order'),
], seo_title='Corner shop in Khayelitsha — groceries, airtime and delivery', seo_description='Bread, milk, groceries, airtime, data and electricity, open 06:00–21:00 with free local delivery.')

t.page('stock', 'In stock & specials', [
    hero('split', 'In stock & specials', 'Everyday basics and this week’s specials.', ('Order on WhatsApp', '/order'), images=[shelves]),
    shop(t, 'stock', 'products', 'Specials', STOCK, limit='up-to-12'),
    priced(t, 'stock', 'basics', 'Everyday prices', [('Bread, white', '', '', 18), ('Bread, brown', '', '', 17), ('Milk, 1 L', '', '', 19),
                                                     ('Paraffin, 1 L', '', '', 28), ('Candles, 6', '', '', 30), ('Sugar, 2.5 kg', '', '', 55)]),
], seo_title='What’s in stock and this week’s specials', seo_description='Everyday basics and weekly specials at your corner shop.')

t.page('services', 'Airtime & services', [
    hero('split', 'Airtime, data and electricity', 'At the counter, every day from 06:00 to 21:00.', ('Visit us', '/order'), images=[airtime]),
    features('services', 'At the counter', [
        ('phone', 'Airtime & data', 'Vodacom, MTN, Cell C and Telkom.'),
        ('sparkles', 'Prepaid electricity', 'Tokens printed or sent to your phone.'),
        ('wallet', 'Send & collect money', 'Quick and safe money transfers.'),
        ('check', 'Pay accounts', 'Pay your DStv and other accounts.'),
    ]),
    text('electricity', 'Buying electricity', 'Bring your meter number or the last slip you bought. Tell us how much you want to buy, pay at the till and we’ll print the token and send it to your phone. Type the twenty digits into your meter and press enter — the units load straight away. If the meter says the token was rejected, come back with the slip and we’ll check it with the supplier while you wait.'),
    text('money', 'Sending money', 'Send money to family anywhere in South Africa: bring your ID and the cellphone number of the person receiving it. They get an SMS with a code and can collect at any participating shop or ATM, usually within minutes.'),
    text('safety', 'Safe and quick', 'Tokens and airtime are sent straight to your phone with a printed slip. Keep your slip until the token works — if anything goes wrong, we’ll sort it out.'),
], seo_title='Airtime, data, electricity and money transfers', seo_description='Buy airtime, data and prepaid electricity, send money and pay accounts at the counter.')

t.page('about', 'About', [
    hero('split', 'About Mama Joy’s', 'Fifteen years on the same corner.', ('Order on WhatsApp', '/order'), images=[outside]),
    text('story', 'Our story', 'Mama Joy opened the shop from her front room in 2010 with a fridge and a few shelves. Today the whole street shops here — and her grandchildren help after school. We still open at 06:00 so everyone can get fresh bread before work.'),
    image_text('kids', 'A shop for the whole street', 'We sponsor the local soccer team’s oranges and keep a list for neighbours who need a little help at month-end.', kids, side='left'),
], seo_title='About the shop', seo_description='A family-run corner shop serving the street since 2010.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Delivery, payment and opening hours.', ('Order on WhatsApp', '/order')),
    faq('faq', 'FAQs', [
        ('Do you deliver?', 'Yes, free within 1 km. Further away, R15.'),
        ('Can I pay by card?', 'Yes — card, cash or EFT.'),
        ('Are you open on public holidays?', 'Yes, usually 07:00 to 18:00.'),
    ]),
    image_text('delivery', 'Delivered by our team', 'Our delivery is done on foot or by bicycle by people from the neighbourhood.', delivery, side='left'),
], menu=False)

t.page('order', 'Order & visit', [
    hero('centered', 'Order or visit', 'WhatsApp your list, or pop in.', ('WhatsApp us', '/order')),
    quote('Your order', 'We confirm the total on WhatsApp.', ['Groceries', 'Bread & milk', 'Other'],
          questions=[('Your address', 'short', '', True), ('Your list', 'long', '', True)]),
    reach(t, 'order', 'Contact the shop', 'WhatsApp is quickest.', '23 Lansdowne Road, Khayelitsha', '073 000 0073'),
    open_hours(t, 'order', [('06:00', '21:00')] * 7),
    directions('Find us', 'Opposite the clinic'),
], seo_title='Order or visit', seo_description='Send your order on WhatsApp or visit the shop.')
t.page('delivery', 'Delivery', [
    hero('split', 'Delivery to your door', 'Free within 1 km, usually within the hour.', ('Order on WhatsApp', '/order'), images=[delivery]),
    steps('how', 'How it works', [('Send your list', 'A message or voice note is fine.'), ('We confirm', 'What we have and the total.'), ('We deliver', 'Usually within the hour.'), ('Pay at the door', 'Cash or card.')]),
    text('times', 'Delivery times', 'We deliver from 07:00 to 20:00 every day. Early-morning bread and milk orders can be sent the night before and we’ll drop them off when we open. For older neighbours, we’re happy to take a weekly order over the phone and deliver it every Friday.'),
], seo_title='Grocery delivery to your door', seo_description='Free delivery within 1 km, usually within the hour.')
t.page('saving', 'Save at month-end', [
    hero('split', 'Save at month-end', 'Small ways to stretch your budget.', ('See specials', '/stock'), images=[shelves]),
    text('tips', 'Our tips', 'Buy maize meal, rice and sugar in bigger bags when they’re on special — they keep for months. Check our specials board every Monday. Ask about our month-end combo packs: bread, milk, eggs and maize meal together cost less than buying them separately.\n\nShare a bulk pack with a neighbour, and buy airtime bundles instead of single top-ups — bundles go much further.'),
    priced(t, 'saving', 'combos', 'Month-end combos', [('Breakfast combo', 'Bread, milk, eggs, margarine.', '', 85), ('Family staples', 'Maize meal 10 kg, rice 2 kg, oil 2 L, sugar 2.5 kg.', '', 299)]),
], seo_title='Month-end saving tips and combo packs', seo_description='Combo packs and tips to stretch your month-end budget.')
menu_items(t, [('In stock', 'stock'), ('Airtime & services', 'services'), ('About', 'about'), ('Order', 'order')])
footer_links(t, [('In stock', 'stock'), ('Delivery', 'delivery'), ('Save at month-end', 'saving'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

write_slots()
print('ok')
