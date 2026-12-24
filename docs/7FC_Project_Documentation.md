# 7FC Restaurant Web Application — Project Documentation

**E-JUST University — Computer Science and Information Technology Programs**
**Subject: Network and Web Programming (CNC111) — Project Phase I & Phase II**
**Project Name: 7FC Restaurant Web Application (7FC — 7alteta Fried Chicken)**

> This markdown file is the editable source of `7FC_Project_Documentation.pdf`.
> After editing, regenerate the PDF with `php docs/generate_pdf.php`
> (cover-sheet team details are in the `buildCover()` function of that script).

## Cover Sheet (official CNC111 format)

**Team Information** *(typed, not handwritten, except for the attendance signature)*

| ID | Ordered by ID — Full Name | Attendance Signature [Handwritten] | Final Grade |
|----|---------------------------|------------------------------------|-------------|
| 320250030 | Omar Ahmed Abdellah | | |
| 320250056 | Mohamed Hany | | |

Submission instructions (from the official cover sheet): print one copy of this
cover sheet and attach it to a printed copy of the project documentation. Submit
a CD including soft copies of all documents and the project implementation, OR add
the QR code linked to the materials uploaded to GitHub. Write all names in
English, make sure student IDs are correct, and attend the discussion on time in
your lab session (discussions are scheduled in the last week of the fall
semester, in lab time).

**QR code (on the printed cover sheet) links to the project materials on GitHub: https://github.com/Omar-OMG7/7FC-Restaurant-Website**

**Teaching Assistant's Signature:** ______________________________

---

## Table of Contents

1. Introduction
2. Stakeholders
3. Functional Requirements
4. Non-Functional Requirements
5. System Architecture
6. UML Diagrams (6.1 Use Case, 6.2 Class, 6.3 Sequence — Placing an Order)
7. Database Design (ERD and Schema)
8. Validation Design
9. AJAX Design: JSON and XML
10. Interface Design
11. Conclusion
- References

---

## 1. Introduction

7FC (7alteta Fried Chicken) is a web application for a fried-chicken restaurant,
developed for the Network and Web Programming course (CNC111) at E-JUST
University. The system lets customers order online instead of only by phone, and book tables
without paper records. There are two kinds of users: customers, who browse the
menu (hovering a dish reveals its story and ingredients), place delivery,
dine-in or pickup orders through step-by-step checkout pages (with saved
delivery addresses, automatic table assignment and a live order tracker),
and leave 0–5 star reviews; and staff members, who log in through the
"Staff Member?" entry to run the Kitchen Display board, the Menu Manager,
reservations, tables and review moderation. The 7alteta logo appears in the header, hero and footer and as the
browser-tab favicon (transparent, no white ring), every dish is shown with
its own different food photo, and there is a dark/light mode toggle. The choice is saved, and by
default it follows the device setting.

We built the project with the technologies required in the course:
well-formed XHTML for content, an external CSS stylesheet for presentation,
separate modular JavaScript files for behaviour, client-side and server-side
validation with regular expressions, AJAX data interchange in both JSON and
XML, PHP on the server side, and a MySQL database of related tables accessed
through PDO prepared statements. This document describes the requirements,
design (including UML diagrams), database, validation and AJAX design,
and interface design.

## 2. Stakeholders

| Stakeholder | Interest in the system |
|---|---|
| Customers | Browse the photo menu (hover for story/ingredients) and Today's Special, order for delivery, dine-in or pickup, save delivery addresses, get a table auto-assigned, track the order live, leave 0–5 star reviews, and receive clear confirmations and validation messages. |
| Delivery drivers | See where each delivery order goes (area, street, building, floor, apartment, landmark, phone) and when it is ready to leave. |
| Restaurant staff (cashiers, kitchen, floor staff) | See new orders on the Kitchen Display board and advance them through the kitchen stages, see reservations, keep menu prices/availability/special and table status up to date, and moderate reviews. |
| Restaurant manager / owner | Accurate revenue and order statistics, a menu that can be changed without editing code, and data that cannot be tampered with from the browser. |
| Course teaching team (CNC111) | A project that uses XHTML, CSS, JavaScript, validation, AJAX (JSON/XML), PHP and a database, with organised code and documentation for the lab discussion. |
| Development team | Code that is easy to understand and change: HTML, CSS and JavaScript in separate files, grouped folders and comments. |

## 3. Functional Requirements

