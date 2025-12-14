<?php
/**
 * Fix Admin Password - Run this in your browser
 * URL: http://localhost/Student Attendance System/fix_password.php
 */

require_once 'config/database.php';

$username = 'admin';
$password = 'admin123';

try {
    $pdo = getDBConnection();
    
    echo "<h2>Fixing Admin Password</h2>";
    echo "<hr>";
    
    // Generate new password hash
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    echo "<p><strong>Generated new password hash for: admin123</strong></p>";
    
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = :username");
    $stmt->bindParam(':username', $username, PDO::PARAM_STR);
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p>✓ Admin user found (ID: {$user['id']})</p>";
        
        // Update password
        $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE username = :username");
        $stmt->bindParam(':password', $newHash, PDO::PARAM_STR);
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        
        echo "<p style='color: green; font-weight: bold;'>✓ Password updated successfully!</p>";
        
        // Verify the password works
        $testHash = password_hash($password, PASSWORD_DEFAULT);
        if (password_verify($password, $newHash)) {
            echo "<p style='color: green;'>✓ Password verification test passed!</p>";
        }
        
    } else {
        // Create admin user
        echo "<p>⚠ Admin user not found. Creating new admin user...</p>";
        
        $email = 'admin@school.com';
        $fullName = 'Administrator';
        $role = 'admin';
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (:username, :email, :password, :full_name, :role)");
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':password', $newHash, PDO::PARAM_STR);
        $stmt->bindParam(':full_name', $fullName, PDO::PARAM_STR);
        $stmt->bindParam(':role', $role, PDO::PARAM_STR);
        $stmt->execute();
        
        echo "<p style='color: green; font-weight: bold;'>✓ Admin user created successfully!</p>";
    }
    
    echo "<hr>";
    echo "<h3 style='color: green;'>Login Credentials:</h3>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<hr>";
    echo "<p><a href='login.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block;'>Go to Login Page</a></p>";
    echo "<p style='color: orange; margin-top: 20px;'><strong>⚠ SECURITY:</strong> Delete this file (fix_password.php) after use!</p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>Error!</h2>";
    echo "<p><strong>Error Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<hr>";
    echo "<h3>Troubleshooting:</h3>";
    echo "<ul>";
    echo "<li>Make sure MySQL is running in XAMPP</li>";
    echo "<li>Check that database 'student_attendance_system' exists</li>";
    echo "<li>Verify credentials in config/database.php</li>";
    echo "<li>Try importing database/schema.sql again in phpMyAdmin</li>";
    echo "</ul>";
}

