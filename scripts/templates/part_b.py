"""Sprint 20.4b: spaza & grocery, beauty supplies, tailoring & fashion, agriculture — three designs each."""
from lib import *


def products(id, heading, intro='', category='', limit='up-to-6'):
    return blk(id, 'ProductGrid', heading=heading, intro=intro, category=category, limit=limit)


def banner(text, label, href, tone='brand'):
    return blk('promo', 'PromotionBanner', text=text, linkLabel=label, linkHref=href, tone=tone, starts='', ends='')


# ───────────────────────── Spaza & grocery: scripts/templates/grocery.py (Sprint 50, Signature) ─────────────────────────

# ───────────────────────── Beauty supplies ─────────────────────────

t = T('beauty-supplies', 'beauty-supply-store', 'Beauty supply store', 1,
      'Bright and stocked: hair, braids, wigs and skin care, with what’s new up front.', '#BE185D', '#7C3AED', 'modern', 'round')
t.button = ('Shop now', '/shop')
b1 = t.img('hero', 'Shelves of hair and beauty products', 'Shelves of hair products, braiding hair and wigs in a beauty store', 'beauty supply store hair products', 'shopping-bag')
b2 = t.img('braids', 'Packs of braiding hair in many colours', 'Packs of braiding hair in different colours', 'braiding hair packs', 'sparkles')
b3 = t.img('wigs', 'Wigs on display stands', 'Wigs on display', 'wigs display store', 'sparkles')
t.page('home', 'Home', [
    banner('New stock every Friday — braiding hair, wigs and edge control', 'See what’s new', '/shop'),
    hero('split', 'Hair, wigs and beauty — all in one place', 'Braiding hair, wigs, hair care and skin care at good prices, with advice from people who use them.',
         ('Shop now', '/shop'), ('Visit the store', '/visit'), [b1]),
    products('products', 'New this week', limit='up-to-6'),
    gallery('ranges', 'Shop by range', [b2, b3]),
    features('why', 'Why shop here', [
        ('star', 'Real brands', 'Stock you can trust, straight from distributors.'),
        ('heart', 'Advice that helps', 'Ask us what will work for your hair or skin.'),
        ('users', 'Salon prices', 'Salon owners: ask about bulk prices.')]),
    reviews(),
], seo_title='Beauty supply store — braiding hair, wigs and hair care')
t.page('shop', 'Shop', [text('intro', 'Shop', 'Order online and collect in store, or ask about delivery.'), products('products', 'All products', limit='up-to-12')])
t.page('visit', 'Visit', [hours(), directions('Find the store', 'Tell people which centre or street you’re in.'), contact('Contact us', 'Ask if we have it before you come in.')])
t.write()

t = T('beauty-supplies', 'beauty-skincare-brand', 'Skin care brand', 2,
      'Calm and premium: a small range of natural skin and hair products, sold online.', '#7C2D12', '#65A30D', 'elegant', 'soft')
