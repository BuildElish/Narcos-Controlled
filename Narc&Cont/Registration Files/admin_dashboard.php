<?php
session_start();

// --- Database Configuration ---
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "narc&contsubst";

// Check if user is logged in and is an admin
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || (strtolower($_SESSION['user_role']) !== 'admin' && strtolower($_SESSION['user_role']) !== 'super_admin')) {
    $_SESSION['login_error'] = "Access denied. Please sign in with an Admin account.";
    header("Location: signin.php");
    exit();
}

$username = $_SESSION['username'];
$user_category = $_SESSION['user_category'];
$user_role = $_SESSION['user_role'];

// Establish Database Connection
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Map categories to table names and relevant columns for searching
// Note: 'all' has no table as it searches across all of them
$searchable_tables = [
    'all' => ['title' => 'All Records', 'table' => null],
    'Community Pharmacy' => ['title' => 'Community Pharmacy', 'table' => 'communitypharmacy', 'columns' => ['Name of Medicine', 'Name of Facility', 'Name of Prescriber']],
    'Local Manufacturers' => ['title' => 'Local Manufacturers', 'table' => 'localmanufacturers', 'columns' => ['Name of Active Pharmaceutical Ingredient', 'Batch Number']],
    'Distributors & Wholesalers' => ['title' => 'Distributors & Wholesalers', 'table' => 'distributorswholesalers', 'columns' => ['Name of Medicine', 'Batch Number']],
    'Importers & Local Manufacturers' => ['title' => 'Importers & Local Manufacturers', 'table' => 'importerslocalmanufacturers', 'columns' => ['Name of Importer/Local Manufacturer', 'Name of Medicine', 'Batch Number']]
];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #188300;
        }
        .collapse-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        .collapse-content.show {
            max-height: 2000px; /* Increased to accommodate tables */
            transition: max-height 0.5s ease-in;
        }
        .profile-dropdown[hidden] {
            display: none;
        }
        .rotate-icon {
            transform: rotate(0deg);
            transition: transform 0.3s ease-in-out;
        }
        .rotate-icon.rotated {
            transform: rotate(180deg);
        }
    </style>
