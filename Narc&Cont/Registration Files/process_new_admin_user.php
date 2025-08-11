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
        'text' => 'Access denied. Only a Super Admin can create new users.'
    ];
    header("Location: add_new_admin_users.php");
    exit();
}

// SECURITY CHECK 2: Process the form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize all form inputs
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $password = $_POST['password'] ?? ''; // We need the raw password to hash it
    $email = filter_input(INPUT_POST, 'email_address', FILTER_VALIDATE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $company_name = filter_input(INPUT_POST, 'company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $company_address = filter_input(INPUT_POST, 'company_address', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $role = filter_input(INPUT_POST, 'role', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    // Perform server-side validation
    if (empty($username) || empty($password) || $email === false || empty($phone) || empty($company_name) || empty($company_address) || empty($category) || empty($role)) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'Please fill in all required fields correctly.'
        ];
        header("Location: add_new_admin_users.php");
        exit();
    }

    // Hash the password securely
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Connect to the database
    $conn = new mysqli($servername, $username_db, $password_db, $dbname);
    if ($conn->connect_error) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'Database connection failed. Please try again.'
        ];
        header("Location: add_new_admin_users.php");
        exit();
    }

    // Use a prepared statement to prevent SQL injection
    // Corrected SQL query to match your table structure
    $sql = "INSERT INTO users (username, password_hash, email_address, phone_number, company_name, company_address, category, created_at, role) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['form_message'] = [
            'type' => 'error',
            'text' => 'An internal error occurred. Failed to prepare statement.' . $conn->error
        ];
    } else {
        $stmt->bind_param("ssssssss", $username, $password_hash, $email, $phone, $company_name, $company_address, $category, $role);

        if ($stmt->execute()) {
            $_SESSION['form_message'] = [
                'type' => 'success',
                'text' => 'New user "' . htmlspecialchars($username) . '" added successfully!'
            ];
        } else {
            // Check for duplicate username error
            if ($conn->errno === 1062) {
                $_SESSION['form_message'] = [
                    'type' => 'error',
                    'text' => 'Error: A user with that username already exists. Please choose a different username.'
                ];
            } else {
                $_SESSION['form_message'] = [
                    'type' => 'error',
                    'text' => 'Failed to add user: ' . $stmt->error
                ];
            }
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

// Redirect back to the form page to show the message
header("Location: add_new_admin_users.php");
exit();
?>