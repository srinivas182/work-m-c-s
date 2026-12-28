"""Salons — Sprint 133b: the hair-salon redesign. Three designs, each built to turn a visit into a booking:

A  Braids & natural hair (Crown & Coil, Soweto) — Bold, round corners: "What are you booking?" choices on the first
   screen, prices with time and a Book button per style, how booking works (deposit, reminder, care guide), our work,
   reviews and the deposit rules in plain words.
B  Luxury hair & beauty (Maison Noir, Rosebank) — Luxury, square corners: the promise beside a portrait with small
   reassurance cards, services in tabs (hair, colour, nails, lashes) with Book buttons, the stylists, gift cards, visit.
C  Neighbourhood salon & barber (Studio 27, Sunnyside) — Dark, vivid accent: "Book in 30 seconds" choices, live times
   from the booking calendar, barber/hair/nails prices in tabs, a stamp-card reward, reviews and opening hours.

Prices, reviews, stylists and addresses are the example business's and show only in previews; owners start with
"Ask us", no reviews and their own name. Replaces salon-hair-braids, salon-nails-lashes-barbers (same keys, rebuilt)
and beauty-makeup-bridal (retired).
"""
from lib import *

WEEK_SALON = [('08:00', '18:00')] * 5 + [('07:00', '16:00'), ('09:00', '13:00')]


def picker(t, kicker, heading, text, photo, chips, label='What are you booking?', button=('Book now', '/booking'), second=('See prices', '/prices')):
    return sig(hero('picker', heading, text, button, second, images=[photo], facts=chips), kicker=kicker, factsLabel=label)


def bookable(t, page, id, kicker, heading, rows, intro='', note='', href='/booking'):
    """Prices with a Book button: (group, name, description, duration, rand, from?)."""
    b = sig(priced(t, page, id, heading, [(n, d, du, r, f) for g, n, d, du, r, f in rows], intro=intro, note=note),
            layout='bookable', kicker=kicker, bookHref=href)
    for item, row in zip(b['props']['items'], rows):
        item['group'] = row[0]
    for item, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['items'], rows):
        item['group'] = row[0]
    return b


