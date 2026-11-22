-- =====================================================================
--  HostelFinder GH - demo data (step 2 of 2)
--  Import schema.sql first, then this file.
--  All people, hostels, phone numbers and addresses are made up.
--  Every demo account uses the password:  Demo@1234
--  Dates are worked out from today (CURDATE / NOW), so the demo always looks recent.
-- =====================================================================

USE hostelfinder;
SET NAMES utf8mb4;          -- read the file as UTF-8 (for the cedi sign GH₵)
SET time_zone = '+00:00';   -- Ghana time (GMT), the same clock the website uses

INSERT INTO campuses (id, name, short_name, city, latitude, longitude) VALUES
(1, 'University of Ghana, Legon',                    'UG Legon', 'Accra',      5.650600, -0.186800),
(2, 'University of Professional Studies, Accra',     'UPSA',     'Accra',      5.669000, -0.165000),
(3, 'Ghana Institute of Management and Public Administration', 'GIMPA', 'Accra', 5.643000, -0.203000),
(4, 'Accra Technical University',                    'ATU',      'Accra',      5.548000, -0.211000),
(5, 'Kwame Nkrumah University of Science and Technology', 'KNUST', 'Kumasi',   6.674500, -1.571600),
(6, 'University of Cape Coast',                      'UCC',      'Cape Coast', 5.115600, -1.291500);

INSERT INTO users (id, full_name, email, phone, password_hash, role, campus_id, created_at) VALUES
(1, 'Site Administrator', 'admin@hostelfinder.test',    '0240000001', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'admin',   NULL, NOW() - INTERVAL 400 DAY),
(2, 'Kwame Mensah',       'owner@hostelfinder.test',    '0240000002', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'owner',   NULL, NOW() - INTERVAL 380 DAY),
(3, 'Abena Owusu',        'owner2@hostelfinder.test',   '0200000003', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'owner',   NULL, NOW() - INTERVAL 370 DAY),
(4, 'Ama Serwaa',         'student@hostelfinder.test',  '0540000004', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'student', 1,    NOW() - INTERVAL 350 DAY),
(5, 'Kofi Boateng',       'student2@hostelfinder.test', '0550000005', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'student', 1,    NOW() - INTERVAL 345 DAY),
(6, 'Esi Addo',           'student3@hostelfinder.test', '0500000006', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'student', 2,    NOW() - INTERVAL 340 DAY);

INSERT INTO hostels (id, owner_id, campus_id, name, description, area, address, digital_address, latitude, longitude, distance_km, contact_phone, status, admin_note, verified_at, created_at) VALUES
(1, 2, 1, 'Akwaaba Court Hostel',
 'A friendly, secure hostel a short walk from the Legon main gate. Every floor has a kitchen and a quiet study room, water runs 24/7 from our own reservoir and a generator takes over within a minute when the lights go off. A porter is on duty day and night.',
 'Bawaleshie', 'Bawaleshie Road, off Okponglo junction', 'GA-372-1050', 5.642000, -0.174500, 1.66, '0240000002', 'verified', NULL, NOW() - INTERVAL 300 DAY, NOW() - INTERVAL 320 DAY),
(2, 2, 1, 'Sankofa Residence',
 'Modern self-contained rooms with air conditioning for students who want a calm place to study. Fast Wi-Fi, CCTV at every entrance, and parking for visitors. About 15 minutes on foot to the Balme Library.',
 'Okponglo, East Legon', '2nd Avenue, near Okponglo market', 'GA-372-8821', 5.645500, -0.179000, 1.03, '0240000002', 'verified', NULL, NOW() - INTERVAL 280 DAY, NOW() - INTERVAL 290 DAY),
(3, 3, 1, 'Palm Grove Hostel',
 'Budget-friendly rooms near Atomic junction with easy trotro access to campus. Shared kitchens, a laundry area and a security guard at the gate every night.',
 'Haatso', 'Haatso-Atomic Road', 'GA-336-4471', 5.668000, -0.198000, 2.30, '0200000003', 'verified', NULL, NOW() - INTERVAL 260 DAY, NOW() - INTERVAL 270 DAY),
(4, 3, 2, 'Adom Heights',
 'Two minutes from the UPSA main gate. Free morning shuttle for early lectures, solar backup for lights and fans, Wi-Fi in every room and a big shared kitchen.',
 'Madina, Zongo Junction', 'Madina-Adenta Highway', 'GA-416-2290', 5.673500, -0.167500, 0.57, '0200000003', 'verified', NULL, NOW() - INTERVAL 240 DAY, NOW() - INTERVAL 250 DAY),
