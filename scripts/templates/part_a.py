"""Sprint 20.4a: barbershop, cleaning, car wash, catering — three designs each, each with its own structure."""
from lib import *

# ───────────────────────── Barbershop ─────────────────────────

t = T('barbershop', 'barbershop-classic', 'Classic barbershop', 1,
      'Timeless and warm: a proper chair, a hot towel and a sharp line-up.', '#7C2D12', '#CA8A04', 'classic', 'square')
t.button = ('Book a cut', '/book')
hero_img = t.img('hero', 'A barber giving a client a clean fade', 'A barber finishing a sharp fade on a client in the chair', 'Black barber fade haircut', 'scissors')
chair = t.img('chair', 'The barber’s chair and mirror', 'The shop: chairs, mirrors and warm light, ready for clients', 'barbershop interior chairs', 'armchair')
cut1 = t.img('cut-1', 'A skin fade with a crisp line-up', 'A finished skin fade with a crisp line-up', 'skin fade haircut', 'scissors')
cut2 = t.img('cut-2', 'A beard trimmed and shaped', 'A beard trim and shape, close up', 'beard trim barber', 'scissors')
cut3 = t.img('cut-3', 'Twists on short natural hair', 'Short twists or a sponge style on natural hair', 'twists short natural hair man', 'scissors')
t.page('home', 'Home', [
    hero('split', 'Sharp cuts. Proper shaves. No rush.', 'Fades, line-ups, beard work and hot-towel shaves — done properly, by barbers who know your style.',
         ('Book a cut', '/book'), ('Prices', '/prices'), [hero_img], ['Walk-ins welcome', 'Open Saturdays']),
    services('services', 'The menu', [
        ('Fade', 'Skin, low, mid or high — finished with a line-up', '45 min'),
        ('Chiskop', 'Clean shave with a razor finish', '30 min'),
        ('Beard trim & shape', 'Shaped, lined and oiled', '20 min'),
        ('Hot-towel shave', 'Lather, straight razor and a cold towel to finish', '40 min'),
        ('Kids’ cut', 'Under 12s, patient barbers', '30 min')],
        intro='Prices on the board in the shop. Ask about student days.'),
    image_text('story', 'A barbershop, the way it should be', 'Tell people when you opened, who taught you, and why your regulars keep coming back. Mention the music, the conversation and the coffee.', chair, 'left'),
    gallery('cuts', 'Fresh from the chair', [cut1, cut2, cut3]),
    reviews('What the regulars say'),
    cta('cta', 'Your chair is waiting', 'Book a time, or walk in — we’ll fit you in.', 'Book a cut', '/book'),
], seo_title='Classic barbershop — fades, shaves and beard work')
t.page('prices', 'Prices', [
    services('services', 'Cuts and shaves', [
        ('Fade', 'Any fade, with a line-up', '45 min'), ('Taper', 'Natural finish at the neck', '40 min'),
        ('Chiskop', 'Razor finish', '30 min'), ('Line-up only', 'Edges and beard line', '15 min'),
        ('Beard trim & shape', 'Shaped, lined and oiled', '20 min'), ('Hot-towel shave', 'Straight razor', '40 min'),
        ('Dye', 'Black or colour, cut not included', '30 min'), ('Kids’ cut', 'Under 12s', '30 min')],
        note='Pensioners and students: ask about weekday specials.'),
    packages('packages', 'Regulars', [
        ('Fresh every fortnight', 'Two cuts a month, booked ahead, beard trim included', True, 'Ask us', '/book'),
        ('Groom & groomsmen', 'Cuts and shaves for the wedding party, at the shop or the venue', False, 'Ask us', '/book')]),
])
t.page('team', 'The barbers', [
    team('The barbers', 'Each barber, their speciality and the days they work.'),
    hours('Late nights on Fridays. Closed on public holidays unless we say so.'),
])
t.page('book', 'Book', [
    book(), contact('Visit the shop', 'Walk in, or book a chair so you don’t wait.'), directions('Find the shop', 'Tell people what the shop is next to.')], menu=True)
t.write()

t = T('barbershop', 'barbershop-studio', 'Street-style studio', 2,
      'Loud, fresh and late-open: designs, colour and a culture people come back for.', '#111827', '#22D3EE', 'bold', 'round')
