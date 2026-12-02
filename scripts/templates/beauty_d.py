"""Sprint 41 — Beauty & wellness, part D: beauty supply store, skin care brand, salon wholesale."""
from lib import *

# ───────────────────────── Beauty supply store ─────────────────────────
t = T('beauty-supplies', 'beauty-supply-store', 'Beauty supply store', 1,
      'Bright and busy: hair, wigs, braiding hair and skin care — shop online, click & collect or visit.',
      '#BE185D', '#7C3AED', 'modern', 'round')
t.button = ('Shop now', '/shop')
t.sample('Crown Beauty Supplies', 'Bloemfontein')
hero_img = t.img('hero', 'Shelves of hair and beauty products', 'A well-stocked beauty supply store', 'beauty supply store shelves', 'shopping-bag')
braids = t.img('braids', 'Packs of braiding hair', 'Braiding hair packs on display', 'braiding hair packs', 'sparkles')
wigs = t.img('wigs', 'Wigs on display', 'Wigs on mannequin heads in the store', 'wigs display store', 'sparkles')
skin = t.img('skin', 'Skin and body care products', 'Skin and body care products on a shelf', 'skin care products shelf', 'droplets')
tools = t.img('tools', 'Hair tools and accessories', 'Combs, bonnets and hair tools', 'hair accessories combs bonnets', 'scissors')
counter = t.img('counter', 'Friendly help at the counter', 'A shop assistant helping a customer', 'beauty store assistant customer', 'smile')
p1 = t.img('p1', 'Braiding hair in colour 1B', 'A product: braiding hair pack', 'braiding hair pack product', 'package')
p2 = t.img('p2', 'A bottle of hair oil', 'A product: hair oil bottle', 'hair oil bottle product', 'droplet')
p3 = t.img('p3', 'A lace front wig', 'A product: lace front wig', 'lace front wig product', 'sparkles')
p4 = t.img('p4', 'Human hair bundles', 'A product: human hair bundles', 'human hair bundles', 'sparkles')
p5 = t.img('p5', 'A tub of body butter', 'A product: body butter tub', 'body butter jar', 'droplets')
p6 = t.img('p6', 'Edge control', 'A product: edge control or gel', 'edge control gel hair', 'sparkles')
PRODUCTS = [('Pre-stretched braiding hair — 1B', 45, None, 'p1'), ('Argan & castor hair oil 100 ml', 89, 109, 'p2'), ('Body wave lace front wig 18"', 1450, 1800, 'p3'),
            ('Human hair bundles 14"', 690, 790, 'p4'), ('Shea body butter 250 ml', 120, None, 'p5'), ('Edge control — strong hold', 75, None, 'p6')]

