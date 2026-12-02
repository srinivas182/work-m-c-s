"""Sprint 41 — Beauty & wellness, part C: day spa, massage & mobile spa, wellness practitioner."""
from lib import *

# ───────────────────────── Day spa ─────────────────────────
t = T('spa-wellness', 'spa-day-spa', 'Day spa', 1,
      'Calm and elegant: massages, facials, spa days, gift vouchers and online booking.',
      '#3F6212', '#B45309', 'elegant', 'round')
t.button = ('Book a treatment', '/booking')
t.sample('Serenity Day Spa', 'Umhlanga')
hero_img = t.img('hero', 'A calm spa treatment room', 'A calm, warmly lit spa treatment room', 'spa treatment room calm', 'flower-2')
room = t.img('room', 'A massage bed ready for a guest', 'A massage bed set up with towels', 'spa massage bed towels', 'bed')
t1 = t.img('treat-1', 'A facial treatment', 'A therapist giving a facial', 'facial treatment spa', 'sparkles')
t2 = t.img('treat-2', 'A back massage', 'A relaxing back massage', 'back massage spa', 'hand')
t3 = t.img('treat-3', 'Spa candles and products', 'Spa details — candles and products', 'spa candles products', 'flame', decorative=True)
stones = t.img('stones', 'A hot stone massage', 'Hot stones on a guest’s back', 'hot stone massage', 'circle')
couple = t.img('couple', 'Two guests relaxing side by side', 'A couple at the spa, side by side', 'couple spa massage', 'heart')
mani = t.img('mani', 'A spa manicure', 'A spa manicure or pedicure', 'spa manicure luxury', 'sparkles')
pool = t.img('pool', 'The relaxation lounge', 'The spa’s relaxation lounge or pool', 'spa relaxation lounge', 'waves')
voucher = t.img('voucher', 'A gift voucher with a ribbon', 'A gift voucher or gift box', 'gift box ribbon spa', 'gift')

t.page('home', 'Home', [
    hero('photo', 'Slow down. Breathe. Be looked after.', 'Massages, facials and full spa days in a calm space five minutes from Umhlanga beach.', ('Book a treatment', '/booking'), ('Spa days', '/spa-days'), [hero_img],
         facts=('Couples’ suite', 'Gift vouchers by WhatsApp', 'Free parking')),
    facts_bar('numbers', '', [('4.9★', '410 reviews'), ('7', 'therapists'), ('3', 'treatment suites'), ('2014', 'pampering since')]),
    features('why', 'Your time is yours here', [
        ('leaf', 'Natural products', 'Locally made oils and botanicals, gentle on sensitive skin.'),
        ('hand', 'Skilled therapists', 'Qualified, experienced and focused on you.'),
        ('heart', 'Couples’ suite', 'Side-by-side treatments for two.'),
        ('clock', 'Unrushed', 'We leave time between guests, so you never feel hurried.'),
        ('gift', 'Gift vouchers', 'Any treatment or amount, sent in minutes.'),
        ('shield', 'Spotless', 'Fresh linen and sanitised rooms for every guest.'),
    ]),
    priced(t, 'home', 'treatments', 'Signature treatments', [
        ('Swedish massage — 60 min', 'Relaxing full-body massage.', '60 min', 550),
        ('Deep tissue massage — 60 min', 'For tight muscles and knots.', '60 min', 620),
        ('Hot stone massage — 75 min', 'Warm basalt stones melt tension.', '75 min', 720),
        ('Signature facial', 'Cleanse, exfoliate, mask and massage.', '60 min', 580),
        ('Spa manicure & pedicure', 'With hand and foot massage.', '90 min', 480),
        ('Couples’ massage — 60 min', 'Side by side, for two.', '60 min', 1050),
    ], intro='See all treatments on our menu.'),
    image_text('spa-day', 'Spend the whole day', 'Arrive, unwind in the lounge, enjoy two or three treatments and a light lunch. Our spa days are our most-loved gift — and the best way to switch off completely.', pool, button=('See spa days', '/spa-days')),
    gallery('spa', 'Inside the spa', [room, t1, t2, stones, couple, t3]),
    said(t, 'home', 'Guests say', [
        ('The best massage I’ve had in Durban. I fell asleep — twice.', 'Priya N.', 'Deep tissue', 5),
        ('Booked a couples’ day for our anniversary. Perfect from start to finish.', 'Sibu & Lwazi', 'Couples’ spa day', 5),
        ('My skin has never looked better. Nomvula really knows facials.', 'Anel V.', 'Signature facial', 5),
    ]),
    promo('promo', 'Midweek escape: 20% off any 90-minute treatment, Monday to Wednesday.', 'Book now', '/booking'),
    image_text('vouchers', 'Give the gift of calm', 'Birthdays, Mother’s Day, thank-yous — choose a treatment or an amount and we’ll send a beautiful voucher by WhatsApp or email.', voucher, side='left', button=('Buy a voucher', '/vouchers')),
    faq('faq', 'Before your visit', [
        ('When should I arrive?', '15 minutes before your treatment, to settle in and complete a short health form.'),
        ('What should I wear?', 'We provide a gown, slippers and disposable underwear.'),
        ('Can I have a massage when pregnant?', 'Yes, after your first trimester, with our pregnancy massage.'),
        ('What’s your cancellation policy?', 'Free up to 24 hours before. Later cancellations are charged 50%.'),
    ]),
    open_hours(t, 'home', [('09:00', '18:00')] * 5 + [('08:00', '17:00'), ('09:00', '15:00')]),
    cta('book', 'Your quiet hour is waiting', 'Book online in a minute.', 'Book a treatment', '/booking'),
], seo_title='Day spa in Umhlanga — massages, facials and spa days', seo_description='Swedish, deep tissue and hot stone massages, facials, couples’ treatments and spa days. Gift vouchers available.')

