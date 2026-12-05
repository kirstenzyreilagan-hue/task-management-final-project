<?php


class database{

private string $db_server = "localhost";
    private string $db_user = "root";
    private string $db_pass = "";
    private string $db_name = "db_task_management";
    private ?mysqli $conn = null;

    public function getConnection(): mysqli{
        if($this->conn === null){
            mysqli_report(MYSQLI_REPORT_OFF);
            $this->conn = new mysqli(
                $this->db_server,
                $this->db_user,
                $this->db_pass,
                $this->db_name,
            );

            if($this->conn->connect_error){
                die('Database connection failed: ' . $this->conn->connect_error);
            }

            $this->conn->set_charset('utf8mb4');
        }
        return $this->conn;
    }

    public function closeConnection(): void{
        if($this->conn !== null){
            $this->conn->close();
            $this->conn = null;
        }
    }




}







/*
if($_SERVER['REQUEST_METHOD'] === 'OPTIONS'){
    http_response_code(200);
    exit();
}

private $db_server = "localhost";
private $db_user = "root";
private $db_pass = "";
private $db_name = "db_task_management";

public $conn;

public function_construct() {

            $this->conn = new mysqli(
                $this->db_server,
                $this->db_user,
                $this->db_pass,
                $this->db_name,
            );

if($this->conn->connect_error){
    throw new Exception(
        "Database connection failed: " . $this-conn->connect_error
    );
}
}

public function getConnection(){
    return $this->conn;
}

if($conn->connect_error){
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

echo json_encode(["success" => true, "message" => "Database connection successful"]);

*/




























    /*
    private string $db_server = "localhost";
    private string $db_user = "root";
    private string $db_pass = "";
    private string $db_name = "db_task_management";
    private mysqli $conn = "";

    public function getConnection(): mysqli{
        if($this->conn === null){
            mysqli_report(MYSQLI_REPORT_OFF);
            $this->conn = new mysqli(
                $this->db_server,
                $this->db_user,
                $this->db_pass,
                $this->db_name,
            );

            if($this->conn->connect_error){
                die('Database connection failed: ' . $this->conn->connect_error);
            }

            $this->conn->set_charset('utf8mb4');
        }
        return $this->conn;
    }

    public function closeConnection(): void{
        if($this->conn !== null){
            $this->conn->conn->close();
            $this->conn = null;
        }
    }
*/


















/*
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
*/
?>