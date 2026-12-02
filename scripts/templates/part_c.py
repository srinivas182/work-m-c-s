"""Sprint 20.4c: church & NGO, school, funeral services, security — three designs each."""
from lib import *


def form(purpose, heading, intro, questions=(), submit='Send', details='Anything else?'):
    return blk('form', 'Form', purpose=purpose, heading=heading, intro=intro, detailsLabel=details, submitLabel=submit,
               leads='yes', askNews='yes', questions=[{'label': l, 'type': t, 'choices': c, 'required': r} for l, t, c, r in questions])


def banner(text, label, href, tone='brand'):
    return blk('promo', 'PromotionBanner', text=text, linkLabel=label, linkHref=href, tone=tone, starts='', ends='')


def times(id, heading, items, intro=''):
    """Service or meeting times, shown as a feature grid (day and time as the title)."""
    return features(id, heading, [('clock', t, x) for t, x in items], intro)


# Church & NGO: scripts/templates/church.py (Sprint 59, Signature).

# Schools: scripts/templates/school.py (Sprint 58, Signature).

# Funeral services: scripts/templates/funeral.py (Sprint 61, Signature).

# ───────────────────────── Security ─────────────────────────

t = T('security', 'security-armed-response', 'Armed response', 1,
      'Strong and reassuring: response times, coverage, monitoring and sign-up.', '#111827', '#DC2626', 'bold', 'square')
t.button = ('Get protected', '/quote')
h = t.img('hero', 'An armed response vehicle on patrol at night', 'A branded response vehicle on patrol', 'security patrol vehicle night', 'shield-check')
ctrl = t.img('control', 'Operators in a control room', 'Operators monitoring screens in a control room', 'security control room operators', 'monitor')
t.page('home', 'Home', [
    hero('photo', 'When the alarm goes, we’re on our way', 'Armed response, 24-hour monitoring and patrols for homes and businesses.',
         ('Get protected', '/quote'), ('Areas we cover', '/coverage'), [h], ['24-hour control room', 'PSIRA registered']),
    steps('alarm', 'When your alarm goes off', [('We see it', 'The control room receives the signal instantly.'),
                                                ('We call you', 'To check if it’s a false alarm.'),
                                                ('We respond', 'An armed officer is dispatched to your property.')]),
    features('services', 'Services', [
        ('shield', 'Armed response', 'Officers dispatched the moment your alarm triggers.'),
        ('clock', 'Monitoring', 'Alarms, panic buttons and cameras watched 24/7.'),
        ('pin', 'Patrols', 'Regular, visible patrols in your area.')]),
    image_text('control', 'Our control room', 'Describe your control room, staff and backup power, so clients know who is watching.', ctrl, 'right'),
    accreditations('Registered and compliant', [('PSIRA', 'Add your registration number'), ('Insurance', 'Public liability cover')]),
    cta('cta', 'Sign up today', 'Ask about installation and monthly fees.', 'Get a quote', '/quote'),
], seo_title='Armed response and alarm monitoring')
t.page('coverage', 'Coverage', [areas('Areas we cover', note='Not covered yet? Ask us — we may be expanding.'),
                                 packages('plans', 'Plans', [('Home', 'Monitoring and response', True, 'Get a quote', '/quote'),
                                                              ('Business', 'Monitoring, response and patrols', False, 'Get a quote', '/quote')])])
t.page('quote', 'Get a quote', [
    quote('Get a quote', 'Tell us about the property.', ['Home', 'Business', 'Estate or complex', 'Farm'],
          [('Suburb / area', 'short', '', 'yes'), ('Existing alarm?', 'yesno', '', 'no')], submit='Get my quote'),
    contact('Contact us', 'Emergencies: use your panic button or call the control room.')])
t.write()

t = T('security', 'security-guarding', 'Guarding services', 2,
      'Corporate and disciplined: guarding for sites, events and estates, with clear contracts.', '#1E3A8A', '#F59E0B', 'modern', 'soft')
