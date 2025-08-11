<?php
session_start();

// Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['login_error'] = "Please sign in to access settings.";
    header("Location: signin.php");
    exit();
}

$username = $_SESSION['username'];
$user_category = $_SESSION['user_category'];
$message = null;

// Check for any session messages
if (isset($_SESSION['settings_message'])) {
    $message = $_SESSION['settings_message'];
    unset($_SESSION['settings_message']);
}

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- Fetch Current User Details to pre-fill form ---
$profile_details = null;
$sql = "SELECT email_address, phone_number, company_name, company_address FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $profile_details = $result->fetch_assoc();
}
$stmt->close();


// --- Handle Profile Update Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    // Note: email_address is no longer updated here
    $phone_number = trim($_POST['phone_number']);
    $company_name = trim($_POST['company_name']);
    $company_address = trim($_POST['company_address']);

    $update_sql = "UPDATE users SET phone_number = ?, company_name = ?, company_address = ? WHERE username = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssss", $phone_number, $company_name, $company_address, $username);
    
    if ($stmt->execute()) {
        $_SESSION['settings_message'] = ['type' => 'success', 'text' => 'Profile updated successfully!'];
    } else {
        $_SESSION['settings_message'] = ['type' => 'error', 'text' => 'Failed to update profile. Please try again.'];
        error_log("Profile Update Error: " . $stmt->error);
    }
    $stmt->close();
    
    header("Location: settings.php");
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings</title>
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
<body class="flex flex-col items-center min-h-screen p-4">
    
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl mt-8 mb-4">
        <h2 class="text-3xl font-bold text-center text-gray-800">Account Settings</h2>
        <p class="text-center text-gray-600 mt-2">Manage your profile and password.</p>
    </div>

    <?php if ($message): ?>
        <div class="<?php echo $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> px-4 py-3 rounded relative w-full max-w-2xl mb-4" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($message['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
        <div class="space-y-8">
            
            <div>
                <h3 class="text-2xl font-bold text-gray-800 border-b pb-2 mb-4">Update Profile Information</h3>
                <form action="settings.php" method="POST" class="space-y-6">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" disabled
                               class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 bg-gray-100 cursor-not-allowed sm:text-sm">
                        <p class="mt-2 text-sm text-gray-500">Your username cannot be changed.</p>
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <input type="text" id="category" name="category" value="<?php echo htmlspecialchars($user_category); ?>" disabled
                               class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 bg-gray-100 cursor-not-allowed sm:text-sm">
                        <p class="mt-2 text-sm text-gray-500">Your category is assigned during registration and cannot be changed.</p>
                    </div>

                    <div>
                        <label for="email_address" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" id="email_address" name="email_address" value="<?php echo htmlspecialchars($profile_details['email_address'] ?? ''); ?>" readonly
                               class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-100 cursor-not-allowed sm:text-sm">
                        <p class="mt-2 text-sm text-gray-500">To change your email, please contact support.</p>
                    </div>

                    <div>
                        <label for="phone_number" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                        <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($profile_details['phone_number'] ?? ''); ?>"
                               class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="company_name" class="block text-sm font-medium text-gray-700 mb-1">Company Name</label>
                        <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($profile_details['company_name'] ?? ''); ?>"
                               class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="company_address" class="block text-sm font-medium text-gray-700 mb-1">Company Address</label>
                        <textarea id="company_address" name="company_address" rows="3"
                                class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"><?php echo htmlspecialchars($profile_details['company_address'] ?? ''); ?></textarea>
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <h3 class="text-2xl font-bold text-gray-800 border-b pb-2 mb-4">Password Management</h3>
                <p class="text-sm text-gray-600 mb-4">For security reasons, changing your password requires an extra verification step.</p>
                <div class="text-center">
                    <a href="change_password.php"
                        class="inline-block w-full py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150 ease-in-out">
                        Change Password
                    </a>
                </div>
            </div>
            
        </div>
        
        <div class="mt-8 text-center">
            <a href="index.php" class="inline-block px-6 py-2 border border-transparent text-base font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700 transition duration-150 ease-in-out">
                Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>