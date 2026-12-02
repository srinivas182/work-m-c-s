"""Beauty supplies — Signature (Sprint 45): skin care brand, beauty supply store, salon wholesale.

Three shops, three looks: an apothecary brand on a pale marula ground (Newsreader & Instrument Sans, square corners,
a two-photo campaign opening); a busy, colourful supply store (Bricolage Grotesque & Figtree, aubergine colour-block
opening, round corners); and a trade wholesaler in ink and steel blue (Plus Jakarta & Inter, a catalogue-cover opening
with its numbers set large).
"""
from lib import *

# ───────────────────────── Skin care brand — Signature apothecary ─────────────────────────
t = T('beauty-supplies', 'beauty-skincare-brand', 'Skin care brand', 2,
      'Signature apothecary: a quiet, ingredient-led skin care brand — a two-photo campaign, a shelf of bestsellers, '
      'routines by concern, the story, stockists and the shop.',
      '#36402A', '#B7AE6A', 'apothecary', 'square')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Small-batch skin care with marula, rooibos and baobab — made in Pretoria, for every skin tone.'
t.button = ('Shop now', '/shop')
t.sample('Marula & Co.', 'Pretoria')
t.footer_contact = dict(address='Studio: 18 Lynnwood Road, Pretoria', phone='012 000 0011', whatsapp='071 000 0011',
                        email='hello@marulaandco.co.za', instagram='marulaandco', hours='Orders ship Monday to Friday')
hero_img = t.img('hero', 'A woman with glowing skin, smiling', 'A joyful, glowing-skin portrait (portrait)', 'glowing skin black woman smiling', 'sparkles')
still = t.img('still', 'Amber glass bottles of face oil and serum', 'The products in amber glass, styled (portrait)', 'amber glass skincare bottles', 'droplet')
founder = t.img('founder', 'Lerato, the founder', 'The brand’s founder, calm portrait', 'black woman founder portrait', 'user')
ingredients = t.img('ingredients', 'Marula nuts and oil with a woman holding the products', 'Natural ingredients: oils, nuts, botanicals', 'natural skincare ingredients oils', 'leaf', decorative=True)
routine = t.img('routine', 'A woman applying serum with a dropper', 'Someone applying a serum (portrait)', 'woman applying serum face', 'sparkles')
lab = t.img('lab', 'A face oil being bottled in small batches', 'Small-batch production / filling bottles', 'skincare small batch making', 'flask-conical')
calm = t.img('calm', 'Eye patches on calm, rested skin', 'A calm skin-care moment (portrait)', 'eye patches skincare black woman', 'leaf')
p1 = t.img('p1', 'Marula face oil in an amber dropper bottle', 'A product: face oil bottle', 'face oil dropper bottle', 'droplet')
p2 = t.img('p2', 'Gentle cream cleanser in a pump bottle', 'A product: cleanser bottle', 'facial cleanser bottle', 'droplets')
p3 = t.img('p3', 'Day moisturiser in a white jar', 'A product: moisturiser jar', 'face cream jar', 'sun')
p4 = t.img('p4', 'Whipped body butter in a golden jar', 'A product: body butter', 'body butter natural', 'droplets')
p5 = t.img('p5', 'The glow routine set on a wooden tray', 'A product: a routine set', 'skincare set amber bottles tray', 'gift')
p6 = t.img('p6', 'Travel minis on a sunny ground', 'A product: travel minis', 'mini skincare jars', 'package')
shelf = t.img('shelf', 'Serums and jars in soft window light', 'A calm still life of the range (landscape)', 'skincare bottles jars still life', 'sparkles')
linen = t.img('linen', 'Dropper bottles on linen', 'Dropper bottles on fabric', 'dropper bottles linen', 'droplet')
stone = t.img('stone', 'A dark glass dropper bottle on black stones', 'A dark, dramatic product still life', 'dark dropper bottle black stones', 'droplet')
ritual = t.img('ritual', 'Amber jars and bottles on a dark table', 'A warm, dark still life for the closing panel (landscape)', 'amber jars dark surface', 'flame')
PRODUCTS = [('Marula face oil · 30 ml', 340, None, 'p1'), ('Gentle cream cleanser · 150 ml', 220, None, 'p2'), ('Day moisturiser SPF 30', 290, None, 'p3'),
            ('Whipped body butter · 200 ml', 260, 300, 'p4'), ('The glow routine set', 760, 850, 'p5'), ('Travel minis', 280, None, 'p6'),
            ('Rooibos calming serum · 30 ml', 360, None, 'linen'), ('Baobab balancing serum · 30 ml', 340, None, 'stone')]