t.page('home', 'Home', [
    promo('promo', 'Free delivery in Bloemfontein on orders over R500. Click & collect in 2 hours.', 'Shop now', '/shop'),
    hero('split', 'Everything for your hair, skin and nails', 'Braiding hair, wigs, oils, tools and skin care at fair prices — shop online or visit us in town.', ('Shop now', '/shop'), ('Visit the store', '/visit'), [hero_img],
         facts=('Click & collect in 2 hours', 'Salon trade prices', 'WhatsApp orders')),
    shop(t, 'home', 'bestsellers', 'Bestsellers this week', PRODUCTS),
    features('ranges', 'Shop by range', [
        ('sparkles', 'Braiding hair', 'Every brand and colour, by the pack or the box.'), ('gem', 'Wigs & bundles', 'Lace fronts, closures and human hair.'),
        ('droplets', 'Hair care', 'Oils, treatments, gels and edge control.'), ('flower', 'Skin & body', 'Body butters, cleansers and sun care.'),
        ('scissors', 'Tools', 'Combs, bonnets, dryers and straighteners.'), ('users', 'For salons', 'Trade prices for registered salons.')]),
    image_text('braids', 'The biggest braiding hair wall in town', 'All the popular brands in every colour from 1B to 613 — buy one pack or a box of 50 at trade prices.', braids, button=('Shop braiding hair', '/braiding-hair')),
    image_text('wigs', 'Wigs you can try on', 'Lace fronts, closures and glueless wigs — come in and try them on, or ask our team for a video on WhatsApp.', wigs, side='left', button=('Shop wigs', '/hair-wigs')),
    steps('how', 'Click & collect', [('Order online', 'Pay by card, EFT or on collection.'), ('We pack it', 'Ready within 2 hours in trading hours.'),
                                     ('Collect', 'Skip the queue at the counter.')]),
    said(t, 'home', 'Customers say', [('Always has my colour in stock and the staff know their products.', 'Lebo M.', 'Regular customer', 5),
                                      ('Click & collect is so quick. Ordered at lunch, collected after work.', 'Ané S.', 'Online order', 5),
                                      ('Best trade prices for my salon in Bloem.', 'Mpho’s Hair Studio', 'Trade account', 5)]),
    faq('faq', 'Shopping questions', [('Do you deliver?', 'Yes — free in Bloemfontein over R500, and countrywide by courier from R99.'),
                                      ('Can I return a wig?', 'Unopened wigs within 7 days. For hygiene reasons, worn wigs can’t be returned.'),
                                      ('Do you have trade prices?', 'Yes, for registered salons and braiders — see our salon page.')]),
    open_hours(t, 'home', [('08:00', '17:30')] * 5 + [('08:00', '15:00'), ('09:00', '13:00')]),
    cta('shop', 'Shop online now', 'Delivered or ready to collect today.', 'Shop now', '/shop'),
], seo_title='Beauty supply store in Bloemfontein — braiding hair, wigs and skin care', seo_description='Braiding hair, wigs, hair care, tools and skin care. Shop online, click & collect or delivery.')

t.page('shop', 'Shop', [
    hero('centered', 'Shop', 'Order online for delivery or click & collect.', ('Visit the store', '/visit')),
    shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'),
    features('promise', 'Shop with confidence', [('shield', 'Genuine brands', 'Bought from authorised suppliers.'), ('truck', 'Fast delivery', '1–3 working days countrywide.'),
                                                 ('message', 'Help on WhatsApp', 'Not sure which product? Ask us.')]),
])

t.page('braiding-hair', 'Braiding hair', [
    hero('split', 'Braiding hair', 'All the popular brands and colours, by the pack or the box.', ('Shop braiding hair', '/shop'), images=[braids]),
    priced(t, 'braiding-hair', 'prices', 'Prices', [('Pre-stretched braiding hair — pack', 'Colours 1, 1B, 2, 4, 27, 30, 613.', '', 45), ('Box of 10 packs', '', '', 420),
                                                     ('Kinky twist hair — pack', '', '', 55), ('Crochet locs — pack', '', '', 85), ('Ombre colours — pack', '', '', 55)]),
    text('how-many', 'How many packs do I need?', 'Medium knotless at mid-back usually takes 5–6 packs. Small braids or waist length take 8 or more. Ask your stylist — or tell us the style and we’ll work it out.'),
    text('choose', 'Choosing braiding hair', 'Pre-stretched hair saves your braider time and gives soft, tapered ends — ideal for knotless braids. Kanekalon-style fibre is lighter and less itchy than cheaper plastic fibres; if your scalp is sensitive, soak the hair in warm water with a splash of apple cider vinegar before braiding, then let it dry.\n\nFor colour, 1B (off-black) blends with most natural hair, while 2 and 4 suit dark brown hair. Want a pop of colour? Peekaboo braids use one or two packs of a bright shade mixed in. Ask us — we’ll lay the colours next to your hair at the counter.'),
    gallery('wall', 'Our braiding hair wall', [braids, p1, tools]),
])

