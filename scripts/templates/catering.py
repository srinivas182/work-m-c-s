"""Catering — Signature (Sprint 47): event caterer, office caterer, home kitchen & meal prep.

Judged side by side with the live demos of the leading ThemeForest catering themes (Catera, Acaro, Daiquiri). Three
looks, each its own: an event caterer in emerald and marigold whose opening is a table spread with “Planning a …”
occasions that open the quote form with the occasion chosen (Banquet type, the Bold ground); an office caterer in tomato
and slate with an order ticket on its opening photo (Office type, modern minimal); and a home cook in garden green and
tomato with this week's dishes pinned at angles beside a note (Homely type, round corners, the Luxury ground).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Event catering — Signature feast ─────────────────────────
t = T('catering', 'catering-events', 'Event catering', 1,
      'Signature feast: an event caterer — a table spread across the opening, “Planning a …” occasions that open the '
      'quote form, weddings, traditional ceremonies, corporate functions, per-head packages and a planning call.',
      '#0B5D3B', '#F2A541', 'banquet', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Weddings, traditional ceremonies and corporate functions across Gauteng — cooked, served and cleared away by our own team.'
t.button = ('Get a quote', '/quote')
t.sample('Isiphiwo Events & Catering', 'Pretoria')
t.footer_contact = dict(address='Unit 4, 18 Lynnwood Road, Pretoria', phone='012 000 0022', whatsapp='071 000 0022',
                        email='events@isiphiwocatering.co.za', hours='Mon–Fri 08:00–17:00\nSat 09:00–13:00 (tastings)')
hero_img = t.img('hero', 'A long buffet table set under the trees at an evening function', 'The buffet at an evening event (landscape)', 'outdoor buffet night event', 'utensils')
serve = t.img('serve', 'Our chef serving guests at the buffet', 'A chef serving at the buffet (portrait)', 'african chef serving buffet', 'chef-hat')
couple = t.img('couple', 'A bride and groom at their wedding reception', 'A wedding couple (portrait)', 'african wedding couple reception', 'heart')
ceremony = t.img('ceremony', 'A couple and their families at a wedding ceremony', 'A wedding ceremony (landscape)', 'african wedding ceremony family', 'heart')
traditional = t.img('traditional', 'Guests in traditional dress celebrating', 'A traditional celebration (portrait)', 'african traditional wedding women', 'party-popper')
setting = t.img('setting', 'A table set with champagne and glasses', 'A table setting (portrait)', 'wedding table champagne', 'utensils')
buffet = t.img('buffet', 'Staff serving a buffet of Nigerian dishes', 'Buffet service (landscape)', 'catering buffet service nigeria', 'utensils')
crowd = t.img('crowd', 'Guests helping themselves at a lively buffet', 'Guests at the buffet (landscape)', 'guests buffet party', 'users')
chafing = t.img('chafing', 'Golden chafing dishes ready for service', 'The buffet set up (portrait)', 'gold chafing dishes buffet', 'utensils')
canapes = t.img('canapes', 'A tray of canapés carried through the room', 'Canapés being served (landscape)', 'canapes tray event', 'utensils')
bites = t.img('bites', 'Rows of small bites on a serving board', 'Finger food (landscape)', 'appetizers catering board', 'utensils')
spread = t.img('spread', 'Chafing dishes of rice, chicken and vegetables', 'Dishes at the buffet (portrait)', 'buffet dishes chafing africa', 'soup')
meats = t.img('meats', 'Platters of roast meats for a celebration', 'Roast meats (portrait)', 'buffet roast meats', 'flame')
caterer = t.img('caterer', 'A smiling caterer setting up the buffet', 'A member of the team (landscape)', 'caterer smiling buffet', 'users')
salads = t.img('salads', 'A colourful outdoor spread of salads and dishes', 'An outdoor spread (landscape)', 'outdoor buffet colorful dishes', 'salad')

OCCASIONS = ('Wedding', 'Traditional ceremony', 'Corporate function')
QUOTE_SERVICES = ['Wedding', 'Traditional ceremony', 'Corporate function', 'Birthday or anniversary', 'Memorial or funeral', 'Other']

t.page('home', 'Home', [
    promo('promo', 'Booking for the December wedding season now — tastings every Saturday morning.', 'Book a tasting', '/quote'),
    sig(hero('feast', 'Food your guests will talk about.', 'Weddings, umembeso and lobola celebrations, year-end functions and memorials — from 50 to 1,500 guests, cooked by our own chefs and served by our own team.',
             ('Get a quote', '/quote'), ('Our menus', '/menus'), [hero_img, serve, couple], facts=OCCASIONS),
        kicker='Event catering · Pretoria'),
    statement('promise', 'Our promise', 'One planner from your first call to the last plate. A tasting before you sign. And a team that arrives early, serves with a smile and leaves the venue cleaner than they found it.',
              link=('How we work', '/about')),
    cards(t, 'home', 'occasions', 'Occasions', 'Every kind of celebration', [
        ('Weddings', 'Plated, buffet or family-style — with a cake table and a late-night snack.', ceremony, 320, '/weddings'),
        ('Traditional ceremonies', 'Umembeso, lobola, umemulo and imbeleko — cooked the way your family does it.', traditional, 220, '/traditional'),
        ('Corporate functions', 'Year-end parties, launches and conferences, invoiced to your company.', canapes, 280, '/corporate'),
    ], intro='Prices are a guide per guest; your quote is built around your menu, numbers and venue.'),
    sig(image_text('tasting', 'Taste it before you book', 'Every wedding and large function starts with a tasting at our kitchen: four starters, four mains and two desserts, with your planner taking notes. Bring your partner, your mother and your aunt — we know how it works.', spread, side='left',
                   button=('Book a tasting', '/quote')),
        layout='overlap', kicker='Tastings', image2=bites['src'], image2Alt=bites['alt']),
    steps('how', 'How it works', [('Call or WhatsApp', 'Date, venue, guest numbers and the feel you want.'), ('Your proposal', 'Menus, staff, equipment and a clear price per guest.'),
                                  ('Tasting', 'Saturday mornings at our kitchen.'), ('The day', 'We set up, cook, serve and clear away.')]),
    offers(t, 'home', 'packages', 'Packages per guest', [
        ('Celebration buffet', ['Two starters, three mains, four sides', 'Dessert table', 'Chafing dishes & serving staff'], 220, False, 'Get a quote', '/quote'),
        ('Wedding classic', ['Canapés on arrival', 'Buffet or plated main', 'Dessert & coffee station', 'Waiters, linen & crockery'], 320, True, 'Get a quote', '/quote'),
        ('Corporate function', ['Canapés and bowl food', 'Soft drinks bar', 'Invoice on account'], 280, False, 'Get a quote', '/quote'),
    ], intro='Minimum 50 guests. Travel within 50 km of Pretoria is included.'),
    sig(said(t, 'home', 'Clients say', [('Three hundred guests at our umembeso and every plate came back empty. My gogo asked for the recipe.', 'Nomvula & Sizwe', 'Umembeso, Mamelodi', 5),
                                        ('Our year-end for 600 ran like clockwork — the canapés were the talk of the office.', 'Priya N.', 'HR manager, Centurion', 5),
                                        ('They looked after us gently at my father’s memorial. I didn’t have to think about anything.', 'Thabo M.', 'Memorial service', 5)]), layout='band', kicker='Reviews'),
    sig(gallery('events', 'Recent events', [crowd, setting, buffet, chafing, meats, salads]), layout='editorial', kicker='Gallery', linkLabel='See more events', linkHref='/gallery'),
    sig(faq('faq', 'Questions', [('How far ahead should we book?', 'Six to nine months for December weddings; a month for most functions.'),
                                 ('Do you bring equipment?', 'Chafing dishes, crockery, cutlery, linen and staff — tables and tents on request.'),
                                 ('Is there a minimum?', '50 guests for full catering; smaller events by arrangement.')]),
        layout='split', kicker='Good to know', intro='Booking, equipment and numbers.', linkLabel='All questions', linkHref='/about'),
    sig(cta('quote', 'Tell us about your day.', 'A proposal and a price per guest within 48 hours.', 'Get a quote', '/quote'),
        layout='photo', kicker='Quote', image=caterer['src'], imageAlt=caterer['alt']),
], seo_title='Event caterer in Pretoria — weddings, traditional ceremonies and corporate functions', seo_description='Wedding, umembeso, lobola and corporate catering for 50 to 1,500 guests. Tastings every Saturday. Get a quote.')
t.sb('home', 'promise', signature='Zanele Khumalo, founder')


def feast_hero(heading, text, photos, button=('Get a quote', '/quote')):
    return sig(hero('feast', heading, text, button, images=photos, facts=OCCASIONS), kicker='Isiphiwo Events & Catering')


t.page('weddings', 'Weddings', [
    feast_hero('Wedding catering', 'From the canapés to the late-night snack — plated, buffet or family-style.', [ceremony, setting, couple]),
    offers(t, 'weddings', 'styles', 'Choose your style', [
        ('Buffet', ['Three mains, four sides', 'Dessert table', 'Serving staff'], 260, False, 'Get a quote', '/quote'),
        ('Plated', ['Three courses', 'One waiter per 12 guests', 'Linen & crockery'], 380, True, 'Get a quote', '/quote'),
        ('Family-style', ['Platters on every table', 'Sharing desserts', 'Relaxed and generous'], 340, False, 'Get a quote', '/quote'),
    ]),
    steps('day', 'On the day', [('Morning', 'Our team arrives and sets up the kitchen.'), ('Arrival', 'Canapés and drinks for your guests.'),
                                ('Reception', 'Service timed with your MC.'), ('Late', 'A snack table, then we clear away.')]),
    text('cake', 'Cakes and dessert tables', 'We work with your baker, or build a dessert table for you: malva pudding, milk tart, cheesecake cups and fresh fruit. Your cake is cut and served by our team at no extra charge.'),
])

t.page('traditional', 'Traditional ceremonies', [
    feast_hero('Traditional ceremonies', 'Umembeso, lobola, umemulo and imbeleko — cooked the way your family does it.', [traditional, spread, ceremony]),
    features('ceremonies', 'Ceremonies we cater', [('heart', 'Umembeso & lobola', 'For both families, often outdoors.'), ('star', 'Umemulo', 'A coming-of-age celebration.'),
                                                   ('smile', 'Imbeleko', 'Welcoming a new baby.'), ('users', 'Memorials & funerals', 'Quiet, respectful service.')]),
    carte(t, 'traditional', 'menu', 'A traditional menu', [
        ('Mains', [('Beef stew', 'Slow-cooked, on the bone.', 0), ('Roast chicken', 'With our spice rub.', 0), ('Tripe (mogodu)', 'On request.', 0)]),
        ('Sides', [('Pap & samp', '', 0), ('Chakalaka', '', 0, ['Vegetarian']), ('Beetroot & coleslaw', '', 0, ['Vegetarian'])]),
    ], intro='Cooked to your family’s taste — tell us how gogo makes it.', layout='card', kicker='Menu'),
    text('family', 'Working with your family', 'Many families slaughter their own beast for a ceremony. We’re happy to cook the meat you provide, alongside our sides, salads and desserts — and to work with the aunts in the kitchen rather than around them.'),
])

t.page('corporate', 'Corporate functions', [
    feast_hero('Corporate functions', 'Year-end parties, launches, conferences and AGMs — invoiced to your company.', [canapes, bites, chafing]),
    features('why', 'Why companies use us', [('wallet', 'Invoice on account', '30 days for registered companies.'), ('shield', 'Food safety', 'Certificate of acceptability for our kitchen.'),
                                              ('users', 'Staff that fit in', 'Uniformed, trained and on time.'), ('clock', 'Tight timings', 'Breaks and lunches to the minute.')]),
    offers(t, 'corporate', 'options', 'Popular options', [
        ('Conference day', ['Coffee & muffins', 'Buffet lunch', 'Afternoon tea'], 285, False, 'Get a quote', '/quote'),
        ('Cocktail function', ['Eight canapés per guest', 'Bowl food', 'Soft drinks bar'], 280, True, 'Get a quote', '/quote'),
        ('Year-end party', ['Braai or buffet', 'Dessert table', 'DJ & décor partners'], 340, False, 'Get a quote', '/quote'),
    ]),
])

t.page('menus', 'Menus', [
    feast_hero('Our menus', 'A starting point — every menu is built around your guests.', [salads, meats, spread]),
    carte(t, 'menus', 'menu', 'Sample menu', [
        ('Canapés', [('Boerewors bites', 'With chakalaka relish.', 0), ('Peppadew & feta tartlets', '', 0, ['Vegetarian']), ('Chicken sosaties', 'Apricot glaze.', 0)]),
        ('Mains', [('Beef short rib', 'Red wine and thyme.', 0), ('Peri-peri chicken', '', 0, ['Spicy']), ('Jollof rice', '', 0, ['Vegetarian'])]),
        ('Sides', [('Roast vegetables', '', 0, ['Vegetarian']), ('Creamy samp', '', 0), ('Garden salad', '', 0, ['Vegetarian'])]),
        ('Desserts', [('Malva pudding', 'Custard.', 0), ('Milk tart', '', 0), ('Fruit platter', '', 0, ['Vegan'])]),
    ], intro='Halaal, vegetarian and vegan menus on request.', layout='card', kicker='Menu'),
])

t.page('gallery', 'Gallery', [
    feast_hero('Recent events', 'Weddings, ceremonies and functions we’ve catered this year.', [crowd, caterer, setting]),
    gallery('events', 'Events', [crowd, setting, buffet, chafing, meats, canapes, salads, spread]),
])

t.page('about', 'About', [
    feast_hero('About us', 'A family business, feeding Gauteng’s celebrations since 2012.', [caterer, serve, bites]),
    statement('story', 'Our story', 'I started cooking for weddings in my mother’s backyard in Mamelodi. Today we have a kitchen in Lynnwood, forty staff and a fleet of vans — but every event still has one planner who answers the phone.',
              signature='Zanele Khumalo, founder'),
    faq('faq', 'Questions', [('How far ahead should we book?', 'Six to nine months for December weddings.'), ('Do you bring equipment?', 'Yes — crockery, cutlery, linen, chafing dishes and staff.'),
                             ('Is there a minimum?', '50 guests.'), ('Do you cater halaal?', 'Yes, from a certified halaal supplier.'),
                             ('Do you travel?', 'Across Gauteng; further on request.'), ('What deposit do you need?', '50% to confirm your date.')]),
    accreditations('Registered', [('Certificate of acceptability', 'City of Tshwane'), ('Public liability', 'R10 million cover'), ('B-BBEE', 'Level 1 contributor')]),
])

t.page('quote', 'Get a quote', [
    quote('Get a quote', 'Tell us about your event — a proposal and a price per guest within 48 hours.', QUOTE_SERVICES,
          questions=[('Event date', 'date', [], True), ('Number of guests', 'short', [], True), ('Venue or area', 'short', [], True),
                     ('Would you like a tasting?', 'yesno', [], False)], details='Anything else? (Menu ideas, dietary needs)', submit='Send my enquiry'),
    reach(t, 'quote', 'Talk to a planner', 'WhatsApp is quickest.', 'Unit 4, 18 Lynnwood Road, Pretoria', '071 000 0022'),
], menu=False)
menu_items(t, [('Weddings', 'weddings'), ('Traditional', 'traditional'), ('Corporate', 'corporate'), ('Menus', 'menus'), ('Gallery', 'gallery'), ('About', 'about')])
footer_links(t, [('Menus', 'menus'), ('Gallery', 'gallery'), ('Get a quote', 'quote')])
t.write()

# ───────────────────────── Corporate & office catering — Signature ticket ─────────────────────────
t = T('catering', 'catering-corporate', 'Corporate & office catering', 2,
      'Signature ticket: an office caterer — an order ticket on the opening photo, lunch boxes and meeting platters with '
      'prices per head, this week’s menu, company accounts and a simple order form.',
      '#C2410C', '#334155', 'office', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Lunch boxes, meeting platters and functions for offices in Sandton, Rosebank and Midrand — on time, every time, on account.'
t.button = ('Order for your team', '/order')
t.sample('Desk & Dish', 'Sandton')
t.footer_contact = dict(address='Kitchen 2, 9 Wierda Road West, Sandton', phone='011 000 0023', whatsapp='071 000 0023',
                        email='orders@deskanddish.co.za', hours='Orders Mon–Fri 07:00–16:00\nDeliveries from 07:30')
hero_img = t.img('hero', 'A team meeting in a bright office', 'An office team at work (landscape)', 'african women office meeting', 'briefcase')
meeting = t.img('meeting', 'Colleagues around a boardroom table', 'A meeting (landscape)', 'black business meeting office', 'briefcase')
team = t.img('team', 'A team gathered around laptops', 'A team at work (portrait)', 'business meeting lagos office', 'users')
casual = t.img('casual', 'A relaxed conversation in the office', 'Colleagues talking (landscape)', 'casual office meeting africa', 'users')
lunch = t.img('lunch', 'Professionals helping themselves at a buffet lunch', 'An office lunch (landscape)', 'business buffet lunch', 'utensils')
boxes = t.img('boxes', 'Rows of packed lunch boxes with rice and vegetables', 'Lunch boxes ready to go (landscape)', 'meal prep containers rice', 'package')
bowls = t.img('bowls', 'Lunch bowls with pasta, chicken and greens', 'Lunch bowls (landscape)', 'meal prep trays pasta chicken', 'package')
rice = t.img('rice', 'A lunch box of rice, vegetables and chicken', 'A single lunch box (landscape)', 'lunch box rice vegetables', 'package')
greens = t.img('greens', 'Fresh lunch bowls with broccoli and beans', 'Healthy bowls (landscape)', 'healthy meal prep broccoli', 'salad')
grilled = t.img('grilled', 'Grilled chicken lunches neatly packed', 'Grilled chicken lunches (portrait)', 'meal prep grilled chicken rice', 'package')
sandwiches = t.img('sandwiches', 'A platter of finger sandwiches with olives', 'A meeting platter (landscape)', 'mini sandwiches platter', 'sandwich')
platter = t.img('platter', 'A long board of finger food', 'Finger food on a board (portrait)', 'finger food platter board', 'sandwich')
packing = t.img('packing', 'Packing named lunch bags in the kitchen', 'Orders being packed (portrait)', 'packing food paper bags takeout', 'truck')
scoop = t.img('scoop', 'Filling a lunch box at the kitchen counter', 'A lunch being packed (portrait)', 'scooping food takeout box', 'package')

FACTS = ('Lunch boxes from R95 a head', 'Order by 15:00 for tomorrow', '30-day accounts for companies')

t.page('home', 'Home', [
    sig(hero('ticket', 'Lunch for the whole office, sorted by 15:00.', 'Fresh lunch boxes, meeting platters and function catering for offices in Sandton, Rosebank and Midrand — delivered on time and invoiced monthly.',
             ('Order for your team', '/order'), ('See this week’s menu', '/menu'), [hero_img], facts=FACTS),
        kicker='Office catering · Sandton'),
    sig(features('how', 'Ordering is simple', [('calendar', 'Order by 15:00', 'Online or on WhatsApp — everyone picks their own, or let us choose.'),
                                               ('truck', 'Delivered by 12:00', 'Labelled with each name, to your reception.'),
                                               ('wallet', 'One invoice', 'Monthly, on a 30-day account.')]),
        layout='numbered', kicker='How it works'),
    sig(priced(t, 'home', 'prices', 'Prices per head', [
        ('Lunch box', 'A main, a side and a fruit.', 'per person', 95), ('Lunch box & drink', 'Add a juice or water.', 'per person', 115),
        ('Breakfast pack', 'Muffin, yoghurt cup and fruit.', 'per person', 65), ('Meeting platter', 'Sandwiches, wraps and fruit.', 'serves 10', 890),
        ('Coffee & tea service', 'Urn, cups and biscuits.', 'serves 20', 420), ('Working lunch buffet', 'Two mains, salads, dessert.', 'per person', 165, True)],
        intro='Prices exclude VAT. Free delivery for 10 or more.', note='Weekly and monthly orders get 10% off.'), layout='columns', kicker='Prices'),
    cards(t, 'home', 'services', 'What we deliver', 'For every kind of working day', [
        ('Daily lunch boxes', 'Named, labelled and still warm at 12:00.', boxes, 95, '/lunch'),
        ('Meeting platters', 'Sandwiches, wraps, fruit and sweet treats.', sandwiches, 890, '/platters'),
        ('Functions & year-ends', 'Canapés, buffets and braais for the whole company.', lunch, 280, '/functions'),
    ]),
    carte(t, 'home', 'menu', 'This week’s lunch boxes', [
        ('Monday & Tuesday', [('Butter chicken & rice', 'With sambals.', 95), ('Beef lasagne', 'Side salad.', 95), ('Falafel bowl', 'Hummus, couscous.', 95, ['Vegan'])], rice),
        ('Wednesday & Thursday', [('Peri-peri chicken', 'Savoury rice.', 95, ['Spicy']), ('Beef stew & pap', '', 95), ('Veg curry & roti', '', 95, ['Vegetarian'])], grilled),
        ('Friday', [('Fish & chips', 'Tartare sauce.', 105), ('Chicken wraps', 'Two per box.', 95), ('Greek salad bowl', '', 90, ['Vegetarian'])], greens),
    ], intro='A new menu every Monday. Halaal and vegetarian options every day.', layout='board', kicker='Menu', link=('The full menu', '/menu')),
    sig(image_text('kitchen', 'Cooked this morning, never yesterday', 'Our kitchen starts at 05:00. Every lunch is cooked, packed and labelled the same morning, and leaves in cooled vans by 10:30 — so it arrives fresh, not reheated.', packing, side='left',
                   button=('Open a company account', '/accounts')),
        layout='overlap', kicker='Fresh daily', image2=scoop['src'], image2Alt=scoop['alt']),
    sig(said(t, 'home', 'Offices say', [('Forty lunches, every name right, every day at 12:00. I don’t think about lunch any more.', 'Kerry-Ann B.', 'Office manager, Sandton', 5),
                                        ('Our board meetings finally have food people actually eat.', 'Mpho D.', 'Company secretary', 5),
                                        ('The monthly invoice makes finance happy too.', 'Rajesh P.', 'Finance, Rosebank', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('What’s the minimum order?', 'Five lunch boxes, or one platter.'), ('Can people choose their own?', 'Yes — share our order link and we collect everyone’s choice.'),
                                 ('Do you cater for dietary needs?', 'Halaal, vegetarian, vegan and gluten-free every day.')]),
        layout='split', kicker='Good to know', intro='Minimums, choices and diets.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('order', 'Tomorrow’s lunch, ordered in a minute.', 'Order by 15:00 for delivery tomorrow.', 'Order for your team', '/order'),
        layout='photo', kicker='Order', image=meeting['src'], imageAlt=meeting['alt']),
], seo_title='Office catering in Sandton — lunch boxes, meeting platters and functions', seo_description='Fresh lunch boxes from R95 a head, meeting platters and function catering, delivered on time and invoiced monthly.')


def desk_hero(heading, text, photo, button=('Order for your team', '/order')):
    return sig(hero('ticket', heading, text, button, images=[photo], facts=FACTS), kicker='Desk & Dish')


t.page('lunch', 'Lunch boxes', [
    desk_hero('Daily lunch boxes', 'Named, labelled and delivered by 12:00 — from R95 a head.', boxes),
    steps('daily', 'A day of lunch boxes', [('15:00 the day before', 'Orders close.'), ('05:00', 'The kitchen starts cooking.'),
                                            ('10:30', 'Packed, labelled, into cooled vans.'), ('Before 12:00', 'At your reception.')]),
    text('choice', 'Let everyone choose', 'Share your company’s order link with your team. Each person chooses from the day’s menu by 15:00; we deliver every box with a name on it, and send you one invoice at the end of the month.'),
])

t.page('platters', 'Meeting platters', [
    desk_hero('Meeting platters', 'Sandwiches, wraps, fruit and sweet treats — for 10 to 100.', sandwiches),
    offers(t, 'platters', 'platters', 'Platters', [
        ('Sandwich platter — serves 10', ['30 finger sandwiches', 'Three fillings'], 890, False, 'Order', '/order'),
        ('Working lunch — serves 10', ['Wraps & sandwiches', 'Fruit platter', 'Sweet treats'], 1290, True, 'Order', '/order'),
        ('Breakfast meeting — serves 10', ['Mini muffins & croissants', 'Yoghurt cups', 'Fruit'], 750, False, 'Order', '/order'),
    ]),
    image_text('board', 'For the boardroom', 'Platters arrive on real boards with napkins, plates and a printed list of what’s on them — including what’s vegetarian, halaal or contains nuts.', platter, side='left'),
])

t.page('functions', 'Functions', [
    desk_hero('Functions & year-end parties', 'Canapés, buffets and braais — for 20 to 600.', lunch, ('Ask for a quote', '/order')),
    offers(t, 'functions', 'functions', 'Popular functions', [
        ('Cocktail function', ['Eight canapés per guest', 'Waiters'], 280, False, 'Ask for a quote', '/order'),
        ('Year-end braai', ['Wors, chicken & steak', 'Salads & pap', 'Dessert'], 320, True, 'Ask for a quote', '/order'),
        ('Conference day', ['Breakfast, lunch & tea'], 285, False, 'Ask for a quote', '/order'),
    ]),
    gallery('recent', 'Recent functions', [lunch, casual, team, platter]),
])

t.page('menu', 'This week’s menu', [
    desk_hero('This week’s menu', 'A new menu every Monday — halaal and vegetarian every day.', rice),
    carte(t, 'menu', 'menu', 'Lunch boxes', [
        ('Monday & Tuesday', [('Butter chicken & rice', '', 95), ('Beef lasagne', '', 95), ('Falafel bowl', '', 95, ['Vegan'])], rice),
        ('Wednesday & Thursday', [('Peri-peri chicken', '', 95, ['Spicy']), ('Beef stew & pap', '', 95), ('Veg curry & roti', '', 95, ['Vegetarian'])], grilled),
        ('Friday', [('Fish & chips', '', 105), ('Chicken wraps', '', 95), ('Greek salad bowl', '', 90, ['Vegetarian'])], greens),
        ('Every day', [('Fruit cup', '', 25, ['Vegan']), ('Juice', '', 20), ('Still or sparkling water', '', 15)], bowls),
    ], layout='board', kicker='Menu', note='Allergies? Tell us when you order — every box is labelled.'),
])

t.page('accounts', 'Company accounts', [
    desk_hero('Company accounts', 'One invoice a month, 30-day terms, and an order link for your team.', team, ('Open an account', '/accounts')),
    steps('open', 'Opening an account', [('Apply', 'Company details and a contact in finance.'), ('Approved', 'Usually within a day.'),
                                         ('Your order link', 'Share it with your team.'), ('One invoice', 'At the end of each month.')]),
    quote('Open a company account', 'We’ll set you up within one working day.', ['Lunch boxes', 'Platters', 'Functions', 'All of these'],
          questions=[('Company name', 'short', [], True), ('Registration or VAT number', 'short', [], False), ('Number of staff', 'short', [], True)], submit='Open my account'),
])

t.page('faqs', 'FAQs', [
    desk_hero('FAQs', 'Orders, deliveries, accounts and dietary needs.', casual),
    faq('faq', 'Questions', [('What’s the minimum order?', 'Five lunch boxes, or one platter.'), ('When do orders close?', '15:00 the working day before.'),
                             ('Where do you deliver?', 'Sandton, Rosebank, Parktown, Midrand and Fourways.'), ('Is delivery free?', 'For 10 or more boxes.'),
                             ('Do you do halaal?', 'Yes — every day, from certified suppliers.'), ('Can we pay by card?', 'Yes, or on a 30-day company account.')]),
])

t.page('order', 'Order', [
    quote('Order for your team', 'Tell us what you need — we confirm by WhatsApp within the hour.', ['Lunch boxes', 'Meeting platter', 'Breakfast pack', 'Function'],
          questions=[('Delivery date', 'date', [], True), ('Delivery time', 'short', [], True), ('How many people?', 'short', [], True),
                     ('Company name', 'short', [], True)], details='Choices and dietary needs', submit='Place my order'),
    reach(t, 'order', 'Talk to us', 'WhatsApp for same-day questions.', 'Kitchen 2, 9 Wierda Road West, Sandton', '071 000 0023'),
], menu=False)
menu_items(t, [('Lunch boxes', 'lunch'), ('Platters', 'platters'), ('Functions', 'functions'), ('Menu', 'menu'), ('Accounts', 'accounts'), ('FAQs', 'faqs')])
footer_links(t, [('This week’s menu', 'menu'), ('Company accounts', 'accounts'), ('Order', 'order')])
t.write()

# ───────────────────────── Home kitchen & meal prep — Signature polaroid ─────────────────────────
t = T('catering', 'catering-home-kitchen', 'Home kitchen & meal prep', 3,
      'Signature polaroid: a home cook — this week’s dishes pinned beside a note with when to order, the weekly menu, '
      'meal plans, family trays, small parties and a simple order form.',
      '#3F7D20', '#E4572E', 'homely', 'round')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Home-cooked weekly meals, family trays and party food from my kitchen in Soweto — ordered by Thursday, delivered on Sunday.'
t.button = ('Order this week', '/order')
t.sample('Mama Thandi’s Kitchen', 'Soweto')
t.footer_contact = dict(address='Orlando West, Soweto (collection by arrangement)', phone='011 000 0024', whatsapp='071 000 0024',
                        email='orders@mamathandiskitchen.co.za', hours='Orders until Thursday 18:00\nDeliveries Sunday 14:00–18:00')
hero_img = t.img('hero', 'A bowl of slow-roasted beef with herbs', 'This week’s main dish (square)', 'african roasted meat bowl', 'soup')
jollof = t.img('jollof', 'Jollof rice with fried plantain', 'A favourite dish (square)', 'jollof rice plantain plate', 'soup')
chicken = t.img('chicken', 'Chicken, corn and plantain on the table', 'A family meal (square)', 'african meal chicken plantain corn', 'soup')
cook = t.img('cook', 'Thandi laughing with a whisk in her kitchen', 'The cook at home (portrait)', 'black woman cooking whisk happy', 'chef-hat')
son = t.img('son', 'Sipho mixing in the kitchen', 'Family helping in the kitchen (landscape)', 'black man mixing bowl kitchen', 'users')
chef = t.img('chef', 'A cheerful cook in her apron', 'A smiling cook (portrait)', 'smiling african chef apron', 'chef-hat')
helper = t.img('helper', 'Preparing fresh vegetables at the counter', 'Getting ready in the kitchen (portrait)', 'man apron kitchen vegetables', 'chef-hat')
prep = t.img('prep', 'Colourful meal-prep boxes with grains and vegetables', 'Meal-prep boxes (landscape)', 'meal prep boxes colorful', 'package')
falafel = t.img('falafel', 'Four meal boxes with falafel, rice and salad', 'Vegetarian meal boxes (landscape)', 'meal prep falafel boxes', 'salad')
plate = t.img('plate', 'A balanced box of rice, beans, chicken and vegetables', 'A balanced meal (portrait)', 'meal prep rice beans chicken', 'package')
curry = t.img('curry', 'Vegan lunch boxes with chickpea curry and rice', 'Plant-based boxes (portrait)', 'vegan lunch boxes curry', 'salad')
containers = t.img('containers', 'Dishes cooling in containers before packing', 'Food being packed (landscape)', 'food containers kitchen table', 'package')
chopping = t.img('chopping', 'Chopping vegetables on a wooden board', 'Fresh ingredients (landscape)', 'hands slicing vegetables board', 'salad')
pots = t.img('pots', 'Three-legged pots cooking over a fire', 'Cooking for a crowd (landscape)', 'african woman cooking pots outdoors', 'flame')

FACTS = ('Order by Thursday 18:00', 'Delivered Sunday afternoon', 'Soweto & Joburg South')

t.page('home', 'Home', [
    promo('promo', 'New this week: oxtail with samp — limited to 30 portions.', 'Order now', '/order'),
    sig(hero('polaroid', 'Home cooking, delivered on Sunday.', 'Proper home-cooked meals for your week — stews, curries, jollof and veggie bowls, cooked in my kitchen in Soweto and frozen or chilled for you.',
             ('Order this week', '/order'), ('This week’s menu', '/menu'), [hero_img, jollof, chicken], facts=FACTS),
        kicker='Home kitchen · Soweto'),
    statement('promise', 'From my kitchen', 'I cook the way my mother taught me — slowly, with real stock and no shortcuts. If you wouldn’t serve it to your family, I won’t serve it to yours.',
              link=('My story', '/about')),
    carte(t, 'home', 'menu', 'This week’s menu', [
        ('Mains', [('Oxtail & samp', 'Slow-cooked for six hours.', 120), ('Chicken curry & rice', 'Durban-style, medium.', 85, ['Spicy']),
                   ('Beef stew & dumplings', '', 90), ('Jollof rice & chicken', '', 85)]),
        ('Veggie & light', [('Lentil bobotie', 'With yellow rice.', 75, ['Vegetarian']), ('Chickpea curry', '', 70, ['Vegan']),
                            ('Roast veg & feta bowl', '', 75, ['Vegetarian'])]),
    ], intro='Single portions, frozen or chilled. Reheat in 5 minutes.', layout='card', kicker='Menu', link=('Order this week', '/order')),
    offers(t, 'home', 'plans', 'Meal plans', [
        ('Five lunches', ['Five single portions', 'Mix and match'], 380, False, 'Order', '/order'),
        ('Family week', ['Three family trays (serve 4)', 'Free delivery'], 690, True, 'Order', '/order'),
        ('Ten-meal freezer pack', ['Ten single portions', 'Labelled & dated'], 720, False, 'Order', '/order'),
    ], intro='Subscribe weekly and get every fifth week free.'),
    sig(shop(t, 'home', 'trays', 'Family trays', [
        ('Chicken curry tray, serves 4', 290, None, 'plate'), ('Jollof & chicken tray, serves 4', 290, None, 'jollof'),
        ('Veggie bowls, box of 4', 260, 290, 'falafel'), ('Chickpea curry, box of 4', 250, None, 'curry'),
        ('Meal-prep five pack', 380, None, 'prep')], intro='Order by Thursday 18:00 for Sunday.'), layout='shelf', kicker='Order ahead', linkLabel='All trays', linkHref='/family'),
    steps('how', 'How it works', [('Choose', 'From this week’s menu, by Thursday 18:00.'), ('Pay', 'Card, EFT or SnapScan.'),
                                  ('Delivered', 'Sunday afternoon, chilled or frozen.'), ('Enjoy', 'Reheat in five minutes.')]),
    sig(image_text('kitchen', 'A real kitchen, inspected and certified', 'I cook in a registered home kitchen with a certificate of acceptability from the City of Johannesburg. Everything is cooled quickly, packed in BPA-free containers and labelled with the date and what’s in it.', son, side='left',
                   button=('My story', '/about')),
        layout='overlap', kicker='Safe & clean', image2=containers['src'], image2Alt=containers['alt']),
    sig(said(t, 'home', 'Customers say', [('Like having my mother cook for me again. The oxtail is unreal.', 'Lindiwe S.', 'Weekly customer', 5),
                                          ('Five lunches on Sunday and I don’t think about food all week.', 'Kabelo T.', 'Five-lunch plan', 5),
                                          ('Her jollof is the best this side of Lagos — and I would know.', 'Funmi A.', 'Family trays', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Where do you deliver?', 'Soweto, Joburg South and the CBD — collection in Orlando West too.'),
                                 ('How long do meals keep?', 'Four days chilled, three months frozen.'),
                                 ('Can you cater for allergies?', 'Tell me when you order — every meal is labelled.')]),
        layout='split', kicker='Good to know', intro='Delivery, storage and allergies.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('order', 'Your week, sorted by Sunday.', 'Order by Thursday 18:00.', 'Order this week', '/order'),
        layout='photo', kicker='Order', image=chef['src'], imageAlt=chef['alt']),
], seo_title='Home-cooked meals delivered in Soweto — weekly meal prep and family trays', seo_description='Weekly home-cooked meals, meal plans and family trays from a certified home kitchen in Soweto. Order by Thursday, delivered Sunday.')
t.sb('home', 'promise', signature='Thandi Mokoena')


def home_hero(heading, text, photos, button=('Order this week', '/order')):
    return sig(hero('polaroid', heading, text, button, images=photos, facts=FACTS), kicker='Mama Thandi’s Kitchen')


t.page('menu', 'This week’s menu', [
    home_hero('This week’s menu', 'A new menu every Monday — order by Thursday 18:00.', [jollof, plate, chopping]),
    carte(t, 'menu', 'menu', 'Menu', [
        ('Mains', [('Oxtail & samp', '', 120), ('Chicken curry & rice', '', 85, ['Spicy']), ('Beef stew & dumplings', '', 90), ('Jollof rice & chicken', '', 85)]),
        ('Veggie & light', [('Lentil bobotie', '', 75, ['Vegetarian']), ('Chickpea curry', '', 70, ['Vegan']), ('Roast veg & feta bowl', '', 75, ['Vegetarian'])]),
        ('Sides', [('Chakalaka', '', 30, ['Vegan']), ('Creamy spinach', '', 30, ['Vegetarian']), ('Pap', '', 20, ['Vegan'])]),
        ('Sweet', [('Malva pudding', 'Two portions.', 55), ('Koeksisters', 'Six.', 45)]),
    ], layout='card', kicker='Menu', note='Single portions unless stated. Allergies? Tell me when you order.'),
])

t.page('plans', 'Meal plans', [
    home_hero('Meal plans', 'Lunches for the week, freezer packs, or a weekly family plan.', [prep, plate, falafel]),
    offers(t, 'plans', 'plans', 'Choose a plan', [
        ('Five lunches', ['Five single portions', 'Mix and match'], 380, False, 'Order', '/order'),
        ('Family week', ['Three family trays (serve 4)', 'Free delivery'], 690, True, 'Order', '/order'),
        ('Ten-meal freezer pack', ['Ten single portions', 'Labelled & dated'], 720, False, 'Order', '/order'),
    ]),
    text('subscribe', 'Subscribe and save', 'Weekly subscribers get every fifth week free and first pick of the specials. Skip a week whenever you like — just WhatsApp me by Wednesday.'),
])

t.page('family', 'Family trays', [
    home_hero('Family trays', 'Big trays for Sunday lunch, busy weeks and visitors.', [chicken, jollof, hero_img]),
    sig(shop(t, 'family', 'trays', 'Trays to order', [
        ('Chicken curry tray, serves 4', 290, None, 'plate'), ('Jollof & chicken tray, serves 4', 290, None, 'jollof'),
        ('Veggie bowls, box of 4', 260, 290, 'falafel'), ('Chickpea curry, box of 4', 250, None, 'curry'),
        ('Meal-prep five pack', 380, None, 'prep')], limit='up-to-12'), layout='shelf', kicker='Order ahead'),
    text('sunday', 'Sunday lunch', 'Order a Sunday lunch tray — roast chicken, rice, chakalaka, beetroot and creamy spinach for six — and spend Sunday with your family instead of in the kitchen.'),
])

t.page('parties', 'Small parties', [
    home_hero('Small parties', 'Birthdays, baby showers and stokvel days — food for 10 to 50.', [pots, chicken, prep], ('Ask about your party', '/order')),
    offers(t, 'parties', 'parties', 'Party food', [
        ('Party for 10', ['Two mains, three sides', 'Dessert'], 1450, False, 'Ask', '/order'),
        ('Party for 25', ['Three mains, four sides', 'Dessert & salads'], 3400, True, 'Ask', '/order'),
        ('Stokvel day for 50', ['Pots of stew, pap & sides', 'Serving dishes'], 6200, False, 'Ask', '/order'),
    ]),
    image_text('pots', 'Cooked in the big pots', 'For bigger days I cook outdoors in three-legged pots, the way it’s always been done at home — and deliver the pots hot to your door.', pots, side='left'),
])

t.page('about', 'My story', [
    home_hero('My story', 'Cooking for neighbours since 2018.', [cook, son, chef], ('This week’s menu', '/menu')),
    statement('story', 'My story', 'When I lost my office job in 2018, I started cooking lunches for the neighbours. Now my son Sipho delivers on Sundays, my sister helps on Saturdays, and three hundred families eat from my kitchen every week.',
              signature='Thandi Mokoena'),
    crew(t, 'about', 'The family', '', [('Thandi Mokoena', 'Cook & owner', 'Recipes from my mother’s kitchen.', 'cook'), ('Sipho Mokoena', 'Deliveries & orders', 'On the road every Sunday.', 'son'),
                                        ('Lerato Dube', 'Kitchen helper', 'Saturdays and big parties.', 'helper')]),
    accreditations('Certified', [('Certificate of acceptability', 'City of Johannesburg'), ('Food handlers’ course', 'Completed 2023'), ('Insured', 'Product liability cover')]),
])

t.page('faqs', 'FAQs', [
    home_hero('FAQs', 'Delivery, storage, allergies and payment.', [containers, plate, curry]),
    faq('faq', 'Questions', [('Where do you deliver?', 'Soweto, Joburg South and the CBD.'), ('When do orders close?', 'Thursday 18:00.'),
                             ('How long do meals keep?', 'Four days chilled, three months frozen.'), ('How do I pay?', 'Card, EFT or SnapScan.'),
                             ('Can I collect?', 'Yes, in Orlando West on Sunday afternoon.'), ('Do you cook halaal?', 'Not at the moment, sorry.')]),
])

t.page('order', 'Order', [
    quote('Order this week', 'Tell me what you’d like — I’ll confirm on WhatsApp with the total and a payment link.', ['Single meals', 'Meal plan', 'Family tray', 'Small party'],
          questions=[('Delivery or collection', 'choice', ['Delivery', 'Collection'], True), ('Your area', 'short', [], True), ('Your order', 'long', [], True)],
          details='Allergies or anything else?', submit='Send my order'),
    reach(t, 'order', 'WhatsApp me', 'Quickest for questions.', 'Orlando West, Soweto', '071 000 0024'),
], menu=False)
menu_items(t, [('Menu', 'menu'), ('Meal plans', 'plans'), ('Family trays', 'family'), ('Parties', 'parties'), ('My story', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('This week’s menu', 'menu'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

if __name__ == '__main__':
    write_slots()
