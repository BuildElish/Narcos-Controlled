<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$searchable_tables = [
    'all' => ['title' => 'All Records', 'table' => null],
    'communitypharmacist' => ['title' => 'Community Pharmacist', 'table' => 'communitypharmacy', 'columns' => ['Name of Medicine', 'Name of Facility', 'Name of Prescriber']],
    'localmanufacturers' => ['title' => 'Local Manufacturers', 'table' => 'localmanufacturers', 'columns' => ['Name of Active Pharmaceutical Ingredient', 'Batch Number']],
    'distributorswholesalers' => ['title' => 'Distributors & Wholesalers', 'table' => 'distributorswholesalers', 'columns' => ['Name of Medicine', 'Batch Number']],
    'importerslocalmanufacturers' => ['title' => 'Importers & Local Manufacturers', 'table' => 'importerslocalmanufacturers', 'columns' => ['Name of Product', 'Batch Number']]
];

echo "<h1>Database Column Check</h1>";

foreach ($searchable_tables as $key => $table_info) {
    if ($key !== 'all') {
        $table_to_check = $table_info['table'];
        $sql = "DESCRIBE `$table_to_check`";
        $result = $conn->query($sql);

        if ($result) {
            echo "<h2>Columns in table `$table_to_check` (" . htmlspecialchars($table_info['title']) . "):</h2>";
            echo "<ul>";
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo "<li>" . $row['Field'] . "</li>";
                }
            } else {
                echo "<li>No columns found.</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>ERROR: Query for table `$table_to_check` failed. MySQL said: " . $conn->error . "</p>";
        }
    }
}

$conn->close();
?>