(5, 2, 3, 'Unity Lodge',
 'Quiet lodge close to the GIMPA main gate, popular with business and law students. Study room open 24 hours, secure parking and reliable Wi-Fi.',
 'Achimota', 'Achimota-Legon Road, near GIMPA main gate', 'GA-217-6604', 5.639500, -0.208500, 0.72, '0240000002', 'verified', NULL, NOW() - INTERVAL 200 DAY, NOW() - INTERVAL 210 DAY),
(6, 3, 4, 'Kente House',
 'Affordable rooms in Adabraka, a short walk to Accra Technical University and the Circle trotro station. Shared kitchen on every floor and a security guard at night.',
 'Adabraka', 'Kojo Thompson Road, Adabraka', 'GA-047-3318', 5.559000, -0.208500, 1.25, '0200000003', 'verified', NULL, NOW() - INTERVAL 150 DAY, NOW() - INTERVAL 160 DAY),
(7, 2, 5, 'Bright Hope Hostel',
 'New hostel in Ayeduase New Site with a free shuttle to the KNUST campus, Wi-Fi and a large shared kitchen.',
 'Ayeduase', 'Ayeduase New Site, behind Gaza', 'AK-385-1192', 6.669000, -1.562000, 1.22, '0240000002', 'pending', NULL, NULL, NOW() - INTERVAL 2 DAY),
(8, 3, 1, 'Evergreen Hostel',
 'Small family-run hostel at Agbogba with solar power backup and water all day.',
 'Agbogba', 'Agbogba junction, near the lorry station', 'GA-336-9017', 5.670000, -0.175000, 2.52, '0200000003', 'pending', NULL, NULL, NOW() - INTERVAL 1 DAY);

INSERT INTO hostel_amenities (hostel_id, amenity) VALUES
(1,'water'),(1,'wifi'),(1,'kitchen'),(1,'power_backup'),(1,'security'),(1,'study_room'),(1,'laundry'),
(2,'water'),(2,'wifi'),(2,'kitchen'),(2,'power_backup'),(2,'security'),(2,'ac'),(2,'parking'),
(3,'water'),(3,'kitchen'),(3,'security'),(3,'laundry'),
(4,'water'),(4,'wifi'),(4,'kitchen'),(4,'power_backup'),(4,'security'),(4,'shuttle'),
(5,'water'),(5,'wifi'),(5,'security'),(5,'study_room'),(5,'parking'),
(6,'water'),(6,'kitchen'),(6,'security'),
(7,'water'),(7,'wifi'),(7,'kitchen'),(7,'security'),(7,'shuttle'),
(8,'water'),(8,'kitchen'),(8,'power_backup');

INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES
(1,'uploads/demo/h1-1.jpg','photo','Front view'),(1,'uploads/demo/h1-2.jpg','photo','Bedroom'),(1,'uploads/demo/h1-3.jpg','photo','Kitchen'),
(2,'uploads/demo/h2-1.jpg','photo','Front view'),(2,'uploads/demo/h2-2.jpg','photo','Bedroom'),(2,'uploads/demo/h2-3.jpg','photo','Kitchen'),
(3,'uploads/demo/h3-1.jpg','photo','Front view'),(3,'uploads/demo/h3-2.jpg','photo','Bedroom'),(3,'uploads/demo/h3-3.jpg','photo','Kitchen'),
(4,'uploads/demo/h4-1.jpg','photo','Front view'),(4,'uploads/demo/h4-2.jpg','photo','Bedroom'),(4,'uploads/demo/h4-3.jpg','photo','Kitchen'),
(5,'uploads/demo/h5-1.jpg','photo','Front view'),(5,'uploads/demo/h5-2.jpg','photo','Bedroom'),(5,'uploads/demo/h5-3.jpg','photo','Kitchen'),
(6,'uploads/demo/h6-1.jpg','photo','Front view'),(6,'uploads/demo/h6-2.jpg','photo','Bedroom'),(6,'uploads/demo/h6-3.jpg','photo','Kitchen'),
(7,'uploads/demo/h7-1.jpg','photo','Front view'),(7,'uploads/demo/h7-2.jpg','photo','Bedroom'),
(8,'uploads/demo/h8-1.jpg','photo','Front view'),(8,'uploads/demo/h8-2.jpg','photo','Bedroom');

