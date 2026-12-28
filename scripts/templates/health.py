"""Health practices — Sprint 133e: the health redesign. Three designs, each built to make booking a visit easy and calm:

A  Family doctor (Lakeside Family Practice, Benoni) — Modern minimal: "What do you need?" choices that open the booking
   with the reason chosen, live free times from the calendar, everyday care, fees and medical aid, emergency numbers.
B  Dental practice (Bright Smile Dental, Pretoria) — Luxury: the promise beside a calm portrait with reassurance cards,
   treatments with prices and Book buttons in tabs, nervous patients, payment plans, the team.
C  Physiotherapy (Move Well Physio, Bloemfontein) — Bold: "Where does it hurt?" choices, what we treat, your first visit,
   fees and medical aid, the team, live times.

Fees, reviews, teams and addresses are the example practice's and show only in previews; owners start with "Ask us",
no reviews and their own name. No medical promises are made for an owner. The three keys are rebuilt in place.
"""
from lib import *


def closing(id, kicker, heading, text, photo, label, href, second):
    b = sig(cta(id, heading, text, label, href), layout='photo', kicker=kicker, image=photo['src'], imageAlt=photo['alt'])
    b['props'].update(secondaryLabel=second[0], secondaryHref=second[1])
    return b


def bookable(t, page, id, kicker, heading, rows, intro='', note=''):
    """Prices with a Book button: (group, name, description, duration, rand, from?)."""
    b = sig(priced(t, page, id, heading, [(n, d, du, r, f) for g, n, d, du, r, f in rows], intro=intro, note=note),
            layout='bookable', kicker=kicker, bookHref='/booking')
    for item, row in zip(b['props']['items'], rows):
        item['group'] = row[0]
    for item, row in zip(t.sample_doc['blocks'][f'{page}:{id}']['items'], rows):
        item['group'] = row[0]
    return b


EMERGENCY = text('emergency', 'In an emergency', 'Chest pain, difficulty breathing, heavy bleeding or a suspected stroke? Don’t wait for an appointment — call 10177 for an ambulance, or 112 from a cellphone, or go to your nearest emergency unit.')


