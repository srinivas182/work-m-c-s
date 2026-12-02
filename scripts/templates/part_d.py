"""Sprint 20.4d: real estate (with the property listings section) and legal & accounting — three designs each."""
from lib import *


def form(purpose, heading, intro, questions=(), submit='Send', details='Anything else?'):
    return blk('form', 'Form', purpose=purpose, heading=heading, intro=intro, detailsLabel=details, submitLabel=submit,
               leads='yes', askNews='yes', questions=[{'label': l, 'type': t, 'choices': c, 'required': r} for l, t, c, r in questions])


def listings(t, id, heading, items, intro='', button=('', '')):
    """Demo listings: real-looking cards whose photos are demo photos (the launch checklist asks the owner to replace them)."""
    return blk(id, 'Listings', heading=heading, intro=intro, buttonLabel=button[0], buttonHref=button[1], listings=[
        {'title': title, 'photo': photo['src'], 'photoAlt': photo['alt'], 'deal': deal, 'price': 0, 'area': '', 'beds': beds,
         'baths': baths, 'parking': parking, 'size': size, 'status': status, 'detailsHref': '/contact'}
        for title, photo, deal, beds, baths, parking, size, status in items])


# ───────────────────────── Real estate ─────────────────────────

t = T('real-estate', 'estate-agency', 'Estate agency', 1,
      'Polished and local: featured homes, a free valuation and the agents who know the area.', '#0F172A', '#B45309', 'elegant', 'square')
t.button = ('Free valuation', '/valuation')
h = t.img('hero', 'A modern family home at dusk', 'A beautiful family home exterior in good light', 'modern house exterior South Africa', 'house')
p1 = t.img('home-1', 'A family home with a garden', 'A family home with a garden', 'family home garden', 'house')
p2 = t.img('home-2', 'A modern apartment living room', 'A bright apartment living room', 'apartment living room modern', 'sofa')
p3 = t.img('home-3', 'A townhouse in a secure estate', 'A townhouse in a secure complex or estate', 'townhouse complex', 'building')
agent = t.img('agent', 'An estate agent with clients', 'An agent showing clients around a home', 'Black estate agent showing house', 'users')
t.page('home', 'Home', [
    hero('photo', 'Find home. Sell well.', 'Homes for sale and to rent in your area, with agents who know every street — and a free valuation when you’re ready to sell.',
         ('Free valuation', '/valuation'), ('View properties', '/properties'), [h]),
    listings(t, 'featured', 'Featured properties', [
        ('Four-bedroom family home with a garden and pool', p1, 'sale', '4', '3', '2', '320', 'available'),
        ('Two-bedroom apartment close to shops and transport', p2, 'rent', '2', '1', '1', '78', 'available'),
        ('Three-bedroom townhouse in a secure estate', p3, 'sale', '3', '2', '2', '160', 'under-offer')],
        button=('All properties', '/properties')),
    steps('sell', 'Selling with us', [('Free valuation', 'A realistic price, based on recent sales nearby.'),
                                     ('Marketing', 'Photos, portals, social media and show days.'),
                                     ('Sold', 'We handle offers, bond approvals and transfer with you.')]),
    image_text('agents', 'Agents who know the area', 'Introduce your agents, the areas they cover and the homes they’ve sold.', agent, 'right', ('Meet the team', '/about')),
    reviews('What buyers and sellers say'),
    cta('cta', 'Thinking of selling?', 'Get a free, no-obligation valuation.', 'Book a valuation', '/valuation'),
], seo_title='Estate agency — homes for sale and to rent')
t.page('properties', 'Properties', [
    listings(t, 'all', 'Properties', [
        ('Four-bedroom family home with a garden and pool', p1, 'sale', '4', '3', '2', '320', 'available'),
        ('Two-bedroom apartment close to shops and transport', p2, 'rent', '2', '1', '1', '78', 'available'),
        ('Three-bedroom townhouse in a secure estate', p3, 'sale', '3', '2', '2', '160', 'under-offer')],
        intro='Ask us about homes that aren’t listed yet.'),
    form('interest', 'Tell us what you’re looking for', 'We’ll let you know when something matches.',
         [('Buy or rent?', 'choice', 'Buy, Rent', 'yes'), ('Area', 'short', '', 'yes'), ('Budget', 'short', '', 'no'), ('Bedrooms', 'choice', '1, 2, 3, 4 or more', 'no')],
         submit='Alert me'),
])
t.page('about', 'About us', [
    text('story', 'About us', 'Your agency’s story, the areas you cover and how you work.'),
    team('Our agents'),
    accreditations('Registered', [('PPRA', 'Fidelity Fund Certificates for every agent'), ('FICA', 'Compliant')]),
])
t.page('valuation', 'Valuation', [
    quote('Book a free valuation', 'Tell us about your property.', ['House', 'Townhouse', 'Apartment', 'Plot', 'Farm or smallholding'],
          [('Address or suburb', 'short', '', 'yes'), ('Bedrooms', 'choice', '1, 2, 3, 4, 5 or more', 'no'), ('When do you want to sell?', 'choice', 'Now, In 3 months, Just curious', 'no')],
          submit='Book my valuation'),
    contact('Visit the office', 'Or call an agent directly.'), directions('Find our office')])
