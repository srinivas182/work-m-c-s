"""Sprint 42 — Shops, part D: boutique, general store, gifts & homeware.
Run: python3 food_d.py from scripts/templates."""
from lib import *

# ───────────────────────── Boutique ─────────────────────────
t = T('retail', 'retail-boutique', 'Boutique', 1,
      'Editorial and stylish, for fashion and lifestyle boutiques: new arrivals, collections, styling and an online shop.',
      '#111827', '#BE185D', 'editorial', 'square')
t.button = ('Shop new in', '/shop')
t.sample('Maison Lerato', 'Rosebank')
l1 = t.img('look-1', 'A tailored linen two-piece', 'A styled outfit or product, fashion-shoot quality', 'black woman fashion outfit editorial', 'shirt')
l2 = t.img('look-2', 'A printed summer dress', 'A second look or product', 'african print dress fashion', 'shirt')
l3 = t.img('look-3', 'Gold jewellery and a leather bag', 'A third look, accessories or a detail', 'fashion accessories bag jewellery', 'gem')
store = t.img('store', 'Inside the boutique', 'The shop floor or rails, inviting', 'boutique clothing rails interior', 'store')
styling = t.img('styling', 'A stylist helping a client', 'A stylist helping a client choose an outfit', 'personal stylist client boutique', 'smile')
fitting = t.img('fitting', 'The fitting room', 'A client in the fitting room or mirror', 'fitting room mirror boutique', 'eye')
shoes = t.img('shoes', 'Heels and sandals on display', 'Shoes on display', 'shoes display boutique', 'footprints')
denim = t.img('denim', 'Denim on a rail', 'Denim or casual wear on a rail', 'denim jeans rail store', 'shirt')
evening = t.img('evening', 'An evening gown', 'An evening dress or formal look', 'evening gown elegant woman', 'sparkles')
packaging = t.img('packaging', 'A wrapped order ready to send', 'A gift-wrapped order or shopping bag', 'luxury shopping bag packaging', 'gift')
designer = t.img('designer', 'A local designer at work', 'A local designer sewing or sketching', 'african fashion designer studio', 'palette')

PRODUCTS = [('Linen two-piece', 1450, None, 'look-1'), ('Printed midi dress', 1150, 1350, 'look-2'), ('Leather tote', 1650, None, 'look-3'),
            ('Block-heel sandals', 890, None, 'shoes'), ('Wide-leg jeans', 950, None, 'denim'), ('Evening gown', 2850, None, 'evening')]

t.page('home', 'Home', [
    hero('collage', 'Dressed for your life, made to last',
         'Clothing and accessories from South African designers and a few international labels, chosen for women who like to look effortlessly put together.',
         ('Shop new in', '/shop'), ('Book a styling session', '/styling'), [l1, l2, l3],
         facts=('Free delivery over R1,000', 'Easy 14-day exchanges', 'Personal styling in store')),
    shop(t, 'home', 'new', 'New in', PRODUCTS),
    features('why', 'Why women shop here', [
        ('heart', 'Local designers', 'More than half our rails are made in South Africa.'),
        ('award', 'Quality you can feel', 'Natural fabrics and careful finishing, chosen piece by piece.'),
        ('users', 'Sizes 6 to 22', 'Beautiful clothes for real bodies.'),
        ('smile', 'Personal styling', 'One-on-one sessions to build a wardrobe that works.'),
        ('truck', 'Delivered countrywide', 'Free over R1,000, in 2–4 working days.'),
        ('check', 'Easy exchanges', 'Fourteen days to exchange in store or by courier.'),
    ]),
    gallery('lookbook', 'The season’s lookbook', [l1, l2, evening, l3, denim, shoes]),
    image_text('styling', 'Book a styling session', 'Tell us about your week, your shape and what you love. Our stylist pulls pieces before you arrive and helps you build outfits that work together — no pressure to buy.', styling, button=('Book a session', '/styling')),
    facts_bar('numbers', 'Loved by our clients', [('4.9★', 'Google rating'), ('30+', 'local designers'), ('6–22', 'size range'), ('14 days', 'to exchange')]),
    image_text('designers', 'Meet our designers', 'We work closely with designers from Johannesburg to Cape Town. When you buy their work, you support small studios and the seamstresses they employ.', designer, side='left', button=('Our designers', '/designers')),
    said(t, 'home', 'What our clients say', [
        ('I left with three outfits that work for the office and the weekend. Best styling session ever.', 'Naledi K.', 'Styling client', 5),
        ('Finally a boutique that stocks beautiful clothes in my size.', 'Busisiwe M.', 'Size 20', 5),
        ('Gorgeous packaging, fast delivery, and the dress fits perfectly.', 'Carla V.', 'Online order', 5),
    ]),
    promo('promo', 'Spring edit: 15% off selected dresses this week.', 'Shop dresses', '/shop'),
    open_hours(t, 'home', [('09:00', '18:00')] * 5 + [('09:00', '16:00'), ('10:00', '14:00')]),
    cta('shop', 'Find your next favourite', 'Shop online, or visit us in store for styling.', 'Shop new in', '/shop'),
], seo_title='Women’s fashion boutique in Rosebank — local designers', seo_description='Clothing and accessories from South African designers, sizes 6–22, with personal styling and free delivery over R1,000.')

