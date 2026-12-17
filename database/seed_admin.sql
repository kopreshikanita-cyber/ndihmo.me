INSERT INTO ndihmo_auth.accounts (id, email, password_hash, role, status) VALUES
(1, 'admin@ndihmo.me', '$2y$10$LZ4Mt0HJYFBTUSplYeENwOz2tGwAGoplSylRo4goqL.RZ3bwDDFbe', 'admin', 'active');

INSERT INTO ndihmo_users.users (id, full_name, email, phone, city, address, role, verification_status) VALUES
(1, 'Administratori KKK', 'admin@ndihmo.me', '+383 38 000 000', 'Prishtinë', 'Rr. Ilaz Agushi, Prishtinë', 'admin', 'not_required');