t.write()

t = T('real-estate', 'property-development', 'New development', 2,
      'Aspirational and clear: one development, its units, the steps to buy and registration of interest.', '#1E3A8A', '#10B981', 'modern', 'soft')
t.button = ('Register interest', '/register')
h = t.img('hero', 'An artist’s impression of the new development', 'An artist’s impression or photo of the development', 'new apartment development render', 'building-2')
u1 = t.img('unit-1', 'A one-bedroom show unit', 'A show unit: one-bedroom living area', 'show apartment interior', 'sofa')
u2 = t.img('unit-2', 'A two-bedroom show unit', 'A show unit: kitchen or bedroom', 'new apartment kitchen', 'sofa')
site = t.img('site', 'Construction on site', 'The site under construction, or the finished clubhouse', 'apartment construction site', 'hard-hat')
t.page('home', 'Home', [
    hero('split', 'Your first home, brand new', 'Modern one- and two-bedroom homes, close to schools, transport and shops. Transfer duty included on selected units.',
         ('Register interest', '/register'), ('See the units', '/units'), [h], ['Phase 1 launching soon', 'From first-time-buyer prices']),
    features('why', 'Why buy here', [
        ('shield', 'Secure', 'Controlled access and 24-hour security.'), ('pin', 'Connected', 'Near taxi routes, schools and a mall.'),
        ('star', 'New', 'Energy-saving geysers and prepaid meters.')]),
    listings(t, 'units', 'Unit types', [
        ('One-bedroom apartment', u1, 'sale', '1', '1', '1', '45', 'available'),
        ('Two-bedroom apartment', u2, 'sale', '2', '1', '1', '62', 'available')]),
    steps('buy', 'How to buy', [('Register interest', 'We send prices and plans.'), ('Get pre-approved', 'We help with bond applications.'),
                               ('Sign and reserve', 'Pay a reservation deposit.'), ('Move in', 'Transfer and keys on completion.')]),
    video('Take a tour', 'Walk through the show unit.', 'A video tour of the show unit'),
    image_text('progress', 'Building progress', 'Share construction updates and the expected completion date.', site, 'left'),
    faq('faq', 'Questions', [('Do I pay transfer duty?', 'Say which units include transfer costs.'),
                             ('Can I buy with a housing subsidy?', 'Explain FLISP or other support if it applies.'),
                             ('Are levies included?', 'State the estimated monthly levies.')]),
], seo_title='New development — apartments for first-time buyers')
t.page('units', 'Units', [
    listings(t, 'units', 'Unit types and prices', [
        ('One-bedroom apartment', u1, 'sale', '1', '1', '1', '45', 'available'),
        ('Two-bedroom apartment', u2, 'sale', '2', '1', '1', '62', 'available')], intro='Prices on request; plans sent when you register.'),
    gallery('gallery', 'Show unit', [u1, u2, site]),
])
t.page('register', 'Register interest', [
    form('interest', 'Register your interest', 'Be first to hear about prices and launch dates.',
         [('Unit type', 'choice', 'One-bedroom, Two-bedroom', 'yes'), ('Pre-approved for a bond?', 'yesno', '', 'no')], submit='Register'),
    contact('Sales office', 'Visit the show unit on weekends.'), directions('Find the development')])
