<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$status = registration_status();
$depts  = [];
try {
    $depts = department_list();
} catch (PDOException $e) {
    log_error($e);
}
?><!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(cfg('app_name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= e(base_url('assets/css/public.css')) ?>" rel="stylesheet">
</head>
<body>
<main class="container py-4 py-md-5">
  <div class="reg-card mx-auto">
    <div class="text-center mb-4">
      <div class="reg-icon"><i class="fa-solid fa-graduation-cap"></i></div>
      <h1 class="h4 fw-semibold mt-3 mb-1"><?= e(cfg('app_name')) ?></h1>
      <p class="text-muted mb-0"><?= e(cfg('school_name')) ?></p>
    </div>

    <div id="statusBox" class="alert <?= $status['can_register'] ? 'alert-success' : 'alert-warning' ?> d-flex align-items-center gap-2">
      <i class="fa-solid <?= $status['can_register'] ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
      <div>
        <strong><?= e($status['message']) ?></strong>
        <?php if ($status['state'] === 'not_open' && $status['start']): ?>
          <div class="small">เปิดรับวันที่ <?= e(thai_datetime($status['start'])) ?></div>
        <?php elseif ($status['state'] === 'open' && $status['end']): ?>
          <div class="small">ปิดรับวันที่ <?= e(thai_datetime($status['end'])) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($status['can_register']): ?>
    <form id="regForm" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="student_id">รหัสนักศึกษา <span class="text-danger">*</span></label>
          <input class="form-control" id="student_id" name="student_id" maxlength="20" required autocomplete="off">
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="gpa">เกรดเฉลี่ยสะสม (GPA) <span class="text-danger">*</span></label>
          <input class="form-control" id="gpa" name="gpa" type="number" step="0.01" min="0" max="4" required>
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="first_name">ชื่อ <span class="text-danger">*</span></label>
          <input class="form-control" id="first_name" name="first_name" maxlength="100" required>
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="last_name">นามสกุล <span class="text-danger">*</span></label>
          <input class="form-control" id="last_name" name="last_name" maxlength="100" required>
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-12">
          <label class="form-label" for="department">สาขา / แผนก <span class="text-danger">*</span></label>
          <input class="form-control" id="department" name="department" list="deptList" maxlength="150" required>
          <datalist id="deptList">
            <?php foreach ($depts as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?>
          </datalist>
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="phone">เบอร์โทร</label>
          <input class="form-control" id="phone" name="phone" maxlength="15" inputmode="tel">
          <div class="invalid-feedback"></div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="email">อีเมล</label>
          <input class="form-control" id="email" name="email" type="email" maxlength="150">
          <div class="invalid-feedback"></div>
        </div>
      </div>
      <button class="btn btn-grad w-100 mt-4" id="submitBtn" type="submit">
        <i class="fa-solid fa-paper-plane me-1"></i> ลงทะเบียน
      </button>
    </form>
    <?php endif; ?>

    <div class="text-center mt-4"><a class="small text-muted" href="<?= e(base_url('admin/login.php')) ?>"><i class="fa-solid fa-lock me-1"></i>สำหรับผู้ดูแลระบบ</a></div>
  </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const form = document.getElementById('regForm');
if (form) {
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    try {
      const res = await fetch('save_registration.php', { method: 'POST', body: new FormData(form) });
      const data = await res.json().catch(() => ({ ok: false, message: 'เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง' }));
      if (data.ok) {
        await Swal.fire({ icon: 'success', title: 'ลงทะเบียนสำเร็จ', text: data.message, confirmButtonText: 'ตกลง' });
        form.reset();
      } else {
        if (data.errors) {
          for (const [name, msg] of Object.entries(data.errors)) {
            const el = form.elements[name];
            if (el) { el.classList.add('is-invalid'); el.nextElementSibling?.classList.contains('invalid-feedback') ? el.nextElementSibling.textContent = msg : null; }
          }
        }
        await Swal.fire({ icon: res.status === 403 ? 'warning' : 'error', title: 'ไม่สามารถลงทะเบียนได้', text: data.message, confirmButtonText: 'ตกลง' });
        if (res.status === 403) location.reload();
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ กรุณาลองใหม่' });
    } finally {
      btn.disabled = false;
    }
  });
}
</script>
</body>
</html>
