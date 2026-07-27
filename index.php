<?php
require_once 'api/config.php';

if (!file_exists(__DIR__ . '/.installed')) {
    header('Location: install.php');
    exit;
}

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        }
    } else {
        $error = 'يرجى ملء جميع الحقول';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - منصة رصد منافسات اعتماد</title>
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
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 420px;
            width: 100%;
        }
        .logo { text-align: center; font-size: 4rem; margin-bottom: 10px; }
        h1 { text-align: center; color: #1a56db; font-size: 1.8rem; }
        .subtitle { text-align: center; color: #64748b; font-size: 0.9rem; margin-bottom: 25px; }
        .form-group { margin-bottom: 18px; }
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
        .version { text-align: center; color: #94a3b8; font-size: 0.8rem; margin-top: 20px; }
        .install-link { text-align: center; margin-top: 15px; font-size: 0.9rem; }
        .install-link a { color: #1a56db; text-decoration: none; }
        .install-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo">🏛️</div>
        <h1>منصة رصد منافسات اعتماد</h1>
        <p class="subtitle">تسجيل الدخول إلى النظام</p>
        
        <?php if ($error): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>اسم المستخدم</label>
                <input type="text" name="username" placeholder="admin" required>
            </div>
            <div class="form-group">
                <label>كلمة المرور</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn">🚀 تسجيل الدخول</button>
        </form>
        
        <div class="install-link">
            <a href="install.php">⚙️ إعادة تثبيت النظام</a>
        </div>
        
        <div class="version">الإصدار 8.0.0</div>
    </div>
</body>
</html>
