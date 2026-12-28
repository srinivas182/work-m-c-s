"""Real estate — Sprint 135c redesign (first built in Sprint 56): estate agency, new development, rentals & management.

Sprint 135c: new openings — finder (a search card beside a tall photo), launch (the development over a wide photo with
unit tiles) and paths (landlord and tenant doors) — new colours and type, a three-question valuation on the agency home,
and no invented portfolio figures (homes sold, percentages, ratings) in what owners start with.

Judged against the ThemeForest real-estate leaders (Houzez, RealHomes, WP Residence, Homeo): a big search bar over a
photo, featured listings in cards, agents, a mortgage calculator and testimonials. Their weaknesses for our market:
American prices and imperial sizes, no transfer-duty or bond-originator guidance, no PPRA or FICA, tenants and landlords
mixed together, and listings that only work with a paid IDX plug-in. Three looks, each its own:
  · an estate agency in ink and brass, a wide home with a property search resting on it (Editorial type);
  · a new development in terracotta and sand, its name huge over three staggered photos (Atelier type);
  · a rental agency in rose and apricot, words beside a landlord's card of facts (Modern type).
Listings, prices, reviews and team are shown only in previews; owners start with an empty listings block.
"""
from lib import *

# ───────────────────────── Estate agency — Signature search ─────────────────────────
t = T('real-estate', 'estate-agency', 'Estate agency', 1,
      'An estate agency: a search card (buy or rent, area, beds, budget) beside a tall photo, featured homes, a free '
      'valuation in three questions, selling and buying explained, suburb guides and the agents.',
      '#1E3D2F', '#E9B44C', 'brasserie', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Homes to buy and rent in Fourways, Lonehill, Dainfern and Broadacres — agents who live in the suburbs they sell, a free valuation and honest advice on price.'
t.button = ('Free valuation', '/valuation')
t.sample('Kaya Properties', 'Fourways')
t.footer_contact = dict(address='Shop 12, Fourways Crossing, Fourways', phone='011 000 0056', whatsapp='082 000 0056',
                        email='hello@kayahomes.co.za', hours='Mon–Fri 08:00–17:00\nSat 09:00–13:00\nShow days Sun 14:00–17:00')
a_hero = t.img('hero', 'A modern home with a timber deck and a green lawn', 'A home for sale (landscape)', 'modern house deck lawn', 'house')
a_side = t.img('side', 'A modern home seen across its garden', 'A home for sale (landscape)', 'modern dark house garden', 'house')
a_lawn = t.img('lawn', 'A family home with a wide lawn and trees', 'A family home (landscape)', 'modern house lawn trees', 'house')
a_front = t.img('front', 'A contemporary home with a covered patio', 'A home for sale (landscape)', 'modern house patio pergola', 'house')
a_entry = t.img('entry', 'The front entrance of a modern home', 'An entrance (portrait)', 'modern house entrance', 'door-open')
a_garden = t.img('garden', 'A long garden beside a modern home', 'A garden (landscape)', 'modern house side garden', 'trees')
a_pergola = t.img('pergola', 'An outdoor dining area under a pergola', 'Outdoor living (landscape)', 'pergola outdoor dining modern house', 'sun')
a_kitchen = t.img('kitchen', 'An open-plan kitchen and living area', 'A kitchen (landscape)', 'modern open plan kitchen', 'utensils')
a_room = t.img('room', 'An empty room with herringbone floors', 'A room (portrait)', 'empty room herringbone floor', 'home')
a_bath = t.img('bath', 'A bathroom with a freestanding bath', 'A bathroom (portrait)', 'modern bathroom freestanding bath', 'bath')
a_agent = t.img('agent', 'Our agent holding up the keys to a sold home', 'An agent with keys (landscape)', 'black real estate agent keys smiling', 'key')
a_agent2 = t.img('agent2', 'An agent holding a model house', 'An agent (portrait)', 'black real estate agent house model', 'user')
a_agent3 = t.img('agent3', 'One of our agents at a show house', 'An agent (portrait)', 'black real estate agent portrait', 'user')
a_keys = t.img('keys', 'Handing over the keys to a new home', 'Keys handed over (landscape)', 'handing over house keys', 'key')
a_flat = t.img('flat', 'A modern apartment block with balconies', 'An apartment block (portrait)', 'modern apartment building balconies', 'building')
a_sold = t.img('sold', 'Keys handed over in front of a sold sign', 'Sold (portrait)', 'sold sign keys handover', 'key')

LISTED = [
    ('Four-bedroom modern home with a pool and a garden flat', a_hero, 'sale', 4950000, 'Dainfern', 4, 4, 3, 420, 'available'),
    ('Two-bedroom apartment with a balcony and a gym', a_flat, 'sale', 1650000, 'Broadacres', 2, 2, 1, 86, 'available'),
    ('Two-bedroom garden apartment, pets allowed', a_kitchen, 'rent', 14500, 'Fourways', 2, 2, 1, 96, 'available'),
    ('Three-bedroom home with an entertainer’s patio', a_front, 'sale', 3250000, 'Lonehill', 3, 2, 2, 260, 'under-offer'),
    ('Three-bedroom townhouse in a secure estate', a_lawn, 'sale', 2150000, 'Fourways', 3, 2, 2, 168, 'available'),
    ('Five-bedroom family home on a large stand', a_side, 'sale', 6800000, 'Dainfern Valley', 5, 5, 4, 610, 'available'),
]
FACTS_A = ('Free valuation in 48 hours', 'Agents who live where they sell')
t.page('home', 'Home', [
    sig(hero('finder', 'Find your Fourways home before it hits the portals.', 'New homes in Fourways, Lonehill and Dainfern go to our buyers’ list first. Selling? Know what your home is really worth in 48 hours — free, in writing, from an agent who lives in your suburb.',
             ('Search homes', '/properties'), ('Selling? Get a free valuation', '/valuation'), [a_agent2], facts=FACTS_A),
        kicker='Estate agency · Fourways'),
    sig(homes(t, 'home', 'featured', 'Featured homes', LISTED, intro='New this week, and the homes buyers are asking about.', button=('All properties', '/properties')),
        layout='feature', kicker='For sale & to rent'),
    quote('What’s your home worth?', 'Three quick questions — we’ll send a written valuation within 48 hours, free.', ['Sell my home', 'Rent it out', 'Just curious'],
          questions=[('Address or complex', 'short', '', 'yes'), ('Bedrooms', 'choice', ['1', '2', '3', '4', '5+'], 'no'), ('When might you move?', 'choice', ['Now', 'In 3–6 months', 'Not sure yet'], 'no')],
          details='Anything else we should know?', submit='Get my free valuation'),
    sig(features('why', 'Why sell with Kaya', [('star', 'Priced right', 'A valuation from recent sales in your complex, not a guess.'),
                                                ('camera', 'Marketed properly', 'Professional photos, a video walk-through and every portal.'),
                                                ('users', 'Buyers ready to go', 'Bond pre-approved buyers on our list, waiting.')]), layout='numbered', kicker='Selling'),
    sig(image_text('agents', 'Agents who live where they sell', 'Every Kaya agent lives in the suburb they cover. They know which complexes have the best security, which schools have waiting lists and what sold last month — and they’ll tell you, even when it isn’t what you hoped to hear.', a_sold, side='left',
                   button=('Meet the agents', '/agents')),
        layout='overlap', kicker='The team', image2=a_keys['src'], image2Alt=a_keys['alt']),
    stats('numbers', 'What you can count on', [('48 hrs', 'free written valuation'), ('Sunday', 'show days'), ('1 agent', 'from listing to transfer'), ('Bond', 'help at no cost')]),
    steps('sell', 'Selling with us', [('Valuation', 'Free, written, within 48 hours.'), ('Marketing', 'Photos, video, portals and show days.'),
                                      ('Offers', 'Checked for bond approval before you sign.'), ('Transfer', 'We work with your conveyancer to the end.')]),
    sig(said(t, 'home', 'Clients say', [('Sold in three weeks at 98% of the asking price. Lindiwe was straight with us from day one.', 'The Naidoo family', 'Sold in Lonehill', 5),
                                        ('As first-time buyers we didn’t know about transfer costs. Kaya explained everything before we signed.', 'Kagiso & Mpho', 'Bought in Fourways', 5),
                                        ('They found us a pet-friendly rental in a week. Rare in this area.', 'Ayesha M.', 'Rented in Broadacres', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('What does a valuation cost?', 'Nothing. It’s free and there’s no obligation to sell with us.'),
                                 ('What is your commission?', 'Agreed in writing before we start — we’ll show you exactly what you’ll receive after costs.'),
                                 ('Can you help with a bond?', 'Yes — our bond originator applies to all the major banks at once, at no cost to you.')]),
        layout='split', kicker='Good to know', intro='Valuations, commission and bonds.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('valuation', 'What’s your home worth?', 'A free written valuation within 48 hours.', 'Get a free valuation', '/valuation'),
        layout='photo', kicker='Selling', image=a_garden['src'], imageAlt=a_garden['alt']),
], seo_title='Estate agents in Fourways, Lonehill and Dainfern — Kaya Properties', seo_description='Homes to buy and rent in Fourways, Lonehill and Dainfern. PPRA-registered agents, a free valuation within 48 hours and honest advice on price.')


def ea_hero(heading, text, photo, button=('Search homes', '/properties')):
    return sig(hero('finder', heading, text, button, ('Selling? Get a free valuation', '/valuation'), images=[photo], facts=FACTS_A), kicker='Kaya Properties')


t.page('properties', 'Properties', [
    ea_hero('Homes for sale & to rent', 'Every home we have on the market, newest first.', a_side),
    sig(homes(t, 'properties', 'all', 'On the market', LISTED + [('Two-bedroom apartment with a balcony and a gym', a_room, 'rent', 11500, 'Fourways', 2, 1, 1, 78, 'available')]),
        layout='rows', kicker='Properties'),
    quote('Tell us what you’re looking for', 'We’ll send you homes that match — often before they’re listed.', ['Buy', 'Rent', 'Sell'],
          questions=[('Area or suburb', 'short', [], False), ('When do you want to move?', 'choice', ['Now', 'In 3 months', 'Later this year'], False)],
          details='What are you looking for?', submit='Send me matches'),
])

t.page('sell', 'Sell', [
    ea_hero('Selling your home', 'A realistic price, proper marketing and buyers who can afford it.', a_front, ('Get a free valuation', '/valuation')),
    steps('steps', 'How we sell', [('Valuation', 'Recent sales in your complex and street.'), ('Mandate', 'Sole or open — we explain both.'),
                                   ('Marketing', 'Photos, video, portals, social and show days.'), ('Offer to transfer', 'Usually 8–12 weeks from accepted offer.')]),
    text('docs', 'What you’ll need', 'Your ID, the title deed (or bond account details), rates account, an electrical compliance certificate and — in some cases — gas, electric-fence and beetle certificates. We’ll arrange the certificates you don’t have.'),
])

t.page('buy', 'Buy', [
    ea_hero('Buying a home', 'From your first viewing to the day you get the keys.', a_entry),
    sig(features('costs', 'The costs on top of the price', [('wallet', 'Transfer duty', 'None below the government threshold; a sliding scale above it.'),
                                                             ('home', 'Bond & transfer fees', 'Paid to the conveyancers — we’ll give you an estimate.'),
                                                             ('check', 'Bond pre-approval', 'Free, through our bond originator, before you view.')]), layout='numbered', kicker='Costs'),
    text('first', 'First-time buyers', 'Get pre-approved before you view, so you know your budget and sellers take your offer seriously. Ask us about deposit-free bonds and the First Home Finance subsidy if your household income qualifies.'),
])

t.page('areas', 'Area guides', [
    ea_hero('Area guides', 'Schools, security and what homes really sell for, suburb by suburb.', a_garden),
    sig(features('areas', 'Our suburbs', [('home', 'Fourways', 'Townhouses and apartments close to the malls and the N1.'), ('flower', 'Lonehill', 'Established family homes and good schools.'),
                                          ('shield', 'Dainfern', 'Golf estate living with 24-hour security.')]), layout='numbered', kicker='Suburbs'),
    gallery('homes', 'Homes we’ve sold', [a_lawn, a_front, a_pergola, a_kitchen, a_bath, a_room]),
])

t.page('agents', 'Agents', [
    ea_hero('Our agents', 'Seven agents, each living in the suburb they sell.', a_agent2),
    sig(crew(t, 'agents', 'The team', 'PPRA-registered, with a valid Fidelity Fund Certificate.', [
        ('Lindiwe Dube', 'Principal', 'Selling in Lonehill since 2009.', 'agent'), ('Themba Nkosi', 'Dainfern & Cedar Lakes', 'A golf-estate specialist.', 'agent2'),
        ('Sizwe Mahlangu', 'Rentals', 'Finds pet-friendly homes no one else can.', 'agent3')]), layout='portraits', kicker='People'),
    accreditations('Registered', [('PPRA', 'Fidelity Fund Certificates for every agent'), ('FICA', 'Compliant'), ('IEASA', 'Member')]),
])

t.page('about', 'About', [
    ea_hero('About Kaya', 'An independent agency in Fourways since 2009.', a_pergola),
    statement('story', 'Our story', 'Kaya means “quiet”. We started the agency because buying and selling a home shouldn’t be noisy — no pressure, no inflated valuations, just good advice from neighbours who know the market.',
              signature='Lindiwe Dube, principal'),
    gallery('sold', 'Recently sold', [a_sold, a_hero, a_side, a_front]),
])

t.page('faqs', 'FAQs', [
    ea_hero('FAQs', 'Valuations, commission, bonds and transfer.', a_bath),
    faq('faq', 'Questions', [('Is the valuation free?', 'Yes, with no obligation.'), ('What is your commission?', 'Agreed in writing before we start.'),
                             ('How long does transfer take?', 'Usually 8 to 12 weeks.'), ('Can you help with a bond?', 'Yes, through our bond originator.'),
                             ('Do you do rentals?', 'Yes, and we can manage the property for you.'), ('Are your agents registered?', 'Yes, all with the PPRA.')]),
])

t.page('valuation', 'Valuation', [
    quote('Get a free valuation', 'Tell us about your home — an agent will visit within 48 hours.', ['House', 'Townhouse', 'Apartment', 'Vacant stand'],
          questions=[('Address or complex', 'short', [], True), ('Bedrooms', 'choice', ['1', '2', '3', '4', '5+'], False),
                     ('When would you like to sell?', 'choice', ['Now', 'In 3 months', 'Just curious'], False)], submit='Book my valuation'),
    reach(t, 'valuation', 'Visit the office', 'Or call an agent directly.', 'Shop 12, Fourways Crossing, Fourways', '082 000 0056'),
], menu=False)
menu_items(t, [('Properties', 'properties'), ('Sell', 'sell'), ('Buy', 'buy'), ('Area guides', 'areas'), ('Agents', 'agents'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Valuation', 'valuation')])
t.write()

# ───────────────────────── New development — Signature runway ─────────────────────────
t = T('real-estate', 'property-development', 'New development', 2,
      'One new development: a launch opening — the name over a wide photo with a tile for each unit type — the units with '
      'prices, finishes, location, how to buy (no transfer duty), building progress and a show-unit booking.',
      '#22313F', '#E8A87C', 'banquet', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Mvelo Park Residences — 1, 2 and 3-bedroom apartments in Linbro Park, sold directly by the developer with no transfer duty. Show unit open every weekend.'
t.button = ('Register interest', '/register')
t.sample('Mvelo Park Residences', 'Linbro Park')
t.footer_contact = dict(address='Show unit: 14 Modderfontein Road, Linbro Park', phone='010 000 0056', whatsapp='083 000 0056',
                        email='sales@mvelopark.co.za', hours='Show unit Sat & Sun 10:00–16:00\nWeekdays by appointment')
d_tour = t.img('tour', 'Buyers touring a unit with our sales consultant', 'A site visit (landscape)', 'buyers touring new apartment hard hats', 'users')
d_lounge = t.img('lounge', 'The show unit’s lounge with a velvet sofa', 'The show unit (portrait)', 'modern apartment living room', 'sofa')
d_kitchen = t.img('kitchen', 'The show unit’s kitchen and dining table', 'Kitchen (portrait)', 'modern apartment kitchen dining', 'utensils')
d_plans = t.img('plans', 'Looking over the floor plans on site', 'Floor plans (landscape)', 'couple reading floor plans construction', 'ruler')
d_plans2 = t.img('plans2', 'A buyer and his partner studying the plans', 'Plans (landscape)', 'couple looking at plans hard hats', 'ruler')
d_walk = t.img('walk', 'Walking through a unit before the finishes go in', 'Before the finishes (landscape)', 'people walking empty new apartment', 'home')
d_consult = t.img('consult', 'Our sales consultant with her clipboard', 'Our consultant (portrait)', 'woman hard hat clipboard', 'user')
d_couple = t.img('couple', 'A young couple choosing their unit', 'Buyers (landscape)', 'young couple hard hats new apartment', 'heart')
d_bath = t.img('bath', 'A show-unit bathroom with a walk-in shower', 'Bathroom (portrait)', 'modern bathroom walk in shower', 'bath')
d_bed = t.img('bed', 'The main bedroom in the show unit', 'Bedroom (landscape)', 'modern apartment bedroom', 'bed-double')
d_dining = t.img('dining', 'A kitchen with an island and pendant lights', 'Kitchen (landscape)', 'modern white kitchen', 'utensils')
d_open = t.img('open', 'Open-plan kitchen and dining with tall windows', 'Open plan (landscape)', 'apartment kitchen dining windows', 'home')
d_crane = t.img('crane', 'The tower crane above the second block', 'Construction (portrait)', 'construction site tower crane', 'construction')
d_building = t.img('building', 'The apartment blocks with their balconies in the late sun', 'The development (portrait)', 'modern apartment building balconies sunset', 'building')
d_tower = t.img('tower', 'The finished block with curved balconies', 'A finished block (portrait)', 'apartment building curved balconies', 'building')
d_site = t.img('site', 'Our builders on the scaffolding of Block B', 'Construction (landscape)', 'african construction workers scaffolding', 'construction')
d_crew = t.img('crew', 'The site team at work on the slab', 'The site team (landscape)', 'african construction workers safety vests', 'construction')
d_bed2 = t.img('bed2', 'The second bedroom with a built-in cupboard', 'Bedroom two (landscape)', 'apartment bedroom built in cupboard', 'bed-double')

UNITS = [
    ('Type A — one bedroom, one bathroom, balcony', d_lounge, 'sale', 1095000, 'Blocks A–C · from the 1st floor', 1, 1, 1, 48, 'available'),
    ('Type B — two bedrooms, two bathrooms, balcony', d_open, 'sale', 1495000, 'Blocks A–D', 2, 2, 1, 72, 'available'),
    ('Type C — three bedrooms, two bathrooms, garden', d_dining, 'sale', 1895000, 'Ground floor, Block D', 3, 2, 2, 98, 'under-offer'),
    ('Type D — two-bedroom penthouse with a roof terrace', d_kitchen, 'sale', 2395000, 'Top floor, every block', 2, 2, 2, 110, 'available'),
]
FACTS_D = ('1-bedroom', '2-bedroom', '3-bedroom', 'Penthouse')
t.page('home', 'Home', [
    sig(hero('launch', 'No transfer duty. From R1.095m.', 'Mvelo Park: new one, two and three-bedroom apartments in Linbro Park, ten minutes from Sandton — fibre, solar backup and a park at the centre. Reserve with a refundable R10,000 before launch prices end.',
             ('Register interest', '/register'), ('Book a show-unit visit', '/show-unit'), [d_building], facts=FACTS_D),
        kicker='Mvelo Park · Linbro Park', factsLabel='See plans & prices'),
    sig(homes(t, 'home', 'units', 'Choose your unit', UNITS, intro='Four unit types. Prices include VAT, so there’s no transfer duty.', button=('Compare all units', '/units'), detail='/register'),
        layout='rows', kicker='The units'),
    statement('now', 'Why buy now', 'Launch prices hold until Block A sells out. Reserve with a refundable R10,000 — your deposit sits in the attorney’s trust account, earning interest for you, until the day you get your keys.',
              signature='The Mvelo Park sales team', link=('How to buy', '/how-to-buy')),
    sig(features('life', 'Life at Mvelo Park', [('leaf', 'A park at the heart', 'A hectare of lawn, trees and a play area.'), ('check', 'Power that stays on', 'Solar backup for lifts, lights, gate and pumps.'),
                                                ('shield', 'Secure and pet friendly', 'Biometric access, 24-hour guards, dogs welcome.')]), layout='numbered', kicker='The development'),
    sig(image_text('buy', 'Buying off-plan, made simple', 'Reserve your unit with a refundable R10,000, apply for your bond through our bond originator, and pay a 10% deposit into the attorney’s trust account — where it earns interest for you until transfer. No transfer duty, and no payments to the developer until it’s registered.', d_plans, side='left',
                   button=('How to buy', '/how-to-buy')),
        layout='overlap', kicker='How to buy', image2=d_couple['src'], image2Alt=d_couple['alt']),
    stats('numbers', 'At a glance', [('4', 'blocks around a park'), ('No', 'transfer duty'), ('10%', 'deposit, held in trust'), ('10 min', 'to Sandton')]),
    sig(gallery('site', 'Watch it go up', [d_site, d_crew, d_crane, d_walk]), layout='mosaic', kicker='Building progress', linkLabel='Monthly updates', linkHref='/progress'),
    steps('progress', 'Where we are', [('Foundations', 'All four blocks — done.'), ('Structure', 'Blocks A and B topped out.'), ('Finishes', 'Block A kitchens and floors going in.'), ('Handover', 'Block A first, then B, C and D.')],
          intro='Updated on the first of every month, with photos.'),
    sig(gallery('show', 'The show unit', [d_bed, d_bath, d_bed2]), layout='editorial', kicker='Show unit', linkLabel='Book a viewing', linkHref='/show-unit'),
    sig(said(t, 'home', 'Buyers say', [('We bought off-plan for the first time. The sales team explained every step and our deposit earned interest.', 'Tumi & Lerato', 'Type B, Block A', 5),
                                       ('No transfer duty made it possible for us to buy now instead of in three years.', 'Sipho K.', 'Type A, Block C', 5),
                                       ('The progress updates every month are reassuring — we can see our block going up.', 'Naledi M.', 'Type D penthouse', 5)]), layout='band', kicker='Buyers'),
    sig(faq('faq', 'Questions', [('Is there really no transfer duty?', 'Yes — new units are sold with VAT included in the price, so there’s no transfer duty.'),
                                 ('What if the development is delayed?', 'Your deposit stays in the attorney’s trust account, earning interest, until transfer.'),
                                 ('Can I rent my unit out?', 'Yes — many buyers are investors, and our rental partner can manage it for you.')]),
        layout='split', kicker='Good to know', intro='Transfer duty, deposits and renting out.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('register', 'Reserve your unit before the next price increase.', 'Register now — a consultant will call you within a day.', 'Register interest', '/register'),
        layout='photo', kicker='Register', image=d_tower['src'], imageAlt=d_tower['alt']),
], seo_title='New apartments for sale in Linbro Park — Mvelo Park Residences', seo_description='New 1, 2 and 3-bedroom apartments in Linbro Park, from R1.095m with no transfer duty. Fibre, solar backup, a park and 24-hour security. Show unit open weekends.')


def dv_hero(heading, text, photos, button=('Register interest', '/register')):
    return sig(hero('launch', heading, text, button, ('Book a show-unit visit', '/show-unit'), images=photos[:1], facts=FACTS_D), kicker='Mvelo Park Residences', factsLabel='See plans & prices')


t.page('units', 'Units & prices', [
    dv_hero('The units', 'Four unit types, from R1.095m.', [d_open, d_bed, d_dining]),
    sig(homes(t, 'units', 'units', 'Units & prices', UNITS, intro='Prices include VAT; no transfer duty.', detail='/register'), layout='rows', kicker='Price list'),
    text('included', 'Included in every unit', 'Built-in cupboards, a stone kitchen top with a gas hob, a walk-in shower, LED lighting, fibre to the unit, a prepaid electricity meter and a covered parking bay. Penthouses add a roof terrace and a second bay.'),
])

t.page('development', 'The development', [
    dv_hero('The development', 'Four blocks around a park, ten minutes from Sandton.', [d_walk, d_lounge, d_bath]),
    sig(features('amenities', 'On site', [('heart', 'Clubhouse', 'Pool, gym and a co-working room.'), ('smile', 'Play area', 'In the park, overlooked by every block.'),
                                          ('truck', 'Parcel room', 'Deliveries kept safe until you’re home.')]), layout='numbered', kicker='Amenities'),
    text('finishes', 'Finishes', 'Engineered timber floors in the bedrooms, porcelain tiles in living areas, quartz kitchen tops, soft-close cupboards and double-glazed windows on the street side. Choose between two colour schemes when you reserve.'),
])

t.page('location', 'Location', [
    dv_hero('The location', 'Between Sandton, Alexandra and Modderfontein.', [d_tour, d_plans2, d_crane]),
    sig(features('near', 'Close by', [('car', 'Sandton', '10 minutes by car.'), ('truck', 'Gautrain', 'Marlboro station, 7 minutes.'),
                                      ('home', 'Schools & shops', 'Three schools and a mall within 5 km.')]), layout='numbered', kicker='Nearby'),
    directions('Find the show unit', 'On Modderfontein Road, opposite the filling station.'),
])

t.page('how-to-buy', 'How to buy', [
    dv_hero('How to buy', 'Reserve, apply, sign — and pay nothing to the developer until transfer.', [d_plans, d_couple, d_consult]),
    steps('steps', 'Buying off-plan', [('Reserve', 'A refundable R10,000 holds your unit.'), ('Bond', 'Our bond originator applies to every bank.'),
                                       ('Sign', 'The offer to purchase, with a 10% deposit in trust.'), ('Transfer', 'Keys on registration, from March 2027.')]),
    text('investors', 'For investors', 'Type A units rent for about R7,500 a month in Linbro Park. Our rental partner can find tenants before transfer and manage the unit for you.'),
])

t.page('progress', 'Building progress', [
    dv_hero('Building progress', 'Updated on the first of every month.', [d_crane, d_walk, d_plans2]),
    steps('progress', 'Where we are', [('Block A', 'Roof on; finishes under way.'), ('Block B', 'Third floor slab poured.'),
                                       ('Block C', 'Foundations complete.'), ('Block D', 'Site cleared; starting in January.')]),
    gallery('site', 'On site this month', [d_walk, d_tour, d_plans, d_plans2, d_consult, d_crane]),
])

t.page('show-unit', 'Show unit', [
    dv_hero('Visit the show unit', 'Open every weekend, 10:00 to 16:00.', [d_lounge, d_kitchen, d_bed2]),
    book('Book a viewing', 'Choose a time — weekdays by appointment.'),
    directions('Find the show unit', 'On Modderfontein Road, opposite the filling station.'),
])

t.page('faqs', 'FAQs', [
    dv_hero('FAQs', 'Transfer duty, deposits, levies and occupation.', [d_bath, d_bed, d_bed2]),
    faq('faq', 'Questions', [('Is there transfer duty?', 'No — VAT is included in the price.'), ('Where does my deposit go?', 'Into the attorney’s trust account, earning interest for you.'),
                             ('What are the levies?', 'About R1,250 a month for a Type B unit.'), ('When can I move in?', 'Block A from March 2027.'),
                             ('Can I rent it out?', 'Yes.'), ('Are pets allowed?', 'Yes, with body-corporate approval.')]),
])

t.page('register', 'Register', [
    quote('Register interest', 'A consultant will call you within a day with prices and availability.', ['Type A — 1 bedroom', 'Type B — 2 bedrooms', 'Type C — 3 bedrooms', 'Type D — penthouse'],
          questions=[('Buying to live in or to rent out?', 'choice', ['Live in', 'Rent out', 'Not sure'], False), ('Do you have bond pre-approval?', 'yesno', [], False)],
          submit='Register my interest'),
    reach(t, 'register', 'Talk to sales', 'WhatsApp for the price list.', 'Show unit: 14 Modderfontein Road, Linbro Park', '083 000 0056'),
], menu=False)
menu_items(t, [('Units & prices', 'units'), ('The development', 'development'), ('Location', 'location'), ('How to buy', 'how-to-buy'), ('Progress', 'progress'), ('Show unit', 'show-unit')])
footer_links(t, [('FAQs', 'faqs'), ('Register', 'register')])
t.write()

# ───────────────────────── Rentals & property management — Signature practice ─────────────────────────
t = T('real-estate', 'rentals-management', 'Rentals & property management', 3,
      'A rental agency: two doors in the opening — “I’m a landlord” and “I’m looking to rent” — homes to rent, management '
      'plans and fees, what landlords get each month, what tenants need to apply, maintenance and an application form.',
      '#3B2F63', '#F4B860', 'homely', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Homes to rent and full property management in Hatfield, Brooklyn, Menlo Park and Pretoria East — vetted tenants, rent paid on time and maintenance handled.'
t.button = ('List your property', '/landlords')
t.sample('Keystone Rentals', 'Hatfield')
t.footer_contact = dict(address='1084 Burnett Street, Hatfield, Pretoria', phone='012 000 0156', whatsapp='084 000 0056',
                        email='rentals@keystonerentals.co.za', hours='Mon–Fri 08:00–17:00\nSat 09:00–12:00')
k_manager = t.img('manager', 'Our rentals manager on her way to a viewing', 'Rentals manager (portrait)', 'black businesswoman walking coffee', 'user')
k_call = t.img('call', 'Taking a tenant’s call at her desk', 'On the phone (portrait)', 'businesswoman phone laptop', 'phone')
k_bench = t.img('bench', 'Catching up on applications between viewings', 'Applications (landscape)', 'businesswoman laptop outdoor', 'file-text')
k_street = t.img('street', 'On the phone to a landlord', 'Landlords (portrait)', 'businesswoman phone street', 'phone')
k_lounge = t.img('lounge', 'A furnished lounge with mustard cushions', 'Lounge (landscape)', 'apartment lounge sofa cushions', 'sofa')
k_tv = t.img('tv', 'An open-plan lounge with a fireplace', 'Lounge (landscape)', 'apartment lounge fireplace', 'sofa')
k_dining = t.img('dining', 'A bright dining table by the kitchen', 'Dining (landscape)', 'apartment dining table', 'utensils')
k_sofa = t.img('sofa', 'A grey sofa under pendant lights', 'Living area (landscape)', 'apartment grey sofa', 'sofa')
k_open = t.img('open', 'An open-plan kitchen and living room', 'Open plan (landscape)', 'apartment kitchen living', 'home')
k_bed = t.img('bed', 'A bedroom with a built-in wardrobe', 'Bedroom (landscape)', 'apartment bedroom wardrobe', 'bed-double')
k_kitchen = t.img('kitchen', 'A modern grey kitchen', 'Kitchen (landscape)', 'modern grey kitchen apartment', 'utensils')
k_bed2 = t.img('bed2', 'A bedroom with soft lighting', 'Bedroom (landscape)', 'apartment bedroom lighting', 'bed-double')

RENTALS = [
    ('Two-bedroom apartment with a balcony, walk to campus', k_open, 'rent', 9800, 'Hatfield', 2, 1, 1, 74, 'available'),
    ('Three-bedroom family home with a garden', k_tv, 'rent', 16500, 'Menlo Park', 3, 2, 2, 190, 'available'),
    ('One-bedroom garden cottage, pets considered', k_bed, 'rent', 6900, 'Brooklyn', 1, 1, 1, 42, 'let'),
    ('Two-bedroom townhouse in a secure complex', k_lounge, 'rent', 11200, 'Garsfontein', 2, 2, 2, 98, 'available'),
    ('Studio apartment, furnished, fibre included', k_bed2, 'rent', 5800, 'Hatfield', 1, 1, 1, 34, 'available'),
]
FACTS_K = ('Management from 8% of rent', 'Tenants credit-checked and vetted', 'Rent in your account by the 3rd')
t.page('home', 'Home', [
    sig(hero('paths', 'Rent in your account by the 3rd. Every month.', 'Landlords: we find, vet and manage your tenant from 8% of the rent — you get the money and the photos, not the calls. Renting? Homes in Hatfield, Brooklyn and Pretoria East, with an answer on your application in 48 hours.',
             ('I’m a landlord', '/landlords'), ('I’m looking to rent', '/to-rent'), [k_street, k_sofa], facts=FACTS_K),
        kicker='Rentals & management · Pretoria'),
    marquee('areas', ['Hatfield', 'Brooklyn', 'Menlo Park', 'Lynnwood', 'Garsfontein', 'Faerie Glen', 'Arcadia', 'Waterkloof']),
    sig(homes(t, 'home', 'to-rent', 'Homes to rent', RENTALS, intro='Available now and next month.', button=('All rentals', '/to-rent'), detail='/apply'),
        layout='feature', kicker='To rent'),
    sig(offers(t, 'home', 'plans', 'For landlords', [
        ('Tenant placement', ['Advertising and viewings', 'Credit and reference checks', 'Lease and ingoing inspection'], 0, False, 'Find me a tenant', '/landlords'),
        ('Full management', ['Everything in placement', 'Rent collected and paid by the 3rd', 'Repairs, inspections and renewals'], 0, True, 'Manage my property', '/landlords'),
        ('Rent collection', ['Monthly statements', 'Arrears followed up', 'Deposit held in trust'], 0, False, 'Collect my rent', '/landlords')])),
    sig(features('promise', 'What landlords get', [('check', 'Vetted tenants', 'TPN credit checks, payslips and landlord references.'),
                                                   ('wallet', 'Rent on time', 'In your account by the 3rd, with a statement.'),
                                                   ('home', 'Looked after', 'Inspections every six months, with photos.')]), layout='numbered', kicker='Landlords'),
    sig(image_text('manager', 'One manager who knows your property', 'Every property has a named manager — not a call centre. She knows your tenant, your plumber and your lease, and sends you photos after every inspection.', k_manager, side='right',
                   button=('Management fees', '/fees')),
        layout='overlap', kicker='Your manager', image2=k_call['src'], image2Alt=k_call['alt']),
    steps('month', 'What landlords get every month', [('Rent paid', 'In your account by the 3rd.'), ('A statement', 'Rent, fees and repairs, line by line.'), ('Repairs handled', 'Quotes approved by you, with photos.'), ('Inspections', 'Every six months, with a photo report.')]),
    sig(image_text('tenants', 'Renting? Hear back within 48 hours.', 'Apply online with your ID, payslips and bank statements — we check them the same day and give you an answer within 48 hours. Your deposit is held in an interest-bearing trust account, and repairs are reported online with a photo.', k_bench, side='left',
                   button=('See homes to rent', '/to-rent')),
        layout='overlap', kicker='Tenants', image2=k_kitchen['src'], image2Alt=k_kitchen['alt']),
    sig(said(t, 'home', 'Landlords and tenants say', [('Three years, two tenants, and I’ve never had to chase rent once.', 'Mr Pretorius', 'Landlord, Menlo Park', 5),
                                                      ('The application took a day and they explained the lease line by line.', 'Refilwe K.', 'Tenant, Hatfield', 5),
                                                      ('A burst geyser on a Sunday — fixed by Monday lunchtime, and I got the photos.', 'Dr Moodley', 'Landlord, Brooklyn', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('What does management cost?', 'From 8% of the monthly rent, plus VAT — see our fees page for every option.'),
                                 ('Who holds the deposit?', 'We do, in an interest-bearing trust account, as the Rental Housing Act requires.'),
                                 ('What do tenants need to apply?', 'ID, three months’ payslips and bank statements, and a previous landlord’s reference.')]),
        layout='split', kicker='Good to know', intro='Fees, deposits and applications.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('list', 'Let us find your next tenant.', 'A free rental valuation, and your property advertised within a week.', 'List your property', '/landlords'),
        layout='photo', kicker='Landlords', image=k_dining['src'], imageAlt=k_dining['alt']),
], seo_title='Rentals and property management in Pretoria — Keystone Rentals', seo_description='Homes to rent in Hatfield, Brooklyn and Pretoria East, and full property management for landlords from 8% — vetted tenants, rent paid on time and repairs handled.')


def km_hero(heading, text, photo, button=('List your property', '/landlords')):
    return sig(hero('paths', heading, text, ('I’m a landlord', '/landlords'), ('I’m looking to rent', '/to-rent'), images=[photo, k_open if photo is not k_open else k_lounge], facts=FACTS_K), kicker='Keystone Rentals')


t.page('to-rent', 'To rent', [
    km_hero('Homes to rent', 'Apartments, townhouses and family homes in Pretoria East.', k_open, ('Apply to rent', '/apply')),
    sig(homes(t, 'to-rent', 'all', 'Available', RENTALS + [('Two-bedroom apartment with a gym and pool', k_dining, 'rent', 10400, 'Lynnwood', 2, 2, 1, 82, 'available')], detail='/apply'),
        layout='rows', kicker='To rent'),
])

t.page('landlords', 'Landlords', [
    km_hero('For landlords', 'Placement, collection or full management — you choose.', k_street),
    steps('how', 'How it works', [('Rental valuation', 'Free, from rents achieved nearby.'), ('Marketing', 'Photos, portals and viewings.'),
                                  ('Vetting', 'Credit checks, payslips and references.'), ('Management', 'Rent, repairs and inspections handled.')]),
    quote('List your property', 'Tell us about it — we’ll send a rental valuation within two days.', ['Tenant placement', 'Full management', 'Rent collection'],
          questions=[('Property address', 'short', [], True), ('Bedrooms', 'choice', ['1', '2', '3', '4+'], False), ('Available from', 'date', [], False)], submit='Send my details'),
])

t.page('tenants', 'Tenants', [
    km_hero('For tenants', 'What you need to apply, and how quickly you’ll hear.', k_bench, ('Apply to rent', '/apply')),
    sig(features('need', 'What you’ll need', [('check', 'ID & payslips', 'Your ID and three months’ payslips.'), ('wallet', 'Bank statements', 'Three months, showing your salary.'),
                                              ('home', 'A reference', 'From your previous landlord.')]), layout='numbered', kicker='Applying'),
    text('costs', 'Moving-in costs', 'Usually one month’s rent as a deposit (held in trust, earning interest for you), the first month’s rent and a once-off lease fee. Students can apply with a parent or guardian as surety.'),
])

t.page('maintenance', 'Maintenance', [
    km_hero('Report a repair', 'Tenants: tell us what’s wrong and add a photo.', k_call, ('Report a repair', '/maintenance')),
    quote('Report a repair', 'We reply within one working day; emergencies (no water, no power, burst pipes) the same day.', ['Plumbing', 'Electrical', 'Appliances', 'Security', 'Other'],
          questions=[('Property address', 'short', [], True), ('Photo of the problem', 'file', [], False), ('Is it an emergency?', 'yesno', [], False)], submit='Report it'),
])

t.page('fees', 'Fees', [
    km_hero('Our fees', 'Clear fees, agreed before we start.', k_kitchen),
    sig(priced(t, 'fees', 'fees', 'Landlord fees', [
        ('Tenant placement', 'Once-off, per new lease.', '', 4500, True), ('Full management', 'Per month, % of rent, plus VAT.', '', 0, False),
        ('Rent collection', 'Per month, % of rent, plus VAT.', '', 0, False), ('Ingoing & outgoing inspection', 'With photos and a report.', '', 950, False)],
        note='Full management is 8% of the rent; rent collection is 6%.'), layout='columns', kicker='Fees'),
])

t.page('about', 'About', [
    km_hero('About Keystone', 'A Pretoria rental agency since 2012.', k_manager),
    statement('story', 'Our story', 'I started Keystone after renting out my first flat in Hatfield and finding no one to trust with it. Twelve years later we look after 640 homes — and still answer the phone ourselves.',
              signature='Nomvula Sithole, founder'),
    accreditations('Registered', [('PPRA', 'Fidelity Fund Certificate'), ('TPN', 'Credit-check member'), ('Trust account', 'Audited every year')]),
])

t.page('faqs', 'FAQs', [
    km_hero('FAQs', 'Fees, deposits, leases and repairs.', k_dining),
    faq('faq', 'Questions', [('What does management cost?', 'From 8% of rent, plus VAT.'), ('Who holds the deposit?', 'We do, in trust, earning interest.'),
                             ('How long is a lease?', 'Usually 12 months.'), ('Who pays for repairs?', 'Landlords for wear and tear; tenants for damage.'),
                             ('Can students rent?', 'Yes, with a surety.'), ('How quickly will I hear?', 'Within two working days.')]),
])

t.page('apply', 'Apply', [
    quote('Apply to rent', 'Tell us which home and when you’d like to move — we’ll reply within two working days.', ['Apartment', 'Townhouse', 'House', 'Cottage or flatlet'],
          questions=[('Which home (or area)?', 'short', [], True), ('Move-in date', 'date', [], False), ('Monthly income', 'short', [], False),
                     ('Payslips and bank statements', 'file', [], False)], submit='Send my application'),
    reach(t, 'apply', 'Talk to us', 'WhatsApp for viewings.', '1084 Burnett Street, Hatfield, Pretoria', '084 000 0056'),
], menu=False)
menu_items(t, [('To rent', 'to-rent'), ('Landlords', 'landlords'), ('Tenants', 'tenants'), ('Fees', 'fees'), ('Maintenance', 'maintenance'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Apply', 'apply')])
t.write()

if __name__ == '__main__':
    write_slots()
