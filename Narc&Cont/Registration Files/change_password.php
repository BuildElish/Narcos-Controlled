<?php
session_start();

// Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['login_error'] = "Please sign in to change your password.";
    header("Location: signin.php");
    exit();
}

$username = $_SESSION['username'];
$message = null;
$show_verification_form = false;

// Generate a simple math CAPTCHA
if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = [
        'num1' => rand(1, 9),
        'num2' => rand(1, 9),
        'operator' => '+',
    ];
    $_SESSION['captcha']['answer'] = $_SESSION['captcha']['num1'] + $_SESSION['captcha']['num2'];
}

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- Check for an existing session message ---
if (isset($_SESSION['change_password_message'])) {
    $message = $_SESSION['change_password_message'];
    unset($_SESSION['change_password_message']);
}

// --- Handle Form Submissions ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- Step 1: Request Password Change with CAPTCHA ---
    if (isset($_POST['request_change'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $captcha_answer = $_POST['captcha_answer'];

        // Validate CAPTCHA
        if ($captcha_answer != $_SESSION['captcha']['answer']) {
            $_SESSION['change_password_message'] = ['type' => 'error', 'text' => 'Incorrect CAPTCHA answer.'];
            header("Location: change_password.php");
            exit();
        }

        // Validate passwords match
        if ($new_password !== $confirm_password) {
            $_SESSION['change_password_message'] = ['type' => 'error', 'text' => 'New passwords do not match.'];
            header("Location: change_password.php");
            exit();
        }

        // Fetch current password hash from database
        $get_hash_sql = "SELECT password_hash, email_address FROM users WHERE username = ?";
        $stmt = $conn->prepare($get_hash_sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($current_password, $user['password_hash'])) {
            // All checks passed, generate and send verification code
            $verification_code = bin2hex(random_bytes(8)); // 16-character hex code
            $_SESSION['verification_code'] = $verification_code;
            $_SESSION['verification_code_expires'] = time() + (10 * 60); // Code expires in 10 minutes
            $_SESSION['new_password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);

            // Placeholder for sending email
            // For a real app, use a reliable library like PHPMailer
            $to = $user['email_address'];
            $subject = "Password Change Verification Code";
            $message_body = "Your password change verification code is: " . $verification_code . "\n\nThis code will expire in 10 minutes.";
            $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'];

            // mail($to, $subject, $message_body, $headers);

            $_SESSION['change_password_message'] = ['type' => 'info', 'text' => 'A verification code has been sent to your email. Please check your inbox and enter it below.'];
            $show_verification_form = true;
            unset($_SESSION['captcha']); // Invalidate CAPTCHA after use

        } else {
            $_SESSION['change_password_message'] = ['type' => 'error', 'text' => 'The current password you entered is incorrect.'];
        }
        header("Location: change_password.php");
        exit();
    }

    // --- Step 2: Verify Code and Update Password ---
    if (isset($_POST['verify_code'])) {
        $user_code = trim($_POST['verification_code']);

        if ($user_code === $_SESSION['verification_code'] && time() < $_SESSION['verification_code_expires']) {
            // Code is valid, update the password
            $new_password_hash = $_SESSION['new_password_hash'];
            $update_sql = "UPDATE users SET password_hash = ? WHERE username = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("ss", $new_password_hash, $username);
            
            if ($stmt->execute()) {
                $_SESSION['settings_message'] = ['type' => 'success', 'text' => 'Your password has been changed successfully.'];
                unset($_SESSION['verification_code'], $_SESSION['verification_code_expires'], $_SESSION['new_password_hash']);
                header("Location: settings.php");
                exit();
            } else {
                $_SESSION['change_password_message'] = ['type' => 'error', 'text' => 'Failed to update password. Please try again.'];
            }
            $stmt->close();
        } else {
            $_SESSION['change_password_message'] = ['type' => 'error', 'text' => 'Invalid or expired verification code.'];
        }
        header("Location: change_password.php");
        exit();
    }
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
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

    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md mt-8 mb-4">
        <h2 class="text-3xl font-bold text-center text-gray-800">Change Password</h2>
        <p class="text-center text-gray-600 mt-2">A two-step verification is required to update your password.</p>
    </div>

    <?php if ($message): ?>
        <div class="<?php echo $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : ($message['type'] === 'info' ? 'bg-blue-100 border-blue-400 text-blue-700' : 'bg-red-100 border-red-400 text-red-700'); ?> px-4 py-3 rounded relative w-full max-w-md mb-4" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($message['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <?php if (!isset($_SESSION['verification_code'])): ?>
            <form action="change_password.php" method="POST" class="space-y-6">
                <input type="hidden" name="request_change" value="1">
                
                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                    <input type="password" id="new_password" name="new_password" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="captcha_answer" class="block text-sm font-medium text-gray-700 mb-1">
                        What is <?php echo $_SESSION['captcha']['num1'] . ' ' . $_SESSION['captcha']['operator'] . ' ' . $_SESSION['captcha']['num2']; ?>?
                    </label>
                    <input type="text" id="captcha_answer" name="captcha_answer" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150 ease-in-out">
                        Send Verification Code
                    </button>
                </div>
            </form>
        <?php else: ?>
            <form action="change_password.php" method="POST" class="space-y-6">
                <input type="hidden" name="verify_code" value="1">
                
                <div>
                    <label for="verification_code" class="block text-sm font-medium text-gray-700 mb-1">Verification Code</label>
                    <input type="text" id="verification_code" name="verification_code" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <p class="mt-2 text-sm text-gray-500">The code was sent to your registered email address.</p>
                </div>
                
                <div>
                    <button type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition duration-150 ease-in-out">
                        Verify and Change Password
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <div class="mt-8 text-center">
            <a href="settings.php" class="inline-block px-6 py-2 border border-transparent text-base font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700 transition duration-150 ease-in-out">
                Back to Settings
            </a>
        </div>
    </div>
</body>
</html>