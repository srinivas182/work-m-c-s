"""Professional services — Sprint 135a: consultants, advisers and agencies, redesigned. Three designs, each its own:

A  Consultant & coach (Naledi Khumalo Coaching, Rosebank) — Editorial minimal, deep green and apricot: "What would you
   like help with?" goals that open booking with the session chosen, sessions and programmes with prices and Book
   buttons, how coaching works, client stories, and a free 20-minute call.
B  Advisory practice (Kopano Wealth Partners, Menlyn) — Classic and calm, navy and soft gold: a brand-colour band with
   the promise and the credentials beneath, what we help with, your first meeting, how we're paid, the advisers, and a
   secure place to send documents.
C  Agency (Northbound Studio, Woodstock) — Dark and technical, ink and lime: a huge heading over three work photos,
   case studies with results, services with "from" prices, how a project runs, packages and a short brief form.

Judged against Squarespace and Wix consultant templates, ThemeForest's consulting and agency packs, and Kajabi-style
coach pages: they lean on overseas stock photos, send booking and payment to other tools, and say little about
results. Prices, reviews, team, clients and addresses are the example business's and show only in previews; owners
start with "Ask us", no reviews and their own name. The three keys are rebuilt in place (same photos, same places).
"""
from lib import *


def bookable(t, page, id, kicker, heading, rows, intro='', note=''):
    """A price list in groups with Book buttons: (group, name, description, duration, rand, from?)."""
    b = sig(priced(t, page, id, heading, [(n, d, du, r, f) for g, n, d, du, r, f in rows], intro=intro, note=note),
            layout='bookable', kicker=kicker, bookHref='/booking')
    for item, row in zip(b['props']['items'], rows):
        item['group'] = row[0]
    for item, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['items'], rows):
        item['group'] = row[0]
    return b


def closing(id, kicker, heading, text, photo, label, href, second=('', '')):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def members(t, page, heading, intro, rows):
    """Memberships and registrations: empty for owners (only their own real ones); the example shows (name, detail)."""
    b = blk('accreditations', 'Accreditations', heading=heading, intro=intro, items=[])
    t.sb(page, 'accreditations', items=[{'name': n, 'logo': '', 'detail': d} for n, d in rows])
    return b


def cases(t, page, id, heading, intro, rows):
    """Case studies: empty for owners (their own work only); the example shows (title, category, story, outcome, photo)."""
    b = blk(id, 'Portfolio', heading=heading, intro=intro, projects=[])
    t.sb(page, id, projects=[{'title': ti, 'category': c, 'story': s, 'outcome': o, 'photo': ph['src'], 'photoAlt': ph['alt']} for ti, c, s, o, ph in rows])
    return b