INSERT INTO room_types (id, hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES
(1, 1, '1 in a room (self-contained)', 1, 12000,  6,  2),
(2, 1, '2 in a room',                  2,  7500, 20,  6),
(3, 1, '4 in a room',                  4,  4800, 32, 10),
(4, 2, '2 in a room (self-contained)', 2,  8500, 24,  4),
(5, 2, '3 in a room',                  3,  6200, 18,  7),
(6, 3, '2 in a room',                  2,  5800, 16,  8),
(7, 3, '4 in a room',                  4,  3900, 40, 15),
(8, 4, '1 in a room',                  1,  9000,  8,  1),
(9, 4, '2 in a room',                  2,  6000, 20,  9),
(10, 4, '4 in a room',                 4,  4200, 24,  0),
(11, 5, '2 in a room',                 2,  7000, 14,  5),
(12, 5, '3 in a room',                 3,  5500, 12,  3),
(13, 6, '2 in a room',                 2,  4500, 20, 11),
(14, 6, '4 in a room',                 4,  3200, 28, 12),
(15, 7, '2 in a room',                 2,  5200, 20, 20),
(16, 7, '4 in a room',                 4,  3500, 40, 40),
(17, 8, '2 in a room',                 2,  5600, 12, 12);

INSERT INTO bookings (id, reference, student_id, hostel_id, room_type_id, move_in_date, note, room_price, commitment_fee, status, cancelled_by, created_at) VALUES
(1,  'HF-7KQ2MD', 4, 1, 2,  CURDATE() + INTERVAL 2 DAY,   'I will arrive in the afternoon.', 7500, 750, 'confirmed', NULL, NOW() - INTERVAL 10 DAY),
(2,  'HF-3RT8XW', 5, 1, 3,  CURDATE() + INTERVAL 21 DAY,  NULL,                              4800, 480, 'pending',   NULL, NOW() - INTERVAL 1 DAY),
(3,  'HF-9PLM4C', 4, 2, 4,  CURDATE() - INTERVAL 60 DAY,  NULL,                              8500, 850, 'confirmed', NULL, NOW() - INTERVAL 90 DAY),
(4,  'HF-W6YN2E', 6, 4, 9,  CURDATE() + INTERVAL 14 DAY,  'Please give me a room near the stairs.', 6000, 600, 'pending', NULL, NOW() - INTERVAL 2 DAY),
(5,  'HF-H4D7ZB', 5, 3, 6,  CURDATE() + INTERVAL 30 DAY,  NULL,                              5800, 580, 'cancelled', 'student', NOW() - INTERVAL 6 DAY),
(6,  'HF-K2V9SA', 6, 5, 11, CURDATE() + INTERVAL 25 DAY,  NULL,                              7000, 700, 'awaiting_payment', NULL, NOW() - INTERVAL 3 HOUR),
(7,  'HF-Q8C3TU', 5, 2, 5,  CURDATE() - INTERVAL 45 DAY,  NULL,                              6200, 620, 'confirmed', NULL, NOW() - INTERVAL 70 DAY),
(8,  'HF-M5J7RA', 5, 1, 3,  CURDATE() - INTERVAL 300 DAY, NULL,                              4800, 480, 'confirmed', NULL, NOW() - INTERVAL 330 DAY),
(9,  'HF-T3B8NE', 6, 1, 2,  CURDATE() - INTERVAL 310 DAY, NULL,                              7500, 750, 'confirmed', NULL, NOW() - INTERVAL 340 DAY),
(10, 'HF-Y2F6KD', 6, 4, 8,  CURDATE() - INTERVAL 200 DAY, NULL,                              9000, 900, 'confirmed', NULL, NOW() - INTERVAL 230 DAY),
(11, 'HF-C9G4PW', 4, 3, 7,  CURDATE() - INTERVAL 250 DAY, NULL,                              3900, 390, 'confirmed', NULL, NOW() - INTERVAL 280 DAY),
(12, 'HF-D8S2LQ', 5, 6, 13, CURDATE() - INTERVAL 100 DAY, NULL,                              4500, 450, 'confirmed', NULL, NOW() - INTERVAL 130 DAY);

INSERT INTO payments (booking_id, method, payer_account, amount, reference, status, created_at) VALUES
(1,  'mtn_momo', '054****004',  750, 'PAY-7KQ2MD01', 'successful', NOW() - INTERVAL 10 DAY),
(2,  'mtn_momo', '055****005',  480, 'PAY-3RT8XW01', 'successful', NOW() - INTERVAL 1 DAY),
(3,  'card',     '**** 4242',   850, 'PAY-9PLM4C01', 'successful', NOW() - INTERVAL 90 DAY),
(4,  'telecel',  '050****006',  600, 'PAY-W6YN2E01', 'successful', NOW() - INTERVAL 2 DAY),
(5,  'mtn_momo', '055****005',  580, 'PAY-H4D7ZB01', 'successful', NOW() - INTERVAL 6 DAY),
(7,  'mtn_momo', '055****005',  620, 'PAY-Q8C3TU01', 'successful', NOW() - INTERVAL 70 DAY),
(8,  'mtn_momo', '055****005',  480, 'PAY-M5J7RA01', 'successful', NOW() - INTERVAL 330 DAY),
(9,  'telecel',  '050****006',  750, 'PAY-T3B8NE01', 'successful', NOW() - INTERVAL 340 DAY),
(10, 'telecel',  '050****006',  900, 'PAY-Y2F6KD01', 'successful', NOW() - INTERVAL 230 DAY),
(11, 'card',     '**** 1881',   390, 'PAY-C9G4PW01', 'successful', NOW() - INTERVAL 280 DAY),
(12, 'at_money', '027****005',  450, 'PAY-D8S2LQ01', 'successful', NOW() - INTERVAL 130 DAY);

INSERT INTO reviews (hostel_id, student_id, rating, comment, created_at) VALUES
(1, 5, 5, 'Water flows every day and the generator comes on fast during dumsor. The porter is very helpful.', NOW() - INTERVAL 200 DAY),
(1, 6, 4, 'Clean rooms and good Wi-Fi for assignments. The 2 in a room is a bit small, but the price is fair.', NOW() - INTERVAL 190 DAY),
(2, 4, 5, 'Very quiet, perfect for studying. The owner answered all my questions in the chat before I paid.', NOW() - INTERVAL 30 DAY),
(2, 5, 4, 'The AC works well. A bit far from the night market, otherwise great.', NOW() - INTERVAL 20 DAY),
(3, 4, 3, 'Affordable and close to the Atomic junction trotro station. Wi-Fi would make it perfect.', NOW() - INTERVAL 150 DAY),
(4, 6, 5, 'Two minutes from UPSA. The morning shuttle is a life saver.', NOW() - INTERVAL 120 DAY),
(6, 5, 4, 'Cheapest decent place near ATU. Security is good at night.', NOW() - INTERVAL 60 DAY);

INSERT INTO conversations (id, hostel_id, student_id, owner_id, created_at, last_message_at) VALUES
(1, 1, 4, 2, NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 11 DAY),
(2, 4, 6, 3, NOW() - INTERVAL 3 DAY,  NOW() - INTERVAL 3 DAY + INTERVAL 40 MINUTE),
(3, 1, 5, 2, NOW() - INTERVAL 1 DAY,  NOW() - INTERVAL 1 DAY);

INSERT INTO messages (conversation_id, sender_id, body, is_read, created_at) VALUES
(1, 4, 'Good afternoon, is the 2 in a room still available for the next academic year?', 1, NOW() - INTERVAL 12 DAY),
(1, 2, 'Yes it is. We have 6 beds left. Water and Wi-Fi are included in the price.', 1, NOW() - INTERVAL 12 DAY + INTERVAL 25 MINUTE),
(1, 4, 'Great, can I come and see it on Saturday?', 1, NOW() - INTERVAL 11 DAY),
(1, 2, 'Sure, come any time from 10am. Call me when you reach Okponglo junction.', 1, NOW() - INTERVAL 11 DAY + INTERVAL 10 MINUTE),
(2, 6, 'Hello, is there a shuttle to UPSA in the morning?', 1, NOW() - INTERVAL 3 DAY),
(2, 3, 'Yes, it leaves at 6:30am and 7:30am every weekday.', 0, NOW() - INTERVAL 3 DAY + INTERVAL 40 MINUTE),
(3, 5, 'Hi, I just paid the commitment fee for the 4 in a room. When can I move in?', 0, NOW() - INTERVAL 1 DAY);

INSERT INTO notifications (user_id, message, link, is_read, created_at) VALUES
(2, 'New booking HF-3RT8XW at Akwaaba Court Hostel (4 in a room). Commitment fee GH₵ 480 paid.', 'owner/bookings.php', 0, NOW() - INTERVAL 1 DAY),
(3, 'New booking HF-W6YN2E at Adom Heights (2 in a room). Commitment fee GH₵ 600 paid.', 'owner/bookings.php', 0, NOW() - INTERVAL 2 DAY),
(4, 'Your booking HF-7KQ2MD at Akwaaba Court Hostel is confirmed.', 'bookings.php', 1, NOW() - INTERVAL 9 DAY),
(1, 'New hostel waiting for verification: Bright Hope Hostel', 'admin/hostels.php?status=pending', 0, NOW() - INTERVAL 2 DAY),
(1, 'New hostel waiting for verification: Evergreen Hostel', 'admin/hostels.php?status=pending', 0, NOW() - INTERVAL 1 DAY);

INSERT INTO notification_outbox (user_id, channel, recipient, subject, message, status, created_at) VALUES
(2, 'sms',   '0240000002', NULL, 'HostelFinder GH: New booking HF-3RT8XW at Akwaaba Court Hostel (4 in a room). Commitment fee GH₵ 480 paid.', 'simulated', NOW() - INTERVAL 1 DAY),
(5, 'sms',   '0550000005', NULL, 'HostelFinder GH: Payment of GH₵ 480 received for booking HF-3RT8XW. Ref PAY-3RT8XW01.', 'simulated', NOW() - INTERVAL 1 DAY),
(4, 'email', 'student@hostelfinder.test', 'Your booking HF-7KQ2MD at Akwaaba Court Hostel is confirmed.', 'Hello Ama Serwaa,\n\nYour booking HF-7KQ2MD at Akwaaba Court Hostel is confirmed.\n\n- HostelFinder GH', 'simulated', NOW() - INTERVAL 9 DAY);

-- Page views for the last 30 days (busier in the last week)
INSERT INTO hostel_views (hostel_id, view_date, views)
SELECT h.id, CURDATE() - INTERVAL d.n DAY, 2 + MOD(h.id * 7 + d.n * 13, 15) + IF(d.n < 7, 6, 0)
FROM hostels h
CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11
            UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17
            UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23
            UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29) d
