# WURK test server on a VPS (until AWS is open)

WURK's AWS accounts are waiting on AWS's identity check. Until then, the team tests on a VPS that already runs Docker for another project. This is a **temporary** server: it is removed once staging on AWS is live (step 9).

It runs the **same production image** as AWS. The pieces AWS would manage run next to it as containers:

| Container     | Does                                                                                      | In AWS this is             |
| ------------- | ----------------------------------------------------------------------------------------- | -------------------------- |
| `web`         | WURK itself (Octane on FrankenPHP)                                                        | ECS service `serve`        |
| `worker`      | Queued jobs: emails, exports, payments, campaigns                                         | ECS service `worker`       |
| `scheduler`   | The timed jobs (about 25)                                                                 | ECS service `scheduler`    |
| `ssr`         | Renders WURK's marketing pages on the server                                              | ECS service `ssr`          |
| `mysql`       | Central database plus two shards (`wurk_shard_1`, `wurk_shard_2`)                         | RDS                        |
| `redis`       | Sessions, cache, queues                                                                   | ElastiCache (Valkey)       |
| `meilisearch` | Search                                                                                    | Meilisearch                |
| `clamav`      | Scans files visitors attach to forms (or share another project's, see _On a busy server_) | ECS service `clamav`       |
| `mailpit`     | **Catches every email** (sign-in codes too), so testers never email real people           | SES / SMTP                 |
| `tunnel`      | The only way in from the internet (Cloudflare Tunnel)                                     | Load balancer + Cloudflare |

### It stays apart from the other project on the server

- **Its own Compose project**, `wurk-test`, with its own network and volumes. It never touches the other project's containers.
- **No ports open to the internet.** Visitors come in through the Cloudflare Tunnel, which connects out from the server. Port 8100 (WURK) and port 8125 (Mailpit) listen on `127.0.0.1` only.
- **Memory limits on every container.** WURK uses about 5 GB, and at most 7.5 GB.
- Nothing changes in WHM/cPanel or the server's web server.

## 0. Check the server (5 minutes)

On the VPS, as the user that runs Docker:

```bash
free -h                    # "available" should be 6 GB or more
nproc                      # 2 CPUs minimum, 4 recommended
df -h /var/lib/docker      # 30 GB free or more
docker compose version     # Compose v2
ss -ltn | grep -E ':8100|:8125' || echo "ports free"
```

If ports 8100 or 8125 are taken, pick others in step 4 (`WURK_HTTP_PORT`, `MAILPIT_HTTP_PORT`). If memory is short, say so before going further: ClamAV alone needs about 1.5 GB.

## 1. Buy the test domain and put it on Cloudflare

1. **Buy a separate domain** for testing, for example `wurktest.co.za`. Don't use a sub-domain such as `test.wurk.co.za`. Businesses get `<handle>.<domain>`, and Cloudflare's free certificate only covers one level under the domain (`*.wurktest.co.za`).
2. In Cloudflare: **Add a domain**, choose the **Free** plan, and change the domain's nameservers at the registrar to the two Cloudflare gives you. Wait until Cloudflare says the domain is **Active**, usually within an hour.
3. **SSL/TLS → Edge Certificates:** switch on **Always Use HTTPS**, and set **Minimum TLS Version** to 1.2.
4. **Keep it out of search engines.** Go to **Rules → Transform Rules → Modify Response Header**, create a rule for _All incoming requests_, and **Set static** header `X-Robots-Tag` = `noindex, nofollow`.

## 2. Give the server read access to the code

The repository is private. Give the server its own **read-only deploy key**:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/wurk_deploy -N "" -C "wurk test server"
cat ~/.ssh/wurk_deploy.pub
```

In GitHub, open the repository → **Settings → Deploy keys → Add deploy key**. Paste the public key and leave **Allow write access off**. Then:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github-wurk
  HostName github.com
  User git
  IdentityFile ~/.ssh/wurk_deploy
  IdentitiesOnly yes
EOF
sudo mkdir -p /opt/wurk-test && sudo chown "$USER" /opt/wurk-test
git clone github-wurk:srinivas182/work-m-c-s.git /opt/wurk-test
cd /opt/wurk-test
```

## 3. Create the Cloudflare Tunnel

1. Cloudflare → **Zero Trust** (free; it may ask you to pick a team name and the Free plan) → **Networks → Tunnels → Create a tunnel** → **Cloudflared**. Name it `wurk-test`.
2. On "Install and run a connector", choose **Docker**. **Copy only the token**, the long text after `--token`. Don't run the command it shows: WURK's `tunnel` container runs the connector. Keep the token private, because it lets anyone run your tunnel.
3. **Public hostnames.** Add three, in this order:

   | Subdomain | Domain           | Service                 |
   | --------- | ---------------- | ----------------------- |
   | `mailpit` | your test domain | `HTTP` → `mailpit:8025` |
   | _(empty)_ | your test domain | `HTTP` → `web:8000`     |
   | `*`       | your test domain | `HTTP` → `web:8000`     |

   Use `mailpit`, not `mail`: `mail.<domain>` stays free for real email on the domain (see _Real email on the test domain_ below).

4. Check **DNS → Records**. If Cloudflare didn't add the wildcard record itself, add a **CNAME** with name `*`, target `<tunnel-id>.cfargotunnel.com` (the tunnel's ID is on its page) and **Proxied** switched on.

