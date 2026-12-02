"""Fitness — Signature (Sprint 44): gym & class studio, personal trainer, yoga / pilates / dance studio.

Three looks: a dark, condensed-caps gym in volt lime (Athletic type, an impact opening, the week as a printed
programme); a bold personal coach in cobalt and flame (Technical type, a portrait opening with results); and a calm
boutique studio in plum and lilac on warm ivory (Couture type, a halo of three photos).
"""
from lib import *


def timetable(t, page, id, heading, rows, kicker='', intro='', note='', book=('', '')):
    """The weekly classes: empty for owners (their own classes go in); the example shows (day, start, end, class, teacher, level)."""
    b = blk(id, 'ClassTimetable', heading=heading, intro=intro, classes=[], note=note, bookLabel=book[0], bookHref=book[1],
            layout='agenda', kicker=kicker)
    t.sb(page, id, classes=[{'day': d, 'start': s, 'end': e, 'name': n, 'instructor': i, 'level': l} for d, s, e, n, i, l in rows])
    return b


# ───────────────────────── Gym & class studio — Signature impact (dark) ─────────────────────────
t = T('fitness', 'fitness-gym-studio', 'Gym & class studio', 1,
      'Signature impact: a dark, high-energy gym and class studio — huge words over a full-screen photo, class cards, '
      'the week’s programme, memberships, coaches and a free first class.',
      '#84CC16', '#BEF264', 'athletic', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Strength, conditioning and boxing classes in Braamfontein — coached, every session.'
t.button = ('Free first class', '/trial')
t.sample('Forge Athletic Club', 'Braamfontein')
t.footer_contact = dict(address='22 De Korte Street, Braamfontein, Johannesburg', phone='011 000 0013', whatsapp='071 000 0013',
                        instagram='forgeathletic', hours='Mon–Fri 05:00–21:00\nSat 06:00–14:00 · Sun 07:00–12:00')
hero_img = t.img('hero', 'A boxer training on the heavy bag', 'A powerful training moment in a dark gym (landscape)', 'boxer heavy bag dark gym', 'dumbbell')
strength = t.img('strength', 'Barbells racked on the gym floor', 'The strength floor with barbells (portrait)', 'barbells gym floor', 'dumbbell')
hiit = t.img('hiit', 'Battle ropes in a conditioning class', 'A conditioning workout with battle ropes (portrait)', 'battle ropes workout', 'activity')
boxing = t.img('boxing', 'A boxer in silhouette', 'Boxing training, dramatic light (portrait)', 'boxer silhouette training', 'zap')
ride = t.img('ride', 'An air bike sprint', 'Cardio: an air bike or rower sprint (portrait)', 'air bike gym', 'bike')
crew_img = t.img('crew', 'Members after a team workout', 'Members together in the gym (landscape)', 'two women gym confident', 'users')
floor = t.img('floor', 'The training floor in morning light', 'The gym’s training floor (landscape)', 'industrial gym interior', 'warehouse')
push = t.img('push', 'A member doing push-ups', 'A member mid-workout (landscape)', 'man push up gym', 'activity')
rope = t.img('rope', 'Climbing the rope', 'A rope climb (portrait)', 'rope climb gym', 'activity')
cls = t.img('class', 'A class training together in the studio', 'A group class in full flow (landscape)', 'group fitness class gym', 'users')
coach1 = t.img('coach-1', 'Coach Tumi between sets', 'A coach, portrait', 'black man coach gym portrait', 'user')
coach2 = t.img('coach-2', 'Coach Ayanda stretching', 'A coach stretching, portrait', 'man stretching gym', 'user')
bag = t.img('bag', 'A heavy bag in a dark gym', 'A moody heavy bag (landscape)', 'punching bag dark gym', 'zap')
weights = t.img('weights', 'Dumbbells on the rack', 'Dumbbells on a rack (landscape)', 'dumbbells rack dark', 'dumbbell')
PROGRAMME = [
    ('Monday', '05:30', '06:15', 'Forge HIIT', 'Tumi', 'All levels'), ('Monday', '12:15', '12:50', 'Lunch Burn', 'Ayanda', 'All levels'),
    ('Monday', '18:00', '19:00', 'Strength Club', 'Tumi', 'Intermediate'),
    ('Tuesday', '06:00', '06:45', 'Boxing Fundamentals', 'Neo', 'Beginner'), ('Tuesday', '18:30', '19:15', 'Engine (row & ride)', 'Ayanda', 'All levels'),
    ('Wednesday', '05:30', '06:15', 'Forge HIIT', 'Tumi', 'All levels'), ('Wednesday', '18:00', '19:00', 'Olympic Lifting', 'Tumi', 'Advanced'),
    ('Thursday', '06:00', '06:45', 'Boxing Conditioning', 'Neo', 'Intermediate'), ('Thursday', '18:30', '19:15', 'Mobility & Core', 'Ayanda', 'All levels'),
    ('Saturday', '08:00', '09:00', 'Saturday Team WOD', 'All coaches', 'All levels'),
]

t.page('home', 'Home', [
    promo('promo', 'Your first class is free — and December joiners pay no sign-up fee.', 'Book a free class', '/trial'),
    sig(hero('impact', 'Train hard. Leave stronger.', 'Coached strength, conditioning and boxing classes in the heart of Braamfontein — small groups, big energy, every level welcome.',
             ('Book a free class', '/trial'), ('See the programme', '/classes'), [hero_img],
             facts=('First class free', 'Max 14 per class', 'Open from 05:00')),
        kicker='Athletic club · Braamfontein'),
    marquee('classes-strip', ['Strength', 'HIIT', 'Boxing', 'Engine', 'Olympic lifting', 'Mobility']),
    cards(t, 'home', 'disciplines', 'Classes', 'Pick your fight', [
        ('Strength', 'Barbell, kettlebell and gymnastics — coached technique.', strength, 0, '/classes'),
        ('Conditioning', 'Intervals that leave nothing in the tank.', hiit, 0, '/classes'),
        ('Boxing', 'Pads, bags and footwork. No sparring needed.', boxing, 0, '/classes'),
        ('Engine', 'Rower, ski and air bike — your heart’s gym.', ride, 0, '/classes'),
    ], intro='Every class is coached, scaled to you and capped at 14 people.'),
    timetable(t, 'home', 'programme', 'This week at Forge', PROGRAMME, kicker='The programme',
              intro='Book online up to seven days ahead. Late cancellations lose the credit.', book=('Book a class', '/contact')),
    sig(image_text('community', 'A room that pushes you', 'Forge is a small club, not a factory: coaches who learn your name, members who cheer the last person to finish, and a Saturday team workout that ends with coffee.\n\nNew here? Your first session starts with a ten-minute chat about goals and injuries.', crew_img, side='left', button=('Meet the coaches', '/coaches')),
        layout='overlap', kicker='The club', image2=push['src'], image2Alt=push['alt']),
    sig(features('why', 'Why members stay', [
        ('users', 'Small classes', 'Never more than 14 — the coach sees every rep.'), ('award', 'Qualified coaches', 'Registered, first-aid trained and always learning.'),
        ('clock', 'Early & late', 'Classes from 05:30 and until 19:15.'), ('calendar', 'Book in seconds', 'App and WhatsApp reminders.'),
        ('heart', 'Every level', 'Every workout scaled to you.'), ('shield', 'Clean & safe', 'Fresh mats, chalk-free zone, lockers.')]),
        layout='numbered', kicker='The difference'),
    offers(t, 'home', 'plans', 'Memberships', [
        ('Unlimited', ['All classes', 'Open gym hours', 'Free InBody scan each quarter'], 899, True, 'Join', '/memberships'),
        ('8 classes a month', ['Any 8 classes', 'Open gym hours'], 649, False, 'Join', '/memberships'),
        ('Class pack of 10', ['Valid for 3 months', 'Share with a partner'], 950, False, 'Buy', '/memberships'),
    ]),
    sig(said(t, 'home', 'Members say', [('I’ve tried big gyms for years. Six months here and I deadlift my body weight.', 'Palesa M.', 'Member since 2024', 5),
                                        ('The 05:30 HIIT crew gets me out of bed. Coaches are next level.', 'Kabelo D.', 'Forge HIIT', 5),
                                        ('Boxing Fundamentals was the most fun I’ve had exercising.', 'Ruth A.', 'Boxing', 5)]), layout='band', kicker='Members'),
    sig(gallery('floor-gallery', 'The floor', [floor, weights, rope, cls, bag, coach2]), layout='editorial', kicker='Inside Forge'),
    sig(faq('faq', 'Before your first class', [('I’m not fit. Can I still come?', 'Yes — every class is scaled. Most members started unfit.'),
                                               ('What should I bring?', 'Water, a towel and closed shoes. We have showers and lockers.'),
                                               ('Is there a contract?', 'Month to month, with 30 days’ notice.')]),
        layout='split', kicker='Questions', intro='Fitness, kit and contracts.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('trial', 'Your first class is on us.', 'Book a free session — we’ll show you around and coach you through it.', 'Book a free class', '/trial'),
        layout='photo', kicker='Start', image=bag['src'], imageAlt=bag['alt']),
], seo_title='Gym and class studio in Braamfontein — strength, HIIT and boxing', seo_description='Coached strength, conditioning and boxing classes, max 14 people. First class free.')


def gym_hero(heading, text, button, photo):
    return sig(hero('impact', heading, text, button, images=[photo]), kicker='Forge Athletic Club')


t.page('classes', 'Classes', [
    gym_hero('The programme', 'Strength, conditioning, boxing and engine — all coached, all scaled.', ('Book a class', '/contact'), cls),
    timetable(t, 'classes', 'programme', 'The week', PROGRAMME, kicker='Timetable', note='Public holidays: one team workout at 08:00.', book=('Book a class', '/contact')),
    features('types', 'What each class is', [
        ('award', 'Strength Club', 'Squat, press and pull with a coach on your technique. 60 minutes.'), ('clock', 'Forge HIIT', 'Short, sharp intervals with bodyweight, kettlebells and rowers. 45 minutes.'),
        ('star', 'Boxing', 'Fundamentals for beginners; conditioning for the hooked. Gloves on loan.'), ('heart', 'Engine', 'Rower, ski and air bike intervals for your heart and lungs.'),
        ('leaf', 'Mobility & Core', 'Slow, deep work for hips, shoulders and backs.'), ('users', 'Saturday Team WOD', 'Partner workouts, music and coffee after.')]),
    text('levels', 'Which class should I start with?', 'If you’re new to training, start with Boxing Fundamentals or Mobility & Core in your first week, then add Forge HIIT. If you’ve lifted before, Strength Club will build on what you know, and our coaches will check your technique before adding weight.\n\nThe Olympic Lifting class is for members who have done at least a month of Strength Club. Not sure? Book your free first class and we’ll suggest a plan.'),
])

t.page('memberships', 'Memberships', [
    gym_hero('Memberships', 'Month to month. No joining fee in December.', ('Book a free class', '/trial'), floor),
    offers(t, 'memberships', 'plans', 'Choose your plan', [
        ('Unlimited', ['All classes', 'Open gym hours', 'Free InBody scan each quarter'], 899, True, 'Join', '/contact'),
        ('8 classes a month', ['Any 8 classes', 'Open gym hours'], 649, False, 'Join', '/contact'),
        ('Class pack of 10', ['Valid for 3 months', 'Share with a partner'], 950, False, 'Buy', '/contact'),
        ('Student', ['Unlimited classes', 'With a valid student card'], 599, False, 'Join', '/contact'),
    ]),
    faq('faq', 'Membership questions', [('Can I pause my membership?', 'Yes, up to two months a year for travel or injury.'), ('How do I cancel?', 'Give us 30 days’ notice by email or WhatsApp.'),
                                         ('Do you offer corporate rates?', 'Yes — 15% off for teams of five or more.')]),
])

t.page('coaches', 'Coaches', [
    gym_hero('The coaches', 'Qualified, first-aid trained and in your corner.', ('Book a free class', '/trial'), coach1),
    crew(t, 'coaches', 'Meet the team', 'Every class is led by one of them.', [('Tumi', 'Head coach', 'Strength and Olympic lifting. Ten years coaching.', 'coach-1'),
                                                                              ('Ayanda', 'Conditioning coach', 'Engine, mobility and returning-from-injury training.', 'coach-2'),
                                                                              ('Neo', 'Boxing coach', 'Former provincial amateur boxer.', 'boxing')]),
    image_text('standards', 'How we coach', 'Every session starts with a briefing and a warm-up, every movement is demonstrated, and every member gets a scale that fits the day. We’d rather you lift a little less with perfect form than chase a number and get hurt.', rope, side='left'),
])

t.page('trial', 'Free first class', [
    gym_hero('Your first class is free', 'Tell us a little about you and we’ll book you in.', ('See the programme', '/classes'), push),
    steps('how', 'How your free class works', [('Book', 'Choose a class or ask us to suggest one.'), ('Arrive 10 minutes early', 'A quick chat about goals and injuries.'),
                                                ('Train', 'Your coach scales every movement for you.'), ('Decide', 'Join, buy a pack — or just say thanks.')]),
    quote('Book your free class', 'We reply within a few hours.', ['Free first class'], questions=[('Which class would you like?', 'select', ['Forge HIIT', 'Strength Club', 'Boxing Fundamentals', 'Not sure — suggest one'], True),
                                                                                                   ('Any injuries we should know about?', 'text', [], False)]),
])

t.page('first-weeks', 'Your first month', [
    gym_hero('Your first month at Forge', 'A simple plan so the first four weeks stick.', ('Book a free class', '/trial'), ride),
    text('plan', 'Start with two or three classes a week', 'Your body adapts between sessions, not during them. In your first month, aim for two or three classes a week with at least a day between them. Mix one strength class, one conditioning class and one boxing or mobility class.\n\nExpect some stiffness for the first fortnight — it fades quickly. Sleep, water and protein at every meal make the biggest difference to how you feel.'),
    steps('weeks', 'Four weeks, step by step', [('Week 1', 'Two classes. Learn the warm-up and the basics.'), ('Week 2', 'Three classes. Ask your coach about your starting weights.'),
                                                ('Week 3', 'Add Engine or Mobility & Core.'), ('Week 4', 'An InBody scan and a chat about your next goal.')]),
], seo_title='Your first month at the gym — a simple plan', seo_description='How many classes to do, which ones, and what to expect in your first four weeks.', menu=False)

t.page('faqs', 'FAQs', [
    gym_hero('FAQs', 'Classes, memberships and the club.', ('Book a free class', '/trial'), weights),
    faq('faq', 'Questions', [('I’m not fit. Can I still come?', 'Yes — every class is scaled.'), ('Is there parking?', 'Secure parking next door, free for members after 17:00.'),
                             ('Do you have showers?', 'Yes, with lockers and towels for hire.'), ('Is there a contract?', 'Month to month, 30 days’ notice.'),
                             ('Can I bring a friend?', 'Yes — friends train free on Saturdays.'), ('Do you do personal training?', 'Yes, with any of our coaches.')]),
])

t.page('contact', 'Book & contact', [
    book('Book a class', 'Pick a class and reserve your spot.', mode='classes'),
    reach(t, 'contact', 'Contact the club', 'WhatsApp is quickest.', '22 De Korte Street, Braamfontein, Johannesburg', '071 000 0013'),
    open_hours(t, 'contact', [('05:00', '21:00')] * 5 + [('06:00', '14:00'), ('07:00', '12:00')]),
    directions('Find us', 'Opposite the university library, above the bike shop'),
], menu=False)
menu_items(t, [('Classes', 'classes'), ('Memberships', 'memberships'), ('Coaches', 'coaches'), ('FAQs', 'faqs'), ('Book', 'contact')])
footer_links(t, [('Classes', 'classes'), ('Your first month', 'first-weeks'), ('Free first class', 'trial'), ('Book', 'contact')])
t.write()

# ───────────────────────── Personal trainer — Signature portrait ─────────────────────────
t = T('fitness', 'fitness-personal-trainer', 'Personal trainer', 2,
      'Signature portrait: a bold personal coach — a portrait with your results, ways to train, a clear process, '
      'online coaching, real-feeling results and a free first call.',
      '#1D3FBF', '#FF6A3D', 'technical', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'One-to-one and online coaching for strength, fat loss and confidence — in Sandton, at home or anywhere.'
t.button = ('Free call', '/consult')
t.sample('Coach Kagiso', 'Sandton')
t.footer_contact = dict(address='Training at Sandton Fitness Studio, 9 Rivonia Road — or at your home', phone='071 000 0014', whatsapp='071 000 0014',
                        instagram='coachkagiso', hours='Mon–Fri 05:30–19:30\nSat 07:00–12:00')
portrait = t.img('portrait', 'Coach Kagiso in the gym', 'The coach, confident portrait (portrait)', 'black male personal trainer portrait gym', 'user')
greet = t.img('greet', 'A coach greeting a new client', 'Coach and client shaking hands (square)', 'trainer client handshake gym', 'handshake')
one = t.img('one-to-one', 'Coaching a client through a dumbbell lift', 'One-to-one coaching (portrait)', 'personal trainer client rowing machine', 'user')
outdoor = t.img('outdoor', 'A client with a medicine ball, mid-session', 'A client training (portrait)', 'personal trainer outdoor park dumbbell', 'trees')
online = t.img('online', 'Training at home with an online plan', 'Online coaching at home (portrait)', 'man plank laptop home workout', 'laptop')
plan = t.img('plan', 'Helping a client up after a set', 'Coach and client (landscape)', 'trainer client plan clipboard', 'clipboard')
form = t.img('form', 'A client focused between sets', 'A client in the gym (portrait)', 'trainer barbell technique woman', 'dumbbell')
support = t.img('support', 'Spotting a client’s dumbbell press', 'Supportive coaching moment (landscape)', 'trainer helping woman dumbbell', 'heart')
meals = t.img('meals', 'Simple meal prep in containers', 'Meal prep for the week (landscape)', 'meal prep containers rice vegetables', 'utensils')
couple = t.img('couple', 'A side plank at home, following an online plan', 'Training at home (landscape)', 'couple home workout laptop', 'users')
cta_img = t.img('cta', 'A strong finish to a session', 'An energetic training photo for the closing band (landscape)', 'personal trainer client dumbbell outdoor', 'activity')

t.page('home', 'Home', [
    sig(hero('portrait', 'Get strong. Feel confident. Keep it for life.', 'One-to-one and online coaching for busy people — a plan that fits your week, coaching that fixes your form, and someone in your corner.',
             ('Book a free call', '/consult'), ('Ways to train', '/coaching'), [portrait, greet],
             facts=('300+ clients coached', '8 years coaching', '4.9 average rating')),
        kicker='Personal trainer · Sandton & online'),
    statement('promise', 'My promise', 'No shouting, no crash diets, no shame. Just a plan you can actually follow — and the coaching to make it work.',
              link=('My story', '/about')),
    cards(t, 'home', 'ways', 'Ways to train', 'Coaching that fits your life', [
        ('One-to-one', 'At the studio or your home, 45 or 60 minutes.', one, 450, '/coaching'),
        ('Small group', 'Two to four friends, one coach, shared cost.', outdoor, 220, '/coaching'),
        ('Online coaching', 'Your plan in an app, weekly check-ins.', online, 1200, '/online'),
    ], intro='Every option starts with a free 20-minute call.'),
    steps('process', 'How it works', [('Free call', 'We talk goals, history and what’s worked before.'), ('Assessment', 'Movement, strength and a starting point.'),
                                          ('Your plan', 'Training and simple nutrition habits that fit your week.'), ('Check in', 'Weekly, so progress never stalls.')]),
    sig(image_text('method', 'Strength first, always', 'Almost every goal — fat loss, energy, a stronger back, a better golf swing — gets easier when you get stronger. I build every plan around four or five big movements done well, then add conditioning and mobility.\n\nYou’ll always know why you’re doing an exercise, and what “good” looks like.', form, side='left', button=('How I coach', '/coaching')),
        layout='overlap', kicker='The method', image2=support['src'], image2Alt=support['alt']),
    sig(features('results', 'What clients get', [
        ('award', 'Stronger in 8 weeks', 'Most clients add 20% to their main lifts.'), ('heart', 'Less back pain', 'Core and hip work in every plan.'),
        ('clock', 'Three hours a week', 'Plans built around real diaries.'), ('smile', 'Food without rules', 'Habits, not meal plans you’ll quit.'),
        ('check', 'Form you can trust', 'Video feedback between sessions.'), ('message', 'A coach on WhatsApp', 'Questions answered within a day.')]),
        layout='numbered', kicker='Results'),
    offers(t, 'home', 'packages', 'Packages', [
        ('Starter', ['Assessment', '4 one-to-one sessions', 'Your first plan'], 1690, False, 'Book a call', '/consult'),
        ('Transform 12', ['12 weeks', '2 sessions a week', 'Nutrition habits coaching', 'Weekly check-ins'], 9600, True, 'Book a call', '/consult'),
        ('Online', ['Plan in the app', 'Video form checks', 'Weekly check-in call'], 1200, False, 'Book a call', '/online'),
    ]),
    sig(said(t, 'home', 'Client stories', [('Down 11 kg in five months and I can do push-ups from the floor for the first time in my life.', 'Naledi K.', 'Transform 12', 5),
                                           ('Kagiso fixed my squat and my back pain in the same month.', 'Johan P.', 'One-to-one', 5),
                                           ('Online coaching that actually feels personal.', 'Amina S.', 'Online coaching', 5)]), layout='spotlight', kicker='Clients'),
    sig(faq('faq', 'Questions', [('I’ve never trained before. Is that OK?', 'Most of my clients hadn’t. We start where you are.'),
                                 ('Do you come to my home?', 'Yes, in Sandton, Bryanston and Rosebank — I bring the kit.'),
                                 ('Will I get a meal plan?', 'You’ll get simple habits and recipes rather than a strict plan.')]),
        layout='split', kicker='Questions', intro='Beginners, home sessions and food.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('consult', 'Your first step is a free call.', '20 minutes, no pressure — just a plan for where to start.', 'Book a free call', '/consult'),
        kicker='Start', image=cta_img['src'], imageAlt=cta_img['alt']),
], seo_title='Personal trainer in Sandton and online — strength and fat loss', seo_description='One-to-one, small group and online coaching. Free 20-minute call to plan your start.')
t.sb('home', 'promise', signature='Kagiso Ndlovu, personal trainer')


def pt_hero(heading, text, button, a, b):
    return sig(hero('portrait', heading, text, button, images=[a, b]), kicker='Coach Kagiso')


t.page('coaching', 'Ways to train', [
    pt_hero('Ways to train', 'At the studio, at home, outdoors or online.', ('Book a free call', '/consult'), one, plan),
    priced(t, 'coaching', 'prices', 'Prices', [('One-to-one — 60 min', 'At the studio or your home.', '60 min', 450), ('One-to-one — 45 min', '', '45 min', 380),
                                               ('Pack of 10 sessions', 'Valid for 3 months.', '', 4200), ('Small group — per person', 'Two to four people.', '60 min', 220),
                                               ('Assessment', 'Movement screen, strength tests and a plan.', '75 min', 550)]),
    text('which', 'Which option is right for me?', 'If you’re new to training, recovering from an injury or want the fastest progress, start one-to-one: two sessions a week for the first eight weeks. If you train well on your own but want a plan and accountability, online coaching gives you both at a lower price.\n\nSmall group sessions are ideal for friends or couples with similar goals — the energy is great and the cost is shared.'),
    image_text('outdoor', 'Small-group sessions', 'Train with two or three friends: one coach, shared cost and plenty of energy — at the studio, or outdoors in Delta Park when the weather is kind.', outdoor, side='left'),
])

t.page('online', 'Online coaching', [
    pt_hero('Online coaching', 'Your plan in an app, video form checks and a weekly call.', ('Book a free call', '/consult'), online, couple),
    steps('how', 'How online coaching works', [('Free call', 'Goals, equipment and schedule.'), ('Your programme', 'In the app, with videos for every exercise.'),
                                               ('Train & film', 'Send clips for form feedback.'), ('Weekly check-in', 'A 15-minute call to adjust the plan.')]),
    features('included', 'What’s included', [('phone', 'Training app', 'Workouts, videos and progress charts.'), ('camera', 'Form checks', 'Feedback on your videos within 24 hours.'),
                                             ('message', 'WhatsApp support', 'Questions answered within a day.'), ('calendar', 'Weekly call', '15 minutes to review and adjust.')]),
    image_text('home-gym', 'No gym? No problem', 'Plans can use a full gym, a pair of dumbbells, or just your body weight and a resistance band.', couple, side='left'),
])

t.page('nutrition', 'Food & habits', [
    pt_hero('Food without rules', 'Simple habits that make training pay off.', ('Book a free call', '/consult'), meals, plan),
    text('habits', 'Five habits that matter more than any diet', 'Eat protein at every meal — a palm-sized portion of meat, fish, eggs, beans or yoghurt. Fill half your plate with vegetables. Drink water before coffee. Prepare two or three lunches on a Sunday. And sleep seven hours on most nights.\n\nI don’t hand out strict meal plans because almost nobody follows them for long. Instead, we add one habit at a time and track how it’s going in your weekly check-in.'),
    image_text('prep', 'Sunday meal prep', 'An hour on Sunday saves money and decisions all week: a tray of roast vegetables, a pot of rice or beans, and a protein for three lunches.', meals, side='left'),
], seo_title='Nutrition habits for training — no strict diets', seo_description='Five simple food habits that make training work, and how to meal prep in an hour.', menu=False)

t.page('about', 'About', [
    pt_hero('Hi, I’m Kagiso', 'Personal trainer since 2018, helping busy people get strong.', ('Book a free call', '/consult'), portrait, form),
    text('story', 'My story', 'I started training to fix a bad back from years of desk work. A good coach changed everything — and I decided that’s what I wanted to be. Since 2018 I’ve coached more than 300 people, from first-timers to marathon runners.\n\nI believe in strength training for everyone, simple food habits and never making anyone feel out of place in a gym.'),
    accreditations('Qualifications', [('Registered with REPSSA', 'Personal trainer, level 5'), ('Strength & conditioning certificate', ''),
                                      ('Pre- and post-natal training', ''), ('First aid & CPR', 'Renewed every two years')]),
    image_text('approach', 'Coaching, not cheering', 'You’ll get clear instructions, honest feedback and a plan that adapts — not just someone counting reps.', support, side='left'),
])

t.page('results', 'Results', [
    pt_hero('Client results', 'Real people, real diaries, steady progress.', ('Book a free call', '/consult'), greet, support),
    said(t, 'results', 'Client stories', [('Down 11 kg in five months and I can do push-ups from the floor.', 'Naledi K.', 'Transform 12', 5),
                                          ('Fixed my squat and my back pain in the same month.', 'Johan P.', 'One-to-one', 5),
                                          ('Online coaching that actually feels personal.', 'Amina S.', 'Online coaching', 5),
                                          ('At 58 I’m stronger than I was at 40.', 'Brenda L.', 'Small group', 5)]),
    stats('numbers', 'By the numbers', [('300+', 'clients coached'), ('20%', 'average strength gain in 8 weeks'), ('4.9', 'average rating'), ('8', 'years coaching')]),
])

t.page('faqs', 'FAQs', [
    pt_hero('FAQs', 'Training, booking and payment.', ('Book a free call', '/consult'), plan, one),
    faq('faq', 'Questions', [('I’ve never trained. Is that OK?', 'Yes — we start where you are.'), ('Do you come to my home?', 'In Sandton, Bryanston and Rosebank.'),
                             ('How do I pay?', 'EFT or card, per pack or monthly.'), ('What if I miss a session?', 'Free to move with 24 hours’ notice.'),
                             ('Do you train women during pregnancy?', 'Yes — I’m qualified in pre- and post-natal training.'), ('Can I train with a friend?', 'Yes, in small group sessions.')]),
])

t.page('consult', 'Free call', [
    book('Book a free 20-minute call', 'Choose a time that suits you.'),
    reach(t, 'consult', 'Or message me', 'I reply within a day.', 'Sandton Fitness Studio, 9 Rivonia Road', '071 000 0014'),
], menu=False)
menu_items(t, [('Ways to train', 'coaching'), ('Online', 'online'), ('Results', 'results'), ('About', 'about'), ('FAQs', 'faqs'), ('Free call', 'consult')])
footer_links(t, [('Ways to train', 'coaching'), ('Food & habits', 'nutrition'), ('Free call', 'consult')])
t.write()

# ───────────────────────── Yoga, pilates & dance — Signature halo ─────────────────────────
t = T('fitness', 'fitness-yoga-dance', 'Yoga, pilates & dance studio', 3,
      'Signature halo: a calm boutique studio — words above three photos, classes as cards, the week’s programme, '
      'an intro offer, teachers and booking.',
      '#4A3352', '#B9A3D0', 'couture', 'round')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Yoga, reformer pilates and barre in Gardens, Cape Town — small classes, warm teachers.'
t.button = ('Book a class', '/booking')
t.sample('Still Point Studio', 'Gardens, Cape Town')
t.footer_contact = dict(address='3 Kloof Nek Road, Gardens, Cape Town', phone='021 000 0015', whatsapp='071 000 0015',
                        instagram='stillpointstudio', hours='Mon–Fri 06:00–20:00\nSat–Sun 07:30–12:30')
flow = t.img('flow', 'A yoga class flowing together', 'A yoga class in a bright studio (portrait)', 'yoga class studio group', 'flower-2')
reformer = t.img('reformer', 'A student balancing in a calm studio', 'A calm, strong pose (portrait)', 'pilates reformer woman studio', 'activity')
room = t.img('room', 'The reformer studio in morning light', 'The pilates studio interior (portrait)', 'pilates studio reformers interior', 'home')
yoga = t.img('yoga', 'Arms raised in a yoga class', 'Yoga class (portrait)', 'yoga class raised arms', 'flower-2')
pilates = t.img('pilates', 'A reformer session', 'Reformer class (portrait)', 'reformer pilates class', 'activity')
barre = t.img('barre', 'A seated twist on the mat', 'A yoga twist (portrait)', 'ballet dancers stretching studio', 'music')
calm = t.img('calm', 'A class resting in meditation', 'Meditation or savasana (portrait)', 'yoga class meditation', 'moon')
teacher = t.img('teacher', 'A teacher helping a student into a handstand', 'A teacher assisting a student (portrait)', 'yoga teacher assist handstand', 'user')
mats = t.img('mats', 'Mats and blankets ready for class', 'A calm studio set up for class (landscape)', 'yoga studio mats blankets', 'home')
dance = t.img('dance', 'A dance class in full flow', 'An energetic dance class (landscape)', 'dance class women studio', 'music')
group = t.img('group', 'The studio community together', 'Students and teachers together (landscape)', 'group reformer pilates', 'users')
hall = t.img('hall', 'The yoga room with natural light', 'The yoga room (landscape)', 'yoga studio natural light', 'home')
duo = t.img('duo', 'A side plank by the window', 'A student practising (landscape)', 'ballet dancers studio practice', 'music')
roll = t.img('roll', 'Students rolling out their mats', 'Students getting ready for class (landscape)', 'rolling yoga mats class', 'users')
WEEK = [
    ('Monday', '06:30', '07:20', 'Reformer Foundations', 'Lara', 'Beginner'), ('Monday', '18:00', '19:00', 'Slow Flow Yoga', 'Mpho', 'All levels'),
    ('Tuesday', '07:00', '07:50', 'Reformer Sculpt', 'Lara', 'Intermediate'), ('Tuesday', '18:30', '19:20', 'Barre', 'Jess', 'All levels'),
    ('Wednesday', '06:30', '07:30', 'Vinyasa', 'Mpho', 'Intermediate'), ('Wednesday', '19:00', '20:00', 'Contemporary Dance', 'Jess', 'All levels'),
    ('Thursday', '07:00', '07:50', 'Reformer Foundations', 'Lara', 'Beginner'), ('Thursday', '18:00', '19:15', 'Yin & Breath', 'Mpho', 'All levels'),
    ('Saturday', '08:00', '09:00', 'Weekend Flow', 'Mpho', 'All levels'), ('Sunday', '09:00', '09:50', 'Reformer Sculpt', 'Lara', 'Intermediate'),
]

t.page('home', 'Home', [
    promo('promo', 'New here? Three classes for R350 in your first 14 days.', 'Start here', '/new'),
    sig(hero('halo', 'Move well. Breathe deeper.', 'Yoga, reformer pilates and barre in small, warm classes at the foot of Kloof Nek — come back to yourself, with teachers who know your name.',
             ('Book a class', '/booking'), ('New students', '/new'), [flow, reformer, room],
             facts=('Max 10 per class', 'Beginners always welcome', 'Mats, towels & grip socks provided')),
        kicker='Yoga · Pilates · Barre · Gardens'),
    statement('promise', 'The studio', 'A light-filled room, a teacher who notices, and an hour that belongs to you. Come as you are — we’ll meet you there.',
              link=('Meet the teachers', '/teachers')),
    cards(t, 'home', 'classes', 'Classes', 'Find your practice', [
        ('Yoga', 'Slow flow, vinyasa and yin — breath first.', yoga, 160, '/classes'),
        ('Reformer pilates', 'Strength and control on the machine.', pilates, 220, '/classes'),
        ('Barre & dance', 'Ballet-inspired strength and joyful movement.', dance, 160, '/classes'),
    ], intro='Small classes, every level, seven days a week.'),
    timetable(t, 'home', 'week', 'This week', WEEK, kicker='Timetable', intro='Book up to 14 days ahead. Free to cancel until 12 hours before.', book=('Book a class', '/booking')),
    sig(image_text('new', 'New to the studio?', 'Your first fourteen days are about finding what you love. Try a reformer class, a yoga flow and barre — three classes for R350 — and your teacher will help you set up and adjust.\n\nArrive ten minutes early for your first class; grip socks are on us.', mats, side='left', button=('Start here', '/new')),
        layout='overlap', kicker='Intro offer', image2=calm['src'], image2Alt=calm['alt']),
    offers(t, 'home', 'passes', 'Passes', [
        ('Intro offer', ['3 classes in 14 days', 'Any class type'], 350, True, 'Start here', '/new'),
        ('10 classes', ['Valid for 3 months', 'Yoga, reformer and barre'], 1750, False, 'Buy', '/pricing'),
        ('Unlimited monthly', ['All classes', 'Priority booking'], 1450, False, 'Join', '/pricing'),
    ]),
    sig(crew(t, 'home', 'Your teachers', 'Small classes, real attention.', [('Lara', 'Pilates lead', 'Comprehensive reformer certification; ten years teaching.', 'teacher'),
                                                                            ('Mpho', 'Yoga teacher', '500-hour trained; slow flow and yin.', 'calm'),
                                                                            ('Jess', 'Barre & dance', 'Former company dancer; joyful, precise classes.', 'barre')]),
        layout='portraits', kicker='Teachers'),
    sig(said(t, 'home', 'Students say', [('The calmest hour of my week, and the strongest my back has felt in years.', 'Fiona R.', 'Reformer Foundations', 5),
                                         ('Mpho’s Yin class has fixed my sleep.', 'Zinhle M.', 'Yin & Breath', 5),
                                         ('I came for barre and stayed for the people.', 'Carmen D.', 'Barre', 5)]), layout='spotlight', kicker='Students'),
    sig(faq('faq', 'Questions', [('I’ve never done pilates. Where do I start?', 'Reformer Foundations — it teaches the machine and the basics.'),
                                 ('What should I wear?', 'Comfortable, fitted clothes. Grip socks for reformer — we’ll lend you a pair.'),
                                 ('Can I come if I’m pregnant?', 'Yes, with your doctor’s OK — tell your teacher before class.')]),
        layout='split', kicker='Good to know', intro='Beginners, clothing and pregnancy.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Your mat is waiting.', 'Book a class in under a minute.', 'Book a class', '/booking'),
        layout='photo', kicker='Book', image=hall['src'], imageAlt=hall['alt']),
], seo_title='Yoga, reformer pilates and barre studio in Gardens, Cape Town', seo_description='Small yoga, reformer pilates and barre classes. Beginners welcome — three classes for R350.')
t.sb('home', 'promise', signature='Lara Jacobs, founder')


def yo_hero(heading, text, button, a, b, c):
    return sig(hero('halo', heading, text, button, images=[a, b, c]), kicker='Still Point Studio')


t.page('classes', 'Classes', [
    yo_hero('Our classes', 'Yoga, reformer pilates, barre and dance — for every body.', ('Book a class', '/booking'), yoga, pilates, barre),
    features('types', 'Class guide', [
        ('flower', 'Slow Flow Yoga', 'Gentle sequences linked to the breath. Great for beginners.'), ('sparkles', 'Vinyasa', 'A stronger, faster flow for those with some practice.'),
        ('leaf', 'Yin & Breath', 'Long holds and breathwork to calm the nervous system.'), ('star', 'Reformer Foundations', 'Learn the machine and the principles of pilates.'),
        ('gem', 'Reformer Sculpt', 'A stronger reformer class for regulars.'), ('heart', 'Barre & Dance', 'Ballet-inspired strength and joyful choreography.')]),
    text('choose', 'Which class should I try first?', 'If you’re new to movement or recovering from an injury, start with Reformer Foundations or Slow Flow Yoga — both are slow enough to learn properly. If you want to feel stronger quickly, add Reformer Sculpt after two or three Foundations classes.\n\nBarre and Contemporary Dance are open to everyone; no dance background needed. Yin & Breath pairs beautifully with any of the stronger classes and is the best class for better sleep.'),
])

t.page('timetable', 'Timetable', [
    yo_hero('Timetable', 'Seven days a week, mornings and evenings.', ('Book a class', '/booking'), room, flow, group),
    timetable(t, 'timetable', 'week', 'The week', WEEK, kicker='Timetable', note='Public holidays: Weekend Flow at 08:00 only.', book=('Book a class', '/booking')),
])

t.page('pricing', 'Pricing', [
    yo_hero('Pricing', 'Passes for every rhythm.', ('Start here', '/new'), mats, reformer, hall),
    offers(t, 'pricing', 'passes', 'Passes', [
        ('Intro offer', ['3 classes in 14 days', 'Any class type'], 350, True, 'Start here', '/new'),
        ('Single class', ['Yoga or barre', 'Reformer R220'], 160, False, 'Book', '/booking'),
        ('10 classes', ['Valid for 3 months', 'Yoga, reformer and barre'], 1750, False, 'Buy', '/booking'),
        ('Unlimited monthly', ['All classes', 'Priority booking'], 1450, False, 'Join', '/booking'),
    ]),
    faq('faq', 'Pass questions', [('Can I share a pass?', 'Class packs can be shared with one other person.'), ('Can I freeze my membership?', 'Yes, for travel or injury, up to six weeks a year.')]),
])

t.page('new', 'New students', [
    yo_hero('New to the studio', 'Three classes for R350 in your first 14 days.', ('Book your first class', '/booking'), roll, calm, mats),
    steps('first', 'Your first class', [('Book online', 'Choose any class marked Beginner or All levels.'), ('Arrive 10 minutes early', 'We’ll show you around and set you up.'),
                                        ('Tell your teacher', 'About injuries, pregnancy or anything we should know.'), ('Enjoy the rest', 'Stay for tea after class.')]),
    text('expect', 'What to expect', 'Classes are small — never more than ten people — so your teacher can help you adjust. Reformer classes use spring-loaded machines that support you as you build strength; your teacher will explain every setting.\n\nYoga classes begin and end with a few minutes of stillness. There’s no need to be flexible; flexibility comes with practice.'),
])

t.page('teachers', 'Teachers', [
    yo_hero('Our teachers', 'Warm, precise and endlessly curious.', ('Book a class', '/booking'), teacher, calm, barre),
    crew(t, 'teachers', 'Meet the team', '', [('Lara', 'Founder & pilates lead', 'Comprehensive reformer certification; ten years teaching.', 'teacher'),
                                              ('Mpho', 'Yoga teacher', '500-hour trained in vinyasa and yin.', 'calm'),
                                              ('Jess', 'Barre & dance', 'Former company dancer.', 'barre')]),
    gallery('studio', 'The studio', [hall, room, group, dance, duo, mats]),
])

t.page('faqs', 'FAQs', [
    yo_hero('FAQs', 'Classes, bookings and what to bring.', ('Book a class', '/booking'), roll, flow, room),
    faq('faq', 'Questions', [('What should I bring?', 'Water. Mats, towels and grip socks are provided.'), ('How do I cancel?', 'Free until 12 hours before class.'),
                             ('Is there parking?', 'Street parking on Kloof Nek Road and a garage across the road.'), ('Do you have showers?', 'Two, with towels.'),
                             ('Can I come if I’m pregnant?', 'Yes, with your doctor’s OK.'), ('Are classes suitable for men?', 'Absolutely — about a third of our students are men.')]),
])

t.page('booking', 'Book', [
    book('Book a class', 'Choose a class and reserve your spot.', mode='classes'),
    reach(t, 'booking', 'Contact the studio', 'Questions about classes or private sessions.', '3 Kloof Nek Road, Gardens, Cape Town', '071 000 0015'),
    directions('Find us', 'Above the bakery, opposite the park'),
], menu=False)
menu_items(t, [('Classes', 'classes'), ('Timetable', 'timetable'), ('Pricing', 'pricing'), ('New students', 'new'), ('Teachers', 'teachers'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Timetable', 'timetable'), ('New students', 'new'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
