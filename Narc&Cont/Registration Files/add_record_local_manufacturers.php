<?php
session_start();

// Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in and belongs to the correct category
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['user_category']) !== 'local manufacturers') {
    $_SESSION['login_error'] = "Access denied. Please sign in with a Local Manufacturers account.";
    header("Location: signin.php");
    exit();
}

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Database connection failed. Please try again later.'];
    header("Location: index.php"); // Redirect immediately on DB connection failure
    exit();
}

$message = null;
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    unset($_SESSION['form_message']); // Clear the message after displaying
}

$username = $_SESSION['username'] ?? 'default_user';
$user_category = $_SESSION['user_category'] ?? 'default_category';
$user_role = $_SESSION['user_role'] ?? 'user';

// Process Form Submission - This block only runs when the form is submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_record'])) {
    // Collect all fields from the form using their EXACT names from the var_dump output
    $name_of_local_manufacturer = trim($_POST['Name_of_Local_Manufacturer'] ?? '');
    $address_of_local_manufacturer_facility = trim($_POST['Address_of_Local_Manufacturer_Facility'] ?? '');
    $name_of_active_pharmaceutical_ingredient = trim($_POST['Name_of_Active_Pharmaceutical_Ingredient'] ?? '');
    $batch_number = trim($_POST['Batch_Number'] ?? '');
    $manufacturing_date = trim($_POST['Manufacturing_Date'] ?? '');
    $expiry_date = trim($_POST['Expiry_Date'] ?? '');
    $country_of_origin = trim($_POST['Country_of_Origin'] ?? '');
    $quantity_imported_kg = (float)($_POST['Quantity_Imported(Kg)'] ?? 0.0); // Note: Parentheses preserved
    $quantity_used_per_batch_kg = (float)($_POST['Quantity_Used_per_Batch(Kg)'] ?? 0.0); // Note: Parentheses preserved
    $purpose = trim($_POST['Purpose'] ?? '');
    $batch_number_of_finished_product = trim($_POST['Batch_Number_of_Finished_Product'] ?? '');
    $manufacturing_date_of_finished_product = trim($_POST['Manufacturing_Date_of_Finished_Product'] ?? '');
    $expiry_date_of_finished_product = trim($_POST['Expiry_Date_of_Finished_Product'] ?? '');
    $loss_kg = (float)($_POST['Loss(Kg)'] ?? 0.0); // Note: Parentheses preserved
    $adjustments_kg = (float)($_POST['Adjustments(Kg)'] ?? 0.0); // Note: Parentheses preserved
    $balance_kg = (float)($_POST['Balance(Kg)'] ?? 0.0); // Note: Parentheses preserved
    $name_of_supt_pharmacist = trim($_POST['Name_of_Supt__Pharmacist'] ?? ''); // Note: Double underscore
    $reg_number_of_supt_pharmacist = trim($_POST['Reg_Number_of_Supt__Pharmacist'] ?? ''); // Note: Double underscore
    $remarks = trim($_POST['Remarks'] ?? '');

    // Corrected Validation logic: Check if the trimmed string is empty for required fields
    if (
        empty($name_of_local_manufacturer) || empty($address_of_local_manufacturer_facility) || empty($name_of_active_pharmaceutical_ingredient) ||
        empty($batch_number) || empty($manufacturing_date) || empty($expiry_date) ||
        trim((string)($_POST['Quantity_Imported(Kg)'] ?? '')) === '' || // Check original $_POST value for emptiness
        trim((string)($_POST['Quantity_Used_per_Batch(Kg)'] ?? '')) === '' ||
        trim((string)($_POST['Balance(Kg)'] ?? '')) === '' ||
        empty($name_of_supt_pharmacist) || empty($reg_number_of_supt_pharmacist)
    ) {
        $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Please fill in all required fields for Local Manufacturers.'];
    } else {
        // Use prepared statement for inserting data into 'localmanufacturers' table
        $sql = "INSERT INTO localmanufacturers (
            `Name of Local Manufacturer`, `Address of Local Manufacturer Facility`, `Name of Active Pharmaceutical Ingredient`,
            `Batch Number`, `Manufacturing Date`, `Expiry Date`, `Country of Origin`, `Quantity Imported(Kg)`,
            `Quantity Used per Batch(Kg)`, `Purpose`, `Batch Number of Finished Product`, `Manufacturing Date of Finished Product`,
            `Expiry Date of Finished Product`, `Loss(Kg)`, `Adjustments(Kg)`, `Balance(Kg)`,
            `Name of Supt. Pharmacist`, `Reg Number of Supt. Pharmacist`, `Remarks`, `username`, `Date`
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"; // 20 placeholders + NOW()

        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            error_log("Failed to prepare statement: " . $conn->error);
            $_SESSION['form_message'] = ['type' => 'error', 'text' => 'An internal error occurred. Please try again later.'];
        } else {
            // Bind parameters based on your table's field types and order (20 parameters)
            // s: string, i: integer, d: double/float
            // sssssssdsssdsssdssss (14 strings, 6 doubles) - This type string is correct for 20 parameters
            $stmt->bind_param("sssssssdsssdsssdssss",
                $name_of_local_manufacturer,
                $address_of_local_manufacturer_facility,
                $name_of_active_pharmaceutical_ingredient,
                $batch_number,
                $manufacturing_date,
                $expiry_date,
                $country_of_origin,
                $quantity_imported_kg,
                $quantity_used_per_batch_kg,
                $purpose,
                $batch_number_of_finished_product,
                $manufacturing_date_of_finished_product,
                $expiry_date_of_finished_product,
                $loss_kg,
                $adjustments_kg,
                $balance_kg,
                $name_of_supt_pharmacist,
                $reg_number_of_supt_pharmacist,
                $remarks,
                $username
            );

            if ($stmt->execute()) {
                $_SESSION['form_message'] = ['type' => 'success', 'text' => 'Record added successfully!'];
                header("Location: index.php"); // Redirect to the dashboard after successful submission
                exit();
            } else {
                error_log("Error executing statement: " . $stmt->error);
                $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Error adding record: ' . $stmt->error];
            }
            $stmt->close();
        }
    }
    // Redirect to current page on validation/DB error to show message
    header("Location: add_record_local_manufacturers.php");
    exit();
} // End of POST request processing block

