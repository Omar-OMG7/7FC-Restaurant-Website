<?php
// Database connection: MySQL first (the assessed database). If MySQL
// is not running, a local SQLite file with the same tables is used,
// so the site still runs on any laptop with PHP. Tables and seed
// data are created on the first request when missing.
require_once __DIR__ . '/functions.php';

function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1')
            . ';dbname=' . (getenv('DB_NAME') ?: '7fc_restaurant') . ';charset=utf8mb4',
            getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '');
        $driver = 'mysql';
    } catch (PDOException $e) {
        $pdo = new PDO('sqlite:' . __DIR__ . '/../database/7fc.sqlite');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $driver = 'sqlite';
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    create_tables($pdo, $driver);
    seed_data($pdo);
    return $pdo;
}

function create_tables($pdo, $driver) {
    $id = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY'
                              : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $engine = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $tables = [
        "CREATE TABLE IF NOT EXISTS users (id $id,
            username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL)",
        "CREATE TABLE IF NOT EXISTS menu_items (id $id, name VARCHAR(100) NOT NULL,
            category VARCHAR(30) NOT NULL, price DECIMAL(10,2) NOT NULL,
            description TEXT NOT NULL, story TEXT NOT NULL, ingredients TEXT NOT NULL,
            is_spicy INT NOT NULL DEFAULT 0, is_popular INT NOT NULL DEFAULT 0,
            is_special INT NOT NULL DEFAULT 0, available INT NOT NULL DEFAULT 1,
            hidden INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL)",
        "CREATE TABLE IF NOT EXISTS restaurant_tables (id $id,
            name VARCHAR(10) NOT NULL UNIQUE, seats INT NOT NULL,
            zone VARCHAR(30) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'available')",
        "CREATE TABLE IF NOT EXISTS customer_addresses (id $id,
            phone VARCHAR(20) NOT NULL, label VARCHAR(20) NOT NULL DEFAULT 'Home',
            area VARCHAR(60) NOT NULL, street VARCHAR(120) NOT NULL,
            building VARCHAR(40) NOT NULL, floor VARCHAR(20), apartment VARCHAR(20),
            landmark VARCHAR(120), notes TEXT)",
        "CREATE TABLE IF NOT EXISTS orders (id $id, customer_name VARCHAR(60) NOT NULL,
            phone VARCHAR(20) NOT NULL, order_type VARCHAR(20) NOT NULL,
            address TEXT, area VARCHAR(60), guests INT, reservation_date VARCHAR(10),
            reservation_time VARCHAR(5), table_id INT, table_name VARCHAR(30),
            subtotal DECIMAL(10,2) NOT NULL, delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
            total DECIMAL(10,2) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (table_id) REFERENCES restaurant_tables(id))",
        "CREATE TABLE IF NOT EXISTS order_items (id $id, order_id INT NOT NULL,
            menu_item_id INT NOT NULL, quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (menu_item_id) REFERENCES menu_items(id))",
        "CREATE TABLE IF NOT EXISTS reviews (id $id, customer_name VARCHAR(60) NOT NULL,
            stars INT NOT NULL, comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    ];
    foreach ($tables as $sql) $pdo->exec($sql . $engine);
}

