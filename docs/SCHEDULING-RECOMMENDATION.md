# Scheduling and payments recommendation

Checked against vendor pages on 23 December 2026. Prices can change; confirm them before approving. Nothing has been bought or set up.

## Recommendation

**Use Square Appointments Plus, with two-way ("Import and Export") Google Calendar sync.** Keep entering manual appointments in Google Calendar as you do now. Book it on your existing Square account, so no second payment processor is needed.

Approve it only after it passes the test script below on a trial or test setup with dummy data. Until then, keep your current process.

## What was compared

| | Current manual Google Calendar | Square Appointments Free | **Square Appointments Plus** | Google appointment schedules |
|---|---|---|---|---|
| Clients book online | No | Yes | Yes | Yes |
| Your Google entries block online times | n/a | No sync | Yes | Yes (selected calendars) |
| Uses your existing Square for payment | Separate | Yes | Yes | No: payments go through Stripe |
| Cancellation fee / card held | Manual | No | Yes | Not verified |
| Monthly cost | $0 | $0 (one location) | $35 per location | See below |

- **Manual Calendar** costs nothing but every booking still takes your time.
- **Square Free** lacks Google Calendar sync, so you would have to enter appointments twice. That breaks the "no duplicate entry" requirement.
- **Google appointment schedules** are the fallback if you do not want US-hosted Square booking or the monthly fee. Online payment needs an eligible paid Google Workspace plan and a Stripe account. Google's Canadian page lists Business Standard at $18.40 CAD per user per month ($22 billed monthly). Which other plans qualify, and what a free personal account includes, are **unverified**. Google's data location was not checked.
- No other product was needed.

## Verified facts

| Topic | Finding |
|---|---|
| Canada | Square publishes a Canadian Appointments pricing page and Canadian help articles. |
| Plans | Free $0 (single location), Plus $35, Premium $85, per month per location. The page shows "$" without "CAD"; **CAD is inferred** from the Canadian page. Taxes not checked. |
| Card fees | Online 2.8% + 30¢. In person credit (tap/insert) 2.5%. Debit (chip/tap) 0.75% + 7¢. Keyed or card on file 3.3% + 15¢. Cards issued outside Canada: extra 1.5%. |
| Google sync plan | Plus or Premium. |
| Sync direction | Choose Import and Export, Import only, or Export only. Only Square appointments go to Google; only personal events come into Square. |
| Sync timing | Usually instant, up to about three minutes when busy. Covers one month back to two years ahead. |
| Blocking | Imported **Busy** events block Square availability. "Free" events also import but should not block; confirm in testing. |
| Cancellation / rescheduling | Cut-off from one hour to two weeks, or none. Client self-service before the cut-off is a setting. Card holds and no-show fees need Plus or Premium. |
| Booking limits | Minimum notice one hour to four weeks; furthest booking 7 to 365 days. |
| Reminders | Email and/or text confirmations and reminders, with editable wording. |
| Time zones | Clients can choose their time zone, or it can be locked to the practice's. |
| Online payment | Deposits, and full prepayment for fixed-price services, are available including on Free. |
| Data location | Square says it processes and stores information in the **United States, Japan and other countries**. Canada-only storage is not offered in the notice. |

## Cost

| Item | Amount (before tax) |
|---|---|
| Square Appointments Plus | $35 per month ($420 per year), one location |
| Setup fee from Square | None for processing |
| Card fees | Only on card payments. Example for a $150 fee (not your actual fee): $4.50 online; $3.75 by credit card tapped in person |
| Cash and e-transfer | No Square card fee |
| Developer setup and testing | See [QUOTE.md](QUOTE.md) |

Text message allowances or add-ons, if any, are **unverified**.

## BC privacy (PIPA)

This is not legal advice. Please confirm with your association, insurer or a privacy adviser.

- BC's privacy commissioner notes PIPA has no specific rule on moving personal information outside Canada, but you remain responsible for reasonable security (s. 34). Consent rules (ss. 6 to 8) still apply.
- BCACC Standards of Practice require you to protect stored client information (Standards 10 and 12) and to get explicit, informed consent for virtual services, including the tools used (7.6). You must also meet the rules where an online client lives (7.3).
- A booking with a counsellor is sensitive. So:
  - Tell clients, before they book, that booking and payment data is handled by Square and may be stored outside Canada. Put this in the privacy policy.
  - Use neutral service names ("Appointment, 50 minutes"), and neutral confirmations and reminders.
  - Ask only for name, email and phone. No health questions or "reason for visit" fields.
  - Turn off marketing messages.
  - Keep Google event titles to initials or a code. Imported events pass through Square. Exactly which event details Square copies is **unverified**; test it.
  - Turn on two-step sign-in for Square and Google.

## Limitations

