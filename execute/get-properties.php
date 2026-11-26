<?php
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../asset/database.php";

$sql = "SELECT * FROM properties ORDER BY created_at DESC";

try{
    $stmt = $pdoConnection->prepare($sql);
    $stmt->execute();
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'All properties available',
        'properties' => $properties
    ]);


}catch(Throwable $e){
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => "Unable to retrieve properties."
    ]);
    exit;

}
