<?php
session_start();

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in and belongs to the correct category
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || strtolower($_SESSION['user_category']) !== 'distributors and wholesalers') {
    $_SESSION['login_error'] = "Access denied. Please sign in with a Distributors and Wholesalers account.";
    header("Location: signin.php");
    exit();
}

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $_SESSION['form_message'] = ['type' => 'error', 'text' => 'Database connection failed. Please try again later.'];
    header("Location: index.php");
    exit();
}

$message = null;
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    unset($_SESSION['form_message']);
}

// Process Form Submission - This block only runs when the form is submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_record'])) {

    // Collect all fields from the form using their EXACT HTML 'name' attributes
    // Your server correctly converts names with spaces to underscores.
    // e.g., 'Name of Facility' becomes $_POST['Name_of_Facility']
    $name_of_facility = trim($_POST['Name_of_Facility'] ?? '');
    $location_of_facility = trim($_POST['Location_of_Facility'] ?? '');
    $type_of_facility = trim($_POST['Type_of_Facility'] ?? '');
    $name_of_medicine = trim($_POST['Name_of_Medicine'] ?? '');
    $strength = trim($_POST['Strength'] ?? '');
    $dosage_form = trim($_POST['Dosage_Form'] ?? '');
    $unit_of_issue = trim($_POST['Unit_of_Issue'] ?? '');
    $invoice_number = trim($_POST['Invoice_Number'] ?? '');
    $name_of_person_issued_to = trim($_POST['Name_of_Person_Issued_to'] ?? '');
    $address_of_person_issued_to = trim($_POST['Address_of_Person_Issued_to'] ?? '');
    $batch_number = trim($_POST['Batch_Number'] ?? '');
    $expiry_date = trim($_POST['Expiry_Date'] ?? '');
    $quantity_received = $_POST['Quantity_Received'] ?? '';
    $quantity_issued_sold = $_POST['Quantity_Issued/Sold'] ?? '';
    $losses_kg = $_POST['Losses(Kg)'] ?? '';
    $adjustments = trim($_POST['Adjustments'] ?? '');
    $stock_balance = $_POST['Stock_Balance'] ?? '';
    $name_of_pharmacist = trim($_POST['Name_of_Pharmacist'] ?? '');
    $registration_number_of_pharmacist = trim($_POST['Registration_Number_of_Pharmacist'] ?? '');
    $remarks = trim($_POST['Remarks'] ?? '');
    
    $username = $_SESSION['username'] ?? 'default_user';

    // Basic Validation: A field is considered empty if it's completely missing or an empty string.
    if (
        empty($name_of_facility) ||
        empty($location_of_facility) ||
        empty($name_of_medicine) ||
        (trim((string)$quantity_received) === '') || 
        (trim((string)$quantity_issued_sold) === '') ||
        (trim((string)$stock_balance) === '') ||
        empty($name_of_pharmacist) ||
        empty($registration_number_of_pharmacist)
    ) {
        $message = ['type' => 'error', 'text' => 'Please fill in all required fields (Facility Name, Location, Medicine Name, Quantities, Stock Balance, Pharmacist Name & Reg. No.).'];
    } else {
        // All required fields are present, now convert numeric fields
        $quantity_received_int = (int)$quantity_received;
        $quantity_issued_sold_int = (int)$quantity_issued_sold;
        $losses_kg_float = (float)$losses_kg;
        $stock_balance_int = (int)$stock_balance;
        $current_date = date('Y-m-d H:i:s'); // Get current date/time for the 'Date' column

        // Use a prepared statement for inserting data into 'distributorswholesalers' table
        $sql = "INSERT INTO distributorswholesalers (
            `Name of Facility`, `Location of Facility`, `Type of Facility`, `Name of Medicine`, `Strength`,
            `Dosage Form`, `Unit of Issue`, `Invoice Number`, `Name of Person Issued to`, `Address of Person Issued to`,
            `Batch Number`, `Expiry Date`, `Quantity Received`, `Quantity Issued/Sold`, `Losses(Kg)`,
            `Adjustments`, `Stock Balance`, `Name of Pharmacist`, `Registration Number of Pharmacist`, `Remarks`, `username`, `Date`
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; // 22 placeholders

        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            error_log("Failed to prepare statement: " . $conn->error);
            $message = ['type' => 'error', 'text' => 'An internal error occurred. Please try again later.'];
        } else {
            // Bind parameters based on your table's field types and order (22 parameters)
            // s: string, i: integer, d: double/float
            $stmt->bind_param("ssssssssssssiidsisssss",
                $name_of_facility,
                $location_of_facility,
                $type_of_facility,
                $name_of_medicine,
                $strength,
                $dosage_form,
                $unit_of_issue,
                $invoice_number,
                $name_of_person_issued_to,
                $address_of_person_issued_to,
                $batch_number,
                $expiry_date,
                $quantity_received_int,
                $quantity_issued_sold_int,
                $losses_kg_float,
                $adjustments,
                $stock_balance_int,
                $name_of_pharmacist,
                $registration_number_of_pharmacist,
                $remarks,
                $username,
                $current_date // The 22nd variable
            );

            if ($stmt->execute()) {
                $_SESSION['form_message'] = ['type' => 'success', 'text' => 'Record added successfully!'];
                header("Location: index.php");
                exit();
            } else {
                error_log("Error executing statement: " . $stmt->error);
                $message = ['type' => 'error', 'text' => 'Error adding record. Please try again.'];
            }
            $stmt->close();
        }
    }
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
    <title>Add Distributors & Wholesalers Record</title>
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
            <h1 class="text-2xl font-bold">Distributors & Wholesalers</h1>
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
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-lg">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Add Distributors & Wholesalers Record</h2>

            <?php if ($message): ?>
                <div class="<?php echo $message['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($message['text']); ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="space-y-6">
                <div>
                    <label for="facility_name" class="block text-sm font-medium text-gray-700 mb-1">Name of Facility</label>
                    <input type="text" id="facility_name" name="Name of Facility" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="facility_location" class="block text-sm font-medium text-gray-700 mb-1">Location of Facility</label>
                    <input type="text" id="facility_location" name="Location of Facility" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="facility_type" class="block text-sm font-medium text-gray-700 mb-1">Type of Facility</label>
                    <input type="text" id="facility_type" name="Type of Facility"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="medicine_name" class="block text-sm font-medium text-gray-700 mb-1">Name of Medicine</label>
                    <input type="text" id="medicine_name" name="Name of Medicine" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="strength" class="block text-sm font-medium text-gray-700 mb-1">Strength</label>
                    <input type="text" id="strength" name="Strength"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="dosage_form" class="block text-sm font-medium text-gray-700 mb-1">Dosage Form</label>
                    <input type="text" id="dosage_form" name="Dosage Form"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="unit_of_issue" class="block text-sm font-medium text-gray-700 mb-1">Unit of Issue</label>
                    <input type="text" id="unit_of_issue" name="Unit of Issue"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="invoice_number" class="block text-sm font-medium text-gray-700 mb-1">Invoice Number (SRV/SIV)</label>
                    <input type="text" id="invoice_number" name="Invoice Number"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="person_issued_to" class="block text-sm font-medium text-gray-700 mb-1">Name of Person Issued to</label>
                    <input type="text" id="person_issued_to" name="Name of Person Issued to"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="person_issued_to_address" class="block text-sm font-medium text-gray-700 mb-1">Address of Person Issued to</label>
                    <textarea id="person_issued_to_address" name="Address of Person Issued to" rows="2"
                                  class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm"></textarea>
                </div>

                <div>
                    <label for="batch_number" class="block text-sm font-medium text-gray-700 mb-1">Batch Number</label>
                    <input type="text" id="batch_number" name="Batch Number"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                    <input type="date" id="expiry_date" name="Expiry Date"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_received" class="block text-sm font-medium text-gray-700 mb-1">Quantity Received</label>
                    <input type="number" id="qty_received" name="Quantity Received" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="qty_issued_sold" class="block text-sm font-medium text-gray-700 mb-1">Quantity Issued/Sold</label>
                    <input type="number" id="qty_issued_sold" name="Quantity Issued/Sold" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="losses_kg" class="block text-sm font-medium text-gray-700 mb-1">Losses (Kg)</label>
                    <input type="number" id="losses_kg" name="Losses(Kg)" min="0" step="any"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="adjustments" class="block text-sm font-medium text-gray-700 mb-1">Adjustments</label>
                    <input type="text" id="adjustments" name="Adjustments"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="stock_balance" class="block text-sm font-medium text-gray-700 mb-1">Stock Balance</label>
                    <input type="number" id="stock_balance" name="Stock Balance" required min="0"
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="pharmacist_name" class="block text-sm font-medium text-gray-700 mb-1">Name of Pharmacist</label>
                    <input type="text" id="pharmacist_name" name="Name of Pharmacist" required
                           class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm placeholder-gray-400 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>

                <div>
                    <label for="pharmacist_reg_no" class="block text-sm font-medium text-gray-700 mb-1">Pharmacist Registration Number</label>
                    <input type="text" id="pharmacist_reg_no" name="Registration Number of Pharmacist" required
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
</body>
</html>