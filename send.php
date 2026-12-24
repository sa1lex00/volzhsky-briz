<?php
date_default_timezone_set('Europe/Volgograd');
header('Content-Type: application/json; charset=utf-8');

function answer($status, $message) {
    http_response_code($status);
    echo json_encode(['message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function field($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    answer(405, 'Отправьте данные через форму бронирования.');
}

$vessel = field('vessel');
$date = field('date');
$time = field('time');
$name = field('name');
$phone = field('phone');

if (!in_array($vessel, ['Катамаран', 'SUP-борд', 'Каяк'], true)) {
    answer(422, 'Выберите инвентарь из списка.');
}
$start = DateTime::createFromFormat('!Y-m-d H:i', "$date $time");
if (!$start || $start->format('Y-m-d H:i') !== "$date $time" || $start <= new DateTime()) {
    answer(422, 'Выберите будущую дату и время по Волгограду.');
}
if (!preg_match("/^\p{L}[\p{L} '-]{0,59}$/uD", $name)) {
    answer(422, 'Укажите имя буквами. Можно использовать пробел, дефис и апостроф.');
}
$digits = preg_replace('/[ ()-]/', '', $phone);
if (strlen($phone) > 25 || !preg_match('/^(?:\+7|7|8)[0-9]{10}$/D', $digits)) {
    answer(422, 'Введите российский номер из 11 цифр, начиная с +7 или 8.');
}
$phone = '8' . substr($digits, -10);
if (field('consent') !== 'yes') {
    answer(422, 'Подтвердите согласие на обратную связь.');
}

// Данные находятся за пределами папки сайта.
$root = dirname(__DIR__);
$row = [date('Y-m-d H:i:s'), $vessel, $date, $time, $name, $phone];
try {
    // В переносном режиме первая строка содержит заголовки для Excel.
    $file = fopen($root . '/requests/bookings.csv', 'ab');
    if (!$file || !flock($file, LOCK_EX)) {
        throw new RuntimeException('Файл заявок недоступен.');
    }
    if (fstat($file)['size'] === 0) {
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, ['Получено', 'Инвентарь', 'Дата', 'Время', 'Имя', 'Телефон'], ';', '"', '');
    }
    if (!fputcsv($file, $row, ';', '"', '') || !fflush($file)) {
        throw new RuntimeException('Ошибка записи.');
    }
    fclose($file);
} catch (Throwable $error) {
    error_log($error->getMessage());
    answer(500, 'Не удалось сохранить заявку. Попробуйте позже или позвоните в прокат.');
}
answer(201, 'Заявка принята. Сотрудник проката свяжется с вами для подтверждения времени.');
