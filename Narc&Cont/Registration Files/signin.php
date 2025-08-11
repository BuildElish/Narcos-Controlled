<?php
session_start();

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Initialize an error message variable
$error_message = '';

// Check if there's a login error message from a previous redirect
if (isset($_SESSION['login_error'])) {
    $error_message = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Clear the error after displaying
}

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $error_message = "Database connection failed. Please try again later.";
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $conn->connect_error === null) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic Validation
    if (empty($username) || empty($password)) {
        $error_message = "Please enter both username and password.";
    } else {
        // Query the database for the user using a prepared statement
        $sql = "SELECT user_id, username, password_hash, category, role FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            error_log("Failed to prepare statement: " . $conn->error);
            $error_message = "An internal error occurred. Please try again later.";
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $stored_password_hash = $row['password_hash'];
                $user_category = strtolower($row['category']);
                $user_role = strtolower($row['role'] ?? 'user'); // Get the role, default to 'user' if not set

                if (password_verify($password, $stored_password_hash)) {
                    // Password is correct, user authenticated
                    
                    // Update last_login timestamp
                    $update_login_sql = "UPDATE users SET last_login = NOW() WHERE username = ?";
                    $update_stmt = $conn->prepare($update_login_sql);
                    if ($update_stmt !== false) {
                        $update_stmt->bind_param("s", $username);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }

                    // Set session variables
                    $_SESSION['loggedin'] = true;
                    $_SESSION['username'] = $username;
                    $_SESSION['user_category'] = $user_category;
                    $_SESSION['user_role'] = $user_role; // Store the user's role

                    // --- START OF MODIFIED LOGIC ---
                    // Redirect based on user role
                    if ($user_role === 'super_admin') {
                        header("Location: super_admin_dashboard.php"); 
                    } elseif ($user_role === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        // Redirect to a regular user dashboard, for example index.php
                        header("Location: index.php"); 
                    }
                    exit(); // Ensure script stops after redirection
                    // --- END OF MODIFIED LOGIC ---

                } else {
                    // Incorrect password
                    $error_message = "Invalid username or password.";
                }
            } else {
                // User not found
                $error_message = "Invalid username or password.";
            }
            
            $stmt->close();
        }
    }
}

// Close database connection if it was opened
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Sign-in</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300; 
        }
        input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.5); 
            border-color: #4299e1;
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    
    <header class="bg-green-800 p-4 shadow-md w-full">
        <div class="container mx-auto flex justify-center">
            <img src="nafdaclogo.jpg" alt="NAFDAC Logo" class="h-20 w-auto rounded-md">
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Sign In</h2>

            <?php if ($error_message): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>

            <form action="signin.php" method="POST" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" id="username" name="username" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                        Log In
                    </button>
                </div>
            </form>
            <p class="mt-6 text-center text-gray-600 text-sm">
                Don't have an account?
                <a href="signup.php" class="font-medium text-blue-600 hover:text-blue-500">Register here</a>
            </p>
        </div>
    </main>
</body>
</html>
