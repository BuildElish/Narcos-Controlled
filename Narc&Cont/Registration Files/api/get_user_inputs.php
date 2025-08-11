<?php
// api/get_user_inputs.php

session_start(); // Start the session to access logged-in user's data

// --- Database Configuration (UPDATE THESE WITH YOUR ACTUAL DETAILS) ---
$servername = "localhost"; // Usually 'localhost' for XAMPP
$username_db = "root";     // Default XAMPP MySQL username
$password_db = "";         // Default XAMPP MySQL password (often empty)
$dbname = "narc&contsubst"; // Your database name

// --- Establish Database Connection ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit();
}

// Get the username from the GET request (sent from index.php)
$requestedUsername = isset($_GET['username']) ? $conn->real_escape_string($_GET['username']) : '';

// IMPORTANT SECURITY CHECK:
// Ensure that the requested username from the client matches the username stored in the session.
// This prevents users from trying to fetch data for other users by manipulating the URL.
if (!isset($_SESSION['username']) || $_SESSION['username'] !== $requestedUsername) {
    http_response_code(403); // Forbidden
    echo json_encode(["error" => "Access denied. User not authenticated or mismatched."]);
    exit();
}

$data = [];
// Get the user's category from the session to determine which table to query
$userCategory = isset($_SESSION['user_category']) ? $_SESSION['user_category'] : '';

$tableName = '';
$userFilterColumn = ''; // This column will hold the username in the respective table

// Determine which table to query and which column to filter by based on the user's category
switch ($userCategory) {
    case 'Community Pharmacist':
        $tableName = 'communitypharmacy';
        // Assuming 'Name of Supt. Pharmacist' column in 'communitypharmacy' table stores the username
        $userFilterColumn = 'Name of Supt. Pharmacist';
        break;
    case 'Distributors and Wholesalers':
        $tableName = 'distributorswholsalers';
        // Assuming 'Name of Pharmacist' column in 'distributorswholsalers' table stores the username
        $userFilterColumn = 'Name of Pharmacist';
        break;
    case 'Local Manufacturers':
        $tableName = 'localmanufacturers';
        // Assuming 'Name of Supt. Pharmacist' column in 'localmanufacturers' table stores the username
        $userFilterColumn = 'Name of Supt. Pharmacist';
        break;
    case 'Importers and Local Manufacturers':
        $tableName = 'importerslocalmanufacturers';
        // Assuming 'Name of Supt. Pharmacist' column in 'importerslocalmanufacturers' table stores the username
        $userFilterColumn = 'Name of Supt. Pharmacist';
        break;
    default:
        // If the user category is not recognized or not set, return an error
        http_response_code(400); // Bad Request
        echo json_encode(["error" => "Invalid or unrecognized user category."]);
        exit();
}

// Construct the SQL query to fetch data ONLY for the logged-in user
// Order by the 'Date' column in descending order to show most recent first
// Limit to 10 records for recent activities, you can adjust this number
$sql = "SELECT * FROM `$tableName` WHERE `$userFilterColumn` = '$requestedUsername' ORDER BY `Date` DESC LIMIT 10";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Customize what data you want to display in the "Recent Activities" list
        // Concatenate relevant fields into a single string for display on the dashboard
        $displayString = '';
        switch ($userCategory) {
            case 'Community Pharmacist':
                $displayString = "Medicine: " . htmlspecialchars($row['Name of Medicine']) .
                                 ", Dispensed: " . htmlspecialchars($row['Quantity Dispensed']) .
                                 ", Date: " . htmlspecialchars($row['Date']);
                break;
            case 'Distributors and Wholesalers':
                $displayString = "Medicine: " . htmlspecialchars($row['Name of Medicine']) .
                                 ", Issued/Sold: " . htmlspecialchars($row['Quantity Issued/Sold']) .
                                 ", Date: " . htmlspecialchars($row['Date']);
                break;
            case 'Local Manufacturers':
                $displayString = "API: " . htmlspecialchars($row['Name of Active Pharmaceutical Ingredient']) .
                                 ", Batch: " . htmlspecialchars($row['Batch Number']) .
                                 ", Mfg Date: " . htmlspecialchars($row['Manufacturing Date']);
                break;
            case 'Importers and Local Manufacturers':
                $displayString = "Medicine: " . htmlspecialchars($row['Name of Medicine']) .
                                 ", Imported (Pack): " . htmlspecialchars($row['Quantity Imported/Manufactured(Pack)']) .
                                 ", Mfg Date: " . htmlspecialchars($row['Manufacture Date']);
                break;
        }
        $data[] = $displayString;
    }
} else {
    http_response_code(500);
    echo json_encode(["error" => "Error fetching data from database: " . $conn->error]);
    exit();
}

$conn->close();

// Set content type header to JSON
header('Content-Type: application/json');
echo json_encode($data);
?>
