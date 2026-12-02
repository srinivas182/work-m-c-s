"""Sprint 41 — Beauty & wellness, part B: classic barbershop, street-style studio, mobile barber."""
from lib import *

BARBER_FAQ = [
    ('Do you take walk-ins?', 'Yes, every day. Booking online skips the queue — Saturday mornings get busy.'),
    ('How long does a fade take?', 'About 45 minutes, including the line-up.'),
    ('Do you cut kids’ hair?', 'Yes, from age 2. Weekday afternoons are quietest for little ones.'),
    ('How do you keep things clean?', 'Clippers are disinfected between every client, with a fresh neck strip and towel every time.'),
    ('How can I pay?', 'Card, cash, SnapScan or EFT.'),
    ('Can I book my favourite barber?', 'Yes — choose your barber when you book online.'),
]

# ───────────────────────── Classic barbershop — Signature (Sprint 44) ─────────────────────────
t = T('barbershop', 'barbershop-classic', 'Classic barbershop', 1,
      'Signature: a heritage gentlemen’s barbershop — poster-style first screen, a painted price board, the shave ritual, '
      'the barbers and walk-ins or booking.',
      '#1F3D2B', '#B8893B', 'classic', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_text = 'Proper haircuts and hot towel shaves on the same corner since 2003. Walk-ins welcome.'
t.button = ('Book a cut', '/booking')
t.sample('The Gentlemen’s Chair', 'Hatfield, Pretoria')
t.footer_contact = dict(address='Shop 3, Hatfield Square, Burnett Street, Pretoria', phone='012 000 0004', whatsapp='071 000 0004',
                        instagram='gentlemenschair', hours='Mon–Fri 07:30–18:00\nSat 07:00–15:00 · Sun closed')
hero_img = t.img('hero', 'A heritage barbershop: green leather chairs on a checkered floor', 'A classic barbershop interior, wide (landscape): chairs, mirrors, floor', 'vintage barbershop interior chairs', 'scissors')
chair = t.img('chair', 'A vintage barber chair with copper trim', 'A classic barber chair, close', 'vintage barber chair', 'armchair')
c1 = t.img('cut-1', 'A sharp side part', 'A finished classic cut', 'mens haircut side part', 'scissors')
c2 = t.img('cut-2', 'A clean fade', 'A finished fade', 'black man fade haircut', 'scissors')
c3 = t.img('cut-3', 'A neat beard shape', 'A finished beard shape', 'beard trim barber', 'scissors')
shave = t.img('shave', 'A traditional straight-razor shave', 'A straight-razor shave in a classic shop', 'traditional barber shave razor', 'droplets')
razor = t.img('razor', 'A razor tracing a hairline, in black and white', 'A razor line-up close-up, black and white', 'barber razor hairline black and white', 'scissors')
kid = t.img('kid', 'A boy getting a haircut', 'A child getting a haircut', 'boy haircut barbershop', 'smile')
tools = t.img('tools', 'Combs, clippers and razors', 'Barber tools laid out', 'barber tools clippers razor', 'scissors')
oil = t.img('oil', 'Beard oil being applied', 'Beard oil or balm being applied', 'beard oil man', 'droplets')
barber = t.img('barber', 'A barber at his chair', 'A barber, portrait at his chair', 'black barber portrait', 'user')
elder = t.img('elder', 'The founder in his shop', 'An older barber in his classic shop', 'old barber classic shop', 'user')
green = t.img('green', 'Leather chairs against deep green walls', 'A classic barbershop corner with green walls', 'barbershop green walls vintage', 'store')
mono = t.img('mono', 'A leather barber chair in black and white', 'A black-and-white barber chair, heritage feel', 'black and white barber chair', 'armchair')
cta_img = t.img('cta', 'A barber at work in a warmly lit shop', 'A warm, busy classic barbershop scene (landscape)', 'classic barbershop barber at work', 'scissors')

t.page('home', 'Home', [
    sig(hero('poster', 'Proper haircuts. Proper shaves.',
             'A traditional barbershop where you’re greeted by name, cut with care and out the door on time.',
             ('Book a cut', '/booking'), ('See the price board', '/prices'), [hero_img],
             facts=('Walk-ins welcome', 'Open from 07:30', 'Pensioners R90 on Tuesdays')),
        kicker='Est. 2003 · Hatfield'),
    sig(priced(t, 'home', 'prices', 'The price board', [
        ('Classic cut', 'Scissor or clipper, wash and style.', '40 min', 180),
        ('Skin fade', 'With a razor line-up.', '45 min', 190),
        ('Cut & beard', 'Cut, beard shape and line-up.', '1 hr', 260),
        ('Hot towel shave', 'Straight razor, hot towels, balm.', '40 min', 210),
        ('Beard trim & shape', 'Clippers, scissors and razor line.', '25 min', 120),
        ('Boys’ cut (under 12)', 'Patient, with a lollipop.', '30 min', 130),
    ], note='Pensioners: R90 cuts every Tuesday. Card, cash and SnapScan.'),
        layout='board', kicker='Cuts · Shaves · Beards'),
    sig(image_text('story', 'Three generations in the same chairs', 'Oom Piet opened the shop in 2003 with two chairs and a promise: a proper cut, a fair price and your name remembered. Fathers bring their sons, and some of those sons now bring theirs.\n\nThe leather chairs, the hot towels and the Saturday rugby haven’t changed. The booking has — you can now book your barber online in under a minute.', elder, side='left', button=('Meet the barbers', '/barbers')),
        layout='overlap', kicker='Since 2003', image2=mono['src'], image2Alt=mono['alt']),
    steps('ritual', 'The hot towel shave ritual', [
        ('Hot towel', 'Softens the beard and opens the pores.'),
        ('Oil & lather', 'Pre-shave oil, then a rich lather brushed in.'),
        ('Straight razor', 'Two careful passes, with the grain then across.'),
        ('Cold towel & balm', 'Closes the pores and calms the skin.'),
    ], intro='Forty quiet minutes that might be the best part of your week.'),
    crew(t, 'home', 'The barbers', 'Choose your barber when you book, or take the first chair free.', [
        ('Oom Piet', 'Founder', 'Classic scissor cuts since 1998.', 'elder'),
        ('Sello', 'Senior barber', 'Fades, tapers and razor lines.', 'barber'),
        ('Mandla', 'Barber', 'Beards and hot towel shaves.', ''),
        ('Ruan', 'Barber', 'Long hair, styling and kids.', ''),
    ]),
    sig(gallery('work', 'From our chairs', [shave, c1, c2, razor, c3, chair], intro='Every photo is a client of ours.'),
        layout='editorial', kicker='The work'),
    sig(said(t, 'home', 'What our clients say', [
        ('Been coming since varsity. Twenty years later, still the best cut in Pretoria.', 'Johan P.', 'Classic cut, since 2004', 5),
        ('The hot towel shave is a proper treat. Booked online, no waiting.', 'Thabo M.', 'Hot towel shave', 5),
        ('Patient with my little boy’s first haircut. We’ll be back every month.', 'Lindiwe K.', 'Boys’ cut', 5),
    ]), layout='band', kicker='Regulars'),
    sig(faq('faq', 'Good to know', BARBER_FAQ[:4]), layout='split', kicker='Questions', intro='Walk-ins, booking, kids and payment.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('07:30', '18:00')] * 5 + [('07:00', '15:00'), ('', '')]), layout='visit', kicker='Visit the shop', heading='On the corner since 2003', image=green['src'], imageAlt=green['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'Due for a cut?', 'Book your barber and time in under a minute — or simply walk in.', 'Book a cut', '/booking'),
        layout='photo', kicker='The chair is ready', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Traditional barbershop in Hatfield, Pretoria', seo_description='Classic cuts, fades, beard trims and hot towel shaves. Walk-ins welcome, open from 07:30.')
t.sb('home', 'hours', address='Shop 3, Hatfield Square\nBurnett Street, Pretoria')

t.page('prices', 'Prices', [
    sig(hero('poster', 'The price board', 'Clear prices, no surprises. All cuts include a wash and style.', ('Book a cut', '/booking'), images=[tools]), kicker='Prices'),
    sig(priced(t, 'prices', 'cuts', 'Haircuts', [
        ('Classic cut', 'Scissor or clipper.', '40 min', 160), ('Skin fade', '', '45 min', 170), ('Taper', '', '40 min', 150),
        ('Buzz cut', 'One guard all over.', '20 min', 100), ('Long hair cut & style', '', '50 min', 200), ('Boys’ cut (under 12)', '', '30 min', 110),
        ('Pensioners (Tuesdays)', '', '30 min', 90)]), layout='board', kicker='Cuts'),
    priced(t, 'prices', 'beards', 'Shaves & beards', [
        ('Hot towel shave', '', '40 min', 180), ('Beard trim & shape', '', '25 min', 100), ('Beard line-up', '', '15 min', 70),
        ('Cut & beard', '', '1 hr', 230), ('Cut & hot towel shave', '', '1.25 hrs', 300)]),
    priced(t, 'prices', 'extras', 'Extras', [
        ('Eyebrow tidy', '', '5 min', 30), ('Hot towel face treat', '', '10 min', 60), ('Grey blending', '', '20 min', 150)]),
    sig(cta('book', 'Ready?', 'Choose your barber and time.', 'Book a cut', '/booking'), layout='photo', kicker='Book', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Barbershop prices — cuts, shaves and beards', seo_description='Classic cut R160, skin fade R170, cut & beard R230, hot towel shave R180.')

t.page('shaves', 'Shaves & beards', [
    sig(hero('poster', 'Shaves & beards', 'Straight razors, hot towels and beard shapes that suit your face.', ('Book a shave', '/booking'), images=[shave]), kicker='The ritual'),
    steps('ritual', 'The shave ritual', [
        ('Hot towel', 'Softens the beard and opens the pores.'),
        ('Oil & lather', 'Pre-shave oil, then a rich lather brushed in.'),
        ('Straight razor', 'Two careful passes, with the grain then across.'),
        ('Cold towel & balm', 'Closes the pores and calms the skin.'),
    ]),
    sig(image_text('beard', 'Beard shaping', 'We shape to your jaw and cheekbones, line up with a razor and finish with oil. Growing it out? We’ll keep it tidy through the awkward stage.', c3, side='left', button=('Book a beard trim', '/booking')), layout='overlap', kicker='Beards', image2=oil['src'], image2Alt=oil['alt']),
    faq('faq', 'Shave questions', [
        ('I have sensitive skin — can I have a razor shave?', 'Yes. Tell us, and we use a sensitive-skin lather and a single pass.'),
        ('How often should I trim my beard?', 'Every two to three weeks keeps the shape.'),
        ('What beard oil should I use?', 'A light oil with jojoba or argan, a few drops daily after washing. Our barbers will show you how much.'),
        ('Can I shave myself between visits?', 'Yes — shave with the grain after a warm shower, and use a fresh blade.'),
    ]),
    image_text('oil', 'Beard care between visits', 'Wash your beard two or three times a week, then work in a few drops of oil while it’s damp. Brush it into shape and trim only the stray hairs — leave the outline to us.', oil, button=('Book a beard trim', '/booking')),
    text('tips', 'Shaving at home, the barber’s way', 'Shave after a warm shower when the hair is soft. Use a proper shaving cream rather than soap, lather with a brush to lift the hairs, and always shave with the grain first. Rinse with cold water and finish with an alcohol-free balm.\n\nIf you get razor bumps — common with curly beard hair — try a single-blade razor, never stretch the skin, and leave a little length rather than shaving to the skin. Book a hot towel shave every few weeks to reset your skin.'),
    sig(cta('book', 'Treat yourself', 'A hot towel shave is 40 minutes well spent.', 'Book a shave', '/booking'), layout='photo', kicker='Book a shave', image=razor['src'], imageAlt=razor['alt']),
])

t.page('barbers', 'The barbers', [
    sig(hero('poster', 'Meet the barbers', 'Four barbers, 60 years of experience between them.', ('Book with your barber', '/booking'), images=[green]), kicker='The team'),
    crew(t, 'barbers', 'The team', 'Choose your barber when you book.', [
        ('Oom Piet', 'Founder', 'Classic scissor cuts since 1998.', ''),
        ('Sello', 'Senior barber', 'Fades, tapers and razor lines.', ''),
        ('Mandla', 'Barber', 'Beards and hot towel shaves.', ''),
        ('Ruan', 'Barber', 'Long hair, styling and kids.', ''),
    ]),
    sig(image_text('shop', 'Our shop', 'Leather chairs, a proper wash basin, coffee on the go and the rugby on Saturdays. It’s been the same corner shop since 2003 — just with online booking now.', chair), layout='overlap', kicker='The shop', image2=mono['src'], image2Alt=mono['alt']),
    sig(cta('book', 'Book your barber', 'Online, in under a minute.', 'Book a cut', '/booking'), layout='photo', kicker='Book', image=cta_img['src'], imageAlt=cta_img['alt']),
])

t.page('kids', 'Kids & school cuts', [
    sig(hero('arch', 'Kids’ cuts without the tears', 'Patient barbers, a booster seat and a lollipop at the end.', ('Book a kids’ cut', '/booking'), images=[kid, c1]), kicker='Kids & school cuts'),
    priced(t, 'kids', 'prices', 'Kids’ prices', [
        ('First haircut', 'With a certificate and a lock of hair.', '30 min', 120),
        ('Boys’ cut (under 12)', '', '30 min', 110),
        ('School cut', 'Neat and within school rules.', '30 min', 110),
        ('Teen fade (12–17)', '', '40 min', 140),
    ]),
    text('tips', 'Tips for a happy first cut', 'Come after a nap and a snack, bring a favourite toy, and book a weekday afternoon when it’s quiet. We go at your child’s pace — and we’ll stop and try again next time if they’re not ready.'),
    cta('book', 'Back-to-school cuts', 'Book early in January — slots fill fast.', 'Book a kids’ cut', '/booking'),
])

t.page('gallery', 'Gallery', [
    sig(hero('poster', 'Our work', 'Cuts, fades, beards and shaves from our chairs.', ('Book a cut', '/booking'), images=[chair]), kicker='Gallery'),
    sig(gallery('all', 'Recent cuts', [c1, c2, c3, shave, razor, kid, tools, mono, green]), layout='editorial', kicker='The work'),
    sig(cta('book', 'Like what you see?', 'Book your barber online.', 'Book a cut', '/booking'), layout='photo', kicker='Book', image=cta_img['src'], imageAlt=cta_img['alt']),
])

t.page('faqs', 'FAQs', [
    sig(hero('poster', 'Questions', 'Walk-ins, booking, kids and payment.', ('Book a cut', '/booking'), images=[mono]), kicker='FAQs'),
    faq('faq', 'Good to know', BARBER_FAQ + [('Is there parking?', 'Street parking in front of the shop and in the centre behind us.')]),
])

t.page('booking', 'Book', [
    book('Book your cut', 'Choose your barber and time.'),
    reach(t, 'booking', 'Walk in or call', 'Corner of Burnett and Hilda Street, Hatfield.', 'Shop 3, Hatfield Square, Pretoria', '071 000 0004'),
    open_hours(t, 'booking', [('07:30', '18:00')] * 5 + [('07:00', '15:00'), ('', '')]),
    directions('Find us', 'Next to the bookshop, opposite the Gautrain station'),
], menu=False)
menu_items(t, [('Prices', 'prices'), ('Shaves & beards', 'shaves'), ('Kids', 'kids'), ('The barbers', 'barbers'), ('Gallery', 'gallery'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Prices', 'prices'), ('Book', 'booking')])
t.write()

# ───────────────────────── Street-style studio — Signature Dark (Sprint 44) ─────────────────────────
t = T('barbershop', 'barbershop-studio', 'Street-style studio', 2,
      'Signature Dark: a moody, after-hours fade studio — a full-screen first shot, the work up front, a clean price list, '
      'the barbers and online booking.',
      '#0E7490', '#22D3EE', 'bold', 'soft')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Fades, designs, twists and colour. Open late, six days a week.'
t.button = ('Book now', '/booking')
t.sample('Fade Lab', 'Braamfontein')
t.footer_contact = dict(address='12 Juta Street, Braamfontein, Johannesburg', phone='011 000 0005', whatsapp='071 000 0005',
                        instagram='fadelab.jhb', hours='Mon–Sat 09:00–20:00\nSun 10:00–16:00')
hero_img = t.img('hero', 'Clippers tracing a sharp fade, close up', 'A close-up of a fade being cut (landscape, moody light)', 'barber fade clippers close up', 'scissors')
w1 = t.img('work-1', 'A skin fade with a hard part', 'A finished skin fade, close-up', 'skin fade haircut close up', 'scissors')
w2 = t.img('work-2', 'Barber tools on the station', 'Barber tools, studio detail', 'barber scissors wall', 'scissors')
w3 = t.img('work-3', 'A client after his cut', 'A happy client after his cut', 'black man haircut barbershop smile', 'smile')
w4 = t.img('work-4', 'The studio at work', 'The studio busy with barbers at work', 'barbershop busy barbers', 'users')
design = t.img('design', 'A hair design cut into a fade', 'A hair design / pattern cut into a fade', 'haircut design pattern', 'sparkles')
colour = t.img('colour', 'Bleached and coloured hair', 'A coloured or bleached short haircut', 'men dyed hair blonde', 'palette')
twists = t.img('twists', 'Sponge twists on top', 'Twists or sponge curls with a taper', 'twists haircut men', 'sparkles')
class_img = t.img('class', 'A barber guiding a trainee', 'A barber teaching students', 'barber training class', 'graduation-cap')
mono = t.img('mono', 'A textured crop with a skin fade, in black and white', 'A black-and-white portrait of a fresh cut', 'black and white fade haircut portrait', 'scissors')
neon = t.img('neon', 'The studio after dark, lit by neon', 'The barbershop at night, neon light', 'barbershop neon night', 'store')
back = t.img('back', 'A fresh fade from behind', 'A fade from behind, close', 'fade haircut back of head', 'scissors')
blend = t.img('blend', 'Clippers blending a fade', 'Clippers blending, close-up', 'clippers blending fade', 'scissors')
crop = t.img('crop', 'A barber shaping a textured crop', 'A barber cutting a textured crop', 'barber textured crop', 'scissors')

t.page('home', 'Home', [
    promo('promo', 'Students: R20 off any cut Monday to Wednesday with your student card.', 'Book now', '/booking'),
    sig(hero('editorial', 'Sharp lines. Late nights.', 'Fades, designs, twists and colour by barbers who live for the detail — open until 20:00.',
             ('Book now', '/booking'), ('See the work', '/work'), [hero_img],
             facts=('Open until 20:00', 'Book your barber online', 'Students R20 off, Mon–Wed')),
        kicker='Fade Lab · Braamfontein'),
    marquee('ribbon', ['Skin fades', 'Tapers', 'Designs', 'Sponge twists', 'Bleach & colour', 'Beards', 'Line-ups']),
    sig(gallery('work', 'The work', [mono, design, twists, colour, back, w1], intro='Fresh off the chair, every day. Tap a photo to see it full screen.'),
        layout='editorial', kicker='Portfolio'),
    sig(priced(t, 'home', 'prices', 'Prices', [
        ('Skin fade', 'With line-up and hot towel.', '45 min', 200),
        ('Taper / drop fade', 'Clean, natural blend.', '45 min', 190),
        ('Fade & beard', 'Fade, beard shape and line-up.', '1 hr', 270),
        ('Hair design', 'Added to any cut, from.', '20 min', 60, True),
        ('Sponge twists / curls', 'Cut plus twists.', '1 hr', 280),
        ('Bleach & tone', 'Short hair, bond-protected.', '1.5 hrs', 520),
    ], intro='Every cut includes a hot towel and styling.', note='Students: R20 off Monday to Wednesday with a valid student card.'),
        layout='columns', kicker='The menu'),
    cards(t, 'home', 'services', 'What we do', 'Three things we’re known for', [
        ('Fades & tapers', 'Clean blends and crisp lines that grow out right.', blend, 190, '/prices'),
        ('Designs & colour', 'Hard parts, freehand patterns, bleach and bold colour.', design, 60, '/designs'),
        ('The academy', 'Six-week barbering courses and fade masterclasses.', class_img, 1500, '/academy'),
    ], intro='Show us a photo on WhatsApp before you come, and your barber will tell you what works.'),
    sig(crew(t, 'home', 'The barbers', 'Six barbers, each with their own style. Pick yours when you book.', [
        ('Tumi “Blendz”', 'Head barber', 'Skin fades and designs.', 'mono'),
        ('Kagiso', 'Barber', 'Twists, curls and tapers.', 'crop'),
        ('Junior', 'Barber', 'Colour and bleach.', 'colour'),
    ]), layout='portraits', kicker='The crew'),
    sig(said(t, 'home', 'What clients say', [
        ('Cleanest fade in Joburg and they’re open late. My barber knows my cut by heart now.', 'Kamo D.', 'Skin fade', 5),
        ('Got a design for my birthday — everyone asked where I got it done.', 'Lebo M.', 'Hair design', 5),
        ('Student discount, quick service, great music. What more do you want?', 'Neo T.', 'Taper', 5),
    ]), layout='spotlight', kicker='Word on the street'),
    sig(gallery('insta', 'On the gram', [back, design, w1, twists, blend, mono]), layout='strip', kicker='@fadelab.jhb', linkLabel='', linkHref=''),
    sig(faq('faq', 'Quick answers', BARBER_FAQ[:4]), layout='split', kicker='FAQs', intro='Walk-ins, booking, designs and colour.', linkLabel='Message us on WhatsApp', linkHref='/booking'),
    sig(cta('book', 'Your barber is waiting.', 'Book in a minute — or slide into our WhatsApp with a photo of the cut you want.', 'Book now', '/booking'),
        layout='photo', kicker='After hours', image=neon['src'], imageAlt=neon['alt']),
], seo_title='Barber in Braamfontein — fades, designs, twists, colour', seo_description='Skin fades, hair designs, twists and colour. Open until 20:00. Book your barber online.')
t.sb('home', 'insta', linkLabel='Follow @fadelab.jhb on Instagram', linkHref='https://instagram.com/fadelab.jhb')

t.page('work', 'The work', [
    sig(hero('editorial', 'The work.', 'Every cut here was done in our studio.', ('Book this look', '/booking'), images=[back]), kicker='Portfolio'),
    sig(gallery('fades', 'Fades & tapers', [w1, back, blend, mono, hero_img, crop]), layout='editorial', kicker='Fades'),
    sig(gallery('more', 'Designs, twists & colour', [design, twists, colour, w2, w3, w4]), layout='editorial', kicker='Designs'),
    sig(gallery('studio', 'In the studio', [neon, class_img, w4, w2, blend, crop]), layout='strip', kicker='The studio'),
    sig(cta('book', 'Saw something you like?', 'Screenshot it and show your barber.', 'Book now', '/booking'), layout='photo', kicker='Book', image=neon['src'], imageAlt=neon['alt']),
])

t.page('prices', 'Prices', [
    sig(hero('editorial', 'Prices.', 'Every cut includes a hot towel and styling.', ('Book now', '/booking'), images=[blend]), kicker='The menu'),
    sig(priced(t, 'prices', 'cuts', 'Cuts', [
        ('Skin fade', '', '45 min', 180), ('Taper / drop fade', '', '45 min', 170), ('Buzz & line-up', '', '25 min', 110),
        ('Scissor cut', '', '45 min', 190), ('Kids’ cut (under 12)', '', '30 min', 120), ('Student cut (Mon–Wed)', 'With student card.', '45 min', 150)]), layout='columns', kicker='Cuts'),
    sig(priced(t, 'prices', 'beard', 'Beards', [('Beard line-up', '', '15 min', 80), ('Beard shape & hot towel', '', '30 min', 120), ('Fade & beard', '', '1 hr', 240)]), layout='columns', kicker='Beards'),
    sig(priced(t, 'prices', 'extras', 'Designs, twists & colour', [
        ('Hair design', 'From.', '20 min', 50, True), ('Sponge twists', 'Cut plus twists.', '1 hr', 250), ('Black dye / enhancement', '', '20 min', 100),
        ('Bleach & tone', 'Short hair.', '1.5 hrs', 450), ('Colour design', 'From.', '2 hrs', 600, True)]), layout='columns', kicker='Extras'),
    sig(cta('book', 'Ready?', 'Choose your barber and time.', 'Book now', '/booking'), layout='photo', kicker='Book', image=neon['src'], imageAlt=neon['alt']),
])

t.page('designs', 'Designs & colour', [
    sig(hero('editorial', 'Designs & colour.', 'Patterns, parts, twists and bold colour.', ('Book a design', '/booking'), images=[design]), kicker='Designs & colour'),
    features('options', 'What we do', [
        ('sparkles', 'Hard parts & lines', 'A crisp razor part to sharpen any fade.'),
        ('sparkles', 'Patterns', 'Freehand designs, from simple to full pieces.'),
        ('palette', 'Bleach & colour', 'Platinum, blonde or bold colour, toned properly.'),
        ('scissors', 'Twists & curls', 'Sponge twists and defined curls on top.'),
        ('droplets', 'Enhancements', 'Natural-looking line enhancement that washes out.'),
        ('shield', 'Scalp-safe products', 'Gentle bleach with scalp protection.'),
    ]),
    image_text('twists', 'Twists & curls', 'Grow it out on top, keep it sharp on the sides. We cut, sponge and define — and show you how to keep it at home.', twists, side='left'),
    faq('faq', 'Colour questions', [
        ('Will bleach damage my hair?', 'We use a bond protector and lift slowly. Short hair grows out fast if you change your mind.'),
        ('How long does a design last?', 'About one to two weeks before it softens.'),
    ]),
    sig(cta('book', 'Try something new', 'Show us a photo when you book.', 'Book now', '/booking'), layout='photo', kicker='Book', image=neon['src'], imageAlt=neon['alt']),
])

t.page('barbers', 'Barbers', [
    sig(hero('editorial', 'The barbers.', 'Six barbers, each with their own style.', ('Book your barber', '/booking'), images=[neon]), kicker='The crew'),
    crew(t, 'barbers', 'Meet the team', 'Pick your barber when you book.', [
        ('Tumi “Blendz”', 'Head barber', 'Skin fades and designs.', ''), ('Kagiso', 'Barber', 'Twists, curls and tapers.', ''),
        ('Junior', 'Barber', 'Colour and bleach.', ''), ('Musa', 'Barber', 'Beards and line-ups.', '')]),
    said(t, 'barbers', 'Shout-outs', [('Tumi has kept my fade sharp for three years.', 'Andile R.', 'Skin fade', 5)]),
    sig(cta('book', 'Book your barber', 'Online, in a minute.', 'Book now', '/booking'), layout='photo', kicker='Book', image=neon['src'], imageAlt=neon['alt']),
])

t.page('academy', 'Barber academy', [
    sig(hero('editorial', 'Learn to cut.', 'Six-week barbering courses for beginners and refreshers for working barbers.', ('Ask about the next intake', '/booking'), images=[class_img]), kicker='Academy'),
    offers(t, 'academy', 'courses', 'Courses', [
        ('Beginner barbering', ['6 weeks, Saturdays', 'Clippers, fades, line-ups', 'Your own starter kit', 'Certificate'], 6500, True, 'Ask about dates', '/booking'),
        ('Fade masterclass', ['One day', 'Skin fades and blending', 'For working barbers'], 1500, False, 'Ask about dates', '/booking'),
    ]),
    text('details', 'What you’ll learn', 'Clipper handling, guards and blending, skin fades and tapers, line-ups and beard work, hygiene and how to build your own client list. Every class is hands-on with real clients in the final weeks.'),
])

care_img = t.img('care', 'A client checking his fresh cut in the mirror', 'A client checking his cut in the mirror', 'man looking mirror barbershop haircut', 'sparkles')
line_img = t.img('lineup', 'A razor line-up close-up', 'A barber doing a razor line-up, close-up', 'barber line up razor', 'scissors')
t.page('fade-care', 'Fade care guide', [
    hero('split', 'Keep your fade fresh for longer', 'Simple habits from our barbers to keep your cut sharp between visits.', ('Book your next cut', '/booking'), images=[care_img]),
    text('guide', 'How long does a fade last?', 'A skin fade looks its sharpest for about a week and starts to soften in the second. Most of our regulars come in every two to three weeks; if you’re on a tight budget, a line-up in between (R80) keeps you looking fresh for half the price of a full cut.\n\nYour hair type matters too. Coarse, fast-growing hair loses the blend quicker than fine hair, and a high fade grows out faster than a low or mid fade. Tell your barber how often you can come in, and they’ll suggest the fade height and length on top that will still look good on day 20.'),
    steps('habits', 'Daily habits that help', [
        ('Sleep in a durag or silk cap', 'Stops friction that dulls waves and twists.'),
        ('Moisturise the top, not the sides', 'A light leave-in keeps hair soft without greasy sides.'),
        ('Brush waves in the right direction', 'Little and often — follow the pattern your barber cut.'),
        ('Don’t line up at home', 'One slip of the trimmer can push your hairline back for weeks.'),
    ]),
    image_text('lineup', 'Why the line-up matters', 'Your line-up frames your face. We follow your natural hairline rather than pushing it back — so it grows out evenly and your edges stay healthy.', line_img, side='left'),
    faq('faq', 'Care questions', [
        ('Can I wash my hair the day of my cut?', 'Yes — we wash after the cut anyway. Come with clean, product-free hair if you can.'),
        ('Should I use oil on my scalp?', 'A few drops of a light oil, a few times a week, is enough. Heavy grease clogs the scalp.'),
        ('What helps waves form?', 'Short hair, a firm brush, a durag at night and patience — it takes four to six weeks.'),
    ]),
    sig(cta('book', 'Due for a touch-up?', 'Book your barber online.', 'Book now', '/booking'), layout='photo', kicker='Book', image=neon['src'], imageAlt=neon['alt']),
], seo_title='Fade care guide — keep your cut sharp', seo_description='How long a fade lasts, daily habits, waves and line-ups, from our barbers.', menu=False)
t.page('faqs', 'FAQs', [
    sig(hero('editorial', 'FAQs.', 'Walk-ins, booking, designs and colour.', ('Book now', '/booking'), images=[mono]), kicker='Questions'),
    faq('faq', 'Questions', BARBER_FAQ + [('Do you have a student discount?', 'R20 off any cut Monday to Wednesday with your student card.')]),
])

t.page('booking', 'Book', [
    book('Book your cut', 'Choose your barber and a time.'),
    reach(t, 'booking', 'Or slide into our WhatsApp', 'Send a photo of the cut you want.', '12 Juta Street, Braamfontein, Johannesburg', '071 000 0005'),
    open_hours(t, 'booking', [('09:00', '20:00')] * 6 + [('10:00', '16:00')]),
], menu=False)
menu_items(t, [('The work', 'work'), ('Prices', 'prices'), ('Designs & colour', 'designs'), ('Barbers', 'barbers'), ('Academy', 'academy'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Prices', 'prices'), ('Fade care guide', 'fade-care'), ('Book', 'booking')])
t.write()

# ───────────────────────── Mobile barber — Signature (Sprint 44) ─────────────────────────
t = T('barbershop', 'barbershop-mobile', 'Mobile barber', 3,
      'Signature: bright and practical — the barbershop that comes to you, how it works in three steps, visit types, '
      'clear prices, where we go and booking.',
      '#065F46', '#F59E0B', 'technical', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Haircuts at home, at the office and before the big day — across Johannesburg South, seven days a week.'
t.button = ('Book a home visit', '/booking')
t.sample('Cuts On The Move', 'Johannesburg South')
t.footer_contact = dict(address='Mobile across Johannesburg South — based in Mondeor', phone='011 000 0006', whatsapp='071 000 0006',
                        instagram='cutsonthemove', hours='Every day 07:00–20:00, by booking')
hero_img = t.img('hero', 'A barber cutting a boy’s hair outdoors in natural light', 'A barber cutting hair outdoors or at a client’s home, natural light', 'barber haircut outdoors natural light', 'scissors')
event = t.img('event', 'A barber cutting before an event', 'A barber cutting hair at an event or wedding prep', 'barber outdoors haircut', 'party-popper')
kit = t.img('kit', 'The mobile barber kit', 'A mobile barber’s kit: clippers, cape, mirror', 'barber clippers kit', 'briefcase', decorative=True)
office = t.img('office', 'A haircut at the office', 'A haircut set up in an office', 'haircut at office', 'building-2')
family = t.img('family', 'A father and son after their cuts', 'Father and son, fresh cuts at home', 'father son haircut', 'users')
van = t.img('van', 'The barber setting up for a home visit', 'A mobile barber arriving with his kit bag', 'barber with bag arriving home visit', 'car')
senior = t.img('senior', 'An older gentleman getting a cut at home', 'An elderly man getting a haircut at home', 'elderly man haircut home', 'heart')
kidcut = t.img('kidcut', 'A child having his hair cut, calm and smiling', 'A child getting a haircut, bright and calm', 'child haircut barber bright', 'smile')
client = t.img('client', 'A young man getting a fresh cut', 'A client getting a fresh cut, bright light', 'young man haircut bright', 'scissors')

t.page('home', 'Home', [
    sig(hero('split', 'The barbershop comes to you.', 'Fresh cuts at home, at the office or before your big day — no queues, no traffic, no lost Saturday.',
             ('Book a home visit', '/booking'), ('Where we go', '/areas'), [hero_img],
             facts=('Joburg South & surrounds', 'Evenings & weekends', 'Family discounts')),
        kicker='Mobile barber · 7 days a week'),
    steps('how', 'How it works', [
        ('Book online or on WhatsApp', 'Choose the cuts, the address and a time.'),
        ('We arrive with everything', 'Chair, cape, clippers, mirror and a clean-up kit.'),
        ('Cut, clean, done', 'We leave the space exactly as we found it.'),
    ], intro='Three steps, and nobody leaves the house.'),
    cards(t, 'home', 'visits', 'Visits', 'Wherever you need a cut', [
        ('At home', 'Busy families, older parents and anyone who’d rather not queue.', family, 250, '/home-visits'),
        ('Weddings & events', 'Grooms, groomsmen and matric boys, fresh for every photo.', event, 650, '/events'),
        ('At the office', 'A monthly barber day that keeps your team sharp.', office, 160, '/plans'),
    ], intro='One barber, the whole kit, at your door.'),
    sig(priced(t, 'home', 'prices', 'Home visit prices', [
        ('Cut at home', 'One person, set-up included.', '45 min', 280),
        ('Each extra person', 'Same visit.', '30 min', 170),
        ('Cut & beard', 'With a hot towel.', '1 hr', 350),
        ('Kids’ cut (same visit)', 'Patient and quick.', '30 min', 140),
        ('Senior’s cut', 'Over 65, at home or in care.', '30 min', 200),
        ('Office visit (5+ people)', 'Per person.', '30 min', 180),
    ], intro='No call-out fee within 15 km.', note='Further than 15 km: R6 per km. Card, cash, SnapScan or EFT.'),
        layout='columns', kicker='Prices'),
    sig(features('why', 'Why families book us', [
        ('clock', 'Save hours', 'No driving, no queue, no Saturday lost.'),
        ('users', 'The whole family', 'Everyone cut in one visit, at family prices.'),
        ('heart', 'Kind to older clients', 'Patient cuts for parents and grandparents at home or in care.'),
        ('shield', 'Hygienic kit', 'Disinfected tools and a fresh cape for every person.'),
        ('calendar', 'Evenings & weekends', 'Visits from 07:00 to 20:00, seven days a week.'),
        ('message', 'WhatsApp updates', 'We tell you when we’re on our way.'),
    ]), layout='numbered', kicker='The difference'),
    said(t, 'home', 'Happy clients', [
        ('My dad can’t get to a barber anymore. They’re so patient with him.', 'Naledi P.', 'Home visit', 5),
        ('Four boys cut in an hour on a Sunday. Life-changing.', 'Trevor M.', 'Family visit', 5),
        ('The groomsmen looked sharp in every photo.', 'Sizwe & Thandi', 'Wedding', 5),
    ]),
    where(t, 'home', 'Where we go', 'Johannesburg South and nearby — no call-out fee within 15 km of Mondeor.', ['Mondeor', 'Glenvista', 'Alberton', 'Mulbarton', 'Ridgeway', 'Soweto', 'Meyersdal', 'Bassonia']),
    faq('faq', 'Questions', [
        ('What do I need to provide?', 'Just a chair-sized space near a plug. We bring everything else and clean up.'),
        ('Is there a call-out fee?', 'No, within 15 km. Further away it’s R6 per km.'),
        ('Do you come in the evening?', 'Yes, until 20:00, seven days a week.'),
        ('Can you cut someone in a care home?', 'Yes — we visit care homes and work around wheelchairs and beds.'),
    ]),
    sig(cta('book', 'Skip the queue for good.', 'Book your home visit now — we’ll WhatsApp you when we’re on our way.', 'Book a home visit', '/booking'),
        kicker='Book', image=family['src'], imageAlt=family['alt']),
], seo_title='Mobile barber in Johannesburg South', seo_description='Haircuts at home, the office or your event. Family discounts, evenings and weekends.')

t.page('home-visits', 'Home visits', [
    hero('split', 'Haircuts at home', 'For busy families, older parents and anyone who’d rather not queue.', ('Book a home visit', '/booking'), images=[family]),
    priced(t, 'home-visits', 'prices', 'Prices', [
        ('First person', '', '45 min', 250), ('Each extra person', '', '30 min', 150), ('Kids’ cut', '', '30 min', 120),
        ('Senior’s cut', 'Over 65.', '30 min', 180), ('Beard trim', '', '20 min', 100)]),
    image_text('seniors', 'Caring for older clients', 'We’re patient, gentle and happy to work around a wheelchair or bed. Many of our clients are parents and grandparents who can’t easily get to a barbershop.', senior),
    image_text('arrive', 'On time, with everything we need', 'We arrive with a cape, clippers, a mirror, a dust sheet and a hand vacuum, set up in about ten minutes and leave the room as we found it. You’ll get a WhatsApp when we’re on our way.', van, side='left'),
    sig(cta('book', 'Book a home visit', 'Choose a time that suits your family.', 'Book now', '/booking'), kicker='Book', image=client['src'], imageAlt=client['alt']),
])

t.page('events', 'Weddings & events', [
    hero('split', 'Fresh for the big day', 'Grooms, groomsmen, matric boys and corporate events.', ('Ask for a quote', '/booking'), images=[event]),
    offers(t, 'events', 'packages', 'Event packages', [
        ('Groom', ['Cut, beard and hot towel', 'At your venue or home'], 650, False, 'Ask for a quote', '/booking'),
        ('Groom + 5', ['Groom package', '5 groomsmen cuts', 'Two barbers'], 1900, True, 'Ask for a quote', '/booking'),
        ('Matric boys (4+)', ['Cuts at one home', 'Line-ups and designs'], 200, False, 'Ask for a quote', '/booking'),
    ], intro='Prices per package; matric per person.'),
    sig(cta('quote', 'Planning an event?', 'Tell us the date, venue and how many heads.', 'Ask for a quote', '/booking'), kicker='Book', image=client['src'], imageAlt=client['alt']),
])

t.page('plans', 'Office & family plans', [
    hero('split', 'Monthly plans', 'A barber day for your office, or a monthly family visit.', ('Ask about a plan', '/booking'), images=[office]),
    offers(t, 'plans', 'plans', 'Plans', [
        ('Family monthly', ['One visit a month', 'Up to 4 people', 'Priority weekend slots'], 650, True, 'Start a plan', '/booking'),
        ('Office barber day', ['One day a month', '10–20 cuts', 'Paid by company or staff'], 1600, False, 'Ask about a plan', '/booking'),
    ]),
    image_text('kit', 'Everything we bring', 'Folding chair, capes, clippers, trimmers, mirror, hot towels and a clean-up kit. You won’t find a hair when we leave.', kit, side='left'),
])

t.page('areas', 'Where we go', [
    sig(hero('split', 'Where we go', 'No call-out fee within 15 km of Mondeor.', ('Book a home visit', '/booking'), images=[van]), kicker='Areas'),
    where(t, 'areas', 'Areas we cover', 'Further? Ask us — R5 per km beyond 15 km.', ['Mondeor', 'Glenvista', 'Alberton', 'Mulbarton', 'Ridgeway', 'Soweto', 'Meyersdal', 'Bassonia', 'Turffontein', 'Linmeyer']),
    sig(cta('book', 'In our area?', 'Book your visit.', 'Book now', '/booking'), kicker='Book', image=client['src'], imageAlt=client['alt']),
])

t.page('about', 'About', [
    hero('split', 'Hi, I’m Bongani', 'Barber for 11 years, mobile since 2020.', ('Book a home visit', '/booking'), images=[kit]),
    text('story', 'Why I went mobile', 'During lockdown I started cutting for neighbours who couldn’t get to a shop — especially the elderly. People loved the convenience, so I kept going. Today two barbers cover Joburg South, seven days a week.'),
    crew(t, 'about', 'The barbers', '', [('Bongani', 'Founder', 'Fades and family cuts.', ''), ('Lucky', 'Barber', 'Events and beards.', '')]),
])

groom_img = t.img('groom', 'A groom getting a final touch-up', 'A groom getting a haircut or touch-up on his wedding day', 'groom haircut wedding day', 'gem')
boy_img = t.img('boy', 'A boy getting a cut at home', 'A boy getting a haircut at home', 'boy haircut at home', 'smile')
cape_img = t.img('cape', 'A barber’s cape and clippers ready', 'Barber cape and clippers ready for a home visit', 'barber cape clippers', 'scissors')
t.page('prepare', 'Before your visit', [
    hero('split', 'Getting ready for your home visit', 'Everything you need to know so your visit runs smoothly.', ('Book a home visit', '/booking'), images=[cape_img]),
    text('space', 'Where should we set up?', 'We need a space about two metres square near a plug point — a kitchen, patio, garage or bathroom works well. Hard floors are easiest to clean, but we bring a mat for carpets. Good light helps: a spot near a window or under a bright light is perfect.\n\nWe bring our own folding chair, capes, clippers, trimmers, mirror and clean-up kit, and we sweep and wipe down before we leave. You won’t find a single hair afterwards.'),
    steps('timing', 'Planning the time', [
        ('One person', 'About 45 minutes including set-up and clean-up.'),
        ('A family of four', 'About two hours — we cut back-to-back.'),
        ('Kids first', 'We start with the little ones while they’re still patient.'),
        ('Older clients', 'We go slowly and take breaks when needed.'),
    ]),
    image_text('kids', 'Kids at home are calmer', 'Children are often far more relaxed at home than in a busy barbershop — on the couch, with their own cartoons. We take it slowly and make it fun.', boy_img, side='left'),
    image_text('weddings', 'On your wedding morning', 'We arrive at your venue or hotel with time to spare, cut the groomsmen first and the groom last, so you’re freshest for photos.', groom_img, button=('Event packages', '/events')),
    faq('faq', 'Visit questions', [
        ('Do you need water?', 'Just access to a tap for a quick rinse of the comb. We bring spray bottles.'),
        ('What if it rains?', 'We’ll move indoors — a garage or kitchen is fine.'),
        ('Can you cut outdoors?', 'Yes, in good weather a patio or garden is lovely.'),
    ]),
], seo_title='Preparing for your mobile barber visit', seo_description='Where to set up, how long it takes and what we bring.', menu=False)
t.page('faqs', 'FAQs', [
    sig(hero('split', 'FAQs', 'How home visits work.', ('Book a home visit', '/booking'), images=[client]), kicker='Questions'),
    faq('faq', 'Questions', [
        ('What do I need to provide?', 'A small space near a plug. We bring the rest.'),
        ('Is there a call-out fee?', 'No, within 15 km.'),
        ('How do I pay?', 'Card machine, SnapScan, cash or EFT.'),
        ('Can you cut someone in a wheelchair or bed?', 'Yes, we do it often.'),
        ('What if I need to cancel?', 'Let us know 12 hours before, free of charge.'),
        ('Do you do weekends?', 'Yes, seven days, 07:00–20:00.'),
    ]),
])

t.page('booking', 'Book', [
    book('Book a visit', 'Choose the cuts, your address and a time.'),
    reach(t, 'booking', 'Or WhatsApp us', 'Tell us how many heads and where.', 'Mobile — Johannesburg South', '071 000 0006'),
    open_hours(t, 'booking', [('07:00', '20:00')] * 7, note='Seven days a week.'),
], menu=False)
menu_items(t, [('Home visits', 'home-visits'), ('Events', 'events'), ('Plans', 'plans'), ('Where we go', 'areas'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Where we go', 'areas'), ('Before your visit', 'prepare'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
