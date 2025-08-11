<?php
session_start(); // Start the session to manage messages

// This is process_community_pharmacy_record.php - Handles form submission for Community Pharmacy records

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
    header("Location: add_record_community_pharmacist.php"); // Redirect back to form page (ensure this is .php)
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Retrieve and Sanitize Input Data
    // IMPORTANT: Ensure $_POST keys match the 'name' attributes from your HTML form,
    // and remember PHP converts spaces/periods to underscores in $_POST keys.
    $facility_name = $conn->real_escape_string($_POST['facility_name'] ?? '');
    $facility_address = $conn->real_escape_string($_POST['facility_address'] ?? '');
    $medicine_name = $conn->real_escape_string($_POST['medicine_name'] ?? '');
    $strength = $conn->real_escape_string($_POST['strength'] ?? '');
    $dosage_form = $conn->real_escape_string($_POST['dosage_form'] ?? '');
    $received_from = $conn->real_escape_string($_POST['received_from'] ?? '');
    $patient_address = $conn->real_escape_string($_POST['patient_address'] ?? '');
    $patient_phone = $conn->real_escape_string($_POST['patient_phone'] ?? '');

    // For numerical fields, use floatval or intval and check if numeric
    $qty_received = isset($_POST['qty_received']) && is_numeric($_POST['qty_received']) ? (int)$_POST['qty_received'] : 0;
    $qty_dispensed = isset($_POST['qty_dispensed']) && is_numeric($_POST['qty_dispensed']) ? (int)$_POST['qty_dispensed'] : 0;
    $balance = isset($_POST['balance']) && is_numeric($_POST['balance']) ? (int)$_POST['balance'] : 0;

    $prescriber_name = $conn->real_escape_string($_POST['prescriber_name'] ?? '');
    $prescriber_reg_no = $conn->real_escape_string($_POST['prescriber_reg_no'] ?? '');
    $supt_pharmacist_name = $conn->real_escape_string($_POST['supt_pharmacist_name'] ?? '');
    $pharmacist_reg_no = $conn->real_escape_string($_POST['pharmacist_reg_no'] ?? '');

    // 2. Basic Validation
    // For string fields, check if they are empty after trimming whitespace
    if (empty(trim($facility_name)) || empty(trim($facility_address)) || empty(trim($medicine_name)) ||
        empty(trim($supt_pharmacist_name)) || empty(trim($pharmacist_reg_no))) {
        $_SESSION['record_error'] = "Please fill in all required text fields (Facility Name, Address, Medicine, Supt. Pharmacist Name/Reg No.).";
        header("Location: add_record_community_pharmacist.php");
        exit();
    }

    // For numeric fields, ensure they are valid numbers and non-negative if applicable
    if ($qty_received < 0 || $qty_dispensed < 0 || $balance < 0) {
        $_SESSION['record_error'] = "Quantity Received, Quantity Dispensed, and Balance must be non-negative numbers.";
        header("Location: add_record_community_pharmacist.php");
        exit();
    }


    // 3. Prepare and Execute SQL INSERT Query
    // Using backticks for column names with spaces or special characters
    $sql = "INSERT INTO communitypharmacy (
                `Name of Facility`, `Address of Facility`, `Name of Medicine`, `Strength`,
                `Dosage Form`, `Received from`, `Patient Address`, `Patient Phone Number`,
                `Quantity Received`, `Quantity Dispensed`, `Balance`, `Name of Prescriber`,
                `Registration Number of Prescriber`, `Name of Supt. Pharmacist`,
                `Registration Number of Pharmacist`, `Date`
            ) VALUES (
                '$facility_name', '$facility_address', '$medicine_name', '$strength',
                '$dosage_form', '$received_from', '$patient_address', '$patient_phone',
                $qty_received, $qty_dispensed, $balance, '$prescriber_name',
                '$prescriber_reg_no', '$supt_pharmacist_name', '$pharmacist_reg_no', NOW()
            )";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['record_success'] = "Community Pharmacy record added successfully!";
        header("Location: add_record_community_pharmacist.php"); // Redirect back to the form page
        exit();
    } else {
        $_SESSION['record_error'] = "Error adding record: " . $conn->error;
        error_log("Community Pharmacy Record DB Error: " . $conn->error); // Log error for debugging
        header("Location: add_record_community_pharmacist.php");
        exit();
    }
} else {
    // If someone tries to access this script directly without a POST request
    header("Location: add_record_community_pharmacist.php");
    exit();
}

// Close database connection
$conn->close();
?>