t.button = ('Request a risk assessment', '/quote')
h = t.img('hero', 'A uniformed security officer at a site entrance', 'A uniformed guard at an access point', 'security guard uniform Africa', 'shield-check')
ev = t.img('events', 'Security staff at an event', 'Security staff managing an event crowd', 'event security staff', 'users')
t.page('home', 'Home', [
    hero('split', 'Trained officers. Accountable service.', 'Guarding for offices, construction sites, estates, schools and events — supervised around the clock.',
         ('Request a risk assessment', '/quote'), ('Services', '/services'), [h]),
    features('sectors', 'Who we protect', [
        ('star', 'Commercial', 'Offices, retail and warehouses.'), ('pin', 'Construction', 'Sites, plant and materials.'),
        ('users', 'Events', 'Access control and crowd management.')]),
    steps('how', 'How we start', [('Risk assessment', 'We visit and assess the site.'), ('Proposal', 'Officers, shifts and costs in writing.'),
                                 ('Deployment', 'Officers briefed and supervised from day one.')]),
    image_text('events', 'Events and crowds', 'Describe your event security: access control, crowd management and first aid.', ev, 'left'),
    accreditations('Compliance', [('PSIRA', 'Company and officers registered'), ('COIDA & UIF', 'All staff registered'), ('B-BBEE', 'Add your level')]),
    logos('clients', 'Clients'),
], seo_title='Security guarding for sites, estates and events')
t.page('services', 'Services', [services('services', 'Services', [
    ('Static guarding', 'Day and night shifts', ''), ('Access control', 'Gates, visitors and vehicles', ''), ('Patrols', 'On foot or vehicle', ''),
    ('Event security', 'Per event', ''), ('Supervision', 'Site checks and reports', '')], note='Quoted per site after a risk assessment.'),
    faq('faq', 'Questions', [('Are officers armed?', 'Say which grades and whether armed officers are available.'),
                             ('How do you supervise?', 'Explain patrol checks, reports and supervisors.')])])
t.page('quote', 'Risk assessment', [
    quote('Request a risk assessment', 'Tell us about the site.', ['Office', 'Construction', 'Estate', 'School', 'Event'],
          [('Company', 'short', '', 'yes'), ('Site address', 'short', '', 'yes'), ('Officers needed (if known)', 'short', '', 'no')], submit='Request'),
    contact('Contact us', 'Our operations desk.')])
t.write()

t = T('security', 'security-installations', 'Alarms, CCTV & fencing', 3,
      'Technical and tidy: alarms, cameras, electric fencing and gate motors, installed and serviced.', '#155E75', '#F97316', 'technical', 'soft')
t.button = ('Free site quote', '/quote')
h = t.img('hero', 'A technician installing a CCTV camera', 'A technician installing a security camera', 'technician installing CCTV camera', 'cctv')
f = t.img('fence', 'Electric fencing on a boundary wall', 'Electric fencing installed on a boundary wall', 'electric fence wall', 'zap')
g = t.img('app', 'Camera view on a phone', 'Live camera view on a phone app', 'CCTV phone app view', 'smartphone')
t.page('home', 'Home', [
    hero('collage', 'See it. Secure it.', 'Alarms, CCTV, electric fencing and gate motors — installed neatly, explained clearly, serviced when you need us.',
         ('Free site quote', '/quote'), ('What we install', '/services'), [h, f, g]),
    services('services', 'What we install', [
        ('CCTV', 'HD cameras with phone viewing', '1–2 days'), ('Alarms', 'Wireless or wired, with panic buttons', '1 day'),
        ('Electric fencing', 'Compliant installations with certificates', '1–3 days'), ('Gate motors', 'Supply, install and repair', '1 day'),
        ('Intercoms & access', 'Video intercoms and keypads', '1 day')]),
    before_after('Our installations', 'Neat cabling and tidy finishes.', 'side-by-side'),
    blk('projects', 'Portfolio', heading='Recent projects', intro='Homes, shops and estates.', projects=[]),
    features('why', 'Why us', [('check', 'Certified installers', 'Electric fence certificates issued.'),
                               ('clock', 'Fast call-outs', 'Repairs and services when you need them.'),
                               ('shield', 'Warranty', 'On parts and workmanship.')]),
    areas('Areas we cover'),
], seo_title='Alarms, CCTV, electric fencing and gate motors')
t.page('services', 'Services', [
    services('services', 'Prices', [('4-camera CCTV kit', 'Installed', ''), ('8-camera CCTV kit', 'Installed', ''), ('Alarm system', 'Installed', ''),
                                    ('Electric fencing', 'Per metre', ''), ('Gate motor', 'Supply and install', ''), ('Call-out', 'Repairs', '')],
             note='We quote after a free site visit.'),
    faq('faq', 'Questions', [('Do I get an electric fence certificate?', 'Yes, on every compliant installation.'),
                             ('Can I see cameras on my phone?', 'Yes, we set up the app and show you how.')])])
t.page('quote', 'Free site quote', [
    quote('Free site quote', 'Tell us what you need.', ['CCTV', 'Alarm', 'Electric fencing', 'Gate motor', 'Intercom'],
          [('Address / area', 'short', '', 'yes'), ('Photos (optional)', 'file', '', 'no')], submit='Book a site visit'),
    contact('Contact us', 'Service and repairs: WhatsApp us.')])
t.write()

write_slots()
print('ok')