WHERE h.status = 'verified';

-- ---------------------------------------------------------------------
-- Hostel management demo data (Akwaaba Court + Sankofa Residence, owner Kwame Mensah)
-- ---------------------------------------------------------------------

-- The academic year that is running now (it starts in August), e.g. '2026/2027', and last year's
SET @ay = CONCAT(YEAR(CURDATE()) - (MONTH(CURDATE()) < 8), '/', YEAR(CURDATE()) - (MONTH(CURDATE()) < 8) + 1);
SET @last_ay = CONCAT(YEAR(CURDATE()) - (MONTH(CURDATE()) < 8) - 1, '/', YEAR(CURDATE()) - (MONTH(CURDATE()) < 8));

INSERT INTO rooms (id, hostel_id, room_type_id, room_number, floor, beds) VALUES
(1, 1, 2, 'A101', 'Ground floor', 2), (2, 1, 2, 'A102', 'Ground floor', 2), (3, 1, 2, 'A103', 'Ground floor', 2),
(4, 1, 2, 'A104', 'Ground floor', 2), (5, 1, 2, 'A105', 'Ground floor', 2), (6, 1, 2, 'A106', 'Ground floor', 2),
(7, 1, 3, 'B201', 'First floor', 4),  (8, 1, 3, 'B202', 'First floor', 4),  (9, 1, 3, 'B203', 'First floor', 4),
(10, 1, 3, 'B204', 'First floor', 4), (11, 1, 1, 'C301', 'Second floor', 1), (12, 1, 1, 'C302', 'Second floor', 1),
(13, 1, 1, 'C303', 'Second floor', 1),
(14, 2, 4, 'S101', 'Ground floor', 2), (15, 2, 4, 'S102', 'Ground floor', 2), (16, 2, 4, 'S103', 'Ground floor', 2),
(17, 2, 4, 'S104', 'Ground floor', 2), (18, 2, 4, 'S105', 'Ground floor', 2), (19, 2, 4, 'S106', 'Ground floor', 2),
(20, 2, 5, 'S201', 'First floor', 3),  (21, 2, 5, 'S202', 'First floor', 3),  (22, 2, 5, 'S203', 'First floor', 3),
(23, 2, 5, 'S204', 'First floor', 3);

