<?php
// includes/header.php
if (!defined('BASE_URL')) {
    $config_path = __DIR__ . '/../config.php';
    if (file_exists($config_path)) {
        require_once $config_path;
    } else {
        die("FATAL ERROR: Configuration file not found by header.php.");
    }
}

if (!function_exists('escape')) { // Ensure functions.php is loaded
    $functions_path = __DIR__ . '/functions.php';
    if (file_exists($functions_path)) {
        require_once $functions_path;
    } else {
        die("FATAL ERROR: functions.php not found by header.php.");
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo isset($page_title) ? escape($page_title) . ' | ' : ''; ?>Hotel Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
  <style>
    body { display: flex; flex-direction: column; min-height: 100vh; }
    .footer { margin-top: auto; }
  </style>
</head>
<body class="d-flex flex-column">
  <?php
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show m-0 rounded-0 text-center" role="alert">
                ' . escape($_SESSION['error_message']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
        unset($_SESSION['error_message']);
    }
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success alert-dismissible fade show m-0 rounded-0 text-center" role="alert">
                ' . escape($_SESSION['success_message']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
        unset($_SESSION['success_message']);
    }
  ?>