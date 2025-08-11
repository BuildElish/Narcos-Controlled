<?php
session_start(); // Start the session to manage messages

// This is process_importers_and_local_manufacturers_record.php - Handles form submission for Importers and Local Manufacturers records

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
    // Redirect back to the form or an error page
    header("Location: add_record_importers_and_local_manufacturers.php"); // Ensure this redirects to .php
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Retrieve and Sanitize Input Data
    // IMPORTANT: Updated $_POST keys to match the actual keys PHP creates (with underscores)
    // For example, 'Name of Importer/Local Manufacturer' becomes 'Name_of_Importer/Local_Manufacturer'
    // 'Name of Supt. Pharmacist' becomes 'Name_of_Supt__Pharmacist' (double underscore for period)
    $importer_manufacturer_name = $conn->real_escape_string(trim($_POST['Name_of_Importer/Local_Manufacturer'] ?? ''));
    $importer_manufacturer_address = $conn->real_escape_string(trim($_POST['Address_of_Importer_or_Local_Manufacturer'] ?? ''));
    $medicine_name = $conn->real_escape_string(trim($_POST['Name_of_Medicine'] ?? ''));
    $strength = $conn->real_escape_string(trim($_POST['Strength'] ?? ''));
    $dosage_form = $conn->real_escape_string(trim($_POST['Dosage_Form'] ?? ''));
    $brand_name = $conn->real_escape_string(trim($_POST['Brand_Name'] ?? ''));
    $unit_of_issue = $conn->real_escape_string(trim($_POST['Unit_of_Issue'] ?? ''));
    $country_of_origin = $conn->real_escape_string(trim($_POST['Country_of_Origin'] ?? ''));
    $qty_imported_manufactured_pack = isset($_POST['Quantity_Imported/Manufactured(Pack)']) && is_numeric($_POST['Quantity_Imported/Manufactured(Pack)']) ? (int)$_POST['Quantity_Imported/Manufactured(Pack)'] : 0;
    $qty_imported_manufactured_kg = isset($_POST['Quantity_Imported/Manufactured(Kg)']) && is_numeric($_POST['Quantity_Imported/Manufactured(Kg)']) ? (float)$_POST['Quantity_Imported/Manufactured(Kg)'] : 0.0;
    $batch_number = $conn->real_escape_string(trim($_POST['Batch_Number'] ?? ''));
    $manufacture_date = $conn->real_escape_string(trim($_POST['Manufacture_Date'] ?? ''));
    $expiry_date = $conn->real_escape_string(trim($_POST['Expiry_Date'] ?? ''));
    $qty_sold_pack = isset($_POST['Quantity_Sold(Pack)']) && is_numeric($_POST['Quantity_Sold(Pack)']) ? (int)$_POST['Quantity_Sold(Pack)'] : 0;
    $qty_sold_kg = isset($_POST['Quantity_Sold(Kg)']) && is_numeric($_POST['Quantity_Sold(Kg)']) ? (float)$_POST['Quantity_Sold(Kg)'] : 0.0;
    $loss_kg = isset($_POST['Loss(Kg)']) && is_numeric($_POST['Loss(Kg)']) ? (float)$_POST['Loss(Kg)'] : 0.0;
    $adjustments_kg = isset($_POST['Adjustments(Kg)']) && is_numeric($_POST['Adjustments(Kg)']) ? (float)$_POST['Adjustments(Kg)'] : 0.0;
    $balance_pack = isset($_POST['Balacne(Pack)']) && is_numeric($_POST['Balacne(Pack)']) ? (int)$_POST['Balacne(Pack)'] : 0; // Keeping typo 'Balacne' to match your HTML form's name attribute
    $balance_kg = isset($_POST['Balance(Kg)']) && is_numeric($_POST['Balance(Kg)']) ? (float)$_POST['Balance(Kg)'] : 0.0;
    $supt_pharmacist_name = $conn->real_escape_string(trim($_POST['Name_of_Supt__Pharmacist'] ?? '')); // Note double underscore for period
    $supt_pharmacist_reg_no = $conn->real_escape_string(trim($_POST['Registration_Number_of_Supt__Pharmacist'] ?? '')); // Note double underscore for period
    $remarks = $conn->real_escape_string(trim($_POST['Remarks'] ?? ''));

    // 2. Basic Validation: Check if required fields are truly empty or invalid
    // For string fields, check if they are empty after trimming whitespace
    if (empty($importer_manufacturer_name) || empty($importer_manufacturer_address) || empty($medicine_name) ||
        empty($supt_pharmacist_name) || empty($supt_pharmacist_reg_no)) {
        $_SESSION['record_error'] = "Please fill in all required text fields (Name, Address, Medicine, Supt. Pharmacist Name/Reg No.).";
        header("Location: add_record_importers_and_local_manufacturers.php");
        exit();
    }

    // For numeric fields, check if they are actually numbers and non-negative
    // This allows '0' as a valid input for balance fields, unlike empty()
    if ($balance_pack < 0 || $balance_kg < 0) { // Using the variables already casted/checked above
        $_SESSION['record_error'] = "Please enter valid non-negative numbers for Balance (Pack) and Balance (Kg).";
        header("Location: add_record_importers_and_local_manufacturers.php");
        exit();
    }

    // 3. Prepare and Execute SQL INSERT Query
    // Using backticks for column names with spaces or special characters
    $sql = "INSERT INTO importerslocalmanufacturers (
                `Name of Importer/Local Manufacturer`, `Address of Importer or Local Manufacturer`,
                `Name of Medicine`, `Strength`, `Dosage Form`, `Brand Name`, `Unit of Issue`,
                `Country of Origin`, `Quantity Imported/Manufactured(Pack)`, `Quantity Imported/Manufactured(Kg)`,
                `Batch Number`, `Manufacture Date`, `Expiry Date`, `Quantity Sold(Pack)`, `Quantity Sold(Kg)`,
                `Loss(Kg)`, `Adjustments(Kg)`, `Balacne(Pack)`, `Balance(Kg)`,
                `Name of Supt. Pharmacist`, `Registration Number of Supt. Pharmacist`, `Remarks`, `Date`
            ) VALUES (
                '$importer_manufacturer_name', '$importer_manufacturer_address', '$medicine_name', '$strength',
                '$dosage_form', '$brand_name', '$unit_of_issue', '$country_of_origin',
                $qty_imported_manufactured_pack, $qty_imported_manufactured_kg, '$batch_number',
                '$manufacture_date', '$expiry_date', $qty_sold_pack, $qty_sold_kg,
                $loss_kg, $adjustments_kg, $balance_pack, $balance_kg,
                '$supt_pharmacist_name', '$supt_pharmacist_reg_no', '$remarks', NOW()
            )";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['record_success'] = "Record added successfully!";
        // Redirect to the form page after successful submission
        header("Location: add_record_importers_and_local_manufacturers.php");
        exit();
    } else {
        $_SESSION['record_error'] = "Error adding record: " . $conn->error;
        error_log("Importers & Local Manufacturers Record DB Error: " . $conn->error); // Log error for debugging
        header("Location: add_record_importers_and_local_manufacturers.php");
        exit();
    }
} else {
    // If someone tries to access this script directly without a POST request
    header("Location: add_record_importers_and_local_manufacturers.php");
    exit();
}

// Close database connection
$conn->close();
?>
