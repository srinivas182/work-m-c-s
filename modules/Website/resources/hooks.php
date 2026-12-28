<?php

declare(strict_types=1);

/*
 * Sprint 137: tested hero hooks per industry, for "Pick a hook" in Easy edit. Each hook leads with what the customer
 * gets and gives a reason to act now; the angle names the selling idea, so an owner testing two can test two ideas.
 * Angles: outcome, speed, guarantee, price, local, urgency, trust. Plain South African English, no exclamation marks.
 *
 * 'match' is a list of template-key prefixes (a site on "salon-luxury" gets the salon hooks); 'general' is for the rest.
 */
return [
    'stays' => ['match' => ['stay-'], 'hooks' => [
        ['outcome', 'Your best weekend away starts here.', 'Comfortable rooms, a breakfast worth waking up for and hosts who know every good spot nearby. Book direct for our best rate.', 'Check availability'],
        ['price', 'Book direct and pay less than on booking sites.', 'The same rooms, no booking fees — and a person answers your WhatsApp within the hour.', 'See rooms and rates'],
        ['urgency', 'Weekends fill fast. Yours is still open.', 'Check live availability, pick your room and confirm in two minutes. Free cancellation up to 7 days before.', 'Check dates'],
        ['trust', 'Guests come back. Here’s why.', 'Spotless rooms, a quiet setting and breakfast cooked to order — rated by guests who stayed last month.', 'Read guest reviews'],
        ['local', 'Stay where the locals send their friends.', 'Walk to the best restaurants, beaches and trails — and get our own list of favourites when you book.', 'Book your stay'],
    ]],
    'salons' => ['match' => ['salon-', 'barbershop-'], 'hooks' => [
        ['guarantee', 'Love your hair — or we fix it free.', 'Experienced stylists, honest advice and a free consultation before every appointment. Not happy? Come back within 7 days.', 'Book an appointment'],
        ['speed', 'Book your chair in 30 seconds.', 'See open times, pick your stylist and get a WhatsApp reminder the day before. No calls, no waiting.', 'See open times'],
        ['outcome', 'Walk out feeling like yourself again.', 'Cuts, colour, braids and nails by people who listen first — so you leave with exactly what you asked for.', 'Book now'],
        ['price', 'Clear prices before you sit down.', 'Every service and price on one page, so there are no surprises at the till. New clients get 10% off the first visit.', 'See prices'],
        ['trust', 'The salon your friends keep recommending.', 'Hundreds of happy regulars, spotless stations and stylists who’ve been with us for years.', 'Book your visit'],
    ]],
    'spa' => ['match' => ['spa-'], 'hooks' => [
        ['outcome', 'One hour. Completely recharged.', 'Massages, facials and body treatments in a calm space — you’ll leave lighter than you came in.', 'Book a treatment'],
        ['urgency', 'You deserve this. Book before the weekend fills.', 'Choose your treatment and time online and get a reminder the day before.', 'See open times'],
        ['price', 'Spa days that don’t cost a fortune.', 'Packages from one treatment to a full day, with clear prices and gift vouchers for someone special.', 'See packages'],
        ['trust', 'Qualified therapists who listen first.', 'Every treatment starts with a short chat about what you need — and what you don’t.', 'Book now'],
        ['outcome', 'Give the gift of a slow afternoon.', 'Spa vouchers delivered by WhatsApp or email in minutes — they choose the day.', 'Buy a voucher'],
    ]],
    'fitness' => ['match' => ['fitness-'], 'hooks' => [
        ['guarantee', 'Your first week is free. Your results aren’t optional.', 'Coached classes, a plan for your goal and people who notice when you don’t show up.', 'Claim a free week'],
        ['outcome', 'Stronger in 6 weeks — with a plan built for you.', 'Start with a free assessment, then train with coaches who track your progress every session.', 'Book a free assessment'],
        ['speed', 'Book your class in two taps.', 'See today’s timetable, book your spot and get a reminder an hour before.', 'See the timetable'],
        ['price', 'No joining fee this month.', 'Month-to-month memberships, no long contracts — cancel any time with 30 days’ notice.', 'See memberships'],
        ['trust', 'The gym where people actually keep coming.', 'Friendly coaches, clean equipment and a community that makes it easier to show up.', 'Try a class'],
    ]],
    'restaurant' => ['match' => ['hospitality-restaurant', 'catering-'], 'hooks' => [
        ['urgency', 'Tonight’s tables are going. Grab yours.', 'Book in 30 seconds — Fridays and Saturdays fill by Wednesday.', 'Book a table'],
        ['outcome', 'Food worth the drive. Service worth coming back for.', 'Seasonal plates, a good wine list and a table that’s ready when you arrive.', 'Book a table'],
        ['local', 'Ask a local where to eat. They’ll send you here.', 'Loved by the neighbourhood for years — come see why.', 'See the menu'],
        ['price', 'A proper meal out, without the shock bill.', 'Clear prices on the menu, a set lunch special and corkage that won’t hurt.', 'See the menu'],
        ['trust', 'Planning something special? We’ll handle it.', 'Birthdays, team dinners and private events with a set menu and one person looking after you.', 'Plan an event'],
    ]],
    'cafe' => ['match' => ['hospitality-cafe', 'farm-produce'], 'hooks' => [
        ['outcome', 'Fresh from the oven every morning.', 'Bread, pastries and coffee made here daily — order ahead and skip the queue.', 'Order ahead'],
        ['speed', 'Order now. Collect in 15 minutes.', 'Pick from today’s bakes, pay online and walk straight to the counter.', 'Order for collection'],
        ['urgency', 'Celebration cakes book out fast. Order yours now.', 'Choose a size and flavour online and collect on the day — from 48 hours’ notice.', 'Order a cake'],
        ['local', 'Your neighbourhood’s favourite coffee stop.', 'Good coffee, friendly faces and a table for your laptop.', 'See the menu'],
        ['price', 'Breakfast for two from one fair price.', 'Daily breakfast specials and a loyalty card — every tenth coffee on us.', 'See specials'],
    ]],
    'takeaway' => ['match' => ['hospitality-takeaway', 'spaza-', 'grocery-'], 'hooks' => [
        ['speed', 'Hungry? Order now — ready in 20 minutes.', 'Order online for delivery or collection and pay at the door or online.', 'Order now'],
        ['price', 'Big portions. Fair prices. Every day.', 'Combos and family meals that feed everyone — see today’s specials.', 'See the menu'],
        ['urgency', 'Today’s special ends at 9pm.', 'Order before closing and get free delivery in our area.', 'Order now'],
        ['local', 'Delivered hot to your door in our area.', 'Fast delivery around the neighbourhood — track your order on WhatsApp.', 'Order for delivery'],
        ['trust', 'The taste you keep coming back for.', 'Same recipe, same quality, every single time.', 'Order now'],
    ]],
    'trades' => ['match' => ['trades-', 'cleaning-', 'security-'], 'hooks' => [
        ['speed', 'A written quote within 24 hours.', 'Tell us what you need, send a photo, and we’ll come back with a clear price — no call-out games.', 'Get a free quote'],
        ['guarantee', 'Done right the first time — or we come back free.', 'Qualified, insured teams and every job guaranteed in writing.', 'Book a callout'],
        ['urgency', 'Emergency? We can be there today.', 'Same-day callouts in our area — WhatsApp us a photo and we’ll tell you what it will cost.', 'Get help today'],
        ['price', 'Clear prices before we start. No surprises after.', 'A fixed quote you approve first — and you only pay when you’re happy.', 'Get a quote'],
        ['trust', 'The team your neighbours already use.', 'Years of jobs in your area, reviews you can read and a manager who answers the phone.', 'See our work'],
    ]],
    'health' => ['match' => ['health-'], 'hooks' => [
        ['speed', 'See someone this week — book online in a minute.', 'Pick a time that suits you, get a reminder, and we claim from your medical aid.', 'Book an appointment'],
        ['outcome', 'Feel better sooner, with a plan from day one.', 'You leave your first visit knowing what’s wrong, what we’ll do and how long it should take.', 'Book a visit'],
        ['trust', 'Care that takes time to listen.', 'Experienced practitioners who explain everything in plain language.', 'Meet the team'],
        ['price', 'Medical aid claimed for you. Clear cash prices too.', 'No paperwork for you — and if you pay cash, you’ll know the cost before you book.', 'See fees'],
        ['urgency', 'Same-week appointments available.', 'Don’t wait until it gets worse — book today and we’ll fit you in fast.', 'Find a time'],
    ]],
    'retail' => ['match' => ['retail-', 'fashion-', 'beauty-', 'agri-supplies', 'tailor-', 'alterations-', 'memorials-'], 'hooks' => [
        ['outcome', 'Find something you’ll love — or swap it free.', 'Hand-picked pieces, honest sizing and free exchanges within 14 days.', 'Shop now'],
        ['speed', 'Order today. Delivered in 2–4 days.', 'Nationwide delivery, or collect in store — you choose at checkout.', 'Shop now'],
        ['price', 'Good quality without the mall markup.', 'Fair prices every day, and specials for people on our WhatsApp list.', 'See this week’s specials'],
        ['urgency', 'New stock just landed — and it won’t last.', 'Limited pieces, restocked weekly. See what’s new before it’s gone.', 'See new arrivals'],
        ['local', 'Proudly local. Made and sold right here.', 'Support small business and get something no one else has.', 'Shop local'],
    ]],
    'cars' => ['match' => ['mechanics-', 'carwash-', 'transport-'], 'hooks' => [
        ['price', 'A fixed price before we touch your car.', 'Get a quote online, approve it first, and pay only what we agreed.', 'Get a quote'],
        ['speed', 'Drop it off in the morning. Drive home tonight.', 'Same-day services and repairs on most cars — we WhatsApp you photos as we go.', 'Book a service'],
        ['guarantee', 'Every repair guaranteed in writing.', 'Qualified technicians, quality parts and a warranty on labour and parts.', 'Book now'],
        ['trust', 'The workshop that tells you the truth.', 'We show you what needs doing now and what can wait — no upselling.', 'Book a check'],
        ['urgency', 'Spaces this week are filling up.', 'Book online in a minute and choose your drop-off time.', 'Find a time'],
    ]],
    'professional' => ['match' => ['professional-', 'business-services', 'accounting-', 'law-'], 'hooks' => [
        ['trust', 'Know where you stand after one meeting.', 'Your options in plain language and a written fee estimate before you commit to anything.', 'Book a consultation'],
        ['outcome', 'More time for your business. Less time on paperwork.', 'We handle the admin, deadlines and compliance so you can get back to work.', 'Book a free call'],
        ['speed', 'A clear answer within 48 hours.', 'Send us your question and documents online — we reply with next steps and a fixed price.', 'Ask us now'],
        ['price', 'Fixed fees. No surprise invoices.', 'Packages with clear monthly prices — you always know what you’ll pay.', 'See our fees'],
        ['guarantee', 'Never miss a deadline again — or we cover the penalty.', 'We track every date for you and remind you before anything is due.', 'Get started'],
    ]],
    'property' => ['match' => ['estate-', 'property-', 'rentals-'], 'hooks' => [
        ['outcome', 'Know what your home is really worth — free.', 'A written valuation within 48 hours from an agent who lives in your suburb.', 'Get a free valuation'],
        ['urgency', 'See new homes before they hit the portals.', 'Join our buyers’ list and get new listings on WhatsApp first.', 'Join the buyers’ list'],
        ['guarantee', 'Rent in your account by the 3rd. Every month.', 'We find, vet and manage your tenant — you get the money and the photos, not the calls.', 'List your property'],
        ['price', 'Own from less than you pay in rent.', 'See what you qualify for in two minutes, with no obligation.', 'Check what I can afford'],
        ['local', 'Agents who live where they sell.', 'Honest advice on price, schools and security from people who know every street.', 'Meet the agents'],
    ]],
    'education' => ['match' => ['education-', 'school-', 'skills-'], 'hooks' => [
        ['outcome', 'Better marks by the end of the term.', 'Small groups, a plan for each learner and progress reports parents can see.', 'Book a free trial lesson'],
        ['urgency', 'Enrolment for next term closes soon.', 'Apply online in 10 minutes — limited places in each class.', 'Apply now'],
        ['trust', 'Where children feel safe, seen and excited to learn.', 'Qualified teachers, small classes and a parent app for daily updates.', 'Book a visit'],
        ['price', 'Quality learning at a fee families can manage.', 'Clear monthly fees, sibling discounts and payment plans.', 'See fees'],
        ['outcome', 'Get qualified. Get hired.', 'Practical, accredited courses with job placement support when you finish.', 'See courses'],
    ]],
    'events' => ['match' => ['events-'], 'hooks' => [
        ['urgency', 'Your date is still open — for now.', 'Check availability for your day and lock it in with a deposit.', 'Check my date'],
        ['outcome', 'An event people will talk about for years.', 'From the first call to the last song, one person looks after every detail.', 'Plan my event'],
        ['price', 'Packages that fit your budget, clearly priced.', 'See what’s included before you call — no hidden extras.', 'See packages'],
        ['trust', 'See the moments we’ve made for others.', 'Hundreds of weddings, parties and launches — have a look at our work.', 'See our work'],
        ['speed', 'A quote for your event within 24 hours.', 'Tell us the date, place and guest count — we’ll send a clear proposal.', 'Get a quote'],
    ]],
    'community' => ['match' => ['church-', 'ministry-', 'ngo-', 'funeral-', 'agri-cooperative'], 'hooks' => [
        ['trust', 'You belong here.', 'A warm welcome every week, whoever you are and wherever you’re from.', 'Plan your visit'],
        ['outcome', 'See the difference your support makes.', 'Every rand goes further — see exactly where it’s used.', 'Give today'],
        ['urgency', 'Join us this Sunday.', 'Service times, directions and what to expect on your first visit.', 'See service times'],
        ['trust', 'Here for your family when it matters most.', 'Compassionate help 24 hours a day, with clear costs and no pressure.', 'Talk to us now'],
        ['local', 'Rooted in this community for years.', 'Find out how we help and how you can get involved.', 'Get involved'],
    ]],
    'general' => ['match' => [], 'hooks' => [
        ['outcome', 'Get exactly what you came for — done properly.', 'Friendly, experienced people and clear prices from the first message.', 'Get in touch'],
        ['speed', 'A reply within the hour.', 'Message us on WhatsApp or book online — no waiting on hold.', 'Message us'],
        ['guarantee', 'Not happy? We’ll make it right.', 'We stand behind every job and every sale, in writing.', 'See how it works'],
        ['price', 'Clear prices. No surprises.', 'See what things cost before you commit.', 'See prices'],
        ['local', 'Proudly serving our community.', 'Local people, local knowledge and reviews from your neighbours.', 'Read reviews'],
    ]],
];
