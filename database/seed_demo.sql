INSERT INTO ndihmo_auth.accounts (id, email, password_hash, role, status, created_at) VALUES
(2, 'arta.krasniqi@example.com',  '$2y$10$1Y6lBX3hSguSPKY.iEI0murHG69Kq4S.N8y2BpsJe8uU8.8m7s19e', 'requester', 'active', NOW() - INTERVAL 40 DAY),
(3, 'burim.gashi@example.com',    '$2y$10$1Y6lBX3hSguSPKY.iEI0murHG69Kq4S.N8y2BpsJe8uU8.8m7s19e', 'requester', 'active', NOW() - INTERVAL 12 DAY),
(4, 'driton.berisha@example.com', '$2y$10$1Y6lBX3hSguSPKY.iEI0murHG69Kq4S.N8y2BpsJe8uU8.8m7s19e', 'donor',     'active', NOW() - INTERVAL 35 DAY),
(5, 'elira.hoxha@example.com',    '$2y$10$1Y6lBX3hSguSPKY.iEI0murHG69Kq4S.N8y2BpsJe8uU8.8m7s19e', 'donor',     'active', NOW() - INTERVAL 20 DAY);

INSERT INTO ndihmo_users.users (id, full_name, email, phone, city, address, household_size, role, verification_status, created_at) VALUES
(2, 'Arta Krasniqi',  'arta.krasniqi@example.com',  '+383 44 111 222', 'Prishtinë', 'Lagjja Kalabria, Prishtinë', 5, 'requester', 'verified', NOW() - INTERVAL 40 DAY),
(3, 'Burim Gashi',    'burim.gashi@example.com',    '+383 45 333 444', 'Prizren',   'Rr. Remzi Ademaj, Prizren',  4, 'requester', 'pending',  NOW() - INTERVAL 12 DAY),
(4, 'Driton Berisha', 'driton.berisha@example.com', '+383 49 555 666', 'Pejë',      NULL, NULL, 'donor', 'not_required', NOW() - INTERVAL 35 DAY),
(5, 'Elira Hoxha',    'elira.hoxha@example.com',    '+383 43 777 888', 'Gjilan',    NULL, NULL, 'donor', 'not_required', NOW() - INTERVAL 20 DAY);

INSERT INTO ndihmo_users.verifications (id, user_id, document_type, document_number, household_size, monthly_income, social_status, notes, status, admin_note, reviewed_by, reviewed_at, created_at) VALUES
(1, 2, 'leternjoftim', '1234567890', 5, 120.00, 'asistence_sociale', 'Familje me tre fëmijë, bashkëshorti i papunë.', 'approved', 'Dokumentet u verifikuan në zyrën e KKK Prishtinë.', 1, NOW() - INTERVAL 38 DAY, NOW() - INTERVAL 39 DAY),
(2, 3, 'leternjoftim', '9876543210', 4, 0.00, 'i_papune', 'Kam humbur punën para dy muajsh.', 'pending', NULL, NULL, NULL, NOW() - INTERVAL 11 DAY);

