<?php

header("Content-Type: application/json");

// 1. VALIDATE REQUEST METHOD
if($_SERVER['REQUEST_METHOD']  !== "POST"){
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

// 2. RECEIVE AND VALIDATE FORM DATA
$id = $_POST['id'] ?? null;
$title = trim($_POST['title'] ?? "");
$price = $_POST['price'] ?? null;
$location = trim($_POST['location'] ?? "");
$description = trim($_POST['description'] ?? "");




// Validation
$idVal = filter_var($id, FILTER_VALIDATE_INT);
if($idVal === false || $idVal <= 0){
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => "Invalid property ID."
    ]);
    exit;
}
if($title === "" || $location === "" || !is_numeric($price) || $price <= 0 || $description === ""){
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'One of the values is invalid'
    ]);
    exit;
}
// Validate field lengths and price precision
if(mb_strlen($title) > 150 || mb_strlen($location) > 100){
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => "Title or location exceeds the allowed length"
    ]);
    exit;
}

if(!preg_match('/^\d{1,13}(\.\d{1,2})?$/', (string)$price)){
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => "Invalid price format."
    ]);
    exit;
}

$parameters = [
    ':title' => $title,
    ':location' => $location,
    ':price' => $price,
    ':description' => $description,
    ':id' => $idVal
];

// 3. INITIALIZE IMAGE CLEANUP VARIABLES
$newImageName = null;
$newImagePath = null;
$oldImage = null;
$updateCommitted = false;

// Prepare the SQL statement
try{
    // 4. CONNECT TO DATABASE
    require_once __DIR__ . "/../asset/database.php";

    

    // 5. CHECK IF THE PROPERTY EXIST IN THE DATABASE
    $checkSql = "SELECT id, `image` FROM properties WHERE id = :id";
    $checkStmt = $pdoConnection->prepare($checkSql);

    $checkStmt->execute([
        ':id' => $idVal
    ]);

    $property = $checkStmt->fetch(PDO::FETCH_ASSOC);  
    if($property === false){
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Property not found.'
        ]);
        exit;
    }
    $oldImage = $property['image'];
    $hasNewImage = false;
    // 6. (DETECT OPTIONAL IMAGE) Check whether a replacement image was uploaded 
    if(isset($_FILES['image'])) {
        $uploadError = $_FILES['image']['error'];

        if($uploadError === UPLOAD_ERR_NO_FILE){
            $hasNewImage = false;
        }elseif($uploadError === UPLOAD_ERR_OK){
            $hasNewImage = true;
        }
        else{
            // Upload Error
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => "Image upload failed."
            ]);
            exit;
            
        }
        
    }
    // 7. VALIDATE REPLACEMENT IMAGE
    if($hasNewImage){
        
        $maxSize = 2 * 1024 * 1024;

        // VALIDATE SIZE
        if($_FILES['image']['size'] > $maxSize){
            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Image must not exceed 2MB.'
            ]);
            exit;

        }
        // Confirm recevived uploaded file
        if(!is_uploaded_file($_FILES['image']['tmp_name'])){
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid uploaded image.'
            ]);
            exit;

        }
        // VALIDATE IMAGE TYPE
        $imageType = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $imageType->file($_FILES['image']['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if(!array_key_exists($mimeType, $allowedTypes)){
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'JPG, PNG and WebP are allowed'
            ]);
            exit;
            
        }

        // GENERATE SECURE FILENAME
        $extension = $allowedTypes[$mimeType];
        $newImageName = bin2hex(random_bytes(16)) . "." . $extension;

        // Get image directory
        $uploadDirectory = __DIR__ . "/../uploads/";
        $newImagePath = $uploadDirectory . $newImageName;

        
    }

    // 8. BEGIN DATABASE TRANSACTION
    $pdoConnection->beginTransaction();


    // 9. MOVE REPLACEMENT IMAGE IF PROVIDED
    if($hasNewImage){
        // Move image
        $imageMoved = move_uploaded_file($_FILES['image']['tmp_name'], $newImagePath);
        if(!$imageMoved){
           throw new RuntimeException('Unable to save replacement image.');
        }
    }


    // 10. EXECUTE APPROPRIATE UPDATE QUERY
    if($hasNewImage){
        // PREPARE QUERY
        $query = "UPDATE properties SET title = :title, price = :price, `location` = :location, description = :description, image = :image WHERE id = :id";
        $parameters[':image'] = $newImageName;

        $stmt = $pdoConnection->prepare($query);
        $stmt->execute($parameters);

        $affectedRow = $stmt->rowCount();

    }else{
        // Update if there is no new image
        $sql = "UPDATE properties SET title = :title, price = :price, `location` = :location, `description` = :description WHERE id = :id;";
        $stmt = $pdoConnection->prepare($sql);
        $stmt->execute($parameters);
    
        $affectedRow = $stmt->rowCount();
    
       
    }

     // 11. COMMIT DATABASE TRANSACTION
    $pdoConnection->commit();
    $updateCommitted = true;

    // 12. DELETE OLD IMAGE SAFELY AFTER COMMIT
    
    // REMOVE OLD IMAGE WHEN NO LONGER REFERENCED
    if($hasNewImage){
        try{
            if(
                !empty($oldImage) && 
                $oldImage !== $newImageName &&
                preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $oldImage)
            ){
                $checkImageQuery = "SELECT COUNT(*) FROM properties WHERE `image` = :image";
                $checkImageStmt = $pdoConnection->prepare($checkImageQuery);
                $checkImageStmt->execute([
                    ':image' => $oldImage
                ]);
        
                $imageReferences = (int)$checkImageStmt->fetchColumn();
        
                if($imageReferences === 0){
                    $oldImagePath = __DIR__ . "/../uploads/" . $oldImage;
                    if(is_file($oldImagePath) && !is_link($oldImagePath)){
                        if(!unlink($oldImagePath)){
                            error_log("Unable to delete old image: " . $oldImage);
                        }
                    }
                }
            }
            
        }catch(Throwable $cleanupError)
        {
            error_log("Old image cleanup failed: " . $cleanupError->getMessage());
        }
    }

       

    // 13. RETURN SUCCESS RESPONSE
    echo json_encode([
        'success' => true,
        'message' => "Property Updated successfully!",
        'property_id' => $idVal,
        'affected_rows' => $affectedRow
    ]);


}catch(Throwable $e){
    // 14. ROLL BACK UNCOMMITTED DATABASE CHANGES
    if(isset($pdoConnection) && $pdoConnection->inTransaction()){
        $pdoConnection->rollBack();
    }

    // 15. REMOVE NEW IMAGE IF UPDATE FAILED
    if(
        !$updateCommitted &&
        $newImagePath !== null &&
        is_file($newImagePath) &&
        !is_link($newImagePath)
    ){
        if(!unlink($newImagePath))
            {
                error_log("Unable to clean up replacement image.");
            }
    }


    // 16. RETURN ERROR RESPONSE
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => "Unable to update property"
    ]);
    exit;
}
