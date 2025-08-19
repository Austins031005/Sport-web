<?php
session_start();
error_reporting(E_ERROR | E_PARSE);
ob_start();
$isLoggedIn = isset($_SESSION['login_ad']);
if (!$isLoggedIn) {
    if (!isset($_GET['login'])) {
        header("Location: index_ad.php?login");
        exit();
    }
}

if (isset($_GET['login'])) {
    $page_ad = 'login';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos'])) {
    $page_ad = 'pos';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos_management'])) {
    $page_ad = 'pos_management';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos_schedule'])) {
    $page_ad = 'pos_schedule';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos_report'])) {
    $page_ad = 'pos_report';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos_end_day_report'])) {
    $page_ad = 'pos_end_day_report';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
if (isset($_GET['pos_management_onl'])) {
    $page_ad = 'pos_management_onl';
    include("page_ad/" . $page_ad . "/index.php");
    exit();
}
include("class/classdatabase.php");
include("layout/sidebar.php");
if (isset($_GET['order_ad'])) {
    $page_ad = 'order_ad';
} else if (isset($_GET['dashboard'])) {
    $page_ad = 'dashboard';
} else if (isset($_GET['report_Order'])) {
    $page_ad = 'report_Order';
} else if (isset($_GET['report_endday'])) {
    $page_ad = 'report_endday';
} else if (isset($_GET['export_excel'])) {
    $page_ad = 'export_excel';
} else if (isset($_GET['logout'])) {
    $page_ad = 'logout';
} else if (isset($_GET['rule'])) {
    $page_ad = 'rule';
} else if (isset($_GET['discount'])) {
    $page_ad = 'discount';
} else if (isset($_GET['order_detail'])) {
    $page_ad = 'order_detail';
} else if (isset($_GET['staff'])) {
    $page_ad = 'staff';
} else if (isset($_GET['customer'])) {
    $page_ad = 'customer';
} else if (isset($_GET['role'])) {
    $page_ad = 'role';
} else if (isset($_GET['setting_court'])) {
    $page_ad = 'setting_court';
} else if (isset($_GET['staff'])) {
    $page_ad = 'staff';
} else if (isset($_GET['court'])) {
    $page_ad = 'court';
} else if (isset($_GET['edit_court'])) {
    $page_ad = 'edit_court';
} else if (isset($_GET['chat'])) {
    $page_ad = 'chat';
} else if (isset($_GET['home'])) {
    $page_ad = 'home';
}  else {
    $page_ad = 'home';
}
include("page_ad/" . $page_ad . "/index.php");
?>