INSERT INTO residents (id, hostel_id, room_type_id, room_id, booking_id, student_id, full_name, phone, email, school, guardian_name, guardian_phone, academic_year, rent_amount, check_in, check_out, status) VALUES
(1, 2, 4, 14, 3,    4,    'Ama Serwaa',       '0540000004', 'student@hostelfinder.test',  'UG Legon', 'Grace Serwaa',  '0244000104', @ay,      8500,  CURDATE() - INTERVAL 60 DAY,  NULL, 'active'),
(2, 2, 5, 20, 7,    5,    'Kofi Boateng',     '0550000005', 'student2@hostelfinder.test', 'UG Legon', 'Samuel Boateng','0244000105', @ay,      6200,  CURDATE() - INTERVAL 45 DAY,  NULL, 'active'),
(3, 1, 2, 1,  NULL, NULL, 'Yaw Asante',       '0241110001', NULL, 'UG Legon', 'Comfort Asante', '0244110001', @ay,      7500,  CURDATE() - INTERVAL 75 DAY,  NULL, 'active'),
(4, 1, 2, 1,  NULL, NULL, 'Kwabena Darko',    '0241110002', NULL, 'UG Legon', 'Joseph Darko',   '0244110002', @ay,      7500,  CURDATE() - INTERVAL 75 DAY,  NULL, 'active'),
(5, 1, 3, 7,  NULL, NULL, 'Akosua Frimpong',  '0201110003', NULL, 'UG Legon', 'Mary Frimpong',  '0244110003', @ay,      4800,  CURDATE() - INTERVAL 70 DAY,  NULL, 'active'),
(6, 1, 3, 7,  NULL, NULL, 'Efua Mensah',      '0551110004', NULL, 'UPSA',     'Peter Mensah',   '0244110004', @ay,      4800,  CURDATE() - INTERVAL 70 DAY,  NULL, 'active'),
(7, 1, 1, 11, NULL, NULL, 'Nana Kwesi Owusu', '0271110005', NULL, 'UG Legon', 'Ruth Owusu',     '0244110005', @ay,     12000,  CURDATE() - INTERVAL 80 DAY,  NULL, 'active'),
(8, 1, 2, 2,  9,    6,    'Esi Addo',         '0500000006', 'student3@hostelfinder.test', 'UPSA', 'Ben Addo', '0244000106',  @last_ay, 7500,  CURDATE() - INTERVAL 310 DAY, CURDATE() - INTERVAL 90 DAY, 'checked_out'),
(9, 2, 4, 15, NULL, NULL, 'Selorm Agbeko',    '0261110006', NULL, 'GIMPA',    'Dela Agbeko',    '0244110006', @ay,      8500,  CURDATE() - INTERVAL 50 DAY,  NULL, 'active');

