<?php

declare(strict_types=1);

/*
 * Sprint 134b: the 10 industry groups the "By industry" tab filters by, and the words each of WURK's 26 industries
 * (78 designs) can be found by — so an agent who types "braids", "tyres" or "funeral" lands on the right posts.
 */

return [
    'groups' => [
        'beauty' => ['label' => 'Hair & beauty', 'industries' => ['salon-beauty', 'barbershop', 'spa-wellness', 'beauty-supplies']],
        'health' => ['label' => 'Health & fitness', 'industries' => ['health', 'fitness']],
        'food' => ['label' => 'Food & drink', 'industries' => ['hospitality', 'catering']],
        'shops' => ['label' => 'Shops & farms', 'industries' => ['spaza-grocery', 'retail', 'tailoring-fashion', 'agriculture']],
        'cars' => ['label' => 'Cars', 'industries' => ['car-mechanics', 'car-wash']],
        'home' => ['label' => 'Home & trades', 'industries' => ['trades-home', 'cleaning', 'security']],
        'stays' => ['label' => 'Stays & transport', 'industries' => ['hospitality', 'transport-logistics']],
        'learning' => ['label' => 'Schools & community', 'industries' => ['school', 'education-training', 'church-ngo', 'funeral-services']],
        'events' => ['label' => 'Events & creative', 'industries' => ['events-creative']],
        'professional' => ['label' => 'Professional services', 'industries' => ['professional-services', 'legal-accounting', 'real-estate']],
    ],
    'words' => [
        'salon-beauty' => 'salons hair braids natural hair locs luxury hair beauty neighbourhood salon',
        'barbershop' => 'barbers barbershop classic street-style studio mobile barber fade',
        'spa-wellness' => 'spas wellness massage mobile spa day spa practitioner nails lashes',
        'beauty-supplies' => 'beauty supply store salon wholesale skin care brand cosmetics',
        'health' => 'doctors dentists family doctor gp physiotherapy dental practice clinic',
        'fitness' => 'gyms trainers personal trainer yoga pilates dance studio class studio',
        'hospitality' => 'restaurants guesthouses restaurant coastal self-catering safari lodge takeaway delivery boutique guest house café bakery coffee',
        'catering' => 'caterers corporate office catering home kitchen meal prep event catering',
        'spaza-grocery' => 'spaza grocery fresh produce market wholesale bulk corner shop',
        'retail' => 'retail shops fashion boutique gifts homeware corner shop grocer',
        'tailoring-fashion' => 'tailoring fashion label alterations repairs made-to-measure tailor',
        'agriculture' => 'farms agri family farm co-operative agri project supplies feed',
        'car-mechanics' => 'mechanics workshops car service panel beater auto body tyres fitment',
        'car-wash' => 'car wash detailing mobile car wash detailing studio',
        'cleaning' => 'cleaning carpet upholstery pressure washing home cleaning office commercial',
        'trades-home' => 'plumbers electricians builders solar backup power renovations',
        'security' => 'security alarms cctv fencing armed response guarding',
        'transport-logistics' => 'transport logistics couriers removals shuttles tours freight trucking',
        'school' => 'schools colleges high school skills academy training centre primary school',
        'education-training' => 'tutors training online classes driving school early-learning centre crèche',
        'church-ngo' => 'churches ngos community church ministry outreach charity',
        'funeral-services' => 'funeral home tombstones memorials funeral cover burial society',
        'events-creative' => 'events creative venue event planner dj sound entertainment photographer',
        'professional-services' => 'consultants agencies coach advisory practice consultancy',
        'legal-accounting' => 'attorneys accountants business registration compliance accounting tax law firm',
        'real-estate' => 'estate agents rentals property management new development',
    ],
];
