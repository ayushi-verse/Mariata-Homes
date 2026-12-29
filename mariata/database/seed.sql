-- Mariata Homes – first administrator account.
-- Username: ayushi   Temporary password: Admin@Mariata2026   (change it after first login)
-- The value below is a bcrypt hash produced by PHP password_hash(); the plain password is never stored.
USE mariata;
INSERT INTO USER_ACCOUNT (Username, PasswordHash, Role) VALUES ('ayushi', '$2y$10$ZlYG8B.zME/4KFtnqTL5K.VLCJpfz8.IPDJmGLtFVgcGFldbFtwSm', 'ADMIN');
