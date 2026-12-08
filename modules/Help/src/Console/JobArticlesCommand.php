<?php

declare(strict_types=1);

namespace Wurk\Help\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sprint 105: help articles for job cards — what owners read in the back office, and what WURK's website chat and Ask
 * WURK answer from (so "can WURK manage my workshop's jobs?" gets a true "yes, like this"). Runs on every release but
 * adds them once: when the Jobs category exists, nothing happens, so staff edits and deletions in Admin → Help stand.
 */
final class JobArticlesCommand extends Command
{
    protected $signature = 'help:job-articles';

    protected $description = 'Add the help articles on job cards, once';

    private const ARTICLES = [
        ['jobs-from-request-to-collection', 'Jobs: from request to collection', 'How a job card works for workshops and trades — request, quote, approval, the team, updates and the invoice.', ['Jobs::Board', 'Jobs::Show', 'Jobs::Create'], <<<'MD'
Jobs (job cards) keep every piece of work in one place, from the first request to the day the customer collects — for mechanics, car washes, plumbers, electricians, builders, cleaners, tailors, installers and removals. They're on for these businesses already; anyone else can switch them on in **Jobs → Job settings**.

**Where jobs come from**
- **Your website:** the quote form opens a job, and the customer gets a link to follow it.
- **Your website chat or WhatsApp:** the AI assistant takes the details and opens the job.
- **You:** Jobs → **New job** for walk-ins and phone calls.

**The steps**
1. **Quote** — add parts and labour (1.5 hours is fine) and press **Send quote**.
2. **Approval** — the customer opens their link, unticks anything they don't want now and presses **Approve**. Approved work moves to "being worked on". Answered by phone? Press **They approved by phone**.
3. **Assign** — choose who does it (WURK suggests whoever has the fewest open jobs). Your team sees **My jobs** on their phone.
4. **Stages** — move the job on with one tap. At the stages you choose, the customer gets a WhatsApp or SMS with their link.
5. **Ready by** — set when it'll be ready; the customer is told. If it's going to be late, WURK warns you first and you can tell the customer with one tap.
6. **Invoice** — **Invoice and send** turns the approved work into an invoice with a pay link.

Everything — messages both ways, photos, notes — stays on the job.
MD],
        ['how-customers-follow-a-job', 'How customers follow their job and approve a quote', 'What your customer sees: their job link, approving line by line, messages, photos and paying — no app or login.', ['Jobs::Show'], <<<'MD'
Every message about a job carries the customer's **job link**. It opens a simple page on your website — no app, no account, no password — that works on any phone.

On it they see:
- **Where the job is** — your stages, in your words, and when it'll be ready.
- **The quote** — each line with its price. They untick what they don't want now and press **Approve**. Lines they leave are kept as "not now", and WURK reminds you to ask again a month later.
- **Photos** you chose to share, with your notes.
- **Messages** — they can ask a question; you reply from the job card and they're told.
- **The invoice** and a pay button once the work is done.

**Lost the link?** On your website, **Track my job** asks for the job number (like JOB-0012) and the last 4 digits of their phone number or the registration. Your website chat answers "where's my car?" the same way — and on WhatsApp it already knows who they are.

If a quote isn't answered within a day, WURK sends one friendly reminder.
MD],
        ['job-settings-stages-and-messages', 'Job settings: your stages and the messages customers get', 'Name the stages your way and choose which ones tell the customer.', ['Jobs::Settings'], <<<'MD'
**Jobs → Job settings** lets you:
- **Switch jobs on or off** for your business.
- **Name each stage** the way your customers would — "Booked in", "Being checked", "Waiting for parts", "Ready for collection"… A tailor might use "Measured", "Cutting", "Fitting", "Ready".
- **Choose which stages tell the customer.** Ticked stages send a WhatsApp (or SMS, then email) with their job link. Quotes, "ready by" times and your messages are always sent.

**Messages to customers** go out on your business's WhatsApp when it's connected, otherwise by SMS (which uses WURK credits) or email.

**For the team:** staff see the jobs assigned to them; owners and managers see every job on the board, with how many were ready on time and how many quotes were approved in the last 30 days.
MD],
    ];

    public function handle(): int
    {
        if (DB::table('help_categories')->where('slug', 'jobs')->exists()) {
            $this->info('Already added.');

            return self::SUCCESS;
        }
        $now = now();
        DB::table('help_categories')->insert(['id' => $category = strtolower((string) Str::ulid()), 'slug' => 'jobs', 'name' => 'Jobs',
            'summary' => 'Job cards for workshops and trades: quotes, approvals, the team and updates.', 'position' => 40, 'created_at' => $now, 'updated_at' => $now]);
        foreach (self::ARTICLES as $i => [$slug, $title, $summary, $screens, $body]) {
            DB::table('help_articles')->insertOrIgnore(['id' => strtolower((string) Str::ulid()), 'category_id' => $category, 'slug' => $slug, 'title' => $title,
                'summary' => $summary, 'body' => trim($body), 'screens' => json_encode($screens), 'status' => 'published', 'position' => 10 + $i,
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->info(count(self::ARTICLES).' articles added.');

        return self::SUCCESS;
    }
}
