<?php
session_start();

// Ensure user is logged in AND has either admin or super_admin role
$user_role = strtolower($_SESSION['user_role'] ?? '');
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || ($user_role !== 'admin' && $user_role !== 'super_admin')) {
    $_SESSION['login_error'] = "Access denied. Please sign in with an Admin account.";
    header("Location: signin.php");
    exit();
}

// Set the correct dashboard URL based on the user's role
$dashboard_url = ($user_role === 'super_admin') ? 'super_admin_dashboard.php' : 'admin_dashboard.php';


// Database Configuration
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$record_found = false;
$record = [];
$table_name = '';
$title = 'Record Details';

// Check if id and table parameters are set in the URL
if (isset($_GET['id']) && isset($_GET['table'])) {
    $record_id = $_GET['id'];
    $table = $_GET['table'];

    // Map table names to their full titles for display
    $table_titles = [
        'communitypharmacy' => 'Community Pharmacy',
        'distributorswholesalers' => 'Distributors & Wholesalers',
        'importerslocalmanufacturers' => 'Importers & Local Manufacturers',
        'localmanufacturers' => 'Local Manufacturers'
    ];

    // Use a whitelist to ensure the table name is valid and safe
    if (array_key_exists($table, $table_titles)) {
        $table_name = $table;
        $title = $table_titles[$table] . ' Record';

        // Use prepared statements to prevent SQL injection
        $sql = "SELECT * FROM `$table_name` WHERE `S/N` = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $record_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $record = $result->fetch_assoc();
            $record_found = true;
        }
        $stmt->close();
    }
}
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
    </style>
</head>
<body class="flex flex-col items-center min-h-screen">
    <header class="bg-green-800 text-white p-4 shadow-md w-full">
        <div class="container mx-auto flex items-center justify-between relative">
            <div class="flex flex-col items-start space-y-2">
                <img src="nafdaclogo.jpg" alt="NAFDAC Logo" class="h-20 w-auto rounded-md">
                <?php if ($user_role === 'super_admin'): ?>
                <a href="add_new_admin_users.php" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-4 rounded-md transition duration-300 ease-in-out text-center">
                    Add New User
                </a>
                <?php endif; ?>
            </div>

            <div class="absolute inset-x-0 top-0 flex justify-center mt-4">
                <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($title); ?></h1>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-white text-opacity-75">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <div class="relative">
                    <button id="profile-icon" class="flex items-center justify-center w-10 h-10 rounded-full bg-green-700 hover:bg-green-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </button>

                    <div id="profile-details-dropdown" class="profile-dropdown absolute right-0 mt-2 w-64 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-10 p-2" hidden>
                        <div class="p-2 border-b">
                            <a href="profile.php" class="block text-sm font-semibold text-gray-800 hover:bg-gray-100 rounded-md py-1 px-2 transition-colors">
                                <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <p class="text-xs text-gray-500 mt-1 px-2"><?php echo htmlspecialchars($_SESSION['user_category']); ?></p>
                        </div>
                        <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-md">
                            Settings
                        </a>
                        <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 rounded-md">
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-5xl mt-8">
            <a href="<?php echo htmlspecialchars($dashboard_url); ?>" class="inline-flex items-center text-blue-600 hover:underline mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Dashboard
            </a>

            <?php if ($record_found): ?>
                <h2 class="text-3xl font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($title); ?></h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg shadow-sm">
                        <tbody>
                            <?php foreach ($record as $key => $value): ?>
                                <tr class="border-b last:border-b-0 hover:bg-gray-50">
                                    <td class="py-3 px-4 text-left text-sm font-medium text-gray-600 uppercase tracking-wider"><?php echo htmlspecialchars($key); ?></td>
                                    <td class="py-3 px-4 text-sm text-gray-800"><?php echo htmlspecialchars($value); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-6 bg-red-50 rounded-lg text-center text-red-600 font-semibold shadow-inner">
                    Record not found or invalid request.
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    // This script is for the profile dropdown functionality
    document.addEventListener('DOMContentLoaded', function() {
        const profileIcon = document.getElementById('profile-icon');
        const profileDropdown = document.getElementById('profile-details-dropdown');
        
        if (profileIcon && profileDropdown) {
            profileIcon.addEventListener('click', function(event) {
                event.stopPropagation();
                profileDropdown.toggleAttribute('hidden');
            });
            
            document.addEventListener('click', function(event) {
                if (!profileIcon.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.setAttribute('hidden', '');
                }
            });
        }
    });
    </script>
</body>
</html>