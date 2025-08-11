<?php
session_start();

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in and belongs to the correct category
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['user_category']) !== 'community pharmacist') {
    $_SESSION['login_error'] = "Access denied. Please sign in with a Community Pharmacist account.";
    header("Location: signin.php");
    exit();
}

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    // Return JSON for AJAX, or redirect for non-AJAX
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => 'Database connection failed. Please try again later.']);
        exit();
    } else {
        $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Database connection failed. Please try again later.'];
        header("Location: index.php");
        exit();
    }
}

// --- Process Form Submission - This block only runs when the form is submitted via POST ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect all fields from the form based on your table structure
    $name_of_facility = trim($_POST['name_of_facility'] ?? '');
    $address_of_facility = trim($_POST['address_of_facility'] ?? '');
    $name_of_medicine = trim($_POST['name_of_medicine'] ?? '');
    $strength = trim($_POST['strength'] ?? '');
    $dosage_form = trim($_POST['dosage_form'] ?? '');
    $received_from = trim($_POST['received_from'] ?? '');
    $patient_address = trim($_POST['patient_address'] ?? '');
    $patient_phone_number = trim($_POST['patient_phone_number'] ?? '');
    $quantity_received = (int)($_POST['quantity_received'] ?? 0);
    $quantity_dispensed = (int)($_POST['quantity_dispensed'] ?? 0);
    $balance = (int)($_POST['balance'] ?? 0);
    $name_of_prescriber = trim($_POST['name_of_prescriber'] ?? '');
    $registration_number_of_prescriber = trim($_POST['registration_number_of_prescriber'] ?? '');
    $name_of_supt_pharmacist = trim($_POST['name_of_supt_pharmacist'] ?? '');
    $registration_number_of_pharmacist = trim($_POST['registration_number_of_pharmacist'] ?? '');

    $username = $_SESSION['username'] ?? 'default_user';

    // Basic Validation
    if (empty($name_of_facility) || empty($name_of_medicine)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in required fields (Facility, Medicine).']);
    } else {
        // Use a prepared statement for inserting data into the 'communitypharmacy' table
        $sql = "INSERT INTO communitypharmacy (
            `Name of Facility`, `Address of Facility`, `Name of Medicine`, `Strength`, `Dosage Form`,
            `Received from`, `Patient Address`, `Patient Phone Number`, `Quantity Received`,
            `Quantity Dispensed`, `Balance`, `Name of Prescriber`, `Registration Number of Prescriber`,
            `Name of Supt. Pharmacist`, `Registration Number of Pharmacist`, `Date`, `username`
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
        
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            error_log("Failed to prepare statement: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'An internal error occurred. Please try again later.']);
        } else {
            // Corrected and verified: 16 variables and 16 type specifiers.
            $stmt->bind_param("ssssssssiiisssss",
                $name_of_facility,
                $address_of_facility,
                $name_of_medicine,
                $strength,
                $dosage_form,
                $received_from,
                $patient_address,
                $patient_phone_number,
                $quantity_received,
                $quantity_dispensed,
                $balance,
                $name_of_prescriber,
                $registration_number_of_prescriber,
                $name_of_supt_pharmacist,
                $registration_number_of_pharmacist,
                $username
            );

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Record added successfully!']);
            } else {
                error_log("Error executing statement: " . $stmt->error);
                echo json_encode(['success' => false, 'message' => 'Error adding record: ' . $stmt->error]);
            }
            $stmt->close();
        }
    }
    // Always exit after sending a JSON response
    exit();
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
    <title>Add Record - Community Pharmacist</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
        input:focus, textarea:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.5);
            border-color: #4299e1;
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-green-800 text-white p-4 shadow-md">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold">Community Pharmacist</h1>
            <nav class="flex space-x-4">
                <a href="index.php" class="bg-green-700 hover:bg-green-900 text-white font-semibold py-2 px-4 rounded-md transition duration-300 ease-in-out">
                    Back to Dashboard
                </a>
                <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-4 rounded-md transition duration-300 ease-in-out">
                    Logout
                </a>
            </nav>
        </div>
    </header>
    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-lg mx-auto">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Add Record (Community Pharmacist)</h2>

            <div id="form-message" class="hidden px-4 py-3 rounded relative mb-4">
                <span class="block sm:inline" id="message-text"></span>
            </div>

            <form id="addRecordForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
                <div>
                    <label for="name_of_facility" class="block text-sm font-medium text-gray-700 mb-1">Name of Facility</label>
                    <input type="text" id="name_of_facility" name="name_of_facility" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="address_of_facility" class="block text-sm font-medium text-gray-700 mb-1">Address of Facility</label>
                    <input type="text" id="address_of_facility" name="address_of_facility"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="name_of_medicine" class="block text-sm font-medium text-gray-700 mb-1">Name of Medicine</label>
                    <input type="text" id="name_of_medicine" name="name_of_medicine" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="strength" class="block text-sm font-medium text-gray-700 mb-1">Strength</label>
                    <input type="text" id="strength" name="strength"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="dosage_form" class="block text-sm font-medium text-gray-700 mb-1">Dosage Form</label>
                    <input type="text" id="dosage_form" name="dosage_form"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="received_from" class="block text-sm font-medium text-gray-700 mb-1">Received from</label>
                    <input type="text" id="received_from" name="received_from"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="patient_address" class="block text-sm font-medium text-gray-700 mb-1">Patient Address</label>
                    <input type="text" id="patient_address" name="patient_address"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="patient_phone_number" class="block text-sm font-medium text-gray-700 mb-1">Patient Phone Number</label>
                    <input type="text" id="patient_phone_number" name="patient_phone_number"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="quantity_received" class="block text-sm font-medium text-gray-700 mb-1">Quantity Received</label>
                    <input type="number" id="quantity_received" name="quantity_received" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="quantity_dispensed" class="block text-sm font-medium text-gray-700 mb-1">Quantity Dispensed</label>
                    <input type="number" id="quantity_dispensed" name="quantity_dispensed" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="balance" class="block text-sm font-medium text-gray-700 mb-1">Balance</label>
                    <input type="number" id="balance" name="balance" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="name_of_prescriber" class="block text-sm font-medium text-gray-700 mb-1">Name of Prescriber</label>
                    <input type="text" id="name_of_prescriber" name="name_of_prescriber"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="registration_number_of_prescriber" class="block text-sm font-medium text-gray-700 mb-1">Registration Number of Prescriber</label>
                    <input type="text" id="registration_number_of_prescriber" name="registration_number_of_prescriber"
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="name_of_supt_pharmacist" class="block text-sm font-medium text-gray-700 mb-1">Name of Supt. Pharmacist</label>
                    <input type="text" id="name_of_supt_pharmacist" name="name_of_supt_pharmacist" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                <div>
                    <label for="registration_number_of_pharmacist" class="block text-sm font-medium text-gray-700 mb-1">Registration Number of Pharmacist</label>
                    <input type="text" id="registration_number_of_pharmacist" name="registration_number_of_pharmacist" required
                            class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <button type="submit" id="submitButton"
                             class="w-full flex justify-center items-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                        <span id="buttonText">Add Record</span>
                        <svg id="loadingSpinner" class="hidden animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('addRecordForm');
            const submitButton = document.getElementById('submitButton');
            const buttonText = document.getElementById('buttonText');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const formMessage = document.getElementById('form-message');
            const messageText = document.getElementById('message-text');

            form.addEventListener('submit', function(event) {
                // Prevent default form submission
                event.preventDefault(); 
                
                // Show spinner and disable the button
                buttonText.classList.add('hidden');
                loadingSpinner.classList.remove('hidden');
                submitButton.disabled = true;
                
                // Get form data
                const formData = new FormData(form);
                
                fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest' // Indicate an AJAX request
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok.');
                    }
                    return response.json();
                })
                .then(data => {
                    // Hide spinner and re-enable the button
                    buttonText.classList.remove('hidden');
                    loadingSpinner.classList.add('hidden');
                    submitButton.disabled = false;
                    
                    // Handle server response
                    if (data.success) {
                        // Success: Display message and redirect
                        formMessage.classList.remove('hidden', 'bg-red-100', 'border-red-400', 'text-red-700');
                        formMessage.classList.add('bg-green-100', 'border-green-400', 'text-green-700');
                        messageText.textContent = data.message;
                        // Redirect after a short delay to allow the user to see the success message
                        setTimeout(() => {
                            window.location.href = 'index.php';
                        }, 1500); 
                    } else {
                        // Failure: Display error message
                        formMessage.classList.remove('hidden', 'bg-green-100', 'border-green-400', 'text-green-700');
                        formMessage.classList.add('bg-red-100', 'border-red-400', 'text-red-700');
                        messageText.textContent = data.message;
                    }
                })
                .catch(error => {
                    console.error('Error submitting form:', error);
                    // Handle network or other errors
                    buttonText.classList.remove('hidden');
                    loadingSpinner.classList.add('hidden');
                    submitButton.disabled = false;
                    formMessage.classList.remove('hidden', 'bg-green-100', 'border-green-400', 'text-green-700');
                    formMessage.classList.add('bg-red-100', 'border-red-400', 'text-red-700');
                    messageText.textContent = 'An error occurred. Please check your connection and try again.';
                });
            });
        });
    </script>
</body>
</html>