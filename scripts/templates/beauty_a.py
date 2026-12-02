"""Sprint 41 — Beauty & wellness, part A: hair & braids salon, nails/lashes/barber studio, makeup & bridal.
Run: python3 scripts/templates/beauty_a.py (writes the designs, their photo places and stand-ins)."""
from lib import *

WEEK_SALON = [('08:00', '18:00')] * 5 + [('07:00', '17:00'), ('09:00', '14:00')]

# ───────────────────────── Hair & braids salon ─────────────────────────
t = T('salon-beauty', 'salon-hair-braids', 'Hair & braids salon', 1,
      'Warm and photo-led, made for braids, natural hair and colour: prices, styles, stylists and online booking.',
      '#9D174D', '#D97706', 'classic', 'soft')
t.button = ('Book now', '/booking')
t.sample('Glow Braids Studio', 'Soweto')
hero_img = t.img('hero', 'A stylist braiding a client’s hair', 'A stylist braiding a client’s hair in a warm salon', 'black hairstylist braiding hair salon', 'scissors')
story = t.img('story', 'Braids being finished with care', 'A client’s braids being finished', 'braids salon finishing', 'heart')
w1 = t.img('work-1', 'Long knotless braids', 'Finished knotless braids', 'knotless braids', 'sparkles')
w2 = t.img('work-2', 'Neat cornrows', 'Finished cornrows / stitch braids', 'cornrows braids', 'sparkles')
w3 = t.img('work-3', 'Healthy natural hair', 'Healthy natural hair, styled', 'natural afro hair woman', 'sparkles')
locs = t.img('locs', 'Freshly retwisted locs', 'Locs being retwisted or styled', 'locs hairstyle retwist', 'sparkles')
colour = t.img('colour', 'A colour being applied', 'Hair colour being applied in the salon', 'hair colour salon black woman', 'palette')
wig = t.img('wig', 'A wig being styled on a client', 'A wig install or styled wig', 'wig install salon', 'sparkles')
kids = t.img('kids', 'A child with neat braids', 'A child with neat braids or cornrows', 'child braids hairstyle', 'smile')
bride = t.img('bride', 'A bride with an elegant updo', 'A bride with an elegant natural-hair updo', 'african bride hairstyle', 'gem')
inside = t.img('inside', 'Inside the salon', 'The salon interior: chairs, mirrors, products', 'hair salon interior', 'store')

home_faq = [
    ('Do I need to pay a deposit?', 'Yes — a R100 deposit secures your booking and comes off your total. It’s refunded if you cancel at least 24 hours before.'),
    ('Is hair included in the price?', 'Our braid prices include standard braiding hair in the colours on our list. Bring your own hair if you prefer — let us know when you book.'),
    ('How long do knotless braids take?', 'Medium knotless at mid-back length take about 5–6 hours. Smaller sizes and longer lengths take longer — the time is shown on each service.'),
    ('Can I come with my hair unwashed?', 'Please come with hair washed, detangled and blow-dried, or add a wash and blow-dry when you book.'),
    ('Do you do children’s hair?', 'Yes, from age 4, with shorter styles that are kind to young edges. Weekday afternoons are quietest.'),
    ('What if I’m running late?', 'Message us on WhatsApp. More than 20 minutes late, we may need to shorten the style or move your booking.'),
]

t.page('home', 'Home', [
    hero('photo', 'Braids, colour and care that last',
         'Knotless braids, natural hair care and colour, done by stylists who take their time with you.',
         ('Book an appointment', '/booking'), ('See prices', '/services'), [hero_img],
         facts=('Deposit R100, off your total', 'Hair included on braids', 'Open Saturdays from 07:00')),
    facts_bar('numbers', 'Loved in the neighbourhood', [('4.9★', 'from 380 clients'), ('9 years', 'braiding'), ('6', 'stylists'), ('7 days', 'a week')]),
    features('why', 'Why clients come back', [
        ('heart', 'Gentle on your hair', 'No pulling at the edges. We choose the right tension and size for your hairline.'),
        ('clock', 'On time, every time', 'Your stylist is ready when you arrive, and we tell you upfront how long your style takes.'),
        ('sparkles', 'Neat to the last braid', 'Even parts, sealed ends and a final check before you leave.'),
        ('message-circle', 'Booking on WhatsApp', 'Questions, photos of the look you want, reminders — all in one chat.'),
        ('shield-check', 'Spotless studio', 'Clean tools, fresh towels and sanitised stations for every client.'),
        ('wallet', 'Clear prices', 'Hair included on braids, and the price you see is the price you pay.'),
    ], intro='The things our regulars tell their friends.'),
    priced(t, 'home', 'popular', 'Most-booked styles', [
        ('Knotless braids — medium, mid-back', 'Hair included. Neat parts, light at the root.', '5–6 hrs', 650),
        ('Cornrows / stitch braids', '6–10 straight-back or freestyle.', '1.5–2 hrs', 250),
        ('Locs retwist', 'Wash, retwist and style.', '2 hrs', 350),
        ('Silk press', 'Wash, deep condition, press and trim.', '2 hrs', 450),
        ('Wig install — frontal', 'Bleached knots, plucked, laid and styled.', '2 hrs', 550),
        ('Kids’ cornrows', 'Ages 4–12, with beads if you like.', '1 hr', 180),
    ], intro='Full price list on our services page.', note='Prices from. Longer lengths and smaller sizes cost more.'),
    image_text('story', 'A salon that feels like home', 'Glow Braids Studio started in a back room with two chairs and a lot of patience. Today six stylists work from our studio near Maponya Mall — and we still treat every head of hair like it belongs to family.\n\nWe’ll tell you honestly which style suits your hair, how long it will last and how to look after it.', story, button=('Meet the stylists', '/about')),
    steps('how', 'Booking takes a minute', [
        ('Choose your style', 'Pick a service and see its time and price straight away.'),
        ('Pay the R100 deposit', 'It secures your slot and comes off your total.'),
        ('Get a reminder', 'We remind you on WhatsApp the day before, with what to bring.'),
        ('Walk out glowing', 'Pay the balance by card, cash or EFT when you’re done.'),
    ]),
    gallery('work', 'Fresh from the chair', [w1, w2, w3, locs, colour, wig], intro='Every photo is our own work.'),
    said(t, 'home', 'What our clients say', [
        ('My knotless lasted eight weeks and my edges are still happy. Lerato is a magician.', 'Nomsa M.', 'Knotless braids', 5),
        ('Booked on WhatsApp at 10pm, got a reminder, started on time. Finally a salon that respects my Saturday.', 'Palesa K.', 'Cornrows', 5),
        ('They talked me out of a style that would have damaged my hair. Honest people.', 'Zinhle D.', 'Silk press', 5),
    ]),
    promo('promo', 'Back-to-school special: kids’ cornrows R150 on weekdays in January.', 'Book a slot', '/booking'),
    faq('faq', 'Good to know before you book', home_faq[:4]),
    open_hours(t, 'home', WEEK_SALON),
    cta('book', 'Ready for your next look?', 'Book online in a minute, or send us a photo on WhatsApp and we’ll suggest a style.', 'Book now', '/booking'),
], seo_title='Braids, natural hair and colour in Soweto', seo_description='Knotless braids, cornrows, locs, silk press and colour. Book online with a R100 deposit.')

