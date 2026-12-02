"""Sprint 42 — Food & hospitality, part B: event catering, corporate catering, home kitchen & meal prep.
Run: python3 food_b.py from scripts/templates."""
from lib import *

# ───────────────────────── Event catering ─────────────────────────
t = T('catering', 'catering-events', 'Event catering', 1,
      'Generous and celebratory: weddings, memorials, parties and traditional ceremonies, with menus, packages and quotes.',
      '#9A3412', '#16A34A', 'elegant', 'soft')
t.button = ('Get a quote', '/quote')
t.sample('Mama’s Table Catering', 'Pietermaritzburg')
spread = t.img('spread', 'A buffet spread at a wedding', 'A generous buffet spread at an event', 'african wedding buffet food', 'utensils')
plated = t.img('plated', 'A plated main course', 'A beautifully plated main course', 'plated main course event catering', 'utensils')
team = t.img('team', 'Our team serving guests', 'Catering staff serving guests at a wedding or function', 'catering staff serving guests', 'users')
dessert = t.img('dessert', 'A dessert table', 'A dessert table or wedding cake', 'dessert table wedding', 'cake')
umembeso = t.img('ceremony', 'Food for a traditional ceremony', 'Food for a traditional ceremony (umembeso, lobola, umemulo)', 'traditional african ceremony food pots', 'flame')
braai = t.img('braai', 'Meat on the braai at a party', 'Meat cooking on a braai or spit at an event', 'braai meat event', 'flame')
canapes = t.img('canapes', 'Canapés on a tray', 'Canapés or finger food on a tray', 'canapes finger food tray', 'utensils')
setup = t.img('setup', 'Tables set for a reception', 'Tables set with linen and décor for a reception', 'wedding reception tables decor', 'sparkles')
chef = t.img('chef', 'Our head cook', 'The head cook or caterer, portrait', 'african woman chef portrait', 'chef-hat')
memorial = t.img('memorial', 'A respectful memorial lunch', 'A simple, respectful buffet for a memorial or after-tears', 'simple buffet lunch community hall', 'heart')
salads = t.img('salads', 'Fresh salads in bowls', 'Bowls of fresh salads and sides', 'salads bowls buffet', 'leaf')

t.page('home', 'Home', [
    hero('slideshow', 'Food that brings everyone to the table',
         'Weddings, traditional ceremonies, memorials and parties — cooked with love, served with care, from 30 to 1,000 guests.',
         ('Get a quote', '/quote'), ('See our menus', '/menus'), [spread, setup, plated, dessert],
         facts=('30 to 1,000 guests', 'Halaal on request', 'Staff, crockery and setup included')),
    facts_bar('numbers', 'Trusted for the days that matter', [('900+', 'events catered'), ('15 years', 'in business'), ('4.9★', 'client rating'), ('1,000', 'guests at our biggest wedding')]),
    features('why', 'Why families choose us', [
        ('utensils', 'Generous portions', 'Nobody leaves hungry — we plan for seconds.'),
        ('heart', 'Tradition, done right', 'Umembeso, lobola, umemulo and memorials, with the dishes your family expects.'),
        ('users', 'Friendly, uniformed staff', 'Serving, clearing and washing up, so you can enjoy your day.'),
        ('check', 'Everything included', 'Chafing dishes, crockery, cutlery and linen.'),
        ('shield', 'Food safety first', 'Certified kitchen, trained staff and food kept hot or cold.'),
        ('wallet', 'Clear quotes', 'Per-head prices with no surprises on the day.'),
    ]),
    offers(t, 'home', 'packages', 'Popular packages', [
        ('Celebration buffet', ['Two meats, rice and pap', 'Three salads', 'Dessert', 'Staff and crockery'], 185, False, 'Get a quote', '/quote'),
        ('Wedding feast', ['Canapés on arrival', 'Three meats, four sides', 'Dessert table', 'Full service team'], 320, True, 'Get a quote', '/quote'),
        ('Memorial lunch', ['One meat, rice and pap', 'Two salads', 'Juice', 'Staff to serve'], 120, False, 'Get a quote', '/quote'),
    ], intro='Per guest, for 100 guests or more. Smaller groups welcome — ask us.'),
    image_text('story', 'Cooking for families since 2010', 'It started with Mama cooking for her church’s weddings. Word spread, and now our team caters for more than 60 events a year — but every pot is still seasoned the way she taught us.', chef, button=('Our story', '/about')),
    gallery('events', 'Recent events', [spread, plated, dessert, umembeso, setup, team]),
    steps('how', 'How it works', [
        ('Tell us about your event', 'Date, venue, number of guests and the kind of food you’d love.'),
        ('Get a quote in 24 hours', 'A clear per-head price with menu options.'),
        ('Tasting & deposit', 'Weddings get a tasting; a 50% deposit books your date.'),
        ('We cook, serve and clean', 'You enjoy the day.'),
    ]),
    said(t, 'home', 'What families say', [
        ('400 guests at our wedding and the food was still hot at the end. Everyone asked for their number.', 'Zanele & Mandla', 'Wedding', 5),
        ('They handled my father’s memorial with so much respect. One less thing to worry about.', 'Busi N.', 'Memorial', 5),
        ('The umembeso food was exactly how gogo would make it.', 'Thobeka M.', 'Umembeso', 5),
    ]),
    faq('faq', 'Questions families ask', [
        ('How far ahead should we book?', 'Three to six months for weddings in summer; two weeks for most other events.'),
        ('Do you bring crockery and staff?', 'Yes, it’s included in our packages.'),
        ('Can you cook halaal or vegetarian?', 'Yes — we have a halaal menu and plenty of vegetarian dishes.'),
        ('How far do you travel?', 'Anywhere in KZN; travel beyond 50 km is quoted separately.'),
    ]),
    cta('quote', 'Planning an event?', 'Tell us the date and number of guests — we’ll reply within 24 hours.', 'Get a quote', '/quote'),
], seo_title='Wedding, ceremony and event catering in KZN', seo_description='Catering for weddings, traditional ceremonies, memorials and parties, from 30 to 1,000 guests.')

