"""Security — Signature (Sprint 62): armed response, guarding services, alarms, CCTV & fencing.

Judged against the ThemeForest security leaders (Securex, Protector, Guardus, SecuriGuard, Bastion): a dark slider,
service icon boxes, counters, a team grid, a quote form and a "24/7" badge. Their weaknesses for our market: no response
times or coverage areas, no PSIRA numbers, no load-shedding backup for alarms, no patrol or panic-button details, prices
never shown, and stock photos of foreign police. Three looks, each its own:
  · an armed-response company in jet black and signal red, a job card of response time, coverage and price (Technical);
  · a guarding company in navy and gold, two portraits of officers on duty (Office type);
  · an installer in slate and electric green, the words on a drafting grid with a spec sheet (Modern type).
Example content (prices, reviews, team, addresses) is shown only in previews.
"""
from lib import *

# ───────────────────────── Armed response — Signature ledger ─────────────────────────
t = T('security', 'security-armed-response', 'Armed response', 1,
      'Signature job card: an armed-response company — response time, coverage and price on a card beside the photo, '
      'monitoring, patrols and panic buttons, coverage areas, packages and sign-up.',
      '#B91C1C', '#F87171', 'technical', 'square')
t.branding['style'] = 'dark'
t.signature = True
t.footer_layout = 'signature'
t.footer_text = 'Armed response, 24-hour monitoring and drone-assisted patrols across Centurion and Midrand — PSIRA-registered, with an average response under eight minutes.'
t.button = ('Get protected', '/sign-up')
t.sample('Sentinel Response', 'Centurion')
t.footer_contact = dict(address='Unit 3, 18 Jean Avenue, Centurion', phone='012 000 0062', whatsapp='076 000 0062',
                        email='control@sentinelresponse.co.za', hours='Control room 24/7\nOffice Mon–Fri 08:00–17:00')
a_room = t.img('room', 'Our controller watching the screens in the control room', 'The control room (landscape)', 'security control room screens', 'monitor')
a_wall = t.img('wall', 'The video wall in the control room', 'Monitoring (landscape)', 'control room video wall', 'monitor')
a_night = t.img('night', 'The control room on a night shift', 'Night shift (landscape)', 'control room night shift', 'moon')
a_desk = t.img('desk', 'A controller on the radio at his desk', 'Controllers (landscape)', 'controller radio desk', 'radio')
a_drone = t.img('drone', 'A patrol drone in a clear sky', 'Drone patrols (landscape)', 'drone flying blue sky', 'plane')
a_drone2 = t.img('drone2', 'A patrol drone overhead', 'In the air (landscape)', 'drone overhead sky', 'plane')
a_pilot = t.img('pilot', 'A pilot checking the drone before take-off', 'Pre-flight (landscape)', 'drone controller hands table', 'plane')
a_remote = t.img('remote', 'Flying the patrol drone', 'The pilot (landscape)', 'drone remote controller hands', 'plane')
a_pair = t.img('pair', 'Two response officers on the radio', 'Response officers (landscape)', 'security officers radio', 'users')
a_team = t.img('team', 'Three officers ready for the shift', 'The team (landscape)', 'security officers team', 'users')
a_walk = t.img('walk', 'Officers on a foot patrol', 'Foot patrols (landscape)', 'security officers walking patrol', 'footprints')
a_two = t.img('two', 'Two officers on duty', 'On duty (portrait)', 'two security officers', 'shield')
a_brief = t.img('brief', 'A briefing before the night shift', 'Briefing (portrait)', 'security officers briefing', 'shield')

