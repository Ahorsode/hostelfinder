# HostelFinder GH

A web application that connects students directly to verified hostel owners, so they don't have to go through agents who charge high fees or run scams.

**Built with:** HTML, CSS, PHP 8 (backend) and MySQL / MariaDB (database). No JavaScript and no frameworks: every button and form works with normal page loads.

---

## 1. How to run it (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) (PHP 8.0 or newer).
2. Copy the `hostelfinder` folder into `C:\xampp\htdocs\`, so you get `C:\xampp\htdocs\hostelfinder\index.php`.
3. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
4. Open <http://localhost/phpmyadmin> and import the two SQL files, **in this order** (click **Import**, choose the file, press **Import** / Go):
   1. `database/schema.sql`: creates the `hostelfinder` database and all tables (empty).
   2. `database/seed.sql`: fills the tables with the demo data.
   3. `database/vvu_hostels.sql` (optional, run once): adds the Valley View University halls and their owner account.
5. Open <http://localhost/hostelfinder>.

If your MySQL has a password or a different port, change it in `includes/config.php`.
To reset everything back to the demo data, import `schema.sql` and then `seed.sql` again.

## 2. Demo accounts

Every demo account uses the password **`Demo@1234`**.

| Role          | E-mail                       | Good for showing                                    |
|---------------|------------------------------|-----------------------------------------------------|
| Admin         | `admin@hostelfinder.test`    | Verifying hostels, users, SMS/e-mail outbox        |
| Hostel owner  | `owner@hostelfinder.test`    | Dashboard, bookings to confirm, analytics, chat    |
| Hostel owner  | `owner2@hostelfinder.test`   | Second owner (Palm Grove, Adom Heights, Kente House)|
| Hostel owner  | `owner3@hostelfinder.test`   | Valley View University halls (needs `database/vvu_hostels.sql`) |
| Student       | `student@hostelfinder.test`  | Bookings, chat, writing reviews                     |
| Student       | `student2@hostelfinder.test` | Has a booking waiting for the owner                 |

All people, hostels, phone numbers and addresses in the demo data are made up.
Delete or change these accounts before putting the site online.

## 3. The 15 features and where they are

| #  | Feature                     | What it does in this project                                                                                   | Main files |
|----|-----------------------------|----------------------------------------------------------------------------------------------------------------|------------|
| 1  | Registration & login        | Student or owner sign-up, passwords hashed with `password_hash()`, sessions, role-based pages                   | `register.php`, `login.php`, `logout.php` |
| 2  | Search & filter             | Filter by school, area/name, room type, price range, distance, amenities, free beds; sort; pages                | `hostels.php` |
| 3  | Hostel details              | Photo gallery, price, amenities, distance to campus, owner                                                       | `hostel.php` |
| 4  | Video tour                  | Optional YouTube walk-through video shown on the hostel page                                                     | `hostel.php`, `owner/hostel_edit.php` |
| 5  | Booking & reservation       | Choose a room and move-in date, pay a 10% commitment fee, track the booking, cancel                              | `book.php`, `pay.php`, `bookings.php` |
| 6  | Reviews & ratings           | 1-5 stars + comment, **only** for students with a confirmed stay that has started; rating breakdown            | `hostel.php`, `review.php` |
| 7  | In-app chat                 | Student ↔ owner messages; sending reloads the page, **Refresh** shows new replies                               | `messages.php` |
| 8  | Comparison tool             | Put 2-3 hostels side by side; the best price, distance, rating and free beds are highlighted                   | `compare.php` |
| 9  | Owner dashboard             | Add/edit hostels, rooms & prices, free beds, upload photos                                                       | `owner/index.php`, `owner/hostel_edit.php`, `owner/rooms.php`, `owner/photos.php` |
| 10 | Payment integration         | MTN MoMo, Telecel Cash (Vodafone Cash), AirtelTigo Money and card; payment records with references            | `pay.php` |
| 11 | Admin verification          | New or changed hostels stay hidden until an admin checks them (checklist, duplicate-address check) and approves | `admin/hostels.php` |
| 12 | Booking management          | Paying confirms the booking and takes a bed out of availability automatically; owners can cancel                            | `owner/bookings.php` |
| 13 | Notifications               | Bell icon + queued SMS + e-mail for registration, payments, booking updates and move-in reminders              | `includes/lib/notifications.php` (`notify()`), `includes/lib/sms.php`, `admin/sms.php`, `admin/outbox.php`, `cron/send_sms.php` |
| 14 | Reports & analytics         | Page views per day (chart), bookings, conversion rate, fees received, occupancy, most popular rooms             | `owner/analytics.php` |
| 15 | Map integration             | Google Maps of the hostel + "Directions to campus" button; distance worked out from GPS coordinates            | `hostel.php`, `owner/hostel_edit.php` |

### Hostel management system (owner side)

Owners open **Management** in the top menu. It runs the hostel day to day, after students have moved in:

| Part                    | What the owner can do                                                                                                   | File |
|-------------------------|-------------------------------------------------------------------------------------------------------------------------|------|
| Overview                | Occupancy, rent collected vs. due, balances owed, open repairs, this month's money in/out, students ready to check in      | `owner/manage.php` |
| Residents               | Check in students from confirmed online bookings (the online fee counts as rent paid) or add walk-ins, edit, check out     | `owner/residents.php`, `owner/resident_form.php`, `owner/resident.php` |
| Rooms & beds            | Create room numbers in bulk (A101-A110), see a bed board of who sleeps where and which beds are free                     | `owner/room_units.php` |
| Rent & balances         | Record cash / MoMo / bank payments, printable receipts, balances list, SMS reminders to everyone who still owes          | `owner/rent.php`, `owner/receipt.php` |
| Maintenance             | Repairs reported by residents or the owner, priority, status (new, in progress, fixed), repair cost added to expenses    | `owner/maintenance.php` |
| Income & expenses       | Record running costs (ECG, water, salaries...), month-by-month money in vs. out, profit, spending by category            | `owner/finance.php` |
| Announcements           | Send a notice to everyone living in a hostel, in-app and optionally by SMS                                               | `owner/announcements.php` |
| **My hostel** (student) | Checked-in students see their room, roommates, rent balance, receipts and notices, and can report a problem               | `my-hostel.php` |

Try it: log in as `owner@hostelfinder.test` (Akwaaba Court and Sankofa Residence have demo residents, rooms, payments, repairs and expenses), then as `student@hostelfinder.test` and open **My hostel**.

> **Already have a database?** Do not re-import `database/schema.sql`; it drops all existing tables and demo data. Back up the database, then run `database/migrations/20261222_sms_notifications.sql` once. This project does not run database migrations automatically.

Ghana-specific touches: GhanaPost GPS digital addresses, Ghana phone number checks (`024…`, `+233…`), cedi prices per academic year, MoMo networks, power-backup and 24/7 water as amenities.

## 4. What is simulated (please read)

Two things need paid accounts with outside companies, so in this student version they run in a **safe demo mode**:

- **Payments** (`PAYMENT_MODE = 'sandbox'` in `includes/config.php`). No real money moves. The payment form checks the details (Ghana mobile number, card number with the Luhn check, expiry date) and records the payment like a real gateway would.
  - A MoMo number ending in **0000** is declined, so you can show what happens when a payment fails.
  - Test card: `4242 4242 4242 4242`, any future expiry, any 3-digit CVV.
  - Only the last 4 card digits are saved. The CVV is never saved.
  - To go live you would send the student to a Ghana payment gateway such as Paystack or Hubtel (both support MoMo and cards). The comments at the top of `pay.php` explain where.
- **SMS and e-mail:** SMS is safe by default (`SMS_DRY_RUN=true`), which records simulated messages in the admin outbox without calling a provider. Live SMS is queued and sent as soon as the page finishes; the CLI worker sends anything left over. The made-up demo numbers are never texted. E-mail delivery is still controlled by `NOTIFY_LIVE` and PHP `mail()`. In-app notifications (the bell) are real.

**Move-in reminders:** students moving in within 3 days get a reminder. An admin can press *Send move-in reminders now*, or you can run `php cron/reminders.php` once a day with Windows Task Scheduler.

Campus coordinates in the demo data are approximate.

### Arkesel SMS setup

The SMS adapter uses Arkesel's [official API v2 documentation](https://developers.arkesel.com) and [SMS API overview](https://arkesel.com/developer-api/sms-api/). The API key is sent only in the `api-key` HTTP header. Ghana numbers accepted by the existing validator are sent as digits only, for example `024 123 4567` becomes `233241234567` (no leading `+`).

Automatic SMS is wired for registration, successful payment and booking status updates. The payment SMS goes to the Mobile Money number used to pay (card payments use the student's own number). A booking created before payment does not currently trigger its own SMS; that pre-payment event is intentionally skipped.

1. Back up the database and import `database/migrations/20261222_sms_notifications.sql` once into the existing `hostelfinder` database. The migration adds queue, retry, idempotency, opt-out and secure-action-token fields. It is not run automatically.
2. From the project root, run `Copy-Item .env.example .env` in PowerShell and edit `.env`. Add your own Arkesel API key there; never put it in PHP, HTML, source control or logs. The plain-PHP loader in `includes/config.php` reads the project-root `.env` on each request, while already-defined operating-system environment variables take precedence.
3. Set `APP_URL` to the canonical site base URL, including the install path, such as `https://hostelfinder.example` or (for local XAMPP) `http://localhost/hostelfinder`. Live SMS requires HTTPS for public sites so action tokens are not sent over plaintext HTTP.
4. Keep `SMS_DRY_RUN=true` while checking the admin composer and outbox. This application dry-run only logs messages; it does not call Arkesel. Arkesel separately documents a `sandbox: true` API option, which records test requests at Arkesel without delivering them to phones; this app does not enable that option.
5. Before a real message, ensure `VictorAPP` is approved/enabled as a sender ID in your Arkesel account and that the account has SMS credit. The official docs describe sender ID review; an unapproved sender can be rejected.