t.page('shop', 'Shop', [
    hero('centered', 'Shop', 'New arrivals every week. Free delivery over R1,000.', ('Book styling', '/styling')),
    shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'),
    features('promise', 'Shop with confidence', [('truck', 'Fast delivery', '2–4 working days.'), ('check', '14-day exchanges', 'In store or by courier.'), ('shield', 'Secure checkout', 'Card, EFT or pay later.')]),
], seo_title='Shop online — new arrivals', seo_description='Shop dresses, two-pieces, denim, shoes and accessories online.')

t.page('collections', 'Collections', [
    hero('split', 'Collections', 'Curated edits for every part of your life.', ('Shop now', '/shop'), images=[evening]),
    features('edits', 'Shop by edit', [
        ('sparkles', 'Workwear', 'Tailoring that moves from boardroom to dinner.'),
        ('flower', 'Weekend', 'Easy dresses, linen and denim.'),
        ('gem', 'Occasion', 'Evening gowns, wedding guest and matric dance.'),
        ('bag', 'Accessories', 'Bags, jewellery and scarves to finish a look.'),
    ]),
    gallery('looks', 'Looks we love', [l1, l2, l3, evening, denim, shoes]),
    text('fit', 'Finding your fit', 'Our size guide is on every product, but bodies are different. Send us your measurements or a photo on WhatsApp and we’ll tell you honestly how a piece will fit — or which size to choose.'),
], seo_title='Collections — workwear, weekend and occasion', seo_description='Shop curated edits for work, weekends and special occasions.')

t.page('styling', 'Personal styling', [
    hero('split', 'Personal styling', 'One-on-one sessions in store or on video.', ('Book a session', '/visit'), images=[styling]),
    offers(t, 'styling', 'sessions', 'Sessions', [
        ('Style session', ['60 minutes in store', 'Pieces pulled before you arrive'], 0, False, 'Book', '/visit'),
        ('Wardrobe edit', ['We visit your home', 'Sort, style and shopping list'], 1500, True, 'Book', '/visit'),
        ('Occasion styling', ['A look for a wedding or event', 'Accessories included'], 450, False, 'Book', '/visit'),
    ], intro='The style session is free; the fee for others comes off what you buy.'),
    steps('how', 'How it works', [('Tell us about you', 'Your style, size and the occasion.'), ('We prepare', 'Pieces pulled in your size.'),
                                  ('Try on, no pressure', 'Mix and match with our stylist.'), ('Go home ready', 'With outfit ideas, even if you don’t buy.')]),
    image_text('fitting', 'A relaxed fitting room', 'Our fitting rooms are big, well-lit and private, with a comfortable seat for whoever came along.', fitting, side='left'),
], seo_title='Personal styling sessions', seo_description='Free in-store style sessions, wardrobe edits and occasion styling.')