t.page('hair-wigs', 'Hair & wigs', [
    hero('split', 'Wigs & hair care', 'Lace fronts, closures, bundles and everything to look after them.', ('Shop wigs', '/shop'), images=[wigs]),
    gallery('wigs', 'In store now', [wigs, p3, tools, p2]),
    text('choose', 'Choosing your first wig', 'A synthetic wig is the easiest way to start: it holds its style after washing, costs less and is ready to wear. Human hair wigs cost more but last a year or longer with care, can be curled, straightened and coloured, and look the most natural.\n\nLace fronts give a natural hairline at the front; a closure wig is easier to install and maintain. Measure around your head from the hairline, behind the ears and across the nape — most heads fit a medium cap. In store, we’ll help you try on, adjust the straps and pick the right glue or band.'),
    steps('care', 'Making your wig last', [('Wash every 10–15 wears', 'Sulphate-free shampoo, cool water.'), ('Condition and air-dry', 'On a wig stand, never in a tumble dryer.'),
                                          ('Sleep in a satin bonnet', 'Less tangling and frizz.'), ('Use heat protection', 'On human hair, every time.')]),
    faq('faq', 'Wig questions', [('Can I try a wig on?', 'Yes, in store, with a wig cap.'), ('Human hair or synthetic?', 'Both — human hair lasts longer and can be heat-styled.')]),
])

t.page('skin-body', 'Skin & body', [
    hero('split', 'Skin & body care', 'Body butters, cleansers, sun care and local brands.', ('Shop skin care', '/shop'), images=[skin]),
    shop(t, 'skin-body', 'picks', 'Skin & body favourites', [PRODUCTS[4], PRODUCTS[1], PRODUCTS[5]]),
    text('advice', 'Honest advice at the counter', 'We stock body butters, cleansers, sunscreen and local brands made for melanin-rich skin — and we only sell products from authorised suppliers. We don’t stock skin-lightening creams with hydroquinone or mercury, and we’ll tell you honestly if a product isn’t right for your skin.\n\nFor dry skin in Bloem winters, a shea or cocoa body butter applied straight after a shower works best. For dark marks, ask about our niacinamide serums — and always pair them with sunscreen.'),
])

t.page('salons', 'For salons', [
    hero('split', 'Trade prices for salons and braiders', 'Register your salon for trade prices, bulk boxes and monthly accounts.', ('Apply for a trade account', '/visit'), images=[counter]),
    features('benefits', 'Trade benefits', [('wallet', 'Up to 20% off', 'On braiding hair and salon products.'), ('truck', 'Free salon delivery', 'Orders over R1,500 in Bloemfontein.'),
                                            ('calendar', '30-day accounts', 'For established salons.')]),
    quote('Apply for a trade account', 'We’ll reply within one working day.', ['Trade account'], questions=[('Salon name', 'text', [], True), ('Where are you?', 'text', [], True)]),
])

t.page('visit', 'Visit us', [
    hero('split', 'Visit the store', 'In the heart of town, with friendly advice and the biggest braiding hair wall in Bloem.', ('Get directions', '/visit'), images=[counter]),
    reach(t, 'visit', 'Contact the store', 'Or order on WhatsApp.', '45 Maitland Street, Bloemfontein CBD', '071 000 0010'),
    open_hours(t, 'visit', [('08:00', '17:30')] * 5 + [('08:00', '15:00'), ('09:00', '13:00')]),
    directions('Find us', 'Opposite the taxi rank, next to the bank'),
    gallery('store', 'Inside the store', [hero_img, braids, wigs, skin, tools, counter]),
])

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Orders, delivery, returns and trade accounts.', ('Shop now', '/shop')),
    faq('faq', 'Questions', [('Do you deliver?', 'Free in Bloemfontein over R500; countrywide from R99.'), ('How fast is click & collect?', 'Ready within 2 hours in trading hours.'),
                             ('Can I return products?', 'Unopened products within 7 days with your slip.'), ('Do you have trade prices?', 'Yes, for registered salons.'),
                             ('Can I order on WhatsApp?', 'Yes — send your list and we’ll send a payment link.'), ('Do you sell gift vouchers?', 'Yes, any amount.')]),
])
menu_items(t, [('Shop', 'shop'), ('Braiding hair', 'braiding-hair'), ('Hair & wigs', 'hair-wigs'), ('Skin & body', 'skin-body'), ('For salons', 'salons'), ('Visit', 'visit'), ('FAQs', 'faqs')])
footer_links(t, [('Shop', 'shop'), ('For salons', 'salons'), ('Visit', 'visit')])
t.write()

