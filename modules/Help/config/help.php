<?php

declare(strict_types=1);

/*
 * Sprint 122.1: help on every screen — a few lines on how each page works, shown in "?" even before WURK HQ writes an
 * article for it (articles still come first). Keyed by Inertia page; plain words, what to tap, what happens.
 */
return [
    'screen_tips' => [
        'Identity::Workspace' => ['Start with “Get your business ready”: each step says why it matters, and ticks itself when done.', '“Needs you now” lists what’s waiting — bookings, orders, chats — with the button to deal with it.'],
        'Identity::Today' => ['Today is your day at a glance: what’s booked, what needs you, and one thing to do.', 'In the first week of a month it also shows what WURK brought you last month.'],
        'Identity::Menu' => ['Switch off what you don’t use — it leaves everyone’s menu but keeps working.', '“Just the basics” hides the advanced items; “Show everything” puts them back.'],
        'Website::Pages' => ['Open a page to change it, then Publish. Customers see only published pages.', '“Pages you might not need” came with your design — delete the ones you don’t offer.'],
        'Website::Posts' => ['Type a topic or tap “Speak it” and talk for a minute — WURK writes the post in your words.', 'Posts are drafts until you publish them.'],
        'Website::Menus' => ['Drag to reorder the links in your website’s menu. Up to 8 at the top.'],
        'Website::Media' => ['Upload photos once and use them anywhere — pages, products, posts.'],
        'Shop::Products' => ['Follow “Start selling online”: a product, how you get paid, your Shop page.', 'Add a photo, then “Fill in from the photo” to have the name and description written for you. Add your price.', 'Categories can hold sub-categories (Women › Dresses).'],
        'Shop::Orders' => ['The board shows every open order. Tap the button on a card to move it on — at Ready or On its way the customer is told.', 'Card payments move on by themselves; for EFT tap “Money arrived” when it’s in your bank.'],
        'Shop::Stock' => ['Count or receive stock by scanning or searching. When something runs low you’re told (the level is in Shop settings).'],
        'Shop::Settings' => ['Collection, delivery and when to warn you about low stock. Save at the bottom.'],
        'Payments::Settings' => ['Start with bank transfer (EFT) — no sign-up. Add Yoco or Paystack for cards; try test mode first.', 'The money goes straight to your own account. WURK takes nothing from your sales.'],
        'Bookings::Calendar' => ['Tap a free time to add a booking; tap a booking to move, cancel or take payment.'],
        'Bookings::Settings' => ['Add your services with prices and how long they take, then who works when — online booking only offers free times.'],
        'Crm::Leads' => ['Every enquiry lands here — chats, forms, quotes, WhatsApp, calls. Drag a card (or tap “→ next stage”) to move it on.', 'When a lead is lost, say why in one tap — over time you see what to fix.'],
        'Crm::Contacts' => ['Everyone who booked, ordered or got in touch. Open a customer to see everything at a glance.'],
        'Crm::Contact' => ['At a glance: visits, orders and what they’ve spent. WhatsApp, call or book them in from here.'],
        'Campaigns::Index' => ['Switch on an automatic journey and WURK does the rest each morning.', 'Share your “Stay in touch” link so more customers agree to hear from you.', 'Each campaign shows who came back within two weeks and what they paid.'],
        'Campaigns::Compose' => ['Choose who: everyone, or “Customers I choose” by service, product, visits, spend or birthday. Only customers who agreed get it.', 'The count updates as you choose; SMS uses credits, email is free.'],
        'Growth::Retention' => ['Every way to bring customers back, on one page. “Suggested for you” fits businesses like yours.'],
        'Messaging::Messages' => ['See how messages reach customers, and reword any message in your own voice.'],
        'Jobs::Board' => ['Each card is a job. Move it on as work happens — customers are told at the stages marked “tell”.'],
    ],
];
