CREATE DATABASE IF NOT EXISTS gastrogo;
USE gastrogo;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    email VARCHAR(255),
    phone_number VARCHAR(20),
    password VARCHAR(255)
);

CREATE TABLE addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    street VARCHAR(255),
    city VARCHAR(255),
    postal_code VARCHAR(20),
    country VARCHAR(255),
    floor VARCHAR(10),
    doorbell VARCHAR(50),
    additional_details TEXT,
    deleted BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    card_type VARCHAR(50),
    card_number VARCHAR(20),
    expiration_date DATE,
    cvv VARCHAR(10),
    deleted BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE restaurants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255),
    description TEXT,
    address VARCHAR(255),
    rating FLOAT,
    image_path VARCHAR(255),
    order_queue TEXT DEFAULT ''
);

INSERT INTO restaurants (id, name, description, address, rating, image_path, order_queue) VALUES
(1, 'The Gourmet Kitchen', 'Simple and delicious classics.', 'Omonia Square, Athens, Greece', 4.5, 'gourmet_kitchen_logo.png', ''),
(2, 'Burger Palace', 'Best burgers in the city, made with 100% organic meat.', 'Monastiraki Plaza, Athens, Greece', 4.2, 'burger_palace_logo.png', '');


CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255),
    parent_id INT NULL,
    FOREIGN KEY (parent_id) REFERENCES categories(id)
);

INSERT INTO categories (id, name, parent_id) VALUES
(1, 'Drinks', NULL),
(2, 'Food', NULL),
(3, 'Coffee', 1),
(4, 'Salads', 2),
(5, 'Mains', 2),
(6, 'Desserts', 2);

CREATE TABLE menu_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_id INT,
    name VARCHAR(255),
    description TEXT,
    price DECIMAL(10,2),
    category_id INT,
    image_path VARCHAR(255),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

INSERT INTO menu_items (id, restaurant_id, name, description, price, category_id, image_path) VALUES
(1, 1, 'Espresso', 'A concentrated shot of coffee.', 2.50, 3, 'espresso.png'),
(2, 1, 'Cappuccino', 'Espresso, steamed milk and foam.', 3.00, 3, 'cappuccino.png'),
(3, 1, 'Water', 'Still or sparkling.', 1.00, 1, 'water.png'),
(4, 1, 'Pizza Margherita', 'Tomatoes, mozzarella, fresh basil leaves.', 8.00, 5, 'margherita.png'),
(5, 2, 'Latte', 'Espresso with steamed milk.', 3.50, 3, 'latte.png'),
(6, 2, 'Americano', 'Espresso diluted with hot water.', 2.50, 3, 'americano.png'),
(7, 2, 'Orange Juice', 'Freshly squeezed.', 3.00, 1, 'orange_juice.png'),
(8, 2, 'Spaghetti Carbonara', 'Creamy pasta with cheese and cured pork.', 10.00, 5, 'carbonara.png'),
(9, 2, 'Caesar Salad', 'Classic Caesar salad with fresh lettuce and dressing.', 5.00, 4, 'caesar_salad.png'),
(10, 2, 'Chocolate Soufflé', 'A French lava cake dessert.', 6.00, 6, 'chocolate_souffle.png'),
(11, 2, 'Chicken Strips', '8 crispy chicken strips with ketchup.', 7.00, 5, 'chicken_strips.png'),
(12, 2, 'Beef Burger', 'Juicy beef burger with lettuce, tomato, and cheese.', 8.50, 5, 'beef_burger.png'),
(13, 2, 'Chicken Burger', 'Grilled chicken burger with onion, tomato, cheese.', 8.00, 5, 'chicken_burger.png'),
(14, 2, 'Strawberry Cheesecake', 'Ancient Greek delight, cookie base and strawberry.', 5.50, 6, 'strawberry_cheesecake.png');


CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    restaurant_id INT,
    address_id INT,
    payment_method_id INT,
    total_price DECIMAL(10,2),
    status VARCHAR(50),
    placed_at DATETIME,
    expected_delivery_time DATETIME,
    tip_amount DECIMAL(10,2),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (address_id) REFERENCES addresses(id),
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
);

CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    menu_item_id INT,
    quantity INT,
    price DECIMAL(10,2),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    restaurant_id INT,
    order_id INT,
    rating INT,
    comment TEXT,
    created_at DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (order_id) REFERENCES orders(id)
);