# ───────────────────────── Skin care brand ─────────────────────────
t = T('beauty-supplies', 'beauty-skincare-brand', 'Skin care brand', 2,
      'Clean and elegant: a local skin care brand with its story, routines, ingredients, stockists and online shop.',
      '#7C2D12', '#65A30D', 'elegant', 'soft')
t.button = ('Shop now', '/shop')
t.sample('Marula & Co.', 'Pretoria')
hero_img = t.img('hero', 'Skin care products with marula', 'The brand’s products styled with natural ingredients', 'skincare products natural ingredients', 'leaf')
founder = t.img('founder', 'The founder in her studio', 'The brand’s founder', 'black woman skincare founder', 'user')
ingredients = t.img('ingredients', 'Natural ingredients', 'Natural ingredients: oils, nuts, botanicals', 'natural skincare ingredients oils', 'leaf', decorative=True)
routine = t.img('routine', 'A woman applying serum', 'Someone applying a serum or moisturiser', 'woman applying serum face', 'sparkles')
lab = t.img('lab', 'Products being made in small batches', 'Small-batch production / filling bottles', 'skincare small batch making', 'flask-conical')
p1 = t.img('p1', 'Marula face oil', 'A product: face oil bottle', 'face oil dropper bottle', 'droplet')
p2 = t.img('p2', 'Gentle cleanser', 'A product: cleanser bottle', 'facial cleanser bottle', 'droplets')
p3 = t.img('p3', 'Day moisturiser', 'A product: moisturiser jar', 'face cream jar', 'sun')
p4 = t.img('p4', 'Body butter', 'A product: body butter', 'body butter natural', 'droplets')
PRODUCTS = [('Marula face oil 30 ml', 340, None, 'p1'), ('Gentle cream cleanser 150 ml', 220, None, 'p2'), ('Day moisturiser SPF 30', 290, None, 'p3'),
            ('Whipped body butter 200 ml', 260, 300, 'p4'), ('Glow routine set', 760, 850, 'p1'), ('Travel minis', 280, None, 'p2')]

t.page('home', 'Home', [
    hero('photo', 'Skin care made in South Africa, for South African skin', 'Small-batch formulas with marula, rooibos and baobab — gentle, effective and kind to every skin tone.', ('Shop now', '/shop'), ('Find your routine', '/routines'), [hero_img],
         facts=('Cruelty-free', 'Free delivery over R600', 'Made in Pretoria')),
    promo('promo', 'Free delivery over R600, and a free travel mini with every routine set.', 'Shop sets', '/routines'),
    shop(t, 'home', 'bestsellers', 'Bestsellers', PRODUCTS),
    features('why', 'Why Marula & Co.', [('leaf', 'Local ingredients', 'Marula, rooibos, baobab and kalahari melon.'), ('shield', 'Dermatologist-tested', 'Gentle enough for sensitive skin.'),
                                         ('heart', 'Cruelty-free', 'Never tested on animals.'), ('flower', 'Fragrance-free options', 'For reactive skin.'),
                                         ('sparkles', 'For every skin tone', 'Formulated to even tone without bleaching agents.'), ('home', 'Made in small batches', 'Fresh, in Pretoria.')]),
    image_text('ingredients', 'Ingredients from home', 'Cold-pressed marula oil from Limpopo, rooibos extract from the Cederberg and baobab from the north. We work directly with community co-ops.', ingredients, button=('Our ingredients', '/ingredients')),
    steps('routine', 'A simple routine', [('Cleanse', 'Gentle cream cleanser, morning and night.'), ('Treat', 'Two drops of marula face oil.'), ('Protect', 'Day moisturiser with SPF 30.')]),
    image_text('founder', 'Started at a kitchen table', 'Lerato started Marula & Co. in 2019, making face oil for friends with sensitive skin. Today our products are in 40 stores — and still made in small batches.', founder, side='left', button=('Our story', '/story')),
    said(t, 'home', 'Customers say', [('The face oil faded my dark marks in a month. I’ve tried everything.', 'Nolwazi T.', 'Marula face oil', 5),
                                      ('Finally a sunscreen with no white cast on my skin!', 'Busi K.', 'Day moisturiser SPF 30', 5),
                                      ('Proudly local and genuinely good.', 'Carmen L.', 'Glow routine set', 5)]),
    faq('faq', 'Questions', [('Is it suitable for sensitive skin?', 'Yes — all products are dermatologist-tested, with fragrance-free options.'),
                             ('Where else can I buy?', 'At 40 stockists — see our stockists page.'), ('How long does delivery take?', '2–4 working days; free over R600.')]),
    cta('shop', 'Find your glow', 'Shop the bestsellers or build your routine.', 'Shop now', '/shop'),
], seo_title='Natural South African skin care — marula, rooibos, baobab', seo_description='Small-batch, cruelty-free skin care for every skin tone. Shop online, free delivery over R600.')

