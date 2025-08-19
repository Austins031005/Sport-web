<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="apple-touch-icon" sizes="76x76" href="layout/img/img_ad/apple-icon.png">
    <link rel="icon" type="image/png" href="layout/img/logo.png">
    <title>
        ADMIN
    </title>
    <link rel="stylesheet" type="text/css"
        href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700,900|Roboto+Slab:400,700" />
    <link href="layout/css/nucleo-icons.css" rel="stylesheet" />
    <link href="layout/css/nucleo-svg.css" rel="stylesheet" />
    <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <!-- Lightbox2 JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <!-- CSS Files -->
    <link id="pagestyle" href="layout/css/material-dashboard.css?v=3.0.0" rel="stylesheet" />
    <link rel="stylesheet" href="../../layout/css/cssrole.css">
    <style>
        html,
        body {
            height: 100%;
            margin: 0;
        }

        #sidenav-main {
            height: 100vh;

            margin-bottom: 30px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        #sidenav-main::-webkit-scrollbar {
            width: 6px;
        }

        #sidenav-main::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        .nav-link.active {
            background-color: #015FC9;
        }
    </style>



</head>



<body class="g-sidenav-show bg-gray-200">
    <aside
        class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3  bg-gradient-dark mb-5"
        id="sidenav-main">
        <div class="sidenav-header">
            <i class="fas fa-times p-3 cursor-pointer text-white opacity-5 position-absolute end-0 top-0 d-none d-xl-none"
                aria-hidden="true" id="iconSidenav"></i>
            <a class="navbar-brand m-5" target="_blank">
                <img src="layout/img/logo.png"
                    style="width: 130px;height: 70px;margin-top: 25px;margin-bottom: 30px;border-radius: 10px;"
                    alt="main_logo">
            </a>
        </div>
        <hr class="horizontal light mt-0 mb-2">
        <div class="collapse navbar-collapse  w-auto  max-height-vh-100" id="sidenav-collapse-main">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?chat">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">support_agent</i>
                        </div>
                        <b class="nav-link-text ms-1">Hỗ trợ khách hàng</b>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?order_ad">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">receipt_long</i>
                        </div>
                        <b class="nav-link-text ms-1">Hóa đơn</b>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?rule">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">policy</i>
                        </div>
                        <b class="nav-link-text ms-1">Chính sách</b>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?discount">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">local_offer</i>
                        </div>
                        <b class="nav-link-text ms-1">Khuyến mãi</b>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?staff">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">people</i>
                        </div>
                        <b class="nav-link-text ms-1">Nhân viên</b>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?customer">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">people</i>
                        </div>
                        <b class="nav-link-text ms-1">Khách hàng</b>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?role">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">people</i>
                        </div>
                        <b class="nav-link-text ms-1">Vai trò</b>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?court">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">policy</i>
                        </div>
                        <b class="nav-link-text ms-1">Cấu hình sân</b>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="index_ad.php?pos">
                        <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                            <i class="material-icons opacity-10">point_of_sale</i>
                        </div>
                        <b class="nav-link-text ms-1">POS offline</b>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white d-flex justify-content-between align-items-center report-toggle"
                        href="#">
                        <div class="d-flex align-items-center">
                            <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                                <i class="material-icons opacity-10">bar_chart</i>
                            </div>
                            <b class="nav-link-text ms-1">Báo cáo</b>
                        </div>
                        <i class="bi bi-chevron-down toggle-icon"></i>
                    </a>
                    <ul class="nav flex-column ms-4 collapse" id="reportSubmenu">
                        <li class="nav-item">
                            <a class="nav-link text-white" href="index_ad.php?dashboard">Báo cáo Doanh thu</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="index_ad.php?report_Order">Báo cáo Đơn đặt</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="index_ad.php?report_endday">Báo cáo Cuối ngày</a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item">
                    <?php if (isset($_SESSION['login_ad'])): ?>
                        <a class="nav-link text-white" href="index_ad.php?logout">
                            <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                                <i class="material-icons opacity-10">logout</i>
                            </div>
                            <b class="nav-link-text ms-1">Sign Out</b>
                        </a>
                    <?php else: ?>
                        <a class="nav-link text-white" href="index_ad.php?login">
                            <div class="text-white text-center me-2 d-flex align-items-center justify-content-center">
                                <i class="material-icons opacity-10">login</i>
                            </div>
                            <b class="nav-link-text ms-1">Sign In</b>
                        </a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </aside>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">

        <style>
            .nav-link.active {
                background-color: #015FC9;
            }
        </style>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                // Lấy tất cả các liên kết trong sidebar
                let links = document.querySelectorAll(".nav-link");
                let currentURL = window.location.href; // Lấy URL hiện tại của trang

                // Duyệt qua tất cả các liên kết và kiểm tra URL
                links.forEach(link => {
                    if (currentURL.includes(link.getAttribute("href"))) {
                        // Nếu URL của trang hiện tại chứa URL của liên kết, thêm class 'active'
                        link.classList.add("active");
                    } else {
                        // Nếu không, loại bỏ class 'active'
                        link.classList.remove("active");
                    }
                });

                // Xử lý trường hợp menu con (Báo cáo)
                let reportSubLinks = document.querySelectorAll("#reportSubmenu .nav-link");
                let reportMenu = document.getElementById("reportSubmenu");
                let reportToggle = document.querySelector(".report-toggle");

                // Duyệt qua các liên kết con của menu Báo cáo và kiểm tra
                reportSubLinks.forEach(subLink => {
                    if (currentURL.includes(subLink.getAttribute("href"))) {
                        reportMenu.classList.add("show"); // Mở menu con nếu trang hiện tại thuộc menu này
                        reportToggle.classList.add("active"); // Đánh dấu menu chính là active
                    }
                });

                // Xử lý sự kiện khi click vào menu Báo cáo
                reportToggle.addEventListener("click", function (event) {
                    event.preventDefault();
                    reportMenu.classList.toggle("show"); // Toggle hiển thị menu con khi click
                });
            });
        </script>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>