t.page('services', 'Services & prices', [
    hero('centered', 'Services & prices', 'Every price includes a consultation. Hair is included on braids unless you bring your own.', ('Book now', '/booking')),
    priced(t, 'services', 'braids', 'Braids', [
        ('Knotless braids — large', 'Hair included.', '4 hrs', 550),
        ('Knotless braids — medium', 'Hair included.', '5–6 hrs', 650),
        ('Knotless braids — small', 'Hair included.', '7–8 hrs', 850),
        ('Box braids — medium', 'Hair included.', '5 hrs', 600),
        ('Goddess / boho braids', 'Curly pieces left out for a soft finish.', '6 hrs', 800),
        ('Fulani braids', 'Cornrows at the front, braids at the back.', '4 hrs', 550),
        ('Cornrows — straight back', '6–10 rows.', '1.5 hrs', 250),
        ('Stitch braids / freestyle', 'Your design, drawn with clean parts.', '2–3 hrs', 380),
    ], note='Prices from, for mid-back length. Add R100 for waist length.'),
    priced(t, 'services', 'natural', 'Natural hair', [
        ('Wash & deep condition', 'Steam treatment for dry or damaged hair.', '1 hr', 220),
        ('Twist-out or braid-out', 'Defined, set and styled.', '1.5 hrs', 280),
        ('Silk press', 'Wash, condition, press and trim.', '2 hrs', 450),
        ('Trim / shape', 'Dusting or a shaped cut.', '45 min', 150),
        ('Locs — starter', 'Comb coils or two-strand twists.', '3 hrs', 650),
        ('Locs — retwist & style', 'Wash, retwist and style.', '2 hrs', 350),
    ]),
    priced(t, 'services', 'colour', 'Colour', [
        ('Full colour', 'One colour, root to tip.', '2 hrs', 650),
        ('Highlights / balayage', 'Lightened with bond protection.', '3 hrs', 950),
        ('Toner & gloss', 'Shine and tone refresh.', '45 min', 280),
    ], note='We do a strand test first for lightening.'),
    priced(t, 'services', 'wigs', 'Wigs & installs', [
        ('Frontal install', 'Bleached knots, plucked and laid.', '2 hrs', 550),
        ('Closure install', 'Glueless or glued.', '1.5 hrs', 400),
        ('Wig revamp', 'Wash, condition and restyle your wig.', '1.5 hrs', 300),
        ('Custom wig making', 'Made on your measurements.', '2 days', 900),
    ]),
    priced(t, 'services', 'kids', 'Kids (4–12)', [
        ('Kids’ cornrows', 'With beads if you like.', '1 hr', 180),
        ('Kids’ knotless — short', 'Shoulder length, hair included.', '3 hrs', 380),
        ('Kids’ wash & style', 'Gentle detangle and puffs.', '45 min', 150),
    ]),
    cta('book', 'Found your style?', 'Book online, or WhatsApp us a photo of the look you love.', 'Book now', '/booking'),
], seo_title='Prices — braids, natural hair, colour and wigs', seo_description='Full price list: knotless braids from R550, cornrows from R250, silk press R450, frontal installs R550.')

t.page('braids', 'Braids & locs', [
    hero('split', 'Braids that look good for weeks', 'Knotless, box, Fulani, goddess and stitch braids — sized for your hairline and installed without tension.', ('Book braids', '/booking'), ('See prices', '/services'), [w1]),
    features('styles', 'Our signature styles', [
        ('sparkles', 'Knotless braids', 'Start with your own hair at the root, so they lie flat and feel light from day one.'),
        ('sparkles', 'Box braids', 'Classic, full and long-lasting. Every size from jumbo to micro.'),
        ('sparkles', 'Fulani & tribal', 'Cornrows at the front, braids at the back, with beads and cuffs.'),
        ('sparkles', 'Goddess / boho', 'Braids with soft curly pieces for a romantic finish.'),
        ('sparkles', 'Stitch braids', 'Sharp straight-back or freestyle designs, drawn with clean parts.'),
        ('sparkles', 'Locs', 'Starter locs, retwists and styling, from neat updos to barrel twists.'),
    ]),
    image_text('size', 'Which size should I choose?', 'Large braids are quickest and lightest. Medium is our most popular — neat, versatile and easy to style up. Small braids take longest and last longest.\n\nNot sure? Send a photo of your hair and the look you like on WhatsApp, and your stylist will advise before you book.', locs, side='left', button=('Ask on WhatsApp', '/booking')),
    steps('aftercare', 'Make your braids last', [
        ('Sleep in silk', 'A satin bonnet or pillowcase stops frizz and keeps your parts neat.'),
        ('Moisturise the scalp', 'A light oil or braid spray every two to three days — never heavy grease.'),
        ('Wash gently', 'Dilute shampoo, focus on the scalp, and let them dry fully.'),
        ('Take them out on time', '6–8 weeks for knotless, up to 8 for box braids. Longer can strain your edges.'),
    ], intro='Our stylists show you how before you leave.'),
    gallery('looks', 'Braids by our team', [w1, w2, kids, locs], intro='Every photo is our own work.'),
    faq('faq', 'Braids questions', [
        ('Is braiding hair included?', 'Yes, standard braiding hair in black, 1B, 2, 4, 30 and 613 is included. Other colours cost R60 a pack extra.'),
        ('Will braids damage my edges?', 'Not when they’re done right. We leave your edges out, choose the right size, and never braid too tight.'),
        ('Can I wash my braids?', 'Yes — gently, with diluted shampoo. Dry them fully to avoid odour.'),
    ]),
    cta('book', 'Book your braids', 'Choose your size and length online and pay the R100 deposit.', 'Book now', '/booking'),
], seo_title='Knotless braids, box braids, Fulani and locs in Soweto', seo_description='Neat, tension-free braids and locs. Hair included. Book online with a R100 deposit.')

