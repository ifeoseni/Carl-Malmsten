Hi Carl,

Thank you for your detailed message. I am glad you like the visual direction. You are right that the videos showed the design. **I am still building the working features**, so not everything described below is finished. You will be able to try it all on a private test website before anything goes live. Here is how I am approaching each of your points.

## 1. Online booking and scheduling

Booking is being built into your website. It still needs to be connected to your real accounts and tested there. This is how it will work:

- Clients will choose a session (with its length and fee), a day and a time.
- They will receive an email confirmation and a reminder, and can cancel or move the appointment through a private link up to your cut-off (24 hours unless you change it). Text message reminders can also be switched on, for clients who ask for them. They need a Twilio account in your name, which charges for the number and each message, so they stay off unless you approve that.
- You will manage sessions, fees, hours, time off and rules yourself.
- Double booking will be prevented: each time is checked again at the moment of booking. If your calendar cannot be read, no online times are offered.
- All times will be shown in **Kelowna, British Columbia time**, including BC's year-round UTC−7.

**Every booking in one place.** Appointments booked on the website, ones you add yourself, entries in your Google Calendar (including Google's booking page) and Square Appointments bookings will appear under Appointments in your admin, and those times will no longer be offered online. **You will be emailed** about new ones. This needs your calendar or Square account connected, and can take a few minutes. Bookings made outside the website are copied into your database with their time and calendar title, so please **approve this** with point 7. A plain Square payment link has no date or time, so a payment through it on its own cannot reserve a time.

## 2. Google Calendar synchronisation

**What I need from you:** the Google account whose calendar you use for appointments, and about 30 minutes for a screen-share. Please do not send me your password.

**How we will do it:**

1. On the call, you sign in to your own Google account and we create a free "service account" for the website. This is a special email address that only the website uses.
2. In Google Calendar on a computer, open **Settings**, choose your calendar, then **Share with specific people or groups**.
3. Add the service account address, choose **Make changes to events**, and save.
4. Under **Integrate calendar**, copy the **Calendar ID** (usually your Gmail address).
5. We enter the ID and the key in your admin under Booking Setup.
6. We test it together: a busy time in your calendar must disappear from the website, and a test booking must appear in your calendar.

Calendar entries created by the website will carry a booking reference, not the client's name. You can disconnect at any time by removing the sharing.

## 3. Payments through your Square account

The Square account is yours and stays yours. I can guide you through the setup, or do it with you on a screen-share while you sign in.

- **Your payment links:** you create a Square payment link for each fee, or one general link, and we paste them in.
- **By day and client type:** a session can have different links and fees for particular days, including weekends, and for client types such as Regular or VIP. New bookings get the Regular rate; you set who is VIP, and the client is told.
- **Marked paid automatically:** yes, this is possible with your own links too. Once your Square account is connected, the website reads your recent payments every few minutes and marks the matching booking as paid, and you are emailed. For the match, the client needs to pay the exact fee using the same email address they booked with. If a payment cannot be matched with confidence, you mark it yourself.
- **Without connecting:** the links still work; Square notifies you and you mark the booking as paid in the admin.
- **Receipts** for card payments come from Square. Please check with insurers that they show what is needed.
- **Refunds** are made in Square according to your policy. You will be told when a paid appointment is cancelled.
- **Cash and e-transfer** remain available. You issue those receipts as now and record the payment in the admin.
- Paying online is optional; no advance payment is required.

**Testing:** once it is set up, you will test the payments yourself until you are happy they work well. Online booking and payment stay off until you approve them.

**Stripe:** if you would like it, I can build it in and leave it switched off, so that it can be connected whenever you want to use it. Square remains your main option. Please let me know.

## 4. Website administration

You will be able to edit text, pictures, colours and contact details; create pages and targeted landing pages; publish articles with pictures and video; manage menus and booking links; and set the search title and description for each main page, article and landing page, each with a sensible default. Routine changes will not need me.

## 5. Client acquisition and positioning

You will be able to create landing pages for particular groups, such as within MensWork or for online counselling across British Columbia. We will set up **Google Search Console under your own Google account** so that you can manage it; the website provides the sitemap and verification field. No search ranking can be promised.

Some draft MensWork articles and a landing page are currently showing in my working copy. Your specification says no resources section at launch, so shall I hide them until you have approved them?

## 6. Future integration and AI

The Laravel architecture can grow without a substantial rebuild: a separate secure intake system linked from the site, digital resource sales with automatic delivery, privacy-friendly analytics, third-party APIs and webhooks, and AI help with drafting content that you review before publishing. Each would be discussed and priced separately. AI and marketing tools should never receive appointment or clinical information.

## 7. Security, ownership and support

- **Privacy:** built-in booking will keep the client's name, email, optional phone, appointment time and payment status, with contact details encrypted. It will ask for no health or clinical information. Your specification said the website should keep no client records, so **please approve this**, along with the updated privacy policy.
- **Access:** administrator sign-in with two-step verification. You are the Owner, with full access. You can add others with their own sign-in as a Bookings assistant (appointments and client details only) or a Website editor (pages, pictures and menus, with no client information).
- **Ownership:** the source code, database and content are yours.
- **Hosting:** USD $100 per year with me, including management. You are free to use another host; I will give you the code, a backup and setup notes. Help with a move would be priced separately.
- **Backups:** these will be automatic and encrypted, including your database, sent to your preferred email daily or at the interval you choose. Pictures and videos are included; if they become too large to email, the email holds the database and you download the full backup from the admin. I am not paying for Contabo's backup service, so please also keep copies on your own computer.
- **Restoring:** you will be able to choose a backup in the admin and bring back your content, bookings, pictures and videos.
- **Documentation:** a simple guide for you and a detailed technical handover.
- **Support:** if the site is down, I aim to reply within one business day; other requests within three business days.

**Upgrades and improvements.** Software changes over time. As I mentioned during the recent PHP2Shell security issue, we moved to a newer PHP version that contains the fix, and I will confirm your live server runs a patched version before launch, with current security updates to the framework. If a major upgrade becomes necessary (for example a major new Laravel release, or a change by Google or Square), or I see an improvement worth making, I will discuss it with you, including any cost, before doing it.

## 8. Completion and agreed scope

**Booking and payment setup is included in the agreed CAD $720.** That price covers the website pages and design, the admin area, landing pages and articles, booking, Google Calendar synchronisation, Square payment setup and testing, backups, documentation and launch.

It does not include charges from other companies (domain renewal, mailbox, Square fees, any paid subscription), taxes if they apply, hosting and ongoing support as above, or new features beyond your specification. Nothing extra will be spent or added without your approval.

**Next:** a private staging website for you to test, and a video of the admin, booking and payment steps, by 15 January. Launch follows your approval, targeted for 18 to 22 January.

## What I need from you (please do not send passwords)

1. Session names, lengths, fees, weekly hours, breaks, and your cancellation and refund terms.
2. The Google account for your calendar, and a time for the screen-share.
3. Your Square payment link or links, whether you would like payments marked automatically, and whether I guide you or set it up with you.
4. Your e-transfer instructions.
5. The mailbox for confirmations and notifications (for example hello@carlmalmsten.ca), which needs to be created.
6. The email address and frequency for backups.
7. Your approval of built-in booking and the privacy policy, and your answers on Stripe and the MensWork articles.

I am looking forward to the next stage.

Kind regards,
Ifeoluwa
