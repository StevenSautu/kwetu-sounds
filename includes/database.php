<?php
declare(strict_types=1);

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=kwetu_sounds;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    http_response_code(500);
    exit('The website is temporarily unavailable.');
}