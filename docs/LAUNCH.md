# Staging, launch, backups and rollback

## Host: your VPS, shared with stonebridgeconsulting.org
- Give this site its own system user, web root (the public folder only), PHP-FPM pool, database and database user, so one site cannot read the other's files or data.
- Needs PHP 8.4.27 or newer (install the latest 8.4 from the ondrej/php packages; 8.4.29 is current) with mbstring, gd (with WebP), pdo_mysql, curl and openssl; MySQL or MariaDB; HTTPS certificate.
- storage/ and bootstrap/cache/ writable by the PHP user. Keep a copy of backups off the VPS.
- Note where the server is physically located; the client's specification asks for it before launch.
- Start from a fresh database (seed it). Do not copy the development database: it holds a test booking link and a Stripe test key.
- Create the hello@carlmalmsten.ca mailbox (the domain has no MX record as of 23 December 2026), add its MX, SPF and DKIM records, and send a test message.

## Staging first
1. Deploy to a staging address with APP_ENV=staging, APP_DEBUG=false. Search engines are blocked automatically. Protect the address with a password at the host.
2. composer install --no-dev --optimize-autoloader, php artisan migrate --force, php artisan db:seed --force (needs ADMIN_PASSWORD), php artisan storage:link.
- Video and picture uploads need a larger limit: set upload_max_filesize=100M and post_max_size=105M in PHP, and client_max_body_size 105m in nginx.
- robots.txt, sitemap.xml, llms.txt, llms-full.txt and ai.txt are produced by Laravel, so nginx must pass missing files to index.php (try_files $uri $uri/ /index.php?$query_string).
- After launch: verify the site in Google Search Console and Bing Webmaster Tools, submit /sitemap.xml, switch on Admin > Customize Page > SEO > Publish structured data, and create a Google Business Profile.

3. Turn on PHP OPcache, run php artisan optimize after each deploy, and serve CSS, JS and SVG compressed with long cache times (public/.htaccess does this on Apache; use the block below on nginx). Without these, pages load noticeably slower.
4. Add a cron entry that runs "php artisan schedule:run" every minute (reminders, calendar and payment checks, backups). Run it as the same user as PHP-FPM, and make storage/ and public/images/scenes writable by that user, or restoring pictures will fail. Allow disk space for 10 backups, each holding all pictures and videos.
5. Set ADMIN_REQUIRE_MFA=true and turn on two-step sign-in for every admin.
6. The owner reviews and approves staging in writing before any DNS change.

## Speed
OPcache matters most: on the development computer it took server time from about 200 ms to 50 ms. It is a PHP setting (opcache.enable=1), usually on already with PHP-FPM.

On nginx, add inside this site's server block (Apache reads public/.htaccess and needs mod_deflate, mod_expires and mod_headers):

    gzip on;
    gzip_types text/css application/javascript text/javascript image/svg+xml application/json application/xml text/plain;
    location ~* \.(css|js|svg|webp|jpg|jpeg|png|woff2)$ {
        if ($arg_v) { add_header Cache-Control "public, max-age=31536000, immutable"; }
        try_files $uri /index.php?$query_string;
    }

Check any headers already set for the whole server block: nginx drops them inside a location that adds its own.

Then measure on the server: php artisan site:speed https://carlmalmsten.ca
It reports how long pages take to answer and whether files are compressed and cached.

## Production settings
APP_ENV=production, APP_DEBUG=false, APP_URL=https://carlmalmsten.ca. Set TRUSTED_PROXIES if the host ends HTTPS in front of the app (otherwise the HTTPS redirect can loop).

## Domain (stays in Carl's Rebel account)
- Record every existing DNS record before touching anything.
- Change only the website records (A, AAAA or CNAME for the root and www). Do not change MX, SPF, DKIM or DMARC.
- Lower the TTL a day before cutover.

## Backups and restore
- Set the backup email, interval and password in Admin > Backups, then confirm that one email arrives and opens.
- "php artisan site:backup" and "php artisan site:restore <file>.zip"; see HANDOVER.md. Restore once on staging before launch.
- Contabo's paid backup is not bought, so keep a copy off the server.

## Rollback
The current website stays live until approval. If the new site fails after cutover, restore the recorded DNS records. Before any update: run a backup, note the git commit, and to undo, check out that commit and restore the backup.

## Security updates
Monthly: "composer audit", then "composer update" on staging, run "php artisan test", then deploy. Keep PHP supported.

## Existing CouplesWork site and redirects
Before any migration, export its URL list and traffic. Map old address to new, get approval, then add entries to config/redirects.php (permanent 301). Do not cancel the old site or domain without approval.

## After launch approval
- Owner creates Google Search Console; paste the verification code under Admin > Search & Verification; submit /sitemap.xml; check indexing.
- Update the existing Google Business Profile and directories.
- Turn on structured data only after details are verified.
- Test booking with dummy details only, and confirm every production page.
- No advertising pixels, paid SEO or ads.