t.button = ('Shop', '/shop')
s1 = t.img('hero', 'Skin care bottles on a stone surface', 'The brand’s bottles and jars styled simply', 'natural skincare products bottles', 'leaf')
s2 = t.img('ingredients', 'Shea butter and marula oil', 'Natural ingredients: shea butter, marula or baobab', 'shea butter natural ingredients', 'leaf', decorative=True)
s3 = t.img('founder', 'The founder in her studio', 'The founder making or packing products', 'Black woman entrepreneur skincare', 'user')
t.page('home', 'Home', [
    hero('photo', 'Made for our skin, from what grows here', 'Small-batch skin and hair care with marula, baobab and shea — gentle, honest and made locally.',
         ('Shop the range', '/shop'), ('Our story', '/story'), [s1]),
    products('products', 'Best sellers', limit='up-to-3'),
    image_text('ingredients', 'What goes in', 'List your key ingredients, where they come from and what they do. Say what you leave out.', s2, 'left'),
    steps('routine', 'A simple routine', [('Cleanse', 'Gentle, every morning and night.'), ('Treat', 'Serum or oil where you need it.'), ('Protect', 'Moisturise; sunscreen by day.')]),
    reviews('What customers say'),
    faq('faq', 'Questions', [
        ('Are your products tested on animals?', 'Tell customers how you test your products.'),
        ('How long does delivery take?', 'Say how long delivery takes to main centres and elsewhere.'),
        ('Can I return a product?', 'Explain your returns policy for unopened products.')]),
], seo_title='Natural skin and hair care, made locally')
t.page('shop', 'Shop', [text('intro', 'The range', 'Every product, with what’s in it and how to use it.'), products('products', 'Products', limit='up-to-12')])
t.page('story', 'Our story', [
    image_text('story', 'How it started', 'Tell your story: what you couldn’t find, who you made the first batch for, and how you make every product now.', s3, 'right'),
    accreditations('Certified', [('Add a certification', 'For example, organic or cruelty-free, if you have it')]),
])
t.page('contact', 'Contact', [contact('Contact us', 'Questions about a product or an order? Message us.')])
t.write()

t = T('beauty-supplies', 'beauty-salon-wholesale', 'Salon wholesale', 3,
      'Trade-first: products and equipment for salons, barbers and nail techs, with trade accounts.', '#0F172A', '#EC4899', 'clean', 'soft')
t.button = ('Open a trade account', '/trade')
h1 = t.img('hero', 'Salon products in bulk on shelves', 'Bulk salon products and equipment on warehouse shelves', 'salon products wholesale', 'warehouse')
h2 = t.img('equipment', 'A salon chair and hood dryer', 'Salon equipment: chairs, dryers, trolleys', 'salon equipment chair dryer', 'armchair')
t.page('home', 'Home', [
    hero('split', 'Everything your salon runs on', 'Professional hair, nail and barber products and equipment — trade prices, delivered to your salon.',
         ('Open a trade account', '/trade'), ('Ranges', '/ranges'), [h1], ['Trade prices for salons', 'Delivery nationwide']),
    services('ranges', 'Ranges', [
        ('Hair care & colour', 'Professional sizes', ''), ('Braiding hair & extensions', 'By the box', ''),
        ('Nails', 'Gels, acrylics, tools', ''), ('Barber', 'Clippers, blades, aftershave', ''),
        ('Equipment', 'Chairs, dryers, basins', ''), ('Hygiene', 'Capes, towels, disinfectant', '')]),
    products('products', 'Trade specials', limit='up-to-6'),
    image_text('equipment', 'Setting up a salon?', 'We help new salons choose equipment and stock for their first month — ask for a starter quote.', h2, 'left', ('Ask for a quote', '/trade')),
    logos('brands', 'Brands we distribute'),
], seo_title='Salon wholesale — hair, nail and barber supplies')
t.page('ranges', 'Ranges', [text('intro', 'Ranges', 'Trade prices for registered salons, barbers and nail techs.'), products('products', 'All products', limit='up-to-12')])
t.page('trade', 'Trade account', [
    quote('Open a trade account', 'For salons, barbers and nail techs.', ['Hair salon', 'Barbershop', 'Nail bar', 'Training academy'],
          [('Business name', 'short', '', 'yes'), ('Registration or ID number', 'short', '', 'no'), ('What do you buy most?', 'long', '', 'no')],
          submit='Apply'),
    contact('Contact sales', 'Call or WhatsApp our sales team.')])
t.write()

# ───────────────────────── Tailoring & fashion: scripts/templates/fashion.py (Sprint 48, Signature) ─────────────────────────

# ───────────────────────── Agriculture ─────────────────────────

t = T('agriculture', 'farm-produce', 'Family farm', 1,
      'Earthy and honest: a farm selling produce, eggs and meat to locals and shops.', '#3F6212', '#B45309', 'editorial', 'soft')
