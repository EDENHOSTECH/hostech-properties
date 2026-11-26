<?php

// TEST RECEIVE DATA

header("Content-Type: application/json");

if($_SERVER['REQUEST_METHOD'] !== "POST"){
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => "POST method required"
    ]);
    exit;

}

// Get the data from the POST
$title = trim($_POST['title'] ?? '');
$price = trim($_POST['price'] ?? '');
$location = trim($_POST['location'] ?? '');
$type = trim($_POST['type'] ?? '');
$description = trim($_POST['description'] ?? '');
$image = $_FILES['image'] ?? null;

if( !preg_match('/^\d{1,13}(\.\d{1,2})?$/', $price) || !is_numeric($price) || (float) $price <= 0){
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => "Please enter a valid positive price."
    ]);
    exit;
}

if($title === "" || $location === "" || $type === "" || $description === ""){
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'All property fields are required.'
    ]);
    exit;
} 

// HOSTECH: Validate database field lengths
if (
    mb_strlen($title) > 150 ||
    mb_strlen($location) > 100 ||
    mb_strlen($type) > 50
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'One or more property fields are too long.'
    ]);

    exit;
}

// Check valid image
if($image === null || $image['error'] !== UPLOAD_ERR_OK){
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Image upload failed.'
    ]);
    exit;
}

// Check image size
$maxSize = 2 * 1024 * 1024;

if($image['size'] > $maxSize){
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Image must not exceed 2MB.'
    ]);
    exit;
}

// Checking for allowed image
$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$fileInfo = new finfo(FILEINFO_MIME_TYPE);
$detectedType = $fileInfo->file($image['tmp_name']);

if(!isset($allowedTypes[$detectedType])){
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Unsupported file, JPG, PNG, WebP are allowed.'
    ]);
    exit;
}

// Generate unique filename
$extension = $allowedTypes[$detectedType];

$newFilename = bin2hex(random_bytes(16)) . '.' . $extension;

// Move the image into the upload folder
$uploadDirectory = __DIR__ . '/../uploads/';

$destination = $uploadDirectory . $newFilename;

// Checks for directory
if(!is_dir($uploadDirectory) || !is_writable($uploadDirectory))
{
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Upload directory is unavailable.'
    ]);
    exit;
}

// Check for image if it is saved
if(!move_uploaded_file($image['tmp_name'], $destination)){
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to save image.'
    ]);
    exit;
}


// Connect to the database
$sql = "INSERT INTO properties(title, price, `location`, `type`, `description`, `image`)";
$sql .= " VALUES(:title, :price, :location, :type, :description, :image)";



$parameters = [
    ':title' => $title,
    ':price' => $price,
    ':location' => $location,
    ':type' => $type,
    ':description' => $description,
    ':image' => $newFilename
];

try{
    require_once __DIR__ . "/../asset/database.php";


    $stmt = $pdoConnection->prepare($sql);

    $stmt->execute($parameters);

    echo json_encode([
        'success' => true,
        'message' => "Property created Successfully!",
        'property_id' => $pdoConnection->lastInsertId(),
        'filename' => $newFilename
    ]);

}catch (Throwable $e){
    // Remove uploaded image if database insertion fails
    if(is_file($destination)){
        unlink($destination);
    }

    error_log($e->getMessage());
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => "Unable to save property. Please try again."
    ]);
}