t.write()

t = T('real-estate', 'rentals-management', 'Rentals & property management', 3,
      'Practical and trusted: homes to rent for tenants, and management for landlords.', '#065F46', '#F59E0B', 'clean', 'round')
t.button = ('Landlords', '/landlords')
h = t.img('hero', 'Keys being handed over at a front door', 'Keys being handed over to a happy tenant at a door', 'handing over house keys', 'key')
r1 = t.img('rental-1', 'A flat to rent', 'A tidy flat to rent', 'apartment for rent interior', 'building')
r2 = t.img('rental-2', 'A cottage to rent', 'A garden cottage or backroom to rent', 'garden cottage', 'house')
t.page('home', 'Home', [
    hero('split', 'Rentals made simple', 'Tenants find good homes. Landlords get rent on time and properties looked after.',
         ('Find a rental', '/rentals'), ('For landlords', '/landlords'), [h]),
    listings(t, 'rentals', 'Available to rent', [
        ('Two-bedroom flat, close to transport', r1, 'rent', '2', '1', '1', '65', 'available'),
        ('Garden cottage, own entrance', r2, 'rent', '1', '1', '1', '40', 'available')], button=('All rentals', '/rentals')),
    packages('landlords', 'For landlords', [
        ('Tenant placement', 'We find and vet the tenant; you manage after that', False, 'Ask us', '/landlords'),
        ('Full management', 'Rent collection, inspections, repairs and reports', True, 'Ask us', '/landlords')]),
    steps('tenants', 'Renting through us', [('Find a home', 'Browse and book a viewing.'), ('Apply', 'Payslips, ID and bank statements.'),
                                           ('Move in', 'Sign the lease, pay the deposit, collect the keys.')]),
    accreditations('Registered', [('PPRA', 'Fidelity Fund Certificate'), ('Trust account', 'Deposits held in a trust account')]),
], seo_title='Rentals and property management')
t.page('rentals', 'Rentals', [
    listings(t, 'rentals', 'Rentals', [
        ('Two-bedroom flat, close to transport', r1, 'rent', '2', '1', '1', '65', 'available'),
        ('Garden cottage, own entrance', r2, 'rent', '1', '1', '1', '40', 'available')]),
    form('waiting_list', 'Apply or book a viewing', 'Tell us which home and when you’d like to move.',
         [('Which property?', 'short', '', 'yes'), ('Move-in date', 'date', '', 'no'), ('Monthly income', 'choice', 'Under R10 000, R10 000–R20 000, Over R20 000', 'no')],
         submit='Send'),
])
t.page('landlords', 'Landlords', [
    packages('services', 'Landlord services', [
        ('Tenant placement', 'Advertising, viewings, vetting and lease', False, 'Ask us', '/landlords'),
        ('Full management', 'Everything, every month', True, 'Ask us', '/landlords')]),
    quote('List your property', 'Tell us about your property.', ['Tenant placement', 'Full management'],
          [('Address or suburb', 'short', '', 'yes'), ('Property type', 'choice', 'House, Flat, Cottage, Room, Commercial', 'yes')], submit='Send'),
    faq('faq', 'Questions landlords ask', [('How do you vet tenants?', 'Credit checks, references and affordability.'),
                                           ('Where is the deposit kept?', 'In an interest-bearing trust account, as the Rental Housing Act requires.')]),
    contact('Contact us', 'Maintenance emergencies: use the number on your lease.')])
t.write()

# ───────────────────────── Legal & accounting: scripts/templates/legal.py (Sprint 53, Signature) ─────────────────────────

write_slots()
print('ok')