t.page('designers', 'Our designers', [
    hero('split', 'Our designers', 'Made in South Africa, by people we know.', ('Shop local', '/shop'), images=[designer]),
    text('local', 'Why local matters', 'Every local piece we sell supports a small studio, its pattern-makers and seamstresses. We visit our designers, see where their clothes are made and pay them on time — and we tell you who made what on every product.'),
    gallery('studio', 'In the studios', [designer, l2, l1]),
], seo_title='Our South African designers', seo_description='Meet the local designers we stock and why we buy local.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Delivery, exchanges and sizing.', ('Shop now', '/shop')),
    faq('faq', 'FAQs', [
        ('How long does delivery take?', '2–4 working days in main centres; free over R1,000.'),
        ('Can I exchange something?', 'Yes, within 14 days with the tags on, in store or by courier.'),
        ('Do you do refunds?', 'Faulty items are refunded; otherwise we offer an exchange or credit.'),
        ('Do you have a size guide?', 'Yes, on every product page — or ask us on WhatsApp.'),
    ]),
    image_text('packaging', 'Gift wrapping', 'Every order is wrapped in tissue in a reusable bag. Add a handwritten card for free at checkout.', packaging, side='left'),
], menu=False)

t.page('visit', 'Visit & contact', [
    hero('centered', 'Visit the boutique', 'Free parking and a cappuccino while you browse.', ('Book styling', '/styling')),
    quote('Book a styling session', 'We confirm on WhatsApp.', ['Style session', 'Wardrobe edit', 'Occasion styling'],
          questions=[('Preferred date', 'date', '', True), ('Your size', 'short', '', False), ('Occasion', 'short', '', False)]),
    reach(t, 'visit', 'Contact us', 'Or message us on WhatsApp.', 'Shop 12, Keyes Art Mile, Rosebank', '011 000 0011', email='hello@example.co.za'),
    open_hours(t, 'visit', [('09:00', '18:00')] * 5 + [('09:00', '16:00'), ('10:00', '14:00')]),
    directions('Find us', 'On the Keyes Art Mile'),
], seo_title='Visit the boutique', seo_description='Address, opening hours and styling bookings.')
t.page('about', 'About', [
    hero('split', 'About the boutique', 'A boutique for women who love clothes that last.', ('Shop now', '/shop'), images=[store]),
    text('story', 'Our story', 'Lerato opened the boutique after fifteen years as a fashion buyer, tired of clothes that fell apart after a season. She wanted a shop where every piece was chosen for its fabric, its fit and the story behind it — and where women of every size felt welcome.\n\nToday the boutique stocks more than thirty South African designers alongside a handful of international labels we love, and our styling sessions have dressed brides, CEOs and first-day-at-work graduates.'),
    features('values', 'What we stand for', [('heart', 'Every body', 'Sizes 6 to 22 on every rail.'), ('leaf', 'Slow fashion', 'Fewer, better pieces.'), ('award', 'Local first', 'Most of what we sell is made here.')]),
], seo_title='About the boutique', seo_description='A boutique of lasting clothes for every body, mostly made in South Africa.')
menu_items(t, [('Shop', 'shop'), ('Collections', 'collections'), ('Styling', 'styling'), ('Designers', 'designers'), ('Visit', 'visit')])
footer_links(t, [('Shop', 'shop'), ('About', 'about'), ('FAQs', 'faqs'), ('Visit', 'visit')])
t.write()

# ───────────────────────── General store ─────────────────────────
t = T('retail', 'retail-general-store', 'General store', 2,
      'Friendly and practical, for neighbourhood and general stores: what we stock, specials, services and delivery.',
      '#EA580C', '#15803D', 'bold', 'soft')
t.button = ('See specials', '/specials')
t.sample('Valley General Dealer', 'Harrismith')
counter = t.img('counter', 'Serving a customer at the counter', 'A shopkeeper at the counter serving a customer', 'shopkeeper serving customer counter', 'smile')
shelves = t.img('shelves', 'Well-stocked shelves', 'Well-stocked shelves', 'general store shelves', 'package')
hardware = t.img('hardware', 'Hardware and tools', 'Hardware: tools, nails, paint', 'hardware store tools shelves', 'wrench')
farm = t.img('farm', 'Animal feed and farm supplies', 'Animal feed bags and farm supplies', 'animal feed bags farm store', 'wheat')
school = t.img('school', 'School uniforms and stationery', 'School shoes, uniforms and stationery', 'school stationery supplies shop', 'pencil')
kitchen = t.img('kitchen', 'Pots and kitchenware', 'Pots, buckets and kitchenware', 'pots kitchenware shop', 'utensils')
gas = t.img('gas', 'Gas bottles for refill', 'LP gas cylinders for refill or exchange', 'lpg gas cylinders store', 'flame')
outside = t.img('outside', 'The store from the street', 'The front of a country general store', 'country general store front', 'store')
team = t.img('team', 'Our friendly team', 'Shop staff, friendly, in the aisles', 'store staff smiling aisle', 'users')
delivery = t.img('delivery', 'Loading a bakkie for delivery', 'Goods loaded onto a bakkie for a farm delivery', 'bakkie loaded supplies farm', 'truck')

