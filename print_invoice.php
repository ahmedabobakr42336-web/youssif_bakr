<?php
require_once('tcpdf/tcpdf.php');

ob_start(); // منع الإخراج المباشر

// الاتصال بقاعدة البيانات
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "attarah";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8");
if ($conn->connect_error) die("فشل الاتصال: " . $conn->connect_error);

if (!isset($_GET['id'])) die("❌ لم يتم تحديد الطلب");
$orderId = intval($_GET['id']);

// جلب بيانات الطلب مع التوصيل
$sql = "SELECT o.id, o.total, o.status, o.created_at, o.delivery,
               c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address
        FROM orders o
        JOIN customers c ON o.customer_id = c.id
        WHERE o.id = $orderId";
$result = $conn->query($sql);
if ($result->num_rows == 0) die("❌ الطلب غير موجود");
$order = $result->fetch_assoc();

// جلب العناصر
$itemsResult = $conn->query("SELECT product_name, quantity, price FROM order_items WHERE order_id = $orderId");
$items = [];
$subtotal = 0;
if ($itemsResult && $itemsResult->num_rows > 0) {
    while($item = $itemsResult->fetch_assoc()) {
        $item['subtotal'] = $item['quantity'] * $item['price'];
        $subtotal += $item['subtotal'];
        $items[] = $item;
    }
}

// حساب التوصيل والإجمالي
$deliveryFee = isset($order['delivery']) ? $order['delivery'] : 0;
$total = $subtotal + $deliveryFee;

// إعداد TCPDF
$pdf = new TCPDF('P', 'mm', array(80, 200));
$pdf->SetMargins(3, 5, 3);
$pdf->SetAutoPageBreak(true, 5);
$pdf->AddPage();
$pdf->SetFont('dejavusans', '', 9);

// الشعار
$logoFile = 'logo.jpg';
if (file_exists($logoFile)) {
    $pdf->Image($logoFile, 25, -3, 30);
    $pdf->Ln(20);
}

// العنوان
$pdf->SetFont('dejavusans', 'B', 11);
$pdf->Cell(0, 6, "عطاره يوسف بكر", 0, 1, 'C');
$pdf->SetFont('dejavusans', '', 9);
$pdf->Cell(0, 6, "أقل من سعر الجملة", 0, 1, 'C');

$pdf->Ln(1);
$pdf->Cell(0, 0, str_repeat('-', 32), 0, 1, 'C');
$pdf->Ln(2);

// معلومات الفاتورة
$pdf->SetFont('dejavusans', '', 6);
$pdf->Cell(0, 5, "رقم الفاتورة: #" . $order['id'], 0, 1, 'C');
$pdf->Cell(0, 5, "التاريخ: " . $order['created_at'], 0, 1, 'C');
$pdf->Cell(0, 5, "العميل: " . $order['customer_name'], 0, 1, 'C');
$pdf->Cell(0, 5, "الهاتف: " . $order['customer_phone'], 0, 1, 'C');
$pdf->Cell(0, 5, "العنوان: " . $order['customer_address'], 0, 1, 'C');
$pdf->Cell(0, 5, "الحالة: " . $order['status'], 0, 1, 'C');

$pdf->Ln(1);
$pdf->Cell(0, 0, str_repeat('-', 32), 0, 1, 'C');
$pdf->Ln(1);

// تنسيق عناوين الأعمدة
$pdf->SetFont('dejavusans', 'B', 9);
$pdf->SetFillColor(230, 230, 230); // خلفية رمادية فاتحة
$pdf->SetTextColor(0, 0, 0);       // لون الخط أسود

$pdf->Cell(28, 7, 'الصنف', 1, 0, 'C', true);
$pdf->Cell(12, 7, 'الكمية', 1, 0, 'C', true);
$pdf->Cell(18, 7, 'السعر', 1, 0, 'C', true);
$pdf->Cell(20, 7, 'الإجمالي', 1, 1, 'C', true);

// إعادة الخط العادي
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetFillColor(255, 255, 255); // إعادة الخلفية إلى أبيض


// العناصر
foreach ($items as $item) {
    $pdf->Cell(25, 5, $item['product_name'], 0, 0, 'L');
    $pdf->Cell(15, 5, $item['quantity'], 0, 0, 'C');
    $pdf->Cell(15, 5, number_format($item['price'], 2), 0, 0, 'R');
    $pdf->Cell(20, 5, number_format($item['subtotal'], 2), 0, 1, 'R');
}

$pdf->Ln(1);
$pdf->Cell(0, 0, str_repeat('-', 32), 0, 1, 'C');
$pdf->Ln(1);

// الإجماليات
$pdf->SetFont('dejavusans', 'B', 9);
$pdf->Cell(0, 6, "الإجمالي: " . number_format($subtotal, 2) . ' LE', 0, 1, 'R');

if ($deliveryFee > 0) {
    $pdf->SetFont('dejavusans', '', 8);
    $pdf->Cell(0, 5, "رسوم التوصيل: " . number_format($deliveryFee, 2) . ' LE', 0, 1, 'R');
}
// تفاصيل إضافية
$pdf->Cell(0, 0, str_repeat('-', 32), 0, 1, 'C');
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell(0, 7, "الإجمالي الكلي: " . number_format($total, 2) . ' LE', 0, 1, 'R');
$pdf->Ln(2);
$pdf->SetFont('dejavusans', '', 8);
$pdf->Cell(0, 5, "طريقة الدفع: نقداً", 0, 1, 'R');
$pdf->Cell(0, 5, "عدد المنتجات: " . count($items), 0, 1, 'R');
$pdf->Ln(1);



// عنوان ورقم الهاتف
$pdf->Ln(2);
$pdf->SetFont('dejavusans', '', 8); // خط مائل
$pdf->Cell(0, 5, "العنوان: اسيوط _الازهر _شارع المشتل بجوار المخبز الالي", 0, 1, 'C');
$pdf->Cell(0, 5, " للاستفسار :0100-847-8563 ", 0, 1, 'C');
// ختام + بيانات التواصل
$pdf->Ln(3);
$pdf->SetFont('dejavusans', '', 9);
$pdf->Cell(0, 5, "شكراً لتعاملكم معنا", 0, 1, 'C');
$pdf->Cell(0, 5, "زورونا مرة أخرى ❤️", 0, 1, 'C');

ob_end_clean(); // تنظيف الإخراج
$pdf->Output();
$conn->close();
?>
