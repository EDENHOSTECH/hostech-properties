<?php

// HOSTECH: Delete a property safely using its unique ID.

// 1. SET JSON RESPONSE HEADER
header("Content-Type: application/json");


// 2. VALIDATE REQUEST METHOD
if($_SERVER['REQUEST_METHOD'] !== "POST"){
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => "Invalid method request"
    ]);
    exit;
}


// 3. RECEIVE AND VALIDATE PROPERTY ID
$id = $_POST['id'] ?? null;

$idVal = filter_var($id, FILTER_VALIDATE_INT);
if($idVal === false || $idVal <= 0){
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => "Invalid ID value"
    ]);
    exit;
}


try{
    
    // 4 Connect to database
    require_once __DIR__ . "/../asset/database.php";

     // 7. BEGIN DATABASE TRANSACTION
    // TODO: Start a database transaction before deleting the record.
    $pdoConnection->beginTransaction();

    // Check if the record exist
    $checkQuery = "SELECT id, `image` FROM properties WHERE id = :id FOR UPDATE";
    $checkStmt = $pdoConnection->prepare($checkQuery);
    $checkStmt->execute([':id' => $idVal]);
    $check = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if($check === false){

        $pdoConnection->rollBack();

        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => "Property not found"
        ]);
        exit;
    }
    // 6. STORE THE PROPERTY IMAGE FILENAME
    // TODO: Retrieve the existing image filename from the property record.
    $oldImage = $check['image'];


   

    // 8. DELETE PROPERTY RECORD
    
    // If the record is available
    $query = "DELETE FROM properties WHERE id = :id";
    $stmt = $pdoConnection->prepare($query);
    $stmt->execute([':id' => $idVal]);

    if($stmt->rowCount() !== 1){
        throw new runtimeException("Property deletion failed.");
    }

    // Save the successful database deletion.
    $pdoConnection->commit();
    // REMOVE IMAGE WHEN SUCCESSFUL
    try{

        $oldImagePath = null;
        // Validate oldimage using preg_match()
        $validImage = is_string($oldImage) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $oldImage);

        if($validImage){
            
            // Query the database if filename is valid
            $countQuery = "SELECT COUNT(*) FROM properties WHERE image = :image";
            $countStmt = $pdoConnection->prepare($countQuery);
            $countStmt->execute([':image' => $oldImage]);
    
            $imageReferences = (int) $countStmt->fetchColumn();
            
            // Get image path if the reference is exactly 0
            if($imageReferences === 0){
                $oldImagePath = __DIR__ . "/../uploads/" . $oldImage;

                // Delete the image
                if(is_file($oldImagePath) && !is_link($oldImagePath)){
                    if(!unlink($oldImagePath)){
                        throw new RuntimeException('Unable to remove the old image.');
                    }
                }
            }
        }


    }catch(Throwable $e){
        error_log('Image cleanup failed: ' . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => "Property Deleteted Successfully!"
    ]);
    exit;

}catch(Throwable $e){
    // Undo any uncommited database changes
    if(isset($pdoConnection) && $pdoConnection->inTransaction()){
        $pdoConnection->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to delete property'
    ]);
    exit;
}