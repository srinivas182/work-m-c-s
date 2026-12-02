"""Funeral services — Signature (Sprint 61): funeral home, funeral cover & burial society, tombstones & memorials.

Judged against the ThemeForest funeral leaders (Funeral, Eternity, Funerals, Rest in Peace, Kortez): a dark slider,
"our services" icons, an obituaries list, packages, a 24-hour phone line and a contact form. Their weaknesses for our
market: nothing on what to do first when someone dies at home, no repatriation to a home village, no funeral cover or
burial-society plans, no waiting periods or claim papers explained, and prices never shown. Three looks, each its own:
  · a funeral home in deep slate and soft gold, quiet and editorial, the 24-hour line first (Classic type);
  · a funeral cover plan in trustworthy green and warm cream, a plan card with cover and premium (Friendly type);
  · a tombstone maker in granite grey and bronze, the headstone-shaped arch of a memorial (Elegant type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Funeral home — Signature editorial ─────────────────────────
t = T('funeral-services', 'funeral-home', 'Funeral home', 1,
      'Signature editorial: a funeral home — calm and dignified, the 24-hour line first, what to do when someone dies, '
      'funerals and repatriation, packages with prices, the chapel and a callback form.',
      '#1E293B', '#C8A96A', 'classic', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A family funeral home in Mthatha, caring for families across the Eastern Cape — collection 24 hours a day, funerals in every tradition, and repatriation to home villages.'
t.button = ('Call us, 24 hours', '/contact')
t.sample('Siyakhumbula Funeral Home', 'Mthatha')
t.footer_contact = dict(address='31 Leeds Road, Mthatha', phone='047 000 0061', whatsapp='072 000 0061',
                        email='care@siyakhumbula.co.za', hours='24 hours a day, every day')
f_room = t.img('room', 'The chapel set with flowers and candles', 'The chapel (landscape)', 'funeral chapel flowers candles', 'landmark', decorative=True)
f_flowers = t.img('flowers', 'White flowers and dried grasses beside the casket', 'Flowers (landscape)', 'funeral flowers casket', 'flower-2', decorative=True)
f_candles = t.img('candles', 'Candles lit at the foot of the casket', 'Candles (portrait)', 'funeral candles', 'flame', decorative=True)
f_casket = t.img('casket', 'A polished wooden casket with brass handles', 'Caskets (landscape)', 'wooden casket brass', 'box', decorative=True)
f_wood = t.img('wood', 'The grain of a wooden casket lid', 'Craftsmanship (portrait)', 'wooden casket lid detail', 'box', decorative=True)
f_wreath = t.img('wreath', 'A wreath on an easel by the window', 'Wreaths (landscape)', 'funeral wreath easel window', 'flower-2', decorative=True)
f_lilies = t.img('lilies', 'Lilies laid on a dark table', 'Lilies (landscape)', 'lilies dark table', 'flower-2', decorative=True)
f_tulips = t.img('tulips', 'Tulips laid on a chair', 'Tulips (landscape)', 'tulips on chair', 'flower', decorative=True)
f_chair = t.img('chair', 'A quiet seat by the window', 'The family room (landscape)', 'empty chair window chapel', 'armchair', decorative=True)
f_grass = t.img('grass', 'Dried grasses and white roses', 'Details (portrait)', 'dried grass white roses', 'flower-2', decorative=True)
f_side = t.img('side', 'The chapel from the side, light from the windows', 'Light (landscape)', 'chapel window light flowers', 'sun', decorative=True)
f_tree = t.img('tree', 'A carved tree of life', 'Remembrance (portrait)', 'carved tree of life', 'trees', decorative=True)
f_stones = t.img('stones', 'A small cairn of stones', 'Remembrance (portrait)', 'stacked stones cairn', 'mountain', decorative=True)

FACTS_F = ('24 hours a day, every day', 'Repatriation across Southern Africa', 'Funeral cover accepted')
t.page('home', 'Home', [
    sig(hero('editorial', 'We’ll take care of everything.', 'When someone you love dies, call us at any hour. We’ll come to you, explain each step gently, and arrange a funeral that honours them — in your language and your tradition.',
             ('Call us, 24 hours', '/contact'), ('What to do first', '/first-steps'), [f_room], facts=FACTS_F),
        kicker='Funeral home · Mthatha'),
    statement('promise', 'Our promise', 'We have cared for families in the Eastern Cape for three generations. Whatever you need — a church service, a traditional burial at home, a cremation — we will be with you from the first call to the last prayer.',
              signature='The Ngcobo family'),
    steps('first', 'When someone dies', [('Call us', 'Day or night — we come to the home, hospital or hospice.'), ('Papers', 'We help with the death certificate and Home Affairs.'),
                                         ('Plan', 'Meet at your home or ours to plan the service.'), ('Farewell', 'The service, the burial or cremation, and after-tears.')]),
    cards(t, 'home', 'services', 'Our services', 'Every farewell, with dignity', [
        ('Funerals & burials', 'Church, home or graveside services.', f_flowers, 0, '/services'),
        ('Repatriation', 'Home to the village, across borders.', f_side, 0, '/repatriation'),
        ('Cremations', 'With a memorial service if you wish.', f_candles, 0, '/services'),
    ]),
    sig(offers(t, 'home', 'packages', 'Funeral packages', [
        ('Simple', ['Collection and care', 'A wooden coffin', 'Hearse and one family car'], 12500, False, 'Talk to us', '/contact'),
        ('Family', ['A polished casket', 'Tent, chairs and catering for 150', 'Programmes and flowers'], 28500, True, 'Talk to us', '/contact'),
        ('Heritage', ['A premium casket', 'Two family cars and a bus', 'Tent, catering for 300, livestream'], 48000, False, 'Talk to us', '/contact')])),
    sig(features('care', 'How we care', [('heart', 'Gentle guidance', 'One funeral director with you throughout.'), ('message', 'Your language', 'isiXhosa, Sesotho and English.'),
                                         ('shield', 'Cover accepted', 'We claim from your funeral policy for you.')]), layout='numbered', kicker='Care'),
    sig(image_text('chapel', 'Our chapel and family room', 'A quiet chapel for viewings and services, and a family room where you can sit, pray and make arrangements in private — with tea, and as much time as you need.', f_chair, side='left',
                   button=('About us', '/about')),
        layout='overlap', kicker='The chapel', image2=f_wreath['src'], image2Alt=f_wreath['alt']),
    stats('numbers', 'Since 1964', [('60', 'years'), ('3', 'generations of one family'), ('24/7', 'collection'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Families say', [('They brought my father home from Johannesburg to his village and made everything easy.', 'Mrs Nomsa Dlamini', 'Repatriation', 5),
                                         ('Kind, patient, and they handled the policy claim for us.', 'The Mbeki family', 'Family package', 5),
                                         ('Mr Ngcobo sat with my mother and explained every step. We will never forget it.', 'Thandi K.', 'Funeral, Mthatha', 5)]), layout='spotlight', kicker='Families'),
    sig(faq('faq', 'Questions', [('What do I do when someone dies at home?', 'Call us and your doctor or the police; we’ll guide you through the rest.'),
                                 ('Can you claim from our funeral policy?', 'Yes — bring the policy number and we’ll handle the claim with your insurer.'),
                                 ('How soon can the funeral be?', 'Usually within a week; sooner for faiths that require it.')]),
        layout='split', kicker='Good to know', intro='First steps, policies and timing.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('call', 'We’re here, any hour.', 'Call or WhatsApp — a funeral director will answer.', 'Call us, 24 hours', '/contact'),
        layout='photo', kicker='24 hours', image=f_lilies['src'], imageAlt=f_lilies['alt']),
], seo_title='Funeral home in Mthatha — Siyakhumbula Funeral Home', seo_description='A family funeral home in Mthatha: collection 24 hours a day, funerals in every tradition, repatriation across Southern Africa and help with funeral policy claims.')


def fh_hero(heading, text, photo, button=('Call us, 24 hours', '/contact')):
    return sig(hero('editorial', heading, text, button, images=[photo], facts=FACTS_F), kicker='Siyakhumbula Funeral Home')


t.page('first-steps', 'What to do first', [
    fh_hero('What to do first', 'A gentle guide for the first hours and days.', f_candles),
    steps('steps', 'The first days', [('Call us', 'We collect your loved one, day or night.'), ('Doctor or police', 'For the notice of death (a doctor at home, police if unexpected).'),
                                      ('Home Affairs', 'We register the death and get the certificate.'), ('Policy', 'Find any funeral policy; we’ll claim for you.')]),
    text('bring', 'What to bring', 'The ID of the person who died, your own ID, and any funeral policy or burial-society papers. If you can’t find them, call us anyway — we’ll help you look.'),
])

t.page('services', 'Services', [
    fh_hero('Our services', 'Funerals, burials, cremations and memorials.', f_flowers),
    sig(features('serv', 'Services', [('heart', 'Church & chapel services', 'In your church or our chapel.'), ('home', 'Home & village burials', 'Tents, chairs, catering and transport.'),
                                      ('star', 'Cremations', 'With a memorial service if you wish.')]), layout='numbered', kicker='Services'),
    gallery('details', 'Caskets and flowers', [f_casket, f_wood, f_grass, f_tulips]),
])

t.page('repatriation', 'Repatriation', [
    fh_hero('Repatriation', 'Bringing loved ones home — across South Africa and borders.', f_side),
    steps('home', 'How repatriation works', [('Call us', 'From wherever they died.'), ('Papers', 'Permits and certificates for travel.'),
                                            ('Transport', 'By hearse or by air.'), ('Home', 'Received by your family and church.')]),
    text('where', 'Where we travel', 'Every province of South Africa, and to Lesotho, Eswatini, Zimbabwe, Malawi and Mozambique. We work with funeral homes at the other end so the family is never alone.'),
])

t.page('packages', 'Packages', [
    fh_hero('Packages & prices', 'Clear prices, and help to claim from your policy.', f_casket),
    sig(priced(t, 'packages', 'prices', 'Prices', [
        ('Simple funeral', 'Collection, coffin, hearse and one car.', '', 12500, True), ('Family funeral', 'Casket, tent, catering for 150.', '', 28500, True),
        ('Heritage funeral', 'Premium casket, catering for 300.', '', 48000, True), ('Cremation', 'With a chapel service.', '', 14500, True),
        ('Repatriation', 'Per kilometre, by hearse.', '', 12, False), ('Livestream', 'For family far away.', '', 1500, False)]), layout='menu', kicker='Prices'),
])

t.page('about', 'About', [
    fh_hero('About us', 'Three generations caring for families in Mthatha.', f_tree),
    statement('story', 'Our story', '“Siyakhumbula” means “we remember”. My grandfather began this work in 1964 with one hearse. We still answer the phone ourselves, day and night.',
              signature='Sipho Ngcobo, funeral director'),
    accreditations('Registered', [('NFDA', 'National Funeral Directors Association'), ('Health', 'Certificate of competence'), ('FSCA', 'Policy partners are authorised')]),
])

t.page('faqs', 'FAQs', [
    fh_hero('FAQs', 'Papers, policies, timing and traditions.', f_stones),
    faq('faq', 'Questions', [('What papers do we need?', 'IDs and any policy papers — we do the rest.'), ('Can you claim our policy?', 'Yes.'), ('How soon?', 'Usually within a week.'),
                             ('Do you do traditional burials?', 'Yes, at home or in the village.'), ('Can family view?', 'Yes, in our chapel.'), ('Do you work at night?', 'Collections 24 hours.')]),
])

t.page('contact', 'Contact', [
    quote('Ask us to call you', 'Leave your number — a funeral director will call you back within minutes, any hour.', ['A death has happened', 'Planning ahead', 'Repatriation', 'A question'],
          questions=[('Where is your loved one now?', 'short', [], False)], details='Anything we should know?', submit='Please call me'),
    reach(t, 'contact', 'Call us, 24 hours', 'A funeral director will answer.', '31 Leeds Road, Mthatha', '072 000 0061'),
], menu=False)
menu_items(t, [('What to do first', 'first-steps'), ('Services', 'services'), ('Repatriation', 'repatriation'), ('Packages', 'packages'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Contact', 'contact')])
t.write()

# ───────────────────────── Funeral cover & burial society — Signature practice ─────────────────────────
t = T('funeral-services', 'funeral-cover-society', 'Funeral cover & burial society', 2,
      'Signature practice: a funeral cover plan — words beside a plan card with cover and premium, plans for single members '
      'and families, how to join, waiting periods, how claims are paid in 48 hours and society groups.',
      '#166534', '#FDE68A', 'friendly', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Funeral cover for families and burial societies across Gauteng — from R89 a month, claims paid within 48 hours. Underwritten by a licensed insurer.'
t.button = ('Get covered', '/join')
t.sample('Ubuntu Family Cover', 'Soweto')
t.footer_contact = dict(address='Shop 18, Maponya Mall, Soweto', phone='011 000 0061', whatsapp='073 000 0061',
                        email='help@ubuntucover.co.za', hours='Mon–Fri 08:00–17:00\nSat 08:00–13:00\nClaims line 24 hours')
c_couch = t.img('couch', 'A family laughing together on the couch', 'Family (landscape)', 'black family couch laughing', 'users')
c_kids = t.img('kids', 'Parents and children close together', 'Together (portrait)', 'black family children couch', 'heart')
c_row = t.img('row', 'The whole family on the couch', 'The family (portrait)', 'black family sitting couch row', 'users')
c_hug = t.img('hug', 'A family hug on the couch', 'Love (landscape)', 'black family hug couch', 'heart')
c_dad = t.img('dad', 'A father with his children', 'Fathers (portrait)', 'black father children smiling', 'smile')
c_room = t.img('room', 'A family at home in their living room', 'Home (landscape)', 'family living room home', 'home')
c_big = t.img('big', 'Three generations together', 'Extended family (landscape)', 'african extended family portrait', 'users')
c_parents = t.img('parents', 'Parents with their newborn and toddler', 'New parents (landscape)', 'african parents newborn toddler', 'baby')
c_mum = t.img('mum', 'A mother with her baby', 'Mothers (portrait)', 'african mother baby', 'heart')
c_couple = t.img('couple', 'A couple with their baby', 'Couples (portrait)', 'african couple baby', 'heart')
c_girl = t.img('girl', 'A big sister with her baby brother', 'Children (portrait)', 'african girl baby sibling', 'smile')
c_father = t.img('father', 'A father holding his baby', 'Fathers (portrait)', 'african father holding baby', 'heart')

FACTS_C = ('R15,000 cover from R89 a month', 'Claims paid within 48 hours', 'No medical exam')
t.page('home', 'Home', [
    sig(hero('practice', 'Peace of mind for the whole family.', 'Funeral cover for you, your spouse, your children and your parents — from R89 a month, with no medical exam and claims paid within 48 hours.',
             ('Get covered', '/join'), ('Compare plans', '/plans'), [c_couch], facts=FACTS_C),
        kicker='Funeral cover · Soweto'),
    sig(offers(t, 'home', 'plans', 'Plans', [
        ('Single', ['R15,000 cover', 'Main member only', 'Ages 18 to 65'], 89, False, 'Join', '/join'),
        ('Family', ['R20,000 main member', 'Spouse and up to 6 children', 'Ages 18 to 65'], 179, True, 'Join', '/join'),
        ('Extended family', ['Family plan plus 4 parents', 'R10,000 per parent', 'Parents up to 85'], 329, False, 'Join', '/join')])),
    sig(features('why', 'Why Ubuntu', [('wallet', 'Fair premiums', 'No increases for the first two years.'), ('clock', '48-hour claims', 'Money in the bank within two working days.'),
                                       ('check', 'No medical exam', 'Join in ten minutes on WhatsApp.')]), layout='numbered', kicker='Why us'),
    steps('join', 'How to join', [('Choose a plan', 'Single, family or extended.'), ('Send your ID', 'And your family’s details.'),
                                  ('Debit order', 'On the day you’re paid.'), ('Covered', 'Accidents from day one; natural causes after 6 months.')]),
    sig(image_text('claims', 'When the time comes, we’re fast', 'Call our claims line or visit the branch with the death certificate, the member’s ID and your bank details. We pay within 48 hours — and if you choose one of our partner funeral homes, they can claim for you.', c_hug, side='right',
                   button=('How claims work', '/claims')),
        layout='overlap', kicker='Claims', image2=c_dad['src'], image2Alt=c_dad['alt']),
    stats('numbers', 'Our members', [('42,000', 'families covered'), ('48 hrs', 'average claim payment'), ('98%', 'of claims paid'), ('4.8', 'average Google rating')]),
    cards(t, 'home', 'who', 'Who we cover', 'Cover for every family', [
        ('Families', 'You, your spouse and children.', c_row, 179, '/plans'),
        ('Parents & in-laws', 'Up to four parents, up to 85.', c_big, 329, '/plans'),
        ('Burial societies', 'Group plans for societies and stokvels.', c_room, 0, '/societies'),
    ], intro='Monthly premiums from.'),
    sig(said(t, 'home', 'Members say', [('When my mother passed, the money was in my account in two days. I didn’t have to borrow.', 'Zanele M.', 'Member since 2019', 5),
                                        ('Our burial society moved to Ubuntu — the admin is so much easier.', 'Mrs Khumalo', 'Society chairperson', 5),
                                        ('Joined on WhatsApp in ten minutes.', 'Bongani S.', 'Family plan', 5)]), layout='band', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('What is the waiting period?', 'Six months for natural causes. Accidental death is covered from the first premium.'),
                                 ('Who underwrites the cover?', 'A licensed long-term insurer, regulated by the FSCA. Policy documents name the insurer.'),
                                 ('What if I miss a premium?', 'You have a 30-day grace period; after two missed premiums the policy lapses.')]),
        layout='split', kicker='Good to know', intro='Waiting periods, underwriting and premiums.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('cover', 'Cover your family today.', 'Ten minutes on WhatsApp, no medical exam.', 'Get covered', '/join'),
        layout='photo', kicker='Join', image=c_parents['src'], imageAlt=c_parents['alt']),
], seo_title='Funeral cover from R89 a month — Ubuntu Family Cover', seo_description='Funeral cover for families and burial societies in Gauteng: from R89 a month, no medical exam, and claims paid within 48 hours by a licensed insurer.')


def fc_hero(heading, text, photo, button=('Get covered', '/join')):
    return sig(hero('practice', heading, text, button, ('Compare plans', '/plans'), images=[photo], facts=FACTS_C), kicker='Ubuntu Family Cover')


t.page('plans', 'Plans', [
    fc_hero('Plans & premiums', 'Single, family or extended family.', c_row),
    sig(priced(t, 'plans', 'prices', 'Monthly premiums', [
        ('Single, R15,000', 'Main member, 18–65.', 'monthly', 89, False), ('Family, R20,000', 'Spouse and up to 6 children.', 'monthly', 179, False),
        ('Extended, + parents', 'Up to 4 parents, R10,000 each.', 'monthly', 329, False), ('Extra child', 'Over 21, studying.', 'monthly', 25, False),
        ('Grocery benefit', 'R2,500 of groceries to the family.', 'monthly', 30, False), ('Tombstone benefit', 'R5,000 after 12 months.', 'monthly', 35, False)]),
        layout='board', kicker='Premiums'),
])

t.page('claims', 'Claims', [
    fc_hero('How claims work', 'Paid within 48 hours of the papers.', c_hug),
    steps('claim', 'Making a claim', [('Call or visit', 'Our 24-hour claims line or the branch.'), ('Papers', 'Death certificate, member ID, your bank letter.'),
                                      ('Check', 'We confirm cover the same day.'), ('Paid', 'Within 48 hours.')]),
    text('partner', 'Partner funeral homes', 'If you use one of our partner funeral homes, they can claim directly — the family doesn’t have to pay upfront.'),
])

t.page('benefits', 'Extra benefits', [
    fc_hero('Extra benefits', 'Add groceries, a tombstone or a memorial to any plan.', c_mum),
    sig(features('extras', 'Add-ons', [('wallet', 'Grocery benefit', 'R2,500 of groceries for the family after a death.'), ('home', 'Tombstone benefit', 'R5,000 towards a tombstone after 12 months.'),
                                       ('heart', 'Memorial benefit', 'R3,000 for the unveiling or memorial service.')]), layout='numbered', kicker='Add-ons'),
    text('how', 'How add-ons work', 'Add a benefit to any plan for a few rand a month. Each has its own six-month waiting period, and pays out with the main claim.'),
])

t.page('societies', 'Burial societies', [
    fc_hero('Burial societies & groups', 'Group cover for societies, stokvels and churches.', c_big),
    sig(features('group', 'Group benefits', [('users', 'One premium', 'Collected from the society, not each member.'), ('check', 'Simple admin', 'An online member list you update.'),
                                             ('wallet', 'Better rates', 'From 20 members.')]), layout='numbered', kicker='Groups'),
])

t.page('about', 'About', [
    fc_hero('About Ubuntu', 'Started by a burial society in Soweto in 2008.', c_room),
    statement('story', 'Our story', 'We began as the admin office for our own burial society. Families asked us to cover them too — so we partnered with a licensed insurer and kept the same rule: pay fast, treat people with respect.',
              signature='Lindiwe Ndlovu, founder'),
    gallery('families', 'Our families', [c_couch, c_kids, c_mum, c_couple, c_girl, c_father]),
    accreditations('Licensed', [('FSCA', 'Authorised financial services provider'), ('Insurer', 'Licensed long-term insurer'), ('ASISA', 'Funeral standards')]),
])

t.page('faqs', 'FAQs', [
    fc_hero('FAQs', 'Waiting periods, premiums and claims.', c_kids),
    faq('faq', 'Questions', [('Waiting period?', 'Six months; accidents from day one.'), ('Medical exam?', 'None.'), ('Age limits?', '18–65 to join; parents up to 85.'),
                             ('How fast are claims paid?', 'Within 48 hours.'), ('Can I cancel?', 'Any time.'), ('Who underwrites?', 'A licensed insurer.')]),
])

t.page('join', 'Join', [
    quote('Get covered', 'Tell us who to cover — we’ll WhatsApp your quote and policy.', ['Single', 'Family', 'Extended family', 'Burial society'],
          questions=[('Main member’s age', 'short', [], True), ('Number of children', 'short', [], False), ('Parents to cover', 'choice', ['0', '1', '2', '3', '4'], False)],
          submit='Get my quote'),
    reach(t, 'join', 'Visit us', 'Shop 18, Maponya Mall.', 'Shop 18, Maponya Mall, Soweto', '073 000 0061'),
], menu=False)
menu_items(t, [('Plans', 'plans'), ('Benefits', 'benefits'), ('Claims', 'claims'), ('Burial societies', 'societies'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Join', 'join')])
t.write()

# ───────────────────────── Tombstones & memorials — Signature arch ─────────────────────────
t = T('funeral-services', 'memorials-tombstones', 'Tombstones & memorials', 3,
      'Signature arch: a tombstone maker — a headstone-shaped arch, headstones and full memorials with prices, granite '
      'colours, lettering, the unveiling, installation at any cemetery and a quote.',
      '#44403C', '#B08D57', 'elegant', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Granite headstones and memorials made in Polokwane and installed at any cemetery in Limpopo — engraved by hand, ready for the unveiling.'
t.button = ('Get a quote', '/quote')
t.sample('Khumbulani Memorials', 'Polokwane')
t.footer_contact = dict(address='12 Industria Street, Polokwane', phone='015 000 0061', whatsapp='074 000 0061',
                        email='quotes@khumbulani.co.za', hours='Mon–Fri 08:00–17:00\nSat 08:00–12:00')
t_lilies = t.img('lilies', 'White lilies laid on a grey granite headstone', 'Headstones (portrait)', 'lilies granite headstone', 'flower-2')
t_rose = t.img('rose', 'A red rose on a granite headstone', 'Remembrance (portrait)', 'rose granite headstone', 'flower')
t_lay = t.img('lay', 'Laying lilies on a memorial', 'Unveilings (landscape)', 'laying lilies tombstone', 'flower-2')
t_wide = t.img('wide', 'Lilies on a headstone in the grass', 'In the garden (landscape)', 'headstone lilies grass', 'flower-2')
t_cross = t.img('cross', 'A carved cross on white stone', 'Crosses (landscape)', 'carved cross white stone', 'cross')
t_rough = t.img('rough', 'A cross cut into rough granite', 'Hand-cut (portrait)', 'cross cut granite', 'cross')
t_carve = t.img('carve', 'A mason carving marble with a chisel', 'The workshop (landscape)', 'stone carving chisel marble', 'hammer')
t_candles = t.img('candles', 'Candles on a granite memorial', 'Candles (landscape)', 'candles granite memorial', 'flame')
t_flowers = t.img('flowers', 'Flowers on a granite memorial', 'Flowers (landscape)', 'flowers granite memorial', 'flower')
t_wood = t.img('wood', 'A wooden cross with flowers', 'Crosses (portrait)', 'wooden cross flowers', 'cross')
t_angel = t.img('angel', 'A stone statue in a garden of remembrance', 'Statues (portrait)', 'stone statue garden', 'landmark')
t_tree = t.img('tree', 'A carved tree of life', 'Carvings (portrait)', 'carved tree of life', 'trees')
t_stones = t.img('stones', 'A small cairn of stones', 'Remembrance (portrait)', 'stacked stones cairn', 'mountain')

FACTS_T = ('Headstones from R6,500', 'Ready in 6 to 8 weeks', 'Installed at any cemetery')
t.page('home', 'Home', [
    sig(hero('arch', 'A lasting tribute.', 'Granite headstones and full memorials, made in our Polokwane workshop, engraved by hand and installed in time for the unveiling — at any cemetery in Limpopo.',
             ('Get a quote', '/quote'), ('See designs', '/designs'), [t_lilies, t_rose], facts=FACTS_T),
        kicker='Tombstones & memorials · Polokwane'),
    cards(t, 'home', 'types', 'What we make', 'Memorials for every family', [
        ('Headstones', 'Single and double, in granite.', t_wide, 6500, '/designs'),
        ('Full memorials', 'Headstone, kerbs and slab.', t_flowers, 14500, '/designs'),
        ('Crosses & plaques', 'Granite, marble or bronze.', t_cross, 3500, '/designs'),
    ], intro='Prices from, installed within 100 km.'),
    sig(features('promise', 'Our promise', [('award', 'Solid granite', 'Imported and local granite, never painted concrete.'), ('clock', 'On time', 'Ready for the unveiling date you give us.'),
                                            ('shield', '25-year guarantee', 'On the stone, the lettering and the base.')]), layout='numbered', kicker='Quality'),
    steps('how', 'From quote to unveiling', [('Quote', 'Choose a design and granite.'), ('Proof', 'We send a drawing of the lettering to approve.'),
                                             ('Make', 'Cut, polished and engraved in 6 to 8 weeks.'), ('Install', 'On a concrete base, ready for the unveiling.')]),
    sig(image_text('workshop', 'Engraved by hand', 'Every name, date and verse is laid out by hand and engraved in our workshop — in any language, with photos etched or enamelled into the stone if you wish.', t_carve, side='left',
                   button=('Lettering & photos', '/lettering')),
        layout='overlap', kicker='The workshop', image2=t_rough['src'], image2Alt=t_rough['alt']),
    stats('numbers', 'Since 1998', [('6,000+', 'memorials'), ('12', 'granite colours'), ('25 yrs', 'guarantee'), ('4.9', 'average Google rating')]),
    sig(gallery('work', 'Recent memorials', [t_lay, t_candles, t_wood, t_angel, t_tree, t_stones]), layout='editorial', kicker='Our work', linkLabel='Designs', linkHref='/designs'),
    sig(said(t, 'home', 'Families say', [('Ready two weeks before my father’s unveiling, exactly as we drew it.', 'The Mashaba family', 'Double headstone', 5),
                                         ('They engraved my mother’s favourite hymn in Sepedi perfectly.', 'Mpho L.', 'Full memorial', 5),
                                         ('Fair price, and they installed it at our village cemetery 80 km away.', 'Mr Ramaphosa', 'Headstone', 5)]), layout='spotlight', kicker='Families'),
    sig(faq('faq', 'Questions', [('How long does a memorial take?', 'Six to eight weeks from approving the drawing.'),
                                 ('Do you need permission from the cemetery?', 'Most municipal cemeteries need a permit — we apply for it for you.'),
                                 ('Can we pay in instalments?', 'Yes, over up to six months, with the memorial installed once paid.')]),
        layout='split', kicker='Good to know', intro='Timing, permits and payment.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('quote', 'Plan the unveiling with us.', 'Send the cemetery, the names and your date — we’ll quote within a day.', 'Get a quote', '/quote'),
        layout='photo', kicker='Quote', image=t_wide['src'], imageAlt=t_wide['alt']),
], seo_title='Tombstones and memorials in Polokwane — Khumbulani Memorials', seo_description='Granite headstones and full memorials made in Polokwane and installed at any cemetery in Limpopo, engraved by hand and ready for the unveiling. From R6,500.')


def tm_hero(heading, text, photos, button=('Get a quote', '/quote')):
    return sig(hero('arch', heading, text, button, ('See designs', '/designs'), images=photos, facts=FACTS_T), kicker='Khumbulani Memorials')


t.page('designs', 'Designs', [
    tm_hero('Designs & prices', 'Headstones, full memorials, crosses and plaques.', [t_wide, t_cross]),
    sig(priced(t, 'designs', 'prices', 'Prices', [
        ('Single headstone', 'Granite, 900 mm, with base.', '', 6500, True), ('Double headstone', 'For a couple, 1,500 mm.', '', 11500, True),
        ('Full memorial', 'Headstone, kerbs and slab.', '', 14500, True), ('Child’s memorial', 'Smaller headstone and kerbs.', '', 4500, True),
        ('Granite cross', 'With base.', '', 3500, True), ('Bronze plaque', 'For a memorial wall.', '', 2200, True)]), layout='menu', kicker='Prices'),
])

t.page('granite', 'Granite colours', [
    tm_hero('Granite colours', 'Twelve granites, from Rustenburg black to Africa red.', [t_candles, t_flowers]),
    sig(features('colours', 'Popular granites', [('star', 'Rustenburg black', 'Deep black, polished — gold lettering shines.'), ('heart', 'Africa red', 'Warm red granite from Limpopo.'),
                                                 ('award', 'Impala grey', 'Soft grey, quiet and timeless.')]), layout='numbered', kicker='Granite'),
    text('care', 'Caring for granite', 'Granite needs very little care: wash it with water and a soft brush a few times a year. Never use bleach or acid — they dull the polish and the lettering.'),
])

t.page('lettering', 'Lettering & photos', [
    tm_hero('Lettering & photos', 'Names, dates, verses and portraits in the stone.', [t_carve, t_rough]),
    sig(features('options', 'Options', [('award', 'Engraved lettering', 'Gold, silver or white, in any language.'), ('camera', 'Photo etching', 'A portrait laser-etched into black granite.'),
                                        ('heart', 'Symbols', 'Crosses, doves, hymns and family emblems.')]), layout='numbered', kicker='Lettering'),
])

t.page('unveilings', 'Unveilings', [
    tm_hero('Planning an unveiling', 'We’ll have the memorial ready for the day.', [t_lay, t_candles]),
    steps('plan', 'Before the unveiling', [('Set the date', 'Tell us early — at least 8 weeks.'), ('Approve', 'The lettering drawing.'),
                                           ('Install', 'A week before the unveiling.'), ('The day', 'The memorial covered, ready to reveal.')]),
])

t.page('about', 'About', [
    tm_hero('About Khumbulani', '“Khumbulani” means remember. We’ve made memorials since 1998.', [t_angel, t_tree]),
    statement('story', 'Our story', 'My father was a stonemason who believed a memorial should outlast all of us. We still cut, polish and engrave every stone in our own workshop.',
              signature='Themba Mokoena, owner'),
])

t.page('faqs', 'FAQs', [
    tm_hero('FAQs', 'Timing, permits, granite and payment.', [t_flowers, t_wood]),
    faq('faq', 'Questions', [('How long?', 'Six to eight weeks.'), ('Permits?', 'We apply for you.'), ('Which granite?', 'Twelve colours, local and imported.'),
                             ('Instalments?', 'Over up to six months.'), ('Do you travel?', 'Anywhere in Limpopo.'), ('Guarantee?', '25 years.')]),
])

t.page('quote', 'Quote', [
    quote('Get a quote', 'Tell us about the memorial — we’ll quote within a day.', ['Single headstone', 'Double headstone', 'Full memorial', 'Cross or plaque'],
          questions=[('Cemetery', 'short', [], True), ('Unveiling date', 'date', [], False), ('Photo of the grave (optional)', 'file', [], False)], submit='Get my quote'),
    reach(t, 'quote', 'Visit the showroom', 'See every granite colour.', '12 Industria Street, Polokwane', '074 000 0061'),
], menu=False)
menu_items(t, [('Designs', 'designs'), ('Granite', 'granite'), ('Lettering', 'lettering'), ('Unveilings', 'unveilings'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Quote', 'quote')])
t.write()

if __name__ == '__main__':
    write_slots()