`SMS_RATE_LIMIT_PER_MINUTE` defaults to 10 provider requests per minute across the worker, and `SMS_CAMPAIGN_RECIPIENT_LIMIT` defaults to 100 selected recipients per admin campaign. Transactional messages are sent before promotional campaigns. Arkesel's published send endpoint does not specify a send-rate ceiling or segment/billing formula; the composer therefore shows standard GSM-7/UCS-2 segment estimates, not guaranteed Arkesel billing counts.

Timeouts or malformed/ambiguous provider responses are recorded as **Unknown** and are not retried automatically. The documented HTTP 500 error is retried with backoff, up to three attempts total; documented authentication, balance, gateway and validation errors are not retried. Check the Arkesel SMS history before manually retrying an Unknown item.

### Send one real test SMS to your own number

After the migration and Arkesel setup:

1. Create or use one active **student** account whose Ghana phone number is your own. Sign in as an admin and open **Compose SMS**.
2. Set `SMS_DRY_RUN=false` in `.env`. Select only that student, choose **Transactional**, enter a short test message, preview the live queue, then press **Confirm and queue SMS**.
3. Run the CLI worker once from PowerShell (adjust the path if your project is elsewhere):

   ```powershell
   C:\xampp\php\php.exe C:\xampp\htdocs\hostelfinder\cron\send_sms.php
   ```