def closing(id, kicker, heading, text, photo, label, second):
    b = sig(cta(id, heading, text, label, '/booking'), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


# ───────────────────────── A · Braids & natural hair — Crown & Coil (Bold) ─────────────────────────
t = T('salon-beauty', 'salon-hair-braids', 'Braids & natural hair', 1,
      'A braids and natural-hair salon: “What are you booking?” choices on the first screen, every style with its time, '
      'price and a Book button, how booking works (deposit, reminder, care guide), our work and honest reviews.',
      '#B4532A', '#F3C98B', 'editorial', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_text = 'Braids, locs and natural hair in Soweto — neat parts, gentle hands, and the price before you sit down.'
t.button = ('Book a style', '/booking')
t.sample('Crown & Coil', 'Soweto')
t.footer_contact = dict(address='Shop 4, Vilakazi Street, Orlando West, Soweto', phone='011 000 0233', whatsapp='071 000 0233',
                        instagram='crownandcoil', hours='Tue–Fri 08:00–18:00\nSat 07:00–16:00 · Sun 09:00–13:00')
hero_s = t.img('hero', 'A woman with long braids smiling, hands in her hair', 'A happy client with fresh braids (portrait)', 'woman braids smiling portrait', 'sparkles')
knotless = t.img('knotless', 'Waist-length knotless braids, full length', 'Long knotless braids (portrait)', 'long knotless braids woman', 'sparkles')
box = t.img('box', 'Medium box braids framing a calm face', 'Box braids (portrait)', 'box braids woman portrait', 'sparkles')
cornrows = t.img('cornrows', 'Neat straight-back cornrows', 'Cornrows (portrait)', 'cornrows woman portrait', 'sparkles')
stitch = t.img('stitch', 'Stitch braids seen from above', 'Stitch braids from above (portrait)', 'stitch braids top view', 'sparkles')
locs = t.img('locs', 'A stylist working on natural coils', 'Locs or coils being styled (portrait)', 'natural hair stylist coils', 'sparkles')
natural = t.img('natural', 'A woman with a big natural afro, laughing', 'Healthy natural hair (portrait)', 'natural afro woman smiling', 'sparkles')
twists = t.img('twists', 'Copper twists, close up', 'Twists, close up (portrait)', 'twist braids texture close up', 'sparkles')
crown = t.img('crown', 'A braided crown seen from above', 'A braided updo (portrait)', 'braided bun from above', 'sparkles')
kids = t.img('kids', 'A little girl with neat braids and beads', 'A child with braids (portrait)', 'child braids beads', 'smile')
wash = t.img('wash', 'Hair being washed at the basin', 'Washing hair at the basin (portrait)', 'salon hair wash basin', 'droplets')
detail = t.img('detail', 'Braids in profile, black and white', 'A braids detail (portrait)', 'braids profile black and white', 'gem')
portrait = t.img('portrait', 'A woman with long braids over one shoulder', 'A braids portrait (portrait)', 'woman braids over shoulder', 'heart')
red = t.img('red', 'A woman with red cornrow braids', 'Bold coloured braids (portrait)', 'woman red braids portrait', 'heart')
gold = t.img('gold', 'A woman with golden braids, eyes lowered', 'Golden braids (landscape)', 'woman golden braids', 'heart')
studio = t.img('studio', 'A bright, clean salon with white chairs', 'The salon (landscape)', 'bright modern hair salon interior', 'store')
work = t.img('work', 'A stylist braiding a client’s hair', 'A stylist at work (portrait)', 'stylist braiding hair', 'scissors')
bw = t.img('bw', 'Long braids in black and white', 'A black-and-white braids portrait (portrait)', 'black and white braids portrait', 'sparkles')

A_STYLES = [
    ('Braids', 'Knotless braids', 'Small, medium or large — shoulder to waist. Hair included.', '4–7 hrs', 550, True),
    ('Braids', 'Box braids', 'Classic box braids, sealed ends. Hair included.', '4–6 hrs', 500, True),
    ('Braids', 'Cornrows & stitch braids', 'Straight-back or a design you choose.', '2–3 hrs', 300, True),
    ('Natural', 'Wash, treat & style', 'Deep condition, trim and a silk press or twist-out.', '1½ hrs', 380, False),
    ('Natural', 'Locs retwist', 'Wash, retwist and style, with a scalp treatment.', '2 hrs', 420, False),
    ('Kids', 'Kids’ braids', 'Gentle styles for ages 4–12, with beads if they like.', '1–3 hrs', 250, True),
]
A_FAQ = [
    ('Do I need to pay a deposit?', 'Yes — R150 secures your time and comes off your total. Cancel 24 hours before and we refund it.'),
    ('Is braiding hair included?', 'Yes, on all braids. Bring your own and we take R100 off.'),
    ('How should I come?', 'With hair washed and blow-dried — or add a wash when you book. We send prep tips the day before.'),
    ('How long will my braids last?', 'Six to eight weeks with our care guide. We’ll tell you honestly when it’s time to take them out.'),
    ('Do you do children’s hair?', 'Yes, from age 4 — gentle styles that are kind to young edges.'),
    ('What if I’m late?', 'Message us. More than 20 minutes late, we may shorten the style or move your time.'),
]

t.page('home', 'Home', [
    promo('promo', 'Book December now — holiday braids fill fast. R150 deposit secures your chair.', 'Book a style', '/booking'),
    picker(t, 'Braids · Locs · Natural hair — Soweto', 'Braids that last. Edges that don’t break.',
           'Knotless, box braids, cornrows and locs. Neat parts, gentle hands — and we tell you the time and the price before you sit down.',
           hero_s, ('Knotless braids', 'Box braids', 'Cornrows & stitch braids', 'Locs retwist', 'Kids’ braids'), button=('Book a style', '/booking'), second=('See all prices', '/services')),
    stats('facts', 'Why clients choose us', [('6–8 wks', 'how long our braids last'), ('Deposit', 'comes off your total'), ('Hair', 'included on braids'), ('On time', 'start and finish agreed upfront')]),
    bookable(t, 'home', 'styles', 'Styles & prices', 'Know the price before you book.', A_STYLES,
             intro='Prices include washing and blow-drying. Braiding hair included — or bring your own and save R100.',
             note='Prices from, for mid-back length. Smaller sizes and longer lengths take longer.'),
    steps('how', 'Booked in a minute. Done on time.', [
        ('Pick your style', 'Choose the style, size and length — you see the price and time straight away.'),
        ('Choose a time', 'Pay a R150 deposit to hold your chair. It comes off your total.'),
        ('Get ready', 'We send a reminder the day before, with how to prep your hair.'),
        ('Walk out happy', 'Neat parts, sealed ends, and a care guide on WhatsApp.')]),
    sig(gallery('work', 'Fresh from the chair.', [knotless, box, cornrows, twists, crown, red], intro='Every photo is our own work.'), layout='editorial', kicker='Our work'),
    sig(image_text('edges', 'Kind to your edges', 'We size every braid to your hair, not to the clock, and never pull at the hairline. If a style would damage your edges, we’ll tell you — and suggest one that won’t.', work, side='left', button=('Meet the team', '/about')),
        layout='overlap', kicker='Our promise', image2=detail['src'], image2Alt=detail['alt']),
    sig(features('why', 'What every visit includes', [
        ('clock', 'A finish time', 'Agreed before we start, and kept.'), ('wallet', 'Clear prices', 'Hair included — the price you see is the price you pay.'),
        ('heart', 'Gentle hands', 'No tension at the hairline.'), ('message', 'WhatsApp care guide', 'How to sleep, wash and refresh your style.'),
        ('shield', 'A clean station', 'Sanitised tools and fresh towels for everyone.'), ('smile', 'Kids welcome', 'Patient stylists and beads for the brave.')]),
        layout='numbered', kicker='Included'),
    sig(said(t, 'home', 'Clients say', [
        ('My knotless lasted eight weeks and my edges were fine. Finished exactly when they said.', 'Naledi', 'Soweto · Knotless braids', 5),
        ('They did my daughter’s cornrows so gently she didn’t cry once. Booking online is easy.', 'Zanele', 'Orlando East · Kids’ braids', 5),
        ('Clear prices, no surprises. The WhatsApp reminder with prep tips was a nice touch.', 'Thembi', 'Diepkloof · Box braids', 5)]),
        layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Before you book', A_FAQ[:4]), layout='split', kicker='Good to know', intro='Deposits, hair and how to come.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('', '')] + [('08:00', '18:00')] * 4 + [('07:00', '16:00'), ('09:00', '13:00')]),
        layout='visit', kicker='Visit us', heading='Find us on Vilakazi Street', image=studio['src'], imageAlt=studio['alt'], linkLabel='Get directions', linkHref='/contact'),
    closing('book', 'Your chair is waiting', 'Book your style in a minute.', 'Or send us a photo on WhatsApp and we’ll tell you the price and time.', gold, 'Book a style', ('Ask us first', '/booking')),
], seo_title='Braids, locs and natural hair in Soweto — Crown & Coil', seo_description='Knotless braids, box braids, cornrows and locs. See the price and time, book online with a R150 deposit.')
t.sb('home', 'hours', address='Shop 4, Vilakazi Street\nOrlando West, Soweto')


