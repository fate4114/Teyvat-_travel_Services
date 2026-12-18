USE teyvat_travel;

INSERT INTO users (user_id, role, full_name, email, phone, password_hash, created_at) VALUES
(1, 'director', 'Jean Gunnhildr',  'director@teyvat.test', '+63 917 000 0001', '$2y$10$NVhy189.YvnyZtwraWiJO.D0q9k/tGr3D9maaDCur..lRSgEbrxdq', '2026-09-01 08:00:00'),
(2, 'customer', 'Lumine Traveler', 'customer@teyvat.test', '+63 912 345 6789', '$2y$10$3zc8IBxyKuPSrIsmUILH2.Awhh1NwTeOFkhWrdfF257CMQHPg/ULS', '2026-10-01 09:00:00'),
(3, 'customer', 'Aether Traveler', 'aether@teyvat.test',   '+63 918 222 3344', '$2y$10$3zc8IBxyKuPSrIsmUILH2.Awhh1NwTeOFkhWrdfF257CMQHPg/ULS', '2026-10-02 10:00:00'),
(4, 'customer', 'Hu Tao',          'hutao@teyvat.test',    '+63 919 555 7788', '$2y$10$3zc8IBxyKuPSrIsmUILH2.Awhh1NwTeOFkhWrdfF257CMQHPg/ULS', '2026-10-05 11:00:00');

INSERT INTO packages (package_id, nation, title, tagline, description, inclusions, duration_days, price_per_pax, image_file, detail_page) VALUES
(1, 'Mondstadt', 'Mondstadt: City of Freedom', 'City of Freedom.',
 'Experience the romantic charm of windmills, rolling green hills, and historic stone architecture. Highlights: Musk Reef, Windrise, Dragonspine, and Stormterror''s Lair.',
 'Free Wind Glider Rental, Dandelion Wine Sampler, Local Guide', 3, 12500.00, 'Mondstadt.png', 'mondstadt.html'),
(2, 'Liyue', 'Liyue: The Harbor of Stone and Commerce', 'The Harbor of Stone and Commerce.',
 'A bustling port city tour blending breathtaking mountain ranges, ancient folklore, and world-class culinary adventures. Highlights: Huaguang Stone Forest, The Chasm, Luhua Pool, and Qingce Village.',
 'Authentic Li-Style Banquet, Tea Tasting at Heyu Tea House', 4, 15000.00, 'liyue.png', 'liyue.html'),
(3, 'Inazuma', 'Inazuma: The Realm of Eternal Thunder', 'The Realm of Eternal Thunder.',
 'Discover a culturally rich archipelago featuring striking purple foliage, traditional shrines, and serene coastal views. Highlights: Amakane Island, Grand Narukami Shrine, Seirai Island, and Sangonomiya Shrine.',
 'Dango Milk Tasting, Sakoku Border Pass, Private Tea Ceremony', 5, 18000.00, 'Inazuma.png', 'inazuma.html'),
(4, 'Sumeru', 'Sumeru: The City of Wisdom & Rainforest Retreat', 'The City of Wisdom & Rainforest Retreat.',
 'A dual-environment journey from the majestic halls of learning to the dense, mystical canopies of the rainforest. Highlights: Sumeru City, Yasna Monument, Pardis Dhyai, and Bayda Harbor.',
 'Sumeru City Academy, Gandharva Ville, Caravan Ribat', 4, 14000.00, 'Sumeru.png', 'sumeru.html'),
(5, 'Fontaine', 'Fontaine: The Capital of Justice, Steam, and Aquanics', 'The Capital of Justice, Steam, and Aquanics.',
 'Step into a picturesque hub of art, fashion, and clockwork engineering surrounded by pristine waters. Highlights: Alta Semita, Court of Fontaine, Lumidouce Harbor, and Poisson.',
 'Magic Show VIP Seat, Fonta Soda Refills, Diving Gear Rental', 4, 20000.00, 'Fountain.png', 'fontaine.html'),
(6, 'Natlan', 'Natlan: The Land of Ash, Hot Springs, and Valor', 'The Land of Ash, Hot Springs, and Valor.',
 'An energetic adventure featuring volcanic landscapes, thermal springs, and vibrant tribal festivals. Highlights: Tete Isle, Stadium of the Sacred Flame, Remnants of Tetenanco, and the Chamber of Deliberation.',
 'Hot Springs Pass, Spicy Flame-Roasted Barbecue Dinner', 3, 16500.00, 'Natlan.png', 'natlan.html'),