t.page('shop', 'Shop', [
    hero('centered', 'Shop', 'Free delivery over R600.', ('Find your routine', '/routines')),
    shop(t, 'shop', 'all', 'All products', PRODUCTS, limit='up-to-12'),
])

t.page('routines', 'Find your routine', [
    hero('split', 'Find your routine', 'Three simple routines for the most common skin concerns.', ('Shop routines', '/shop'), images=[routine]),
    offers(t, 'routines', 'sets', 'Routine sets', [
        ('Glow (dull or uneven skin)', ['Cream cleanser', 'Marula face oil', 'Day moisturiser SPF 30'], 760, True, 'Shop set', '/shop'),
        ('Calm (sensitive skin)', ['Fragrance-free cleanser', 'Rooibos calming serum', 'Fragrance-free moisturiser'], 790, False, 'Shop set', '/shop'),
        ('Clear (oily or breakouts)', ['Gel cleanser', 'Baobab balancing serum', 'Light gel moisturiser'], 740, False, 'Shop set', '/shop'),
    ]),
    text('which', 'Which routine is for me?', 'If your skin looks dull or has dark marks, start with Glow. If it stings, turns red or reacts to fragrance, choose Calm — everything in it is fragrance-free and patch-tested. If you get shiny by midday or have regular breakouts, choose Clear: the gel textures won’t feel heavy in Highveld heat.\n\nNot sure? Send us a photo of your skin in daylight on WhatsApp and our skin therapist will suggest a routine — no obligation to buy.'),
    faq('faq', 'Routine questions', [('How long until I see results?', 'Most people notice a difference in 4–6 weeks.'), ('Can I use the oil under make-up?', 'Yes — let it absorb for a few minutes first.')]),
])

t.page('ingredients', 'Ingredients', [
    hero('split', 'Our ingredients', 'Southern African botanicals, sourced fairly.', ('Shop now', '/shop'), images=[ingredients]),
    features('list', 'Key ingredients', [('leaf', 'Marula oil', 'Rich in antioxidants and oleic acid — nourishing without clogging.'), ('leaf', 'Rooibos extract', 'Calms redness and irritation.'),
                                         ('leaf', 'Baobab oil', 'Light, fast-absorbing and balancing.'), ('leaf', 'Kalahari melon', 'Softens and hydrates.'),
                                         ('shield', 'Niacinamide', 'Evens tone and strengthens the skin barrier.'), ('sparkles', 'Zinc oxide', 'Mineral sun protection.')]),
    image_text('sourcing', 'Fair sourcing', 'We buy marula oil from a women’s co-operative in Limpopo, paying above market price and funding training.', lab, side='left'),
])

