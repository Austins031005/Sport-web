<?php

$root_path = $_SERVER['DOCUMENT_ROOT'] . '/cnm/sport-web/';


echo "<h1>Test truy cập thành công!</h1>";
echo "<p>Bạn đã truy cập thành công vào thư mục export_excel.</p>";
echo "<p>Thông tin PHP:</p>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "PHP Loaded Extensions: \n";
$extensions = get_loaded_extensions();
sort($extensions);
echo implode(", ", $extensions);
echo "</pre>";

// Kiểm tra file vendor/autoload.php
echo "<p>Kiểm tra file autoload.php:</p>";
if (file_exists($root_path . 'vendor/autoload.php')) {
    echo "<p style='color:green'>File vendor/autoload.php tồn tại</p>";
} else {
    echo "<p style='color:red'>File vendor/autoload.php KHÔNG tồn tại</p>";
}

// Kiểm tra thư mục phpoffice
echo "<p>Kiểm tra thư mục phpoffice trong vendor:</p>";
if (is_dir($root_path . 'vendor/phpoffice')) {
    echo "<p style='color:green'>Thư mục vendor/phpoffice tồn tại</p>";
    
    // Liệt kê các file trong thư mục phpoffice
    echo "<p>Nội dung thư mục phpoffice:</p>";
    echo "<pre>";
    $files = scandir($root_path . 'vendor/phpoffice');
    print_r($files);
    echo "</pre>";
} else {
    echo "<p style='color:red'>Thư mục vendor/phpoffice KHÔNG tồn tại</p>";
}

// Liên kết đến trang index.php
echo "<p><a href='../../index_ad.php?export_excel&date=" . date('Y-m-d') . "'>Thử xuất báo cáo Excel</a></p>";
?> 