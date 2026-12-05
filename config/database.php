<?php

if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    http_response_code(200);
    exit();
}

$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_task_management";
$conn = "";

$conn = new mysqli($db_server, $db_user, $db_pass, $db_name);

if($conn->connect_error){
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

echo json_encode(["success" => true, "message" => "Database connection successful"]);
?>