t.page('natural-hair', 'Natural hair & colour', [
    hero('split', 'Healthy natural hair, beautifully styled', 'Wash days, treatments, silk presses and colour that protect your curls.', ('Book a treatment', '/booking'), ('Natural hair prices', '/services'), [w3]),
    features('care', 'What we do for natural hair', [
        ('droplets', 'Deep treatments', 'Steam and protein or moisture treatments, chosen after we look at your hair.'),
        ('wind', 'Silk press', 'Bone-straight shine with heat protection, and curls that bounce back after wash day.'),
        ('scissors', 'Trims & shaping', 'A healthy dusting or a full shape to suit your curl pattern.'),
        ('palette', 'Colour & highlights', 'Bond-protected colour, strand-tested first.'),
        ('sprout', 'Healthy-hair plans', 'A routine for home, and a visit plan to grow length.'),
        ('baby', 'Kids’ natural hair', 'Gentle detangling and cute protective styles.'),
    ]),
    image_text('colour', 'Colour without the damage', 'We use bond protection on every lightening service and always do a strand test first. If your hair isn’t ready for the colour you want, we’ll tell you — and plan how to get there safely over a few visits.', colour, button=('Book a colour consult', '/booking')),
    priced(t, 'natural-hair', 'prices', 'Popular natural hair services', [
        ('Wash & deep condition', 'Steam treatment.', '1 hr', 220),
        ('Silk press', 'Wash, condition, press and trim.', '2 hrs', 450),
        ('Full colour', 'One colour, root to tip.', '2 hrs', 650),
        ('Highlights / balayage', 'Bond protection included.', '3 hrs', 950),
    ]),
    cta('book', 'Your hair, at its healthiest', 'Book a treatment or a free 15-minute consultation.', 'Book now', '/booking'),
], seo_title='Natural hair care, silk press and colour', seo_description='Treatments, silk press, trims and bond-protected colour for natural hair.')

t.page('gallery', 'Gallery', [
    hero('centered', 'Our work', 'Real clients, real styles — all done in our studio.', ('Book this look', '/booking')),
    gallery('all', 'Braids, locs, colour and more', [w1, w2, w3, locs, colour, wig, kids, bride, inside]),
    cta('book', 'Seen a style you love?', 'Screenshot it and send it to us on WhatsApp — we’ll tell you the time and price.', 'Book now', '/booking'),
])

t.page('about', 'About & stylists', [
    hero('split', 'Meet the hands behind the hair', 'Six stylists, nine years and thousands of happy heads of hair.', ('Book with us', '/booking'), images=[inside]),
    image_text('story', 'Our story', 'Glow Braids Studio began in 2017 with two chairs and one rule: never rush a client. We’ve grown to a bright studio with six stylists, but the rule hasn’t changed.\n\nWe train every stylist in tension-free braiding and natural hair care, and we keep learning — new styles, safer colour, better aftercare.', story, side='left'),
    crew(t, 'about', 'Our stylists', 'Book with a favourite, or let us match you.', [
        ('Lerato Mokoena', 'Founder & senior stylist', 'Knotless and goddess braids. Nine years behind the chair.', ''),
        ('Ayanda Zulu', 'Natural hair specialist', 'Silk presses, treatments and trims.', ''),
        ('Palesa Nkosi', 'Colourist', 'Balayage and bold colour, always strand-tested.', ''),
        ('Thuli Dlamini', 'Braider', 'Fulani, stitch braids and kids’ styles.', ''),
    ]),
    features('promise', 'Our promise', [
        ('shield-check', 'Hygiene first', 'Clean tools and fresh towels for every client.'),
        ('heart', 'Honest advice', 'We tell you what will work for your hair, even if it’s a smaller booking.'),
        ('clock', 'Respect for your time', 'Clear times, reminders and an on-time start.'),
    ]),
    said(t, 'about', 'Kind words', [
        ('The best salon experience in Soweto. Clean, friendly and they actually finish on time.', 'Mpho S.', 'Regular since 2019', 5),
        ('Ayanda saved my hair after a bad relaxer. I trust her completely.', 'Kgomotso R.', 'Natural hair', 5),
    ]),
    cta('book', 'Come and meet us', 'Book online or pop in for a free consultation.', 'Book now', '/booking'),
], seo_title='About Glow Braids Studio and our stylists', seo_description='Six stylists trained in tension-free braiding and natural hair care.')

t.page('bridal', 'Bridal & events', [
    hero('split', 'Wedding hair, done calmly', 'Bridal updos, braided crowns and styling for your bridal party — in the studio or at your venue.', ('Ask about your date', '/booking'), images=[bride]),
    offers(t, 'bridal', 'packages', 'Bridal packages', [
        ('Bride', ['Trial styling session', 'Wedding-day styling', 'Pins, flowers or accessories fitted'], 1800, False, 'Enquire', '/booking'),
        ('Bride & party', ['Bride package', 'Styling for up to 4 bridesmaids', 'A stylist at your venue'], 3800, True, 'Enquire', '/booking'),
        ('Mother of the bride', ['Consultation', 'Elegant updo or set', 'Touch-up kit'], 650, False, 'Enquire', '/booking'),
    ], intro='Travel within 20 km included.'),
    steps('plan', 'How we plan your wedding hair', [
        ('Tell us your date', 'We hold it for 48 hours while you decide.'),
        ('Book a trial', 'We try your look a few weeks before, and adjust.'),
        ('Pay 50% to confirm', 'Your stylist is booked for your day.'),
        ('Relax on the day', 'We arrive early with everything we need.'),
    ]),
    cta('enquire', 'Getting married?', 'Tell us your date and venue and we’ll send a quote.', 'Ask about your date', '/booking'),
], seo_title='Bridal hair and wedding styling', seo_description='Bridal updos, braided crowns and bridal party styling, at our studio or your venue.')