PRODUCTS = [('LP gas refill, 9 kg', 320, None, 'gas'), ('Cattle feed, 40 kg', 285, 310, 'farm'), ('School shoes', 399, None, 'school'),
            ('Paint, 5 L', 450, 499, 'hardware'), ('Potjie pot no. 3', 650, None, 'kitchen'), ('Bucket, 20 L', 75, None, 'kitchen')]

t.page('home', 'Home', [
    hero('split', 'Everything you need, under one roof',
         'Groceries, hardware, farm supplies, school things and gas — with friendly advice and delivery to farms around town.',
         ('See specials', '/specials'), ('What we stock', '/departments'), [counter],
         facts=('Open 7 days', 'Gas refills while you wait', 'Farm delivery on Thursdays')),
    facts_bar('numbers', 'Serving the valley', [('1962', 'trading since'), ('8,000+', 'products'), ('7 days', 'a week'), ('Thursday', 'farm deliveries')]),
    features('departments', 'Under one roof', [
        ('bag', 'Groceries', 'Everyday food, cold drinks and household basics.'),
        ('home', 'Hardware', 'Tools, paint, plumbing and building supplies.'),
        ('wheat', 'Farm & feed', 'Animal feed, seed, fencing and vet supplies.'),
        ('award', 'School', 'Uniforms, shoes and stationery lists packed for you.'),
        ('flame', 'Gas & fuel', 'LP gas refills and exchanges, paraffin and charcoal.'),
        ('utensils', 'Kitchen & home', 'Pots, potjies, buckets and bedding.'),
    ]),
    shop(t, 'home', 'specials', 'Specials this week', PRODUCTS),
    image_text('advice', 'Advice from people who know', 'Ask our team which feed suits your cattle, which paint will cover damp walls or how to fix a leaking tap — we’ve been helping the valley since 1962.', team, button=('Meet the team', '/about')),
    gallery('store', 'Around the store', [shelves, hardware, farm, school, kitchen, gas]),
    steps('delivery', 'Farm delivery', [('Send your order', 'By Wednesday 16:00.'), ('We pack it', 'And confirm the total.'),
                                        ('Delivered Thursday', 'To farms within 40 km.'), ('Pay your way', 'Account, EFT or card.')]),
    said(t, 'home', 'What customers say', [
        ('My grandfather shopped here. They still know exactly what my farm needs.', 'Johan P.', 'Farmer', 5),
        ('They packed my children’s whole stationery list — saved me hours.', 'Thandiwe M.', 'Back to school', 5),
    ]),
    promo('promo', 'Back to school: 10% off stationery packs until the end of January.', 'See specials', '/specials'),
    open_hours(t, 'home', [('07:00', '18:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    cta('visit', 'Pop in, or let us deliver', 'Specials change every week.', 'See specials', '/specials'),
], seo_title='General dealer in Harrismith — groceries, hardware and farm supplies', seo_description='Groceries, hardware, farm supplies, school things and gas under one roof, with farm delivery on Thursdays.')

t.page('specials', 'Specials', [
    hero('split', 'This week’s specials', 'Valid Monday to Saturday while stocks last.', ('Visit the store', '/visit'), images=[shelves]),
    shop(t, 'specials', 'products', 'Specials', PRODUCTS, limit='up-to-12'),
], seo_title='Weekly specials', seo_description='This week’s specials on gas, feed, hardware, school and kitchen.')

t.page('departments', 'What we stock', [
    hero('split', 'What we stock', 'More than 8,000 products across six departments.', ('Ask about an item', '/visit'), images=[hardware]),
    image_text('farm', 'Farm & feed', 'Cattle, sheep, poultry and pet feed, seed and fertiliser, fencing, troughs and vet supplies. Bulk orders delivered to your farm.', farm, side='left'),
    image_text('school', 'School', 'Uniforms for the local schools, school shoes and stationery. Drop off your list and we’ll pack it while you shop.', school),
    image_text('gas', 'Gas', 'LP gas refills and exchanges from 3 kg to 48 kg, done safely while you wait.', gas, side='left'),
    image_text('kitchen', 'Kitchen & home', 'Cast-iron potjies in every size, enamel and aluminium pots, buckets, basins, bedding and blankets for cold winter nights. We also stock braai grids, charcoal and firelighters for weekends at home.', kitchen),
    text('building', 'Building & repairs', 'Cement, sand, bricks on order, plumbing fittings, electrical cable and globes, paint, brushes and roofing screws. Bring a photo or the broken part and we’ll find the right replacement. For bigger building jobs, we can quote and deliver to site on Thursdays with the farm run.'),
    text('order', 'Can’t find something?', 'If we don’t stock it, we’ll try to order it in — usually within a week. Ask at the counter or send a WhatsApp.'),
], seo_title='What we stock — groceries, hardware, farm, school and gas', seo_description='Six departments under one roof, with special orders on request.')

t.page('services', 'Services', [
    hero('split', 'Services', 'More than a shop.', ('Visit the store', '/visit'), images=[delivery]),
    features('services', 'At the store', [
        ('flame', 'Gas refills', 'All sizes, while you wait.'), ('phone', 'Airtime & electricity', 'All networks and prepaid tokens.'),
        ('truck', 'Farm delivery', 'Thursdays, within 40 km.'), ('wallet', 'Accounts', 'Monthly accounts for farms and businesses.'),
        ('package', 'Parcel collection', 'Collect and drop off courier parcels.'), ('check', 'Key cutting', 'While you wait.'),
    ]),
    text('accounts', 'Monthly accounts', 'Farms, schools and small businesses can open a monthly account with a simple form and two trade references. You sign for goods at the till or on delivery, get a statement on the first of the month and pay by EFT within thirty days. Accounts can have more than one authorised buyer, so your farm manager or foreman can collect supplies without a trip to the office.'),
], seo_title='Store services — gas, accounts and delivery', seo_description='Gas refills, airtime, farm delivery, accounts, parcels and key cutting.')

t.page('about', 'About', [
    hero('split', 'Since 1962', 'Three generations serving the valley.', ('Visit us', '/visit'), images=[outside]),
    text('story', 'Our story', 'The store opened in 1962 selling flour, paraffin and fencing wire to farms around town. It has grown with the valley, but some things haven’t changed: we open early, we know our customers, and we’ll always try to find what you need.'),
    gallery('store', 'The store', [outside, counter, team, delivery]),
], seo_title='About the store', seo_description='A family general dealer serving the valley since 1962.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Delivery, accounts and services.', ('Visit us', '/visit')),
    faq('faq', 'FAQs', [
        ('Where do you deliver?', 'To farms and homes within 40 km on Thursdays.'),
        ('Can I open an account?', 'Yes — monthly accounts for farms and businesses.'),
        ('Do you exchange gas bottles?', 'Yes, all major brands.'),
    ]),
], menu=False)

t.page('visit', 'Visit', [
    hero('centered', 'Visit the store', 'Plenty of parking, including for trailers.', ('Call us', '/visit')),
    quote('Order for delivery', 'Send your list by Wednesday 16:00.', ['Farm order', 'Hardware', 'School list', 'Other'],
          questions=[('Farm / address', 'short', '', True), ('Your list', 'long', '', True)]),
    reach(t, 'visit', 'Contact the store', 'WhatsApp us your list.', '45 Warden Street, Harrismith', '058 000 0058'),
    open_hours(t, 'visit', [('07:00', '18:00')] * 5 + [('07:00', '15:00'), ('08:00', '13:00')]),
    directions('Find us', 'On the main road, next to the co-op'),
], seo_title='Visit the store', seo_description='Address, opening hours and delivery orders.')
t.page('farm', 'Farm & feed', [
    hero('split', 'Farm & feed', 'Feed, seed, fencing and vet supplies — with advice from people who farm.', ('Order for delivery', '/visit'), images=[farm]),
    priced(t, 'farm', 'feed', 'Popular feed', [('Cattle feed, 40 kg', 'Production lick.', '', 285), ('Sheep pellets, 40 kg', '', '', 260),
                                               ('Layer mash, 50 kg', '', '', 410), ('Dog food, 25 kg', '', '', 520)], note='Bulk prices for 20 bags or more.'),
    text('advice', 'Feeding through winter', 'In winter, veld grass loses most of its protein. A protein lick helps cattle hold their condition until the spring rains. Ask us how much to feed for your herd size and we’ll work out a monthly order — delivered on Thursdays so you don’t lose a day in town.'),
    features('supplies', 'Also in stock', [('home', 'Fencing', 'Wire, droppers and gates.'), ('droplets', 'Water', 'Troughs, tanks and fittings.'), ('shield', 'Vet supplies', 'Dips, dosing and first aid.')]),
], seo_title='Farm supplies and animal feed', seo_description='Cattle, sheep, poultry and pet feed, fencing, water and vet supplies with farm delivery.')
menu_items(t, [('Specials', 'specials'), ('What we stock', 'departments'), ('Services', 'services'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('Specials', 'specials'), ('Farm & feed', 'farm'), ('FAQs', 'faqs'), ('Visit', 'visit')])
t.write()

# ───────────────────────── Gifts & homeware ─────────────────────────
t = T('retail', 'retail-gifts-homeware', 'Gifts & homeware', 3,
      'Curated and stylish: an online shop of gifts, décor and handmade goods, with gift wrapping and corporate gifts.',
      '#9A3412', '#0F766E', 'editorial', 'soft')
t.button = ('Shop gifts', '/shop')
t.sample('Ubuntu Home & Co.', 'Cape Town')
hero_img = t.img('hero', 'Styled homeware: baskets and ceramics', 'Styled homeware: baskets, ceramics, cushions', 'african homeware baskets ceramics styled', 'home')
maker = t.img('maker', 'A maker weaving a basket', 'A maker weaving or crafting', 'woman weaving basket africa', 'hand')
baskets = t.img('baskets', 'Woven baskets', 'Woven baskets', 'woven baskets african', 'shopping-basket')
ceramics = t.img('ceramics', 'Handmade ceramic bowls', 'Handmade ceramic bowls or mugs', 'handmade ceramic bowls', 'coffee')
cushions = t.img('cushions', 'Printed cushions on a sofa', 'Printed cushions on a sofa', 'printed cushions sofa', 'sofa')
candles = t.img('candles', 'Scented candles', 'Scented candles', 'scented candles jars', 'flame')
giftbox = t.img('giftbox', 'A wrapped gift box', 'A gift box beautifully wrapped', 'gift box wrapped ribbon kraft', 'gift')
corporate = t.img('corporate', 'Corporate gift hampers', 'Branded corporate gift hampers', 'corporate gift hamper', 'package')
beads = t.img('beads', 'Beaded jewellery', 'Handmade beaded jewellery', 'african beaded jewellery', 'gem')
table = t.img('table', 'A table styled for dinner', 'A dinner table styled with homeware', 'table setting homeware styled', 'utensils')
studio = t.img('studio', 'Our studio and shop', 'The shop or studio interior', 'homeware shop interior', 'store')

PRODUCTS = [('Woven ilala basket', 450, None, 'baskets'), ('Handmade ceramic bowl set', 520, None, 'ceramics'), ('Shweshwe cushion cover', 320, 380, 'cushions'),
            ('Rooibos & vanilla candle', 240, None, 'candles'), ('Beaded necklace', 290, None, 'beads'), ('Gift box — Home comforts', 850, None, 'giftbox')]

t.page('home', 'Home', [
    hero('split', 'Gifts and homeware, made by hand in South Africa',
         'Baskets, ceramics, textiles and candles from makers across the country — wrapped beautifully and delivered to your door.',
         ('Shop gifts', '/shop'), ('Corporate gifts', '/corporate'), [hero_img],
         facts=('Free gift wrapping', 'Delivered countrywide in 2–4 days', 'Fair prices paid to makers')),
    shop(t, 'home', 'bestsellers', 'Bestsellers', PRODUCTS),
    features('why', 'Why shop with us', [
        ('hand', 'Handmade', 'Every piece is made by hand, so no two are exactly the same.'),
        ('heart', 'Fair to makers', 'We pay makers upfront, at prices they set.'),
        ('gift', 'Gift-ready', 'Free wrapping and a handwritten card on every order.'),
        ('truck', 'Fast delivery', 'Countrywide in 2–4 working days.'),
        ('leaf', 'Natural materials', 'Grass, clay, cotton and beeswax.'),
        ('award', 'Corporate gifts', 'Hampers for clients and teams, with your branding.'),
    ]),
    image_text('makers', 'Meet the makers', 'Our baskets are woven by a women’s co-operative in northern KZN, our ceramics are thrown in a studio in Woodstock, and our candles are poured by hand in our own workshop.', maker, button=('Our makers', '/makers')),
    gallery('home', 'In real homes', [table, cushions, baskets, ceramics, candles, beads]),
    offers(t, 'home', 'boxes', 'Gift boxes', [
        ('Little thank you', ['Candle', 'Hand cream', 'Card'], 450, False, 'Shop', '/shop'),
        ('Home comforts', ['Ceramic mug', 'Rooibos tea', 'Candle', 'Throw'], 850, True, 'Shop', '/shop'),
        ('New home', ['Basket', 'Bowl set', 'Candle', 'Card'], 1250, False, 'Shop', '/shop'),
    ]),
    facts_bar('numbers', 'Made with love', [('60+', 'makers'), ('12,000', 'gifts sent'), ('4.9★', 'reviews'), ('2–4 days', 'delivery')]),
    said(t, 'home', 'What customers say', [
        ('The basket is even more beautiful in person, and the wrapping made my mom cry.', 'Ayanda K.', 'Gift order', 5),
        ('We sent 120 client hampers — every one arrived perfect.', 'Marketing manager', 'Corporate gifts', 5),
    ]),
    promo('promo', 'Free delivery on all orders over R750 this month.', 'Shop now', '/shop'),
    cta('shop', 'Find the perfect gift', 'Handmade, wrapped and delivered.', 'Shop gifts', '/shop'),
], seo_title='Handmade gifts and homeware from South African makers', seo_description='Baskets, ceramics, cushions, candles and gift boxes, handmade in South Africa and delivered countrywide.')

t.page('shop', 'Shop', [
    hero('centered', 'Shop', 'Free gift wrapping on every order.', ('Gift boxes', '/gift-boxes')),
    shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'),
    features('promise', 'Good to know', [('gift', 'Gift wrapping', 'Free, with a handwritten card.'), ('truck', 'Delivery', '2–4 working days.'), ('check', 'Returns', '14 days, unused.')]),
], seo_title='Shop handmade gifts and homeware', seo_description='Shop baskets, ceramics, textiles, candles and jewellery online.')

t.page('gift-boxes', 'Gift boxes', [
    hero('split', 'Gift boxes', 'Ready-made boxes for every occasion, or build your own.', ('Shop gift boxes', '/shop'), images=[giftbox]),
    offers(t, 'gift-boxes', 'boxes', 'Our boxes', [
        ('Little thank you', ['Candle', 'Hand cream', 'Card'], 450, False, 'Shop', '/shop'),
        ('Home comforts', ['Mug', 'Rooibos tea', 'Candle', 'Throw'], 850, True, 'Shop', '/shop'),
        ('New home', ['Basket', 'Bowl set', 'Candle', 'Card'], 1250, False, 'Shop', '/shop'),
        ('New baby', ['Muslin wraps', 'Knitted toy', 'Card'], 650, False, 'Shop', '/shop'),
    ]),
    text('build', 'Build your own box', 'Choose any three products and we’ll pack them in a gift box with tissue and a handwritten card. Tell us the occasion and we’ll suggest something.'),
], seo_title='Gift boxes for every occasion', seo_description='Ready-made gift boxes for thank-yous, new homes and new babies, or build your own.')

t.page('corporate', 'Corporate gifts', [
    hero('split', 'Corporate gifts', 'Handmade hampers for clients and teams, branded and delivered.', ('Ask for a quote', '/contact'), images=[corporate]),
    steps('how', 'How it works', [('Tell us your budget', 'And how many gifts.'), ('Choose a box', 'Or we design one.'), ('Add your branding', 'Cards, stickers or ribbons.'), ('We deliver', 'To one office or many addresses.')]),
    text('ideas', 'Gift ideas by budget', 'Under R300: a hand-poured candle or a beaded keyring with a branded card. R300 to R600: a ceramic mug with rooibos tea and honey, or a small woven basket filled with treats. Over R600: our Home comforts box or a custom hamper with a throw, ceramics and a candle. We can pack each box with a printed note from your CEO and deliver to home addresses for remote teams.'),
    features('why', 'Why companies choose us', [('heart', 'Meaningful', 'Gifts with a story behind them.'), ('award', 'Supplier-ready', 'Tax invoices and B-BBEE documents.'), ('truck', 'Logistics handled', 'Delivery to every address.')]),
], seo_title='Corporate gifts and branded hampers', seo_description='Handmade corporate gift hampers, branded and delivered to your clients and teams.')

t.page('makers', 'Our makers', [
    hero('split', 'Our makers', 'More than sixty makers across South Africa.', ('Shop now', '/shop'), images=[maker]),
    text('fair', 'Fair to makers', 'We buy upfront at prices makers set, so they’re never waiting for things to sell. Each product page tells you who made it and where.'),
    gallery('studio', 'Workshops and studios', [maker, ceramics, beads, studio]),
], seo_title='Meet our makers', seo_description='The weavers, potters and beaders behind our products.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Delivery, wrapping and returns.', ('Shop now', '/shop')),
    faq('faq', 'FAQs', [
        ('Can you send a gift straight to someone?', 'Yes — add their address and a message at checkout. We never include the price.'),
        ('How long does delivery take?', '2–4 working days in main centres.'),
        ('Can I return something?', 'Within 14 days, unused and in its packaging.'),
    ]),
], menu=False)