def a_hero(heading, text, photo, chips=('Knotless braids', 'Box braids', 'Cornrows & stitch braids')):
    return picker(t, 'Crown & Coil', heading, text, photo, chips, button=('Book a style', '/booking'), second=('', ''))


t.page('services', 'Styles & prices', [
    a_hero('Styles & prices', 'Every style with its time and price. Braiding hair included.', knotless),
    bookable(t, 'services', 'styles', 'Prices', 'All styles', A_STYLES + [
        ('Braids', 'Boho knotless', 'Curls left out through the length. Human-hair curls included.', '6–7 hrs', 950, True),
        ('Braids', 'Fulani braids', 'Cornrows in front, braids at the back, with cuffs.', '4 hrs', 600, True),
        ('Natural', 'Silk press', 'Wash, treatment, press and trim.', '2 hrs', 480, False),
        ('Natural', 'Starter locs', 'Comb coils or two-strand twists.', '3 hrs', 750, False),
        ('Kids', 'Kids’ cornrows', 'Straight-back, ages 4–12.', '1 hr', 180, False)],
             note='Prices from, for mid-back length. Add R150 for waist length.'),
    text('extras', 'Extras', 'Wash and blow-dry before braiding: R120. Take-down of old braids: from R150. Beads and cuffs: from R30. Bring your own hair: R100 off.'),
])

t.page('braids', 'Braids', [
    a_hero('Braids', 'Knotless, box, Fulani, boho and stitch braids — light at the root.', box),
    image_text('knotless', 'Knotless braids', 'Our most-booked style. We start each braid with your own hair and feed in the extension gradually, so there’s no knot and no pull at the root — lighter, flatter and kinder to your edges.', knotless, side='right', button=('Book knotless', '/booking?service=Knotless%20braids')),
    image_text('cornrows', 'Cornrows & stitch braids', 'Straight-back, zig-zag or a design you bring. Stitch braids give crisp, even rows that last two to three weeks.', cornrows, side='left', button=('Book cornrows', '/booking?service=Cornrows%20%26%20stitch%20braids')),
    sig(gallery('braids', 'Braids we’ve done', [knotless, box, stitch, red, portrait, bw]), layout='editorial', kicker='Gallery'),
    features('care', 'Make them last', [('droplets', 'Wrap at night', 'A satin scarf or bonnet keeps them neat.'), ('leaf', 'Light oil', 'On the scalp, twice a week.'),
                                        ('clock', 'Six to eight weeks', 'Then give your hair a rest.'), ('message', 'Ask us', 'Send a photo on WhatsApp if you’re unsure.')]),
])

t.page('natural-hair', 'Natural & locs', [
    a_hero('Natural hair & locs', 'Treatments, silk presses, twists, starter locs and retwists.', natural, ('Wash, treat & style', 'Locs retwist', 'Silk press')),
    image_text('healthy', 'Healthy hair first', 'Every natural-hair visit starts with a look at your scalp and ends with advice you can use at home. We trim what needs trimming and nothing more.', natural, side='right'),
    image_text('locs', 'Locs, started and kept', 'Starter locs by comb coils or two-strand twists, and retwists every four to six weeks, with a scalp treatment so they grow strong.', locs, side='left', button=('Book a retwist', '/booking?service=Locs%20retwist')),
    sig(gallery('natural', 'Natural hair we love', [natural, twists, crown, wash, detail, locs]), layout='strip', kicker='Gallery', linkLabel='', linkHref=''),
])

t.page('kids', 'Kids', [
    a_hero('Kids’ braids', 'Gentle styles for ages 4–12 — and beads for the brave.', kids, ('Kids’ braids', 'Kids’ cornrows')),
    image_text('gentle', 'Gentle hands, short sittings', 'Children’s styles are lighter and quicker, sized for young hair, with breaks when they need them. Bring a tablet and snacks — we have cartoons too.', kids, side='right'),
    features('tips', 'Before you come', [('clock', 'Quiet times', 'Weekday afternoons are calmest.'), ('droplets', 'Washed hair', 'Or add a wash when you book.'),
                                         ('smile', 'Something to do', 'A tablet or a book helps.'), ('heart', 'Stay with them', 'There’s a chair right beside them.')]),
])

t.page('gallery', 'Our work', [
    a_hero('Our work', 'Real clients, photographed in our salon.', portrait),
    sig(gallery('gallery', 'Braids', [knotless, box, cornrows, stitch, red, gold]), layout='editorial', kicker='Braids'),
    sig(gallery('natural', 'Natural hair & locs', [natural, twists, crown, locs, detail, bw]), layout='editorial', kicker='Natural'),
])

