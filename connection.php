<?php
date_default_timezone_set('Asia/Kolkata');
// date_default_timezone_set('Asia/Kathmandu');
// Define database connection constants
require_once('config.php');

if (ENV === 'dev') {
  error_reporting(1);
  define('DB_HOST', 'localhost');
  define('DB_USER', 'root');
  define('DB_PASSWORD', '');
  define('DB_NAME', 'play_shree');
}



//the factory server
else if (ENV === 'stage') {
  define('DB_HOST', 'localhost');
  define('DB_USER', 'theweihr_pgames');
  define('DB_PASSWORD', 'pgames@1234#123');
  define('DB_NAME', 'theweihr_games');
} else if (ENV === 'prod_demo') {

  define('DB_HOST', 'localhost');
  define('DB_USER', 'goaca33e_ucopy');
  define('DB_PASSWORD', 'ucopy@0097');
  define('DB_NAME', 'goaca33e_gamess_copy');
} else if (ENV === 'prod') {

  define('DB_HOST', 'localhost');
  define('DB_USER', 'goaca33e_pgamess');
  define('DB_PASSWORD', 'uWx0f-J7F34M');
  define('DB_NAME', 'goaca33e_gamess');
}


mysqli_report(MYSQLI_REPORT_OFF);
try {
  $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
  if ($conn) {
    @$conn->query("SET time_zone = '+05:30'");
  }
} catch (Throwable $e) {
  $conn = false;
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
  ? 'https://'
  : 'http://';

$base_url = $protocol . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);

if (!function_exists('normalizeDate')) {
  function normalizeDate($date)
  {
    if (empty($date)) return date('Y-m-d');
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return ($d && $d->format('Y-m-d') === $date) ? $date : date('Y-m-d');
  }
}

require_once(__DIR__ . '/video_cleanup_helper.php');
if ($conn) {
  ensure_video_columns($conn);
}

