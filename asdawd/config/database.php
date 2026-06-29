<?php
declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'restaurante_gestion';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            http_response_code(500);
            exit('No se pudo conectar a la base de datos. Importa primero database/restaurante.sql desde phpMyAdmin y verifica los datos de config/database.php.');
        }
    }

    return $pdo;
}
