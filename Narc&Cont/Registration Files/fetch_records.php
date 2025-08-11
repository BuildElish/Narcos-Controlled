<?php
// Start output buffering to prevent any stray output from breaking the JSON response
ob_start();

session_start();

// Set the content type to JSON early to ensure a consistent response format
header('Content-Type: application/json');

// Function to handle errors and return a JSON response
function returnError($message, $statusCode = 500) {
    ob_end_clean();
    http_response_code($statusCode);
    echo json_encode(['error' => $message]);
    exit();
}

// Check if user is logged in and has the required role
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || (strtolower($_SESSION['user_role']) !== 'super_admin' && strtolower($_SESSION['user_role']) !== 'admin')) {
    returnError('Access denied. You do not have sufficient privileges.', 403);
}

// Ensure this script is accessed via AJAX
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    returnError('Forbidden access.', 403);
}

// Database Configuration
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    returnError("Database connection failed: " . $conn->connect_error, 500);
}

// Get the search and category parameters from the AJAX request
$search_term = trim($_GET['search'] ?? '');
$category_filter = trim($_GET['category'] ?? '');

$found_records = [];

// --- REVISED: Updated schema map with keys matching the front-end names ---
$table_schema_map = [
    'Community Pharmacy' => [
        'title' => 'Community Pharmacy',
        'table_name' => 'communitypharmacy',
        'id_col' => 'S/N',
        'searchable_columns' => ['Name of Medicine', 'Name of Facility', 'Address of Facility', 'Date', 'username'],
        'select_cols' => [
            'id' => 'S/N',
            'product_name' => 'Name of Medicine',
            'location_name' => 'Name of Facility',
            'location_address' => 'Address of Facility',
            'date_uploaded' => 'Date',
            'uploaded_by' => 'username'
        ]
    ],
    'Distributors & Wholesalers' => [
        'title' => 'Distributors & Wholesalers',
        'table_name' => 'distributorswholesalers',
        'id_col' => 'S/N',
        'searchable_columns' => ['Name of Medicine', 'Name of Facility', 'Location of Facility', 'Date', 'username'],
        'select_cols' => [
            'id' => 'S/N',
            'product_name' => 'Name of Medicine',
            'location_name' => 'Name of Facility',
            'location_address' => 'Location of Facility',
            'date_uploaded' => 'Date',
            'uploaded_by' => 'username'
        ]
    ],
    'Importers & Local Manufacturers' => [
        'title' => 'Importers & Local Manufacturers',
        'table_name' => 'importerslocalmanufacturers',
        'id_col' => 'S/N',
        'searchable_columns' => ['Name of Medicine', 'Name of Importer/Local Manufacturer', 'Address of Importer or Local Manufacturer', 'Date', 'username'],
        'select_cols' => [
            'id' => 'S/N',
            'product_name' => 'Name of Medicine',
            'location_name' => 'Name of Importer/Local Manufacturer',
            'location_address' => 'Address of Importer or Local Manufacturer',
            'date_uploaded' => 'Date',
            'uploaded_by' => 'username'
        ]
    ],
    'Local Manufacturers' => [
        'title' => 'Local Manufacturers',
        'table_name' => 'localmanufacturers',
        'id_col' => 'S/N',
        'searchable_columns' => ['Name of Active Pharmaceutical Ingredient', 'Name of Local Manufacturer', 'Address of Local Manufacturer Facility', 'Date', 'username'],
        'select_cols' => [
            'id' => 'S/N',
            'product_name' => 'Name of Active Pharmaceutical Ingredient',
            'location_name' => 'Name of Local Manufacturer',
            'location_address' => 'Address of Local Manufacturer Facility',
            'date_uploaded' => 'Date',
            'uploaded_by' => 'username'
        ]
    ]
];

$tables_to_search = [];
if (!empty($category_filter) && isset($table_schema_map[$category_filter])) {
    $tables_to_search = [$category_filter => $table_schema_map[$category_filter]];
} else {
    $tables_to_search = $table_schema_map;
}

foreach ($tables_to_search as $schema) {
    // Check if the table exists
    $table_name = $schema['table_name'];
    $table_check_query = $conn->query("SHOW TABLES LIKE '{$table_name}'");
    if ($table_check_query === false || $table_check_query->num_rows === 0) {
        continue;
    }

    // Build the SELECT part of the query with aliases
    $select_list = [];
    foreach ($schema['select_cols'] as $alias => $column) {
        $select_list[] = "`$column` AS `$alias`";
    }
    $sql = "SELECT " . implode(', ', $select_list) . " FROM `{$table_name}`";

    $bind_params = [];
    $param_types = '';

    if (!empty($search_term)) {
        $search_clauses = [];
        foreach ($schema['searchable_columns'] as $col) {
            $search_clauses[] = "`$col` LIKE ?";
            $bind_params[] = "%" . $search_term . "%";
            $param_types .= 's';
        }
        $sql .= " WHERE " . implode(' OR ', $search_clauses);
    }

    $sql .= " ORDER BY `" . $schema['select_cols']['date_uploaded'] . "` DESC";

    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        // --- FIX: Log a specific error to help with debugging ---
        error_log("SQL Prepare failed for table '{$table_name}': " . $conn->error);
        returnError("Failed to prepare query for {$table_name}. Please check the database schema.", 500);
    }

    if (!empty($bind_params)) {
        $stmt->bind_param($param_types, ...$bind_params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['category_title'] = $schema['title'];
            $row['table'] = $table_name; // Add table name for 'View Details' link
            $found_records[] = $row;
        }
    }
    $stmt->close();
}

$conn->close();

ob_end_clean();
echo json_encode($found_records);
exit();
?>