t.button = ('Book now', '/book')
hero_img = t.img('hero', 'A barber cutting a hair design', 'A barber shaping a hair design or part, in the studio’s lights', 'barber hair design', 'scissors')
work1 = t.img('work-1', 'A freestyle hair design', 'A freestyle hair design or part, close up', 'hair design pattern barber', 'sparkles')
work2 = t.img('work-2', 'Platinum-blonde short hair', 'A colour job: platinum, blonde or bright colour on short hair', 'bleached short hair man', 'sparkles')
work3 = t.img('work-3', 'A high-top fade', 'A high-top, flat-top or sponge twists', 'high top fade', 'scissors')
work4 = t.img('work-4', 'Clients waiting in the studio', 'The studio busy with clients and barbers', 'busy barbershop', 'users')
t.page('home', 'Home', [
    hero('photo', 'Your cut. Your story.', 'Designs, colour, fades and line-ups — open late, music loud, chairs ready.',
         ('Book now', '/book'), ('See the work', '/work'), [hero_img], ['Open until 20:00 on Fridays', 'Designs from the first cut']),
    stats('numbers', 'The studio in numbers', [('5', 'chairs'), ('7 days', 'a week'), ('20:00', 'late on Fridays')], note='Change these to your own.'),
    gallery('work', 'The work', [work1, work2, work3, work4]),
    services('services', 'What we do', [
        ('Fade + design', 'Any fade with a freestyle design', '1 hr'), ('Colour', 'Platinum, blonde or bright colour', '1–2 hrs'),
        ('Twists & sponge', 'Two-strand or sponge twists', '45 min'), ('Line-up', 'Edges and beard line', '15 min')]),
    video('Inside the studio', 'Thirty seconds of the studio on a Friday night.', 'The studio on a busy Friday night'),
    logos('brands', 'Products we use'),
    cta('cta', 'Lock in your chair', 'Book ahead on weekends — we fill up fast.', 'Book now', '/book'),
], seo_title='Barber studio — fades, designs and colour')
t.page('work', 'The work', [
    gallery('work', 'Latest cuts', [work1, work2, work3, work4], intro='New work every week on our socials.'),
    before_after('Before & after', 'From overgrown to sharp.'),
])
t.page('prices', 'Prices', [
    services('services', 'Prices', [
        ('Fade', 'Any fade', '45 min'), ('Fade + design', 'Freestyle design', '1 hr'), ('Colour', 'Bleach and tone', '1–2 hrs'),
        ('Twists & sponge', 'Two-strand or sponge', '45 min'), ('Beard', 'Shape and line', '20 min'), ('Kids', 'Under 12s', '30 min')]),
    packages('memberships', 'Studio pass', [
        ('Fresh Friday pass', 'A cut every Friday this month, guaranteed slot', True, 'Join', '/book'),
        ('Crew booking', 'Four or more friends — before a party or a match', False, 'Ask us', '/book')]),
])
t.page('book', 'Book', [book(), contact('Hit us up', 'WhatsApp is quickest.'), hours('Late on Fridays and Saturdays.'), directions()])
t.write()

t = T('barbershop', 'barbershop-mobile', 'Mobile barber', 3,
      'We come to you: homes, offices, events and weddings.', '#065F46', '#F59E0B', 'modern', 'soft')
t.button = ('Book a visit', '/book')
hero_img = t.img('hero', 'A barber cutting a client’s hair at home', 'A barber cutting hair in a client’s home or office', 'barber cutting hair at home', 'scissors')
kit = t.img('kit', 'A barber’s kit laid out neatly', 'A clean, neatly laid-out barber kit (clippers, cape, brushes)', 'barber tools clippers', 'briefcase', decorative=True)
event = t.img('event', 'Groomsmen getting cuts before a wedding', 'Groomsmen or a team getting cuts before an event', 'groomsmen getting ready', 'users')
t.page('home', 'Home', [
    hero('centered', 'A fresh cut, without leaving home', 'Your barber comes to your home, office or venue — with everything needed, and leaves it clean.',
         ('Book a visit', '/book'), ('Where we go', '/areas')),
    steps('how', 'How it works', [
        ('Book a time', 'Choose a day and time, and tell us where.'), ('We arrive set up', 'Clippers, cape, mirror and a clean-up kit.'),
        ('Look sharp', 'Cut, line-up and beard — and we sweep up before we go.')]),
    image_text('kit', 'Everything comes with us', 'Clean, sterilised tools for every client, a cape and a mirror. All we need is a chair and a plug.', kit, 'right'),
    packages('packages', 'Ways to book', [
        ('Home visit', 'One or more cuts at your home', False, 'Book', '/book'),
        ('Office day', 'We set up at your office for the team', True, 'Ask us', '/book'),
        ('Weddings & events', 'The groom, groomsmen and guests, on the day', False, 'Ask us', '/book')]),
    image_text('events', 'For the big day', 'Calm, on time and on site: cuts for the groom, groomsmen and family before the photos.', event, 'left'),
    reviews(),
    faq('faq', 'Good to know', [
        ('Is there a call-out fee?', 'It depends on the distance — we tell you the total when you book.'),
        ('How many people can you do in one visit?', 'As many as you need; we plan the time so nobody rushes.'),
        ('Do you bring everything?', 'Yes. We only need a chair, light and a plug point.')]),
], seo_title='Mobile barber — haircuts at home, at work and at events')
t.page('areas', 'Where we go', [
    areas('Areas we cover', 'We travel to these areas. Further away? Ask us.', note='A travel fee may apply outside our main areas.'),
    services('services', 'Prices', [
        ('Cut at home', 'Any cut and line-up', '45 min'), ('Beard', 'Shape and line', '20 min'), ('Kids', 'Under 12s, at home', '30 min')]),
])
t.page('book', 'Book', [
    book('Book a visit', 'Choose a time; tell us the address when you book.'),
    quote('Groups, offices and events', 'Tell us the date, place and number of people.', ['Office day', 'Wedding', 'Event', 'Family at home'],
          [('Date', 'date', '', 'yes'), ('How many people?', 'short', '', 'yes'), ('Where?', 'short', '', 'yes')], submit='Ask for a quote'),
    contact('Contact us', 'WhatsApp is quickest.')])
t.write()

# Cleaning: scripts/templates/cleaning.py (Sprint 55, Signature).

# Car wash: scripts/templates/motor.py (Sprint 54, Signature).

# ───────────────────────── Catering: scripts/templates/catering.py (Sprint 47, Signature) ─────────────────────────

write_slots()
print('ok')
