"""Health — Signature (Sprint 44): dental practice, family doctor, physiotherapy.

Three looks: a friendly modern dentist on a mint ground with reassurance cards on the opening photo (Friendly type,
round corners); a calm family practice in navy and sky with a practice card (Clean type, the Bold ground); and an
active physio in teal and orange on warm sand, opening with “where does it hurt?” (Market type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Dental practice — Signature care ─────────────────────────
t = T('health', 'health-dental', 'Dental practice', 1,
      'Signature care: a friendly, modern dental practice — a warm opening with reassurance cards, treatments with '
      'clear prices, family and cosmetic dentistry, emergencies, the team and online booking.',
      '#0F3D3E', '#8ED1C2', 'friendly', 'round')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Gentle family, cosmetic and emergency dentistry in Midrand — with evening and Saturday appointments.'
t.button = ('Book a check-up', '/booking')
t.sample('Brightside Dental', 'Midrand')
t.footer_contact = dict(address='Shop 12, Waterfall Corner, Midrand', phone='011 000 0016', whatsapp='071 000 0016',
                        email='hello@brightsidedental.co.za', hours='Mon–Fri 07:30–19:00\nSat 08:00–13:00')
hero_img = t.img('hero', 'A patient smiling in the dental chair', 'A relaxed, smiling patient in the chair (landscape)', 'smiling woman dental chair', 'smile')
mirror = t.img('mirror', 'A patient admiring her smile in a hand mirror', 'A patient happy with the result (portrait)', 'woman mirror dental smile', 'sparkles')
team = t.img('team', 'A dentist with a smiling patient', 'A friendly check-up (portrait)', 'two dentists clinic', 'users')
dentist = t.img('dentist', 'Dr Mthembu in the practice', 'A dentist portrait (portrait)', 'female dentist portrait clinic', 'user')
checkup = t.img('checkup', 'A gentle check-up with the dentist and assistant', 'A check-up in progress (landscape)', 'dentist checkup patient smiling', 'heart')
whitening = t.img('whitening', 'A tray of clean instruments with a smile sign', 'A cheerful dental still life (portrait)', 'smile whitening woman mirror', 'sparkles')
family = t.img('family', 'A patient relaxed before his check-up', 'A relaxed male patient (portrait)', 'man smiling dental chair', 'smile')
care = t.img('care', 'A hygienist cleaning a patient’s teeth', 'A hygiene appointment (landscape)', 'dental hygienist cleaning', 'droplets')
room = t.img('room', 'A modern, bright treatment room', 'The treatment room (portrait)', 'modern dental treatment room', 'home')
model = t.img('model', 'A model of teeth and instruments', 'A dental model (portrait)', 'dentist teeth model', 'message-circle')
tools = t.img('tools', 'Sterilised instruments ready for the day', 'Clean, sterilised instruments (landscape)', 'dental instruments lamp', 'shield')
calm = t.img('calm', 'A friendly nurse at the practice', 'A welcoming member of the team (landscape)', 'dentist talking patient', 'message-circle')

t.page('home', 'Home', [
    promo('promo', 'New patients: check-up, scale & polish and X-rays for R950 — or covered by most medical aids.', 'Book now', '/booking'),
    sig(hero('care', 'Gentle dentistry for the whole family.', 'Check-ups, cleaning, fillings, whitening and emergencies — explained clearly, priced upfront, and never rushed.',
             ('Book a check-up', '/booking'), ('Treatments & prices', '/treatments'), [hero_img],
             facts=('4.9 from 600+ Google reviews', 'Evening & Saturday appointments', 'Most medical aids accepted')),
        kicker='Dental practice · Midrand'),
    marquee('care-strip', ['Check-ups', 'Hygiene', 'Fillings', 'Whitening', 'Clear aligners', 'Kids’ dentistry', 'Emergencies']),
    cards(t, 'home', 'services', 'Treatments', 'Everything your smile needs', [
        ('Check-up & clean', 'Exam, X-rays, scale and polish.', care, 950, '/treatments'),
        ('Whitening & aligners', 'Brighter, straighter — planned with you.', mirror, 3500, '/cosmetic'),
        ('Kids & family', 'Friendly first visits from age two.', family, 450, '/family'),
    ], intro='Every visit starts with a conversation, and every treatment with a written quote.'),
    statement('promise', 'Our promise', 'You’ll always know what we’re doing, why, and what it costs — before we start. If you’re nervous, tell us: we go at your pace.',
              link=('Meet the team', '/about')),
    sig(image_text('nervous', 'Nervous about the dentist? You’re not alone.', 'Many of our patients hadn’t been to a dentist in years. We start with a chat in a calm room, explain every step, agree a stop signal, and offer numbing gel before every injection.\n\nFor longer treatments we can arrange sedation with an anaesthetist.', calm, side='left', button=('How we help nervous patients', '/faqs')),
        layout='overlap', kicker='Gentle care', image2=model['src'], image2Alt=model['alt']),
    steps('visit', 'Your first visit', [('Book online', 'Choose a time — evenings and Saturdays too.'), ('Check-up', 'Exam, X-rays and a gentle clean.'),
                                        ('Your plan', 'Options, prices and medical aid explained.'), ('Smile', 'Treatment at your pace.')]),
    sig(priced(t, 'home', 'prices', 'Popular treatments', [
        ('Check-up, scale & polish', 'Including two small X-rays.', '45 min', 950), ('Emergency appointment', 'Same day for pain or a broken tooth.', '30 min', 650),
        ('White filling', 'Tooth-coloured, from.', '45 min', 850, True), ('Teeth whitening — in-chair', 'One visit, with take-home top-up.', '90 min', 3500),
        ('Clear aligners', 'Full treatment, from.', '', 28000, True), ('Children’s check-up', 'Under 12s.', '20 min', 450)],
        intro='Medical aid rates apply for members; we’ll check your benefits before treatment.', note='Prices are a guide; you’ll get a written quote first.'),
        layout='columns', kicker='Fees'),
    sig(said(t, 'home', 'Patients say', [('I hadn’t been to a dentist in eight years. Dr Mthembu made it easy and painless.', 'Thandi M.', 'New patient', 5),
                                         ('My kids actually ask when their next check-up is.', 'Pieter V.', 'Family patient', 5),
                                         ('Broke a tooth on a Saturday morning — fixed by lunchtime.', 'Ravi P.', 'Emergency', 5)]), layout='spotlight', kicker='Reviews'),
    sig(crew(t, 'home', 'Your dental team', 'Experienced, gentle and easy to talk to.', [('Dr Zanele Mthembu', 'Dentist & owner', 'Family and cosmetic dentistry. 14 years in practice.', 'dentist'),
                                                                                       ('Dr Sipho Khumalo', 'Dentist', 'Root canals, crowns and nervous patients.', 'team'),
                                                                                       ('Lerato Molefe', 'Oral hygienist', 'Gentle cleans and gum care.', 'checkup')]),
        layout='portraits', kicker='Team'),
    sig(faq('faq', 'Questions', [('Do you take my medical aid?', 'We work with most medical aids and submit claims for you. Ask us to check your benefits.'),
                                 ('What if I’m in pain today?', 'Call or WhatsApp — we keep emergency slots every day.'),
                                 ('Do you see children?', 'Yes, from age two. First visits are short and fun.')]),
        layout='split', kicker='Good to know', intro='Medical aid, emergencies and children.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('07:30', '19:00')] * 5 + [('08:00', '13:00'), ('', '')]), layout='visit', kicker='Visit us', heading='Easy to reach, easy to park', image=room['src'], imageAlt=room['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'Book your check-up today.', 'Online in under a minute — or WhatsApp us.', 'Book a check-up', '/booking'),
        kicker='Book', image=family['src'], imageAlt=family['alt']),
], seo_title='Dentist in Midrand — family, cosmetic and emergency dentistry', seo_description='Gentle check-ups, fillings, whitening and emergencies. Evening and Saturday appointments; most medical aids accepted.')
t.sb('home', 'promise', signature='Dr Zanele Mthembu, dentist')
t.sb('home', 'hours', address='Shop 12, Waterfall Corner\nMidrand')


def de_hero(heading, text, button, photo):
    return sig(hero('care', heading, text, button, images=[photo], facts=('4.9 from 600+ Google reviews', 'Evening & Saturday appointments', 'Most medical aids accepted')), kicker='Brightside Dental')


t.page('treatments', 'Treatments', [
    de_hero('Treatments & fees', 'Clear prices, written quotes, and medical aid claims done for you.', ('Book a check-up', '/booking'), care),
    priced(t, 'treatments', 'general', 'General dentistry', [('Check-up, scale & polish', 'Including two small X-rays.', '45 min', 950), ('White filling', 'From.', '45 min', 850, True),
                                                             ('Root canal treatment', 'Front tooth, from.', '90 min', 4200, True), ('Crown', 'Porcelain, from.', '2 visits', 6800, True),
                                                             ('Extraction', 'Simple, from.', '30 min', 750, True), ('Emergency appointment', 'Same day.', '30 min', 650)]),
    text('quotes', 'Medical aid and quotes', 'Before any treatment beyond a check-up, you’ll receive a written quote with treatment codes, so you can confirm cover with your medical aid. We submit claims electronically and only charge you the difference.\n\nIf you’re not on medical aid, ask about our payment plans for larger treatments such as crowns and aligners.'),
    image_text('hygiene', 'Hygiene appointments', 'A professional clean every six months removes tartar, protects your gums and keeps your breath fresh. Our hygienist will show you the two or three habits that make the biggest difference at home.', care, side='left'),
])

t.page('cosmetic', 'Whitening & aligners', [
    de_hero('Whitening & clear aligners', 'Brighter and straighter — planned carefully, with results you can preview.', ('Book a consultation', '/booking'), whitening),
    offers(t, 'cosmetic', 'options', 'Cosmetic options', [
        ('In-chair whitening', ['One 90-minute visit', 'Take-home top-up kit'], 3500, True, 'Book', '/booking'),
        ('Take-home whitening', ['Custom trays', 'Two weeks of gel'], 2400, False, 'Book', '/booking'),
        ('Clear aligners', ['Scan and digital preview', 'From 6 months'], 28000, False, 'Book a consultation', '/booking'),
    ]),
    text('safe', 'Is whitening safe?', 'Professional whitening is safe when it’s planned by a dentist: we check for decay and gum problems first, protect your gums during treatment, and use gels at strengths that are legal and comfortable. Some people feel brief sensitivity for a day or two.\n\nWhitening doesn’t change the colour of fillings or crowns, so we’ll talk about any that show when you smile.'),
])

t.page('family', 'Kids & family', [
    de_hero('Dentistry for kids & families', 'Friendly first visits, sealants and fluoride — and parents in the room.', ('Book a family visit', '/booking'), family),
    steps('first', 'Your child’s first visit', [('Meet the chair', 'A ride up and down, and a look at the tools.'), ('Count the teeth', 'A gentle look with a mirror.'),
                                                ('A sticker', 'Every visit ends with a small reward.'), ('Tips for parents', 'Brushing, snacks and teething.')]),
    text('when', 'When should children first see a dentist?', 'Bring your child at around their second birthday, or earlier if you notice dark spots or they have pain. Short, happy early visits make check-ups normal — and catch small problems before they become big ones.\n\nFissure sealants on back teeth at around six and twelve years old are one of the best ways to prevent decay.'),
])

t.page('emergencies', 'Emergencies', [
    de_hero('Dental emergencies', 'Pain, a broken tooth or swelling? We keep same-day slots every day.', ('Call or WhatsApp us', '/booking'), calm),
    steps('now', 'What to do right now', [('Call or WhatsApp us', 'Tell us what happened and we’ll find a slot.'), ('Knocked-out tooth', 'Keep it in milk and come straight in.'),
                                          ('Swelling', 'A cold compress outside the cheek — never heat.'), ('Pain', 'Take the painkiller you normally use, as directed.')]),
    text('after', 'After hours', 'Outside our hours, our voicemail gives the number of the dentist on call. If you have swelling spreading to your eye or neck, or difficulty breathing or swallowing, go to the nearest emergency unit.'),
], seo_title='Emergency dentist in Midrand — same-day appointments', seo_description='Same-day emergency dental appointments for pain, broken teeth and swelling.', menu=False)

t.page('about', 'About', [
    de_hero('About the practice', 'A small, independent practice since 2011.', ('Book a check-up', '/booking'), team),
    crew(t, 'about', 'The team', '', [('Dr Zanele Mthembu', 'Dentist & owner', 'Family and cosmetic dentistry.', 'dentist'), ('Dr Sipho Khumalo', 'Dentist', 'Root canals and crowns.', 'team'),
                                      ('Lerato Molefe', 'Oral hygienist', 'Gentle cleans and gum care.', 'checkup')]),
    accreditations('Registrations', [('HPCSA registered', 'All dentists and the hygienist'), ('SADA members', 'South African Dental Association'),
                                     ('Infection control', 'Autoclave-sterilised instruments, every patient')]),
    gallery('practice', 'The practice', [room, tools, checkup, calm]),
])

t.page('faqs', 'FAQs', [
    de_hero('FAQs', 'Medical aid, appointments and nervous patients.', ('Book a check-up', '/booking'), model),
    faq('faq', 'Questions', [('Do you take my medical aid?', 'Most — we submit claims for you.'), ('Do you see nervous patients?', 'Yes — tell us when you book and we’ll plan a gentle visit.'),
                             ('How often should I have a check-up?', 'Every six months for most people.'), ('What’s your cancellation policy?', 'Free up to 24 hours before.'),
                             ('Do you have parking?', 'Free parking at Waterfall Corner.'), ('Can I pay in instalments?', 'For larger treatments, yes — ask us.')]),
])

t.page('booking', 'Book', [
    book('Book an appointment', 'Choose a treatment and a time that suits you.'),
    reach(t, 'booking', 'Contact the practice', 'WhatsApp is quickest.', 'Shop 12, Waterfall Corner, Midrand', '071 000 0016'),
    open_hours(t, 'booking', [('07:30', '19:00')] * 5 + [('08:00', '13:00'), ('', '')]),
    directions('Find us', 'Next to the pharmacy, ground floor'),
], menu=False)
menu_items(t, [('Treatments', [('General dentistry', 'treatments'), ('Whitening & aligners', 'cosmetic'), ('Kids & family', 'family')]), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Treatments', 'treatments'), ('Emergencies', 'emergencies'), ('Book', 'booking')])
t.write()

# ───────────────────────── Doctor’s practice — Signature practice ─────────────────────────
t = T('health', 'health-doctor', 'Doctor’s practice', 2,
      'Signature practice: a calm family practice — a practice card with today’s facts, services, chronic care, '
      'children and vaccinations, the doctors, fees and booking.',
      '#1E3A5F', '#7DB9E8', 'clean', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Family doctors in Durban North — appointments, chronic care, children’s health and repeat prescriptions.'
t.button = ('Book an appointment', '/booking')
t.sample('Parkview Family Practice', 'Durban North')
t.footer_contact = dict(address='41 Kensington Drive, Durban North', phone='031 000 0017', whatsapp='071 000 0017',
                        email='reception@parkviewpractice.co.za', hours='Mon–Fri 07:30–18:00\nSat 08:00–12:00')
hero_img = t.img('hero', 'A doctor talking with a patient at his desk', 'A warm consultation (landscape)', 'doctor consultation patient office', 'stethoscope')
dr1 = t.img('dr-1', 'Dr Amara Okafor', 'A doctor portrait (portrait)', 'black female doctor portrait', 'user')
bp = t.img('bp', 'A blood pressure check', 'A routine check (portrait)', 'doctor blood pressure check', 'heart')
child = t.img('child', 'A friendly doctor, ready for young patients', 'A warm doctor portrait (portrait)', 'pediatrician child consultation', 'smile')
consult = t.img('consult', 'A doctor explaining a plan to a patient', 'Explaining a plan (portrait)', 'doctor explaining patient desk', 'message-circle')
chart = t.img('chart', 'Reviewing results together', 'Reviewing results with a patient (portrait)', 'doctor reviewing chart patient', 'clipboard')
tablet = t.img('tablet', 'Results on a tablet', 'Results explained on a tablet (portrait)', 'doctor tablet results patient', 'tablet')
senior = t.img('senior', 'A doctor explaining results to a patient', 'Explaining results (landscape)', 'senior patient doctor office', 'heart')
script = t.img('script', 'Writing a prescription', 'A prescription being written (landscape)', 'doctor writing prescription', 'pen-line')
desk = t.img('desk', 'A doctor in the practice', 'A doctor at work (landscape)', 'doctor patient desk consultation', 'stethoscope')
coat = t.img('coat', 'A doctor ready for the next patient', 'A doctor at the desk (landscape)', 'doctor white coat desk', 'user')

t.page('home', 'Home', [
    promo('promo', 'Flu vaccines are in — walk in Monday to Saturday mornings.', 'Read more', '/family'),
    sig(hero('practice', 'Your family doctor, close to home.', 'Unhurried consultations, chronic care that keeps you well, and doctors who remember you — for every age, from newborns to grandparents.',
             ('Book an appointment', '/booking'), ('Our services', '/services'), [hero_img],
             facts=('Open today 07:30–18:00', 'Same-day appointments', 'Medical aid & cash patients welcome')),
        kicker='Family practice · Durban North'),
    sig(features('ways', 'How can we help today?', [
        ('calendar', 'Book an appointment', 'Online, by phone or WhatsApp.'), ('pin', 'Repeat prescriptions', 'Request online; ready in 24 hours.'),
        ('check', 'Test results', 'We call you when they’re in.'), ('heart', 'Chronic care', 'Diabetes, blood pressure, asthma.'),
        ('smile', 'Children & vaccines', 'Well-baby checks and immunisations.'), ('shield', 'Medicals & forms', 'Work, sport and travel.')]),
        layout='numbered', kicker='Start here'),
    statement('promise', 'Our promise', 'Fifteen minutes is a minimum here, not a maximum. You’ll leave knowing what’s wrong, what to do, and when to come back.',
              link=('Meet the doctors', '/about')),
    cards(t, 'home', 'services', 'Services', 'Care for every stage of life', [
        ('Everyday illness', 'Infections, injuries, aches and worries.', consult, 520, '/services'),
        ('Chronic care', 'Regular reviews that keep you well.', senior, 520, '/chronic'),
        ('Children & babies', 'Well-baby checks and vaccinations.', child, 480, '/family'),
    ], intro='Consultation fees shown for cash patients; medical aid members pay medical aid rates.'),
    sig(image_text('chronic', 'Chronic care that keeps you well', 'For diabetes, high blood pressure, asthma or thyroid conditions, we set up a simple plan: regular reviews, the right tests at the right time, and reminders so nothing slips. We register your chronic medication with your medical aid and send scripts to the pharmacy you choose.', chart, side='left', button=('Chronic care', '/chronic')),
        layout='overlap', kicker='Long-term care', image2=bp['src'], image2Alt=bp['alt']),
    steps('visit', 'Your visit', [('Book', 'Online, by phone or WhatsApp.'), ('Arrive 10 minutes early', 'Bring your ID and medical aid card.'),
                                  ('See your doctor', 'Unhurried — at least 15 minutes.'), ('Follow-up', 'Results by phone; scripts sent to your pharmacy.')]),
    sig(said(t, 'home', 'Patients say', [('Dr Okafor actually listens. I’ve never felt rushed.', 'Nomsa D.', 'Patient since 2019', 5),
                                         ('Booked online at 7 and was seen by 9. Brilliant with my toddler.', 'Kyle R.', 'Family patient', 5),
                                         ('My diabetes has never been better controlled.', 'Mr Govender', 'Chronic care', 5)]), layout='band', kicker='Reviews'),
    sig(crew(t, 'home', 'Your doctors', '', [('Dr Amara Okafor', 'General practitioner', 'Family medicine and women’s health.', 'dr-1'),
                                             ('Dr Naledi Dlamini', 'General practitioner', 'Chronic care and family medicine.', 'coat'),
                                             ('Sr Busi Zulu', 'Practice nurse', 'Vaccinations and baby clinic.', 'bp')]),
        layout='portraits', kicker='Doctors'),
    sig(faq('faq', 'Questions', [('Do you see walk-ins?', 'Yes, mornings — but booking avoids the wait.'), ('Which medical aids do you accept?', 'Most, including GEMS, Discovery and Bonitas — cash patients welcome.'),
                                 ('How do I get a repeat prescription?', 'Request it online or on WhatsApp; it’s ready within 24 hours.')]),
        layout='split', kicker='Good to know', intro='Walk-ins, medical aid and prescriptions.', linkLabel='All questions', linkHref='/faqs'),
    sig(open_hours(t, 'home', [('07:30', '18:00')] * 5 + [('08:00', '12:00'), ('', '')]), layout='visit', kicker='Visit us', heading='On Kensington Drive', image=desk['src'], imageAlt=desk['alt'], linkLabel='Get directions', linkHref='/booking'),
    sig(cta('book', 'See a doctor today.', 'Same-day appointments, every weekday.', 'Book an appointment', '/booking'),
        layout='photo', kicker='Book', image=coat['src'], imageAlt=coat['alt']),
], seo_title='Family doctor in Durban North — GP appointments and chronic care', seo_description='Same-day GP appointments, chronic care, children’s health and vaccinations. Medical aid and cash patients welcome.')
t.sb('home', 'promise', signature='Dr Amara Okafor, family doctor')
t.sb('home', 'hours', address='41 Kensington Drive\nDurban North')


def dr_hero(heading, text, button, photo):
    return sig(hero('practice', heading, text, button, images=[photo], facts=('Open today 07:30–18:00', 'Same-day appointments', 'Medical aid & cash patients welcome')),
               kicker='Parkview Family Practice')


t.page('services', 'Services', [
    dr_hero('Services', 'Everyday illness, check-ups, chronic care, children, medicals and minor procedures.', ('Book an appointment', '/booking'), consult),
    priced(t, 'services', 'fees', 'Cash fees', [('Consultation', 'Standard, at least 15 minutes.', '15 min', 520), ('Long consultation', 'For complex problems.', '30 min', 850),
                                                ('Child consultation', 'Under 12s.', '15 min', 480), ('Medical certificate exam', 'Work, sport or travel.', '20 min', 650),
                                                ('Minor procedure', 'Stitches, mole removal, from.', '30 min', 900, True), ('Repeat prescription', 'For stable chronic patients.', '', 150)],
           note='Medical aid members are billed at medical aid rates.'),
    features('more', 'Also at the practice', [('heart', 'ECGs', 'Heart tracings, same day.'), ('droplets', 'Blood tests', 'Drawn here by the lab.'),
                                              ('shield', 'Travel health', 'Vaccines and advice.'), ('smile', 'Women’s health', 'Pap smears and contraception.')]),
])

t.page('chronic', 'Chronic care', [
    dr_hero('Chronic care', 'Simple plans for diabetes, blood pressure, asthma and more.', ('Book a review', '/booking'), senior),
    steps('plan', 'How chronic care works', [('First review', 'History, examination and tests.'), ('Your plan', 'Targets, medication and lifestyle steps.'),
                                             ('Regular reviews', 'Every three to six months.'), ('Reminders', 'SMS before tests and scripts run out.')]),
    text('register', 'Chronic medication and your medical aid', 'Most medical aids pay for chronic medication from a separate benefit once it’s registered. We complete the forms with you, attach the test results your scheme needs, and renew the application each year — so your medication isn’t paid from your day-to-day benefits.'),
    image_text('results', 'Results, explained', 'We call you when results arrive, and talk through what they mean at your next review — with a printout to keep.', tablet, side='left'),
])

t.page('family', 'Children & vaccines', [
    dr_hero('Children, babies & vaccines', 'Well-baby clinic, immunisations and a doctor who is good with kids.', ('Book a baby clinic visit', '/booking'), child),
    steps('baby', 'Well-baby clinic', [('Weigh & measure', 'Growth plotted on your Road to Health booklet.'), ('Milestones', 'Development checked at every visit.'),
                                       ('Vaccines', 'On schedule, with comfort tips.'), ('Your questions', 'Feeding, sleep and rashes.')]),
    text('flu', 'Flu vaccines', 'Flu vaccines are recommended for everyone over six months, and especially for people over 65, pregnant women and anyone with a chronic condition. Walk in Monday to Saturday mornings, or book with your consultation.'),
])

t.page('about', 'Our doctors', [
    dr_hero('Our doctors', 'A small team who know their patients.', ('Book an appointment', '/booking'), dr1),
    crew(t, 'about', 'The team', '', [('Dr Amara Okafor', 'General practitioner', 'Family medicine and women’s health.', 'dr-1'),
                                      ('Dr Naledi Dlamini', 'General practitioner', 'Chronic care and family medicine.', 'coat'),
                                      ('Sr Busi Zulu', 'Practice nurse', 'Vaccinations and baby clinic.', 'bp')]),
    accreditations('Registrations', [('HPCSA registered', 'All doctors'), ('SANC registered', 'Practice nurse'), ('Practice number', 'On every invoice')]),
    gallery('practice', 'The practice', [desk, consult, script, chart]),
])

t.page('prescriptions', 'Repeat prescriptions', [
    dr_hero('Repeat prescriptions', 'For stable chronic patients — ready within 24 hours.', ('Request a prescription', '/prescriptions'), script),
    quote('Request a repeat prescription', 'We’ll WhatsApp you when it’s sent to your pharmacy.', ['Repeat prescription'],
          questions=[('Your full name', 'text', [], True), ('Medication and dose', 'text', [], True), ('Your pharmacy', 'text', [], True)]),
    text('note', 'Please note', 'Repeat prescriptions are for medication you take regularly and that your doctor has reviewed in the last six months. New symptoms need a consultation.'),
], menu=False)

t.page('faqs', 'FAQs', [
    dr_hero('FAQs', 'Appointments, medical aid, prescriptions and results.', ('Book an appointment', '/booking'), coat),
    faq('faq', 'Questions', [('Do you see walk-ins?', 'Mornings, yes.'), ('Which medical aids?', 'Most — cash patients welcome.'),
                             ('How do I get results?', 'We call you; ask at reception if you haven’t heard in three days.'), ('Do you do house calls?', 'For housebound patients, by arrangement.'),
                             ('Can I get a sick note?', 'Yes, after a consultation.'), ('What if it’s an emergency?', 'Call 10177 or go to the nearest emergency unit.')]),
])

t.page('booking', 'Book', [
    book('Book an appointment', 'Choose a doctor and a time.'),
    reach(t, 'booking', 'Contact reception', 'For results, prescriptions and questions.', '41 Kensington Drive, Durban North', '071 000 0017'),
    open_hours(t, 'booking', [('07:30', '18:00')] * 5 + [('08:00', '12:00'), ('', '')]),
    directions('Find us', 'Opposite the library, parking at the back'),
], menu=False)
menu_items(t, [('Services', 'services'), ('Chronic care', 'chronic'), ('Children & vaccines', 'family'), ('Our doctors', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Repeat prescriptions', 'prescriptions'), ('Services', 'services'), ('Book', 'booking')])
t.write()

# ───────────────────────── Physiotherapy — Signature chooser ─────────────────────────
t = T('health', 'health-physio', 'Physiotherapy & allied health', 3,
      'Signature chooser: an active physiotherapy practice — “where does it hurt?” from the first screen, conditions, '
      'treatments, sports injuries, your first visit, fees and booking.',
      '#0E5C63', '#E07A3F', 'market', 'soft')
t.branding['style'] = 'luxury'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Physiotherapy for backs, necks, knees, shoulders and sports injuries in Claremont, Cape Town.'
t.button = ('Book an assessment', '/booking')
t.sample('MoveWell Physio', 'Claremont')
t.footer_contact = dict(address='Suite 3, 18 Main Road, Claremont, Cape Town', phone='021 000 0018', whatsapp='071 000 0018',
                        email='book@movewellphysio.co.za', hours='Mon–Fri 07:00–19:00\nSat 08:00–12:00')
hero_img = t.img('hero', 'A physiotherapist treating a patient’s leg', 'Hands-on treatment (portrait)', 'physiotherapist leg rehabilitation', 'activity')
stretch = t.img('stretch', 'Hands-on treatment for the shoulder', 'Hands-on treatment (portrait)', 'physiotherapist stretching patient', 'activity')
knee = t.img('knee', 'Treating a painful knee', 'Knee treatment (portrait)', 'physiotherapist knee treatment', 'activity')
shoulder = t.img('shoulder', 'Hands-on treatment for the hip', 'Hip treatment (portrait)', 'physiotherapist shoulder patient', 'activity')
back = t.img('back', 'Hands-on treatment for back pain', 'Back treatment (portrait)', 'physiotherapy back pain treatment', 'activity')
tape = t.img('tape', 'Taping a knee after an injury', 'Sports taping (landscape)', 'kinesiology tape knee', 'activity')
rehab = t.img('rehab', 'Taping a knee for support', 'Taping (landscape)', 'rehab exercise mat physiotherapist', 'activity')
field = t.img('field', 'Sports massage for a tired knee', 'Sports massage (landscape)', 'sports therapist football field', 'activity')
coach = t.img('coach', 'Guiding a shoulder movement', 'Mobility work (landscape)', 'physiotherapist instructing patient', 'activity')
team_img = t.img('team', 'A physiotherapist with a patient on the plinth', 'The physio at work (portrait)', 'physiotherapist with patient clinic', 'user')
arm = t.img('arm', 'Electrotherapy on the knee', 'Electrotherapy (portrait)', 'physiotherapist arm stretch woman', 'activity')
taped = t.img('taped', 'Taping the lower back', 'Back taping (portrait)', 'kinesiology tape back woman', 'activity')

t.page('home', 'Home', [
    sig(hero('chooser', 'Move without pain again.', 'Hands-on treatment and a clear exercise plan for backs, necks, knees, shoulders and sports injuries — most people feel better within three sessions.',
             ('Book an assessment', '/booking'), ('Conditions', '/conditions'), [hero_img],
             facts=('Back & neck', 'Knee & hip', 'Shoulder & sports injury')),
        kicker='Physiotherapy · Claremont'),
    statement('promise', 'How we work', 'Find the cause, not just the pain. Then give you the exercises — and the confidence — to keep it from coming back.',
              link=('Your first visit', '/first-visit')),
    cards(t, 'home', 'conditions', 'Conditions', 'What we treat most', [
        ('Back & neck pain', 'Desk posture, stiffness and sciatica.', back, 620, '/conditions'),
        ('Knee & hip', 'Runner’s knee, arthritis and after surgery.', knee, 620, '/conditions'),
        ('Shoulder & elbow', 'Frozen shoulder, tendinopathy, tennis elbow.', shoulder, 620, '/conditions'),
        ('Sports injuries', 'Sprains, strains and return to sport.', tape, 620, '/sports'),
    ]),
    steps('journey', 'From pain to back to normal', [('Assess', 'A full assessment and a clear explanation.'), ('Treat', 'Hands-on treatment to ease pain.'),
                                                         ('Strengthen', 'A short exercise plan you’ll actually do.'), ('Prevent', 'Habits that stop it coming back.')]),
    sig(image_text('exercise', 'Exercise is the medicine', 'Hands-on treatment eases pain quickly, but lasting results come from the right exercises done well. Every patient leaves with a short plan on their phone — with videos — and we check and progress it at every visit.', rehab, side='left', button=('Treatments', '/treatments')),
        layout='overlap', kicker='The method', image2=coach['src'], image2Alt=coach['alt']),
    sig(priced(t, 'home', 'fees', 'Sessions & fees', [
        ('Initial assessment & treatment', 'A full assessment, explanation and first treatment.', '45 min', 720), ('Follow-up treatment', '', '30 min', 620),
        ('Sports massage', 'Pre- or post-event.', '45 min', 590), ('Dry needling add-on', 'With any treatment.', '+10 min', 150)],
        intro='Medical aids pay physiotherapy from day-to-day benefits; we claim for you.'), layout='menu', kicker='Fees', image=stretch['src'], imageAlt=stretch['alt']),
    sig(said(t, 'home', 'Patients say', [('Three sessions and my back pain of two years was gone. The exercises work.', 'Jaco S.', 'Back pain', 5),
                                         ('Got me back running the Two Oceans after a knee injury.', 'Ayesha K.', 'Sports injury', 5),
                                         ('Clear, kind and practical. Finally understood my shoulder.', 'Linda M.', 'Shoulder', 5)]), layout='spotlight', kicker='Reviews'),
    sig(gallery('practice', 'At MoveWell', [field, team_img, arm, taped, rehab, stretch]), layout='strip', kicker='The practice', linkLabel='', linkHref=''),
    sig(faq('faq', 'Questions', [('Do I need a doctor’s referral?', 'No — you can book directly. We’ll refer you if you need scans or a specialist.'),
                                 ('Does medical aid cover physio?', 'Most plans pay from day-to-day benefits; we submit the claim.'),
                                 ('What should I wear?', 'Comfortable clothes that let us see the area — shorts for knees.')]),
        layout='split', kicker='Good to know', intro='Referrals, medical aid and what to wear.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('book', 'Book your assessment.', 'Same-week appointments, early mornings and evenings.', 'Book an assessment', '/booking'),
        layout='photo', kicker='Book', image=field['src'], imageAlt=field['alt']),
], seo_title='Physiotherapist in Claremont — back, knee, shoulder and sports injuries', seo_description='Hands-on physiotherapy and exercise plans for back, neck, knee, shoulder and sports injuries. Medical aid claims.')
t.sb('home', 'promise', signature='Megan Adams, physiotherapist')


def ph_hero(heading, text, button, photo):
    return sig(hero('chooser', heading, text, button, images=[photo], facts=('Back & neck', 'Knee & hip', 'Shoulder & sports injury')), kicker='MoveWell Physio')


t.page('conditions', 'Conditions', [
    ph_hero('Conditions we treat', 'Pain, stiffness and injuries — at any age.', ('Book an assessment', '/booking'), back),
    features('list', 'Common conditions', [('hand', 'Back pain & sciatica', 'Acute and long-standing.'), ('heart', 'Neck pain & headaches', 'Often from desk posture.'),
                                           ('star', 'Knee pain', 'Runner’s knee, ligaments, after surgery.'), ('hand', 'Shoulder pain', 'Rotator cuff, frozen shoulder.'),
                                           ('check', 'Ankle sprains', 'And recurring ankle weakness.'), ('shield', 'Before & after surgery', 'Hips, knees and shoulders.')]),
    text('when', 'When should I see a physio?', 'If pain hasn’t settled after a week or two, keeps coming back, or stops you sleeping, working or exercising, it’s worth an assessment. Early treatment usually means fewer sessions.\n\nSee a doctor urgently if back pain comes with numbness around the groin, loss of bladder control, fever or unexplained weight loss.'),
])

t.page('treatments', 'Treatments', [
    ph_hero('Treatments', 'Hands-on care and an exercise plan that works.', ('Book an assessment', '/booking'), stretch),
    features('types', 'What we use', [('hand', 'Manual therapy', 'Joint mobilisation and soft-tissue release.'), ('star', 'Exercise therapy', 'Strength, mobility and control.'),
                                      ('sparkles', 'Dry needling', 'For tight, painful muscles.'), ('check', 'Taping & bracing', 'Support while you recover.'),
                                      ('heart', 'Education', 'Understand your pain and what helps.'), ('calendar', 'Home programmes', 'Videos on your phone.')]),
    image_text('needling', 'Dry needling & electrotherapy', 'Fine needles or gentle electrical stimulation can ease pain in tight, painful muscle and help you move again sooner. Both are always optional, and always combined with exercise.', arm, side='left'),
])

t.page('sports', 'Sports injuries', [
    ph_hero('Sports injuries', 'Back to running, cycling, football and the gym — safely.', ('Book an assessment', '/booking'), tape),
    steps('return', 'Return to sport', [('Settle', 'Calm the injury and keep you moving.'), ('Rebuild', 'Strength and control, step by step.'),
                                        ('Test', 'Hop, sprint and change-of-direction tests.'), ('Return', 'A plan for your first weeks back.')]),
    image_text('field', 'Pitch-side and race-day', 'We cover local school and club matches and offer race-day sports massage for the Cape Town Marathon and Two Oceans.', field),
])

t.page('first-visit', 'Your first visit', [
    ph_hero('Your first visit', 'What to expect, step by step.', ('Book an assessment', '/booking'), coach),
    steps('steps', 'Step by step', [('Arrive 5 minutes early', 'A short form on your phone.'), ('Talk', 'How it started, what helps, what doesn’t.'),
                                    ('Assess', 'Movement, strength and specific tests.'), ('Treat & plan', 'First treatment and your exercise plan.')]),
    text('bring', 'What to bring', 'Bring any scans, reports or referral letters, a list of your medication, and your medical aid card. Wear comfortable clothes — shorts for knee or hip problems, and a vest or sports bra for shoulder or back problems.'),
])

t.page('about', 'About', [
    ph_hero('About MoveWell', 'Three physiotherapists, one approach: find the cause.', ('Book an assessment', '/booking'), team_img),
    crew(t, 'about', 'The team', '', [('Megan Adams', 'Physiotherapist & owner', 'Sports and spinal physiotherapy.', 'team'), ('Ruan Botha', 'Physiotherapist', 'Knees, hips and post-surgery rehab.', 'coach'),
                                      ('Zinhle Dube', 'Physiotherapist', 'Shoulders, necks and dry needling.', 'arm')]),
    accreditations('Registrations', [('HPCSA registered', 'All physiotherapists'), ('SASP members', 'South African Society of Physiotherapy'), ('Practice number', 'On every invoice')]),
])

t.page('faqs', 'FAQs', [
    ph_hero('FAQs', 'Referrals, medical aid, sessions and what to wear.', ('Book an assessment', '/booking'), knee),
    faq('faq', 'Questions', [('Do I need a referral?', 'No.'), ('Does medical aid cover physio?', 'Most plans, from day-to-day benefits.'),
                             ('How many sessions will I need?', 'Most people need three to six.'), ('Is dry needling painful?', 'A brief ache; it’s always optional.'),
                             ('Can I bring my child?', 'Yes — we treat teenagers and children with a parent present.'), ('What’s your cancellation policy?', 'Free up to 24 hours before.')]),
])

t.page('booking', 'Book', [
    book('Book an assessment', 'Choose a time — early mornings and evenings available.'),
    reach(t, 'booking', 'Contact the practice', 'Questions before you book?', 'Suite 3, 18 Main Road, Claremont', '071 000 0018'),
    open_hours(t, 'booking', [('07:00', '19:00')] * 5 + [('08:00', '12:00'), ('', '')]),
    directions('Find us', 'Above the pharmacy, lift on the left'),
], menu=False)
menu_items(t, [('Conditions', 'conditions'), ('Treatments', 'treatments'), ('Sports injuries', 'sports'), ('First visit', 'first-visit'), ('About', 'about'), ('FAQs', 'faqs'), ('Book', 'booking')])
footer_links(t, [('Conditions', 'conditions'), ('First visit', 'first-visit'), ('Book', 'booking')])
t.write()

if __name__ == '__main__':
    write_slots()
