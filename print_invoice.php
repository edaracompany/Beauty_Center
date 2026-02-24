<?php
session_start();

// التحقق من الدخول
if(!isset($_SESSION['admin_logged_in'])) {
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

$invoice_id = $_GET['id'] ?? 0;

// جلب بيانات الفاتورة
$stmt = $pdo->prepare("
    SELECT i.*, c.name as client_name, c.phone, e.name as employee_name
    FROM invoices i
    LEFT JOIN clients c ON i.client_id = c.id
    LEFT JOIN employees e ON i.employee_id = e.id
    WHERE i.id = ?
");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

if(!$invoice) {
    die("الفاتورة غير موجودة");
}

// جلب بنود الفاتورة
$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ?");
$stmt->execute([$invoice_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة #<?php echo $invoice['invoice_number']; ?></title>
    <style>
        * {
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #f5f7fa;
            padding: 2rem;
        }
        .invoice {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.05);
        }
        .header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #3498db;
        }
        .header h1 {
            color: #2c3e50;
            font-size: 2rem;
        }
        .header p {
            color: #7f8c8d;
        }
        .info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 2rem 0;
        }
        th {
            background: #3498db;
            color: white;
            padding: 1rem;
            text-align: right;
        }
        td {
            padding: 1rem;
            border-bottom: 1px solid #eef2f6;
        }
        .totals {
            margin-top: 2rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 10px;
        }
        .totals div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .grand-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #3498db;
            border-top: 2px solid #3498db;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
        }
        .footer {
            margin-top: 3rem;
            text-align: center;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .invoice {
                box-shadow: none;
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <h1>بيوتي سنتر</h1>
            <p>مركز تجميل وعناية بالبشرة</p>
        </div>
        
        <div class="info">
            <div>
                <strong>رقم الفاتورة:</strong> <?php echo $invoice['invoice_number']; ?><br>
                <strong>التاريخ:</strong> <?php echo date('Y-m-d', strtotime($invoice['created_at'])); ?>
            </div>
            <div>
                <strong>العميل:</strong> <?php echo $invoice['client_name'] ?: 'عميل نقدي'; ?><br>
                <?php if($invoice['phone']): ?>
                <strong>الهاتف:</strong> <?php echo $invoice['phone']; ?>
                <?php endif; ?>
            </div>
            <div>
                <strong>الموظف المسؤول:</strong> <?php echo $invoice['employee_name'] ?: 'غير محدد'; ?><br>
                <strong>طريقة الدفع:</strong> 
                <?php 
                if($invoice['payment_method'] == 'cash') echo 'كاش';
                elseif($invoice['payment_method'] == 'card') echo 'بطاقة ائتمان';
                elseif($invoice['payment_method'] == 'transfer') echo 'تحويل بنكي';
                ?>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>البيان</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo $item['description']; ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['unit_price']); ?> ₪</td>
                    <td><?php echo number_format($item['total_price']); ?> ₪</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="totals">
            <div>
                <span>المجموع الفرعي:</span>
                <span><?php echo number_format($invoice['total_amount']); ?> ₪</span>
            </div>
            <div>
                <span>الضريبة (15%):</span>
                <span><?php echo number_format($invoice['tax_amount']); ?> ₪</span>
            </div>
            <div>
                <span>الخصم:</span>
                <span><?php echo number_format($invoice['discount_amount']); ?> ₪</span>
            </div>
            <div class="grand-total">
                <span>الإجمالي النهائي:</span>
                <span><?php echo number_format($invoice['final_amount']); ?> ₪</span>
            </div>
        </div>
        
        <?php if($invoice['notes']): ?>
        <div style="margin-top: 2rem; padding: 1rem; background: #f8fafc; border-radius: 10px;">
            <strong>ملاحظات:</strong>
            <p><?php echo $invoice['notes']; ?></p>
        </div>
        <?php endif; ?>
        
        <div class="footer">
            <p>شكراً لتعاملكم مع بيوتي سنتر</p>
            <p>للتواصل واتساب: 01553453491</p>
        </div>
    </div>
    
    <script>
        window.print();
    </script>
</body>
</html>