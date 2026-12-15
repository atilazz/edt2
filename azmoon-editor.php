<?php
/**
 * AzmoonNegar Standalone Editor — PHP Helper Plugin (v0.2.8)
 *
 * پلاگین سبک و بدون وابستگی برای استفاده از ویرایشگر آزمون‌نگار در هر پروژه PHP
 * ویژگی‌ها:
 *  - نمایش خودکار ویرایشگر روی هر فرم (یک یا چند ادیتور همزمان در یک صفحه)
 *  - همگام‌سازی خودکار با <textarea> جهت ارسال مستقیم در $_POST
 *  - رندر دقیق خروجی‌ها (فرمول KaTeX، کد رنگی، جدول، تستی، وصل‌کردنی، بیت شعر و تصویر)
 *  - آپدیت مرکزی: با جایگزینی پوشه azmoon-editor/ تمام صفحات سایت همزمان به‌روز می‌شوند!
 */

if (!class_exists('AzmoonEditor')) {
    class AzmoonEditor
    {
        public const VERSION = '0.2.8';
        private static bool $assetsPrinted = false;

        /**
         * بارگذاری فایل‌های CSS و JS ویرایشگر (فقط یک‌بار در هر صفحه — معمولاً در <head> یا قبل از </body>)
         *
         * @param string $baseUrl مسیر وب پوشه azmoon-editor (مثلاً '/assets/azmoon-editor' یا './azmoon-editor')
         * @param string|null $version نسخه جهت جلوگیری از کش مرورگر پس از آپدیت
         */
        public static function assets(string $baseUrl = './azmoon-editor', ?string $version = null): string
        {
            if (self::$assetsPrinted) {
                return '';
            }
            self::$assetsPrinted = true;

            $base = rtrim($baseUrl, '/');
            $v = rawurlencode($version ?? self::VERSION);
            $cssUrl = htmlspecialchars($base . '/azmoon-editor.css?v=' . $v, ENT_QUOTES, 'UTF-8');
            $jsUrl  = htmlspecialchars($base . '/azmoon-editor.js?v=' . $v, ENT_QUOTES, 'UTF-8');

            return implode("\n", [
                '<!-- AzmoonNegar Standalone Editor v' . self::VERSION . ' -->',
                '<link rel="preconnect" href="https://fonts.googleapis.com" />',
                '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />',
                '<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />',
                '<link rel="stylesheet" href="' . $cssUrl . '" />',
                '<script defer src="' . $jsUrl . '"></script>',
            ]);
        }

        /**
         * درج یک فیلد ویرایشگر کامل داخل فرم PHP
         * مقدار آن به‌صورت خودکار در $_POST[$name] ارسال می‌شود.
         * برای ویرایش مجدد رکورد قبلی، کافیست HTML خام ذخیره‌شده از دیتابیس را در $value پاس بدهید.
         *
         * @param string $name نام فیلد فرم (مثلاً 'question_body' یا 'answer_html')
         * @param string $value مقدار اولیه HTML خام (برای ساخت جدید خالی، برای ویرایش مقدار دیتابیس)
         * @param array{
         *   id?: string,
         *   placeholder?: string,
         *   fontStyle?: 'modern'|'classic',
         *   dir?: 'rtl'|'ltr'
         * } $options تنظیمات اختیاری
         */
        public static function field(string $name, string $value = '', array $options = []): string
        {
            $id          = $options['id'] ?? ('azmoon_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name));
            $placeholder = $options['placeholder'] ?? 'متن سوال را اینجا بنویسید یا از دکمه «+ افزودن» استفاده کنید...';
            $fontStyle   = ($options['fontStyle'] ?? 'modern') === 'classic' ? 'classic' : 'modern';
            $dir         = ($options['dir'] ?? 'rtl') === 'ltr' ? 'ltr' : 'rtl';

            $escName  = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $escId    = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
            $escPh    = htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8');
            $escValue = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

            return '<textarea'
                . ' id="' . $escId . '"'
                . ' name="' . $escName . '"'
                . ' data-azmoon-editor="true"'
                . ' data-placeholder="' . $escPh . '"'
                . ' data-font-style="' . $fontStyle . '"'
                . ' data-dir="' . $dir . '"'
                . ' rows="6"'
                . ' style="width:100%;"'
                . '>' . $escValue . '</textarea>';
        }

        /**
         * نمایش و رندر دقیق خروجی ذخیره‌شده در هر جای سایت (برگه آزمون، پاسخ‌نامه، کارنامه و...)
         *
         * @param string $rawHtml HTML خام ذخیره‌شده در دیتابیس
         * @param bool $showCorrectChoice نمایش کلید گزینه صحیح با کادر سبز (true برای دبیر / پاسخ‌نامه)
         * @param 'modern'|'classic' $fontStyle نوع فونت نمایش
         * @param string $extraClass کلاس CSS اضافه اختیاری
         */
        public static function view(
            string $rawHtml,
            bool $showCorrectChoice = false,
            string $fontStyle = 'modern',
            string $extraClass = ''
        ): string {
            $safeHtml  = self::sanitizeHtml($rawHtml);
            $font      = $fontStyle === 'classic' ? 'classic' : 'modern';
            $showAns   = $showCorrectChoice ? 'true' : 'false';
            $cls       = trim('azmoon-viewer ' . $extraClass);
            $escCls    = htmlspecialchars($cls, ENT_QUOTES, 'UTF-8');

            // استفاده از <template> باعث می‌شود مرورگر کد خام را دستکاری نکند و AzmoonEditor آن را کامل رندر کند
            return '<div class="' . $escCls . '"'
                . ' data-azmoon-view="true"'
                . ' data-show-answer="' . $showAns . '"'
                . ' data-font-style="' . $font . '"'
                . ' dir="rtl">'
                . '<template>' . $safeHtml . '</template>'
                . '</div>';
        }

        /**
         * پاک‌سازی امنیتی سمت سرور قبل از ذخیره یا نمایش (حذف script/iframe و رویدادهای خطرناک XSS)
         * در عین حفظ کامل فرمول‌ها، جداول، کدها، تصاویر SVG/Base64 و بلوک‌های تستی/وصل‌کردنی
         */
        public static function sanitizeHtml(string $html): string
        {
            if ($html === '') {
                return '';
            }
            // حذف تگ‌های اجرایی خطرناک
            $clean = preg_replace('#<(script|iframe|object|embed|form|meta|base)\b[^>]*>.*?</\1>#is', '', $html);
            $clean = preg_replace('#<(script|iframe|object|embed|meta|base)\b[^>]*?/?>#is', '', (string) $clean);
            // حذف attributeهای رویداد جاوااسکریپت مانند onclick, onerror, onload
            $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/i', '', (string) $clean);
            // خنثی‌سازی لینک‌های javascript:
            $clean = preg_replace('/(href|src)\s*=\s*(["'])\s*javascript:[^"']*\2/i', '$1="#"', (string) $clean);
            return trim((string) $clean);
        }
    }
}
