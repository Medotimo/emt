<?php
require_once 'config.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'يرجى ملء جميع الحقول']);
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        jsonResponse(['success' => true, 'message' => 'تم تسجيل الدخول بنجاح']);
    } else {
        jsonResponse(['success' => false, 'message' => 'اسم المستخدم أو كلمة المرور غير صحيحة']);
    }
}
?>
