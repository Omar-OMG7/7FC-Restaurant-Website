<?php
// Helpers shared by the API: JSON replies, validation, zones, stages.
function json_reply($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
function json_error($message, $status = 400) {
    json_reply(['ok' => false, 'message' => $message], $status);
}
function read_json_body() {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function clean_text($value, $max = 200) {
    return mb_substr(trim((string) $value), 0, $max);
}
function money($amount) { return round((float) $amount, 2); }

// Validation: same regex rules and messages as js/validation.js.
// Each check returns [true, ''] or [false, 'friendly message'].
function check($rule, $value) {
    $rules = [
        'name' => ["/^[A-Za-z][A-Za-z .'-]{1,59}$/", 'Please enter your name using letters only.'],
        'phone' => ['/^(?:\+20|0)?1[0125][0-9]{8}$/', 'Please enter a valid Egyptian mobile number, e.g. 01012345678.'],
        'street' => ['/^.{3,120}$/', 'Please enter your street.'],
        'building' => ['/^.{1,40}$/', 'Please enter your building.'],
        'guests' => ['/^[1-9][0-9]?$/', 'Guests must be a number from 1 to 12.'],
        'date' => ['/^\d{4}-\d{2}-\d{2}$/', 'Please choose today or a later date.'],
        'time' => ['/^([01]\d|2[0-3]):[0-5]\d$/', 'Please choose a valid time.'],
        'stars' => ['/^[0-5]$/', 'Please choose from 0 to 5 stars.'],
    ];
    [$regex, $message] = $rules[$rule];
    $valid = (bool) preg_match($regex, trim((string) $value));
    if ($rule === 'guests') $valid = $valid && (int) $value <= 12;
    if ($rule === 'date') $valid = $valid && $value >= date('Y-m-d');
    return [$valid, $valid ? '' : $message];
}
// Stop with the first failed check, e.g. must_pass([['name', $name]]).
function must_pass($checks) {
    foreach ($checks as [$rule, $value]) {
        [$valid, $message] = check($rule, $value);
        if (!$valid) json_error($message);
    }
}
// Delivery areas and fees (EGP). Only the server decides the fee.
function delivery_zones() {
    return ['Borg El Arab' => 20, 'New Borg El Arab' => 25, 'King Mariout' => 35,
        'Amreya' => 40, 'Agami' => 50, 'Alexandria city' => 60];
}
// Kitchen stages. Delivery orders get one extra stage.
function order_stages($type) {
    $stages = ['new', 'frying', 'packing', 'ready'];
    if ($type === 'delivery') $stages[] = 'out_for_delivery';
    $stages[] = 'served';
    return $stages;
}
function stage_label($stage) {
    $labels = ['new' => 'New', 'frying' => 'Frying', 'packing' => 'Packing',
        'ready' => 'Ready', 'out_for_delivery' => 'Out for Delivery', 'served' => 'Served'];
    return $labels[$stage] ?? $stage;
}
function next_stage($type, $current) {
    $stages = order_stages($type);
    $i = array_search($current, $stages, true);
    return ($i === false || $i === count($stages) - 1) ? null : $stages[$i + 1];
}