t.page('menus', 'Menus', [
    hero('split', 'Our menus', 'Mix and match, or let us suggest a menu for your event.', ('Get a quote', '/quote'), images=[plated]),
    dishes(t, 'menus', 'menu', 'Choose your dishes', [
        ('Meats', [('Roast chicken', 'Herb-roasted, falling off the bone.', 0, ['Halaal']), ('Beef stew', 'Slow-cooked with vegetables.', 0),
                   ('Lamb curry', 'Durban-style, medium heat.', 0, ['Spicy']), ('Braai meat', 'Boerewors, chops and chicken.', 0)]),
        ('Starch', [('Yellow rice with raisins', '', 0, ['Vegetarian']), ('Pap and chakalaka', '', 0, ['Vegan']), ('Samp and beans', '', 0, ['Vegan']), ('Roast potatoes', '', 0, ['Vegetarian'])]),
        ('Salads & sides', [('Beetroot salad', '', 0, ['Vegan']), ('Coleslaw', '', 0, ['Vegetarian']), ('Potato salad', '', 0, ['Vegetarian']), ('Roast vegetables', '', 0, ['Vegan'])]),
        ('Desserts', [('Malva pudding & custard', '', 0), ('Trifle', '', 0), ('Fruit salad & ice cream', '', 0)]),
    ], note='Prices depend on your menu and number of guests — see our packages or ask for a quote.'),
    gallery('food', 'On the table', [spread, salads, braai, canapes, dessert]),
], seo_title='Catering menus — meats, sides, salads and desserts', seo_description='Choose your dishes for weddings and events: halaal and vegetarian options available.')

t.page('weddings', 'Weddings', [
    hero('split', 'Wedding catering', 'From canapés on arrival to the last slice of cake.', ('Get a wedding quote', '/quote'), images=[setup]),
    offers(t, 'weddings', 'packages', 'Wedding packages', [
        ('Classic', ['Buffet: two meats, four sides', 'Dessert', 'Service team'], 260, False, 'Get a quote', '/quote'),
        ('Feast', ['Canapés on arrival', 'Three meats, five sides', 'Dessert table', 'Service team'], 320, True, 'Get a quote', '/quote'),
        ('Plated', ['Three-course plated meal', 'Waiters per table', 'Coffee & tea'], 420, False, 'Get a quote', '/quote'),
    ], intro='Per guest, from 100 guests. Includes crockery, cutlery and linen.'),
    steps('day', 'On your wedding day', [
        ('Setup', 'We arrive four hours early to set up the kitchen and buffet.'),
        ('Welcome', 'Canapés and drinks as guests arrive.'),
        ('The meal', 'Served hot, on time, with seconds.'),
        ('Clean up', 'We pack up and leave the venue tidy.'),
    ]),
    image_text('tasting', 'A tasting before you decide', 'Couples booking a wedding package come in for a tasting of up to six dishes, so you know exactly what your guests will enjoy.', plated, side='left'),
], seo_title='Wedding catering packages', seo_description='Buffet, feast and plated wedding packages with a tasting and full service team.')

