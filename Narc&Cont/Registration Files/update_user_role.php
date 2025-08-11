<?php
session_start();

// Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// SECURITY CHECK 1: Ensure user is logged in and is a super_admin
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['user_role']) !== 'super_admin') {
    $_SESSION['form_message'] = [
        'type' => 'error',
        'text' => 'Access denied. Only a Super Admin can perform this action.'
    ];
    header("Location: super_admin_dashboard.php");
    exit();
}

// SECURITY CHECK 2: Process the form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $new_role = filter_input(INPUT_POST, 'new_role', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // Check if the user_id and new_role are valid
    if ($user_id === false || empty($new_role)) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'Invalid user or role data provided.'
        ];
        header("Location: super_admin_dashboard.php");
        exit();
    }

    // Connect to the database
    $conn = new mysqli($servername, $username_db, $password_db, $dbname);
    if ($conn->connect_error) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'Database connection failed. Please try again.'
        ];
        header("Location: super_admin_dashboard.php");
        exit();
    }

    // SECURITY CHECK 3: Prevent a super admin from changing their own role
    // Fetch the current user_id from the session to compare with the one being updated
    $current_username = $_SESSION['username'];
    $sql_current_id = "SELECT user_id FROM users WHERE username = ?";
    $stmt_current_id = $conn->prepare($sql_current_id);
    $stmt_current_id->bind_param("s", $current_username);
    $stmt_current_id->execute();
    $result_current_id = $stmt_current_id->get_result();
    $current_user_id = $result_current_id->fetch_assoc()['user_id'];
    $stmt_current_id->close();

    if ($user_id == $current_user_id) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'You cannot change your own role.'
        ];
        $conn->close();
        header("Location: super_admin_dashboard.php");
        exit();
    }
    
    // Use a prepared statement to update the role securely
    $sql = "UPDATE users SET role = ? WHERE user_id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'An internal error occurred. Failed to prepare statement.'
        ];
    } else {
        $stmt->bind_param("si", $new_role, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['form_message'] = [
                'type' => 'success',
                'text' => 'User role updated successfully!'
            ];
        } else {
            $_SESSION['form_message'] = [
                'type' => 'error',
                'text' => 'Failed to update user role: ' . $stmt->error
            ];
        }
        $stmt->close();
    }

    $conn->close();
} else {
    // If someone tries to access this page directly, redirect them
    $_SESSION['form_message'] = [
        'type' => 'error',
        'text' => 'Invalid request method.'
    ];
}

header("Location: super_admin_dashboard.php");
exit();
?>