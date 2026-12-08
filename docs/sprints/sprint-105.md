# Sprint 105 — Jobs on the website, the industry pages and the help centre

- **Quote forms open jobs.** At a business that uses jobs, the website's quote form also opens a job card (the enquiry is kept as before). The thank-you page shows the **job number** and a **Follow your job** button, and the customer is sent the link too. Salons and others without jobs work as before.
- **Track my job:** a new page at `/track` on every business's website. The customer enters the **job number** and the **last 4 digits of their phone number, or the registration**, and goes straight to their job page. A wrong combination shows nothing about anyone's job. `/track` and `/job` are now reserved page addresses.
- **Templates:** the 16 workshop and trade templates have **"Track my job"** in their footer menus:
  - car mechanics ×3, car wash ×3, trades & home ×3, cleaning ×3;
  - alterations & repairs, made-to-measure tailoring, security installations, couriers & removals.

  Menu links may now point to the site's own pages, such as `/track`.
- **Industry pages on wurk.co.za:** mechanics, car washes, cleaning and trades now describe job cards as they are built:
  - quotes approved line by line on a link;
  - updates at chosen stages;
  - photos;
  - "where's my car?";
  - the team on their phones.
- **Help centre:** three articles in a new **Jobs** category:
  - "Jobs: from request to collection";
  - "How customers follow their job and approve a quote";
  - "Job settings: your stages and the messages customers get".

  They appear in the back office's help on the Jobs screens, and WURK's website chat and Ask WURK answer from them. They're added once by the release step `help:job-articles` on `scripts/vps update`; after that, staff edits and deletions in Admin → Help stand.
- **How it's built:**
  - New Platform contract: `JobRequests`, implemented by Jobs.
  - `PublicJobController::track`.
  - Tests in `JobCardsTest`.