t.page('ceremonies', 'Ceremonies & memorials', [
    hero('split', 'Traditional ceremonies & memorials', 'Respectful service and the food your family expects.', ('Ask for a quote', '/quote'), images=[umembeso]),
    features('ceremonies', 'We cater for', [
        ('heart', 'Umembeso & lobola', 'Traditional dishes cooked in big pots, served with care.'),
        ('award', 'Umemulo & coming-of-age', 'Feasts for the whole community.'),
        ('users', 'Memorials & after-tears', 'Simple, generous meals with staff who serve quietly.'),
        ('calendar', 'Unveilings', 'Lunches for family and guests after the ceremony.'),
    ]),
    image_text('memorial', 'When you need us quickly', 'We understand that memorials are often arranged within days. Call us — we can usually confirm within a few hours and keep the menu simple and dignified.', memorial, side='left'),
    text('cultural', 'Your traditions, your way', 'Every family does things differently. Tell us how your ceremony runs — who eats first, which dishes are served when, and anything we should know — and our team will follow it respectfully.'),
], seo_title='Catering for traditional ceremonies and memorials', seo_description='Umembeso, lobola, umemulo, memorials and unveilings, catered with respect.')

t.page('parties', 'Parties & corporate', [
    hero('split', 'Parties, birthdays and year-end functions', 'Braais, finger food and buffets for 30 guests and more.', ('Get a quote', '/quote'), images=[braai]),
    offers(t, 'parties', 'packages', 'Party menus', [
        ('Braai party', ['Three braai meats', 'Pap, chakalaka and salads', 'Braai master'], 165, True, 'Get a quote', '/quote'),
        ('Finger food', ['Eight snacks per person', 'Sweet treats', 'Serving staff'], 140, False, 'Get a quote', '/quote'),
    ], intro='Per guest, from 30 guests.'),
    gallery('food', 'Party food', [braai, canapes, dessert]),
], seo_title='Party and year-end function catering', seo_description='Braai parties, finger food and buffets for birthdays and year-end functions.')

t.page('about', 'About', [
    hero('split', 'Our story', 'A family kitchen that grew one event at a time.', ('Get a quote', '/quote'), images=[chef]),
    text('story', 'How we started', 'Mama started cooking for weddings at her church in 2010, with borrowed pots and her sisters as staff. Today we have a certified kitchen, a fleet of vans and a team of 25 — and every recipe still comes from her notebook.'),
    crew(t, 'about', 'The team', '', [('Mama Nomvula', 'Founder & head cook', 'Still tastes every pot before it leaves the kitchen.', 'chef')]),
    gallery('work', 'Our team at work', [team, setup, spread]),
], seo_title='About us — a family catering business since 2010', seo_description='Family recipes, a certified kitchen and a team of 25.')

t.page('faqs', 'FAQs', [
    hero('centered', 'Questions', 'Everything you need to plan with confidence.', ('Get a quote', '/quote')),
    faq('faq', 'FAQs', [
        ('What’s the minimum number of guests?', '30 guests for most packages.'),
        ('What’s included?', 'Food, serving staff, chafing dishes, crockery, cutlery and linen. Tables, chairs and décor can be added.'),
        ('How do payments work?', '50% deposit to book, the balance seven days before the event.'),
        ('Can we bring our own cake?', 'Yes, and we’ll cut and serve it for you.'),
        ('What if guest numbers change?', 'Final numbers are needed 7 days before the event.'),
    ]),
], menu=False)

t.page('quote', 'Get a quote', [
    hero('centered', 'Get a quote', 'Tell us about your event — we reply within 24 hours.', ('Call us', '/quote')),
    quote('Your event', 'No obligation.', ['Wedding', 'Traditional ceremony', 'Memorial', 'Party', 'Corporate function'],
          questions=[('Event date', 'date', '', True), ('Number of guests', 'short', '', True), ('Venue / town', 'short', '', True), ('Halaal needed?', 'yesno', '', False)]),
    reach(t, 'quote', 'Contact us', 'WhatsApp is quickest.', '22 Church Street, Pietermaritzburg', '033 000 0033'),
    where(t, 'quote', 'Where we cater', 'Across KZN.', ['Pietermaritzburg', 'Durban', 'Howick', 'Richmond', 'Ladysmith', 'Midlands']),
], seo_title='Get a catering quote', seo_description='Tell us your date and number of guests for a quote within 24 hours.')
menu_items(t, [('Menus', 'menus'), ('Weddings', 'weddings'), ('Ceremonies', 'ceremonies'), ('Parties', 'parties'), ('About', 'about'), ('Get a quote', 'quote')])
footer_links(t, [('Menus', 'menus'), ('FAQs', 'faqs'), ('Get a quote', 'quote')])
t.write()

# ───────────────────────── Corporate catering ─────────────────────────
t = T('catering', 'catering-corporate', 'Corporate & office catering', 2,
      'Crisp and dependable: daily lunches, meeting platters, conferences and year-end functions, ordered with ease.',
      '#0F766E', '#F97316', 'clean', 'soft')