t.page('story', 'Our story', [
    hero('split', 'Our story', 'From a kitchen table in Pretoria to 40 stores.', ('Shop now', '/shop'), images=[founder]),
    text('story', 'How it started', 'Lerato struggled for years to find skin care that worked for her sensitive, melanin-rich skin. In 2019 she started blending marula oil at her kitchen table for herself and friends. Word spread — and Marula & Co. was born.\n\nToday we’re a team of eight, still making every product in small batches in Pretoria.'),
    image_text('lab', 'Made in small batches', 'Every batch is made, filled and labelled by hand, and dated so you know it’s fresh.', lab),
    features('promises', 'What we promise', [('leaf', 'No harsh lighteners', 'No hydroquinone, mercury or steroids — ever.'), ('heart', 'Cruelty-free', 'Never tested on animals.'),
                                             ('shield', 'Dermatologist-tested', 'Every formula, before launch.'), ('award', 'Proudly local', 'Made in Pretoria with Southern African botanicals.')]),
])

t.page('stockists', 'Stockists', [
    hero('centered', 'Where to buy', 'Find us online and in 40 stores.', ('Shop online', '/shop')),
    where(t, 'stockists', 'Stockists', 'A selection of our stockists.', ['Pretoria — Menlyn', 'Pretoria — Brooklyn', 'Johannesburg — Rosebank', 'Johannesburg — Sandton',
                                                                          'Cape Town — Gardens', 'Durban — Umhlanga', 'Bloemfontein — Loch Logan', 'Polokwane — Mall of the North']),
    cta('stock', 'Want to stock us?', 'We’d love to hear from you.', 'Wholesale enquiries', '/contact'),
])

sun = t.img('sun', 'Applying sunscreen outdoors', 'Someone applying sunscreen outdoors', 'woman applying sunscreen face', 'sun')
marks = t.img('marks', 'Even, glowing skin', 'Close-up of healthy, even skin', 'glowing skin close up black woman', 'sparkles')
t.page('skin-guide', 'Skin guide', [
    hero('split', 'Your skin guide', 'Straight answers to the questions we’re asked most.', ('Find your routine', '/routines'), images=[marks]),
    text('marks', 'Fading dark marks safely', 'Dark marks after breakouts (post-inflammatory hyperpigmentation) are common in melanin-rich skin. The most important step is daily sunscreen — without it, marks darken again. Gentle ingredients like niacinamide, vitamin C and marula oil help even the tone over six to twelve weeks.\n\nAvoid harsh scrubs and any product promising overnight lightening. Some contain hydroquinone or mercury, which can damage skin. If you’re unsure about a product, send us a photo of the label and we’ll tell you honestly.'),
    image_text('sun', 'Yes, you need sunscreen', 'Melanin offers some protection, but not enough to stop dark marks and sun damage. Choose a mineral SPF 30 that blends without a white cast — like our day moisturiser.', sun, side='left', button=('Shop SPF', '/shop')),
    steps('layering', 'Layering in the right order', [('Cleanser', 'Morning and night.'), ('Serum or oil', 'Two to three drops.'), ('Moisturiser', 'Locks it in.'), ('SPF (morning)', 'Last step, every day.')]),
], seo_title='Skin guide — dark marks, sunscreen and layering', seo_description='How to fade dark marks safely, why melanin-rich skin needs SPF, and how to layer products.', menu=False)
t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Products, orders and delivery.', ('Shop now', '/shop')),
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

# ───────────────────────── Salon wholesale ─────────────────────────
t = T('beauty-supplies', 'beauty-salon-wholesale', 'Salon wholesale', 3,
      'Professional and efficient: product ranges, equipment, brands, trade accounts and delivery for salons.',
      '#0F172A', '#EC4899', 'clean', 'soft')
