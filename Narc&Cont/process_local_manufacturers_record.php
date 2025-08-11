<?php
session_start(); // Start the session to manage messages

// This is process_local_manufacturers_record.php - Handles form submission for Local Manufacturers records

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost"; // Usually 'localhost' for XAMPP
$username_db = "root";     // Default XAMPP MySQL username
$password_db = "";         // Default XAMPP MySQL password (often empty)
$dbname = "narc&contsubst"; // Your database name

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    $_SESSION['record_error'] = "Database connection failed: " . $conn->connect_error;
    header("Location: add_record_local_manufacturers.php"); // Redirect back to form page
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Retrieve and Sanitize Input Data
    // IMPORTANT: Using $_POST keys with underscores to match PHP's conversion of HTML name attributes with spaces/periods
    $local_manufacturer_name = $conn->real_escape_string(trim($_POST['Name_of_Local_Manufacturer'] ?? ''));
    $facility_address = $conn->real_escape_string(trim($_POST['Address_of_Local_Manufacturer_Facility'] ?? ''));
    $api_name = $conn->real_escape_string(trim($_POST['Name_of_Active_Pharmaceutical_Ingredient'] ?? ''));
    $batch_number = $conn->real_escape_string(trim($_POST['Batch_Number'] ?? ''));
    $manufacturing_date = $conn->real_escape_string(trim($_POST['Manufacturing_Date'] ?? ''));
    $expiry_date = $conn->real_escape_string(trim($_POST['Expiry_Date'] ?? ''));
    $country_of_origin = $conn->real_escape_string(trim($_POST['Country_of_Origin'] ?? ''));

    $qty_imported_kg = isset($_POST['Quantity_Imported(Kg)']) && is_numeric($_POST['Quantity_Imported(Kg)']) ? (float)$_POST['Quantity_Imported(Kg)'] : 0.0;
    $qty_used_per_batch_kg = isset($_POST['Quantity_Used_per_Batch(Kg)']) && is_numeric($_POST['Quantity_Used_per_Batch(Kg)']) ? (float)$_POST['Quantity_Used_per_Batch(Kg)'] : 0.0;
    $purpose = $conn->real_escape_string(trim($_POST['Purpose'] ?? ''));
    $finished_product_batch_number = $conn->real_escape_string(trim($_POST['Batch_Number_of_Finished_Product'] ?? ''));
    $finished_product_manufacturing_date = $conn->real_escape_string(trim($_POST['Manufacturing_Date_of_Finished_Product'] ?? ''));
    $finished_product_expiry_date = $conn->real_escape_string(trim($_POST['Expiry_Date_of_Finished_Product'] ?? ''));
    $loss_kg = isset($_POST['Loss(Kg)']) && is_numeric($_POST['Loss(Kg)']) ? (float)$_POST['Loss(Kg)'] : 0.0;
    $adjustments_kg = isset($_POST['Adjustments(Kg)']) && is_numeric($_POST['Adjustments(Kg)']) ? (float)$_POST['Adjustments(Kg)'] : 0.0;
    $balance_kg = isset($_POST['Balance(Kg)']) && is_numeric($_POST['Balance(Kg)']) ? (float)$_POST['Balance(Kg)'] : 0.0;

    $supt_pharmacist_name = $conn->real_escape_string(trim($_POST['Name_of_Supt__Pharmacist'] ?? '')); // Note double underscore
    $supt_pharmacist_reg_no = $conn->real_escape_string(trim($_POST['Reg_Number_of_Supt__Pharmacist'] ?? '')); // Note double underscore
    $remarks = $conn->real_escape_string(trim($_POST['Remarks'] ?? ''));

    // 2. Basic Validation
    // For string fields, check if they are empty after trimming whitespace
    if (empty($local_manufacturer_name) || empty($facility_address) || empty($api_name) ||
        empty($supt_pharmacist_name) || empty($supt_pharmacist_reg_no)) {
        $_SESSION['record_error'] = "Please fill in all required text fields (Name, Address, API Name, Supt. Pharmacist Name/Reg No.).";
        header("Location: add_record_local_manufacturers.php");
        exit();
    }

    // For numeric fields, ensure they are valid numbers and non-negative if applicable
    if ($qty_imported_kg < 0 || $qty_used_per_batch_kg < 0 || $loss_kg < 0 || $balance_kg < 0) {
        $_SESSION['record_error'] = "Quantity Imported, Quantity Used, Loss, and Balance must be non-negative numbers.";
        header("Location: add_record_local_manufacturers.php");
        exit();
    }

    // 3. Prepare and Execute SQL INSERT Query
    // Using backticks for column names with spaces or special characters
    $sql = "INSERT INTO localmanufacturers (
                `Name of Local Manufacturer`, `Address of Local Manufacturer Facility`,
                `Name of Active Pharmaceutical Ingredient`, `Batch Number`, `Manufacturing Date`,
                `Expiry Date`, `Country of Origin`, `Quantity Imported(Kg)`,
                `Quantity Used per Batch(Kg)`, `Purpose`, `Batch Number of Finished Product`,
                `Manufacturing Date of Finished Product`, `Expiry Date of Finished Product`,
                `Loss(Kg)`, `Adjustments(Kg)`, `Balance(Kg)`, `Name of Supt. Pharmacist`,
                `Reg Number of Supt. Pharmacist`, `Remarks`, `Date`
            ) VALUES (
                '$local_manufacturer_name', '$facility_address', '$api_name', '$batch_number',
                '$manufacturing_date', '$expiry_date', '$country_of_origin',
                $qty_imported_kg, $qty_used_per_batch_kg, '$purpose',
                '$finished_product_batch_number', '$finished_product_manufacturing_date',
                '$finished_product_expiry_date', $loss_kg, $adjustments_kg, $balance_kg,
                '$supt_pharmacist_name', '$supt_pharmacist_reg_no', '$remarks', NOW()
            )";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['record_success'] = "Local Manufacturers record added successfully!";
        header("Location: add_record_local_manufacturers.php"); // Redirect back to the form page
        exit();
    } else {
        $_SESSION['record_error'] = "Error adding record: " . $conn->error;
        error_log("Local Manufacturers Record DB Error: " . $conn->error); // Log error for debugging
        header("Location: add_record_local_manufacturers.php");
        exit();
    }
} else {
    // If someone tries to access this script directly without a POST request
    header("Location: add_record_local_manufacturers.php");
    exit();
}

// Close database connection
$conn->close();
?>
