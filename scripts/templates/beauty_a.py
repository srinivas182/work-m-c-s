"""Sprint 41 — Beauty & wellness, part A: hair & braids salon, nails/lashes/barber studio, makeup & bridal.
Run: python3 scripts/templates/beauty_a.py (writes the designs, their photo places and stand-ins)."""
from lib import *

WEEK_SALON = [('08:00', '18:00')] * 5 + [('07:00', '17:00'), ('09:00', '14:00')]

# ───────────────────────── Hair & braids salon — Signature (Sprint 43) ─────────────────────────
t = T('salon-beauty', 'salon-hair-braids', 'Hair & braids salon', 1,
      'Signature: an editorial, photo-led braids and natural hair house — full-screen portraits, a printed price menu, '
      'stylist portraits and online booking.',
      '#5A3E36', '#B08D57', 'elegant', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_text = 'Braids, locs and natural hair, done slowly and beautifully. By appointment, six days a week.'
t.button = ('Book now', '/booking')
t.sample('Maison Amara', 'Rosebank')
t.footer_contact = dict(address='Studio 3, 15 Baker Street, Rosebank, Johannesburg', phone='011 000 0001', whatsapp='071 000 0001',
                        instagram='maisonamara', hours='Mon–Fri 08:00–18:00\nSat 07:00–17:00 · Sun 09:00–14:00')
hero_img = t.img('hero', 'A woman with long braids, eyes lowered, in soft light', 'An editorial portrait: a woman with long, neat braids in soft, dramatic light (landscape)', 'woman long braids portrait dramatic light', 'scissors')
story = t.img('story', 'A client relaxed after her braids are finished', 'A calm, elegant portrait of a client with braids or locs, warm neutral tones', 'woman braids calm portrait neutral', 'heart')
detail = t.img('detail', 'Braids with silver cuffs, in profile, black and white', 'Close detail of a finished braided style', 'braids profile black and white cuffs', 'gem')
menu_img = t.img('menu', 'A woman with long golden-brown braids against a pale wall', 'A tall portrait of a client with long braids, neutral background', 'woman long braids portrait neutral', 'sparkles')
w1 = t.img('work-1', 'Waist-length knotless braids', 'Finished long knotless braids, full length', 'long knotless braids woman', 'sparkles')
w2 = t.img('work-2', 'Neat cornrows', 'Finished cornrows / stitch braids', 'cornrows braids', 'sparkles')
w3 = t.img('work-3', 'Healthy natural hair', 'Healthy natural hair, styled', 'natural afro hair woman', 'sparkles')
w4 = t.img('work-4', 'Copper twists, close up', 'Close-up of finished twists or braids, showing texture', 'twist braids texture close up', 'sparkles')
w5 = t.img('work-5', 'A braided crown from above', 'A braided bun or crown seen from above', 'braided bun from above', 'sparkles')
w6 = t.img('work-6', 'Long braids in black and white', 'A black-and-white portrait with long braids', 'black and white braids portrait', 'sparkles')
w8 = t.img('work-8', 'A braided style in black and white, from behind', 'A black-and-white photo of an elegant braided style', 'black and white braided hairstyle elegant', 'sparkles')
w7 = t.img('work-7', 'A braided half-up style in profile', 'A braided half-up or high style, side view', 'braids half up profile', 'sparkles')
locs = t.img('locs', 'Freshly retwisted locs', 'Locs being retwisted or styled', 'locs hairstyle retwist', 'sparkles')
colour = t.img('colour', 'A colour being applied', 'Hair colour being applied in the salon', 'hair colour salon black woman', 'palette')
wig = t.img('wig', 'A wig being styled on a client', 'A wig install or styled wig', 'wig install salon', 'sparkles')
kids = t.img('kids', 'A child with neat braids', 'A child with neat braids or cornrows', 'child braids hairstyle', 'smile')
bride = t.img('bride', 'A bride with an elegant updo', 'A bride with an elegant natural-hair updo', 'african bride hairstyle', 'gem')
inside = t.img('inside', 'Inside the salon: black chairs, white basins, soft light', 'An elegant, modern salon interior', 'luxury hair salon interior', 'store')
cta_img = t.img('cta', 'A woman with braids and gold hoops, eyes closed', 'A warm, close portrait with braids, for the booking band (landscape)', 'woman braids hoop earrings portrait warm', 'heart')
cta2 = t.img('cta-2', 'A woman with long golden braids', 'A braids portrait for a booking band', 'woman long braids portrait', 'heart')
cta3 = t.img('cta-3', 'A woman with red braids and a bold gaze', 'A striking braids portrait for a booking band', 'woman red braids portrait', 'heart')
s1 = t.img('stylist-1', 'A stylist with braids, smiling', 'A portrait of a stylist (for the team)', 'woman braids portrait smiling', 'smile')
s2 = t.img('stylist-2', 'A stylist with side-swept cornrow braids', 'A portrait of a stylist (for the team)', 'woman cornrow braids portrait', 'smile')
s3 = t.img('stylist-3', 'A stylist with copper braids, hand in her hair', 'A portrait of a stylist (for the team)', 'woman braids portrait close', 'smile')

home_faq = [
    ('Do I need to pay a deposit?', 'Yes — a R150 deposit secures your appointment and comes off your total. It’s refunded if you cancel at least 24 hours before.'),
    ('Is hair included in the price?', 'Our braid prices include premium pre-stretched braiding hair in the colours on our list. Bring your own if you prefer — let us know when you book.'),
    ('How long do knotless braids take?', 'Medium knotless at mid-back length take about 5–6 hours. Smaller sizes and longer lengths take longer — the time is shown on each service.'),
    ('How should I arrive?', 'With hair washed, detangled and blow-dried — or add our wash, treatment and blow-dry when you book. Tea, coffee and Wi-Fi are on us.'),
    ('Do you do children’s hair?', 'Yes, from age 4, with lighter styles that are kind to young edges. Weekday afternoons are quietest.'),
    ('What if I’m running late?', 'Message us on WhatsApp. More than 20 minutes late, we may need to shorten the style or move your appointment.'),
]
reasons = [
    ('heart', 'Kind to your edges', 'No tension at the hairline. We size every braid to your hair, not to the clock.'),
    ('clock', 'Your time, respected', 'We start on time, tell you the finish time upfront and never double-book your chair.'),
    ('sparkles', 'Finished like couture', 'Even parts, sealed ends, and a final check in the mirror with you before you leave.'),
    ('message-circle', 'One chat, start to finish', 'Inspiration photos, advice, reminders and aftercare — all on WhatsApp.'),
    ('shield-check', 'A spotless studio', 'Sanitised tools, fresh towels and a clean station for every guest.'),
    ('wallet', 'Honest, clear prices', 'Premium hair included on braids. The price on the menu is the price you pay.'),
]

stmt = statement('promise', 'The house philosophy',
                 'The best braids are the ones you forget you’re wearing: light at the root, kind to your edges, and neat to the very last strand.',
                 link=('Our story', '/about'))
t.sb('home', 'promise', signature='Amara Dlamini, founder')
t.sb('home', 'hours', address='Studio 3, 15 Baker Street\nRosebank, Johannesburg')
t.sb('home', 'insta', linkLabel='Follow @maisonamara on Instagram', linkHref='https://instagram.com/maisonamara')

t.page('home', 'Home', [
    promo('promo', 'Now booking December: secure your holiday braids with a R150 deposit.', 'Book a chair', '/booking'),
    sig(hero('editorial', 'Braids, beautifully done.',
             'Knotless braids, locs and natural hair care in a calm studio, by stylists who take their time with you.',
             ('Book an appointment', '/booking'), ('View the menu', '/services'), [hero_img],
             facts=('Premium braiding hair included', 'R150 deposit, off your total', 'Open Saturdays from 07:00')),
        kicker='Braids · Locs · Natural hair'),
    stmt,
    marquee('ribbon', ['Knotless braids', 'Box braids', 'Fulani', 'Locs', 'Silk press', 'Colour', 'Bridal']),
    cards(t, 'home', 'services', 'Services', 'Choose your look', [
        ('Braids & knotless', 'Knotless, boho, box, Fulani and stitch braids, with premium hair included.', w1, 700, '/braids'),
        ('Locs & natural hair', 'Starter locs, retwists, twists, treatments and silk presses.', w4, 320, '/natural-hair'),
        ('Bridal & events', 'Braided crowns and updos for your wedding day and bridal party.', bride, 2400, '/bridal'),
    ], intro='Every service begins with a consultation, so your style suits your hair and your life.'),
    sig(priced(t, 'home', 'popular', 'The menu', [
        ('Knotless braids — medium, mid-back', 'Premium hair included. Neat parts, light at the root.', '5–6 hrs', 850),
        ('Boho knotless braids', 'Soft curls left out through the length.', '6–7 hrs', 1100),
        ('Stitch braids', 'Six to ten clean, drawn rows.', '2 hrs', 380),
        ('Locs retwist & style', 'Wash, retwist and a finished style.', '2 hrs', 450),
        ('Silk press', 'Wash, treatment, press and trim.', '2 hrs', 550),
        ('Frontal wig install', 'Bleached knots, plucked, laid and styled.', '2 hrs', 750),
    ], intro='Our most-booked styles. Every appointment begins with a consultation.', note='Prices from. Longer lengths and smaller sizes take longer and cost more.'),
        layout='menu', kicker='Most booked', image=menu_img['src'], imageAlt=menu_img['alt']),
    sig(image_text('story', 'A quiet room, an unhurried hand', 'Maison Amara began with two chairs and one rule: never rush a client. Today our stylists work from a light-filled studio in Rosebank — and the rule hasn’t changed.\n\nWe’ll tell you honestly which style suits your hair, how long it will last and how to care for it, so it looks as good in week six as it did on day one.', story, side='left', button=('Meet the stylists', '/about')),
        layout='overlap', kicker='Our story', image2=detail['src'], image2Alt=detail['alt']),
    sig(features('why', 'Why our clients stay', reasons, intro='Six things our regulars tell their friends.'), layout='numbered', kicker='The experience'),
    sig(gallery('work', 'Fresh from the chair', [w1, w4, w5, w6, w7, w8], intro='Every photo is our own work — real clients, photographed in our studio.'),
        layout='editorial', kicker='Portfolio'),
    sig(crew(t, 'home', 'The stylists', 'Book with a favourite, or let us match you to the stylist who suits your style.', [
        ('Amara Dlamini', 'Founder · Knotless & boho', 'Eleven years behind the chair. Known for featherlight knotless.', 'stylist-1'),
        ('Ayanda Zulu', 'Natural hair & silk press', 'Healthy hair first — treatments, trims and shine.', 'stylist-2'),
        ('Lerato Nkosi', 'Locs & stitch braids', 'Clean parts, sharp designs and starter locs.', 'stylist-3'),
    ]), layout='portraits', kicker='The hands behind the hair'),
    sig(said(t, 'home', 'What our clients say', [
        ('My knotless lasted eight weeks and my edges have never been happier. It’s the calmest five hours of my month.', 'Nomsa M.', 'Knotless braids', 5),
        ('Booked on WhatsApp at ten at night, reminded the day before, started on the dot. This is how a salon should be.', 'Palesa K.', 'Stitch braids', 5),
        ('They talked me out of a style that would have damaged my hair. Honest people, beautiful work.', 'Zinhle D.', 'Silk press', 5),
    ]), layout='spotlight', kicker='Kind words'),
    sig(cta('vouchers', 'Give the gift of a new look', 'Gift vouchers for any amount, sent by WhatsApp or email in a minute — perfect for birthdays, matric and Christmas.', 'Buy a gift voucher', '/booking'), kicker='Gift vouchers', image=cta3['src'], imageAlt=cta3['alt']),
    sig(gallery('insta', 'Fresh on our Instagram', [w5, w8, menu_img, w4, w7, detail]), layout='strip', kicker='@ the studio', linkLabel='', linkHref=''),
    sig(faq('faq', 'Good to know before you book', home_faq[:4]), layout='split', kicker='Questions', intro='The things clients ask before their first visit.', linkLabel='Ask us on WhatsApp', linkHref='/booking'),
    sig(open_hours(t, 'home', WEEK_SALON), layout='visit', kicker='Visit us', heading='Find the studio', image=inside['src'], imageAlt=inside['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'Your chair is waiting.', 'Book online in a minute, or send us a photo on WhatsApp and we’ll suggest a style.', 'Book an appointment', '/booking'),
        layout='photo', kicker='Appointments', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Braids, natural hair and colour in Rosebank', seo_description='Knotless and boho braids, locs, silk press and colour in a calm studio. Book online with a R150 deposit.')

t.page('services', 'The menu', [
    sig(hero('arch', 'The menu', 'Every appointment includes a consultation. Premium braiding hair is included unless you bring your own.', ('Book now', '/booking'), ('Ask on WhatsApp', '/booking'), [menu_img, detail]),
        kicker='Services & prices'),
    sig(priced(t, 'services', 'braids', 'Braids', [
        ('Knotless braids — large', 'Premium hair included.', '4 hrs', 700),
        ('Knotless braids — medium', 'Premium hair included.', '5–6 hrs', 850),
        ('Knotless braids — small', 'Premium hair included.', '7–8 hrs', 1100),
        ('Boho knotless', 'Human-hair curls left out through the length.', '6–7 hrs', 1100),
        ('Box braids — medium', 'Premium hair included.', '5 hrs', 800),
        ('Fulani braids', 'Cornrows at the front, braids at the back, with cuffs.', '4 hrs', 700),
        ('Stitch braids / freestyle', 'Your design, drawn with clean parts.', '2–3 hrs', 380),
    ], note='Prices from, for mid-back length. Add R150 for waist length.'),
        layout='menu', kicker='Signature', image=w1['src'], imageAlt=w1['alt']),
    sig(priced(t, 'services', 'natural', 'Natural hair & locs', [
        ('Wash, treatment & blow-dry', 'Steam treatment for dry or tired hair.', '1 hr', 320),
        ('Silk press', 'Wash, treatment, press and trim.', '2 hrs', 550),
        ('Twist-out or braid-out', 'Defined, set and styled.', '1.5 hrs', 380),
        ('Locs — starter', 'Comb coils or two-strand twists.', '3 hrs', 850),
        ('Locs — retwist & style', 'Wash, retwist and style.', '2 hrs', 450),
        ('Trim & shape', 'A dusting or a shaped cut for your curl pattern.', '45 min', 250),
    ]), layout='menu', kicker='Care', image=w3['src'], imageAlt=w3['alt']),
    sig(priced(t, 'services', 'colour', 'Colour & wigs', [
        ('Full colour', 'One colour, root to tip.', '2 hrs', 850),
        ('Highlights / balayage', 'Bond protection included; strand-tested first.', '3 hrs', 1250),
        ('Frontal wig install', 'Bleached knots, plucked and laid.', '2 hrs', 750),
        ('Closure install', 'Glueless or glued.', '1.5 hrs', 550),
        ('Wig revamp', 'Wash, condition and restyle your unit.', '1.5 hrs', 450),
    ]), layout='menu', kicker='Colour', image=colour['src'], imageAlt=colour['alt']),
    priced(t, 'services', 'kids', 'For little ones (4–12)', [
        ('Kids’ cornrows', 'With beads if you like.', '1 hr', 220),
        ('Kids’ knotless — short', 'Shoulder length, hair included.', '3 hrs', 480),
        ('Kids’ wash & style', 'Gentle detangle and puffs.', '45 min', 180),
    ]),
    sig(cta('book', 'Found your style?', 'Book online, or WhatsApp us a photo of the look you love.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta2['src'], imageAlt=cta2['alt']),
], seo_title='The menu — braids, locs, natural hair, colour and wigs', seo_description='Full price menu: knotless braids, boho braids, locs, silk press, colour and wig installs.')

t.page('braids', 'Braids & locs', [
    sig(hero('editorial', 'Braids that feel like nothing at all.', 'Knotless, boho, box, Fulani and stitch braids — sized for your hairline and installed without tension.', ('Book braids', '/booking'), ('See prices', '/services'), [w1],
             facts=('Premium hair included', 'Sized to your hairline', 'Aftercare kit with every install')), kicker='Braids & locs'),
    sig(features('styles', 'Our signature styles', [
        ('sparkles', 'Knotless braids', 'Started with your own hair at the root, so they lie flat and feel light from day one.'),
        ('sparkles', 'Boho knotless', 'Braids with soft human-hair curls through the length — romantic and effortless.'),
        ('sparkles', 'Box braids', 'Classic, full and long-lasting, in every size from jumbo to small.'),
        ('sparkles', 'Fulani & tribal', 'Cornrows at the front, braids at the back, finished with beads and cuffs.'),
        ('sparkles', 'Stitch braids', 'Sharp straight-back or freestyle designs, drawn with clean parts.'),
        ('sparkles', 'Locs', 'Starter locs, retwists and styling, from neat updos to barrel twists.'),
    ], intro='Every style begins with a consultation about your hair, your lifestyle and how long you want it to last.'), layout='numbered', kicker='Styles'),
    sig(image_text('size', 'Which size should I choose?', 'Large braids are quickest and lightest. Medium is our most loved — neat, versatile and easy to style up. Small braids take longest and last longest.\n\nNot sure? Send a photo of your hair and the look you love on WhatsApp, and your stylist will advise before you book.', w6, side='right', button=('Ask on WhatsApp', '/booking')),
        layout='overlap', kicker='Advice', image2=w4['src'], image2Alt=w4['alt']),
    steps('aftercare', 'Make your braids last', [
        ('Sleep in silk', 'A satin bonnet or pillowcase stops frizz and keeps your parts neat.'),
        ('Moisturise the scalp', 'A light oil or braid spray every two to three days — never heavy grease.'),
        ('Wash gently', 'Dilute shampoo, focus on the scalp, and let them dry fully.'),
        ('Take them out on time', 'Six to eight weeks for knotless. Longer can strain your edges.'),
    ], intro='Your stylist walks you through it before you leave, and it’s in your aftercare card.'),
    sig(gallery('looks', 'Braids by our team', [w1, w5, w7, w2, locs, kids], intro='Real clients, photographed in our studio.'), layout='editorial', kicker='Portfolio'),
    faq('faq', 'Braids questions', [
        ('Is braiding hair included?', 'Yes — premium pre-stretched hair in black, 1B, 2, 4, 30 and 613. Other colours cost R80 a pack extra.'),
        ('Will braids damage my edges?', 'Not when they’re done right. We leave your edges out, choose the right size and never braid too tight.'),
        ('Can I wash my braids?', 'Yes — gently, with diluted shampoo. Dry them fully to avoid odour.'),
    ]),
    sig(cta('book', 'Book your braids', 'Choose your size and length online and pay the R150 deposit.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta3['src'], imageAlt=cta3['alt']),
], seo_title='Knotless braids, boho braids, Fulani and locs', seo_description='Tension-free braids and locs with premium hair included. Book online with a R150 deposit.')

t.page('natural-hair', 'Natural hair & colour', [
    sig(hero('arch', 'Healthy hair, beautifully styled.', 'Wash days, treatments, silk presses and colour that protect your curls.', ('Book a treatment', '/booking'), ('Natural hair prices', '/services'), [w3, colour]),
        kicker='Natural hair & colour'),
    sig(features('care', 'What we do for natural hair', [
        ('droplets', 'Deep treatments', 'Steam with protein or moisture, chosen after we look closely at your hair.'),
        ('wind', 'Silk press', 'Glass-like shine with heat protection — and curls that bounce back on wash day.'),
        ('scissors', 'Trims & shaping', 'A healthy dusting or a full shape to suit your curl pattern.'),
        ('palette', 'Colour & highlights', 'Bond-protected colour, always strand-tested first.'),
        ('sprout', 'Healthy-hair plans', 'A routine for home and a visit plan to grow length.'),
        ('baby', 'Little ones', 'Gentle detangling and pretty protective styles.'),
    ]), layout='numbered', kicker='Care'),
    sig(image_text('colour', 'Colour without the damage', 'We use bond protection on every lightening service and always do a strand test first. If your hair isn’t ready for the colour you want, we’ll tell you — and plan how to get there safely over a few visits.', colour, button=('Book a colour consultation', '/booking')),
        layout='overlap', kicker='Colour', image2=w4['src'], image2Alt=w4['alt']),
    sig(priced(t, 'natural-hair', 'prices', 'Popular natural hair services', [
        ('Wash, treatment & blow-dry', 'Steam treatment.', '1 hr', 320),
        ('Silk press', 'Wash, treatment, press and trim.', '2 hrs', 550),
        ('Full colour', 'One colour, root to tip.', '2 hrs', 850),
        ('Highlights / balayage', 'Bond protection included.', '3 hrs', 1250),
    ]), layout='menu', kicker='Prices', image=w3['src'], imageAlt=w3['alt']),
    sig(cta('book', 'Your hair, at its healthiest', 'Book a treatment or a free 15-minute consultation.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta3['src'], imageAlt=cta3['alt']),
], seo_title='Natural hair care, silk press and colour', seo_description='Treatments, silk press, trims and bond-protected colour for natural hair.')

t.page('gallery', 'Portfolio', [
    sig(hero('editorial', 'The portfolio.', 'Real clients, real styles — every one finished in our studio.', ('Book this look', '/booking'), images=[w6]), kicker='Our work'),
    sig(gallery('all', 'Braids, locs, colour and more', [w1, w4, w5, w7, w8, w6, w3, locs, colour, wig, kids, bride], intro='Screenshot a look you love and send it to us — we’ll tell you the time and price.'),
        layout='editorial', kicker='Portfolio'),
    sig(cta('book', 'Seen a style you love?', 'Send it to us on WhatsApp — we’ll tell you the time and price.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Portfolio — braids, locs and natural hair', seo_description='Knotless, boho and stitch braids, locs, colour and bridal styles by our team.')

t.page('about', 'About & stylists', [
    sig(hero('arch', 'The hands behind the hair.', 'A small team, eleven years of braiding and a studio built for calm.', ('Book with us', '/booking'), images=[inside, s1]), kicker='About Maison Amara'),
    sig(image_text('story', 'Our story', 'Maison Amara began in 2015 with two chairs and one rule: never rush a client. We’ve grown into a light-filled studio, but the rule hasn’t changed.\n\nEvery stylist is trained in tension-free braiding and natural hair care, and we keep learning — new styles, safer colour and better aftercare.', story, side='left'),
        layout='overlap', kicker='Since 2015', image2=detail['src'], image2Alt=detail['alt']),
    sig(crew(t, 'about', 'Our stylists', 'Book with a favourite, or let us match you.', [
        ('Amara Dlamini', 'Founder · Knotless & boho', 'Eleven years behind the chair. Known for featherlight knotless.', 'stylist-1'),
        ('Ayanda Zulu', 'Natural hair & silk press', 'Healthy hair first — treatments, trims and shine.', 'stylist-2'),
        ('Lerato Nkosi', 'Locs & stitch braids', 'Clean parts, sharp designs and starter locs.', 'stylist-3'),
    ]), layout='portraits', kicker='The team'),
    sig(features('promise', 'Our promise', reasons[:3] + reasons[4:5] + reasons[5:6]), layout='numbered', kicker='The house rules'),
    sig(said(t, 'about', 'Kind words', [
        ('The most beautiful salon experience in Johannesburg. Calm, spotless, and they actually finish on time.', 'Mpho S.', 'Client since 2019', 5),
        ('Ayanda saved my hair after a bad relaxer. I trust her completely.', 'Kgomotso R.', 'Natural hair', 5),
    ]), layout='spotlight', kicker='Kind words'),
    sig(cta('book', 'Come and meet us', 'Book online or pop in for a free consultation.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta2['src'], imageAlt=cta2['alt']),
], seo_title='About Maison Amara and our stylists', seo_description='A small team trained in tension-free braiding and natural hair care.')

t.page('bridal', 'Bridal & events', [
    sig(hero('arch', 'Wedding hair, done calmly.', 'Bridal updos, braided crowns and styling for your bridal party — in the studio or at your venue.', ('Ask about your date', '/booking'), images=[bride, w5]), kicker='Bridal & events'),
    offers(t, 'bridal', 'packages', 'Bridal packages', [
        ('Bride', ['Trial styling session', 'Wedding-day styling', 'Pins, flowers or accessories fitted'], 2400, False, 'Enquire', '/booking'),
        ('Bride & party', ['Bride package', 'Styling for up to four bridesmaids', 'A stylist at your venue'], 5200, True, 'Enquire', '/booking'),
        ('Mother of the bride', ['Consultation', 'Elegant updo or set', 'Touch-up kit'], 850, False, 'Enquire', '/booking'),
    ], intro='Travel within 25 km included.'),
    steps('plan', 'How we plan your wedding hair', [
        ('Tell us your date', 'We hold it for 48 hours while you decide.'),
        ('Book a trial', 'We try your look a few weeks before, and refine it.'),
        ('Pay 50% to confirm', 'Your stylist is reserved for your day.'),
        ('Relax on the day', 'We arrive early with everything we need.'),
    ]),
    sig(cta('enquire', 'Getting married?', 'Tell us your date and venue and we’ll send a quote.', 'Ask about your date', '/booking'),
        layout='photo', kicker='Bridal', image=bride['src'], imageAlt=bride['alt']),
], seo_title='Bridal hair and wedding styling', seo_description='Bridal updos, braided crowns and bridal party styling, at our studio or your venue.')

t.page('faqs', 'FAQs', [
    sig(hero('arch', 'Good to know.', 'Deposits, hair, timing, children and more.', ('Book now', '/booking'), images=[w7, detail]), kicker='Questions'),
    faq('faq', 'Bookings & deposits', home_faq + [
        ('Can I change my appointment?', 'Yes — reschedule free up to 24 hours before. Your deposit moves with you.'),
        ('How can I pay?', 'Card, tap, cash, SnapScan and EFT.'),
        ('Is there parking?', 'Yes, secure parking in the building, with a lift to our floor.'),
    ]),
    sig(cta('ask', 'Still wondering?', 'Ask us on WhatsApp — we usually reply within the hour.', 'Book now', '/booking'),
        layout='photo', kicker='We’re here', image=cta3['src'], imageAlt=cta3['alt']),
], seo_title='FAQs — deposits, braiding hair, timing and kids', seo_description='Answers about deposits, braiding hair, how long styles take, and children’s hair.')

t.page('booking', 'Book', [
    book('Book your appointment', 'Choose your service and a time. A R150 deposit secures it.'),
    reach(t, 'booking', 'Prefer to chat?', 'WhatsApp us a photo of the style you want and we’ll suggest a time.', 'Studio 3, 15 Baker Street, Rosebank', '071 000 0001'),
    open_hours(t, 'booking', WEEK_SALON),
    directions('Find us', 'Around the corner from the Rosebank Gautrain station'),
], seo_title='Book a braids or hair appointment', seo_description='Book online in a minute with a R150 deposit, or WhatsApp us.', menu=False)
menu_items(t, [('Menu', [('The menu', 'services'), ('Braids & locs', 'braids'), ('Natural hair & colour', 'natural-hair'), ('Bridal & events', 'bridal')]),
               ('Portfolio', 'gallery'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('The menu', 'services'), ('Braids & locs', 'braids'), ('Portfolio', 'gallery'), ('About', 'about'), ('Book', 'booking')])
t.write()

# ───────────────────────── Nails, lashes & grooming — Signature (Sprint 43) ─────────────────────────
t = T('salon-beauty', 'salon-nails-lashes-barbers', 'Nails, lashes & barbers', 2,
      'Signature: a light, airy atelier for nail bars, lash studios and grooming — arched photography, a printed price menu, '
      'artist portraits and online booking.',
      '#2B2523', '#C99A8E', 'clean', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_text = 'Nails, lashes and grooming, finished by hand. Open late on Thursdays and Fridays.'
t.button = ('Book now', '/booking')
t.sample('Atelier Nineteen', 'Sandton')
t.footer_contact = dict(address='First floor, 19 Fredman Drive, Sandton', phone='011 000 0002', whatsapp='071 000 0002',
                        instagram='atelier.nineteen', hours='Mon–Wed 09:00–18:00 · Thu–Fri 09:00–20:00\nSat 08:00–17:00 · Sun 10:00–15:00')
ha = t.img('hero-a', 'A hand with soft nude nails resting on white feathers', 'A tall, light, elegant nail photo (nude or soft colours)', 'nude manicure hand elegant light', 'sparkles')
hb = t.img('hero-b', 'A close-up of a lash set and a groomed brow', 'A close-up of finished lashes', 'eyelash extensions close up eye', 'eye')
c1 = t.img('collage-1', 'A manicure being painted at a pink nail station', 'Nails being painted at the nail bar', 'manicure gel nails salon', 'sparkles')
c2 = t.img('collage-2', 'Lash extensions being applied with tweezers', 'Lash extensions being applied', 'eyelash extensions application', 'eye')
c3 = t.img('collage-3', 'A barber finishing a fade with clippers', 'A barber finishing a fade', 'barber fade haircut', 'scissors')
studio = t.img('studio', 'The studio’s pale reception with a velvet sofa', 'The studio: calm, light and elegant', 'beauty salon reception interior light', 'store')
w1 = t.img('work-1', 'Nude nails with fine floral art', 'Finished nail art close-up', 'nail art close up nude floral', 'sparkles')
acrylic = t.img('acrylic', 'Sculpted pink nails with a gold ring', 'A full set of sculpted nails', 'acrylic nails set pink', 'sparkles')
pedi = t.img('pedi', 'A pedicure in progress', 'A pedicure in progress', 'pedicure spa feet', 'footprints')
lashes = t.img('lashes', 'Finished volume lashes, in black and white', 'Finished lash extensions, close-up', 'eyelash extensions close up', 'eye')
brows = t.img('brows', 'Shaped and tinted brows', 'Brows being shaped or tinted', 'eyebrow shaping tint', 'eye')
beard = t.img('beard', 'A sharp fade and beard in profile', 'A finished fade and beard line-up', 'barber beard fade profile', 'scissors')
menu_img = t.img('menu', 'A hand with almond nude nails and a gold ring', 'A tall, elegant nail photo for the price menu', 'manicure almond nails ring dark', 'sparkles')
detail = t.img('detail', 'Two hands with soft nude nails on white linen', 'Hands with a finished manicure, soft and light (landscape)', 'nude nails hands white fabric', 'sparkles')
cta_img = t.img('cta', 'Hands with rings and a dark manicure on black', 'A dramatic close-up of manicured hands (landscape)', 'manicured hands rings dark background', 'gem')
art = t.img('art', 'Nails and fresh flowers on a white table', 'Nail art styled with flowers', 'manicure flowers white table', 'flower')
fade = t.img('fade', 'A clean fade from behind', 'A finished fade, seen from behind', 'fade haircut back of head', 'scissors')
groom = t.img('groom', 'A classic side-part with a skin fade', 'A finished gentleman’s cut, portrait', 'gentleman haircut side part fade', 'scissors')
a1 = t.img('artist-1', 'A nail artist’s hands framing her face', 'A portrait for the nail artist', 'woman hands face pastel nails portrait', 'smile')
a2 = t.img('artist-2', 'A lash artist at work', 'A portrait of the lash artist at work', 'lash artist working', 'smile')
a3 = t.img('artist-3', 'The head barber in a waistcoat', 'A portrait of the barber', 'barber portrait waistcoat', 'smile')

week = [('09:00', '18:00')] * 3 + [('09:00', '20:00')] * 2 + [('08:00', '17:00'), ('10:00', '15:00')]
faqs = [
    ('Do you take walk-ins?', 'For grooming, yes. Nails and lashes are by appointment — same-day slots often open up, so check online.'),
    ('How long does gel last?', 'Two to three weeks. We remove it safely by soaking — never by peeling or drilling into your nail.'),
    ('Do lash extensions damage my lashes?', 'Not when they’re applied and removed properly. We match the weight of every extension to your natural lashes.'),
    ('Is there a deposit?', 'A R150 deposit secures lash sets and sculpted full sets. It comes off your total.'),
    ('Can I bring my own nail design?', 'Of course — add a photo when you book so we can allow the right time.'),
    ('Is there parking?', 'Yes — free for the first two hours in the building, with a lift to our floor.'),
]

t.page('home', 'Home', [
    promo('promo', 'Midweek ritual: a complimentary hand massage with every gel set on Tuesdays and Wednesdays.', 'Book a set', '/booking'),
    sig(hero('arch', 'Hands, lashes and details, perfected.',
             'Nails, lash extensions and grooming in a calm, light studio — by artists who never rush the finish.',
             ('Book an appointment', '/booking'), ('View the menu', '/prices'), [ha, hb],
             facts=('Open until 20:00 Thu & Fri', 'Medical-grade hygiene', 'Grooming walk-ins welcome')),
        kicker='Nails · Lashes · Grooming'),
    marquee('ribbon', ['Gel & BIAB', 'Sculpted sets', 'Nail art', 'Lash extensions', 'Lash lifts', 'Brows', 'Fades', 'Hot towel shaves']),
    statement('promise', 'The atelier way', 'Small details, done slowly: the shape of a nail, the weight of a lash, the line of a fade. That is the whole of what we do.',
              link=('Meet the artists', '/team')),
    cards(t, 'home', 'studios', 'What we do', 'Three studios under one roof', [
        ('The nail bar', 'Gel, BIAB, sculpted sets, fine-line art and pedicures.', w1, 280, '/nails'),
        ('The lash room', 'Classic, hybrid and volume sets, lifts and brows, in a private room.', lashes, 450, '/lashes'),
        ('The grooming bar', 'Fades, tapers, beard work and hot towel shaves. Walk-ins welcome.', groom, 180, '/barber'),
    ], intro='Book one, or book a friend into the chair beside you.'),
    sig(priced(t, 'home', 'popular', 'The menu', [
        ('Gel overlay — hands', 'Shaped, buffed and finished in gel colour.', '45 min', 280),
        ('BIAB — builder gel', 'Strength for natural nails, in nude or colour.', '1 hr', 380),
        ('Sculpted full set', 'Any shape and length, one colour.', '1.5 hrs', 480),
        ('Classic lashes — full set', 'One extension per natural lash.', '1.5 hrs', 550),
        ('Lash lift & tint', 'Lasts six to eight weeks.', '1 hr', 450),
        ('Skin fade & beard', 'With hot towel and line-up.', '1 hr', 260),
    ], intro='Our most-booked services. Every price includes VAT.', note='Nail art from R20 a nail. Removal of another studio’s work from R100.'),
        layout='menu', kicker='Most booked', image=menu_img['src'], imageAlt=menu_img['alt']),
    sig(image_text('studio', 'A lunch-hour escape, or the night before', 'Twelve light-filled stations, a private lash room and a grooming bar — with artists who keep to time. Slip in for a gel refill at lunch, or a full set before the weekend: we’re open until 20:00 on Thursdays and Fridays.\n\nEvery tool is sterilised between clients, files are single-use, and your station is cleaned in front of you.', studio, side='right', button=('See the full menu', '/prices')),
        layout='overlap', kicker='The studio', image2=detail['src'], image2Alt=detail['alt']),
    sig(gallery('work', 'Fresh this week', [w1, acrylic, lashes, art, fade, cta_img], intro='Every set, lash and cut here is our own work, photographed in the studio.'),
        layout='editorial', kicker='Portfolio'),
    sig(crew(t, 'home', 'The artists', 'Book with a favourite artist, or choose the first available.', [
        ('Naledi Khumalo', 'Nail artist', 'Sculpted sets and fine-line art that people stop you in the street to ask about.', 'artist-1'),
        ('Jade Pillay', 'Lash artist', 'Volume sets that still look like you — never heavy, never clumpy.', 'artist-2'),
        ('Kabelo Mokoena', 'Head barber', 'Skin fades, beard design and the hottest towel in Sandton.', 'artist-3'),
    ]), layout='portraits', kicker='The hands behind the finish'),
    sig(said(t, 'home', 'Our clients', [
        ('My gel lasted three weeks without a single chip, and the studio is the calmest hour of my week.', 'Refilwe T.', 'Gel overlay', 5),
        ('Lashes done in ninety minutes and they look completely natural — exactly what I asked for.', 'Megan V.', 'Classic lashes', 5),
        ('Cleanest fade in Sandton, and they’re open late. Easy decision.', 'Sipho N.', 'Skin fade', 5),
    ]), layout='spotlight', kicker='Kind words'),
    before_after('In the chair, and the finish', 'Every set starts with a consultation and ends with a check in the mirror together.', layout='side-by-side'),
    sig(cta('vouchers', 'A gift they’ll actually use', 'Vouchers for any amount or any treatment, sent by WhatsApp or email in a minute.', 'Buy a gift voucher', '/booking'), kicker='Gift vouchers', image=art['src'], imageAlt=art['alt']),
    sig(gallery('insta', 'Fresh on our Instagram', [w1, acrylic, art, lashes, fade, detail]), layout='strip', kicker='@ the atelier', linkLabel='', linkHref=''),
    sig(faq('faq', 'Before your appointment', faqs[:4]), layout='split', kicker='Questions', intro='Deposits, walk-ins and aftercare, answered.', linkLabel='See all questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', week), layout='visit', kicker='Visit us', heading='Find the atelier', image=studio['src'], imageAlt=studio['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'Your next set is a tap away.', 'Book online in a minute, or message us on WhatsApp.', 'Book an appointment', '/booking'),
        layout='photo', kicker='Appointments', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Nails, lashes and barber in Sandton', seo_description='Gel, BIAB, sculpted sets, lash extensions, brows and fades. Book online, open late Thursday and Friday.')

t.page('nails', 'Nails', [
    sig(hero('arch', 'Nails that last, beautifully.', 'Gel, BIAB, sculpted sets and fine-line art — shaped, buffed and finished by hand.', ('Book nails', '/booking'), ('Nail prices', '/prices'), [acrylic, w1]),
        kicker='The nail bar'),
    sig(priced(t, 'nails', 'hands', 'Hands', [
        ('Gel overlay', 'Shaped, buffed, gel colour.', '45 min', 280),
        ('BIAB (builder gel)', 'Strengthens natural nails.', '1 hr', 380),
        ('Sculpted full set — short', 'Any shape, one colour.', '1 hr', 420),
        ('Sculpted full set — medium/long', 'Any shape, one colour.', '1.5 hrs', 480),
        ('Infill', 'Within three weeks.', '1 hr', 340),
        ('Nail art', 'Per nail, from.', '5 min', 20, True),
        ('Gel removal', 'Gentle soak-off.', '20 min', 100),
    ]), layout='menu', kicker='Manicure', image=menu_img['src'], imageAlt=menu_img['alt']),
    sig(priced(t, 'nails', 'feet', 'Feet', [
        ('Express pedicure', 'Shape, cuticles and polish.', '30 min', 250),
        ('Pedicure with gel', 'Soak, scrub, cuticles and gel.', '1 hr', 380),
        ('Signature pedicure', 'Mask, warm stones, massage and gel.', '1.25 hrs', 520),
    ]), layout='menu', kicker='Pedicure', image=pedi['src'], imageAlt=pedi['alt']),
    sig(image_text('care', 'Healthy nails underneath', 'We never drill into your natural nail, and we remove gel and sculpted sets by soaking — so your nails stay strong, set after set.\n\nNew to BIAB? Your first appointment includes a nail-health check and a plan for growing length.', detail, side='left'),
        layout='overlap', kicker='Our promise', image2=art['src'], image2Alt=art['alt']),
    sig(gallery('art', 'Nail art from our artists', [w1, acrylic, art, c1, detail, cta_img]), layout='editorial', kicker='Portfolio'),
    sig(cta('book', 'Book your nails', 'Pick a time that suits you — evenings included.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Gel nails, BIAB, sculpted sets and pedicures', seo_description='Gel overlays, BIAB, sculpted sets, fine-line nail art and signature pedicures.')

t.page('lashes', 'Lashes & brows', [
    sig(hero('arch', 'Lashes and brows, made to suit you.', 'Classic, hybrid and volume sets, lifts, tints and brow lamination, in a quiet private room.', ('Book lashes', '/booking'), ('Lash prices', '/prices'), [lashes, hb]),
        kicker='The lash room'),
    sig(priced(t, 'lashes', 'lash', 'Lashes', [
        ('Classic full set', 'Natural, one to one.', '1.5 hrs', 550),
        ('Hybrid full set', 'Classic mixed with volume.', '2 hrs', 680),
        ('Volume full set', 'Full and soft.', '2 hrs', 780),
        ('Infill (2–3 weeks)', 'Keep your set full.', '1 hr', 380),
        ('Lash lift & tint', 'Lasts six to eight weeks.', '1 hr', 450),
        ('Removal', 'Safe and gentle.', '20 min', 120),
    ]), layout='menu', kicker='Lashes', image=c2['src'], imageAlt=c2['alt']),
    priced(t, 'lashes', 'brow', 'Brows', [
        ('Brow shape (wax or thread)', 'Mapped to your features.', '20 min', 150),
        ('Brow tint & shape', 'Soft, natural colour.', '30 min', 220),
        ('Brow lamination', 'Includes tint and shape.', '45 min', 450),
    ]),
    steps('prep', 'Before your lash appointment', [
        ('Come without mascara', 'Clean lashes hold extensions best.'),
        ('Plan to relax', 'You’ll lie still with your eyes closed — many clients nap.'),
        ('Keep them dry for 24 hours', 'Then wash daily with the lash cleanser we give you.'),
    ]),
    sig(image_text('brows', 'Brows that frame your face', 'We map your brows to your features before we shape — so they grow back fuller and better, not thinner.', brows, side='left'),
        layout='overlap', kicker='Brows', image2=hb['src'], image2Alt=hb['alt']),
    sig(cta('book', 'Book your lashes', 'A R150 deposit secures full sets.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=detail['src'], imageAlt=detail['alt']),
], seo_title='Lash extensions, lash lifts and brows', seo_description='Classic, hybrid and volume lashes, lifts, tints and brow lamination.')

t.page('barber', 'Grooming', [
    sig(hero('arch', 'Sharp cuts, unhurried.', 'Fades, tapers and beard work by barbers who take pride in the details. Walk in, or book to skip the queue.', ('Book a cut', '/booking'), ('Grooming prices', '/prices'), [groom, fade]),
        kicker='The grooming bar'),
    sig(priced(t, 'barber', 'cuts', 'Cuts & beards', [
        ('Skin fade', 'With line-up.', '45 min', 200),
        ('Taper or scissor cut', 'Washed and styled.', '40 min', 180),
        ('Cut & beard', 'Fade plus beard shape, hot towel and line-up.', '1 hr', 260),
        ('Beard sculpt', 'Shape, line-up and oil.', '25 min', 120),
        ('Hot towel shave', 'Straight razor, hot towels, balm.', '40 min', 220),
        ('Junior cut (under 12)', 'Patient and quick.', '30 min', 140),
    ]), layout='menu', kicker='Grooming', image=beard['src'], imageAlt=beard['alt']),
    sig(image_text('beard', 'Beards, sorted', 'Shape, line-up, hot towel and oil — your beard leaves looking intentional. Ask about our monthly grooming membership for regulars.', c3, side='right'),
        layout='overlap', kicker='Beard work', image2=fade['src'], image2Alt=fade['alt']),
    sig(cta('book', 'Need a cut today?', 'Walk in, or book to skip the queue.', 'Book a cut', '/booking'),
        layout='photo', kicker='Walk-ins welcome', image=groom['src'], imageAlt=groom['alt']),
], seo_title='Barber — fades, tapers and beards', seo_description='Skin fades, cut and beard, hot towel shaves. Walk-ins welcome.')

t.page('prices', 'The menu', [
    sig(hero('arch', 'The menu', 'Everything we do, in one place. Prices include VAT.', ('Book now', '/booking'), images=[menu_img, hb]), kicker='Prices'),
    sig(priced(t, 'prices', 'nails', 'Nails', [
        ('Gel overlay', 'Hands.', '45 min', 280), ('BIAB', 'Builder gel.', '1 hr', 380), ('Sculpted full set', 'Any shape.', '1–1.5 hrs', 420, True),
        ('Infill', 'Within three weeks.', '1 hr', 340), ('Pedicure with gel', 'Feet.', '1 hr', 380), ('Gel removal', 'Soak-off.', '20 min', 100)]),
        layout='menu', kicker='The nail bar', image=w1['src'], imageAlt=w1['alt']),
    sig(priced(t, 'prices', 'lashes', 'Lashes & brows', [
        ('Classic full set', 'One to one.', '1.5 hrs', 550), ('Hybrid full set', 'Mixed.', '2 hrs', 680), ('Volume full set', 'Full and soft.', '2 hrs', 780),
        ('Infill', 'Two to three weeks.', '1 hr', 380), ('Lash lift & tint', 'Six to eight weeks.', '1 hr', 450), ('Brow lamination', 'With tint.', '45 min', 450)]),
        layout='menu', kicker='The lash room', image=lashes['src'], imageAlt=lashes['alt']),
    sig(priced(t, 'prices', 'barber', 'Grooming', [
        ('Skin fade', 'With line-up.', '45 min', 200), ('Taper', 'Washed and styled.', '40 min', 180), ('Cut & beard', 'Hot towel.', '1 hr', 260), ('Hot towel shave', 'Straight razor.', '40 min', 220)]),
        layout='menu', kicker='The grooming bar', image=groom['src'], imageAlt=groom['alt']),
    sig(cta('book', 'Ready?', 'Book online in under a minute.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=art['src'], imageAlt=art['alt']),
], seo_title='Price list — nails, lashes, brows and grooming', seo_description='Every price at the studio, including VAT.')

t.page('team', 'The artists', [
    sig(hero('arch', 'Artists who love the details.', 'Nail artists, lash artists and barbers — all trained here, all on time.', ('Book with us', '/booking'), images=[studio, a1]), kicker='The team'),
    sig(crew(t, 'team', 'Meet the artists', 'Choose your artist when you book.', [
        ('Naledi Khumalo', 'Nail artist', 'Sculpted sets and fine-line art.', 'artist-1'),
        ('Jade Pillay', 'Lash artist', 'Volume sets that still look like you.', 'artist-2'),
        ('Kabelo Mokoena', 'Head barber', 'Skin fades and beard design.', 'artist-3'),
    ]), layout='portraits', kicker='The artists'),
    sig(features('standards', 'Our standards', [
        ('shield-check', 'Sterilised, every time', 'Tools sterilised between clients; files and buffers are single-use.'),
        ('clock', 'On time', 'Your artist is ready when you arrive — and we tell you how long your service takes.'),
        ('heart', 'Honest advice', 'If a set or a lash weight isn’t right for you, we’ll say so.'),
    ]), layout='numbered', kicker='The atelier rules'),
    sig(said(t, 'team', 'What clients say about the team', [
        ('Naledi’s art is next level. People stop me in the street to ask where I had my nails done.', 'Thando B.', 'Nail art', 5),
        ('Kabelo’s fades grow out cleaner than anywhere else I’ve been.', 'Lwazi M.', 'Grooming', 5),
    ]), layout='spotlight', kicker='Kind words'),
    sig(cta('book', 'Book your favourite', 'Choose your artist when you book.', 'Book now', '/booking'),
        layout='photo', kicker='Appointments', image=detail['src'], imageAlt=detail['alt']),
], seo_title='Our nail artists, lash artists and barbers', seo_description='Meet the artists behind every set, lash and cut.')

t.page('faqs', 'FAQs', [
    sig(hero('arch', 'Good to know.', 'Deposits, walk-ins, aftercare and more.', ('Book now', '/booking'), images=[art, hb]), kicker='Questions'),
    faq('faq', 'Common questions', faqs + [
        ('What payment do you accept?', 'Card, tap, cash, SnapScan and EFT.'),
        ('Do you sell gift vouchers?', 'Yes — any amount, sent by WhatsApp or email in a minute.'),
    ]),
    sig(cta('ask', 'Another question?', 'Message us on WhatsApp — we usually reply within the hour.', 'Book now', '/booking'),
        layout='photo', kicker='We’re here', image=acrylic['src'], imageAlt=acrylic['alt']),
], seo_title='FAQs — deposits, walk-ins and aftercare', seo_description='Deposits, walk-ins, gel and lash aftercare, payment and parking.')

t.page('booking', 'Book', [
    book('Book online', 'Choose your service, artist and time.'),
    reach(t, 'booking', 'Visit or message us', 'On the first floor, above the café, with a lift from the parking.', 'First floor, 19 Fredman Drive, Sandton', '071 000 0002'),
    open_hours(t, 'booking', week),
    directions('Find us', 'A short walk from the Sandton Gautrain station'),
], seo_title='Book nails, lashes or a cut', seo_description='Choose your service, artist and time online.', menu=False)
ba = lambda b, a, cap: {'before': b['src'], 'beforeAlt': b['alt'], 'after': a['src'], 'afterAlt': a['alt'], 'caption': cap}
t.sb('home', 'ba', items=[ba(c1, w1, 'Gel overlay with fine-line art'), ba(c2, lashes, 'Classic lash set')])
t.sb('home', 'hours', address='First floor, 19 Fredman Drive\nSandton')
t.sb('home', 'insta', linkLabel='Follow @atelier.nineteen on Instagram', linkHref='https://instagram.com/atelier.nineteen')
menu_items(t, [('Nails', 'nails'), ('Lashes & brows', 'lashes'), ('Grooming', 'barber'), ('Menu', 'prices'), ('Artists', 'team'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('The menu', 'prices'), ('Nails', 'nails'), ('Lashes & brows', 'lashes'), ('Grooming', 'barber'), ('Book', 'booking')])
t.write()

# ───────────────────────── Makeup & bridal — Signature (Sprint 43) ─────────────────────────
t = T('salon-beauty', 'beauty-makeup-bridal', 'Makeup & bridal beauty', 3,
      'Signature: a romantic, editorial bridal artistry site — full-screen bridal portraits, packages, a trial-to-wedding-day '
      'story and date enquiries.',
      '#1C1917', '#C2A27C', 'bold', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_text = 'Bridal, matric and event makeup — at your home, hotel or venue. Skin that looks like skin, from the first photo to the last dance.'
t.button = ('Check my date', '/contact')
t.sample('Nala Bridal Artistry', 'Umhlanga')
t.footer_contact = dict(address='Studio by appointment, Umhlanga Ridge, Durban', phone='031 000 0003', whatsapp='071 000 0003',
                        email='hello@nalabridal.co.za', instagram='nala.bridal', hours='Consultations Mon–Fri 09:00–17:00\nWeddings every day, by booking')
h = t.img('hero', 'A bride having her eye makeup applied before the ceremony', 'A bride having her makeup done on the morning (landscape, warm light)', 'african bride makeup applied', 'sparkles')
l1 = t.img('look-1', 'A bride in a beaded gown, softly lit', 'A bride in her finished look', 'african bride portrait gown', 'gem')
l2 = t.img('look-2', 'Soft glam with gold earrings', 'A soft glam makeup look, close-up', 'soft glam makeup black woman gold earrings', 'sparkles')
l3 = t.img('look-3', 'Evening glam with a deep lip', 'Matric dance or evening glam', 'evening glam makeup red lip', 'sparkles')
kit = t.img('kit', 'A case of professional makeup brushes', 'A professional makeup kit laid out', 'makeup artist kit brushes', 'palette')
party = t.img('party', 'A bride laughing with her bridesmaids', 'A bridal party getting ready together', 'bride bridesmaids', 'users')
shoot = t.img('shoot', 'Makeup being finished under a ring light', 'Makeup at a photo shoot', 'makeup artist photoshoot ring light', 'camera')
artist = t.img('artist', 'The makeup artist at work, in black and white', 'The makeup artist at work', 'makeup artist at work black and white', 'user')
prep = t.img('prep', 'Lipstick being applied to a bride', 'A finishing touch on a bride’s makeup', 'makeup artist applying lipstick bride', 'droplets')
trial = t.img('trial', 'A bride in a robe having her makeup done by the window', 'A bride-to-be having makeup done in natural light', 'bride robe makeup natural light', 'gem')
lesson = t.img('lesson', 'A one-on-one makeup lesson', 'A makeup lesson: client applying her own makeup with guidance', 'makeup lesson woman applying makeup mirror', 'graduation-cap')
menu_img = t.img('menu', 'A bride holding white roses against a dark wall', 'A tall bridal portrait for the packages', 'bride bouquet portrait dark', 'gem')
veil = t.img('veil', 'A bride under a pearl-dotted veil, in black and white', 'A black-and-white bridal portrait with a veil (landscape)', 'bride veil black and white portrait', 'gem')
cta_img = t.img('cta', 'A woman in gold earrings, softly lit', 'A warm beauty portrait for the booking band (landscape)', 'african woman beauty portrait earrings warm', 'heart')
bride2 = t.img('bride-2', 'A bride in a lace gown in a golden room', 'A second bride portrait', 'bride lace gown golden', 'gem')
pearls = t.img('pearls', 'Glam makeup with a pearl choker', 'Glam makeup close-up with jewellery', 'glam makeup pearls necklace', 'sparkles')
glow = t.img('glow', 'Glowing skin in warm light', 'A glowing-skin beauty portrait', 'glowing skin makeup portrait warm', 'sparkles')

bride_faq = [
    ('How far in advance should I book?', 'Six to twelve months for weekends in wedding season (September to April). Weekdays and winter are easier.'),
    ('Do I need a trial?', 'We recommend one — it’s included in every bridal package, four to eight weeks before the wedding.'),
    ('Do you travel?', 'Yes — travel within 30 km is included; beyond that it’s R7 per km. Destination weddings by quote.'),
    ('What products do you use?', 'Professional, long-wear brands with shades for every skin tone. Tell us about allergies and we’ll patch test.'),
    ('Do you do hair too?', 'We work with trusted bridal hairstylists and can book them alongside us.'),
    ('What’s the deposit?', '50% secures your date. The balance is due a week before the wedding.'),
]

t.page('home', 'Home', [
    promo('promo', 'Now booking 2027 weddings — a few spring Saturdays are still open.', 'Check my date', '/contact'),
    sig(hero('editorial', 'You, on your most beautiful day.',
             'Bridal, matric and event makeup that lasts from the first photo to the last dance — at your home, hotel or venue.',
             ('Check my date', '/contact'), ('View packages', '/packages'), [h],
             facts=('Trials included with bridal', 'Long-wear, photo-ready skin', 'We come to you')),
        kicker='Bridal & event makeup artistry'),
    statement('promise', 'The Nala philosophy', 'Makeup should make you feel more like yourself, not less — flawless on camera, comfortable all day, and right for every skin tone.',
              link=('Meet the artist', '/about')),
    sig(gallery('portfolio', 'Recent brides & looks', [l1, veil, l2, bride2, pearls, l3], intro='Real brides and clients, photographed on the day.'),
        layout='editorial', kicker='Portfolio'),
    marquee('ribbon', ['Bridal', 'Traditional weddings', 'Umembeso', 'Matric dance', 'Engagements', 'Shoots', 'Lessons']),
    cards(t, 'home', 'services', 'Services', 'Makeup for every big moment', [
        ('Bridal', 'Trials, wedding-day makeup and touch-ups that survive tears, hugs and dancing.', l1, 4200, '/bridal'),
        ('Matric dance', 'Glam that photographs beautifully, done at home before the car arrives.', l3, 1200, '/matric'),
        ('Events & shoots', 'Engagements, graduations, birthdays and brand shoots.', l2, 950, '/events'),
    ], intro='From your first trial to your last touch-up — at your home, hotel or venue.'),
    offers(t, 'home', 'packages', 'Most-loved packages', [
        ('Bridal glam', ['Trial session', 'Wedding-day makeup', 'Lashes included', 'Touch-up kit'], 4200, True, 'Check my date', '/contact'),
        ('Matric dance', ['Full glam at home', 'Lashes included', 'Set for 12+ hours'], 1200, False, 'Book', '/contact'),
        ('Event or shoot', ['Soft or full glam', 'Lashes included'], 950, False, 'Book', '/contact'),
    ], intro='Travel within 30 km included.'),
    sig(image_text('artist', 'Hello, I’m Nala', 'I’ve been doing makeup for nine years — more than 300 brides, countless matric dances and shoots for local brands. I specialise in skin that looks like skin: flawless on camera, comfortable all day, and right for every skin tone.\n\nOn your wedding morning I arrive early, set up by the window and keep the room calm — so the only thing you need to think about is the day ahead.', artist, side='left', button=('More about me', '/about')),
        layout='overlap', kicker='The artist', image2=prep['src'], image2Alt=prep['alt']),
    steps('how', 'From enquiry to “I do”', [
        ('Check your date', 'Send your date, venue and number of faces.'),
        ('Receive your quote', 'Within a day, with travel included.'),
        ('Secure it with 50%', 'Your date is reserved for you.'),
        ('Trial, then the day', 'We perfect your look, then I arrive early on the morning.'),
    ]),
    sig(said(t, 'home', 'Brides and clients', [
        ('I cried three times and my makeup didn’t move. Nala is worth every cent — and she made the morning the calmest part of the day.', 'Ayanda N.', 'Bride, December', 5),
        ('She made all eight bridesmaids look like themselves, just better — and finished early.', 'Zama K.', 'Bridal party', 5),
        ('My daughter felt like a star at her matric dance. It lasted all night.', 'Mrs Govender', 'Matric dance', 5),
    ]), layout='spotlight', kicker='Love notes'),
    before_after('The morning, and the moment', 'From a calm, hydrated base to a finish that lasts through every photo.', layout='side-by-side'),
    sig(gallery('insta', 'Fresh on our Instagram', [l2, pearls, veil, bride2, glow, l3]), layout='strip', kicker='@ nala.bridal', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions brides ask', bride_faq[:4]), layout='split', kicker='Questions', intro='Booking, trials, travel and products.', linkLabel='See all questions', linkHref='/faqs'),
    sig(cta('date', 'Is your date still free?', 'Wedding-season Saturdays go quickly — check yours now.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Bridal and matric dance makeup artist in Umhlanga', seo_description='Wedding, traditional, matric dance and event makeup at your home or venue. Trials, lashes and touch-up kits included.')

t.page('bridal', 'Bridal', [
    sig(hero('editorial', 'Bridal makeup that lasts all day.', 'From your trial to your last dance — calm, on time and camera-ready.', ('Check my date', '/contact'), ('Bridal packages', '/packages'), [veil],
             facts=('Trial included', 'Lashes & touch-up kit', 'Two-look weddings')), kicker='Bridal'),
    offers(t, 'bridal', 'packages', 'Bridal packages', [
        ('Bride', ['Trial session', 'Wedding-day makeup', 'Lashes', 'Touch-up kit'], 4200, True, 'Check my date', '/contact'),
        ('Bride + 3', ['Bride package', 'Makeup for three bridesmaids or moms', 'Lashes for all'], 6900, False, 'Check my date', '/contact'),
        ('Two-look wedding', ['Ceremony and reception looks', 'A second artist on request'], 5600, False, 'Check my date', '/contact'),
    ]),
    steps('timeline', 'Your wedding-morning timeline', [
        ('Three hours before', 'I arrive and set up by natural light.'),
        ('Bridal party first', 'Each face takes about 45 minutes.'),
        ('The bride last', 'So your look is the freshest for photos.'),
        ('Touch-up kit', 'Powder and lipstick for the reception.'),
    ]),
    sig(image_text('trial', 'Your trial: no surprises on the day', 'Your trial takes about two hours, ideally four to eight weeks before the wedding. Bring photos of looks you love, your dress neckline and colours, and wear a light top.\n\nWe try two options, photograph them in daylight and flash, and write down every product — so the morning itself is calm.', trial, side='left'),
        layout='overlap', kicker='The trial', image2=l2['src'], image2Alt=l2['alt']),
    sig(image_text('prep', 'It begins with skin', 'Makeup lasts when skin is prepared. Two weeks before, avoid new facials or strong peels. On the morning I cleanse, hydrate and prime for your skin type — mattifying for oily skin, a hydrating base for dry — so your foundation sits beautifully for twelve hours or more.', glow, side='right'),
        layout='overlap', kicker='Skin first', image2=prep['src'], image2Alt=prep['alt']),
    sig(image_text('party', 'Your bridal party, taken care of', 'Moms, bridesmaids and flower girls — each gets a look that suits her and belongs to your wedding.', party, side='left'),
        layout='overlap', kicker='Bridal party', image2=bride2['src'], image2Alt=bride2['alt']),
    sig(cta('date', 'Let’s plan your look', 'Send your date and venue for a quote.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=l1['src'], imageAlt=l1['alt']),
], seo_title='Bridal makeup packages', seo_description='Bridal makeup with trial, lashes and touch-up kit. Bridal party and two-look packages.')

t.page('matric', 'Matric dance', [
    sig(hero('arch', 'Matric dance glam.', 'A full glam look at home, finished in time for photos with the family.', ('Book matric makeup', '/contact'), images=[l3, pearls]), kicker='Matric dance'),
    sig(priced(t, 'matric', 'prices', 'Matric dance prices', [
        ('Full glam at home', 'Lashes included.', '1.5 hrs', 1200),
        ('Glam + mom', 'Two faces, one visit.', '2.5 hrs', 2000),
        ('Group (three or more)', 'Per face, at one home.', '1 hr', 950),
    ]), layout='menu', kicker='Prices', image=pearls['src'], imageAlt=pearls['alt']),
    faq('faq', 'Matric dance questions', [
        ('When should we book?', 'As soon as the school confirms the date — dances cluster in the same few weeks.'),
        ('Can she bring a look she likes?', 'Yes! Send photos and we’ll adapt it to her face and skin.'),
        ('Will it last all night?', 'Yes — we prime, set and use long-wear products.'),
    ]),
    sig(cta('book', 'Book her glam', 'Send the date, address and the time she needs to be ready.', 'Book', '/contact'),
        layout='photo', kicker='Matric dance', image=pearls['src'], imageAlt=pearls['alt']),
], seo_title='Matric dance makeup at home', seo_description='Full glam for matric dances, at home, with lashes and long-wear setting.')

t.page('events', 'Events & shoots', [
    sig(hero('arch', 'Makeup for events and shoots.', 'Engagements, graduations, birthdays, music videos and brand shoots.', ('Ask for a quote', '/contact'), images=[shoot, l2]), kicker='Events & shoots'),
    sig(priced(t, 'events', 'prices', 'Prices', [
        ('Soft glam', 'Lashes included.', '1 hr', 850),
        ('Full glam', 'Lashes included.', '1.25 hrs', 950),
        ('On-set artist — half day', 'Up to four hours of touch-ups.', '4 hrs', 3200),
        ('On-set artist — full day', 'Up to eight hours.', '8 hrs', 5800),
        ('Makeup lesson', 'One-on-one, with your own kit.', '2 hrs', 1500),
    ]), layout='menu', kicker='Prices', image=shoot['src'], imageAlt=shoot['alt']),
    sig(image_text('lesson', 'Learn your everyday look', 'A two-hour lesson with your own makeup bag. We clear out what doesn’t suit you, then you practise a five-minute day look and an evening look while I guide you. You leave with a written face chart and a short shopping list.', lesson, side='left'),
        layout='overlap', kicker='Lessons', image2=kit['src'], image2Alt=kit['alt']),
    sig(cta('quote', 'Planning a shoot?', 'Tell us the date, location and number of faces.', 'Ask for a quote', '/contact'),
        layout='photo', kicker='Enquiries', image=l2['src'], imageAlt=l2['alt']),
], seo_title='Event and photo-shoot makeup', seo_description='Soft and full glam for events, on-set artists for shoots, and one-on-one makeup lessons.')

t.page('packages', 'Packages', [
    sig(hero('arch', 'Packages & prices.', 'Clear prices, with travel within 30 km included.', ('Check my date', '/contact'), images=[menu_img, l2]), kicker='Packages'),
    offers(t, 'packages', 'all', 'All packages', [
        ('Bride', ['Trial', 'Wedding-day makeup', 'Lashes', 'Touch-up kit'], 4200, True, 'Check my date', '/contact'),
        ('Bride + 3', ['Bride package', 'Three extra faces'], 6900, False, 'Check my date', '/contact'),
        ('Matric dance', ['Full glam at home', 'Lashes'], 1200, False, 'Book', '/contact'),
        ('Event glam', ['Soft or full glam', 'Lashes'], 950, False, 'Book', '/contact'),
    ]),
    text('terms', 'Booking terms', '50% secures your date and is non-refundable within 30 days of the event. Travel beyond 30 km is R7 per km. Starts before 06:00 add R400.'),
    sig(cta('date', 'Ready to book?', 'Check your date now.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=menu_img['src'], imageAlt=menu_img['alt']),
], seo_title='Bridal and event makeup packages', seo_description='Bridal, bridal party, matric dance and event packages with clear prices.')

t.page('portfolio', 'Portfolio', [
    sig(hero('editorial', 'The portfolio.', 'Real brides and clients, photographed on the day.', ('Check my date', '/contact'), images=[bride2]), kicker='Our work'),
    sig(gallery('all', 'Bridal, matric and editorial', [l1, veil, l2, bride2, pearls, l3, party, trial, glow, menu_img, shoot, prep], intro='Every face here was done by our team.'),
        layout='editorial', kicker='Portfolio'),
    sig(cta('date', 'Love what you see?', 'Let’s create your look.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=glow['src'], imageAlt=glow['alt']),
], seo_title='Portfolio — bridal, matric and editorial makeup', seo_description='Bridal, traditional wedding, matric dance and editorial makeup by our team.')

t.page('about', 'About', [
    sig(hero('arch', 'Meet Nala.', 'Makeup artist, calm presence on wedding mornings, lover of glowing skin.', ('Check my date', '/contact'), images=[artist, glow]), kicker='About'),
    sig(image_text('story', 'My story', 'I started doing makeup for friends at varsity and never stopped. After training in Johannesburg I came home to KwaZulu-Natal, and today I work with brides, families and brands from Umhlanga to the Midlands.\n\nI believe makeup should make you feel like yourself on your best day — never like someone else.', trial, side='left'),
        layout='overlap', kicker='Since 2016', image2=l1['src'], image2Alt=l1['alt']),
    sig(features('values', 'What you can expect', [
        ('clock', 'Always early', 'I arrive with time to spare, so your morning stays calm.'),
        ('shield-check', 'Spotless hygiene', 'Clean brushes and disposable applicators for every face.'),
        ('sparkles', 'Every skin tone', 'Shades and techniques for every complexion.'),
    ]), layout='numbered', kicker='The promise'),
    sig(said(t, 'about', 'Kind words', [
        ('Nala made the morning of my wedding the calmest part of the day.', 'Nokuthula S.', 'Bride', 5),
    ]), layout='spotlight', kicker='Love notes'),
    sig(cta('date', 'Let’s talk about your day', 'I’d love to hear your plans.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=bride2['src'], imageAlt=bride2['alt']),
], seo_title='About Nala, bridal makeup artist', seo_description='Nine years of bridal, matric and editorial makeup across KwaZulu-Natal.')

t.page('faqs', 'FAQs', [
    sig(hero('arch', 'Good to know.', 'Booking, trials, travel and products.', ('Check my date', '/contact'), images=[veil, pearls]), kicker='Questions'),
    faq('faq', 'FAQs', bride_faq + [
        ('Do you include lashes?', 'Strip lashes are included in every package; individual lashes on request.'),
        ('Can you work with sensitive skin?', 'Yes. Tell us about allergies and we’ll patch test at your trial.'),
    ]),
    sig(cta('date', 'Check your date', 'Weekends book up early.', 'Check my date', '/contact'),
        layout='photo', kicker='Enquiries', image=veil['src'], imageAlt=veil['alt']),
], seo_title='FAQs — booking, trials, travel and products', seo_description='Answers about booking, bridal trials, travel and products.')

t.page('contact', 'Check my date', [
    quote('Check my date', 'Tell us about your event and we’ll reply within a day with a quote.', ['Bridal', 'Bridal party', 'Traditional wedding', 'Matric dance', 'Event or shoot', 'Makeup lesson'],
          questions=[('Event date', 'date', [], True), ('Venue or area', 'text', [], True), ('Number of faces', 'number', [], True)], details='Anything else we should know?', submit='Check my date'),
    reach(t, 'contact', 'Or message us', 'WhatsApp is quickest.', 'Studio by appointment, Umhlanga Ridge, Durban', '071 000 0003'),
], seo_title='Check your date', seo_description='Send your date, venue and number of faces for a quote within a day.', menu=False)
t.sb('home', 'ba', items=[ba(trial, l1, 'Bridal: from skin prep to the ceremony'), ba(prep, l2, 'Soft glam, finished')])
t.sb('home', 'insta', linkLabel='Follow @nala.bridal on Instagram', linkHref='https://instagram.com/nala.bridal')
menu_items(t, [('Bridal', 'bridal'), ('Matric', 'matric'), ('Events & shoots', 'events'), ('Packages', 'packages'), ('Portfolio', 'portfolio'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Bridal', 'bridal'), ('Packages', 'packages'), ('Portfolio', 'portfolio'), ('Check my date', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
