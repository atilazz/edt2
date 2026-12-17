# راهنمای جامع استفاده از ویرایشگر مستقل آزمون‌نگار (Standalone Editor SDK v0.2.10)

این پکیج شامل **فقط هسته ویرایشگر حرفه‌ای + موتور رندر خروجی** (بدون برگه آزمون، بدون فهرست سوالات و بدون پنل جانبی) است؛ بنابراین می‌توانید آن را در **هر پروژه PHP، WordPress، Laravel، سیستم آزمون آنلاین، پنل ادمین یا هر صفحه HTML دلخواه** دقیقاً مانند یک ویرایشگر استاندارد (مثل CKEditor / TinyMCE) جاسازی کنید.

تمامی امکانات کامل ویرایشگر اصلی در این پکیج مستقل حضور دارد:
- بیش از ۲۳۰ فرمول ریاضی، فیزیک و شیمی (KaTeX + mhchem + مبدل Word/MathType) و علاقه‌مندی‌ها
- بلوک کد با رنگ‌بندی دستوری (Syntax Highlighting)، انتخاب زبان و ۳ تم تاریک/روشن/سیاه‌وسفید
- جدول حرفه‌ای (ادغام، رنگ سطر/ستون/خانه، فیت خودکار، بی‌کادر/خط‌چین)
- سوالات تستی (با فرمول داخل گزینه‌ها)، وصل‌کردنی (با فرمول)، بیت شعر و جای خالی
- ۶۰ شکل علمی آماده، تخته طراحی هندسی (انتخاب و جابه‌جایی اشکال)، نمودارساز، گالری چندتصویری و کادر تصویر پیش‌فرض قابل جایگزینی
- موتور رندر دقیق (`AzmoonEditor.render`) برای نمایش یکسان در برگه دانش‌آموز، پاسخ‌نامه دبیر و چاپ A4

---

## ۱. ساختار پوشه و نصب در ۲ دقیقه روی هاست PHP

پس از استخراج فایل `azmoon-editor-standalone-v0.2.10.zip`، ساختار زیر را دارید:

```text
project/
├── azmoon-editor/              <-- ★ پوشه مرکزی ویرایشگر (هنگام آپدیت فقط همین را جایگزین کنید)
│   ├── azmoon-editor.js        <-- کل هسته ویرایشگر و رندرکننده (window.AzmoonEditor)
│   └── azmoon-editor.css       <-- استایل کامل + فونت‌های آفلاین KaTeX داخلی + رنگ‌بندی کد و جداول
├── azmoon-editor.php           <-- کلاس کمکی آماده PHP (تک‌خطی)
├── example-php-crud.php        <-- نمونه کامل ساخت، ویرایش مجدد و نمایش در PHP
├── example-js-ajax.html        <-- نمونه استفاده با JavaScript / AJAX
└── GUIDE.md                    <-- همین راهنما
```

پوشه `azmoon-editor/` و فایل `azmoon-editor.php` را یک‌بار در پروژه PHP خود (مثلاً در پوشه `public/plugins/` یا کنار فایل‌های سایت) کپی کنید. **هیچ نیازی به `npm install` یا `Node.js` روی هاست PHP نیست.**

---

## ۲. استفاده سریع و تک‌خطی در PHP (فرم عادی + ذخیره + ویرایش + نمایش)

### الف) بارگذاری در `<head>` (یا بالای صفحه)
```php
<?php require_once __DIR__ . '/azmoon-editor.php'; ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <?= AzmoonEditor::assets('/azmoon-editor') ?>
</head>
```

### ب) قرار دادن ویرایشگر در هر فرم PHP (حتی چند ادیتور همزمان در یک صفحه!)
```php
<form method="post" action="save.php">
  <!-- ادیتور اول: متن سوال -->
  <?= AzmoonEditor::field('question_body', $question['body_html'] ?? '', [
      'placeholder' => 'متن سوال را بنویسید...'
  ]) ?>

  <!-- ادیتور دوم: پاسخ تشریحی -->
  <?= AzmoonEditor::field('answer_body', $question['answer_html'] ?? '', [
      'placeholder' => 'پاسخ تشریحی را بنویسید...'
  ]) ?>

  <button type="submit">ذخیره در دیتابیس</button>
</form>
```

