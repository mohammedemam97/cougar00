-- COUGAR v41 - Product Editor role update for an EXISTING database.
-- Moustafa87 will be able to ADD and EDIT products only.
-- Full admin Emam97 keeps access to Dashboard, Orders, Products and Settings.

ALTER TABLE admins
  ADD COLUMN role ENUM('admin','product_editor') NOT NULL DEFAULT 'admin' AFTER password_hash;

UPDATE admins SET role='admin' WHERE username='Emam97';
UPDATE admins SET role='product_editor' WHERE username='Moustafa87';