t.button = ('Order from the farm', '/order')
g1 = t.img('hero', 'Rows of crops on the farm at sunrise', 'Farmland at golden hour: rows of crops', 'African farm field sunrise', 'sprout')
g2 = t.img('farmer', 'The farmer in the field', 'The farmer (or family) in the field', 'African farmer field', 'user')
g3 = t.img('produce', 'Fresh eggs and vegetables', 'Fresh eggs, vegetables or a harvest basket', 'fresh eggs vegetables basket', 'egg')
t.page('home', 'Home', [
    hero('photo', 'From our farm to your table', 'Vegetables, free-range eggs and meat — grown by our family and sold fresh to homes, shops and restaurants.',
         ('Order from the farm', '/order'), ('What we grow', '/produce'), [g1]),
    image_text('story', 'Our farm', 'Tell people where the farm is, how long your family has farmed it, and how you grow and raise what you sell.', g2, 'right'),
    services('produce', 'In season', [
        ('Vegetables', 'Spinach, cabbage, tomatoes, onions', ''), ('Free-range eggs', 'Per tray', ''),
        ('Chickens', 'Live or slaughtered', ''), ('Maize', 'Green mealies in season', '')],
        intro='What we have depends on the season — ask what’s ready this week.'),
    gallery('farm', 'On the farm', [g1, g2, g3]),
    features('buyers', 'Who we sell to', [
        ('users', 'Families', 'Collect at the farm gate or order a weekly box.'),
        ('star', 'Shops and spazas', 'Regular supply at trade prices.'),
        ('heart', 'Restaurants', 'Fresh produce delivered twice a week.')]),
    directions('Visit the farm', 'Give directions from the nearest town — farms are hard to find.'),
], seo_title='Family farm — vegetables, eggs and meat')
t.page('produce', 'What we grow', [
    services('produce', 'Produce and prices', [
        ('Spinach', 'Per bunch', ''), ('Cabbage', 'Each', ''), ('Tomatoes', 'Per box', ''), ('Eggs', 'Per tray of 30', ''),
        ('Chicken', 'Per bird', '')], note='Bulk prices for shops and restaurants.'),
    gallery('farm', 'Fresh this week', [g3]),
])
t.page('order', 'Order', [
    quote('Order from the farm', 'Tell us what you need; we confirm availability and price.', ['Home order', 'Shop / spaza', 'Restaurant', 'Event'],
          [('What do you need?', 'long', '', 'yes'), ('Collect or deliver?', 'choice', 'Collect at the farm, Deliver', 'yes')], submit='Send my order'),
    contact('Contact the farm', 'Call or WhatsApp — signal can be weak, so leave a message.')])
t.write()

t = T('agriculture', 'agri-supplies', 'Agri supplies & feed', 2,
      'Dependable and practical: seed, feed, fertiliser and advice for farmers.', '#166534', '#CA8A04', 'technical', 'square')
t.button = ('Ask for a quote', '/quote')
a1 = t.img('hero', 'Bags of feed and fertiliser in a store', 'Bags of animal feed, seed and fertiliser stacked in a store', 'agricultural supply store feed bags', 'warehouse')
a2 = t.img('advice', 'A farmer talking with an adviser', 'A farmer talking with an adviser in a field or at the counter', 'farmer advisor talking', 'users')
t.page('home', 'Home', [
    hero('split', 'What your farm needs, when it needs it', 'Seed, feed, fertiliser, animal health and tools — with advice from people who farm.',
         ('Ask for a quote', '/quote'), ('Ranges', '/ranges'), [a1], ['Delivery to farms', 'Advice at the counter']),
    services('ranges', 'Ranges', [
        ('Seed', 'Maize, vegetables, pasture', ''), ('Animal feed', 'Poultry, pigs, cattle', ''),
        ('Fertiliser', 'Bags and bulk', ''), ('Animal health', 'Dips, vaccines, dosing', ''),
        ('Tools & irrigation', 'Pipes, drip, sprayers', '')]),
    image_text('advice', 'Advice that helps you grow', 'Explain who gives advice, what they know, and the days your adviser visits farms.', a2, 'left'),
    products('products', 'Specials', limit='up-to-6'),
    stats('numbers', 'Farmers we serve', [('6 days', 'a week, open early'), ('Farm', 'delivery'), ('Free', 'advice at the counter')], note='Change these to your own.'),
    logos('brands', 'Brands we stock'),
], seo_title='Agricultural supplies — seed, feed and fertiliser')
t.page('ranges', 'Ranges', [text('intro', 'Ranges', 'Seed, feed, fertiliser, animal health and tools — ask us if you don’t see it.'), products('products', 'Products', limit='up-to-12'),
    faq('faq', 'Questions', [('Do you deliver to farms?', 'Say where you deliver and the minimum order.'),
                             ('Do you offer accounts?', 'Explain trade accounts for farmers and co-ops.')])])
