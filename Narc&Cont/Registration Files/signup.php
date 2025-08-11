<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- Database Configuration (UPDATE THESE IF NEEDED) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    $_SESSION['registration_error'] = "Database connection failed: " . $conn->connect_error;
}

// --- Handle Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'] ?? '';
    $plain_password = $_POST['password_hash'] ?? '';
    $email_address = $_POST['email_address'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $company_name = $_POST['company_name'] ?? '';
    $company_address = $_POST['company_address'] ?? '';
    $category = $_POST['category'] ?? '';

    if (empty($username) || empty($plain_password) || empty($email_address) || empty($category)) {
        $_SESSION['registration_error'] = "Please fill in all required fields.";
    } else {
        $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);

        $check_user_sql = "SELECT username FROM users WHERE username = ? OR email_address = ?";
        $stmt = $conn->prepare($check_user_sql);
        if ($stmt === false) {
            $_SESSION['registration_error'] = "Failed to prepare query.";
        } else {
            $stmt->bind_param("ss", $username, $email_address);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $_SESSION['registration_error'] = "Username or email already exists.";
            } else {
                $stmt->close();
                $insert_sql = "INSERT INTO users (username, password_hash, email_address, phone_number, company_name, company_address, category, created_at, updated_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                $stmt = $conn->prepare($insert_sql);
                if ($stmt === false) {
                    $_SESSION['registration_error'] = "Failed to prepare insert query.";
                } else {
                    $stmt->bind_param("sssssss", $username, $password_hash, $email_address, $phone_number, $company_name, $company_address, $category);
                    if ($stmt->execute()) {
                        $_SESSION['registration_success'] = "Registration successful!";
                        header("Location: signin.php");
                        exit();
                    } else {
                        $_SESSION['registration_error'] = "Registration failed. Try again.";
                        error_log("Insert error: " . $stmt->error);
                    }
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.5);
            border-color: #4299e1;
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Register New User</h2>

        <?php if (isset($_SESSION['registration_error'])): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                <?= $_SESSION['registration_error']; unset($_SESSION['registration_error']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                <input type="text" id="username" name="username" required
                       class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>

            <div>
                <label for="password_hash" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password_hash" name="password_hash" required
                       class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>

            <div>
                <label for="email_address" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                <input type="email" id="email_address" name="email_address" required
                       class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>

            <div>
                <label for="phone_number" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                <input type="tel" id="phone_number" name="phone_number"
                       class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>

            <div>
                <label for="company_name" class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                <input type="text" id="company_name" name="company_name"
                       class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
            </div>

            <div>
                <label for="company_address" class="block text-sm font-medium text-gray-700 mb-1">Company Address</label>
                <textarea id="company_address" name="company_address" rows="3"
                          class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"></textarea>
            </div>

            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <select id="category" name="category" required
                        class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option value="">Select a Category</option>
                    <option value="Community Pharmacist">Community Pharmacist</option>
                    <option value="Distributors and Wholesalers">Distributors and Wholesalers</option>
                    <option value="Local Manufacturers">Local Manufacturers</option>
                    <option value="Importers and Local Manufacturers">Importers and Local Manufacturers</option>
                    <option value="Importers and Local Manufacturers">DEFAULT</option>
                </select>
            </div>

            <div>
                <button type="submit"
                        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                    Register
                </button>
            </div>
        </form>

        <p class="mt-6 text-center text-gray-600 text-sm">
            Already a member?
            <a href="signin.php" class="font-medium text-blue-600 hover:text-blue-500">Log in</a>
        </p>
    </div>
</body>
</html>