4. Check **SMS & e-mail** in the admin page for the provider status and message ID. Set `SMS_DRY_RUN=true` again after the test. Do not automatically rerun a message marked **Unknown**; check Arkesel's history first.

Messages are normally sent straight away. To also retry messages left over by the rate limit or an error, schedule `cron/send_sms.php` with Windows Task Scheduler (for example, once per minute using the same PHP executable). The worker sends no more than the configured per-minute rate and leaves the rest queued.

Run the mocked-provider checks with:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\hostelfinder\tests\sms_test.php
```

`.env` is ignored by Git and Apache denies requests for `.env*` files via the root `.htaccess`. If you use Nginx or another server that ignores `.htaccess`, deny `.env*` at that server or keep `.env` outside the document root. Secure booking links expire after seven days, require the matching student account, and only act after the student presses a page button. The acknowledgement button does not change booking status; only an authorized cancellation button can cancel, and replying opens the existing in-app chat.

### How things work without JavaScript

- **Mobile menu:** a hidden checkbox and CSS open and close it (`.nav-open` in `layout.css`).
- **Show password:** the password boxes are text boxes drawn as dots with CSS (`.secret` in `auth.css`); a checkbox turns the dots off.
- **Photo gallery:** each thumbnail is a link (`hostel.php?id=1&photo=2`) that shows that photo big.
- **"Are you sure?":** delete and cancel forms carry a hidden `confirm_question` field. `csrf_check()` in `includes/lib/auth.php` then shows a confirmation page first.
- **Payment method and sign-up role:** choosing one reloads the page (`pay.php?method=card`, `register.php?role=owner`) with the right fields.
- **Resident form:** owners with several hostels choose the hostel first; the form then lists only that hostel's room types and rooms.
- **GPS of a hostel:** the owner types the latitude and longitude (copied from Google Maps).

## 5. Security measures

- Prepared statements (PDO) for every database query, so no SQL injection.
- All output escaped with `htmlspecialchars()` (the `e()` helper), so no cross-site scripting.
- CSRF token on every form, so other websites can't submit forms as the user.
- Passwords stored as bcrypt hashes; session ID changes on login.
- Role checks on every owner and admin page; owners can only touch their own hostels.
- Uploads: only real JPG/PNG/WEBP images under 5 MB, random file names, and `uploads/.htaccess` stops scripts from running there.
- `.htaccess` files block browser access to `includes/`, `database/` and `cron/` on Apache (XAMPP).

## 6. Folder structure

```
hostelfinder/
├── index.php            Home page
├── hostels.php          Search & filter
├── hostel.php           Hostel details, photos, video tour, rooms, map, reviews
├── compare.php          Comparison tool
├── book.php, pay.php    Reserve a room and pay the commitment fee
├── bookings.php         Student's bookings
├── messages.php         Chat between students and owners
├── notifications.php    Bell notifications
├── sms_action.php      Expiring, login-bound SMS actions
├── register.php, login.php, logout.php, review.php
├── owner/               Owner dashboard, hostel form, rooms, photos, bookings, analytics
├── admin/               Overview, hostel verification, users, SMS composer and outbox
├── includes/            config.php, db.php, functions.php, header.php, footer.php
│   ├── lib/             Helper functions by topic (loaded by functions.php):
│   │                    urls, output, auth, ghana, hostels, sms, notifications, bookings, management
│   └── views/           Big page parts: hostel_reviews, resident_side, resident_form_view
├── assets/css/          One file per part of the site, loaded in this order:
│                        base, layout, home, search, hostel, booking, messages,
│                        dashboards, auth, responsive, management
├── assets/img/          Logo and placeholder pictures
├── uploads/             Owner photos (demo/ has the demo pictures)
├── database/            schema.sql, seed.sql, migrations/
├── tests/               Mocked SMS provider checks
└── cron/                reminders.php, send_sms.php
```

## 7. Database tables

`campuses`, `users`, `hostels`, `hostel_amenities`, `hostel_images`, `room_types`, `bookings`, `payments`, `reviews`, `conversations`, `messages`, `notifications`, `notification_outbox`, `sms_action_tokens`, `hostel_views`, and for management: `rooms`, `residents`, `rent_payments`, `maintenance_requests`, `expenses`, `announcements`. All tables are explained with comments in `database/schema.sql`.

Booking status flow: `awaiting_payment` → (student pays) → `confirmed`. If the last bed was taken at that moment, it stays `pending` until the owner confirms or declines. Any of these can become `cancelled`.