FACTS_A = ('Average response under 8 minutes', 'Monitoring and response from R399 a month', 'PSIRA registered')
t.page('home', 'Home', [
    sig(hero('ledger', 'When the alarm goes, we go.', 'Armed response, 24-hour monitoring and drone-assisted night patrols across Centurion and Midrand — with an average response under eight minutes and a control room that never sleeps.',
             ('Get protected', '/sign-up'), ('Coverage areas', '/coverage'), [a_room], facts=FACTS_A),
        kicker='Armed response · Centurion'),
    marquee('areas', ['Centurion', 'Midrand', 'Irene', 'Rooihuiskraal', 'Wierdapark', 'Eldoraigne', 'Midstream', 'Olievenhoutbosch']),
    sig(offers(t, 'home', 'packages', 'Packages', [
        ('Response', ['Armed response to your alarm', '24-hour monitoring', 'Free panic button on the app'], 399, False, 'Sign up', '/sign-up'),
        ('Response & patrols', ['Everything in Response', 'Nightly drive-by patrols', 'Holiday house checks'], 549, True, 'Sign up', '/sign-up'),
        ('Complete', ['Response and patrols', 'Alarm system on contract', 'Battery backup for load-shedding'], 799, False, 'Sign up', '/sign-up')])),
    sig(features('why', 'Why Sentinel', [('clock', 'Under 8 minutes', 'Our average response, published every month.'), ('eye', 'Drone patrols', 'Night patrols from the air in high-risk areas.'),
                                         ('phone', 'Panic on your phone', 'One tap brings a car, at home or on your street.')]), layout='numbered', kicker='Why us'),
    steps('alarm', 'When your alarm goes off', [('Signal', 'The control room sees it in seconds.'), ('Call', 'We phone you to check.'),
                                                ('Dispatch', 'The nearest car is sent — whether or not you answer.'), ('Report', 'An incident report on WhatsApp.')]),
    sig(image_text('control', 'A control room that never sleeps', 'Trained controllers watch every signal, every camera and every patrol car on a live map. When your alarm triggers, they see it within seconds — and stay on the line until an officer is at your gate.', a_desk, side='left',
                   button=('Monitoring', '/monitoring')),
        layout='overlap', kicker='Monitoring', image2=a_wall['src'], image2Alt=a_wall['alt']),
    stats('numbers', 'Last month', [('7 min 40 s', 'average response'), ('3,200', 'homes and businesses'), ('22', 'response vehicles'), ('4.8', 'average Google rating')],
          note='Response times from our control-room logs.'),
    sig(gallery('team', 'On duty', [a_team, a_pair, a_walk, a_drone, a_night, a_brief]), layout='editorial', kicker='The team', linkLabel='Patrols', linkHref='/patrols'),
    sig(said(t, 'home', 'Clients say', [('The alarm went at 2 a.m. — a car was at the gate in six minutes.', 'Mrs Pretorius', 'Rooihuiskraal', 5),
                                        ('The panic button on the app is the reason I feel safe walking the dog.', 'Lerato M.', 'Midstream', 5),
                                        ('They send the incident report on WhatsApp before I’ve even made coffee.', 'Mr Naidoo', 'Eldoraigne', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need an alarm system?', 'Yes, for response — we can install one, or link your existing system.'),
                                 ('What happens during load-shedding?', 'Your alarm runs on its battery; our control room runs on generators and inverters.'),
                                 ('Is there a contract?', 'Month to month for response; 24 months if we install the alarm.')]),
        layout='split', kicker='Good to know', intro='Alarms, power and contracts.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('protect', 'Protected by tonight.', 'Sign up online — we link your alarm the same day.', 'Get protected', '/sign-up'),
        layout='photo', kicker='Sign up', image=a_night['src'], imageAlt=a_night['alt']),
], seo_title='Armed response in Centurion and Midrand — Sentinel Response', seo_description='Armed response, 24-hour monitoring and drone-assisted patrols in Centurion and Midrand. Average response under eight minutes, from R399 a month. PSIRA registered.')


def ar_hero(heading, text, photo, button=('Get protected', '/sign-up')):
    return sig(hero('ledger', heading, text, button, images=[photo], facts=FACTS_A), kicker='Sentinel Response')


t.page('monitoring', 'Monitoring', [
    ar_hero('24-hour monitoring', 'Every alarm, camera and panic signal — watched by people.', a_wall),
    sig(features('what', 'What we watch', [('shield', 'Alarms', 'Zones, tampering and low-battery signals.'), ('eye', 'Cameras', 'Off-site video monitoring with AI alerts.'),
                                           ('phone', 'Panic buttons', 'On the app, a keyring or a wall button.')]), layout='numbered', kicker='Monitoring'),
])

t.page('patrols', 'Patrols', [
    ar_hero('Patrols', 'Drive-by patrols every night, and drones over high-risk areas.', a_drone),
    sig(features('patrol', 'Patrols', [('car', 'Vehicle patrols', 'Nightly drive-bys, logged by GPS.'), ('eye', 'Drone patrols', 'Thermal cameras over parks and open veld.'),
                                       ('home', 'Holiday checks', 'Daily checks while you’re away.')]), layout='numbered', kicker='Patrols'),
    gallery('air', 'Drone patrols', [a_drone, a_drone2, a_pilot, a_remote]),
])

t.page('coverage', 'Coverage', [
    ar_hero('Coverage areas', 'Centurion, Midrand and surrounds.', a_team),
    where(t, 'coverage', 'Where we respond', 'Average response under eight minutes in these suburbs.',
          ['Centurion', 'Midrand', 'Irene', 'Rooihuiskraal', 'Wierdapark', 'Eldoraigne', 'Midstream', 'Olievenhoutbosch', 'Highveld', 'Lyttelton'],
          note='Not on the list? Ask — we’re growing every month.'),
])

t.page('business', 'Business', [
    ar_hero('For business', 'Response, monitoring and patrols for shops, offices and estates.', a_pair),
    sig(offers(t, 'business', 'plans', 'Business plans', [
        ('Shop', ['Response and monitoring', 'Opening and closing reports', 'Panic buttons for staff'], 699, False, 'Get a quote', '/sign-up'),
        ('Office park', ['Response and patrols', 'CCTV monitoring', 'Monthly risk report'], 0, True, 'Get a quote', '/sign-up')])),
])

t.page('about', 'About', [
    ar_hero('About Sentinel', 'A Centurion company, protecting neighbours since 2010.', a_brief),
    statement('story', 'Our story', 'I spent fifteen years in the police before starting Sentinel with two cars and a control room in my garage. Our rule is simple: get there fast, and tell the client exactly what happened.',
              signature='Johannes Molefe, founder'),
    accreditations('Registered', [('PSIRA', 'Registered security service provider'), ('SAIDSA', 'Alarm installers member'), ('Insured', 'Public liability cover')]),
])

t.page('faqs', 'FAQs', [
    ar_hero('FAQs', 'Alarms, response, power and contracts.', a_two),
    faq('faq', 'Questions', [('Need an alarm?', 'Yes — we can install one.'), ('Load-shedding?', 'Alarm batteries and our generators.'), ('Contract?', 'Month to month for response.'),
                             ('Response time?', 'Under eight minutes on average.'), ('Panic button?', 'Free on the app.'), ('PSIRA?', 'Yes, every officer.')]),
])

t.page('sign-up', 'Sign up', [
    quote('Get protected', 'Tell us about your property — we’ll link your alarm the same day.', ['Response', 'Response & patrols', 'Complete', 'Business'],
          questions=[('Address', 'short', [], True), ('Do you have an alarm system?', 'yesno', [], False), ('Property type', 'choice', ['House', 'Townhouse', 'Business', 'Estate'], False)], submit='Sign me up'),
    reach(t, 'sign-up', 'Talk to us', 'Control room 24/7.', 'Unit 3, 18 Jean Avenue, Centurion', '076 000 0062'),
], menu=False)
menu_items(t, [('Monitoring', 'monitoring'), ('Patrols', 'patrols'), ('Coverage', 'coverage'), ('Business', 'business'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Sign up', 'sign-up')])
t.write()

# ───────────────────────── Guarding services — Signature portrait ─────────────────────────
t = T('security', 'security-guarding', 'Guarding services', 2,
      'Signature portrait: a guarding company — two portraits of officers on duty, guarding for sites, estates and events, '
      'how officers are trained and supervised, compliance documents and a site assessment.',
      '#1E3A8A', '#EAB308', 'office', 'soft')
t.branding['style'] = 'bold'
t.signature = True
t.footer_layout = 'columns'
t.footer_text = 'Guarding for estates, offices, construction sites and events across KwaZulu-Natal — PSIRA-graded officers, supervised every shift, with every compliance document you need.'
t.button = ('Book a site assessment', '/assessment')
t.sample('Ubhaqa Guarding Services', 'Durban')
t.footer_contact = dict(address='22 Mahatma Gandhi Road, Durban', phone='031 000 0062', whatsapp='077 000 0062',
                        email='contracts@ubhaqa.co.za', hours='Operations 24/7\nOffice Mon–Fri 08:00–17:00')
s_lead = t.img('lead', 'A senior officer on duty, smiling', 'A senior officer (portrait)', 'black security officer smiling', 'shield')
s_post = t.img('post', 'An officer at his post', 'On post (portrait)', 'security officer standing post', 'shield')
s_radio = t.img('radio', 'An officer checking in on the radio', 'Radio check (portrait)', 'security officer radio shoulder', 'radio')
s_proud = t.img('proud', 'An officer standing proud in uniform', 'Uniform (portrait)', 'security officer uniform proud', 'award')
s_look = t.img('look', 'An officer watching the entrance', 'Watchful (landscape)', 'security officer watching', 'eye')
s_side = t.img('side', 'An officer smiling at a colleague', 'Teamwork (portrait)', 'security officer smiling side', 'users')
s_talk = t.img('talk', 'An officer giving directions', 'Helping visitors (portrait)', 'security officer explaining', 'message-circle')
s_hand = t.img('hand', 'An officer at the gate', 'At the gate (portrait)', 'security officer hand chest', 'shield')
s_close = t.img('close', 'An officer’s uniform and radio', 'Equipment (portrait)', 'security uniform radio close', 'radio')
s_patrol = t.img('patrol', 'Two officers on a foot patrol', 'Foot patrols (landscape)', 'two security officers walking', 'footprints')
s_duo = t.img('duo', 'A supervisor with an officer', 'Supervision (landscape)', 'two security officers standing', 'users')
s_event = t.img('event', 'An event officer in a high-vis vest watching the crowd', 'Events (portrait)', 'security vest event crowd', 'users')
s_crowd = t.img('crowd', 'A crowd at an outdoor event', 'Crowd management (landscape)', 'crowd outdoor event', 'users')
s_barrier = t.img('barrier', 'A barrier at an event entrance', 'Access control (landscape)', 'barrier event entrance', 'shield')

FACTS_S = ('PSIRA-graded officers', 'A supervisor visits every shift', 'Site assessment within 48 hours')
t.page('home', 'Home', [
    sig(hero('portrait', 'Disciplined. Visible. On time.', 'Guarding for estates, offices, construction sites and events across KwaZulu-Natal — trained, graded officers, supervised every shift, with a report you can read every morning.',
             ('Book a site assessment', '/assessment'), ('Our services', '/services'), [s_lead, s_post], facts=FACTS_S),
        kicker='Guarding · Durban'),
    marquee('sectors', ['Residential estates', 'Office parks', 'Construction sites', 'Schools', 'Retail', 'Events', 'Warehouses', 'Hospitals']),
    cards(t, 'home', 'services', 'Services', 'Guarding for every site', [
        ('Estates & complexes', 'Access control, patrols and visitor logs.', s_hand, 0, '/services'),
        ('Business & industrial', 'Gatehouses, stock protection and searches.', s_look, 0, '/services'),
        ('Events', 'Crowd control, access and VIP protection.', s_event, 0, '/events'),
    ]),
    sig(features('standard', 'The Ubhaqa standard', [('award', 'Graded and trained', 'PSIRA grades C to A, plus our own training.'), ('users', 'Supervised', 'A supervisor visits every site, every shift.'),
                                                       ('check', 'Reported', 'An electronic patrol report every morning.')]), layout='numbered', kicker='Standards'),
    sig(image_text('training', 'Officers we’re proud of', 'Every officer is PSIRA-registered, vetted, trained in first aid and fire-fighting, and paid on time. Many have been with us for more than five years — so the faces at your gate stay the same.', s_proud, side='left',
                   button=('Our people', '/people')),
        layout='overlap', kicker='Our people', image2=s_radio['src'], image2Alt=s_radio['alt']),
    stats('numbers', 'Today', [('850', 'officers'), ('120', 'sites guarded'), ('96%', 'contracts renewed'), ('Level 1', 'B-BBEE contributor')]),
    sig(gallery('duty', 'On duty', [s_patrol, s_duo, s_side, s_talk, s_crowd, s_close]), layout='strip', kicker='On duty'),
    sig(said(t, 'home', 'Clients say', [('Six years at our estate, and residents know every officer by name.', 'Estate manager', 'Residential estate, Umhlanga', 5),
                                        ('The morning report means I know exactly what happened overnight.', 'Site manager', 'Construction site, Cornubia', 5),
                                        ('Forty thousand fans and not one incident at the gates.', 'Events manager', 'Stadium concert', 5)]), layout='band', kicker='Reviews'),
    accreditations('Compliance', [('PSIRA', 'Registered provider'), ('B-BBEE', 'Level 1 contributor'), ('COIDA', 'Letter of good standing'), ('UIF', 'Registered')]),
    sig(faq('faq', 'Questions', [('How is a guarding contract priced?', 'Per officer per shift, by grade — after a free site assessment.'),
                                 ('What if an officer doesn’t arrive?', 'A relief officer is sent within an hour, at no extra cost.'),
                                 ('Can you take over our current guards?', 'Yes, in line with section 197 of the Labour Relations Act.')]),
        layout='split', kicker='Good to know', intro='Pricing, relief and takeovers.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('assess', 'Book a free site assessment.', 'A written proposal within five working days.', 'Book a site assessment', '/assessment'),
        layout='photo', kicker='Assessment', image=s_patrol['src'], imageAlt=s_patrol['alt']),
], seo_title='Security guarding in Durban and KZN — Ubhaqa Guarding Services', seo_description='Guarding for estates, offices, construction sites and events across KwaZulu-Natal: PSIRA-graded officers, supervised every shift, with daily reports and full compliance.')


def gs_hero(heading, text, photos, button=('Book a site assessment', '/assessment')):
    return sig(hero('portrait', heading, text, button, ('Our services', '/services'), images=photos, facts=FACTS_S), kicker='Ubhaqa Guarding Services')


t.page('services', 'Services', [
    gs_hero('Our services', 'Estates, business sites and construction.', [s_hand, s_look]),
    sig(features('serv', 'Services', [('home', 'Access control', 'Visitor logs, ID scanning and gate management.'), ('eye', 'Patrols', 'Foot and vehicle patrols with electronic checkpoints.'),
                                      ('shield', 'Asset protection', 'Gatehouses, stock counts and searches.')]), layout='numbered', kicker='Services'),
    sig(priced(t, 'services', 'rates', 'Guide rates', [
        ('Grade C officer', 'Per 12-hour shift.', '12 hrs', 1150, True), ('Grade B officer', 'Per 12-hour shift, supervisor.', '12 hrs', 1450, True),
        ('Event officer', 'Per 8-hour event shift.', '8 hrs', 850, True), ('Armed officer', 'Per 12-hour shift.', '12 hrs', 1950, True)]), layout='columns', kicker='Rates'),
])

t.page('estates', 'Estates', [
    gs_hero('Estates & complexes', 'Access control, patrols and residents who feel safe.', [s_patrol, s_hand]),
    steps('estate', 'An estate contract', [('Assessment', 'Gates, perimeter and blind spots.'), ('Plan', 'Officers, shifts and patrol routes.'),
                                           ('Handover', 'Introductions to the HOA and residents.'), ('Monthly review', 'Incidents, trends and improvements.')]),
    text('visitors', 'Visitor management', 'Our officers log every visitor and contractor on a tablet, scan driver’s licences where the estate allows it, and share a daily access report with the managing agent.'),
])

t.page('events', 'Events', [
    gs_hero('Event security', 'Concerts, festivals, conferences and weddings.', [s_event, s_side]),
    sig(features('ev', 'Event services', [('users', 'Crowd control', 'Trained stewards and response teams.'), ('check', 'Access control', 'Ticket checks, searches and accreditation.'),
                                          ('star', 'VIP protection', 'Close protection for artists and guests.')]), layout='numbered', kicker='Events'),
    gallery('events', 'Events', [s_event, s_crowd, s_barrier, s_talk]),
])

t.page('people', 'Our people', [
    gs_hero('Our people', 'Trained, graded, supervised — and paid on time.', [s_proud, s_radio]),
    steps('train', 'Every officer’s training', [('PSIRA grade', 'Grades C to A.'), ('First aid & fire', 'Level 1, refreshed yearly.'),
                                                ('Site induction', 'Your rules, your risks.'), ('Monthly drills', 'Response and emergency drills.')]),
])

t.page('about', 'About', [
    gs_hero('About Ubhaqa', '“Ubhaqa” means the torch. We’ve lit the way since 2005.', [s_duo, s_lead]),
    statement('story', 'Our story', 'I started as a Grade E officer at a Durban warehouse. Now I run 850 officers — and I still visit sites at night, because that’s where the job is done.',
              signature='Sibusiso Mthembu, managing director'),
])

t.page('faqs', 'FAQs', [
    gs_hero('FAQs', 'Contracts, grades, relief and compliance.', [s_close, s_talk]),
    faq('faq', 'Questions', [('Pricing?', 'Per officer per shift, by grade.'), ('Relief officers?', 'Within an hour.'), ('Takeovers?', 'Yes, section 197.'),
                             ('Compliance documents?', 'PSIRA, B-BBEE, COIDA, UIF and insurance.'), ('Reports?', 'Every morning, electronically.'), ('Contract length?', 'Usually 12 months.')]),
])

t.page('assessment', 'Site assessment', [
    quote('Book a free site assessment', 'Tell us about the site — we’ll visit within 48 hours.', ['Residential estate', 'Office or business', 'Construction site', 'Event', 'Other'],
          questions=[('Company or estate name', 'short', [], True), ('Site address', 'short', [], True), ('Officers you think you need', 'short', [], False)], submit='Book my assessment'),
    reach(t, 'assessment', 'Talk to us', 'Operations 24/7.', '22 Mahatma Gandhi Road, Durban', '077 000 0062'),
], menu=False)
menu_items(t, [('Services', 'services'), ('Estates', 'estates'), ('Events', 'events'), ('Our people', 'people'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Site assessment', 'assessment')])
t.write()

# ───────────────────────── Alarms, CCTV & fencing — Signature blueprint ─────────────────────────
t = T('security', 'security-installations', 'Alarms, CCTV & fencing', 3,
      'Signature blueprint: a security installer — the words on a drafting grid with a spec sheet, alarms, CCTV, electric '
      'fencing and gate motors with prices, load-shedding backup, servicing and a free site survey.',
      '#334155', '#22C55E', 'modern', 'soft')
t.branding['style'] = 'minimal'
t.signature = True
t.footer_layout = 'centered'
t.footer_text = 'Alarms, CCTV, electric fencing, gate motors and battery backup — installed and serviced across Pretoria East by certified technicians.'
t.button = ('Free site survey', '/survey')
t.sample('Ironclad Security Systems', 'Pretoria East')
t.footer_contact = dict(address='14 Garsfontein Road, Pretoria East', phone='012 000 0162', whatsapp='078 000 0062',
                        email='install@ironclad.co.za', hours='Mon–Fri 07:30–17:00\nSat 08:00–12:00\nCall-outs 24/7')
i_dome = t.img('dome', 'A modern office building we protect', 'Commercial sites (landscape)', 'modern office building facade', 'building-2')
i_smart = t.img('smart', 'A smart camera, sensors and the app on a phone', 'Smart home (landscape)', 'smart home camera phone sensors', 'smartphone')
i_wall = t.img('wall', 'Bullet cameras on an outside wall', 'Outdoor cameras (landscape)', 'security cameras outside wall', 'cctv')
i_fence = t.img('fence', 'A security fence topped with barbed wire', 'Fencing (landscape)', 'security fence barbed wire', 'fence')
i_cable = t.img('cable', 'Our technician running cable from the van', 'Installation (landscape)', 'technician cable van', 'cable')
i_ladder = t.img('ladder', 'Technicians on a ladder installing a screen', 'On site (landscape)', 'technician ladder installation', 'wrench')
i_plan = t.img('plan', 'Planning a system at the whiteboard', 'Design (landscape)', 'technicians planning whiteboard', 'ruler')
i_tablet = t.img('tablet', 'A tablet showing the system on its stand', 'Control (portrait)', 'tablet stand control', 'tablet')
i_home = t.img('home', 'A modern home with a covered walkway', 'A home we protect (landscape)', 'modern house walkway', 'home')
i_night = t.img('night', 'A building lit at night', 'At night (portrait)', 'building night lights', 'moon')
i_check = t.img('check', 'A technician checking a device on his tablet', 'Testing (landscape)', 'technician tablet check', 'check')

SPEC = ('Alarm with app from R6,950', 'Four-camera CCTV from R9,500', 'Battery backup on every system')
t.page('home', 'Home', [
    sig(hero('blueprint', 'Security, designed properly.', 'Alarms, CCTV, electric fencing, gate motors and battery backup — designed for your property, installed neatly by certified technicians and serviced for years.',
             ('Free site survey', '/survey'), ('Prices', '/prices'), [i_smart], facts=SPEC),
        kicker='Security installations · Pretoria East'),
    marquee('brands', ['Alarms', 'CCTV', 'Electric fencing', 'Gate motors', 'Intercoms', 'Beams', 'Battery backup', 'Smart locks']),
    cards(t, 'home', 'systems', 'What we install', 'Layers of protection', [
        ('Alarms & beams', 'Wireless or wired, with an app.', i_smart, 6950, '/alarms'),
        ('CCTV', 'HD cameras you can watch on your phone.', i_wall, 9500, '/cctv'),
        ('Fencing & gates', 'Electric fencing and gate motors.', i_fence, 12500, '/fencing'),
    ], intro='Installed prices from, for a typical home.'),
    sig(features('why', 'Why Ironclad', [('check', 'Certified', 'SAIDSA technicians and electrical COCs.'), ('clock', 'Backup power', 'Every system keeps running through load-shedding.'),
                                         ('shield', '2-year warranty', 'On equipment and workmanship.')]), layout='numbered', kicker='Why us'),
    steps('process', 'How it works', [('Survey', 'A free visit to walk your property.'), ('Design', 'A written plan and quote.'),
                                      ('Install', 'Neat cabling, usually in one day.'), ('Handover', 'We set up the app and show the family.')]),
    sig(image_text('install', 'Neat installations, every time', 'Cables in trunking, not taped to walls. Cameras placed where they actually see faces. Batteries sized for four hours of load-shedding. We leave your home cleaner than we found it.', i_cable, side='left',
                   button=('Our process', '/process')),
        layout='overlap', kicker='Workmanship', image2=i_ladder['src'], image2Alt=i_ladder['alt']),
    stats('numbers', 'Since 2011', [('4,500+', 'systems installed'), ('1 day', 'typical home installation'), ('4 hrs', 'battery backup'), ('4.9', 'average Google rating')]),
    sig(said(t, 'home', 'Clients say', [('The cameras caught the number plate of the car that tried our gate. Police had it in a day.', 'Mr van Wyk', 'CCTV, Garsfontein', 5),
                                        ('Neatest installation I’ve ever seen — you can’t see a single cable.', 'Nomsa D.', 'Alarm, Faerie Glen', 5),
                                        ('Load-shedding for four hours and the fence and cameras never went off.', 'Priya R.', 'Fencing & backup', 5)]), layout='spotlight', kicker='Reviews'),
    sig(faq('faq', 'Questions', [('Do I need permission for an electric fence?', 'Yes — every electric fence needs a certificate of compliance, which we issue.'),
                                 ('Can I watch my cameras on my phone?', 'Yes, on the free app, with alerts for people and cars.'),
                                 ('Will it work during load-shedding?', 'Yes — every system includes battery backup for at least four hours.')]),
        layout='split', kicker='Good to know', intro='Certificates, apps and power.', linkLabel='All questions', linkHref='/faqs'),
    sig(cta('survey', 'Book a free site survey.', 'A technician will walk your property and send a written quote.', 'Free site survey', '/survey'),
        layout='photo', kicker='Survey', image=i_home['src'], imageAlt=i_home['alt']),
], seo_title='Alarms, CCTV and electric fencing in Pretoria East — Ironclad', seo_description='Alarms, CCTV, electric fencing, gate motors and battery backup installed and serviced in Pretoria East by certified technicians. Free site survey.')


def ic_hero(heading, text, photo, button=('Free site survey', '/survey')):
    return sig(hero('blueprint', heading, text, button, ('Prices', '/prices'), images=[photo], facts=SPEC), kicker='Ironclad Security Systems')


t.page('alarms', 'Alarms', [
    ic_hero('Alarms & beams', 'Wireless or wired, monitored or app-only.', i_smart),
    sig(features('alarm', 'Alarm options', [('home', 'Indoor sensors', 'Pet-friendly passives in every room.'), ('eye', 'Outdoor beams', 'Catch intruders before they reach the house.'),
                                            ('phone', 'App control', 'Arm, disarm and get alerts on your phone.')]), layout='numbered', kicker='Alarms'),
])

t.page('cctv', 'CCTV', [
    ic_hero('CCTV', 'HD cameras that see faces and number plates.', i_wall),
    sig(features('cam', 'Cameras', [('eye', 'Night vision', 'Colour at night with built-in lights.'), ('phone', 'On your phone', 'Live view and playback anywhere.'),
                                     ('check', 'Smart alerts', 'People and vehicles only — no cat alarms.')]), layout='numbered', kicker='CCTV'),
    gallery('cams', 'Cameras', [i_wall, i_smart, i_tablet, i_dome]),
])

t.page('fencing', 'Fencing & gates', [
    ic_hero('Electric fencing & gate motors', 'Certified fencing and gate motors with battery backup.', i_fence),
    sig(features('fence', 'Fencing & gates', [('shield', 'Electric fencing', 'Certified, with a COC.'), ('car', 'Gate motors', 'Sliding and swing, with anti-theft brackets.'),
                                              ('phone', 'Intercoms', 'Answer the gate from your phone.')]), layout='numbered', kicker='Perimeter'),
])

t.page('prices', 'Prices', [
    ic_hero('Prices', 'Installed prices for a typical home.', i_plan),
    sig(priced(t, 'prices', 'prices', 'Installed prices', [
        ('Alarm with app', '4 sensors, panel, siren, battery.', '1 day', 6950, True), ('Four-camera CCTV', 'HD cameras, recorder, app.', '1 day', 9500, True),
        ('Outdoor beams', 'Per pair, installed.', '', 2950, True), ('Electric fencing', 'Per metre, with COC.', '', 180, True),
        ('Sliding gate motor', 'Installed, with battery.', '', 8500, True), ('Battery backup', '4 hours for alarm, fence and cameras.', '', 4500, True)]),
        layout='board', kicker='Prices'),
])

t.page('process', 'Our process', [
    ic_hero('Our process', 'Survey, design, install, hand over — and service.', i_check),
    steps('steps', 'Step by step', [('Survey', 'Free, within the week.'), ('Design', 'A written plan with every device.'),
                                    ('Install', 'Neat and tested.'), ('Service', 'Yearly checks and battery tests.')]),
])

t.page('about', 'About', [
    ic_hero('About Ironclad', 'Certified installers in Pretoria East since 2011.', i_night),
    statement('story', 'Our story', 'I was an electrician who kept fixing other people’s messy security installations. So I started Ironclad to do it properly the first time — designed, neat and backed up.',
              signature='Pieter Mahlangu, founder'),
    accreditations('Certified', [('SAIDSA', 'Alarm installers'), ('Electrical', 'Registered electricians, COCs issued'), ('PSIRA', 'Registered')]),
])

t.page('faqs', 'FAQs', [
    ic_hero('FAQs', 'Certificates, apps, power and warranties.', i_tablet),
    faq('faq', 'Questions', [('Electric fence COC?', 'Yes, we issue it.'), ('Phone app?', 'Free.'), ('Load-shedding?', 'Battery backup included.'),
                             ('Warranty?', 'Two years.'), ('Servicing?', 'Yearly, with battery tests.'), ('Existing system?', 'We can upgrade it.')]),
])

t.page('survey', 'Site survey', [
    quote('Book a free site survey', 'Tell us about your property — a technician will visit this week.', ['Alarm', 'CCTV', 'Electric fencing', 'Gate motor', 'Battery backup'],
          questions=[('Address', 'short', [], True), ('Property type', 'choice', ['House', 'Townhouse', 'Business', 'Estate'], False)], submit='Book my survey'),
    reach(t, 'survey', 'Talk to us', 'Call-outs 24/7.', '14 Garsfontein Road, Pretoria East', '078 000 0062'),
], menu=False)
menu_items(t, [('Alarms', 'alarms'), ('CCTV', 'cctv'), ('Fencing & gates', 'fencing'), ('Prices', 'prices'), ('About', 'about')])
footer_links(t, [('FAQs', 'faqs'), ('Site survey', 'survey')])
t.write()

if __name__ == '__main__':
    write_slots()