# ───────────────────────── A · Family doctor — Lakeside Family Practice (Modern minimal) ─────────────────────────
t = T('health', 'health-doctor', 'Family doctor (GP)', 1,
      'A family doctor’s practice: “What do you need?” choices that open the booking with the reason chosen, live free times, '
      'everyday care for the whole family, fees and medical aid, chronic care and emergency numbers.',
      '#0F766E', '#7DD3FC', 'clean', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Family doctors in Benoni for adults, children and chronic care — book online, medical aid and cash patients welcome.'
t.button = ('Book a visit', '/booking')
t.sample('Lakeside Family Practice', 'Benoni')
t.footer_contact = dict(address='Lakefield Avenue, Benoni', phone='011 000 0533', whatsapp='081 000 0533',
                        email='reception@lakesidefp.co.za', hours='Mon–Fri 07:30–18:00\nSat 08:00–12:00')
hero_a = t.img('hero', 'A doctor talking with a patient in a bright room', 'A doctor with a patient (landscape)', 'doctor patient consultation bright', 'stethoscope')
dr1 = t.img('dr-1', 'One of our doctors, smiling', 'A doctor (portrait)', 'doctor portrait smiling', 'user')
bp = t.img('bp', 'A nurse checking a patient’s blood pressure', 'A check-up (landscape)', 'blood pressure check', 'heart')
child = t.img('child', 'A doctor examining a smiling child', 'A child’s visit (landscape)', 'doctor child examination', 'smile')
consult = t.img('consult', 'A consultation across the desk', 'A consultation (landscape)', 'doctor consultation desk', 'stethoscope')
chart = t.img('chart', 'A doctor noting results on a chart', 'Notes (portrait)', 'doctor chart notes', 'clipboard')
tablet = t.img('tablet', 'A doctor showing results on a tablet', 'Results (landscape)', 'doctor tablet results patient', 'stethoscope')
senior = t.img('senior', 'An older patient at a check-up', 'Chronic care (landscape)', 'senior patient doctor', 'heart')
script = t.img('script', 'A prescription being written', 'A script (landscape)', 'prescription writing', 'pill')
desk = t.img('desk', 'The reception desk of a calm practice', 'Reception (landscape)', 'medical reception desk', 'store')
coat = t.img('coat', 'A doctor in a white coat with a stethoscope', 'A doctor (portrait)', 'doctor white coat stethoscope', 'user')

A_REASONS = ['Check-up or illness', 'Child’s visit', 'Chronic medication', 'Sick note or script']

t.page('home', 'Home', [
    sig(hero('picker', 'See a doctor today — without the long wait.', 'Family doctors in Benoni for adults, children and chronic care. Book a time online and we’ll call you in when it’s your turn.',
             ('Book a visit', '/booking'), ('Fees & medical aid', '/fees'), images=[hero_a], facts=A_REASONS),
        kicker='Family practice · Benoni', factsLabel='What do you need?'),
    sig(cards(t, 'home', 'care', 'How we help', 'Everyday care for the whole family.', [
        ('Check-ups & illness', 'Flu, infections, aches — and the check-ups that catch things early.', consult, 0, '/services'),
        ('Children', 'From babies to teenagers, with patience and a sticker at the end.', child, 0, '/services'),
        ('Chronic care', 'Blood pressure, diabetes and asthma, with repeat scripts on time.', senior, 0, '/services')]), layout='mosaic'),
    stats('facts', 'Good to know', [('Today', 'appointments most days'), ('Aid', 'most medical aids, and cash'), ('Scripts', 'and sick notes on WhatsApp'), ('Free', 'parking, wheelchair access')]),
    steps('how', 'Your visit, step by step', [('Book online', 'Choose a reason and a time.'), ('Check in', 'Tell reception you’ve arrived — we’ll call you in.'),
                                              ('See the doctor', 'Time to talk, not a rushed five minutes.'), ('Scripts & notes', 'Sent to you on WhatsApp.')]),
    book('Next free times', 'Choose the reason for your visit to see the times still free.'),
    sig(image_text('chronic', 'Chronic care that keeps on track', 'We remind you when your check-up or repeat script is due, send scripts to your pharmacy, and keep your results together so every doctor here sees the full picture.', tablet, side='left', button=('Chronic care', '/services')),
        layout='overlap', kicker='Chronic care', image2=script['src'], image2Alt=script['alt']),
    sig(crew(t, 'home', 'Our doctors', 'Book with your own doctor, or the first free.', [('Dr Naledi Mokoena', 'Family medicine', 'Children and women’s health.', 'dr-1'),
                                                                                     ('Dr Pieter van Wyk', 'Family medicine', 'Chronic care and men’s health.', 'coat'),
                                                                                     ('Dr Aisha Patel', 'Family medicine', 'Travel medicine and check-ups.', 'chart')]), layout='portraits', kicker='Doctors'),
    sig(said(t, 'home', 'Patients say', [('Booked at eight, seen at nine, script on WhatsApp by ten.', 'Lindiwe K.', 'Benoni', 5),
                                         ('Dr Mokoena is wonderful with my children.', 'Johan S.', 'Lakefield', 5),
                                         ('They remind me when my blood-pressure check is due. That’s care.', 'Mr Govender', 'Rynfield', 5)]), layout='cards', kicker='Reviews'),
    EMERGENCY,
    sig(faq('faq', 'Questions', [('Do you take medical aid?', 'Yes — most medical aids. Cash patients are welcome too.'), ('Can I get a sick note?', 'Yes, after a consultation.'),
                                 ('Do you see children?', 'Yes, of all ages.')]), layout='split', kicker='Good to know', intro='Medical aid, sick notes and children.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book', 'Book a visit today.', 'Choose a reason and a time — it takes a minute.', bp, 'Book a visit', '/booking', ('Fees & medical aid', '/fees')),
], seo_title='Family doctor in Benoni — Lakeside Family Practice', seo_description='Family doctors for adults, children and chronic care. Book online, same-day appointments most days, medical aid and cash patients.')


def a_hero(heading, text, photo):
    return sig(hero('picker', heading, text, ('Book a visit', '/booking'), images=[photo], facts=A_REASONS), kicker='Lakeside Family Practice', factsLabel='What do you need?')


t.page('services', 'Services', [
    a_hero('Our services', 'Everyday care, children, chronic conditions and check-ups.', consult),
    features('services', 'What we do', [('heart', 'Check-ups', 'Blood pressure, cholesterol, sugar.'), ('smile', 'Children', 'Illness, growth and vaccines.'),
                                        ('calendar', 'Chronic care', 'Reviews and repeat scripts.'), ('shield', 'Vaccines', 'Flu, travel and childhood.'),
                                        ('message', 'Sick notes & scripts', 'Sent on WhatsApp.'), ('users', 'Family planning', 'Advice and contraception.')]),
    image_text('kids', 'Children welcome', 'Short waits, patient doctors and a play corner in the waiting room.', child, side='right'),
])

t.page('fees', 'Fees & medical aid', [
    a_hero('Fees & medical aid', 'Most medical aids, and clear cash prices.', desk),
    priced(t, 'fees', 'fees', 'Cash fees', [('Consultation', 'With a doctor.', '15 min', 520), ('Child consultation', 'Under 12.', '15 min', 420),
                                           ('Chronic review', 'With repeat script.', '20 min', 560), ('Sick note only', 'After a consultation.', '', 0)], note='Medical aid patients: we claim directly at medical aid rates.'),
    text('aid', 'Medical aid', 'We claim directly from most medical aids. Bring your card to your first visit, and tell us if you’ve changed plans.'),
])

t.page('doctors', 'Doctors', [
    a_hero('Our doctors', 'Three family doctors who know your history.', dr1),
    sig(crew(t, 'doctors', 'Meet the doctors', 'Book with your own doctor.', [('Dr Naledi Mokoena', 'Family medicine', 'Children and women’s health.', 'dr-1'),
                                                                           ('Dr Pieter van Wyk', 'Family medicine', 'Chronic care.', 'coat'), ('Dr Aisha Patel', 'Family medicine', 'Travel medicine.', 'chart')]), layout='portraits', kicker='Team'),
])

t.page('chronic', 'Chronic care', [
    a_hero('Chronic care', 'Reviews, results and repeat scripts — on time.', senior),
    steps('plan', 'How chronic care works', [('Review', 'A full review with your doctor.'), ('Plan', 'Medication and check-up dates.'), ('Reminders', 'We WhatsApp when something is due.'), ('Scripts', 'Sent to your pharmacy.')]),
    text('conditions', 'Conditions we manage', 'High blood pressure, diabetes, asthma, cholesterol, thyroid conditions and more — with referrals to specialists when you need them.'),
])

t.page('faqs', 'FAQs', [
    a_hero('FAQs', 'Bookings, medical aid, children and scripts.', chart),
    faq('faq', 'Questions', [('Can I book the same day?', 'Most days, yes.'), ('Do you take walk-ins?', 'Yes, but bookings are seen first.'), ('Do you take medical aid?', 'Most medical aids.'),
                             ('Can I get my script on WhatsApp?', 'Yes, after a consultation.'), ('Is there parking?', 'Free, with wheelchair access.'), ('What if it’s an emergency?', 'Call 10177, or 112 from a cellphone.')]),
    EMERGENCY,
])

t.page('visit', 'Visit', [
    a_hero('Visit us', 'Lakefield Avenue, Benoni — free parking.', desk),
    reach(t, 'visit', 'Contact', 'Reception answers from 07:30.', 'Lakefield Avenue, Benoni', '011 000 0533', '081 000 0533', 'reception@lakesidefp.co.za'),
    open_hours(t, 'visit', [('07:30', '18:00')] * 5 + [('08:00', '12:00'), ('', '')]),
    directions('Find us', 'Opposite the shopping centre, parking at the front'),
])

t.page('booking', 'Book', [
    book('Book a visit', 'Choose the reason for your visit and a time.'),
    reach(t, 'booking', 'Rather call?', 'Reception answers from 07:30.', 'Lakefield Avenue, Benoni', '011 000 0533', '081 000 0533'),
    EMERGENCY,
])
menu_items(t, [('Services', 'services'), ('Chronic care', 'chronic'), ('Doctors', 'doctors'), ('Fees & medical aid', 'fees'), ('FAQs', 'faqs'), ('Visit', 'visit')])
footer_links(t, [('Fees', 'fees'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── B · Dental practice — Bright Smile Dental (Luxury) ─────────────────────────
t = T('health', 'health-dental', 'Dental practice', 2,
      'A dental practice: the promise beside a calm portrait with reassurance cards, treatments with prices and Book buttons '
      'in tabs, care for nervous patients, payment plans, the team and evening and Saturday times.',
      '#1E3A5F', '#A7C7E7', 'elegant', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Gentle dentistry in Pretoria — we explain everything before we start, and evening and Saturday times are available.'
t.button = ('Book a check-up', '/booking')
t.sample('Bright Smile Dental', 'Pretoria')
t.footer_contact = dict(address='Menlyn, Pretoria', phone='012 000 0534', whatsapp='082 000 0534',
                        email='smile@brightsmile.co.za', hours='Mon–Fri 08:00–19:00\nSat 08:00–13:00')
hero_b = t.img('hero', 'A patient smiling in the dental chair', 'A calm patient (portrait)', 'dental patient smiling chair', 'smile')
mirror = t.img('mirror', 'A patient checking her smile in a hand mirror', 'After treatment (landscape)', 'patient mirror smile dentist', 'smile')
team = t.img('team', 'The dental team together', 'The team (landscape)', 'dental team', 'users')
dentist = t.img('dentist', 'Our dentist, smiling', 'A dentist (portrait)', 'dentist portrait', 'user')
checkup = t.img('checkup', 'A dentist examining a patient', 'A check-up (landscape)', 'dentist checkup patient', 'smile')
whitening = t.img('whitening', 'A bright, white smile', 'Whitening (landscape)', 'white smile close up', 'sparkles')
family = t.img('family', 'A child at the dentist with a parent', 'Family dentistry (landscape)', 'child dentist parent', 'heart')
care = t.img('care', 'A dentist explaining treatment to a patient', 'Explaining treatment (landscape)', 'dentist explaining patient', 'message-circle')
room = t.img('room', 'A bright, modern treatment room', 'The room (landscape)', 'modern dental room', 'store')
model = t.img('model', 'A dentist showing a model of teeth', 'Planning (portrait)', 'dentist teeth model', 'smile')
tools_d = t.img('tools', 'Clean dental instruments on a tray', 'Instruments (landscape)', 'dental instruments tray', 'shield')
calm = t.img('calm', 'A relaxed patient with headphones', 'A calm visit (landscape)', 'relaxed dental patient', 'heart')

B_TREAT = [
    ('Check-ups', 'Check-up & clean', 'Exam, scale and polish, with advice to keep your teeth healthy.', '45 min', 650, True),
    ('Check-ups', 'New patient visit', 'Check-up, clean and X-rays.', '60 min', 890, False),
    ('Cosmetic', 'Teeth whitening', 'In-chair in one visit, or take-home trays.', '90 min', 2900, True),
    ('Cosmetic', 'Veneers', 'After a consultation and smile plan.', 'Per tooth', 4500, True),
    ('Repair', 'Tooth-coloured filling', 'Matched to your tooth.', '30–45 min', 750, True),
    ('Repair', 'Crown', 'Ceramic, made to fit.', '2 visits', 6500, True),
    ('Urgent', 'Toothache visit', 'Same-day help for pain.', '30 min', 550, True),
]

t.page('home', 'Home', [
    promo('promo', 'New patients: check-up, clean and X-rays for R890.', 'Book a check-up', '/booking'),
    sig(hero('care', 'Gentle dentistry for nervous smiles.', 'We explain everything before we start, numb properly, and never rush. Book online in a minute — evening and Saturday times available.',
             ('Book a check-up', '/booking'), ('Toothache? Same-day help', '/booking?service=Toothache%20visit'), [hero_b], facts=('Medical aid billed directly', 'Open until 19:00 on weekdays', 'Payment plans available')),
        kicker='Dental practice · Menlyn'),
    bookable(t, 'home', 'treatments', 'Treatments', 'Clear prices before you sit down.', B_TREAT,
             intro='Your dentist confirms the price after the check-up. Medical aid rates apply where you’re covered.'),
    sig(image_text('nervous', 'Nervous? You’re not alone.', 'Tell us when you book and we’ll plan a longer appointment, explain each step before we do it, and agree a hand signal to stop any time. Headphones, a blanket and no rushing.', calm, side='left', button=('Book a gentle visit', '/booking')),
        layout='overlap', kicker='Nervous patients', image2=care['src'], image2Alt=care['alt']),
    sig(features('why', 'Why patients stay with us', [('message', 'Explained first', 'Every step, before we start.'), ('wallet', 'Clear prices', 'Agreed before treatment.'),
                                                      ('calendar', 'Evening & Saturday', 'Times that fit your work.'), ('shield', 'Sterilised', 'Every instrument, every patient.'),
                                                      ('heart', 'Children welcome', 'Gentle first visits.'), ('check', 'Medical aid', 'Billed directly.')]), layout='numbered', kicker='Care'),
    sig(image_text('dentist', 'Meet Dr Thandi Nkosi', 'Twelve years of gentle dentistry, with a special interest in nervous patients and natural-looking cosmetic work. She explains every option and its cost before you decide.', dentist, side='right', button=('Our team', '/team')),
        layout='overlap', kicker='Your dentist', image2=model['src'], image2Alt=model['alt']),
    text('plans', 'Spread the cost', 'Treatment over R3 000 can be spread over 6–12 months with an agreed payment plan, and we bill your medical aid directly — you pay only any gap.'),
    before_after('Before & after', 'Slide to see the smile — your own before and after photos (with patients’ consent) go here.'),  # 134a: slider for the owner's own photos
    sig(said(t, 'home', 'Patients say', [('I hadn’t been to a dentist in eight years. They made it easy.', 'Megan R.', 'Menlyn · Check-up', 5),
                                         ('Explained everything and I didn’t feel the filling.', 'Sipho D.', 'Garsfontein · Filling', 5),
                                         ('My son actually looks forward to his check-ups.', 'Fatima A.', 'Lynnwood · Family', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do you bill medical aid?', 'Yes, directly — you pay only any gap.'), ('Can you help with toothache today?', 'Yes, we keep times free for pain.'),
                                 ('Do you see children?', 'Yes, from their first tooth.')]), layout='split', kicker='Good to know', intro='Medical aid, urgent help and children.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book', 'Book your check-up.', 'Online in a minute — evening and Saturday times available.', mirror, 'Book a check-up', '/booking', ('Payment plans', '/payment-plans')),
], seo_title='Gentle dentist in Menlyn, Pretoria — Bright Smile Dental', seo_description='Check-ups, whitening, fillings and crowns with clear prices. Nervous patients welcome, medical aid billed, evening and Saturday times.')


def b_hero(heading, text, photo):
    return sig(hero('care', heading, text, ('Book a check-up', '/booking'), images=[photo], facts=('Medical aid billed', 'Evening times', 'Payment plans')), kicker='Bright Smile Dental')


t.page('treatments', 'Treatments', [
    b_hero('Treatments', 'Check-ups, cosmetic, repairs and urgent care.', checkup),
    bookable(t, 'treatments', 'treatments', 'Prices', 'All treatments', B_TREAT + [
        ('Repair', 'Root canal', 'Front or back tooth.', '1–2 visits', 4200, True), ('Cosmetic', 'Clear aligners', 'After a consultation.', 'Plan', 18000, True),
        ('Check-ups', 'Child check-up', 'Under 12.', '30 min', 450, False)], note='Prices from. Final price after your check-up.'),
])

t.page('cosmetic', 'Cosmetic', [
    b_hero('Cosmetic dentistry', 'Whitening, veneers and aligners — planned with you.', whitening),
    image_text('plan', 'A smile plan first', 'We photograph and model your smile, show you the options and the cost, and only start when you’re sure.', model, side='right'),
    features('options', 'Options', [('sparkles', 'Whitening', 'In-chair or at home.'), ('gem', 'Veneers', 'Thin, natural-looking.'), ('smile', 'Aligners', 'Clear and removable.'), ('heart', 'Bonding', 'Quick fixes for chips.')]),
])

t.page('nervous-patients', 'Nervous patients', [
    b_hero('Nervous patients', 'Longer appointments, explained steps and a hand signal to stop.', calm),
    steps('visit', 'Your gentle visit', [('Tell us', 'When you book, so we plan more time.'), ('Talk first', 'No instruments until you’re ready.'), ('Stop any time', 'Raise your hand and we stop.'), ('Go at your pace', 'Treatment in small steps if you like.')]),
])

t.page('payment-plans', 'Payment plans', [
    b_hero('Payment plans & medical aid', 'Spread the cost, or let us bill your medical aid.', room),
    text('plans', 'Payment plans', 'Treatment over R3 000 can be spread over 6–12 months. Plans under R20 000 carry no interest; the plan is agreed and signed before treatment.'),
    text('aid', 'Medical aid', 'We bill your medical aid directly at their rates, and tell you upfront about any gap.'),
])

t.page('team', 'Our team', [
    b_hero('Our team', 'Two dentists and a hygienist who never rush.', team),
    image_text('thandi', 'Dr Thandi Nkosi', 'Dentist — nervous patients and cosmetic dentistry.', dentist, side='right'),
    image_text('ruan', 'Dr Ruan Botha', 'Dentist — crowns, implants and children. Known for explaining things with a model in hand.', model, side='left'),
    gallery('practice', 'The practice', [room, tools_d, family, mirror]),
])

t.page('faqs', 'FAQs', [
    b_hero('FAQs', 'Medical aid, payment plans, children and toothache.', family),
    faq('faq', 'Questions', [('Do you bill medical aid?', 'Yes, directly.'), ('Do you have evening times?', 'Until 19:00 on weekdays.'), ('Can I spread the cost?', 'Yes, with a payment plan.'),
                             ('Do you see children?', 'From their first tooth.'), ('Toothache today?', 'Call — we keep times for pain.'), ('Is it sterile?', 'Every instrument is sterilised for every patient.')]),
])

t.page('booking', 'Book', [
    book('Book an appointment', 'Choose a treatment and a time — evening and Saturday times available.'),
    reach(t, 'booking', 'Contact', 'Toothache? Call or WhatsApp for same-day help.', 'Menlyn, Pretoria', '012 000 0534', '082 000 0534', 'smile@brightsmile.co.za'),
    open_hours(t, 'booking', [('08:00', '19:00')] * 5 + [('08:00', '13:00'), ('', '')]),
])
menu_items(t, [('Treatments', 'treatments'), ('Cosmetic', 'cosmetic'), ('Nervous patients', 'nervous-patients'), ('Payment plans', 'payment-plans'), ('Our team', 'team'), ('FAQs', 'faqs')])
footer_links(t, [('Treatments', 'treatments'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()


# ───────────────────────── C · Physiotherapy — Move Well Physio (Bold) ─────────────────────────
t = T('health', 'health-physio', 'Physiotherapy', 3,
      'A physiotherapy practice: “Where does it hurt?” choices that open the booking, what we treat, your first visit step by '
      'step, fees and medical aid, the team and live free times.',
      '#7C2D12', '#FDBA74', 'athletic', 'round')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Hands-on physiotherapy in Bloemfontein for back pain, sports injuries and recovery after surgery — no referral needed.'
t.button = ('Book an assessment', '/booking')
t.sample('Move Well Physio', 'Bloemfontein')
t.footer_contact = dict(address='Westdene, Bloemfontein', phone='051 000 0535', whatsapp='083 000 0535',
                        email='hello@movewell.co.za', hours='Mon–Fri 07:00–18:00\nSat 08:00–12:00')
hero_c = t.img('hero', 'A physiotherapist treating a patient’s leg', 'Hands-on treatment (landscape)', 'physiotherapist treating leg', 'activity')
stretch = t.img('stretch', 'A guided stretch on the treatment bed', 'A stretch (portrait)', 'physio guided stretch', 'activity')
knee = t.img('knee', 'Treating an athlete’s knee', 'A knee (landscape)', 'physio knee athlete', 'activity')
shoulder = t.img('shoulder', 'Working on a patient’s shoulder', 'A shoulder (portrait)', 'physio shoulder treatment', 'activity')
back = t.img('back', 'Treating a patient’s lower back', 'Back pain (landscape)', 'physio back treatment', 'activity')
tape = t.img('tape', 'Taping an ankle', 'Taping (landscape)', 'kinesio tape ankle', 'activity')
rehab = t.img('rehab', 'Exercises with a resistance band', 'Rehab (portrait)', 'rehab resistance band', 'activity')
field = t.img('field', 'A physio on the sports field', 'Sports (landscape)', 'physio sports field', 'activity')
coach = t.img('coach', 'Coaching an exercise in the gym', 'Exercise coaching (landscape)', 'physio coaching exercise gym', 'users')
team_c = t.img('team', 'The physio team', 'The team (landscape)', 'physiotherapy team', 'users')
arm = t.img('arm', 'Testing a patient’s arm strength', 'An assessment (portrait)', 'physio arm assessment', 'activity')
taped = t.img('taped', 'A taped shoulder, close up', 'Tape (portrait)', 'taped shoulder close up', 'activity')

C_AREAS = ['Back or neck', 'Knee or hip', 'Shoulder or arm', 'After surgery']

t.page('home', 'Home', [
    sig(hero('picker', 'Pain-free sooner, with a plan from day one.', 'Back pain, sports injuries or recovery after surgery: you leave your first visit with hands-on treatment, an exercise plan and how many sessions you’ll need. We claim from your medical aid.',
             ('Book an assessment', '/booking'), ('What we treat', '/conditions'), images=[hero_c], facts=C_AREAS),
        kicker='Physiotherapy · Bloemfontein', factsLabel='Where does it hurt?'),
    stats('facts', 'Good to know', [('No', 'referral needed'), ('Medical aid', 'claims done for you'), ('45 min', 'first assessment'), ('A plan', 'to take home')]),
    sig(cards(t, 'home', 'treat', 'What we treat', 'Common problems we help with.', [
        ('Back & neck pain', 'Desk posture, stiffness, disc problems and tension headaches.', back, 0, '/conditions'),
        ('Sports injuries', 'Sprains, runner’s knee, hamstrings — and getting back to your sport safely.', knee, 0, '/sports'),
        ('After surgery', 'Knee, hip and shoulder rehab with a plan your surgeon can see.', rehab, 0, '/conditions')]), layout='mosaic'),
    steps('first', 'Your first visit', [('Talk', 'What happened, what hurts, what you want to get back to.'), ('Assess', 'Movement, strength and the cause — not just the pain.'),
                                       ('Treat', 'Hands-on treatment on the day.'), ('Plan', 'Exercises on your phone and how many sessions to expect.')]),
    book('Free times this week', 'Choose a treatment to see the times still free.'),
    sig(priced(t, 'home', 'fees', 'Fees', [('First assessment & treatment', '45 minutes.', '45 min', 650), ('Follow-up treatment', '30 minutes.', '30 min', 520),
                                          ('Dry needling', 'With your treatment.', '+15 min', 150), ('Sports massage', '', '45 min', 480)],
        intro='We claim from your medical aid for you, at their rates.'), layout='columns', kicker='Fees'),
    sig(image_text('plan', 'A plan you can follow at home', 'Your exercises come as short videos on your phone, with how many and how often. We check in between sessions, so you know you’re doing them right.', coach, side='left', button=('Your first visit', '/first-visit')),
        layout='overlap', kicker='Between sessions', image2=tape['src'], image2Alt=tape['alt']),
    sig(crew(t, 'home', 'The team', 'Physiotherapists registered with the HPCSA.', [('Lerato Mabaso', 'Physiotherapist', 'Backs, necks and headaches.', 'arm'),
                                                                                   ('Ruan Pretorius', 'Sports physio', 'Rugby, running and return to sport.', 'field'),
                                                                                   ('Naledi Sithole', 'Physiotherapist', 'Rehab after surgery.', 'stretch')]), layout='portraits', kicker='Team'),
    sig(said(t, 'home', 'Patients say', [('My back pain had me off work. The plan was clear and I was back at my desk in two weeks.', 'Kobus V.', 'Back pain', 5),
                                         ('Got me back on the field after a hamstring tear, safely.', 'Thabo M.', 'Sports injury', 5),
                                         ('The exercise videos made all the difference after my knee op.', 'Annette L.', 'After surgery', 5)]), layout='cards', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need a doctor’s referral?', 'No — you can book directly.'), ('Will medical aid pay?', 'Most plans cover physio; we claim for you.'),
                                 ('What should I wear?', 'Comfortable clothes you can move in.')]), layout='split', kicker='Good to know', intro='Referrals, medical aid and what to wear.', linkLabel='All questions', linkHref='/faqs'),
    closing('book', 'Book', 'Book your assessment.', 'Choose a time this week — no referral needed.', shoulder, 'Book an assessment', '/booking', ('Fees', '/fees')),
], seo_title='Physiotherapist in Bloemfontein — Move Well Physio', seo_description='Hands-on physiotherapy for back pain, sports injuries and recovery after surgery. No referral needed, medical aid claims done for you.')


def c_hero(heading, text, photo):
    return sig(hero('picker', heading, text, ('Book an assessment', '/booking'), images=[photo], facts=C_AREAS), kicker='Move Well Physio', factsLabel='Where does it hurt?')


t.page('conditions', 'What we treat', [
    c_hero('What we treat', 'Backs, necks, joints, sports injuries and rehab after surgery.', back),
    features('list', 'Conditions', [('heart', 'Back & neck pain', 'Including sciatica and stiffness.'), ('star', 'Knee & hip', 'Pain, injury and arthritis.'),
                                    ('hand', 'Shoulder & arm', 'Rotator cuff, tennis elbow.'), ('calendar', 'After surgery', 'Planned rehab.'),
                                    ('smile', 'Headaches', 'From neck tension.'), ('users', 'Older adults', 'Balance and strength.')]),
    image_text('surgery', 'Rehab after surgery', 'We follow your surgeon’s protocol and send progress notes, so everyone looking after you is on the same page.', rehab, side='right'),
])

t.page('sports', 'Sports injuries', [
    c_hero('Sports injuries', 'Back to your sport — safely, and less likely to get hurt again.', field),
    image_text('return', 'Return to sport', 'Strength and movement tests before you go back, so you return when you’re ready — not just when the pain stops.', knee, side='right'),
    gallery('sport', 'On the field and in the clinic', [field, tape, taped, knee]),
])

t.page('first-visit', 'Your first visit', [
    c_hero('Your first visit', '45 minutes: we listen, assess, treat and plan.', arm),
    steps('visit', 'What happens', [('Arrive 5 minutes early', 'With your medical aid card.'), ('Talk & assess', 'About 20 minutes.'), ('Treatment', 'Hands-on, on the day.'), ('Your plan', 'Exercises on your phone.')]),
    text('wear', 'What to bring', 'Comfortable clothes, your medical aid card, and any scans or surgeon’s notes.'),
])

t.page('fees', 'Fees', [
    c_hero('Fees & medical aid', 'Clear fees — we claim from your medical aid for you.', team_c),
    priced(t, 'fees', 'fees', 'Fees', [('First assessment & treatment', '', '45 min', 650), ('Follow-up', '', '30 min', 520), ('Dry needling', 'Add-on.', '', 150), ('Sports massage', '', '45 min', 480)]),
    text('aid', 'Medical aid', 'Most medical aids cover physiotherapy from day-to-day benefits or savings. We claim for you; you pay only what isn’t covered.'),
])

t.page('team', 'Team', [
    c_hero('Our team', 'HPCSA-registered physiotherapists.', team_c),
    sig(crew(t, 'team', 'Meet the team', 'Book with anyone.', [('Lerato Mabaso', 'Physiotherapist', 'Backs and necks.', 'arm'), ('Ruan Pretorius', 'Sports physio', 'Return to sport.', 'field'), ('Naledi Sithole', 'Physiotherapist', 'Rehab.', 'stretch')]), layout='portraits', kicker='Team'),
])

t.page('faqs', 'FAQs', [
    c_hero('FAQs', 'Referrals, medical aid, sessions and what to wear.', taped),
    faq('faq', 'Questions', [('Do I need a referral?', 'No.'), ('How many sessions will I need?', 'We’ll give you an estimate at your first visit.'), ('Will medical aid pay?', 'Most plans cover physio.'),
                             ('What should I wear?', 'Comfortable clothes.'), ('Do you do dry needling?', 'Yes, with your treatment.'), ('Can I bring my scans?', 'Yes, please do.')]),
])

t.page('booking', 'Book', [
    book('Book an assessment', 'Choose a treatment and a time.'),
    reach(t, 'booking', 'Contact', 'Call or WhatsApp during opening hours.', 'Westdene, Bloemfontein', '051 000 0535', '083 000 0535', 'hello@movewell.co.za'),
    open_hours(t, 'booking', [('07:00', '18:00')] * 5 + [('08:00', '12:00'), ('', '')]),
])
menu_items(t, [('What we treat', 'conditions'), ('Sports', 'sports'), ('Your first visit', 'first-visit'), ('Fees', 'fees'), ('Team', 'team'), ('FAQs', 'faqs')])
footer_links(t, [('Fees', 'fees'), ('FAQs', 'faqs'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
