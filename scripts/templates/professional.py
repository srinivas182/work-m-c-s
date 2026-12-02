"""Professional services — Signature (Sprint 52): advisory practice, agency, consultant & coach.

Judged against the leading consultancy and agency themes (ThemeForest's Consulting, Finance Pro and Avada business demos;
Awwwards-style studio sites; and the personal-brand coach sites built on Kajabi and Squarespace). Three looks, each its
own: an advisory practice in deep spruce and brass opening on an arched photo (Apothecary type, the Luxury ground); a
creative agency in black and electric coral whose opening is a single huge statement with a round team photo (Market
type, the Dark look); and a leadership coach in lilac and plum with a tall portrait and results beside it (Couture
type, modern minimal).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Advisory practice — Signature arch ─────────────────────────
t = T('professional-services', 'professional-advisory', 'Advisory practice', 1,
      'Signature arch: a financial advisory practice — an arched photo and a calm promise, planning services, how the '
      'first meeting works, fees explained, the advisers, and a meeting to book.',
      '#1F3A3D', '#C8A96A', 'apothecary', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Independent financial planning for families and business owners in Sandton — retirement, investments, cover and estate planning.'
t.button = ('Book a first meeting', '/booking')
t.sample('Mosaic Wealth Advisers', 'Sandton')
t.footer_contact = dict(address='3rd Floor, 15 Alice Lane, Sandton', phone='011 000 0037', whatsapp='071 000 0037',
                        email='hello@mosaicwealth.co.za', hours='Mon–Fri 08:00–17:00')
hero_img = t.img('hero', 'Our adviser on the phone in her office', 'An adviser at her desk (portrait)', 'african woman office phone call', 'briefcase')
review = t.img('review', 'Reviewing a plan at the desk', 'Planning at the desk (portrait)', 'businesswoman paperwork desk', 'briefcase')
laptop = t.img('laptop', 'An adviser working at her laptop', 'At work (landscape)', 'african woman laptop office', 'briefcase')
glasses = t.img('glasses', 'Our senior adviser smiling in her office', 'A senior adviser (portrait)', 'woman eyeglasses smiling office', 'user')
files = t.img('files', 'An adviser holding a client file', 'Client files (portrait)', 'woman holding documents office', 'briefcase')
manager = t.img('manager', 'Our practice manager with papers in hand', 'The practice manager (portrait)', 'african woman manager papers', 'user')
tablet = t.img('tablet', 'Showing a client their plan on a tablet', 'A plan on a tablet (portrait)', 'woman tablet office', 'briefcase')
charts = t.img('charts', 'Working through charts and projections', 'Projections (landscape)', 'african businesswoman charts planning', 'briefcase')
walk = t.img('walk', 'Two advisers talking in the corridor', 'The team (portrait)', 'professionals corporate attire office', 'users')
meeting = t.img('meeting', 'A planning meeting with a client', 'A client meeting (landscape)', 'two men business meeting office', 'users')
couple = t.img('couple', 'An adviser talking through options with a client', 'A client conversation (landscape)', 'african man woman professional discussion', 'users')
colleagues = t.img('colleagues', 'Two colleagues discussing a client’s plan', 'Working together (landscape)', 'colleagues business discussion office', 'users')

t.page('home', 'Home', [
    sig(hero('arch', 'Clear advice. A plan you can live with.', 'Independent financial planning for families and business owners — retirement, investments, cover and estate planning, explained in plain language and reviewed every year.',
             ('Book a first meeting', '/booking'), ('How we work', '/process'), [hero_img, review], facts=('Independent — no product quotas', 'CFP® professionals', 'First meeting free')),
        kicker='Financial planning · Sandton'),
    statement('promise', 'Our promise', 'We’re paid for advice, not for selling products. If the best thing for you is to change nothing, that’s what we’ll tell you.',
              link=('How we’re paid', '/fees')),
    cards(t, 'home', 'services', 'Services', 'Planning for every stage', [
        ('Retirement planning', 'How much, by when, and what to do now.', charts, 0, '/retirement'),
        ('Investments', 'Low-cost, diversified and reviewed every year.', laptop, 0, '/investments'),
        ('Cover & estate planning', 'Life, disability, wills and trusts.', couple, 0, '/estate'),
    ]),
    sig(image_text('first', 'Your first meeting is free', 'An hour, in our office or online. We’ll listen to what matters to you, look at what you already have, and tell you honestly whether we can help — with no forms to sign and nothing to buy.', glasses, side='left',
                   button=('Book a first meeting', '/booking')),
        layout='overlap', kicker='Getting started', image2=tablet['src'], image2Alt=tablet['alt']),
    steps('process', 'How we work', [('Listen', 'A free first meeting.'), ('Plan', 'A written plan with clear choices.'),
                                     ('Act', 'We implement what you approve.'), ('Review', 'Every year, and when life changes.')]),
    sig(priced(t, 'home', 'fees', 'Fees, upfront', [
        ('First meeting', 'An hour, no obligation.', '', 0), ('Financial plan', 'Written plan and presentation.', '', 9500),
        ('Ongoing advice', 'Per year, on assets we manage.', '', 0), ('Estate plan & will', 'Drafted and reviewed.', '', 4500)],
        intro='Ongoing advice is 0.75% a year on investments we manage, capped — we’ll show you the rand amount before you agree.'), layout='menu', kicker='Fees', image=files['src'], imageAlt=files['alt']),
    sig(said(t, 'home', 'Clients say', [('For the first time I know exactly when I can retire, and what it will feel like.', 'Lindiwe & Peter', 'Retirement plan', 5),
                                        ('They told us not to move our investments. Honest advice is rare.', 'Rajesh M.', 'Second opinion', 5),
                                        ('After my husband died they made everything simple.', 'Mrs Molefe', 'Estate', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'Your advisers', 'Qualified, independent and here for the long run.', [('Nandi Khumalo', 'CFP®, founder', 'Retirement and business owners.', 'glasses'),
                                                                                               ('Ayanda Mthembu', 'CFP®, adviser', 'Young families and investments.', 'files'),
                                                                                               ('Zola Ndaba', 'Practice manager', 'Your first call, and every call after.', 'manager')]),
        layout='portraits', kicker='Team'),
    sig(faq('faq', 'Questions', [('Are you independent?', 'Yes — we’re not tied to any product provider and have no sales quotas.'),
                                 ('Is my money safe with you?', 'Your investments sit with large regulated platforms in your name, never with us.'),
                                 ('Are you an authorised FSP?', 'Yes — our FSP number is on every page and document.')]),
        layout='split', kicker='Good to know', intro='Independence, safety and regulation.', linkLabel='All questions', linkHref='/faqs'),
], seo_title='Independent financial planner in Sandton — retirement, investments and estate planning', seo_description='Independent, fee-based financial planning by CFP® professionals in Sandton. Retirement, investments, cover and estate planning. First meeting free.')
t.sb('home', 'promise', signature='Nandi Khumalo, CFP®')


def adv_hero(heading, text, photos, button=('Book a first meeting', '/booking')):
    return sig(hero('arch', heading, text, button, images=photos, facts=('Independent — no product quotas', 'CFP® professionals', 'First meeting free')), kicker='Mosaic Wealth Advisers')


t.page('retirement', 'Retirement', [
    adv_hero('Retirement planning', 'How much you need, by when, and what to do now.', [charts, meeting]),
    steps('steps', 'Your retirement plan', [('Where you are', 'Everything you own and owe.'), ('Where you’re going', 'The life you want, in rand.'),
                                            ('The gap', 'What it takes to get there.'), ('The plan', 'Contributions, tax and investments.')]),
    text('two-pot', 'The two-pot system', 'Since 2024, part of your retirement contributions can be withdrawn before retirement. We’ll help you decide whether — and when — that makes sense, without undoing your plan.'),
])

t.page('investments', 'Investments', [
    adv_hero('Investments', 'Low-cost, diversified and reviewed every year.', [laptop, tablet]),
    features('approach', 'Our approach', [('wallet', 'Low cost', 'Index funds where they make sense.'), ('shield', 'Diversified', 'Across South Africa and the world.'),
                                          ('calendar', 'Reviewed', 'Every year, and when markets move.'), ('check', 'Tax-efficient', 'TFSAs, RAs and endowments used well.')]),
    text('platforms', 'Where your money sits', 'Your investments are held in your name on large, regulated investment platforms. We give advice and manage the portfolio; we never hold your money.'),
])

t.page('estate', 'Cover & estate', [
    adv_hero('Cover & estate planning', 'Life, disability and illness cover, wills and trusts — so your family is looked after.', [couple, colleagues]),
    features('estate', 'What we plan', [('shield', 'Life cover', 'The right amount, not the most.'), ('heart', 'Disability & illness', 'Income protection that pays.'),
                                        ('pin', 'Wills', 'Drafted and kept safe.'), ('users', 'Trusts', 'Where they genuinely help.')]),
])

t.page('fees', 'Fees', [
    adv_hero('How we’re paid', 'Fees you can see, agreed before we start.', [files, review]),
    priced(t, 'fees', 'fees', 'Our fees', [('First meeting', 'No obligation.', '', 0), ('Financial plan', 'Once-off.', '', 9500), ('Estate plan & will', 'Once-off.', '', 4500),
                                           ('Ongoing advice', '0.75% a year on assets we manage, capped at R45,000.', '', 0)]),
    text('commission', 'What about commission?', 'Where a product pays commission — usually life cover — we tell you the amount upfront, and it’s shown on your plan.'),
])

t.page('process', 'How we work', [
    adv_hero('How we work', 'Listen, plan, act and review — every year.', [walk, meeting]),
    steps('steps', 'Step by step', [('First meeting', 'Free, an hour.'), ('Your plan', 'Written and presented within three weeks.'),
                                    ('Implementation', 'Only what you approve.'), ('Annual review', 'And whenever life changes.')]),
])

t.page('faqs', 'FAQs', [
    adv_hero('FAQs', 'Independence, fees, safety and regulation.', [manager, files]),
    faq('faq', 'Questions', [('Are you independent?', 'Yes.'), ('What does it cost?', 'The first meeting is free; fees are agreed upfront.'),
                             ('Where is my money held?', 'In your name, on regulated platforms.'), ('Can you work with my existing products?', 'Yes — we often keep them.'),
                             ('Do you meet online?', 'Yes, or in Sandton.'), ('Are you registered?', 'An authorised FSP; details on every document.')]),
])

t.page('booking', 'Book', [
    book('Book a first meeting', 'An hour, in Sandton or online — free.'),
    reach(t, 'booking', 'Contact the practice', 'Prefer to talk first? Call or WhatsApp.', '3rd Floor, 15 Alice Lane, Sandton', '071 000 0037'),
], menu=False)
menu_items(t, [('Retirement', 'retirement'), ('Investments', 'investments'), ('Cover & estate', 'estate'), ('Fees', 'fees'), ('How we work', 'process'), ('FAQs', 'faqs')])
footer_links(t, [('Fees', 'fees'), ('Book', 'booking')])
t.write()

# ───────────────────────── Agency — Signature manifesto ─────────────────────────
t = T('professional-services', 'professional-agency', 'Agency / consultancy', 2,
      'Signature manifesto: a creative agency — one huge statement and a round team photo, the work, services and '
      'packages, how projects run, the team and a brief to send.',
      '#F2545B', '#0B0B0B', 'market', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Brand, web and social for African businesses that want to be noticed — from a studio in Braamfontein.'
t.button = ('Start a project', '/brief')
t.sample('Loud Studio', 'Braamfontein')
t.footer_contact = dict(address='Studio 4, 73 Juta Street, Braamfontein', phone='011 000 0038', whatsapp='071 000 0038',
                        email='hello@loudstudio.africa', hours='Mon–Fri 09:00–18:00')
hero_img = t.img('hero', 'The team in front of a blue backdrop', 'The studio team (square)', 'young professionals blue backdrop', 'users')
brainstorm = t.img('brainstorm', 'Brainstorming around the table', 'A brainstorm (landscape)', 'young professionals brainstorming', 'sparkles')
huddle = t.img('huddle', 'A team huddle before a launch', 'Team huddle (portrait)', 'team huddle motivational', 'users')
studio = t.img('studio', 'The studio from above, everyone at work', 'The studio (portrait)', 'young professionals project office', 'palette')
headsets = t.img('headsets', 'The social team on a campaign launch', 'Campaign launch (landscape)', 'team headsets computers office', 'message-circle')
desk = t.img('desk', 'Designers working side by side', 'Designers at work (landscape)', 'professionals collaborating office', 'palette')
table = t.img('table', 'A strategy session around a big table', 'Strategy (landscape)', 'diverse team collaborating project', 'palette')
focus = t.img('focus', 'A designer at her screen', 'A designer (portrait)', 'african woman bantu knots computer', 'palette')
braids = t.img('braids', 'A developer typing at her keyboard', 'A developer (portrait)', 'woman purple braids keyboard', 'palette')
handshake = t.img('handshake', 'A handshake after a pitch', 'A new client (landscape)', 'team building exercise office', 'users')
team = t.img('team', 'Colleagues talking over a laptop', 'Teamwork (landscape)', 'coworkers teamwork office', 'users')
four = t.img('four', 'Four of the team around one laptop', 'Reviewing work (landscape)', 'four men laptop project', 'users')

t.page('home', 'Home', [
    sig(hero('manifesto', 'We make African brands impossible to ignore.', 'Brand identity, websites and social campaigns for businesses that want to be noticed — strategy first, then work that people stop scrolling for.',
             ('Start a project', '/brief'), ('See the work', '/work'), [hero_img], facts=('Brand', 'Web', 'Social', )),
        kicker='Creative studio · Braamfontein'),
    marquee('clients', ['Brand identity', 'Websites', 'Social campaigns', 'Packaging', 'Launch strategy', 'Content']),
    sig(gallery('work', 'Selected work', [brainstorm, headsets, table, studio, desk, four]), layout='editorial', kicker='Work', linkLabel='All work', linkHref='/work'),
    cards(t, 'home', 'services', 'Services', 'What we do', [
        ('Brand identity', 'Strategy, name, logo, voice and guidelines.', table, 45000, '/services'),
        ('Websites', 'Fast, beautiful sites that sell.', focus, 38000, '/services'),
        ('Social & content', 'Monthly content, campaigns and community.', headsets, 14000, '/services'),
    ], intro='Prices are a guide — every proposal is written for your project.'),
    statement('promise', 'How we think', 'Every project starts with one question: what should people feel, and do, when they meet your brand? Everything else — the logo, the site, the posts — answers it.',
              link=('How we work', '/process')),
    sig(offers(t, 'home', 'packages', 'Popular packages', [
        ('Launch kit', ['Logo & identity', 'One-page site', 'Launch social posts'], 35000, False, 'Start a project', '/brief'),
        ('Brand & web', ['Full identity & guidelines', 'Five-page website', 'Copywriting'], 85000, True, 'Start a project', '/brief'),
        ('Always on', ['Monthly content plan', '20 posts & 4 reels', 'Reporting'], 14000, False, 'Start a project', '/brief'),
    ]), kicker='Packages') if False else offers(t, 'home', 'packages', 'Popular packages', [
        ('Launch kit', ['Logo & identity', 'One-page site', 'Launch social posts'], 35000, False, 'Start a project', '/brief'),
        ('Brand & web', ['Full identity & guidelines', 'Five-page website', 'Copywriting'], 85000, True, 'Start a project', '/brief'),
        ('Always on', ['Monthly content plan', '20 posts & 4 reels', 'Reporting'], 14000, False, 'Start a project', '/brief'),
    ]),
    steps('process', 'How projects run', [('Brief', 'A call and a written brief.'), ('Strategy', 'Who it’s for and what it must do.'),
                                          ('Design', 'Two rounds of concepts and refinements.'), ('Launch', 'Handover, files and a launch plan.')]),
    sig(said(t, 'home', 'Clients say', [('They found our brand’s voice in a week. Sales in the first month doubled.', 'Neo M.', 'Founder, skincare brand', 5),
                                        ('The site launched on time, and it’s the fastest in our industry.', 'Kabelo D.', 'Logistics company', 5),
                                        ('Our reels went from 2,000 views to 200,000.', 'Ama O.', 'Restaurant group', 5)]), layout='band', kicker='Reviews'),
    sig(crew(t, 'home', 'The studio', 'Twelve people who care a lot about details.', [('Thabo Ndlovu', 'Creative director', 'Brand strategy and identity.', 'focus'),
                                                                                       ('Zanele Khoza', 'Head of web', 'Websites that load fast and sell.', 'braids'),
                                                                                       ('Kwame Asante', 'Head of social', 'Content and campaigns.', 'huddle')]),
        layout='portraits', kicker='Team'),
    sig(cta('brief', 'Got a project? Let’s talk.', 'Send a brief — we reply within a day with questions, not a sales pitch.', 'Start a project', '/brief'),
        layout='photo', kicker='Brief', image=handshake['src'], imageAlt=handshake['alt']),
], seo_title='Creative agency in Johannesburg — brand, websites and social', seo_description='Brand identity, websites and social campaigns for African businesses, from a studio in Braamfontein.')
t.sb('home', 'promise', signature='Thabo Ndlovu, creative director')


def ag_hero(heading, text, photo, button=('Start a project', '/brief')):
    return sig(hero('manifesto', heading, text, button, images=[photo], facts=('Brand', 'Web', 'Social')), kicker='Loud Studio')


t.page('work', 'Work', [
    ag_hero('Work that gets noticed.', 'Brands, websites and campaigns from the last two years.', studio),
    gallery('work', 'Projects', [brainstorm, headsets, table, studio, desk, four, team, handshake]),
])

t.page('services', 'Services', [
    ag_hero('Brand, web and social.', 'Strategy first, then design that answers it.', desk),
    priced(t, 'services', 'prices', 'Guide prices', [('Brand identity', 'Strategy to guidelines.', '6 weeks', 45000, True), ('Website', 'Five pages, copy included.', '6 weeks', 38000, True),
                                                    ('Social & content', 'Per month.', '', 14000, True), ('Packaging', 'Per product range.', '4 weeks', 28000, True)]),
    features('also', 'We also do', [('camera', 'Photography', 'Product and team shoots.'), ('message', 'Copywriting', 'Sites, ads and packaging.'),
                                    ('star', 'Launch strategy', 'Plans that make noise.'), ('users', 'Workshops', 'Brand days for your team.')]),
])

t.page('process', 'How we work', [
    ag_hero('How we work, step by step.', 'Clear stages, fixed prices, and no surprises.', table),
    steps('steps', 'The process', [('Brief & proposal', 'Fixed price and timeline.'), ('Discovery', 'Your customers and competitors.'),
                                   ('Concepts', 'Two routes, presented in person.'), ('Delivery', 'Every file, and a guide to use them.')]),
    text('pay', 'Payments', 'Half to start, half on delivery. Monthly retainers are billed at the start of each month, with a three-month minimum.'),
])

t.page('about', 'About', [
    ag_hero('Twelve people. One loud studio.', 'Founded in Braamfontein in 2018.', huddle),
    statement('story', 'Our story', 'We started Loud because African brands were being designed to look like everyone else. Our work is proudly from here — and built to compete anywhere.',
              signature='Thabo Ndlovu'),
    gallery('studio', 'The studio', [focus, braids, desk, team]),
])

t.page('careers', 'Careers', [
    ag_hero('Come and make noise with us.', 'We hire designers, developers and writers twice a year.', team, ('Send your portfolio', '/brief')),
    text('jobs', 'Working at Loud', 'We hire for curiosity and craft. Juniors get a mentor, a real project in their first month and Friday afternoons for their own work. Everyone gets a learning budget, two studio days a week and a proper December break. Send your portfolio any time — we read every one.'),
])

t.page('faqs', 'FAQs', [
    ag_hero('Questions, answered.', 'Budgets, timelines and how we work.', four),
    faq('faq', 'Questions', [('What’s your minimum budget?', 'R25,000 for a project.'), ('How long does a brand take?', 'About six weeks.'),
                             ('Do you work outside Johannesburg?', 'Across Africa, online.'), ('Do you do retainers?', 'Yes, from R14,000 a month.'),
                             ('Who owns the work?', 'You do, on final payment.'), ('Can you work with our team?', 'Yes — we often do.')]),
])

t.page('brief', 'Start a project', [
    quote('Start a project', 'Tell us about it — we reply within a day with questions.', ['Brand identity', 'Website', 'Social & content', 'Packaging', 'Something else'],
          questions=[('Company', 'short', [], True), ('Budget', 'choice', ['Under R50,000', 'R50,000–R150,000', 'Over R150,000'], True), ('Launch date', 'date', [], False)],
          details='Tell us about the project', submit='Send brief'),
    reach(t, 'brief', 'Visit the studio', 'Coffee’s on us.', 'Studio 4, 73 Juta Street, Braamfontein', '071 000 0038'),
], menu=False)
menu_items(t, [('Work', 'work'), ('Services', 'services'), ('How we work', 'process'), ('About', 'about'), ('Careers', 'careers')])
footer_links(t, [('FAQs', 'faqs'), ('Start a project', 'brief')])
t.write()

# ───────────────────────── Consultant & coach — Signature portrait ─────────────────────────
t = T('professional-services', 'professional-consultant', 'Consultant & coach', 3,
      'Signature portrait: a coach or consultant — a tall portrait with results beside it, programmes and prices, '
      'speaking, the method, client stories and a discovery call.',
      '#6B2D5C', '#C9B6E4', 'couture', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Leadership coaching and team workshops for women and teams across Africa — in Johannesburg and online.'
t.button = ('Book a discovery call', '/booking')
t.sample('Thandeka Moyo Coaching', 'Johannesburg')
t.footer_contact = dict(address='Online, and at 44 Stanley Avenue, Milpark, Johannesburg', phone='011 000 0039', whatsapp='071 000 0039',
                        email='hello@thandekamoyo.co.za', hours='Mon–Fri 08:00–18:00')
portrait = t.img('portrait', 'Thandeka in a red dress, reading in her office', 'The coach (portrait)', 'woman red dress office reading', 'user')
tablet = t.img('tablet', 'Thandeka with her tablet between sessions', 'Between sessions (portrait)', 'woman red dress tablet', 'user')
pink = t.img('pink', 'Preparing for a client session', 'Preparation (landscape)', 'woman pink outfit files office', 'briefcase')
lilac = t.img('lilac', 'Writing a programme at her laptop', 'Writing (portrait)', 'woman lilac suit laptop office', 'briefcase')
table = t.img('table', 'Reviewing a client’s goals', 'Planning (landscape)', 'professional woman business meeting', 'briefcase')
home = t.img('home', 'Working from her home office', 'Home office (portrait)', 'businesswoman laptop home desk', 'home')
group = t.img('group', 'A team workshop with four women leaders', 'A workshop (landscape)', 'african women professionals laptop', 'users')
duo = t.img('duo', 'A coaching session in progress', 'A session (landscape)', 'two professional women office', 'message-circle')
talk = t.img('talk', 'A one-to-one conversation at the table', 'One-to-one (landscape)', 'two women discussing business', 'message-circle')
event = t.img('event', 'Speaking at a leadership conference', 'Speaking (portrait)', 'professionals corporate event badges', 'award')
scarf = t.img('scarf', 'A client celebrating a promotion with his team', 'A client win (landscape)', 'smiling man scarf colleagues office', 'star')
cheer = t.img('cheer', 'A team celebrating together', 'Celebration (landscape)', 'professionals celebrating office', 'star')

t.page('home', 'Home', [
    sig(hero('portrait', 'Lead with clarity. Grow with confidence.', 'Leadership coaching for women stepping into bigger roles — and workshops for the teams they lead. One-to-one in Johannesburg or online.',
             ('Book a discovery call', '/booking'), ('Programmes', '/programmes'), [portrait, tablet], facts=('300+ leaders coached', '90% promoted within a year', 'ICF certified')),
        kicker='Leadership coach · Johannesburg'),
    statement('promise', 'Why I coach', 'I spent fifteen years as the only woman in the boardroom. Now I help the next generation get there faster — and stay there on their own terms.',
              signature='Thandeka Moyo', link=('My story', '/about')),
    sig(offers(t, 'home', 'programmes', 'Programmes', [
        ('Clarity session', ['90 minutes, one-to-one', 'A written action plan'], 2500, False, 'Book', '/booking'),
        ('Leadership programme', ['Six months, twelve sessions', 'WhatsApp support between sessions', '360° feedback'], 36000, True, 'Book a call', '/booking'),
        ('Team workshop', ['A full day for up to 20', 'Pre-work and follow-up'], 28000, False, 'Enquire', '/booking'),
    ], intro='Companies can pay for programmes; I’ll send an invoice to your HR team.')),
    cards(t, 'home', 'ways', 'Ways to work together', 'One-to-one, teams and stages', [
        ('One-to-one coaching', 'For new managers, directors and founders.', duo, 2500, '/programmes'),
        ('Team workshops', 'Trust, feedback and difficult conversations.', group, 28000, '/workshops'),
        ('Speaking', 'Keynotes on women in leadership.', event, 0, '/speaking'),
    ]),
    sig(image_text('method', 'The CLEAR method', 'Every programme follows five steps: Clarity about where you are, Leverage in your strengths, Energy you protect, Action you commit to, and Review you can measure. Simple to remember, hard to fake.', lilac, side='left',
                   button=('How it works', '/method')),
        layout='overlap', kicker='The method', image2=talk['src'], image2Alt=talk['alt']),
    stats('numbers', 'Results', [('300+', 'leaders coached'), ('90%', 'promoted within a year'), ('40+', 'companies'), ('12', 'countries')]),
    sig(said(t, 'home', 'Clients say', [('Six months with Thandeka and I walked into my director interview knowing I’d get it. I did.', 'Naledi K.', 'Director, financial services', 5),
                                        ('The best team day we’ve ever had — and the changes stuck.', 'Peter M.', 'Head of operations', 5),
                                        ('She asks the questions nobody else dares to.', 'Amina B.', 'Founder', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Can my company pay?', 'Yes — I invoice HR directly.'), ('Do you coach online?', 'Yes, most clients meet on video.'),
                                 ('How do I know it’s a fit?', 'The discovery call is free, 30 minutes, and honest.')]),
        layout='split', kicker='Good to know', intro='Payment, online sessions and fit.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('call', 'Let’s talk about where you’re going.', 'A free, 30-minute discovery call.', 'Book a discovery call', '/booking'),
        layout='photo', kicker='Start', image=cheer['src'], imageAlt=cheer['alt']),
], seo_title='Leadership coach in Johannesburg — coaching for women leaders and teams', seo_description='Leadership coaching for women stepping into bigger roles, and team workshops. ICF certified, in Johannesburg and online.')


def co_hero(heading, text, photos, button=('Book a discovery call', '/booking')):
    return sig(hero('portrait', heading, text, button, images=photos, facts=('300+ leaders coached', '90% promoted within a year', 'ICF certified')), kicker='Thandeka Moyo Coaching')


t.page('programmes', 'Programmes', [
    co_hero('Programmes', 'One session, six months, or a team — choose your starting point.', [lilac, duo]),
    offers(t, 'programmes', 'programmes', 'Programmes', [('Clarity session', ['90 minutes', 'Action plan'], 2500, False, 'Book', '/booking'),
                                                        ('Leadership programme', ['Six months', 'Twelve sessions'], 36000, True, 'Book a call', '/booking'),
                                                        ('Founder intensive', ['Three months', 'Weekly sessions'], 24000, False, 'Book a call', '/booking')]),
])

t.page('workshops', 'Team workshops', [
    co_hero('Team workshops', 'Trust, feedback and difficult conversations — for teams of up to twenty.', [group, table]),
    features('topics', 'Popular topics', [('users', 'Building trust', 'Why teams stall, and how to restart.'), ('message', 'Feedback that lands', 'Give it, take it, use it.'),
                                          ('heart', 'Difficult conversations', 'Say the hard thing kindly.'), ('star', 'Leading women', 'For managers of growing teams.')]),
])

t.page('speaking', 'Speaking', [
    co_hero('Speaking', 'Keynotes on women in leadership, for conferences and company days.', [event, pink], ('Enquire about a date', '/booking')),
    text('talks', 'Talks', '“The only one in the room” — on leading when you’re different. “Promote yourself” — on visibility without arrogance. “Teams that tell the truth” — on feedback cultures. Each runs 30 to 60 minutes, with Q&A, and can be followed by a half-day workshop for the leadership team so the ideas turn into habits.'),
])

t.page('method', 'The method', [
    co_hero('The CLEAR method', 'Five steps, measured from the first session to the last.', [lilac, talk]),
    steps('clear', 'CLEAR', [('Clarity', 'Where you are, honestly.'), ('Leverage', 'Your strengths, used on purpose.'), ('Energy', 'What you protect and drop.'), ('Action & review', 'Commitments you measure.')]),
])

t.page('about', 'About', [
    co_hero('About Thandeka', 'From the boardroom to coaching — fifteen years in banking, nine years coaching.', [portrait, home]),
    statement('story', 'My story', 'I left a director’s role at a bank to do the work I loved most: helping people find their voice. I’m ICF-certified, a mother of two, and I still answer my own WhatsApps.',
              signature='Thandeka Moyo'),
    gallery('moments', 'Moments', [event, group, scarf, home]),
])

t.page('faqs', 'FAQs', [
    co_hero('FAQs', 'Payment, online sessions and confidentiality.', [home, pink]),
    faq('faq', 'Questions', [('Can my company pay?', 'Yes.'), ('Is it confidential?', 'Completely — even when your company pays.'), ('Online or in person?', 'Both.'),
                             ('How long are sessions?', '60 to 90 minutes.'), ('What if I need to reschedule?', 'Free with 24 hours’ notice.'), ('Are you certified?', 'ICF PCC.')]),
])

t.page('booking', 'Book', [
    book('Book a discovery call', 'Thirty minutes, free, on video.'),
    reach(t, 'booking', 'Contact Thandeka', 'For workshops and speaking, WhatsApp or email.', '44 Stanley Avenue, Milpark, Johannesburg', '071 000 0039'),
], menu=False)
menu_items(t, [('Programmes', 'programmes'), ('Workshops', 'workshops'), ('Speaking', 'speaking'), ('Method', 'method'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