## 4. Configure

```bash
scripts/vps init wurktest.co.za      # your domain
nano docker/vps/.env                 # paste the token into CLOUDFLARE_TUNNEL_TOKEN=
```

`init` writes `docker/vps/.env` with fresh random passwords and a new `APP_KEY`. Only your user can read it. **Copy it somewhere safe, such as a password manager.** `APP_KEY` must never change, because encrypted data and signed links depend on it.

The other settings worth knowing about:

- `WATCHTOWER_EMAIL`: who is emailed about problems.
- `MAIL_*`: leave as Mailpit. For real emails, switch on a provider in **Admin → Providers → Email** instead (Brevo API recommended — see step 6).
- `WURK_HTTP_PORT` and `MAILPIT_HTTP_PORT`: change these if the ports are taken.

### On a busy server

If `free -h` shows less than about 4 GB **available**, set these in `docker/vps/.env`. WURK then needs about 1.5 GB instead of 5 GB:

```ini
OCTANE_WORKERS=2                       # two web processes are plenty for a test team
MYSQL_BUFFER_POOL=256M                 # MySQL's data memory
CLAMAV_SHARED_CONTAINER=t2t-clamav-1   # use the ClamAV another project already runs (saves ~1.5 GB)
# or, with no working ClamAV on the server:  CLAMAV_HOST=off
WURK_HTTP_PORT=8110                    # if 8100 is taken
```

**No ClamAV to share?** Leave `CLAMAV_SHARED_CONTAINER` empty and set `CLAMAV_HOST=off` instead. WURK then runs no virus scanner, and files attached to forms are released **unscanned**. Each one is logged as a warning. This is for test servers only, with test files only: in production, `off` is just a scanner that can't be reached, and every file stays held.

With `CLAMAV_SHARED_CONTAINER` set, WURK doesn't start its own ClamAV. Instead, `scripts/vps up` joins that container to WURK's network under the name `clamav`. Nothing changes for the other project. If the other project recreates that container (on its own deploy), run `scripts/vps restart` to join it again. Until you do, files attached to forms wait as "being checked".

## 5. Start it

```bash
scripts/vps up
```

This step:

1. builds the image from the code on the server (5–10 minutes the first time);
2. starts MySQL and Redis;
3. migrates the central database and registers and migrates both shards;
4. runs the release steps (industry templates, permissions…);
5. starts everything else and waits until WURK answers its health check.