t.button = ('Request a quote', '/order')
t.sample('Boardroom Kitchen', 'Sandton')
platter = t.img('platter', 'A meeting platter', 'A meeting platter: wraps, sandwiches and fruit', 'sandwich wrap platter meeting', 'utensils')
lunchbox = t.img('lunchbox', 'Packed lunch boxes', 'Neatly packed lunch boxes ready to deliver', 'packed lunch boxes', 'package')
hero_img = t.img('hero', 'A team lunch at the office', 'Colleagues enjoying a catered lunch in an office', 'office team lunch catering', 'users')
breakfast = t.img('breakfast', 'A breakfast platter for a meeting', 'Breakfast platter: pastries, fruit, yoghurt', 'breakfast platter pastries fruit', 'coffee')
conference = t.img('conference', 'A conference buffet', 'A buffet at a conference or training day', 'conference buffet lunch', 'building-2')
yearend = t.img('yearend', 'A year-end function', 'A year-end function with guests and food', 'corporate year end party dinner', 'sparkles')
delivery = t.img('delivery', 'Our driver delivering an order', 'A driver delivering catering to an office', 'catering delivery office', 'truck')
salad = t.img('salad', 'A healthy salad bowl', 'A healthy salad or grain bowl', 'healthy salad bowl', 'leaf')
kitchen = t.img('kitchen', 'Our kitchen team', 'A professional catering kitchen at work', 'commercial kitchen chefs preparing food', 'chef-hat')
coffee = t.img('coffee', 'Coffee station', 'A coffee and tea station at a meeting', 'coffee station conference', 'coffee')

t.page('home', 'Home', [
    hero('split', 'Office catering that just works',
         'Meeting platters, staff lunches and conference catering — on time, beautifully packed and easy to order.',
         ('Request a quote', '/order'), ('See the menu', '/menu'), [hero_img],
         facts=('Order by 15:00 for tomorrow', 'Delivered across Joburg', 'Monthly invoicing for companies')),
    facts_bar('numbers', 'Feeding busy teams', [('98%', 'on time'), ('120', 'companies served'), ('6,000', 'meals a month'), ('15:00', 'next-day cut-off')]),
    features('why', 'Why offices order from us', [
        ('clock', 'On time, every time', 'Delivered and set up before your meeting starts.'),
        ('leaf', 'Fresh and balanced', 'Wholesome food, with vegetarian and vegan options in every order.'),
        ('check', 'Dietary needs labelled', 'Halaal, gluten-free and allergens clearly marked.'),
        ('wallet', 'Easy invoicing', 'Order online, pay on account, get one monthly invoice.'),
        ('truck', 'We deliver and set up', 'Platters arrive ready to serve, with napkins and plates.'),
        ('users', 'Scales with you', 'From a board meeting of 8 to a conference of 500.'),
    ]),
    offers(t, 'home', 'platters', 'Most-ordered platters', [
        ('Breakfast platter', ['Mini croissants and muffins', 'Yoghurt and granola cups', 'Fresh fruit'], 85, False, 'Order', '/order'),
        ('Lunch platter', ['Wraps and gourmet sandwiches', 'Salad', 'Sweet treat'], 120, True, 'Order', '/order'),
        ('Hot lunch', ['Choice of two mains', 'Rice or salad', 'Delivered in warmers'], 145, False, 'Order', '/order'),
    ], intro='Per person, minimum 8 people.'),
    image_text('daily', 'Daily staff lunches', 'Give your team lunch every day without running a canteen. Choose from a rotating weekly menu, and staff order their meals through a simple link by 10:00.', lunchbox, button=('How it works', '/daily')),
    gallery('food', 'From our kitchen', [platter, breakfast, salad, conference, coffee, yearend]),
    steps('how', 'Ordering is easy', [
        ('Choose your platters', 'From the menu, or ask for a custom spread.'),
        ('Tell us when and where', 'Order by 15:00 for next-day delivery.'),
        ('We deliver and set up', 'On time, with plates and napkins.'),
        ('One monthly invoice', 'For companies with an account.'),
    ]),
    said(t, 'home', 'What our clients say', [
        ('Never once late in two years. Our board meetings depend on it.', 'Office manager', 'Financial services firm', 5),
        ('The daily lunch service changed our office culture. Everyone eats together now.', 'HR director', 'Tech company, 80 staff', 5),
        ('500 delegates, three days, not a single complaint.', 'Events lead', 'Industry conference', 5),
    ]),
    logos('clients', 'Trusted by teams across Joburg'),
    faq('faq', 'Questions', [
        ('What’s the minimum order?', '8 people for platters, 15 for hot lunches.'),
        ('Can I order on the same day?', 'Before 09:00 for lunch, subject to availability.'),
        ('Do you open company accounts?', 'Yes — 30-day accounts for registered companies.'),
    ]),
    cta('order', 'Feed your next meeting', 'Request a quote or set up a company account today.', 'Request a quote', '/order'),
], seo_title='Office and corporate catering in Sandton and Joburg', seo_description='Meeting platters, daily staff lunches and conference catering, delivered on time with monthly invoicing.')

