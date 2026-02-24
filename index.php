<?php
session_start();

// اتصال قاعدة البيانات
$host = 'localhost';
$dbname = 'salon_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// دوال مساعدة
function isLoggedIn() {
    return isset($_SESSION['client_id']);
}

// معالجة تسجيل الدخول
if(isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ?");
    $stmt->execute([$email]);
    $client = $stmt->fetch();
    
    if($client && password_verify($password, $client['password'])) {
        $_SESSION['client_id'] = $client['id'];
        $_SESSION['client_name'] = $client['name'];
        header("Location: index.php?page=booking");
        exit();
    } else {
        $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة";
    }
}

// معالجة تسجيل حساب جديد
if(isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $whatsapp = $_POST['whatsapp'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO clients (name, email, phone, whatsapp, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $whatsapp, $password]);
        
        $_SESSION['client_id'] = $pdo->lastInsertId();
        $_SESSION['client_name'] = $name;
        header("Location: index.php?page=booking");
        exit();
    } catch(PDOException $e) {
        $error = "البريد الإلكتروني مستخدم بالفعل";
    }
}

// معالجة حجز موعد
if(isset($_POST['book_appointment']) && isLoggedIn()) {
    $employee_id = $_POST['employee_id'];
    $service_id = $_POST['service_id'];
    $app_date = $_POST['app_date'];
    $app_time = $_POST['app_time'];
    
    // حساب وقت الانتهاء
    $stmt = $pdo->prepare("SELECT duration FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    $duration = $service['duration'];
    
    $end_time = date('H:i:s', strtotime($app_time) + ($duration * 60));
    
    // التحقق من توفر الموعد
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE employee_id = ? AND app_date = ? AND app_time = ? AND status IN ('pending', 'approved')");
    $stmt->execute([$employee_id, $app_date, $app_time]);
    
    if($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO appointments (client_id, employee_id, service_id, app_date, app_time, end_time, created_by) VALUES (?, ?, ?, ?, ?, ?, 'client')");
        $stmt->execute([$_SESSION['client_id'], $employee_id, $service_id, $app_date, $app_time, $end_time]);
        
        $appointment_id = $pdo->lastInsertId();
        
        // إضافة إشعار للعميل
        $message = "تم استلام طلب الحجز الخاص بك بنجاح. بانتظار موافقة الإدارة.";
        $stmt = $pdo->prepare("INSERT INTO notifications (client_id, appointment_id, message, type) VALUES (?, ?, ?, 'reminder')");
        $stmt->execute([$_SESSION['client_id'], $appointment_id, $message]);
        
        $success = "تم حجز الموعد بنجاح! سنقوم بإعلامك عند الموافقة.";
    } else {
        $error = "هذا الموعد غير متاح، الرجاء اختيار وقت آخر";
    }
}

// معالجة تسجيل الخروج
if(isset($_GET['page']) && $_GET['page'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit();
}

// جلب الإشعارات للعميل - API
if(isset($_GET['api_get_notifications']) && isLoggedIn()) {
    header('Content-Type: application/json');
    $stmt = $pdo->prepare("SELECT n.*, a.app_date, a.app_time FROM notifications n JOIN appointments a ON n.appointment_id = a.id WHERE n.client_id = ? ORDER BY n.created_at DESC LIMIT 10");
    $stmt->execute([$_SESSION['client_id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تحديث حالة القراءة
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE client_id = ?");
    $stmt->execute([$_SESSION['client_id']]);
    
    echo json_encode($notifications);
    exit();
}

// جلب الأوقات المتاحة
if(isset($_GET['api_get_available_times'])) {
    header('Content-Type: application/json');
    $employee_id = $_GET['employee_id'];
    $date = $_GET['date'];
    
    $stmt = $pdo->prepare("SELECT app_time FROM appointments WHERE employee_id = ? AND app_date = ? AND status IN ('pending', 'approved')");
    $stmt->execute([$employee_id, $date]);
    $booked = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // أوقات العمل من 10 صباحاً إلى 10 مساءً
    $allTimes = [];
    for($hour = 10; $hour <= 22; $hour++) {
        for($minute = 0; $minute < 60; $minute += 30) {
            $time = sprintf("%02d:%02d", $hour, $minute);
            if(!in_array($time, $booked)) {
                $allTimes[] = $time;
            }
        }
    }
    
    echo json_encode(['available_times' => $allTimes]);
    exit();
}

// الصفحة الحالية
$page = $_GET['page'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بيوتي سنتر | Beauty Center</title>
    
    <!-- Font Awesome للأيقونات -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts - خطوط عصرية -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: #2d3436;
        }
        
        /* نافبار راقية */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 5%;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.03);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
            font-size: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .nav-links a i {
            font-size: 1.1rem;
            color: #3498db;
        }
        
        .nav-links a:hover {
            background: rgba(52, 152, 219, 0.05);
            color: #3498db;
        }
        
        .nav-links a:hover i {
            transform: translateY(-2px);
        }
        
        .notification-badge {
            position: relative;
            cursor: pointer;
        }
        
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        /* القائمة المنسدلة للإشعارات */
        .notification-dropdown {
            position: absolute;
            top: 60px;
            left: 20px;
            width: 350px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            display: none;
            z-index: 1001;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .notification-dropdown.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .notification-header {
            padding: 1rem;
            border-bottom: 1px solid #f1f1f1;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
        }
        
        .notification-item.unread {
            background: #f0f7ff;
        }
        
        .notification-item .type {
            font-size: 0.8rem;
            color: #3498db;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .notification-item .message {
            font-weight: 500;
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }
        
        .notification-item .time {
            font-size: 0.75rem;
            color: #95a5a6;
        }
        
        /* الحاوية الرئيسية */
        .container {
            max-width: 1400px;
            margin: 100px auto 2rem;
            padding: 0 2rem;
        }
        
        /* الكروت الراقية */
        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
        }
        
        /* الأزرار الراقية */
        .btn {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #3498db;
            color: #3498db;
        }
        
        .btn-outline:hover {
            background: #3498db;
            color: white;
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.2);
        }
        
        /* حقول الإدخال الراقية */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #eef2f6;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #fafbfc;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
        }
        
        /* الشبكات */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }
        
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        
        /* قسم الهيرو */
        .hero {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.02) 0%, rgba(52, 152, 219, 0.02) 100%);
            border-radius: 30px;
            margin-bottom: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .hero p {
            font-size: 1.2rem;
            color: #7f8c8d;
            margin-bottom: 2rem;
        }
        
        /* بطاقات الخدمات */
        .service-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.03);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
        }
        
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(52, 152, 219, 0.1);
            border-color: rgba(52, 152, 219, 0.2);
        }
        
        .service-card.selected {
            border: 2px solid #3498db;
            background: rgba(52, 152, 219, 0.02);
        }
        
        .service-card i {
            font-size: 2.5rem;
            color: #3498db;
            margin-bottom: 1rem;
        }
        
        .service-card h3 {
            font-size: 1.3rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .service-card .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #3498db;
            margin: 1rem 0;
        }
        
        .service-card .duration {
            color: #7f8c8d;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        /* بطاقات الموظفين */
        .employee-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        
        .employee-card:hover {
            transform: translateX(-5px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.1);
        }
        
        .employee-card.selected {
            border: 2px solid #3498db;
            background: rgba(52, 152, 219, 0.02);
        }
        
        .employee-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .employee-info h4 {
            font-size: 1.1rem;
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }
        
        .employee-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* التقويم */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.8rem;
            margin-top: 1.5rem;
        }
        
        .calendar-day-header {
            text-align: center;
            font-weight: 600;
            color: #2c3e50;
            padding: 0.5rem;
            font-size: 0.9rem;
        }
        
        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(0, 0, 0, 0.02);
        }
        
        .calendar-day:hover:not(.disabled) {
            background: #3498db;
            color: white;
            transform: scale(1.05);
        }
        
        .calendar-day.selected {
            background: #3498db;
            color: white;
        }
        
        .calendar-day.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        
        .calendar-day .day-number {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        /* أوقات المواعيد */
        .time-slots {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.8rem;
            margin-top: 1.5rem;
        }
        
        .time-slot {
            padding: 0.8rem;
            text-align: center;
            background: #f8fafc;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(0, 0, 0, 0.02);
            font-weight: 500;
        }
        
        .time-slot:hover:not(.disabled) {
            background: #3498db;
            color: white;
        }
        
        .time-slot.selected {
            background: #3498db;
            color: white;
        }
        
        .time-slot.disabled {
            background: #f1f3f5;
            color: #adb5bd;
            cursor: not-allowed;
            text-decoration: line-through;
        }
        
        /* جدول المواعيد */
        .appointments-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }
        
        .appointments-table th {
            text-align: right;
            padding: 1rem;
            background: #f8fafc;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid #eef2f6;
        }
        
        .appointments-table td {
            padding: 1rem;
            border-bottom: 1px solid #eef2f6;
            color: #4a5568;
        }
        
        .appointments-table tr:hover {
            background: #f8fafc;
        }
        
        .status-badge {
            padding: 0.35rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        
        .status-completed {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* الإشعارات العائمة */
        .floating-notification {
            position: fixed;
            bottom: 30px;
            left: 30px;
            background: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            display: none;
            animation: slideInLeft 0.3s ease;
            z-index: 2000;
            border-right: 4px solid #3498db;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        @keyframes slideInLeft {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* صفحة تسجيل الدخول */
        .auth-container {
            max-width: 450px;
            margin: 50px auto;
        }
        
        .auth-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: #f8fafc;
            padding: 0.5rem;
            border-radius: 50px;
        }
        
        .auth-tab {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .auth-tab.active {
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            color: #3498db;
        }
        
        .auth-form {
            display: none;
        }
        
        .auth-form.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* تذييل الصفحة */
        .footer {
            background: white;
            padding: 2rem 5%;
            margin-top: 4rem;
            border-top: 1px solid rgba(0, 0, 0, 0.03);
            color: #7f8c8d;
            text-align: center;
        }
        
        /* تحسينات للجوال */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }
            
            .logo {
                font-size: 1.4rem;
            }
            
            .nav-links {
                gap: 0.8rem;
            }
            
            .nav-links a span {
                display: none;
            }
            
            .nav-links a i {
                font-size: 1.3rem;
            }
            
            .container {
                padding: 0 1rem;
                margin-top: 80px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .grid-2, .grid-3, .grid-4 {
                grid-template-columns: 1fr;
            }
            
            .time-slots {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .notification-dropdown {
                width: 300px;
                left: 10px;
            }
            
            .appointments-table {
                font-size: 0.9rem;
            }
            
            .appointments-table th,
            .appointments-table td {
                padding: 0.8rem 0.5rem;
            }
        }
        
        /* تحسينات للتابلت */
        @media (min-width: 769px) and (max-width: 1024px) {
            .grid-3, .grid-4 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <!-- النافبار -->
    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-spa" style="margin-left: 0.5rem;"></i>
            بيوتي سنتر
        </div>
        <div class="nav-links">
            <a href="index.php?page=home">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
            <a href="index.php?page=booking">
                <i class="fas fa-calendar-check"></i>
                <span>حجز موعد</span>
            </a>
            <?php if(isLoggedIn()): ?>
                <a href="index.php?page=profile">
                    <i class="fas fa-user"></i>
                    <span><?php echo $_SESSION['client_name']; ?></span>
                </a>
                <div class="notification-badge" id="notificationBell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-count" id="notificationCount" style="display: none;">0</span>
                </div>
                <a href="index.php?page=logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>خروج</span>
                </a>
            <?php else: ?>
                <a href="index.php?page=login">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>دخول</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- قائمة الإشعارات المنسدلة -->
    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">
            <i class="fas fa-bell" style="margin-left: 0.5rem;"></i>
            الإشعارات
        </div>
        <div id="notificationsList">
            <!-- الإشعارات تظهر هنا -->
        </div>
    </div>
    
    <!-- الإشعار العائم -->
    <div class="floating-notification" id="floatingNotification">
        <i class="fas fa-info-circle" style="color: #3498db;"></i>
        <span id="floatingMessage"></span>
    </div>
    
    <div class="container">
        <?php if(isset($error)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($success)): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 10px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if($page == 'home'): ?>
            <!-- الصفحة الرئيسية -->
            <div class="hero">
                <h1>مرحباً بكم في بيوتي سنتر</h1>
                <p>أفضل مركز للتجميل والعناية بالبشرة - احجز موعدك الآن بكل سهولة</p>
                <a href="index.php?page=booking" class="btn">
                    <i class="fas fa-calendar-plus"></i>
                    احجز موعدك
                </a>
            </div>
            
            <div class="card">
                <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-star" style="color: #3498db;"></i>
                    خدماتنا المميزة
                </h2>
                <div class="grid-3">
                    <?php
                    $services = $pdo->query("SELECT * FROM services WHERE is_active = 1")->fetchAll();
                    foreach($services as $service):
                    ?>
                    <div class="service-card">
                        <i class="fas fa-cut"></i>
                        <h3><?php echo $service['name']; ?></h3>
                        <p class="duration">
                            <i class="far fa-clock"></i>
                            <?php echo $service['duration']; ?> دقيقة
                        </p>
                        <div class="price"><?php echo number_format($service['price']); ?> ₪</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
        <?php elseif($page == 'login'): ?>
            <!-- صفحة تسجيل الدخول -->
            <div class="auth-container">
                <div class="card">
                    <div class="auth-tabs">
                        <div class="auth-tab active" onclick="switchAuthTab('login')">
                            <i class="fas fa-sign-in-alt" style="margin-left: 0.5rem;"></i>
                            تسجيل دخول
                        </div>
                        <div class="auth-tab" onclick="switchAuthTab('register')">
                            <i class="fas fa-user-plus" style="margin-left: 0.5rem;"></i>
                            حساب جديد
                        </div>
                    </div>
                    
                    <!-- نموذج تسجيل الدخول -->
                    <form method="POST" class="auth-form active" id="loginForm">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-envelope" style="margin-left: 0.5rem;"></i>
                                البريد الإلكتروني
                            </label>
                            <input type="email" name="email" required placeholder="example@email.com">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-lock" style="margin-left: 0.5rem;"></i>
                                كلمة المرور
                            </label>
                            <input type="password" name="password" required placeholder="********">
                        </div>
                        <button type="submit" name="login" class="btn" style="width: 100%;">
                            <i class="fas fa-sign-in-alt"></i>
                            دخول
                        </button>
                    </form>
                    
                    <!-- نموذج تسجيل جديد -->
                    <form method="POST" class="auth-form" id="registerForm">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-user"></i>
                                الاسم الكامل
                            </label>
                            <input type="text" name="name" required placeholder="محمد أحمد">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-envelope"></i>
                                البريد الإلكتروني
                            </label>
                            <input type="email" name="email" required placeholder="example@email.com">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-phone"></i>
                                رقم الهاتف
                            </label>
                            <input type="tel" name="phone" required placeholder="05xxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fab fa-whatsapp"></i>
                                رقم الواتساب (اختياري)
                            </label>
                            <input type="tel" name="whatsapp" required placeholder="05xxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-lock"></i>
                                كلمة المرور
                            </label>
                            <input type="password" name="password" required placeholder="********">
                        </div>
                        <button type="submit" name="register" class="btn" style="width: 100%;">
                            <i class="fas fa-user-plus"></i>
                            تسجيل
                        </button>
                    </form>
                </div>
            </div>
            
        <?php elseif($page == 'booking'): ?>
            <?php if(!isLoggedIn()): ?>
                <div class="card" style="text-align: center; padding: 3rem;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #3498db; margin-bottom: 1rem;"></i>
                    <h3 style="margin-bottom: 1rem;">يجب تسجيل الدخول أولاً</h3>
                    <p style="color: #7f8c8d; margin-bottom: 2rem;">لحجز موعد، الرجاء تسجيل الدخول أو إنشاء حساب جديد</p>
                    <a href="index.php?page=login" class="btn">
                        <i class="fas fa-sign-in-alt"></i>
                        تسجيل الدخول
                    </a>
                </div>
            <?php else: ?>
                <div class="card">
                    <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-calendar-plus" style="color: #3498db;"></i>
                        احجز موعدك
                    </h2>
                    
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-user-tie"></i>
                            اختر الموظف
                        </h3>
                        <div class="grid-2">
                            <?php
                            $employees = $pdo->query("SELECT * FROM employees WHERE is_active = 1")->fetchAll();
                            foreach($employees as $emp):
                            ?>
                            <div class="employee-card" onclick="selectEmployee(<?php echo $emp['id']; ?>)">
                                <div class="employee-avatar">
                                    <?php echo mb_substr($emp['name'], 0, 1); ?>
                                </div>
                                <div class="employee-info">
                                    <h4><?php echo $emp['name']; ?></h4>
                                    <p>
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo $emp['role']; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 2rem;">
                        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-cut"></i>
                            اختر الخدمة
                        </h3>
                        <div class="grid-3">
                            <?php
                            $services = $pdo->query("SELECT * FROM services WHERE is_active = 1")->fetchAll();
                            foreach($services as $service):
                            ?>
                            <div class="service-card" onclick="selectService(<?php echo $service['id']; ?>)">
                                <i class="fas fa-cut"></i>
                                <h3><?php echo $service['name']; ?></h3>
                                <p class="duration">
                                    <i class="far fa-clock"></i>
                                    <?php echo $service['duration']; ?> دقيقة
                                </p>
                                <div class="price"><?php echo number_format($service['price']); ?> ₪</div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 2rem;" id="calendarSection" style="display: none;">
                        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-calendar-alt"></i>
                            اختر التاريخ
                        </h3>
                        <div class="calendar-grid" id="calendar">
                            <!-- التقويم يتم بناؤه بالجافاسكريبت -->
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 2rem;" id="timeSection" style="display: none;">
                        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-clock"></i>
                            اختر الوقت المتاح
                        </h3>
                        <div class="time-slots" id="timeSlots">
                            <!-- أوقات المواعيد تظهر هنا -->
                        </div>
                    </div>
                    
                    <form method="POST" id="bookingForm" style="display: none;">
                        <input type="hidden" name="employee_id" id="selectedEmployee">
                        <input type="hidden" name="service_id" id="selectedService">
                        <input type="hidden" name="app_date" id="selectedDate">
                        <input type="hidden" name="app_time" id="selectedTime">
                        <button type="submit" name="book_appointment" class="btn" style="width: 100%; padding: 1rem;">
                            <i class="fas fa-check-circle"></i>
                            تأكيد الحجز
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-history"></i>
                        مواعيدي السابقة
                    </h3>
                    <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>الخدمة</th>
                                <th>الموظف</th>
                                <th>التاريخ</th>
                                <th>الوقت</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("
                                SELECT a.*, e.name as employee_name, s.name as service_name 
                                FROM appointments a 
                                JOIN employees e ON a.employee_id = e.id 
                                JOIN services s ON a.service_id = s.id 
                                WHERE a.client_id = ? 
                                ORDER BY a.app_date DESC, a.app_time DESC 
                                LIMIT 10
                            ");
                            $stmt->execute([$_SESSION['client_id']]);
                            $appointments = $stmt->fetchAll();
                            
                            foreach($appointments as $apt):
                            ?>
                            <tr>
                                <td><?php echo $apt['service_name']; ?></td>
                                <td><?php echo $apt['employee_name']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($apt['app_date'])); ?></td>
                                <td><?php echo $apt['app_time']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $apt['status']; ?>">
                                        <i class="fas fa-<?php 
                                            if($apt['status'] == 'pending') echo 'hourglass-half';
                                            elseif($apt['status'] == 'approved') echo 'check-circle';
                                            elseif($apt['status'] == 'completed') echo 'check-double';
                                            elseif($apt['status'] == 'rejected') echo 'times-circle';
                                        ?>"></i>
                                        <?php 
                                        if($apt['status'] == 'pending') echo 'قيد الانتظار';
                                        elseif($apt['status'] == 'approved') echo 'تمت الموافقة';
                                        elseif($apt['status'] == 'completed') echo 'مكتمل';
                                        elseif($apt['status'] == 'rejected') echo 'مرفوض';
                                        ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
        <?php elseif($page == 'profile' && isLoggedIn()): ?>
            <?php
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$_SESSION['client_id']]);
            $client = $stmt->fetch();
            ?>
            <div class="card">
                <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-user-circle" style="color: #3498db;"></i>
                    الملف الشخصي
                </h2>
                <div class="grid-2">
                    <div>
                        <p style="margin-bottom: 1rem;">
                            <i class="fas fa-user" style="width: 25px; color: #3498db;"></i>
                            <strong>الاسم:</strong> <?php echo $client['name']; ?>
                        </p>
                        <p style="margin-bottom: 1rem;">
                            <i class="fas fa-envelope" style="width: 25px; color: #3498db;"></i>
                            <strong>البريد الإلكتروني:</strong> <?php echo $client['email']; ?>
                        </p>
                        <p style="margin-bottom: 1rem;">
                            <i class="fas fa-phone" style="width: 25px; color: #3498db;"></i>
                            <strong>رقم الهاتف:</strong> <?php echo $client['phone']; ?>
                        </p>
                        <p style="margin-bottom: 1rem;">
                            <i class="fab fa-whatsapp" style="width: 25px; color: #25D366;"></i>
                            <strong>الواتساب:</strong> <?php echo $client['whatsapp'] ?: 'غير محدد'; ?>
                        </p>
                    </div>
                </div>
            </div>
            
        <?php elseif($page == 'logout'): ?>
            <?php
            session_destroy();
            header("Location: index.php");
            exit();
            ?>
        <?php endif; ?>
    </div>
    
    <!-- الفوتر -->
    <footer class="footer">
        <p>© 2024 بيوتي سنتر - جميع الحقوق محفوظة</p>
    </footer>
    
    <script>
        // متغيرات عامة
        let selectedEmployee = null;
        let selectedService = null;
        let selectedDate = null;
        let selectedTime = null;
        
        // دوال اختيار الموظف والخدمة
        function selectEmployee(id) {
            selectedEmployee = id;
            document.getElementById('selectedEmployee').value = id;
            document.querySelectorAll('.employee-card').forEach(card => {
                card.classList.remove('selected');
                if(card.querySelector('h4')?.textContent.includes(id.toString())) {
                    // هذا تبسيط - في الواقع نحتاج لتخزين الـ id في data attribute
                }
            });
            event.currentTarget.classList.add('selected');
            checkSelection();
        }
        
        function selectService(id) {
            selectedService = id;
            document.getElementById('selectedService').value = id;
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            checkSelection();
        }
        
        function checkSelection() {
            if(selectedEmployee && selectedService) {
                document.getElementById('calendarSection').style.display = 'block';
                generateCalendar();
            }
        }
        
        // بناء التقويم
        function generateCalendar() {
            const today = new Date();
            const year = today.getFullYear();
            const month = today.getMonth();
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            
            const daysInMonth = lastDay.getDate();
            const startingDay = firstDay.getDay(); // 0 = الأحد
            
            const arabicDays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
            
            let calendarHTML = '';
            
            // إضافة أسماء الأيام
            arabicDays.forEach(day => {
                calendarHTML += `<div class="calendar-day-header">${day}</div>`;
            });
            
            // إضافة فراغات للأيام السابقة
            for(let i = 0; i < startingDay; i++) {
                calendarHTML += '<div></div>';
            }
            
            // إضافة أيام الشهر
            for(let d = 1; d <= daysInMonth; d++) {
                const dateStr = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                const date = new Date(dateStr);
                date.setHours(0,0,0,0);
                const today2 = new Date();
                today2.setHours(0,0,0,0);
                const isPast = date < today2;
                
                calendarHTML += `
                    <div class="calendar-day ${isPast ? 'disabled' : ''}" onclick="${!isPast ? `selectDate('${dateStr}')` : ''}">
                        <span class="day-number">${d}</span>
                    </div>
                `;
            }
            
            document.getElementById('calendar').innerHTML = calendarHTML;
        }
        
        // اختيار التاريخ
        function selectDate(date) {
            selectedDate = date;
            document.getElementById('selectedDate').value = date;
            
            document.querySelectorAll('.calendar-day').forEach(day => {
                day.classList.remove('selected');
            });
            event.target.closest('.calendar-day').classList.add('selected');
            
            // جلب الأوقات المتاحة
            fetchAvailableTimes(date);
        }
        
        // جلب الأوقات المتاحة
        function fetchAvailableTimes(date) {
            if(!selectedEmployee) return;
            
            document.getElementById('timeSection').style.display = 'block';
            
            fetch(`index.php?api_get_available_times=1&employee_id=${selectedEmployee}&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    displayTimeSlots(data.available_times);
                });
        }
        
        // عرض الأوقات المتاحة
        function displayTimeSlots(availableTimes) {
            const slotsDiv = document.getElementById('timeSlots');
            
            let slotsHTML = '';
            availableTimes.forEach(time => {
                slotsHTML += `
                    <div class="time-slot" onclick="selectTime('${time}')">
                        ${time}
                    </div>
                `;
            });
            
            slotsDiv.innerHTML = slotsHTML;
        }
        
        // اختيار الوقت
        function selectTime(time) {
            selectedTime = time;
            document.getElementById('selectedTime').value = time;
            
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            event.target.classList.add('selected');
            
            document.getElementById('bookingForm').style.display = 'block';
        }
        
        // تبديل علامات التبويب في صفحة تسجيل الدخول
        function switchAuthTab(tab) {
            document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
            
            if(tab === 'login') {
                document.querySelector('.auth-tab:first-child').classList.add('active');
                document.getElementById('loginForm').classList.add('active');
            } else {
                document.querySelector('.auth-tab:last-child').classList.add('active');
                document.getElementById('registerForm').classList.add('active');
            }
        }
        
        // نظام الإشعارات
        function checkNotifications() {
            fetch('index.php?api_get_notifications=1')
                .then(response => response.json())
                .then(notifications => {
                    if(notifications.length > 0) {
                        document.getElementById('notificationCount').style.display = 'flex';
                        document.getElementById('notificationCount').textContent = notifications.length;
                        
                        let notificationsHTML = '';
                        notifications.forEach(n => {
                            const typeIcon = n.type == 'approved' ? 'check-circle' : (n.type == 'rejected' ? 'times-circle' : 'info-circle');
                            const typeColor = n.type == 'approved' ? '#00b894' : (n.type == 'rejected' ? '#d63031' : '#3498db');
                            
                            notificationsHTML += `
                                <div class="notification-item ${n.is_read ? '' : 'unread'}">
                                    <div class="type">
                                        <i class="fas fa-${typeIcon}" style="color: ${typeColor};"></i>
                                        ${n.type == 'approved' ? 'تم الموافقة' : n.type == 'rejected' ? 'تم الرفض' : 'إشعار'}
                                    </div>
                                    <div class="message">${n.message}</div>
                                    <div class="time">${n.created_at}</div>
                                </div>
                            `;
                        });
                        document.getElementById('notificationsList').innerHTML = notificationsHTML;
                        
                        // عرض إشعار عائم لآخر إشعار غير مقروء
                        const unread = notifications.find(n => !n.is_read);
                        if(unread) {
                            showFloatingNotification(unread.message);
                        }
                    }
                });
        }
        
        function showFloatingNotification(message) {
            document.getElementById('floatingMessage').textContent = message;
            document.getElementById('floatingNotification').style.display = 'flex';
            
            setTimeout(() => {
                document.getElementById('floatingNotification').style.display = 'none';
            }, 5000);
        }
        
        // فتح/إغلاق قائمة الإشعارات
        document.getElementById('notificationBell')?.addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('notificationDropdown').classList.toggle('show');
        });
        
        document.addEventListener('click', function() {
            document.getElementById('notificationDropdown')?.classList.remove('show');
        });
        
        // فحص الإشعارات كل 30 ثانية
        <?php if(isLoggedIn()): ?>
        setInterval(checkNotifications, 30000);
        checkNotifications();
        <?php endif; ?>
    </script>
</body>
</html>