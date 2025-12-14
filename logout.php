<?php
/**
 * Logout Page
 * Destroys session and redirects to login
 */

require_once 'config/session.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header('Location: /Student Attendance System/login.php');
exit();


