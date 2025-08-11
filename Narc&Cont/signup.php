<?php
session_start(); // Start the session at the very beginning

// This is signup.php - Handles user registration form submission

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost"; // Usually 'localhost' for XAMPP
$username_db = "root";     // Default XAMPP MySQL username
$password_db = "";         // Default XAMPP MySQL password (often empty)
$dbname = "narc&contsubst"; // Your database name

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    $_SESSION['registration_error'] = "Database connection failed: " . $conn->connect_error;
    header("Location: signup.html");
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Retrieve and Sanitize Input Data
    // NOTE: We don't need mysqli_real_escape_string here. Prepared statements handle this.
    $username = $_POST['username'];
    $plain_password = $_POST['password_hash']; // Get the plain text password from the form
    $email_address = $_POST['email_address'];
    $phone_number = $_POST['phone_number'];
    $company_name = $_POST['company_name'];
    $company_address = $_POST['company_address'];
    $category = $_POST['category'];

    // 2. Basic Validation
    if (empty($username) || empty($plain_password) || empty($email_address) || empty($category)) {
        $_SESSION['registration_error'] = "Please fill in all required fields.";
        header("Location: signup.html");
        exit();
    }

    // Password Hashing: VERY IMPORTANT!
    $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);

    // 3. Check for existing username or email using a PREPARED STATEMENT
    $check_user_sql = "SELECT username FROM users WHERE username = ? OR email_address = ?";
    $stmt = $conn->prepare($check_user_sql);

    // Check if the statement was prepared successfully
    if ($stmt === false) {
        $_SESSION['registration_error'] = "Failed to prepare query. Please try again later.";
        header("Location: signup.html");
        exit();
    }
    
    // Bind parameters and execute
    $stmt->bind_param("ss", $username, $email_address);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // User or email already exists
        $_SESSION['registration_error'] = "Username or email address already exists. Please choose a different one.";
        $stmt->close();
        header("Location: signup.html");
        exit();
    }
    $stmt->close();

    // 4. Prepare and Execute SQL INSERT Query using a PREPARED STATEMENT
    $insert_sql = "INSERT INTO users (username, password_hash, email_address, phone_number, company_name, company_address, category, created_at, updated_at)
                   VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
    $stmt = $conn->prepare($insert_sql);
    
    // Check if the statement was prepared successfully
    if ($stmt === false) {
        $_SESSION['registration_error'] = "Failed to prepare insert query. Please try again later.";
        header("Location: signup.html");
        exit();
    }

    // Bind parameters to the statement
    $stmt->bind_param("sssssss", $username, $password_hash, $email_address, $phone_number, $company_name, $company_address, $category);

    if ($stmt->execute()) {
        // Registration successful
        $_SESSION['registration_success'] = "Registration successful! You can now log in.";
        header("Location: signin.php"); // Redirect to the signin page
        exit();
    } else {
        // Error during insertion
        $_SESSION['registration_error'] = "Registration failed due to a database error. Please try again later.";
        error_log("Database Error during registration: " . $stmt->error); // Log the detailed error
        header("Location: signup.html");
        exit();
    }

    // Close the statement
    $stmt->close();
} else {
    // If someone tries to access signup.php directly without a POST request
    header("Location: signup.html");
    exit();
}

// Close database connection
$conn->close();
?>