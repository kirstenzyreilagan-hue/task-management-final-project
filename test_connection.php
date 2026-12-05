
<?php

require_once 'config/database.php';

$database = new Database();

try {

    $conn = $database->getConnection();

    echo "Database connection successful!";

    $database->closeConnection();

} catch (Exception $e) {

    echo "Error: " . $e->getMessage();

}
?>