<?php
/**
 * نمونه کامل و آماده اجرا در PHP — ساخت، ویرایش مجدد و نمایش خروجی ویرایشگر مستقل آزمون‌نگار v0.2.10
 *
 * نحوه تست:
 *  این فایل را کنار پوشه azmoon-editor/ و فایل azmoon-editor.php روی XAMPP / Laragon / cPanel قرار دهید و باز کنید.
 */
require_once __DIR__ . '/azmoon-editor.php';

$storageFile = __DIR__ . '/demo-questions.json';
$items = file_exists($storageFile)
    ? (json_decode((string) file_get_contents($storageFile), true) ?: [])
    : [];

// حذف سوال
if (isset($_GET['delete'])) {
    $delId = (string) $_GET['delete'];
    $items = array_values(array_filter($items, fn($q) => ($q['id'] ?? '') !== $delId));
    file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// ذخیره سوال جدید یا ویرایش سوال قبلی
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id         = trim((string) ($_POST['id'] ?? '')) ?: ('q_' . time());
    $title      = trim((string) ($_POST['title'] ?? 'سوال بدون عنوان'));
    $bodyHtml   = AzmoonEditor::sanitizeHtml((string) ($_POST['body_html'] ?? ''));
    $answerHtml = AzmoonEditor::sanitizeHtml((string) ($_POST['answer_html'] ?? ''));

    $record = [
        'id'          => $id,
        'title'       => $title,
        'body_html'   => $bodyHtml,
        'answer_html' => $answerHtml,
        'updated_at'  => date('Y-m-d H:i:s'),
    ];

    $found = false;
    foreach ($items as &$it) {
        if (($it['id'] ?? '') === $id) {
            $it = $record;
            $found = true;
            break;
        }
    }
    unset($it);

    if (!$found) {
        array_unshift($items, $record);
    }

    file_put_contents($storageFile, json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?saved=1');
    exit;
}

// بررسی حالت ویرایش مجدد
$editItem = null;
if (isset($_GET['edit'])) {
    foreach ($items as $it) {
        if (($it['id'] ?? '') === $_GET['edit']) {
            $editItem = $it;
            break;
        }
    }
}

$showTeacherKey = isset($_GET['teacher']) && $_GET['teacher'] === '1';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>دمو کامل PHP — ویرایشگر مستقل آزمون‌نگار v<?= AzmoonEditor::VERSION ?></title>

  <!-- ۱) بارگذاری یک‌بار استایل و اسکریپت ویرایشگر (آپدیت مرکزی از همین پوشه) -->
  <?= AzmoonEditor::assets('./azmoon-editor') ?>

  <style>
    body { margin: 0; background: #f6f7f9; font-family: 'Vazirmatn', Tahoma, sans-serif; color: #0f172a; }
    .container { max-width: 1020px; margin: 28px auto; padding: 0 16px 60px; }
    .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 20px; }
    .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; border-radius: 9px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
    .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
    .btn-danger { color: #dc2626; border-color: #fecaca; background: #fef2f2; }
    .label { display: block; font-size: 13px; font-weight: 700; margin: 14px 0 6px; color: #334155; }
    .input { width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 9px; padding: 0 12px; font-family: inherit; font-size: 14px; }
    .alert { background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 10px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 13px; }
    .q-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 12px; }
    .ans-box { margin-top: 12px; padding: 12px 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; }
  </style>
</head>
<body>
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
      <div>
        <h1 style="margin:0;font-size:20px;">نمونه اتصال ویرایشگر مستقل آزمون‌نگار به فرم PHP</h1>
        <div style="font-size:12px;color:#64748b;margin-top:4px;">نسخه SDK: <?= AzmoonEditor::VERSION ?> — بدون برگه آزمون، فقط ویرایشگر و موتور رندر</div>
      </div>
      <div style="display:flex;gap:8px;">
        <a class="btn <?= !$showTeacherKey ? 'btn-primary' : '' ?>" href="?teacher=0">نمای دانش‌آموز</a>
        <a class="btn <?= $showTeacherKey ? 'btn-primary' : '' ?>" href="?teacher=1">نمای دبیر (کلید و پاسخ)</a>
      </div>
    </div>

    <?php if (isset($_GET['saved'])): ?>
      <div class="alert">سوال با موفقیت ذخیره شد و در پایین صفحه رندر گردید!</div>
    <?php endif; ?>

    <!-- ۲) فرم ساخت یا ویرایش مجدد سوال (با ۲ ادیتور مستقل همزمان در یک صفحه) -->
    <div class="card">
      <h2 style="margin:0 0 8px;font-size:16px;">
        <?= $editItem ? 'ویرایش سوال: ' . htmlspecialchars($editItem['title']) : 'افزودن سوال جدید' ?>
      </h2>

      <form method="post">
        <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id'] ?? '') ?>" />

        <label class="label" for="q_title">عنوان سوال:</label>
        <input
          id="q_title"
          class="input"
          type="text"
          name="title"
          required
          placeholder="مثلاً: حل معادله درجه دوم یا خروجی کد پایتون"
          value="<?= htmlspecialchars($editItem['title'] ?? '') ?>"
        />

        <label class="label">متن سوال (ویرایشگر ۱):</label>
        <?= AzmoonEditor::field('body_html', $editItem['body_html'] ?? '', [
            'placeholder' => 'متن سوال، فرمول ریاضی/شیمی، کد رنگی، جدول، شکل یا گزینه‌های تستی را وارد کنید...',
        ]) ?>

        <label class="label">پاسخ تشریحی / کلید (ویرایشگر ۲ — اختیاری):</label>
        <?= AzmoonEditor::field('answer_html', $editItem['answer_html'] ?? '', [
            'placeholder' => 'پاسخ تشریحی سوال را اینجا بنویسید...',
        ]) ?>

        <div style="margin-top:16px;display:flex;gap:10px;">
          <button type="submit" class="btn btn-primary">
            <?= $editItem ? 'ذخیره تغییرات ویرایش' : 'ثبت و ذخیره سوال' ?>
          </button>
          <?php if ($editItem): ?>
            <a class="btn" href="<?= htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?')) ?>">انصراف از ویرایش</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- ۳) نمایش خروجی سوالات ذخیره‌شده با موتور رندر یکسان -->
    <h2 style="font-size:16px;margin:24px 0 12px;">سوالات ذخیره‌شده (<?= count($items) ?> مورد)</h2>

    <?php if (empty($items)): ?>
      <div class="card" style="text-align:center;color:#64748b;font-size:13px;">
        هنوز سوالی ثبت نشده است. از فرم بالا یک سوال با فرمول، کد یا گزینه‌های تستی ثبت کنید تا رندر آن را اینجا ببینید.
      </div>
    <?php endif; ?>

    <?php foreach ($items as $idx => $item): ?>
      <div class="card">
        <div class="q-header">
          <strong><?= ($idx + 1) ?>. <?= htmlspecialchars($item['title']) ?></strong>
          <div style="display:flex;gap:6px;">
            <a class="btn" href="?edit=<?= urlencode($item['id']) ?>">ویرایش مجدد</a>
            <a class="btn btn-danger" href="?delete=<?= urlencode($item['id']) ?>" onclick="return confirm('حذف شود؟')">حذف</a>
          </div>
        </div>

        <!-- رندر دقیق متن سوال (گزینه‌های تستی در نمای دبیر با کادر سبز نمایش داده می‌شوند) -->
        <?= AzmoonEditor::view($item['body_html'], $showTeacherKey) ?>

        <?php if ($showTeacherKey && trim(strip_tags($item['answer_html'])) !== ''): ?>
          <div class="ans-box">
            <div style="font-size:12px;font-weight:700;color:#047857;margin-bottom:6px;">پاسخ تشریحی:</div>
            <?= AzmoonEditor::view($item['answer_html'], true) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</body>
</html>
