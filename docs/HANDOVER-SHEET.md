# Your website: one-page guide

**Website:** carlmalmsten.ca. **Admin:** carlmalmsten.ca/admin. No passwords are written here.

## Booking
- **Booking Setup** (admin): your sessions, fees, weekly hours, time off, notice and cancellation rules, Google Calendar and Square. Tick **Clients can book on this website** when you are ready. Until then the booking page offers your booking link (Customize Page > Booking & Contact) and the ways to pay.
- **Appointments** (admin): see, add, move or cancel appointments, and record cash, e-transfer or Square payments.
- Put your own appointments in Google Calendar as **Busy**, or add them under Appointments. Either way the time cannot be booked online.
- Entries in your Google Calendar and Square Appointments bookings are copied in, listed under Appointments, emailed to you when new, and their times are no longer offered online.
- A session can have different Square links and fees by weekday and client type (Booking Setup). Set a client’s type under Appointments.
- To show Google’s booking calendar on Fees & Booking, paste its full calendar.google.com appointment address under Customize Page > Booking & Contact, with website booking off.
- All times are Kelowna time.
- Clients get a confirmation and a reminder by email, with a private link to change or cancel before your cut-off.
- Optional text reminders: create a Twilio account, buy a Canadian number, and enter the details under Booking Setup > Text reminders. Twilio charges you. Only clients who tick the box are texted.
- Do not record health information anywhere in this website.

## Payments
- If you connect Square, payments through your own link are marked paid for you when the client pays the exact fee with the email they booked with.
- Cards go through your Square account, and Square sends the receipt. Refunds are made in Square.
- Cash and e-transfer work as before. Issue those receipts as you do now, and mark them paid under Appointments.
- **One decision for you: Stripe.** The website can also take card payments through Stripe. We can have it built in and switched **off**, ready to connect if you ever need it. Square stays your main option.  ☐ Keep it off for now   ☐ Connect it

## Support
- Your one contact: **[developer to fill: name, email, phone]**. Hours and response times: see your quote.
- Contact them for anything about the site, booking or calendar. Do not send client names or details.

## Writing articles and landing pages
- Start at the Dashboard: **Write an article** or **Make a landing page**.
- Write as you would in a word processor. To link words, select them and press the chain button. The picture button adds a photo where your cursor is, and **Add a video** takes a YouTube link or a file. You can add several videos.
- **Main picture** (right-hand side) appears at the top of the page, in lists and when the link is shared.
- Save as a draft, press **Preview**, then tick **Published** and save.
- The full web address is shown under the title, with a **Copy link** button.
- Use only pictures and videos you have the right to use. YouTube videos can show captions; uploaded ones cannot.
- Landing pages are not in the menu. Share their address yourself.
- The editor is Toast UI Editor 3.2.2 (MIT licence), stored with the website. It needs no account, subscription or licence key.

## Signing in and account recovery
- Use two-step sign-in for the admin. Print the **recovery codes** and keep them somewhere locked. Each is for when you do not have your phone.
- Lost phone: sign in with a recovery code, then set up two-step sign-in again.
- Lost password and codes: contact your developer, who resets access with your approval (`php artisan site:admin-reset your-email`).
- Domain (Rebel), Square, Google and hosting are **in your name**. Keep their recovery email, phone and codes up to date. Never share a password or code, even with your developer.

## Backups and your content
- **Backups** (admin): choose the email address, how often, and a backup password. Each backup holds pages, settings, bookings, pictures and videos, encrypted.
- Keep the password somewhere safe. **Without it a backup cannot be opened.**
- If pictures and videos are too large to email, the email holds the database only. Download a full backup from **Backups** once a month and keep it on your computer.
- To restore, choose a backup under **Backups > Restore**. A copy of the current site is saved first. API keys are not in backups; enter them again after moving to a new server.

## Leaving or changing developer
1. Ask for the source code, database backup, uploaded files and setup notes.
2. Keep your domain, Square, Google and hosting accounts.
3. Remove the old developer's access from each account and change your passwords.
4. Do not cancel hosting, the domain or Square until the replacement is working.

If someone is in danger, this website is not an emergency service: call 911, or call or text 988.
