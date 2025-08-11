<?php
session_start();

// --- Database Configuration ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if the user is logged in. If not, redirect to the sign-in page.
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    $_SESSION['login_error'] = "Please log in to access the dashboard.";
    header("Location: signin.php");
    exit();
}

// Get user info from session, providing default values to prevent errors
$username = $_SESSION['username'] ?? 'User';
$user_category = strtolower($_SESSION['user_category'] ?? 'general');

// Check for any form submission messages from previous pages
$message = null;
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    unset($_SESSION['form_message']); // Clear the message after displaying
}

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

// Initialize variables with defaults to avoid 'undefined' errors
$page_title = "Dashboard";
$add_record_link = "#";
$add_record_text = "Add Records";
$dashboard_intro = "Welcome to your dashboard. Please contact support if you have any questions.";
$records_content = '';
$table_name = null;

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $records_content = '<p class="text-center text-red-500">Database connection failed. Please try again later.</p>';
} else {
    // Determine the dashboard title, content, and the "add record" link based on user category
    switch ($user_category) {
        case 'local manufacturers':
            $page_title = "Local Manufacturers Dashboard";
            $add_record_link = "add_record_local_manufacturers.php";
            $add_record_text = "Add Local Manufacturers Record";
            $dashboard_intro = "Here you can view and add new records for locally manufactured Controlled Substances.";
            $table_name = "localmanufacturers";
            break;
        case 'community pharmacist':
            $page_title = "Community Pharmacist Dashboard";
            $add_record_link = "add_record_community_pharmacist.php";
            $add_record_text = "Add Community Pharmacist Record";
            $dashboard_intro = "Here you can view and add new records for Controlled Substances dispensed at your Pharmacy.";
            $table_name = "communitypharmacy";
            break;
        case 'distributors and wholesalers':
            $page_title = "Distributors & Wholesalers Dashboard";
            $add_record_link = "add_record_distributors_wholesalers.php";
            $add_record_text = "Add Distributor/Wholesaler Record";
            $dashboard_intro = "Here you can view and add new records for Controlled Substances Distributed or Wholesaled.";
            $table_name = "distributorswholesalers";
            break;
        case 'importers and local manufacturers':
            $page_title = "Importers & Local Manufacturers Dashboard";
            $add_record_link = "add_record_importers_and_local_manufacturers.php";
            $add_record_text = "Add Importer/Manufacturer Record";
            $dashboard_intro = "Here you can view and add new records for Controlled Substances that you Import and/or Manufacture Locally.";
            $table_name = "importerslocalmanufacturers";
            break;
        default:
            $records_content = '<p class="text-center text-gray-500">No records to display for this user category.</p>';
            break;
    }

    $records = [];
    // Only fetch records if a valid table_name was determined
    if ($table_name) {
        // SQL is now sorting by Date (newest first) again.
        $sql = "SELECT * FROM `$table_name` WHERE username = ? ORDER BY `Date` DESC";

        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            error_log("Failed to prepare statement for fetching records: " . $conn->error);
            $records_content = '<p class="text-center text-red-500">Could not retrieve records. An internal error occurred.</p>';
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $records[] = $row;
            }
            $stmt->close();
        }
    }

    if (!empty($records)) {
        $records_content .= '<div class="overflow-x-auto"><table class="min-w-full bg-white border border-gray-200 rounded-lg shadow-sm"><thead><tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">';
        
        // Add the new "S/N" header
        $records_content .= '<th class="py-3 px-6 text-left">S/N</th>';
        
        $headers = array_keys(reset($records));
        
        foreach ($headers as $header) {
            if ($header === 'S/N' || $header === 'username') continue;
            $records_content .= '<th class="py-3 px-6 text-left">' . htmlspecialchars($header) . '</th>';
        }
        $records_content .= '</tr></thead><tbody class="text-gray-600 text-sm font-light" id="records-table-body">';

        // New serial number counter
        $serial_number = 1;
        foreach ($records as $row) {
            $records_content .= '<tr class="border-b border-gray-200 hover:bg-gray-100">';
            // Display the new serial number instead of the database S/N
            $records_content .= '<td class="py-3 px-6 text-left whitespace-nowrap">' . $serial_number++ . '</td>';
            foreach ($row as $key => $value) {
                if ($key === 'S/N' || $key === 'username') continue;
                $records_content .= '<td class="py-3 px-6 text-left whitespace-nowrap">' . htmlspecialchars($value) . '</td>';
            }
            $records_content .= '</tr>';
        }
        $records_content .= '</tbody></table></div>';
    } else {
        $records_content = '<p class="text-center text-gray-500">No records to display yet.</p>';
    }
}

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
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
        .profile-dropdown {
            display: none;
        }
        .profile-dropdown.show {
            display: block;
        }
        .records-container.hidden {
            display: none;
        }
        .records-container {
            transition: max-height 0.3s ease-out, opacity 0.3s ease-out;
            max-height: 1000px; /* Arbitrarily large value for transition */
            opacity: 1;
            overflow: hidden;
        }
        .records-container.hidden {
            max-height: 0;
            opacity: 0;
            margin-top: 0;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-green-800 text-white p-4 shadow-md w-full">
        <div class="container mx-auto flex items-center justify-between relative">
            <div class="flex items-start space-x-4">
                <img src="nafdaclogo.jpg" alt="NAFDAC Logo" class="h-20 w-auto rounded-md">
            </div>

            <div class="absolute inset-x-0 top-0 flex justify-center mt-4">
                <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($page_title); ?></h1>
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
                            <p class="text-xs text-gray-500 mt-1 px-2"><?php echo htmlspecialchars($_SESSION['user_category']); ?></p>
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
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-5xl">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
                <p class="text-lg text-gray-600 mb-6"><?php echo htmlspecialchars($dashboard_intro); ?></p>
                <a href="<?php echo htmlspecialchars($add_record_link); ?>" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-md shadow-lg transition duration-300 ease-in-out">
                    <?php echo htmlspecialchars($add_record_text); ?>
                </a>
            </div>

            <hr class="my-8">

            <div class="mb-4">
                <div class="flex flex-col sm:flex-row justify-between items-center space-y-4 sm:space-y-0 cursor-pointer" id="records-toggle">
                    <h3 class="text-2xl font-bold text-gray-800 flex items-center space-x-3">
                        <span>Your Previous Records</span>
                        <i id="toggle-icon" class="fa-solid fa-chevron-down text-gray-500 transition-transform duration-300"></i>
                    </h3>
                    <input type="text" id="search-input" placeholder="Search all records..." class="px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 w-full sm:w-auto">
                </div>
            </div>

            <div id="records-container" class="records-container hidden mt-4">
                <?php echo $records_content; ?>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Profile dropdown logic
            const profileIcon = document.getElementById('profile-icon');
            const profileDropdown = document.getElementById('profile-details-dropdown');

            profileIcon.addEventListener('click', function(event) {
                event.stopPropagation();
                profileDropdown.classList.toggle('show');
            });
            
            document.addEventListener('click', function(event) {
                if (!profileIcon.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.remove('show');
                }
            });

            // Collapsible records section logic
            const recordsToggle = document.getElementById('records-toggle');
            const recordsContainer = document.getElementById('records-container');
            const toggleIcon = document.getElementById('toggle-icon');

            recordsToggle.addEventListener('click', function() {
                recordsContainer.classList.toggle('hidden');
                toggleIcon.classList.toggle('fa-chevron-down');
                toggleIcon.classList.toggle('fa-chevron-up');
            });

            // Real-time search logic
            const searchInput = document.getElementById('search-input');
            const tableBody = document.getElementById('records-table-body');
            const tableRows = tableBody ? tableBody.querySelectorAll('tr') : [];

            searchInput.addEventListener('input', function() {
                const searchTerm = searchInput.value.toLowerCase().trim();

                // If there are no rows to search, just exit the function
                if (tableRows.length === 0) {
                    return;
                }

                tableRows.forEach(row => {
                    const rowText = row.textContent.toLowerCase();
                    if (rowText.includes(searchTerm)) {
                        row.style.display = ''; // Show the row
                    } else {
                        row.style.display = 'none'; // Hide the row
                    }
                });
            });
        });
    </script>
</body>
</html>