t.page('faqs', 'FAQs', [
    hero('centered', 'Questions we’re asked every week', 'Deposits, hair, timing, children and more.', ('Book now', '/booking')),
    faq('faq', 'Bookings & deposits', home_faq + [
        ('Can I change my booking?', 'Yes — reschedule free up to 24 hours before. Your deposit moves with you.'),
        ('Do you take card?', 'Card, cash, SnapScan and EFT.'),
        ('Is there parking?', 'Yes, free parking right outside the studio.'),
    ]),
    cta('ask', 'Still wondering?', 'Ask us on WhatsApp — we usually reply within the hour.', 'Contact us', '/booking'),
], seo_title='FAQs — deposits, braiding hair, timing and kids', seo_description='Answers about deposits, braiding hair, how long styles take, and children’s hair.')

t.page('booking', 'Book', [
    book('Book your appointment', 'Choose your service and a time. A R100 deposit secures it.'),
    reach(t, 'booking', 'Prefer to chat?', 'WhatsApp us a photo of the style you want and we’ll suggest a time.', 'Shop 14, Chris Hani Rd, Soweto', '071 000 0001'),
    open_hours(t, 'booking', WEEK_SALON),
    directions('Find us', 'Opposite the taxi rank, next to the pharmacy'),
], seo_title='Book a braids or hair appointment', seo_description='Book online in a minute with a R100 deposit, or WhatsApp us.', menu=False)
menu_items(t, [('Services', [('Services & prices', 'services'), ('Braids & locs', 'braids'), ('Natural hair & colour', 'natural-hair'), ('Bridal & events', 'bridal')]),
               ('Gallery', 'gallery'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Services & prices', 'services'), ('Braids & locs', 'braids'), ('Gallery', 'gallery'), ('Book', 'booking')])
t.write()

# ───────────────────────── Nails, lashes & barbers ─────────────────────────
t = T('salon-beauty', 'salon-nails-lashes-barbers', 'Nails, lashes & barbers', 2,
      'Bold and modern, for nail bars, lash studios and barbershops: services, prices, the team and online booking.',
      '#18181B', '#DB2777', 'bold', 'square')
t.button = ('Book now', '/booking')
t.sample('Polish & Fade Studio', 'Rosebank')
c1 = t.img('collage-1', 'A gel manicure being painted', 'Nails being painted at the nail bar', 'manicure gel nails salon', 'sparkles')
c2 = t.img('collage-2', 'Lash extensions being applied', 'Lash extensions being applied', 'eyelash extensions application', 'eye')
c3 = t.img('collage-3', 'A sharp fade at the barber bar', 'A barber finishing a fade', 'barber fade haircut', 'scissors')
studio = t.img('studio', 'Inside the studio', 'The studio: nail stations and barber chairs', 'nail salon interior modern', 'store')
w1 = t.img('work-1', 'Neat nail art', 'Finished nail art close-up', 'nail art close up', 'sparkles')
acrylic = t.img('acrylic', 'A full set of acrylics', 'A full set of acrylic or sculpted nails', 'acrylic nails set', 'sparkles')
pedi = t.img('pedi', 'A pedicure in progress', 'A pedicure in progress', 'pedicure spa feet', 'footprints')
lashes = t.img('lashes', 'Finished volume lashes', 'Finished lash extensions, close-up', 'eyelash extensions close up', 'eye')
brows = t.img('brows', 'Shaped and tinted brows', 'Brows being shaped or tinted', 'eyebrow shaping tint', 'eye')
beard = t.img('beard', 'A beard line-up', 'A barber lining up a beard', 'barber beard trim', 'scissors')

t.page('home', 'Home', [
    hero('collage', 'Nails, lashes and fades. One studio.', 'Gel, acrylics, lash extensions and sharp cuts — booked online, done on time.', ('Book now', '/booking'), ('Price list', '/prices'), [c1, c2, c3],
         facts=('Open late Thursday & Friday', 'Walk-ins for barber cuts', 'Card, cash & SnapScan')),
    facts_bar('numbers', '', [('4.8★', '520 reviews'), ('12', 'nail & lash artists'), ('3', 'barbers'), ('Until 20:00', 'Thu & Fri')]),
    features('menu', 'What we do', [
        ('sparkles', 'Nails', 'Gel overlays, acrylics, BIAB, nail art and pedicures.'),
        ('eye', 'Lashes & brows', 'Classic, hybrid and volume lashes, lifts, tints and brow lamination.'),
        ('scissors', 'Barber bar', 'Fades, tapers, beard line-ups and hot towel shaves.'),
        ('gift', 'Gift vouchers', 'Any amount, sent by WhatsApp in a minute.'),
        ('footprints', 'Pedicures', 'Express, gel and luxury pedicures with a foot massage.'),
        ('users', 'Group bookings', 'Bridal parties, birthdays and girls’ days — book side-by-side stations.'),
    ]),
    priced(t, 'home', 'popular', 'Most booked', [
        ('Gel overlay — hands', 'Shaped, buffed, gel colour.', '45 min', 220),
        ('Acrylic full set — medium', 'Any shape, one colour.', '1.5 hrs', 380),
        ('Classic lashes — full set', 'One extension per natural lash.', '1.5 hrs', 450),
        ('Lash lift & tint', 'Lasts 6–8 weeks.', '1 hr', 380),
        ('Skin fade', 'With line-up.', '45 min', 150),
        ('Pedicure with gel', 'Soak, scrub, cuticles and gel.', '1 hr', 320),
    ], intro='See every service on our price list.'),
    image_text('studio', 'Made for your lunch break — or your night out', 'Twelve stations, no waiting around, and artists who keep to time. Book a quick gel fill at lunch or a full glam set before the weekend — the studio is open until 20:00 on Thursdays and Fridays.', studio, button=('See prices', '/prices')),
    gallery('work', 'Fresh sets this week', [w1, acrylic, lashes, brows, c3, pedi]),
    steps('how', 'Booked in three taps', [
        ('Pick a service and artist', 'Or choose “first available”.'),
        ('Choose a time', 'See real availability, including evenings.'),
        ('Get reminded', 'A WhatsApp reminder the day before.'),
    ]),
    said(t, 'home', 'Our clients', [
        ('My gel lasted three weeks without a single chip. I’m never going anywhere else.', 'Refilwe T.', 'Gel overlay', 5),
        ('Lashes were done in 90 minutes and look completely natural. Exactly what I asked for.', 'Megan V.', 'Classic lashes', 5),
        ('Cleanest fade in Rosebank and they’re open late. Easy.', 'Sipho N.', 'Skin fade', 5),
    ]),
    promo('promo', 'Midweek treat: 15% off pedicures every Tuesday and Wednesday.', 'Book a pedicure', '/booking'),
    faq('faq', 'Quick answers', [
        ('Do you take walk-ins?', 'For barber cuts, yes. Nails and lashes are by booking — same-day slots often open up, so check online.'),
        ('How long does gel last?', 'Two to three weeks. We remove it safely for you — never peel it off.'),
        ('Do lash extensions damage my lashes?', 'Not when they’re applied and removed properly. We match the weight to your natural lashes.'),
        ('Is there a deposit?', 'A R100 deposit secures lash and full-set bookings. It comes off your total.'),
    ]),
    cta('book', 'Your next set is a tap away', 'Book online now, or message us on WhatsApp.', 'Book now', '/booking'),
], seo_title='Nails, lashes and barber in Rosebank', seo_description='Gel, acrylics, lash extensions, brows and fades. Book online, open late Thursday and Friday.')

t.page('nails', 'Nails', [
    hero('split', 'Nails that last', 'Gel, BIAB, acrylics and art — shaped, buffed and finished properly.', ('Book nails', '/booking'), images=[acrylic]),
    priced(t, 'nails', 'hands', 'Hands', [
        ('Gel overlay', 'Shaped, buffed, gel colour.', '45 min', 220),
        ('BIAB (builder gel)', 'Strengthens natural nails.', '1 hr', 300),
        ('Acrylic full set — short', 'Any shape, one colour.', '1 hr', 320),
        ('Acrylic full set — medium/long', 'Any shape, one colour.', '1.5 hrs', 380),
        ('Acrylic fill', 'Within 3 weeks.', '1 hr', 260),
        ('Nail art', 'Per nail, from.', '5 min', 15, True),
        ('Gel removal', 'Safe soak-off.', '20 min', 80),
    ]),
    priced(t, 'nails', 'feet', 'Feet', [
        ('Express pedicure', 'Shape, cuticles, polish.', '30 min', 200),
        ('Pedicure with gel', 'Soak, scrub, cuticles and gel.', '1 hr', 320),
        ('Luxury pedicure', 'Mask, massage and gel.', '1.25 hrs', 420),
    ]),
    image_text('care', 'Healthy nails underneath', 'We never drill into your natural nail, and we remove gel and acrylics by soaking — so your nails stay strong set after set.', pedi, side='left'),
    gallery('art', 'Nail art from our team', [w1, acrylic, c1, pedi]),
    cta('book', 'Book your nails', 'Pick a time that suits you — evenings included.', 'Book now', '/booking'),
], seo_title='Gel nails, acrylics, BIAB and pedicures', seo_description='Gel overlays from R220, acrylic sets from R320, pedicures and nail art.')

t.page('lashes', 'Lashes & brows', [
    hero('split', 'Lashes and brows, made to suit you', 'Classic, hybrid and volume sets, lifts, tints and brow lamination.', ('Book lashes', '/booking'), images=[lashes]),
    priced(t, 'lashes', 'lash', 'Lashes', [
        ('Classic full set', 'Natural, one-to-one.', '1.5 hrs', 450),
        ('Hybrid full set', 'Classic mixed with volume.', '2 hrs', 550),
        ('Volume full set', 'Full and fluffy.', '2 hrs', 650),
        ('Infill (2–3 weeks)', 'Keep your set full.', '1 hr', 300),
        ('Lash lift & tint', 'Lasts 6–8 weeks.', '1 hr', 380),
        ('Removal', 'Safe and gentle.', '20 min', 100),
    ]),
    priced(t, 'lashes', 'brow', 'Brows', [
        ('Brow shape (wax or thread)', '', '20 min', 120),
        ('Brow tint & shape', '', '30 min', 180),
        ('Brow lamination', 'Includes tint and shape.', '45 min', 380),
    ]),
    steps('prep', 'Before your lash appointment', [
        ('Come without mascara', 'Clean lashes hold extensions best.'),
        ('Skip caffeine', 'You’ll be lying still with your eyes closed — relax.'),
        ('Keep them dry for 24 hours', 'Then wash daily with lash cleanser.'),
    ]),
    image_text('brows', 'Brows that frame your face', 'We map your brows to your features before we shape — so they grow back better, not thinner.', brows, side='left'),
    cta('book', 'Book your lashes', 'A R100 deposit secures full sets.', 'Book now', '/booking'),
], seo_title='Lash extensions, lash lifts and brows', seo_description='Classic, hybrid and volume lashes, lifts, tints and brow lamination.')

t.page('barber', 'Barber bar', [
    hero('split', 'Sharp cuts, no waiting', 'Fades, tapers and beard work by barbers who take pride in the details. Walk in or book.', ('Book a cut', '/booking'), images=[c3]),
    priced(t, 'barber', 'cuts', 'Cuts & beards', [
        ('Skin fade', 'With line-up.', '45 min', 150),
        ('Taper / normal cut', '', '30 min', 120),
        ('Cut & beard', 'Fade plus beard shape and line-up.', '1 hr', 200),
        ('Beard line-up', '', '20 min', 80),
        ('Hot towel shave', 'Straight razor, hot towels.', '40 min', 160),
        ('Kids’ cut (under 12)', '', '30 min', 100),
    ]),
    image_text('beard', 'Beards, sorted', 'Shape, line-up, hot towel and oil — your beard leaves looking intentional.', beard),
    cta('book', 'Need a cut today?', 'Walk in, or book to skip the queue.', 'Book a cut', '/booking'),
], seo_title='Barber in Rosebank — fades, tapers and beards', seo_description='Skin fades from R150, cut and beard R200, hot towel shaves. Walk-ins welcome.')

t.page('prices', 'Price list', [
    hero('centered', 'Price list', 'Everything we do, in one place. Prices include VAT.', ('Book now', '/booking')),
    priced(t, 'prices', 'nails', 'Nails', [
        ('Gel overlay', '', '45 min', 220), ('BIAB', '', '1 hr', 300), ('Acrylic full set', '', '1–1.5 hrs', 320, True),
        ('Acrylic fill', '', '1 hr', 260), ('Pedicure with gel', '', '1 hr', 320), ('Gel removal', '', '20 min', 80)]),
    priced(t, 'prices', 'lashes', 'Lashes & brows', [
        ('Classic full set', '', '1.5 hrs', 450), ('Hybrid full set', '', '2 hrs', 550), ('Volume full set', '', '2 hrs', 650),
        ('Infill', '', '1 hr', 300), ('Lash lift & tint', '', '1 hr', 380), ('Brow lamination', '', '45 min', 380)]),
    priced(t, 'prices', 'barber', 'Barber', [
        ('Skin fade', '', '45 min', 150), ('Taper', '', '30 min', 120), ('Cut & beard', '', '1 hr', 200), ('Hot towel shave', '', '40 min', 160)]),
    cta('book', 'Ready?', 'Book online in under a minute.', 'Book now', '/booking'),
], seo_title='Price list — nails, lashes, brows and barber', seo_description='Every price at Polish & Fade Studio, including VAT.')

t.page('team', 'The team', [
    hero('split', 'Artists who love what they do', 'Nail techs, lash artists and barbers — all trained, all on time.', ('Book with us', '/booking'), images=[studio]),
    crew(t, 'team', 'Meet the team', 'Book with a favourite artist online.', [
        ('Naledi K.', 'Senior nail tech', 'Sculpted acrylics and fine-line art.', ''),
        ('Jade P.', 'Lash artist', 'Volume sets that still look like you.', ''),
        ('Kabelo M.', 'Head barber', 'Skin fades and beard design.', ''),
        ('Ruth S.', 'Brow specialist', 'Mapping, lamination and tints.', ''),
    ]),
    said(t, 'team', 'What clients say about our team', [
        ('Naledi’s art is next level. People stop me in the street to ask where I got my nails done.', 'Thando B.', 'Nail art', 5),
        ('Kabelo’s fade lasts a whole two weeks longer than anywhere else.', 'Lwazi M.', 'Barber bar', 5),
    ]),
    cta('book', 'Book your favourite', 'Choose your artist when you book.', 'Book now', '/booking'),
])

t.page('faqs', 'FAQs', [
    hero('centered', 'Before you book', 'Deposits, walk-ins, aftercare and more.', ('Book now', '/booking')),
    faq('faq', 'Common questions', [
        ('Do you take walk-ins?', 'For barber cuts, yes. Nails and lashes are by booking.'),
        ('Is there a deposit?', 'R100 for lash sets and acrylic full sets, off your total. Refunded if you cancel 24 hours before.'),
        ('How long does gel last?', 'Two to three weeks.'),
        ('Can I bring my own nail design?', 'Yes — show us a photo when you book so we can allow time.'),
        ('Do lash extensions damage natural lashes?', 'Not when applied and removed properly.'),
        ('What payment do you accept?', 'Card, cash, SnapScan and EFT.'),
        ('Is there parking?', 'Yes, in the centre’s basement — first hour free.'),
    ]),
    cta('ask', 'Another question?', 'Message us on WhatsApp.', 'Contact us', '/booking'),
])

t.page('booking', 'Book', [
    book('Book online', 'Choose your service, artist and time.'),
    reach(t, 'booking', 'Visit or message us', 'We’re in the Rosebank precinct, upstairs from the bank.', 'Shop 22, The Zone, Rosebank, Johannesburg', '071 000 0002'),
    open_hours(t, 'booking', [('09:00', '18:00')] * 3 + [('09:00', '20:00')] * 2 + [('08:00', '17:00'), ('10:00', '15:00')]),
    directions('Find us', 'Upstairs, next to the food court'),
], menu=False)
menu_items(t, [('Nails', 'nails'), ('Lashes & brows', 'lashes'), ('Barber', 'barber'), ('Prices', 'prices'), ('Team', 'team'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Price list', 'prices'), ('Book', 'booking')])
t.write()

# ───────────────────────── Makeup & bridal beauty ─────────────────────────
t = T('salon-beauty', 'beauty-makeup-bridal', 'Makeup & bridal beauty', 3,
      'Glamorous and personal: makeup for weddings, matric dances and shoots, on location.',
      '#831843', '#D4A373', 'elegant', 'soft')
t.button = ('Check my date', '/contact')
t.sample('Thandi Glam Co.', 'Durban')
h = t.img('hero', 'A bride having her makeup done', 'A makeup artist doing a bride’s makeup', 'makeup artist bride african', 'sparkles')
l1 = t.img('look-1', 'A bride in her finished look', 'A bride in her finished makeup', 'african bride makeup', 'gem')
l2 = t.img('look-2', 'A soft glam look', 'A soft glam makeup look, close-up', 'soft glam makeup black woman', 'sparkles')
l3 = t.img('look-3', 'Matric dance glam', 'Matric dance or evening glam', 'prom makeup glam', 'sparkles')
kit = t.img('kit', 'A makeup artist’s kit', 'A professional makeup kit laid out', 'makeup artist kit brushes', 'palette')
party = t.img('party', 'A bridal party getting ready', 'A bridal party getting ready together', 'bridesmaids getting ready makeup', 'users')
shoot = t.img('shoot', 'Makeup for a photo shoot', 'Makeup touch-up at a photo shoot', 'makeup artist photoshoot', 'camera')
artist = t.img('artist', 'The makeup artist at work', 'The makeup artist, portrait at work', 'black makeup artist portrait', 'user')
prep = t.img('prep', 'Skin being prepped before makeup', 'Skin prep / moisturiser before foundation', 'makeup artist skin prep moisturizer', 'droplets')
trial = t.img('trial', 'A bridal makeup trial', 'A bride-to-be at her makeup trial, mirror', 'bridal makeup trial mirror', 'gem')
lesson = t.img('lesson', 'A one-on-one makeup lesson', 'A makeup lesson: client applying her own makeup with guidance', 'makeup lesson woman applying makeup mirror', 'graduation-cap')

t.page('home', 'Home', [
    hero('slideshow', 'You, on your most beautiful day', 'Bridal, matric and event makeup that lasts from first photo to last dance — at your home or venue.', ('Check my date', '/contact'), ('See packages', '/packages'), [h, l1, l2, l3, party],
         facts=('Travel across Durban & surrounds', 'Long-wear, photo-ready products', 'Trials available')),
    facts_bar('numbers', '', [('300+', 'brides'), ('8 years', 'experience'), ('5★', 'Google rating'), ('100%', 'on-time record')]),
    features('services', 'Makeup for every big moment', [
        ('gem', 'Bridal', 'Trials, wedding-day makeup and touch-ups that survive tears and dancing.'),
        ('sparkles', 'Matric dance', 'Glam that photographs beautifully, done at home before the limo arrives.'),
        ('camera', 'Shoots & events', 'Editorial, graduation, birthday and corporate shoots.'),
        ('graduation-cap', 'Makeup lessons', 'One-on-one lessons to master your everyday look.'),
        ('users', 'Bridal parties', 'Moms, bridesmaids and flower girls, all on the same timeline.'),
        ('map-pin', 'We come to you', 'Your home, hotel or venue across Durban and surrounds.'),
    ]),
    gallery('portfolio', 'Recent looks', [l1, l2, l3, party, shoot, h]),
    offers(t, 'home', 'packages', 'Most-loved packages', [
        ('Bridal glam', ['Trial session', 'Wedding-day makeup', 'Lashes included', 'Touch-up kit'], 3500, True, 'Check my date', '/contact'),
        ('Matric dance', ['Full glam at home', 'Lashes included', 'Setting for 12+ hours'], 950, False, 'Book', '/contact'),
        ('Event / shoot', ['Soft or full glam', 'Lashes included'], 750, False, 'Book', '/contact'),
    ], intro='Travel within 25 km included.'),
    image_text('artist', 'Hi, I’m Thandi', 'I’ve been doing makeup for eight years — over 300 brides, countless matric dances, and shoots for local brands. I specialise in skin that looks like skin: flawless on camera, comfortable all day, and right for every skin tone.', artist, button=('More about me', '/about')),
    steps('how', 'How booking works', [
        ('Check my date', 'Send your date, venue and number of faces.'),
        ('Get your quote', 'Within a day, with travel included.'),
        ('Pay 50% to secure it', 'Your date is locked in.'),
        ('Trial & big day', 'We perfect your look, then I arrive early on the day.'),
    ]),
    said(t, 'home', 'Brides and clients', [
        ('I cried three times and my makeup didn’t move. Thandi is worth every cent.', 'Ayanda N.', 'Bride, December', 5),
        ('She made all eight bridesmaids look like themselves, just better. And finished early!', 'Zama K.', 'Bridal party', 5),
        ('My daughter felt like a star at her matric dance. Lasted all night.', 'Mrs Govender', 'Matric dance', 5),
    ]),
    faq('faq', 'Questions brides ask', [
        ('How far in advance should I book?', 'Six to twelve months for weekends in wedding season (September–April). Weekdays and winter are easier.'),
        ('Do I need a trial?', 'We recommend one — it’s included in the bridal package, 4–8 weeks before the wedding.'),
        ('Do you travel?', 'Yes, travel within 25 km is included; beyond that it’s R6 per km.'),
        ('What products do you use?', 'Professional, long-wear brands with shades for every skin tone. Tell us about allergies when you book.'),
    ]),
    cta('date', 'Is your date still free?', 'Weekends in wedding season go fast — check now.', 'Check my date', '/contact'),
], seo_title='Bridal and matric dance makeup artist in Durban', seo_description='Wedding, matric dance and event makeup at your home or venue. Trials, lashes and touch-up kits included.')

t.page('bridal', 'Bridal', [
    hero('split', 'Bridal makeup that lasts all day', 'From your trial to your last dance — calm, on time and camera-ready.', ('Check my date', '/contact'), images=[l1]),
    offers(t, 'bridal', 'packages', 'Bridal packages', [
        ('Bride', ['Trial session', 'Wedding-day makeup', 'Lashes', 'Touch-up kit'], 3500, True, 'Check my date', '/contact'),
        ('Bride + 3', ['Bride package', 'Makeup for 3 bridesmaids or moms', 'Lashes for all'], 5900, False, 'Check my date', '/contact'),
        ('Two-look wedding', ['Ceremony and reception looks', 'Second artist on request'], 4800, False, 'Check my date', '/contact'),
    ]),
    steps('timeline', 'Your wedding-day timeline', [
        ('3 hours before', 'I arrive, set up near natural light.'),
        ('Bridal party first', 'Each face takes about 45 minutes.'),
        ('The bride last', 'Your look is the freshest for photos.'),
        ('Touch-up kit', 'Powder and lipstick for the reception.'),
    ]),
    image_text('trial', 'Your trial: no surprises on the day', 'Your trial is about two hours, ideally four to eight weeks before the wedding. Bring photos of looks you love, your dress neckline and colours, and wear a light top. We try two options, photograph them in daylight and flash, and write down every product so the day itself is calm.', trial),
    image_text('prep', 'It starts with skin', 'Makeup lasts when skin is prepared. Two weeks before, avoid new facials or harsh peels. On the morning, I cleanse, hydrate and prime for your skin type — oily skin gets mattifying primer, dry skin a hydrating base — so your foundation sits beautifully for 12+ hours.', prep, side='left'),
    image_text('party', 'Your bridal party, taken care of', 'Moms, bridesmaids and flower girls — each gets a look that suits her and matches your wedding.', party, side='left'),
    cta('date', 'Let’s plan your look', 'Send your date and venue for a quote.', 'Check my date', '/contact'),
], seo_title='Bridal makeup packages', seo_description='Bridal makeup with trial, lashes and touch-up kit. Bridal party packages available.')

t.page('matric', 'Matric dance', [
    hero('split', 'Matric dance glam', 'A full glam look at home, finished in time for photos with the family.', ('Book matric makeup', '/contact'), images=[l3]),
    priced(t, 'matric', 'prices', 'Matric dance prices', [
        ('Full glam at home', 'Lashes included.', '1.5 hrs', 950),
        ('Glam + mom', 'Two faces, same visit.', '2.5 hrs', 1600),
        ('Group (3+ girls)', 'Per face, at one home.', '1 hr', 750),
    ]),
    faq('faq', 'Matric dance questions', [
        ('When should we book?', 'As soon as the school confirms the date — dances cluster in the same weeks.'),
        ('Can she bring a look she likes?', 'Yes! Send photos and we’ll adapt it to her face and skin.'),
        ('Will it last all night?', 'Yes — we prime, set and use long-wear products.'),
    ]),
    cta('book', 'Book her glam', 'Send the date, address and time she needs to be ready.', 'Book', '/contact'),
])

t.page('events', 'Events & shoots', [
    hero('split', 'Makeup for events and shoots', 'Graduations, birthdays, music videos and brand shoots.', ('Ask for a quote', '/contact'), images=[shoot]),
    priced(t, 'events', 'prices', 'Prices', [
        ('Soft glam', 'Lashes included.', '1 hr', 650),
        ('Full glam', 'Lashes included.', '1.25 hrs', 750),
        ('On-set artist — half day', 'Up to 4 hours of touch-ups.', '4 hrs', 2500),
        ('On-set artist — full day', 'Up to 8 hours.', '8 hrs', 4500),
        ('Makeup lesson', 'One-on-one, your own kit.', '2 hrs', 1200),
    ]),
    image_text('lesson', 'Learn your everyday look', 'A two-hour lesson with your own makeup bag. We clear out what doesn’t suit you, then you practise a five-minute day look and an evening look while I guide you. You leave with a written face chart and a short shopping list.', lesson, side='left'),
    image_text('kit', 'Kit for every skin tone', 'Foundations from the fairest to the deepest shades, hygienic tools for every client, and products that hold up under studio lights.', kit),
    cta('quote', 'Planning a shoot?', 'Tell us the date, location and number of faces.', 'Ask for a quote', '/contact'),
])

t.page('packages', 'Packages', [
    hero('centered', 'Packages & prices', 'Clear prices, travel within 25 km included.', ('Check my date', '/contact')),
    offers(t, 'packages', 'all', 'All packages', [
        ('Bride', ['Trial', 'Wedding-day makeup', 'Lashes', 'Touch-up kit'], 3500, True, 'Check my date', '/contact'),
        ('Bride + 3', ['Bride package', '3 extra faces'], 5900, False, 'Check my date', '/contact'),
        ('Matric dance', ['Full glam at home', 'Lashes'], 950, False, 'Book', '/contact'),
        ('Event glam', ['Soft or full glam', 'Lashes'], 750, False, 'Book', '/contact'),
    ]),
    text('terms', 'Booking terms', '50% secures your date and is non-refundable within 30 days of the event. Travel beyond 25 km is R6 per km. Early starts before 06:00 add R300.'),
    cta('date', 'Ready to book?', 'Check your date now.', 'Check my date', '/contact'),
])

t.page('portfolio', 'Portfolio', [
    hero('centered', 'Portfolio', 'Real brides and clients, photographed on the day.', ('Check my date', '/contact')),
    gallery('all', 'Bridal, matric and editorial', [l1, l2, l3, party, shoot, h, trial, prep, lesson, kit]),
    cta('date', 'Love what you see?', 'Let’s create your look.', 'Check my date', '/contact'),
])

t.page('about', 'About', [
    hero('split', 'Meet Thandi', 'Makeup artist, bride-whisperer and lover of glowing skin.', ('Check my date', '/contact'), images=[artist]),
    text('story', 'My story', 'I started doing makeup for friends in varsity and haven’t stopped. After training in Johannesburg I came home to Durban, and today I work with brides, families and brands across KwaZulu-Natal.\n\nI believe makeup should make you feel like yourself on your best day — never like someone else.'),
    features('values', 'What you can expect', [
        ('clock', 'Always early', 'I arrive with time to spare, so your morning stays calm.'),
        ('shield-check', 'Hygiene', 'Clean brushes and disposable applicators for every face.'),
        ('sparkles', 'Every skin tone', 'Shades and techniques for every complexion.'),
    ]),
    said(t, 'about', 'Kind words', [
        ('Thandi made the morning of my wedding the calmest part of the day.', 'Nokuthula S.', 'Bride', 5),
    ]),
    cta('date', 'Let’s talk about your day', 'I’d love to hear your plans.', 'Check my date', '/contact'),
])

t.page('faqs', 'FAQs', [
    hero('centered', 'Questions & answers', 'Booking, trials, travel and products.', ('Check my date', '/contact')),
    faq('faq', 'FAQs', [
        ('How far in advance should I book?', 'Six to twelve months for wedding-season weekends.'),
        ('Is a trial included?', 'Yes, in the bridal packages.'),
        ('What’s your deposit?', '50% secures your date.'),
        ('Do you travel?', 'Yes — within 25 km included, then R6 per km.'),
        ('Do you do lashes?', 'Strip lashes are included in every package.'),
        ('Can you work with sensitive skin?', 'Yes. Tell us about allergies and we’ll patch test.'),
        ('Do you do hair too?', 'We work with trusted hairstylists and can book them for you.'),
    ]),
    cta('date', 'Check your date', 'Weekends book up early.', 'Check my date', '/contact'),
])

t.page('contact', 'Check my date', [
    quote('Check my date', 'Tell us about your event and we’ll reply within a day with a quote.', ['Bridal', 'Bridal party', 'Matric dance', 'Event or shoot', 'Makeup lesson'],
          questions=[('Event date', 'date', [], True), ('Venue or area', 'text', [], True), ('Number of faces', 'number', [], True)], details='Anything else we should know?', submit='Check my date'),
    reach(t, 'contact', 'Or message us', 'WhatsApp is quickest.', 'Studio by appointment, Morningside, Durban', '071 000 0003'),
], menu=False)
menu_items(t, [('Bridal', 'bridal'), ('Matric', 'matric'), ('Events & shoots', 'events'), ('Packages', 'packages'), ('Portfolio', 'portfolio'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('Packages', 'packages'), ('Portfolio', 'portfolio'), ('Check my date', 'contact')])
t.write()

if __name__ == '__main__':
    write_slots()