t.page('contact', 'Contact', [
    hero('centered', 'Contact us', 'Questions, corporate quotes or a visit to the studio.', ('Shop now', '/shop')),
    quote('Corporate gift quote', 'We reply within one working day.', ['Client gifts', 'Team gifts', 'Event gifts'],
          questions=[('Company', 'short', '', True), ('Number of gifts', 'short', '', True), ('Budget per gift', 'short', '', False), ('Date needed', 'date', '', True)]),
    reach(t, 'contact', 'Contact us', 'Studio visits by appointment.', '88 Albert Road, Woodstock, Cape Town', '021 000 0021', email='hello@example.co.za'),
], seo_title='Contact and corporate quotes', seo_description='Contact us or ask for a corporate gift quote.')
t.page('care', 'Caring for handmade', [
    hero('split', 'Caring for handmade things', 'A little care keeps handmade pieces beautiful for years.', ('Shop now', '/shop'), images=[baskets]),
    text('baskets', 'Woven baskets', 'Keep baskets out of direct sunlight and away from damp. Dust them with a soft brush and, if they dry out, mist lightly with water and let them dry in the shade. Ilala palm baskets soften and darken beautifully with age.'),
    text('ceramics', 'Ceramics', 'Our ceramics are food-safe and dishwasher-safe, but hand-washing keeps the glaze bright for longer. Avoid sudden temperature changes — don’t put a cold bowl straight into a hot oven.'),
    text('textiles', 'Textiles and candles', 'Wash shweshwe and cotton cushion covers inside out on a cold, gentle cycle and dry them in the shade. Trim candle wicks to 5 mm before lighting and burn them for at least two hours the first time, so they melt evenly.'),
], seo_title='Caring for handmade baskets, ceramics and textiles', seo_description='How to look after woven baskets, ceramics, textiles and candles.')
t.page('about', 'About', [
    hero('split', 'About us', 'A shop for gifts with a story.', ('Shop now', '/shop'), images=[studio]),
    text('story', 'Our story', 'We started at a weekend market with a table of baskets from one co-operative. Customers loved knowing who made what, so we kept the stories with the products. Today we work with more than sixty makers and send gifts all over South Africa — each one wrapped by hand in our Woodstock studio.'),
], seo_title='About us', seo_description='A gift and homeware shop built around makers’ stories.')
menu_items(t, [('Shop', 'shop'), ('Gift boxes', 'gift-boxes'), ('Corporate', 'corporate'), ('Makers', 'makers'), ('Contact', 'contact')])
footer_links(t, [('Shop', 'shop'), ('Care guide', 'care'), ('About', 'about'), ('FAQs', 'faqs'), ('Contact', 'contact')])
t.write()

write_slots()
print('ok')