t.page('menu', 'Menu', [
    hero('split', 'Menu', 'Platters and hot meals, with dietary needs labelled.', ('Request a quote', '/order'), images=[platter]),
    dishes(t, 'menu', 'menu', 'Our menu', [
        ('Breakfast', [('Pastry & fruit platter', 'Per person.', 85), ('Yoghurt & granola cups', '', 35, ['Vegetarian']), ('Breakfast wraps', 'Egg, cheese and bacon or mushroom.', 55)]),
        ('Lunch platters', [('Gourmet sandwiches', 'Four fillings.', 95), ('Wrap platter', 'Chicken, falafel and beef.', 110), ('Salad bowls', 'Grain, greens and protein.', 89, ['Vegan'])]),
        ('Hot meals', [('Butter chicken & rice', '', 145, ['Halaal']), ('Beef lasagne & salad', '', 145), ('Vegetable curry & rice', '', 125, ['Vegan', 'Spicy'])]),
        ('Drinks & extras', [('Coffee & tea station', 'Per person.', 35), ('Juice & water', '', 25), ('Sweet treats', 'Brownies and slices.', 30)]),
    ], note='Prices per person, excluding VAT. Delivery free over R2,500.'),
], seo_title='Corporate catering menu', seo_description='Breakfast and lunch platters, hot meals and drinks for meetings.')

t.page('daily', 'Daily staff lunches', [
    hero('split', 'Daily staff lunches', 'A healthy lunch for your team every day — no canteen needed.', ('Ask about a trial week', '/order'), images=[lunchbox]),
    steps('how', 'How it works', [('Choose a plan', 'Company-paid, subsidised or staff-paid.'), ('Staff order by 10:00', 'Through a simple link.'),
                                  ('We deliver by 12:30', 'Labelled with each person’s name.'), ('Monthly invoice', 'With a report per department.')]),
    features('plans', 'Why it works', [('heart', 'Happier teams', 'Lunch together, every day.'), ('leaf', 'Balanced menu', 'A new menu every week.'),
                                       ('wallet', 'Predictable cost', 'Set price per meal.')]),
    image_text('kitchen', 'Cooked fresh every morning', 'Our kitchen starts at 05:00 so every meal is cooked that morning, packed in recyclable containers and delivered while it’s fresh.', kitchen, side='left'),
], seo_title='Daily staff lunch service', seo_description='A healthy lunch delivered daily for your team, with simple ordering and monthly invoicing.')

t.page('events', 'Conferences & functions', [
    hero('split', 'Conferences, training days and year-end functions', 'Full-day catering and evening functions for 30 to 500 guests.', ('Request a quote', '/order'), images=[conference]),
    offers(t, 'events', 'packages', 'Packages', [
        ('Full conference day', ['Arrival coffee & breakfast', 'Mid-morning tea', 'Buffet lunch', 'Afternoon tea'], 395, True, 'Request a quote', '/order'),
        ('Year-end function', ['Canapés', 'Buffet or plated dinner', 'Service staff'], 450, False, 'Request a quote', '/order'),
    ], intro='Per person, from 30 guests.'),
    gallery('events', 'Recent functions', [conference, yearend, coffee]),
], seo_title='Conference and year-end function catering', seo_description='Full conference days and year-end functions for 30 to 500 guests.')

t.page('about', 'About', [
    hero('split', 'About us', 'Reliable catering, run like a business.', ('Request a quote', '/order'), images=[delivery]),
    text('story', 'Our story', 'We started Boardroom Kitchen after too many meetings with late, soggy sandwiches. Today we deliver more than 6,000 meals a month, with our own drivers and a kitchen that runs on checklists and temperature logs.'),
    accreditations('Certificates', []),  # an owner lists their own; the example shows these
], seo_title='About us', seo_description='A professional catering kitchen with our own delivery team.')
t.sb('about', 'accreditations', items=[{'name': n, 'logo': '', 'detail': d} for n, d in [
    ('Certificate of acceptability', 'Municipal food safety certificate'), ('Halaal certified', 'Selected dishes'), ('B-BBEE Level 2', 'Supplier documents on request')]])

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Ordering, delivery and accounts.', ('Request a quote', '/order')),
    faq('faq', 'FAQs', [
        ('Which areas do you deliver to?', 'Sandton, Rosebank, Midrand, Fourways and the Joburg CBD.'),
        ('Do you supply plates and napkins?', 'Yes, eco-friendly disposables are included.'),
        ('Can you handle allergies?', 'Yes — tell us, and each meal is labelled.'),
        ('Do you supply supplier documents?', 'Tax clearance, B-BBEE certificate and bank letter on request.'),
    ]),
], menu=False)

