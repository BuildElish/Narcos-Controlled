<?php
session_start();

// This is login.php - Handles user sign-in form submission and direct redirection based on category

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log the actual connection error for debugging, but show a generic message to the user
    error_log("Database connection failed: " . $conn->connect_error);
    $_SESSION['login_error'] = "Database connection failed. Please try again later.";
    header("Location: signin.php"); // Redirect to the sign-in page to display the error
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Retrieve and Sanitize Input Data
    // Using trim() to remove leading/trailing whitespace from username
    $username = trim($_POST['username']);
    $password = $_POST['password']; // Plain text password from the form

    // 2. Basic Validation
    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = "Please enter both username and password.";
        header("Location: signin.php");
        exit();
    }

    // 3. Query the database for the user using a prepared statement
    // Prepared statements prevent SQL injection by separating the query from the data
    $sql = "SELECT username, password_hash, category FROM users WHERE username = ?";
    $stmt = $conn->prepare($sql);

    // Check if the statement was prepared successfully
    if ($stmt === false) {
        error_log("Failed to prepare statement: " . $conn->error); // Log the error
        $_SESSION['login_error'] = "An internal error occurred. Please try again later.";
        header("Location: signin.php");
        exit();
    }

    // Bind parameters and execute
    $stmt->bind_param("s", $username); // "s" for string
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stored_password_hash = $row['password_hash'];
        // Convert category to lowercase for case-insensitive comparison in the switch statement
        $user_category = strtolower($row['category']); 

        // Verify the password using the secure password_verify() function
        if (password_verify($password, $stored_password_hash)) {
            // Password is correct, user authenticated
            
            // Update last_login timestamp using a prepared statement
            $update_login_sql = "UPDATE users SET last_login = NOW() WHERE username = ?";
            $update_stmt = $conn->prepare($update_login_sql);

            if ($update_stmt === false) {
                error_log("Failed to prepare update statement: " . $conn->error); // Log the error
                // Continue without updating last_login if statement fails, not critical enough to stop login
            } else {
                $update_stmt->bind_param("s", $username);
                $update_stmt->execute();
                $update_stmt->close();
            }

            // Set session variables for the logged-in user
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['user_category'] = $user_category; // Store the lowercase category in session

            // Redirect based on the user's category (now case-insensitive)
            switch ($user_category) {
                case "community pharmacist":
                    header("Location: add_record_community_pharmacist.php");
                    break;
                case "distributors and wholesalers":
                    header("Location: add_record_distributors_wholesalers.php");
                    break;
                case "local manufacturers":
                    header("Location: add_record_local_manufacturers.php");
                    break;
                case "importers and local manufacturers":
                    header("Location: add_record_importers_and_local_manufacturers.php");
                    break;
                default:
                    // Fallback for an unrecognized category
                    header("Location: index.html");
                    break;
            }
            exit(); // IMPORTANT: Always exit after a header redirect
        } else {
            // Incorrect password
            $_SESSION['login_error'] = "Invalid username or password.";
            header("Location: signin.php");
            exit();
        }
    } else {
        // User not found
        $_SESSION['login_error'] = "Invalid username or password.";
        header("Location: signin.php");
        exit();
    }
    
    // Close the prepared statement
    $stmt->close();

} else {
    // If someone tries to access this page directly without a POST request
    header("Location: signin.php");
    exit();
}

// Close database connection
$conn->close();
?>