# ───────────────────────── A · Consultant & coach — Naledi Khumalo Coaching (Editorial minimal) ─────────────────────────
t = T('professional-services', 'professional-consultant', 'Consultant & coach', 3,
      'A coach or consultant: “What would you like help with?” goals that open booking with the session chosen, '
      'sessions and programmes with prices, how coaching works, client stories and a free first call.',
      '#1F4D3F', '#F2A65A', 'editorial', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Leadership and career coaching for managers, founders and teams — in Rosebank and online, across Africa.'
t.button = ('Book a session', '/booking')
t.sample('Naledi Khumalo Coaching', 'Rosebank')
t.footer_contact = dict(address='Online, and at 12 Cradock Avenue, Rosebank, Johannesburg', phone='011 000 0039', whatsapp='071 000 0039',
                        email='hello@nalediKhumalo.co.za'.lower(), hours='Mon–Thu 08:00–18:00\nFri 08:00–14:00')
portrait = t.img('portrait', 'Naledi in a red dress, reading in her office', 'The coach (portrait)', 'woman red dress office reading', 'user')
tablet = t.img('tablet', 'Naledi with her tablet between sessions', 'Between sessions (portrait)', 'woman red dress tablet', 'user')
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

A_GOALS = ['Step into a leadership role', 'Change career', 'Lead my team better', 'Find balance again']
A_SESSIONS = [
    ('One-to-one', 'Coaching session', 'Sixty focused minutes on what matters this month, with actions you choose.', '60 min', 1200, False),
    ('One-to-one', 'Career clarity session', 'Your strengths, options and a 90-day plan — for a move, a promotion or a new field.', '90 min', 1650, False),
    ('Programmes', 'New manager launch', 'Six sessions over six weeks for your first 100 days leading people.', '6 weeks', 5400, False),
    ('Programmes', 'Lead Well', 'Twelve weeks: confidence, delegation, hard conversations and energy.', '12 weeks', 9500, True),
    ('Teams', 'Team workshop', 'A half-day on trust, feedback or working styles, for up to 20 people.', 'Half day', 14000, True),
    ('Teams', 'Leadership offsite', 'A full day for your leaders: strategy, roles and how you’ll work together.', '1 day', 26000, True),
]

t.page('home', 'Home', [
    promo('promo', 'Lead Well starts on 3 February — four places left in the next group.', 'See the programme', '/programmes'),
    sig(hero('session', 'Lead with clarity. Grow without burning out.',
             'Coaching for managers, founders and people at a turning point — practical, confidential and built around your real week, in Rosebank or online.',
             ('Book a session', '/booking'), ('Start with a free 20-minute call', '/booking?service=Discovery%20call'), images=[tablet], facts=A_GOALS),
        kicker='Leadership & career coaching · Johannesburg & online', factsLabel='What would you like help with?'),
    stats('facts', 'How it works, in numbers', [('20 min', 'free first call'), ('60 min', 'focused sessions'), ('12 weeks', 'to real change'), ('Online', 'or in Rosebank')]),
    bookable(t, 'home', 'sessions', 'Sessions & programmes', 'Choose how we work together.', A_SESSIONS,
             intro='Book a single session, or a programme with sessions spread over weeks. Prices include VAT; companies can be invoiced.'),
    steps('how', 'How coaching works', [('A free call', 'Twenty minutes to see if we’re a good fit.'), ('Your goals', 'We agree what “better” looks like, in your words.'),
                                         ('Sessions & actions', 'Every session ends with one or two things you’ll do.'), ('Review', 'We look back at what changed, and what’s next.')],
          intro='No jargon and no homework you won’t do — just a clear plan and someone in your corner.'),
    sig(image_text('about', 'I’ve sat in your chair', 'Fifteen years leading teams in banking taught me what nobody tells new managers. Now I help leaders find their voice, make the hard calls and still have something left for home.',
                   portrait, side='left', button=('About Naledi', '/about')),
        layout='overlap', kicker='About me', image2=talk['src'], image2Alt=talk['alt']),
    sig(features('who', 'Who I work with', [
        ('users', 'New managers', 'Your first team, without losing yourself.'), ('award', 'Women leaders', 'Taking up space in the room.'),
        ('star', 'Founders', 'From doing everything to leading people.'), ('pin', 'Career changers', 'A clear next step, and the courage to take it.')]),
        layout='icons', kicker='Clients'),
    sig(said(t, 'home', 'Clients say', [
        ('Three months in, I stopped dreading Monday meetings. My team noticed before I did.', 'Kagiso M.', 'Head of operations · Lead Well', 5),
        ('Naledi helped me say yes to the promotion — and no to everything that came with it that didn’t matter.', 'Ayesha P.', 'Finance manager · One-to-one', 5),
        ('Our leadership team finally talks about the real issues. Best day we’ve spent together.', 'Themba N.', 'MD · Leadership offsite', 5)]), layout='spotlight', kicker='Stories'),
    video('Meet Naledi', 'Two minutes on how I work and who I work best with.', 'A short welcome video from the coach'),  # 135a+: shows once the owner adds a video
    statement('belief', 'What I believe', 'You don’t need to become someone else to lead well. You need to know what you stand for, and practise saying it out loud.', signature='Naledi Khumalo'),
    sig(faq('faq', 'Before you book', [('Online or in person?', 'Both — video sessions anywhere, or in Rosebank.'), ('Can my company pay?', 'Yes. We send the invoice to your company and what we talk about stays between us.'),
                                       ('How do I know it’s right for me?', 'Book the free 20-minute call. If it isn’t, I’ll say so and suggest someone who is.')]),
        layout='split', kicker='Questions', intro='Online sessions, company invoices and confidentiality.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Free first call', 'Start with twenty minutes.', 'Tell me what’s going on. You’ll leave the call with one useful next step — whether or not we work together.',
            table, 'Book my free call', '/booking?service=Discovery%20call', ('See sessions & prices', '/coaching')),
], seo_title='Leadership and career coach in Johannesburg — Naledi Khumalo Coaching',
   seo_description='Coaching for managers, founders and career changers. Free 20-minute call, sessions and 12-week programmes, in Rosebank or online.')


def a_hero(heading, text, photo, goals=A_GOALS, label='What would you like help with?'):
    return sig(hero('session', heading, text, ('Book a session', '/booking'), ('Start with a free 20-minute call', '/booking?service=Discovery%20call'),
                    images=[photo], facts=goals), kicker='Naledi Khumalo Coaching', factsLabel=label)


t.page('coaching', 'One-to-one', [
    a_hero('One-to-one coaching', 'Sessions built around your week — book one at a time, or a block of six.', talk),
    bookable(t, 'coaching', 'sessions', 'Sessions', 'One-to-one sessions', A_SESSIONS[:2] + [('One-to-one', 'Block of six sessions', 'Six coaching sessions to use over three months.', '6 × 60 min', 6500, False)],
             note='Reschedule free with 24 hours’ notice.'),
    image_text('room', 'A session, step by step', 'We start with what’s on your mind, find the real question underneath it, and end with one or two actions you choose. Between sessions you can WhatsApp me a quick question.', table, side='right'),
    sig(features('topics', 'What we often work on', [('check', 'Priorities', 'Saying no to the wrong things.'), ('message-circle', 'Hard conversations', 'Feedback, conflict and difficult bosses.'),
                                                       ('heart', 'Energy', 'Working hard without running empty.'), ('sparkles', 'Next steps', 'Promotions, moves and new roles.')]), layout='icons'),
])

t.page('programmes', 'Programmes', [
    a_hero('Programmes', 'Structured coaching over weeks, with a small group or on your own.', lilac),
    sig(offers(t, 'programmes', 'programmes', 'Choose a programme', [
        ('Spark', ['Four one-to-one sessions', 'Goals and a 90-day plan', 'WhatsApp between sessions'], 4400, False, 'Book Spark', '/booking?service=Spark'),
        ('Lead Well', ['Twelve weeks, six sessions', 'Strengths assessment', 'Feedback from your team', 'A small-group session each month'], 9500, True, 'Book Lead Well', '/booking?service=Lead%20Well'),
        ('Executive', ['Six months of sessions', '360° feedback', 'Two sessions with your team', 'Priority WhatsApp'], 18500, False, 'Book Executive', '/booking?service=Executive')],
        intro='Prices include VAT. Your company can pay; what we discuss stays confidential.')),
    steps('journey', 'Inside Lead Well', [('Weeks 1–2', 'Your strengths and what your team needs from you.'), ('Weeks 3–6', 'Delegation, priorities and saying no.'),
                                           ('Weeks 7–10', 'Hard conversations and feedback.'), ('Weeks 11–12', 'Your leadership plan for the year.')]),
])

t.page('teams', 'Teams', [
    a_hero('Workshops for teams', 'Half-days and offsites that leave your team talking — and doing things differently.', group,
           goals=['Build trust', 'Give better feedback', 'Plan the year', 'Work better together'], label='What does your team need?'),
    bookable(t, 'teams', 'workshops', 'Workshops', 'Team workshops & offsites', A_SESSIONS[4:] + [('Teams', 'Lunch & learn', 'A one-hour talk for your staff, in person or online.', '1 hour', 6500, False)],
             note='Travel outside Gauteng is quoted separately.'),
    image_text('day', 'How a workshop day runs', 'A short call with you first, a questionnaire for the team, the day itself, and a one-page summary of what you agreed — so the change lasts beyond the day.', cheer, side='left'),
])

t.page('speaking', 'Speaking', [
    a_hero('Speaking', 'Keynotes and panels on leadership, women in leadership and burnout.', event, goals=['Keynote', 'Panel', 'Women’s Month event', 'Year-end function'], label='What’s the occasion?'),
    features('talks', 'Popular talks', [('message', 'Lead without losing yourself', 'For new and rising managers.'), ('award', 'Take up space', 'For Women’s Month and women’s networks.'),
                                       ('heart', 'Busy is not a strategy', 'On energy, priorities and burnout.')]),
    quote('Book Naledi to speak', 'Tell me about your event — I’ll reply within two working days.', ['Keynote', 'Panel', 'Workshop'],
          questions=[('Event date', 'date', '', 'yes'), ('Audience size', 'choice', ['Under 50', '50–200', 'Over 200'], 'no')], details='About your event', submit='Send my request'),
])

t.page('about', 'About', [
    a_hero('About Naledi', 'Fifteen years leading teams in banking, nine years coaching leaders across Africa.', home),
    statement('story', 'My story', 'I was the youngest manager in my division and I had no idea what I was doing. I learnt the hard way. Coaching is how I make that path easier for the next person.', signature='Naledi Khumalo'),
    sig(gallery('moments', 'Moments', [event, group, scarf, cheer, pink, home]), layout='editorial', kicker='Moments'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Sessions, payment, confidentiality and online coaching.', pink),
    faq('faq', 'Questions', [('Online or in person?', 'Both — video sessions anywhere, or in Rosebank.'), ('Can my company pay?', 'Yes, with an invoice to your company.'),
                             ('Is it confidential?', 'Completely — even when your company pays. Your manager hears only what you choose to share.'),
                             ('How long are sessions?', 'Sixty or ninety minutes.'), ('What if I need to reschedule?', 'Free with 24 hours’ notice.'),
                             ('How do I pay?', 'Online when you book, or by EFT for programmes.')]),
])

t.page('booking', 'Book', [
    book('Book a session', 'Choose a session and a time — or start with the free 20-minute call.'),
    reach(t, 'booking', 'Questions first?', 'WhatsApp or email — I reply the same day.', '12 Cradock Avenue, Rosebank, Johannesburg', '071 000 0039', email='hello@naledikhumalo.co.za'),
], menu=False)

t.page('contact', 'Contact', [
    a_hero('Contact', 'WhatsApp, email or book straight into my diary.', duo),
    reach(t, 'contact', 'Get in touch', 'For workshops and speaking, tell me about your team or event.', '12 Cradock Avenue, Rosebank, Johannesburg', '071 000 0039', email='hello@naledikhumalo.co.za'),
])
menu_items(t, [('One-to-one', 'coaching'), ('Programmes', 'programmes'), ('Teams', 'teams'), ('Speaking', 'speaking'), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Advisory practice — Kopano Wealth Partners (Classic, calm) ─────────────────────────
t = T('professional-services', 'professional-advisory', 'Advisory practice', 1,
      'A financial planning or advisory practice: a calm brand-colour opening with the credentials beneath, what we help '
      'with, the first meeting, how we’re paid, the advisers, and a secure way to send documents.',
      '#14304A', '#C9A45C', 'classic', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Financial planning for families and business owners in Pretoria — retirement, investments, cover and estate planning, explained clearly.'
t.button = ('Book a first meeting', '/booking')
t.sample('Kopano Wealth Partners', 'Menlyn')
t.footer_contact = dict(address='2nd Floor, 30 Lois Avenue, Menlyn, Pretoria', phone='012 000 0037', whatsapp='071 000 0037',
                        email='plan@kopanowealth.co.za', hours='Mon–Fri 08:00–17:00')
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

B_FACTS = ('First meeting free', 'Fees agreed before we start', 'Your plan reviewed every year', 'In Menlyn or online')

t.page('home', 'Home', [
    sig(hero('trust', 'Advice you can understand. A plan you can keep.',
             'Financial planning for families and business owners — retirement, investments, cover and estate planning, explained in plain language and reviewed with you every year.',
             ('Book a free first meeting', '/booking'), ('How we’re paid', '/fees'), images=[review], facts=B_FACTS),
        kicker='Financial planning · Pretoria'),
    statement('belief', 'Our approach', 'Good advice starts with listening. We want you to understand every recommendation we make — and to feel free to say no to any of them.', signature='The Kopano team'),
    sig(features('help', 'What we help with', [
        ('wallet', 'Retirement', 'How much you need, by when, and what to do now.'), ('sparkles', 'Investments', 'Low-cost and diversified, matched to your goals.'),
        ('shield', 'Life & disability cover', 'Enough cover, not too much — reviewed as life changes.'), ('home', 'Wills & estates', 'Your wishes in writing, and your family looked after.'),
        ('users', 'Business owners', 'Key-person cover, buy-and-sell and staff benefits.'), ('star', 'Saving tax', 'Retirement annuities and tax-free savings, used well.')]),
        layout='numbered', kicker='Services', intro='One plan that brings everything together, instead of six products from six people.'),
    sig(image_text('first', 'Your first meeting', 'An hour, free and without obligation. We listen to what you want for your family and your money, look at what you already have, and tell you honestly whether we can help.',
                   couple, side='right', button=('Book a first meeting', '/booking')),
        layout='overlap', kicker='Getting started', image2=tablet['src'], image2Alt=tablet['alt']),
    steps('how', 'How we work', [('Listen', 'Your goals, worries and what you already have.'), ('Plan', 'A written plan in plain language, with the costs.'),
                                 ('Act', 'We put it in place — only what you agree to.'), ('Review', 'Every year, or when life changes.')]),
    stats('facts', 'What you can expect', [('Free', 'first meeting, one hour'), ('Yearly', 'a full plan review'), ('1 fee', 'agreed upfront, in writing'), ('Online', 'or in Menlyn')]),
    sig(said(t, 'home', 'Clients say', [
        ('For the first time we understand our retirement numbers — and we sleep better for it.', 'Johan & Lerato V.', 'Clients since 2019', 5),
        ('They told me not to buy a policy I didn’t need. That’s when I knew I could trust them.', 'Sibusiso M.', 'Business owner', 5),
        ('Patient, clear and always available when something changes.', 'Fatima A.', 'Retirement planning', 5)]), layout='band', kicker='Reviews'),
    members(t, 'home', 'Registered and accountable', 'Our registrations and memberships — check them with each body.', [
        ('FSCA authorised financial services provider', 'Registration number on request'), ('Financial Planning Institute', 'CFP® professionals'), ('Information Regulator', 'POPIA-registered')]),
    crew(t, 'home', 'Your advisers', 'Qualified, experienced and on your side of the table.', [
        ('Dineo Mahlangu', 'Senior adviser', 'Retirement and estate planning for families.', 'glasses'), ('Zanele Nkosi', 'Adviser', 'Investments and tax-efficient saving.', 'files'),
        ('Refilwe Moloi', 'Practice manager', 'Your first call for anything you need.', 'manager')]),
    sig(faq('faq', 'Good to know', [('How are you paid?', 'A fee we agree with you upfront, shown in writing before anything is signed.'),
                                     ('Do I have to move my investments?', 'No. We often keep what works and only change what doesn’t.'),
                                     ('Can we meet online?', 'Yes — on video, or at our office in Menlyn.')]),
        layout='split', kicker='Questions', intro='Fees, existing investments and meeting online.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Start with one conversation.', 'An hour, free. You’ll leave with a clearer picture — whether or not you become a client.', 'Book a free first meeting', '/booking'),
        layout='card', kicker='First meeting'),
], seo_title='Financial planner in Pretoria — Kopano Wealth Partners',
   seo_description='Retirement, investments, cover and estate planning for families and business owners. Free first meeting, fees agreed upfront.')


def b_hero(heading, text, photo, facts=B_FACTS):
    return sig(hero('trust', heading, text, ('Book a free first meeting', '/booking'), ('How we’re paid', '/fees'), images=[photo], facts=facts), kicker='Kopano Wealth Partners')


t.page('retirement', 'Retirement', [
    b_hero('Retirement planning', 'How much you need, by when — and what to do about it now.', charts),
    image_text('number', 'Your retirement number', 'We work out what you’ll need each month in retirement, what you’re on track for, and the smallest changes that close the gap.', review, side='right'),
    features('ret', 'What’s included', [('wallet', 'Your number', 'What you need, in today’s rand.'), ('sparkles', 'Your path', 'Contributions and growth, year by year.'),
                                         ('star', 'Tax savings', 'Retirement annuities used well.'), ('calendar', 'Yearly review', 'Adjusted as life changes.')]),
])

t.page('investments', 'Investments', [
    b_hero('Investments', 'Low-cost, diversified and matched to what the money is for.', laptop),
    text('how', 'How we invest', 'We start with what each rand is for — an emergency fund, school fees, retirement — and only then choose where it goes. We prefer low-cost, diversified funds and we explain every cost.'),
    steps('process', 'From cash to a plan', [('Goals', 'What the money is for, and when.'), ('Mix', 'Shares, bonds and cash in the right balance.'), ('Costs', 'Every fee shown in rand.'), ('Review', 'Rebalanced every year.')]),
])

t.page('cover', 'Cover & estates', [
    b_hero('Cover & estate planning', 'Life, disability and illness cover, wills and estates — so your family is looked after.', walk),
    features('cov', 'We look at', [('shield', 'Life cover', 'Enough to settle debts and support your family.'), ('heart', 'Disability & illness', 'Income if you can’t work.'),
                                    ('home', 'Your will', 'Up to date, with an executor you trust.'), ('users', 'Guardians & trusts', 'For children and family members.')]),
    image_text('estate', 'An estate plan, in plain words', 'We show you what happens to your estate today, the costs your family would face, and simple ways to make it easier for them.', files, side='left'),
])

t.page('business', 'Business owners', [
    b_hero('For business owners', 'Protect the business you built, and the people who depend on it.', meeting),
    features('biz', 'How we help', [('star', 'Key-person cover', 'If someone essential can’t work.'), ('users', 'Buy-and-sell', 'Partners protected if one passes away.'),
                                     ('heart', 'Staff benefits', 'Retirement and medical cover for your team.'), ('wallet', 'Your own plan', 'Business and personal money, planned together.')]),
])

t.page('fees', 'How we’re paid', [
    b_hero('How we’re paid', 'Fees you can see, agreed in writing before we start.', colleagues),
    text('fees', 'Clear fees', 'Your first meeting is free. If you become a client, we agree a planning fee and, where we manage investments, an annual advice fee — shown in rand, in writing, before anything is signed.'),
    faq('feeq', 'Fee questions', [('Is the first meeting really free?', 'Yes, with no obligation.'), ('Do you earn commission?', 'Where a product pays commission, we tell you how much before you decide.'),
                                  ('Can I stop at any time?', 'Yes, with written notice.')]),
])

t.page('team', 'Our team', [
    b_hero('Our team', 'Advisers who explain, and a practice manager who answers.', walk),
    crew(t, 'team', 'The team', 'Meet the people who’ll look after your plan.', [
        ('Dineo Mahlangu', 'Senior adviser', 'Fifteen years planning for families and business owners.', 'glasses'), ('Zanele Nkosi', 'Adviser', 'Investments and tax-efficient saving.', 'files'),
        ('Refilwe Moloi', 'Practice manager', 'Appointments, paperwork and your questions.', 'manager')]),
    sig(gallery('office', 'Our office', [hero_img, review, walk, colleagues]), layout='strip'),
])

t.page('documents', 'Send documents', [
    b_hero('Send us your documents', 'Policy schedules, statements or your will — sent safely, straight to your adviser.', files, facts=('Sent only to your adviser', 'Photos or PDFs', 'We confirm we’ve received them')),
    quote('Send your documents', 'Attach photos or PDFs. Only your adviser sees them.', ['Retirement', 'Investments', 'Cover & estate', 'Business'],
          questions=[('Your documents', 'file', '', 'yes')], details='Anything we should know?', submit='Send securely'),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Fees, your existing investments, meeting online and your information.', manager),
    faq('faq', 'Questions', [('How are you paid?', 'An agreed fee, in writing upfront.'), ('Do I have to move my investments?', 'No — we keep what works.'),
                             ('Can we meet online?', 'Yes, on video.'), ('How often do we meet?', 'At least once a year, and whenever life changes.'),
                             ('Is my information safe?', 'Yes — kept confidential and used only to advise you.'), ('Do you help with wills?', 'Yes, and we keep a copy safe for you.')]),
])

t.page('booking', 'Book', [
    book('Book a free first meeting', 'Choose a time — in Menlyn or on video.'),
    reach(t, 'booking', 'Contact us', 'Questions before you book? Call or WhatsApp.', '2nd Floor, 30 Lois Avenue, Menlyn, Pretoria', '012 000 0037', '071 000 0037', 'plan@kopanowealth.co.za'),
], menu=False)
menu_items(t, [('Retirement', 'retirement'), ('Investments', 'investments'), ('Cover & estates', 'cover'), ('Business owners', 'business'), ('Fees', 'fees'), ('Team', 'team'), ('FAQs', 'faqs')])
footer_links(t, [('Send documents', 'documents'), ('Book', 'booking')])
t.write()


# ───────────────────────── C · Agency — Northbound Studio (Dark, technical) ─────────────────────────
t = T('professional-services', 'professional-agency', 'Agency / consultancy', 2,
      'A creative or digital agency: a huge heading over three work photos, case studies with results, services with '
      '“from” prices, how a project runs, packages and a short brief form.',
      '#C6F04D', '#7B61FF', 'technical', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Brand, web and social for African businesses that want to be chosen — from a studio in Woodstock, Cape Town.'
t.button = ('Start a project', '/brief')
t.sample('Northbound Studio', 'Woodstock')
t.footer_contact = dict(address='Unit 7, The Woodstock Exchange, 66 Albert Road, Woodstock, Cape Town', phone='021 000 0038', whatsapp='071 000 0038',
                        email='hello@northbound.studio', hours='Mon–Fri 08:30–17:30')
hero_img = t.img('hero', 'The team in front of a blue backdrop', 'The studio team (square)', 'young professionals blue backdrop', 'users')
brainstorm = t.img('brainstorm', 'Brainstorming around the table', 'A brainstorm (landscape)', 'young professionals brainstorming', 'sparkles')
huddle = t.img('huddle', 'A team huddle before a launch', 'Team huddle (portrait)', 'team huddle motivational', 'users')
studio = t.img('studio', 'The studio from above, everyone at work', 'The studio (portrait)', 'young professionals project office', 'palette')
headsets = t.img('headsets', 'The social team on a campaign launch', 'Campaign launch (landscape)', 'team headsets computers office', 'message-circle')
desk = t.img('desk', 'Designers working side by side', 'Designers at work (landscape)', 'professionals collaborating office', 'palette')
table = t.img('table', 'A strategy session around a big table', 'Strategy (landscape)', 'diverse team collaborating project', 'palette')
focus = t.img('focus', 'A designer at her screen', 'A designer (portrait)', 'african woman bantu knots computer', 'palette')
braids = t.img('braids', 'A developer typing at her keyboard', 'A developer (portrait)', 'woman purple braids keyboard', 'palette')
handshake = t.img('handshake', 'The team celebrating a launch', 'A launch (landscape)', 'team building exercise office', 'users')
team = t.img('team', 'Colleagues talking over a laptop', 'Teamwork (landscape)', 'coworkers teamwork office', 'users')
four = t.img('four', 'Four of the team around one laptop', 'Reviewing work (landscape)', 'four men laptop project', 'users')

C_CASES = [
    ('Mzansi Eats', 'Brand & website', 'A new name, identity and ordering website for a family restaurant group with five branches.', '+38% online orders in three months', focus),
    ('Kopano Fitness', 'Social campaign', 'A January campaign on Instagram and TikTok, shot with real members in their own gyms.', '1,200 trial sign-ups in four weeks', headsets),
    ('Ubuntu Legal', 'Website', 'A clear, fast website with booking for a firm that used to rely on referrals only.', 'Enquiries doubled within six months', braids),
]

t.page('home', 'Home', [
    sig(hero('showreel', 'Brands that get chosen, not scrolled past.',
             'Brand identity, websites and social campaigns for African businesses — strategy first, then work people stop for. One team from the brief to the launch.',
             ('Start a project', '/brief'), ('See our work', '/work'), images=[desk, studio, brainstorm], facts=('Brand identity', 'Websites', 'Social campaigns')),
        kicker='Brand · Web · Social — Cape Town'),
    marquee('can', ['Brand strategy', 'Identity', 'Websites', 'Online shops', 'Social content', 'Campaigns', 'Photography', 'Copywriting']),
    cases(t, 'home', 'work', 'Selected work', 'The brief, what we made, and what changed for the business.', C_CASES + [
        ('Lekker Bakes', 'Packaging & social', 'Packaging for a home bakery moving into stores, with launch content.', 'Stocked in 14 stores in a year', hero_img)]),
    sig(cards(t, 'home', 'services', 'Services', 'What we do, and what it costs.', [
        ('Brand identity', 'Name, logo, colours, type and a guide your team can use.', brainstorm, 18000, '/brand'),
        ('Websites', 'Fast, clear sites that bring in enquiries and orders.', four, 25000, '/web'),
        ('Social', 'Monthly content and campaigns, planned and posted.', team, 9500, '/social')],
        intro='“From” prices so you can plan — every project is quoted in writing after a short call.'), layout='mosaic'),
    steps('process', 'How a project runs', [('Brief', 'A short call and a written scope with the price.'), ('Concepts', 'Two or three directions in two weeks.'),
                                            ('Build', 'Design, copy and development, reviewed weekly.'), ('Launch & grow', 'We launch it with you, then measure.')]),
    sig(image_text('studio', 'A small studio, on purpose', 'Eleven people in Woodstock — strategists, designers, writers and developers in one room. The people you meet at the pitch are the people who do the work.',
                   table, side='left', button=('About the studio', '/about')),
        layout='overlap', kicker='The studio', image2=huddle['src'], image2Alt=huddle['alt']),
    sig(offers(t, 'home', 'packages', 'Ways to start', [
        ('Launch', ['Logo and identity', 'Five-page website', 'Launch social posts'], 39000, False, 'Start with Launch', '/brief?service=Launch'),
        ('Grow', ['Brand refresh', 'Website with booking or a shop', 'Three months of social'], 75000, True, 'Start with Grow', '/brief?service=Grow'),
        ('Partner', ['A monthly team for brand, web and social', 'Campaign planning', 'Monthly report'], 32000, False, 'Talk about Partner', '/brief?service=Partner')],
        intro='Prices include VAT. Partner is per month, for at least six months.')),
    sig(said(t, 'home', 'Clients say', [
        ('They asked better questions about our business than our own board does.', 'Lindiwe S.', 'Founder, Mzansi Eats', 5),
        ('On time, on budget, and the campaign worked. Rare.', 'Pieter du T.', 'Marketing lead, Kopano Fitness', 5),
        ('Our new site books consultations while we sleep.', 'Adv. Naidoo', 'Partner, Ubuntu Legal', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Good to know', [('How long does a website take?', 'Six to ten weeks for most sites, from the brief to launch.'),
                                     ('Do we own the work?', 'Yes — every file and account is yours once the project is paid.'),
                                     ('Do you work outside Cape Town?', 'Yes, across South Africa and Africa, on video.')]),
        layout='split', kicker='Questions', intro='Timelines, ownership and working remotely.', linkLabel='All questions', linkHref='/faqs'),
    closing('brief', 'Start a project', 'Tell us what you’re building.', 'Five questions, two minutes. We reply within one working day with next steps and a rough budget.', handshake, 'Send a brief', '/brief', ('See our work', '/work')),
], seo_title='Branding, websites and social media agency in Cape Town — Northbound Studio',
   seo_description='Brand identity, websites and social campaigns for African businesses. Case studies with results, clear “from” prices and a two-minute brief.')


def c_hero(heading, text, photos):
    return sig(hero('showreel', heading, text, ('Start a project', '/brief'), ('See our work', '/work'), images=photos, facts=('Brand identity', 'Websites', 'Social campaigns')),
               kicker='Northbound Studio')


t.page('work', 'Work', [
    c_hero('Our work', 'The brief, what we made, and what changed.', [focus, headsets, braids]),
    cases(t, 'work', 'all', 'Case studies', 'A few recent projects.', C_CASES + [
        ('Lekker Bakes', 'Packaging & social', 'Packaging for a home bakery moving into stores, with launch content.', 'Stocked in 14 stores in a year', desk),
        ('Vula Tours', 'Website & booking', 'A booking website for a tour operator that took bookings by email.', 'Booking time cut from days to minutes', team)]),
])

t.page('services', 'Services', [
    c_hero('Services', 'Brand, web and social — on their own, or together.', [table, braids, headsets]),
    sig(cards(t, 'services', 'all', 'Services', 'Everything we do.', [
        ('Brand identity', 'Strategy, name, logo, colours and a brand guide.', focus, 18000, '/brand'), ('Websites', 'Sites, shops and booking, built to convert.', braids, 25000, '/web'),
        ('Social', 'Content, community and paid campaigns.', headsets, 9500, '/social'), ('Photography', 'Product, team and location shoots.', studio, 7500, '/brief'),
        ('Copywriting', 'Words for sites, ads and packaging.', desk, 4500, '/brief'), ('Strategy workshops', 'A day to agree who you are and who you’re for.', table, 12000, '/brief')]), layout='cards'),
])

t.page('brand', 'Brand', [
    c_hero('Brand identity', 'A name, a look and a voice people remember — and a guide so it stays consistent.', [focus, desk, table]),
    steps('brand', 'How we build a brand', [('Discover', 'Your customers, your rivals, your story.'), ('Define', 'Who you are and who you’re for.'), ('Design', 'Logo, colours, type and voice.'), ('Deliver', 'A brand guide and every file.')]),
])

t.page('web', 'Websites', [
    c_hero('Websites', 'Fast, clear and built to bring in enquiries, bookings and orders.', [braids, four, team]),
    features('web', 'Every site includes', [('phone', 'Phone first', 'Designed for the phone, then the laptop.'), ('sparkles', 'Fast', 'Light pages for mobile data.'),
                                            ('eye', 'Found on Google', 'Search basics done properly.'), ('star', 'Measured', 'See where enquiries come from.')]),
])

t.page('social', 'Social', [
    c_hero('Social media', 'Monthly content and campaigns, planned with you and posted for you.', [headsets, studio, huddle]),
    sig(offers(t, 'social', 'plans', 'Social plans', [
        ('Starter', ['12 posts a month', 'Two platforms', 'Monthly report'], 9500, False, 'Start Starter', '/brief?service=Social%20Starter'),
        ('Growth', ['20 posts and 4 short videos', 'Three platforms', 'Community replies', 'Monthly report'], 16500, True, 'Start Growth', '/brief?service=Social%20Growth')],
        intro='Per month, including VAT. Ad spend is paid directly to the platforms.')),
])

t.page('about', 'About', [
    c_hero('About the studio', 'Eleven people, one room, and work we’re proud to put our name on.', [hero_img, huddle, table]),
    statement('story', 'Our story', 'We started Northbound because great African businesses deserved brands as good as their products. We stay small so every client gets our best people.', signature='Thabo & Amira, founders'),
    sig(gallery('studio', 'The studio', [studio, desk, brainstorm, huddle, four, team]), layout='mosaic'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Timelines, budgets, ownership and how we work.', [four, team, desk]),
    faq('faq', 'Questions', [('How long does a website take?', 'Six to ten weeks.'), ('What budget do we need?', 'Brand from R18 000, websites from R25 000, social from R9 500 a month.'),
                             ('Do we own the work?', 'Yes, once paid.'), ('How do we pay?', 'A deposit to start, then by milestone.'),
                             ('Can you work with our team?', 'Yes — we often work alongside in-house marketers.'), ('Do you work outside Cape Town?', 'Yes, on video.')]),
])

t.page('brief', 'Start a project', [
    quote('Start a project', 'Five questions, two minutes. We reply within one working day.', ['Brand identity', 'Website', 'Social', 'Not sure yet'],
          questions=[('Budget', 'choice', ['Under R25 000', 'R25 000–R75 000', 'Over R75 000', 'Not sure'], 'no'), ('When do you need it?', 'date', '', 'no')],
          details='What are you building?', submit='Send my brief'),
    reach(t, 'brief', 'Rather talk?', 'Call or WhatsApp the studio.', 'Unit 7, The Woodstock Exchange, 66 Albert Road, Woodstock, Cape Town', '021 000 0038', '071 000 0038', 'hello@northbound.studio'),
], menu=False)
menu_items(t, [('Work', 'work'), ('Services', [('Brand', 'brand'), ('Websites', 'web'), ('Social', 'social'), ('All services', 'services')]), ('About', 'about'), ('FAQs', 'faqs')])
footer_links(t, [('FAQs', 'faqs'), ('Start a project', 'brief')])
t.write()

if __name__ == '__main__':
    write_slots()