t.page('order', 'Order & quote', [
    hero('centered', 'Request a quote or place an order', 'We reply within two working hours.', ('Call us', '/order')),
    quote('Your order', 'Orders by 15:00 are delivered the next working day.', ['Meeting platters', 'Daily staff lunches', 'Conference', 'Year-end function'],
          questions=[('Company', 'short', '', True), ('Date', 'date', '', True), ('Number of people', 'short', '', True), ('Dietary needs', 'long', '', False)]),
    reach(t, 'order', 'Contact us', 'Email or WhatsApp for accounts.', '5 Rivonia Road, Sandton', '011 000 0055', email='orders@example.co.za'),
    where(t, 'order', 'Delivery areas', '', ['Sandton', 'Rosebank', 'Midrand', 'Fourways', 'Joburg CBD']),
], seo_title='Order corporate catering', seo_description='Request a quote or order platters for next-day delivery.')
t.page('quality', 'Quality & food safety', [
    hero('split', 'Quality & food safety', 'How we keep every meal safe, fresh and on time.', ('Request a quote', '/order'), images=[kitchen]),
    text('safety', 'Food safety you can check', 'Our kitchen holds a municipal certificate of acceptability and is inspected every year. Every hot meal is cooked to a safe core temperature, chilled food is kept below 5 °C, and every delivery travels in insulated boxes with the time it left the kitchen on the label.\n\nOur staff are trained in food hygiene, and we keep temperature logs you can ask to see.'),
    features('quality', 'Our standards', [
        ('shield', 'Certified kitchen', 'Certificate of acceptability and annual inspections.'),
        ('check', 'Allergens labelled', 'Each meal lists the main allergens.'),
        ('clock', 'Cooked the same morning', 'Nothing is cooked the day before.'),
        ('leaf', 'Less packaging', 'Recyclable containers and platters collected for reuse.'),
    ]),
    text('suppliers', 'Where our food comes from', 'We buy vegetables from growers in the Magaliesberg, bread from a bakery in Fourways and meat from a butcher we’ve worked with for years. When something isn’t good enough, we change the menu rather than lower the standard.'),
], seo_title='Quality and food safety', seo_description='Certified kitchen, labelled allergens and meals cooked the same morning.')
menu_items(t, [('Menu', 'menu'), ('Daily lunches', 'daily'), ('Conferences', 'events'), ('About', 'about'), ('Order', 'order')])
footer_links(t, [('Menu', 'menu'), ('Quality', 'quality'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

# ───────────────────────── Home kitchen & meal prep ─────────────────────────
t = T('catering', 'catering-home-kitchen', 'Home kitchen & meal prep', 3,
      'Homely and personal: weekly meals, braai packs, cakes and orders to collect or have delivered.',
      '#B45309', '#65A30D', 'friendly', 'round')
t.button = ('Order this week', '/order')
t.sample('Nomsa’s Kitchen', 'Soshanguve')
meals = t.img('meals', 'Weekly meal-prep containers', 'Weekly meal-prep containers, neatly packed', 'meal prep containers', 'package')
cake = t.img('cake', 'A home-baked celebration cake', 'A home-baked celebration cake', 'homemade birthday cake', 'cake')
cook = t.img('cook', 'Our cook in her kitchen', 'The cook in a home kitchen, smiling', 'african woman cooking home kitchen smiling', 'chef-hat')
hero_img = t.img('hero', 'A home-cooked plate of food', 'A generous home-cooked plate: meat, pap or rice and veg', 'african home cooked meal plate', 'utensils')
braai = t.img('braai', 'A braai pack ready to collect', 'Raw braai meat pack: boerewors, chops, chicken', 'braai meat pack raw', 'flame')
stew = t.img('stew', 'A pot of beef stew', 'A pot of stew or curry on the stove', 'beef stew pot', 'flame')
kota = t.img('kota', 'A kota sandwich', 'A kota or bunny chow', 'kota sandwich south african', 'utensils')
baking = t.img('baking', 'Scones and muffins', 'Homemade scones, muffins or rusks', 'homemade scones muffins', 'wheat')
collect = t.img('collect', 'A customer collecting an order', 'A customer collecting a food order at the door', 'food order pickup customer smiling', 'smile')
family = t.img('family', 'A family dinner', 'A family sharing a meal at home', 'african family dinner table', 'heart')

t.page('home', 'Home', [
    hero('split', 'Home cooking, made for your week',
         'Weekly meals, Sunday lunch, braai packs and cakes — cooked in my kitchen, ready for you to collect or have delivered.',
         ('Order this week', '/order'), ('See this week’s menu', '/menu'), [hero_img],
         facts=('Order by Thursday for next week', 'Collect or delivery', 'Pay by EFT or cash')),
    facts_bar('numbers', 'Feeding families since 2017', [('250+', 'regular families'), ('5★', 'on Facebook'), ('Thursday', 'order cut-off'), ('R65', 'meals from')]),
    features('why', 'Why families order every week', [
        ('heart', 'Cooked like at home', 'Real recipes, generous portions, no shortcuts.'),
        ('clock', 'Saves you hours', 'Five dinners sorted, no shopping, no cooking.'),
        ('wallet', 'Fair prices', 'Cheaper than takeaways and better for you.'),
        ('package', 'Packed to last', 'Freezer-safe containers with heating instructions.'),
        ('truck', 'Delivered nearby', 'Delivery on Sundays and Wednesdays, or collect.'),
        ('message', 'Order on WhatsApp', 'Send your order, pay, done.'),
    ]),
    dishes(t, 'home', 'week', 'This week’s menu', [
        ('Mains', [('Beef stew & pap', 'Slow-cooked with carrots and potatoes.', 75), ('Chicken curry & rice', 'Mild, family-friendly.', 70, ['Halaal']),
                   ('Mogodu & dumplings', 'Thursdays only.', 85), ('Veg lasagne', 'With butternut and spinach.', 65, ['Vegetarian'])]),
    ], note='Each meal serves one generously. Family packs (4) available.'),
    image_text('story', 'Hi, I’m Nomsa', 'I started cooking for neighbours during lockdown, and now my kitchen feeds more than 250 families a week. Everything is cooked fresh in small batches, the way my mother taught me.', cook, button=('My story', '/about')),
    gallery('food', 'From my kitchen', [stew, kota, meals, braai, cake, baking]),
    steps('how', 'How ordering works', [
        ('See the menu', 'A new menu every Monday.'),
        ('Order by Thursday', 'On WhatsApp or the order form.'),
        ('Pay by EFT', 'Or cash on collection.'),
        ('Collect or delivery', 'Sundays and Wednesdays.'),
    ]),
    said(t, 'home', 'What families say', [
        ('My kids ask for Nomsa’s chicken curry every week. It tastes like my mother’s.', 'Lerato M.', 'Weekly family pack', 5),
        ('The braai pack for my birthday was perfect — and so much cheaper than the butcher.', 'Thabo K.', 'Braai pack', 5),
        ('Healthy meals ready in the freezer has saved my sanity.', 'Dineo P.', 'Meal prep', 5),
    ]),
    promo('promo', 'New customers: 10% off your first family pack this month.', 'Order now', '/order'),
    cta('order', 'Let me cook for you this week', 'Order by Thursday for next week’s meals.', 'Order now', '/order'),
], seo_title='Home-cooked weekly meals, braai packs and cakes in Soshanguve', seo_description='Weekly home-cooked meals, Sunday lunch, braai packs and cakes to collect or have delivered.')

t.page('menu', 'Weekly menu', [
    hero('split', 'This week’s menu', 'Order by Thursday for collection or delivery.', ('Order now', '/order'), images=[stew]),
    dishes(t, 'menu', 'menu', 'Menu', [
        ('Mains', [('Beef stew & pap', '', 75), ('Chicken curry & rice', '', 70, ['Halaal']), ('Mogodu & dumplings', 'Thursdays only.', 85), ('Veg lasagne', '', 65, ['Vegetarian'])]),
        ('Sunday lunch', [('Roast chicken plate', 'Rice, beetroot, coleslaw and potato salad.', 95), ('Family Sunday lunch', 'Serves 4.', 340)]),
        ('Kotas & quick meals', [('Full house kota', 'Chips, russian, polony, egg and cheese.', 55), ('Chicken mayo kota', '', 45)]),
    ], note='Meals are frozen on request. Heating instructions on every lid.'),
    offers(t, 'menu', 'packs', 'Meal packs', [
        ('5-day meal prep', ['Five dinners for one', 'Balanced portions'], 340, True, 'Order', '/order'),
        ('Family pack', ['Four portions of two meals', 'Serves 4 for two nights'], 520, False, 'Order', '/order'),
    ]),
], seo_title='Weekly menu — home-cooked meals and Sunday lunch', seo_description='This week’s home-cooked meals, Sunday lunch and kotas, to order by Thursday.')

t.page('braai', 'Braai packs', [
    hero('split', 'Braai packs', 'Marinated meat packs, ready for the fire.', ('Order a braai pack', '/order'), images=[braai]),
    offers(t, 'braai', 'packs', 'Braai packs', [
        ('Small (4 people)', ['Boerewors, chops, chicken', 'Marinated'], 350, False, 'Order', '/order'),
        ('Party (10 people)', ['Boerewors, chops, chicken, steak', 'Pap & chakalaka'], 950, True, 'Order', '/order'),
    ], intro='Order two days ahead.'),
    text('tips', 'Braai like a pro', 'Light the fire an hour before you cook so the coals are hot and even. Start with chicken, then chops and wors, and leave the steak for last. Let the meat rest for five minutes before serving.'),
], seo_title='Braai packs to order', seo_description='Marinated braai packs for 4 or 10 people, with pap and chakalaka.')

t.page('cakes', 'Cakes & baking', [
    hero('split', 'Cakes & baking', 'Birthday cakes, scones and rusks, baked at home.', ('Order a cake', '/order'), images=[cake]),
    dishes(t, 'cakes', 'baking', 'Baking', [
        ('Cakes', [('Birthday cake (20 cm)', 'Chocolate, vanilla or red velvet.', 380), ('Cupcakes (12)', '', 180)]),
        ('Tea-time', [('Scones (12)', 'With jam and cream.', 120, ['Vegetarian']), ('Buttermilk rusks (1 kg)', '', 140, ['Vegetarian'])]),
    ], note='Order three days ahead.'),
    gallery('bakes', 'Recent bakes', [cake, baking]),
], seo_title='Homemade cakes, scones and rusks', seo_description='Birthday cakes, cupcakes, scones and rusks baked at home.')

t.page('about', 'About', [
    hero('split', 'About me', 'From feeding neighbours to feeding 250 families.', ('Order now', '/order'), images=[cook]),
    text('story', 'My story', 'When lockdown started, I cooked a big pot of stew for neighbours who were struggling. They told their friends, and their friends told theirs. Today I cook from a registered home kitchen with two helpers, and I still answer every WhatsApp myself.'),
    image_text('family', 'Food that brings families together', 'My favourite messages are photos of families sitting down to eat together. That’s why I do this.', family, side='left'),
], seo_title='About Nomsa’s Kitchen', seo_description='A home kitchen feeding 250 families a week.')

t.page('faqs', 'FAQs', [
    hero('centered', 'FAQs', 'Ordering, paying and collecting.', ('Order now', '/order')),
    faq('faq', 'FAQs', [
        ('When must I order?', 'By Thursday 18:00 for the following week.'),
        ('Where do you deliver?', 'Within 10 km, for R30, on Sundays and Wednesdays.'),
        ('How long do meals last?', 'Three days in the fridge or three months in the freezer.'),
        ('How do I pay?', 'EFT before collection, or cash when you collect.'),
    ]),
    image_text('collect', 'Collecting your order', 'Collection is from my gate on Sundays 10:00–14:00 and Wednesdays 16:00–19:00. Bring a cooler bag in summer.', collect, side='left'),
], menu=False)

t.page('order', 'Order', [
    hero('centered', 'Place your order', 'Order by Thursday for next week.', ('Order on WhatsApp', '/order')),
    quote('Your order', 'I’ll confirm on WhatsApp with the total.', ['5-day meal prep', 'Family pack', 'Sunday lunch', 'Braai pack', 'Cake'],
          questions=[('Collect or delivery?', 'choice', ['Collect', 'Delivery'], True), ('Delivery address', 'short', '', False), ('Date needed', 'date', '', True)]),
    reach(t, 'order', 'Contact me', 'WhatsApp is best.', 'Block L, Soshanguve', '072 000 0072'),
], seo_title='Order home-cooked meals', seo_description='Order weekly meals, braai packs and cakes for collection or delivery.')
t.page('parties', 'Small parties', [
    hero('split', 'Small parties & family gatherings', 'Food for birthdays, baby showers and family days, for 10 to 60 people.', ('Ask for a quote', '/order'), images=[family]),
    offers(t, 'parties', 'packs', 'Party food', [
        ('Family day (20 people)', ['Two meats, pap and rice', 'Two salads', 'Dessert'], 1800, True, 'Ask', '/order'),
        ('Baby shower platters', ['Sandwiches and wraps', 'Scones and cupcakes', 'Serves 20'], 1200, False, 'Ask', '/order'),
    ]),
    text('how', 'How party orders work', 'Tell me the date, the number of people and what you’d like, and I’ll send a menu and price on WhatsApp. Pay half to book your date, and collect your food hot on the day in my containers — just bring them back the next week. For more than 40 people, I can bring a helper to serve for an extra fee.'),
    steps('tips', 'Planning tips', [('Book early', 'Month-end weekends fill up fast.'), ('Count the children', 'Kids eat about half portions.'), ('Plan for seconds', 'Add 10% to be safe.')]),
], seo_title='Food for small parties and family gatherings', seo_description='Party food for birthdays, baby showers and family days for 10 to 60 people.')
menu_items(t, [('Weekly menu', 'menu'), ('Braai packs', 'braai'), ('Cakes', 'cakes'), ('About', 'about'), ('Order', 'order')])
footer_links(t, [('Menu', 'menu'), ('Parties', 'parties'), ('FAQs', 'faqs'), ('Order', 'order')])
t.write()

write_slots()
print('ok')
