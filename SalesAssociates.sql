-- Sales associate info for the admin page (Maintain sales associates use case)
-- Sales associates log in through LoginPage.php using the users table,
-- so the extra associate info (name, address, commission) is added to that same table.

-- The users table already exists (username, password), so just add the new columns:
ALTER TABLE users
    ADD name VARCHAR(50) NOT NULL DEFAULT '',
    ADD address VARCHAR(100) NOT NULL DEFAULT '',
    ADD commission DECIMAL(10,2) NOT NULL DEFAULT 0.00;

-- Only if you are setting up a brand new database (no users table yet), use this instead:
-- CREATE TABLE users (
--     username VARCHAR(20) PRIMARY KEY,
--     password VARCHAR(50) NOT NULL,
--     name VARCHAR(50) NOT NULL DEFAULT '',
--     address VARCHAR(100) NOT NULL DEFAULT '',
--     commission DECIMAL(10,2) NOT NULL DEFAULT 0.00
-- );

-- Sample associates
INSERT INTO users (username, password, name, address, commission) VALUES
('mbeth', 'pass123', 'Mary Beth', '123 Main St, DeKalb, IL', 6193.58),
('jdoe', 'pass123', 'John Doe', '456 Oak Ave, Sycamore, IL', 1239.40);
