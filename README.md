# 7FC - 7alteta Fried Chicken

We built this website for a fried chicken restaurant called 7FC.
Customers can see the menu, order for delivery, dine-in or pickup,
save delivery addresses, track their order and write reviews.
Staff log in to see dashboard statistics, move orders through the
kitchen stages, manage the menu, reservations and tables.

We used XHTML, external CSS, JavaScript, AJAX (JSON and XML), PHP
and MySQL, as required in the CNC111 project at E-JUST.

![7FC welcome page](images/screenshot.png)

## Features

- Menu with categories, search and a hover panel for each dish
- Cart and checkout for delivery, dine-in or pickup
- Saved delivery addresses and delivery fees by area
- Automatic table assignment with a floor plan
- Live order tracking through the kitchen stages
- Guest reviews with star ratings
- Staff login with dashboard, kitchen board, menu manager,
  reservations and tables
- Light and dark mode, works on phones

## Built with

XHTML 1.0, CSS, JavaScript (AJAX with JSON and XML), PHP and
MySQL. No frameworks.

## Authors

320250030 Omar Ahmed Abdellah and 320250056 Mohamed Hany.

Project materials: https://github.com/Omar-OMG7/7FC-Restaurant-Website

## How to run

With XAMPP:

1. Start Apache and MySQL in the XAMPP control panel.
2. Copy this folder into `htdocs` (for example `htdocs/7fc-restaurant`).
3. Optional: open `http://localhost/phpmyadmin`, choose Import, and
   import `database/schema.sql`. This creates the `7fc_restaurant`
   database. Warning: importing deletes any older copy of that
   database, so only do it for a clean install.
4. Open `http://localhost/7fc-restaurant/`.

Without XAMPP, if PHP is installed:

```
php -S localhost:8000
```

then open `http://localhost:8000/`. If MySQL is not running, the
site uses a local SQLite file with the same tables, so it still
works. Tables and seed data are created on the first request.

On a phone: run the server on your laptop, connect the phone to
the same Wi-Fi, and open `http://<laptop-IP>:8000/`.

## Staff login

- Username: `admin`
- Password: `7fc-admin-2026`

## Project structure

```
index.html            the page (XHTML, hash-routed sections)
css/style.css         all styling, light/dark variables, phone layout
js/theme.js           applies the saved theme before the page draws
js/validation.js      client-side regex validation
js/app.js             menu, cart, checkout, tracking, reviews, staff
api.php               one API file, action chosen by ?action=...
                      menu, special (XML), addresses, order, reviews,
                      track, tables, and the staff actions
includes/db.php       database connection, tables, seed data
includes/functions.php validation, zones, stages, JSON helpers
database/schema.sql   MySQL schema and seed data (clean install)
docs/                 project documentation
tests/run_tests.sh    simple API checks
images/               logo, favicons and dish photos
```

## Notes

- Prices, delivery fees and table assignment are decided on the
  server, not in the browser.
- Validation runs in the browser and again on the server, with the
  same rules and messages.
- Dish photos are local files in `images/menu/`. The logo was
  provided by the team.