function seed_data($pdo) {
    if ((int) $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn()) return;
    // Default staff account: admin / 7fc-admin-2026 (stored hashed).
    $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
        ->execute(['admin', '$2y$10$7fNPvARwCz7QY1FbMHTCsu1USMbl9I/QuGm3Kmlvk52zpxGaksYEG']);
    // name, category, price, description, story, ingredients,
    // is_spicy, is_popular, is_special, image
    $dishes = [
        ["Classic Crunch Burger", "Burgers", 145, "Crispy fried chicken fillet, cheddar, pickles and 7FC sauce in a toasted brioche bun.", "Our signature crunch, built the 7alteta way: a fillet brined overnight, hand-breaded to order and fried until the coating shatters.", "Chicken fillet, cheddar, pickles, 7FC sauce, toasted brioche bun.", 0, 1, 0, "images/menu/classic-crunch-burger.jpg"],
        ["Spicy Volcano Burger", "Burgers", 165, "Chilli-marinated fillet, jalapenos, pepper jack cheese and volcano mayo.", "For heat seekers: the fillet marinates in chilli oil before frying, then meets volcano mayo that keeps building with every bite.", "Chilli-marinated chicken fillet, jalapenos, pepper jack cheese, volcano mayo, brioche bun.", 1, 1, 0, "images/menu/spicy-volcano-burger.jpg"],
        ["Double Stack Burger", "Burgers", 210, "Two crunchy fillets, double cheese, caramelised onions and smoky sauce.", "Two crunchy fillets stacked high with double cheese - the burger you need both hands and a plan for.", "Two chicken fillets, double cheese, caramelised onions, smoky sauce, brioche bun.", 0, 0, 0, "images/menu/double-stack-burger.jpg"],
        ["Honey Mustard Burger", "Burgers", 155, "Golden fillet glazed with honey mustard, lettuce and tomato.", "Sweet meets tangy: a golden fillet glazed in honey mustard while it is still crackling from the fryer.", "Chicken fillet, honey mustard glaze, lettuce, tomato, brioche bun.", 0, 0, 0, "images/menu/honey-mustard-burger.jpg"],
        ["BBQ Ranch Burger", "Burgers", 170, "BBQ-glazed chicken, ranch dressing, crispy onion rings.", "Smoky barbecue glaze, cool ranch and crispy onion rings - a backyard cookout in burger form.", "BBQ-glazed chicken fillet, ranch dressing, crispy onion rings, lettuce, brioche bun.", 0, 0, 0, "images/menu/bbq-ranch-burger.jpg"],
        ["7alteta Family Bucket", "Fried Chicken", 320, "Eight pieces of our signature house-spice fried chicken, made for sharing.", "The flagship: eight pieces of our house-spice fried chicken, brined, breaded and fried in small batches for sharing.", "Eight chicken pieces, house-spice flour blend, sea salt.", 1, 1, 1, "images/menu/7alteta-family-bucket.jpg"],
        ["Crispy Strips (5 pcs)", "Fried Chicken", 135, "Hand-breaded chicken strips with your choice of dipping sauce.", "Hand-cut strips with the same signature breading, made for dipping, dunking and sharing (or not).", "Chicken breast strips, seasoned flour coating, dipping sauce.", 0, 1, 0, "images/menu/crispy-strips.jpg"],
        ["Spicy Wings (8 pcs)", "Fried Chicken", 120, "Wings tossed in fiery 7FC hot sauce with celery sticks.", "Double-fried wings tossed in fiery 7FC hot sauce, with celery sticks to cool the burn between bites.", "Chicken wings, 7FC hot sauce, celery.", 1, 0, 0, "images/menu/spicy-wings.jpg"],
        ["Grilled Chicken Plate", "Fried Chicken", 185, "Char-grilled chicken breast, herbed rice and grilled vegetables.", "The lighter plate: char-grilled chicken breast over herbed rice with vegetables straight off the grill.", "Grilled chicken breast, herbed rice, grilled vegetables.", 0, 0, 0, "images/menu/grilled-chicken-plate.jpg"],
        ["Chicken Shawarma Wrap", "Fried Chicken", 95, "Marinated chicken shavings, garlic sauce and pickles in saj bread.", "Marinated chicken shavings wrapped tight in saj bread with garlic sauce and pickles, pressed until crisp.", "Marinated chicken, garlic sauce, pickles, saj bread.", 0, 1, 0, "images/menu/chicken-shawarma-wrap.jpg"],
        ["Family Feast", "Fried Chicken", 520, "Twelve chicken pieces, four fries, coleslaw and a 1-litre drink.", "The full table: twelve chicken pieces, four fries, coleslaw and a litre of drink - nobody leaves hungry.", "Twelve chicken pieces, four portions of fries, coleslaw, 1-litre soft drink.", 0, 0, 0, "images/menu/family-feast.jpg"],
        ["Seasoned Fries", "Sides", 55, "Crispy fries dusted with our house-spice seasoning.", "Crispy fries dusted while hot with our house-spice seasoning, so every fry carries the flavour.", "Potatoes, house-spice seasoning, sea salt.", 0, 1, 0, "images/menu/seasoned-fries.jpg"],
        ["Cheesy Loaded Fries", "Sides", 85, "Fries loaded with cheese sauce, chicken bits and jalapenos.", "Fries loaded with cheese sauce, crispy chicken bits and jalapenos - a side that eats like a meal.", "Fries, cheese sauce, chicken bits, jalapenos.", 1, 0, 0, "images/menu/cheesy-loaded-fries.jpg"],
        ["Coleslaw", "Sides", 40, "Fresh cabbage and carrot slaw in a light creamy dressing.", "Fresh cabbage and carrot in a light, creamy dressing - the cool crunch that balances the heat.", "Cabbage, carrot, light creamy dressing.", 0, 0, 0, "images/menu/coleslaw.jpg"],
        ["Mozzarella Sticks", "Sides", 75, "Golden mozzarella sticks with marinara dip.", "Golden, stretchy mozzarella sticks with marinara for dipping. Pull one apart and watch the cheese go.", "Mozzarella, seasoned breadcrumb coating, marinara dip.", 0, 0, 0, "images/menu/mozzarella-sticks.jpg"],
        ["Garden Salad", "Sides", 65, "Mixed greens, cucumber, tomato and lemon-olive dressing.", "Mixed greens, cucumber and tomato with a bright lemon-olive dressing, chopped fresh each day.", "Mixed greens, cucumber, tomato, lemon-olive dressing.", 0, 0, 0, "images/menu/garden-salad.jpg"],
        ["Fresh Orange Juice", "Drinks", 60, "Freshly squeezed oranges, served chilled.", "Oranges squeezed fresh and served chilled - no concentrate, just sunshine in a glass.", "Fresh oranges.", 0, 0, 0, "images/menu/fresh-orange-juice.jpg"],
        ["Mint Lemonade", "Drinks", 50, "Lemon, fresh mint and a touch of honey over crushed ice.", "Lemon and fresh mint over crushed ice with a touch of honey - our most refreshing pour.", "Lemon, fresh mint, honey, crushed ice.", 0, 1, 0, "images/menu/mint-lemonade.jpg"],
        ["Iced Tea", "Drinks", 45, "House-brewed peach iced tea.", "House-brewed peach iced tea, steeped daily and served over ice.", "Black tea, peach, ice.", 0, 0, 0, "images/menu/iced-tea.jpg"],
        ["Soft Drink", "Drinks", 30, "Chilled 330 ml can - cola, lemon-lime or orange.", "A chilled 330 ml can - cola, lemon-lime or orange - the classic partner for fried chicken.", "Carbonated soft drink, 330 ml.", 0, 0, 0, "images/menu/soft-drink.jpg"],
        ["Mineral Water", "Drinks", 20, "Still mineral water, 600 ml.", "Still mineral water, 600 ml, served cold.", "Mineral water, 600 ml.", 0, 0, 0, "images/menu/mineral-water.jpg"],
    ];
    $stmt = $pdo->prepare('INSERT INTO menu_items (name, category, price,
        description, story, ingredients, is_spicy, is_popular, is_special, image)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($dishes as $dish) $stmt->execute($dish);
    $tables = [
        ['T01', 2, 'Window', 'available'], ['T02', 2, 'Window', 'available'],
        ['T03', 4, 'Main Hall', 'available'], ['T04', 4, 'Main Hall', 'available'],
        ['T05', 4, 'Main Hall', 'available'], ['T06', 6, 'Family Corner', 'available'],
        ['T07', 6, 'Family Corner', 'reserved'], ['T08', 8, 'VIP Area', 'occupied'],
    ];
    $stmt = $pdo->prepare('INSERT INTO restaurant_tables (name, seats, zone, status)
        VALUES (?, ?, ?, ?)');
    foreach ($tables as $table) $stmt->execute($table);
    $reviews = [
        ['Ahmed H.', 5, 'Best crunch in town! Fast delivery and hot food.'],
        ['Salma M.', 4, 'Volcano wings were amazing, table assignment was super easy.'],
    ];
    $stmt = $pdo->prepare('INSERT INTO reviews (customer_name, stars, comment)
        VALUES (?, ?, ?)');
    foreach ($reviews as $review) $stmt->execute($review);
}
