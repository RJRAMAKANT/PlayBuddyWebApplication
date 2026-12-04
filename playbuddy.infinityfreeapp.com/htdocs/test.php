<?php
echo "<h2>PHP Test</h2>";
echo "PHP version: " . phpversion() . "<br>";
echo "Time: " . date('Y-m-d H:i:s') . "<br><br>";

$host = 'sql200.infinityfree.com';
$name = 'if0_43110289_Portfolio';
$user = 'if0_43110289';
$pass = 'Ramakanta12345';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);
    echo "DB connected successfully!";
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage();
}