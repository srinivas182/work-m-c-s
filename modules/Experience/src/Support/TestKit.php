<?php

declare(strict_types=1);

namespace Wurk\Experience\Support;

/**
 * The timed task tests (Sprint 127): what WURK's team asks a tester to do, per role, with the most time it should take
 * a first-timer without help. Results are typed into HQ's UX health page; the printable kit lists the same tasks.
 */
final class TestKit
{
    /** @var array<string, array{label: string, tasks: list<array{key: string, task: string, target: int}>}> */
    public const ROLES = [
        'owner' => ['label' => 'Business owner', 'tasks' => [
            ['key' => 'signup', 'task' => 'Sign up and choose a package', 'target' => 300],
            ['key' => 'service', 'task' => 'Add your first service with its price and time', 'target' => 90],
            ['key' => 'hours', 'task' => 'Set your opening hours', 'target' => 60],
            ['key' => 'publish', 'task' => 'Publish your website', 'target' => 120],
            ['key' => 'booking', 'task' => 'Add a booking for a customer who phoned', 'target' => 45],
            ['key' => 'sale', 'task' => 'Record a cash sale', 'target' => 30],
            ['key' => 'invoice', 'task' => 'Send an invoice', 'target' => 60],
            ['key' => 'paid', 'task' => 'Mark that invoice as paid', 'target' => 20],
            ['key' => 'product', 'task' => 'Add a product with a photo', 'target' => 90],
            ['key' => 'expense', 'task' => 'Add an expense from a till slip photo', 'target' => 45],
            ['key' => 'cashup', 'task' => 'Cash up the till at closing', 'target' => 60],
            ['key' => 'invite', 'task' => 'Add a team member', 'target' => 45],
            ['key' => 'campaign', 'task' => 'Send a special to past customers', 'target' => 120],
            ['key' => 'chat', 'task' => 'Reply to a customer’s chat message', 'target' => 30],
            ['key' => 'history', 'task' => 'Find a customer and see everything they’ve booked and bought', 'target' => 20],
            ['key' => 'takings', 'task' => 'Find this week’s takings compared with last week', 'target' => 15],
            ['key' => 'brand', 'task' => 'Change your logo and main colour', 'target' => 60],
            ['key' => 'payments', 'task' => 'Switch on card payments (test mode)', 'target' => 120],
            ['key' => 'loyalty', 'task' => 'Set up a loyalty card', 'target' => 60],
            ['key' => 'payslip', 'task' => 'Print this month’s payslips', 'target' => 30],
        ]],
        'staff' => ['label' => 'Team member', 'tasks' => [
            ['key' => 'signin', 'task' => 'Accept the invitation and sign in', 'target' => 120],
            ['key' => 'today', 'task' => 'See who is booked with you today', 'target' => 10],
            ['key' => 'booking', 'task' => 'Add a walk-in booking', 'target' => 45],
            ['key' => 'move', 'task' => 'Move a booking to another time', 'target' => 30],
            ['key' => 'sale', 'task' => 'Record a sale with a tip', 'target' => 30],
            ['key' => 'customer', 'task' => 'Find a customer’s notes before they arrive', 'target' => 20],
            ['key' => 'clock', 'task' => 'Clock in and clock out', 'target' => 15],
            ['key' => 'shifts', 'task' => 'See your shifts for next week', 'target' => 15],
            ['key' => 'earnings', 'task' => 'See what you’ve earned this month', 'target' => 15],
            ['key' => 'leave', 'task' => 'Ask for a day off', 'target' => 30],
        ]],
        'hq' => ['label' => 'WURK HQ', 'tasks' => [
            ['key' => 'find', 'task' => 'Find a business by name and open it', 'target' => 15],
            ['key' => 'health', 'task' => 'List the businesses at risk', 'target' => 15],
            ['key' => 'mrr', 'task' => 'Find this month’s MRR and its change', 'target' => 15],
            ['key' => 'eft', 'task' => 'Confirm a bank-transfer payment', 'target' => 45],
            ['key' => 'failed', 'task' => 'Find failed payments and remind the business', 'target' => 45],
            ['key' => 'package', 'task' => 'Change a package’s price', 'target' => 60],
            ['key' => 'module', 'task' => 'Switch a module on for one business', 'target' => 30],
            ['key' => 'ticket', 'task' => 'Answer a support ticket', 'target' => 60],
            ['key' => 'staff', 'task' => 'Add a WURK staff member with a role', 'target' => 60],
            ['key' => 'agent', 'task' => 'Pay out an agent’s commission', 'target' => 60],
            ['key' => 'provider', 'task' => 'Switch the SMS provider', 'target' => 60],
            ['key' => 'ai', 'task' => 'See what WURK AI cost this month', 'target' => 15],
            ['key' => 'help', 'task' => 'Edit a help article', 'target' => 60],
            ['key' => 'template', 'task' => 'Preview a website template', 'target' => 20],
            ['key' => 'audit', 'task' => 'Find who changed a business’s package', 'target' => 30],
            ['key' => 'watch', 'task' => 'Open the newest problem Watchtower found', 'target' => 20],
            ['key' => 'ux', 'task' => 'Find the hardest task on UX health', 'target' => 15],
            ['key' => 'demo', 'task' => 'Create a business by hand', 'target' => 120],
            ['key' => 'credits', 'task' => 'Give a business WURK Credits', 'target' => 45],
            ['key' => 'export', 'task' => 'Download the businesses list', 'target' => 20],
        ]],
        'agent' => ['label' => 'Agent', 'tasks' => [
            ['key' => 'signin', 'task' => 'Sign in to the agent area', 'target' => 30],
            ['key' => 'link', 'task' => 'Copy your sign-up link', 'target' => 10],
            ['key' => 'demo', 'task' => 'Make a demo site for a prospect', 'target' => 120],
            ['key' => 'onboard', 'task' => 'Set up a business for an owner', 'target' => 180],
            ['key' => 'risk', 'task' => 'Find which of your businesses are at risk', 'target' => 15],
            ['key' => 'earned', 'task' => 'Find what you can be paid now', 'target' => 15],
            ['key' => 'payouts', 'task' => 'Find your last payout and its reference', 'target' => 20],
            ['key' => 'bank', 'task' => 'Change your bank details', 'target' => 90],
            ['key' => 'team', 'task' => 'See how many agents are in your team', 'target' => 15],
            ['key' => 'kit', 'task' => 'Download a flyer from the marketing kit', 'target' => 30],
        ]],
        'customer' => ['label' => 'Customer', 'tasks' => [
            ['key' => 'book', 'task' => 'Book a service on the business’s website', 'target' => 90],
            ['key' => 'deposit', 'task' => 'Pay a booking deposit', 'target' => 90],
            ['key' => 'move', 'task' => 'Move your booking to another day', 'target' => 45],
            ['key' => 'buy', 'task' => 'Buy a product from the shop', 'target' => 120],
            ['key' => 'track', 'task' => 'Track your order or job', 'target' => 20],
            ['key' => 'class', 'task' => 'Book a place in a class', 'target' => 60],
            ['key' => 'portal', 'task' => 'Sign in to your account with the emailed code', 'target' => 60],
            ['key' => 'stamps', 'task' => 'See your loyalty stamps', 'target' => 15],
            ['key' => 'review', 'task' => 'Leave a review', 'target' => 60],
            ['key' => 'gift', 'task' => 'Buy a gift voucher', 'target' => 120],
        ]],
    ];

    /** @return array{key: string, task: string, target: int}|null */
    public static function task(string $role, string $key): ?array
    {
        foreach (self::ROLES[$role]['tasks'] ?? [] as $t) {
            if ($t['key'] === $key) {
                return $t;
            }
        }

        return null;
    }
}
