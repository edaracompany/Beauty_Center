<?php
session_start();

// كلمة مرور بسيطة للدخول
$admin_password = 'admin123';

// التحقق من الدخول
if(isset($_POST['admin_login'])) {
    if($_POST['password'] == $admin_password) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = "كلمة المرور غير صحيحة";
    }
}

if(isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit();
}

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

// معالجة الإجراءات

// إضافة موظف
if(isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $salary = $_POST['salary'];
    $hire_date = $_POST['hire_date'];
    
    $stmt = $pdo->prepare("INSERT INTO employees (name, phone, role, salary, hire_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $phone, $role, $salary, $hire_date]);
    header("Location: admin.php?page=employees&success=1");
    exit();
}

// تحديث موظف
if(isset($_POST['update_employee'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $salary = $_POST['salary'];
    
    $stmt = $pdo->prepare("UPDATE employees SET name=?, phone=?, role=?, salary=? WHERE id=?");
    $stmt->execute([$name, $phone, $role, $salary, $id]);
    header("Location: admin.php?page=employees&success=1");
    exit();
}

// حذف موظف
if(isset($_GET['delete_employee'])) {
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$_GET['delete_employee']]);
    header("Location: admin.php?page=employees&deleted=1");
    exit();
}

// إضافة خدمة
if(isset($_POST['add_service'])) {
    $name = $_POST['name'];
    $duration = $_POST['duration'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("INSERT INTO services (name, duration, price, description) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $duration, $price, $description]);
    header("Location: admin.php?page=services&success=1");
    exit();
}

// تحديث خدمة
if(isset($_POST['update_service'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $duration = $_POST['duration'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("UPDATE services SET name=?, duration=?, price=?, description=? WHERE id=?");
    $stmt->execute([$name, $duration, $price, $description, $id]);
    header("Location: admin.php?page=services&success=1");
    exit();
}

// حذف خدمة
if(isset($_GET['delete_service'])) {
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$_GET['delete_service']]);
    header("Location: admin.php?page=services&deleted=1");
    exit();
}

// إضافة موعد من لوحة التحكم
if(isset($_POST['add_appointment_admin'])) {
    $client_id = $_POST['client_id'];
    $employee_id = $_POST['employee_id'];
    $service_id = $_POST['service_id'];
    $app_date = $_POST['app_date'];
    $app_time = $_POST['app_time'];
    $status = $_POST['status'];
    
    // حساب وقت الانتهاء
    $stmt = $pdo->prepare("SELECT duration FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    $duration = $service['duration'];
    
    $end_time = date('H:i:s', strtotime($app_time) + ($duration * 60));
    
    $stmt = $pdo->prepare("INSERT INTO appointments (client_id, employee_id, service_id, app_date, app_time, end_time, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 'admin')");
    $stmt->execute([$client_id, $employee_id, $service_id, $app_date, $app_time, $end_time, $status]);
    
    // إضافة إشعار للعميل
    $appointment_id = $pdo->lastInsertId();
    if($status == 'approved') {
        $message = "تم تأكيد موعدك بتاريخ $app_date الساعة $app_time";
        $stmt = $pdo->prepare("INSERT INTO notifications (client_id, appointment_id, message, type) VALUES (?, ?, ?, 'approved')");
        $stmt->execute([$client_id, $appointment_id, $message]);
    }
    
    header("Location: admin.php?page=appointments&success=1");
    exit();
}

// تحديث حالة الموعد
if(isset($_GET['update_appointment'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];
    
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    // إضافة إشعار للعميل
    $stmt = $pdo->prepare("SELECT client_id, app_date, app_time FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
    $apt = $stmt->fetch();
    
    $message = $status == 'approved' ? "تم الموافقة على موعدكم بتاريخ {$apt['app_date']} الساعة {$apt['app_time']}" : 
               ($status == 'rejected' ? "عذراً، تم رفض الموعد، الرجاء اختيار وقت آخر" :
               "تم إلغاء الموعد");
    
    $type = $status == 'approved' ? 'approved' : ($status == 'rejected' ? 'rejected' : 'reminder');
    
    $stmt = $pdo->prepare("INSERT INTO notifications (client_id, appointment_id, message, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$apt['client_id'], $id, $message, $type]);
    
    header("Location: admin.php?page=appointments&updated=1");
    exit();
}

// إضافة راتب
if(isset($_POST['add_payroll'])) {
    $employee_id = $_POST['employee_id'];
    $month = $_POST['month'];
    $base_salary = $_POST['base_salary'];
    $bonus = $_POST['bonus'] ?: 0;
    $deductions = $_POST['deductions'] ?: 0;
    $net_salary = $base_salary + $bonus - $deductions;
    $payment_date = $_POST['payment_date'];
    
    $stmt = $pdo->prepare("INSERT INTO payrolls (employee_id, month, base_salary, bonus, deductions, net_salary, payment_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'paid')");
    $stmt->execute([$employee_id, $month, $base_salary, $bonus, $deductions, $net_salary, $payment_date]);
    header("Location: admin.php?page=payroll&success=1");
    exit();
}

// إضافة صنف للمخزون
if(isset($_POST['add_inventory'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $unit = $_POST['unit'];
    $min_quantity = $_POST['min_quantity'];
    $price_per_unit = $_POST['price_per_unit'];
    $supplier = $_POST['supplier'];
    
    $stmt = $pdo->prepare("INSERT INTO inventory (name, category, quantity, unit, min_quantity, price_per_unit, supplier) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $category, $quantity, $unit, $min_quantity, $price_per_unit, $supplier]);
    
    // تسجيل حركة دخول
    $inventory_id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO inventory_movements (inventory_id, type, quantity, reason) VALUES (?, 'in', ?, 'إضافة جديدة')");
    $stmt->execute([$inventory_id, $quantity]);
    
    header("Location: admin.php?page=inventory&success=1");
    exit();
}

// تحديث المخزون (إضافة كمية)
if(isset($_POST['update_inventory'])) {
    $id = $_POST['id'];
    $quantity = $_POST['quantity'];
    $reason = $_POST['reason'];
    
    $stmt = $pdo->prepare("UPDATE inventory SET quantity = quantity + ? WHERE id = ?");
    $stmt->execute([$quantity, $id]);
    
    $stmt = $pdo->prepare("INSERT INTO inventory_movements (inventory_id, type, quantity, reason) VALUES (?, 'in', ?, ?)");
    $stmt->execute([$id, $quantity, $reason]);
    
    header("Location: admin.php?page=inventory&updated=1");
    exit();
}

// إنشاء فاتورة جديدة
if(isset($_POST['create_invoice'])) {
    $client_id = $_POST['client_id'] ?: null;
    $employee_id = $_POST['employee_id'] ?: null;
    $items = json_decode($_POST['items'], true);
    $discount = $_POST['discount'] ?: 0;
    $payment_method = $_POST['payment_method'];
    $notes = $_POST['notes'];
    
    $subtotal = 0;
    foreach($items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $tax = $subtotal * 0.15; // 15% ضريبة
    $final_amount = $subtotal + $tax - $discount;
    
    // إنشاء رقم فاتورة فريد
    $invoice_number = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $stmt = $pdo->prepare("INSERT INTO invoices (invoice_number, client_id, employee_id, total_amount, tax_amount, discount_amount, final_amount, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$invoice_number, $client_id, $employee_id, $subtotal, $tax, $discount, $final_amount, $payment_method, $notes]);
    
    $invoice_id = $pdo->lastInsertId();
    
    // إضافة بنود الفاتورة
    foreach($items as $item) {
        $stmt = $pdo->prepare("INSERT INTO invoice_items (invoice_id, service_id, description, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$invoice_id, $item['service_id'] ?: null, $item['description'], $item['quantity'], $item['price'], $item['price'] * $item['quantity']]);
    }
    
    // إشعار للعميل
    if($client_id) {
        $message = "تم إنشاء فاتورة جديدة رقم $invoice_number بقيمة $final_amount ₪";
        $stmt = $pdo->prepare("INSERT INTO notifications (client_id, message, type) VALUES (?, ?, 'invoice')");
        $stmt->execute([$client_id, $message]);
    }
    
    header("Location: admin.php?page=invoices&success=1&invoice_id=$invoice_id");
    exit();
}

// الصفحة الحالية
$page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم بيوتي سنتر | Beauty Center Dashboard</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }
        
        body {
            background: #f5f7fa;
            display: flex;
            color: #2c3e50;
        }
        
        /* الشريط الجانبي */
        .sidebar {
            width: 280px;
            background: white;
            height: 100vh;
            position: fixed;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.02);
            padding: 2rem 1rem;
            overflow-y: auto;
            border-left: 1px solid rgba(0, 0, 0, 0.02);
        }
        
        .sidebar-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .sidebar-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-header p {
            color: #95a5a6;
            font-size: 0.9rem;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1rem;
            color: #7f8c8d;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .sidebar-menu a i {
            width: 24px;
            color: #3498db;
            font-size: 1.2rem;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(135deg, #f8faff 0%, #f0f7ff 100%);
            color: #3498db;
        }
        
        .sidebar-menu a:hover i,
        .sidebar-menu a.active i {
            transform: scale(1.1);
        }
        
        .sidebar-divider {
            height: 1px;
            background: #eef2f6;
            margin: 1.5rem 0;
        }
        
        /* المحتوى الرئيسي */
        .main-content {
            flex: 1;
            margin-right: 280px;
            padding: 2rem;
        }
        
        /* الهيدر */
        .header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .header h1 i {
            color: #3498db;
            margin-left: 0.5rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
        }
        
        /* الكروت */
        .card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
            border: 1px solid rgba(0, 0, 0, 0.02);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .card-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .card-header h3 i {
            color: #3498db;
            margin-left: 0.5rem;
        }
        
        /* الإحصائيات */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid rgba(0, 0, 0, 0.02);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(52, 152, 219, 0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #f8faff 0%, #e8f0fe 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #3498db;
        }
        
        .stat-info h4 {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 0.25rem;
        }
        
        .stat-info .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }
        
        /* الجداول */
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: right;
            padding: 1rem;
            background: #f8fafc;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid #eef2f6;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid #eef2f6;
            color: #4a5568;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        /* الأزرار */
        .btn {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #3498db;
            color: #3498db;
        }
        
        .btn-outline:hover {
            background: #3498db;
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #c0392b 0%, #e74c3c 100%);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%);
            color: #2c3e50;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        /* حقول الإدخال */
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.9rem;
        }
        
        .form-group label i {
            color: #3498db;
            margin-left: 0.5rem;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 2px solid #eef2f6;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s;
            background: #fafbfc;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        /* حالة المواعيد */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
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
        
        .status-cancelled {
            background: #e2e3e5;
            color: #383d41;
        }
        
        /* الأليرتات */
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* الشبكات */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        
        /* التقويم */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
            margin-top: 1rem;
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
            border-radius: 12px;
            padding: 0.5rem;
            border: 1px solid rgba(0, 0, 0, 0.02);
        }
        
        .calendar-day.has-appointments {
            background: #e3f2fd;
            border: 2px solid #3498db;
        }
        
        .calendar-day .day-number {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .calendar-day .count {
            font-size: 0.75rem;
            color: #3498db;
        }
        
        /* صفحة تسجيل الدخول */
        .login-container {
            max-width: 400px;
            margin: 100px auto;
        }
        
        .login-card {
            background: white;
            border-radius: 30px;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.05);
        }
        
        .login-card h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* التبويبات */
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            background: #f8fafc;
            padding: 0.5rem;
            border-radius: 50px;
        }
        
        .tab {
            flex: 1;
            text-align: center;
            padding: 0.7rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .tab.active {
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            color: #3498db;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        /* نافذة الطباعة */
        @media print {
            .sidebar, .header-actions, .btn, .no-print {
                display: none;
            }
            .main-content {
                margin: 0;
                padding: 0;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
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
        
        /* تحسينات للجوال */
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                display: none;
            }
            .main-content {
                margin-right: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .grid-2, .grid-3 {
                grid-template-columns: 1fr;
            }
        }
        /* زر القائمة للجوال */
.menu-toggle {
    display: none;
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1001;
    background: white;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: #3498db;
    transition: all 0.3s;
}

.menu-toggle:hover {
    background: #3498db;
    color: white;
    transform: scale(1.1);
}

/* طبقة معتمة خلف القائمة */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 998;
    opacity: 0;
    transition: opacity 0.3s;
}

.sidebar-overlay.active {
    display: block;
    opacity: 1;
}

/* تحسينات الشريط الجانبي للجوال */
@media (max-width: 768px) {
    .menu-toggle {
        display: flex;
    }
    
    .sidebar {
        position: fixed;
        top: 0;
        right: -280px;
        width: 280px;
        height: 100vh;
        background: white;
        z-index: 999;
        transition: right 0.3s ease;
        box-shadow: -5px 0 30px rgba(0, 0, 0, 0.1);
        display: block !important;
    }
    
    .sidebar.open {
        right: 0;
    }
    
    .main-content {
        margin-right: 0;
        width: 100%;
    }
    
    .menu-toggle i.fa-times {
        color: #e74c3c;
    }
    
    /* تعديل حجم الخطوط للجوال */
    .sidebar-menu a {
        padding: 0.7rem 1rem;
        font-size: 0.95rem;
    }
    
    .sidebar-menu a i {
        font-size: 1.1rem;
    }
    
    .sidebar-header h2 {
        font-size: 1.5rem;
    }
}

/* تحسينات للتابلت */
@media (min-width: 769px) and (max-width: 1024px) {
    .sidebar {
        width: 240px;
    }
    
    .main-content {
        margin-right: 240px;
    }
    
    .sidebar-menu a {
        padding: 0.7rem 0.8rem;
        font-size: 0.9rem;
    }
}
    </style>
</head>
<body>
    <?php if(!isset($_SESSION['admin_logged_in'])): ?>
        <!-- صفحة تسجيل الدخول -->
        <div class="login-container">
            <div class="login-card">
                <h2>
                    <i class="fas fa-crown" style="font-size: 2rem; display: block; margin-bottom: 1rem;"></i>
                    لوحة التحكم
                </h2>
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-lock"></i>
                            كلمة المرور
                        </label>
                        <input type="password" name="password" required placeholder="أدخل كلمة المرور">
                    </div>
                    <button type="submit" name="admin_login" class="btn" style="width: 100%;">
                        <i class="fas fa-sign-in-alt"></i>
                        دخول
                    </button>
                </form>
            </div>
        </div>
    <?php else: ?>
       <!-- الشريط الجانبي -->
<div class="sidebar" id="sidebar">
    <!-- زر القائمة للجوال -->
    <div class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars" id="menuIcon"></i>
    </div>
    
    <div class="sidebar-header">
        <h2>
            <i class="fas fa-spa"></i>
            بيوتي سنتر
        </h2>
        <p>لوحة التحكم</p>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>الرئيسية</span>
            </a>
        </li>
        <li>
            <a href="?page=appointments" class="<?php echo $page == 'appointments' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i>
                <span>المواعيد</span>
            </a>
        </li>
        <li>
            <a href="?page=employees" class="<?php echo $page == 'employees' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>الموظفين</span>
            </a>
        </li>
        <li>
            <a href="?page=services" class="<?php echo $page == 'services' ? 'active' : ''; ?>">
                <i class="fas fa-cut"></i>
                <span>الخدمات</span>
            </a>
        </li>
        <li>
            <a href="?page=payroll" class="<?php echo $page == 'payroll' ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>الرواتب والمحاسبة</span>
            </a>
        </li>
        <li>
            <a href="?page=cashier" class="<?php echo $page == 'cashier' ? 'active' : ''; ?>">
                <i class="fas fa-cash-register"></i>
                <span>الكاشير والفواتير</span>
            </a>
        </li>
        <li>
            <a href="?page=inventory" class="<?php echo $page == 'inventory' ? 'active' : ''; ?>">
                <i class="fas fa-boxes"></i>
                <span>المخزون</span>
            </a>
        </li>
        <li>
            <a href="?page=reports" class="<?php echo $page == 'reports' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>التقارير</span>
            </a>
        </li>
        <li>
            <a href="?page=calendar" class="<?php echo $page == 'calendar' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>التقويم الشهري</span>
            </a>
        </li>
        <li>
            <a href="?page=clients" class="<?php echo $page == 'clients' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i>
                <span>العملاء</span>
            </a>
        </li>
    </ul>
    
    <div class="sidebar-divider"></div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="?logout=1" style="color: #e74c3c;">
                <i class="fas fa-sign-out-alt"></i>
                <span>تسجيل خروج</span>
            </a>
        </li>
    </ul>
</div>

<!-- طبقة معتمة خلف القائمة عند فتحها على الجوال -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
        <!-- المحتوى الرئيسي -->
        <div class="main-content">
            <!-- الهيدر -->
            <div class="header">
                <h1>
                    <i class="fas fa-<?php 
                        if($page == 'dashboard') echo 'home';
                        elseif($page == 'appointments') echo 'calendar-check';
                        elseif($page == 'employees') echo 'users';
                        elseif($page == 'services') echo 'cut';
                        elseif($page == 'payroll') echo 'money-bill-wave';
                        elseif($page == 'cashier') echo 'cash-register';
                        elseif($page == 'inventory') echo 'boxes';
                        elseif($page == 'reports') echo 'chart-bar';
                        elseif($page == 'calendar') echo 'calendar-alt';
                        elseif($page == 'clients') echo 'user';
                    ?>"></i>
                    <?php 
                    if($page == 'dashboard') echo 'لوحة التحكم';
                    elseif($page == 'appointments') echo 'إدارة المواعيد';
                    elseif($page == 'employees') echo 'إدارة الموظفين';
                    elseif($page == 'services') echo 'إدارة الخدمات';
                    elseif($page == 'payroll') echo 'الرواتب والمحاسبة';
                    elseif($page == 'cashier') echo 'الكاشير والفواتير';
                    elseif($page == 'inventory') echo 'إدارة المخزون';
                    elseif($page == 'reports') echo 'التقارير';
                    elseif($page == 'calendar') echo 'التقويم الشهري';
                    elseif($page == 'clients') echo 'قائمة العملاء';
                    ?>
                </h1>
                <div class="header-actions">
                    <a href="?logout=1" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="no-print">تسجيل خروج</span>
                    </a>
                </div>
            </div>
            
            <!-- رسائل النجاح -->
            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    تمت العملية بنجاح
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['deleted'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-trash-alt"></i>
                    تم الحذف بنجاح
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['updated'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    تم التحديث بنجاح
                </div>
            <?php endif; ?>
            
            <!-- صفحة لوحة التحكم الرئيسية -->
            <?php if($page == 'dashboard'): ?>
                <?php
                // إحصائيات سريعة
                $today = date('Y-m-d');
                
                $todayAppointments = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE app_date = ?");
                $todayAppointments->execute([$today]);
                $todayCount = $todayAppointments->fetchColumn();
                
                $pendingAppointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
                
                $totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees WHERE is_active = 1")->fetchColumn();
                
                $totalClients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
                
                $totalRevenue = $pdo->query("SELECT SUM(final_amount) FROM invoices WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?: 0;
                
                $lowStock = $pdo->query("SELECT COUNT(*) FROM inventory WHERE quantity <= min_quantity")->fetchColumn();
                ?>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-info">
                            <h4>مواعيد اليوم</h4>
                            <div class="number"><?php echo $todayCount; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div class="stat-info">
                            <h4>مواعيد معلقة</h4>
                            <div class="number"><?php echo $pendingAppointments; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h4>الموظفين</h4>
                            <div class="number"><?php echo $totalEmployees; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-info">
                            <h4>العملاء</h4>
                            <div class="number"><?php echo $totalClients; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-info">
                            <h4>إيرادات اليوم</h4>
                            <div class="number"><?php echo number_format($totalRevenue); ?> ₪</div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="stat-info">
                            <h4>مخزون منخفض</h4>
                            <div class="number"><?php echo $lowStock; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-clock"></i>
                                أحدث المواعيد
                            </h3>
                            <a href="?page=appointments" class="btn btn-sm btn-outline">عرض الكل</a>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>العميل</th>
                                        <th>الخدمة</th>
                                        <th>التاريخ</th>
                                        <th>الوقت</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->query("
                                        SELECT a.*, c.name as client_name, s.name as service_name 
                                        FROM appointments a 
                                        JOIN clients c ON a.client_id = c.id 
                                        JOIN services s ON a.service_id = s.id 
                                        ORDER BY a.created_at DESC 
                                        LIMIT 5
                                    ");
                                    while($row = $stmt->fetch()):
                                    ?>
                                    <tr>
                                        <td><?php echo $row['client_name']; ?></td>
                                        <td><?php echo $row['service_name']; ?></td>
                                        <td><?php echo $row['app_date']; ?></td>
                                        <td><?php echo $row['app_time']; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <i class="fas fa-<?php 
                                                    if($row['status'] == 'pending') echo 'hourglass-half';
                                                    elseif($row['status'] == 'approved') echo 'check-circle';
                                                    elseif($row['status'] == 'completed') echo 'check-double';
                                                    elseif($row['status'] == 'rejected') echo 'times-circle';
                                                ?>"></i>
                                                <?php 
                                                if($row['status'] == 'pending') echo 'معلق';
                                                elseif($row['status'] == 'approved') echo 'مقبول';
                                                elseif($row['status'] == 'completed') echo 'مكتمل';
                                                elseif($row['status'] == 'rejected') echo 'مرفوض';
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-box"></i>
                                مخزون منخفض
                            </h3>
                            <a href="?page=inventory" class="btn btn-sm btn-outline">عرض الكل</a>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>الصنف</th>
                                        <th>الكمية</th>
                                        <th>الحد الأدنى</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->query("SELECT * FROM inventory WHERE quantity <= min_quantity LIMIT 5");
                                    while($row = $stmt->fetch()):
                                    ?>
                                    <tr>
                                        <td><?php echo $row['name']; ?></td>
                                        <td><?php echo $row['quantity'] . ' ' . $row['unit']; ?></td>
                                        <td><?php echo $row['min_quantity']; ?></td>
                                        <td>
                                            <span class="status-badge status-pending">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                منخفض
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            <!-- صفحة المواعيد -->
            <?php elseif($page == 'appointments'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-plus-circle"></i>
                            إضافة موعد جديد
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-user"></i>
                                    العميل
                                </label>
                                <select name="client_id" required>
                                    <option value="">اختر العميل</option>
                                    <?php
                                    $clients = $pdo->query("SELECT * FROM clients ORDER BY name")->fetchAll();
                                    foreach($clients as $client):
                                    ?>
                                    <option value="<?php echo $client['id']; ?>"><?php echo $client['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-user-tie"></i>
                                    الموظف
                                </label>
                                <select name="employee_id" required>
                                    <option value="">اختر الموظف</option>
                                    <?php
                                    $employees = $pdo->query("SELECT * FROM employees WHERE is_active = 1")->fetchAll();
                                    foreach($employees as $emp):
                                    ?>
                                    <option value="<?php echo $emp['id']; ?>"><?php echo $emp['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-cut"></i>
                                    الخدمة
                                </label>
                                <select name="service_id" required>
                                    <option value="">اختر الخدمة</option>
                                    <?php
                                    $services = $pdo->query("SELECT * FROM services WHERE is_active = 1")->fetchAll();
                                    foreach($services as $service):
                                    ?>
                                    <option value="<?php echo $service['id']; ?>"><?php echo $service['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calendar"></i>
                                    التاريخ
                                </label>
                                <input type="date" name="app_date" required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-clock"></i>
                                    الوقت
                                </label>
                                <input type="time" name="app_time" required>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-tag"></i>
                                    الحالة
                                </label>
                                <select name="status">
                                    <option value="pending">معلق</option>
                                    <option value="approved">مقبول</option>
                                    <option value="completed">مكتمل</option>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" name="add_appointment_admin" class="btn">
                            <i class="fas fa-save"></i>
                            حفظ الموعد
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-list"></i>
                            جميع المواعيد
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>العميل</th>
                                    <th>الموظف</th>
                                    <th>الخدمة</th>
                                    <th>التاريخ</th>
                                    <th>الوقت</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("
                                    SELECT a.*, c.name as client_name, c.phone, e.name as employee_name, s.name as service_name 
                                    FROM appointments a 
                                    JOIN clients c ON a.client_id = c.id 
                                    JOIN employees e ON a.employee_id = e.id 
                                    JOIN services s ON a.service_id = s.id 
                                    ORDER BY a.app_date DESC, a.app_time DESC
                                ");
                                $counter = 1;
                                while($row = $stmt->fetch()):
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td>
                                        <?php echo $row['client_name']; ?>
                                        <br><small><?php echo $row['phone']; ?></small>
                                    </td>
                                    <td><?php echo $row['employee_name']; ?></td>
                                    <td><?php echo $row['service_name']; ?></td>
                                    <td><?php echo $row['app_date']; ?></td>
                                    <td><?php echo $row['app_time']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <i class="fas fa-<?php 
                                                if($row['status'] == 'pending') echo 'hourglass-half';
                                                elseif($row['status'] == 'approved') echo 'check-circle';
                                                elseif($row['status'] == 'completed') echo 'check-double';
                                                elseif($row['status'] == 'rejected') echo 'times-circle';
                                            ?>"></i>
                                            <?php 
                                            if($row['status'] == 'pending') echo 'معلق';
                                            elseif($row['status'] == 'approved') echo 'مقبول';
                                            elseif($row['status'] == 'completed') echo 'مكتمل';
                                            elseif($row['status'] == 'rejected') echo 'مرفوض';
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($row['status'] == 'pending'): ?>
                                            <a href="?update_appointment=1&id=<?php echo $row['id']; ?>&status=approved" class="btn btn-success btn-sm" onclick="return confirm('تأكيد الموعد؟')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?update_appointment=1&id=<?php echo $row['id']; ?>&status=rejected" class="btn btn-danger btn-sm" onclick="return confirm('رفض الموعد؟')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php elseif($row['status'] == 'approved'): ?>
                                            <a href="?update_appointment=1&id=<?php echo $row['id']; ?>&status=completed" class="btn btn-success btn-sm" onclick="return confirm('تأكيد إتمام الموعد؟')">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($row['phone']): ?>
                                        <a href="https://wa.me/<?php echo $row['phone']; ?>" target="_blank" class="btn btn-success btn-sm" style="background: #25D366;">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            <!-- صفحة الموظفين -->
            <?php elseif($page == 'employees'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-user-plus"></i>
                            إضافة موظف جديد
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-user"></i>
                                    الاسم الكامل
                                </label>
                                <input type="text" name="name" required placeholder="أحمد محمد">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-phone"></i>
                                    رقم الهاتف
                                </label>
                                <input type="tel" name="phone" required placeholder="05xxxxxxxx">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-briefcase"></i>
                                    المسمى الوظيفي
                                </label>
                                <input type="text" name="role" required placeholder="حلاق / كوافيرة">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-money-bill"></i>
                                    الراتب الشهري
                                </label>
                                <input type="number" name="salary" required step="0.01" min="0" value="0">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calendar"></i>
                                    تاريخ التعيين
                                </label>
                                <input type="date" name="hire_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <button type="submit" name="add_employee" class="btn">
                            <i class="fas fa-save"></i>
                            إضافة موظف
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-list"></i>
                            قائمة الموظفين
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>رقم الهاتف</th>
                                    <th>المسمى</th>
                                    <th>الراتب</th>
                                    <th>تاريخ التعيين</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $employees = $pdo->query("SELECT * FROM employees ORDER BY name")->fetchAll();
                                foreach($employees as $emp):
                                ?>
                                <tr>
                                    <td><?php echo $emp['id']; ?></td>
                                    <td><?php echo $emp['name']; ?></td>
                                    <td><?php echo $emp['phone']; ?></td>
                                    <td><?php echo $emp['role']; ?></td>
                                    <td><?php echo number_format($emp['salary']); ?> ₪</td>
                                    <td><?php echo $emp['hire_date']; ?></td>
                                    <td>
                                        <button class="btn btn-warning btn-sm" onclick="editEmployee(<?php echo $emp['id']; ?>, '<?php echo $emp['name']; ?>', '<?php echo $emp['phone']; ?>', '<?php echo $emp['role']; ?>', <?php echo $emp['salary']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?delete_employee=<?php echo $emp['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('هل أنت متأكد من حذف هذا الموظف؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- نافذة تعديل الموظف (مخفية) -->
                <div id="editEmployeeModal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); z-index: 1000; width: 500px; max-width: 90%;">
                    <h3 style="margin-bottom: 1rem;">تعديل بيانات الموظف</h3>
                    <form method="POST" id="editEmployeeForm">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="form-group">
                            <label>الاسم</label>
                            <input type="text" name="name" id="edit_name" required>
                        </div>
                        <div class="form-group">
                            <label>رقم الهاتف</label>
                            <input type="text" name="phone" id="edit_phone" required>
                        </div>
                        <div class="form-group">
                            <label>المسمى الوظيفي</label>
                            <input type="text" name="role" id="edit_role" required>
                        </div>
                        <div class="form-group">
                            <label>الراتب</label>
                            <input type="number" name="salary" id="edit_salary" step="0.01" required>
                        </div>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="update_employee" class="btn">حفظ التعديلات</button>
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('editEmployeeModal').style.display='none'">إلغاء</button>
                        </div>
                    </form>
                </div>
                
            <!-- صفحة الخدمات -->
            <?php elseif($page == 'services'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-plus-circle"></i>
                            إضافة خدمة جديدة
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-cut"></i>
                                    اسم الخدمة
                                </label>
                                <input type="text" name="name" required placeholder="قص شعر">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-clock"></i>
                                    المدة (بالدقائق)
                                </label>
                                <input type="number" name="duration" required min="5" value="30">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-money-bill"></i>
                                    السعر
                                </label>
                                <input type="number" name="price" required step="0.01" min="0" value="0">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <i class="fas fa-align-left"></i>
                                وصف الخدمة
                            </label>
                            <textarea name="description" rows="3" placeholder="وصف مختصر للخدمة..."></textarea>
                        </div>
                        
                        <button type="submit" name="add_service" class="btn">
                            <i class="fas fa-save"></i>
                            إضافة خدمة
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-list"></i>
                            قائمة الخدمات
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الخدمة</th>
                                    <th>المدة</th>
                                    <th>السعر</th>
                                    <th>الوصف</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $services = $pdo->query("SELECT * FROM services ORDER BY name")->fetchAll();
                                foreach($services as $service):
                                ?>
                                <tr>
                                    <td><?php echo $service['id']; ?></td>
                                    <td><?php echo $service['name']; ?></td>
                                    <td><?php echo $service['duration']; ?> دقيقة</td>
                                    <td><?php echo number_format($service['price']); ?> ₪</td>
                                    <td><?php echo $service['description']; ?></td>
                                    <td>
                                        <button class="btn btn-warning btn-sm" onclick="editService(<?php echo $service['id']; ?>, '<?php echo $service['name']; ?>', <?php echo $service['duration']; ?>, <?php echo $service['price']; ?>, '<?php echo addslashes($service['description']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?delete_service=<?php echo $service['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('هل أنت متأكد من حذف هذه الخدمة؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- نافذة تعديل الخدمة -->
                <div id="editServiceModal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); z-index: 1000; width: 500px; max-width: 90%;">
                    <h3 style="margin-bottom: 1rem;">تعديل بيانات الخدمة</h3>
                    <form method="POST" id="editServiceForm">
                        <input type="hidden" name="id" id="edit_service_id">
                        <div class="form-group">
                            <label>اسم الخدمة</label>
                            <input type="text" name="name" id="edit_service_name" required>
                        </div>
                        <div class="form-group">
                            <label>المدة (دقائق)</label>
                            <input type="number" name="duration" id="edit_service_duration" required>
                        </div>
                        <div class="form-group">
                            <label>السعر</label>
                            <input type="number" name="price" id="edit_service_price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>الوصف</label>
                            <textarea name="description" id="edit_service_description" rows="3"></textarea>
                        </div>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="update_service" class="btn">حفظ التعديلات</button>
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('editServiceModal').style.display='none'">إلغاء</button>
                        </div>
                    </form>
                </div>
                
            <!-- صفحة الرواتب -->
            <?php elseif($page == 'payroll'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-plus-circle"></i>
                            صرف راتب
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-user-tie"></i>
                                    الموظف
                                </label>
                                <select name="employee_id" required>
                                    <option value="">اختر الموظف</option>
                                    <?php
                                    $employees = $pdo->query("SELECT * FROM employees WHERE is_active = 1")->fetchAll();
                                    foreach($employees as $emp):
                                    ?>
                                    <option value="<?php echo $emp['id']; ?>" data-salary="<?php echo $emp['salary']; ?>">
                                        <?php echo $emp['name']; ?> - <?php echo number_format($emp['salary']); ?> ₪
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calendar"></i>
                                    الشهر
                                </label>
                                <input type="month" name="month" required value="<?php echo date('Y-m'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calendar-check"></i>
                                    تاريخ الصرف
                                </label>
                                <input type="date" name="payment_date" required value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-money-bill"></i>
                                    الراتب الأساسي
                                </label>
                                <input type="number" name="base_salary" id="base_salary" required step="0.01" min="0">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-plus-circle" style="color: #27ae60;"></i>
                                    العلاوات
                                </label>
                                <input type="number" name="bonus" id="bonus" step="0.01" min="0" value="0" oninput="calculateNetSalary()">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-minus-circle" style="color: #e74c3c;"></i>
                                    الخصومات
                                </label>
                                <input type="number" name="deductions" id="deductions" step="0.01" min="0" value="0" oninput="calculateNetSalary()">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calculator"></i>
                                    الصافي
                                </label>
                                <input type="number" name="net_salary" id="net_salary" readonly class="form-control" style="background: #f0f7ff; font-weight: bold;">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <i class="fas fa-sticky-note"></i>
                                ملاحظات
                            </label>
                            <textarea name="notes" rows="2"></textarea>
                        </div>
                        
                        <button type="submit" name="add_payroll" class="btn">
                            <i class="fas fa-save"></i>
                            صرف الراتب
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-history"></i>
                            سجل الرواتب
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الموظف</th>
                                    <th>الشهر</th>
                                    <th>الأساسي</th>
                                    <th>العلاوات</th>
                                    <th>الخصومات</th>
                                    <th>الصافي</th>
                                    <th>تاريخ الصرف</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("
                                    SELECT p.*, e.name as employee_name 
                                    FROM payrolls p 
                                    JOIN employees e ON p.employee_id = e.id 
                                    ORDER BY p.payment_date DESC
                                ");
                                while($row = $stmt->fetch()):
                                ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['employee_name']; ?></td>
                                    <td><?php echo date('Y-m', strtotime($row['month'])); ?></td>
                                    <td><?php echo number_format($row['base_salary']); ?> ₪</td>
                                    <td><?php echo number_format($row['bonus']); ?> ₪</td>
                                    <td><?php echo number_format($row['deductions']); ?> ₪</td>
                                    <td><strong><?php echo number_format($row['net_salary']); ?> ₪</strong></td>
                                    <td><?php echo $row['payment_date']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <?php echo $row['status'] == 'paid' ? 'مدفوع' : 'معلق'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            <!-- صفحة الكاشير والفواتير -->
            <?php elseif($page == 'cashier'): ?>
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-shopping-cart"></i>
                                فاتورة جديدة
                            </h3>
                        </div>
                        <form id="invoiceForm">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-user"></i>
                                        العميل (اختياري)
                                    </label>
                                    <select name="client_id" id="invoice_client">
                                        <option value="">عميل نقدي</option>
                                        <?php
                                        $clients = $pdo->query("SELECT * FROM clients ORDER BY name")->fetchAll();
                                        foreach($clients as $client):
                                        ?>
                                        <option value="<?php echo $client['id']; ?>"><?php echo $client['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-user-tie"></i>
                                        الموظف المسؤول
                                    </label>
                                    <select name="employee_id" id="invoice_employee">
                                        <option value="">اختر الموظف</option>
                                        <?php
                                        $employees = $pdo->query("SELECT * FROM employees WHERE is_active = 1")->fetchAll();
                                        foreach($employees as $emp):
                                        ?>
                                        <option value="<?php echo $emp['id']; ?>"><?php echo $emp['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-cut"></i>
                                        الخدمة
                                    </label>
                                    <select id="service_select">
                                        <option value="">اختر الخدمة</option>
                                        <?php
                                        $services = $pdo->query("SELECT * FROM services WHERE is_active = 1")->fetchAll();
                                        foreach($services as $service):
                                        ?>
                                        <option value="<?php echo $service['id']; ?>" data-price="<?php echo $service['price']; ?>" data-name="<?php echo $service['name']; ?>">
                                            <?php echo $service['name']; ?> - <?php echo number_format($service['price']); ?> ₪
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-hashtag"></i>
                                        الكمية
                                    </label>
                                    <input type="number" id="item_quantity" value="1" min="1">
                                </div>
                                
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn" onclick="addToInvoice()">
                                        <i class="fas fa-plus"></i>
                                        إضافة
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <div class="table-responsive" style="margin-top: 1rem;">
                            <table id="invoice_items_table">
                                <thead>
                                    <tr>
                                        <th>الخدمة</th>
                                        <th>الكمية</th>
                                        <th>السعر</th>
                                        <th>المجموع</th>
                                        <th>حذف</th>
                                    </tr>
                                </thead>
                                <tbody id="invoice_items">
                                    <!-- بنود الفاتورة تضاف هنا -->
                                </tbody>
                            </table>
                        </div>
                        
                        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 10px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>المجموع الفرعي:</span>
                                <span id="subtotal">0 ₪</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>الضريبة (15%):</span>
                                <span id="tax">0 ₪</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                                <span>الخصم:</span>
                                <span>
                                    <input type="number" id="discount" value="0" min="0" style="width: 100px; padding: 0.3rem;" onchange="updateInvoiceTotal()"> ₪
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: bold;">
                                <span>الإجمالي:</span>
                                <span id="total">0 ₪</span>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-credit-card"></i>
                                    طريقة الدفع
                                </label>
                                <select id="payment_method">
                                    <option value="cash">كاش</option>
                                    <option value="card">بطاقة ائتمان</option>
                                    <option value="transfer">تحويل بنكي</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-sticky-note"></i>
                                    ملاحظات
                                </label>
                                <textarea id="invoice_notes" rows="2"></textarea>
                            </div>
                            
                            <button type="button" class="btn" style="width: 100%;" onclick="createInvoice()">
                                <i class="fas fa-save"></i>
                                إنشاء الفاتورة
                            </button>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-history"></i>
                                آخر الفواتير
                            </h3>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>رقم الفاتورة</th>
                                        <th>العميل</th>
                                        <th>المبلغ</th>
                                        <th>التاريخ</th>
                                        <th>طباعة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $invoices = $pdo->query("
                                        SELECT i.*, c.name as client_name 
                                        FROM invoices i 
                                        LEFT JOIN clients c ON i.client_id = c.id 
                                        ORDER BY i.created_at DESC 
                                        LIMIT 10
                                    ")->fetchAll();
                                    foreach($invoices as $inv):
                                    ?>
                                    <tr>
                                        <td><?php echo $inv['invoice_number']; ?></td>
                                        <td><?php echo $inv['client_name'] ?: 'عميل نقدي'; ?></td>
                                        <td><?php echo number_format($inv['final_amount']); ?> ₪</td>
                                        <td><?php echo date('Y-m-d', strtotime($inv['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline" onclick="printInvoice(<?php echo $inv['id']; ?>)">
                                                <i class="fas fa-print"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            <!-- صفحة المخزون -->
            <?php elseif($page == 'inventory'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-plus-circle"></i>
                            إضافة صنف جديد
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-box"></i>
                                    اسم الصنف
                                </label>
                                <input type="text" name="name" required placeholder="ماء أكسجين">
                            </div>
                            
                            <!-- صفحة المخزون (تابع) -->
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-tag"></i>
                                    التصنيف
                                </label>
                                <input type="text" name="category" placeholder="مواد تجميل">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-hashtag"></i>
                                    الكمية
                                </label>
                                <input type="number" name="quantity" required min="0" value="0">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-balance-scale"></i>
                                    الوحدة
                                </label>
                                <input type="text" name="unit" required placeholder="قطعة، لتر، كجم">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-exclamation-triangle"></i>
                                    الحد الأدنى
                                </label>
                                <input type="number" name="min_quantity" min="0" value="5">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-money-bill"></i>
                                    سعر الوحدة
                                </label>
                                <input type="number" name="price_per_unit" step="0.01" min="0" value="0">
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-truck"></i>
                                    المورد
                                </label>
                                <input type="text" name="supplier" placeholder="اسم المورد">
                            </div>
                        </div>
                        
                        <button type="submit" name="add_inventory" class="btn">
                            <i class="fas fa-save"></i>
                            إضافة صنف
                        </button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-list"></i>
                            قائمة المخزون
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الصنف</th>
                                    <th>التصنيف</th>
                                    <th>الكمية</th>
                                    <th>الوحدة</th>
                                    <th>الحد الأدنى</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $inventory = $pdo->query("SELECT * FROM inventory ORDER BY name")->fetchAll();
                                foreach($inventory as $item):
                                $status = $item['quantity'] <= $item['min_quantity'] ? 'منخفض' : 'متوفر';
                                $statusClass = $item['quantity'] <= $item['min_quantity'] ? 'status-pending' : 'status-approved';
                                ?>
                                <tr>
                                    <td><?php echo $item['id']; ?></td>
                                    <td><?php echo $item['name']; ?></td>
                                    <td><?php echo $item['category']; ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo $item['unit']; ?></td>
                                    <td><?php echo $item['min_quantity']; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <i class="fas fa-<?php echo $item['quantity'] <= $item['min_quantity'] ? 'exclamation-triangle' : 'check'; ?>"></i>
                                            <?php echo $status; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-success btn-sm" onclick="addStock(<?php echo $item['id']; ?>, '<?php echo $item['name']; ?>')">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                        <a href="?delete_inventory=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('هل أنت متأكد من حذف هذا الصنف؟')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- نافذة إضافة كمية للمخزون (تابع) -->
                        <div class="form-group">
                            <label>سبب الإضافة</label>
                            <input type="text" name="reason" id="stock_reason" required placeholder="توريد جديد / جرد">
                        </div>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="update_inventory" class="btn">إضافة</button>
                            <button type="button" class="btn btn-outline" onclick="document.getElementById('addStockModal').style.display='none'">إلغاء</button>
                        </div>
                    </form>
                </div>
                
            <!-- صفحة التقارير -->
            <?php elseif($page == 'reports'): ?>
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-chart-line"></i>
                                تقرير المبيعات
                            </h3>
                        </div>
                        <form method="GET" id="reportForm">
                            <input type="hidden" name="page" value="reports">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>من تاريخ</label>
                                    <input type="date" name="date_from" value="<?php echo date('Y-m-01'); ?>">
                                </div>
                                <div class="form-group">
                                    <label>إلى تاريخ</label>
                                    <input type="date" name="date_to" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn">عرض</button>
                                </div>
                            </div>
                        </form>
                        
                        <?php
                        $date_from = $_GET['date_from'] ?? date('Y-m-01');
                        $date_to = $_GET['date_to'] ?? date('Y-m-d');
                        
                        // إحصائيات المبيعات
                        $sales = $pdo->prepare("
                            SELECT 
                                COUNT(*) as invoice_count,
                                SUM(final_amount) as total_sales,
                                AVG(final_amount) as avg_sale,
                                SUM(tax_amount) as total_tax,
                                SUM(discount_amount) as total_discount
                            FROM invoices 
                            WHERE DATE(created_at) BETWEEN ? AND ?
                        ");
                        $sales->execute([$date_from, $date_to]);
                        $sales_data = $sales->fetch();
                        
                        // المبيعات حسب طريقة الدفع
                        $payment_methods = $pdo->prepare("
                            SELECT payment_method, COUNT(*) as count, SUM(final_amount) as total
                            FROM invoices 
                            WHERE DATE(created_at) BETWEEN ? AND ?
                            GROUP BY payment_method
                        ");
                        $payment_methods->execute([$date_from, $date_to]);
                        
                        // أكثر الخدمات مبيعاً
                        $top_services = $pdo->prepare("
                            SELECT s.name, COUNT(*) as count, SUM(ii.total_price) as total
                            FROM invoice_items ii
                            JOIN services s ON ii.service_id = s.id
                            JOIN invoices i ON ii.invoice_id = i.id
                            WHERE DATE(i.created_at) BETWEEN ? AND ?
                            GROUP BY s.id
                            ORDER BY total DESC
                            LIMIT 5
                        ");
                        $top_services->execute([$date_from, $date_to]);
                        ?>
                        
                        <div style="margin-top: 2rem;">
                            <h4 style="margin-bottom: 1rem;">ملخص المبيعات</h4>
                            <div class="stats-grid" style="grid-template-columns: repeat(2,1fr);">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-file-invoice"></i>
                                    </div>
                                    <div class="stat-info">
                                        <h4>عدد الفواتير</h4>
                                        <div class="number"><?php echo $sales_data['invoice_count'] ?: 0; ?></div>
                                    </div>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-coins"></i>
                                    </div>
                                    <div class="stat-info">
                                        <h4>إجمالي المبيعات</h4>
                                        <div class="number"><?php echo number_format($sales_data['total_sales'] ?: 0); ?> ₪</div>
                                    </div>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-percent"></i>
                                    </div>
                                    <div class="stat-info">
                                        <h4>متوسط الفاتورة</h4>
                                        <div class="number"><?php echo number_format($sales_data['avg_sale'] ?: 0); ?> ₪</div>
                                    </div>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="stat-info">
                                        <h4>إجمالي الضريبة</h4>
                                        <div class="number"><?php echo number_format($sales_data['total_tax'] ?: 0); ?> ₪</div>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 style="margin: 2rem 0 1rem;">المبيعات حسب طريقة الدفع</h4>
                            <table>
                                <thead>
                                    <tr>
                                        <th>طريقة الدفع</th>
                                        <th>عدد الفواتير</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($pm = $payment_methods->fetch()): ?>
                                    <tr>
                                        <td>
                                            <?php 
                                            if($pm['payment_method'] == 'cash') echo 'كاش';
                                            elseif($pm['payment_method'] == 'card') echo 'بطاقة ائتمان';
                                            elseif($pm['payment_method'] == 'transfer') echo 'تحويل بنكي';
                                            ?>
                                        </td>
                                        <td><?php echo $pm['count']; ?></td>
                                        <td><?php echo number_format($pm['total']); ?> ₪</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                            
                            <h4 style="margin: 2rem 0 1rem;">أكثر الخدمات مبيعاً</h4>
                            <table>
                                <thead>
                                    <tr>
                                        <th>الخدمة</th>
                                        <th>عدد المرات</th>
                                        <th>الإجمالي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($ts = $top_services->fetch()): ?>
                                    <tr>
                                        <td><?php echo $ts['name']; ?></td>
                                        <td><?php echo $ts['count']; ?></td>
                                        <td><?php echo number_format($ts['total']); ?> ₪</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-chart-pie"></i>
                                تقرير المواعيد
                            </h3>
                        </div>
                        
                        <?php
                        // إحصائيات المواعيد
                        $appointment_stats = $pdo->prepare("
                            SELECT 
                                COUNT(*) as total,
                                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                            FROM appointments 
                            WHERE app_date BETWEEN ? AND ?
                        ");
                        $appointment_stats->execute([$date_from, $date_to]);
                        $apt_stats = $appointment_stats->fetch();
                        
                        // أداء الموظفين
                        $employee_performance = $pdo->prepare("
                            SELECT e.name, COUNT(*) as appointments_count
                            FROM appointments a
                            JOIN employees e ON a.employee_id = e.id
                            WHERE a.app_date BETWEEN ? AND ?
                            GROUP BY e.id
                            ORDER BY appointments_count DESC
                        ");
                        $employee_performance->execute([$date_from, $date_to]);
                        ?>
                        
                        <div style="margin-top: 1rem;">
                            <h4 style="margin-bottom: 1rem;">حالة المواعيد</h4>
                            <div style="display: grid; grid-template-columns: repeat(2,1fr); gap: 1rem;">
                                <div class="stat-card" style="padding: 1rem;">
                                    <div class="stat-info">
                                        <h4>إجمالي المواعيد</h4>
                                        <div class="number"><?php echo $apt_stats['total'] ?: 0; ?></div>
                                    </div>
                                </div>
                                <div class="stat-card" style="padding: 1rem; background: #fff3cd;">
                                    <div class="stat-info">
                                        <h4 style="color: #856404;">معلق</h4>
                                        <div class="number" style="color: #856404;"><?php echo $apt_stats['pending'] ?: 0; ?></div>
                                    </div>
                                </div>
                                <div class="stat-card" style="padding: 1rem; background: #d4edda;">
                                    <div class="stat-info">
                                        <h4 style="color: #155724;">مقبول</h4>
                                        <div class="number" style="color: #155724;"><?php echo $apt_stats['approved'] ?: 0; ?></div>
                                    </div>
                                </div>
                                <div class="stat-card" style="padding: 1rem; background: #cce5ff;">
                                    <div class="stat-info">
                                        <h4 style="color: #004085;">مكتمل</h4>
                                        <div class="number" style="color: #004085;"><?php echo $apt_stats['completed'] ?: 0; ?></div>
                                    </div>
                                </div>
                                <div class="stat-card" style="padding: 1rem; background: #f8d7da;">
                                    <div class="stat-info">
                                        <h4 style="color: #721c24;">مرفوض</h4>
                                        <div class="number" style="color: #721c24;"><?php echo $apt_stats['rejected'] ?: 0; ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 style="margin: 2rem 0 1rem;">أداء الموظفين</h4>
                            <table>
                                <thead>
                                    <tr>
                                        <th>الموظف</th>
                                        <th>عدد المواعيد</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($ep = $employee_performance->fetch()): ?>
                                    <tr>
                                        <td><?php echo $ep['name']; ?></td>
                                        <td><?php echo $ep['appointments_count']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                            
                            <div style="margin-top: 2rem; text-align: left;">
                                <button class="btn btn-outline" onclick="window.print()">
                                    <i class="fas fa-print"></i>
                                    طباعة التقرير
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
            <!-- صفحة التقويم الشهري -->
            <?php elseif($page == 'calendar'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-calendar-alt"></i>
                            التقويم الشهري
                        </h3>
                    </div>
                    
                    <?php
                    $month = $_GET['month'] ?? date('m');
                    $year = $_GET['year'] ?? date('Y');
                    
                    $firstDay = new DateTime("$year-$month-01");
                    $lastDay = new DateTime("$year-$month-" . $firstDay->format('t'));
                    
                    $start = clone $firstDay;
                    $start->modify('-' . ($firstDay->format('w') ?: 7) . ' days');
                    
                    $end = clone $lastDay;
                    $end->modify('+' . (6 - ($lastDay->format('w') ?: 7)) . ' days');
                    
                    $arabicMonths = [
                        '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
                        '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس',
                        '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
                    ];
                    
                    $arabicDays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
                    ?>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <a href="?page=calendar&month=<?php echo $month == '01' ? '12' : str_pad($month-1, 2, '0', STR_PAD_LEFT); ?>&year=<?php echo $month == '01' ? $year-1 : $year; ?>" class="btn btn-outline">
                            <i class="fas fa-chevron-right"></i>
                            الشهر السابق
                        </a>
                        <h2><?php echo $arabicMonths[$month] . ' ' . $year; ?></h2>
                        <a href="?page=calendar&month=<?php echo $month == '12' ? '01' : str_pad($month+1, 2, '0', STR_PAD_LEFT); ?>&year=<?php echo $month == '12' ? $year+1 : $year; ?>" class="btn btn-outline">
                            الشهر التالي
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </div>
                    
                    <div class="calendar-grid">
                        <?php foreach($arabicDays as $day): ?>
                            <div class="calendar-day-header"><?php echo $day; ?></div>
                        <?php endforeach; ?>
                        
                        <?php
                        $period = new DatePeriod($start, new DateInterval('P1D'), $end);
                        foreach($period as $date):
                            $dateStr = $date->format('Y-m-d');
                            $stmt = $pdo->prepare("
                                SELECT COUNT(*) as count, 
                                       GROUP_CONCAT(CONCAT(c.name, ' - ', s.name) SEPARATOR '||') as details
                                FROM appointments a
                                JOIN clients c ON a.client_id = c.id
                                JOIN services s ON a.service_id = s.id
                                WHERE a.app_date = ? AND a.status IN ('approved', 'pending')
                            ");
                            $stmt->execute([$dateStr]);
                            $dayData = $stmt->fetch();
                            
                            $isCurrentMonth = $date->format('m') == $month;
                            $isToday = $dateStr == date('Y-m-d');
                            $hasAppointments = $dayData['count'] > 0;
                            
                            $dayClass = 'calendar-day';
                            if(!$isCurrentMonth) $dayClass .= ' disabled';
                            if($isToday) $dayClass .= ' selected';
                            if($hasAppointments) $dayClass .= ' has-appointments';
                        ?>
                            <div class="<?php echo $dayClass; ?>" onclick="<?php echo $hasAppointments ? "showDayAppointments('$dateStr')" : ''; ?>">
                                <span class="day-number"><?php echo $date->format('d'); ?></span>
                                <?php if($hasAppointments): ?>
                                    <span class="count"><?php echo $dayData['count']; ?> موعد</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- نافذة عرض مواعيد اليوم -->
                <div id="dayAppointmentsModal" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); z-index: 1000; width: 500px; max-width: 90%; max-height: 80vh; overflow-y: auto;">
                    <h3 style="margin-bottom: 1rem;" id="modalDateTitle">مواعيد اليوم</h3>
                    <div id="dayAppointmentsList"></div>
                    <div style="margin-top: 1rem; text-align: left;">
                        <button class="btn btn-outline" onclick="document.getElementById('dayAppointmentsModal').style.display='none'">إغلاق</button>
                    </div>
                </div>
                
            <!-- صفحة العملاء -->
            <?php elseif($page == 'clients'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-users"></i>
                            قائمة العملاء
                        </h3>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>الاسم</th>
                                    <th>البريد الإلكتروني</th>
                                    <th>رقم الهاتف</th>
                                    <th>واتساب</th>
                                    <th>تاريخ التسجيل</th>
                                    <th>عدد المواعيد</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $clients = $pdo->query("
                                    SELECT c.*, 
                                           (SELECT COUNT(*) FROM appointments WHERE client_id = c.id) as appointments_count
                                    FROM clients c 
                                    ORDER BY c.created_at DESC
                                ")->fetchAll();
                                foreach($clients as $client):
                                ?>
                                <tr>
                                    <td><?php echo $client['id']; ?></td>
                                    <td><?php echo $client['name']; ?></td>
                                    <td><?php echo $client['email']; ?></td>
                                    <td><?php echo $client['phone']; ?></td>
                                    <td><?php echo $client['whatsapp'] ?: '-'; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($client['created_at'])); ?></td>
                                    <td><?php echo $client['appointments_count']; ?></td>
                                    <td>
                                        <a href="https://wa.me/<?php echo $client['whatsapp'] ?: $client['phone']; ?>" target="_blank" class="btn btn-success btn-sm" style="background: #25D366;">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                        <a href="?page=appointments&client_id=<?php echo $client['id']; ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-calendar"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- جافاسكريبت للوحة التحكم -->
        <script>
            // دوال الموظفين
            function editEmployee(id, name, phone, role, salary) {
                document.getElementById('edit_id').value = id;
                document.getElementById('edit_name').value = name;
                document.getElementById('edit_phone').value = phone;
                document.getElementById('edit_role').value = role;
                document.getElementById('edit_salary').value = salary;
                document.getElementById('editEmployeeModal').style.display = 'block';
            }
            
            // دوال الخدمات
            function editService(id, name, duration, price, description) {
                document.getElementById('edit_service_id').value = id;
                document.getElementById('edit_service_name').value = name;
                document.getElementById('edit_service_duration').value = duration;
                document.getElementById('edit_service_price').value = price;
                document.getElementById('edit_service_description').value = description;
                document.getElementById('editServiceModal').style.display = 'block';
            }
            
            // إغلاق النوافذ المنبثقة عند الضغط خارجها
            window.onclick = function(event) {
                if (event.target == document.getElementById('editEmployeeModal')) {
                    document.getElementById('editEmployeeModal').style.display = 'none';
                }
                if (event.target == document.getElementById('editServiceModal')) {
                    document.getElementById('editServiceModal').style.display = 'none';
                }
                if (event.target == document.getElementById('addStockModal')) {
                    document.getElementById('addStockModal').style.display = 'none';
                }
                if (event.target == document.getElementById('dayAppointmentsModal')) {
                    document.getElementById('dayAppointmentsModal').style.display = 'none';
                }
            }
            
            // دوال المخزون
            function addStock(id, name) {
                document.getElementById('stock_id').value = id;
                document.getElementById('stockModalTitle').innerHTML = 'إضافة كمية لـ ' + name;
                document.getElementById('addStockModal').style.display = 'block';
            }
            
            // دوال الرواتب
            function calculateNetSalary() {
                var base = parseFloat(document.getElementById('base_salary').value) || 0;
                var bonus = parseFloat(document.getElementById('bonus').value) || 0;
                var deductions = parseFloat(document.getElementById('deductions').value) || 0;
                var net = base + bonus - deductions;
                document.getElementById('net_salary').value = net.toFixed(2);
            }
            
            // تفعيل حساب الصافي عند تغيير الراتب الأساسي
            document.getElementById('base_salary')?.addEventListener('input', calculateNetSalary);
            
            // دوال الفواتير
            var invoiceItems = [];
            
            function addToInvoice() {
                var serviceSelect = document.getElementById('service_select');
                var serviceId = serviceSelect.value;
                var serviceName = serviceSelect.options[serviceSelect.selectedIndex]?.dataset.name;
                var servicePrice = parseFloat(serviceSelect.options[serviceSelect.selectedIndex]?.dataset.price) || 0;
                var quantity = parseInt(document.getElementById('item_quantity').value) || 1;
                
                if (!serviceId) {
                    alert('الرجاء اختيار خدمة');
                    return;
                }
                
                invoiceItems.push({
                    service_id: serviceId,
                    name: serviceName,
                    quantity: quantity,
                    price: servicePrice,
                    total: servicePrice * quantity
                });
                
                renderInvoiceItems();
            }
            
            function renderInvoiceItems() {
                var tbody = document.getElementById('invoice_items');
                var subtotal = 0;
                
                tbody.innerHTML = '';
                invoiceItems.forEach(function(item, index) {
                    subtotal += item.total;
                    tbody.innerHTML += `
                        <tr>
                            <td>${item.name}</td>
                            <td>${item.quantity}</td>
                            <td>${item.price} ₪</td>
                            <td>${item.total} ₪</td>
                            <td>
                                <button class="btn btn-danger btn-sm" onclick="removeInvoiceItem(${index})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
                
                document.getElementById('subtotal').innerHTML = subtotal + ' ₪';
                updateInvoiceTotal();
            }
            
            function removeInvoiceItem(index) {
                invoiceItems.splice(index, 1);
                renderInvoiceItems();
            }
            
            function updateInvoiceTotal() {
                var subtotalText = document.getElementById('subtotal').innerHTML;
                var subtotal = parseFloat(subtotalText) || 0;
                var discount = parseFloat(document.getElementById('discount').value) || 0;
                var tax = subtotal * 0.15;
                var total = subtotal + tax - discount;
                
                document.getElementById('tax').innerHTML = tax.toFixed(2) + ' ₪';
                document.getElementById('total').innerHTML = total.toFixed(2) + ' ₪';
            }
            
            function createInvoice() {
                if (invoiceItems.length === 0) {
                    alert('الرجاء إضافة بنود للفاتورة');
                    return;
                }
                
                var formData = new FormData();
                formData.append('client_id', document.getElementById('invoice_client').value);
                formData.append('employee_id', document.getElementById('invoice_employee').value);
                formData.append('items', JSON.stringify(invoiceItems));
                formData.append('discount', document.getElementById('discount').value);
                formData.append('payment_method', document.getElementById('payment_method').value);
                formData.append('notes', document.getElementById('invoice_notes').value);
                formData.append('create_invoice', '1');
                
                fetch('admin.php', {
                    method: 'POST',
                    body: formData
                }).then(response => {
                    if (response.redirected) {
                        window.location.href = response.url;
                    }
                });
            }
            
            // دوال التقويم
            function showDayAppointments(date) {
                fetch('admin.php?get_day_appointments=1&date=' + date)
                    .then(response => response.json())
                    .then(data => {
                        var listHtml = '';
                        data.forEach(function(apt) {
                            listHtml += `
                                <div style="padding: 0.5rem; border-bottom: 1px solid #eee;">
                                    <strong>${apt.time}</strong> - ${apt.client}<br>
                                    <small>${apt.service} مع ${apt.employee}</small>
                                    <span class="status-badge status-${apt.status}">${apt.status_text}</span>
                                </div>
                            `;
                        });
                        
                        document.getElementById('modalDateTitle').innerHTML = 'مواعيد ' + date;
                        document.getElementById('dayAppointmentsList').innerHTML = listHtml || 'لا توجد مواعيد';
                        document.getElementById('dayAppointmentsModal').style.display = 'block';
                    });
            }
            
            // طباعة الفاتورة
            function printInvoice(id) {
                window.open('print_invoice.php?id=' + id, '_blank');
            }
            // قائمة الجوال
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.getElementById('sidebar');
const menuIcon = document.getElementById('menuIcon');
const sidebarOverlay = document.getElementById('sidebarOverlay');

function toggleSidebar() {
    sidebar.classList.toggle('open');
    sidebarOverlay.classList.toggle('active');
    
    // تبديل الأيقونة بين الخطوط (☰) و (X)
    if (sidebar.classList.contains('open')) {
        menuIcon.classList.remove('fa-bars');
        menuIcon.classList.add('fa-times');
    } else {
        menuIcon.classList.remove('fa-times');
        menuIcon.classList.add('fa-bars');
    }
}

// فتح/إغلاق القائمة عند الضغط على الزر
menuToggle.addEventListener('click', function(e) {
    e.stopPropagation();
    toggleSidebar();
});

// إغلاق القائمة عند الضغط على الطبقة المعتمة
sidebarOverlay.addEventListener('click', function() {
    toggleSidebar();
});

// إغلاق القائمة عند الضغط على أي رابط داخلها (للهواتف)
const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
sidebarLinks.forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            toggleSidebar();
        }
    });
});

// إغلاق القائمة عند تغيير حجم الشاشة (إذا أصبحت كبيرة)
window.addEventListener('resize', function() {
    if (window.innerWidth > 768 && sidebar.classList.contains('open')) {
        toggleSidebar();
    }
});

// منع إغلاق القائمة عند الضغط داخلها
sidebar.addEventListener('click', function(e) {
    e.stopPropagation();
});
        </script>
        
        <!-- API لجلب مواعيد اليوم -->
        <?php if(isset($_GET['get_day_appointments'])): ?>
        <?php
        header('Content-Type: application/json');
        $date = $_GET['date'];
        
        $stmt = $pdo->prepare("
            SELECT 
                a.app_time as time,
                c.name as client,
                e.name as employee,
                s.name as service,
                a.status,
                CASE 
                    WHEN a.status = 'pending' THEN 'معلق'
                    WHEN a.status = 'approved' THEN 'مقبول'
                    WHEN a.status = 'completed' THEN 'مكتمل'
                    WHEN a.status = 'rejected' THEN 'مرفوض'
                END as status_text
            FROM appointments a
            JOIN clients c ON a.client_id = c.id
            JOIN employees e ON a.employee_id = e.id
            JOIN services s ON a.service_id = s.id
            WHERE a.app_date = ?
            ORDER BY a.app_time
        ");
        $stmt->execute([$date]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
        ?>
        <?php endif; ?>
        
    <?php endif; ?>
</body>
</html>