INSERT INTO rent_payments (resident_id, amount, method, reference, receipt_no, paid_on, note) VALUES
(1,  850, 'online_fee', 'PAY-9PLM4C01', 'RC-100001', CURDATE() - INTERVAL 90 DAY, 'Commitment fee paid online'),
(1, 4000, 'cash',       NULL,           'RC-100002', CURDATE() - INTERVAL 60 DAY, 'Paid at check-in'),
(1, 3650, 'mtn_momo',   '7712049931',   'RC-100003', CURDATE() - INTERVAL 30 DAY, NULL),
(2,  620, 'online_fee', 'PAY-Q8C3TU01', 'RC-100004', CURDATE() - INTERVAL 70 DAY, 'Commitment fee paid online'),
(2, 3000, 'mtn_momo',   '7712050117',   'RC-100005', CURDATE() - INTERVAL 45 DAY, NULL),
(3, 7500, 'cash',       NULL,           'RC-100006', CURDATE() - INTERVAL 75 DAY, NULL),
(4, 4000, 'mtn_momo',   '7712050322',   'RC-100007', CURDATE() - INTERVAL 75 DAY, 'First half'),
(5, 4800, 'telecel',    'TC-55320914',  'RC-100008', CURDATE() - INTERVAL 70 DAY, NULL),
(6, 2000, 'cash',       NULL,           'RC-100009', CURDATE() - INTERVAL 70 DAY, NULL),
(7, 12000,'bank',       'GCB-0098812',  'RC-100010', CURDATE() - INTERVAL 80 DAY, 'Bank transfer from parent'),
(8,  750, 'online_fee', 'PAY-T3B8NE01', 'RC-100011', CURDATE() - INTERVAL 340 DAY, 'Commitment fee paid online'),
(8, 6750, 'cash',       NULL,           'RC-100012', CURDATE() - INTERVAL 310 DAY, NULL),
(9, 5000, 'mtn_momo',   '7712051540',   'RC-100013', CURDATE() - INTERVAL 50 DAY, NULL);

