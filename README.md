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
| 12 | Booking management          | Owner confirms or declines; confirming takes a bed out of availability automatically                            | `owner/bookings.php` |
| 13 | Notifications               | Bell icon + SMS + e-mail for bookings, payments, confirmations, verification and move-in reminders              | `includes/lib/notifications.php` (`notify()`), `notifications.php`, `admin/outbox.php`, `cron/reminders.php` |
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

> **Already imported the database before?** Import `database/schema.sql` and then `database/seed.sql` again to get the latest tables. This resets the demo data.

Ghana-specific touches: GhanaPost GPS digital addresses, Ghana phone number checks (`024…`, `+233…`), cedi prices per academic year, MoMo networks, power-backup and 24/7 water as amenities.

## 4. What is simulated (please read)

Two things need paid accounts with outside companies, so in this student version they run in a **safe demo mode**:

- **Payments** (`PAYMENT_MODE = 'sandbox'` in `includes/config.php`). No real money moves. The payment form checks the details (Ghana mobile number, card number with the Luhn check, expiry date) and records the payment like a real gateway would.
  - A MoMo number ending in **0000** is declined, so you can show what happens when a payment fails.
  - Test card: `4242 4242 4242 4242`, any future expiry, any 3-digit CVV.
  - Only the last 4 card digits are saved. The CVV is never saved.
  - To go live you would send the student to a Ghana payment gateway such as Paystack or Hubtel (both support MoMo and cards). The comments at the top of `pay.php` explain where.
- **SMS and e-mail** (`NOTIFY_LIVE = false`). Messages are saved to the admin **SMS & e-mail** page instead of being sent. In-app notifications (the bell) are real. To go live, set `NOTIFY_LIVE` to `true` (e-mails use PHP `mail()`) and add your SMS provider's API call inside `send_sms()` in `includes/lib/notifications.php`.

**Move-in reminders:** students moving in within 3 days get a reminder. An admin can press *Send move-in reminders now*, or you can run `php cron/reminders.php` once a day with Windows Task Scheduler.

Campus coordinates in the demo data are approximate.

### How things work without JavaScript

- **Mobile menu:** a hidden checkbox and CSS open and close it (`.nav-open` in `layout.css`).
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
├── register.php, login.php, logout.php, review.php
├── owner/               Owner dashboard, hostel form, rooms, photos, bookings, analytics
├── admin/               Overview, hostel verification, users, SMS & e-mail outbox
├── includes/            config.php, db.php, functions.php, header.php, footer.php
│   ├── lib/             Helper functions by topic (loaded by functions.php):
│   │                    urls, output, auth, ghana, hostels, notifications, management
│   └── views/           Big page parts: hostel_reviews, resident_side, resident_form_view
├── assets/css/          One file per part of the site, loaded in this order:
│                        base, layout, home, search, hostel, booking, messages,
│                        dashboards, auth, responsive, management
├── assets/img/          Logo and placeholder pictures
├── uploads/             Owner photos (demo/ has the demo pictures)
├── database/            schema.sql (tables), seed.sql (demo data)
└── cron/                reminders.php
```

## 7. Database tables

`campuses`, `users`, `hostels`, `hostel_amenities`, `hostel_images`, `room_types`, `bookings`, `payments`, `reviews`, `conversations`, `messages`, `notifications`, `notification_outbox`, `hostel_views`, and for management: `rooms`, `residents`, `rent_payments`, `maintenance_requests`, `expenses`, `announcements`. All tables are explained with comments in `database/schema.sql`.

Booking status flow: `awaiting_payment` → (student pays) → `pending` → (owner confirms) → `confirmed`. Any of these can become `cancelled`.