INSERT INTO ndihmo_requests.help_requests (id, user_id, requester_name, requester_verified, category_id, title, description, quantity, amount_needed, urgency, city, address, household_size, contact_phone, status, admin_note, reviewed_by, reviewed_at, created_at) VALUES
(1, 2, 'Arta Krasniqi', 1, 2, 'Pako ushqimore për familje me 5 anëtarë', 'Jemi familje me tre fëmijë të vegjël. Kemi nevojë për produkte bazë ushqimore: miell, vaj, oriz, makarona, qumësht dhe ushqim për fëmijë.', '2 pako ushqimore', NULL, 'high', 'Prishtinë', 'Lagjja Kalabria, Prishtinë', 5, '+383 44 111 222', 'approved', 'E verifikuar nga terreni.', 1, NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 7 DAY),
(2, 2, 'Arta Krasniqi', 1, 1, 'Veshje dimërore për tre fëmijë', 'Fëmijët (6, 9 dhe 12 vjeç) kanë nevojë për jakna dimërore, çizme dhe doreza para fillimit të dimrit.', 'Jakna, çizme (nr. 30, 34, 37)', NULL, 'medium', 'Prishtinë', 'Lagjja Kalabria, Prishtinë', 5, '+383 44 111 222', 'in_progress', NULL, 1, NOW() - INTERVAL 14 DAY, NOW() - INTERVAL 15 DAY),
(3, 3, 'Burim Gashi', 0, 3, 'Ndihmë për pagesën e faturës së rrymës', 'Kemi një faturë të papaguar të rrymës dhe rrezikojmë shkyçjen gjatë dimrit. Në shtëpi jetojnë katër persona, përfshirë një prind të sëmurë.', NULL, 180.00, 'high', 'Prizren', 'Rr. Remzi Ademaj, Prizren', 4, '+383 45 333 444', 'pending', NULL, NULL, NULL, NOW() - INTERVAL 2 DAY),
(4, 3, 'Burim Gashi', 0, 4, 'Dru zjarri për ngrohje gjatë dimrit', 'Nuk kemi mjete ngrohjeje për dimër. Na nevojiten rreth 4 metra dru zjarri për ngrohjen e shtëpisë.', '4 metra kub', NULL, 'high', 'Prizren', 'Rr. Remzi Ademaj, Prizren', 4, '+383 45 333 444', 'approved', NULL, 1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 3 DAY),
(5, 2, 'Arta Krasniqi', 1, 4, 'Barna dhe produkte higjienike', 'Nëna ime e moshuar ka nevojë për barna për presionin dhe produkte higjienike për një muaj.', 'Barna + pako higjiene', NULL, 'medium', 'Prishtinë', 'Lagjja Kalabria, Prishtinë', 5, '+383 44 111 222', 'fulfilled', NULL, 1, NOW() - INTERVAL 25 DAY, NOW() - INTERVAL 28 DAY),
(6, 3, 'Burim Gashi', 0, 1, 'Këpucë për fëmijën', 'Djali im ka nevojë për këpucë shkolle numër 35.', 'Një palë këpucë nr. 35', NULL, 'low', 'Prizren', 'Rr. Remzi Ademaj, Prizren', 4, '+383 45 333 444', 'pending', NULL, NULL, NULL, NOW() - INTERVAL 1 DAY);

INSERT INTO ndihmo_requests.request_status_history (request_id, old_status, new_status, note, changed_by, changed_by_role, created_at) VALUES
(1, NULL, 'pending', 'Kërkesa u krijua.', 2, 'requester', NOW() - INTERVAL 7 DAY),
(1, 'pending', 'approved', 'E verifikuar nga terreni.', 1, 'admin', NOW() - INTERVAL 6 DAY),
(2, NULL, 'pending', 'Kërkesa u krijua.', 2, 'requester', NOW() - INTERVAL 15 DAY),
(2, 'pending', 'approved', NULL, 1, 'admin', NOW() - INTERVAL 14 DAY),
(2, 'approved', 'in_progress', 'U regjistrua donacioni i parë.', 4, 'donor', NOW() - INTERVAL 10 DAY),
(3, NULL, 'pending', 'Kërkesa u krijua.', 3, 'requester', NOW() - INTERVAL 2 DAY),
(4, NULL, 'pending', 'Kërkesa u krijua.', 3, 'requester', NOW() - INTERVAL 3 DAY),
(4, 'pending', 'approved', NULL, 1, 'admin', NOW() - INTERVAL 1 DAY),
(5, NULL, 'pending', 'Kërkesa u krijua.', 2, 'requester', NOW() - INTERVAL 28 DAY),
(5, 'pending', 'approved', NULL, 1, 'admin', NOW() - INTERVAL 25 DAY),
(5, 'approved', 'in_progress', 'U regjistrua donacioni i parë.', 4, 'donor', NOW() - INTERVAL 24 DAY),
(5, 'in_progress', 'fulfilled', 'Ndihma u dorëzua me sukses.', 1, 'system', NOW() - INTERVAL 20 DAY),
(6, NULL, 'pending', 'Kërkesa u krijua.', 3, 'requester', NOW() - INTERVAL 1 DAY);