t.button = ('Open a trade account', '/trade')
t.sample('ProSalon Wholesale', 'Durban')
hero_img = t.img('hero', 'A warehouse of salon products', 'A wholesale warehouse with salon products', 'salon products warehouse wholesale', 'warehouse')
equipment = t.img('equipment', 'Salon chairs and equipment', 'Salon furniture and equipment', 'salon equipment chairs', 'armchair')
colour = t.img('colour', 'Professional hair colour tubes', 'Professional hair colour products', 'professional hair dye tubes', 'palette')
nails = t.img('nails', 'Nail salon products', 'Gel polish and nail products', 'gel polish bottles nail salon', 'sparkles')
delivery = t.img('delivery', 'A delivery van being loaded', 'Delivery boxes / van being loaded', 'delivery boxes van loading', 'truck')
rep = t.img('rep', 'A sales rep visiting a salon', 'A sales representative with a salon owner', 'sales rep salon owner', 'handshake')
training = t.img('training', 'A product training session', 'A training or product demo for stylists', 'hairdresser training class', 'graduation-cap')
basin = t.img('basin', 'A row of salon wash basins', 'Salon backwash basins installed', 'salon wash basins', 'droplets')
retail = t.img('retail', 'A salon retail shelf', 'A neat retail shelf of hair care products in a salon', 'salon retail shelf hair products', 'shopping-bag')
station = t.img('station', 'A finished salon interior', 'A newly fitted salon interior', 'modern hair salon interior', 'store')

t.page('home', 'Home', [
    hero('split', 'Everything your salon needs, delivered', 'Professional hair, nail and beauty products, equipment and furniture at trade prices — delivered across KZN.', ('Open a trade account', '/trade'), ('Our ranges', '/ranges'), [hero_img],
         facts=('Next-day delivery in Durban', '30-day accounts', '2,000+ products')),
    facts_bar('numbers', '', [('1,200+', 'salons supplied'), ('2,000+', 'products'), ('40', 'brands'), ('Next day', 'Durban delivery')]),
    features('ranges', 'Our ranges', [('palette', 'Hair colour & care', 'Professional colour, developers, treatments.'), ('sparkles', 'Nails', 'Gel, acrylic, tools and lamps.'),
                                      ('eye', 'Lashes & brows', 'Extensions, glue, tints and lamination.'), ('flower', 'Skin & spa', 'Wax, facials and massage oils.'),
                                      ('home', 'Furniture & equipment', 'Chairs, basins, trolleys, dryers.'), ('scissors', 'Tools', 'Scissors, clippers and brushes.')]),
    priced(t, 'home', 'deals', 'This month’s trade deals', [
        ('Professional colour — 100 ml tube', 'All shades, box of 12.', '', 780), ('Developer 1 litre', '20, 30 or 40 vol.', '', 95),
        ('Gel polish — 15 ml', 'Box of 10 assorted.', '', 650), ('Lash extensions — tray', 'Classic or volume.', '', 140),
        ('Hydraulic salon chair', 'Black or white.', '', 2950), ('Backwash basin unit', 'Ceramic bowl.', '', 6900)], note='Trade prices excl. VAT, for account holders.'),
    gallery('fitouts', 'Recent salon fit-outs', [station, basin, retail, training]),
    image_text('equipment', 'Fit out your salon', 'Chairs, basins, trolleys and stations — delivered, assembled and backed by a 12-month warranty. Ask for a full fit-out quote.', equipment, button=('Equipment', '/equipment')),
    steps('how', 'How trade accounts work', [('Apply online', 'Send your salon details.'), ('Get approved', 'Within one working day.'),
                                              ('Order', 'Online, on WhatsApp or with your rep.'), ('Delivered', 'Next day in Durban, 2–4 days in KZN.')]),
    image_text('training', 'Free product training', 'Monthly colour, nail and lash classes for account holders and their staff — at our Durban training room.', training, side='left'),
    said(t, 'home', 'Salons say', [('Next-day delivery has changed how we run the salon. No more running out of developer.', 'Shanaaz, Glamour Studio', 'Account since 2020', 5),
                                   ('Our rep knows exactly what we use and when we need it.', 'Thembi, Thembi’s Nails', 'Nail bar', 5),
                                   ('Fitted out our whole second branch — on time, on budget.', 'Ravi, Cut & Colour', 'Salon fit-out', 5)]),
    faq('faq', 'Trade questions', [('Who can open an account?', 'Registered salons, spas, nail bars and freelance professionals.'),
                                   ('Is there a minimum order?', 'R750 for free delivery in Durban.'), ('Do you deliver outside KZN?', 'Yes, by courier countrywide.')]),
    cta('trade', 'Open your trade account', 'Approved in one working day.', 'Apply now', '/trade'),
], seo_title='Salon wholesale in Durban — hair, nails, beauty and equipment', seo_description='Professional salon products and equipment at trade prices. Next-day delivery in Durban, 30-day accounts.')

