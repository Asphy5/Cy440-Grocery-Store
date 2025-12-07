CREATE DATABASE IF NOT EXISTS grocery_store;
USE grocery_store;


CREATE TABLE IF NOT EXISTS employees (
    employee_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pw VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    job_title VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    role ENUM('manager','stocker', 'staff') DEFAULT 'staff'
);

INSERT INTO employees (pw, first_name, last_name, job_title, email, phone, role) 
VALUES
('$2y$10$uwQQ6q1y8AqsXz/moo7jAu8OlYs47kK4vgBz5jj7P0PTmir37cZHa', 'Mann', 'Ageir', 'Store Manager', 'mann.ageir@example.com', '555-0101', 'manager'),
('$2y$10$iyXfZXlAuRjWldlYkBWIeu0urYm/HLEX63tJM5WBa/H8F9Zf7g.wG', 'Cash', 'Year', 'Cashier', 'cash.year@example.com', '555-0102', 'staff'),
('$2y$10$./Hrm79lsaDXUbzE.exYye0QYX6byue8b65EdpoNsIFBQ.OOoeV9e', 'Stoic', 'Heir', 'Stock Associate', 'stoic.heir@example.com', '555-0103', 'stocker'),
('$2y$10$bTbolp45y2jBsmmvRnugpe0Y1SHdRPC2jE3/6sItuVNGYd1C2.kKa', 'John', 'Smith', 'Cashier', 'john.smith@example.com', '555-3619', 'staff'),
('$2y$10$q6iaxK2qz65YUHMS1WUGs.ZGI3EaVF4GanRVgHyzmN4q/ciMarytO', 'Josh', 'Jacobs', 'Stock Associate', 'josh.jacobs@example.com', '555-3579', 'stocker'),
('$2y$10$097QIefvz0JU7w/pcD9DbOYYRYiT/KKGVMbhbYwmPD6cPYnC.dnTa', 'Ryan', 'Fitzgerald', 'Cashier', 'ryan.fitzgerald@example.com', '555-1234', 'staff'),
('$2y$10$6e9uhgZAEIDdURV6eofU/.4KBQCCIogdPaozm0O7aZwNFYzwkfviu', 'Willy', 'Wonka', 'Stock Associate', 'will.wonka@example.com', '555-4321', 'stocker'),
('$2y$10$k0n38XPhPQAT.qqvDBXjQO00pBk6.1uip9mXpssYLFR5KWr1aRKFS', 'Jane', 'Doe', 'Cashier', 'jane.doe@example.com', '555-4444', 'staff'),
('$2y$10$bXQ4aGmpBGIWVwqnAqLS2.8rJleCPFvaj0OP0.4/DZseabmFDCn0C', 'Eric', 'Hoffman', 'Cashier', 'eric.hoffman@example.com', '555-3333', 'staff'),
('$2y$10$Dx4ai2zI/8fnDeIMQwwK1OMi7VITo7miynIw4QdpeR9aZupaOy2KG', 'Larry', 'Cucumber', 'Cashier', 'larry.cucumber@example.com', '555-2222', 'staff'),
('$2y$10$CVp0IYj0FXR.Jk0udmKrJOL3f5kUZbIXTAnaVc70IxulFjCos/ddy', 'Walter', 'White', 'Stock Associate', 'walter.hartwell@example.com', '842-5662', 'stocker');

CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS items (
    item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED,
    item_name VARCHAR(150) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description VARCHAR(255),
    
    CONSTRAINT fk_items_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE SET NULL -- if category removed, item is still valid
);

CREATE TABLE IF NOT EXISTS inventory (
    inventory_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 0,
    last_restock_date DATE,
    
    CONSTRAINT fk_inventory_item
        FOREIGN KEY (item_id) REFERENCES items(item_id)
        ON DELETE CASCADE
);

INSERT INTO categories (category_name)
VALUES 
('Produce'),
('Bakery'),
('Dairy'),
('Meat'),
('Drinks');

INSERT INTO items (category_id, item_name, price, description)
VALUES
(1, 'Bananas (1 lb)', 0.59, 'Fresh yellow bananas'),
(1, 'Apples (1 lb)', 1.49, 'Red delicious apples'),
(2, 'Whole Wheat Bread', 2.99, 'Freshly baked daily'),
(3, '2% Milk (1 gallon)', 3.49, 'Dairy milk'),
(4, 'Chicken Breast (1 lb)', 5.99, 'Boneless, skinless'),
(5, 'Orange Juice (1 liter)', 3.29, 'No pulp'),
(1, 'Cherries (1 lb)', 2.00, 'Maraschino Cherries'),
(2, 'Banana Bread', 4.99, 'Freshly baked daily');

INSERT INTO inventory (item_id, quantity, last_restock_date)
VALUES
(1, 120, '2024-10-01'),
(2, 85, '2024-10-03'),
(3, 40, '2024-10-06'),
(4, 30, '2024-10-02'),
(5, 200, '2024-10-07'),
(6, 150, '2024-10-05'),
(7, 75, '2024-10-04'),
(8, 25, '2024-10-08');
