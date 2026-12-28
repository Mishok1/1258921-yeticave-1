<?php

declare(strict_types=1);


function formatSum(int $number)
{
    $number = ceil($number);
    if ($number > 1000) {
        $number = number_format($number, 0, ".", " ");
    }
    return $number .= " ₽";
}

function get_dt_range(string $lot_date): array
{

    $current_timestamp = time();
    $timestamp_lot_date = strtotime($lot_date);

    $interval = max(END_OF_COUNTER, $timestamp_lot_date - $current_timestamp);
    $hours = floor($interval / SECONDS_PER_HOUR);
    $minutes = floor(($interval / SECONDS_PER_HOUR - $hours) * SECONDS_PER_MINUTE);

    return [sprintf('%02d', $hours), sprintf('%02d', $minutes)];
}

function hsc(mixed  $value): mixed
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function addLot(mysqli $connection, array $data, string $image, int $authorId): int
{
    $sql = "INSERT INTO lots (title, description, image_src, start_price, bid_increment, expiration_date, category_id, author_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_execute($stmt, [
        $data['lot-name'],
        $data['message'],
        $image,
        $data['lot-rate'],
        $data['lot-step'],
        $data['lot-date'],
        $data['category'],
        $authorId,
    ]);

    return (int)mysqli_insert_id($connection);
}

function isEmailTaken(mysqli $connection, string $email): bool
{
    $stmt = mysqli_prepare($connection, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_execute($stmt, [$email]);

    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) !== null;
}

function addUser(mysqli $connection, array $data): void
{
    $sql = "INSERT INTO users (email, password, name, contact_info) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_execute($stmt, [
        $data['email'],
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['name'],
        json_encode($data['message'], JSON_UNESCAPED_UNICODE),
    ]);
}

function getUserByEmail(mysqli $connection, string $email): ?array
{
    $stmt = mysqli_prepare($connection, "SELECT id, name, password FROM users WHERE email = ?");
    mysqli_stmt_execute($stmt, [$email]);

    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

function searchLots(mysqli $connection, string $search): array
{
    $sql = "SELECT l.*, c.title AS category
            FROM lots l
            JOIN categories c ON l.category_id = c.id
            WHERE MATCH(l.title, l.description) AGAINST(?)
              AND l.expiration_date > NOW()";

    $stmt = mysqli_prepare($connection, $sql);
    mysqli_stmt_execute($stmt, [$search]);

    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
