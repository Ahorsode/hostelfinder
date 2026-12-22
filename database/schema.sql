-- =====================================================================
--  HostelFinder GH - database tables (step 1 of 2)
--  Import this file first, then seed.sql (the demo data).
--  Importing it again deletes all tables and data and starts empty.
-- =====================================================================

-- utf8mb4 lets names and the cedi sign (GH₵) be saved correctly. Every table uses it.
CREATE DATABASE IF NOT EXISTS hostelfinder CHARACTER SET utf8mb4;
USE hostelfinder;

-- Remove old tables (children first, so the links between tables don't block it)
DROP TABLE IF EXISTS sms_action_tokens, announcements, expenses, maintenance_requests, rent_payments, residents, rooms,
                     hostel_views, notification_outbox, notifications, messages, conversations,
                     reviews, payments, bookings, room_types, hostel_images, hostel_amenities,
                     hostels, users, campuses;

-- Schools students search by
CREATE TABLE campuses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    short_name  VARCHAR(30)  NOT NULL,
    city        VARCHAR(60)  NOT NULL,
    latitude    DECIMAL(9,6) NOT NULL,
    longitude   DECIMAL(9,6) NOT NULL
);

-- Students, hostel owners and admins
CREATE TABLE users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    phone          VARCHAR(20)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('student','owner','admin') NOT NULL DEFAULT 'student',
    campus_id      INT NULL,
    sms_promotional_opt_out BOOLEAN NOT NULL DEFAULT 0,
    is_active      BOOLEAN NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campus_id) REFERENCES campuses(id) ON DELETE SET NULL
);

-- Hostels. Students only see hostels with status 'verified'.
CREATE TABLE hostels (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    owner_id         INT NOT NULL,
    campus_id        INT NOT NULL,
    name             VARCHAR(120) NOT NULL,
    description      TEXT NOT NULL,
    area             VARCHAR(100) NOT NULL,
    address          VARCHAR(200) NOT NULL,
    digital_address  VARCHAR(20)  NOT NULL,
    latitude         DECIMAL(9,6) NOT NULL,
    longitude        DECIMAL(9,6) NOT NULL,
    distance_km      DECIMAL(5,2) NOT NULL DEFAULT 0,
    contact_phone    VARCHAR(20)  NOT NULL,
    tour_video_url   VARCHAR(255) NULL,
    status           ENUM('pending','verified','rejected','suspended') NOT NULL DEFAULT 'pending',
    admin_note       VARCHAR(255) NULL,
    verified_at      DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (campus_id) REFERENCES campuses(id)
);

-- Amenities of a hostel, e.g. 'wifi' (the full list is in includes/config.php)
CREATE TABLE hostel_amenities (
    hostel_id  INT NOT NULL,
    amenity    VARCHAR(30) NOT NULL,
    PRIMARY KEY (hostel_id, amenity),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Gallery photos (kind is always 'photo'; the first photo is the cover)
CREATE TABLE hostel_images (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id   INT NOT NULL,
    file_path   VARCHAR(255) NOT NULL,
    kind        VARCHAR(20)  NOT NULL DEFAULT 'photo',
    caption     VARCHAR(100) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Room types and prices. Price is per bed for one academic year, in cedis.
CREATE TABLE room_types (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id       INT NOT NULL,
    name            VARCHAR(80) NOT NULL,
    capacity        INT NOT NULL,
    price_per_year  INT NOT NULL,
    total_beds      INT NOT NULL,
    available_beds  INT NOT NULL,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Bookings: awaiting_payment -> (student pays) -> pending -> (owner confirms) -> confirmed
-- Any of them can become cancelled.
CREATE TABLE bookings (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(20) NOT NULL UNIQUE,
    student_id      INT NOT NULL,
    hostel_id       INT NOT NULL,
    room_type_id    INT NOT NULL,
    move_in_date    DATE NOT NULL,
    note            VARCHAR(255) NULL,
    room_price      INT NOT NULL,
    commitment_fee  INT NOT NULL,
    status          ENUM('awaiting_payment','pending','confirmed','cancelled') NOT NULL DEFAULT 'awaiting_payment',
    cancelled_by    ENUM('student','owner') NULL,
    reminder_sent   BOOLEAN NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id)    REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id)
);

-- Commitment fees paid online (MoMo or card)
CREATE TABLE payments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    booking_id     INT NOT NULL,
    method         ENUM('mtn_momo','telecel','at_money','card') NOT NULL,
    payer_account  VARCHAR(30) NOT NULL,
    amount         INT NOT NULL,
    reference      VARCHAR(30) NOT NULL UNIQUE,
    status         ENUM('successful','failed') NOT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Reviews: one per student per hostel
CREATE TABLE reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id   INT NOT NULL,
    student_id  INT NOT NULL,
    rating      INT NOT NULL,
    comment     TEXT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (hostel_id, student_id),
    FOREIGN KEY (hostel_id)  REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Chat: one conversation per student per hostel
CREATE TABLE conversations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id        INT NOT NULL,
    student_id       INT NOT NULL,
    owner_id         INT NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_message_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (hostel_id, student_id),
    FOREIGN KEY (hostel_id)  REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id)   REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE messages (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id  INT NOT NULL,
    sender_id        INT NOT NULL,
    body             TEXT NOT NULL,
    is_read          BOOLEAN NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)       REFERENCES users(id) ON DELETE CASCADE
);