(7, 'Snezhnaya', 'Snezhnaya: The Eternal White Tundra', 'The Eternal White Tundra.',
 'A majestic winter expedition exploring frosted palaces and cozy alpine chalets under the aurora. Highlights: White Birch Snowgrave, Okurov, House of Hesperides, and Zapolyarny Palace.',
 'Thermal Winter Coat Rental, Warm Fire-Cured Stew, Private Transport', 5, 22000.00, 'Snezhnaya.png', 'snezhnaya.html');

INSERT INTO departures (departure_id, package_id, departure_date, return_date, total_slots, status) VALUES
(1,  1, '2027-01-15', '2027-01-17', 20, 'open'),
(2,  1, '2027-02-20', '2027-02-22', 20, 'open'),
(3,  1, '2027-04-10', '2027-04-12', 15, 'open'),
(4,  2, '2027-01-28', '2027-01-31', 20, 'open'),
(5,  2, '2027-03-12', '2027-03-15', 20, 'open'),
(6,  3, '2027-02-05', '2027-02-09', 15, 'open'),
(7,  3, '2027-04-22', '2027-04-26', 15, 'open'),
(8,  4, '2027-02-14', '2027-02-17', 20, 'open'),
(9,  4, '2027-05-08', '2027-05-11', 20, 'open'),
(10, 5, '2027-03-01', '2027-03-04', 12, 'open'),
(11, 5, '2027-06-05', '2027-06-08', 12, 'open'),
(12, 6, '2027-01-22', '2027-01-24', 16, 'open'),
(13, 6, '2027-03-27', '2027-03-29', 16, 'open'),
(14, 7, '2027-02-26', '2027-03-02', 10, 'open'),
(15, 7, '2027-12-18', '2027-12-22', 10, 'open'),
(16, 1, '2026-11-06', '2026-11-08', 20, 'closed');

INSERT INTO addons (addon_id, name, description, price, is_per_pax) VALUES
(1, 'Travel Insurance',            'Covers trip delays, medical needs and lost luggage.', 1200.00, 1),
(2, 'Waypoint Transfer',           'Round-trip transfer from the nearest Teleport Waypoint.', 800.00, 1),
(3, 'Professional Photo Package',  'A guide-photographer for one full day (per booking).', 3500.00, 0),
(4, 'Extra Night Stay',            'One extra night at the partner inn after the tour.', 2500.00, 1);

INSERT INTO bookings (booking_id, invoice_no, user_id, departure_id, pax, payment_plan, installment_months,
                      subtotal, discount_amount, total_amount, amount_due_now, amount_paid, payment_deadline,
                      booking_status, payment_status, customer_notes, director_notes, created_at) VALUES
(1, 'TTS-2026-00001', 2, 1,  2, 'full',        NULL, 27400.00,    0.00, 27400.00, 27400.00, 27400.00, '2026-11-23 10:00:00', 'confirmed', 'paid',    'Window seats on the carriage, please.', 'Paid via GCash.', '2026-11-20 10:00:00'),
(2, 'TTS-2026-00002', 2, 6,  5, 'installment', 4,    99500.00, 9000.00, 90500.00, 22625.00,     0.00, '2026-12-05 14:00:00', 'pending',   'unpaid',  'Family trip.', NULL, '2026-12-02 14:00:00'),
(3, 'TTS-2026-00003', 3, 10, 3, 'downpayment', NULL, 60000.00,    0.00, 60000.00, 12000.00, 12000.00, '2026-12-01 09:30:00', 'confirmed', 'partial', NULL, '20% down received.', '2026-11-28 09:30:00'),
(4, 'TTS-2026-00004', 4, 4,  1, 'full',        NULL, 15800.00,    0.00, 15800.00, 15800.00,     0.00, '2026-12-06 18:00:00', 'pending',   'unpaid',  NULL, NULL, '2026-12-03 18:00:00'),
(5, 'TTS-2026-00005', 3, 16, 2, 'full',        NULL, 25000.00,    0.00, 25000.00, 25000.00, 25000.00, '2026-10-13 08:00:00', 'completed', 'paid',    NULL, 'Trip completed.', '2026-10-10 08:00:00'),
(6, 'TTS-2026-00006', 4, 14, 2, 'full',        NULL, 44000.00,    0.00, 44000.00, 44000.00,     0.00, '2026-11-18 12:00:00', 'cancelled', 'unpaid',  NULL, 'Cancelled: payment deadline passed.', '2026-11-15 12:00:00');

