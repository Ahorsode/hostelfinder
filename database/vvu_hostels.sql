-- =====================================================================
--  HostelFinder GH - Valley View University (VVU) halls
--  Run ONCE on a database that already has the demo data (after seed.sql).
--  Running it again stops at the first INSERT and changes nothing.
--
--  Real:   hall names and men/women (vvu.edu.gh/accommodation), positions
--          (OpenStreetMap), fees (VVU fee schedule 2026/2027: per semester
--          4 in a room 1,500 / 3 in a room 1,880 / 2 in a room 2,130; stored
--          here for two semesters), campus photos (see uploads/demo/CREDITS.txt).
--  Sample: the owner account, its phone number, the number of beds, and which
--          room types each hall has. VVU has not joined or approved this site.
--  The GhanaPost GPS address is the one of the campus post office.
--  Owner login: owner3@hostelfinder.test, same password as the other demo accounts.
-- =====================================================================

USE hostelfinder;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Akosua Tetteh', 'owner3@hostelfinder.test', '0240000008', '$2y$10$y8tqIdxRofFKlnzK0OoGJeQSlwj1sZAF9OHImYOlprEtKuIqpZ6K2', 'owner');
SET @owner = LAST_INSERT_ID();

INSERT INTO campuses (name, short_name, city, latitude, longitude) VALUES
('Valley View University', 'VVU', 'Oyibi, Accra', 5.796709, -0.122029);
SET @vvu = LAST_INSERT_ID();

-- Ellen G. White Hall
INSERT INTO hostels (owner_id, campus_id, name, description, area, address, digital_address, latitude, longitude, distance_km, contact_phone, status, verified_at) VALUES
(@owner, @vvu, 'Ellen G. White Hall',
 'Women''s hall of residence on the Valley View University main campus at Oyibi, within walking distance of the lecture halls, library and cafeteria. Prices are the VVU 2026/2027 residential fees for two semesters. Demo listing: bed numbers are samples and the photos show the campus entrance, not the hall. Apply for a real room through VVU.',
 'Oyibi', 'Main campus, Valley View University, Oyibi', 'GK-0930-3051', 5.794682, -0.121240, 0.24, '0240000008', 'verified', NOW());
SET @h = LAST_INSERT_ID();
INSERT INTO hostel_amenities (hostel_id, amenity) VALUES (@h, 'security'), (@h, 'study_room');
INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES
(@h, 'uploads/demo/vvu-1.jpg', 'photo', 'VVU main entrance (campus, not the hall)'),
(@h, 'uploads/demo/vvu-2.jpg', 'photo', 'VVU campus wall and sign');
INSERT INTO room_types (hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES
(@h, '4 in a room', 4, 3000, 40, 12), (@h, '3 in a room', 3, 3760, 30, 9), (@h, '2 in a room', 2, 4260, 20, 6);

-- NAGSDA Hall
INSERT INTO hostels (owner_id, campus_id, name, description, area, address, digital_address, latitude, longitude, distance_km, contact_phone, status, verified_at) VALUES
(@owner, @vvu, 'NAGSDA Hall',
 'Women''s hall of residence on the Valley View University main campus at Oyibi, within walking distance of the lecture halls, library and cafeteria. Prices are the VVU 2026/2027 residential fees for two semesters. Demo listing: bed numbers are samples and the photos show the campus entrance, not the hall. Apply for a real room through VVU.',
 'Oyibi', 'Main campus, Valley View University, Oyibi', 'GK-0930-3051', 5.795842, -0.122845, 0.13, '0240000008', 'verified', NOW());
SET @h = LAST_INSERT_ID();
INSERT INTO hostel_amenities (hostel_id, amenity) VALUES (@h, 'security'), (@h, 'study_room');
INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES
(@h, 'uploads/demo/vvu-1.jpg', 'photo', 'VVU main entrance (campus, not the hall)'),
(@h, 'uploads/demo/vvu-2.jpg', 'photo', 'VVU campus wall and sign');
INSERT INTO room_types (hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES
(@h, '4 in a room', 4, 3000, 40, 12), (@h, '3 in a room', 3, 3760, 30, 9), (@h, '2 in a room', 2, 4260, 20, 6);

-- J. J. Nortey Hall
INSERT INTO hostels (owner_id, campus_id, name, description, area, address, digital_address, latitude, longitude, distance_km, contact_phone, status, verified_at) VALUES
(@owner, @vvu, 'J. J. Nortey Hall',
 'Men''s hall of residence on the Valley View University main campus at Oyibi, within walking distance of the lecture halls, library and cafeteria. Prices are the VVU 2026/2027 residential fees for two semesters. Demo listing: bed numbers are samples and the photos show the campus entrance, not the hall. Apply for a real room through VVU.',
 'Oyibi', 'Main campus, Valley View University, Oyibi', 'GK-0930-3051', 5.798036, -0.120428, 0.23, '0240000008', 'verified', NOW());
SET @h = LAST_INSERT_ID();
INSERT INTO hostel_amenities (hostel_id, amenity) VALUES (@h, 'security'), (@h, 'study_room');
INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES
(@h, 'uploads/demo/vvu-1.jpg', 'photo', 'VVU main entrance (campus, not the hall)'),
(@h, 'uploads/demo/vvu-2.jpg', 'photo', 'VVU campus wall and sign');
INSERT INTO room_types (hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES
(@h, '4 in a room', 4, 3000, 40, 12), (@h, '3 in a room', 3, 3760, 30, 9), (@h, '2 in a room', 2, 4260, 20, 6);

-- M. A. Bediako Hall
INSERT INTO hostels (owner_id, campus_id, name, description, area, address, digital_address, latitude, longitude, distance_km, contact_phone, status, verified_at) VALUES
(@owner, @vvu, 'M. A. Bediako Hall',
 'Men''s hall of residence on the Valley View University main campus at Oyibi, within walking distance of the lecture halls, library and cafeteria. Prices are the VVU 2026/2027 residential fees for two semesters. Demo listing: bed numbers are samples and the photos show the campus entrance, not the hall. Apply for a real room through VVU.',
 'Oyibi', 'Main campus, Valley View University, Oyibi', 'GK-0930-3051', 5.798768, -0.120957, 0.26, '0240000008', 'verified', NOW());
SET @h = LAST_INSERT_ID();
INSERT INTO hostel_amenities (hostel_id, amenity) VALUES (@h, 'security'), (@h, 'study_room');
INSERT INTO hostel_images (hostel_id, file_path, kind, caption) VALUES
(@h, 'uploads/demo/vvu-1.jpg', 'photo', 'VVU main entrance (campus, not the hall)'),
(@h, 'uploads/demo/vvu-2.jpg', 'photo', 'VVU campus wall and sign');
INSERT INTO room_types (hostel_id, name, capacity, price_per_year, total_beds, available_beds) VALUES
(@h, '4 in a room', 4, 3000, 40, 12), (@h, '3 in a room', 3, 3760, 30, 9), (@h, '2 in a room', 2, 4260, 20, 6);

COMMIT;
