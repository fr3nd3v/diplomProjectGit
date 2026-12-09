<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

$catalog = [
    ['id'=>'notebook', 'name'=>'Блокнот «Клетка»', 'category'=>'Бумага', 'description'=>'Плотная бумага, 80 листов.', 'price'=>490, 'tone'=>'sage', 'mark'=>'01'],
    ['id'=>'pencil', 'name'=>'Карандаш «Графит»', 'category'=>'Письмо', 'description'=>'Механический карандаш 0,5 мм.', 'price'=>320, 'tone'=>'sand', 'mark'=>'02'],
    ['id'=>'tray', 'name'=>'Лоток «Тихий»', 'category'=>'Хранение', 'description'=>'Для скрепок, ключей и мелочей.', 'price'=>890, 'tone'=>'rose', 'mark'=>'03'],
    ['id'=>'planner', 'name'=>'Планер «Неделя»', 'category'=>'Бумага', 'description'=>'52 недели без привязки к датам.', 'price'=>740, 'tone'=>'blue', 'mark'=>'04'],
    ['id'=>'pen', 'name'=>'Ручка «Линия»', 'category'=>'Письмо', 'description'=>'Чёрные чернила и матовый корпус.', 'price'=>420, 'tone'=>'blue', 'mark'=>'05'],
    ['id'=>'stand', 'name'=>'Подставка «Угол»', 'category'=>'Хранение', 'description'=>'Деревянная подставка для телефона.', 'price'=>1150, 'tone'=>'sand', 'mark'=>'06'],
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(200, ['products' => $catalog]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['error' => 'Метод не поддерживается.']);
}
$type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($type !== 'application/json') {
    respond(415, ['error' => 'Ожидаются данные в формате JSON.']);
}
$raw = file_get_contents('php://input', false, null, 0, 16385);
if ($raw === false || strlen($raw) > 16384) {
    respond(413, ['error' => 'Слишком большой запрос.']);
}
try {
    $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(400, ['error' => 'Некорректный JSON.']);
}
$name = trim(is_string($data['name'] ?? null) ? $data['name'] : '');
$email = trim(is_string($data['email'] ?? null) ? $data['email'] : '');
$items = $data['items'] ?? null;
$key = $data['key'] ?? null;
if ($name === '' || strlen($name) > 400 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)
    || !is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > count($catalog)) {
    respond(422, ['error' => 'Проверьте контакты и товары в корзине.']);
}
$byId = array_column($catalog, null, 'id');
$lines = [];
$total = 0;
foreach ($items as $item) {
    $id = $item['id'] ?? null;
    $quantity = $item['quantity'] ?? null;
    if (!is_string($id) || !isset($byId[$id]) || isset($lines[$id])
        || !is_int($quantity) || $quantity < 1 || $quantity > 20) {
        respond(422, ['error' => 'Проверьте количество товаров в корзине.']);
    }
    $product = $byId[$id];
    $lines[$id] = ['id'=>$id, 'name'=>$product['name'], 'price'=>$product['price'], 'quantity'=>$quantity];
    $total += $product['price'] * $quantity;
}
ksort($lines);
$linesJson = json_encode(array_values($lines), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$fingerprint = hash('sha256', json_encode([$name, $email, $lines], JSON_THROW_ON_ERROR));
try {
    $directory = dirname(__DIR__) . '/var';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot initialize storage');
    }
    $db = new PDO('sqlite:' . $directory . '/shop.sqlite');
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec('CREATE TABLE IF NOT EXISTS orders (
        id TEXT PRIMARY KEY, request_key TEXT UNIQUE NOT NULL, fingerprint TEXT NOT NULL,
        name TEXT NOT NULL, email TEXT NOT NULL, items TEXT NOT NULL, total INTEGER NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $reference = strtoupper(bin2hex(random_bytes(6)));
    $insert = $db->prepare('INSERT INTO orders (id, request_key, fingerprint, name, email, items, total)
        VALUES (?, ?, ?, ?, ?, ?, ?) ON CONFLICT(request_key) DO NOTHING');
    $insert->execute([$reference, $key, $fingerprint, $name, $email, $linesJson, $total]);
    $select = $db->prepare('SELECT id, fingerprint, total FROM orders WHERE request_key = ?');
    $select->execute([$key]);
    $order = $select->fetch(PDO::FETCH_ASSOC);
    if (!hash_equals($order['fingerprint'], $fingerprint)) {
        respond(409, ['error' => 'Заказ изменился. Отправьте форму ещё раз.']);
    }
    respond($insert->rowCount() ? 201 : 200, ['reference' => $order['id'], 'total' => (int)$order['total']]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    respond(500, ['error' => 'Заказ не сохранился. Попробуйте ещё раз.']);
}