t.page('massage', 'Massage', [
    hero('split', 'Massage', 'From gentle relaxation to deep tissue work — tell us how you feel and we’ll choose the right pressure.', ('Book a massage', '/booking'), images=[t2]),
    priced(t, 'massage', 'prices', 'Massages', [
        ('Swedish — 60 min', 'Long, flowing strokes to relax.', '60 min', 550), ('Swedish — 90 min', '', '90 min', 760),
        ('Deep tissue — 60 min', 'Firm pressure for knots.', '60 min', 620), ('Hot stone — 75 min', 'Warm basalt stones.', '75 min', 720),
        ('Aromatherapy — 60 min', 'Essential oils chosen for you.', '60 min', 580), ('Back, neck & shoulders — 30 min', '', '30 min', 330),
        ('Pregnancy massage — 60 min', 'From the second trimester.', '60 min', 580), ('Couples’ massage — 60 min', 'For two.', '60 min', 1050)]),
    image_text('stones', 'Hot stone massage', 'Smooth, warm basalt stones glide over your muscles and rest on key points, letting the heat soften deep tension. Perfect in winter — or after a long week.', stones, side='left'),
    cta('book', 'Book your massage', 'Choose your time and therapist.', 'Book now', '/booking'),
], seo_title='Massages in Umhlanga — Swedish, deep tissue, hot stone', seo_description='Swedish massage from R550, deep tissue R620, hot stone R720, couples’ massage R1,050.')

t.page('facials', 'Facials & skin', [
    hero('split', 'Facials for every skin', 'Hydrating, brightening and calming facials, with advice you can use at home.', ('Book a facial', '/booking'), images=[t1]),
    priced(t, 'facials', 'prices', 'Facials', [
        ('Signature facial', 'Cleanse, exfoliate, mask and massage.', '60 min', 580), ('Express facial', '', '30 min', 350),
        ('Hydrating facial', 'For dry and dehydrated skin.', '60 min', 620), ('Brightening facial', 'For uneven tone and dark marks.', '60 min', 650),
        ('Teen facial', 'Gentle, for breakouts.', '45 min', 380), ('Men’s facial', 'Deep cleanse and calming.', '60 min', 580)]),
    steps('steps', 'Your facial, step by step', [
        ('Skin consultation', 'We look at your skin and ask about your routine.'), ('Deep cleanse & exfoliation', 'Gentle, never harsh.'),
        ('Mask & massage', 'Face, neck and shoulders.'), ('Home advice', 'Simple steps to keep the glow.')]),
    cta('book', 'Book your facial', 'Your skin will thank you.', 'Book now', '/booking'),
])

t.page('body', 'Body, hands & feet', [
    hero('split', 'Body, hands & feet', 'Scrubs, wraps, manicures and pedicures.', ('Book now', '/booking'), images=[mani]),
    priced(t, 'body', 'prices', 'Treatments', [
        ('Full-body scrub', 'Smooth, glowing skin.', '45 min', 450), ('Detox body wrap', 'With scalp massage.', '60 min', 560),
        ('Spa manicure', 'With hand massage.', '45 min', 260), ('Spa pedicure', 'With foot massage.', '60 min', 320),
        ('Gel on hands or feet', '', '30 min', 180), ('Paraffin hand treatment', 'For dry hands.', '20 min', 140)]),
    cta('book', 'Treat yourself', 'Add a scrub to any massage.', 'Book now', '/booking'),
])