### ج) دریافت و ذخیره امن در PHP و MySQL (`save.php`)
> **نکته بسیار مهم:** همیشه **خروجی خام ویرایشگر** (همان چیزی که از `$_POST['question_body']` یا `editor.getHTML()` می‌آید) را در دیتابیس ذخیره کنید!
> به این ترتیب هر زمان بخواهید سوال را دوباره ویرایش کنید، تمام فرمول‌ها، گزینه‌های تستی، جداول، کدها و اشکال به‌صورت کاملاً قابل ویرایش باز می‌شوند.

```php
<?php
require_once __DIR__ . '/azmoon-editor.php';

$bodyHtml   = AzmoonEditor::sanitizeHtml($_POST['question_body'] ?? '');
$answerHtml = AzmoonEditor::sanitizeHtml($_POST['answer_body'] ?? '');

$stmt = $pdo->prepare('UPDATE questions SET body_html = ?, answer_html = ? WHERE id = ?');
$stmt->execute([$bodyHtml, $answerHtml, (int) $_POST['id']]);
```

**ساختار پیشنهادی ستون در MySQL:**
```sql
ALTER TABLE questions
  MODIFY body_html   LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  MODIFY answer_html LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL;
```
*(از `LONGTEXT` استفاده کنید تا در صورت درج تصاویر Base64 یا شکل‌های طراحی‌شده هیچ محدودیت حجمی نداشته باشید.)*

### د) نمایش و رندر خروجی در هر صفحه (برگه دانش‌آموز / پاسخ‌نامه دبیر / چاپ)
در هر صفحه‌ای که می‌خواهید سوال ذخیره‌شده را نمایش دهید، کافیست فایل‌های `AzmoonEditor::assets()` در صفحه لود شده باشند و بنویسید:

```php
<!-- نمایش برای دانش‌آموز (گزینه صحیح مخفی است) -->
<?= AzmoonEditor::view($row['body_html'], false) ?>

<!-- نمایش برای دبیر یا پاسخ‌نامه (گزینه صحیح با کادر سبز و تیک ✓ مشخص می‌شود) -->
<?= AzmoonEditor::view($row['body_html'], true) ?>
```

---

## ۳. استفاده حرفه‌ای با JavaScript / AJAX / مودال‌ها (API کامل)

اگر پروژه شما از AJAX، Fetch، Alpine، jQuery یا مودال‌های داینامیک استفاده می‌کند، شیء سراسری `window.AzmoonEditor` تمام متدهای زیر را در اختیار شما قرار می‌دهد:

| متد | کاربرد |
| --- | --- |
| `AzmoonEditor.mount(target, options)` | اتصال ویرایشگر به هر `<div>` یا `<textarea>` (برگشت شیء کنترل `instance`) |
| `instance.getHTML()` | دریافت HTML خام جهت ذخیره در دیتابیس (قابل ویرایش مجدد) |
| `instance.getRenderedHTML(showAnswer)` | دریافت HTML نهایی رندرشده (KaTeX + Syntax + تستی) |
| `instance.setHTML(html)` | بارگذاری محتوای جدید از سرور داخل ویرایشگر باز (برای مودال ویرایش) |
| `instance.destroy()` | حذف کامل ویرایشگر از DOM (هنگام بستن مودال) |
| `AzmoonEditor.render(target, rawHtml, opts)` | رندر کردن HTML ذخیره‌شده داخل یک `<div>` مشخص |
| `AzmoonEditor.renderAll('[data-azmoon-view]')` | رندر خودکار تمام المان‌های جدیدی که با AJAX به صفحه اضافه شده‌اند |
| `AzmoonEditor.hydrate(rawHtml, showAnswer)` | تبدیل رشته‌ای `rawHtml` به رشته HTML رندرشده |
| `AzmoonEditor.autoInit('[data-azmoon-editor]')` | راه‌اندازی خودکار تمام `<textarea data-azmoon-editor>`های جدیدِ اضافه‌شده با AJAX |

