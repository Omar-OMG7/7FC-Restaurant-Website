<?php
// One API file for the whole site. The action comes from ?action=...
//   menu, special (XML), addresses, order, reviews, track, tables
//   staff: login, logout, dashboard, advance, dish, dish_delete,
//          table_status, delete_review
// Prices, fees and table assignment are decided here on the server.
require_once __DIR__ . '/includes/db.php';
session_start();
$pdo = db();
$action = $_GET['action'] ?? '';
$data = read_json_body();
$field = fn($key, $max = 200) => clean_text($data[$key] ?? '', $max);

function menu_items($pdo) {
    $items = $pdo->query('SELECT * FROM menu_items WHERE hidden = 0
        ORDER BY category, id')->fetchAll();
    foreach ($items as &$item) $item['price'] = money($item['price']);
    return $items;
}
function reviews_data($pdo) {
    $reviews = $pdo->query('SELECT * FROM reviews ORDER BY id DESC')->fetchAll();
    $average = $reviews ? round(array_sum(array_column($reviews, 'stars'))
        / count($reviews), 1) : 0;
    return ['reviews' => $reviews, 'average' => $average];
}

if ($action === 'menu') {
    json_reply(['ok' => true, 'items' => menu_items($pdo), 'zones' => delivery_zones()]);
}
if ($action === 'special') { // Today's Special as XML (DOMParser in JS)
    $item = $pdo->query('SELECT * FROM menu_items WHERE is_special = 1
        AND hidden = 0 LIMIT 1')->fetch();
    header('Content-Type: application/xml; charset=utf-8');
    $xml = new SimpleXMLElement('<special/>');
    if ($item) {
        foreach (['id', 'name', 'category', 'price', 'story', 'ingredients', 'image'] as $key) {
            $xml->addChild($key, (string) $item[$key]);
        }
    }
    echo $xml->asXML();
    exit;
}
if ($action === 'tables') {
    json_reply(['ok' => true, 'tables' =>
        $pdo->query('SELECT * FROM restaurant_tables ORDER BY id')->fetchAll()]);
}
if ($action === 'addresses') { // Saved addresses for a phone number
    $phone = clean_text($_GET['phone'] ?? '', 20);
    must_pass([['phone', $phone]]);
    $stmt = $pdo->prepare('SELECT * FROM customer_addresses WHERE phone = ?
        ORDER BY id DESC');
    $stmt->execute([$phone]);
    json_reply(['ok' => true, 'addresses' => $stmt->fetchAll()]);
}
if ($action === 'reviews' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_reply(['ok' => true] + reviews_data($pdo));
}
if ($action === 'reviews') {
    must_pass([['name', $field('name', 60)], ['stars', $data['stars'] ?? '']]);
    $pdo->prepare('INSERT INTO reviews (customer_name, stars, comment) VALUES (?, ?, ?)')
        ->execute([$field('name', 60), (int) $data['stars'], $field('comment', 300)]);
    json_reply(['ok' => true, 'message' => 'Thanks for your review!']);
}
if ($action === 'track') { // Phone must match, otherwise "not found"
    $phone = clean_text($_GET['phone'] ?? '', 20);
    must_pass([['phone', $phone]]);
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND phone = ?');
    $stmt->execute([(int) ($_GET['id'] ?? 0), $phone]);
    $order = $stmt->fetch();
    if (!$order) json_error('Order not found. Check the order number and phone.', 404);
    $stages = array_map(fn($s) => ['key' => $s, 'label' => stage_label($s)],
        order_stages($order['order_type']));
    json_reply(['ok' => true, 'order' => $order, 'stages' => $stages]);
}
if ($action === 'order') {
    $name = $field('name', 60); $phone = $field('phone', 20);
    $type = $field('type', 20); $items = $data['items'] ?? [];
    must_pass([['name', $name], ['phone', $phone]]);
    if (!in_array($type, ['delivery', 'dine_in', 'pickup'], true)) {
        json_error('Please choose delivery, dine-in or pickup.');
    }
    if (!is_array($items) || !$items) json_error('Your cart is empty.');
    $address = $area = $date = $time = $guests = $tableId = $tableName = null;
    $fee = 0; $reserveIds = [];
    if ($type === 'delivery') {
        $area = $field('area', 60);
        must_pass([['street', $field('street', 120)], ['building', $field('building', 40)]]);
        $zones = delivery_zones();
        if (!isset($zones[$area])) json_error('Please choose your delivery area.');
        $fee = $zones[$area];
        $parts = [$field('street', 120), 'Building ' . $field('building', 40)];
        if ($field('floor', 20)) $parts[] = 'Floor ' . $field('floor', 20);
        if ($field('apartment', 20)) $parts[] = 'Apartment ' . $field('apartment', 20);
        if ($field('landmark', 120)) $parts[] = $field('landmark', 120);
        $address = implode(', ', $parts);
        if (!empty($data['save_address'])) {
            $pdo->prepare('INSERT INTO customer_addresses (phone, label, area,
                street, building, floor, apartment, landmark, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([$phone,
                $field('label', 20) ?: 'Home', $area, $field('street', 120),
                $field('building', 40), $field('floor', 20), $field('apartment', 20),
                $field('landmark', 120), $field('notes', 300)]);
        }
    }
    if ($type === 'dine_in') {
        $date = $field('date', 10); $time = $field('time', 5);
        must_pass([['guests', $data['guests'] ?? ''], ['date', $date], ['time', $time]]);
        $guests = (int) $data['guests'];
        // Smallest available table that fits, else combine two tables.
        $free = $pdo->query("SELECT * FROM restaurant_tables
            WHERE status = 'available' ORDER BY seats, id")->fetchAll();
        foreach ($free as $t) {
            if ($t['seats'] >= $guests) { $reserveIds = [$t]; break; }
        }
        if (!$reserveIds) {
            for ($i = 0; $i < count($free) && !$reserveIds; $i++) {
                for ($j = $i + 1; $j < count($free); $j++) {
                    if ($free[$i]['seats'] + $free[$j]['seats'] >= $guests) {
                        $reserveIds = [$free[$i], $free[$j]];
                        break;
                    }
                }
            }
        }
        if (!$reserveIds) {
            json_error('Sorry, no table fits your group right now. Please call the hotline.');
        }
        $tableId = (int) $reserveIds[0]['id'];
        $tableName = implode(' + ', array_column($reserveIds, 'name'));
    }
    // Price every item from the database, never from the browser.
    $subtotal = 0; $lines = [];
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = ? AND hidden = 0');
    foreach ($items as $line) {
        $qty = (int) ($line['quantity'] ?? 0);
        if ($qty < 1 || $qty > 20) json_error('Quantity must be from 1 to 20.');
        $stmt->execute([(int) ($line['id'] ?? 0)]);
        $dish = $stmt->fetch();
        if (!$dish || !$dish['available']) json_error('One item in your cart is not available.');
        $subtotal += $dish['price'] * $qty;
        $lines[] = [$dish['id'], $qty, money($dish['price'])];
    }
    $subtotal = money($subtotal); $total = money($subtotal + $fee);
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO orders (customer_name, phone, order_type, address,
        area, guests, reservation_date, reservation_time, table_id, table_name,
        subtotal, delivery_fee, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$name, $phone, $type, $address, $area, $guests, $date, $time,
            $tableId, $tableName, $subtotal, $fee, $total]);
    $orderId = (int) $pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO order_items
        (order_id, menu_item_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
    foreach ($lines as $line) $stmt->execute([$orderId, ...$line]);
    foreach ($reserveIds as $t) {
        $pdo->prepare("UPDATE restaurant_tables SET status = 'reserved' WHERE id = ?")
            ->execute([$t['id']]);
    }
    $pdo->commit();
    json_reply(['ok' => true, 'order_id' => $orderId, 'subtotal' => $subtotal,
        'delivery_fee' => $fee, 'total' => $total, 'table' => $tableName,
        'message' => 'Order placed. Thank you!']);
}

// ---- Staff actions (login first) ----
if ($action === 'login') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$field('username', 50)]);
    $user = $stmt->fetch();
    if (!$user || !password_verify((string) ($data['password'] ?? ''), $user['password_hash'])) {
        json_error('Wrong username or password.', 401);
    }
    $_SESSION['staff'] = $user['username'];
    json_reply(['ok' => true, 'username' => $user['username']]);
}
if ($action === 'logout') { session_destroy(); json_reply(['ok' => true]); }
if (empty($_SESSION['staff'])) json_error('Please log in as staff first.', 401);

if ($action === 'dashboard') {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 50')->fetchAll();
    $stmt = $pdo->prepare('SELECT oi.quantity, m.name FROM order_items oi
        JOIN menu_items m ON m.id = oi.menu_item_id WHERE oi.order_id = ?');
    foreach ($orders as &$order) {
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll();
        $order['stage_label'] = stage_label($order['status']);
    }
    $today = date('Y-m-d');
    $todays = array_filter($orders, fn($o) => substr($o['created_at'], 0, 10) === $today);
    $stats = [
        'orders_today' => count($todays),
        'revenue_today' => money(array_sum(array_column($todays, 'total'))),
        'pending' => count(array_filter($orders, fn($o) => $o['status'] !== 'served')),
        'average_rating' => reviews_data($pdo)['average'],
    ];
    json_reply(['ok' => true, 'username' => $_SESSION['staff'], 'stats' => $stats,
        'orders' => $orders,
        'reservations' => array_values(array_filter($orders,
            fn($o) => $o['order_type'] === 'dine_in')),
        'tables' => $pdo->query('SELECT * FROM restaurant_tables ORDER BY id')->fetchAll(),
    ] + reviews_data($pdo));
}
if ($action === 'advance') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([(int) ($data['order_id'] ?? 0)]);
    $order = $stmt->fetch();
    if (!$order) json_error('Order not found.', 404);
    $next = next_stage($order['order_type'], $order['status']);
    if ($next === null) json_error('This order is already served.');
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$next, $order['id']]);
    json_reply(['ok' => true, 'status' => $next, 'label' => stage_label($next)]);
}
if ($action === 'dish') { // Save price/availability, or add/edit a dish
    $id = (int) ($data['id'] ?? 0);
    $price = (float) ($data['price'] ?? 0);
    if ($price <= 0 || $price > 5000) json_error('Price must be more than 0.');
    if (isset($data['name'])) { // full add/edit form
        $name = $field('name', 100);
        if (strlen($name) < 3) json_error('Please enter the dish name.');
        $values = [$name, $field('category', 30), $price, $field('description', 300),
            $field('story', 300), $field('ingredients', 200),
            !empty($data['is_spicy']) ? 1 : 0, !empty($data['is_popular']) ? 1 : 0,
            $field('image', 255) ?: 'images/menu/classic-crunch-burger.jpg'];
        if ($id) {
            $pdo->prepare('UPDATE menu_items SET name = ?, category = ?, price = ?,
                description = ?, story = ?, ingredients = ?, is_spicy = ?,
                is_popular = ?, image = ? WHERE id = ?')->execute([...$values, $id]);
        } else {
            $pdo->prepare('INSERT INTO menu_items (name, category, price, description,
                story, ingredients, is_spicy, is_popular, image)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($values);
            $id = (int) $pdo->lastInsertId();
        }
    } else {
        $pdo->prepare('UPDATE menu_items SET price = ?, available = ? WHERE id = ?')
            ->execute([$price, !empty($data['available']) ? 1 : 0, $id]);
    }
    if (!empty($data['make_special'])) {
        $pdo->exec('UPDATE menu_items SET is_special = 0');
        $pdo->prepare('UPDATE menu_items SET is_special = 1 WHERE id = ?')->execute([$id]);
    }
    json_reply(['ok' => true, 'id' => $id, 'message' => 'Menu updated.']);
}
if ($action === 'dish_delete') { // Hidden, so old orders keep their history
    $id = (int) ($data['id'] ?? 0);
    $pdo->prepare('UPDATE menu_items SET hidden = 1, is_special = 0 WHERE id = ?')
        ->execute([$id]);
    if (!(int) $pdo->query('SELECT COUNT(*) FROM menu_items
            WHERE is_special = 1 AND hidden = 0')->fetchColumn()) {
        $first = $pdo->query('SELECT MIN(id) FROM menu_items WHERE hidden = 0')
            ->fetchColumn();
        $pdo->prepare('UPDATE menu_items SET is_special = 1 WHERE id = ?')
            ->execute([$first]);
    }
    json_reply(['ok' => true, 'message' => 'Dish deleted.']);
}
if ($action === 'table_status') {
    $status = $field('status', 20);
    if (!in_array($status, ['available', 'reserved', 'occupied'], true)) {
        json_error('Unknown table status.');
    }
    $pdo->prepare('UPDATE restaurant_tables SET status = ? WHERE id = ?')
        ->execute([$status, (int) ($data['id'] ?? 0)]);
    json_reply(['ok' => true, 'message' => 'Table updated.']);
}
if ($action === 'delete_review') {
    $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([(int) ($data['id'] ?? 0)]);
    json_reply(['ok' => true, 'message' => 'Review deleted.']);
}
json_error('Unknown action.', 404);