t.page('ranges', 'Ranges', [
    hero('split', 'Product ranges', 'Over 2,000 professional products from 40 brands.', ('Open a trade account', '/trade'), images=[colour]),
    priced(t, 'ranges', 'hair', 'Hair', [('Colour — 100 ml', '', '', 72), ('Developer — 1 l', '', '', 95), ('Bond treatment — 500 ml', '', '', 420), ('Keratin kit', '', '', 890)]),
    priced(t, 'ranges', 'nails', 'Nails', [('Gel polish — 15 ml', '', '', 68), ('Acrylic powder — 100 g', '', '', 160), ('UV/LED lamp 48 W', '', '', 450)]),
    text('advice', 'Not sure what to order?', 'Tell us what services you offer and how many clients you see each week, and your rep will build an opening order and a monthly restock list. Most salons save 10–15% by buying colour and developer by the box, and by keeping a small, well-chosen retail shelf — clients who buy aftercare come back sooner.\n\nNew brands are added every month; ask about samples before you commit to a full range.'),
    image_text('retail', 'Retail that sells', 'Shelf-ready aftercare ranges with testers and displays, so clients take your results home.', retail),
    image_text('nails-lashes', 'Nails & lashes', 'Gel, acrylic, tips, files and lamps — plus lash trays, glue and tint.', nails, side='left'),
])

t.page('equipment', 'Equipment', [
    hero('split', 'Furniture & equipment', 'Delivered and assembled, with a 12-month warranty.', ('Ask for a fit-out quote', '/trade'), images=[equipment]),
    priced(t, 'equipment', 'items', 'Popular equipment', [('Hydraulic styling chair', '', '', 2950), ('Backwash unit', '', '', 6900), ('Hood dryer', '', '', 3400),
                                                           ('Salon trolley', '', '', 650), ('Massage bed', '', '', 3900), ('Nail station', '', '', 4200)]),
])

t.page('brands', 'Brands', [
    hero('centered', 'Brands we stock', 'Professional brands, bought from authorised distributors.', ('Open a trade account', '/trade')),
    features('promise', 'Why buy from us', [('shield', 'Genuine stock', 'No grey imports.'), ('award', 'Training', 'Product classes for your team.'), ('truck', 'Reliable delivery', 'Next day in Durban.')]),
    image_text('rep', 'Your own rep', 'Every account has a rep who visits monthly, tracks what you use and tells you about deals first.', rep),
])

t.page('trade', 'Trade account', [
    hero('split', 'Open a trade account', 'Trade prices, 30-day accounts and next-day delivery.', ('Apply below', '/trade'), images=[rep]),
    quote('Apply for a trade account', 'We’ll reply within one working day.', ['Trade account', 'Salon fit-out quote'],
          questions=[('Business name', 'text', [], True), ('Type of business', 'select', ['Hair salon', 'Nail bar', 'Spa', 'Barbershop', 'Freelance'], True), ('Town', 'text', [], True)]),
])

t.page('delivery', 'Delivery', [
    hero('split', 'Delivery', 'Next day in Durban, 2–4 days in KZN, countrywide by courier.', ('Open a trade account', '/trade'), images=[delivery]),
    priced(t, 'delivery', 'rates', 'Delivery rates', [('Durban — orders over R750', '', 'Next day', 0), ('Durban — under R750', '', 'Next day', 95),
                                                      ('KZN', '', '2–4 days', 150), ('Countrywide courier', '', '3–5 days', 220)]),
])

t.page('salon-setup', 'Opening a salon', [
    hero('split', 'Opening a salon? Start here', 'A practical checklist from the team that has fitted out more than 150 salons.', ('Ask for a fit-out quote', '/trade'), images=[station]),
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
    hero('centered', 'FAQs', 'Accounts, delivery and returns.', ('Open a trade account', '/trade')),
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