- Not Canadian-hosted.
- A sync delay of a few minutes could allow a clash if you enter an appointment at the same moment a client books.
- BC now stays on UTC−7 all year. Whether Square and Google handle this correctly for winter dates is **unverified**; test 11 checks it.
- Behaviour with all-day, recurring and private Google events is **unverified**.
- Before-appointment buffers may not be supported (extra blocked time appears to apply after a service; **unverified**).
- Deposit bookings cannot be cancelled by the client. Whether full prepayment has the same limit is **unverified**.
- Insurance receipts: whether Square receipts show your name, registration number and service date as insurers require is **unverified**. Keep your current receipt process until checked.
- If you cancel Plus, sync and card holds stop. Export your client list and reports first; the full export process is **unverified**.

## Approvals needed from you

1. $35 per month for Plus, after the test passes.
2. Appointment types, durations, fees, buffers, working hours, in-person and online rules.
3. Time zone (proposed: Pacific, locked for in-person; client's choice shown for online).
4. Booking notice, furthest booking date, and cancellation terms (current draft: 24 hours' notice).
5. Whether clients may cancel or reschedule themselves.
6. Online payment: none, optional, deposit or full prepayment. Cash and e-transfer stay either way. **No advance payment unless you approve it.**
7. Refund rules and receipt wording.
8. Privacy policy wording and which provinces or countries you serve online.

You complete Square's identity and banking checks yourself. The developer never receives your passwords or codes.

## Phased rollout

1. **Launch the website** without waiting for scheduling. Buttons open the Fees & Booking page; keep booking as now. Before launch, a verified contact method or approved booking link must be shown.
2. **Test** Square Plus with a separate test Google calendar and dummy data.
3. **Set up** your real account with approved settings; connect your calendar; review imported events.
4. **Switch on**: add the booking link in the website admin. All "Book a Session" buttons use it.
5. **Review after two weeks.** To roll back, remove the link and turn off online booking.
6. **Later (optional):** online payment or card holds, once approved and tested.

## End-to-end test script (dummy data only)

Use "Test Client A" and "Test Client B", email addresses you control, a test calendar and dummy events. Record pass or fail for each.

| # | Do this | Expect |
|---|---|---|
| 1 | Click "Book a Session" on all six pages and the privacy page, on phone and computer | Same Square booking page; no personal data in the address |
| 2 | Book as Client A | Appears in Square and Google once; neutral confirmation |
| 3 | Add a Busy event in Google; wait three minutes; reload booking page | That time cannot be booked |
| 4 | Add Free, all-day, recurring and private events | Record what blocks and what details appear in Square |
| 5 | Edit, then delete, the Google event | Square updates to match |
| 6 | Two browsers pick the same time and both submit | Only one succeeds |
| 7 | Add a Google event, then book that time immediately | Record whether the delay allows a clash |
| 8 | Check buffers, working hours, minimum notice and furthest date | Matches approved settings |
| 9 | Reschedule as client, before and after the cut-off | Allowed before, refused after; old time reopens; Google updates |
| 10 | Cancel as client, before and after the cut-off; cancel as practitioner | Rules apply; time reopens; notices neutral |
| 11 | Book from browsers set to Eastern and Alberta time, for dates before and after November and March. BC stopped changing clocks in 2026 (UTC−7 all year) | Correct Kelowna time in Square, Google, emails and texts; no one-hour shift in winter |
| 12 | Check reminders by email and text | Arrive on time, neutral wording |
| 13 | If payments approved: pay, decline, refund (Square sandbox or an authorized small transaction, then refund) | Correct amounts and fees; receipt correct; scheduled fee and money received can be told apart |
| 14 | Record a cash and an e-transfer payment | Marked paid; receipt available |
| 15 | Delete all test bookings, events and clients | Nothing test-related remains |

## Sources

- Square pricing: https://squareup.com/ca/en/appointments/pricing
- Square processing fees: https://squareup.com/ca/en/payments/our-fees
- Google Calendar sync: https://squareup.com/help/ca/en/article/5387-sync-your-personal-calendar-with-square-appointments
- Cancellation and prepayment policies: https://squareup.com/help/ca/en/article/5493-set-a-custom-cancellation-policy-with-square-appointments
- Appointment settings: https://squareup.com/help/ca/en/article/5351-manage-your-square-appointments-account-settings
- Confirmations and reminders: https://squareup.com/help/ca/en/article/6729-customer-confirmations-with-square-appointments
- Deposits: https://squareup.com/help/ca/en/article/8096-deposits-on-square-appointments
- Square privacy notice: https://squareup.com/ca/en/legal/general/privacy
- BC time change: https://www.cbc.ca/news/canada/british-columbia/bc-permanent-daylight-saving-time-pacific-time-zone-clocks-9.7116954 (read through a search summary only)
- Google appointment schedules: https://support.google.com/calendar/answer/10729749
- Google paid appointments: https://support.google.com/calendar/answer/13762729
- Google Workspace price (Canada): https://workspace.google.com/intl/en_ca/individual/
- BC PIPA: https://www.bclaws.gov.bc.ca/civix/document/id/complete/statreg/03063_01
- BC privacy commissioner guidance: https://www.oipc.bc.ca/documents/guidance-documents/3082 (read through a search summary only)
- BCACC Virtual Practice standard: https://bcacc.ca/wp-content/uploads/2024/12/07-BCACC-Standards-of-Clinical-Practice_Virtual-January-2025.pdf
