<?php
session_start();

// Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['login_error'] = "Please sign in to access your profile.";
    header("Location: signin.php");
    exit();
}

$username = $_SESSION['username'];
$user_category = $_SESSION['user_category'];
$profile_details = null;

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- Fetch all user details from the database using a PREPARED STATEMENT ---
$sql = "SELECT username, email_address, phone_number, company_name, company_address, category, created_at FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("Failed to prepare statement: " . $conn->error);
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $profile_details = $result->fetch_assoc();
}

$stmt->close();
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($username); ?>'s Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
    </style>
</head>
<body class="flex flex-col items-center min-h-screen p-4">

    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl mt-8 mb-4">
        <h2 class="text-3xl font-bold text-center text-gray-800">User Profile</h2>
    </div>

    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
        
        <?php if ($profile_details): ?>
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Username:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo htmlspecialchars($profile_details['username']); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Email Address:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo htmlspecialchars($profile_details['email_address']); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Phone Number:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo htmlspecialchars($profile_details['phone_number']); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Company Name:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo htmlspecialchars($profile_details['company_name']); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Company Address:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo nl2br(htmlspecialchars($profile_details['company_address'])); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Category:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo htmlspecialchars($profile_details['category']); ?></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center">
                    <span class="text-sm font-medium text-gray-700 sm:w-1/3">Account Created:</span>
                    <span class="mt-1 sm:mt-0 text-gray-900 sm:w-2/3"><?php echo date("F j, Y, g:i a", strtotime($profile_details['created_at'])); ?></span>
                </div>
            </div>

            <div class="mt-8 text-center">
                <a href="index.php" class="inline-block px-6 py-2 border border-transparent text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 transition duration-150 ease-in-out">
                    Back to Dashboard
                </a>
            </div>
        <?php else: ?>
            <p class="text-center text-red-500">Could not retrieve profile details. Please try again.</p>
        <?php endif; ?>
    </div>
</body>
</html>