INSERT INTO maintenance_requests (hostel_id, room_id, resident_id, category, title, description, priority, status, cost, created_at, resolved_at) VALUES
(2, 14, 1,    'plumbing',   'Shower not draining',               'Water stays in the bathroom after bathing.', 'high',   'in_progress', NULL, NOW() - INTERVAL 3 DAY,  NULL),
(1, 7,  5,    'electrical', 'Socket near the bunk bed sparks',   'The socket sparks when we plug in the iron.', 'urgent', 'open',        NULL, NOW() - INTERVAL 1 DAY,  NULL),
(1, NULL, NULL,'internet',  'Wi-Fi is slow on the ground floor', NULL,                                           'medium', 'open',        NULL, NOW() - INTERVAL 5 DAY,  NULL),
(1, 11, 7,    'furniture',  'Wardrobe door hinge broken',        NULL,                                           'low',    'resolved',    150,  NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 18 DAY);

INSERT INTO expenses (hostel_id, category, description, amount, spent_on) VALUES
(1, 'electricity', 'ECG prepaid credit',              1800, CURDATE() - INTERVAL 5 DAY),
(1, 'water',       'Ghana Water bill',                 650, CURDATE() - INTERVAL 8 DAY),
(1, 'salaries',    'Porter and cleaner',              2400, CURDATE() - INTERVAL 2 DAY),
(1, 'repairs',     'Wardrobe hinge',                   150, CURDATE() - INTERVAL 18 DAY),
(1, 'internet',    'Fibre broadband',                  600, CURDATE() - INTERVAL 10 DAY),
(1, 'electricity', 'ECG prepaid credit',              1650, CURDATE() - INTERVAL 35 DAY),
(1, 'water',       'Ghana Water bill',                 600, CURDATE() - INTERVAL 38 DAY),
(1, 'salaries',    'Porter and cleaner',              2400, CURDATE() - INTERVAL 32 DAY),
(1, 'internet',    'Fibre broadband',                  600, CURDATE() - INTERVAL 40 DAY),
(1, 'cleaning',    'Detergents and bin liners',        280, CURDATE() - INTERVAL 44 DAY),
(1, 'electricity', 'ECG prepaid credit',              1700, CURDATE() - INTERVAL 66 DAY),
(1, 'salaries',    'Porter and cleaner',              2400, CURDATE() - INTERVAL 62 DAY),
(1, 'repairs',     'Generator service',                900, CURDATE() - INTERVAL 70 DAY),
(2, 'electricity', 'ECG prepaid credit',              1500, CURDATE() - INTERVAL 6 DAY),
(2, 'salaries',    'Caretaker',                       1800, CURDATE() - INTERVAL 3 DAY),
(2, 'internet',    'Fibre broadband',                  500, CURDATE() - INTERVAL 11 DAY),
(2, 'water',       'Water tanker delivery',            500, CURDATE() - INTERVAL 9 DAY),
(2, 'salaries',    'Caretaker',                       1800, CURDATE() - INTERVAL 33 DAY),
(2, 'electricity', 'ECG prepaid credit',              1400, CURDATE() - INTERVAL 36 DAY);

INSERT INTO announcements (hostel_id, title, body, sent_sms, recipients, created_at) VALUES
(1, 'Water tank cleaning on Saturday', 'The water tanks will be cleaned on Saturday from 8am to 12pm. Please store some water on Friday night.', 1, 5, NOW() - INTERVAL 4 DAY),
(2, 'Rent balance reminder', 'Please pay any remaining rent balance before the end of the month. You can pay by MoMo to the hostel number.', 0, 3, NOW() - INTERVAL 7 DAY);
