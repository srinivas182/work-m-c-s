"""Education & training — Signature (Sprint 57): tutor & online classes, early-learning centre, driving school.

Judged against the ThemeForest education leaders (Eduma, MasterStudy, Kiddy, Kinder Heaven; Fast & Safe, DriCub, Coachzee
for driving schools): course grids, teacher profiles, pricing tables, timetables, counters, a sign-up form and a slider.
Their weaknesses for our market: a full LMS where a one-tutor business needs a clear timetable and a WhatsApp number;
nothing on CAPS, matric rewrites, ECD registration or the K53 test; and fees hidden behind "contact us". Three looks:
  · a maths and science tutor in indigo and coral, the words on squared paper with a lesson plan (Modern type);
  · an early-learning centre in warm orange and mint, this week's photos pinned up with a note (Homely type);
  · a driving school in road red and lane yellow, a lesson package on a ticket beside the learner (Bold type).
Example content (fees, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Tutor & online classes — Signature blueprint ─────────────────────────
t = T('education-training', 'education-tutor', 'Tutor & online classes', 1,
      'Signature blueprint: a tutor — the words on squared paper with a lesson plan, subjects and grades, small groups and '
      'one-on-one, online classes, matric rewrites, fees and a free assessment.',
      '#3730A3', '#FB7185', 'modern', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Maths, physical science and accounting for Grades 8 to 12 — small groups in Protea Glen and live online classes, with a free assessment before you pay.'
t.button = ('Book a free assessment', '/assessment')
t.sample('Bright Minds Tutoring', 'Soweto')
t.footer_contact = dict(address='14 Protea Boulevard, Protea Glen, Soweto', phone='011 000 0057', whatsapp='072 000 0057',
                        email='learn@brightminds.co.za', hours='Mon–Thu 14:30–19:30\nSat 08:00–13:00')
u_hero = t.img('hero', 'Our tutor explaining a maths problem at the whiteboard', 'The tutor teaching (landscape)', 'black teacher whiteboard maths', 'graduation-cap')
u_smile = t.img('smile', 'Our tutor smiling with her lesson books', 'The tutor (portrait)', 'black teacher smiling books', 'user')
u_board = t.img('board', 'Writing the problem on the whiteboard', 'At the board (portrait)', 'teacher writing whiteboard', 'pencil')
u_help = t.img('help', 'Helping a learner through a problem at the table', 'One-on-one (landscape)', 'teacher helping students table', 'users')
u_group = t.img('group', 'A small group working through a worksheet', 'Small groups (landscape)', 'students worksheet table', 'users')
u_focus = t.img('focus', 'A learner working out a sum', 'Concentrating (landscape)', 'boy studying notebook', 'pencil')
u_friends = t.img('friends', 'Two learners chatting after class', 'After class (landscape)', 'students backpacks chatting', 'smile')
u_pair = t.img('pair', 'Two learners comparing answers', 'Working together (landscape)', 'students working together', 'users')
u_check = t.img('check', 'Checking a learner’s working', 'Checking work (landscape)', 'teacher checking student work', 'check')
u_five = t.img('five', 'A high five for a right answer', 'A win (landscape)', 'teacher high five student', 'star')
u_science = t.img('science', 'Learners labelling a diagram on the board', 'Science (landscape)', 'students biology diagram whiteboard', 'flask-conical')
u_class = t.img('class', 'A science class at the whiteboard', 'Science class (landscape)', 'teacher students science whiteboard', 'flask-conical')
u_online = t.img('online', 'A matric learner revising with her tutor', 'Matric revision (landscape)', 'tutor helping young woman study', 'laptop')
u_notes = t.img('notes', 'Revision notes and highlighters', 'Revision (portrait)', 'student revision notes', 'book-open')

FACTS_U = ('Grades 8–12, CAPS and IEB', 'Groups of 6 or fewer', 'Free assessment first')
t.page('home', 'Home', [
    sig(hero('blueprint', 'Maths makes sense here.', 'Maths, physical science and accounting for Grades 8 to 12 — in small groups in Protea Glen or live online, with a tutor who finds the gap and fills it.',
             ('Book a free assessment', '/assessment'), ('Subjects & fees', '/fees'), [u_hero], facts=FACTS_U),
        kicker='Tutoring · Soweto & online'),
    marquee('subjects', ['Mathematics', 'Maths Literacy', 'Physical Science', 'Life Sciences', 'Accounting', 'Matric rewrites', 'Exam prep']),
    cards(t, 'home', 'ways', 'How we teach', 'The right help for every learner', [
        ('Small groups', 'Six or fewer, twice a week.', u_group, 950, '/groups'),
        ('One-on-one', 'At our centre or at home.', u_help, 380, '/one-on-one'),
        ('Online classes', 'Live, recorded, with a shared whiteboard.', u_online, 750, '/online'),
    ], intro='Group fees are per month; one-on-one per hour.'),
    sig(features('method', 'Our method', [('eye', 'Find the gap', 'A free assessment shows exactly where marks are lost.'),
                                          ('award', 'Fill it', 'A plan for each learner, one topic at a time.'),
                                          ('message', 'Tell the parents', 'A WhatsApp report after every test.')]), layout='numbered', kicker='How it works'),
    sig(image_text('tutor', 'A teacher, not just a tutor', 'Mrs Zulu taught maths for 18 years before starting Bright Minds. She knows the CAPS curriculum inside out, marks like an examiner and has a way of making algebra feel obvious.', u_smile, side='right',
                   button=('About us', '/about')),
        layout='overlap', kicker='Your tutor', image2=u_board['src'], image2Alt=u_board['alt']),
    stats('numbers', 'Last year', [('+21%', 'average maths improvement'), ('94%', 'matric pass rate'), ('38', 'bachelor passes'), ('6', 'learners per group, at most')]),
    sig(priced(t, 'home', 'fees', 'Fees', [
        ('Group classes', 'Two 90-minute classes a week, one subject.', 'monthly', 950, False),
        ('One-on-one', 'At our centre, per hour.', '1 hr', 380, False),
        ('Online group', 'Two live classes a week, recordings included.', 'monthly', 750, False),
        ('Matric rewrite', 'Full-year programme, per subject.', '10 months', 6500, False)], intro='Siblings get 10% off.'), layout='board', kicker='Fees'),
    sig(said(t, 'home', 'Parents say', [('Lwazi went from 38% to 71% in maths in two terms. He actually likes it now.', 'Mrs Mokoena', 'Grade 10 parent', 5),
                                        ('The WhatsApp updates after every test mean I always know where she stands.', 'Mr Ndlovu', 'Grade 12 parent', 5),
                                        ('I rewrote maths and science and got into engineering. Thank you, Mrs Zulu.', 'Kabelo T.', 'Matric rewrite learner', 5)]), layout='spotlight', kicker='Results'),
    sig(faq('faq', 'Questions', [('Which syllabus do you follow?', 'CAPS for government schools and IEB for independent schools.'),
                                 ('What happens at the free assessment?', 'A 40-minute test and a chat about what your child finds hard — no obligation.'),
                                 ('Can my child join mid-year?', 'Yes — the assessment shows where to start.')]),
        layout='split', kicker='Good to know', intro='Syllabus, assessments and joining.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('assess', 'Find out where the marks are going.', 'A free 40-minute assessment, with a written plan.', 'Book a free assessment', '/assessment'),
        layout='photo', kicker='Start here', image=u_five['src'], imageAlt=u_five['alt']),
], seo_title='Maths and science tutor in Soweto and online — Bright Minds Tutoring', seo_description='Maths, physical science and accounting tutoring for Grades 8–12 in Protea Glen, Soweto, and online. Small groups, matric rewrites and a free assessment.')


def tu_hero(heading, text, photo, button=('Book a free assessment', '/assessment')):
    return sig(hero('blueprint', heading, text, button, images=[photo], facts=FACTS_U), kicker='Bright Minds Tutoring')


t.page('groups', 'Small groups', [
    tu_hero('Small groups', 'Six learners or fewer, grouped by grade and level.', u_group),
    steps('week', 'A week in a group', [('Monday', 'New topic, worked examples.'), ('Wednesday', 'Practice and questions.'),
                                        ('Every second Saturday', 'A test, marked like an exam.'), ('After each test', 'A WhatsApp report to parents.')]),
    text('times', 'Timetable', 'Grade 8–9 groups meet Monday and Wednesday at 15:00; Grade 10–11 at 16:30; Grade 12 at 18:00. Saturday morning groups run for learners who board or work during the week.'),
])

t.page('one-on-one', 'One-on-one', [
    tu_hero('One-on-one', 'For learners who need to catch up fast or go further.', u_help),
    sig(features('when', 'When one-on-one helps', [('clock', 'Catching up', 'After illness, a school change or a bad term.'), ('star', 'Aiming high', 'Olympiads, distinctions and bursary marks.'),
                                                   ('heart', 'Confidence', 'For learners who won’t ask questions in a group.')]), layout='numbered', kicker='One-on-one'),
    gallery('lessons', 'In lessons', [u_help, u_check, u_focus, u_pair]),
])

t.page('online', 'Online classes', [
    tu_hero('Online classes', 'Live classes with a shared whiteboard — anywhere in South Africa.', u_online),
    sig(features('how', 'How online works', [('phone', 'Any device', 'A phone, tablet or laptop and data for an hour.'), ('camera', 'Every class recorded', 'Watch again before tests.'),
                                             ('message', 'Questions any time', 'A WhatsApp group with your tutor.')]), layout='numbered', kicker='Online'),
    text('data', 'Data', 'A 90-minute class uses about 300 MB on video. Learners on a tight data budget can join with audio and the whiteboard only — about a third of that.'),
])

t.page('matric', 'Matric rewrites', [
    tu_hero('Matric rewrites', 'A full-year programme to rewrite maths, science or accounting.', u_notes),
    steps('rewrite', 'The rewrite year', [('Register', 'We help you register with the Department by the deadline.'), ('Rebuild', 'Grade 10–11 gaps first.'),
                                          ('Practise', 'Past papers every week from June.'), ('Write', 'Mock exams in September.')]),
    text('why', 'Why rewrite', 'A higher maths or science mark can be the difference between a diploma and a degree, or a bursary and none. Most of our rewrite learners improve by more than 20% in each subject.'),
])

t.page('fees', 'Subjects & fees', [
    tu_hero('Subjects & fees', 'Clear monthly fees — no registration fee, no contract.', u_class),
    sig(priced(t, 'fees', 'fees', 'Fees', [
        ('Group classes', 'Per subject, two classes a week.', 'monthly', 950, False), ('Online group', 'Per subject, two live classes a week.', 'monthly', 750, False),
        ('One-on-one', 'At our centre.', '1 hr', 380, False), ('One-on-one at home', 'Within 8 km.', '1 hr', 450, False),
        ('Exam prep bootcamp', 'Five days in the holidays.', '5 days', 1200, False), ('Matric rewrite', 'Per subject, full year.', '10 months', 6500, False)]),
        layout='menu', kicker='Fees'),
])

t.page('about', 'About', [
    tu_hero('About Bright Minds', 'Started in a dining room in 2015; now four tutors and a centre.', u_smile),
    statement('story', 'Our story', 'After eighteen years in a classroom of 45, I wanted to teach the way I always wished I could — a few learners, enough time, and a plan for each one.',
              signature='Nokuthula Zulu, founder'),
    sig(crew(t, 'about', 'The tutors', 'Qualified teachers and engineering students.', [
        ('Nokuthula Zulu', 'Maths', 'Eighteen years teaching CAPS maths.', 'smile'), ('Sibusiso Dlamini', 'Physical science', 'Final-year chemical engineering student.', 'class'),
        ('Ayanda Nkosi', 'Accounting', 'Chartered accountant (trainee).', 'board')]), layout='portraits', kicker='People'),
])

t.page('faqs', 'FAQs', [
    tu_hero('FAQs', 'Syllabus, groups, online and payments.', u_friends),
    faq('faq', 'Questions', [('CAPS or IEB?', 'Both.'), ('How big are groups?', 'Six or fewer.'), ('Can I try a class?', 'The first class after your assessment is free.'),
                             ('How do I pay?', 'EFT or debit order, monthly.'), ('Do you help with homework?', 'Yes — bring it to any class.'), ('Is there a contract?', 'No, just a month’s notice.')]),
])

t.page('assessment', 'Free assessment', [
    quote('Book a free assessment', 'Tell us about your child — we’ll WhatsApp a time this week.', ['Mathematics', 'Maths Literacy', 'Physical Science', 'Accounting', 'Matric rewrite'],
          questions=[('Learner’s grade', 'choice', ['8', '9', '10', '11', '12', 'Rewrite'], True), ('School', 'short', [], False),
                     ('Latest report mark (%)', 'short', [], False), ('In person or online?', 'choice', ['In person', 'Online'], False)], submit='Book the assessment'),
    reach(t, 'assessment', 'Talk to us', 'WhatsApp is quickest.', '14 Protea Boulevard, Protea Glen, Soweto', '072 000 0057'),
], menu=False)
menu_items(t, [('Small groups', 'groups'), ('One-on-one', 'one-on-one'), ('Online', 'online'), ('Matric rewrites', 'matric'), ('Fees', 'fees'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Free assessment', 'assessment')])
t.write()

# ───────────────────────── Early-learning centre — Signature polaroid ─────────────────────────
t = T('education-training', 'education-early-learning', 'Early-learning centre', 2,
      'Signature polaroid: an early-learning centre — this week’s photos pinned up with a note of the facts, the day, '
      'classes by age, meals and safety, fees and a visit to book.',
      '#C2410C', '#86EFAC', 'homely', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'A registered early-learning centre in Tembisa for children from 6 months to 5 years — learning through play, three meals a day and teachers who love what they do.'
t.button = ('Book a visit', '/visit')
t.sample('Khula Early Learning Centre', 'Tembisa')
t.footer_contact = dict(address='22 Andrew Mapheto Drive, Tembisa', phone='011 000 0157', whatsapp='073 000 0057',
                        email='hello@khulaelc.co.za', hours='Mon–Fri 06:30–17:30')
l_draw = t.img('draw', 'A little girl smiling over her drawing', 'Drawing (portrait)', 'african girl drawing smiling school', 'palette')
l_grin = t.img('grin', 'A boy grinning at the window', 'Smiles (portrait)', 'african boy smiling window', 'smile')
l_write = t.img('write', 'A girl concentrating on her writing', 'Writing (portrait)', 'african girl writing desk', 'pencil')
l_window = t.img('window', 'Friends laughing together at the window', 'Friends (landscape)', 'african children smiling window', 'smile')
l_class = t.img('class', 'Friends at their desks in the classroom', 'The classroom (landscape)', 'african children classroom desks', 'users')
l_read = t.img('read', 'A teacher reading with a little one', 'Story time (portrait)', 'teacher reading child african', 'book-open')
l_blue = t.img('blue', 'A little girl in her blue uniform', 'Our learners (portrait)', 'african girl blue uniform', 'smile')
l_tap = t.img('tap', 'Washing hands and drinking at the tap', 'Hand washing (portrait)', 'african boy tap water', 'droplets')
l_arms = t.img('arms', 'A happy little girl with her arms wide', 'Joy (landscape)', 'african girl arms wide doorway', 'heart')
l_step = t.img('step', 'A boy sitting on the step after play', 'Outside (landscape)', 'african boy sitting step school', 'sun')
l_door = t.img('door', 'A girl peeping round the classroom door', 'Play (portrait)', 'african girl doorway uniform', 'smile')
l_teacher = t.img('teacher', 'A teacher helping children with their work', 'Our teachers (portrait)', 'teacher helping children africa', 'users')
l_garden = t.img('garden', 'Two boys playing outside', 'Outdoor play (portrait)', 'african boys playing outside', 'trees')

FACTS_L = ('Ages 6 months to 5 years', 'Open 06:30 to 17:30', 'Three meals a day')
t.page('home', 'Home', [
    sig(hero('polaroid', 'Where little ones grow.', 'A registered early-learning centre in Tembisa: learning through play, three cooked meals a day, and teachers who know every child by name — from 6 months to Grade R.',
             ('Book a visit', '/visit'), ('Our classes', '/classes'), [l_draw, l_grin, l_window], facts=FACTS_L),
        kicker='Early learning · Tembisa'),
    marquee('activities', ['Story time', 'Music & movement', 'Outdoor play', 'Art', 'Numbers', 'Letters', 'Nap time', 'isiZulu & English']),
    cards(t, 'home', 'classes', 'Our classes', 'A class for every age', [
        ('Babies', '6 to 18 months — cuddles, routines and first words.', l_read, 2100, '/classes'),
        ('Toddlers', '18 months to 3 years — play, potty and painting.', l_blue, 1850, '/classes'),
        ('Pre-school & Grade R', '3 to 6 years — ready for big school.', l_write, 1650, '/classes'),
    ], intro='Monthly fees, including meals and stationery.'),
    sig(features('safe', 'Safe and loved', [('shield', 'Registered & safe', 'DSD-registered, first-aid trained staff, a fenced and gated yard.'),
                                            ('heart', 'Small classes', 'One teacher for every 6 babies or 12 pre-schoolers.'),
                                            ('message', 'A photo every day', 'What they ate, how they slept and what they made.')]), layout='numbered', kicker='Peace of mind'),
    steps('day', 'A day at Khula', [('06:30', 'Drop-off and breakfast.'), ('09:00', 'Ring time, learning and play.'),
                                    ('12:00', 'A hot lunch, then nap time.'), ('15:00', 'Snack, outdoor play and home time.')]),
    sig(image_text('teachers', 'Teachers who love what they do', 'Every teacher has an ECD qualification and first-aid training, and most have been with us for more than five years. They speak isiZulu, Sepedi and English — so every child hears their home language.', l_teacher, side='left',
                   button=('Our teachers', '/about')),
        layout='overlap', kicker='Our teachers', image2=l_tap['src'], image2Alt=l_tap['alt']),
    stats('numbers', 'Since 2011', [('86', 'children'), ('9', 'qualified teachers'), ('1:6', 'babies to teachers'), ('4.9', 'average Google rating')]),
    sig(gallery('week', 'This week at Khula', [l_class, l_arms, l_door, l_step, l_garden, l_write]), layout='strip', kicker='Photos'),
    sig(said(t, 'home', 'Parents say', [('My daughter runs inside every morning. That tells me everything.', 'Palesa M.', 'Toddler class parent', 5),
                                        ('The daily photos on WhatsApp get me through my workday.', 'Thabo N.', 'Baby class parent', 5),
                                        ('Our son started Grade 1 reading and counting confidently.', 'The Mahlangu family', 'Grade R parents', 5)]), layout='band', kicker='Parents'),
    sig(faq('faq', 'Questions', [('Are you registered?', 'Yes, with the Department of Social Development, and we follow the national ECD curriculum.'),
                                 ('What do children eat?', 'Breakfast, a hot lunch and an afternoon snack, cooked fresh in our kitchen every day.'),
                                 ('Can I visit first?', 'Please do — come for an hour with your child and meet the teachers.')]),
        layout='split', kicker='Good to know', intro='Registration, meals and visits.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('visit', 'Come and see us.', 'Bring your little one for an hour and meet the teachers.', 'Book a visit', '/visit'),
        layout='photo', kicker='Visit', image=l_arms['src'], imageAlt=l_arms['alt']),
], seo_title='Crèche and pre-school in Tembisa — Khula Early Learning Centre', seo_description='Registered early-learning centre in Tembisa for children from 6 months to Grade R: learning through play, three meals a day and qualified teachers. Book a visit.')


def el_hero(heading, text, photos, button=('Book a visit', '/visit')):
    return sig(hero('polaroid', heading, text, button, ('Our classes', '/classes'), images=photos, facts=FACTS_L), kicker='Khula Early Learning Centre')


t.page('classes', 'Classes', [
    el_hero('Our classes', 'Babies, toddlers, pre-school and Grade R.', [l_blue, l_read, l_write]),
    sig(features('ages', 'By age', [('heart', 'Babies, 6–18 months', 'Routines, cuddles, tummy time and first words.'), ('smile', 'Toddlers, 18 months–3', 'Potty training, painting, songs and sharing.'),
                                    ('award', 'Pre-school & Grade R', 'Letters, numbers, shapes and getting ready for school.')]), layout='numbered', kicker='Classes'),
    text('curriculum', 'What they learn', 'We follow the National Curriculum Framework for children from birth to four, and the CAPS Grade R curriculum — through play, stories, songs and lots of time outside.'),
])

t.page('day', 'Our day', [
    el_hero('Our day', 'A gentle routine, from breakfast to home time.', [l_tap, l_step, l_garden]),
    steps('day', 'The day', [('06:30', 'Drop-off and breakfast.'), ('08:30', 'Ring time: weather, songs, news.'), ('09:00', 'Learning through play.'),
                             ('12:00', 'Lunch and nap.'), ('14:30', 'Art, music or movement.'), ('15:30', 'Snack, outdoor play, home.')]),
    text('meals', 'Meals', 'Breakfast porridge, a hot lunch — stews, mince, chicken, vegetables, pap or rice — and an afternoon snack of fruit or a sandwich. We cater for allergies and halaal diets; just tell us.'),
])

t.page('safety', 'Safety', [
    el_hero('Safety & health', 'Registered, first-aid trained and always watching.', [l_door, l_teacher, l_tap]),
    sig(features('safe', 'How we keep children safe', [('shield', 'Secure', 'Fenced, gated and signed in and out.'), ('heart', 'First aid', 'Every teacher trained and refreshed yearly.'),
                                                       ('check', 'Healthy', 'Hand washing before every meal; sick children rest at home.')]), layout='numbered', kicker='Safety'),
    accreditations('Registered', [('DSD', 'Registered partial-care facility'), ('ECD', 'Qualified practitioners'), ('Health', 'Municipal health certificate')]),
])

t.page('fees', 'Fees', [
    el_hero('Fees', 'Monthly fees including meals and stationery.', [l_class, l_write, l_draw]),
    sig(priced(t, 'fees', 'fees', 'Monthly fees', [
        ('Babies', '6 to 18 months, full day.', 'monthly', 2100, False), ('Toddlers', '18 months to 3 years, full day.', 'monthly', 1850, False),
        ('Pre-school', '3 to 5 years, full day.', 'monthly', 1650, False), ('Grade R', '5 to 6 years, full day.', 'monthly', 1650, False),
        ('Half day', 'Until 12:30, any age.', 'monthly', 1200, False), ('Registration', 'Once-off, includes a uniform T-shirt.', '', 450, False)]),
        layout='board', kicker='Fees'),
    text('pay', 'Paying', 'Fees are paid monthly by EFT or debit order by the 7th. Siblings get 10% off. Ask us about the Department’s ECD subsidy if your household qualifies.'),
])

t.page('about', 'About', [
    el_hero('About Khula', 'Khula means “grow”. We’ve been growing little ones since 2011.', [l_arms, l_grin, l_teacher]),
    statement('story', 'Our story', 'I started Khula in my garage with six children from our street. Many of those children are now in high school, and some of their younger brothers and sisters are with us today.',
              signature='Gugu Mahlangu, principal'),
    sig(crew(t, 'about', 'Our teachers', 'Qualified, first-aid trained and here for years.', [
        ('Gugu Mahlangu', 'Principal', 'ECD Level 5, 15 years in early learning.', 'teacher'), ('Lerato Sithole', 'Babies', 'Calm, patient and always singing.', 'read'),
        ('Kgomotso Mabena', 'Grade R', 'Gets them reading before big school.', 'class')]), layout='portraits', kicker='People'),
])

t.page('faqs', 'FAQs', [
    el_hero('FAQs', 'Registration, meals, sickness and fees.', [l_step, l_door, l_blue]),
    faq('faq', 'Questions', [('Are you registered?', 'Yes, with the DSD.'), ('From what age?', '6 months.'), ('What if my child is sick?', 'Please keep them home; we’ll call you if they become ill here.'),
                             ('Do you do aftercare?', 'Yes, until 17:30.'), ('Do I pack lunch?', 'No, all meals are included.'), ('Is there a waiting list?', 'For babies, sometimes — book a visit early.')]),
])

t.page('visit', 'Visit', [
    quote('Book a visit', 'Bring your little one for an hour — we’ll WhatsApp to confirm.', ['Babies', 'Toddlers', 'Pre-school', 'Grade R'],
          questions=[('Child’s age', 'short', [], True), ('When would they start?', 'date', [], False), ('Full day or half day?', 'choice', ['Full day', 'Half day'], False)],
          submit='Book my visit'),
    reach(t, 'visit', 'Find us', 'Opposite the community hall.', '22 Andrew Mapheto Drive, Tembisa', '073 000 0057'),
    open_hours(t, 'visit', [('06:30', '17:30')] * 5 + [('', ''), ('', '')]),
], menu=False)
menu_items(t, [('Classes', 'classes'), ('Our day', 'day'), ('Safety', 'safety'), ('Fees', 'fees'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book a visit', 'visit')])
t.write()

# ───────────────────────── Driving school — Signature ticket ─────────────────────────
t = T('education-training', 'education-driving-school', 'Driving school', 3,
      'Signature ticket: a driving school — a lesson package on a ticket beside the learner, licence codes, packages, '
      'the K53 test explained, instructors and lessons to book.',
      '#B91C1C', '#FDE047', 'bold', 'square')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Code 8, Code 10 and Code 14 lessons in Bloemfontein — patient instructors, dual-control cars and the K53 test booked for you.'
t.button = ('Book a lesson', '/booking')
t.sample('Tsela Driving School', 'Bloemfontein')
t.footer_contact = dict(address='45 Nelson Mandela Drive, Bloemfontein', phone='051 000 0057', whatsapp='074 000 0057',
                        email='learn@tseladriving.co.za', hours='Mon–Fri 07:00–18:00\nSat 07:00–14:00')
v_hero = t.img('hero', 'A learner driver at the wheel with his instructor beside him', 'A lesson (landscape)', 'learner driver instructor car', 'car')
v_wheel = t.img('wheel', 'Both hands on the wheel, eyes on the road', 'At the wheel (landscape)', 'learner driver steering wheel', 'car')
v_side = t.img('side', 'A lesson seen through the car window', 'Through the window (portrait)', 'learner driver car window', 'car')
v_lean = t.img('lean', 'The instructor leaning in with a tip', 'A tip from the instructor (portrait)', 'instructor leaning car window', 'message-circle')
v_laugh = t.img('laugh', 'Laughing after a good manoeuvre', 'A good lesson (landscape)', 'driver instructor laughing car', 'smile')
v_explain = t.img('explain', 'The instructor explaining the controls', 'Learning the controls (portrait)', 'instructor explaining car controls', 'users')
v_mirror = t.img('mirror', 'Checking the side mirror', 'Mirror check (portrait)', 'side mirror learner driver', 'eye')
v_hands = t.img('hands', 'Hands on the wheel at ten and two', 'Hands on the wheel (portrait)', 'hands steering wheel', 'car')
v_pair = t.img('pair', 'Instructor and learner side by side', 'Side by side (landscape)', 'instructor learner driver side by side', 'users')
v_out = t.img('out', 'The learner car out on the road', 'On the road (landscape)', 'car on road learner', 'car')
v_gear = t.img('gear', 'A hand on the gear lever', 'Changing gear (portrait)', 'hand gear lever car', 'cog')
v_focus = t.img('focus', 'Concentrating on a reverse', 'Concentration (landscape)', 'teen driver concentrating car', 'eye')
v_proud = t.img('proud', 'Proud behind the wheel', 'Confidence (portrait)', 'young driver proud car', 'award')

t.page('home', 'Home', [
    sig(hero('ticket', 'Pass first time. Drive for life.', 'Code 8, Code 10 and Code 14 lessons in Bloemfontein with patient, SAIDI-registered instructors, dual-control cars and the K53 test booked for you.',
             ('Book a lesson', '/booking'), ('See packages', '/packages'), [v_hero], facts=('Code 8 package · 10 lessons', 'Test booking & car for the test', 'R3,950 all in')),
        kicker='Driving school · Bloemfontein'),
    marquee('codes', ['Learner’s licence', 'Code 8', 'Code 10', 'Code 14', 'Refresher lessons', 'Nervous drivers', 'Automatic', 'Manual']),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Code 8 starter', ['5 lessons of 1 hour', 'Pick-up from home or work', 'K53 yard manoeuvres'], 1950, False, 'Book', '/booking'),
        ('Code 8 pass package', ['10 lessons', 'Test booking & mock test', 'Our car on test day'], 3950, True, 'Book', '/booking'),
        ('Code 10 package', ['10 lessons in a truck', 'Test booking', 'Our truck on test day'], 6800, False, 'Book', '/booking')])),
    sig(features('why', 'Why Tsela', [('users', 'Patient instructors', 'SAIDI-registered, calm and never shouting.'),
                                      ('car', 'Dual-control cars', 'Manual and automatic, serviced every month.'),
                                      ('check', 'Test booked for you', 'We book the test and bring the car.')]), layout='numbered', kicker='Why us'),
    steps('path', 'From learner’s to licence', [('Learner’s licence', 'Our online course and a booked test.'), ('Lessons', 'From the yard to busy roads.'),
                                               ('Mock test', 'The real K53 route, marked like the real thing.'), ('Driving test', 'Our car, our instructor waiting.')]),
    sig(image_text('nervous', 'Nervous? You’re in good hands', 'Half our learners tell us they’re scared of driving. We start in a quiet car park, go at your speed and only move to busy roads when you’re ready. Many of our best drivers were the most nervous on day one.', v_lean, side='right',
                   button=('Our instructors', '/instructors')),
        layout='overlap', kicker='Nervous drivers', image2=v_laugh['src'], image2Alt=v_laugh['alt']),
    stats('numbers', 'Last year', [('84%', 'first-time pass rate'), ('1,200+', 'learners taught'), ('7', 'instructors'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Learners say', [('I failed twice elsewhere. Passed first time with Tsela — the mock test was exactly like the real one.', 'Mpho L.', 'Code 8', 5),
                                         ('Mr Molefe never once raised his voice. I actually enjoyed learning.', 'Karabo S.', 'Code 8, nervous driver', 5),
                                         ('Got my Code 10 and a job as a delivery driver the same month.', 'Tshepo M.', 'Code 10', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need a learner’s licence first?', 'Yes — and our online course gets most learners through first time.'),
                                 ('How many lessons will I need?', 'Most complete beginners need 10 to 15; we’ll tell you honestly after the first lesson.'),
                                 ('Can I use your car for the test?', 'Yes, it’s included in every pass package.')]),
        layout='split', kicker='Good to know', intro='Learner’s, lessons and the test.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Your first lesson this week.', 'We’ll pick you up from home, work or campus.', 'Book a lesson', '/booking'),
        layout='photo', kicker='Booking', image=v_out['src'], imageAlt=v_out['alt']),
], seo_title='Driving school in Bloemfontein — Code 8, 10 and 14 lessons | Tsela', seo_description='Driving lessons in Bloemfontein for Code 8, Code 10 and Code 14 with patient SAIDI-registered instructors, dual-control cars and the K53 test booked for you.')


def ds_hero(heading, text, photo, facts=('Code 8 package · 10 lessons', 'Test booking & car for the test', 'R3,950 all in'), button=('Book a lesson', '/booking')):
    return sig(hero('ticket', heading, text, button, ('See packages', '/packages'), images=[photo], facts=facts), kicker='Tsela Driving School')


t.page('packages', 'Packages', [
    ds_hero('Packages & prices', 'Single lessons or a package with the test booked.', v_wheel),
    sig(priced(t, 'packages', 'prices', 'Prices', [
        ('Single lesson, Code 8', 'One hour, manual or automatic.', '1 hr', 380, False), ('Code 8 pass package', '10 lessons, test booking, our car.', '10 hrs', 3950, False),
        ('Code 10 lesson', 'One hour in a truck.', '1 hr', 650, False), ('Code 10 pass package', '10 lessons, test booking, our truck.', '10 hrs', 6800, False),
        ('Code 14 lesson', 'One hour in a rigid-plus-trailer.', '1 hr', 950, False), ('Learner’s licence course', 'Online, with test booking.', '', 450, False)]),
        layout='board', kicker='Prices'),
])

t.page('codes', 'Licence codes', [
    ds_hero('Which licence do you need?', 'Code 8 for cars, Code 10 for trucks, Code 14 for heavy trucks.', v_side,
            facts=('Code 8 · cars and bakkies', 'Code 10 · rigid trucks and buses', 'Code 14 · articulated trucks')),
    sig(features('codes', 'The codes', [('car', 'Code 8 (B)', 'Cars, bakkies and minibuses up to 3,500 kg.'), ('truck', 'Code 10 (C1)', 'Rigid trucks and buses up to 16,000 kg.'),
                                        ('truck', 'Code 14 (EC)', 'Articulated and heavy trucks — for long-distance driving work.')]), layout='numbered', kicker='Codes'),
    text('pdp', 'Driving for work', 'Taxi, bus and goods drivers also need a professional driving permit (PrDP). We can help you prepare the paperwork once you have your licence.'),
])

t.page('k53', 'The K53 test', [
    ds_hero('The K53 test, explained', 'What the examiner checks — and how we prepare you.', v_mirror),
    steps('test', 'On test day', [('Pre-trip inspection', 'Lights, tyres, mirrors and seat.'), ('Yard', 'Alley docking, parallel parking, the incline start.'),
                                  ('Road', 'About 25 minutes in traffic.'), ('Result', 'Told straight after — with the reasons.')]),
    text('mistakes', 'The mistakes that fail most learners', 'Rolling back on the incline, forgetting the blind-spot check, and stopping over the line at a stop street. We drill all three until they’re automatic.'),
])

t.page('instructors', 'Instructors', [
    ds_hero('Our instructors', 'Patient, registered and here for years.', v_pair),
    sig(crew(t, 'instructors', 'The team', 'Every instructor is SAIDI-registered and holds a PrDP.', [
        ('Thabo Molefe', 'Senior instructor', 'Twenty years teaching; famous for never shouting.', 'lean'), ('Lerato Mokoena', 'Code 8', 'Our nervous-driver specialist.', 'pair'),
        ('Sello Mofokeng', 'Code 10 & 14', 'Ex-long-distance trucker.', 'explain')]), layout='portraits', kicker='People'),
])

t.page('about', 'About', [
    ds_hero('About Tsela', '“Tsela” means road. We’ve taught Bloemfontein to drive since 2008.', v_proud),
    statement('story', 'Our story', 'I learnt to drive in my uncle’s bakkie on farm roads. When I opened Tsela I wanted every learner to feel as safe and calm as I did — and to pass the first time.',
              signature='Thabo Molefe, founder'),
    gallery('lessons', 'Lessons', [v_hero, v_focus, v_hands, v_gear, v_explain, v_proud]),
    accreditations('Registered', [('SAIDI', 'South African Institute of Driving Instructors'), ('PrDP', 'Every instructor'), ('Insured', 'Every car and learner')]),
])

t.page('faqs', 'FAQs', [
    ds_hero('FAQs', 'Learner’s, lessons, the test and payment.', v_focus),
    faq('faq', 'Questions', [('Do I need a learner’s?', 'Yes, before your first road lesson.'), ('How many lessons?', 'Usually 10 to 15 for beginners.'),
                             ('Manual or automatic?', 'Both — an automatic licence only lets you drive automatics.'), ('Do you pick up?', 'Yes, within Bloemfontein.'),
                             ('How do I pay?', 'EFT or card, per lesson or per package.'), ('What if I fail?', 'A free lesson before your retest.')]),
])

t.page('booking', 'Book', [
    book('Book a lesson', 'Choose a time — we’ll pick you up.'),
    reach(t, 'booking', 'Talk to us', 'WhatsApp for packages and test dates.', '45 Nelson Mandela Drive, Bloemfontein', '074 000 0057'),
], menu=False)
menu_items(t, [('Packages', 'packages'), ('Licence codes', 'codes'), ('The K53 test', 'k53'), ('Instructors', 'instructors'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