INSERT INTO booking_items (booking_id, item_type, addon_id, description, quantity, unit_price, line_total) VALUES
(1, 'package',  NULL, 'Mondstadt: City of Freedom (15 Jan 2027)',            2, 12500.00, 25000.00),
(1, 'addon',    1,    'Travel Insurance',                                    2,  1200.00,  2400.00),
(2, 'package',  NULL, 'Inazuma: The Realm of Eternal Thunder (05 Feb 2027)', 5, 18000.00, 90000.00),
(2, 'discount', NULL, 'Group discount (10% off fare, 5+ pax)',               1, -9000.00, -9000.00),
(2, 'addon',    1,    'Travel Insurance',                                    5,  1200.00,  6000.00),
(2, 'addon',    3,    'Professional Photo Package',                          1,  3500.00,  3500.00),
(3, 'package',  NULL, 'Fontaine: The Capital of Justice, Steam, and Aquanics (01 Mar 2027)', 3, 20000.00, 60000.00),
(4, 'package',  NULL, 'Liyue: The Harbor of Stone and Commerce (28 Jan 2027)', 1, 15000.00, 15000.00),
(4, 'addon',    2,    'Waypoint Transfer',                                   1,   800.00,   800.00),
(5, 'package',  NULL, 'Mondstadt: City of Freedom (06 Nov 2026)',            2, 12500.00, 25000.00),
(6, 'package',  NULL, 'Snezhnaya: The Eternal White Tundra (26 Feb 2027)',   2, 22000.00, 44000.00);

INSERT INTO passengers (booking_id, full_name, birth_date, gender, nationality, id_number, special_requests, is_lead) VALUES
(1, 'Lumine Traveler',  '2001-05-12', 'female', 'Filipino', 'P1234567A', NULL, 1),
(1, 'Paimon',           '2015-06-01', 'female', 'Filipino', NULL, 'Child meal', 0),
(2, 'Lumine Traveler',  '2001-05-12', 'female', 'Filipino', 'P1234567A', NULL, 1),
(2, 'Amber Outrider',   '2004-08-10', 'female', 'Filipino', NULL, NULL, 0),
(2, 'Kaeya Alberich',   '1998-11-30', 'male',   'Filipino', NULL, NULL, 0),
(2, 'Lisa Minci',       '1996-06-09', 'female', 'Filipino', NULL, 'Vegetarian', 0),
(2, 'Bennett Adventurer','2008-09-29','male',   'Filipino', NULL, NULL, 0),
(3, 'Aether Traveler',  '2001-05-12', 'male',   'Filipino', 'P7654321B', NULL, 1),
(3, 'Furina de Fontaine','1999-10-13','female', 'Filipino', NULL, 'Front-row seats', 0),
(3, 'Neuvillette Judex','1990-12-18', 'male',   'Filipino', NULL, NULL, 0),
(4, 'Hu Tao',           '2003-07-15', 'female', 'Filipino', NULL, NULL, 1),
(5, 'Aether Traveler',  '2001-05-12', 'male',   'Filipino', 'P7654321B', NULL, 1),
(5, 'Venti Bard',       '2000-06-16', 'male',   'Filipino', NULL, NULL, 0),
(6, 'Hu Tao',           '2003-07-15', 'female', 'Filipino', NULL, NULL, 1),
(6, 'Zhongli Consultant','1985-12-31','male',   'Filipino', NULL, NULL, 0);

ALTER TABLE users      AUTO_INCREMENT = 100;
ALTER TABLE packages   AUTO_INCREMENT = 100;
ALTER TABLE departures AUTO_INCREMENT = 100;
ALTER TABLE addons     AUTO_INCREMENT = 100;
ALTER TABLE bookings   AUTO_INCREMENT = 100;