When it prints **"WURK is up"**, open `https://<domain>`. ClamAV takes another 1–2 minutes to load its virus list. Until then, files attached to forms show "being checked".

## 6. The first admin

```bash
scripts/vps admin someone@example.com First Last
```

It asks for their password (twice, never shown). That person signs in at `https://admin.<domain>` with email and password. Reset anyone's password later with `scripts/vps password someone@example.com`. Invite other staff from **Admin → Staff**.

**Codes on the test server (122.6):** every sign-in and sign-up code is **123456** (`WURK_TEST_CODE` in `docker/vps/.env`, added by `scripts/vps up`; never used in production; delete the line and `scripts/vps restart` to send real codes).

**Start testing again from nothing (122.6):** `scripts/vps reset-businesses` takes a backup, then removes every business and every person who isn't WURK staff. HQ staff, settings, providers and payment methods stay, and the standard packages are put back.

**Set up for testing in Admin:**

- **Providers:** test-mode keys only (Paystack test keys, sandbox SMS).
- **Email (Sprint 91):** Admin → Providers → Email → **Brevo (API)**. Paste a Brevo API key (Brevo → SMTP & API → API keys), set the From address to a sender verified in Brevo, press **Test**, then **Use this provider**. From then on every email — sign-in codes, invitations, receipts, Watchtower alerts — goes to real inboxes instead of Mailpit. SendGrid, Mailgun, Postmark, Resend, Amazon SES and plain SMTP work the same way.
- **WURK AI:** real AI keys, if you want to test the receptionist. Until then, AI answers are simulated.
- **Watchtower:** the people to tell about problems. Their emails only reach real inboxes once an email provider is switched on (below); until then they land in Mailpit.
- **Bank transfers (EFT), until the payment gateways are live** (Sprint 90):
  1. **Admin → Payment methods → EFT / bank transfer**: save WURK's bank details, and switch it on. Owners then see them on **Settings → Billing**, with their business's handle as the reference.
  2. **Settings → Security**: add at least two approvers. Payments recorded by hand need someone other than the person recording them to approve them with a code.
  3. When an owner taps **I've paid — let WURK know**, the approvers get an email. Once the money is in WURK's account, open the business in Admin → **Cash or EFT payment**, choose **Bank transfer (EFT)**, enter the reference from the bank statement, and send it for approval. The business is up to date as soon as the code is entered.

SMS and WhatsApp messages with no provider are **written to the log** instead of sent: `scripts/vps logs worker`.

## 7. Everyday use

| Task                                      | Command                                                                                                 |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Deploy the latest `main` (backs up first) | Automatic after every merge (below), or `scripts/vps update` (another branch: `WURK_BRANCH=develop …`)  |
| Is everything running?                    | `scripts/vps status`                                                                                    |
| Logs                                      | `scripts/vps logs` or `scripts/vps logs web worker`                                                     |
| An artisan command                        | `scripts/vps artisan about`                                                                             |
| Back up now                               | `scripts/vps backup`. Dumps the three databases and the files to `docker/vps/backups/` and keeps the newest 5 |
| Restart everything                        | `scripts/vps restart`                                                                                   |
| Stop (data is kept)                       | `scripts/vps down`                                                                                      |

### Auto-deploy after every merge to main

Once set up, nobody runs `scripts/vps update` by hand: every merge to `main` deploys itself, the same way the other
projects do (`.github/workflows/deploy-test.yml`). GitHub builds the image and pushes it to its container registry;
the server only pulls it, so the 5–10 minute build no longer runs on this VPS. On the server,
`scripts/vps deploy` moves the code to the merged commit, backs up, migrates, runs the release steps and checks
health. If the check fails, it goes back to the previous image (the backup taken just before has the data).

**Disk space (the server is shared).** Each deploy cleans up after itself, so old versions never fill the disk:

