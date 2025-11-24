<?php
require "db.php";

echo "<h3>Testing Database Users</h3>";

// Check what users exist
$result = $conn->query("SELECT id, fullname, email, role, LEFT(password, 20) as pwd_preview FROM users");

if($result && $result->num_rows > 0){
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Password (first 20 chars)</th></tr>";
    while($row = $result->fetch_assoc()){
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['role']) . "</td>";
        echo "<td>" . htmlspecialchars($row['pwd_preview']) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red;'>No users found in database! Please import database.sql</p>";
}

echo "<hr>";
echo "<h3>Test Password Verification</h3>";

// Test admin password
$admin = $conn->query("SELECT password FROM users WHERE email='admin@ashesi.edu.gh'")->fetch_assoc();
if($admin){
    $test_password = "admin123";
    $verify = password_verify($test_password, $admin['password']);
    echo "<p>Admin password test with 'admin123': <strong>" . ($verify ? "SUCCESS ✓" : "FAILED ✗") . "</strong></p>";
    
    if(!$verify){
        echo "<p style='color:orange;'>Current hash: " . htmlspecialchars($admin['password']) . "</p>";
        echo "<p style='color:green;'>Correct hash should be: \$2y\$10\$l6oTHbVtLlLrXe7BjD8JJeKCIrbP/CdHShWkAseypidsQFqNGTr3S</p>";
        echo "<p style='color:red;'><strong>ACTION NEEDED: Re-import database.sql</strong></p>";
    }
} else {
    echo "<p style='color:red;'>Admin user not found! Please import database.sql</p>";
}

echo "<hr>";
echo "<h3>Quick Fix</h3>";
echo "<p>Run this in PowerShell:</p>";
echo "<pre>C:\\xampp\\mysql\\bin\\mysql.exe -u root -e \"DROP DATABASE IF EXISTS course_portal_db;\"
C:\\xampp\\mysql\\bin\\mysql.exe -u root &lt; c:\\xampp\\htdocs\\activity4\\database.sql</pre>";
?>
