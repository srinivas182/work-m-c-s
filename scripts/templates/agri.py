"""Agriculture — Signature (Sprint 64): family farm, agri supplies & feed, co-operative & agri project.

Judged against the ThemeForest agriculture leaders (Agrikon, Agrul, Farmacy, Organic Farm, Agricola): a field slider,
"organic" badges, product cards, counters, a team, a shop and a newsletter. Their weaknesses for our market: no
prices per crate or per bag, no farm-gate hours or delivery days, nothing on stokvel and spaza bulk orders, no advice
line for small-scale farmers, and co-ops shown as charities instead of businesses. Three looks, each its own:
  · a family farm in earthy green and harvest orange, three round photos of the farm in a halo (Bakehouse type);
  · an agri-supplies store in barn red and wheat, the farmer's needs as a chooser beside a photo (Market type);
  · a co-operative in deep teal and sunflower, two photos side by side, members and produce (Editorial type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Family farm — Signature halo ─────────────────────────
t = T('agriculture', 'farm-produce', 'Family farm', 1,
      'Signature halo: a family farm — three round photos of the farm, vegetables, eggs and chickens with prices, the '
      'farm-gate stall, weekly boxes, bulk for spazas and restaurants, and an order form.',
      '#3F6212', '#EA580C', 'bakehouse', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Vegetables, free-range eggs and chickens from our family farm outside Polokwane — at the farm gate on Saturdays, in a box at your door on Fridays, and by the crate for shops.'
t.button = ('Order a box', '/order')
t.sample('Mahlako Family Farm', 'Polokwane')
t.footer_contact = dict(address='Plot 47, Mankweng Road, outside Polokwane', phone='015 000 0064', whatsapp='079 000 0064',
                        email='orders@mahlakofarm.co.za', hours='Farm stall Sat 07:00–13:00\nOrders Mon–Thu, delivery Fri')
p_box = t.img('box', 'A crate of fresh aubergines just picked', 'The harvest (landscape)', 'crate aubergines harvest', 'carrot')
p_smile = t.img('smile', 'Our daughter holding the morning’s harvest', 'The family (portrait)', 'young woman holding vegetable crate', 'smile')
p_pick = t.img('pick', 'Picking vegetables in the rows', 'Picking (landscape)', 'women picking vegetables field', 'sprout')
p_water = t.img('water', 'Watering the young plants', 'Watering (portrait)', 'woman watering plants can', 'droplets')
p_mum = t.img('mum', 'Mother smelling the fresh harvest', 'Fresh (landscape)', 'woman smelling vegetables crate', 'heart')
p_crate = t.img('crate', 'Holding a full crate in the field', 'Crates (landscape)', 'woman holding crate field', 'package')
p_talk = t.img('talk', 'Mother and daughter in the garden', 'Family (landscape)', 'mother daughter garden', 'users')
p_hands = t.img('hands', 'Hands passing a box of vegetables', 'Hand to hand (portrait)', 'hands vegetable box', 'hand')
p_taste = t.img('taste', 'Tasting a fresh pod in the field', 'Taste (portrait)', 'woman tasting vegetable field', 'smile')
p_can = t.img('can', 'Carrying the watering can', 'Daily work (landscape)', 'watering can farm', 'droplets')
p_hen = t.img('hen', 'A hen with her chicks', 'Free range (landscape)', 'hen chicks', 'egg')
p_rooster = t.img('rooster', 'One of our hens', 'Our hens (portrait)', 'white hen close', 'egg')
p_stall = t.img('stall', 'Tomatoes at the market stall', 'The stall (landscape)', 'african woman tomatoes market stall', 'store')

FACTS_P = ('Farm stall every Saturday', 'Veg boxes delivered Fridays', 'Free-range eggs')
t.page('home', 'Home', [
    sig(hero('halo', 'Grown by our family, for yours.', 'Vegetables, free-range eggs and chickens from our farm outside Polokwane — picked on Thursday, at your door on Friday, or at the farm gate every Saturday morning.',
             ('Order a box', '/order'), ('What’s growing', '/produce'), [p_smile, p_box, p_hen], facts=FACTS_P),
        kicker='Family farm · Polokwane'),
    marquee('season', ['Spinach', 'Cabbage', 'Tomatoes', 'Butternut', 'Green peppers', 'Brinjals', 'Onions', 'Free-range eggs']),
    sig(priced(t, 'home', 'prices', 'This week', [
        ('Family veg box', 'Eight seasonal vegetables, about 8 kg.', 'weekly', 280, False),
        ('Tray of 30 eggs', 'Free-range, collected daily.', '', 95, False),
        ('Whole chicken', 'Free-range, about 1.8 kg, cleaned.', '', 140, False),
        ('Spinach, bunch', 'Picked the morning you buy it.', '', 15, False)], intro='Prices at the farm gate; delivery R40 within Polokwane.'), layout='board', kicker='Prices'),
    sig(offers(t, 'home', 'boxes', 'Weekly boxes', [
        ('Small box', ['Five vegetables', 'About 5 kg', 'For one or two people'], 180, False, 'Order', '/order'),
        ('Family box', ['Eight vegetables', 'About 8 kg', 'Plus a dozen eggs'], 280, True, 'Order', '/order'),
        ('Spaza & restaurant', ['By the crate', 'Twice a week', 'Account pricing'], 0, False, 'Ask us', '/bulk')])),
    sig(features('how', 'How we farm', [('leaf', 'No sprays we wouldn’t eat', 'Natural pest control and compost from our own animals.'), ('droplets', 'Borehole water', 'Drip irrigation, every drop counted.'),
                                        ('heart', 'Happy hens', 'Free to roam the yard all day.')]), layout='numbered', kicker='The farm'),
    sig(image_text('family', 'Three generations on one farm', 'Mma Mahlako started with a vegetable garden to feed the family. Her daughter added the chickens, and now her granddaughter runs the Friday deliveries from her phone. The farm is still small enough that we know every row.', p_mum, side='left',
                   button=('Our story', '/about')),
        layout='overlap', kicker='The family', image2=p_talk['src'], image2Alt=p_talk['alt']),
    stats('numbers', 'Each week', [('180', 'veg boxes'), ('2,400', 'eggs'), ('12', 'spazas and restaurants supplied'), ('4.9', 'average Google rating')]),
    sig(gallery('farm', 'On the farm', [p_pick, p_crate, p_water, p_taste, p_rooster, p_stall]), layout='editorial', kicker='Photos', linkLabel='What’s growing', linkHref='/produce'),
    sig(said(t, 'home', 'Customers say', [('The spinach lasts a week in the fridge. Shop spinach is gone in two days.', 'Mrs Ramaphosa', 'Family box', 5),
                                          ('Our spaza sells out of Mahlako eggs every Saturday.', 'Thabo M.', 'Spaza owner, Seshego', 5),
                                          ('The farm stall is our Saturday outing — the kids love the chicks.', 'The Mokwena family', 'Farm-gate regulars', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('When do you deliver?', 'Fridays, within 25 km of Polokwane. Order by Wednesday night.'),
                                 ('Can I choose what’s in the box?', 'Swap up to two items when you order; the rest is what’s best that week.'),
                                 ('Do you supply shops?', 'Yes — spazas, restaurants and caterers, by the crate.')]),
        layout='split', kicker='Good to know', intro='Delivery, boxes and bulk.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('order', 'Fresh from the farm this Friday.', 'Order by Wednesday night on WhatsApp or online.', 'Order a box', '/order'),
        layout='photo', kicker='Order', image=p_pick['src'], imageAlt=p_pick['alt']),
], seo_title='Fresh vegetables and free-range eggs near Polokwane — Mahlako Family Farm', seo_description='Vegetables, free-range eggs and chickens from a family farm outside Polokwane. Weekly veg boxes delivered on Fridays, a Saturday farm stall, and bulk for spazas.')


def fp_hero(heading, text, photos, button=('Order a box', '/order')):
    return sig(hero('halo', heading, text, button, ('What’s growing', '/produce'), images=photos, facts=FACTS_P), kicker='Mahlako Family Farm')


t.page('produce', 'Produce', [
    fp_hero('What’s growing', 'Seasonal vegetables, eggs and chickens.', [p_pick, p_crate, p_taste]),
    sig(priced(t, 'produce', 'prices', 'Price list', [
        ('Cabbage', 'Each.', '', 22, False), ('Tomatoes', 'Per kg.', '', 28, False), ('Butternut', 'Each.', '', 18, False),
        ('Green peppers', 'Pack of four.', '', 25, False), ('Brinjals', 'Per kg.', '', 30, False), ('Onions', '2 kg bag.', '', 35, False)]), layout='menu', kicker='Vegetables'),
])

t.page('eggs', 'Eggs & chickens', [
    fp_hero('Eggs & chickens', 'Free-range hens, collected and cleaned on the farm.', [p_hen, p_rooster, p_hands]),
    sig(priced(t, 'eggs', 'prices', 'Eggs & chickens', [
        ('Tray of 30 eggs', 'Large, free-range.', '', 95, False), ('Dozen eggs', 'Large, free-range.', '', 42, False),
        ('Whole chicken', 'About 1.8 kg.', '', 140, False), ('Live layer hen', 'Point of lay.', '', 120, False)]), layout='columns', kicker='Prices'),
])

t.page('bulk', 'Spazas & restaurants', [
    fp_hero('Spazas & restaurants', 'By the crate, twice a week, on account.', [p_stall, p_box, p_crate]),
    steps('bulk', 'How bulk orders work', [('Tell us what you need', 'A standing weekly order.'), ('We pick', 'Wednesday and Saturday mornings.'),
                                          ('We deliver', 'Within 40 km.'), ('Pay monthly', 'On account, by EFT.')]),
])

t.page('about', 'About', [
    fp_hero('Our story', 'A family farm since 1998.', [p_mum, p_smile, p_talk]),
    statement('story', 'Our story', 'I started this garden to feed my children. Now my granddaughter takes orders on WhatsApp and we feed half of Mankweng. The rule hasn’t changed: grow it as if your own family will eat it.',
              signature='Mma Grace Mahlako'),
])

t.page('visit', 'Farm stall', [
    fp_hero('Visit the farm stall', 'Every Saturday, 07:00 to 13:00.', [p_water, p_can, p_hen]),
    open_hours(t, 'visit', [('', '')] * 5 + [('07:00', '13:00'), ('', '')], note='Weekday collections by arrangement.'),
    directions('Find the farm', 'Turn left 3 km past the Mankweng four-way stop; look for the orange sign.'),
])

t.page('faqs', 'FAQs', [
    fp_hero('FAQs', 'Delivery, boxes, eggs and payment.', [p_hands, p_taste, p_box]),
    faq('faq', 'Questions', [('Delivery day?', 'Fridays.'), ('Order by?', 'Wednesday night.'), ('Delivery fee?', 'R40 within Polokwane.'),
                             ('Swaps?', 'Up to two items.'), ('Payment?', 'EFT, card on delivery or cash at the stall.'), ('Bulk?', 'Yes, by the crate.')]),
])

t.page('order', 'Order', [
    quote('Order a box', 'Tell us what you’d like — we’ll confirm on WhatsApp.', ['Small box', 'Family box', 'Eggs', 'Chickens', 'Bulk order'],
          questions=[('Delivery address', 'short', [], True), ('Weekly or once-off?', 'choice', ['Weekly', 'Once-off'], False)], details='Swaps or extras?', submit='Order'),
    reach(t, 'order', 'Talk to us', 'WhatsApp is quickest.', 'Plot 47, Mankweng Road, outside Polokwane', '079 000 0064'),
], menu=False)
menu_items(t, [('Produce', 'produce'), ('Eggs & chickens', 'eggs'), ('Spazas & restaurants', 'bulk'), ('Farm stall', 'visit'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Order', 'order')])
t.write()

# ───────────────────────── Agri supplies & feed — Signature chooser ─────────────────────────
t = T('agriculture', 'agri-supplies', 'Agri supplies & feed', 2,
      'Signature chooser: an agri-supplies store — “what do you need?” beside a photo of a farmer, seed, feed, fertiliser '
      'and animal health with prices per bag, advice for small-scale farmers, delivery and accounts.',
      '#991B1B', '#F5D08A', 'market', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Seed, feed, fertiliser, animal health and tools for farmers in Vhembe — honest advice, prices per bag, and delivery to your farm.'
t.button = ('Order or ask us', '/order')
t.sample('Vhembe Agri Supplies', 'Thohoyandou')
t.footer_contact = dict(address='Stand 112, Industrial Area, Thohoyandou', phone='015 000 0164', whatsapp='079 100 0064',
                        email='orders@vhembeagri.co.za', hours='Mon–Fri 07:00–17:00\nSat 07:00–13:00')
s_farmer = t.img('farmer', 'A farmer smiling in his maize field', 'Our customers (portrait)', 'african farmer smiling field', 'user')
s_sit = t.img('sit', 'A farmer resting in his field', 'In the field (portrait)', 'african farmer sitting field', 'sprout')
s_look = t.img('look', 'A farmer looking out over his crop', 'The crop (portrait)', 'african farmer field looking', 'eye')
s_check = t.img('check', 'Checking young plants in sandy soil', 'Advice (landscape)', 'farmer checking seedlings soil', 'sprout')
s_sacks = t.img('sacks', 'Bags of feed stacked high', 'Feed (portrait)', 'stacked feed sacks', 'package')
s_harvest = t.img('harvest', 'Farmers showing their rice harvest', 'Harvest (landscape)', 'african farmers harvest', 'wheat')
s_field = t.img('field', 'Farmers working in a rice field', 'Fieldwork (landscape)', 'african farmers field work', 'wheat')
s_cut = t.img('cut', 'Cutting the crop by hand', 'Harvest (landscape)', 'african farmers cutting crop', 'wheat')
s_gold = t.img('gold', 'A field of ripe grain', 'Crops (landscape)', 'ripe grain field', 'wheat')
s_cut2 = t.img('cut2', 'Cut grain drying in the field', 'Drying (landscape)', 'cut grain field', 'wheat')
s_house = t.img('house', 'Inside a poultry house', 'Poultry (landscape)', 'poultry house cages', 'egg')
s_feed = t.img('feed', 'Feeding chickens in the poultry house', 'Feeding (landscape)', 'feeding chickens poultry house', 'egg')
s_cage = t.img('cage', 'A rooster in the poultry house', 'Layers (landscape)', 'rooster cage poultry', 'egg')
s_rows = t.img('rows', 'Rows of young crops to the horizon', 'Planting (landscape)', 'crop rows field', 'sprout')

NEEDS = ('Seed', 'Animal feed', 'Fertiliser', 'Animal health', 'Irrigation', 'Tools & fencing')
t.page('home', 'Home', [
    sig(hero('chooser', 'Everything your farm needs.', 'Seed, feed, fertiliser, animal health and tools for farmers in Vhembe — with prices per bag, advice from people who farm, and delivery to your gate.',
             ('Order or ask us', '/order'), ('Price list', '/prices'), [s_farmer], facts=NEEDS),
        kicker='Agri supplies · Thohoyandou', factsLabel='What do you need?'),
    marquee('brands', ['Maize seed', 'Vegetable seed', 'Layer mash', 'Broiler feed', 'Dairy meal', 'LAN', '2:3:4', 'Dip', 'Drip kits']),
    sig(priced(t, 'home', 'prices', 'Popular this month', [
        ('Layer mash', '50 kg bag.', '', 465, False), ('Broiler starter', '50 kg bag.', '', 520, False),
        ('LAN fertiliser', '50 kg bag.', '', 610, False), ('Maize seed', '25 kg, drought-tolerant.', '', 1650, False)], intro='Prices include VAT; delivery quoted by distance.'), layout='board', kicker='Prices'),
    sig(features('why', 'Why Vhembe Agri', [('message', 'Free advice', 'Ask about planting, feeding or a sick animal — on WhatsApp or in store.'), ('truck', 'Delivered', 'To your farm, within 60 km, on Tuesdays and Fridays.'),
                                            ('wallet', 'Fair prices', 'Bulk discounts from 10 bags; co-op accounts.')]), layout='numbered', kicker='Why us'),
    cards(t, 'home', 'ranges', 'Departments', 'For crops and animals', [
        ('Seed & fertiliser', 'Maize, vegetables and the right fertiliser.', s_check, 0, '/crops'),
        ('Feed', 'Poultry, pigs, cattle and goats.', s_sacks, 0, '/animal-feed'),
        ('Animal health', 'Vaccines, dips and dewormers.', s_house, 0, '/animal-health'),
    ]),
    sig(image_text('advice', 'Advice from people who farm', 'Our staff farm too. Bring us a sick plant, a photo of a chicken that won’t eat, or a soil sample — we’ll tell you what we see, and what to buy (and not buy) to fix it.', s_sit, side='left',
                   button=('Get advice', '/order')),
        layout='overlap', kicker='Advice', image2=s_look['src'], image2Alt=s_look['alt']),
    stats('numbers', 'Since 2004', [('3,800', 'farmers served'), ('60 km', 'delivery radius'), ('20+', 'co-ops on account'), ('4.8', 'average Google rating')]),
    sig(gallery('farmers', 'Our farmers', [s_harvest, s_field, s_cut, s_feed, s_gold, s_rows]), layout='strip', kicker='Customers'),
    sig(said(t, 'home', 'Farmers say', [('They told me my chickens needed a different feed — egg production doubled in a month.', 'Mrs Mudau', 'Layer farmer, Sibasa', 5),
                                        ('Delivery to my plot every Friday saves me a whole day.', 'Mr Netshitenzhe', 'Vegetable farmer', 5),
                                        ('Our co-op buys everything here on one monthly account.', 'Tshilidzi N.', 'Co-op treasurer', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do you deliver?', 'Yes, within 60 km on Tuesdays and Fridays; free over R5,000.'),
                                 ('Can a co-op open an account?', 'Yes — with a constitution, bank letter and two signatories.'),
                                 ('Do you sell in small quantities?', 'Yes — seed by the packet and feed by the 5 kg bag.')]),
        layout='split', kicker='Good to know', intro='Delivery, accounts and small quantities.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('order', 'Order on WhatsApp, collect or get it delivered.', 'Send your list — we’ll reply with a total.', 'Order or ask us', '/order'),
        layout='photo', kicker='Order', image=s_rows['src'], imageAlt=s_rows['alt']),
], seo_title='Seed, feed and fertiliser in Thohoyandou — Vhembe Agri Supplies', seo_description='Agri supplies in Thohoyandou: seed, animal feed, fertiliser, animal health and tools, with prices per bag, free farming advice and delivery within 60 km.')


def as_hero(heading, text, photo, button=('Order or ask us', '/order')):
    return sig(hero('chooser', heading, text, button, ('Price list', '/prices'), images=[photo], facts=NEEDS), kicker='Vhembe Agri Supplies', factsLabel='What do you need?')


t.page('crops', 'Seed & fertiliser', [
    as_hero('Seed & fertiliser', 'The right seed and the right fertiliser for Vhembe soils.', s_check),
    sig(features('crop', 'For your crops', [('sprout', 'Seed', 'Maize, beans, vegetables and fodder.'), ('leaf', 'Fertiliser', 'LAN, 2:3:4, compost and lime.'),
                                            ('droplets', 'Irrigation', 'Drip kits and pipe for small plots.')]), layout='numbered', kicker='Crops'),
])

t.page('animal-feed', 'Feed', [
    as_hero('Animal feed', 'Poultry, pig, cattle and goat feed — by the bag or the tonne.', s_sacks),
    sig(priced(t, 'animal-feed', 'prices', 'Feed prices', [
        ('Layer mash', '50 kg.', '', 465, False), ('Broiler starter', '50 kg.', '', 520, False), ('Broiler finisher', '50 kg.', '', 495, False),
        ('Pig grower', '50 kg.', '', 430, False), ('Dairy meal', '50 kg.', '', 395, False), ('Goat & sheep pellets', '40 kg.', '', 360, False)]), layout='menu', kicker='Feed'),
])

t.page('animal-health', 'Animal health', [
    as_hero('Animal health', 'Vaccines, dips and dewormers — and advice on using them.', s_house),
    sig(features('health', 'Animal health', [('shield', 'Vaccines', 'Newcastle, Gumboro and more, kept cold.'), ('droplets', 'Dips & sprays', 'For ticks and lice.'),
                                             ('heart', 'Dewormers', 'For cattle, goats and pigs.')]), layout='numbered', kicker='Health'),
    gallery('poultry', 'Poultry', [s_house, s_feed, s_cage, s_sacks]),
])

t.page('prices', 'Price list', [
    as_hero('Price list', 'Our most-asked-for products.', s_gold),
    sig(priced(t, 'prices', 'prices', 'Prices', [
        ('LAN fertiliser', '50 kg.', '', 610, False), ('2:3:4 fertiliser', '50 kg.', '', 640, False), ('Maize seed', '25 kg.', '', 1650, False),
        ('Layer mash', '50 kg.', '', 465, False), ('Drip kit', '100 m² plot.', '', 950, False), ('Tick dip', '1 litre.', '', 285, False)]), layout='board', kicker='Prices'),
])

t.page('about', 'About', [
    as_hero('About us', 'A farmers’ store in Thohoyandou since 2004.', s_harvest),
    statement('story', 'Our story', 'My father farmed maize and chickens in Tshakhuma. He was tired of driving to town for feed and getting no advice, so he opened this store. We still give the advice for free.',
              signature='Rudzani Ramaano, owner'),
])

t.page('faqs', 'FAQs', [
    as_hero('FAQs', 'Delivery, accounts, small quantities and advice.', s_field),
    faq('faq', 'Questions', [('Delivery?', 'Within 60 km, Tuesdays and Fridays.'), ('Accounts?', 'For co-ops and farms.'), ('Small quantities?', 'Yes.'),
                             ('Advice?', 'Free, in store or on WhatsApp.'), ('Payment?', 'Cash, card, EFT or account.'), ('Bulk discount?', 'From 10 bags.')]),
])

t.page('order', 'Order', [
    quote('Order or ask us', 'Send your list or your question — we’ll reply with a total or an answer.', ['Seed', 'Feed', 'Fertiliser', 'Animal health', 'Advice'],
          questions=[('Delivery or collect?', 'choice', ['Delivery', 'Collect'], False), ('Farm or village', 'short', [], False), ('Photo (sick plant or animal)', 'file', [], False)], submit='Send'),
    reach(t, 'order', 'Visit the store', 'Mon–Sat.', 'Stand 112, Industrial Area, Thohoyandou', '079 100 0064'),
], menu=False)
menu_items(t, [('Seed & fertiliser', 'crops'), ('Feed', 'animal-feed'), ('Animal health', 'animal-health'), ('Price list', 'prices'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Order', 'order')])
t.write()

# ───────────────────────── Co-operative & agri project — Signature diptych ─────────────────────────
t = T('agriculture', 'agri-cooperative', 'Co-operative & agri project', 3,
      'Signature diptych: a farming co-operative — two photos side by side, members and produce, the packhouse, how to '
      'buy for shops and caterers, how to join, partners and impact.',
      '#115E59', '#FACC15', 'editorial', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A co-operative of 140 smallholder farmers in the Lowveld — growing, packing and selling vegetables and grain together to shops, schools and caterers.'
t.button = ('Buy from us', '/buy')
t.sample('Masibambane Farmers’ Co-operative', 'Bushbuckridge')
t.footer_contact = dict(address='Packhouse, R40, Bushbuckridge', phone='013 000 0064', whatsapp='079 200 0064',
                        email='sales@masibambane.coop', hours='Packhouse Mon–Fri 06:00–15:00')
k_members = t.img('members', 'Women members of the co-op together', 'Members (landscape)', 'african women group rural', 'users')
k_group = t.img('group', 'Members standing together at the kraal', 'The co-op (landscape)', 'african women group standing', 'users')
k_meet = t.img('meet', 'A members’ meeting under the trees', 'Meetings (landscape)', 'african community meeting outdoors', 'message-circle')
k_sit = t.img('sit', 'Members resting after a meeting', 'Members (landscape)', 'african women sitting together', 'users')
k_child = t.img('child', 'A member’s homestead', 'Homesteads (landscape)', 'african homestead children', 'home')
k_elder = t.img('elder', 'One of our founding members at her home', 'Founders (portrait)', 'african elderly woman hut', 'user')
k_farmer = t.img('farmer', 'A founding member at his homestead', 'Founders (portrait)', 'african elderly man hut', 'user')
k_yard = t.img('yard', 'Members gathered at a homestead', 'Community (landscape)', 'african homestead people', 'home')
k_sort = t.img('sort', 'Sorting cherry tomatoes on the line', 'The packhouse (landscape)', 'sorting tomatoes conveyor', 'warehouse')
k_line = t.img('line', 'Packing tomatoes in the packhouse', 'Packing (landscape)', 'packing tomatoes line', 'package')
k_shed = t.img('shed', 'The packhouse sheds beside the fields', 'The packhouse (landscape)', 'farm sheds fields', 'warehouse')
k_fields = t.img('fields', 'Members’ fields from above', 'The fields (landscape)', 'farm fields aerial', 'sprout')
k_rows = t.img('rows', 'Vegetable rows under the hills', 'Crops (landscape)', 'vegetable rows hills', 'sprout')

t.page('home', 'Home', [
    sig(hero('diptych', 'Stronger together.', 'A co-operative of 140 smallholder farmers in the Lowveld — growing, packing and selling vegetables and grain together, so that shops, schools and caterers get a reliable supply and members get a fair price.',
             ('Buy from us', '/buy'), ('Join the co-op', '/join'), [k_members, k_sort]),
        kicker='Farmers’ co-operative · Bushbuckridge'),
    stats('impact', 'This season', [('140', 'member farmers'), ('620 t', 'vegetables sold'), ('R4.2m', 'paid to members'), ('38', 'schools and shops supplied')],
          note='From the co-op’s audited annual report.'),
    cards(t, 'home', 'produce', 'What we sell', 'Fresh, graded and packed', [
        ('Tomatoes', 'Graded and boxed in 10 kg crates.', k_line, 0, '/produce'),
        ('Leafy greens', 'Spinach, cabbage and morogo.', k_rows, 0, '/produce'),
        ('Maize & beans', 'Dried and bagged after harvest.', k_fields, 0, '/produce'),
    ]),
    sig(features('model', 'How the co-op works', [('users', 'Members own it', 'One member, one vote at the AGM.'), ('wallet', 'Fair prices', 'Members are paid within 14 days of delivery.'),
                                                   ('check', 'Quality first', 'Graded and packed in our own packhouse.')]), layout='numbered', kicker='The model'),
    sig(image_text('packhouse', 'Our packhouse', 'Members deliver to the packhouse by 08:00. We wash, grade and box everything the same day and deliver to buyers the next morning — with traceability back to the farmer.', k_sort, side='right',
                   button=('For buyers', '/buy')),
        layout='overlap', kicker='Packhouse', image2=k_shed['src'], image2Alt=k_shed['alt']),
    sig(said(t, 'home', 'Members & buyers say', [('Before the co-op I sold to whoever came. Now I know my price before I plant.', 'Mrs Mnisi', 'Member since 2015', 5),
                                                 ('Thirty schools on the nutrition programme get their vegetables from Masibambane — always on time.', 'Programme coordinator', 'School nutrition', 5),
                                                 ('Consistent grading. We stopped buying from Johannesburg.', 'Produce buyer', 'Supermarket, Hazyview', 5)]), layout='band', kicker='Voices'),
    sig(gallery('members', 'Our members', [k_group, k_meet, k_elder, k_farmer, k_yard, k_sit]), layout='editorial', kicker='Members', linkLabel='Join the co-op', linkHref='/join'),
    sig(faq('faq', 'Questions', [('Can my shop buy from you?', 'Yes — weekly standing orders, invoiced monthly.'),
                                 ('Who can join?', 'Farmers in Bushbuckridge with at least a quarter hectare, who agree to the co-op’s growing standards.'),
                                 ('Are you registered?', 'Yes — a registered primary co-operative with audited accounts.')]),
        layout='split', kicker='Good to know', intro='Buying, joining and registration.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('buy', 'Buy fresh, buy local, buy fair.', 'Weekly supply for shops, schools and caterers.', 'Buy from us', '/buy'),
        layout='photo', kicker='Buyers', image=k_fields['src'], imageAlt=k_fields['alt']),
], seo_title='Farmers’ co-operative in Bushbuckridge — Masibambane', seo_description='A co-operative of 140 smallholder farmers in Bushbuckridge selling graded vegetables and grain to shops, schools and caterers. Fair prices for members, reliable supply for buyers.')


def co_hero(heading, text, photos, button=('Buy from us', '/buy')):
    return sig(hero('diptych', heading, text, button, ('Join the co-op', '/join'), images=photos), kicker='Masibambane Farmers’ Co-operative')


t.page('produce', 'Produce', [
    co_hero('Our produce', 'Tomatoes, leafy greens, maize and beans — graded and packed.', [k_line, k_rows]),
    sig(priced(t, 'produce', 'prices', 'Guide prices for buyers', [
        ('Tomatoes, grade A', '10 kg crate.', '', 140, True), ('Spinach', 'Bunch of 10.', '', 85, False), ('Cabbage', 'Bag of 10 heads.', '', 160, False),
        ('Maize, dried', '50 kg bag.', '', 380, False), ('Sugar beans', '25 kg bag.', '', 690, False), ('Morogo', 'Crate.', '', 120, False)]), layout='columns', kicker='Prices'),
])

t.page('buy', 'For buyers', [
    co_hero('For buyers', 'Shops, schools, caterers and wholesalers.', [k_sort, k_shed]),
    steps('buy', 'Buying from the co-op', [('Talk to us', 'What, how much and how often.'), ('Agree', 'A standing order and a price for the season.'),
                                          ('Deliver', 'Next-morning delivery within 80 km.'), ('Invoice', 'Monthly, with traceability.')]),
    quote('Buy from us', 'Tell us what you need — we’ll reply with prices and delivery days.', ['Tomatoes', 'Leafy greens', 'Maize & beans', 'Mixed vegetables'],
          questions=[('Business name', 'short', [], True), ('Weekly quantity', 'short', [], False)], submit='Send'),
])

t.page('join', 'Join', [
    co_hero('Join the co-op', 'For farmers in Bushbuckridge.', [k_elder, k_meet]),
    steps('join', 'Becoming a member', [('Apply', 'At the packhouse or on WhatsApp.'), ('Visit', 'Our extension officer sees your plot.'),
                                        ('Train', 'Six sessions on growing standards.'), ('Member', 'A R500 share and your first planting plan.')]),
    text('benefits', 'What members get', 'A guaranteed buyer, payment within 14 days, inputs at co-op prices, training, and a vote at the AGM. Members also share in the co-op’s surplus at the end of each season.'),
])

t.page('impact', 'Impact', [
    co_hero('Our impact', 'Income for members, food for schools.', [k_group, k_child]),
    stats('numbers', 'Since 2012', [('140', 'members, 72% women'), ('R18m', 'paid to members'), ('38', 'buyers'), ('2.4m', 'school meals supplied')], note='From audited annual reports.'),
])

t.page('partners', 'Partners', [
    co_hero('Partners', 'Funders, buyers and trainers who back us.', [k_fields, k_yard]),
    sig(features('partners', 'Our partners', [('award', 'Development funders', 'For the packhouse and cold room.'), ('home', 'School nutrition', 'Our biggest buyer.'),
                                              ('star', 'Agricultural college', 'Training and soil testing.')]), layout='numbered', kicker='Partners'),
])

t.page('about', 'About', [
    co_hero('About Masibambane', '“Masibambane” means let us hold together. Since 2012.', [k_sit, k_farmer]),
    statement('story', 'Our story', 'Twelve farmers started selling tomatoes together off one bakkie. Today we are 140, with a packhouse, a cold room and buyers across the Lowveld.',
              signature='Mrs Thandi Mnisi, chairperson'),
    accreditations('Registered', [('Co-operative', 'Registered primary co-operative'), ('Audited', 'Annual audit'), ('Food safety', 'Packhouse certified')]),
])

t.page('faqs', 'FAQs', [
    co_hero('FAQs', 'Buying, joining, payment and quality.', [k_line, k_members]),
    faq('faq', 'Questions', [('Can shops buy?', 'Yes.'), ('Who can join?', 'Farmers in Bushbuckridge.'), ('Member payment?', 'Within 14 days.'),
                             ('Registered?', 'Yes, a primary co-operative.'), ('Delivery?', 'Within 80 km.'), ('Grading?', 'In our own packhouse.')]),
])
menu_items(t, [('Produce', 'produce'), ('For buyers', 'buy'), ('Join', 'join'), ('Impact', 'impact'), ('Partners', 'partners'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs')])
t.write()

if __name__ == '__main__':
    write_slots()
