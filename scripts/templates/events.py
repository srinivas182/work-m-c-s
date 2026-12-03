"""Events & creative — Signature (Sprint 60): photographer, venue & event planner, DJ & sound hire.

Judged against the ThemeForest leaders (Kalium, Oshine, Photon for photographers; Weddingdir, Planiwed, Eventchamp for
venues and planners; Spinr, DJ Party, Sonance for DJs): full-screen galleries, packages, a date-check form, testimonials,
mixes and a booking calendar. Their weaknesses for our market: galleries so heavy they never load on mobile data, no
prices (so every enquiry is a tyre-kicker), nothing on deposits, load-shedding backup or travel fees, and no WhatsApp.
Three looks, each its own:
  · a photographer in ink and warm stone, a huge name over staggered portraits (Atelier type);
  · a venue and planner in sage and blush, the reception spread across the screen with “planning a…” chips (Brasserie);
  · a DJ and sound-hire crew in violet and cyan on black, the name set huge over the party (Bold type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Photographer — Signature runway ─────────────────────────
t = T('events-creative', 'events-photographer', 'Photographer & events portfolio', 1,
      'Signature runway: a photographer — the studio name huge over three staggered portraits, weddings, families and '
      'portraits, packages with prices, the process, a fast portfolio and date checks.',
      '#1C1917', '#D6D3D1', 'atelier', 'square')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Wedding, family and portrait photography in Johannesburg and across South Africa — natural, joyful and printed to last.'
t.button = ('Check my date', '/enquire')
t.sample('Zuri Studio', 'Johannesburg')
t.footer_contact = dict(address='Studio 4, 44 Stanley Avenue, Milpark, Johannesburg', phone='011 000 0060', whatsapp='082 000 0060',
                        email='hello@zuristudio.co.za', hours='Studio by appointment\nShoots seven days a week')
z_couple = t.img('couple', 'A bride and groom under a tree in the garden', 'Weddings (portrait)', 'african wedding couple garden', 'heart')
z_family = t.img('family', 'A family portrait with a newborn', 'Families (portrait)', 'african family portrait newborn', 'users')
z_bride = t.img('bride', 'A bride smiling in soft light', 'Portraits (portrait)', 'african bride portrait', 'camera')
z_walk = t.img('walk', 'The couple walking hand in hand', 'The walk (portrait)', 'wedding couple walking garden', 'heart')
z_bench = t.img('bench', 'The couple laughing on a garden bench', 'Candid (landscape)', 'wedding couple bench laughing', 'heart')
z_dress = t.img('dress', 'The bride’s dress spread across the lawn', 'Details (portrait)', 'wedding dress lawn train', 'sparkles')
z_tree = t.img('tree', 'Bride and groom framed by the trees', 'Couples (portrait)', 'bride groom trees', 'trees')
z_newborn = t.img('newborn', 'A newborn sleeping in a soft wrap', 'Newborns (portrait)', 'newborn baby sleeping wrap', 'baby')
z_home = t.img('home', 'Parents and children on the couch at home', 'At home (landscape)', 'african family couch portrait', 'home')
z_dad = t.img('dad', 'A father holding his newborn', 'Fathers (portrait)', 'african father newborn', 'heart')
z_mother = t.img('mother', 'A mother cradling her baby', 'Mothers (portrait)', 'african mother baby portrait', 'heart')
z_kente = t.img('kente', 'A portrait in a kente dress', 'Portraits (portrait)', 'african woman kente dress portrait', 'camera')
z_party = t.img('party', 'The bridesmaids in red', 'Bridal party (landscape)', 'african bridesmaids red dresses', 'users')
z_robes = t.img('robes', 'The bride and her friends getting ready', 'Getting ready (landscape)', 'african bridal party robes', 'sparkles')

t.page('home', 'Home', [
    sig(hero('runway', 'Zuri Studio', 'Wedding, family and portrait photography in Johannesburg — natural, joyful and unposed, with your gallery delivered in three weeks and prints that last a lifetime.',
             ('Check my date', '/enquire'), ('See the portfolio', '/portfolio'), [z_couple, z_family, z_bride], facts=('Weddings from R14,500', 'Gallery in three weeks', 'Travel anywhere in SA')),
        kicker='Photography · Johannesburg'),
    statement('promise', 'How we work', 'We don’t line you up and say cheese. We get to know you, find the best light and catch the moments you’ll want to remember — the laugh, the tears, your grandmother dancing.',
              signature='Naledi Dube, photographer'),
    sig(gallery('weddings', 'Weddings', [z_walk, z_bench, z_dress, z_tree, z_party, z_robes]), layout='editorial', kicker='Recent work', linkLabel='Full portfolio', linkHref='/portfolio'),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Wedding essentials', ['6 hours of coverage', '400+ edited photos', 'Online gallery for guests'], 14500, False, 'Check my date', '/enquire'),
        ('Wedding story', ['Full day, two photographers', '700+ edited photos', 'A 30 × 30 cm album'], 24500, True, 'Check my date', '/enquire'),
        ('Family session', ['1 hour at home or outdoors', '40 edited photos', 'Three prints'], 2950, False, 'Book a session', '/enquire')])),
    sig(features('why', 'Why couples choose Zuri', [('camera', 'Natural light', 'Warm, true-to-skin colour — no orange filters.'), ('clock', 'Three weeks', 'Your full gallery, with sneak peeks in 48 hours.'),
                                                    ('shield', 'Backed up twice', 'Two cards in every camera, and cloud backup the same night.')]), layout='numbered', kicker='Why us'),
    sig(image_text('families', 'Families, newborns and milestones', 'From the first week home to a grandparent’s eightieth, we photograph families at home or in the studio — relaxed, patient with little ones, and finished in time for the frame.', z_home, side='left',
                   button=('Family sessions', '/families')),
        layout='overlap', kicker='Families', image2=z_newborn['src'], image2Alt=z_newborn['alt']),
    stats('numbers', 'Since 2015', [('320+', 'weddings'), ('1,100+', 'family sessions'), ('3 weeks', 'gallery delivery'), ('5.0', 'average Google rating')]),
    sig(said(t, 'home', 'Clients say', [('We cried looking at our gallery. Naledi caught every moment we didn’t even know happened.', 'Thabo & Lindi', 'Wedding, Magaliesberg', 5),
                                        ('So patient with our newborn — and the photos are on every wall in our house.', 'The Okafor family', 'Newborn session', 5),
                                        ('She made my 70-year-old mother feel like a model.', 'Busisiwe N.', 'Family portrait', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('How far ahead should we book?', 'Most couples book 9 to 12 months ahead — we take a 30% deposit to hold the date.'),
                                 ('Do you travel?', 'Anywhere in South Africa; travel is free within 80 km of Johannesburg.'),
                                 ('Do we get the raw files?', 'No — but you get every good photo, fully edited, in high resolution.')]),
        layout='split', kicker='Good to know', intro='Booking, travel and files.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('date', 'Is your date still free?', 'Tell us the date and venue — we’ll reply within a day.', 'Check my date', '/enquire'),
        layout='photo', kicker='Enquire', image=z_tree['src'], imageAlt=z_tree['alt']),
], seo_title='Wedding and family photographer in Johannesburg — Zuri Studio', seo_description='Natural, joyful wedding, family and portrait photography in Johannesburg and across South Africa. Packages from R2,950 and galleries in three weeks.')


def zs_hero(heading, text, photos, button=('Check my date', '/enquire')):
    return sig(hero('runway', heading, text, button, ('See the portfolio', '/portfolio'), images=photos, facts=('Weddings from R14,500', 'Gallery in three weeks', 'Travel anywhere in SA')),
               kicker='Zuri Studio')


t.page('portfolio', 'Portfolio', [
    zs_hero('Portfolio', 'Weddings, families and portraits from the last year.', [z_bench, z_kente, z_mother]),
    gallery('all', 'Portfolio', [z_couple, z_walk, z_bench, z_dress, z_tree, z_party, z_robes, z_family, z_home, z_dad, z_kente, z_bride]),
])

t.page('weddings', 'Weddings', [
    zs_hero('Weddings', 'From getting ready to the last dance.', [z_walk, z_dress, z_robes]),
    steps('day', 'Your wedding day', [('Getting ready', 'Details, dresses and nervous laughs.'), ('Ceremony', 'Unobtrusive, no flash.'),
                                      ('Portraits', '30 minutes in the best light.'), ('Reception', 'Speeches, dances and the party.')]),
    text('traditional', 'Traditional and white weddings', 'Many of our couples have two ceremonies — a traditional wedding and a white wedding — sometimes in different provinces. We photograph both, and our packages can be split across two days.'),
])

t.page('families', 'Families', [
    zs_hero('Families & newborns', 'At home, outdoors or in the studio.', [z_family, z_dad, z_newborn]),
    sig(priced(t, 'families', 'prices', 'Family prices', [
        ('Family session', '1 hour, 40 edited photos.', '1 hr', 2950, False), ('Newborn session', 'In your home, first two weeks.', '2–3 hrs', 3950, False),
        ('Milestone portrait', 'Birthdays, graduations, anniversaries.', '45 min', 1950, False), ('Extended family', 'Up to 20 people.', '2 hrs', 4950, False)]),
        layout='columns', kicker='Prices'),
])

t.page('process', 'How it works', [
    zs_hero('How it works', 'From first message to framed prints.', [z_tree, z_home, z_kente]),
    steps('steps', 'Step by step', [('Enquire', 'Tell us your date and plans.'), ('Book', 'A 30% deposit holds the date.'),
                                    ('Plan', 'A call a month before to plan timings.'), ('Deliver', 'An online gallery in three weeks.')]),
])

t.page('about', 'About', [
    zs_hero('About Zuri', '“Zuri” means beautiful. That’s what we look for in every frame.', [z_bride, z_mother, z_couple]),
    statement('story', 'Our story', 'I started photographing my cousins’ weddings with a borrowed camera. Ten years later, Zuri is a team of three, and we still treat every wedding like it’s family.',
              signature='Naledi Dube, founder'),
])

t.page('faqs', 'FAQs', [
    zs_hero('FAQs', 'Booking, travel, files and prints.', [z_robes, z_party, z_dress]),
    faq('faq', 'Questions', [('How do we book?', 'A 30% deposit holds the date.'), ('Do you travel?', 'Yes, anywhere in South Africa.'), ('When do we get photos?', 'Sneak peeks in 48 hours; the gallery in three weeks.'),
                             ('Do you do video?', 'Through our partner videographer.'), ('Can we print?', 'Yes, through our professional lab.'), ('What if it rains?', 'We have a plan B for every venue.')]),
])

t.page('enquire', 'Enquire', [
    quote('Check my date', 'Tell us about your plans — we’ll reply within a day.', ['Wedding', 'Family session', 'Newborn', 'Portrait', 'Event'],
          questions=[('Date', 'date', [], True), ('Venue or area', 'short', [], False), ('Number of guests', 'short', [], False)], submit='Check my date'),
    reach(t, 'enquire', 'Talk to us', 'WhatsApp is quickest.', 'Studio 4, 44 Stanley Avenue, Milpark, Johannesburg', '082 000 0060'),
], menu=False)
menu_items(t, [('Portfolio', 'portfolio'), ('Weddings', 'weddings'), ('Families', 'families'), ('How it works', 'process'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Enquire', 'enquire')])
t.write()

# ───────────────────────── Venue & event planner — Signature feast ─────────────────────────
t = T('events-creative', 'events-venue-planner', 'Venue & event planner', 2,
      'Signature feast: a venue and planner — the reception spread across the screen with “planning a…” chips that open the '
      'enquiry with the occasion chosen, spaces and capacities, packages, décor and hire, and a date check.',
      '#3F6212', '#FBCFE8', 'brasserie', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'A garden venue and planning studio in Hartbeespoort — weddings, celebrations and year-end functions for 40 to 250 guests, with backup power and our own décor.'
t.button = ('Check a date', '/enquire')
t.sample('The Olive Courtyard', 'Hartbeespoort')
t.footer_contact = dict(address='R512, Plot 22, Hartbeespoort', phone='012 000 0160', whatsapp='083 000 0060',
                        email='events@olivecourtyard.co.za', hours='Viewings Tue–Sat 09:00–16:00\nBy appointment')
o_tables = t.img('tables', 'Round tables set under a thatched roof', 'The pavilion (landscape)', 'wedding reception tables thatch', 'utensils')
o_long = t.img('long', 'Long tables set in the brick courtyard', 'The courtyard (landscape)', 'long tables courtyard wedding', 'utensils')
o_grazing = t.img('grazing', 'A grazing table of cheese, fruit and breads', 'Grazing tables (landscape)', 'grazing table charcuterie', 'utensils')
o_setting = t.img('setting', 'A place setting with gold charger and napkin', 'Place settings (portrait)', 'wedding place setting gold charger', 'sparkles')
o_chairs = t.img('chairs', 'Tiffany chairs around a dressed table', 'Tables (portrait)', 'tiffany chairs wedding table', 'utensils')
o_pavilion = t.img('pavilion', 'The pavilion dressed with a hanging floral installation', 'Florals (portrait)', 'wedding pavilion florals hanging', 'flower')
o_glasses = t.img('glasses', 'A champagne station ready for the toast', 'The bar (portrait)', 'champagne glasses wedding', 'wine')
o_head = t.img('head', 'The head table under the courtyard vines', 'Head table (landscape)', 'wedding head table courtyard', 'heart')
o_entrance = t.img('entrance', 'The courtyard entrance with white flowers', 'The entrance (landscape)', 'courtyard entrance flowers wedding', 'door-open')
o_aisle = t.img('aisle', 'An aisle of rose petals under a marquee', 'Ceremonies (landscape)', 'wedding aisle rose petals marquee', 'heart')
o_cake = t.img('cake', 'A tiered wedding cake in pink light', 'Cakes (portrait)', 'tiered wedding cake pink', 'cake')
o_sweets = t.img('sweets', 'Rows of iced cupcakes on the dessert table', 'Desserts (landscape)', 'dessert table cupcakes', 'cake')
o_dance = t.img('dance', 'The first dance under purple lights', 'The first dance (landscape)', 'wedding first dance purple lights', 'music')
o_buffet = t.img('buffet', 'The buffet in the dining room', 'Dining room (landscape)', 'buffet table dining room', 'utensils')

OCCASIONS = ('Wedding', 'Birthday', 'Year-end function', 'Baby shower')
t.page('home', 'Home', [
    sig(hero('feast', 'Celebrate beautifully', 'A garden venue and planning studio in Hartbeespoort for 40 to 250 guests — the courtyard, the pavilion, our own décor and a planner from the first viewing to the last dance.',
             ('Check a date', '/enquire'), ('See the spaces', '/spaces'), [o_tables, o_grazing, o_setting], facts=OCCASIONS),
        kicker='Venue & planning · Hartbeespoort'),
    marquee('words', ['Weddings', 'Traditional ceremonies', 'Birthdays', 'Baby showers', 'Year-end functions', 'Memorials', 'Product launches']),
    cards(t, 'home', 'spaces', 'The spaces', 'Three spaces, one beautiful day', [
        ('The Pavilion', 'Thatched, open-sided — up to 250 seated.', o_pavilion, 0, '/spaces'),
        ('The Courtyard', 'Brick and vines — long tables for 120.', o_long, 0, '/spaces'),
        ('The Garden', 'Ceremonies under the olive trees.', o_aisle, 0, '/spaces'),
    ]),
    sig(features('promise', 'Everything in one place', [('calendar', 'A planner', 'From the first viewing to the last dance.'), ('palette', 'Our own décor', 'Florals, linen, chairs and lighting — no hire bills.'),
                                                         ('check', 'Backup power', 'A generator and inverters, so the music never stops.')]), layout='numbered', kicker='Why us'),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Celebration', ['Venue for 6 hours', 'Tables, chairs and linen', 'Up to 80 guests'], 28000, False, 'Check a date', '/enquire'),
        ('Wedding day', ['Venue for 12 hours', 'Décor, florals and a planner', 'Up to 150 guests'], 85000, True, 'Check a date', '/enquire'),
        ('Year-end function', ['Venue for 5 hours', 'Grazing table and bar setup', 'Up to 200 guests'], 45000, False, 'Check a date', '/enquire')])),
    sig(image_text('planner', 'A planner who sweats the details', 'Our planners have run more than 400 events. They’ll build your timeline, manage your suppliers, and be the calm voice on the day — so you can enjoy it.', o_head, side='right',
                   button=('Planning', '/planning')),
        layout='overlap', kicker='Planning', image2=o_glasses['src'], image2Alt=o_glasses['alt']),
    stats('numbers', 'Since 2012', [('400+', 'events'), ('250', 'guests, seated'), ('3', 'event spaces'), ('4.9', 'average Google rating')]),
    sig(gallery('details', 'In the details', [o_chairs, o_cake, o_sweets, o_entrance, o_dance, o_buffet]), layout='strip', kicker='Details'),
    sig(said(t, 'home', 'Couples & clients say', [('Our traditional ceremony in the garden and the reception in the pavilion — perfect.', 'Kgosi & Naledi', 'Wedding, 160 guests', 5),
                                                  ('Load-shedding hit at 20:00 and nobody noticed. That’s a good venue.', 'Events manager', 'Corporate year-end', 5),
                                                  ('They turned my mother’s 60th into the best night of her life.', 'Palesa M.', 'Birthday, 90 guests', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Can we bring our own caterer?', 'Yes — or use our in-house kitchen. There’s no corkage on your own caterer.'),
                                 ('Is there accommodation?', 'Twelve rooms on site for the couple and family, and three guesthouses nearby.'),
                                 ('What’s the deposit?', '30% to secure your date; the balance a month before.')]),
        layout='split', kicker='Good to know', intro='Catering, accommodation and deposits.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('date', 'Is your date free?', 'Viewings Tuesday to Saturday — bring your mother.', 'Check a date', '/enquire'),
        layout='photo', kicker='Enquire', image=o_long['src'], imageAlt=o_long['alt']),
], seo_title='Wedding and function venue in Hartbeespoort — The Olive Courtyard', seo_description='Garden wedding and function venue in Hartbeespoort for 40 to 250 guests: courtyard, pavilion, in-house décor, planners and backup power. Check your date.')


def ov_hero(heading, text, photos, button=('Check a date', '/enquire')):
    return sig(hero('feast', heading, text, button, ('See the spaces', '/spaces'), images=photos, facts=OCCASIONS), kicker='The Olive Courtyard')


t.page('spaces', 'Spaces', [
    ov_hero('The spaces', 'The pavilion, the courtyard and the garden.', [o_pavilion, o_long, o_aisle]),
    sig(features('cap', 'Capacities', [('users', 'The Pavilion', '250 seated, 350 standing.'), ('users', 'The Courtyard', '120 at long tables.'),
                                       ('flower', 'The Garden', 'Ceremonies for up to 250.')]), layout='numbered', kicker='Capacities'),
    gallery('spaces', 'Spaces', [o_tables, o_pavilion, o_long, o_head, o_entrance, o_aisle]),
])

t.page('weddings', 'Weddings', [
    ov_hero('Weddings', 'Traditional, white or both — on one day or two.', [o_aisle, o_cake, o_dance]),
    steps('day', 'Your wedding with us', [('Viewing', 'Walk the spaces with a planner.'), ('Plan', 'Timeline, menu, décor and suppliers.'),
                                          ('Rehearse', 'The day before, with your bridal party.'), ('Celebrate', 'We run the day; you enjoy it.')]),
])

t.page('planning', 'Planning & décor', [
    ov_hero('Planning & décor', 'A planner, florals, linen, chairs and lighting — all in-house.', [o_setting, o_chairs, o_glasses]),
    sig(priced(t, 'planning', 'prices', 'Décor & extras', [
        ('Full planning', 'From the first meeting to the day.', '', 18000, True), ('On-the-day coordination', 'From 6 weeks before.', '', 7500, False),
        ('Floral installation', 'Hanging florals in the pavilion.', '', 9500, True), ('Grazing table', 'Per guest.', '', 145, False)]), layout='columns', kicker='Prices'),
])

t.page('catering', 'Catering', [
    ov_hero('Catering', 'Our kitchen, or your own caterer — no corkage.', [o_grazing, o_buffet, o_sweets]),
    sig(features('menus', 'Menus', [('heart', 'Plated', 'Three courses, served at the table.'), ('users', 'Buffet', 'Traditional and modern, with a carvery.'),
                                    ('star', 'Grazing', 'Cheese, cured meats, breads and fruit.')]), layout='numbered', kicker='Menus'),
])

t.page('about', 'About', [
    ov_hero('About us', 'A family venue on the slopes of the Magaliesberg since 2012.', [o_entrance, o_head, o_tables]),
    statement('story', 'Our story', 'We planted the olive trees for our own wedding. Friends asked to marry under them, then their friends — and the courtyard became a venue.',
              signature='The Mokoena family'),
])

t.page('faqs', 'FAQs', [
    ov_hero('FAQs', 'Catering, power, accommodation and deposits.', [o_cake, o_glasses, o_chairs]),
    faq('faq', 'Questions', [('Own caterer?', 'Yes, no corkage.'), ('Backup power?', 'Generator and inverters.'), ('Accommodation?', 'Twelve rooms on site.'),
                             ('Deposit?', '30% to secure the date.'), ('Music curfew?', '00:00 outdoors, 02:00 in the pavilion.'), ('Wheelchair access?', 'Throughout.')]),
])

t.page('enquire', 'Enquire', [
    quote('Check a date', 'Tell us about your event — we’ll reply within a day.', ['Wedding', 'Birthday', 'Year-end function', 'Baby shower', 'Other'],
          questions=[('Date', 'date', [], True), ('Number of guests', 'short', [], True), ('Would you like a viewing?', 'yesno', [], False)], submit='Check my date'),
    reach(t, 'enquire', 'Visit us', 'Viewings Tuesday to Saturday.', 'R512, Plot 22, Hartbeespoort', '083 000 0060'),
], menu=False)
menu_items(t, [('Spaces', 'spaces'), ('Weddings', 'weddings'), ('Planning & décor', 'planning'), ('Catering', 'catering'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Enquire', 'enquire')])
t.write()

# ───────────────────────── DJ, sound & entertainment — Signature impact ─────────────────────────
t = T('events-creative', 'events-dj-sound', 'DJ, sound & entertainment', 3,
      'Signature impact: a DJ and sound-hire crew — the name huge over the party, packages, sound and lighting hire, '
      'mixes, the gear list, a date check and deposits explained.',
      '#7C3AED', '#22D3EE', 'bold', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'DJs, sound, lighting and staging for weddings, parties and corporate events across Gauteng — amapiano to old-school, with backup power on every booking.'
t.button = ('Check my date', '/booking')
t.sample('Soundwave Events', 'Pretoria')
t.footer_contact = dict(address='Unit 7, 12 Lynnwood Road, Pretoria', phone='012 000 0260', whatsapp='084 000 0060',
                        email='bookings@soundwaveevents.co.za', hours='Office Mon–Fri 09:00–17:00\nEvents seven days')
s_dj = t.img('dj', 'Our DJ in red behind the decks at a tent party', 'The DJ (landscape)', 'black dj red shirt party tent', 'disc')
s_set = t.img('set', 'The DJ mid-set under the tent lights', 'Mid-set (landscape)', 'dj party tent lights', 'music')
s_decks = t.img('decks', 'Hands on the mixer under orange light', 'The decks (landscape)', 'dj mixer hands orange light', 'disc')
s_controller = t.img('controller', 'A DJ controller at an outdoor event', 'The controller (landscape)', 'dj controller outdoor', 'disc')
s_booth = t.img('booth', 'The crowd in front of the DJ booth', 'The booth (portrait)', 'dj booth crowd stage', 'music')
s_crowd = t.img('crowd', 'Hands in the air under the stage lights', 'The crowd (portrait)', 'concert crowd lights', 'users')
s_beams = t.img('beams', 'White light beams over the dance floor', 'Lighting (portrait)', 'stage light beams crowd', 'lightbulb')
s_lasers = t.img('lasers', 'Pink lasers over the crowd', 'Lasers (portrait)', 'lasers concert crowd', 'sparkles')
s_haze = t.img('haze', 'Light beams through the haze', 'Atmosphere (portrait)', 'stage beams haze', 'lightbulb')
s_rack = t.img('rack', 'An amplifier rack ready for the show', 'Sound gear (portrait)', 'audio amplifier rack', 'speaker')
s_cheer = t.img('cheer', 'Two friends cheering in the crowd', 'The party (landscape)', 'african women cheering event', 'smile')
s_fans = t.img('fans', 'A crowd celebrating at a stadium event', 'Big events (portrait)', 'african crowd cheering stadium', 'users')
s_event = t.img('event', 'Guests arriving at an outdoor event', 'Events (landscape)', 'african outdoor event crowd', 'calendar')

t.page('home', 'Home', [
    sig(hero('impact', 'Soundwave', 'DJs, sound, lighting and staging for weddings, parties and corporate events across Gauteng — amapiano to old-school, and backup power on every booking.',
             ('Check my date', '/booking'), ('Packages', '/packages'), [s_dj], facts=('DJ & sound from R4,500', 'Backup power on every booking', '50% deposit secures the date')),
        kicker='DJ & sound hire · Pretoria'),
    marquee('genres', ['Amapiano', 'Afro house', 'Gqom', 'Kwaito', 'R&B', 'Old school', 'Gospel', 'Hip hop', 'Top 40']),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('House party', ['DJ for 4 hours', 'Sound for 80 guests', 'Basic party lights'], 4500, False, 'Check my date', '/booking'),
        ('Wedding', ['MC and DJ for 8 hours', 'Ceremony and reception sound', 'Dance-floor lighting'], 12500, True, 'Check my date', '/booking'),
        ('Corporate', ['Sound and mics for speeches', 'DJ for the party', 'Stage and screen on request'], 18500, False, 'Get a quote', '/booking')])),
    sig(features('why', 'Why Soundwave', [('check', 'Backup power', 'An inverter on every booking — load-shedding never stops the party.'), ('users', 'Reads the room', 'DJs who know when to play gospel and when to play gqom.'),
                                          ('shield', 'Professional gear', 'Pro speakers, wireless mics and spares for everything.')]), layout='numbered', kicker='Why us'),
    cards(t, 'home', 'services', 'Services', 'Everything for the party', [
        ('DJs & MCs', 'For weddings, parties and functions.', s_set, 4500, '/packages'),
        ('Sound hire', 'Speakers, mixers and mics — delivered and set up.', s_rack, 2500, '/hire'),
        ('Lighting & staging', 'Dance-floor lights, lasers, haze and stages.', s_beams, 3500, '/hire'),
    ]),
    sig(image_text('weddings', 'Weddings, done right', 'Ceremony mics that actually work, a playlist you planned with us, an MC who pronounces every name correctly, and a dance floor that stays full until the last song.', s_cheer, side='left',
                   button=('Wedding package', '/packages')),
        layout='overlap', kicker='Weddings', image2=s_decks['src'], image2Alt=s_decks['alt']),
    stats('numbers', 'Since 2014', [('900+', 'events'), ('6', 'DJs and MCs'), ('0', 'parties stopped by load-shedding'), ('4.9', 'average Google rating')]),
    sig(gallery('nights', 'Recent nights', [s_booth, s_crowd, s_lasers, s_haze, s_fans, s_controller]), layout='editorial', kicker='Gallery', linkLabel='Mixes', linkHref='/mixes'),
    sig(said(t, 'home', 'Clients say', [('The dance floor was full from the first song to 2 a.m. Our grannies danced to amapiano.', 'Lerato & Sipho', 'Wedding, Pretoria East', 5),
                                        ('The power went out and the music didn’t even skip.', 'Events coordinator', 'Corporate year-end', 5),
                                        ('Booked on WhatsApp on Tuesday, perfect party on Saturday.', 'Thato M.', '30th birthday', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('How do we book?', 'Check your date, then a 50% deposit secures it; the balance is due a week before.'),
                                 ('Do you travel?', 'Across Gauteng at no charge; further afield with a travel fee.'),
                                 ('Can we choose the music?', 'Yes — send us a must-play and a do-not-play list.')]),
        layout='split', kicker='Good to know', intro='Booking, travel and music.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Got a date? Let’s make it loud.', 'WhatsApp us the date, venue and number of guests.', 'Check my date', '/booking'),
        layout='photo', kicker='Book', image=s_fans['src'], imageAlt=s_fans['alt']),
], seo_title='DJ and sound hire in Pretoria — Soundwave Events', seo_description='DJs, MCs, sound, lighting and staging for weddings, parties and corporate events across Gauteng. Packages from R4,500 with backup power on every booking.')


def sw_hero(heading, text, photo, button=('Check my date', '/booking')):
    return sig(hero('impact', heading, text, button, ('Packages', '/packages'), images=[photo], facts=('DJ & sound from R4,500', 'Backup power on every booking', '50% deposit secures the date')),
               kicker='Soundwave Events')


t.page('packages', 'Packages', [
    sw_hero('Packages', 'DJ packages for every kind of party.', s_set),
    sig(priced(t, 'packages', 'prices', 'DJ packages', [
        ('House party', 'DJ, sound for 80, basic lights.', '4 hrs', 4500, False), ('Birthday', 'DJ, sound for 150, dance-floor lights.', '5 hrs', 6500, False),
        ('Wedding', 'MC and DJ, ceremony and reception sound.', '8 hrs', 12500, False), ('Corporate', 'Speeches, DJ, optional stage.', '5 hrs', 18500, True),
        ('Extra hour', 'Any package.', '1 hr', 850, False), ('Travel outside Gauteng', 'Per km, return.', '', 8, False)]), layout='board', kicker='Prices'),
])

t.page('hire', 'Sound & lighting hire', [
    sw_hero('Sound & lighting hire', 'Delivered, set up and collected.', s_rack),
    sig(priced(t, 'hire', 'prices', 'Hire prices', [
        ('PA for 100 guests', 'Two speakers, a mixer, two mics.', 'per day', 2500, False), ('PA for 300 guests', 'Four speakers, two subs, four mics.', 'per day', 5500, False),
        ('Dance-floor lighting', 'Moving heads and wash lights.', 'per day', 3500, False), ('Lasers & haze', 'With an operator.', 'per day', 2800, False),
        ('Stage', '6 × 4 m, with skirting.', 'per day', 6500, False), ('Inverter backup', 'Four hours of power.', 'per day', 1200, False)]), layout='columns', kicker='Hire'),
])

t.page('mixes', 'Mixes', [
    sw_hero('Mixes', 'Hear what we play before you book.', s_decks),
    text('mixes', 'Our mixes', 'New mixes every month on SoundCloud and Mixcloud — an amapiano set, an Afro-house set and a wedding set that goes from the first dance to the last song. Ask on WhatsApp for the links.'),
    gallery('booth', 'In the booth', [s_dj, s_set, s_decks, s_controller]),
])

t.page('team', 'Team', [
    sw_hero('The crew', 'DJs, MCs and sound engineers.', s_booth),
    sig(crew(t, 'team', 'DJs & MCs', 'Six DJs and MCs, each with their own style.', [
        ('DJ Mpho K', 'Amapiano & Afro house', 'Twelve years behind the decks.', 'dj'), ('MC Thandi', 'Weddings', 'Never mispronounces a name.', 'cheer'),
        ('Tumi Sound', 'Sound engineer', 'Makes speeches sound like radio.', 'rack')]), layout='portraits', kicker='People'),
])

t.page('about', 'About', [
    sw_hero('About Soundwave', 'From school discos to stadium afterparties since 2014.', s_event),
    statement('story', 'Our story', 'I started DJing school parties with two speakers and a borrowed laptop. Today Soundwave plays 900 events a year — but we still bring the same energy to a 40-person birthday as to a stadium.',
              signature='Kabelo Mabena, founder'),
])

t.page('faqs', 'FAQs', [
    sw_hero('FAQs', 'Deposits, power, travel and music.', s_crowd),
    faq('faq', 'Questions', [('Deposit?', '50% to secure the date.'), ('Load-shedding?', 'Backup power on every booking.'), ('Travel?', 'Free in Gauteng.'),
                             ('Music requests?', 'Send must-play and do-not-play lists.'), ('Setup time?', 'Two hours before guests arrive.'), ('Public liability?', 'Yes, we’re insured.')]),
])

t.page('booking', 'Book', [
    quote('Check my date', 'Tell us about the event — we’ll reply with availability and a quote.', ['House party', 'Birthday', 'Wedding', 'Corporate', 'Sound or lighting hire'],
          questions=[('Date', 'date', [], True), ('Venue or area', 'short', [], True), ('Number of guests', 'short', [], False)], submit='Check my date'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp is quickest.', 'Unit 7, 12 Lynnwood Road, Pretoria', '084 000 0060'),
], menu=False)
menu_items(t, [('Packages', 'packages'), ('Hire', 'hire'), ('Mixes', 'mixes'), ('Team', 'team'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
