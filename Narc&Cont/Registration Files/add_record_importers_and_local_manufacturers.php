<?php
session_start();

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in and belongs to the correct category
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['user_category']) !== 'importers and local manufacturers') {
    $_SESSION['login_error'] = "Access denied. Please sign in with an Importers and Local Manufacturers account.";
    header("Location: signin.php");
    exit();
}

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Database connection failed. Please try again later.'];
    header("Location: index.php"); // Redirect immediately on DB connection failure
    exit();
}

// Initialize message variable
$message = null;
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    unset($_SESSION['form_message']); // Clear the message after displaying
}

// --- Process Form Submission - This block only runs when the form is submitted via POST ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_record'])) {

    // --- Retrieve and Sanitize Input Data from the new `name` attributes ---
    $name_of_importer_local_manufacturer = trim($_POST['name_of_importer_local_manufacturer'] ?? '');
    $address_of_importer_or_local_manufacturer = trim($_POST['address_of_importer_or_local_manufacturer'] ?? '');
    $name_of_medicine = trim($_POST['name_of_medicine'] ?? '');
    $strength = trim($_POST['strength'] ?? '');
    $dosage_form = trim($_POST['dosage_form'] ?? '');
    $brand_name = trim($_POST['brand_name'] ?? '');
    $unit_of_issue = trim($_POST['unit_of_issue'] ?? '');
    $country_of_origin = trim($_POST['country_of_origin'] ?? '');
    $quantity_imported_manufactured_pack = (int)($_POST['qty_imported_pack'] ?? 0);
    $quantity_imported_manufactured_kg = (float)($_POST['qty_imported_kg'] ?? 0.0);
    $batch_number = trim($_POST['batch_number'] ?? '');
    $manufacture_date = trim($_POST['manufacture_date'] ?? '');
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $quantity_sold_pack = (int)($_POST['qty_sold_pack'] ?? 0);
    $quantity_sold_kg = (float)($_POST['qty_sold_kg'] ?? 0.0);
    $loss_kg = (float)($_POST['loss_kg'] ?? 0.0);
    $adjustments_kg = (float)($_POST['adjustments_kg'] ?? 0.0);
    $balance_pack = (int)($_POST['balance_pack'] ?? 0);
    $balance_kg = (float)($_POST['balance_kg'] ?? 0.0);
    $name_of_supt_pharmacist = trim($_POST['name_of_supt_pharmacist'] ?? '');
    $registration_number_of_supt_pharmacist = trim($_POST['registration_number_of_supt_pharmacist'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $username = $_SESSION['username'] ?? 'default_user';

    // --- Basic Validation with the corrected variable names ---
    if (empty($name_of_importer_local_manufacturer) || empty($address_of_importer_or_local_manufacturer) || empty($name_of_medicine) || empty($name_of_supt_pharmacist) || empty($registration_number_of_supt_pharmacist)) {
        $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Please fill in all required fields (marked with an *).'];
    } else {
        // --- Use a Prepared Statement with the CORRECT column names from your database ---
        $sql = "INSERT INTO importerslocalmanufacturers (
            `Name of Importer/Local Manufacturer`, `Address of Importer or Local Manufacturer`, `Name of Medicine`, `Strength`,
            `Dosage Form`, `Brand Name`, `Unit of Issue`, `Country of Origin`, `Quantity Imported/Manufactured(Pack)`,
            `Quantity Imported/Manufactured(Kg)`, `Batch Number`, `Manufacture Date`, `Expiry Date`,
            `Quantity Sold(Pack)`, `Quantity Sold(Kg)`, `Loss(Kg)`, `Adjustments(Kg)`, `Balacne(Pack)`,
            `Balance(Kg)`, `Name of Supt. Pharmacist`, `Registration Number of Supt. Pharmacist`, `Remarks`, `username`, `Date`
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"; // 23 placeholders

        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            error_log("Failed to prepare statement: " . $conn->error);
            $_SESSION['form_message'] = ['type' => 'error', 'text' => 'An internal error occurred. Please try again later.'];
        } else {
            // Correct bind_param string for 23 variables
            // s: string, i: integer, d: double/float
            // ssssssssidsdsdddiidssss (15 strings, 4 integers, 4 doubles)
            $stmt->bind_param("ssssssssidsdsdddiidssss",
                $name_of_importer_local_manufacturer,
                $address_of_importer_or_local_manufacturer,
                $name_of_medicine,
                $strength,
                $dosage_form,
                $brand_name,
                $unit_of_issue,
                $country_of_origin,
                $quantity_imported_manufactured_pack,
                $quantity_imported_manufactured_kg,
                $batch_number,
                $manufacture_date,
                $expiry_date,
                $quantity_sold_pack,
                $quantity_sold_kg,
                $loss_kg,
                $adjustments_kg,
                $balance_pack,
                $balance_kg,
                $name_of_supt_pharmacist,
                $registration_number_of_supt_pharmacist,
                $remarks,
                $username
            );

            if ($stmt->execute()) {
                $_SESSION['form_message'] = ['type' => 'success', 'text' => 'Record added successfully!'];
                header("Location: index.php"); // Redirect to dashboard on success
                exit();
            } else {
                error_log("Error executing statement: " . $stmt->error);
                $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Error adding record: ' . $stmt->error];
            }
            $stmt->close();
        }
    }
    // Redirect to current page on validation/DB error to show message
    header("Location: add_record_importers_and_local_manufacturers.php");
    exit();
} // End of POST request processing block