- Only two versions of WURK are kept: the live one (`wurk:test`) and the one before it (`wurk:previous`, for going
  back). Every other tag of WURK's images — including the `ghcr.io/…:<commit>` copies the deploys pull — is removed.
- The cleanup runs **before** the download as well as after a good deploy, so a full disk can't stop the deploy and
  the cleanup with it. Under 3 GB free, the old `wurk:previous` goes before the download too (the live version
  becomes the new `wurk:previous` straight after).
- Each run also removes unnamed leftover layers (`docker image prune -f`) and build cache older than three days
  (`docker builder prune -af --filter until=72h`).
- The same cleanup also runs **every day** at 02:37 SAST from the server's own cron (`scripts/vps cleanup --log`,
  output in `docker/vps/cleanup.log`), so the disk can't fill between deploys. Each deploy puts that one line in the
  deploying user's crontab (or run `scripts/vps cron`); other cron lines are left alone. It logs `df -h /`, and a
  WARNING line when the disk is still 90% full or more afterwards (then other apps' images, logs or backups need a look).
- **Backups:** only the **newest 5** stay in `docker/vps/backups`; older ones are deleted after every backup (so every
  deploy) and by the daily cleanup. Change the 5 with `WURK_BACKUP_KEEP` in `docker/vps/.env`. Long-term backups go
  off the server: set `WURK_BACKUP_COPY_TO` (`rclone:<remote>:<path>` for S3 or Backblaze B2, or `user@host:/path`),
  see Backups.
- Nothing is forced: an image a container uses is never removed. Other apps' images, containers, volumes and
  backups are never touched. The deploy log shows the free space (`df -h /`) before, after the first cleanup and
  after the deploy, and lists WURK's images at the end.

Set up once (about 10 minutes):

1. **On the server**, as the user that runs Docker and owns `/opt/wurk-test` (the one you use for `scripts/vps`),
   make a key for GitHub to log in with. Never copy it anywhere but the GitHub secret:

   ```bash
   ssh-keygen -t ed25519 -f ~/.ssh/wurk_actions -N "" -C "github actions deploy"
   cat ~/.ssh/wurk_actions.pub >> ~/.ssh/authorized_keys
   cat ~/.ssh/wurk_actions        # the PRIVATE key: paste it into the secret below, then delete this file
   rm ~/.ssh/wurk_actions
   ```

   Optional, to pin the server's identity: from your own computer run `ssh-keyscan -p 22 <server address>` and keep
   the output for `DEPLOY_KNOWN_HOSTS`.

   If a firewall (CSF on cPanel servers) only lets known addresses in on SSH, allow GitHub's Actions runners, or
   use a port that's open to them.

2. **In GitHub**, open the repository → **Settings → Secrets and variables → Actions**:
   - **Secrets:** `DEPLOY_SSH_KEY` (the private key from step 1); optionally `DEPLOY_KNOWN_HOSTS`.
   - **Secrets or Variables** (either tab works; a secret wins): `DEPLOY_HOST` (the server's IP address or host
     name). Only if they differ from the defaults:
     `DEPLOY_USER` (root), `DEPLOY_PORT` (22), `DEPLOY_PATH` (/opt/wurk-test), `DEPLOY_URL`
     (https://wurkafrica.com).

3. **Try it:** **Actions → Deploy to test server → Run workflow**. The log shows each step. When it finishes,
   **Admin → System** shows the new version.

Until `DEPLOY_HOST` is set the workflow skips itself. To deploy by hand as before, `scripts/vps update` still works;
`scripts/vps deploy <commit> <image>` is what GitHub runs. Changes only to docs or `.md` files don't deploy.

**Nightly backup:** add it to the Docker user's crontab (`crontab -e`):

```cron
30 1 * * * cd /opt/wurk-test && scripts/vps backup >> /opt/wurk-test/docker/vps/backups.log 2>&1
```

Each backup is reported to Watchtower, so **Admin → System** flags a missed night.

**Keep a copy off this server (Sprint 78).** A backup on the same server is lost with the server. Set one line in
`docker/vps/.env` and every backup is copied after it's taken:

```bash
WURK_BACKUP_COPY_TO=backup@other-server:/backups/wurk   # rsync over SSH (set up an SSH key first)
WURK_BACKUP_COPY_TO=rclone:b2:wurk-backups               # or any storage rclone knows: S3, Backblaze B2, Google Drive…
```

A failed copy prints a warning; the backup on the server is still fine.

**Prove a backup restores — the restore drill (Sprint 78).** Run it once a month, and after any change to the backup:

```bash
scripts/vps restore-drill            # the latest backup; or: scripts/vps restore-drill 20261204-013000
```

It restores the backup into scratch databases next to the live ones (never over them) and compares every table's rows
with live. It also checks that the files archive opens, then removes the scratch databases. A pass is recorded on
**Admin → System**. A table with fewer rows live than in the backup is listed, so you can check whether that was
expected.

**Restore a backup (puts it back over the live site):**

```bash
scripts/vps restore 20261204-013000
```

It asks you to type the domain, takes a backup of now first (so it can be undone), stops the app, restores the three
databases and the uploaded files, starts the app and waits until it's healthy.

Do the same for `wurk_shard_1` and `wurk_shard_2`. For uploaded files:

```bash
docker exec -i wurk-test-web-1 tar -C /app/storage -xzf - < docker/vps/backups/<stamp>/files.tar.gz
```

## Real email on the test domain (optional)

The team may want real mailboxes on the test domain, e.g. for applying to payment gateways. cPanel on the same server can host them alongside WURK:

1. In WHM, create a cPanel account for the domain, then create the mailboxes in cPanel → **Email Accounts**.
2. In Cloudflare **DNS**, add these records, all **DNS only** (grey cloud). Specific names take precedence over the tunnel's `*` record.

   | Type | Name                 | Content                                               |
   | ---- | -------------------- | ----------------------------------------------------- |
   | A    | `mail`               | the server's IP                                       |
   | A    | `webmail`            | the server's IP                                       |
   | MX   | `@`                  | `mail.<domain>`, priority 0                           |
   | TXT  | `@`                  | `v=spf1 ip4:<server IP> ~all`                         |
   | TXT  | `default._domainkey` | the DKIM value from cPanel → **Email Deliverability** |
   | TXT  | `_dmarc`             | `v=DMARC1; p=none; rua=mailto:<a mailbox>`            |

3. In cPanel → **Email Routing**, choose **Local Mail Exchanger**.
4. Run AutoSSL in WHM so `mail.` and `webmail.` get certificates. Webmail is then at `https://webmail.<domain>`.

This doesn't change WURK: its emails go to Mailpit until an email provider is switched on in Admin → Providers.

## 8. What can't be tested here

These need AWS and are tested on AWS staging (`go-live.md`):

- **Businesses' own domains** (Cloudflare for SaaS). The test domain's sub-domains work.
- **AWS backups** to the separate account, CloudWatch alarms, and the release pipeline with automatic rollback.
- **The load test at target scale.** One VPS isn't the cloud, so measure speed on AWS.

Everything people use day to day can be tested here: sign-up, websites, shop, bookings, CRM, campaigns, agents, billing in test mode, the portal, Admin and support.

## 9. Removing it when AWS staging is live

```bash
cd /opt/wurk-test && scripts/vps destroy   # asks for the domain, then deletes the containers, data and backups
sudo rm -rf /opt/wurk-test
```

Then:

- delete the tunnel in Cloudflare Zero Trust;
- delete the deploy key in GitHub;
- delete the nightly backup line from crontab;
- keep or let go of the test domain. AWS staging uses its own (`go-live.md`).

**Test data is not moved to AWS.** Production starts clean.
