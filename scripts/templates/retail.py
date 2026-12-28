"""Retail — Sprint 133f: the shop redesign. Three designs, each built to sell:

A  Fashion boutique (Ama Studio, Maboneng) — Luxury: categories as choices on the first screen (they open the shop on that
   category), bestsellers with prices, the size promise, delivery and returns, the studio, styling and visit.
B  Corner shop & grocer (Mama Thandi's, Mamelodi East) — Bold: "Your groceries, delivered in an hour" with aisle choices,
   this week's specials, how WhatsApp orders work, airtime and electricity, delivery area, hours.
C  Gifts & homeware (Weave & Clay, Durban) — Modern minimal: gifts by occasion, bestsellers, the makers behind them,
   gift wrapping and nationwide delivery, corporate gifts.

Prices, reviews and addresses are the example shop's and show only in previews; owners' products come from their own
shop. The three keys are rebuilt in place.
"""
from lib import *


def closing(id, kicker, heading, text, photo, label, href, second):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def choose(t, kicker, heading, text, photo, chips, label, button, second=('', '')):
    return sig(hero('picker', heading, text, button, second, images=[photo], facts=chips), kicker=kicker, factsLabel=label)


# ───────────────────────── A · Fashion boutique — Ama Studio (Luxury) ─────────────────────────
t = T('retail', 'retail-boutique', 'Fashion boutique', 1,
      'A fashion boutique that sells online: categories as choices on the first screen, bestsellers with prices, sizes 6–22 '
      'with a fit guide, delivery and free returns, the studio, styling appointments and click & collect.',
      '#2E2A26', '#C9A27E', 'couture', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Easy dresses, linen and denim, designed and sewn in our Maboneng studio in small runs. Sizes 6 to 22.'
t.button = ('Shop new in', '/new-in')
t.sample('Ama Studio', 'Maboneng')
t.footer_contact = dict(address='Fox Street, Maboneng, Johannesburg', phone='011 000 0633', whatsapp='084 000 0633',
                        instagram='amastudio', hours='Tue–Sat 10:00–17:00\nSun 10:00–14:00')
hero_a = t.img('hero-a', 'A woman in a green flowing dress', 'A dress in motion (portrait)', 'woman green dress flowing', 'shirt')
hero_b = t.img('hero-b', 'A happy customer in her new outfit', 'A happy customer (portrait)', 'happy customer outfit', 'smile')
rails = t.img('rails', 'Dresses on the rails in the studio', 'The rails (landscape)', 'dress rails boutique', 'shirt')
choose_a = t.img('choose', 'Choosing an outfit together', 'Choosing (landscape)', 'choosing outfit boutique', 'shirt')
street = t.img('street', 'A styled look on the street', 'A styled look (portrait)', 'styled look street', 'shirt')
sunny = t.img('sunny', 'Out shopping on a sunny day', 'Out shopping (portrait)', 'shopping sunny day', 'shopping-bag')
scarves = t.img('scarves', 'Scarves and accessories on display', 'Accessories (portrait)', 'scarves accessories display', 'gem')
jewellery = t.img('jewellery', 'Gold jewellery on a soft cloth', 'Jewellery (landscape)', 'gold jewellery', 'gem')
bracelets = t.img('bracelets', 'Stacked bracelets on a wrist', 'Bracelets (portrait)', 'bracelets wrist', 'gem')
earrings = t.img('earrings', 'Statement earrings', 'Earrings (portrait)', 'statement earrings', 'gem')
bag = t.img('bag', 'A leather handbag', 'A handbag (portrait)', 'leather handbag', 'shopping-bag')
shirts = t.img('shirts', 'Linen shirts in soft colours on hangers', 'Linen (landscape)', 'linen shirts hangers', 'shirt')
studio = t.img('studio', 'A bright studio with plants and a rail of clothes', 'The studio (landscape)', 'bright clothing studio plants', 'store')
denim = t.img('denim', 'Folded denim in a stack', 'Denim (portrait)', 'folded denim stack', 'shirt')
model = t.img('model', 'A woman in a white tee at golden hour', 'Basics (portrait)', 'woman white tee golden hour', 'shirt')
mono = t.img('mono', 'A rail of clothes in black and white', 'The collection (landscape)', 'clothing rail black white', 'shirt')

A_CATS = ['Dresses', 'Tops & linen', 'Denim', 'Accessories']
A_BEST = [('Emerald wrap dress', 890, None, 'hero-a', ('8', '10', '12', '14', '16')), ('Linen relaxed shirt', 620, None, 'shirts', ('S', 'M', 'L', 'XL')),
          ('High-rise straight jeans', 750, 990, 'denim', ('28', '30', '32', '34')), ('Everyday white tee', 280, None, 'model', ('XS', 'S', 'M', 'L', 'XL')),
          ('Gold hoop earrings', 340, None, 'earrings'), ('Leather tote', 1450, None, 'bag')]  # 134a: sizes in stock on the cards

t.page('home', 'Home', [
    promo('promo', 'Free delivery over R800 · Easy 30-day returns · Pay with card, EFT or SnapScan.', 'Shop new in', '/new-in'),
    choose(t, 'New summer collection', 'Made in Joburg. Made to be worn.', 'Easy dresses, linen and denim, designed and sewn in our Maboneng studio in small runs. Sizes 6 to 22.',
           hero_a, A_CATS, 'Shop by category', ('Shop new in', '/new-in'), ('Find your size', '/sizes')),
    stats('promise', 'Shop with confidence', [('2–4 days', 'delivery, free over R800'), ('30 days', 'free returns'), ('6–22', 'sizes, with a fit guide'), ('Collect', 'from the studio')]),
    sig(shop(t, 'home', 'best', 'New this week', A_BEST, intro='Small runs — when a size sells out, it may not come back.'), layout='shelf', kicker='New in', linkLabel='Shop all new in', linkHref='/new-in'),
    sig(cards(t, 'home', 'cats', 'Shop by category', 'Find your next favourite.', [
        ('Dresses', 'Wrap, slip and shirt dresses for every day.', rails, 0, '/new-in?service=Dresses'),
        ('Tops & linen', 'Breathable linen and soft cotton.', shirts, 0, '/new-in?service=Tops%20%26%20linen'),
        ('Denim', 'High-rise, straight and wide-leg.', denim, 0, '/new-in?service=Denim')]), layout='mosaic'),
    sig(image_text('studio', 'Sewn in Maboneng', 'Every piece is cut and sewn by our team of six in a studio on Fox Street. Small runs mean less waste — and that you won’t meet your dress at every party.', studio, side='left', button=('Our story', '/about')),
        layout='overlap', kicker='The studio', image2=choose_a['src'], image2Alt=choose_a['alt']),
    sig(features('fit', 'Sizes that fit real bodies', [('heart', 'Sizes 6–22', 'Every style, every size.'), ('check', 'Fit guide', 'Measurements on every page.'),
                                                      ('message', 'Ask us', 'WhatsApp for fit advice.'), ('gift', 'Free returns', 'Within 30 days.')]), layout='icons', kicker='Fit'),
    sig(said(t, 'home', 'Customers say', [('The wrap dress fits like it was made for me — in a size 18.', 'Nomvula', 'Johannesburg', 5),
                                          ('Arrived in two days, and returning a size was free and easy.', 'Claire', 'Cape Town', 5),
                                          ('Beautiful linen, and I love that it’s made locally.', 'Thando', 'Durban', 5)]), layout='cards', kicker='Reviews'),
    sig(gallery('look', 'Wear it your way', [street, sunny, hero_b, scarves, bracelets, mono]), layout='strip', kicker='@amastudio', linkLabel='', linkHref=''),
    sig(faq('faq', 'Good to know', [('How long does delivery take?', '2–4 working days, free over R800.'), ('Can I return something?', 'Yes, free within 30 days.'),
                                    ('Can I try on in person?', 'Yes — visit the studio, or book a styling session.')]), layout='split', kicker='Questions', intro='Delivery, returns and fittings.', linkLabel='All questions', linkHref='/faqs'),
    closing('shop', 'New in', 'New pieces every Friday.', 'Shop online, or try on at the studio.', model, 'Shop new in', '/new-in', ('Visit the studio', '/visit')),
], seo_title='Locally made women’s clothing — Ama Studio, Maboneng', seo_description='Dresses, linen and denim designed and sewn in Johannesburg. Sizes 6–22, free delivery over R800, 30-day returns.')


def a_hero(heading, text, photo):
    return choose(t, 'Ama Studio', heading, text, photo, A_CATS, 'Shop by category', ('Shop new in', '/new-in'))


t.page('new-in', 'Shop', [
    a_hero('Shop', 'Dresses, linen, denim and accessories — new pieces every Friday.', rails),
    sig(shop(t, 'new-in', 'all', 'Everything', A_BEST + [('Slip dress', 790, None, 'street'), ('Silk scarf', 380, None, 'scarves'), ('Stacking bracelets', 290, None, 'bracelets')], limit='all'), layout='grid'),
])

t.page('accessories', 'Accessories', [
    a_hero('Accessories', 'Jewellery, scarves and bags to finish the look.', jewellery),
    sig(shop(t, 'accessories', 'acc', 'Accessories', [('Gold hoop earrings', 340, None, 'earrings'), ('Leather tote', 1450, None, 'bag'), ('Silk scarf', 380, None, 'scarves'), ('Stacking bracelets', 290, None, 'bracelets')]), layout='shelf'),
])

t.page('sizes', 'Size guide', [
    a_hero('Size guide', 'Sizes 6 to 22 — measure once, shop with confidence.', model),
    text('how', 'How to measure', 'Measure your bust at the fullest point, your waist at the narrowest, and your hips at the widest. Between sizes? Take the larger for wrap styles and the smaller for stretch denim — or WhatsApp us and we’ll help.'),
    features('fits', 'Our fits', [('heart', 'Relaxed', 'Room to move — linen and shirts.'), ('star', 'Tailored', 'Close at the waist — dresses.'), ('check', 'Stretch', 'Denim with give.'), ('message', 'Unsure?', 'Ask us on WhatsApp.')]),
])

t.page('styling', 'Styling', [
    a_hero('Personal styling', 'An hour at the studio, a rail chosen for you.', choose_a),
    steps('how', 'How it works', [('Book an hour', 'At the studio, free.'), ('Tell us', 'Your occasion, sizes and colours.'), ('Try on', 'A rail chosen for you.'), ('No pressure', 'Buy only what you love.')]),
    image_text('why', 'Why book', 'Perfect for an event, a new job, or when you just want someone to tell you what works. It’s free.', hero_b, side='right'),
])

t.page('about', 'About', [
    a_hero('Our story', 'A studio on Fox Street since 2017.', studio),
    statement('story', 'Our story', 'Ama started at a kitchen table with one sewing machine and a dress that friends kept asking to borrow. Today six of us cut and sew everything in Maboneng, in small runs, in sizes 6 to 22.',
              signature='Amahle, founder'),
    gallery('studio', 'The studio', [studio, rails, mono, choose_a]),
])

t.page('delivery', 'Delivery & returns', [
    a_hero('Delivery & returns', '2–4 days nationwide, and free returns within 30 days.', sunny),
    text('delivery', 'Delivery', 'Free on orders over R800; R80 below that. Johannesburg orders placed before 12:00 usually arrive the next day. Click & collect from the studio is always free.'),
    text('returns', 'Returns', 'Return anything unworn within 30 days for a refund or exchange — we collect it free of charge.'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Delivery, returns, sizes and the studio.', street),
    faq('faq', 'Questions', [('How long is delivery?', '2–4 working days.'), ('Are returns free?', 'Yes, within 30 days.'), ('What sizes do you make?', '6 to 22.'),
                             ('Can I visit?', 'Tuesday to Sunday on Fox Street.'), ('How do I pay?', 'Card, EFT or SnapScan.'), ('Do you restock?', 'Some styles — join the list on the product page.')]),
])

t.page('visit', 'Visit', [
    a_hero('Visit the studio', 'Fox Street, Maboneng — try on and collect.', choose_a),
    reach(t, 'visit', 'Contact', 'WhatsApp for fit advice and styling bookings.', 'Fox Street, Maboneng, Johannesburg', '011 000 0633', '084 000 0633'),
    open_hours(t, 'visit', [('', '')] + [('10:00', '17:00')] * 5 + [('10:00', '14:00')]),
    directions('Find us', 'Above the coffee roastery on Fox Street'),
])
menu_items(t, [('Shop', 'new-in'), ('Accessories', 'accessories'), ('Size guide', 'sizes'), ('Styling', 'styling'), ('About', 'about'), ('Visit', 'visit')])
footer_links(t, [('Delivery & returns', 'delivery'), ('FAQs', 'faqs'), ('Size guide', 'sizes')])
t.write()


# ───────────────────────── B · Corner shop & grocer — Mama Thandi's (Bold) ─────────────────────────
t = T('retail', 'retail-general-store', 'Corner shop & grocer', 2,
      'A corner shop and grocer that delivers: aisle choices on the first screen, this week’s specials, how WhatsApp orders '
      'work, airtime and prepaid electricity, the delivery area and opening hours.',
      '#B91C1C', '#FACC15', 'bold', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Your corner shop in Mamelodi East — groceries delivered in about an hour, airtime and electricity any time.'
t.button = ('Start my order', '/shop')
t.sample('Mama Thandi’s', 'Mamelodi East')
t.footer_contact = dict(address='Tsamaya Avenue, Mamelodi East, Pretoria', phone='012 000 0634', whatsapp='085 000 0634',
                        hours='Every day 06:00–21:00\nDeliveries until 19:00')
hero_b = t.img('hero', 'The owner smiling behind the counter of her shop', 'The shop and its owner (landscape)', 'shop owner counter smiling', 'store')
counter = t.img('counter', 'The counter with sweets and airtime', 'The counter (portrait)', 'shop counter', 'store')
clipboard = t.img('clipboard', 'Checking stock with a clipboard', 'Stock-taking (portrait)', 'shop stock clipboard', 'clipboard')
busy = t.img('busy', 'A busy morning in the shop', 'A busy morning (portrait)', 'busy shop morning', 'users')
shelves = t.img('shelves', 'Well-stocked shelves', 'The shelves (portrait)', 'shop shelves stocked', 'package')
pantry = t.img('pantry', 'The grocery aisle', 'The aisle (portrait)', 'grocery aisle', 'package')
shopper = t.img('shopper', 'A shopper choosing groceries', 'A shopper (landscape)', 'shopper groceries', 'shopping-cart')
household = t.img('household', 'Cleaning and household goods', 'Household (portrait)', 'household cleaning goods', 'package')
delivery = t.img('delivery', 'A delivery on its way', 'Delivery (landscape)', 'grocery delivery', 'truck')
aisle = t.img('aisle', 'A trolley in a long, bright aisle', 'The aisles (portrait)', 'supermarket aisle trolley', 'shopping-cart')
stock = t.img('stock', 'Shelves of stock in the storeroom', 'The storeroom (portrait)', 'storeroom shelves stock', 'package')

B_AISLES = ['Bread & dairy', 'Meat', 'Fruit & veg', 'Airtime & electricity']
B_SPECIALS = [('2 L milk + 700 g bread', 49.99, 56.98, 'pantry'), ('10 kg maize meal', 129.99, 149.99, 'shelves'), ('2 kg chicken pieces', 89.99, None, 'busy'),
              ('5 kg potatoes', 59.99, None, 'shopper'), ('Washing powder 2 kg', 79.99, 92.99, 'household'), ('2 L cooldrink', 24.99, None, 'counter')]

t.page('home', 'Home', [
    promo('promo', 'Free delivery over R300 within 3 km — every day until 19:00.', 'Start my order', '/shop'),
    choose(t, 'Open every day · deliveries until 19:00', 'Your groceries, delivered in an hour.', 'Bread, milk, airtime, electricity and the full week’s shop — from your corner shop, to your door.',
           hero_b, B_AISLES, 'What do you need?', ('Start my order', '/shop'), ('WhatsApp a list', '/order')),
    sig(shop(t, 'home', 'specials', 'This week’s specials.', B_SPECIALS, intro='Tap to add. Send your order when you’re ready.'), layout='grid', kicker='Specials'),
    steps('how', 'Order in three steps', [('Tap what you need', 'Or write a list.'), ('Send it on WhatsApp', 'We confirm the total.'), ('Pay at the door', 'Cash or card when it arrives.')]),
    stats('facts', 'Good to know', [('1 hour', 'delivery, most orders'), ('3 km', 'delivery area'), ('24/7', 'airtime & electricity'), ('06–21', 'open every day')]),
    sig(cards(t, 'home', 'aisles', 'In the shop', 'Everything for the week.', [
        ('Groceries', 'Maize meal, rice, oil, tins and spices.', pantry, 0, '/shop?service=Groceries'),
        ('Fresh', 'Bread, milk, meat, fruit and veg.', shopper, 0, '/shop?service=Fresh'),
        ('Household', 'Cleaning, toiletries and paraffin.', household, 0, '/shop?service=Household')]), layout='mosaic'),
    sig(image_text('airtime', 'Airtime, data & electricity', 'Buy prepaid electricity, airtime and data at the counter or by WhatsApp — any time we’re open, for any network.', counter, side='left', button=('How to order', '/order')),
        layout='overlap', kicker='Prepaid', image2=clipboard['src'], image2Alt=clipboard['alt']),
    sig(where(t, 'home', 'Where we deliver', 'Within 3 km of the shop.', ['Mamelodi East', 'Nellmapius', 'Mamelodi Gardens', 'Stanza Bopape', 'Phomolong'],
              note='R15 delivery, free over R300.')),
    sig(said(t, 'home', 'Neighbours say', [('I WhatsApp my list before work and it’s at my door when I get home.', 'Lerato', 'Nellmapius', 5),
                                           ('Fair prices and the freshest bread around.', 'Mr Mahlangu', 'Mamelodi East', 5),
                                           ('Electricity at 20:30 when everything else is closed. Lifesaver.', 'Precious', 'Stanza Bopape', 5)]), layout='cards', kicker='Reviews'),
    sig(open_hours(t, 'home', [('06:00', '21:00')] * 7), layout='visit', kicker='Visit', heading='Pop in any day', image=aisle['src'], imageAlt=aisle['alt'], linkLabel='Get directions', linkHref='/visit'),
    closing('order', 'Order now', 'Hungry? Out of bread?', 'Order now — it’s usually at your door within an hour.', delivery, 'Start my order', '/shop', ('WhatsApp a list', '/order')),
], seo_title='Corner shop & grocery delivery in Mamelodi East — Mama Thandi’s', seo_description='Groceries delivered in about an hour, airtime and prepaid electricity, open every day 06:00–21:00.')


def b_hero(heading, text, photo):
    return choose(t, 'Mama Thandi’s', heading, text, photo, B_AISLES, 'What do you need?', ('Start my order', '/shop'))


t.page('shop', 'Shop', [
    b_hero('Shop', 'Tap to add — pay cash or card at the door.', shelves),
    sig(shop(t, 'shop', 'all', 'Everything', B_SPECIALS + [('White bread 700 g', 18.99, None, 'pantry'), ('Eggs, 18', 54.99, None, 'shopper'), ('Rice 2 kg', 39.99, None, 'shelves')], limit='all'), layout='grid'),
])

t.page('specials', 'Specials', [
    b_hero('This week’s specials', 'New specials every Monday.', counter),
    sig(shop(t, 'specials', 'specials', 'Specials', B_SPECIALS), layout='grid'),
    text('when', 'When specials change', 'Every Monday morning, while stocks last. WhatsApp us to get the week’s specials on your phone.'),
])

t.page('order', 'How to order', [
    b_hero('How to order', 'Online, on WhatsApp, or pop in.', clipboard),
    steps('how', 'Three ways to order', [('Online', 'Tap what you need in the shop.'), ('WhatsApp a list', 'Type or photograph your list.'), ('Pop in', 'We’re open 06:00–21:00.')]),
    text('pay', 'Paying', 'Pay cash or card at the door, or by SnapScan. Stokvel and bulk orders: ask for a quote.'),
])

t.page('delivery', 'Delivery', [
    b_hero('Delivery', 'Within 3 km — usually in about an hour.', delivery),
    where(t, 'delivery', 'Delivery areas', 'Within 3 km of the shop.', ['Mamelodi East', 'Nellmapius', 'Mamelodi Gardens', 'Stanza Bopape', 'Phomolong'], note='R15 delivery, free over R300.'),
])

t.page('prepaid', 'Airtime & electricity', [
    b_hero('Airtime & electricity', 'Any network, any time we’re open.', counter),
    features('prepaid', 'Prepaid', [('phone', 'Airtime & data', 'All networks.'), ('star', 'Electricity', 'Prepaid tokens, any amount.'), ('wallet', 'Bills', 'Pay selected accounts.'), ('message', 'By WhatsApp', 'Send your meter number.')]),
])

t.page('about', 'About', [
    b_hero('About us', 'Your neighbourhood shop since 2008.', busy),
    statement('story', 'Our story', 'Mama Thandi opened with one fridge and a shelf of bread in 2008. Today her family runs the shop seven days a week, with delivery on two bikes.', signature='The Ndlovu family'),
    gallery('shop', 'The shop', [hero_b, shelves, aisle, stock]),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Delivery, paying, airtime and bulk orders.', stock),
    faq('faq', 'Questions', [
        ('How fast is delivery?', 'Most orders arrive within an hour; on month-end Fridays it can take a little longer, and we’ll tell you when you order.'),
        ('Is there a minimum order?', 'No minimum — but delivery is free once your order is over R300 within 3 km.'),
        ('How do I pay?', 'Cash or card at the door, or SnapScan. We bring a card machine on every delivery.'),
        ('Can I order on WhatsApp?', 'Yes — type your list or send a photo of it, and we reply with the total before we pack.'),
        ('Do you do bulk or stokvel orders?', 'Yes. Send us your list a week ahead and we’ll quote a bulk price and deliver on the day you choose.'),
        ('Can I buy electricity late at night?', 'Any time until 21:00, at the counter or on WhatsApp with your meter number.')]),
    text('bulk', 'Stokvels, funerals and big events', 'Planning for a stokvel, a funeral or a family celebration? Send us your list and the date, and we’ll put it aside, quote a fair bulk price and deliver it in one go — maize meal, oil, rice, chicken, cooldrinks and everything else on your list.'),
])

t.page('visit', 'Visit', [
    b_hero('Visit us', 'Tsamaya Avenue, Mamelodi East — open every day.', aisle),
    reach(t, 'visit', 'Contact', 'WhatsApp orders until 19:00.', 'Tsamaya Avenue, Mamelodi East, Pretoria', '012 000 0634', '085 000 0634'),
    open_hours(t, 'visit', [('06:00', '21:00')] * 7),
    directions('Find us', 'Next to the taxi rank'),
])
menu_items(t, [('Shop', 'shop'), ('Specials', 'specials'), ('How to order', 'order'), ('Delivery', 'delivery'), ('Airtime & electricity', 'prepaid'), ('Visit', 'visit')])
footer_links(t, [('About', 'about'), ('FAQs', 'faqs'), ('Delivery', 'delivery'), ('Visit', 'visit')])
t.write()


# ───────────────────────── C · Gifts & homeware — Weave & Clay (Modern minimal) ─────────────────────────
t = T('retail', 'retail-gifts-homeware', 'Gifts & homeware', 3,
      'A gifts and homeware shop: gifts by occasion on the first screen, bestsellers, the makers behind each piece, gift '
      'wrapping and nationwide delivery, and corporate gifts.',
      '#7C4A2D', '#E9C46A', 'clean', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Handmade baskets, ceramics and throws from 40 makers across KwaZulu-Natal and the Eastern Cape — gift-wrapped and delivered nationwide.'
t.button = ('Shop gifts', '/shop')
t.sample('Weave & Clay', 'Durban')
t.footer_contact = dict(address='Florida Road, Durban', phone='031 000 0635', whatsapp='086 000 0635',
                        instagram='weaveandclay', hours='Mon–Fri 09:00–17:00\nSat 09:00–14:00')
plates = t.img('plates', 'Woven wall plates in natural colours', 'Wall plates (portrait)', 'woven wall plates', 'gift')
bowls = t.img('bowls', 'Woven bowls on a table', 'Bowls (landscape)', 'woven bowls', 'gift')
market = t.img('market', 'Baskets in natural colours', 'Baskets (landscape)', 'baskets natural colours', 'gift')
trays = t.img('trays', 'Woven trays', 'Trays (landscape)', 'woven trays', 'gift')
pots = t.img('pots', 'Lidded baskets', 'Lidded baskets (portrait)', 'lidded baskets', 'gift')
calabash = t.img('calabash', 'Calabashes', 'Calabashes (portrait)', 'calabashes', 'gift')
ceramics = t.img('ceramics', 'Handmade ceramics', 'Ceramics (portrait)', 'handmade ceramics', 'gift')
painted = t.img('painted', 'Painted pots', 'Painted pots (landscape)', 'painted pots', 'gift')
potter = t.img('potter', 'A potter at the wheel', 'A potter (landscape)', 'potter wheel', 'users')
africa = t.img('africa', 'A signature woven piece', 'A signature piece (landscape)', 'woven signature piece', 'gift')
beadwork = t.img('beadwork', 'Colourful beadwork', 'Beadwork (landscape)', 'beadwork colourful', 'gem')
lidded = t.img('lidded', 'Lidded baskets in a row', 'Baskets (portrait)', 'lidded baskets row', 'gift')
weaving = t.img('weaving', 'A weaver at work', 'Weaving (landscape)', 'weaver at work', 'users')
weaver = t.img('weaver', 'A maker with her baskets', 'A maker (landscape)', 'maker baskets', 'users')
planter = t.img('planter', 'Potting plants in handmade planters', 'Plants & pots (portrait)', 'potting plants planters', 'leaf')

C_OCC = ['Gifts under R500', 'For her', 'For the home', 'Corporate gifts']
C_BEST = [('Ilala palm basket', 540, None, 'lidded'), ('Terracotta planter set', 650, None, 'planter'), ('Woven wall plate', 420, None, 'plates'),
          ('Hand-thrown bowl', 380, None, 'ceramics'), ('Beaded coasters, set of 4', 260, None, 'beadwork'), ('Woven tray', 480, None, 'trays')]

t.page('home', 'Home', [
    promo('promo', 'Free gift wrapping on every order — and a handwritten card.', 'Shop gifts', '/shop'),
    choose(t, 'Handmade in South Africa', 'The gift they’ll keep — made by hand.', 'Woven baskets, ceramics and throws from 40 makers in KwaZulu-Natal and the Eastern Cape. Gift-wrapped free with your note, and delivered anywhere in South Africa.',
           africa, C_OCC, 'Shop by occasion', ('Shop gifts', '/shop'), ('Meet the makers', '/makers')),
    sig(shop(t, 'home', 'best', 'Loved by our customers.', C_BEST), layout='feature', kicker='Bestsellers'),
    sig(cards(t, 'home', 'ways', 'Find a gift', 'For every person on your list.', [
        ('For the home', 'Baskets, ceramics and wall plates.', bowls, 0, '/shop?service=For%20the%20home'),
        ('Under R500', 'Thoughtful and affordable.', painted, 0, '/shop?service=Gifts%20under%20R500'),
        ('Plants & pots', 'Hand-thrown planters.', planter, 0, '/shop?service=Plants%20%26%20pots')]), layout='mosaic'),
    sig(image_text('makers', 'Made by hand, paid fairly', 'Every basket and bowl comes from a maker we know by name. We pay upfront and fairly, and each piece comes with a card telling you who made it and where.', weaver, side='left', button=('Meet the makers', '/makers')),
        layout='overlap', kicker='The makers', image2=weaving['src'], image2Alt=weaving['alt']),
    steps('gift', 'Gifting, made easy', [('Choose', 'Online or in the shop.'), ('Add a message', 'Handwritten on a card.'), ('We wrap it', 'Free, in recycled paper.'), ('Delivered', 'Nationwide in 2–5 days.')]),
    sig(features('why', 'Why shop with us', [('heart', 'Handmade', 'Every piece, by a maker we know.'), ('gift', 'Free wrapping', 'With a handwritten card.'),
                                            ('truck', 'Nationwide delivery', '2–5 working days.'), ('star', 'One of a kind', 'Small differences are part of the charm.')]), layout='icons', kicker='Our promise'),
    sig(cta('corporate', 'Corporate gifts with meaning', 'Branded hampers and year-end gifts from 10 pieces — each with the maker’s story.', 'Ask about corporate gifts', '/corporate'),
        kicker='Corporate', image=market['src'], imageAlt=market['alt']),
    sig(said(t, 'home', 'Customers say', [('The basket was even more beautiful in person, and the card about the maker made the gift.', 'Anita', 'Johannesburg', 5),
                                          ('Ordered on Monday, wrapped beautifully, delivered to Cape Town by Thursday.', 'Siya', 'Cape Town', 5),
                                          ('Our year-end gifts were the talk of the office.', 'Megan', 'Durban', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('Do you deliver nationwide?', 'Yes, in 2–5 working days.'), ('Is gift wrapping free?', 'Always, with a handwritten card.'),
                                    ('Can I visit the shop?', 'Yes, on Florida Road.')]), layout='split', kicker='Questions', intro='Delivery, wrapping and the shop.', linkLabel='All questions', linkHref='/faqs'),
    closing('shop', 'Shop', 'Find the perfect gift.', 'Wrapped, carded and delivered nationwide.', pots, 'Shop gifts', '/shop', ('Corporate gifts', '/corporate')),
], seo_title='Handmade South African gifts & homeware — Weave & Clay', seo_description='Woven baskets, ceramics and beadwork from 40 makers. Free gift wrapping, delivered nationwide.')


def c_hero(heading, text, photo):
    return choose(t, 'Weave & Clay', heading, text, photo, C_OCC, 'Shop by occasion', ('Shop gifts', '/shop'))


t.page('shop', 'Shop', [
    c_hero('Shop', 'Baskets, ceramics, beadwork and planters.', market),
    sig(shop(t, 'shop', 'all', 'Everything', C_BEST + [('Calabash bowl', 320, None, 'calabash'), ('Painted pot', 450, None, 'painted'), ('Lidded basket', 590, None, 'pots')], limit='all'), layout='grid'),
])

t.page('baskets', 'Baskets', [
    c_hero('Baskets & weaving', 'Ilala palm and grass, woven in KwaZulu-Natal.', lidded),
    sig(gallery('baskets', 'Baskets', [lidded, pots, plates, bowls, trays, market]), layout='editorial', kicker='Woven'),
    text('care', 'Caring for baskets', 'Keep out of direct sun and damp, dust with a dry brush, and they’ll last for generations.'),
])

t.page('ceramics', 'Ceramics', [
    c_hero('Ceramics', 'Hand-thrown bowls, planters and painted pots.', ceramics),
    sig(gallery('ceramics', 'Ceramics', [ceramics, painted, planter, calabash, potter, africa]), layout='editorial', kicker='Clay'),
])

t.page('makers', 'Makers', [
    c_hero('Meet the makers', '40 makers across KwaZulu-Natal and the Eastern Cape.', weaver),
    statement('story', 'Our story', 'We started buying baskets from three weavers in Hlabisa in 2016. Today we work with 40 makers, pay upfront, and tell their story with every piece we sell.', signature='Zodwa & Ben, founders'),
    image_text('weaving', 'Weaving', 'Ilala palm is harvested, dyed with natural colours and woven by hand — a large basket takes up to three weeks.', weaving, side='right'),
    image_text('clay', 'Clay', 'Our potters throw and fire every bowl by hand, so no two are quite the same.', potter, side='left'),
])

t.page('corporate', 'Corporate gifts', [
    c_hero('Corporate gifts', 'Branded hampers and year-end gifts from 10 pieces.', market),
    steps('how', 'How it works', [('Tell us', 'How many, your budget and the date.'), ('Choose', 'We suggest pieces and a card.'), ('Brand it', 'Your logo on the card and wrap.'), ('Delivered', 'To one office or to each person.')]),
    text('order', 'Ordering', 'From 10 gifts. Allow three weeks for orders over 50. We invoice your company.'),
])

t.page('delivery', 'Delivery', [
    c_hero('Delivery & wrapping', 'Gift-wrapped and delivered nationwide.', pots),
    text('delivery', 'Delivery', 'Nationwide in 2–5 working days; free over R900. Durban orders can be collected from the shop.'),
    text('wrap', 'Gift wrapping', 'Every order is wrapped in recycled paper with a handwritten card — free.'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Delivery, wrapping, returns and corporate orders.', beadwork),
    faq('faq', 'Questions', [('How long is delivery?', '2–5 working days.'), ('Is wrapping free?', 'Yes, always.'), ('Can I return a gift?', 'Within 14 days, unused.'),
                             ('Are pieces identical to the photos?', 'Handmade, so each one is slightly different.'), ('Do you do corporate gifts?', 'From 10 pieces.'), ('Can I visit?', 'Yes, on Florida Road.')]),
])

t.page('contact', 'Contact', [
    c_hero('Visit or contact us', 'Florida Road, Durban.', africa),
    reach(t, 'contact', 'Contact', 'WhatsApp for gift advice and corporate orders.', 'Florida Road, Durban', '031 000 0635', '086 000 0635'),
    open_hours(t, 'contact', [('09:00', '17:00')] * 5 + [('09:00', '14:00'), ('', '')]),
    directions('Find us', 'Between the café and the bookshop on Florida Road'),
])
menu_items(t, [('Shop', 'shop'), ('Baskets', 'baskets'), ('Ceramics', 'ceramics'), ('Makers', 'makers'), ('Corporate', 'corporate'), ('Contact', 'contact')])
footer_links(t, [('Delivery', 'delivery'), ('FAQs', 'faqs'), ('Contact', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
