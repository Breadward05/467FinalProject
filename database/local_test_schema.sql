-- Optional local-only schema and sample data for testing this branch.
-- Create/select a database before running this file, then run 001_convert_quote_to_po.sql.

DROP TABLE IF EXISTS EmailOutbox;
DROP TABLE IF EXISTS PurchaseOrderLineItems;
DROP TABLE IF EXISTS PurchaseOrders;
DROP TABLE IF EXISTS LineItems;
DROP TABLE IF EXISTS Quotes;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    username VARCHAR(100) PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(50) NOT NULL DEFAULT '',
    address VARCHAR(100) NOT NULL DEFAULT '',
    commission DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    role ENUM('sales_associate', 'hq_quote_reviewer', 'hq_order_clerk', 'administrator')
        NOT NULL DEFAULT 'sales_associate'
);

CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    street VARCHAR(255) NOT NULL,
    contact VARCHAR(255) NOT NULL
);

CREATE TABLE Quotes (
    quote_id INT PRIMARY KEY AUTO_INCREMENT,
    quote_status SET('finalized', 'sanctioned', 'ordered') NULL,
    creation_date DATE NOT NULL,
    sales_person VARCHAR(100) NOT NULL,
    customer_id INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    contact VARCHAR(255) NOT NULL,
    secret_notes VARCHAR(500) NULL,
    commission DECIMAL(10,2) NOT NULL DEFAULT 0.00
);

CREATE TABLE LineItems (
    line_item_id INT PRIMARY KEY AUTO_INCREMENT,
    quote_id INT NOT NULL,
    description VARCHAR(300) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_line_item_quote
        FOREIGN KEY (quote_id) REFERENCES Quotes(quote_id)
);

INSERT INTO users (username, password, name, address, commission, role) VALUES
    ('clerk1', '$2y$12$G0xdqgRo2y04AuUHqZs6reniLo7A4ZUozDhpFQKVxIU2VA5vIBlhK',
        'Order Clerk', 'HQ', 0.00, 'hq_order_clerk'),
    ('sales1', '$2y$12$G0xdqgRo2y04AuUHqZs6reniLo7A4ZUozDhpFQKVxIU2VA5vIBlhK',
        'Sales One', 'DeKalb', 0.00, 'sales_associate'),
    ('reviewer1', '$2y$12$G0xdqgRo2y04AuUHqZs6reniLo7A4ZUozDhpFQKVxIU2VA5vIBlhK',
        'Quote Reviewer', 'HQ', 0.00, 'hq_quote_reviewer');

INSERT INTO customers (name, city, street, contact) VALUES
    ('Example Customer', 'DeKalb', '123 Example Street', 'customer@example.com');

INSERT INTO Quotes
    (quote_status, creation_date, sales_person, customer_id, price, contact,
        secret_notes, commission)
VALUES
    ('sanctioned', CURRENT_DATE(), 'sales1', 1, 125.00,
        'customer@example.com', 'Internal note - do not email.', 0.00),
    ('ordered', CURRENT_DATE(), 'sales1', 1, 10.00,
        'draft@example.com', 'Team draft-status sample', 0.00);

INSERT INTO LineItems (quote_id, description, cost) VALUES
    (1, 'Example item', 100.00),
    (1, 'Setup', 25.00),
    (2, 'Draft item', 10.00);
