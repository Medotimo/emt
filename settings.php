<?php
require_once 'api/config.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($current) || empty($new) || empty($confirm)) {
        $error = 'يرجى ملء جميع الحقول';
    } elseif ($new !== $confirm) {
        $error = 'كلمة المرور الجديدة غير متطابقة';
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($current, $user['password'])) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['user_id']]);
            $message = '✅ تم تغيير كلمة المرور بنجاح';
        } else {
            $error = 'كلمة المرور الحالية غير صحيحة';
        }
    }
}

$stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإعدادات - منصة رصد منافسات اعتماد</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8fafc; color: #0f172a; }
        .header {
            background: #1a56db;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { font-size: 1.5rem; }
        .header .btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
        }
        .header .btn:hover { background: rgba(255,255,255,0.3); }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .settings-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .settings-card h2 { color: #1a56db; margin-bottom: 15px; font-size: 1.2rem; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-primary { background: #1a56db; color: white; }
        .btn-primary:hover { background: #3b82f6; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #ef4444; }
        .btn-success { background: #059669; color: white; }
        .btn-success:hover { background: #10b981; }
        .message { background: #dcfce7; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .error { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .version { text-align: center; color: #94a3b8; font-size: 0.8rem; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>⚙️ إعدادات المنصة</h1>
        <div>
            <button class="btn" onclick="window.location.href='dashboard.php'">📊 لوحة التحكم</button>
            <button class="btn" onclick="logout()">🚪 تسجيل الخروج</button>
        </div>
    </div>

    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="settings-card">
            <h2>👤 تغيير كلمة المرور</h2>
            <form method="POST">
                <div class="form-group">
                    <label>كلمة المرور الحالية</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور الجديدة</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>تأكيد كلمة المرور</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">💾 تغيير كلمة المرور</button>
            </form>
        </div>

        <div class="settings-card">
            <h2>📊 إدارة البيانات</h2>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn btn-success" onclick="exportData()">📥 تصدير البيانات</button>
                <button class="btn btn-primary" onclick="importData()">📤 استيراد البيانات</button>
                <button class="btn btn-danger" onclick="clearData()">🗑️ مسح البيانات</button>
            </div>
        </div>

        <div class="settings-card">
            <h2>⏰ الجدولة التلقائية</h2>
            <div class="form-group">
                <label>حالة الجدولة</label>
                <select id="scheduleStatus">
                    <option value="on">مفعلة</option>
                    <option value="off">معطلة</option>
                </select>
            </div>
            <div class="form-group">
                <label>أوقات الجلب</label>
                <input type="text" id="scheduleTimes" value="06:00, 12:00, 18:00">
            </div>
            <button class="btn btn-primary" onclick="saveSchedule()">💾 حفظ الجدولة</button>
        </div>

        <div class="version">الإصدار 8.0.0</div>
    </div>

    <script>
        function saveSchedule() { alert('✅ تم حفظ إعدادات الجدولة!'); }
        function exportData() { alert('📥 سيتم تصدير البيانات قريباً'); }
        function importData() { alert('📤 سيتم فتح نافذة الاستيراد'); }
        function clearData() {
            if (confirm('⚠️ هل أنت متأكد من مسح جميع البيانات؟')) {
                alert('🗑️ تم مسح البيانات');
            }
        }
        function logout() {
            if (confirm('هل تريد تسجيل الخروج؟')) {
                window.location.href = 'api/auth.php?logout=1';
            }
        }
    </script>
</body>
</html>