t.page('about', 'About us', [
    a_hero('About Crown & Coil', 'A family salon on Vilakazi Street since 2015.', work),
    statement('story', 'Our story', 'We started with two chairs and one rule: tell the client the price and the time before we touch their hair. Ten years on there are six chairs, and the rule hasn’t changed.',
              signature='Lindiwe Mokoena, founder'),
    sig(crew(t, 'about', 'The team', 'Book with a favourite, or let us match you.', [
        ('Lindiwe Mokoena', 'Founder · knotless & boho', 'Known for featherlight knotless.', 'portrait'),
        ('Ayanda Zulu', 'Natural hair & locs', 'Treatments, silk presses and starter locs.', 'natural'),
        ('Palesa Khumalo', 'Cornrows & kids', 'Crisp designs and endless patience.', 'red')]), layout='portraits', kicker='Stylists'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Deposits, hair, timing and children.', detail),
    faq('faq', 'Questions', A_FAQ),
])

t.page('booking', 'Book', [
    book('Book a style', 'Choose your style and a free time. A R150 deposit holds your chair.'),
    reach(t, 'booking', 'Ask us first', 'Send a photo of the style you want on WhatsApp — we reply with the price and time.', 'Shop 4, Vilakazi Street, Orlando West, Soweto', '011 000 0233', '071 000 0233'),
    open_hours(t, 'booking', [('', '')] + [('08:00', '18:00')] * 4 + [('07:00', '16:00'), ('09:00', '13:00')]),
    directions('Find us', 'On Vilakazi Street, two doors from the corner café'),
])
menu_items(t, [('Styles & prices', 'services'), ('Braids', 'braids'), ('Natural & locs', 'natural-hair'), ('Kids', 'kids'), ('Our work', 'gallery'), ('About', 'about')])
footer_links(t, [('Prices', 'services'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Luxury hair & beauty — Maison Noir (Luxury) ─────────────────────────
t = T('salon-beauty', 'salon-luxury', 'Luxury hair & beauty', 2,
      'A luxury hair and beauty salon: the promise beside a portrait with reassurance cards, services in tabs (hair, colour, '
      'nails, lashes) each with a Book button, the stylists to choose from, gift cards and a visit section.',
      '#1E1B18', '#C2A27C', 'couture', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_text = 'Hair, colour, nails and lashes in Rosebank — senior stylists, honest advice and a free consultation with every visit.'
t.button = ('Book an appointment', '/booking')
t.sample('Maison Noir', 'Rosebank')
t.footer_contact = dict(address='Shop 12, The Zone, Oxford Road, Rosebank, Johannesburg', phone='011 000 0234', whatsapp='072 000 0234',
                        instagram='maisonnoir', hours='Tue–Fri 08:00–19:00\nSat 08:00–16:00 · Sun–Mon closed')
hero_b = t.img('hero', 'A woman with a full natural afro in warm light', 'A striking client portrait (portrait)', 'woman afro portrait dramatic light', 'sparkles')
curl = t.img('curl', 'A stylist setting curls in a client’s hair', 'Styling in progress (landscape)', 'stylist curling hair salon', 'scissors')
waves = t.img('waves', 'Soft waves being finished by hand', 'A blow-dry finish (landscape)', 'stylist styling waves', 'scissors')
salon = t.img('salon', 'Inside the salon: mirrors, chairs and warm lights', 'The salon (portrait)', 'luxury hair salon interior', 'store')
tools = t.img('tools', 'Scissors and combs laid out on a wooden counter', 'The tools (landscape)', 'hair stylist tools wooden', 'scissors')
basin = t.img('basin', 'A client’s hair being washed at the basin', 'The wash (portrait)', 'salon hair wash basin', 'droplets')
nails_b = t.img('nails', 'Pale gel nails on a soft background', 'Nails (portrait)', 'gel nails neutral', 'hand')
nails2 = t.img('nails-2', 'A hand with glossy almond nails', 'Nails, close up (portrait)', 'almond nails close up', 'hand')
lashes = t.img('lashes', 'A lash technician at work', 'Lashes (landscape)', 'lash extensions technician', 'eye')
brows = t.img('brows', 'Brows being shaped with care', 'Brows (portrait)', 'eyebrow shaping salon', 'eye')
facial = t.img('facial', 'A client smiling with a face mask on', 'A treatment (portrait)', 'facial mask smiling woman', 'sparkles')
makeup = t.img('makeup', 'Makeup being applied in soft light', 'Makeup (portrait)', 'makeup artist applying', 'palette')
glam = t.img('glam', 'A woman with flawless makeup and pearls', 'A beauty portrait (portrait)', 'woman makeup pearls portrait', 'gem')
bride_b = t.img('bride', 'A bride getting ready, smiling', 'A bride (portrait)', 'bride getting ready salon', 'gem')
s1 = t.img('stylist-1', 'Portrait of the creative director', 'A stylist portrait (landscape)', 'woman portrait hoop earrings', 'smile')
s2 = t.img('stylist-2', 'Portrait of a senior stylist', 'A stylist portrait (portrait)', 'woman portrait warm light', 'smile')
s3 = t.img('stylist-3', 'Portrait of a stylist with braids', 'A stylist portrait (portrait)', 'woman braids portrait', 'smile')
s4 = t.img('stylist-4', 'Portrait of the nail and lash artist', 'A stylist portrait (portrait)', 'woman braids portrait elegant', 'smile')

B_SERVICES = [
    ('Hair', 'Cut & blow-dry', 'Consultation, wash, cut and finish.', '60 min', 450, True),
    ('Hair', 'Silk press', 'Natural hair, heat-protected, glossy finish.', '90 min', 520, True),
    ('Hair', 'Wig install', 'Lace melt, cut and style.', '2 hrs', 850, True),
    ('Colour', 'Full colour', 'One colour, root to tip, with a gloss.', '2 hrs', 950, True),
    ('Colour', 'Balayage', 'Hand-painted, soft and low-maintenance.', '3 hrs', 1650, True),
    ('Nails', 'Gel manicure', 'Shape, cuticle care and gel colour.', '45 min', 280, False),
    ('Nails', 'Gel pedicure', 'Soak, scrub, shape and gel colour.', '60 min', 350, False),
    ('Lashes & brows', 'Classic lash set', 'Natural, one extension per lash.', '90 min', 550, False),
    ('Lashes & brows', 'Brow shape & tint', 'Shaped to your face, tinted to suit.', '30 min', 220, False),
]

t.page('home', 'Home', [
    promo('promo', 'New clients: a free gloss with any colour this month.', 'Book a consultation', '/booking'),
    sig(hero('care', 'Colour you’ll love — or we fix it free.', 'Senior stylists in Rosebank and colour matched to your skin tone. Every visit starts with a free consultation, and if it isn’t right, come back within 7 days.',
             ('Book an appointment', '/booking'), ('See prices', '/services'), [hero_b],
             facts=('12 years in Rosebank', 'Open today until 19:00', 'Free consultation')), kicker='Hair · Colour · Nails · Lashes — Rosebank'),
    bookable(t, 'home', 'services', 'Services & prices', 'Clear prices, no surprises.', B_SERVICES,
             intro='Final prices depend on length and thickness — your stylist confirms before starting.'),
    statement('promise', 'Our promise', 'We’ll tell you honestly what suits you, what it will cost and how to look after it — before we pick up the scissors. If you’re not happy within seven days, come back and we’ll put it right.',
              link=('Meet the stylists', '/stylists')),
    sig(crew(t, 'home', 'Choose who does your hair.', 'Every stylist has a speciality — book with a favourite, or ask us to match you.', [
        ('Lindiwe', 'Creative director · colour', 'Colour that suits your skin, and fixes for colour gone wrong.', 'stylist-1'),
        ('Thandi', 'Senior stylist · cuts', 'Precise cuts and blow-dries that last.', 'stylist-2'),
        ('Ayesha', 'Natural hair & silk press', 'Healthy shine, without the heat damage.', 'stylist-3'),
        ('Mpho', 'Nails & lashes', 'Clean, quiet and very precise.', 'stylist-4')]), layout='portraits', kicker='Stylists'),
    sig(image_text('colour', 'Colour that suits you', 'Every colour starts with a strand test and a conversation about your skin tone, your routine and your budget. We’ll show you how it will grow out — before you commit.', curl, side='left', button=('See colour', '/colour')),
        layout='overlap', kicker='Colour', image2=waves['src'], image2Alt=waves['alt']),
    sig(said(t, 'home', 'Clients say', [
        ('Lindiwe fixed a colour another salon ruined and explained exactly how to keep it. I won’t go anywhere else.', 'Kgomotso', 'Parkhurst · Colour correction', 5),
        ('The calmest salon in Joburg. My silk press lasted two weeks.', 'Ayesha', 'Rosebank · Silk press', 5),
        ('Nails and lashes in one visit, both perfect. Booking online took a minute.', 'Refilwe', 'Melrose · Gel & lashes', 5)]),
        layout='spotlight', kicker='Reviews'),
    sig(cta('gift', 'The gift they’ll actually use.', 'Buy a gift card online in two minutes and send it by WhatsApp or email. Valid for 12 months on any service.', 'Buy a gift card', '/gift-cards'),
        kicker='Gift cards', image=glam['src'], imageAlt=glam['alt']),
    sig(gallery('salon', 'Inside Maison Noir', [salon, tools, basin, nails_b, lashes, facial]), layout='strip', kicker='The salon', linkLabel='', linkHref=''),
    sig(faq('faq', 'Good to know', [
        ('Is the consultation really free?', 'Yes — 15 minutes before every service, and a free strand test before colour.'),
        ('Do you need a deposit?', 'For colour and appointments over two hours: R200, off your total.'),
        ('Can I book nails and hair together?', 'Yes — book back-to-back and we’ll plan it so you’re never waiting.')]),
        layout='split', kicker='Questions', intro='Consultations, deposits and booking.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('', '')] + [('08:00', '19:00')] * 4 + [('08:00', '16:00'), ('', '')]),
        layout='visit', kicker='Visit', heading='Find us in Rosebank', image=makeup['src'], imageAlt=makeup['alt'], linkLabel='Get directions', linkHref='/visit'),
    closing('book', 'Appointments', 'Your best hair day starts here.', 'Book online in a minute — or ask us anything on WhatsApp.', bride_b, 'Book an appointment', ('Visit us', '/visit')),
], seo_title='Hair, colour, nails and lashes in Rosebank — Maison Noir', seo_description='Senior stylists, honest advice and colour that suits your skin tone. Free consultation, book online.')
t.sb('home', 'hours', address='Shop 12, The Zone, Oxford Road\nRosebank, Johannesburg')
t.sb('home', 'promise', signature='Lindiwe, creative director')


def b_hero(heading, text, photo, facts=('Free consultation', 'Senior stylists', 'Open Saturdays')):
    return sig(hero('care', heading, text, ('Book an appointment', '/booking'), images=[photo], facts=facts), kicker='Maison Noir')


t.page('services', 'Services', [
    b_hero('Services & prices', 'Hair, colour, nails, lashes and brows — every price on one page.', waves),
    bookable(t, 'services', 'services', 'Prices', 'All services', B_SERVICES + [
        ('Hair', 'Blow-dry & style', 'Volume, waves or sleek.', '45 min', 320, True),
        ('Hair', 'Keratin treatment', 'Smooth and frizz-free for up to four months.', '2½ hrs', 1800, True),
        ('Colour', 'Root touch-up', 'Regrowth up to 2 cm.', '90 min', 650, True),
        ('Colour', 'Colour correction', 'After a consultation and strand test.', '3–5 hrs', 2200, True),
        ('Lashes & brows', 'Lash refill', 'Within three weeks of your set.', '60 min', 350, False),
        ('Hair', 'Bridal hair trial', 'Plan your look, with photos to take home.', '90 min', 650, False)],
             note='Prices from. Your stylist confirms the final price before starting.'),
    text('policy', 'Deposits & cancellations', 'Colour and appointments over two hours need a R200 deposit, which comes off your total. Cancel or move up to 24 hours before at no cost.'),
])

t.page('colour', 'Colour', [
    b_hero('Colour', 'Strand test first. Colour that suits your skin and your routine.', curl),
    image_text('consult', 'It starts with a conversation', 'We look at your skin tone, your hair’s history and how much upkeep you want — then show you shades on your own hair before we start.', curl, side='right'),
    features('kinds', 'Our colour services', [('palette', 'Full colour', 'One rich colour, root to tip.'), ('sparkles', 'Balayage', 'Soft, hand-painted and easy to grow out.'),
                                               ('gem', 'Gloss', 'Shine and tone between colours.'), ('shield', 'Correction', 'For colour that went wrong elsewhere.')]),
    image_text('care', 'Keep it bright', 'Sulphate-free shampoo, a cool rinse and a gloss every six weeks. We’ll send your aftercare on WhatsApp.', waves, side='left', button=('Book a consultation', '/booking')),
])

t.page('nails-lashes', 'Nails & lashes', [
    b_hero('Nails, lashes & brows', 'In our quiet back room — book back-to-back with your hair.', nails_b),
    sig(cards(t, 'nails-lashes', 'beauty', 'Beauty', 'Finishing touches', [
        ('Gel manicure', 'Shape, cuticles and a gel colour that lasts three weeks.', nails2, 280, '/booking?service=Gel%20manicure'),
        ('Lash extensions', 'Classic or volume, always natural on you.', lashes, 550, '/booking?service=Classic%20lash%20set'),
        ('Brows', 'Shaped and tinted to suit your face.', brows, 220, '/booking?service=Brow%20shape%20%26%20tint')]), layout='mosaic'),
    text('hygiene', 'Clean, always', 'Single-use files and buffers, sterilised metal tools and fresh towels for every client.'),
])

t.page('stylists', 'Stylists', [
    b_hero('Our stylists', 'Senior stylists with a speciality each.', s1),
    sig(crew(t, 'stylists', 'Meet the team', 'Book with anyone — or ask us to match you.', [
        ('Lindiwe', 'Creative director · colour', 'Fifteen years in colour; trained in London and Johannesburg.', 'stylist-1'),
        ('Thandi', 'Senior stylist · cuts', 'Precise cuts for every texture.', 'stylist-2'),
        ('Ayesha', 'Natural hair & silk press', 'Shine without the damage.', 'stylist-3'),
        ('Mpho', 'Nails & lashes', 'The steadiest hands in Rosebank.', 'stylist-4')]), layout='portraits', kicker='Team'),
    statement('training', 'Always learning', 'Every stylist trains for a week every year — so the cut you ask for from social media is one we already know how to do.'),
])

t.page('gift-cards', 'Gift cards', [
    b_hero('Gift cards', 'Any amount, any service, valid for 12 months.', glam),
    steps('how', 'How it works', [('Choose an amount', 'From R250, or a named service.'), ('Add a message', 'We send it by WhatsApp or email.'),
                                  ('They book', 'Online, with the code on their card.')]),
    text('terms', 'The small print', 'Gift cards are valid for 12 months on any service or product. They can’t be exchanged for cash, but any balance stays on the card.'),
])

t.page('visit', 'Visit', [
    b_hero('Visit us', 'Shop 12, The Zone, Rosebank — free parking for two hours.', salon),
    reach(t, 'visit', 'Contact', 'WhatsApp is quickest — we answer during opening hours.', 'Shop 12, The Zone, Oxford Road, Rosebank, Johannesburg', '011 000 0234', '072 000 0234', 'hello@maisonnoir.co.za'),
    open_hours(t, 'visit', [('', '')] + [('08:00', '19:00')] * 4 + [('08:00', '16:00'), ('', '')]),
    directions('Find us', 'Ground floor of The Zone, next to the bookshop'),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Consultations, deposits, colour and parking.', tools),
    faq('faq', 'Questions', [
        ('Is the consultation free?', 'Yes, 15 minutes before every service.'), ('Do I need a deposit?', 'For colour and long appointments: R200, off your total.'),
        ('What if I don’t like my hair?', 'Tell us within seven days and we’ll put it right, free.'), ('Is there parking?', 'Free for two hours at The Zone.'),
        ('Can I bring my child?', 'Yes — but a quiet one, please. It’s a calm salon.'), ('Do you sell products?', 'Yes, the ones we use, at the front desk.')]),
])

t.page('booking', 'Book', [
    book('Book an appointment', 'Choose a service, a stylist and a time.'),
    reach(t, 'booking', 'Questions first?', 'Send us a photo on WhatsApp — we’ll suggest the right service.', 'Shop 12, The Zone, Oxford Road, Rosebank, Johannesburg', '011 000 0234', '072 000 0234'),
])
menu_items(t, [('Services', 'services'), ('Colour', 'colour'), ('Nails & lashes', 'nails-lashes'), ('Stylists', 'stylists'), ('Gift cards', 'gift-cards'), ('Visit', 'visit')])
footer_links(t, [('Services', 'services'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── C · Neighbourhood salon & barber — Studio 27 (Dark) ─────────────────────────
t = T('salon-beauty', 'salon-nails-lashes-barbers', 'Neighbourhood salon & barber', 3,
      'A neighbourhood salon and barber: “Book in 30 seconds” choices, live free times from the booking calendar, barber, '
      'hair, nails and lashes prices in tabs, a stamp-card reward, reviews and opening hours.',
      '#E4572E', '#2B2D42', 'athletic', 'soft')
t.branding['style'] = 'dark'
t.signature = True
t.footer_text = 'Barber, hair, nails and lashes in Sunnyside — walk-ins welcome, bookings first.'
t.button = ('Book now', '/booking')
t.sample('Studio 27', 'Sunnyside')
t.footer_contact = dict(address='27 Esselen Street, Sunnyside, Pretoria', phone='012 000 0235', whatsapp='073 000 0235',
                        instagram='studio27sunnyside', hours='Mon–Fri 08:00–18:00\nSat 07:00–16:00 · Sun 09:00–13:00')
hero_c = t.img('hero', 'A smiling client in the barber’s chair', 'A happy client (portrait)', 'man barber chair smiling', 'scissors')
fade = t.img('fade', 'A fresh fade being finished with clippers', 'A fade (landscape)', 'barber fade clipper', 'scissors')
beard = t.img('beard', 'A barber shaping a client’s hair', 'A cut in progress (landscape)', 'barber cutting hair client', 'scissors')
lineup = t.img('lineup', 'A barber’s clippers at work, close up', 'A line-up (landscape)', 'barber clipper close up', 'scissors')
tools_c = t.img('tools', 'Barber’s tools laid out on a towel', 'The tools (landscape)', 'barber tools razor scissors', 'scissors')
shop_c = t.img('shop', 'A client in the barber’s chair, in black and white', 'The shop (portrait)', 'barbershop client black and white', 'store')
chairs = t.img('chairs', 'A stylist shaping a client’s afro', 'Afro styling (landscape)', 'stylist afro hair man', 'scissors')
kid = t.img('kid', 'A boy getting a haircut', 'A kid’s cut (landscape)', 'boy haircut barber', 'smile')
ladies = t.img('ladies', 'A stylist styling a client’s braids', 'Hair (portrait)', 'stylist braids salon', 'scissors')
gel = t.img('gel', 'A nail technician painting gel nails', 'Nails (landscape)', 'nail technician gel manicure', 'hand')
nails_c = t.img('nails', 'A hand with sparkling nails', 'Nails, close up (portrait)', 'sparkly nails hand', 'hand')
lash = t.img('lash', 'Long lashes, close up', 'Lashes (portrait)', 'lash extensions close up', 'eye')
lashwork = t.img('lash-work', 'A lash technician at work', 'Lashes being done (landscape)', 'lash technician tweezers', 'eye')
barber = t.img('barber', 'A barber at work with a client', 'A barber (landscape)', 'barber working client', 'users')
cut = t.img('cut', 'A sharp haircut in profile', 'A finished cut (portrait)', 'mens haircut profile', 'scissors')
curls = t.img('curls', 'A client with curly hair being styled', 'Curls (landscape)', 'curly hair stylist', 'scissors')

C_PRICES = [
    ('Barber', 'Fade & line-up', 'Any fade, sharp line-up.', '30 min', 150, False),
    ('Barber', 'Haircut & beard trim', 'With a hot-towel finish.', '45 min', 200, False),
    ('Barber', 'Kids’ cut', 'Under 12.', '30 min', 80, False),
    ('Hair', 'Wash, cut & blow-dry', 'Ladies, any length.', '60 min', 320, True),
    ('Hair', 'Braids', 'Knotless, box or cornrows.', '2–6 hrs', 350, True),
    ('Nails', 'Gel manicure', '50+ colours.', '45 min', 220, False),
    ('Lashes', 'Classic lash set', 'Refills from R250.', '75 min', 380, False),
]

t.page('home', 'Home', [
    promo('promo', 'Your 6th cut is free — stamps add up every time you book online.', 'Book now', '/booking'),
    picker(t, 'Barber · Hair · Nails · Lashes — Sunnyside', 'Fresh cut today. Booked in 30 seconds.',
           'No waiting around: pick a service, pick a free time, and walk straight into the chair.',
           hero_c, ('Fade & line-up', 'Haircut & beard trim', 'Wash, cut & blow-dry', 'Gel manicure', 'Classic lash set'), label='Book in 30 seconds', second=('See prices', '/prices')),
    bookable(t, 'home', 'prices', 'Prices', 'Pick a service, see the price, book.', C_PRICES,
             intro='Card, SnapScan and cash all accepted. Walk-ins welcome — bookings go first.'),
    book('Free times this week', 'Choose a service to see the times still free.'),
    sig(cards(t, 'home', 'chairs', 'Our chairs', 'Everything in one place.', [
        ('Barbers', 'Fades, line-ups, beards and kids’ cuts.', beard, 150, '/barbers'),
        ('Hair by Refilwe & Sam', 'Colour, cuts, braids and silk presses.', ladies, 320, '/prices'),
        ('Nails & lashes by Lerato', 'Gel, acrylic and lash sets in our quiet back room.', gel, 220, '/nails-lashes')]), layout='mosaic'),
    sig(features('rewards', 'Your 6th cut is free', [
        ('star', 'A stamp every visit', 'When you book online.'), ('gift', 'Sixth cut free', 'Any barber service.'),
        ('heart', 'Birthday treat', 'R50 off in your birthday month.'), ('users', 'Bring a friend', 'You both get R30 off.')]),
        layout='icons', kicker='Rewards'),
    sig(said(t, 'home', 'Locals keep coming back.', [
        ('Booked at 12, in the chair at 13:00 sharp. Cleanest fade in Sunnyside.', 'Kabelo', 'Fade & line-up', 5),
        ('Did my nails while my son had his cut. So convenient, and the stamp card is a bonus.', 'Precious', 'Gel manicure', 5),
        ('Prices on the site are exactly what you pay. Friendly staff and great music.', 'Johan', 'Haircut & beard', 5)]),
        layout='cards', kicker='Reviews'),
    sig(gallery('work', 'Fresh from the chair', [cut, fade, lineup, nails_c, lash, curls]), layout='strip', kicker='Our work', linkLabel='', linkHref=''),
    sig(faq('faq', 'Quick questions', [
        ('Do you take walk-ins?', 'Yes — but bookings go first, so booking is quicker.'),
        ('How do I pay?', 'Card, SnapScan or cash.'),
        ('How does the stamp card work?', 'Book online and you get a stamp each visit — the sixth barber cut is free.')]),
        layout='split', kicker='Good to know', intro='Walk-ins, payment and rewards.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('08:00', '18:00')] * 5 + [('07:00', '16:00'), ('09:00', '13:00')]),
        layout='visit', kicker='Find us', heading='27 Esselen Street', image=shop_c['src'], imageAlt=shop_c['alt'], linkLabel='Get directions', linkHref='/find-us'),
    closing('book', 'Book now', 'Book a free time today.', 'In the chair when you planned to be — or ask us on WhatsApp.', barber, 'Book now', ('Find us', '/find-us')),
], seo_title='Barber, hair, nails and lashes in Sunnyside — Studio 27', seo_description='Fades, cuts, braids, gel nails and lashes. See prices and free times, book in 30 seconds. Your 6th cut is free.')
t.sb('home', 'hours', address='27 Esselen Street\nSunnyside, Pretoria')


def c_hero(heading, text, photo, chips=('Fade & line-up', 'Haircut & beard trim', 'Gel manicure')):
    return picker(t, 'Studio 27', heading, text, photo, chips, label='Book in 30 seconds', second=('', ''))


t.page('prices', 'Prices', [
    c_hero('Prices', 'Every price, every service — what you see is what you pay.', tools_c),
    bookable(t, 'prices', 'prices', 'Prices', 'All services', C_PRICES + [
        ('Barber', 'Clean shave', 'Hot towel and a straight razor.', '30 min', 150, False),
        ('Barber', 'Beard sculpt', 'Shape, line and oil.', '20 min', 100, False),
        ('Hair', 'Silk press', 'Wash, treat and press.', '90 min', 450, True),
        ('Nails', 'Acrylic full set', 'Any length, any shape.', '90 min', 380, True),
        ('Lashes', 'Lash refill', 'Within three weeks.', '45 min', 250, False)]),
])

t.page('barbers', 'Barbers', [
    c_hero('Barbers', 'Fades, line-ups, beards and kids’ cuts.', fade),
    image_text('fades', 'Every fade, done properly', 'Skin, low, mid or high — tell us, or show us a photo. We finish every cut with a line-up and a mirror check.', fade, side='right', button=('Book a fade', '/booking?service=Fade%20%26%20line-up')),
    image_text('kids', 'Kids’ cuts, no fuss', 'R80 for under-12s, with patience included. Saturday mornings are busy — book ahead.', kid, side='left', button=('Book a kids’ cut', '/booking?service=Kids%E2%80%99%20cut')),
    sig(gallery('cuts', 'Recent cuts', [cut, fade, lineup, beard, kid, chairs]), layout='editorial', kicker='Gallery'),
])

t.page('nails-lashes', 'Nails & lashes', [
    c_hero('Nails & lashes', 'In the quiet back room — book back-to-back with your hair.', gel, ('Gel manicure', 'Classic lash set', 'Acrylic full set')),
    image_text('nails', 'Nails by Lerato', 'Gel, acrylic and nail art, with more than fifty colours. Single-use files for every client.', nails_c, side='right'),
    image_text('lashes', 'Lashes that look like yours', 'Classic and volume sets, refills within three weeks, and honest advice on what suits your eyes.', lashwork, side='left'),
])

t.page('rewards', 'Rewards', [
    c_hero('Rewards', 'Your 6th cut is free — and a few more treats.', barber),
    steps('how', 'How it works', [('Book online', 'Every booking earns a stamp.'), ('Collect five', 'We keep count for you.'), ('Sixth cut free', 'Any barber service, on us.')]),
    features('more', 'And also', [('heart', 'Birthday month', 'R50 off any service.'), ('users', 'Bring a friend', 'R30 off for both of you.'),
                                  ('calendar', 'Quiet hours', 'R20 off weekdays before 10:00.'), ('gift', 'Gift vouchers', 'For any amount.')]),
])

t.page('gallery', 'Our work', [
    c_hero('Our work', 'Fresh from the chairs this week.', cut),
    sig(gallery('cuts', 'Barber', [cut, fade, lineup, beard, kid, tools_c]), layout='editorial', kicker='Barber'),
    sig(gallery('beauty', 'Hair, nails & lashes', [ladies, curls, gel, nails_c, lash, lashwork]), layout='editorial', kicker='Beauty'),
])

t.page('find-us', 'Find us', [
    c_hero('Find us', '27 Esselen Street, Sunnyside — parking at the back.', shop_c),
    reach(t, 'find-us', 'Contact', 'WhatsApp is quickest.', '27 Esselen Street, Sunnyside, Pretoria', '012 000 0235', '073 000 0235'),
    open_hours(t, 'find-us', [('08:00', '18:00')] * 5 + [('07:00', '16:00'), ('09:00', '13:00')]),
    directions('Directions', 'Opposite the pharmacy, parking at the back'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Walk-ins, payment, rewards and kids.', chairs),
    faq('faq', 'Questions', [
        ('Do you take walk-ins?', 'Yes — bookings go first, so booking is quicker.'), ('How do I pay?', 'Card, SnapScan or cash.'),
        ('Can I book two services together?', 'Yes — a cut and nails back-to-back is easy.'), ('Do you cut kids’ hair?', 'Yes, R80 for under-12s.'),
        ('What if I’m late?', 'Message us — after 10 minutes we may need to move you.'), ('Is there parking?', 'Yes, behind the shop.')]),
])

t.page('booking', 'Book', [
    book('Book a free time', 'Choose your service and a time — it takes 30 seconds.'),
    reach(t, 'booking', 'Questions?', 'WhatsApp us — we answer between cuts.', '27 Esselen Street, Sunnyside, Pretoria', '012 000 0235', '073 000 0235'),
])
menu_items(t, [('Prices', 'prices'), ('Barbers', 'barbers'), ('Nails & lashes', 'nails-lashes'), ('Rewards', 'rewards'), ('Our work', 'gallery'), ('Find us', 'find-us')])
footer_links(t, [('Prices', 'prices'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
