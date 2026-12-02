"""Schools — Signature (Sprint 58): primary school, high school & college, skills academy & training centre.

Judged against the ThemeForest school leaders (Eduma, Kingster, Edumodo, Skilled, Academia): a slider, "why choose us"
icon boxes, an events list, a principal's message, counters, a staff grid, admissions and a contact form. Their
weaknesses for our market: no fees (or fees hidden in a PDF), nothing on CAPS or IEB, matric results, SETA accreditation,
learnerships or stipends, and admissions forms that ask for nothing a school actually needs. Three looks:
  · a primary school in maroon and gold, two round photos and a turning “admissions open” stamp (Friendly type);
  · a high school in royal purple and gold, matric results set as large as the screen allows (Classic type);
  · a skills academy in deep teal and orange, the steps from application to job along a tape measure (Office type).
Example content (fees, results, reviews, staff, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Primary school — Signature bakery (stamp) ─────────────────────────
t = T('school', 'school-primary', 'Primary school', 1,
      'Signature stamp: a primary school — two round photos and a turning “admissions open” stamp, the school day, '
      'academics and activities, fees, the staff and admissions step by step.',
      '#7F1D1D', '#FBBF24', 'friendly', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'An independent primary school in Polokwane for Grades R to 7 — small classes, CAPS with English and Sepedi, and aftercare until 17:30.'
t.button = ('Apply for 2027', '/admissions')
t.sample('Thabang Primary School', 'Polokwane')
t.footer_contact = dict(address='18 Hospital Street, Polokwane', phone='015 000 0058', whatsapp='076 000 0058',
                        email='admissions@thabangprimary.co.za', hours='School: Mon–Fri 07:30–14:00\nOffice: Mon–Fri 07:00–16:00')
p_hands = t.img('hands', 'A class with hands up to answer', 'Hands up (landscape)', 'classroom children raising hands teacher', 'school')
p_teacher = t.img('teacher', 'A teacher giving a high five', 'Our teachers (landscape)', 'teacher high five pupil', 'heart')
p_help = t.img('help', 'A teacher helping two learners at their desks', 'In class (landscape)', 'teacher helping pupils desks', 'users')
p_desk = t.img('desk', 'Learners working at their desks', 'Group work (portrait)', 'children working desks classroom', 'pencil')
p_board = t.img('board', 'Learners drawing a diagram on the board', 'At the board (landscape)', 'children whiteboard science', 'flask-conical')
p_maths = t.img('maths', 'A maths lesson at the whiteboard', 'Maths (landscape)', 'teacher maths whiteboard class', 'calculator')
p_listen = t.img('listen', 'Listening to the teacher', 'Listening (landscape)', 'pupils listening teacher', 'school')
p_write = t.img('write', 'A learner writing in her book', 'Writing (portrait)', 'girl writing book classroom', 'pencil')
p_friends = t.img('friends', 'Two friends with their school bags', 'Friends (landscape)', 'children backpacks talking', 'smile')
p_work = t.img('work', 'Working through a problem together', 'Together (landscape)', 'children working together classroom', 'users')
p_class = t.img('class', 'A busy classroom of learners in uniform', 'Classroom (landscape)', 'african classroom uniform', 'school')
p_smile = t.img('smile', 'Two learners smiling at their desk', 'Smiles (landscape)', 'african schoolgirls smiling desk', 'smile')
p_field = t.img('field', 'Learners playing soccer on the field', 'Sport (landscape)', 'children playing soccer field africa', 'trophy')
p_play = t.img('play', 'Break time on the field', 'Break time (landscape)', 'children playing field school', 'sun')

FACTS_P = ('Admissions open for 2027', 'Grades R to 7', 'Classes of 25 or fewer')
t.page('home', 'Home', [
    sig(hero('bakery', 'Curious minds. Kind hearts.', 'An independent primary school in Polokwane for Grades R to 7 — small classes, CAPS in English with Sepedi, and teachers who know every child by name.',
             ('Apply for 2027', '/admissions'), ('Book a school tour', '/tour'), [p_hands, p_teacher], facts=FACTS_P),
        kicker='Primary school · Polokwane'),
    marquee('subjects', ['Reading', 'Maths', 'Sepedi', 'Natural sciences', 'Coding', 'Choir', 'Soccer', 'Netball', 'Chess']),
    cards(t, 'home', 'phases', 'Our school', 'From Grade R to Grade 7', [
        ('Foundation phase', 'Grades R–3: reading, numbers and confidence.', p_desk, 0, '/academics'),
        ('Intermediate phase', 'Grades 4–6: subjects, projects and curiosity.', p_board, 0, '/academics'),
        ('Senior phase', 'Grade 7: ready for high school.', p_maths, 0, '/academics'),
    ]),
    sig(features('why', 'Why Thabang', [('users', 'Small classes', '25 or fewer, with an assistant in Grades R–3.'),
                                        ('award', 'Strong results', 'Our Grade 7s read and count above the national average.'),
                                        ('heart', 'Every child known', 'A class teacher who stays with them for two years.')]), layout='numbered', kicker='Why us'),
    sig(image_text('principal', 'A word from the principal', 'Our job is to send every child to high school reading well, good with numbers, and kind. Visit on any school day and you’ll see what that looks like — busy classrooms, a full library and a field full of games at break.', p_help, side='left',
                   button=('About the school', '/about')),
        layout='overlap', kicker='Mrs M. Ramaphosa, principal', image2=p_listen['src'], image2Alt=p_listen['alt']),
    stats('numbers', 'Our school', [('480', 'learners'), ('25', 'per class, at most'), ('98%', 'Grade 7s into their first-choice high school'), ('14', 'sports and clubs')]),
    steps('day', 'A school day', [('07:30', 'Gates open, morning assembly.'), ('08:00', 'Lessons start.'), ('14:00', 'Home time or aftercare.'), ('17:30', 'Aftercare closes.')]),
    sig(gallery('life', 'School life', [p_class, p_smile, p_field, p_work, p_friends, p_play]), layout='editorial', kicker='School life', linkLabel='Activities', linkHref='/activities'),
    sig(said(t, 'home', 'Parents say', [('My son was shy in Grade R. He’s now reading the class news at assembly.', 'Mrs Mokgalaka', 'Grade 3 parent', 5),
                                        ('Small classes really make the difference. The teachers know my children properly.', 'Mr Nkuna', 'Grade 2 and 5 parent', 5),
                                        ('Aftercare with homework help means our evenings are family time again.', 'The Maphutha family', 'Grade 4 parents', 5)]), layout='spotlight', kicker='Parents'),
    sig(faq('faq', 'Questions', [('When do applications for 2027 close?', 'Applications are open now and close on 30 June, or when classes are full.'),
                                 ('Is there transport?', 'Yes — school buses cover Bendor, Westenburg, Seshego and the city centre.'),
                                 ('Do you offer bursaries?', 'A few each year, by application, for families who need help with fees.')]),
        layout='split', kicker='Good to know', intro='Applications, transport and bursaries.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('apply', 'Applications for 2027 are open.', 'Book a tour, meet the teachers, then apply online.', 'Apply for 2027', '/admissions'),
        layout='photo', kicker='Admissions', image=p_field['src'], imageAlt=p_field['alt']),
], seo_title='Primary school in Polokwane — Thabang Primary School', seo_description='Independent primary school in Polokwane for Grades R to 7: small classes, CAPS in English with Sepedi, aftercare until 17:30. Applications for 2027 are open.')


def ps_hero(heading, text, photos, button=('Apply for 2027', '/admissions')):
    return sig(hero('bakery', heading, text, button, ('Book a school tour', '/tour'), images=photos, facts=FACTS_P), kicker='Thabang Primary School')


t.page('academics', 'Academics', [
    ps_hero('Academics', 'CAPS, taught well — with reading at the heart of it.', [p_board, p_maths]),
    sig(features('phases', 'Three phases', [('smile', 'Foundation, Grades R–3', 'Phonics, reading every day, numbers through play.'), ('star', 'Intermediate, Grades 4–6', 'Maths, science, languages and projects.'),
                                            ('award', 'Senior, Grade 7', 'Study skills and high-school readiness.')]), layout='numbered', kicker='Phases'),
    text('languages', 'Languages', 'English is the language of learning; every child also learns Sepedi from Grade R, and Afrikaans as an additional language from Grade 4.'),
])

t.page('activities', 'Activities', [
    ps_hero('Sport, clubs & culture', 'Fourteen activities every afternoon.', [p_field, p_play]),
    sig(features('clubs', 'Afternoons', [('award', 'Sport', 'Soccer, netball, athletics and cricket.'), ('flower', 'Culture', 'Choir, traditional dance, drama and art.'),
                                         ('star', 'Clubs', 'Chess, coding, eco-club and reading club.')]), layout='numbered', kicker='Activities'),
    gallery('fun', 'Activities', [p_field, p_play, p_friends, p_work]),
])

t.page('fees', 'Fees', [
    ps_hero('Fees for 2027', 'Clear annual fees, payable monthly over 11 months.', [p_class, p_smile]),
    sig(priced(t, 'fees', 'fees', 'Fees for 2027', [
        ('Grade R', 'Per month, 11 months.', 'monthly', 2650, False), ('Grades 1–3', 'Per month, 11 months.', 'monthly', 2950, False),
        ('Grades 4–7', 'Per month, 11 months.', 'monthly', 3250, False), ('Aftercare', 'Until 17:30, with homework help.', 'monthly', 850, False),
        ('Transport', 'Per month, by route.', 'monthly', 650, True), ('Application fee', 'Once-off, non-refundable.', '', 350, False)]),
        layout='board', kicker='Fees'),
    text('discounts', 'Discounts', '5% off for a second child, 10% for a third, and 5% off the year’s fees if paid in full in January.'),
])

t.page('admissions', 'Admissions', [
    ps_hero('Admissions for 2027', 'Tour, apply, meet us — usually decided within three weeks.', [p_help, p_listen]),
    steps('steps', 'How to apply', [('Tour', 'See the school on a normal day.'), ('Apply', 'Online, with the documents below.'),
                                    ('Meet', 'A friendly visit for your child.'), ('Offer', 'Within three weeks.')]),
    quote('Apply for 2027', 'We’ll email the document list and confirm a meeting.', ['Grade R', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7'],
          questions=[('Child’s full name', 'short', [], True), ('Current school', 'short', [], False), ('Latest report', 'file', [], False)], submit='Send my application'),
])

t.page('tour', 'School tour', [
    ps_hero('Book a school tour', 'Tuesdays and Thursdays at 08:30, during a normal school day.', [p_friends, p_write]),
    book('Book a tour', 'Choose a morning that suits you.'),
    directions('Find us', 'Opposite the hospital, next to the library.'),
])

t.page('about', 'About', [
    ps_hero('About Thabang', '“Thabang” means rejoice. We’ve taught Polokwane’s children since 1998.', [p_teacher, p_smile]),
    statement('story', 'Our story', 'Thabang started with 40 learners in a church hall. Today we have 480, a library, a science room and a field — and still the same idea: small classes, high expectations and a lot of joy.',
              signature='Mrs M. Ramaphosa, principal'),
    accreditations('Registered', [('Department of Education', 'Registered independent school'), ('ISASA', 'Member'), ('Umalusi', 'Grade R–7 programme')]),
])

t.page('faqs', 'FAQs', [
    ps_hero('FAQs', 'Applications, fees, uniform and transport.', [p_work, p_desk]),
    faq('faq', 'Questions', [('When do applications close?', '30 June, or when full.'), ('Is there aftercare?', 'Yes, until 17:30.'), ('Where do we buy uniform?', 'At the school shop, Tuesdays and Thursdays.'),
                             ('Is there transport?', 'Yes, four routes.'), ('Do you offer bursaries?', 'A few each year.'), ('Is there a waiting list?', 'For Grade R and Grade 1, usually.')]),
])
menu_items(t, [('Academics', 'academics'), ('Activities', 'activities'), ('Fees', 'fees'), ('Admissions', 'admissions'), ('School tour', 'tour'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs')])
t.write()

# ───────────────────────── High school & college — Signature impact ─────────────────────────
t = T('school', 'school-high', 'High school & college', 2,
      'Signature impact: a high school — the promise set huge over a photo with matric results, subjects and streams, '
      'results year by year, sport and culture, boarding, fees and applications.',
      '#581C87', '#EAB308', 'classic', 'square')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'An independent high school in Mthatha for Grades 8 to 12 — a 100% matric pass rate four years running, IEB and CAPS streams, and boarding for boys and girls.'
t.button = ('Apply for 2027', '/apply')
t.sample('St Bartholomew’s College', 'Mthatha')
t.footer_contact = dict(address='1 College Road, Mthatha', phone='047 000 0058', whatsapp='077 000 0058',
                        email='admissions@stbarts.co.za', hours='Office: Mon–Fri 07:30–16:30')
h_hero = t.img('hero', 'Learners laughing together in the hall', 'Learners (landscape)', 'african high school students smiling uniform', 'graduation-cap')
h_row = t.img('row', 'A row of learners in their whites in the hall', 'Assembly (landscape)', 'students uniform hall row', 'users')
h_bags = t.img('bags', 'Friends with their school bags after assembly', 'Friends (landscape)', 'african schoolgirls backpacks smiling', 'smile')
h_desks = t.img('desks', 'Two learners at their desks', 'In class (landscape)', 'african students desks classroom', 'school')
h_class = t.img('class', 'A full classroom at work', 'Classroom (landscape)', 'african classroom students writing', 'school')
h_study = t.img('study', 'Learners working through a paper together', 'Studying (landscape)', 'african students studying together', 'book-open')
h_focus = t.img('focus', 'Concentrating on a test', 'Exams (portrait)', 'african students exam concentrating', 'pencil')
h_hall = t.img('hall', 'The hall during a prize-giving', 'Prize-giving (landscape)', 'african students hall event', 'award')
h_crowd = t.img('crowd', 'Learners gathered for assembly', 'Assembly (landscape)', 'african students crowd assembly', 'users')
h_side = t.img('side', 'A learner listening in assembly', 'Listening (portrait)', 'african students profile', 'user')
h_grads = t.img('grads', 'Old students celebrating their graduation', 'Where they go next (landscape)', 'african graduates celebrating gowns', 'graduation-cap')
h_capped = t.img('capped', 'Graduates in caps and gowns', 'Graduation (landscape)', 'graduates caps gowns african', 'graduation-cap')
h_speech = t.img('speech', 'A guest speaker at prize-giving', 'Speech day (portrait)', 'speaker academic gown', 'mic')
h_ceremony = t.img('ceremony', 'A graduation ceremony in the hall', 'Ceremony (landscape)', 'graduation ceremony hall', 'award')

FACTS_H = ('100% matric pass, four years running', '86% bachelor passes', 'IEB & CAPS streams')
t.page('home', 'Home', [
    sig(hero('impact', 'Ready for anything.', 'An independent high school in Mthatha for Grades 8 to 12 — high expectations, small classes, boarding for boys and girls, and a matric class that goes on to university.',
             ('Apply for 2027', '/apply'), ('Our results', '/results'), [h_hero], facts=FACTS_H),
        kicker='High school · Mthatha'),
    marquee('subjects', ['Mathematics', 'Physical Sciences', 'Life Sciences', 'Accounting', 'Information Technology', 'History', 'isiXhosa', 'Visual Arts']),
    stats('results', 'Class of 2025', [('100%', 'pass rate'), ('86%', 'bachelor passes'), ('142', 'distinctions'), ('11', 'learners in the top 1% nationally')],
          note='Results for the class of 2025 (IEB and CAPS combined).'),
    cards(t, 'home', 'streams', 'Learning', 'Two streams, one school', [
        ('IEB stream', 'For learners heading to competitive degrees.', h_class, 0, '/academics'),
        ('CAPS stream', 'The national curriculum, taught to the highest standard.', h_desks, 0, '/academics'),
        ('Boarding', 'Weekly and full boarding for Grades 8–12.', h_bags, 0, '/boarding'),
    ]),
    sig(features('why', 'Why St Bart’s', [('award', 'Results', 'A 100% pass rate four years running.'), ('users', 'Classes of 28', 'And teachers who stay after school to help.'),
                                          ('shield', 'Boarding', 'Safe, supervised and with evening study.')]), layout='numbered', kicker='Why us'),
    sig(image_text('head', 'From the headmaster', 'We expect a great deal from our learners, and we give a great deal back: evening study, Saturday classes before exams, sport every afternoon and a teacher who knows their name. The results follow.', h_study, side='right',
                   button=('About the college', '/about')),
        layout='overlap', kicker='Mr L. Mbeki, headmaster', image2=h_focus['src'], image2Alt=h_focus['alt']),
    sig(gallery('life', 'College life', [h_row, h_crowd, h_hall, h_side, h_bags, h_capped]), layout='editorial', kicker='Life at St Bart’s', linkLabel='Sport & culture', linkHref='/life'),
    sig(said(t, 'home', 'Old students say', [('St Bart’s taught me to work. I’m now in my final year of medicine at UCT.', 'Dr Ayanda Ntsebeza', 'Class of 2019', 5),
                                             ('Boarding made me independent — and gave me friends for life.', 'Lwazi Mqhayi', 'Class of 2021', 5),
                                             ('Our daughter came in shy and left as head girl.', 'The Dyantyi family', 'Parents', 5)]), layout='band', kicker='Alumni'),
    sig(faq('faq', 'Questions', [('When are entrance assessments?', 'In May and August for the following year.'),
                                 ('Can learners join in Grade 10?', 'Yes, if there’s space — subject choices are made in Grade 9.'),
                                 ('Are there scholarships?', 'Academic, sport and needs-based scholarships every year.')]),
        layout='split', kicker='Good to know', intro='Assessments, joining and scholarships.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('apply', 'Applications for 2027 are open.', 'Entrance assessments in May and August.', 'Apply for 2027', '/apply'),
        layout='photo', kicker='Admissions', image=h_grads['src'], imageAlt=h_grads['alt']),
], seo_title='High school in Mthatha — St Bartholomew’s College', seo_description='Independent high school in Mthatha for Grades 8–12: 100% matric pass rate four years running, IEB and CAPS streams, boarding and scholarships. Apply for 2027.')


def hs_hero(heading, text, photo, button=('Apply for 2027', '/apply')):
    return sig(hero('impact', heading, text, button, ('Our results', '/results'), images=[photo], facts=FACTS_H), kicker='St Bartholomew’s College')


t.page('academics', 'Academics', [
    hs_hero('Academics', 'IEB and CAPS streams, with 22 subjects to choose from.', h_class),
    sig(features('streams', 'Streams', [('star', 'IEB', 'Independent Examinations Board — for competitive degrees.'), ('check', 'CAPS', 'The national curriculum, taught to the highest standard.'),
                                        ('award', 'Extra support', 'Evening study and Saturday classes before exams.')]), layout='numbered', kicker='Streams'),
    text('choices', 'Subject choices', 'Grade 9 learners choose their subjects with their parents, class teacher and our careers adviser. Maths, physical science and IT are offered in both streams; accounting, history, geography, visual arts and isiXhosa home language too.'),
])

t.page('results', 'Results', [
    hs_hero('Matric results', 'A 100% pass rate four years running.', h_focus),
    stats('history', 'Year by year', [('2025', '100% · 86% bachelor'), ('2024', '100% · 83% bachelor'), ('2023', '100% · 81% bachelor'), ('2022', '100% · 79% bachelor')]),
    gallery('next', 'Where they go next', [h_grads, h_capped, h_ceremony, h_speech]),
])

t.page('life', 'Sport & culture', [
    hs_hero('Sport & culture', 'Sport every afternoon; choir, debating and drama every week.', h_crowd),
    sig(features('life', 'After school', [('award', 'Sport', 'Rugby, soccer, netball, athletics, cricket and chess.'), ('flower', 'Culture', 'Choir, drama, debating and traditional dance.'),
                                          ('heart', 'Service', 'Reading clubs at three local primary schools.')]), layout='numbered', kicker='Life'),
])

t.page('boarding', 'Boarding', [
    hs_hero('Boarding', 'Weekly and full boarding for boys and girls.', h_bags),
    sig(features('board', 'Boarding life', [('shield', 'Safe', 'House parents live on site; 24-hour security.'), ('clock', 'Evening study', 'Supervised, every weeknight.'),
                                            ('heart', 'Meals', 'Three meals a day, cooked on site.')]), layout='numbered', kicker='Boarding'),
])

t.page('fees', 'Fees', [
    hs_hero('Fees for 2027', 'Tuition and boarding, payable termly or monthly.', h_desks),
    sig(priced(t, 'fees', 'fees', 'Fees for 2027', [
        ('Tuition, CAPS stream', 'Per year.', 'yearly', 48000, False), ('Tuition, IEB stream', 'Per year, including IEB fees.', 'yearly', 58000, False),
        ('Weekly boarding', 'Per year, Monday to Friday.', 'yearly', 42000, False), ('Full boarding', 'Per year.', 'yearly', 52000, False),
        ('Application & assessment', 'Once-off.', '', 650, False)]), layout='columns', kicker='Fees'),
])

t.page('about', 'About', [
    hs_hero('About St Bart’s', 'Founded in 1962; co-educational since 1994.', h_hall),
    statement('story', 'Our story', 'St Bartholomew’s began as a small mission school with one classroom. Sixty years on, we still believe the same thing: give young people high standards and real care, and they’ll surprise you.',
              signature='Mr L. Mbeki, headmaster'),
    accreditations('Registered', [('Department of Education', 'Registered independent school'), ('IEB', 'Examination centre'), ('Umalusi', 'Accredited')]),
])

t.page('faqs', 'FAQs', [
    hs_hero('FAQs', 'Assessments, streams, boarding and scholarships.', h_side),
    faq('faq', 'Questions', [('When are assessments?', 'May and August.'), ('IEB or CAPS?', 'Both streams are offered.'), ('Is boarding compulsory?', 'No.'),
                             ('Are there scholarships?', 'Yes, every year.'), ('Is there transport?', 'For day learners within Mthatha.'), ('What languages are taught?', 'English, isiXhosa and Afrikaans.')]),
])

t.page('apply', 'Apply', [
    quote('Apply for 2027', 'We’ll confirm an assessment date and the documents we need.', ['Grade 8', 'Grade 9', 'Grade 10', 'Grade 11'],
          questions=[('Learner’s full name', 'short', [], True), ('Current school', 'short', [], True), ('Latest report', 'file', [], False),
                     ('Boarding?', 'choice', ['Day learner', 'Weekly boarding', 'Full boarding'], False)], submit='Send my application'),
    reach(t, 'apply', 'Admissions office', 'Call or WhatsApp.', '1 College Road, Mthatha', '077 000 0058'),
], menu=False)
menu_items(t, [('Academics', 'academics'), ('Results', 'results'), ('Sport & culture', 'life'), ('Boarding', 'boarding'), ('Fees', 'fees'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Apply', 'apply')])
t.write()

# ───────────────────────── Skills academy & training centre — Signature measure ─────────────────────────
t = T('school', 'skills-academy', 'Skills academy & training centre', 3,
      'Signature measure: a skills academy — a tall photo with the steps from application to job along a tape measure, '
      'accredited courses, learnerships with stipends, intakes, outcomes and an application form.',
      '#115E59', '#F97316', 'office', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'SETA-accredited short courses and learnerships in Durban — IT, business and customer service — with stipends, work placements and certificates employers recognise.'
t.button = ('Apply now', '/apply')
t.sample('Ikamva Skills Academy', 'Durban')
t.footer_contact = dict(address='3rd Floor, 120 Anton Lembede Street, Durban', phone='031 000 0058', whatsapp='078 000 0058',
                        email='apply@ikamvaskills.co.za', hours='Mon–Fri 08:00–16:30')
k_hero = t.img('hero', 'Our facilitator addressing a class of trainees', 'A training session (portrait)', 'african trainer speaking trainees', 'presentation')
k_room = t.img('room', 'A full training room listening to the facilitator', 'The training room (landscape)', 'african classroom trainees uniform', 'users')
k_talk = t.img('talk', 'The facilitator answering a question', 'Questions (landscape)', 'trainer answering question class', 'message-circle')
k_class = t.img('class', 'A class in session', 'In session (landscape)', 'training class african', 'school')
k_desk = t.img('desk', 'The facilitator at the front desk', 'The facilitator (landscape)', 'african man speaking microphone desk', 'mic')
k_explain = t.img('explain', 'Explaining a key point', 'Explaining (portrait)', 'african man explaining class', 'user')
k_mic = t.img('mic', 'Opening an information session', 'Info session (portrait)', 'man microphone presentation', 'mic')
k_books = t.img('books', 'Signing books for trainees after a session', 'Learning materials (landscape)', 'trainees books signing', 'book-open')
k_lead = t.img('lead', 'Leading a workshop', 'Workshop (portrait)', 'trainer workshop presenting', 'presentation')
k_laptop = t.img('laptop', 'A trainee working on her laptop', 'IT training (landscape)', 'african woman laptop study', 'laptop')
k_coder = t.img('coder', 'A trainee concentrating at his laptop', 'Coding (landscape)', 'african man laptop study', 'laptop')
k_pair = t.img('pair', 'Two trainees working through a task', 'Teamwork (landscape)', 'african students laptop together', 'users')
k_proud = t.img('proud', 'A graduate smiling in the library', 'A graduate (landscape)', 'smiling african man glasses', 'smile')
k_study = t.img('study', 'Studying in the library', 'Study (landscape)', 'african woman studying library', 'book-open')

STEPS = ('Apply online', 'Assessment & interview', 'Train with a stipend', 'Work placement & certificate')
t.page('home', 'Home', [
    sig(hero('measure', 'Skills that get you hired.', 'SETA-accredited short courses and paid learnerships in IT, business administration and customer service — with work placements at employers who hire our graduates.',
             ('Apply now', '/apply'), ('See courses', '/courses'), [k_hero], facts=STEPS),
        kicker='Skills academy · Durban'),
    marquee('topics', ['IT support', 'Software development', 'Business administration', 'Customer service', 'Project management', 'Bookkeeping', 'Digital marketing']),
    stats('outcomes', 'Outcomes', [('78%', 'of learnership graduates employed within 6 months'), ('2,400+', 'learners trained'), ('35', 'employer partners'), ('NQF 4–5', 'qualifications')]),
    cards(t, 'home', 'courses', 'Programmes', 'Choose your path', [
        ('Learnerships', '12 months, with a monthly stipend.', k_room, 0, '/learnerships'),
        ('Short courses', 'Two to twelve weeks, part-time or full-time.', k_laptop, 2500, '/courses'),
        ('For employers', 'Train your staff; earn B-BBEE points.', k_talk, 0, '/employers'),
    ], intro='Short-course prices are from; learnerships are free to learners.'),
    sig(features('why', 'Why Ikamva', [('award', 'Accredited', 'MICT and Services SETA — certificates employers recognise.'),
                                       ('wallet', 'Paid learnerships', 'A monthly stipend while you learn.'),
                                       ('truck', 'Real work', 'Placements with our 35 employer partners.')]), layout='numbered', kicker='Why us'),
    sig(image_text('facilitators', 'Facilitators who’ve done the job', 'Our facilitators have worked in IT support, offices and call centres. They teach what employers actually need, and they stay in touch long after you graduate.', k_explain, side='right',
                   button=('About us', '/about')),
        layout='overlap', kicker='Facilitators', image2=k_mic['src'], image2Alt=k_mic['alt']),
    sig(offers(t, 'home', 'intakes', 'Next intakes', [
        ('IT Technical Support', ['NQF 5 learnership', '12 months, R3,500 stipend', 'Intake: February 2027'], 0, True, 'Apply', '/apply'),
        ('Business Administration', ['NQF 4 learnership', '12 months, R3,000 stipend', 'Intake: March 2027'], 0, False, 'Apply', '/apply'),
        ('Customer Service', ['NQF 4 short course', '8 weeks, part-time', 'Intake: every month'], 2500, False, 'Apply', '/apply')])),
    sig(said(t, 'home', 'Graduates say', [('I went from unemployed to IT support at a bank in fourteen months.', 'Sanele M.', 'IT learnership, 2025', 5),
                                          ('The stipend meant I could afford to study. The placement got me the job.', 'Thandeka N.', 'Business admin, 2024', 5),
                                          ('We’ve hired eleven Ikamva graduates. They arrive ready to work.', 'HR manager', 'Employer partner, Umhlanga', 5)]), layout='spotlight', kicker='Graduates'),
    sig(faq('faq', 'Questions', [('Who can apply for a learnership?', 'South Africans aged 18 to 35 with matric (Grade 12), who are not employed or studying.'),
                                 ('Do I pay anything?', 'No — learnerships are funded by employers and the SETA, and pay you a stipend.'),
                                 ('Are certificates recognised?', 'Yes — they’re SAQA-registered NQF qualifications.')]),
        layout='split', kicker='Good to know', intro='Who can apply, costs and certificates.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('apply', 'The next intake is filling up.', 'Apply online in ten minutes — bring your ID and matric certificate.', 'Apply now', '/apply'),
        layout='photo', kicker='Apply', image=k_proud['src'], imageAlt=k_proud['alt']),
], seo_title='Learnerships and short courses in Durban — Ikamva Skills Academy', seo_description='SETA-accredited learnerships with stipends and short courses in IT, business administration and customer service in Durban. Work placements and NQF certificates.')


def sk_hero(heading, text, photo, button=('Apply now', '/apply')):
    return sig(hero('measure', heading, text, button, ('See courses', '/courses'), images=[photo], facts=STEPS), kicker='Ikamva Skills Academy')


t.page('learnerships', 'Learnerships', [
    sk_hero('Learnerships', 'Twelve months of training and work — with a monthly stipend.', k_room),
    steps('how', 'How a learnership works', [('Apply', 'ID, matric certificate and CV.'), ('Assess', 'A short test and an interview.'),
                                            ('Learn', 'Classes two days a week, work three days.'), ('Qualify', 'An NQF certificate and a reference.')]),
    text('who', 'Who can apply', 'South Africans aged 18 to 35 with matric, who are unemployed and not currently studying. Learners with disabilities are encouraged to apply — our centre is wheelchair accessible.'),
])

t.page('courses', 'Short courses', [
    sk_hero('Short courses', 'Two to twelve weeks, part-time or full-time.', k_laptop),
    sig(priced(t, 'courses', 'prices', 'Short courses', [
        ('Customer service', 'NQF 4 skills programme.', '8 weeks', 2500, False), ('Computer literacy', 'ICDL-aligned, beginner to confident.', '6 weeks', 1800, False),
        ('IT support basics', 'Hardware, networks and help desks.', '12 weeks', 6500, False), ('Bookkeeping', 'To trial balance, with Sage.', '10 weeks', 4800, False),
        ('Project management', 'NQF 5 skills programme.', '12 weeks', 7500, False), ('Digital marketing', 'Social, search and email.', '6 weeks', 3900, False)]),
        layout='menu', kicker='Prices'),
])

t.page('intakes', 'Intakes', [
    sk_hero('Intakes for 2027', 'Learnerships start twice a year; short courses every month.', k_pair),
    sig(offers(t, 'intakes', 'dates', '2027 intakes', [
        ('IT Technical Support', ['NQF 5 learnership', 'Applications close 15 January', 'Starts 3 February'], 0, True, 'Apply', '/apply'),
        ('Business Administration', ['NQF 4 learnership', 'Applications close 14 February', 'Starts 3 March'], 0, False, 'Apply', '/apply'),
        ('Short courses', ['Every month', 'Part-time evenings or Saturdays', 'Full-time on request'], 0, False, 'Apply', '/apply')])),
    text('assess', 'Assessment days', 'Shortlisted applicants are invited to an assessment day: a 45-minute reading and numeracy test, a short computer task and a friendly interview. Bring your ID, matric certificate and a pen.'),
])

t.page('employers', 'Employers', [
    sk_hero('For employers', 'Train staff and unemployed youth — and earn B-BBEE points.', k_talk, ('Talk to us', '/apply')),
    sig(features('benefits', 'What employers get', [('award', 'B-BBEE points', 'Skills development and YES programme credits.'), ('wallet', 'Tax allowances', 'Section 12H learnership allowances.'),
                                                    ('users', 'Work-ready people', 'Graduates trained for your roles.')]), layout='numbered', kicker='Employers'),
    text('how', 'How it works', 'We handle recruitment, SETA registration, training, assessment and reporting. You provide the workplace and a mentor; we provide everything else.'),
])

t.page('about', 'About', [
    sk_hero('About Ikamva', '“Ikamva” means the future. We’ve trained Durban’s young people since 2012.', k_mic),
    statement('story', 'Our story', 'I was unemployed for two years after matric. A learnership changed my life, so I started Ikamva to do the same for others — and to make sure every learner leaves with a job, not just a certificate.',
              signature='Sipho Ngubane, founder'),
    gallery('centre', 'At the academy', [k_class, k_desk, k_books, k_lead, k_pair, k_study]),
    accreditations('Accredited', [('MICT SETA', 'Accredited provider'), ('Services SETA', 'Accredited provider'), ('QCTO', 'Registered skills development provider')]),
])

t.page('faqs', 'FAQs', [
    sk_hero('FAQs', 'Applying, stipends, certificates and placements.', k_coder),
    faq('faq', 'Questions', [('Who can apply?', 'Ages 18–35, with matric, unemployed.'), ('Is there a cost?', 'Learnerships are free; short courses have fees.'),
                             ('How much is the stipend?', 'R3,000 to R3,500 a month.'), ('Are the certificates recognised?', 'Yes, SAQA-registered.'),
                             ('Do you guarantee a job?', 'No, but 78% are employed within six months.'), ('Can I study part-time?', 'Short courses, yes.')]),
])

t.page('apply', 'Apply', [
    quote('Apply now', 'Ten minutes — we’ll contact you about the next assessment day.', ['IT Technical Support learnership', 'Business Administration learnership', 'Customer service course', 'Other short course', 'Employer enquiry'],
          questions=[('Highest qualification', 'choice', ['Grade 12', 'Certificate', 'Diploma', 'Degree'], True), ('Your age', 'short', [], True),
                     ('CV', 'file', [], False)], submit='Send my application'),
    reach(t, 'apply', 'Visit us', 'Walk-ins welcome, weekdays.', '3rd Floor, 120 Anton Lembede Street, Durban', '078 000 0058'),
], menu=False)
menu_items(t, [('Learnerships', 'learnerships'), ('Short courses', 'courses'), ('Intakes', 'intakes'), ('Employers', 'employers'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Apply', 'apply')])
t.write()

if __name__ == '__main__':
    write_slots()
