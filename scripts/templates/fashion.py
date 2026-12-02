"""Tailoring & fashion — Signature (Sprint 48): made-to-measure tailor, fashion label, alterations & repairs.

Judged against the leading fashion sites' patterns (Zara's editorial canvas, “shop the look”, product cards with
prices) and the tailoring themes on ThemeForest (Good Tailor and others: a slider, a price list, little else). Three
looks, each its own: a bespoke tailor in navy and gold whose opening marks the fitting steps along a tape measure (Lodge
type, the Luxury ground); a womenswear label in terracotta and indigo opening on a huge title over three staggered
portraits (Couture type, modern minimal); and a quick, cheerful repair shop in violet and yellow with its prices in the
first screen (Market type, the Bold ground).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Made-to-measure tailor — Signature measure ─────────────────────────
t = T('tailoring-fashion', 'tailor-made-to-measure', 'Made-to-measure tailor', 1,
      'Signature measure: a bespoke tailor — the fitting steps along a tape measure, suits and traditional wear, '
      'wedding parties, fabrics, the process and a fitting to book.',
      '#1F2A44', '#C9A227', 'lodge', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Bespoke suits, agbada, kaftans and wedding wear, cut and sewn by hand in Rosebank — for men who want it to fit.'
t.button = ('Book a fitting', '/booking')
t.sample('Asante Bespoke', 'Rosebank')
t.footer_contact = dict(address='Shop 7, The Firs, Cradock Avenue, Rosebank', phone='011 000 0025', whatsapp='071 000 0025',
                        email='fittings@asantebespoke.co.za', hours='Tue–Fri 09:00–18:00\nSat 09:00–14:00')
hero_img = t.img('hero', 'A client in a three-piece suit seated in the fitting room', 'A client in his finished suit (portrait)', 'african man suit tailor shop', 'scissors')
measured = t.img('measured', 'The tailor measuring a client’s chest', 'A fitting in progress (landscape)', 'tailor measuring black client chest', 'scissors')
brown = t.img('brown', 'A client in a brown suit and waistcoat', 'A finished suit (portrait)', 'african man brown suit waistcoat', 'user')
columns = t.img('columns', 'A client in a dark suit beside orange columns', 'A suit, styled (portrait)', 'elegant man suit columns rwanda', 'user')
teal = t.img('teal', 'A bold teal suit, made to measure', 'A statement suit (portrait)', 'black man teal suit', 'user')
crossed = t.img('crossed', 'A client in a navy suit and patterned tie', 'A business suit (portrait)', 'african man navy suit tie', 'user')
agbada = t.img('agbada', 'A client in an embroidered agbada and cap', 'Traditional wear (portrait)', 'man traditional african outfit cap', 'gem')
robe = t.img('robe', 'An embroidered robe in cream and burgundy', 'Embroidered traditional wear (portrait)', 'man african embroidered robe', 'gem')
kaftan = t.img('kaftan', 'A client in a green kaftan', 'A kaftan (portrait)', 'man green traditional african attire', 'gem')
button = t.img('button', 'Adjusting a button on a tailored jacket', 'A finishing detail (portrait)', 'hand button tailored suit', 'scissors')
jacket = t.img('jacket', 'A suit jacket on a mannequin with a tape measure', 'A jacket in the making (portrait)', 'suit jacket mannequin tape measure', 'scissors')
embroidery = t.img('embroidery', 'Hand embroidery on a traditional garment', 'Hand embroidery (landscape)', 'nigerian tailor embroidery', 'scissors')
stitch = t.img('stitch', 'Hand-stitching the detail on a white garment', 'Hand stitching (portrait)', 'tailor hand stitching white garment', 'scissors')

STEPS = ('Measure & choose cloth', 'Two fittings', 'Ready in three weeks')

t.page('home', 'Home', [
    sig(hero('measure', 'Cut for you. Nobody else.', 'Suits, agbada, kaftans and wedding wear — drafted from your measurements, cut by hand and fitted twice, so it fits the way you stand.',
             ('Book a fitting', '/booking'), ('See our work', '/suits'), [hero_img], facts=STEPS),
        kicker='Bespoke tailor · Rosebank'),
    statement('promise', 'Our promise', 'Your pattern is drafted from scratch, never adjusted from a block. If it isn’t right at the second fitting, we fit it again — at no charge, as many times as it takes.',
              link=('How it works', '/process')),
    cards(t, 'home', 'work', 'What we make', 'Suits, traditional wear and everything between', [
        ('Suits', 'Two- and three-piece, in wool, linen and mohair.', brown, 6500, '/suits'),
        ('Traditional wear', 'Agbada, kaftans, dashikis and isidwaba for men.', agbada, 3800, '/traditional'),
        ('Wedding parties', 'The groom, the groomsmen and the fathers — matched.', columns, 5200, '/weddings'),
    ], intro='Prices are a guide and include two fittings; your quote follows your choice of cloth.'),
    sig(image_text('fitting', 'Two fittings, not one', 'The first fitting is in a baste — a loosely sewn shell — so we can move the shoulders, the waist and the length before a single seam is final. The second is the finished garment, pressed and ready for the last adjustments.', measured, side='left',
                   button=('Book a fitting', '/booking')),
        layout='overlap', kicker='The process', image2=jacket['src'], image2Alt=jacket['alt']),
    sig(priced(t, 'home', 'prices', 'Prices', [
        ('Two-piece suit', 'Including cloth from our standard range.', '3 weeks', 6500, True), ('Three-piece suit', 'Suit and waistcoat.', '3 weeks', 7800, True),
        ('Agbada set', 'Three pieces, with embroidery.', '3 weeks', 4800, True), ('Kaftan', 'With trousers.', '2 weeks', 2600, True),
        ('Shirt', 'From four in the same pattern.', '2 weeks', 850, True), ('Rush order', 'Ten working days.', '', 1500)],
        intro='Bring your own cloth and we’ll take R1,500 off a suit.'), layout='menu', kicker='Fees', image=crossed['src'], imageAlt=crossed['alt']),
    sig(said(t, 'home', 'Clients say', [('The first suit I’ve owned that actually fits my shoulders. My wife noticed before I said anything.', 'Kwame A.', 'Three-piece suit', 5),
                                        ('Six matching agbadas for my wedding party, all fitted in one Saturday.', 'Tunde O.', 'Wedding party', 5),
                                        ('They remembered my measurements two years later. Second suit in two weeks.', 'Lwazi N.', 'Returning client', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('recent', 'Recent work', [teal, robe, kaftan, button, embroidery, stitch]), layout='editorial', kicker='Gallery'),
    sig(faq('faq', 'Questions', [('How long does a suit take?', 'Three weeks from the first measure, with two fittings.'),
                                 ('Can I bring my own cloth?', 'Yes — three metres for a suit, and we’ll take R1,500 off.'),
                                 ('Do you dress wedding parties?', 'Yes, matched for up to twelve men, in one or two Saturdays.')]),
        layout='split', kicker='Good to know', intro='Timing, cloth and wedding parties.', linkLabel='How it works', linkHref='/process'),
    sig(cta('book', 'Book your first fitting.', 'Forty-five minutes, no obligation — bring a suit you like.', 'Book a fitting', '/booking'),
        layout='photo', kicker='Fittings', image=teal['src'], imageAlt=teal['alt']),
], seo_title='Bespoke tailor in Rosebank — suits, agbada and wedding wear made to measure', seo_description='Made-to-measure suits, agbada, kaftans and wedding wear, cut by hand with two fittings. Book a fitting in Rosebank.')
t.sb('home', 'promise', signature='Kofi Asante, master tailor')


def tailor_hero(heading, text, photo, button=('Book a fitting', '/booking')):
    return sig(hero('measure', heading, text, button, images=[photo], facts=STEPS), kicker='Asante Bespoke')


t.page('suits', 'Suits', [
    tailor_hero('Suits', 'Two- and three-piece, single- or double-breasted, in wool, linen and mohair.', brown),
    features('choices', 'Your choices', [('scissors', 'Cut', 'Single- or double-breasted, notch or peak lapels.'), ('palette', 'Cloth', 'Wool, linen, mohair — 300 swatches.'),
                                          ('gem', 'Details', 'Working cuffs, ticket pocket, contrast lining.'), ('check', 'Fit', 'Slim, classic or relaxed — your call.')]),
    gallery('suits', 'Suits we’ve made', [brown, columns, teal, crossed]),
])

t.page('traditional', 'Traditional wear', [
    tailor_hero('Traditional wear', 'Agbada, kaftans, dashikis and isidwaba — with embroidery by hand.', agbada),
    image_text('embroidery', 'Embroidered by hand', 'Necklines and sleeves are embroidered by hand in our workshop, in thread matched or contrasted to your cloth. Allow an extra week for heavy embroidery.', embroidery, side='left'),
    gallery('traditional', 'Recent pieces', [agbada, robe, kaftan, stitch]),
])

t.page('weddings', 'Weddings', [
    tailor_hero('Grooms & wedding parties', 'The groom, the groomsmen and the fathers — matched, fitted and ready a week early.', columns),
    steps('party', 'Dressing a wedding party', [('Consultation', 'Colours, cloth and the look — with the groom.'), ('Measure day', 'Everyone measured in one Saturday.'),
                                                ('Fittings', 'Two fittings, in small groups.'), ('Collection', 'A week before the wedding.')]),
    offers(t, 'weddings', 'packages', 'Wedding packages', [
        ('The groom', ['Suit or agbada', 'Shirt & tie', 'Two fittings'], 7500, False, 'Book a consultation', '/booking'),
        ('Groom & four groomsmen', ['Matched suits or traditional wear', 'Measure day'], 29000, True, 'Book a consultation', '/booking'),
        ('Fathers of the couple', ['Suit or agbada', 'Matched to the party'], 6200, False, 'Book a consultation', '/booking'),
    ]),
])

t.page('fabrics', 'Fabrics', [
    tailor_hero('Fabrics', 'Three hundred swatches — or bring your own cloth.', jacket),
    features('cloth', 'Our cloth', [('leaf', 'Linen', 'Cool for summer weddings.'), ('star', 'Wool', 'Super 110s to 150s, all year round.'),
                                    ('gem', 'Mohair', 'South African mohair, crisp and light.'), ('palette', 'Damask & lace', 'For traditional wear.')]),
    text('own', 'Bringing your own cloth', 'Bring three metres for a suit, four and a half for an agbada. We check it for flaws and shrinkage before we cut — and we’ll take R1,500 off a suit.'),
])

t.page('process', 'How it works', [
    tailor_hero('How it works', 'Measure, two fittings and collection — three weeks.', measured),
    steps('steps', 'Step by step', [('Consultation & measure', '45 minutes: style, cloth and 30 measurements.'), ('Pattern & cut', 'Your pattern drafted by hand.'),
                                    ('First fitting', 'In a baste, about ten days later.'), ('Final fitting & collection', 'Pressed and ready.')]),
    text('keep', 'We keep your pattern', 'Your paper pattern is kept on file, so your next suit or shirt needs only a check of your measurements — and can be ready in two weeks.'),
])

t.page('about', 'About', [
    tailor_hero('About us', 'A tailor’s shop in Rosebank since 2010.', button, ('Book a fitting', '/booking')),
    statement('story', 'Our story', 'I learnt to cut in my uncle’s shop in Kumasi and in Savile Row workrooms in London. In Rosebank we make both — English suits and West African traditional wear — with the same patience.',
              signature='Kofi Asante, master tailor'),
    gallery('shop', 'The workroom', [jacket, embroidery, stitch, measured]),
])

t.page('booking', 'Book a fitting', [
    book('Book a fitting', 'Choose a consultation or a fitting and a time.'),
    reach(t, 'booking', 'Contact the shop', 'WhatsApp for quick questions.', 'Shop 7, The Firs, Cradock Avenue, Rosebank', '071 000 0025'),
    directions('Find us', 'Ground floor, next to the jewellers'),
], menu=False)
menu_items(t, [('Suits', 'suits'), ('Traditional', 'traditional'), ('Weddings', 'weddings'), ('Fabrics', 'fabrics'), ('How it works', 'process'), ('About', 'about')])
footer_links(t, [('How it works', 'process'), ('Fabrics', 'fabrics'), ('Book a fitting', 'booking')])
t.write()

# ───────────────────────── Fashion label — Signature runway ─────────────────────────
t = T('tailoring-fashion', 'fashion-label', 'Fashion label', 2,
      'Signature runway: a fashion label — the collection’s name over three staggered portraits, the shop, the '
      'lookbook, made-to-order pieces and a size guide.',
      '#B5482F', '#2B3A67', 'couture', 'square')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Modern African womenswear in wax print and adire, made in small runs in Johannesburg.'
t.button = ('Shop the collection', '/collection')
t.sample('Adire House', 'Braamfontein')
t.footer_contact = dict(address='Studio 3, 70 Juta Street, Braamfontein', phone='011 000 0026', whatsapp='071 000 0026',
                        email='hello@adirehouse.co.za', hours='Studio Thu–Sat 10:00–17:00\nOnline every day')
hero_a = t.img('hero-a', 'A model in a blue wax-print dress in a garden', 'The collection, first look (portrait)', 'african woman blue ankara dress garden', 'gem')
hero_b = t.img('hero-b', 'A model in a pink wrap dress and headwrap', 'The collection, second look (portrait)', 'african woman pink ankara dress', 'gem')
hero_c = t.img('hero-c', 'A model in a patterned dress and headwrap, seated', 'The collection, third look (portrait)', 'woman vibrant african dress seated', 'gem')
teal = t.img('teal', 'A wax-print gown in teal and orange', 'A gown (portrait)', 'nigerian woman ankara indoors', 'gem')
dark = t.img('dark', 'A printed dress against a dark backdrop', 'A dress (portrait)', 'woman ankara dark background', 'gem')
mermaid = t.img('mermaid', 'A fitted mermaid gown in wax print', 'An evening gown (portrait)', 'ankara mermaid gown headwrap', 'gem')
shades = t.img('shades', 'A bold print with a headwrap and sunglasses', 'A styled look (portrait)', 'african attire sunglasses portrait', 'gem')
textile = t.img('textile', 'A model surrounded by colourful textiles', 'The cloth (portrait)', 'model colorful textiles abuja', 'palette')
pair = t.img('pair', 'Two friends in matching wax-print dresses', 'Two looks together (portrait)', 'two african women ankara outdoors', 'users')
seated = t.img('seated', 'A model in a wax-print dress and headwrap, seated', 'A matching set (portrait)', 'nigerian ankara dress headwrap seated', 'gem')
offshoulder = t.img('offshoulder', 'An off-shoulder print top and skirt', 'A two-piece (portrait)', 'african woman off shoulder print', 'gem')
kano = t.img('kano', 'A print dress photographed outdoors', 'Outdoor look (portrait)', 'african attire outdoors kano', 'gem')
handbag = t.img('handbag', 'A print dress styled with a handbag', 'An accessorised look (portrait)', 'african attire handbag portrait', 'gem')
headwrap = t.img('headwrap', 'A blue headwrap with a print dress', 'A headwrap (portrait)', 'nigerian woman blue head wrap', 'gem')

t.page('home', 'Home', [
    promo('promo', 'Free delivery in South Africa over R1,500 — and free exchanges within 30 days.', 'Shop now', '/collection'),
    sig(hero('runway', 'The Lagos to Joburg collection', 'Wax print and hand-dyed adire, cut into easy shapes you’ll wear to work, to weddings and on Sunday — made in small runs in our Braamfontein studio.',
             ('Shop the collection', '/collection'), ('See the lookbook', '/lookbook'), [hero_a, hero_b, hero_c],
             facts=('Sizes 6 to 24', 'Free exchanges within 30 days', 'Made in Johannesburg')),
        kicker='New season · Summer 2026'),
    sig(shop(t, 'home', 'new', 'New in', [
        ('Ife wrap dress', 1450, None, 'teal'), ('Ayo off-shoulder set', 1680, None, 'offshoulder'), ('Zuri maxi gown', 2250, None, 'mermaid'),
        ('Ngozi shirt dress', 1290, 1590, 'kano'), ('Amara two-piece', 1590, None, 'seated'), ('Kemi headwrap', 290, None, 'headwrap')],
        intro='Small runs — when a print sells out, it’s gone.'), layout='shelf', kicker='Shop', linkLabel='Shop everything', linkHref='/collection'),
    statement('promise', 'The label', 'Every print is chosen by hand in Lagos and Kumasi markets, every pattern cut for a real South African body, and every piece sewn by six women in our studio who are paid properly for it.',
              link=('Our story', '/about')),
    sig(image_text('adire', 'Hand-dyed adire', 'Adire is Yoruba resist-dyed cloth, patterned by hand with cassava paste and indigo. We work with two families of dyers in Abeokuta — no two lengths are the same, so no two of these pieces are either.', textile, side='left',
                   button=('Shop adire', '/collection')),
        layout='overlap', kicker='The cloth', image2=headwrap['src'], image2Alt=headwrap['alt']),
    sig(gallery('lookbook', 'The lookbook', [pair, dark, shades, handbag, kano, seated]), layout='editorial', kicker='Lookbook', linkLabel='See the full lookbook', linkHref='/lookbook'),
    cards(t, 'home', 'services', 'Beyond the rail', 'Made for you, too', [
        ('Made to order', 'Any style in your size and choice of print.', mermaid, 1800, '/made-to-order'),
        ('Bridal & aso ebi', 'Matching looks for the whole party.', pair, 2200, '/made-to-order'),
        ('Size guide', 'Measure once, shop with confidence.', offshoulder, 0, '/size-guide'),
    ]),
    sig(said(t, 'home', 'Customers say', [('The Zuri gown fits like it was made for me — and I’m a size 20.', 'Thandeka M.', 'Zuri maxi gown', 5),
                                          ('Wore the Ife dress to a wedding and was asked about it all night.', 'Adaeze O.', 'Ife wrap dress', 5),
                                          ('Exchanged a size in two days, no questions.', 'Refilwe K.', 'Ngozi shirt dress', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('How long does delivery take?', 'Two to four working days in South Africa.'),
                                 ('Can I exchange a size?', 'Yes — free within 30 days, unworn and with tags.'),
                                 ('Do you make plus sizes?', 'Every piece comes in sizes 6 to 24, and made to order beyond.')]),
        layout='split', kicker='Good to know', intro='Delivery, exchanges and sizes.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='African print womenswear — wax print and adire, made in Johannesburg', seo_description='Modern African womenswear in wax print and hand-dyed adire, sizes 6 to 24, made in small runs in Braamfontein.')
t.sb('home', 'promise', signature='Folake Adeyemi, designer')


def label_hero(heading, text, photos, button=('Shop the collection', '/collection')):
    return sig(hero('runway', heading, text, button, images=photos, facts=('Sizes 6 to 24', 'Free exchanges within 30 days', 'Made in Johannesburg')), kicker='Adire House')


t.page('collection', 'Shop', [
    label_hero('The collection', 'Dresses, sets, gowns and headwraps — small runs, sizes 6 to 24.', [teal, mermaid, kano], ('See the lookbook', '/lookbook')),
    sig(shop(t, 'collection', 'all', 'Everything', [
        ('Ife wrap dress', 1450, None, 'teal'), ('Ayo off-shoulder set', 1680, None, 'offshoulder'), ('Zuri maxi gown', 2250, None, 'mermaid'),
        ('Ngozi shirt dress', 1290, 1590, 'kano'), ('Amara two-piece', 1590, None, 'seated'), ('Kemi headwrap', 290, None, 'headwrap'),
        ('Ada evening dress', 1950, None, 'dark'), ('Bisi printed set', 1550, None, 'handbag')], limit='up-to-12'), layout='feature', kicker='Shop'),
])

t.page('lookbook', 'Lookbook', [
    label_hero('Lookbook', 'Summer 2026, photographed in Lagos and Johannesburg.', [pair, shades, dark]),
    gallery('looks', 'The looks', [hero_a, hero_b, hero_c, pair, dark, shades, handbag, kano]),
])

t.page('made-to-order', 'Made to order', [
    label_hero('Made to order', 'Any style in your size and print — or a look for your whole aso ebi party.', [mermaid, pair, seated], ('Ask for a quote', '/contact')),
    steps('how', 'How it works', [('Choose', 'A style from the collection, or bring a picture.'), ('Measure', 'At the studio, or with our guide at home.'),
                                  ('Print', 'Choose from 40 prints in stock.'), ('Delivered', 'In three weeks.')]),
    offers(t, 'made-to-order', 'options', 'Made-to-order prices', [
        ('A dress', ['Your style and print', 'One fitting'], 1800, False, 'Ask for a quote', '/contact'),
        ('Bridal look', ['Gown & headwrap', 'Two fittings'], 4500, True, 'Ask for a quote', '/contact'),
        ('Aso ebi, per guest', ['Matching print', 'From ten guests'], 1400, False, 'Ask for a quote', '/contact'),
    ]),
])

t.page('size-guide', 'Size guide', [
    label_hero('Size guide', 'Measure once, shop with confidence.', [offshoulder, seated, teal]),
    text('measure', 'How to measure', 'Measure over light clothing with a soft tape. Bust: around the fullest part. Waist: around the narrowest part, usually just above the belly button. Hips: around the fullest part, feet together.\n\nBetween two sizes? Choose the larger in our wrap and shirt dresses, and the smaller in our gowns, which are cut with ease.'),
    stats('sizes', 'Our sizes at a glance', [('6–24', 'every piece'), ('86–138 cm', 'bust'), ('68–122 cm', 'waist'), ('94–146 cm', 'hips')]),
])

t.page('about', 'About', [
    label_hero('About the label', 'A Nigerian designer, a Johannesburg studio, six seamstresses.', [textile, headwrap, handbag]),
    statement('story', 'Our story', 'I moved from Lagos to Johannesburg in 2015 with a suitcase of fabric. Adire House started with dresses for friends; now our pieces are worn at weddings from Soweto to Sandton — and they’re still sewn in the same studio.',
              signature='Folake Adeyemi, designer'),
    gallery('studio', 'In the studio', [textile, headwrap, kano, shades]),
])

t.page('faqs', 'FAQs', [
    label_hero('FAQs', 'Delivery, exchanges, sizes and care.', [handbag, dark, pair]),
    faq('faq', 'Questions', [('How long does delivery take?', 'Two to four working days.'), ('Can I exchange a size?', 'Free within 30 days.'),
                             ('Do you deliver outside South Africa?', 'To Namibia, Botswana and Eswatini.'), ('How do I wash wax print?', 'Cold, inside out, and dry in the shade.'),
                             ('Can I visit the studio?', 'Thursday to Saturday, 10:00–17:00.'), ('Do you sell wholesale?', 'Yes — ask us for the stockist pack.')]),
])

t.page('contact', 'Contact', [
    quote('Ask about made to order', 'Tell us what you have in mind — we reply within a day.', ['A dress', 'Bridal look', 'Aso ebi', 'Something else'],
          questions=[('Date you need it', 'date', [], False), ('Your size', 'choice', ['6', '8', '10', '12', '14', '16', '18', '20', '22', '24', 'Not sure'], False)], submit='Send'),
    reach(t, 'contact', 'Visit the studio', 'Thursday to Saturday.', 'Studio 3, 70 Juta Street, Braamfontein', '071 000 0026'),
], menu=False)
menu_items(t, [('Shop', 'collection'), ('Lookbook', 'lookbook'), ('Made to order', 'made-to-order'), ('Size guide', 'size-guide'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Size guide', 'size-guide'), ('Contact', 'contact')])
t.write()

# ───────────────────────── Alterations & repairs — Signature ledger ─────────────────────────
t = T('tailoring-fashion', 'alterations-repairs', 'Alterations & repairs', 3,
      'Signature ledger: an alterations and repairs shop — prices in the first screen, what we fix, same-day '
      'express, school uniforms, wedding alterations and a quick quote.',
      '#6D28D9', '#FACC15', 'market', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Hems, zips, take-ins, school uniforms and wedding dresses — fixed fast and fairly at Musgrave Centre, Durban.'
t.button = ('Get a quick quote', '/contact')
t.sample('Needle & Thread Repairs', 'Musgrave')
t.footer_contact = dict(address='Shop 41, Musgrave Centre, Berea, Durban', phone='031 000 0027', whatsapp='071 000 0027',
                        email='fix@needleandthread.co.za', hours='Mon–Fri 08:30–17:30\nSat 08:30–14:00')
hero_img = t.img('hero', 'Our tailor smiling at his sewing machine', 'The tailor at work (portrait)', 'smiling african tailor sewing machine', 'scissors')
workshop = t.img('workshop', 'A tailor at work in a colourful workshop', 'The workshop (portrait)', 'tailor sewing machine colorful workshop', 'scissors')
kampala = t.img('kampala', 'Sewing a seam in the workshop', 'A repair in progress (portrait)', 'tailor workshop sewing africa', 'scissors')
market = t.img('market', 'A seamstress sewing bright fabric', 'A seamstress at work (portrait)', 'african woman sewing vibrant fabric', 'scissors')
studio = t.img('studio', 'A seamstress at a modern sewing machine', 'Our seamstress (landscape)', 'young woman sewing machine workshop', 'scissors')
braids = t.img('braids', 'A seamstress beside her sewing machine', 'A friendly face (portrait)', 'woman sewing machine lagos braids', 'users')
outdoor = t.img('outdoor', 'A seamstress sewing traditional garments', 'Traditional garments (portrait)', 'african seamstress sewing machine', 'scissors')
buttons = t.img('buttons', 'Sewing a button back on', 'A button repair (landscape)', 'tailor sewing button', 'scissors')
machine = t.img('machine', 'A sewing machine with a tape measure', 'The tools (portrait)', 'sewing machine measuring tape', 'scissors')
seam = t.img('seam', 'Stitching a seam on the machine', 'A seam being stitched (landscape)', 'sewing machine stitching fabric', 'scissors')
hand = t.img('hand', 'Guiding fabric under the needle', 'Close-up stitching (portrait)', 'hands sewing machine fabric', 'scissors')

t.page('home', 'Home', [
    sig(hero('ledger', 'Fixed fast. Fixed properly.', 'Hems, zips, take-ins, school uniforms and wedding dresses — done by two tailors with 40 years between them, most of it in two days.',
             ('Get a quick quote', '/contact'), ('See all prices', '/prices'), [hero_img],
             facts=('R80 trouser hems', '2 days for most repairs', 'R150 zips replaced')),
        kicker='Alterations · Musgrave, Durban'),
    marquee('fixes', ['Hems', 'Zips', 'Take-ins', 'Let-outs', 'Sleeves', 'Buttons', 'Curtains', 'Wedding dresses']),
    sig(priced(t, 'home', 'prices', 'Popular prices', [
        ('Trouser hem', 'Plain or with a turn-up.', '2 days', 80), ('Jeans hem', 'Keeping the original hem.', '2 days', 120),
        ('Zip replaced', 'Trousers, skirts and dresses.', '2 days', 150), ('Take in a waist', 'Trousers or skirts.', '3 days', 160),
        ('Shorten sleeves', 'Jackets, from.', '3 days', 220, True), ('Express', 'Same day, before 10:00.', '', 60)],
        intro='Prices are for most garments; leather, lined and beaded work are quoted.'), layout='board', kicker='Prices'),
    cards(t, 'home', 'services', 'What we fix', 'Everyday clothes, special ones, and the curtains', [
        ('Everyday alterations', 'Hems, waists, sleeves and zips.', workshop, 80, '/repairs'),
        ('School uniforms', 'Let down, let out and patched for another term.', market, 60, '/school'),
        ('Wedding & matric dance', 'Bridal and evening gowns, fitted properly.', studio, 450, '/weddings'),
    ]),
    steps('how', 'How it works', [('Bring it in', 'Or send a photo on WhatsApp for a price.'), ('We pin it', 'On you, so it’s right.'),
                                  ('We fix it', 'Most jobs in two days.'), ('Collect', 'We WhatsApp when it’s ready.')]),
    sig(image_text('express', 'Need it today?', 'Bring it in before 10:00 and collect after 15:00 — for hems, buttons, small tears and zips. Express costs R60 on top of the repair, and we’ll tell you straight away if it can’t be done in time.', kampala, side='left',
                   button=('Express repairs', '/express')),
        layout='overlap', kicker='Express', image2=seam['src'], image2Alt=seam['alt']),
    sig(said(t, 'home', 'Customers say', [('Took in my wedding dress the week before the wedding. Perfect fit and so kind.', 'Nokuthula Z.', 'Bridal alteration', 5),
                                          ('R80 for a hem, ready in two days. Why would I go anywhere else?', 'Devan P.', 'Regular', 5),
                                          ('Four school pairs let down in one go — saved me buying new ones.', 'Mrs Naidoo', 'School uniforms', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'The tailors', 'Forty years of fixing between them.', [('Joseph Okoro', 'Tailor & owner', 'Suits, jackets and anything tricky.', 'hero'),
                                                                                ('Precious Mthethwa', 'Seamstress', 'Dresses, bridal and curtains.', 'braids'),
                                                                                ('Esther Ade', 'Seamstress', 'School uniforms and everyday repairs.', 'outdoor')]),
        layout='portraits', kicker='Team'),
    sig(faq('faq', 'Questions', [('Do I need an appointment?', 'Only for wedding and evening dress fittings — otherwise just bring it in.'),
                                 ('Can you give me a price on WhatsApp?', 'Yes, send a photo and tell us what you need.'),
                                 ('What if I’m not happy?', 'Bring it back within a week and we’ll redo it free.')]),
        layout='split', kicker='Good to know', intro='Appointments, quotes and our promise.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('08:30', '17:30')] * 5 + [('08:30', '14:00'), ('', '')]), layout='visit', kicker='Visit us', heading='Upstairs at Musgrave Centre', image=braids['src'], imageAlt=braids['alt'], linkLabel='Get directions', linkHref='/contact'),
], seo_title='Clothing alterations and repairs in Durban — hems, zips and wedding dresses', seo_description='Hems from R80, zips from R150, school uniforms and wedding dress alterations at Musgrave Centre, Durban. Most repairs in two days.')
t.sb('home', 'hours', address='Shop 41, Musgrave Centre\nBerea, Durban')


def fix_hero(heading, text, photo, button=('Get a quick quote', '/contact')):
    return sig(hero('ledger', heading, text, button, images=[photo], facts=('R80 trouser hems', '2 days for most repairs', 'R150 zips replaced')),
               kicker='Needle & Thread Repairs')


t.page('prices', 'Prices', [
    fix_hero('Prices', 'Fair, fixed prices for most repairs — quoted on WhatsApp for the rest.', machine),
    priced(t, 'prices', 'trousers', 'Trousers & skirts', [('Hem', '', '2 days', 80), ('Jeans hem (original)', '', '2 days', 120), ('Take in waist', '', '3 days', 160),
                                                          ('Let out waist', 'If there’s seam allowance.', '3 days', 160), ('Zip', '', '2 days', 150), ('Taper legs', '', '3 days', 180)]),
    priced(t, 'prices', 'jackets', 'Jackets, shirts & dresses', [('Shorten sleeves', 'Jacket, from.', '3 days', 220, True), ('Take in a shirt', '', '3 days', 160),
                                                                 ('Dress hem', 'Unlined.', '3 days', 140), ('Replace a lining', 'Jacket, from.', '5 days', 450, True),
                                                                 ('Buttons', 'Per button, sewn on.', 'Same day', 10), ('Small tear', 'Invisible mend, from.', '3 days', 90, True)]),
])

t.page('repairs', 'What we fix', [
    fix_hero('What we fix', 'Clothes, curtains, bags and bedding — if it’s sewn, we can probably fix it.', workshop),
    features('list', 'Everyday work', [('scissors', 'Hems & lengths', 'Trousers, skirts, dresses and curtains.'), ('check', 'Zips', 'Trousers, skirts, jackets and bags.'),
                                       ('hand', 'Take-ins & let-outs', 'Waists, seats and seams.'), ('star', 'Sleeves', 'Shortened at the cuff or shoulder.'),
                                       ('home', 'Curtains', 'Hemmed, lined and resized.'), ('heart', 'Mending', 'Tears, holes and worn knees.')]),
    gallery('work', 'In the workshop', [workshop, kampala, buttons, hand]),
])

t.page('express', 'Express', [
    fix_hero('Express repairs', 'In before 10:00, ready after 15:00 — for R60 extra.', kampala),
    features('what', 'What we can do same day', [('scissors', 'Hems', 'Trousers, skirts and jeans.'), ('check', 'Zips', 'Most trousers and skirts.'),
                                                  ('hand', 'Buttons & small tears', 'While you shop.'), ('clock', 'Ready after 15:00', 'We WhatsApp you.')]),
    text('limits', 'When express isn’t possible', 'Wedding and evening gowns, linings, leather and jobs that need fitting take longer. We’ll tell you when you bring it in.'),
])

t.page('school', 'School uniforms', [
    fix_hero('School uniforms', 'Let down, let out and patched — another term out of every uniform.', market),
    offers(t, 'school', 'packs', 'Back-to-school deals', [
        ('Let-down pack', ['Four trouser or skirt hems'], 260, False, 'Bring them in', '/contact'),
        ('Blazer refresh', ['Sleeves lengthened', 'Buttons & badge'], 280, True, 'Bring it in', '/contact'),
        ('Name tags', ['20 sewn-in tags'], 120, False, 'Order', '/contact'),
    ]),
    text('january', 'January rush', 'In the two weeks before schools open, school uniform work takes three days instead of two. Bring them in early in December and we’ll have them ready before the holidays.'),
])

t.page('weddings', 'Weddings & gowns', [
    fix_hero('Wedding & evening gowns', 'Bridal, bridesmaids and matric dance — fitted with care.', studio),
    steps('fittings', 'Gown fittings', [('First fitting', 'Six weeks before — we pin and plan.'), ('Alterations', 'Done by Precious, by hand.'),
                                        ('Second fitting', 'Three weeks before.'), ('Collection', 'Pressed, bagged and ready.')]),
    offers(t, 'weddings', 'gowns', 'Gown alterations', [
        ('Hem a gown', ['Up to two layers'], 450, False, 'Book a fitting', '/contact'),
        ('Take in & hem', ['Bodice and hem', 'Two fittings'], 950, True, 'Book a fitting', '/contact'),
        ('Bustle', ['For dancing'], 280, False, 'Book a fitting', '/contact'),
    ]),
])

t.page('faqs', 'FAQs', [
    fix_hero('FAQs', 'Appointments, quotes, timing and our promise.', braids),
    faq('faq', 'Questions', [('Do I need an appointment?', 'Only for gown fittings.'), ('How long do repairs take?', 'Two days for most.'),
                             ('Can I get a price on WhatsApp?', 'Yes — send a photo.'), ('What if I’m not happy?', 'We redo it free within a week.'),
                             ('Do you alter leather?', 'Small jobs, yes — quoted first.'), ('How long do you keep collections?', 'Three months.')]),
])

t.page('contact', 'Contact', [
    quote('Get a quick quote', 'Send a photo and tell us what you need — we reply within the hour, in shop hours.', ['Hem', 'Zip', 'Take in or let out', 'School uniform', 'Gown', 'Something else'],
          questions=[('A photo of the garment', 'file', [], False), ('When do you need it?', 'date', [], False)], submit='Get my quote'),
    reach(t, 'contact', 'Visit or WhatsApp', 'Upstairs, next to the pharmacy.', 'Shop 41, Musgrave Centre, Berea, Durban', '071 000 0027'),
    open_hours(t, 'contact', [('08:30', '17:30')] * 5 + [('08:30', '14:00'), ('', '')]),
], menu=False)
menu_items(t, [('Prices', 'prices'), ('What we fix', 'repairs'), ('Express', 'express'), ('School uniforms', 'school'), ('Weddings', 'weddings'), ('FAQs', 'faqs')])
footer_links(t, [('Prices', 'prices'), ('FAQs', 'faqs'), ('Contact', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
