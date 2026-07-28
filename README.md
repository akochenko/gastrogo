# GastroGo

A full-stack food delivery web application built with PHP, MySQL, and vanilla HTML/CSS — user accounts, restaurant browsing, cart, checkout, and order history.

## Overview

GastroGo lets a customer register and verify an email address, browse restaurants and their categorised menus, build a cart, save delivery addresses, place an order, and review past orders. It was built from scratch without a framework, so the routing, session handling, and data access layers are all hand-rolled against PDO.

The interesting parts are on the backend: a self-referencing category tree for the menu hierarchy, a normalised relational schema across ten tables, and an authentication flow with email verification and password reset.

## Tech stack

PHP 8 · MySQL · PDO · PHPMailer · HTML/CSS · Apache (MAMP)

## Features

- **Authentication** — registration with email verification, login, password reset by emailed token, and account settings
- **Password storage** — hashed with `password_hash()` / `PASSWORD_DEFAULT` (bcrypt); no plaintext passwords are stored
- **SQL injection defence** — all queries go through PDO prepared statements with `ATTR_EMULATE_PREPARES => false`, so parameters are bound server-side rather than string-interpolated
- **Menu categorisation** — self-referencing `categories` table supporting nested categories (Drinks → Coffee, Food → Mains/Salads/Desserts)
- **Ordering** — cart, checkout, saved addresses, tipping, expected delivery time, and order history
- **Reviews** — per-restaurant ratings tied to a completed order

## Database schema

Ten tables: `users`, `addresses`, `payment_methods`, `restaurants`, `categories`, `menu_items`, `orders`, `order_items`, `reviews`. Foreign keys are enforced throughout, and soft deletion (`deleted` flag) is used for addresses and payment methods so historical orders keep referential integrity.

## Running it locally

1. Install [MAMP](https://www.mamp.info/) and set Apache to port 8888, MySQL to 8889.
2. Create a database called `gastrogo` in phpMyAdmin and import `gastrogo_db.sql`.
3. Copy the config template and fill in your own values:
   ```bash
   cp config.example.php config.php
   ```
4. Install dependencies:
   ```bash
   composer install
   ```
5. Place the project in your MAMP `htdocs` directory and open
   `http://localhost:8888/GastroGo/login.php`

## Known limitations

Card details are currently persisted to the `payment_methods` table in plaintext. This was a coursework simplification standing in for a real payment processor, and it is not safe for production use — storing a CVV is prohibited under PCI DSS in any form. A production version would delegate card handling entirely to a payment provider (Stripe, Adyen) and store only a returned token. Reworking this is the next planned change.