t.page('home', 'Home', [
    promo('promo', 'Free delivery over R600 — and a free travel mini with every routine set.', 'Shop sets', '/routines'),
    sig(hero('diptych', 'Skin care made here, for skin like yours.', 'Small-batch formulas with marula, rooibos and baobab — gentle, effective and kind to every skin tone.',
             ('Shop bestsellers', '/shop'), ('Find your routine', '/routines'), [hero_img, still],
             facts=('Cruelty-free', 'Dermatologist-tested', 'Made in Pretoria')),
        kicker='Small-batch skin care · Pretoria'),
    marquee('ingredients-strip', ['Marula oil', 'Rooibos', 'Baobab', 'Kalahari melon', 'Niacinamide', 'Zinc oxide']),
    sig(shop(t, 'home', 'bestsellers', 'The ones people come back for', PRODUCTS),
        layout='shelf', kicker='Bestsellers', linkLabel='Shop all', linkHref='/shop'),
    statement('promise', 'Our promise', 'No bleaching agents, no harsh scrubs, no miracle claims — just honest formulas that even out tone slowly and safely, and a sunscreen that disappears on melanin-rich skin.',
              link=('Our story', '/story')),
    cards(t, 'home', 'concerns', 'Shop by concern', 'Start with what your skin needs', [
        ('Glow', 'For dull skin and dark marks.', t.photo('routine'), 760, '/routines'),
        ('Calm', 'For sensitive, reactive skin.', calm, 790, '/routines'),
        ('Clear', 'For oily skin and breakouts.', shelf, 740, '/routines'),
    ], intro='Three simple routines — each a cleanser, a treatment and a moisturiser.'),
    sig(image_text('ingredients', 'Ingredients from home', 'Cold-pressed marula oil from a women’s co-operative in Limpopo, rooibos from the Cederberg and baobab from the north. We buy directly, pay above market price, and tell you exactly what is in every bottle.\n\nEvery batch is dated, so you always know it’s fresh.', ingredients, side='left', button=('Our ingredients', '/ingredients')),
        layout='overlap', kicker='Made with', image2=lab['src'], image2Alt=lab['alt']),
    steps('routine', 'Three steps, morning and night', [('Cleanse', 'The gentle cream cleanser — never tight, never stripped.'), ('Treat', 'Two drops of marula face oil or a serum for your concern.'),
                                                            ('Protect', 'Day moisturiser with SPF 30, every morning, whatever the weather.')]),
    sig(said(t, 'home', 'In their words', [('The face oil faded my dark marks in a month. I’ve tried everything.', 'Nolwazi T.', 'Marula face oil', 5),
                                           ('Finally a sunscreen with no white cast on my skin!', 'Busi K.', 'Day moisturiser SPF 30', 5),
                                           ('Proudly local and genuinely good.', 'Carmen L.', 'The glow routine set', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('feed', '@marulaandco', [linen, p5, stone, p3, shelf, p1]), layout='strip', kicker='On Instagram', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [('Is it suitable for sensitive skin?', 'Yes — every product is dermatologist-tested, and the Calm range is fragrance-free.'),
                                 ('Where else can I buy?', 'At 40 stockists — see our stockists page.'), ('How long does delivery take?', '2–4 working days; free over R600.')]),
        layout='split', kicker='Good to know', intro='Sensitive skin, stockists and delivery.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('shop', 'Your skin, looked after properly.', 'Start with a bestseller, or let us suggest a routine.', 'Shop now', '/shop'),
        layout='photo', kicker='Shop', image=ritual['src'], imageAlt=ritual['alt']),
], seo_title='Natural South African skin care — marula, rooibos, baobab', seo_description='Small-batch, cruelty-free skin care for every skin tone. Shop online, free delivery over R600.')
t.sb('home', 'promise', signature='Lerato Mokoena, founder')


def sk_hero(heading, text, button, photo):
    return sig(hero('poster', heading, text, button, images=[photo]), kicker='Marula & Co.')


t.page('shop', 'Shop', [
    sk_hero('The shop', 'Everything we make, in small batches. Free delivery over R600.', ('Find your routine', '/routines'), shelf),
    sig(shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'), layout='shelf', kicker='The range'),
    features('promise', 'Shop with confidence', [('truck', 'Free delivery over R600', '2–4 working days, countrywide.'), ('shield', 'Dermatologist-tested', 'Every formula, before launch.'),
                                                 ('message', 'Ask a skin therapist', 'Free advice on WhatsApp.')]),
])

t.page('routines', 'Find your routine', [
    sk_hero('Find your routine', 'Three simple routines for the most common skin concerns.', ('Shop routines', '/shop'), routine),
    offers(t, 'routines', 'sets', 'Routine sets', [
        ('Glow (dull or uneven skin)', ['Cream cleanser', 'Marula face oil', 'Day moisturiser SPF 30'], 760, True, 'Shop set', '/shop'),
        ('Calm (sensitive skin)', ['Fragrance-free cleanser', 'Rooibos calming serum', 'Fragrance-free moisturiser'], 790, False, 'Shop set', '/shop'),
        ('Clear (oily or breakouts)', ['Gel cleanser', 'Baobab balancing serum', 'Light gel moisturiser'], 740, False, 'Shop set', '/shop'),
    ]),
    text('which', 'Which routine is for me?', 'If your skin looks dull or has dark marks, start with Glow. If it stings, turns red or reacts to fragrance, choose Calm — everything in it is fragrance-free and patch-tested. If you get shiny by midday or have regular breakouts, choose Clear: the gel textures won’t feel heavy in Highveld heat.\n\nNot sure? Send us a photo of your skin in daylight on WhatsApp and our skin therapist will suggest a routine — no obligation to buy.'),
    faq('faq', 'Routine questions', [('How long until I see results?', 'Most people notice a difference in 4–6 weeks.'), ('Can I use the oil under make-up?', 'Yes — let it absorb for a few minutes first.')]),
])

t.page('ingredients', 'Ingredients', [
    sk_hero('Our ingredients', 'Southern African botanicals, sourced fairly and named plainly.', ('Shop now', '/shop'), ingredients),
    sig(features('list', 'Key ingredients', [('leaf', 'Marula oil', 'Rich in antioxidants and oleic acid — nourishing without clogging.'), ('leaf', 'Rooibos extract', 'Calms redness and irritation.'),
                                             ('leaf', 'Baobab oil', 'Light, fast-absorbing and balancing.'), ('leaf', 'Kalahari melon', 'Softens and hydrates.'),
                                             ('shield', 'Niacinamide', 'Evens tone and strengthens the skin barrier.'), ('sparkles', 'Zinc oxide', 'Mineral sun protection.')]),
        layout='numbered', kicker='What’s inside'),
    image_text('sourcing', 'Fair sourcing', 'We buy marula oil from a women’s co-operative in Limpopo, paying above market price and funding training.', lab, side='left'),
])

t.page('story', 'Our story', [
    sk_hero('Our story', 'From a kitchen table in Pretoria to 40 stores.', ('Shop now', '/shop'), founder),
    text('story', 'How it started', 'Lerato struggled for years to find skin care that worked for her sensitive, melanin-rich skin. In 2019 she started blending marula oil at her kitchen table for herself and friends. Word spread — and Marula & Co. was born.\n\nToday we’re a team of eight, still making every product in small batches in Pretoria.'),
    image_text('lab', 'Made in small batches', 'Every batch is made, filled and labelled by hand, and dated so you know it’s fresh.', lab),
    features('promises', 'What we promise', [('leaf', 'No harsh lighteners', 'No hydroquinone, mercury or steroids — ever.'), ('heart', 'Cruelty-free', 'Never tested on animals.'),
                                             ('shield', 'Dermatologist-tested', 'Every formula, before launch.'), ('award', 'Proudly local', 'Made in Pretoria with Southern African botanicals.')]),
])

t.page('stockists', 'Stockists', [
    sk_hero('Where to buy', 'Find us online and in 40 stores.', ('Shop online', '/shop'), linen),
    where(t, 'stockists', 'Stockists', 'A selection of our stockists.', ['Pretoria — Menlyn', 'Pretoria — Brooklyn', 'Johannesburg — Rosebank', 'Johannesburg — Sandton',
                                                                          'Cape Town — Gardens', 'Durban — Umhlanga', 'Bloemfontein — Loch Logan', 'Polokwane — Mall of the North']),
    cta('stock', 'Want to stock us?', 'We’d love to hear from you.', 'Wholesale enquiries', '/contact'),
])

sun = t.img('sun', 'Applying sunscreen outdoors', 'Someone applying sunscreen outdoors', 'woman applying sunscreen face', 'sun')
marks = t.img('marks', 'Even, glowing skin', 'Close-up of healthy, even skin', 'glowing skin close up black woman', 'sparkles')
t.page('skin-guide', 'Skin guide', [
    sk_hero('Your skin guide', 'Straight answers to the questions we’re asked most.', ('Find your routine', '/routines'), marks),
    text('marks', 'Fading dark marks safely', 'Dark marks after breakouts (post-inflammatory hyperpigmentation) are common in melanin-rich skin. The most important step is daily sunscreen — without it, marks darken again. Gentle ingredients like niacinamide, vitamin C and marula oil help even the tone over six to twelve weeks.\n\nAvoid harsh scrubs and any product promising overnight lightening. Some contain hydroquinone or mercury, which can damage skin. If you’re unsure about a product, send us a photo of the label and we’ll tell you honestly.'),
    image_text('sun', 'Yes, you need sunscreen', 'Melanin offers some protection, but not enough to stop dark marks and sun damage. Choose a mineral SPF 30 that blends without a white cast — like our day moisturiser.', sun, side='left', button=('Shop SPF', '/shop')),
    steps('layering', 'Layering in the right order', [('Cleanser', 'Morning and night.'), ('Serum or oil', 'Two to three drops.'), ('Moisturiser', 'Locks it in.'), ('SPF (morning)', 'Last step, every day.')]),
], seo_title='Skin guide — dark marks, sunscreen and layering', seo_description='How to fade dark marks safely, why melanin-rich skin needs SPF, and how to layer products.', menu=False)
t.page('faqs', 'FAQs', [
    sk_hero('FAQs', 'Products, orders and delivery.', ('Shop now', '/shop'), stone),
    faq('faq', 'Questions', [('Are your products vegan?', 'Most are — look for the vegan mark.'), ('Are they safe in pregnancy?', 'Most are; check with your doctor.'),
                             ('How long does delivery take?', '2–4 working days.'), ('Can I return a product?', 'Unopened within 14 days.'),
                             ('Do you ship outside South Africa?', 'To SADC countries, yes.'), ('How should I store them?', 'Cool and out of direct sun.')]),
])

t.page('contact', 'Contact', [
    reach(t, 'contact', 'Get in touch', 'Questions, orders or wholesale.', 'Studio: 18 Lynnwood Road, Pretoria', '071 000 0011'),
    quote('Wholesale & stockist enquiries', 'Tell us about your store.', ['Stock Marula & Co.'], questions=[('Store name', 'text', [], True), ('Town', 'text', [], True)]),
])
menu_items(t, [('Shop', 'shop'), ('Routines', 'routines'), ('Ingredients', 'ingredients'), ('Our story', 'story'), ('Stockists', 'stockists'), ('FAQs', 'faqs'), ('Contact', 'contact')])
footer_links(t, [('Shop', 'shop'), ('Skin guide', 'skin-guide'), ('Stockists', 'stockists'), ('Contact', 'contact')])
t.write()

# ───────────────────────── Beauty supply store — Signature colour-block ─────────────────────────
t = T('beauty-supplies', 'beauty-supply-store', 'Beauty supply store', 1,
      'Signature colour-block: a bright, busy beauty supply store — braiding hair, wigs, hair and skin care, '
      'shop by range, bestsellers, click & collect and trade prices.',
      '#4A1D5C', '#F2557A', 'market', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Braiding hair, wigs, hair care, tools and skin care — online, click & collect or in store in Bloemfontein.'
t.button = ('Shop now', '/shop')
t.sample('Crown Beauty Supplies', 'Bloemfontein')
t.footer_contact = dict(address='45 Maitland Street, Bloemfontein CBD', phone='051 000 0010', whatsapp='071 000 0010',
                        instagram='crownbeautybloem', hours='Mon–Fri 08:00–17:30\nSat 08:00–15:00 · Sun 09:00–13:00')
hero_img = t.img('hero', 'A woman with long braids', 'A confident customer with fresh braids (portrait)', 'woman long box braids portrait', 'sparkles')
braids = t.img('braids', 'A woman with braiding hair bundles', 'Braiding hair bundles in the store', 'braiding hair bundles', 'sparkles')
look = t.img('look', 'A close-up of neat box braids', 'A braided style close-up (portrait)', 'box braids woman portrait', 'sparkles')
wigs = t.img('wigs', 'A customer among wigs on display', 'Wigs on mannequin heads in the store', 'wigs display store', 'sparkles')
haircare = t.img('haircare', 'Hands holding hair care bottles', 'Hair care products in hand (portrait)', 'hair care products hands', 'droplets')
skin = t.img('skin', 'Skin and body care products', 'Skin and body care products on a shelf', 'skin care products shelf', 'droplets')
tools = t.img('tools', 'Hair tools and accessories', 'Combs, bonnets and hair tools', 'hair accessories combs bonnets', 'scissors')
counter = t.img('counter', 'Friendly help at the counter', 'A shop assistant helping a customer', 'beauty store assistant customer', 'smile')
window = t.img('window', 'Inside the store', 'The store interior (landscape)', 'beauty store interior', 'store')
crew_img = t.img('crew', 'Three friends with their favourite hair products', 'Happy customers with products (landscape)', 'women with hair products smiling', 'users')
wall = t.img('wall', 'Rows of wigs on mannequin heads', 'A wall of wigs on display (landscape)', 'mannequin heads wigs store', 'sparkles')
p1 = t.img('p1', 'Braiding hair in colour 1B', 'A product: braiding hair pack', 'braiding hair pack product', 'package')
p2 = t.img('p2', 'A bottle of hair oil', 'A product: hair oil bottle', 'hair oil bottle product', 'droplet')
p3 = t.img('p3', 'A lace front wig', 'A product: lace front wig', 'lace front wig product', 'sparkles')
p4 = t.img('p4', 'Human hair bundles', 'A product: human hair bundles', 'human hair bundles', 'sparkles')
p5 = t.img('p5', 'A tub of body butter', 'A product: body butter tub', 'body butter jar', 'droplets')
p6 = t.img('p6', 'Edge control', 'A product: edge control or gel', 'edge control gel hair', 'sparkles')
p7 = t.img('p7', 'Curl cream and leave-in', 'A product: curl cream', 'curl cream hair product', 'droplets')
PRODUCTS = [('Pre-stretched braiding hair — 1B', 45, None, 'p1'), ('Argan & castor hair oil 100 ml', 89, 109, 'p2'), ('Body wave lace front wig 18"', 1450, 1800, 'p3'),
            ('Human hair bundles 14"', 690, 790, 'p4'), ('Shea body butter 250 ml', 120, None, 'p5'), ('Edge control — strong hold', 75, None, 'p6'),
            ('Curl defining cream 250 ml', 135, None, 'p7'), ('Detangling comb & bonnet set', 99, 129, 'tools')]

t.page('home', 'Home', [
    promo('promo', 'Free delivery in Bloemfontein on orders over R500. Click & collect in 2 hours.', 'Shop now', '/shop'),
    sig(hero('panel', 'Everything for your hair, skin and crown.', 'Braiding hair, wigs, oils, tools and skin care at fair prices — shop online, collect in two hours, or visit us in town.',
             ('Shop now', '/shop'), ('Visit the store', '/visit'), [hero_img],
             facts=('Click & collect in 2 hours', 'Trade prices for salons', 'Order on WhatsApp')),
        kicker='Beauty supply · Bloemfontein'),
    marquee('ranges-strip', ['Braiding hair', 'Wigs & bundles', 'Edge control', 'Curl creams', 'Body butters', 'Bonnets & tools']),
    cards(t, 'home', 'ranges', 'Shop by range', 'Find it fast', [
        ('Braiding hair', 'Every colour, by the pack or the box.', look, 45, '/braiding-hair'),
        ('Wigs & bundles', 'Lace fronts, closures and human hair.', wigs, 690, '/hair-wigs'),
        ('Hair care', 'Oils, treatments, gels and curl creams.', haircare, 75, '/shop'),
        ('Skin & body', 'Body butters, cleansers and sun care.', skin, 89, '/skin-body'),
    ]),
    sig(shop(t, 'home', 'bestsellers', 'Bestsellers this week', PRODUCTS),
        layout='shelf', kicker='Hot right now', linkLabel='Shop everything', linkHref='/shop'),
    sig(image_text('braids', 'The biggest braiding hair wall in Bloem', 'All the popular brands in every colour from 1B to 613 — buy one pack or a box of 50 at trade prices. Tell us your style and length, and we’ll count the packs for you.', braids, button=('Shop braiding hair', '/braiding-hair')),
        layout='overlap', kicker='Braiding hair', image2=p1['src'], image2Alt=p1['alt']),
    sig(features('how', 'Click & collect, done right', [('phone', 'Order online', 'Pay by card, EFT or on collection.'), ('check', 'We pack it', 'Ready within 2 hours in trading hours.'),
                                                        ('clock', 'Skip the queue', 'Collect at the express counter — or we deliver, free in Bloem over R500.')]),
        layout='numbered', kicker='How it works'),
    sig(said(t, 'home', 'Customers say', [('Always has my colour in stock and the staff know their products.', 'Lebo M.', 'Regular customer', 5),
                                          ('Click & collect is so quick. Ordered at lunch, collected after work.', 'Ané S.', 'Online order', 5),
                                          ('Best trade prices for my salon in Bloem.', 'Mpho’s Hair Studio', 'Trade account', 5)]), layout='band', kicker='Reviews'),
    sig(cta('salons', 'Braider or salon? Get trade prices.', 'Up to 20% off braiding hair and salon products, free salon delivery and 30-day accounts.', 'Open a trade account', '/salons'),
        kicker='For salons', image=crew_img['src'], imageAlt=crew_img['alt']),
    sig(open_hours(t, 'home', [('08:00', '17:30')] * 5 + [('08:00', '15:00'), ('09:00', '13:00')]), layout='visit', kicker='Visit us', heading='In the heart of town', image=window['src'], imageAlt=window['alt'], linkLabel='Get directions', linkHref='/visit'),
    sig(faq('faq', 'Shopping questions', [('Do you deliver?', 'Yes — free in Bloemfontein over R500, and countrywide by courier from R99.'),
                                          ('Can I return a wig?', 'Unopened wigs within 7 days. For hygiene reasons, worn wigs can’t be returned.'),
                                          ('Do you have trade prices?', 'Yes, for registered salons and braiders — see our salon page.')]),
        layout='split', kicker='Questions', intro='Delivery, returns and trade prices.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Beauty supply store in Bloemfontein — braiding hair, wigs and skin care', seo_description='Braiding hair, wigs, hair care, tools and skin care. Shop online, click & collect or delivery.')
t.sb('home', 'hours', address='45 Maitland Street\nBloemfontein CBD')


def st_hero(heading, text, button, photo):
    return sig(hero('panel', heading, text, button, images=[photo]), kicker='Crown Beauty Supplies')


t.page('shop', 'Shop', [
    st_hero('Shop', 'Order online for delivery or click & collect in two hours.', ('Visit the store', '/visit'), counter),
    sig(shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'), layout='shelf', kicker='Everything'),
    features('promise', 'Shop with confidence', [('shield', 'Genuine brands', 'Bought from authorised suppliers.'), ('truck', 'Fast delivery', '1–3 working days countrywide.'),
                                                 ('message', 'Help on WhatsApp', 'Not sure which product? Ask us.')]),
])

t.page('braiding-hair', 'Braiding hair', [
    st_hero('Braiding hair', 'All the popular brands and colours, by the pack or the box.', ('Shop braiding hair', '/shop'), look),
    priced(t, 'braiding-hair', 'prices', 'Prices', [('Pre-stretched braiding hair — pack', 'Colours 1, 1B, 2, 4, 27, 30, 613.', '', 45), ('Box of 10 packs', '', '', 420),
                                                     ('Kinky twist hair — pack', '', '', 55), ('Crochet locs — pack', '', '', 85), ('Ombre colours — pack', '', '', 55)]),
    text('how-many', 'How many packs do I need?', 'Medium knotless at mid-back usually takes 5–6 packs. Small braids or waist length take 8 or more. Ask your stylist — or tell us the style and we’ll work it out.'),
    text('choose', 'Choosing braiding hair', 'Pre-stretched hair saves your braider time and gives soft, tapered ends — ideal for knotless braids. Kanekalon-style fibre is lighter and less itchy than cheaper plastic fibres; if your scalp is sensitive, soak the hair in warm water with a splash of apple cider vinegar before braiding, then let it dry.\n\nFor colour, 1B (off-black) blends with most natural hair, while 2 and 4 suit dark brown hair. Want a pop of colour? Peekaboo braids use one or two packs of a bright shade mixed in. Ask us — we’ll lay the colours next to your hair at the counter.'),
    gallery('wall', 'Our braiding hair wall', [braids, p1, look]),
])

t.page('hair-wigs', 'Hair & wigs', [
    st_hero('Wigs & hair care', 'Lace fronts, closures, bundles and everything to look after them.', ('Shop wigs', '/shop'), wigs),
    gallery('wigs', 'In store now', [wall, p3, p4, p2]),
    text('choose', 'Choosing your first wig', 'A synthetic wig is the easiest way to start: it holds its style after washing, costs less and is ready to wear. Human hair wigs cost more but last a year or longer with care, can be curled, straightened and coloured, and look the most natural.\n\nLace fronts give a natural hairline at the front; a closure wig is easier to install and maintain. Measure around your head from the hairline, behind the ears and across the nape — most heads fit a medium cap. In store, we’ll help you try on, adjust the straps and pick the right glue or band.'),
    steps('care', 'Making your wig last', [('Wash every 10–15 wears', 'Sulphate-free shampoo, cool water.'), ('Condition and air-dry', 'On a wig stand, never in a tumble dryer.'),
                                          ('Sleep in a satin bonnet', 'Less tangling and frizz.'), ('Use heat protection', 'On human hair, every time.')]),
    faq('faq', 'Wig questions', [('Can I try a wig on?', 'Yes, in store, with a wig cap.'), ('Human hair or synthetic?', 'Both — human hair lasts longer and can be heat-styled.')]),
])

t.page('skin-body', 'Skin & body', [
    st_hero('Skin & body care', 'Body butters, cleansers, sun care and local brands.', ('Shop skin care', '/shop'), skin),
    sig(shop(t, 'skin-body', 'picks', 'Skin & body favourites', [PRODUCTS[4], PRODUCTS[1], PRODUCTS[5], PRODUCTS[6]]), layout='shelf', kicker='Favourites'),
    text('advice', 'Honest advice at the counter', 'We stock body butters, cleansers, sunscreen and local brands made for melanin-rich skin — and we only sell products from authorised suppliers. We don’t stock skin-lightening creams with hydroquinone or mercury, and we’ll tell you honestly if a product isn’t right for your skin.\n\nFor dry skin in Bloem winters, a shea or cocoa body butter applied straight after a shower works best. For dark marks, ask about our niacinamide serums — and always pair them with sunscreen.'),
])

t.page('salons', 'For salons', [
    st_hero('Trade prices for salons and braiders', 'Register your salon for trade prices, bulk boxes and monthly accounts.', ('Apply for a trade account', '/visit'), crew_img),
    features('benefits', 'Trade benefits', [('wallet', 'Up to 20% off', 'On braiding hair and salon products.'), ('truck', 'Free salon delivery', 'Orders over R1,500 in Bloemfontein.'),
                                            ('calendar', '30-day accounts', 'For established salons.')]),
    quote('Apply for a trade account', 'We’ll reply within one working day.', ['Trade account'], questions=[('Salon name', 'text', [], True), ('Where are you?', 'text', [], True)]),
])

t.page('visit', 'Visit us', [
    st_hero('Visit the store', 'In the heart of town, with friendly advice and the biggest braiding hair wall in Bloem.', ('Get directions', '/visit'), window),
    reach(t, 'visit', 'Contact the store', 'Or order on WhatsApp.', '45 Maitland Street, Bloemfontein CBD', '071 000 0010'),
    open_hours(t, 'visit', [('08:00', '17:30')] * 5 + [('08:00', '15:00'), ('09:00', '13:00')]),
    directions('Find us', 'Opposite the taxi rank, next to the bank'),
    gallery('store', 'Inside the store', [counter, braids, wigs, skin, tools, wall]),
])

t.page('faqs', 'FAQs', [
    st_hero('FAQs', 'Orders, delivery, returns and trade accounts.', ('Shop now', '/shop'), haircare),
    faq('faq', 'Questions', [('Do you deliver?', 'Free in Bloemfontein over R500; countrywide from R99.'), ('How fast is click & collect?', 'Ready within 2 hours in trading hours.'),
                             ('Can I return products?', 'Unopened products within 7 days with your slip.'), ('Do you have trade prices?', 'Yes, for registered salons.'),
                             ('Can I order on WhatsApp?', 'Yes — send your list and we’ll send a payment link.'), ('Do you sell gift vouchers?', 'Yes, any amount.')]),
])
menu_items(t, [('Shop', 'shop'), ('Braiding hair', 'braiding-hair'), ('Hair & wigs', 'hair-wigs'), ('Skin & body', 'skin-body'), ('For salons', 'salons'), ('Visit', 'visit'), ('FAQs', 'faqs')])
footer_links(t, [('Shop', 'shop'), ('For salons', 'salons'), ('Visit', 'visit')])
t.write()

# ───────────────────────── Salon wholesale — Signature catalogue ─────────────────────────
t = T('beauty-supplies', 'beauty-salon-wholesale', 'Salon wholesale', 3,
      'Signature catalogue: a professional salon wholesaler — your numbers up front, ranges, this month’s trade deals, '
      'fit-outs, trade accounts and next-day delivery.',
      '#13233F', '#6C8EBF', 'modern', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Professional hair, nail and beauty products, furniture and equipment — at trade prices, delivered across KZN.'
t.button = ('Open a trade account', '/trade')
t.sample('ProSalon Wholesale', 'Durban')
t.footer_contact = dict(address='Unit 4, Springfield Park, Durban', phone='031 000 0012', whatsapp='071 000 0012',
                        email='orders@prosalon.co.za', hours='Mon–Fri 07:30–17:00\nSat 08:00–12:00')
hero_img = t.img('hero', 'A stylist choosing colour from a wall of stock', 'A wall of professional colour, someone choosing (landscape)', 'hair colour shelves stylist', 'warehouse')
equipment = t.img('equipment', 'A salon with backwash chairs', 'Salon furniture and equipment installed', 'salon backwash chairs interior', 'armchair')
colour = t.img('colour', 'Professional hair colour boxes', 'Professional hair colour products', 'professional hair dye boxes', 'palette')
mixing = t.img('mixing', 'Colour being mixed in a bowl', 'A colourist mixing colour (portrait)', 'hair colour mixing bowl', 'palette')
nails = t.img('nails', 'Rows of gel polish bottles', 'Gel polish and nail products', 'gel polish bottles nail salon', 'sparkles')
delivery = t.img('delivery', 'A delivery van loaded with orders', 'Delivery boxes / van being loaded', 'delivery boxes van loading', 'truck')
warehouse = t.img('warehouse', 'Our warehouse', 'The warehouse with shelves of stock', 'warehouse shelves boxes workers', 'warehouse')
rep = t.img('rep', 'A sales rep visiting a salon', 'A sales representative with a salon owner', 'sales rep salon owner', 'handshake')
training = t.img('training', 'Our training room', 'A training room for stylists', 'hairdresser training room', 'graduation-cap')
basin = t.img('basin', 'A row of salon wash basins', 'Salon backwash basins installed', 'salon wash basins', 'droplets')
retail = t.img('retail', 'A salon retail shelf', 'A neat retail shelf of hair care products in a salon', 'salon retail shelf hair products', 'shopping-bag')
station = t.img('station', 'A finished salon interior', 'A newly fitted salon interior', 'modern hair salon interior', 'store')
fitout = t.img('fitout', 'A bright salon with styling stations', 'A newly fitted salon, styling stations (portrait)', 'salon styling station modern', 'store')
kit = t.img('kit', 'Colour bowl, brush and comb', 'Colour tools: bowl, brush, comb', 'hair dye bowl brush flat lay', 'palette')
gel = t.img('gel', 'Gel polish bottles', 'A product: gel polish', 'gel polish bottles', 'sparkles')
trolley = t.img('trolley', 'A salon trolley with products', 'A product: salon trolley', 'salon trolley', 'shopping-cart')
lounge = t.img('lounge', 'A finished salon with a waiting lounge', 'A finished salon interior, wide (landscape)', 'salon interior lounge', 'store')
DEALS = [('Professional colour — box of 12', 780, 864, 'colour'), ('Colour bowl, brush & comb kit', 85, None, 'kit'), ('Gel polish — box of 10', 650, 720, 'gel'),
         ('Salon trolley, 3 tier', 650, None, 'trolley'), ('Backwash basin unit', 6900, 7600, 'basin')]

t.page('home', 'Home', [
    promo('promo', 'Free next-day delivery in Durban on orders over R750.', 'Open an account', '/trade'),
    sig(hero('ledger', 'Everything your salon needs, delivered tomorrow.', 'Professional hair, nail and beauty products, furniture and equipment at trade prices — with a rep who knows your salon.',
             ('Open a trade account', '/trade'), ('Browse ranges', '/ranges'), [hero_img],
             facts=('1,200+ salons supplied', '2,000+ professional products', '40 brands, all genuine stock')),
        kicker='Salon wholesale · Durban'),
    cards(t, 'home', 'ranges', 'Ranges', 'Stocked deep, delivered fast', [
        ('Hair colour & care', 'Colour, developers, treatments and retail.', mixing, 72, '/ranges'),
        ('Nails & lashes', 'Gel, acrylic, lamps, lash trays and glue.', nails, 68, '/ranges'),
        ('Furniture & equipment', 'Chairs, basins, dryers and trolleys.', equipment, 650, '/equipment'),
        ('Retail & aftercare', 'Shelf-ready ranges with testers.', retail, 120, '/ranges'),
    ]),
    sig(shop(t, 'home', 'deals', 'This month’s trade deals', DEALS),
        layout='feature', kicker='Trade deals', linkLabel='See all deals', linkHref='/ranges', intro='Trade prices excl. VAT, for account holders.'),
    sig(image_text('fitouts', 'Opening or refitting a salon?', 'Chairs, basins, stations and dryers — measured, delivered, assembled and backed by a 12-month warranty. Our fit-out team has done more than 150 salons across KZN.', station, side='left', button=('Ask for a fit-out quote', '/trade')),
        layout='overlap', kicker='Salon fit-outs', image2=fitout['src'], image2Alt=fitout['alt']),
    steps('how', 'How trade accounts work', [('Apply online', 'Send your salon details.'), ('Get approved', 'Within one working day.'),
                                                 ('Order', 'Online, on WhatsApp or with your rep.'), ('Delivered', 'Next day in Durban, 2–4 days in KZN.')]),
    sig(features('why', 'Why salons switch to us', [('truck', 'Next-day delivery', 'Order by 15:00, on your counter tomorrow.'), ('users', 'Your own rep', 'Monthly visits and restock lists.'),
                                                    ('graduation-cap', 'Free training', 'Colour, nail and lash classes.'), ('shield', 'Genuine stock', 'Only from authorised distributors.'),
                                                    ('calendar', '30-day accounts', 'Once you’ve traded for three months.'), ('award', 'Equipment warranty', '12 months, with local repairs.')]),
        layout='numbered', kicker='The difference'),
    sig(said(t, 'home', 'Salons say', [('Next-day delivery has changed how we run the salon. No more running out of developer.', 'Shanaaz, Glamour Studio', 'Account since 2020', 5),
                                       ('Our rep knows exactly what we use and when we need it.', 'Thembi, Thembi’s Nails', 'Nail bar', 5),
                                       ('Fitted out our whole second branch — on time, on budget.', 'Ravi, Cut & Colour', 'Salon fit-out', 5)]), layout='spotlight', kicker='Salons say'),
    sig(gallery('fitout-gallery', 'Recent salon fit-outs', [lounge, basin, station, fitout, equipment, training]), layout='editorial', kicker='Our work'),
    sig(faq('faq', 'Trade questions', [('Who can open an account?', 'Registered salons, spas, nail bars and freelance professionals.'),
                                       ('Is there a minimum order?', 'R750 for free delivery in Durban.'), ('Do you deliver outside KZN?', 'Yes, by courier countrywide.')]),
        layout='split', kicker='Questions', intro='Accounts, minimums and delivery.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('trade', 'Open your trade account today.', 'Approved in one working day — your first order can arrive tomorrow.', 'Apply now', '/trade'),
        layout='photo', kicker='Trade account', image=warehouse['src'], imageAlt=warehouse['alt']),
], seo_title='Salon wholesale in Durban — hair, nails, beauty and equipment', seo_description='Professional salon products and equipment at trade prices. Next-day delivery in Durban, 30-day accounts.')


def ws_hero(heading, text, button, photo):
    return sig(hero('ledger', heading, text, button, images=[photo]), kicker='ProSalon Wholesale')


t.page('ranges', 'Ranges', [
    ws_hero('Product ranges', 'Over 2,000 professional products from 40 brands.', ('Open a trade account', '/trade'), colour),
    priced(t, 'ranges', 'hair', 'Hair', [('Colour — 100 ml', '', '', 72), ('Developer — 1 l', '', '', 95), ('Bond treatment — 500 ml', '', '', 420), ('Keratin kit', '', '', 890)]),
    priced(t, 'ranges', 'nails', 'Nails', [('Gel polish — 15 ml', '', '', 68), ('Acrylic powder — 100 g', '', '', 160), ('UV/LED lamp 48 W', '', '', 450)]),
    text('advice', 'Not sure what to order?', 'Tell us what services you offer and how many clients you see each week, and your rep will build an opening order and a monthly restock list. Most salons save 10–15% by buying colour and developer by the box, and by keeping a small, well-chosen retail shelf — clients who buy aftercare come back sooner.\n\nNew brands are added every month; ask about samples before you commit to a full range.'),
    image_text('retail', 'Retail that sells', 'Shelf-ready aftercare ranges with testers and displays, so clients take your results home.', retail),
    image_text('nails-lashes', 'Nails & lashes', 'Gel, acrylic, tips, files and lamps — plus lash trays, glue and tint.', nails, side='left'),
])

t.page('equipment', 'Equipment', [
    ws_hero('Furniture & equipment', 'Delivered and assembled, with a 12-month warranty.', ('Ask for a fit-out quote', '/trade'), equipment),
    priced(t, 'equipment', 'items', 'Popular equipment', [('Hydraulic styling chair', '', '', 2950), ('Backwash unit', '', '', 6900), ('Hood dryer', '', '', 3400),
                                                           ('Salon trolley', '', '', 650), ('Massage bed', '', '', 3900), ('Nail station', '', '', 4200)]),
    gallery('installs', 'Recent installs', [basin, station, lounge]),
])

t.page('brands', 'Brands', [
    ws_hero('Brands we stock', 'Professional brands, bought from authorised distributors.', ('Open a trade account', '/trade'), retail),
    features('promise', 'Why buy from us', [('shield', 'Genuine stock', 'No grey imports.'), ('award', 'Training', 'Product classes for your team.'), ('truck', 'Reliable delivery', 'Next day in Durban.')]),
    image_text('rep', 'Your own rep', 'Every account has a rep who visits monthly, tracks what you use and tells you about deals first.', rep),
    image_text('training', 'Free product training', 'Monthly colour, nail and lash classes for account holders and their staff — at our Durban training room.', training, side='left'),
])

t.page('trade', 'Trade account', [
    ws_hero('Open a trade account', 'Trade prices, 30-day accounts and next-day delivery.', ('Apply below', '/trade'), rep),
    quote('Apply for a trade account', 'We’ll reply within one working day.', ['Trade account', 'Salon fit-out quote'],
          questions=[('Business name', 'text', [], True), ('Type of business', 'select', ['Hair salon', 'Nail bar', 'Spa', 'Barbershop', 'Freelance'], True), ('Town', 'text', [], True)]),
])

t.page('delivery', 'Delivery', [
    ws_hero('Delivery', 'Next day in Durban, 2–4 days in KZN, countrywide by courier.', ('Open a trade account', '/trade'), delivery),
    priced(t, 'delivery', 'rates', 'Delivery rates', [('Durban — orders over R750', '', 'Next day', 0), ('Durban — under R750', '', 'Next day', 95),
                                                      ('KZN', '', '2–4 days', 150), ('Countrywide courier', '', '3–5 days', 220)]),
    image_text('warehouse', 'Packed the same day', 'Orders placed by 15:00 are picked, checked and packed the same afternoon at our Springfield Park warehouse.', warehouse, side='left'),
])

t.page('salon-setup', 'Opening a salon', [
    ws_hero('Opening a salon? Start here', 'A practical checklist from the team that has fitted out more than 150 salons.', ('Ask for a fit-out quote', '/trade'), station),
    text('budget', 'What it costs to fit out a small salon', 'A four-chair hair salon typically needs four styling chairs, two backwash units, a hood dryer, two trolleys, a reception desk and an opening stock of colour, developer, treatments and retail products. Expect to spend R60,000 to R120,000 on furniture and equipment, and R15,000 to R30,000 on opening stock.\n\nPlumbing for basins is the item most often forgotten: budget for a plumber, a hot-water supply and drainage before your equipment arrives. Our fit-out team will visit your space, measure up and give you a full quote with delivery and assembly.'),
    steps('checklist', 'Your opening checklist', [
        ('Space & plumbing', 'Hot water and drains where the basins go.'),
        ('Furniture & equipment', 'Chairs, basins, dryers, trolleys and reception.'),
        ('Opening stock', 'Colour, developer, care and retail.'),
        ('Trade account', 'Monthly deliveries and 30-day terms once trading.'),
    ]),
    image_text('basins', 'Backwash units that last', 'Ceramic bowls, adjustable necks and comfortable seats — installed and backed by a 12-month warranty.', basin, side='left'),
], seo_title='Opening a salon — fit-out costs and checklist', seo_description='What it costs to fit out a small salon, and a checklist from our fit-out team.', menu=False)
t.page('faqs', 'FAQs', [
    ws_hero('FAQs', 'Accounts, delivery and returns.', ('Open a trade account', '/trade'), kit),
    faq('faq', 'Questions', [('Who can open an account?', 'Registered salons and freelance professionals.'), ('How do 30-day accounts work?', 'After three months of trading with us.'),
                             ('Can I return products?', 'Unopened, within 14 days.'), ('Do you sell to the public?', 'Our trade prices are for professionals only.'),
                             ('Do you do salon fit-outs?', 'Yes — ask for a quote.'), ('Where are you?', 'Springfield Park, Durban — collection welcome.')]),
])

t.page('contact', 'Contact', [
    reach(t, 'contact', 'Contact us', 'Orders, accounts and fit-outs.', 'Unit 4, Springfield Park, Durban', '071 000 0012'),
    open_hours(t, 'contact', [('07:30', '17:00')] * 5 + [('08:00', '12:00'), ('', '')]),
    directions('Find us', 'Off the N2, next to the tyre centre'),
])
menu_items(t, [('Ranges', 'ranges'), ('Equipment', 'equipment'), ('Brands', 'brands'), ('Delivery', 'delivery'), ('FAQs', 'faqs'), ('Contact', 'contact'), ('Trade account', 'trade')])
footer_links(t, [('Ranges', 'ranges'), ('Opening a salon', 'salon-setup'), ('Trade account', 'trade'), ('Contact', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
