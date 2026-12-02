"""Retail — Signature (Sprint 49): boutique, general dealer, gifts & homeware.

Judged against the leading Shopify themes' patterns (Dawn, Prestige, Impulse: product cards with prices on the home
page, collection tiles, trust badges, sticky announcement bars) and the best-selling WooCommerce themes (Flatsome,
WoodMart). Three looks, each its own: a womenswear boutique in rosewood and sand opening on two photos side by side
(Brasserie type, the Luxury ground); a township general dealer in rust and amber whose opening is “Shop by aisle”
(Bold type and ground); and an online homeware shop of African makers in deep teal and coral opening on three photos,
the middle one arched (Editorial type, modern minimal).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Boutique — Signature diptych ─────────────────────────
t = T('retail', 'retail-boutique', 'Boutique', 1,
      'Signature diptych: a clothing and accessories boutique — two photos side by side, new arrivals with prices, '
      'accessories, personal styling appointments, trunk shows and a visit page.',
      '#8E3B46', '#D4B483', 'brasserie', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Dresses, workwear, shoes and jewellery chosen for women who like to stand out a little — at Menlyn Maine, Pretoria.'
t.button = ('Shop new in', '/new-in')
t.sample('Nala Boutique', 'Menlyn')
t.footer_contact = dict(address='Shop 214, Menlyn Maine Central Square, Pretoria', phone='012 000 0028', whatsapp='071 000 0028',
                        email='hello@nalaboutique.co.za', hours='Mon–Sat 09:00–19:00\nSun 09:00–17:00')
hero_a = t.img('hero-a', 'Two friends choosing clothes in the boutique', 'Customers shopping together (portrait)', 'women shopping boutique abuja', 'shopping-bag')
hero_b = t.img('hero-b', 'A customer leaving with shopping bags, smiling', 'A happy customer (portrait)', 'black woman shopping bags mall', 'shopping-bag')
rails = t.img('rails', 'Browsing a rail of bright dresses', 'The dress rails (landscape)', 'woman browsing colorful clothes boutique', 'shirt')
choose = t.img('choose', 'A customer choosing a pastel top', 'Choosing an outfit (landscape)', 'african american woman choosing clothes', 'shirt')
street = t.img('street', 'Walking out in a white top and wide trousers', 'A styled look (portrait)', 'woman afro shopping bags city', 'shirt')
sunny = t.img('sunny', 'Smiling with shopping bags on a sunny day', 'Out shopping (portrait)', 'woman afro smiling shopping bags', 'shopping-bag')
scarves = t.img('scarves', 'Headscarves styled on display busts', 'Accessories on display (portrait)', 'mannequin busts headscarves store', 'gem')
jewellery = t.img('jewellery', 'Handmade jewellery on a market table', 'Jewellery (landscape)', 'handmade african jewelry display', 'gem')
bracelets = t.img('bracelets', 'Beaded bracelets in every colour', 'Bracelets (portrait)', 'beaded bracelets colorful', 'gem')
earrings = t.img('earrings', 'Handcrafted earrings on a stand', 'Earrings (portrait)', 'handcrafted earrings display abuja', 'gem')
bag = t.img('bag', 'A woven bag with an African motif', 'A handbag (portrait)', 'african woven handbag', 'shopping-bag')

t.page('home', 'Home', [
    promo('promo', 'Summer edit: 20% off dresses this weekend, in store and online.', 'Shop dresses', '/new-in'),
    sig(hero('diptych', 'Dressed for every day you want to remember.', 'Dresses, workwear, shoes and jewellery — chosen piece by piece, in sizes 6 to 22, with someone in the shop who’ll tell you honestly what suits you.',
             ('Shop new in', '/new-in'), ('Book a styling session', '/styling'), [hero_a, hero_b]),
        kicker='Boutique · Menlyn Maine'),
    sig(shop(t, 'home', 'new', 'New this week', [
        ('Linen wrap dress', 899, None, 'rails'), ('Pastel knit top', 549, None, 'choose'), ('Wide-leg trousers', 699, 899, 'street'),
        ('Woven tote', 650, None, 'bag'), ('Beaded bracelet stack', 280, None, 'bracelets'), ('Statement earrings', 320, None, 'earrings')],
        intro='New pieces every Thursday — small sizes runs, so don’t wait.'), layout='shelf', kicker='New in', linkLabel='Shop all new in', linkHref='/new-in'),
    cards(t, 'home', 'collections', 'Shop by', 'Find your next favourite', [
        ('Dresses', 'Day, work and occasion.', rails, 499, '/new-in'),
        ('Accessories', 'Bags, scarves and handmade jewellery.', scarves, 180, '/accessories'),
        ('Workwear', 'Trousers, blouses and blazers.', choose, 449, '/new-in'),
    ]),
    statement('promise', 'How we shop for you', 'We buy small runs from South African designers and a few favourites from Lagos and Nairobi — so you won’t meet your dress at the next wedding.',
              link=('Our story', '/about')),
    sig(image_text('styling', 'An hour with a stylist, on us', 'Book a styling session and we’ll pull pieces in your size before you arrive — for a wedding, a new job or a wardrobe that works. There’s no charge, and no pressure to buy.', sunny, side='left',
                   button=('Book a styling session', '/styling')),
        layout='overlap', kicker='Personal styling', image2=scarves['src'], image2Alt=scarves['alt']),
    sig(features('why', 'Shopping with us', [('truck', 'Free delivery', 'On orders over R800 in South Africa.'), ('check', 'Easy exchanges', '30 days, in store or by courier.'),
                                              ('message', 'WhatsApp shopping', 'Send a photo, we’ll find it in your size.')]), layout='numbered', kicker='Good to know'),
    sig(said(t, 'home', 'Customers say', [('Found my graduation dress in ten minutes — and they hemmed it for me.', 'Lebogang M.', 'Styling session', 5),
                                          ('Honest advice. They talked me out of a dress that didn’t suit me.', 'Rachel V.', 'Regular', 5),
                                          ('Ordered on WhatsApp on Monday, wore it on Thursday.', 'Kgomotso T.', 'WhatsApp order', 5)]), layout='band', kicker='Reviews'),
    sig(gallery('instore', 'In store', [jewellery, street, earrings, hero_b, bracelets, rails]), layout='strip', kicker='Instagram', linkLabel='', linkHref=''),
    sig(open_hours(t, 'home', [('09:00', '19:00')] * 6 + [('09:00', '17:00')]), layout='visit', kicker='Visit us', heading='On Central Square, Menlyn Maine',
        image=choose['src'], imageAlt=choose['alt'], linkLabel='Get directions', linkHref='/visit'),
], seo_title='Women’s clothing boutique in Menlyn — dresses, workwear and accessories', seo_description='Dresses, workwear, shoes and handmade jewellery in sizes 6 to 22, with free personal styling. Shop online or visit us at Menlyn Maine.')
t.sb('home', 'promise', signature='Nala Dube, owner')
t.sb('home', 'hours', address='Shop 214, Central Square\nMenlyn Maine, Pretoria')


def bq_hero(heading, text, photos, button=('Shop new in', '/new-in')):
    return sig(hero('diptych', heading, text, button, images=photos), kicker='Nala Boutique')


t.page('new-in', 'New in', [
    bq_hero('New in', 'Fresh every Thursday — dresses, workwear and weekend pieces.', [rails, choose]),
    sig(shop(t, 'new-in', 'all', 'This week’s arrivals', [
        ('Linen wrap dress', 899, None, 'rails'), ('Pastel knit top', 549, None, 'choose'), ('Wide-leg trousers', 699, 899, 'street'),
        ('Off-white blouse', 499, None, 'sunny'), ('Occasion dress', 1290, None, 'hero-a'), ('Woven tote', 650, None, 'bag')], limit='up-to-12'),
        layout='feature', kicker='Shop'),
])

t.page('accessories', 'Accessories', [
    bq_hero('Accessories', 'Bags, scarves and handmade jewellery from African makers.', [scarves, jewellery], ('Shop accessories', '/accessories')),
    sig(shop(t, 'accessories', 'acc', 'Accessories', [
        ('Woven tote', 650, None, 'bag'), ('Beaded bracelet stack', 280, None, 'bracelets'), ('Statement earrings', 320, None, 'earrings'),
        ('Silk headscarf', 390, None, 'scarves'), ('Market necklace', 450, None, 'jewellery')], limit='up-to-12'), layout='shelf', kicker='Shop'),
    text('makers', 'Made by hand', 'Our jewellery and bags are made by small workshops in Pretoria, Lagos and Abuja. We pay upfront, and we tell you who made each piece.'),
])

t.page('styling', 'Personal styling', [
    bq_hero('Personal styling', 'An hour with a stylist, free — for weddings, new jobs and wardrobe refreshes.', [sunny, hero_a], ('Book a session', '/visit')),
    steps('how', 'How it works', [('Book', 'Choose a time and tell us the occasion.'), ('We pull pieces', 'In your size, before you arrive.'),
                                  ('Try on', 'With honest advice and coffee.'), ('Alterations', 'Hems and take-ins done in two days.')]),
    book('Book a styling session', 'Choose a time — sessions last an hour.'),
])

t.page('events', 'Trunk shows', [
    bq_hero('Trunk shows & pop-ups', 'Meet the designers, see the new season first, and shop with a glass of something.', [jewellery, earrings], ('Join the list', '/visit')),
    text('next', 'How trunk shows work', 'Four times a year we invite a designer to the shop for an evening. You’ll see their new collection before anyone else, order made-to-measure pieces and meet the person who made them. Join our WhatsApp list to be invited.'),
    gallery('events', 'Past evenings', [jewellery, bracelets, earrings, scarves]),
])

t.page('about', 'About', [
    bq_hero('Our story', 'A small boutique on Central Square since 2017.', [hero_b, street]),
    statement('story', 'Our story', 'I opened Nala with forty dresses and a lot of nerve. Seven years later we have two hundred pieces, three stylists and customers who drive in from Polokwane — but we still buy every piece as if we were buying it for a friend.',
              signature='Nala Dube, owner'),
    gallery('shop', 'The shop', [rails, choose, scarves, bag]),
])

t.page('gift-cards', 'Gift cards', [
    bq_hero('Gift cards', 'Let her choose — from R250, valid for a year, in store and online.', [bracelets, earrings], ('Buy a gift card', '/visit')),
    offers(t, 'gift-cards', 'cards', 'Gift cards', [
        ('R250', ['Valid for 12 months', 'In store and online'], 250, False, 'Buy', '/visit'),
        ('R500', ['Valid for 12 months', 'Free gift wrap'], 500, True, 'Buy', '/visit'),
        ('Styling & R1,000', ['A styling session', 'R1,000 to spend'], 1000, False, 'Buy', '/visit'),
    ]),
    text('how', 'How gift cards work', 'Buy in store or on WhatsApp and we’ll send a beautiful card by courier or a digital card by email. The card can be used in part, and the balance stays on it for a year.'),
])

t.page('visit', 'Visit & contact', [
    reach(t, 'visit', 'Visit or WhatsApp', 'Send a photo of what you’re looking for — we’ll check your size.', 'Shop 214, Menlyn Maine Central Square, Pretoria', '071 000 0028'),
    open_hours(t, 'visit', [('09:00', '19:00')] * 6 + [('09:00', '17:00')]),
    directions('Find us', 'Opposite the fountain, first floor'),
    faq('faq', 'Questions', [('Do you deliver?', 'Yes — free over R800 in South Africa.'), ('Can I exchange?', 'Within 30 days with your slip.'),
                             ('Do you do alterations?', 'Hems and take-ins in two days, from R80.'), ('Which sizes do you stock?', 'Sizes 6 to 22.')]),
], menu=False)
menu_items(t, [('New in', 'new-in'), ('Accessories', 'accessories'), ('Personal styling', 'styling'), ('Trunk shows', 'events'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('Gift cards', 'gift-cards'), ('Visit & contact', 'visit')])
t.write()

# ───────────────────────── General dealer — Signature aisles ─────────────────────────
t = T('retail', 'retail-general-store', 'General dealer', 2,
      'Signature aisles: a general dealer — “Shop by aisle” from the first screen, groceries, building and hardware, '
      'household, farm and garden, airtime and services, and the store’s hours.',
      '#9A3412', '#FCD34D', 'bold', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Groceries, building supplies, farm and household goods, airtime and money transfers — under one roof in Bushbuckridge since 1998.'
t.button = ('WhatsApp an order', '/visit')
t.sample('Ubuntu General Dealer', 'Bushbuckridge')
t.footer_contact = dict(address='Main Road, Bushbuckridge, Mpumalanga', phone='013 000 0029', whatsapp='071 000 0029',
                        email='orders@ubuntugeneral.co.za', hours='Mon–Sat 07:00–19:00\nSun 08:00–14:00')
hero_img = t.img('hero', 'The owner standing in his well-stocked store', 'The shop and its owner (landscape)', 'shopkeeper small local store africa', 'store')
counter = t.img('counter', 'Our shop assistant leaning on the counter', 'The counter (portrait)', 'young man market counter abuja', 'store')
clipboard = t.img('clipboard', 'Checking stock with a clipboard', 'Stock-taking (portrait)', 'man clipboard grocery store mozambique', 'clipboard')
busy = t.img('busy', 'Customers outside the shop on a busy morning', 'A busy morning (portrait)', 'busy urban shop customers africa', 'users')
shelves = t.img('shelves', 'Shelves of goods behind the counter', 'The shelves (portrait)', 'products shelves behind counter store', 'store')
pantry = t.img('pantry', 'Wooden shelves stacked with groceries', 'The grocery aisle (portrait)', 'food wooden shelves store', 'shopping-basket')
shopper = t.img('shopper', 'A customer choosing groceries', 'A shopper (landscape)', 'black woman supermarket shopping', 'shopping-basket')
tools = t.img('tools', 'Pliers, screwdrivers and spanners on the wall', 'Hand tools (landscape)', 'hardware tools display store', 'wrench')
plumbing = t.img('plumbing', 'Taps, fittings and plumbing tools', 'Plumbing (portrait)', 'plumbing fixtures hardware store', 'wrench')
garden = t.img('garden', 'Spades, forks and rakes outside the shop', 'Farm & garden tools (portrait)', 'gardening tools shop display', 'sprout')
household = t.img('household', 'Buckets, brooms and cleaning supplies', 'Household goods (portrait)', 'cleaning supplies hardware store street', 'home')
delivery = t.img('delivery', 'A motorbike ready for local deliveries', 'Local delivery (landscape)', 'motorcycle outside hardware shop', 'truck')

AISLES = ('Groceries & bulk', 'Building & hardware', 'Farm & garden')

t.page('home', 'Home', [
    promo('promo', 'Month-end specials: 12.5 kg maize meal R109 and 25 kg cement R99 — while stock lasts.', 'See specials', '/groceries'),
    sig(hero('chooser', 'Everything for home, farm and build — under one roof.', 'Groceries and bulk buys, cement and roofing, seed and fertiliser, airtime and electricity — and we deliver within 20 km.',
             ('WhatsApp an order', '/visit'), ('See our aisles', '/groceries'), [hero_img], facts=AISLES),
        kicker='General dealer · Bushbuckridge', factsLabel='Shop by aisle'),
    sig(features('services', 'More than a shop', [('phone', 'Airtime & data', 'All networks, any amount.'), ('home', 'Prepaid electricity', 'Eskom and municipal.'),
                                                  ('wallet', 'Send & receive money', 'Money transfers and grant collections.'), ('truck', 'Parcel pick-up', 'Collect your online orders here.'),
                                                  ('calendar', 'Lay-bys', 'Pay over three months.'), ('car', 'Local delivery', 'Within 20 km, from R50.')]),
        layout='numbered', kicker='Services'),
    sig(shop(t, 'home', 'specials', 'This month’s specials', [
        ('Maize meal, 12.5 kg', 109, 129, 'pantry'), ('Cement, 25 kg', 99, 115, 'busy'), ('Cooking oil, 5 L', 139, None, 'shelves'),
        ('Hand tool set', 349, 399, 'tools'), ('Garden fork', 189, None, 'garden'), ('Mop & bucket set', 159, None, 'household')],
        intro='Prices valid until month-end, while stock lasts.'), layout='shelf', kicker='Specials', linkLabel='All groceries', linkHref='/groceries'),
    cards(t, 'home', 'aisles', 'Aisles', 'What we stock', [
        ('Groceries & bulk', 'Staples by the bag and by the case.', shopper, 0, '/groceries'),
        ('Building & hardware', 'Cement, roofing, plumbing and tools.', plumbing, 0, '/hardware'),
        ('Farm & garden', 'Seed, fertiliser, feed and tools.', garden, 0, '/farm'),
    ], intro='If we don’t have it, we’ll order it — usually by Friday.'),
    statement('promise', 'Since 1998', 'My father opened this shop with one shelf and a paraffin pump. We still know most customers by name — and we still give credit to the families who’ve shopped here for twenty years.',
              link=('Our story', '/about')),
    sig(image_text('delivery', 'Delivered to your door', 'WhatsApp your list before 12:00 and we’ll deliver the same afternoon within 20 km — building materials on the bakkie, groceries on the bike. Pay with cash, card or EFT on delivery.', delivery, side='left',
                   button=('WhatsApp an order', '/visit')),
        layout='overlap', kicker='Delivery', image2=counter['src'], image2Alt=counter['alt']),
    sig(said(t, 'home', 'Customers say', [('They delivered 40 bags of cement to my site the same day. Better price than town.', 'Sibusiso N.', 'Building a house', 5),
                                          ('I buy my month’s groceries, my airtime and my seed in one place.', 'Gogo Mnisi', 'Customer since 2001', 5),
                                          ('The lay-by helped me buy a stove for my mother.', 'Thandiwe K.', 'Lay-by', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do you deliver?', 'Within 20 km, the same afternoon if you order before 12:00.'),
                                 ('Can I order something you don’t stock?', 'Yes — most special orders arrive by Friday.'),
                                 ('Do you take card?', 'Cash, card, EFT and SnapScan.')]),
        layout='split', kicker='Good to know', intro='Delivery, orders and payment.', linkLabel='Visit & contact', linkHref='/visit'),
    sig(open_hours(t, 'home', [('07:00', '19:00')] * 6 + [('08:00', '14:00')]), layout='visit', kicker='Visit us', heading='On Main Road, next to the taxi rank',
        image=busy['src'], imageAlt=busy['alt'], linkLabel='Get directions', linkHref='/visit'),
], seo_title='General dealer in Bushbuckridge — groceries, building supplies, farm and household', seo_description='Groceries and bulk, cement and hardware, seed and fertiliser, airtime and electricity. Same-day delivery within 20 km.')
t.sb('home', 'promise', signature='Lucky Mathebula, owner')
t.sb('home', 'hours', address='Main Road\nBushbuckridge')


def gd_hero(heading, text, photo, button=('WhatsApp an order', '/visit')):
    return sig(hero('chooser', heading, text, button, ('See our aisles', '/groceries'), images=[photo], facts=AISLES), kicker='Ubuntu General Dealer', factsLabel='Shop by aisle')


t.page('groceries', 'Groceries', [
    gd_hero('Groceries & bulk', 'Staples by the bag and by the case — for the house, the spaza and the stokvel.', pantry),
    priced(t, 'groceries', 'staples', 'Everyday prices', [('Maize meal', '12.5 kg', '', 109), ('Rice', '10 kg', '', 165), ('Sugar', '10 kg', '', 189),
                                                         ('Cooking oil', '5 L', '', 139), ('Flour', '12.5 kg', '', 159), ('Tinned fish, case', '24 tins', '', 420)],
           note='Stokvel and bulk orders: ask for a quote.'),
    text('stokvel', 'Stokvel orders', 'Send us your group’s list in November and we’ll hold December prices, pack each member’s share separately and deliver on the day you choose.'),
])

t.page('hardware', 'Building & hardware', [
    gd_hero('Building & hardware', 'Cement, bricks, roofing, plumbing, paint and tools — delivered to site.', plumbing),
    priced(t, 'hardware', 'build', 'Building materials', [('Cement', '25 kg bag', '', 99), ('River sand', 'per cube', '', 650), ('IBR roof sheet', '3 m', '', 289),
                                                          ('Bricks', 'per 1,000', '', 2600), ('PVC pipe', '50 mm, 6 m', '', 149), ('Paint', '20 L', '', 690)]),
    gallery('tools', 'Tools & fittings', [tools, plumbing, household, shelves]),
])

t.page('household', 'Household', [
    gd_hero('Household', 'Cleaning, kitchen, bedding and small appliances — with lay-bys.', household),
    features('house', 'In store', [('home', 'Cleaning', 'Buckets, mops, soaps and bleach.'), ('star', 'Kitchen', 'Pots, plastics and gas cookers.'),
                                   ('heart', 'Bedding', 'Blankets, sheets and mattresses.'), ('wallet', 'Lay-bys', 'Pay over three months.')]),
])

t.page('farm', 'Farm & garden', [
    gd_hero('Farm & garden', 'Seed, fertiliser, animal feed, wire and tools — for the yard and the field.', garden),
    priced(t, 'farm', 'farm', 'Farm prices', [('Maize seed', '10 kg', '', 620), ('Fertiliser 2:3:2', '50 kg', '', 540), ('Layer mash', '50 kg', '', 395),
                                              ('Barbed wire', '50 kg roll', '', 980), ('Wheelbarrow', '', '', 790), ('Garden fork', '', '', 189)]),
    text('season', 'Planting season', 'From October we stock seed and fertiliser for the season, and bring in extra wheelbarrows, hoes and wire. Pre-order in September to lock in the price.'),
])

t.page('services', 'Airtime & services', [
    gd_hero('Airtime & services', 'Airtime, electricity, money transfers and parcel pick-ups at the counter.', counter),
    features('counter', 'At the counter', [('phone', 'Airtime & data', 'All networks.'), ('home', 'Prepaid electricity', 'Eskom and municipal.'),
                                           ('wallet', 'Money transfers', 'Send and receive.'), ('truck', 'Parcel pick-up', 'For online orders.')]),
    text('hours', 'Service hours', 'Counter services run during all shop hours. Money transfers close 30 minutes before the shop.'),
])

t.page('about', 'Our story', [
    gd_hero('Our story', 'A family shop on Main Road since 1998.', clipboard),
    statement('story', 'Our story', 'My father, Joseph Mathebula, opened the shop with one shelf, a paraffin pump and credit from the wholesaler. Today we employ twelve people from the village — and we still give credit to the families who stood by us.',
              signature='Lucky Mathebula'),
    gallery('shop', 'The shop', [hero_img, shelves, busy, clipboard]),
])

t.page('visit', 'Visit & order', [
    quote('WhatsApp us your order', 'Send your list — we confirm the total and delivery time.', ['Groceries', 'Building materials', 'Farm & garden', 'Household', 'Special order'],
          questions=[('Delivery or collection', 'choice', ['Delivery', 'Collection'], True), ('Your area', 'short', [], True), ('Your list', 'long', [], True)], submit='Send my order'),
    reach(t, 'visit', 'Contact the shop', 'WhatsApp is quickest.', 'Main Road, Bushbuckridge', '071 000 0029'),
    open_hours(t, 'visit', [('07:00', '19:00')] * 6 + [('08:00', '14:00')]),
    directions('Find us', 'Next to the taxi rank'),
], menu=False)
menu_items(t, [('Groceries', 'groceries'), ('Building & hardware', 'hardware'), ('Household', 'household'), ('Farm & garden', 'farm'), ('Services', 'services'), ('About', 'about')])
footer_links(t, [('Visit & order', 'visit'), ('Services', 'services')])
t.write()

# ───────────────────────── Gifts & homeware — Signature halo ─────────────────────────
t = T('retail', 'retail-gifts-homeware', 'Gifts & homeware', 3,
      'Signature halo: an online homeware and gift shop of African makers — three photos with the middle one arched, '
      'new in, baskets and ceramics, corporate gifts and hampers, the makers and delivery.',
      '#0F5257', '#E07A5F', 'editorial', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Baskets, ceramics, beadwork and gifts, handmade by African makers and delivered across South Africa.'
t.button = ('Shop the collection', '/shop')
t.sample('Imbali Home & Gifts', 'Durban')
t.footer_contact = dict(address='Online, with a studio at 8 Station Drive, Durban', phone='031 000 0030', whatsapp='071 000 0030',
                        email='hello@imbalihome.co.za', hours='Orders every day\nStudio Sat 09:00–13:00')
plates = t.img('plates', 'Woven wall plates on an orange wall', 'Woven wall plates (portrait)', 'woven baskets orange wall', 'gift')
bowls = t.img('bowls', 'Woven bowls in many colours', 'Woven bowls (landscape)', 'traditional woven baskets intricate', 'gift')
market = t.img('market', 'Rows of natural woven baskets', 'Baskets in natural colours (landscape)', 'handmade baskets trays abuja', 'gift')
trays = t.img('trays', 'Round woven trays stacked at the market', 'Woven trays (landscape)', 'woven baskets outdoor market', 'gift')
pots = t.img('pots', 'Lidded baskets and pots in bright colours', 'Lidded baskets (portrait)', 'colorful woven baskets gambia', 'gift')
calabash = t.img('calabash', 'Calabashes and baskets on display', 'Calabashes (portrait)', 'nigerian calabashes baskets', 'gift')
ceramics = t.img('ceramics', 'Painted pottery stacked for sale', 'Ceramics (portrait)', 'handcrafted african pottery stacked', 'coffee')
painted = t.img('painted', 'Brightly painted pottery with patterns', 'Painted pots (landscape)', 'african pottery colorful patterns', 'coffee')
potter = t.img('potter', 'A potter shaping clay pots at his stall', 'A potter at work (landscape)', 'african artisan clay pots', 'hand')
africa = t.img('africa', 'A woven basket with a map of Africa', 'A signature piece (landscape)', 'woven basket africa motif hands', 'gift')
beadwork = t.img('beadwork', 'Beadwork in progress on white cloth', 'Beadwork (landscape)', 'beaded art intricate patterns', 'gem')
lidded = t.img('lidded', 'A pair of lidded woven baskets', 'Lidded baskets (portrait)', 'stack traditional woven baskets', 'gift')
weaving = t.img('weaving', 'Hands weaving a basket in Daura', 'A weaver at work (landscape)', 'basket weaving nigeria', 'hand')
weaver = t.img('weaver', 'A basket weaver at his market stall', 'A maker (landscape)', 'nigerian basket weaver market', 'hand')

t.page('home', 'Home', [
    promo('promo', 'Free delivery over R750 — and every order gift-wrapped with a handwritten card.', 'Shop now', '/shop'),
    sig(hero('halo', 'Beautiful things, made by hand.', 'Baskets, ceramics and beadwork from makers in KwaZulu-Natal, Nigeria and The Gambia — for your home, or for someone you love.',
             ('Shop the collection', '/shop'), ('Meet the makers', '/makers'), [plates, lidded, ceramics]),
        kicker='Handmade homeware & gifts'),
    sig(shop(t, 'home', 'new', 'New in', [
        ('Woven wall plate set', 890, None, 'plates'), ('Lidded storage basket', 650, None, 'lidded'), ('Painted serving bowl', 420, None, 'painted'),
        ('Africa map basket', 980, 1150, 'africa'), ('Beaded table runner', 760, None, 'beadwork'), ('Nesting trays, set of 3', 590, None, 'trays')],
        intro='One-of-a-kind pieces — when they’re gone, they’re gone.'), layout='shelf', kicker='Shop', linkLabel='Shop everything', linkHref='/shop'),
    cards(t, 'home', 'collections', 'Collections', 'For every room', [
        ('Baskets & storage', 'Woven by hand from ilala palm and sisal.', bowls, 290, '/baskets'),
        ('Ceramics', 'Bowls, vases and serving pieces.', painted, 220, '/ceramics'),
        ('Gifts & hampers', 'Wrapped, carded and delivered.', calabash, 450, '/gifting'),
    ]),
    statement('promise', 'Our promise', 'We pay our makers before we sell a single piece, and we tell you who made what. Every purchase keeps a craft — and a family income — alive.',
              link=('Meet the makers', '/makers')),
    sig(image_text('makers', 'Meet the makers', 'Our baskets come from women’s co-operatives in Hlabisa and weavers in Daura; our pots from family workshops near Abuja. Each piece carries a card with the maker’s name and village.', weaving, side='left',
                   button=('Meet the makers', '/makers')),
        layout='overlap', kicker='The makers', image2=potter['src'], image2Alt=potter['alt']),
    sig(features('why', 'Why shop with us', [('gift', 'Gift-wrapped', 'Every order, with a handwritten card.'), ('truck', 'Free delivery', 'Over R750 in South Africa.'),
                                              ('heart', 'Fairly made', 'Makers paid upfront, always.')]), layout='numbered', kicker='Good to know'),
    sig(said(t, 'home', 'Customers say', [('The basket arrived wrapped like a present, with the weaver’s name on a card. I cried a little.', 'Jenna R.', 'Lidded storage basket', 5),
                                          ('Our corporate year-end hampers were the talk of the office.', 'Sizwe D.', 'Corporate gifts', 5),
                                          ('Ordered on Sunday, delivered in Cape Town on Wednesday.', 'Amina P.', 'Painted bowls', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('home', 'From the workshops and markets', [market, pots, weaver, beadwork, trays, weaving]), layout='editorial', kicker='Gallery'),
], seo_title='Handmade African homeware and gifts — baskets, ceramics and beadwork', seo_description='Handwoven baskets, ceramics and beadwork from African makers, gift-wrapped and delivered across South Africa.')
t.sb('home', 'promise', signature='Zodwa Ngcobo, founder')


def gift_hero(heading, text, photos, button=('Shop the collection', '/shop')):
    return sig(hero('halo', heading, text, button, images=photos), kicker='Imbali Home & Gifts')


t.page('shop', 'Shop', [
    gift_hero('Shop everything', 'Baskets, ceramics, beadwork and gifts — new pieces every week.', [market, africa, painted]),
    sig(shop(t, 'shop', 'all', 'Everything', [
        ('Woven wall plate set', 890, None, 'plates'), ('Lidded storage basket', 650, None, 'lidded'), ('Painted serving bowl', 420, None, 'painted'),
        ('Africa map basket', 980, 1150, 'africa'), ('Beaded table runner', 760, None, 'beadwork'), ('Nesting trays, set of 3', 590, None, 'trays'),
        ('Calabash bowl', 350, None, 'calabash'), ('Market basket', 480, None, 'market')], limit='up-to-12'), layout='feature', kicker='Shop'),
])

t.page('baskets', 'Baskets', [
    gift_hero('Baskets & storage', 'Ilala palm and sisal, woven by hand — each one a little different.', [bowls, lidded, trays], ('Shop baskets', '/shop')),
    gallery('baskets', 'Baskets', [plates, bowls, market, trays, pots, lidded]),
    text('care', 'Caring for your basket', 'Keep baskets out of direct sun and away from damp. Dust with a soft brush; if a basket gets wet, dry it in the shade. A light mist of water once a year keeps the fibres supple.'),
])

t.page('ceramics', 'Ceramics', [
    gift_hero('Ceramics', 'Hand-thrown and hand-painted bowls, vases and serving pieces.', [painted, ceramics, potter], ('Shop ceramics', '/shop')),
    gallery('ceramics', 'Ceramics', [ceramics, painted, potter, calabash]),
    text('care', 'Caring for your ceramics', 'Our painted pieces are food-safe and dishwasher-safe on a gentle cycle, but they’ll last longest washed by hand.'),
])

t.page('gifting', 'Gifts & hampers', [
    gift_hero('Gifts & corporate hampers', 'Wrapped, carded and delivered — for one person or five hundred.', [calabash, beadwork, lidded], ('Ask for a quote', '/contact')),
    offers(t, 'gifting', 'hampers', 'Hampers', [
        ('Thank-you basket', ['A small woven basket', 'Rooibos & honey', 'Handwritten card'], 450, False, 'Order', '/contact'),
        ('Welcome home', ['Lidded basket', 'Painted bowl', 'Candle'], 950, True, 'Order', '/contact'),
        ('Corporate, from 20', ['Your logo on the card', 'Delivered to each address'], 380, False, 'Ask for a quote', '/contact'),
    ]),
])

t.page('makers', 'Our makers', [
    gift_hero('Our makers', 'Co-operatives and family workshops in three countries.', [weaving, weaver, potter], ('Shop their work', '/shop')),
    statement('story', 'Why makers come first', 'When Imbali began, I bought baskets from my aunt’s co-operative in Hlabisa to sell to friends. Now we work with eleven groups — and every one is paid before their work goes on sale.',
              signature='Zodwa Ngcobo, founder'),
    gallery('makers', 'At work', [weaving, weaver, potter, beadwork]),
    text('fair', 'How we work with makers', 'We agree prices with each group before an order is made, pay half upfront and the rest on collection — never on consignment. Twice a year we visit every workshop, and we never ask a maker to cut their price to meet a sale.'),
])

t.page('delivery', 'Delivery & returns', [
    gift_hero('Delivery & returns', 'Free over R750, two to four days across South Africa.', [trays, pots, market]),
    faq('faq', 'Questions', [('How long does delivery take?', 'Two to four working days.'), ('Is delivery free?', 'Over R750; otherwise R95.'),
                             ('Can I return something?', 'Within 14 days, unused.'), ('Do you ship overseas?', 'Yes — ask us for a quote.'),
                             ('Is everything gift-wrapped?', 'Yes, with a handwritten card.'), ('Can I visit?', 'The studio opens on Saturday mornings.')]),
])

t.page('contact', 'Contact', [
    quote('Ask about gifts & hampers', 'Tell us how many, for whom and by when.', ['Personal gift', 'Corporate hampers', 'Wedding favours', 'Something else'],
          questions=[('How many?', 'short', [], True), ('Needed by', 'date', [], False)], submit='Send'),
    reach(t, 'contact', 'Visit the studio', 'Saturday mornings.', '8 Station Drive, Durban', '071 000 0030'),
], menu=False)
menu_items(t, [('Shop', 'shop'), ('Baskets', 'baskets'), ('Ceramics', 'ceramics'), ('Gifts & hampers', 'gifting'), ('Our makers', 'makers')])
footer_links(t, [('Delivery & returns', 'delivery'), ('Contact', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