t.page('quote', 'Quote', [
    quote('Ask for a quote', 'Tell us what you need and where the farm is.', ['Seed', 'Feed', 'Fertiliser', 'Animal health', 'Tools & irrigation'],
          [('Farm / area', 'short', '', 'yes'), ('Quantities', 'long', '', 'yes')], submit='Get my quote'),
    hours(), directions('Find the store'), contact('Contact us', 'Call the counter.')])
t.write()

t = T('agriculture', 'agri-cooperative', 'Co-operative & agri project', 3,
      'Community-minded: a co-op or project showing its members, impact and how to buy or join.', '#854D0E', '#16A34A', 'clean', 'round')
t.button = ('Buy from us', '/buy')
c1 = t.img('hero', 'Co-op members harvesting together', 'Co-op members working together in a field or packhouse', 'farming cooperative women Africa', 'users')
c2 = t.img('packhouse', 'Produce being sorted and packed', 'Produce being sorted and packed for buyers', 'packhouse sorting vegetables', 'package')
c3 = t.img('training', 'Members in a training session', 'Members in a training session outdoors', 'farmers training group Africa', 'graduation-cap')
t.page('home', 'Home', [
    hero('split', 'Growing together', 'A farming co-operative of members who grow, pack and sell together — for fair prices and stronger communities.',
         ('Buy from us', '/buy'), ('About the co-op', '/about'), [c1]),
    features('values', 'What we stand for', [
        ('users', 'Owned by members', 'Every member has a say and a share.'),
        ('heart', 'Fair prices', 'Farmers are paid fairly for what they grow.'),
        ('sparkles', 'Skills that last', 'Training in farming, packing and running a business.')]),
    steps('how', 'How it works', [
        ('Members grow', 'Each member farms their plot with shared inputs.'), ('We pack together', 'Quality checked and packed at the packhouse.'),
        ('We sell together', 'To shops, markets and schools — and share the income.')]),
    image_text('packhouse', 'From the field to the buyer', 'Describe your packhouse, quality checks and how buyers can order.', c2, 'left', ('Buy from us', '/buy')),
    logos('partners', 'Our partners and funders'),
], seo_title='Farming co-operative — fresh produce, grown together')
t.page('about', 'About the co-op', [
    text('story', 'Our story', 'How the co-op started, who the members are, and what you want to achieve together.'),
    team('Our board and members'),
    image_text('training', 'Training and support', 'Tell people about training, mentors and the support members receive.', c3, 'right'),
])
t.page('buy', 'Buy from us', [
    quote('Buy from the co-op', 'Shops, schools and markets: tell us what you need.', ['Vegetables', 'Fruit', 'Eggs', 'Other'],
          [('Organisation', 'short', '', 'no'), ('What and how much?', 'long', '', 'yes'), ('How often?', 'choice', 'Once, Weekly, Monthly', 'no')],
          submit='Send'),
    contact('Contact the co-op', 'Buyers, partners and new members welcome.')])
t.write()

write_slots()
print('ok')
