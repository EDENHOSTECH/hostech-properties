<?php
// Example database configuration for HOSTECH Properties.
// Copy this file to database.php and update the credentials.

$host = 'localhost';
$username = 'your_database_username';
$password = 'your_database_password';
$dbname = 'your_database_name';

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

try {
    $pdoConnection = new PDO($dsn, $username, $password);

    $pdoConnection->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdoConnection->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Unable to connect to the database");
}