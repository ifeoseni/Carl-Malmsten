# Developer and handover notes

## Run locally
    composer install
    php artisan migrate
    php artisan db:seed      # admin login from ADMIN_EMAIL / ADMIN_PASSWORD
    php artisan storage:link
    php artisan serve
    php artisan test

Styles and script are plain files in public/css and public/js; no build step is needed.

## Editing content (/admin)
- Customize Page: page wording, portrait, colours, booking link, contact details.
- Pages & Resources: MensWork landing pages (/menswork/...) and articles (/resources/...).

## Going live
- APP_ENV=production, APP_DEBUG=false, APP_URL=https://carlmalmsten.ca (search engines are blocked elsewhere).
- Redirect HTTP to HTTPS at the host.
- Set a strong ADMIN_PASSWORD before seeding; the seeder's fallback must not be used live.
- Remove public/Carl1.jpg and public/Carl2.jpg (old mock-ups with unverified claims, reachable by address).
- Two-step sign-in is under Admin > Profile. Staging, backups and rollback: see LAUNCH.md.
- Optional Stripe Checkout: Admin > Payments (app/Support/Stripe.php). Hosted page only, no webhooks, no records kept. APP_KEY encrypts the key, so keep it with the server secrets.
- Structured data is off until details are verified (Admin > Search & Verification).

## Booking, payments and calendar
- Code: app/Support/{Booking,GoogleCalendar,Square,Backup,Secrets}.php, app/Http/Controllers/BookingController.php and Admin/{Appointment,BookingSetup,Backup}Controller.php. No extra packages.
- Server needs: SMTP settings (MAIL_*), the cron entry for "php artisan schedule:run" (reminders, calendar retries, backups), PHP zip and openssl.
- Time: stored in UTC, shown in Kelowna time (UTC-7 all year). Booking::timezone() covers servers with old time zone data.
- Outside bookings: App\Support\OutsideBookings copies Google Calendar entries and Square Appointments (ListBookings, 30-day chunks) into outside_bookings, which also blocks times. Not in backups; they are read again after a restore.
- Text reminders: App\Support\Sms posts to Twilio with the reminder email; needs sms_sid, sms_from and the sms_token secret, and appointments.sms_ok. Failures are logged and not retried.
- Housekeeping runs every five minutes (reminders, calendar retries, emails about outside calendar entries).
- Google edits come back: Booking::pull() (scheduler, and when Appointments is opened) moves or cancels a website booking whose calendar entry was moved or deleted, and emails the client.
- Google appointment schedules have their own hours and time zone, set only in Google. Match them to the website's weekly hours.
- Square Appointments: the website reads its bookings but does not write to it. To block website bookings there, use Square's own Google Calendar sync (needs Appointments Plus or Premium).
- Double booking: one cache lock around the availability check and insert. If a connected Google Calendar cannot be read, no online times are offered.
- Google: in Google Cloud, enable the Calendar API, create a service account and a JSON key. The owner shares the calendar with its address ("Make changes to events") and the key is pasted in Admin > Booking Setup.
- Square: a payment link per session needs nothing else. With the account connected, payments are also read every five minutes (Square::sync) and link payments are matched on booking email plus exact fee (the soonest if several fit; a different amount only when one booking is possible, shown as part paid); the owner is emailed when money cannot be matched. The amount Square received is what gets recorded (appointment_payments, one row per payment). For automatic "paid" status, the owner enters location ID, access token and webhook signature key; subscribe the webhook shown on that screen to payment.updated and refund.updated. Test in Sandbox mode first.
- Client name, email and phone are encrypted with APP_KEY. Keep APP_KEY with the server secrets.
- Stripe stays off (STRIPE_PAYMENTS=false) unless the owner asks for it in writing.
- Not yet tested against real Google, Square or SMTP accounts; the tests use stand-ins.

## Accounts and levels
Admin > People with access (owner only). Owner: everything. Bookings assistant: appointments. Website editor: content, except booking links and search settings. New people get an emailed link to choose a password, so email must work. Each route group in routes/web.php names its area (AllowArea); add new admin routes inside one.

## Backup and restore
    php artisan site:backup                 # zip in storage/app/backups (newest 10 kept, plus 3 pre-restore copies)
    php artisan site:restore <file>.zip     # replaces content, bookings and uploads
On a new server: deploy, migrate, db:seed (admin accounts are not in backups), set the backup password in Admin > Backups, restore, then re-enter API keys. Uploads through the admin are limited to 100 MB; restore larger files with the command (add --password="..." for a backup made under a different password). A forgotten admin password is reset from the sign-in page once email works; site:admin-reset is only needed for a lost phone.

## Moving to another host
Any host with PHP 8.4.27+ (patched against PHP2Shell; use official or ondrej/sury builds), MySQL or MariaDB, HTTPS, cron, outgoing email and a persistent disk will do.