// Close database connection before rendering HTML
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Importers & Local Manufacturers Record</title>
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
<body class="min-h-screen flex flex-col">
    <header class="bg-green-800 text-white p-4 shadow-md">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-2xl font-bold">Importers & Local Manufacturers</h1>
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
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Add Importers & Local Manufacturers Record</h2>

            <?php if ($message): ?>
                <div class="<?php echo $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($message['text']); ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
                <div>
                    <label for="name_of_importer" class="block text-sm font-medium text-gray-700 mb-1">Name of Importer/Local Manufacturer</label>
                    <input type="text" id="name_of_importer" name="name_of_importer_local_manufacturer" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
                
                <div>
                    <label for="address_of_importer" class="block text-sm font-medium text-gray-700 mb-1">Address of Importer or Local Manufacturer</label>
                    <input type="text" id="address_of_importer" name="address_of_importer_or_local_manufacturer" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="medicine_name" class="block text-sm font-medium text-gray-700 mb-1">Name of Medicine</label>
                    <input type="text" id="medicine_name" name="name_of_medicine" required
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
                    <label for="brand_name" class="block text-sm font-medium text-gray-700 mb-1">Brand Name</label>
                    <input type="text" id="brand_name" name="brand_name"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="unit_of_issue" class="block text-sm font-medium text-gray-700 mb-1">Unit of Issue</label>
                    <input type="text" id="unit_of_issue" name="unit_of_issue"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="country_of_origin" class="block text-sm font-medium text-gray-700 mb-1">Country of Origin</label>
                    <input type="text" id="country_of_origin" name="country_of_origin"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_imported_pack" class="block text-sm font-medium text-gray-700 mb-1">Quantity Imported/Manufactured (Pack)</label>
                    <input type="number" id="qty_imported_pack" name="qty_imported_pack" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_imported_kg" class="block text-sm font-medium text-gray-700 mb-1">Quantity Imported/Manufactured (Kg)</label>
                    <input type="number" id="qty_imported_kg" name="qty_imported_kg" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="batch_number" class="block text-sm font-medium text-gray-700 mb-1">Batch Number</label>
                    <input type="text" id="batch_number" name="batch_number"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="manufacture_date" class="block text-sm font-medium text-gray-700 mb-1">Manufacture Date</label>
                    <input type="date" id="manufacture_date" name="manufacture_date"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                    <input type="date" id="expiry_date" name="expiry_date"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_sold_pack" class="block text-sm font-medium text-gray-700 mb-1">Quantity Sold (Pack)</label>
                    <input type="number" id="qty_sold_pack" name="qty_sold_pack" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_sold_kg" class="block text-sm font-medium text-gray-700 mb-1">Quantity Sold (Kg)</label>
                    <input type="number" id="qty_sold_kg" name="qty_sold_kg" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="loss_kg" class="block text-sm font-medium text-gray-700 mb-1">Loss (Kg)</label>
                    <input type="number" id="loss_kg" name="loss_kg" min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="adjustments_kg" class="block text-sm font-medium text-gray-700 mb-1">Adjustments (Kg)</label>
                    <input type="number" id="adjustments_kg" name="adjustments_kg" min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="balance_pack" class="block text-sm font-medium text-gray-700 mb-1">Balance (Pack)</label>
                    <input type="number" id="balance_pack" name="balance_pack" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="balance_kg" class="block text-sm font-medium text-gray-700 mb-1">Balance (Kg)</label>
                    <input type="number" id="balance_kg" name="balance_kg" required min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="pharmacist_name" class="block text-sm font-medium text-gray-700 mb-1">Name of Supt. Pharmacist</label>
                    <input type="text" id="pharmacist_name" name="name_of_supt_pharmacist" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="pharmacist_reg_no" class="block text-sm font-medium text-gray-700 mb-1">Registration Number of Supt. Pharmacist</label>
                    <input type="text" id="pharmacist_reg_no" name="registration_number_of_supt_pharmacist" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3"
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
</body>
</html>