-- The bell icon
CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    message     VARCHAR(255) NOT NULL,
    link        VARCHAR(255) NOT NULL DEFAULT '',
    is_read     BOOLEAN NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Every SMS and e-mail the site sends (shown on the admin "SMS & e-mail" page)
CREATE TABLE notification_outbox (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NULL,
    channel             ENUM('sms','email') NOT NULL,
    recipient           VARCHAR(150) NOT NULL,
    subject             VARCHAR(255) NULL,
    message             TEXT NOT NULL,
    status              ENUM('simulated','queued','sending','sent','failed','unknown') NOT NULL DEFAULT 'simulated',
    message_type        VARCHAR(32) NULL,
    provider_message_id VARCHAR(100) NULL,
    segment_count       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    attempt_count       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    idempotency_key     VARCHAR(100) NULL,
    next_attempt_at     DATETIME NULL,
    locked_at           DATETIME NULL,
    last_attempt_at     DATETIME NULL,
    sent_at             DATETIME NULL,
    last_error          VARCHAR(500) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notification_outbox_idempotency (idempotency_key),
    INDEX ix_notification_outbox_queue (channel, status, next_attempt_at, created_at),
    INDEX ix_notification_outbox_rate (channel, last_attempt_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Short-lived, single-use tokens for website actions linked from SMS messages.
CREATE TABLE sms_action_tokens (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    user_id     INT NOT NULL,
    booking_id  INT NULL,
    action      ENUM('booking_actions','promotional_opt_out','open_site') NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX ix_sms_action_tokens_owner (user_id, booking_id, action),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Page views per hostel per day (owner analytics)
CREATE TABLE hostel_views (
    hostel_id  INT  NOT NULL,
    view_date  DATE NOT NULL,
    views      INT  NOT NULL DEFAULT 0,
    PRIMARY KEY (hostel_id, view_date),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- Hostel management (owner side)
-- ---------------------------------------------------------------------

-- Real rooms with room numbers, e.g. A101. Each belongs to a room type.
CREATE TABLE rooms (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id     INT NOT NULL,
    room_type_id  INT NOT NULL,
    room_number   VARCHAR(20) NOT NULL,
    floor         VARCHAR(30) NULL,
    beds          INT NOT NULL,
    UNIQUE (hostel_id, room_number),
    FOREIGN KEY (hostel_id)    REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
);

-- People living in a hostel: students who booked online, or walk-ins added by the owner
CREATE TABLE residents (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id       INT NOT NULL,
    room_type_id    INT NOT NULL,
    room_id         INT NULL,
    booking_id      INT NULL UNIQUE,
    student_id      INT NULL,
    full_name       VARCHAR(100) NOT NULL,
    phone           VARCHAR(20)  NOT NULL,
    email           VARCHAR(150) NULL,
    school          VARCHAR(120) NULL,
    guardian_name   VARCHAR(100) NULL,
    guardian_phone  VARCHAR(20)  NULL,
    academic_year   VARCHAR(9)   NOT NULL,
    rent_amount     INT NOT NULL,
    check_in        DATE NOT NULL,
    check_out       DATE NULL,
    status          ENUM('active','checked_out') NOT NULL DEFAULT 'active',
    notes           VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id)    REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id),
    FOREIGN KEY (room_id)      REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id)   REFERENCES bookings(id) ON DELETE SET NULL,
    FOREIGN KEY (student_id)   REFERENCES users(id) ON DELETE SET NULL
);

-- Rent paid by residents. 'online_fee' = the commitment fee paid on the website.
CREATE TABLE rent_payments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    resident_id  INT NOT NULL,
    amount       INT NOT NULL,
    method       ENUM('cash','mtn_momo','telecel','at_money','bank','card','online_fee') NOT NULL,
    reference    VARCHAR(40) NULL,
    receipt_no   VARCHAR(20) NOT NULL UNIQUE,
    paid_on      DATE NOT NULL,
    note         VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
);

-- Repairs and complaints
CREATE TABLE maintenance_requests (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id    INT NOT NULL,
    room_id      INT NULL,
    resident_id  INT NULL,
    category     ENUM('plumbing','electrical','furniture','cleaning','security','internet','other') NOT NULL,
    title        VARCHAR(120) NOT NULL,
    description  TEXT NULL,
    priority     ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    status       ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
    cost         INT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at  DATETIME NULL,
    FOREIGN KEY (hostel_id)   REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id)     REFERENCES rooms(id) ON DELETE SET NULL,
    FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL
);

-- Running costs (for the profit report)
CREATE TABLE expenses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id    INT NOT NULL,
    category     ENUM('electricity','water','repairs','salaries','cleaning','internet','security','taxes','other') NOT NULL,
    description  VARCHAR(200) NOT NULL,
    amount       INT NOT NULL,
    spent_on     DATE NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- Notices from the owner to everyone living in a hostel
CREATE TABLE announcements (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id   INT NOT NULL,
    title       VARCHAR(150) NOT NULL,
    body        TEXT NOT NULL,
    sent_sms    BOOLEAN NOT NULL DEFAULT 0,
    recipients  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);
