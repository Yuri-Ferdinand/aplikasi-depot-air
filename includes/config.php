<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect('localhost', 'root', '', 'hydroflow');
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    die("Gagal menyambung ke database!");
}
?>