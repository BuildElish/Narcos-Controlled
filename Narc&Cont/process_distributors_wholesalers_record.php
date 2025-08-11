<?php
session_start(); // Start the session to manage messages

// This is process_distributors_wholesalers_record.php - Handles form submission for Distributors and Wholesalers records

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
    header("Location: add_record_distributors_wholesalers.html");
    exit();
}

// --- Process Form Submission (only if POST request) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Retrieve and Sanitize Input Data
    // Use mysqli_real_escape_string to prevent SQL injection
    // Note: $_POST keys directly match your SQL column names from the HTML form's 'name' attributes
    $facility_name = $conn->real_escape_string($_POST['Name of Facility']);
    $facility_location = $conn->real_escape_string($_POST['Location of Facility']);
    $facility_type = $conn->real_escape_string($_POST['Type of Facility']);
    $medicine_name = $conn->real_escape_string($_POST['Name of Medicine']);
    $strength = $conn->real_escape_string($_POST['Strength']);
    $dosage_form = $conn->real_escape_string($_POST['Dosage Form']);
    $unit_of_issue = $conn->real_escape_string($_POST['Unit of Issue']);
    $invoice_number = $conn->real_escape_string($_POST['Invoice Number']);
    $person_issued_to = $conn->real_escape_string($_POST['Name of Person Issued to']);
    $person_issued_to_address = $conn->real_escape_string($_POST['Address of Person Issued to']);
    $batch_number = $conn->real_escape_string($_POST['Batch Number']);
    $expiry_date = $conn->real_escape_string($_POST['Expiry Date']); // Date format 'YYYY-MM-DD'
    $qty_received = (int)$_POST['Quantity Received'];
    $qty_issued_sold = (int)$_POST['Quantity Issued/Sold'];
    $losses_kg = (float)$_POST['Losses(Kg)']; // Use float for decimal values
    $adjustments = $conn->real_escape_string($_POST['Adjustments']);
    $stock_balance = (int)$_POST['Stock Balance'];
    $pharmacist_name = $conn->real_escape_string($_POST['Name of Pharmacist']);
    $pharmacist_reg_no = $conn->real_escape_string($_POST['Registration Number of Pharmacist']);
    $remarks = $conn->real_escape_string($_POST['Remarks']);

    // The 'Date' field will be set automatically by the database using NOW()

    // 2. Basic Validation (add more robust validation as needed)
    if (empty($facility_name) || empty($facility_location) || empty($medicine_name) ||
        empty($qty_received) || empty($qty_issued_sold) || empty($stock_balance) ||
        empty($pharmacist_name) || empty($pharmacist_reg_no)) {
        $_SESSION['record_error'] = "Please fill in all required fields.";
        header("Location: add_record_distributors_wholesalers.html");
        exit();
    }

    // 3. Prepare and Execute SQL INSERT Query
    // Using backticks for column names with spaces or special characters
    $sql = "INSERT INTO distributorswholsalers (
                `Name of Facility`, `Location of Facility`, `Type of Facility`, `Name of Medicine`,
                `Strength`, `Dosage Form`, `Unit of Issue`, `Invoice Number`,
                `Name of Person Issued to`, `Address of Person Issued to`, `Batch Number`, `Expiry Date`,
                `Quantity Received`, `Quantity Issued/Sold`, `Losses(Kg)`, `Adjustments`,
                `Stock Balance`, `Name of Pharmacist`, `Registration Number of Pharmacist`, `Remarks`, `Date`
            ) VALUES (
                '$facility_name', '$facility_location', '$facility_type', '$medicine_name',
                '$strength', '$dosage_form', '$unit_of_issue', '$invoice_number',
                '$person_issued_to', '$person_issued_to_address', '$batch_number', '$expiry_date',
                $qty_received, $qty_issued_sold, $losses_kg, '$adjustments',
                $stock_balance, '$pharmacist_name', '$pharmacist_reg_no', '$remarks', NOW()
            )";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['record_success'] = "Record added successfully!";
        // Redirect to the home page or a specific confirmation page
        header("Location: index.html");
        exit();
    } else {
        $_SESSION['record_error'] = "Error adding record: " . $conn->error;
        error_log("Distributors & Wholesalers Record DB Error: " . $conn->error); // Log error for debugging
        header("Location: add_record_distributors_wholesalers.html");
        exit();
    }
} else {
    // If someone tries to access this script directly without a POST request
    header("Location: add_record_distributors_wholesalers.html");
    exit();
}

// Close database connection
$conn->close();
?>