// Close database connection
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Local Manufacturers Record</title>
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
        .profile-dropdown {
            display: none;
        }
        .profile-dropdown.show {
            display: block;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-green-800 text-white p-4 shadow-md w-full">
        <div class="container mx-auto flex items-center justify-between relative">
            <div class="flex items-start space-x-4">
                <img src="nafdaclogo.jpg" alt="NAFDAC Logo" class="h-20 w-auto rounded-md">
                <a href="index.php" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-4 rounded-md transition duration-300 ease-in-out text-center self-center">
                    Back to Dashboard
                </a>
            </div>

            <div class="absolute inset-x-0 top-0 flex justify-center mt-4">
                <h1 class="text-2xl font-bold">Local Manufacturers</h1>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-white text-opacity-75 hidden sm:inline">Welcome, <?php echo htmlspecialchars($username); ?>!</span>
                <div class="relative">
                    <button id="profile-icon" class="flex items-center justify-center w-10 h-10 rounded-full bg-green-700 hover:bg-green-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </button>
                    
                    <div id="profile-details-dropdown" class="profile-dropdown absolute right-0 mt-2 w-64 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-10 p-2">
                        <div class="p-2 border-b">
                            <a href="profile.php" class="block text-sm font-semibold text-gray-800 hover:bg-gray-100 rounded-md py-1 px-2 transition-colors">
                                <?php echo htmlspecialchars($username); ?>
                            </a>
                            <p class="text-xs text-gray-500 mt-1 px-2"><?php echo htmlspecialchars($user_category); ?></p>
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

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-lg">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Add Local Manufacturers Record</h2>

            <?php if ($message): ?>
                <div class="<?php echo $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($message['text']); ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
                <div>
                    <label for="name_of_local_manufacturer" class="block text-sm font-medium text-gray-700 mb-1">Name of Local Manufacturer</label>
                    <input type="text" id="name_of_local_manufacturer" name="Name_of_Local_Manufacturer" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="address_of_local_manufacturer_facility" class="block text-sm font-medium text-gray-700 mb-1">Address of Local Manufacturer Facility</label>
                    <textarea id="address_of_local_manufacturer_facility" name="Address_of_Local_Manufacturer_Facility" rows="2" required
                                 class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"></textarea>
                </div>

                <div>
                    <label for="name_of_active_pharmaceutical_ingredient" class="block text-sm font-medium text-gray-700 mb-1">Name of Active Pharmaceutical Ingredient</label>
                    <input type="text" id="name_of_active_pharmaceutical_ingredient" name="Name_of_Active_Pharmaceutical_Ingredient" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="batch_number" class="block text-sm font-medium text-gray-700 mb-1">Batch Number (API)</label>
                    <input type="text" id="batch_number" name="Batch_Number" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="manufacturing_date" class="block text-sm font-medium text-gray-700 mb-1">Manufacturing Date (API)</label>
                    <input type="date" id="manufacturing_date" name="Manufacturing_Date" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date (API)</label>
                    <input type="date" id="expiry_date" name="Expiry_Date" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="country_of_origin" class="block text-sm font-medium text-gray-700 mb-1">Country of Origin</label>
                    <input type="text" id="country_of_origin" name="Country_of_Origin"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="quantity_imported_kg" class="block text-sm font-medium text-gray-700 mb-1">Quantity Imported (Kg)</label>
                    <input type="number" id="quantity_imported_kg" name="Quantity_Imported(Kg)" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="quantity_used_per_batch_kg" class="block text-sm font-medium text-gray-700 mb-1">Quantity Used per Batch (Kg)</label>
                    <input type="number" id="quantity_used_per_batch_kg" name="Quantity_Used_per_Batch(Kg)" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="purpose" class="block text-sm font-medium text-gray-700 mb-1">Purpose</label>
                    <input type="text" id="purpose" name="Purpose"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="batch_number_of_finished_product" class="block text-sm font-medium text-gray-700 mb-1">Batch Number of Finished Product</label>
                    <input type="text" id="batch_number_of_finished_product" name="Batch_Number_of_Finished_Product"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="manufacturing_date_of_finished_product" class="block text-sm font-medium text-gray-700 mb-1">Manufacturing Date of Finished Product</label>
                    <input type="date" id="manufacturing_date_of_finished_product" name="Manufacturing_Date_of_Finished_Product"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="expiry_date_of_finished_product" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date of Finished Product</label>
                    <input type="date" id="expiry_date_of_finished_product" name="Expiry_Date_of_Finished_Product"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="loss_kg" class="block text-sm font-medium text-gray-700 mb-1">Loss (Kg)</label>
                    <input type="number" id="loss_kg" name="Loss(Kg)" min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="adjustments_kg" class="block text-sm font-medium text-gray-700 mb-1">Adjustments (Kg)</label>
                    <input type="number" id="adjustments_kg" name="Adjustments(Kg)" min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="balance_kg" class="block text-sm font-medium text-gray-700 mb-1">Balance (Kg)</label>
                    <input type="number" id="balance_kg" name="Balance(Kg)" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="name_of_supt_pharmacist" class="block text-sm font-medium text-gray-700 mb-1">Name of Supt. Pharmacist</label>
                    <input type="text" id="name_of_supt_pharmacist" name="Name_of_Supt__Pharmacist" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="reg_number_of_supt_pharmacist" class="block text-sm font-medium text-gray-700 mb-1">Reg Number of Supt. Pharmacist</label>
                    <input type="text" id="reg_number_of_supt_pharmacist" name="Reg_Number_of_Supt__Pharmacist" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="Remarks" rows="3"
                                 class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"></textarea>
                </div>

                <div>
                    <button type="submit" name="submit_record"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-lg font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                        Submit Record
                    </button>
                </div>
            </form>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const profileIcon = document.getElementById('profile-icon');
            const profileDropdown = document.getElementById('profile-details-dropdown');

            // Toggle profile dropdown visibility
            profileIcon.addEventListener('click', function(event) {
                event.stopPropagation(); // Prevents the document click from firing immediately
                profileDropdown.classList.toggle('show');
            });
            
            // Hide profile dropdown if user clicks outside of it
            document.addEventListener('click', function(event) {
                if (!profileIcon.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.remove('show');
                }
            });
        });
    </script>
</body>
</html>