| ID | Requirement |
|---|---|
| FR1 | The welcome screen and top nav (white in light mode, charcoal-maroon in dark mode) (Menu, Reviews, Track Order, Cart count, "Staff Member?" button) lead to hash-routed pages (#menu, #reviews, #track, …) so the Back button and refresh still work; hero actions: Explore Menu & Order and See Guest Reviews. |
| FR2 | Customers can view the menu filtered by category (Fried Chicken, Burgers, Sides, Drinks) and search it; hovering/focusing a dish enlarges its photo and opens a 250px panel beside it with its story, "Made from: ingredients" and "Click to add to cart" (opens to the right or left; shown under the card on small screens). Clicking the card or its Add button adds it; sold-out dishes show SOLD OUT and cannot be added. |
| FR3 | Customers can view Today's Special (chosen by staff, only one at a time) with photo/story/ingredients/price and an Add Special button, loaded as XML. |
| FR4 | Customers can add items to a cart drawer with an quantity buttons (minus becomes delete at quantity 1), small confirmation messages, subtotal and Proceed to Checkout. |
| FR5 | Checkout shows an order summary with Delivery/Dine-In/Pickup choice cards, then the chosen form, then a confirmation panel (order number, assigned table for dine-in, total). Totals and fees are computed server-side. |
| FR5a | Delivery areas and fees: Borg El Arab EGP 20, New Borg El Arab 25, King Mariout 35, Amreya 40, Agami 50, Alexandria (city) 60; the fee is looked up server-side from the zone, never trusted from the browser. |
| FR5b | Customers can save delivery addresses (label Home/Work/Other, area, street, building, floor, apartment, landmark) against their phone number; at checkout the saved addresses for the entered phone are listed as chips and clicking one auto-fills the form. |
| FR6 | Dine-in checkout asks name, number of chairs, date and time, shows a live preview of the auto-assigned table and the visual floor plan T01–T08 highlighting it. The same best-fit rule runs in the browser for the preview and on the server at order creation: smallest free table that fits, two tables combined for large groups, and a clear message when nothing fits; assigned tables are marked reserved. |
| FR7 | Staff can see the reservations list (dine-in orders with guests, date, time and assigned table) in the staff portal. |
| FR8 | Staff log in via "Staff Member?" with a username and password (hashed, session-based, no PIN) before accessing any staff function. |
| FR9 | Staff can view dashboard statistics: orders today, revenue today, pending orders and average rating. |
| FR10 | Staff run the Kitchen Board: order cards with items, type and table, one "Next Stage" button per order through New → Frying → Packing → Ready → Served (delivery: Ready → Out for Delivery → Served); the server works out the next stage from the order type. |
| FR11 | Staff can see reservations and change table status (available/reserved/occupied) in the Tables tab, reflected on the customer floor plan and in auto assignment. |
| FR12 | Staff use the Menu Manager: inline price editing, Available/Sold Out toggle, Make Special button (only one special), and add/edit/delete with name, category, price, photo, description, story and ingredients (items in past orders are hidden, not deleted). |
| FR13 | Staff can change table status, reflected immediately on the customer floor plan and in auto assignment. |
| FR14 | Customers can read guest reviews with star rendering and average rating, and submit their own with a 0–5 star picker (0 allowed), name and optional comment; seeded with Ahmed H. (5) and Salma M. (4). |
| FR15 | Customers can track an order live by order ID + phone (or from the confirmation page), seeing kitchen-stage progress refreshed automatically every 8 seconds without a page reload; a wrong phone is rejected. |
| FR16 | Staff can delete a guest review for moderation (authenticated). |

## 4. Non-Functional Requirements

| ID | Category | Requirement and how it is met |
|---|---|---|
| NFR1 | Usability | Friendly inline validation messages under each field; toast confirmations; hash-routed pages with a cart drawer and step-by-step checkout; labelled controls, visible focus states and keyboard-reachable hover panels. |
| NFR2 | Responsiveness + theming | Dark/light mode via CSS variables and a header toggle (saved choice wins, else prefers-color-scheme; set before first render by js/theme.js).  Fluid grids plus CSS media queries; flood panels become static blocks on touch/narrow screens, no horizontal scroll, reduced-motion support; the layout adapts from desktop to mobile. |
| NFR3 | Cross-browser | Standard XHTML/CSS/JavaScript with no framework or CDN dependency, so the site works offline and in any modern browser. |
| NFR4 | Security | PDO prepared statements (SQL injection), output escaped in JavaScript before it is inserted into the page (XSS), password_hash/password_verify, PHP sessions for staff, server-side re-validation and server-side price calculation. Known limitation: saved addresses are keyed by phone number without a customer account (coursework scope), so anyone who knows a number could list its saved addresses; a production system would add customer accounts. |
| NFR5 | Reliability | Order + line items inserted in one database transaction; the tables and seed data are created automatically if they do not exist; JSON error responses with correct HTTP status codes. |
| NFR6 | Maintainability | Separation of concerns (XHTML/CSS/JS), folders grouped by responsibility, commented and consistently named files, shared validation rules mirrored on client and server. |
| NFR7 | Portability | Runs on XAMPP (Apache + MySQL) as documented for the course, or with `php -S localhost:8000`; on a phone over the same Wi-Fi using the laptop address; anywhere PHP runs via the automatic SQLite fallback with identical tables. Staff login: admin / 7fc-admin-2026 (hashed in the database). |
| NFR8 | Performance | AJAX updates only the needed part of the page; small JSON/XML payloads; indexed primary/foreign keys. |

## 5. System Architecture

The application follows a layered architecture with a clear separation of
concerns. `index.html` contains only XHTML content; `css/style.css` contains all
presentation; `js/theme.js` (dark/light mode), `js/validation.js` and `js/app.js` contain all behaviour. The
browser communicates with one PHP file, `api.php`, using AJAX: the action is
chosen by `?action=...`, JSON for the menu, orders, tracker, reviews,
addresses, tables and staff actions, and XML for Today's Special. Pages
switch SPA-style with hash routing in `js/app.js`. `api.php` shares database
access from `includes/db.php` and validation, delivery zones and kitchen
stages from `includes/functions.php`, and persists data in MySQL (primary,
for XAMPP) with an automatic SQLite fallback using identical tables.

```text
Presentation Layer (Browser)   index.html (XHTML 1.0 Strict) · css/style.css
            |
Behaviour Layer (Browser)      js/theme.js (dark/light) · js/app.js (hash router, flood menu, tracker) · js/validation.js
            |
AJAX Layer                     JSON via fetch · XML via DOMParser
            |
Server Layer (PHP)             api.php (?action=...) · includes/ (db.php, functions.php)
            |
Data Layer                     MySQL 7fc_restaurant · SQLite fallback
```
*Figure 1 — Layered system architecture (drawn in the PDF).*

Project organisation (grouped by responsibility, as delivered): `index.html`
and `api.php` at the root; `images/` for the logo, favicons, hero and
per-dish photos; `css/` for the stylesheet; `js/` for behaviour and
validation; `includes/` for shared PHP code (`db.php` database connection
and seed data, `functions.php` validation, delivery zones and kitchen
stages); `database/` for the MySQL schema; `docs/` for this documentation;
`README.md` explains how to run the project and lists every file.

## 6. UML Diagrams

Three UML views describe the system: the use case diagram (what each actor can
do), the class diagram (the domain model that becomes the database tables), and
a sequence diagram for the most important flow, placing an order. All three are
drawn as vector diagrams in the PDF (Figures 2–4); their content is summarised
here.

### 6.1 Use Case Diagram

Actors: **Customer** and **Staff Member**, inside the system boundary
"7FC Restaurant Web Application".

- Customer use cases: Browse menu / hover flood panel; View Today's Special;
  Place order (delivery / dine-in / pickup checkout); Auto table assignment;
  Track order live; Write a review.
- Staff use cases: Log in (staff); Kitchen Display stages; Menu Manager
  (price / sold-out / special); View reservations; Change table status;
  Moderate reviews.
- Shared included use case: Validate input (client + server) — included by
  checkout, reservation, review and login.

### 6.2 Class Diagram

Classes (attributes abbreviated): `User` (id, username, passwordHash;
login/logout), `MenuItem` (id, name, category, price, story, ingredients,
isSpicy, isPopular, isSpecial, available, hidden, image;
create/update/toggleSoldOut/makeSpecial), `RestaurantTable` (id, name
T01–T08, seats, zone, status; changeStatus/isAvailable), `Order` (id,
customerName, phone, orderType, address, area, guests, reservationDate,
reservationTime, tableName, subtotal, deliveryFee, total, status kitchen
stage, createdAt; place/advanceStatus), `CustomerAddress`
(id, phone, label, area, street, building, floor, apartment,
landmark, notes; save/list), `OrderItem` (id, quantity, unitPrice;
lineTotal), `Review` (id, customerName, stars 0–5, comment,
createdAt; submit/delete). Dine-in orders double as reservations, so there
is no separate Reservation class.

Associations: Order 1 — 1..* OrderItem; OrderItem * — 1 MenuItem;
Order * — 1 RestaurantTable (optional, dine-in; a second table may be
combined for large groups, recorded in the table_name label).

### 6.3 Sequence Diagram — Placing an Order

1. Customer submits checkout in the browser.
2. Browser validates name/phone (and the delivery address, for delivery
   orders) with JavaScript regular expressions.
3. Browser sends `POST api.php?action=order` (JSON).
4. PHP re-validates server-side with the same regex rules.
5. PHP reads the menu prices from the database with a prepared statement.
6. Database returns the prices.
7. PHP computes the subtotal server-side, adds the delivery fee from the
   server-side zone table (`delivery_zones()` in `includes/functions.php`)
   and, for dine-in, runs the same auto table assignment as the preview.
8. PHP inserts the order and its order_items in one transaction and marks
   the assigned table(s) reserved.
9. Database returns the new order ID.
10. PHP responds `JSON {ok, order_id, subtotal, delivery_fee, total, table,
    message}`.
11. Browser shows the confirmation panel with the order number, table and
    total.

## 7. Database Design (ERD and Schema)

The MySQL database `7fc_restaurant` (`database/schema.sql`, importable through
phpMyAdmin) contains seven normalised, related tables. Importing the schema
is a clean install only (it drops any existing copy); if the import is
skipped, `includes/db.php` creates the same tables and seed data
automatically on the first request. Foreign keys enforce the
relationships shown in the ERD (Figure 5 in the PDF); `order_items` is a
separate table (not a JSON blob) so order history stays queryable and price
snapshots are preserved. The same schema is created automatically in SQLite
when MySQL is unavailable, so the application runs anywhere.

| Table | Fields (type, key) | Purpose |
|---|---|---|
| users | id INT PK; username VARCHAR(50) UNIQUE; password_hash VARCHAR(255) | Staff accounts; passwords hashed with password_hash. |
| menu_items | id INT PK; name VARCHAR(100); category VARCHAR(30); price DECIMAL(10,2); description, story, ingredients TEXT; is_spicy, is_popular, is_special, available, hidden TINYINT; image VARCHAR(255) | Dishes in Fried Chicken/Burgers/Sides/Drinks with EGP prices, hover story/ingredients, only one dish has is_special, sold-out + hidden flags and a photo in images/menu/. 21 seeded items. |
| customer_addresses | id INT PK; phone VARCHAR(20); label VARCHAR(20); area VARCHAR(60); street VARCHAR(120); building VARCHAR(40); floor, apartment VARCHAR(20) NULL; landmark VARCHAR(120) NULL; notes TEXT NULL | Saved delivery addresses keyed by phone; area is a delivery zone (fee table in includes/functions.php). |
| restaurant_tables | id INT PK; name VARCHAR(10) UNIQUE (T01–T08); seats INT; zone VARCHAR(30); status VARCHAR(20) | Floor-plan tables with seat counts, zones and available/reserved/occupied status. |
| orders | id INT PK; customer_name VARCHAR(60); phone VARCHAR(20); order_type VARCHAR(20); address TEXT NULL; area VARCHAR(60) NULL; guests INT NULL; reservation_date VARCHAR(10) NULL; reservation_time VARCHAR(5) NULL; table_id INT FK NULL; table_name VARCHAR(30) NULL; subtotal, delivery_fee, total DECIMAL(10,2); status VARCHAR(20) kitchen stage; created_at TIMESTAMP | One row per checkout (dine_in/pickup/delivery); total = subtotal + server fee; dine-in records guests/date/time and the auto-assigned table(s) label; delivery address stored as text. |
| order_items | id INT PK; order_id INT FK; menu_item_id INT FK; quantity INT; unit_price DECIMAL(10,2) | Normalised order lines with quantity and unit-price snapshot. |
| reviews | id INT PK; customer_name VARCHAR(60); stars INT; comment TEXT; created_at DATETIME | Guest reviews, stars a whole number 0–5; seeded Ahmed H. (5) and Salma M. (4); staff can delete. |

Relationships: orders 1—N order_items; menu_items 1—N order_items;
restaurant_tables 1—N orders (optional, dine-in; a second combined table is
recorded in the table_name label). Saved addresses are looked up by phone
number.

## 8. Validation Design

Every user input is validated twice with the same regular-expression rules:
first in the browser (`js/validation.js`) for immediate, friendly feedback
under each field, and again on the server (`check()` / `must_pass()` in
`includes/functions.php`) because client-side checks can be bypassed. The
rules are one table on each side with identical regexes and messages.
Server failures return a JSON error with the same friendly message.

| Field | Regular expression / rule | Friendly message (example) |
|---|---|---|
| Name | `/^[A-Za-z][A-Za-z .'-]{1,59}$/` | Please enter your name using letters only. |
| Egyptian mobile | `/^(?:\+20\|0)?1[0125][0-9]{8}$/` | Please enter a valid Egyptian mobile number, e.g. 01012345678. |
| Street | `/^.{3,120}$/` | Please enter your street. |
| Building | `/^.{1,40}$/` | Please enter your building. |
| Guests | `/^[1-9][0-9]?$/` + at most 12 | Guests must be a number from 1 to 12. |
| Date | `/^\d{4}-\d{2}-\d{2}$/` + today or later | Please choose today or a later date. |
| Time | `/^([01]\d\|2[0-3]):[0-5]\d$/` | Please choose a valid time. |
| Stars | `/^[0-5]$/` (0 allowed) | Please choose from 0 to 5 stars. |
| Order number | `/^[1-9][0-9]*$/` (browser) | Please enter your order number. |
| Quantity | whole number 1–20 (server) | Quantity must be from 1 to 20. |
| Menu price | greater than 0, at most 5000 (server) | Price must be more than 0. |
| Order type | one of delivery, dine_in, pickup (server) | Please choose delivery, dine-in or pickup. |
| Delivery area | one of the six served zones (server fee table) | Please choose your delivery area. |
| Table status | available, reserved or occupied (server) | Unknown table status. |
| No table fits | no free table or pair seats the group (server) | Sorry, no table fits your group right now. Please call the hotline. |

## 9. AJAX Design: JSON and XML

The page does not reload after the first load. JavaScript `fetch()` calls
exchange JSON with `api.php` (serialised with `JSON.stringify`, parsed
with `response.json()`), while Today's Special is delivered as an XML document
from `api.php?action=special` and parsed with `DOMParser` — demonstrating
both data-interchange formats required by the course. Errors are JSON
objects `{ok: false, message}` with the same friendly wording as the
browser validation.

| Action (`api.php?action=...`) | Format | Purpose |
|---|---|---|
| menu | JSON | Menu items (not hidden) with story/ingredients, plus delivery zones and fees. |
| special | XML | Today's Special (staff-flagged is_special, story/ingredients), parsed with DOMParser. |
| tables | JSON | Floor-plan tables T01–T08 with seats, zone, status. |
| addresses&phone= | JSON | Saved addresses for that phone number. |
| order (POST) | JSON | Checkout (delivery/dine-in/pickup): validates, prices + fee server-side, auto-assigns dine-in table(s), saves address if asked, returns order number and total. |
| track&id=&phone= | JSON | Order status and kitchen-stage list; wrong phone returns not found. |
| reviews (GET/POST) | JSON | Review list + average; submit a 0–5 star review (validated). |
| login / logout (POST) | JSON | Staff session login (password_verify) and logout. |
| dashboard | JSON | Staff only: statistics, orders with items, reservations, tables, reviews. |
| advance (POST) | JSON | Staff only: move an order to the next kitchen stage. |
| dish (POST) | JSON | Staff only: save price/availability, Make Special, or add/edit a dish. |
| dish_delete (POST) | JSON | Staff only: hide a dish (old orders keep history); special is re-assigned if needed. |
| table_status (POST) | JSON | Staff only: change table status (floor-plan colour). |
| delete_review (POST) | JSON | Staff only: delete a review (moderation). |

## 10. Interface Design

The interface offers dark and light modes (CSS variables; header toggle
persisted in localStorage, defaulting to the OS preference, applied before
first render by the external js/theme.js): light is clean white/red/gold,
dark is deep charcoal-maroon with warm cream text; we checked that the text is readable in both themes on all pages. The header shows the
logo plus one name (7alteta Fried Chicken, no abbreviation badge). Food
photography is local (`images/`, works offline) with a different photo for each
dish. The transparent logo is also the browser-tab favicon
(`images/favicon.ico`, PNG sizes and apple-touch-icon) and appears in the
header, hero and footer. The layout uses CSS grids and changes with the
screen size, so there is no horizontal scrolling. On narrow screens the
menu cards stack and the story panel is shown under the card. The cart
opens as a drawer from the side. The stylesheet uses element,
class, id, descendant, child, adjacent-sibling and attribute selectors,
`:hover`/`:focus-within` flood reveal, media queries and
`prefers-reduced-motion` support.

- Welcome page: sticky header (logo + name, Menu, Reviews, Track Order, Cart
  count, dark/light toggle, "Staff Member?"), photo hero with transparent logo,
  "FRESH • CRISPY • MADE TO ORDER", Explore Menu & Order / See Guest Reviews /
  Customer/Staff entry cards and feature cards.
- Menu page: Today's Special banner (Add Special), category pills and search,
  two-column photo cards whose 250px flood panel (story, ingredients,
  "Click to add to cart") alternates direction on hover/focus, SOLD OUT
  badges and a name/price/Add row; static panels on small screens.
- Cart drawer with quantity buttons (the minus button becomes delete at
  quantity 1), subtotal and Proceed to Checkout. Checkout is split into
  steps, with saved addresses beside the delivery form and the floor plan
  with the assigned table on the dine-in page.
- Reviews page with 0–5 star picker, average and review cards; Live Order
  Tracker with stage progress pills.
- Staff portal: statistic cards and tabs for Kitchen Board (order cards
  with "Next Stage"), Menu Manager (inline price, Available/Sold
  Out, Make Special, add/edit/delete form), Reservations, Tables and Reviews.
On a phone, the header buttons wrap onto two lines and the menu cards take
the full width of the screen. The story and ingredients are shown under
each dish instead of in a hover panel, because phones do not have a mouse.
Buttons and form fields are tall enough to tap, and the cart button stays
at the bottom corner of the screen so it is easy to reach while scrolling
the menu. The checkout forms use the phone keyboard for phone numbers and
dates. We tested the main pages at phone widths in both light and dark
mode to make sure nothing is cut off and the text can be read.

- Error messages are shown under the fields, and a small message appears
  when an action succeeds.

Running the project: with XAMPP, copy the folder into `htdocs`, start
Apache and MySQL, optionally import `database/schema.sql` in phpMyAdmin
(clean install only), and open the site in the browser. Without XAMPP,
`php -S localhost:8000` in the project folder also works, and a phone on
the same Wi-Fi can open the laptop address. The HTML file is valid
XHTML 1.0 Strict. JavaScript adds the phone input types (tel, date, time)
when the page loads, so phones show the right keyboard but the file itself
stays valid XHTML.

## 11. Conclusion

Our 7FC (7alteta Fried Chicken) website has a welcome page, a menu with a
hover panel for each dish, checkout for delivery, dine-in and pickup, saved
delivery addresses, automatic table assignment, order tracking, guest
reviews, and staff pages for the kitchen and the menu. We used the
technologies from the CNC111 course: XHTML with external CSS, JavaScript in
separate files, validation with regular expressions on the client and the
server, AJAX with JSON and XML, PHP on the server, and a MySQL database
with related tables. The files are grouped in folders so we can explain
each part in the lab discussion. In the future we could add online
payment, email or SMS confirmations, and a loyalty programme.

Working on this project helped us practise how the parts of a website fit
together: the page the user sees, the JavaScript that reacts to clicks and
checks the input, the PHP code on the server, and the database tables
behind it. The hardest parts were the automatic table assignment, because
the preview and the final booking must give the same answer, and keeping
the validation rules the same in JavaScript and PHP. Splitting the work
between the two of us and keeping the files organised made these parts
easier to finish and to explain.

## References

1. W3C, *XHTML 1.0: The Extensible HyperText Markup Language (Second Edition)*, W3C Recommendation, 2002. https://www.w3.org/TR/xhtml1/
2. W3C, *Cascading Style Sheets (CSS) Snapshot and Media Queries*. https://www.w3.org/Style/CSS/
3. MDN Web Docs, *JavaScript, Fetch API, DOMParser, and Regular Expressions*. https://developer.mozilla.org/
4. The PHP Group, *PHP Manual: PDO, password_hash/password_verify, Sessions*. https://www.php.net/manual/en/
5. Oracle, *MySQL 8.0 Reference Manual: InnoDB, Foreign Keys*. https://dev.mysql.com/doc/refman/8.0/en/
6. Apache Friends, *XAMPP (Apache + MariaDB/MySQL + PHP + phpMyAdmin)*. https://www.apachefriends.org/
7. Food photography downloaded into `images/` for offline use (hero/banner photography from Pexels, https://www.pexels.com/; the 7alteta Family Bucket photo has our logo added to the bucket).
8. Object Management Group, *OMG Unified Modeling Language (UML) Specification*. https://www.omg.org/spec/UML/