INSERT INTO ndihmo_donations.donations (id, donor_id, donor_name, request_id, request_title, type, amount, items_description, delivery_method, pickup_address, message, status, created_at) VALUES
(1, 4, 'Driton Berisha', 2, 'Veshje dimërore për tre fëmijë', 'material', NULL, '3 jakna dimërore dhe 3 palë çizme', 'dropoff', NULL, 'Shpresoj t''ju shërbejnë sa më mirë!', 'confirmed', NOW() - INTERVAL 10 DAY),
(2, 5, 'Elira Hoxha', 2, 'Veshje dimërore për tre fëmijë', 'financial', 50.00, NULL, NULL, NULL, 'Për doreza dhe kapele.', 'pledged', NOW() - INTERVAL 4 DAY),
(3, 4, 'Driton Berisha', 5, 'Barna dhe produkte higjienike', 'material', NULL, 'Barna sipas recetës dhe pako higjiene', 'pickup', 'Rr. Mbretëresha Teutë, Pejë', NULL, 'distributed', NOW() - INTERVAL 24 DAY);

INSERT INTO ndihmo_donations.donation_status_history (donation_id, old_status, new_status, note, changed_by, changed_by_role, created_at) VALUES
(1, NULL, 'pledged', 'Donacioni u regjistrua.', 4, 'donor', NOW() - INTERVAL 10 DAY),
(1, 'pledged', 'confirmed', 'Donatori u kontaktua.', 1, 'admin', NOW() - INTERVAL 9 DAY),
(2, NULL, 'pledged', 'Donacioni u regjistrua.', 5, 'donor', NOW() - INTERVAL 4 DAY),
(3, NULL, 'pledged', 'Donacioni u regjistrua.', 4, 'donor', NOW() - INTERVAL 24 DAY),
(3, 'pledged', 'received', 'Artikujt u morën nga ekipi.', 1, 'admin', NOW() - INTERVAL 22 DAY),
(3, 'received', 'distributed', 'Ndihma iu dorëzua përfituesit.', 1, 'system', NOW() - INTERVAL 20 DAY);

INSERT INTO ndihmo_distribution.distributions (id, request_id, request_title, beneficiary_name, city, donation_id, status, scheduled_date, delivered_at, location, volunteer_name, volunteer_phone, notes, created_by, created_at) VALUES
(1, 5, 'Barna dhe produkte higjienike', 'Arta Krasniqi', 'Prishtinë', 3, 'delivered', CURDATE() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY, 'Lagjja Kalabria, Prishtinë', 'Ekipi i vullnetarëve Prishtinë', '+383 44 000 111', NULL, 1, NOW() - INTERVAL 22 DAY),
(2, 2, 'Veshje dimërore për tre fëmijë', 'Arta Krasniqi', 'Prishtinë', 1, 'planned', CURDATE() + INTERVAL 3 DAY, NULL, 'Lagjja Kalabria, Prishtinë', 'Ekipi i vullnetarëve Prishtinë', '+383 44 000 111', 'Kontaktoni familjen një ditë më parë.', 1, NOW() - INTERVAL 1 DAY);

INSERT INTO ndihmo_distribution.distribution_logs (distribution_id, status, note, changed_by, created_at) VALUES
(1, 'planned', 'Shpërndarja u planifikua.', 1, NOW() - INTERVAL 22 DAY),
(1, 'in_transit', 'Ekipi u nis drejt adresës.', 1, NOW() - INTERVAL 20 DAY),
(1, 'delivered', 'U dorëzua.', 1, NOW() - INTERVAL 20 DAY),
(2, 'planned', 'Shpërndarja u planifikua.', 1, NOW() - INTERVAL 1 DAY);

INSERT INTO ndihmo_admin.contact_messages (name, email, phone, subject, message) VALUES
('Liridona Morina', 'liridona@example.com', '+383 44 999 000', 'Dua të bëhem vullnetare', 'Përshëndetje, si mund të angazhohem si vullnetare në shpërndarjen e ndihmave në Ferizaj?');
