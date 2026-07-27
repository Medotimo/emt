<?php
require_once 'api/config.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$total = $pdo->query("SELECT COUNT(*) FROM tenders")->fetchColumn();
$active = $pdo->query("SELECT COUNT(*) FROM tenders WHERE status IN ('نشطة', 'فحص العروض')")->fetchColumn();
$budget = $pdo->query("SELECT SUM(budget) FROM tenders")->fetchColumn();
$budget = $budget ? $budget : 0;

$tenders = $pdo->query("SELECT * FROM tenders ORDER BY created_at DESC")->fetchAll();

$stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$username = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - منصة رصد منافسات اعتماد</title>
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
            flex-wrap: wrap;
            gap: 10px;
        }
        .header h1 { font-size: 1.5rem; }
        .header .user-info { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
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
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-card .number { font-size: 2rem; font-weight: 800; color: #1a56db; }
        .stat-card .label { color: #64748b; font-size: 0.9rem; }
        
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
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
        .btn-success { background: #059669; color: white; }
        .btn-success:hover { background: #10b981; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #ef4444; }
        .btn-warning { background: #d97706; color: white; }
        .btn-warning:hover { background: #f59e0b; }
        .btn-secondary { background: #64748b; color: white; }
        .btn-secondary:hover { background: #94a3b8; }
        
        .table-wrap {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #e2e8f0;
        }
        th { background: #f1f5f9; font-weight: 700; }
        
        .badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-review { background: #fef3c7; color: #92400e; }
        .badge-closed { background: #fee2e2; color: #991b1b; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal.show { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 16px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-content h2 { margin-bottom: 20px; color: #1a56db; }
        .modal-content .form-group { margin-bottom: 15px; }
        .modal-content .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .modal-content .form-group input,
        .modal-content .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
        }
        .modal-content .form-group input:focus,
        .modal-content .form-group select:focus {
            border-color: #1a56db;
            outline: none;
        }
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .version { text-align: center; color: #94a3b8; font-size: 0.8rem; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏛️ منصة رصد منافسات اعتماد</h1>
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($username); ?></span>
            <button class="btn" onclick="window.location.href='settings.php'">⚙️ الإعدادات</button>
            <button class="btn" onclick="logout()">🚪 تسجيل الخروج</button>
        </div>
    </div>

    <div class="container">
        <div class="stats">
            <div class="stat-card"><div class="number"><?php echo $total; ?></div><div class="label">إجمالي المنافسات</div></div>
            <div class="stat-card"><div class="number"><?php echo $active; ?></div><div class="label">نشطة</div></div>
            <div class="stat-card"><div class="number"><?php echo number_format($budget / 1000000, 1); ?></div><div class="label">إجمالي القيم (مليون)</div></div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" onclick="showAddModal()">➕ إضافة منافسة</button>
            <button class="btn btn-success" onclick="location.reload()">🔄 تحديث</button>
            <button class="btn btn-warning" onclick="exportData()">📥 تصدير</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الرقم</th>
                        <th>العنوان</th>
                        <th>الجهة</th>
                        <th>القيمة</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tenders)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:30px;">📭 لا توجد منافسات</td></tr>
                    <?php else: ?>
                        <?php foreach ($tenders as $t): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['ref']); ?></td>
                                <td><?php echo htmlspecialchars($t['title']); ?></td>
                                <td><?php echo htmlspecialchars($t['agency']); ?></td>
                                <td><?php echo number_format($t['budget']); ?> ريال</td>
                                <td>
                                    <span class="badge badge-<?php echo $t['status'] === 'نشطة' ? 'active' : ($t['status'] === 'فحص العروض' ? 'review' : 'closed'); ?>">
                                        <?php echo htmlspecialchars($t['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-warning" onclick="editTender(<?php echo $t['id']; ?>)" style="padding:4px 10px; font-size:0.8rem;">✏️</button>
                                    <button class="btn btn-danger" onclick="deleteTender(<?php echo $t['id']; ?>)" style="padding:4px 10px; font-size:0.8rem;">🗑️</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="version">الإصدار 8.0.0</div>
    </div>

    <div class="modal" id="tenderModal">
        <div class="modal-content">
            <h2 id="modalTitle">➕ إضافة منافسة</h2>
            <input type="hidden" id="editId">
            <div class="form-group">
                <label>الرقم</label>
                <input type="text" id="ref" placeholder="ETM-2024-10001">
            </div>
            <div class="form-group">
                <label>العنوان</label>
                <input type="text" id="title" placeholder="عنوان المنافسة">
            </div>
            <div class="form-group">
                <label>الجهة</label>
                <input type="text" id="agency" placeholder="اسم الجهة">
            </div>
            <div class="form-group">
                <label>النشاط</label>
                <input type="text" id="activity" placeholder="نوع النشاط">
            </div>
            <div class="form-group">
                <label>المنطقة</label>
                <input type="text" id="region" placeholder="المنطقة">
            </div>
            <div class="form-group">
                <label>القيمة (ريال)</label>
                <input type="number" id="budget" placeholder="0">
            </div>
            <div class="form-group">
                <label>تاريخ النشر</label>
                <input type="date" id="publish">
            </div>
            <div class="form-group">
                <label>تاريخ الانتهاء</label>
                <input type="date" id="deadline">
            </div>
            <div class="form-group">
                <label>الحالة</label>
                <select id="status">
                    <option value="نشطة">نشطة</option>
                    <option value="فحص العروض">فحص العروض</option>
                    <option value="الترسية">الترسية</option>
                    <option value="منتهية">منتهية</option>
                </select>
            </div>
            <div class="modal-actions">
                <button class="btn btn-danger" onclick="closeModal()">إلغاء</button>
                <button class="btn btn-primary" onclick="saveTender()">💾 حفظ</button>
            </div>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('modalTitle').textContent = '➕ إضافة منافسة';
            document.getElementById('editId').value = '';
            ['ref','title','agency','activity','region','budget','publish','deadline'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('status').value = 'نشطة';
            document.getElementById('tenderModal').classList.add('show');
        }

        function editTender(id) {
            fetch(`api/tenders.php?id=${id}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const t = data.data;
                        document.getElementById('modalTitle').textContent = '✏️ تعديل منافسة';
                        document.getElementById('editId').value = t.id;
                        document.getElementById('ref').value = t.ref;
                        document.getElementById('title').value = t.title;
                        document.getElementById('agency').value = t.agency;
                        document.getElementById('activity').value = t.activity || '';
                        document.getElementById('region').value = t.region || '';
                        document.getElementById('budget').value = t.budget;
                        document.getElementById('publish').value = t.publish || '';
                        document.getElementById('deadline').value = t.deadline || '';
                        document.getElementById('status').value = t.status || 'نشطة';
                        document.getElementById('tenderModal').classList.add('show');
                    }
                });
        }

        function saveTender() {
            const id = document.getElementById('editId').value;
            const data = {
                ref: document.getElementById('ref').value.trim(),
                title: document.getElementById('title').value.trim(),
                agency: document.getElementById('agency').value.trim(),
                activity: document.getElementById('activity').value.trim(),
                region: document.getElementById('region').value.trim(),
                budget: document.getElementById('budget').value,
                publish: document.getElementById('publish').value,
                deadline: document.getElementById('deadline').value,
                status: document.getElementById('status').value
            };

            if (!data.ref || !data.title || !data.agency || !data.budget) {
                alert('⚠️ يرجى ملء جميع الحقول الأساسية');
                return;
            }

            const url = id ? `api/tenders.php?id=${id}` : 'api/tenders.php';
            const method = id ? 'PUT' : 'POST';

            fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    alert(result.message);
                    closeModal();
                    location.reload();
                } else {
                    alert('خطأ: ' + result.message);
                }
            });
        }

        function deleteTender(id) {
            if (!confirm('⚠️ هل أنت متأكد من حذف هذه المنافسة؟')) return;
            fetch(`api/tenders.php?id=${id}`, { method: 'DELETE' })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        alert(result.message);
                        location.reload();
                    } else {
                        alert('خطأ: ' + result.message);
                    }
                });
        }

        function closeModal() {
            document.getElementById('tenderModal').classList.remove('show');
        }

        function exportData() {
            alert('📥 سيتم تصدير البيانات قريباً');
        }

        function logout() {
            if (confirm('هل تريد تسجيل الخروج؟')) {
                window.location.href = 'api/auth.php?logout=1';
            }
        }
    </script>
</body>
</html>
