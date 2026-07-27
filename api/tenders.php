<?php
require_once 'config.php';

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'يرجى تسجيل الدخول'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            getTender($id);
        } else {
            getTenders();
        }
        break;
    case 'POST':
        addTender();
        break;
    case 'PUT':
        if ($id) updateTender($id);
        else jsonResponse(['success' => false, 'message' => 'ID مطلوب']);
        break;
    case 'DELETE':
        if ($id) deleteTender($id);
        else jsonResponse(['success' => false, 'message' => 'ID مطلوب']);
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'طريقة غير مدعومة'], 405);
}

function getTenders() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM tenders ORDER BY created_at DESC");
    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

function getTender($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM tenders WHERE id = ?");
    $stmt->execute([$id]);
    $tender = $stmt->fetch();
    if ($tender) {
        jsonResponse(['success' => true, 'data' => $tender]);
    } else {
        jsonResponse(['success' => false, 'message' => 'المنافسة غير موجودة'], 404);
    }
}

function addTender() {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['ref', 'title', 'agency', 'budget'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            jsonResponse(['success' => false, 'message' => "الحقل $field مطلوب"]);
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO tenders (ref, title, agency, activity, region, publish, deadline, status, budget, url, created_by) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([
        $data['ref'],
        $data['title'],
        $data['agency'],
        $data['activity'] ?? null,
        $data['region'] ?? null,
        $data['publish'] ?? date('Y-m-d'),
        $data['deadline'] ?? null,
        $data['status'] ?? 'نشطة',
        $data['budget'],
        $data['url'] ?? null,
        $_SESSION['user_id']
    ]);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'تم إضافة المنافسة بنجاح', 'id' => $pdo->lastInsertId()]);
    } else {
        jsonResponse(['success' => false, 'message' => 'فشل في إضافة المنافسة']);
    }
}

function updateTender($id) {
    global $pdo;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $fields = [];
    $params = [];
    foreach ($data as $key => $value) {
        if (in_array($key, ['ref', 'title', 'agency', 'activity', 'region', 'publish', 'deadline', 'status', 'budget', 'url'])) {
            $fields[] = "$key = ?";
            $params[] = $value;
        }
    }
    
    if (empty($fields)) {
        jsonResponse(['success' => false, 'message' => 'لا توجد بيانات للتحديث']);
    }
    
    $params[] = $id;
    $stmt = $pdo->prepare("UPDATE tenders SET " . implode(", ", $fields) . " WHERE id = ?");
    $result = $stmt->execute($params);
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'تم تحديث المنافسة بنجاح']);
    } else {
        jsonResponse(['success' => false, 'message' => 'فشل في تحديث المنافسة']);
    }
}

function deleteTender($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM tenders WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    if ($result && $stmt->rowCount() > 0) {
        jsonResponse(['success' => true, 'message' => 'تم حذف المنافسة بنجاح']);
    } else {
        jsonResponse(['success' => false, 'message' => 'المنافسة غير موجودة'], 404);
    }
}
?>