### مثال کامل JS + Fetch:
```html
<div id="q-editor"></div>
<div id="q-preview"></div>
<button id="save-btn">ذخیره با AJAX</button>

<script>
  const editor = AzmoonEditor.mount('#q-editor', {
    initialHtml: '<p dir="rtl">مقدار <span data-math-latex="\sqrt{144}"></span> چیست؟</p>',
    placeholder: 'متن سوال را بنویسید...',
    fontStyle: 'modern', // یا 'classic' برای فونت امتحانی
    onChange(rawHtml) {
      // پیش‌نمایش زنده
      AzmoonEditor.render('#q-preview', rawHtml, { showCorrectChoice: true });
    }
  });

  document.getElementById('save-btn').addEventListener('click', async () => {
    await fetch('/api/save.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ body_html: editor.getHTML() })
    });
  });

  // اگر بعداً رکورد دیگری را با AJAX برای ویرایش باز کردید:
  // editor.setHTML(recordFromApi.body_html);
</script>
```

---

## ۴. چطور با یک تغییر، تمام صفحات و پروژه‌ها همزمان آپدیت شوند؟ (معماری یکپارچه)

این پکیج دقیقاً از روی **همان سورس اصلی ویرایشگر (`ExamRichEditor.tsx` + `hydrateExamHtml.ts` + `index.css`)** بیلد می‌شود؛ یعنی هیچ کد جداگانه یا نسخه ضعیف‌تری وجود ندارد!

### روند به‌روزرسانی مرکزی روی هاست PHP شما:
1. هر زمان ویژگی جدیدی به ویرایشگر اضافه کردید (یا نسخه جدیدی دریافت کردید)، از تب **«دانلود و کد» ← «پکیج ادیتور مستقل (Standalone SDK)»** فایل ZIP نسخه جدید را دانلود کنید *(یا در محیط توسعه دستور `npm run build:sdk` را اجرا کنید)*.
2. در هاست PHP خود، **فقط پوشه مرکزی `azmoon-editor/`** (و در صورت تغییر شماره نسخه، ثابت `VERSION` در `azmoon-editor.php`) را جایگزین کنید.
3. از آنجا که کلاس `AzmoonEditor::assets()` نسخه را به‌صورت خودکار به‌شکل `?v=0.2.10` در انتهای لینک CSS و JS قرار می‌دهد، **کش تمام مرورگرها فوراً تازه‌سازی می‌شود و تغییرات به‌صورت یکجا روی تمام فرم‌ها، صفحات نمایش، برگه آزمون‌ها و پاسخ‌نامه‌های کل سایت اعمال می‌گردد!**

---

## ۵. نکات طلایی برای بهترین عملکرد در پروژه‌های واقعی
- **رندر محتوای AJAX:** هرگاه با `fetch` یا jQuery لیست سوالات جدیدی را به صفحه اضافه کردید، کافیست یک خط `AzmoonEditor.renderAll();` صدا بزنید تا تمام فرمول‌ها و کدهای رنگی بخش جدید بلافاصله رندر شوند.
- **سازگاری با Bootstrap / قالب‌های دیگر PHP:** تمام استایل‌های ویرایشگر با پسوندهای استاندارد کار می‌کنند و نوار ابزارهای شناور از طریق Portal روی `document.body` رندر می‌شوند تا هیچ‌گاه داخل جدول، تب یا مودال بریده نشوند.
- **چاپ (Print):** در صفحات چاپ، کلاس `.exam-sheet-render` به‌صورت خودکار روی خروجی `AzmoonEditor::view()` قرار می‌گیرد تا جداول ۴کادره، فرمول‌ها و کدها در چاپ A4 کاملاً تمیز و استاندارد باشند.
