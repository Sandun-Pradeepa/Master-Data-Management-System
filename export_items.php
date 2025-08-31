<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/export_functions.php';

// Redirect if not logged in
requireLogin();

$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Get export format
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

// Get all items
$items = getUserItems($user_id, $is_admin, $pdo);

// Prepare data for export
$exportData = [];
foreach ($items as $item) {
    $exportData[] = [
        'Code' => $item['code'],
        'Name' => $item['name'],
        'Brand' => $item['brand_name'],
        'Category' => $item['category_name'],
        'Status' => $item['status'],
        'Created At' => $item['created_at']
    ];
}

// Export based on format
$filename = 'items_export_' . date('Y-m-d') . '.' . $format;

switch ($format) {
    case 'csv':
        exportToCSV($exportData, $filename);
        break;
        
    case 'xls':
    case 'xlsx':
        exportToExcel($exportData, 'items_export_' . date('Y-m-d') . '.xls');
        break;
        
    case 'pdf':
        exportToPDF($exportData, $filename);
        break;
        
    default:
        exportToCSV($exportData, $filename);
        break;
}
?>