</head>
<body class="flex flex-col items-center min-h-screen">
    <header class="bg-green-800 text-white p-4 shadow-md w-full">
        <div class="container mx-auto flex items-center justify-between relative">
            <div class="flex flex-col items-start space-y-2">
                <img src="nafdaclogo.jpg" alt="NAFDAC Logo" class="h-20 w-auto rounded-md">
                <?php if (strtolower($user_role) === 'super_admin'): ?>
                    <a href="add_new_admin_users.php" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-4 rounded-md transition duration-300 ease-in-out text-center">
                        Add New User
                    </a>
                <?php endif; ?>
            </div>

            <div class="absolute inset-x-0 top-0 flex justify-center mt-4">
                <h1 class="text-2xl font-bold">Admin Dashboard</h1>
            </div>

            <div class="flex items-center space-x-4">
                <span class="text-white text-opacity-75">Welcome, <?php echo htmlspecialchars($username); ?>!</span>
                <div class="relative">
                    <button id="profile-icon" class="flex items-center justify-center w-10 h-10 rounded-full bg-green-700 hover:bg-green-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </button>

                    <div id="profile-details-dropdown" class="profile-dropdown absolute right-0 mt-2 w-64 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-10 p-2" hidden>
                        <div class="p-2 border-b">
                            <a href="profile.php" class="block text-sm font-semibold text-gray-800 hover:bg-gray-100 rounded-md py-1 px-2 transition-colors">
                                <?php echo htmlspecialchars($username); ?>
                            </a>
                            <p class="text-xs text-gray-500 mt-1 px-2"><?php echo htmlspecialchars($user_category); ?></p>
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

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-5xl mt-8">

            <div id="records-toggle" class="flex flex-col sm:flex-row justify-between items-center mb-4 space-y-4 sm:space-y-0 sm:space-x-4 cursor-pointer p-4 rounded-lg hover:bg-gray-100 transition-colors">
                <div class="flex items-center space-x-2">
                    <h3 class="text-2xl font-bold text-gray-800">Uploaded Records</h3>
                    <svg id="records-icon" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500 rotate-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                    <input type="text" id="searchInput" placeholder="Search records..."
                                class="w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                    <select id="categoryFilter" class="w-full sm:w-auto px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <option value="">All Records</option>
                        <option value="Community Pharmacy">Community Pharmacy</option>
                        <option value="Distributors & Wholesalers">Distributors & Wholesalers</option>
                        <option value="Importers & Local Manufacturers">Importers & Local Manufacturers</option>
                        <option value="Local Manufacturers">Local Manufacturers</option>
                    </select>
                </div>
            </div>

            <div id="records-collapsible-content" class="collapse-content">
                <div id="loading-message" class="text-center text-gray-500 hidden mb-4">
                    Loading records...
                </div>
                <div id="records-container" class="mt-4">
                    </div>
            </div>
            </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        const recordsContainer = document.getElementById('records-container');
        const loadingMessage = document.getElementById('loading-message');
        const profileIcon = document.getElementById('profile-icon');
        const profileDropdown = document.getElementById('profile-details-dropdown');
        const recordsToggle = document.getElementById('records-toggle');
        const recordsContent = document.getElementById('records-collapsible-content');
        const recordsIcon = document.getElementById('records-icon');

        // Configuration object for dynamic table headers and data keys
        const tableConfigs = {
            'Community Pharmacy': {
                headers: ['Name of Facility', 'Address of Facility', 'Name of Medicine', 'Date', 'Actions'],
                dataKeys: ['location_name', 'location_address', 'product_name', 'date_uploaded'],
                table_name: 'communitypharmacy'
            },
            'Distributors & Wholesalers': {
                headers: ['Name of Facility', 'Location of Facility', 'Name of Medicine', 'Date', 'Actions'],
                dataKeys: ['location_name', 'location_address', 'product_name', 'date_uploaded'],
                table_name: 'distributorswholesalers'
            },
            'Importers & Local Manufacturers': {
                headers: ['Name of Importer/Local Manufacturer', 'Address', 'Name of Medicine', 'Date', 'Actions'],
                dataKeys: ['location_name', 'location_address', 'product_name', 'date_uploaded'],
                table_name: 'importerslocalmanufacturers'
            },
            'Local Manufacturers': {
                headers: ['Name of Local Manufacturer', 'Address', 'API', 'Date', 'Actions'],
                dataKeys: ['location_name', 'location_address', 'product_name', 'date_uploaded'],
                table_name: 'localmanufacturers'
            }
        };

        // Toggle profile dropdown visibility
        profileIcon.addEventListener('click', function(event) {
            event.stopPropagation();
            profileDropdown.toggleAttribute('hidden');
        });

        // Hide profile dropdown if user clicks outside of it
        document.addEventListener('click', function(event) {
            if (!profileIcon.contains(event.target) && !profileDropdown.contains(event.target)) {
                profileDropdown.setAttribute('hidden', '');
            }
        });

        // Function to group and render records in tables, with collapsible sections
        const renderGroupedTables = (records) => {
            recordsContainer.innerHTML = ''; // Clear previous content

            if (records.length === 0) {
                recordsContainer.innerHTML = `
                    <div class="p-6 bg-red-50 rounded-lg text-center text-red-600 font-semibold shadow-inner">
                        No records found for this category or search term.
                    </div>
                `;
                return;
            }

            const groupedRecords = records.reduce((acc, record) => {
                const category = record.category_title;
                if (!acc[category]) {
                    acc[category] = [];
                }
                acc[category].push(record);
                return acc;
            }, {});

            for (const category in groupedRecords) {
                const config = tableConfigs[category];
                if (!config) continue; // Skip if no config is found

                const categorySection = document.createElement('div');
                categorySection.classList.add('mb-8', 'p-4', 'bg-gray-50', 'rounded-lg', 'shadow-sm');

                const headerId = `category-toggle-${category.replace(/\s/g, '-')}`;
                const contentId = `category-content-${category.replace(/\s/g, '-')}`;

                categorySection.innerHTML = `
                    <div id="${headerId}" class="flex items-center space-x-2 cursor-pointer mb-2">
                        <h4 class="text-xl font-bold text-gray-800">${category}</h4>
                        <svg class="h-6 w-6 text-gray-500 rotate-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                    <div id="${contentId}" class="collapse-content">
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead>
                                    <tr class="bg-gray-100 border-b">
                                        ${config.headers.map(header => `<th class="py-3 px-4 text-left text-xs font-medium text-gray-600 uppercase tracking-wider">${header}</th>`).join('')}
                                    </tr>
                                </thead>
                                <tbody>
                                    </tbody>
                            </table>
                        </div>
                    </div>
                `;

                const tableBody = categorySection.querySelector('tbody');
                groupedRecords[category].forEach(record => {
                    const row = document.createElement('tr');
                    row.classList.add('border-b', 'last:border-b-0', 'hover:bg-gray-50');
                    
                    const cells = config.dataKeys.map(key => `<td class="py-3 px-4 text-sm text-gray-800">${record[key] || 'N/A'}</td>`).join('');
                    const actionsCell = `<td class="py-3 px-4 text-sm text-gray-800">
                                            <a href="view_record.php?id=${record.id}&table=${record.table}" class="inline-block text-blue-600 hover:text-blue-800 transition-colors">View Details</a>
                                         </td>`;
                    
                    row.innerHTML = cells + actionsCell;
                    tableBody.appendChild(row);
                });

                recordsContainer.appendChild(categorySection);

                // Add event listener for the new collapsible section
                const toggleButton = document.getElementById(headerId);
                const contentDiv = document.getElementById(contentId);
                const icon = toggleButton.querySelector('svg');

                toggleButton.addEventListener('click', () => {
                    contentDiv.classList.toggle('show');
                    icon.classList.toggle('rotated');
                });
            }
        };

        // Function to fetch and display records from the server
        const fetchAndRenderRecords = (searchTerm = '', category = '') => {
            loadingMessage.classList.remove('hidden');
            recordsContainer.innerHTML = '';
            
            const url = `admin_fetch_records.php?search=${encodeURIComponent(searchTerm)}&category=${encodeURIComponent(category)}`;
            
            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                loadingMessage.classList.add('hidden');
                renderGroupedTables(data);
            })
            .catch(error => {
                console.error('Error fetching records:', error);
                loadingMessage.classList.add('hidden');
                recordsContainer.innerHTML = `<p class="p-6 bg-red-50 rounded-lg text-center text-red-600 font-semibold shadow-inner">${error.message || 'Failed to load records. Please try again.'}</p>`;
            });
        };

        const debouncedFetchAndRenderRecords = debounce(fetchAndRenderRecords, 500);

        // Toggle records section visibility.
        recordsToggle.addEventListener('click', function(event) {
            recordsContent.classList.toggle('show');
            recordsIcon.classList.toggle('rotated');
            
            if (recordsContent.classList.contains('show')) {
                fetchAndRenderRecords(searchInput.value, categoryFilter.value);
            }
        });

        // Event listener for the search input field
        searchInput.addEventListener('input', (e) => {
            if (recordsContent.classList.contains('show')) {
                debouncedFetchAndRenderRecords(e.target.value, categoryFilter.value);
            }
        });

        // Event listener for the category dropdown
        categoryFilter.addEventListener('change', (e) => {
            if (recordsContent.classList.contains('show')) {
                fetchAndRenderRecords(searchInput.value, e.target.value);
            }
        });

        // Debounce function to prevent excessive API calls while typing
        function debounce(func, delay) {
            let timeout;
            return (...args) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    func.apply(this, args);
                }, delay);
            };
        }

    });
    </script>
</body>
</html>