t.page('spa-days', 'Spa days & couples', [
    hero('split', 'Spa days & couples', 'Half or full days of treatments, lunch and time in the lounge.', ('Book a spa day', '/booking'), images=[couple]),
    offers(t, 'spa-days', 'packages', 'Spa day packages', [
        ('Half day escape', ['60-min massage', 'Express facial', 'Lounge & refreshments'], 980, False, 'Book', '/booking'),
        ('Full day bliss', ['90-min massage', 'Signature facial', 'Spa pedicure', 'Light lunch'], 1850, True, 'Book', '/booking'),
        ('Couples’ retreat', ['60-min couples’ massage', 'Express facials for two', 'Bubbly & treats'], 2200, False, 'Book', '/booking'),
        ('Mom-to-be', ['Pregnancy massage', 'Spa pedicure', 'Lunch'], 1250, False, 'Book', '/booking'),
    ]),
    image_text('lounge', 'Time in the lounge', 'Between treatments, relax in the lounge with herbal tea, infused water and fresh fruit.', pool, side='left'),
    cta('book', 'Plan your spa day', 'Weekends book up two weeks ahead.', 'Book a spa day', '/booking'),
], seo_title='Spa days and couples’ packages in Umhlanga', seo_description='Half-day escape R980, full-day bliss R1,850, couples’ retreat R2,200.')

t.page('vouchers', 'Gift vouchers', [
    hero('split', 'Gift vouchers', 'The gift everyone loves. Any treatment or amount, valid for three years.', ('Buy a voucher', '/booking'), images=[voucher]),
    steps('how', 'How it works', [('Choose a treatment or amount', 'From R300.'), ('Pay online or by EFT', 'Secure checkout.'), ('We send the voucher', 'By WhatsApp or email, ready to give.')]),
    faq('faq', 'Voucher questions', [('How long are vouchers valid?', 'Three years, as the Consumer Protection Act requires.'), ('Can it be used in parts?', 'Yes — the balance stays on the voucher.')]),
])

t.page('gallery', 'Gallery', [
    hero('centered', 'Inside Serenity', 'A quiet place to switch off.', ('Book a treatment', '/booking')),
    gallery('all', 'The spa', [hero_img, room, t1, t2, t3, stones, couple, mani, pool]),
])

t.page('about', 'About', [
    hero('split', 'About Serenity', 'A small, independent day spa since 2014.', ('Book a treatment', '/booking'), images=[room]),
    text('story', 'Our story', 'Serenity began with one treatment room and a belief that a spa should feel personal, not like a production line. Today seven therapists work from three suites and a couples’ room — and we still greet every guest by name.'),
    crew(t, 'about', 'Our therapists', '', [('Nomvula', 'Skin therapist', 'Facials and skin care.', ''), ('Thandiwe', 'Massage therapist', 'Deep tissue and sports.', ''),
                                             ('Anisha', 'Senior therapist', 'Hot stone and aromatherapy.', ''), ('Carla', 'Nail technician', 'Manicures and pedicures.', '')]),
    said(t, 'about', 'Guests say', [('Feels like being looked after by friends.', 'Megan L.', 'Regular guest', 5)]),
])

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Everything you need to know before your visit.', ('Book a treatment', '/booking')),
    faq('faq', 'Questions', [
        ('When should I arrive?', '15 minutes before your treatment.'), ('What should I wear?', 'We provide a gown, slippers and disposable underwear.'),
        ('Can I have a massage when pregnant?', 'Yes, from the second trimester.'), ('Do you cater for men?', 'Absolutely — massages, facials and grooming.'),
        ('What’s your cancellation policy?', 'Free up to 24 hours before; 50% after that.'), ('Is there parking?', 'Yes, free on site.'),
        ('Can I bring my child?', 'Children from 12 can book with a parent present.')]),
])

