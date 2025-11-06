<?php  
// echo "Testing Database Connection...<br>";  

$host = 'localhost';  
$port = '3307'; // Change this if your MySQL uses a different port (e.g., 3307)
$username = 'root';  
$password = '';  
$dbname = 'whatsapp_scheduler';  

try {  
    // Connect to MySQL server (without selecting a DB first)
    $pdo = new PDO("mysql:host=$host;port=$port", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);  
    // echo "✅ Connected to MySQL Server Successfully!<br>";  

    // Check if database exists  
    $result = $pdo->query("SHOW DATABASES LIKE '$dbname'");  
    if ($result->rowCount() > 0) {  
        // echo "✅ Database '$dbname' exists!<br>";  
    } else {  
        echo "❌ Database '$dbname' does NOT exist!<br>";  
        echo "Creating database...<br>";  
        $pdo->exec("CREATE DATABASE `$dbname`");  
        // echo "✅ Database created successfully!<br>";  
    }  

    // Now connect to the specific database  
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);  
    // echo "✅ Connected to database '$dbname' successfully!<br>";  

} catch (PDOException $e) {  
    // echo "❌ Error: " . $e->getMessage() . "<br>";  
}  

date_default_timezone_set('Asia/Kolkata');

// Auto update message status function
function autoUpdateMessageStatus($pdo) {
    // Update messages where scheduled time has passed but status is still pending
    $sql = "UPDATE messages SET status = 'sent' WHERE status = 'pending' AND scheduled_time <= NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    return $stmt->rowCount(); // Returns how many messages were updated
}

?>

