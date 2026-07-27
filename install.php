<?php
if (file_exists(__DIR__ . '/.installed')) {
    header('Location: index.php');
    exit;
}

$installed = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?? 'localhost';
    $dbname = $_POST['dbname'] ?? 'emt_platform';
    $user = $_POST['user'] ?? 'root';
    $pass = $_POST['pass'] ?? '';
    $admin_user = $_POST['admin_user'] ?? 'admin';
    $admin_pass = $_POST['admin_pass'] ?? 'admin123';
    $admin_email = $_POST['admin_email'] ?? 'admin@example.com';
    
    try {
        $pdo = new PDO("mysql:host=$host", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbname`");
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100),
                role ENUM('admin', 'user') DEFAULT 'user',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tenders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                ref VARCHAR(50) UNIQUE NOT NULL,
                title VARCHAR(255) NOT NULL,
                agency VARCHAR(255) NOT NULL,
                activity VARCHAR(100),
                region VARCHAR(100),
                publish DATE,
                deadline DATE,
                status ENUM('نشطة', 'فحص العروض', 'الترسية', 'منتهية') DEFAULT 'نشطة',
                budget DECIMAL(15,2),
                url VARCHAR(500),
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");
        
        $hashed = password_hash($admin_pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$admin_user, $hashed, $admin_email]);
        
        $config = "<?php\n";
        $config .= "define('DB_HOST', '$host');\n";
        $config .= "define('DB_NAME', '$dbname');\n";
        $config .= "define('DB_USER', '$user');\n";
        $config .= "define('DB_PASS', '$pass');\n";
        $config .= "?>";
        
        file_put_contents(__DIR__ . '/api/config.php', $config);
        file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));
        
        $installed = true;
        
    } catch (PDOException $e) {
        $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
    } catch (Exception $e) {
        $error = "خطأ: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت منصة رصد منافسات اعتماد</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a56db, #7c3aed);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .install-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 550px;
            width: 100%;
        }
        .logo { text-align: center; font-size: 4rem; margin-bottom: 10px; }
        h1 { text-align: center; color: #1a56db; font-size: 1.8rem; }
        .subtitle { text-align: center; color: #64748b; font-size: 0.9rem; margin-bottom: 25px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #0f172a; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: 0.3s;
        }
        .form-group input:focus {
            border-color: #1a56db;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26, 86, 219, 0.1);
        }
        .btn {
            width: 100%;
            padding: 14px;
            background: #1a56db;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn:hover { background: #3b82f6; transform: scale(1.02); }
        .error {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .success {
            background: #dcfce7;
            color: #166534;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
        }
        .version { text-align: center; color: #94a3b8; font-size: 0.8rem; margin-top: 20px; }
        .info { background: #eff6ff; color: #1a56db; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="install-box">
        <div class="logo">🏛️</div>
        <h1>تثبيت منصة رصد منافسات اعتماد</h1>
        <p class="subtitle">أدخل بيانات قاعدة البيانات لإنشاء النظام</p>
        
        <?php if ($error): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($installed): ?>
            <div class="success">
                <div style="font-size: 3rem;">✅</div>
                <h3>تم تثبيت النظام بنجاح!</h3>
                <p><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($admin_user); ?></p>
                <p><strong>كلمة المرور:</strong> <?php echo htmlspecialchars($admin_pass); ?></p>
                <a href="index.php" class="btn" style="display:inline-block; text-decoration:none; text-align:center;">🚀 اذهب إلى تسجيل الدخول</a>
            </div>
        <?php else: ?>
            <div class="info">💡 أدخل بيانات اتصال قاعدة البيانات (ستجدها في cPanel → MySQL Databases)</div>
            <form method="POST">
                <div class="form-group">
                    <label>خادم قاعدة البيانات</label>
                    <input type="text" name="host" value="localhost" required>
                </div>
                <div class="form-group">
                    <label>اسم قاعدة البيانات</label>
                    <input type="text" name="dbname" value="emt_platform" required>
                </div>
                <div class="form-group">
                    <label>اسم المستخدم (قاعدة البيانات)</label>
                    <input type="text" name="user" value="root" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور (قاعدة البيانات)</label>
                    <input type="password" name="pass" value="">
                </div>
                <hr style="margin: 20px 0; border-color: #e2e8f0;">
                <h3 style="color: #1a56db; margin-bottom: 15px;">👤 حساب المدير</h3>
                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <input type="text" name="admin_user" value="admin" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="text" name="admin_pass" value="admin123" required>
                </div>
                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input type="email" name="admin_email" value="admin@example.com" required>
                </div>
                <button type="submit" class="btn">⚡ تثبيت النظام</button>
            </form>
        <?php endif; ?>
        <div class="version">الإصدار 8.0.0</div>
    </div>
</body>
</html>