t.page('booking', 'Book', [
    book('Book your treatment', 'Choose a treatment, therapist and time.'),
    reach(t, 'booking', 'Contact the spa', 'Questions or group bookings? We’re happy to help.', '7 Lighthouse Road, Umhlanga Rocks', '071 000 0007'),
    open_hours(t, 'booking', [('09:00', '18:00')] * 5 + [('08:00', '17:00'), ('09:00', '15:00')]),
    directions('Find us', 'Above the café, opposite the lighthouse'),
], menu=False)
menu_items(t, [('Treatments', [('Massage', 'massage'), ('Facials & skin', 'facials'), ('Body, hands & feet', 'body')]), ('Spa days', 'spa-days'),
               ('Vouchers', 'vouchers'), ('Gallery', 'gallery'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Massage', 'massage'), ('Spa days', 'spa-days'), ('Gift vouchers', 'vouchers'), ('Book', 'booking')])
t.write()

# ───────────────────────── Massage & mobile spa ─────────────────────────
t = T('spa-wellness', 'spa-mobile-massage', 'Massage & mobile spa', 3,
      'Relaxed and trustworthy: massages at home, the office or your event, with areas and booking.',
      '#365314', '#D97706', 'clean', 'round')
t.button = ('Book a massage', '/booking')
t.sample('Restore Mobile Massage', 'Cape Town Southern Suburbs')
hero_img = t.img('hero', 'A massage at home', 'A therapist giving a massage at a client’s home', 'massage therapist home', 'hand')
setup = t.img('setup', 'A massage table set up', 'A massage table set up with towels and oils', 'massage table setup', 'bed', decorative=True)
office = t.img('office', 'A shoulder massage for a busy team', 'A seated chair massage at an office', 'office chair massage', 'building-2')
oils = t.img('oils', 'Massage oils', 'Massage oils and towels', 'massage oils aromatherapy', 'droplets')
sports = t.img('sports', 'A sports massage on the legs', 'A sports massage on an athlete’s legs', 'sports massage legs', 'activity')
bridal = t.img('bridal', 'Friends relaxing at a spa party', 'A group pamper party / bridal shower', 'spa party friends', 'party-popper')
therapist = t.img('therapist', 'The massage therapist', 'The therapist, friendly portrait', 'massage therapist portrait', 'user')

t.page('home', 'Home', [
    hero('photo', 'A proper massage, in your own space', 'We bring the table, oils and calm music. You just lie down.', ('Book a massage', '/booking'), ('Treatments', '/treatments'), [hero_img],
         facts=('Southern Suburbs & CBD', 'Qualified therapists', 'Evenings & weekends')),
    steps('how', 'How it works', [('Book online', 'Choose a treatment, time and address.'), ('We arrive & set up', 'Table, fresh linen, oils, music — 10 minutes.'),
                                  ('Relax', 'Your massage, uninterrupted.'), ('We pack up', 'You stay on the couch.')]),
    priced(t, 'home', 'prices', 'Popular treatments', [
        ('Relaxation massage — 60 min', 'Full body, medium pressure.', '60 min', 650), ('Deep tissue — 60 min', 'For knots and tight muscles.', '60 min', 720),
        ('Sports massage — 45 min', 'Before or after a race.', '45 min', 580), ('Pregnancy massage — 60 min', 'Side-lying, from 2nd trimester.', '60 min', 680),
        ('Couples’ massage — 60 min', 'Two therapists, side by side.', '60 min', 1250)], note='Travel included within 10 km.'),
    features('why', 'Why clients choose us', [
        ('award', 'Qualified & registered', 'Every therapist is trained and insured.'), ('home', 'No travel after', 'Stay relaxed at home.'),
        ('clock', 'Evenings & weekends', '07:00 to 21:00, seven days.'), ('shield', 'Fresh linen every time', 'Laundered, never reused between clients.'),
        ('users', 'Female & male therapists', 'Choose who you’re comfortable with.'), ('message', 'Easy WhatsApp booking', 'Book, move or ask questions.')]),
    gallery('moments', 'Calm, wherever you are', [hero_img, setup, oils, sports]),
    image_text('office', 'Massage at work', 'Chair massages for your team — 15 minutes each, fully clothed, no oils. A small treat that does wonders for morale.', office, button=('Corporate massage', '/corporate')),
    image_text('events', 'Pamper parties & bridal showers', 'Two or three therapists, mini-massages and hand treatments for your guests — at home or your venue.', bridal, side='left', button=('Event packages', '/events')),
    said(t, 'home', 'Clients say', [('No traffic, no rushing home afterwards. Best massage I’ve had.', 'Lauren K.', 'Relaxation massage', 5),
                                    ('Our team looks forward to massage Friday every month.', 'HR manager, Claremont', 'Corporate', 5),
                                    ('Pregnancy massage at home was a lifesaver in my third trimester.', 'Zanele M.', 'Pregnancy massage', 5)]),
    where(t, 'home', 'Where we go', 'Travel included within 10 km of Rondebosch.', ['Rondebosch', 'Claremont', 'Newlands', 'Constantia', 'Kenilworth', 'Wynberg', 'Observatory', 'CBD', 'Gardens', 'Tokai']),
    faq('faq', 'Questions', [('What do I need to provide?', 'A space about 2 × 3 metres. We bring everything else.'), ('How do I pay?', 'Card, SnapScan or EFT before the visit.'),
                             ('Can I choose a female therapist?', 'Yes, tell us when you book.')]),
    cta('book', 'Ready to switch off?', 'Book your massage in a minute.', 'Book a massage', '/booking'),
], seo_title='Mobile massage in Cape Town Southern Suburbs', seo_description='Massages at home, the office or your event. Relaxation, deep tissue, sports and pregnancy massage.')

t.page('treatments', 'Treatments', [
    hero('split', 'Treatments', 'All prices include travel within 10 km.', ('Book a massage', '/booking'), images=[oils]),
    priced(t, 'treatments', 'massage', 'Massages', [
        ('Relaxation — 60 min', '', '60 min', 650), ('Relaxation — 90 min', '', '90 min', 880), ('Deep tissue — 60 min', '', '60 min', 720),
        ('Sports — 45 min', '', '45 min', 580), ('Pregnancy — 60 min', '', '60 min', 680), ('Aromatherapy — 60 min', '', '60 min', 700),
        ('Couples’ — 60 min', 'Two therapists.', '60 min', 1250)]),
    priced(t, 'treatments', 'extras', 'Add-ons', [('Hot stones', '', '+15 min', 120), ('Scalp massage', '', '+15 min', 100), ('Foot reflexology', '', '+20 min', 150)]),
    image_text('sports', 'Sports massage', 'Training for the Two Oceans or Cape Town Marathon? Book a sports massage before or after your long runs.', sports, side='left'),
])

t.page('corporate', 'Corporate', [
    hero('split', 'Corporate massage', 'Chair massages that boost morale and ease desk tension.', ('Ask for a quote', '/booking'), images=[office]),
    offers(t, 'corporate', 'plans', 'Corporate packages', [
        ('Wellness hour', ['1 therapist, 1 hour', 'Up to 4 people × 15 min'], 950, False, 'Ask for a quote', '/booking'),
        ('Team half-day', ['2 therapists, 4 hours', 'Up to 32 people'], 6500, True, 'Ask for a quote', '/booking'),
        ('Monthly massage day', ['A day every month', 'Booking sheet for staff'], 11000, False, 'Ask for a quote', '/booking'),
    ]),
])

t.page('events', 'Events & parties', [
    hero('split', 'Pamper parties', 'Bridal showers, birthdays and girls’ days.', ('Ask about your date', '/booking'), images=[bridal]),
    offers(t, 'events', 'packages', 'Party packages', [
        ('Mini pamper (6 guests)', ['20-min massage each', 'Hand treatment'], 2400, True, 'Ask', '/booking'),
        ('Bridal shower (10 guests)', ['2 therapists', 'Massages & hand treatments', 'Bride gets 60 min'], 4200, False, 'Ask', '/booking'),
    ]),
])

t.page('areas', 'Areas', [
    hero('centered', 'Where we go', 'Travel included within 10 km.', ('Book a massage', '/booking')),
    where(t, 'areas', 'Areas', 'Further away? Add R6 per km.', ['Rondebosch', 'Claremont', 'Newlands', 'Constantia', 'Kenilworth', 'Wynberg', 'Observatory', 'CBD', 'Gardens', 'Tokai', 'Bishopscourt', 'Plumstead']),
])

t.page('about', 'About', [
    hero('split', 'Hi, I’m Lisa', 'Qualified massage therapist, 10 years in practice.', ('Book a massage', '/booking'), images=[therapist]),
    text('story', 'My story', 'After years in day spas I started Restore so busy people could get a proper massage without the drive. Today a small team of qualified therapists covers the Southern Suburbs and CBD, seven days a week.'),
    image_text('setup', 'What we bring', 'A professional table, fresh linen, warmed oils and quiet music. Ten minutes to set up, ten to pack away.', setup),
])

neck = t.img('neck', 'A neck and shoulder massage', 'A neck and shoulder massage', 'neck shoulder massage', 'hand')
feet = t.img('feet', 'A foot reflexology add-on', 'A foot massage / reflexology', 'foot massage reflexology', 'hand')
mum = t.img('mum', 'A pregnancy massage, side-lying', 'A pregnant woman having a side-lying massage', 'pregnancy massage', 'heart')
t.page('guide', 'Which massage?', [
    hero('split', 'Which massage is right for you?', 'A short guide to choosing your treatment and pressure.', ('Book a massage', '/booking'), images=[neck]),
    text('choose', 'Relaxation, deep tissue or sports?', 'Choose a relaxation massage if you want to unwind, sleep better or simply feel cared for — it uses long, flowing strokes at medium pressure. Choose deep tissue if you carry knots in your shoulders or back from desk work or stress; the pressure is firmer and slower, and you may feel a little tender the next day.\n\nSports massage is for runners, cyclists and gym-goers: it focuses on the legs, hips and back, and is best two or three days before an event or a day after. If you’re pregnant, book our pregnancy massage — you lie on your side, supported by cushions, and we avoid certain pressure points.'),
    image_text('pregnancy', 'Massage in pregnancy', 'From the second trimester, a side-lying massage eases lower-back ache, swollen feet and sleeplessness. Always check with your midwife or doctor first if your pregnancy is high-risk.', mum, side='left'),
    image_text('addons', 'Add-ons worth trying', 'Add 20 minutes of foot reflexology or a scalp massage to any treatment — small extras that make a big difference.', feet),
    steps('after', 'After your massage', [
        ('Drink water', 'It helps your muscles recover.'),
        ('Take it slow', 'Stay relaxed for an hour if you can — no gym.'),
        ('Have a warm bath', 'Especially after deep tissue work.'),
    ]),
], seo_title='Which massage should I book?', seo_description='Relaxation vs deep tissue vs sports massage, pregnancy massage and add-ons explained.', menu=False)
t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Mobile massage, explained.', ('Book a massage', '/booking')),
    faq('faq', 'Questions', [('What do I need to provide?', 'A space about 2 × 3 metres.'), ('Is travel included?', 'Within 10 km, yes.'),
                             ('How do I pay?', 'Card, SnapScan or EFT before the visit.'), ('Can I choose my therapist?', 'Yes, including female or male.'),
                             ('What’s your cancellation policy?', 'Free up to 12 hours before.'), ('Are you safe to welcome into my home?', 'Our therapists are vetted and insured.')]),
])

t.page('booking', 'Book', [
    book('Book a massage', 'Choose a treatment, time and address.'),
    reach(t, 'booking', 'Questions?', 'WhatsApp is quickest.', 'Mobile — Cape Town Southern Suburbs', '071 000 0008'),
    open_hours(t, 'booking', [('07:00', '21:00')] * 7, note='Seven days a week.'),
], menu=False)
menu_items(t, [('Treatments', 'treatments'), ('Corporate', 'corporate'), ('Events', 'events'), ('Areas', 'areas'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Treatments', 'treatments'), ('Which massage?', 'guide'), ('Book', 'booking')])
t.write()

# ───────────────────────── Wellness practitioner ─────────────────────────
t = T('spa-wellness', 'spa-wellness-practitioner', 'Wellness practitioner', 2,
      'Warm and reassuring: sessions, what you help with, first visits, packages and booking.',
      '#C2410C', '#0F766E', 'friendly', 'round')
t.button = ('Book a session', '/booking')
t.sample('Mindful Body Wellness', 'Stellenbosch')
portrait = t.img('portrait', 'The practitioner in her practice', 'The practitioner, warm portrait in her practice room', 'wellness practitioner portrait', 'user')
space = t.img('space', 'A calm practice room', 'The calm practice room', 'wellness therapy room calm', 'leaf')
reflex = t.img('reflex', 'A reflexology session', 'A reflexology treatment on the feet', 'reflexology feet treatment', 'hand')
aroma = t.img('aroma', 'Essential oils', 'Essential oil bottles and herbs', 'essential oils aromatherapy bottles', 'droplets')
breath = t.img('breath', 'A guided breathing session', 'A client in a guided breathing or meditation session', 'meditation breathing session', 'wind')
consult = t.img('consult', 'A consultation conversation', 'Practitioner and client talking in consultation', 'therapist consultation conversation', 'message-circle')
notes = t.img('notes', 'Notes after a session', 'Practitioner writing notes after a session', 'therapist writing notes', 'pen-line')
yoga = t.img('yoga', 'A gentle stretch session', 'A gentle restorative yoga or stretch session', 'restorative yoga stretch', 'flower-2')

t.page('home', 'Home', [
    hero('split', 'Feel more like yourself again', 'Reflexology, aromatherapy and breathwork to ease stress, sleep better and feel calmer in your body.', ('Book a session', '/booking'), ('What I help with', '/help'), [portrait],
         facts=('Registered reflexologist', 'Medical aid claims for reflexology', 'Online breathwork sessions')),
    features('help', 'What I help with', [
        ('heart', 'Stress & anxiety', 'Calm your nervous system with touch and breath.'), ('clock', 'Sleep', 'Fall asleep more easily and wake rested.'),
        ('leaf', 'Tension & headaches', 'Release the shoulders, neck and jaw.'), ('smile', 'Hormonal balance', 'Support through PMS, pregnancy and menopause.'),
        ('hand', 'Recovery', 'Gentle support after illness or a hard season.'), ('users', 'Burnout', 'A steady path back to energy.')]),
    priced(t, 'home', 'sessions', 'Sessions', [
        ('Reflexology — 60 min', 'Pressure points on the feet.', '60 min', 520), ('Aromatherapy massage — 60 min', 'Oils blended for you.', '60 min', 580),
        ('Breathwork — 45 min', 'In person or online.', '45 min', 400), ('First visit — 90 min', 'Consultation and treatment.', '90 min', 650)]),
    image_text('first', 'Your first visit', 'We start with a relaxed conversation about your health, sleep, stress and what you’d like to change. Then a treatment chosen for you — and simple things to try at home.', consult, button=('What to expect', '/first-visit')),
    steps('journey', 'How we work together', [('Talk', 'A full consultation at your first visit.'), ('Treat', 'Sessions chosen for what you need.'),
                                              ('Practise', 'Breathing and self-care between sessions.'), ('Review', 'We check in every few sessions.')]),
    said(t, 'home', 'Clients say', [('I sleep through the night for the first time in years.', 'Elize B.', 'Reflexology', 5),
                                    ('Calm, kind and so knowledgeable. I leave every session lighter.', 'Ntombi K.', 'Aromatherapy', 5),
                                    ('The breathwork has changed how I handle work stress.', 'David R.', 'Breathwork', 5)]),
    gallery('space', 'The practice', [space, reflex, aroma, breath]),
    open_hours(t, 'home', [('08:30', '17:00')] * 4 + [('08:30', '13:00'), ('', ''), ('', '')]),
    faq('faq', 'Questions', [('Can I claim from medical aid?', 'Many medical aids cover reflexology — I give you an invoice with my practice number.'),
                             ('Is it safe in pregnancy?', 'Yes, from the second trimester, with adapted techniques.'),
                             ('How many sessions will I need?', 'Most people feel a difference after three to four sessions.')]),
    cta('book', 'Take the first step', 'Book a first visit, or ask me a question first.', 'Book a session', '/booking'),
], seo_title='Reflexology, aromatherapy and breathwork in Stellenbosch', seo_description='Registered reflexologist helping with stress, sleep, tension and burnout. Medical aid claims accepted.')

t.page('sessions', 'Sessions', [
    hero('split', 'Sessions', 'Gentle, evidence-informed treatments.', ('Book a session', '/booking'), images=[reflex]),
    priced(t, 'sessions', 'prices', 'Sessions & prices', [
        ('First visit — 90 min', 'Consultation and treatment.', '90 min', 650), ('Reflexology — 60 min', '', '60 min', 520),
        ('Reflexology — 30 min', 'Hands or feet.', '30 min', 300), ('Aromatherapy massage — 60 min', '', '60 min', 580),
        ('Breathwork — 45 min', 'In person or online.', '45 min', 400), ('Pregnancy reflexology — 60 min', '', '60 min', 520)]),
    image_text('aroma', 'Aromatherapy', 'Oils are blended for how you feel on the day — calming lavender and chamomile, uplifting citrus, or grounding vetiver.', aroma, side='left'),
    image_text('breath', 'Breathwork', 'Simple techniques to calm your nervous system, practised together and taken home. Available online.', breath),
])

t.page('help', 'What I help with', [
    hero('centered', 'What I help with', 'Complementary support alongside your doctor’s care.', ('Book a session', '/booking')),
    features('areas', 'Common reasons people come', [
        ('heart', 'Stress & anxiety', 'Calming touch and breathwork.'), ('clock', 'Poor sleep', 'Relaxation before bed.'),
        ('leaf', 'Headaches', 'Neck and shoulder release.'), ('smile', 'Pregnancy', 'Comfort and calm.'),
        ('hand', 'Menopause', 'Support for sleep and mood.'), ('users', 'Burnout', 'A gentle reset.')]),
    text('note', 'A note on care', 'My work supports — never replaces — medical care. If you have a medical condition, keep seeing your doctor, and tell me about any medication at your first visit.'),
])

t.page('first-visit', 'First visit', [
    hero('split', 'Your first visit', 'What to expect, step by step.', ('Book your first visit', '/booking'), images=[space]),
    steps('steps', 'Step by step', [('Arrive 5 minutes early', 'Tea and a short form.'), ('Consultation (30 min)', 'Your health, stress, sleep and goals.'),
                                    ('Treatment (60 min)', 'Fully clothed for reflexology.'), ('Home plan', 'Two or three simple things to try.')]),
    image_text('after', 'After your session', 'I write up short notes after every session — what we worked on and what you noticed — and send you a simple home plan on WhatsApp. At your next visit we look at what’s changed and adjust.', notes, side='left'),
    faq('faq', 'First-visit questions', [('What should I wear?', 'Comfortable clothes.'), ('Can I bring someone?', 'Yes, they’re welcome in the waiting area.')]),
])

t.page('packages', 'Packages', [
    hero('centered', 'Packages', 'Save when you commit to your wellbeing.', ('Book a session', '/booking')),
    offers(t, 'packages', 'packs', 'Packages', [
        ('Calm 4', ['4 reflexology sessions', 'Use within 3 months'], 1880, True, 'Buy', '/booking'),
        ('Sleep reset', ['First visit', '3 reflexology sessions', 'Breathwork plan'], 1990, False, 'Buy', '/booking'),
        ('Monthly care', ['1 session a month', 'Priority booking'], 480, False, 'Join', '/booking'),
    ]),
])

t.page('about', 'About', [
    hero('split', 'Hi, I’m Anja', 'Registered reflexologist and aromatherapist, practising since 2012.', ('Book a session', '/booking'), images=[portrait]),
    text('story', 'My story', 'I trained in reflexology after it helped me through a difficult year. Since then I’ve worked with hundreds of clients through stress, pregnancy, burnout and recovery — always alongside their doctors.'),
    accreditations('Registrations', [('Registered with the AHPCSA', 'Practice number on invoices'), ('Reflexology diploma', 'Two-year course'),
                                     ('Aromatherapy certificate', ''), ('First aid', 'Renewed every two years')]),
    image_text('yoga', 'Outside the practice', 'I lead a monthly restorative stretch and breath class in the Stellenbosch botanical garden — everyone welcome.', yoga, side='left'),
])

tea = t.img('tea', 'A cup of herbal tea', 'A calming cup of herbal tea', 'herbal tea cup calm', 'coffee')
journal = t.img('journal', 'Writing in a journal', 'Someone writing in a journal by a window', 'journal writing calm morning', 'pen-line')
t.page('self-care', 'Self-care at home', [
    hero('split', 'Self-care between sessions', 'Small, practical things that make your sessions work better.', ('Book a session', '/booking'), images=[tea]),
    text('sleep', 'A wind-down routine for better sleep', 'Most of my clients come to me because they’re not sleeping well. The single most helpful habit is a predictable wind-down: the same time each night, lights dimmed, screens away for 30 minutes, and something calming — a warm shower, a cup of rooibos or chamomile, or five minutes of slow breathing.\n\nTry the 4-7-8 breath: breathe in through your nose for four counts, hold for seven, and breathe out slowly through your mouth for eight. Repeat four times. It feels strange at first, but within a week many clients tell me they fall asleep faster.'),
    steps('reflex', 'Simple hand reflexology', [
        ('The solar plexus point', 'Press gently into the centre of your palm for 30 seconds when you feel anxious.'),
        ('The head and neck', 'Squeeze along each fingertip and thumb, working slowly.'),
        ('Breathe as you press', 'Slow breaths make the calming effect stronger.'),
    ]),
    image_text('journal', 'Notice what helps', 'Keep a short note of how you sleep and feel after each session. Over a few weeks, patterns appear — and we use them to plan your next treatments.', journal, side='left'),
], seo_title='Self-care at home — sleep, breathing and hand reflexology', seo_description='A wind-down routine, the 4-7-8 breath and simple hand reflexology to try at home.', menu=False)
t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Answers to common questions.', ('Book a session', '/booking')),
    faq('faq', 'Questions', [('Can I claim from medical aid?', 'Many medical aids cover reflexology — ask yours.'), ('Is it safe in pregnancy?', 'Yes, from the second trimester.'),
                             ('Do you work online?', 'Breathwork sessions, yes.'), ('What’s your cancellation policy?', 'Free up to 24 hours before.'),
                             ('Will it hurt?', 'Reflexology is firm but comfortable; tell me if anything’s tender.'), ('How many sessions?', 'Usually 3–6 for lasting change.')]),
])

t.page('booking', 'Book', [
    book('Book a session', 'Choose a session and time.'),
    reach(t, 'booking', 'Ask a question first', 'I reply within a day.', 'Practice room, 12 Dorp Street, Stellenbosch', '071 000 0009'),
    open_hours(t, 'booking', [('08:30', '17:00')] * 4 + [('08:30', '13:00'), ('', ''), ('', '')]),
], menu=False)
menu_items(t, [('Sessions', 'sessions'), ('What I help with', 'help'), ('First visit', 'first-visit'), ('Packages', 'packages'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Sessions', 'sessions'), ('Self-care at home', 'self-care'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
