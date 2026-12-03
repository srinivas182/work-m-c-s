"""Church & NGO — Signature (Sprint 59): community church, charity & NGO, ministry & outreach.

Judged against the ThemeForest church and charity leaders (Faith Connect, Exodus, Brivona, Charitius, Kindheart,
Benevolence): a slider, service times, sermons, events, a giving button, campaign progress bars and volunteer forms.
Their weaknesses for our market: giving built only for card and PayPal (no EFT details, no SnapScan, no section-18A
receipts), sermons that need a paid media plug-in, NGOs that show stock photos of somebody else's beneficiaries and
counters with no source. Three looks, each its own:
  · a community church in midnight and gold, an arched window and the choir in morning light (Elegant type);
  · an NGO in river blue and sunrise orange, one sentence as large as the screen allows (Editorial type);
  · a youth ministry in magenta and electric yellow on black, the worship night across the screen (Athletic type).
Example content (figures, reviews, team, banking, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Community church — Signature arch ─────────────────────────
t = T('church-ngo', 'church-community', 'Community church', 1,
      'Signature arch: a community church — the choir in morning light under an arch, service times, “new here?”, '
      'ministries for every age, sermons, giving by EFT and card, and prayer requests.',
      '#1E1B4B', '#D4A017', 'elegant', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A family of believers in Soshanguve — Sunday services at 08:00 and 10:30, home groups across the township, and a welcome for everyone.'
t.button = ('Plan your visit', '/visit')
t.sample('Grace Fellowship Church', 'Soshanguve')
t.footer_contact = dict(address='Block H, 1 Church Street, Soshanguve', phone='012 000 0059', whatsapp='079 000 0059',
                        email='office@gracefellowship.org.za', hours='Sundays 08:00 & 10:30\nOffice Tue–Fri 09:00–15:00')
g_choir = t.img('choir', 'The choir singing in morning light', 'The choir (landscape)', 'black gospel choir church light', 'music')
g_sing = t.img('sing', 'Choir members singing with joy', 'Worship (landscape)', 'black choir singing joy', 'music')
g_aisle = t.img('aisle', 'The choir walking down the aisle', 'The aisle (portrait)', 'choir walking church aisle', 'church')
g_light = t.img('light', 'Sunlight through the church windows', 'Morning light (portrait)', 'church window sunlight', 'sun')
g_nave = t.img('nave', 'The church from the back, the choir at the front', 'The church (landscape)', 'church interior choir front', 'church')
g_dance = t.img('dance', 'The choir dancing as they sing', 'Celebration (landscape)', 'choir dancing church', 'music')
g_window = t.img('window', 'Light streaming through a tall window', 'The windows (portrait)', 'church tall window light', 'sun')
g_altar = t.img('altar', 'The quiet church before a service', 'Before the service (landscape)', 'empty church altar', 'church')
g_group = t.img('group', 'The choir together under the rose window', 'The choir (portrait)', 'choir rose window church', 'users')
g_clap = t.img('clap', 'Clapping and singing together', 'Praise (portrait)', 'choir clapping singing', 'music')
g_youth = t.img('youth', 'The youth choir smiling after the service', 'Youth (portrait)', 'young choir smiling church', 'smile')
g_steps = t.img('steps', 'The choir stepping out in song', 'Joy (portrait)', 'choir dancing steps church', 'heart')
g_pray = t.img('pray', 'A man praying with his eyes closed', 'Prayer (portrait)', 'black man praying', 'hand-heart')
g_young = t.img('young', 'A young member of the congregation', 'Young adults (portrait)', 'young black man portrait wall', 'user')

TIMES = ('Sundays 08:00 & 10:30', 'Kids church at 10:30', 'Wednesday prayer 18:30')
t.page('home', 'Home', [
    sig(hero('arch', 'You belong here.', 'A family of believers in Soshanguve — come as you are, sing with us, and find people who’ll pray for you by name.',
             ('Plan your visit', '/visit'), ('Watch a sermon', '/sermons'), [g_choir, g_light], facts=TIMES),
        kicker='Community church · Soshanguve'),
    statement('welcome', 'Welcome', '“Come to me, all you who are weary and burdened, and I will give you rest.” Whatever brings you here — joy, grief, questions or curiosity — there’s a seat for you.',
              signature='Matthew 11:28'),
    sig(features('times', 'Join us', [('calendar', 'Sunday services', '08:00 (English) and 10:30 (Setswana and English), with tea after both.'),
                                      ('smile', 'Kids church', 'Ages 3 to 12, during the 10:30 service — safe, fun and Bible-based.'),
                                      ('heart', 'Wednesday prayer', '18:30 in the hall, and on WhatsApp for those who can’t come.')]), layout='numbered', kicker='Service times'),
    cards(t, 'home', 'ministries', 'Ministries', 'A place for everyone', [
        ('Children', 'Sunday school and holiday clubs.', g_youth, 0, '/ministries'),
        ('Youth', 'Friday nights for teens and young adults.', g_young, 0, '/ministries'),
        ('Home groups', 'Twelve groups across Soshanguve.', g_group, 0, '/ministries'),
    ]),
    sig(image_text('new', 'New here?', 'Someone at the door will welcome you, show you where the children go and find you a seat. There’s no dress code and nothing you need to know. Stay for tea afterwards and meet the pastor.', g_aisle, side='left',
                   button=('Plan your visit', '/visit')),
        layout='overlap', kicker='Your first Sunday', image2=g_altar['src'], image2Alt=g_altar['alt']),
    stats('numbers', 'Our church family', [('1987', 'founded'), ('650', 'people on a Sunday'), ('12', 'home groups'), ('3,000', 'meals served each year')]),
    sig(gallery('sundays', 'Sundays at Grace', [g_sing, g_dance, g_nave, g_clap, g_steps, g_window]), layout='editorial', kicker='Worship', linkLabel='Sermons', linkHref='/sermons'),
    sig(said(t, 'home', 'Our people say', [('I came after my mother passed. Three years later, this is my family.', 'Lerato M.', 'Member since 2023', 5),
                                           ('My children can’t wait for kids church on Sundays.', 'Thabo & Ntombi', 'Parents', 5),
                                           ('The home group prayed with me through my job loss — and helped me find work.', 'Sipho K.', 'Home group member', 5)]), layout='band', kicker='Stories'),
    sig(faq('faq', 'Questions', [('What should I wear?', 'Whatever you’re comfortable in — some dress up, many don’t.'),
                                 ('Is there parking?', 'Yes, behind the church, with marshals on Sundays.'),
                                 ('Which language are services in?', '08:00 is in English; 10:30 is in Setswana and English.')]),
        layout='split', kicker='Good to know', intro='Dress, parking and language.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('visit', 'We’d love to meet you this Sunday.', 'Tell us you’re coming and someone will look out for you.', 'Plan your visit', '/visit'),
        layout='photo', kicker='Visit', image=g_nave['src'], imageAlt=g_nave['alt']),
], seo_title='Church in Soshanguve — Grace Fellowship Church', seo_description='A welcoming community church in Soshanguve: Sunday services at 08:00 and 10:30, kids church, youth, home groups and prayer. Plan your first visit.')


def gc_hero(heading, text, photos, button=('Plan your visit', '/visit')):
    return sig(hero('arch', heading, text, button, ('Watch a sermon', '/sermons'), images=photos, facts=TIMES), kicker='Grace Fellowship Church')


t.page('about', 'About us', [
    gc_hero('About us', 'A church in Soshanguve since 1987.', [g_group, g_window]),
    statement('story', 'Our story', 'We started as eight families meeting in a classroom. Today we’re 650 people from every part of Soshanguve — still a family, still meeting to worship, learn and serve our neighbours.',
              signature='Pastor Daniel Mokoena'),
    sig(features('believe', 'What we believe', [('heart', 'Grace', 'God’s love is a gift, not a reward.'), ('users', 'Family', 'No one should walk alone.'),
                                                ('hand', 'Service', 'Faith shows in how we treat our neighbours.')]), layout='numbered', kicker='Beliefs'),
])

t.page('ministries', 'Ministries', [
    gc_hero('Ministries', 'For children, youth, families and seniors.', [g_youth, g_clap]),
    sig(features('ages', 'For every age', [('smile', 'Children', 'Sunday school, holiday clubs and a children’s choir.'), ('star', 'Youth', 'Friday nights, camps and mentoring.'),
                                           ('users', 'Home groups', 'Twelve groups meeting in homes during the week.')]), layout='numbered', kicker='Ministries'),
    sig(features('serve', 'Serving our community', [('heart', 'Soup kitchen', 'Every Saturday at 12:00 in the hall.'), ('home', 'Visits', 'To the sick, the elderly and new mothers.'),
                                                     ('award', 'Bursaries', 'For learners from our community going to college.')]), layout='numbered', kicker='Outreach'),
])

t.page('sermons', 'Sermons', [
    gc_hero('Sermons', 'Watch or listen to Sunday’s message.', [g_sing, g_light]),
    text('series', 'This month: “Hope for tired people”', 'A four-week series through the Psalms of lament — for anyone carrying grief, worry or exhaustion. Each sermon is online by Monday morning, with questions for home groups.'),
    gallery('moments', 'Moments from Sundays', [g_dance, g_steps, g_nave, g_clap]),
])

t.page('events', 'Events', [
    gc_hero('Events', 'What’s happening at Grace this month.', [g_dance, g_altar]),
    steps('month', 'Coming up', [('Sat 7th', 'Men’s breakfast, 07:30.'), ('Sun 15th', 'Baptism Sunday, both services.'),
                                 ('Fri 20th', 'Youth worship night, 18:30.'), ('Sat 28th', 'Community clean-up, 08:00.')]),
])

t.page('give', 'Give', [
    gc_hero('Give', 'Your giving feeds families, funds bursaries and keeps our doors open.', [g_window, g_pray]),
    sig(features('ways', 'Ways to give', [('wallet', 'EFT', 'Use your name as the reference.'), ('phone', 'SnapScan', 'Scan the code at the door or on Sunday’s slides.'),
                                          ('check', 'Tax receipts', 'Section 18A receipts for gifts to our community fund.')]), layout='numbered', kicker='Giving'),
    text('bank', 'Banking details', 'Grace Fellowship Church · FNB · Cheque account · details on request from the office, so they can’t be copied by scammers. We will never ask you to pay into a personal account.'),
])

t.page('prayer', 'Prayer', [
    gc_hero('Ask for prayer', 'Our prayer team prays for every request within 24 hours.', [g_pray, g_window]),
    quote('Send a prayer request', 'Only our prayer team sees this. Tell us as much or as little as you like.', ['Health', 'Family', 'Work', 'Grief', 'Thanksgiving', 'Other'],
          questions=[('Would you like someone to call you?', 'yesno', [], False)], details='How can we pray for you?', submit='Send my request'),
])

t.page('faqs', 'FAQs', [
    gc_hero('FAQs', 'Visiting, children, language and giving.', [g_aisle, g_light]),
    faq('faq', 'Questions', [('What should I wear?', 'Whatever is comfortable.'), ('Where do children go?', 'Kids church during the 10:30 service.'),
                             ('Which language?', 'English at 08:00; Setswana and English at 10:30.'), ('Can I get married here?', 'Yes — talk to the office about pre-marriage classes.'),
                             ('Do I have to give?', 'No. Giving is between you and God.'), ('Is there parking?', 'Yes, behind the church.')]),
])

t.page('visit', 'Plan your visit', [
    quote('Plan your visit', 'Tell us you’re coming — someone will meet you at the door.', ['08:00 service', '10:30 service', 'Wednesday prayer'],
          questions=[('How many in your group?', 'short', [], False), ('Children coming (ages)?', 'short', [], False)], details='Anything we should know?', submit='I’m coming'),
    reach(t, 'visit', 'Find us', 'Opposite the Block H taxi rank.', 'Block H, 1 Church Street, Soshanguve', '079 000 0059'),
    directions('Find us', 'Opposite the Block H taxi rank.'),
], menu=False)
menu_items(t, [('About', 'about'), ('Ministries', 'ministries'), ('Sermons', 'sermons'), ('Events', 'events'), ('Prayer', 'prayer'), ('Give', 'give')])
footer_links(t, [('FAQs', 'faqs'), ('Plan your visit', 'visit')])
t.write()

# ───────────────────────── Charity & NGO — Signature manifesto ─────────────────────────
t = T('church-ngo', 'ngo-impact', 'Charity & NGO', 2,
      'Signature manifesto: a charity — one sentence as large as the screen allows, programmes, impact with sources, '
      'stories, partners, volunteering and giving with tax receipts.',
      '#0C4A6E', '#F97316', 'editorial', 'square')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Bright Waters Foundation keeps children in the water communities of Makoko and Otodo-Gbame learning, fed and safe — registered charity, audited every year.'
t.button = ('Donate', '/donate')
t.sample('Bright Waters Foundation', 'Lagos')
t.footer_contact = dict(address='14 Herbert Macaulay Way, Yaba, Lagos', phone='+234 800 000 0059', whatsapp='+234 800 000 0059',
                        email='hello@brightwaters.org', hours='Mon–Fri 09:00–17:00')
n_line = t.img('line', 'Children in school uniform lining up for class', 'Our learners (landscape)', 'african school children uniform line', 'school')
n_crowd = t.img('crowd', 'A crowd of children at the school door', 'At school (portrait)', 'african children uniform crowd', 'users')
n_girls = t.img('girls', 'Two girls smiling in their uniforms', 'Smiles (landscape)', 'african schoolgirls smiling', 'smile')
n_boat = t.img('boat', 'Children at the water’s edge by a canoe', 'Water community (landscape)', 'children canoe stilt village', 'waves')
n_fence = t.img('fence', 'Children looking over a wooden fence', 'Curious minds (landscape)', 'african children wooden fence', 'eye')
n_stilts = t.img('stilts', 'Homes on stilts above the lagoon', 'The community (landscape)', 'stilt houses lagoon canoe', 'home')
n_snacks = t.img('snacks', 'Children holding their lunch packs', 'School meals (landscape)', 'african children holding snacks', 'apple')
n_smile = t.img('smile', 'A boy laughing through a window', 'Joy (landscape)', 'african boy laughing window', 'smile')
n_stairs = t.img('stairs', 'Children on the stairs of their school', 'Our school (landscape)', 'african children stairs wooden', 'school')
n_health = t.img('health', 'Girls holding signs for a health campaign', 'Girls’ health (landscape)', 'african schoolgirls campaign signs', 'heart-pulse')
n_group = t.img('group', 'A group of girls in uniform at a campaign day', 'Campaign day (portrait)', 'african schoolgirls group outdoors', 'users')
n_class = t.img('class', 'Learners in class holding health signs', 'In class (landscape)', 'african students classroom signs', 'school')
n_farm = t.img('farm', 'Two women harvesting in a garden', 'Food gardens (landscape)', 'women harvesting garden', 'leaf')

t.page('home', 'Home', [
    sig(hero('manifesto', 'Every child on the water deserves a way to school.', 'In the floating communities of Lagos lagoon, we run canoe school-runs, school meals and girls’ health clubs — so children can learn, eat and stay in school.',
             ('Donate', '/donate'), ('Our programmes', '/programmes'), [n_line], facts=('Registered charity', 'Audited every year', '92% of gifts to programmes')),
        kicker='Bright Waters Foundation · Lagos'),
    stats('impact', 'Last year', [('1,240', 'children taken to school by canoe every day'), ('186,000', 'school meals served'), ('640', 'girls in health clubs'), ('92%', 'of every gift spent on programmes')],
          note='Figures from our audited 2025 annual report.'),
    cards(t, 'home', 'programmes', 'What we do', 'Three programmes, one goal', [
        ('Canoe school-run', 'Safe boats and life jackets, morning and afternoon.', n_boat, 0, '/programmes'),
        ('School meals', 'A hot lunch for every learner, every school day.', n_snacks, 0, '/programmes'),
        ('Girls’ health clubs', 'Pads, health education and mentors.', n_health, 0, '/programmes'),
    ]),
    sig(image_text('story', 'Aisha’s story', 'Aisha used to miss a week of school every month. Since joining a girls’ health club she hasn’t missed a day — and this year she was elected class captain. Her mother now volunteers on the meals team.', n_girls, side='right',
                   button=('More stories', '/stories')),
        layout='overlap', kicker='Stories', image2=n_group['src'], image2Alt=n_group['alt']),
    sig(offers(t, 'home', 'give', 'Give', [
        ('₦5,000 a month', ['A term of school meals for one child', 'A thank-you update each term'], 0, False, 'Give monthly', '/donate'),
        ('₦15,000 a month', ['A canoe seat and life jacket for a year', 'Photos from the school-run'], 0, True, 'Give monthly', '/donate'),
        ('Once-off gift', ['Any amount, any time', 'A receipt for your records'], 0, False, 'Give once', '/donate')])),
    sig(features('trust', 'Where your money goes', [('check', 'Audited', 'Independent audit every year, published in full.'), ('eye', 'Transparent', 'Programme costs and salaries on our website.'),
                                                    ('users', 'Led locally', 'Our staff and volunteers live in the communities we serve.')]), layout='numbered', kicker='Trust'),
    sig(gallery('field', 'In the field', [n_crowd, n_fence, n_stilts, n_smile, n_stairs, n_class]), layout='strip', kicker='Photos'),
    sig(said(t, 'home', 'Partners say', [('Bright Waters reports on every naira and every child. That’s why we keep funding them.', 'Programme officer', 'Corporate foundation partner', 5),
                                         ('Volunteering on the canoe run changed how I see my city.', 'Tolu A.', 'Volunteer, 2024', 5),
                                         ('My son goes to school every day now. Before, it depended on the tide.', 'Mrs Ayo', 'Parent, Makoko', 5)]), layout='spotlight', kicker='Voices'),
    sig(faq('faq', 'Questions', [('Are you a registered charity?', 'Yes — registered with the Corporate Affairs Commission as an incorporated trustee, with audited accounts each year.'),
                                 ('Can I visit a programme?', 'Yes, on our monthly partner visits — with safeguarding rules for photos.'),
                                 ('Can my company partner with you?', 'Yes — sponsor a canoe, a school’s meals or a health club.')]),
        layout='split', kicker='Good to know', intro='Registration, visits and partnerships.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('donate', 'Keep a child in school this year.', '₦15,000 a month gives a child a safe seat to school.', 'Donate', '/donate'),
        layout='photo', kicker='Give', image=n_stairs['src'], imageAlt=n_stairs['alt']),
], seo_title='Children’s education charity in Lagos — Bright Waters Foundation', seo_description='Bright Waters Foundation runs canoe school-runs, school meals and girls’ health clubs for children in the water communities of Lagos. Audited, local and transparent.')


def ng_hero(heading, text, photo, button=('Donate', '/donate')):
    return sig(hero('manifesto', heading, text, button, ('Our programmes', '/programmes'), images=[photo], facts=('Registered charity', 'Audited every year', '92% of gifts to programmes')),
               kicker='Bright Waters Foundation')


t.page('programmes', 'Programmes', [
    ng_hero('What we do, and why it works.', 'Transport, food and health — the three things that keep children out of school.', n_boat),
    sig(features('progs', 'Programmes', [('truck', 'Canoe school-run', 'Twelve boats, trained boatmen and life jackets for every child.'), ('heart', 'School meals', 'A hot lunch cooked by mothers from the community.'),
                                         ('shield', 'Girls’ health clubs', 'Pads, health lessons and a mentor for every girl.')]), layout='numbered', kicker='Programmes'),
    text('how', 'How we choose', 'Every programme starts with the community: we ask parents and teachers what keeps children at home, test a small fix for a term, measure attendance, and only grow what works.'),
])

t.page('impact', 'Impact', [
    ng_hero('Counting what matters.', 'Attendance, meals and girls in school — measured every term.', n_class),
    stats('numbers', '2025 results', [('91%', 'average school attendance (up from 62%)'), ('186,000', 'meals'), ('640', 'girls in health clubs'), ('0', 'boating accidents')],
          note='From our audited 2025 annual report; attendance from school registers.'),
    text('report', 'Annual reports', 'Our audited financial statements and annual reports for the last five years are available on request — including salaries, overheads and every programme’s cost per child.'),
])

t.page('stories', 'Stories', [
    ng_hero('Stories from the water.', 'Children, parents and volunteers in their own words.', n_girls),
    gallery('faces', 'Faces of Bright Waters', [n_girls, n_smile, n_crowd, n_snacks, n_fence, n_group]),
    text('consent', 'About our photos', 'Every photo is taken with the consent of parents or guardians, and we never share a child’s full name or exact home.'),
])

t.page('volunteer', 'Volunteer', [
    ng_hero('Give your time.', 'Canoe-run escorts, meal days and mentors for our girls’ clubs.', n_stairs, ('Volunteer with us', '/volunteer')),
    quote('Volunteer with us', 'Tell us how you’d like to help — we run an induction every month.', ['Canoe school-run', 'Meal days', 'Girls’ mentoring', 'Skills (accounting, IT, design)'],
          questions=[('Days you’re free', 'short', [], False), ('Do you have a police clearance?', 'yesno', [], False)], submit='Sign me up'),
])

t.page('partners', 'Partners', [
    ng_hero('Partner with us.', 'Companies, foundations and churches who make it possible.', n_stilts, ('Talk to us', '/donate')),
    sig(features('ways', 'Ways to partner', [('truck', 'Sponsor a canoe', 'Boat, boatman and life jackets for a year.'), ('heart', 'Feed a school', 'A term of meals for 200 learners.'),
                                             ('users', 'Staff volunteering', 'A team day on the canoe run or meals.')]), layout='numbered', kicker='Partners'),
])

t.page('about', 'About', [
    ng_hero('Started by neighbours.', 'Founded in 2014 by teachers from Makoko.', n_fence),
    statement('story', 'Our story', 'We were teachers who watched children miss school every time the water was high. So we borrowed two canoes. Ten years later we have twelve boats, three programmes and a community that runs them with us.',
              signature='Adaeze Okafor, founder'),
    accreditations('Registered', [('CAC', 'Incorporated trustees'), ('Audit', 'Independent audit every year'), ('Safeguarding', 'Policy and training for all staff and volunteers')]),
])

t.page('faqs', 'FAQs', [
    ng_hero('Questions donors ask.', 'Registration, audits, visits and giving.', n_smile),
    faq('faq', 'Questions', [('Are you registered?', 'Yes, with the CAC.'), ('Are you audited?', 'Every year, independently.'), ('How much reaches programmes?', '92%.'),
                             ('Can I give from abroad?', 'Yes, by card or bank transfer.'), ('Can I visit?', 'On monthly partner visits.'), ('Can I stop a monthly gift?', 'Any time.')]),
])

t.page('donate', 'Donate', [
    quote('Give to Bright Waters', 'Tell us how you’d like to give — we’ll send the details and a receipt.', ['Monthly gift', 'Once-off gift', 'Company partnership', 'Gift in memory of someone'],
          questions=[('Amount (optional)', 'short', [], False), ('Would you like a receipt?', 'yesno', [], False)], details='A message for the team?', submit='Send'),
    reach(t, 'donate', 'Talk to us', 'Partnerships and large gifts.', '14 Herbert Macaulay Way, Yaba, Lagos', '+234 800 000 0059'),
], menu=False)
menu_items(t, [('Programmes', 'programmes'), ('Impact', 'impact'), ('Stories', 'stories'), ('Volunteer', 'volunteer'), ('Partners', 'partners'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Donate', 'donate')])
t.write()

# ───────────────────────── Ministry & outreach — Signature feast ─────────────────────────
t = T('church-ngo', 'ministry-outreach', 'Ministry & outreach', 3,
      'Signature feast: a youth ministry — the worship night across the screen with “join us for…” chips, events, '
      'outreach, media, a team and ways to get involved.',
      '#BE185D', '#FDE047', 'athletic', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Ignite is a youth ministry in Durban — Friday worship nights, street outreach on Saturdays and a family for young people who are figuring life out.'
t.button = ('Get involved', '/get-involved')
t.sample('Ignite Youth Ministry', 'Durban')
t.footer_contact = dict(address='The Warehouse, 21 Florence Nzama Street, Durban', phone='031 000 0059', whatsapp='079 100 0059',
                        email='hello@ignitedbn.org', hours='Friday worship 18:30\nSaturday outreach 09:00')
m_hands = t.img('hands', 'Hands raised at a worship night', 'Worship night (landscape)', 'worship hands raised concert', 'flame')
m_stage = t.img('stage', 'The worship band on stage under coloured lights', 'The stage (landscape)', 'worship stage lights crowd', 'music')
m_lights = t.img('lights', 'The crowd under blue and gold lights', 'The crowd (landscape)', 'concert crowd lights hands', 'sparkles')
m_arms = t.img('arms', 'Arms raised in worship', 'Worship (landscape)', 'worship arms raised', 'heart')
m_glow = t.img('glow', 'A worshipper in the glow of the stage', 'Worship (landscape)', 'worship night glow', 'flame')
m_seats = t.img('seats', 'Young people filling the hall', 'The hall (landscape)', 'church hall crowd stage screen', 'users')
m_pray = t.img('pray', 'A young man praying with hands together', 'Prayer (portrait)', 'black man praying hands', 'hand-heart')
m_give = t.img('give', 'A volunteer giving a child a food pack', 'Outreach (landscape)', 'volunteer child food pack africa', 'gift')
m_team = t.img('team', 'Outreach volunteers in high-vis vests', 'The team (landscape)', 'volunteers masks vests africa', 'users')
m_boxes = t.img('boxes', 'Delivering boxes by canoe', 'Deliveries (landscape)', 'boy canoe boxes', 'truck')
m_kids = t.img('kids', 'A volunteer with children and water packs', 'With children (landscape)', 'volunteer children water africa', 'droplets')
m_help = t.img('help', 'A volunteer helping a child from a canoe', 'Helping hands (landscape)', 'man helping child canoe', 'hand')
m_shirt = t.img('shirt', 'A volunteer with a group of children', 'Volunteers (landscape)', 'volunteer shirt children africa', 'heart')
m_dock = t.img('dock', 'A volunteer resting on the boardwalk', 'After outreach (landscape)', 'man sitting boardwalk', 'sun')

JOIN = ('Friday worship', 'Saturday outreach', 'Small groups')
t.page('home', 'Home', [
    sig(hero('feast', 'Ignite', 'A youth ministry for Durban — loud Friday worship nights, Saturday outreach on the streets and a family for young people figuring life out.',
             ('Get involved', '/get-involved'), ('This month', '/events'), [m_hands, m_glow, m_arms], facts=JOIN),
        kicker='Youth ministry · Durban', factsLabel='Join us for…'),
    marquee('words', ['Worship', 'Outreach', 'Family', 'Hope', 'Purpose', 'Prayer', 'Durban']),
    sig(features('rhythm', 'Every week', [('star', 'Friday worship', '18:30 at The Warehouse — music, a message and pizza.'),
                                          ('heart', 'Saturday outreach', '09:00 — food packs, prayer and soccer in the CBD.'),
                                          ('users', 'Small groups', 'Midweek, in homes and on campuses.')]), layout='numbered', kicker='Rhythm'),
    cards(t, 'home', 'ways', 'Get involved', 'There’s a place for you', [
        ('Worship team', 'Musicians, singers, sound and lights.', m_stage, 0, '/get-involved'),
        ('Outreach team', 'Saturday mornings on the streets.', m_team, 0, '/outreach'),
        ('Media team', 'Photos, video and socials.', m_lights, 0, '/media'),
    ]),
    sig(image_text('outreach', 'Faith that goes out the door', 'Every Saturday our outreach team hands out 300 food packs, prays with anyone who asks and runs a soccer game for street kids. Many of our leaders first came to Ignite because someone met them there.', m_give, side='left',
                   button=('Outreach', '/outreach')),
        layout='overlap', kicker='Outreach', image2=m_kids['src'], image2Alt=m_kids['alt']),
    stats('numbers', 'This year', [('400+', 'young people on a Friday'), ('300', 'food packs every Saturday'), ('48', 'volunteers'), ('22', 'small groups')]),
    sig(gallery('nights', 'Friday nights', [m_stage, m_lights, m_seats, m_arms, m_glow, m_hands]), layout='editorial', kicker='Worship nights', linkLabel='Watch', linkHref='/media'),
    sig(said(t, 'home', 'Young people say', [('I walked in alone on a Friday. Now I lead a small group.', 'Sbu N.', '22, Umlazi', 5),
                                             ('Outreach on Saturdays gave me a reason to get up.', 'Ayanda M.', '19, Chatsworth', 5),
                                             ('This is the first place I felt I could ask hard questions about God.', 'Priya R.', '24, Berea', 5)]), layout='spotlight', kicker='Stories'),
    sig(faq('faq', 'Questions', [('How old do I have to be?', 'Ignite is for ages 16 to 30; our Spark nights are for 12 to 15.'),
                                 ('Do I need to belong to a church?', 'No — come as you are. We’ll help you find a church home if you want one.'),
                                 ('Is there transport?', 'Our minibus does a pick-up loop from the taxi rank at 18:00 on Fridays.')]),
        layout='split', kicker='Good to know', intro='Ages, church and transport.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('join', 'This Friday, 18:30. Bring a friend.', 'The Warehouse, 21 Florence Nzama Street.', 'Get involved', '/get-involved'),
        layout='photo', kicker='Friday', image=m_seats['src'], imageAlt=m_seats['alt']),
], seo_title='Youth ministry in Durban — Ignite', seo_description='Ignite is a youth ministry in Durban: Friday worship nights, Saturday street outreach, small groups and a family for young people aged 16 to 30.')


def mi_hero(heading, text, photos, button=('Get involved', '/get-involved')):
    return sig(hero('feast', heading, text, button, ('This month', '/events'), images=photos, facts=JOIN), kicker='Ignite Youth Ministry', factsLabel='Join us for…')


t.page('events', 'Events', [
    mi_hero('This month', 'Worship nights, outreach and a camp.', [m_lights, m_stage, m_seats]),
    steps('dates', 'Coming up', [('Fri 6th', 'Worship night — guest band.'), ('Sat 14th', 'Outreach & soccer day.'),
                                 ('Fri 20th', 'Night of prayer.'), ('27–29th', 'Ignite camp, Drakensberg.')]),
])

t.page('outreach', 'Outreach', [
    mi_hero('Outreach', 'Food packs, prayer and soccer — every Saturday.', [m_give, m_help, m_boxes]),
    sig(features('what', 'What we do', [('gift', 'Food packs', '300 every Saturday, packed on Friday night.'), ('heart', 'Prayer', 'For anyone who asks.'),
                                        ('star', 'Soccer', 'A game for street kids, and a meal after.')]), layout='numbered', kicker='Outreach'),
    gallery('saturday', 'Saturdays', [m_give, m_team, m_kids, m_help, m_shirt, m_dock]),
])

t.page('media', 'Media', [
    mi_hero('Watch & listen', 'Friday messages and worship sets.', [m_glow, m_arms, m_hands]),
    text('messages', 'Messages', 'Every Friday message is online by Sunday — on our YouTube channel and as a podcast. This month’s series is “Unashamed”, through the book of Romans.'),
])

t.page('team', 'Team', [
    mi_hero('The team', 'Leaders who were once the new kid on a Friday.', [m_pray, m_team, m_shirt]),
    sig(crew(t, 'team', 'Leaders', 'Volunteers and two full-time staff.', [
        ('Pastor Lwazi Dube', 'Youth pastor', 'Started Ignite in 2016 with twelve teenagers.', 'pray'), ('Nomvula Khumalo', 'Outreach lead', 'Runs Saturday mornings.', 'team'),
        ('Kevin Naidoo', 'Worship leader', 'Guitar, vocals and very loud drums.', 'stage')]), layout='portraits', kicker='People'),
])

t.page('give', 'Give', [
    mi_hero('Give', 'Food packs, camp bursaries and a minibus that keeps running.', [m_kids, m_give, m_boxes]),
    sig(features('ways', 'Ways to give', [('wallet', 'EFT', 'Use “Ignite” and your name as the reference.'), ('phone', 'SnapScan', 'On the screen every Friday.'),
                                          ('gift', 'Food packs', 'Drop off tinned food on Fridays.')]), layout='numbered', kicker='Giving'),
])

t.page('faqs', 'FAQs', [
    mi_hero('FAQs', 'Ages, transport, safety and parents.', [m_seats, m_lights, m_stage]),
    faq('faq', 'Questions', [('What ages?', '16 to 30; Spark for 12 to 15.'), ('Is it safe?', 'Yes — trained leaders, security and a sign-out for under-18s.'),
                             ('Can parents visit?', 'Any Friday.'), ('Is there transport?', 'A pick-up loop at 18:00.'), ('Does it cost anything?', 'No.'), ('Do I need to be a Christian?', 'No.')]),
])

t.page('get-involved', 'Get involved', [
    quote('Get involved', 'Tell us where you’d like to start — we’ll WhatsApp you before Friday.', ['Friday worship', 'Saturday outreach', 'Small groups', 'Worship team', 'Media team'],
          questions=[('Your age', 'short', [], False), ('Suburb', 'short', [], False)], details='Anything you’d like us to know?', submit='Count me in'),
    reach(t, 'get-involved', 'Find us', 'Fridays at 18:30.', 'The Warehouse, 21 Florence Nzama Street, Durban', '079 100 0059'),
], menu=False)
menu_items(t, [('Events', 'events'), ('Outreach', 'outreach'), ('Media', 'media'), ('Team', 'team'), ('Give', 'give')])
footer_links(t, [('FAQs', 'faqs'), ('Get involved', 'get-involved')])
t.write()

if __name__ == '__main__':
    write_slots()
