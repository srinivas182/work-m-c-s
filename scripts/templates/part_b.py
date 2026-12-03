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

# Agriculture: scripts/templates/agri.py (Sprint 64, Signature).

write_slots()
print('ok')
