<?php
/**
 * AzmoonNegar Standalone Editor — PHP Helper Plugin (v0.2.10)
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
        public const VERSION = '0.2.10';
        public const DEFAULT_PERSIAN_FONT = 'B Mitra';
        public const DEFAULT_ENGLISH_FONT = 'Courier New';

        public const PERSIAN_FONTS = [
            'B Mitra'    => 'B Mitra (پیش‌فرض رسمی)',
            'B Nazanin'  => 'B Nazanin (بی‌نازنین)',
            'B Zar'      => 'B Zar (بی‌زر)',
            'B Lotus'    => 'B Lotus (بی‌لوتوس)',
            'B Yekan'    => 'B Yekan (بی‌یکان)',
            'B Roya'     => 'B Roya (بی‌رویا)',
            'Vazirmatn'  => 'Vazirmatn (وزیرمتن)',
            'Amiri'      => 'Amiri (امیری – کلاسیک آزمون‌نگار)',
            'Tahoma'     => 'Tahoma (تاهوما)',
        ];

        public const ENGLISH_FONTS = [
            'Courier New'     => 'Courier New (پیش‌فرض کد و انگلیسی)',
            'JetBrains Mono'  => 'JetBrains Mono (فونت کد آزمون‌نگار)',
            'Times New Roman' => 'Times New Roman (تایمز کلاسیک)',
            'Arial'           => 'Arial (آریال)',
            'Calibri'         => 'Calibri (کالیبری)',
            'Cambria'         => 'Cambria (کمبریا)',
            'Consolas'        => 'Consolas (کنسولاس – کدنویسی)',
            'Georgia'         => 'Georgia (جورجیا)',
            'Segoe UI'        => 'Segoe UI (سگوئی)',
        ];

        private static bool $assetsPrinted = false;

        /**
         * بارگذاری فایل‌های CSS و JS ویرایشگر (فقط یک‌بار در هر صفحه — معمولاً در <head>)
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
                '<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&family=Amiri:wght@400;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />',
                '<link rel="stylesheet" href="' . $cssUrl . '" />',
                '<script defer src="' . $jsUrl . '"></script>',
            ]);
        }

        /**
         * درج یک فیلد ویرایشگر کامل داخل فرم PHP
         */
        public static function field(string $name, string $value = '', array $options = []): string
        {
            $id          = $options['id'] ?? ('azmoon_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name));
            $placeholder = $options['placeholder'] ?? 'متن سوال را اینجا بنویسید یا از دکمه «+ افزودن» استفاده کنید...';
            $persianFont = trim((string) ($options['persianFont'] ?? self::DEFAULT_PERSIAN_FONT)) ?: self::DEFAULT_PERSIAN_FONT;
            $englishFont = trim((string) ($options['englishFont'] ?? self::DEFAULT_ENGLISH_FONT)) ?: self::DEFAULT_ENGLISH_FONT;
            $fontStyle   = ($options['fontStyle'] ?? 'modern') === 'classic' ? 'classic' : 'modern';
            $dir         = ($options['dir'] ?? 'rtl') === 'ltr' ? 'ltr' : 'rtl';

            return '<textarea'
                . ' id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"'
                . ' name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-azmoon-editor="true"'
                . ' data-placeholder="' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-persian-font="' . htmlspecialchars($persianFont, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-english-font="' . htmlspecialchars($englishFont, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-font-style="' . $fontStyle . '"'
                . ' data-dir="' . $dir . '"'
                . ' rows="6"'
                . ' style="width:100%;"'
                . '>' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</textarea>';
        }

        /**
         * نمایش و رندر دقیق خروجی ذخیره‌شده با فونت فارسی (پیش‌فرض B Mitra) و انگلیسی/کد (پیش‌فرض Courier New)
         */
        public static function view(
            string $rawHtml,
            bool $showCorrectChoice = false,
            string $persianFont = self::DEFAULT_PERSIAN_FONT,
            string $englishFont = self::DEFAULT_ENGLISH_FONT,
            string $extraClass = ''
        ): string {
            $fontStyle = 'modern';
            if ($persianFont === 'classic') {
                $fontStyle = 'classic';
                $persianFont = self::DEFAULT_PERSIAN_FONT;
            } elseif ($persianFont === 'modern' || trim($persianFont) === '') {
                $persianFont = self::DEFAULT_PERSIAN_FONT;
            }
            $safeEnglish = trim($englishFont) !== '' ? $englishFont : self::DEFAULT_ENGLISH_FONT;
            $safeHtml    = str_ireplace('</template>', '&lt;/template&gt;', self::sanitizeHtml($rawHtml));
            $showAns     = $showCorrectChoice ? 'true' : 'false';
            $cls         = trim('azmoon-viewer ' . $extraClass);

            return '<div class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-azmoon-view="true"'
                . ' data-show-answer="' . $showAns . '"'
                . ' data-font-style="' . $fontStyle . '"'
                . ' data-persian-font="' . htmlspecialchars($persianFont, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-english-font="' . htmlspecialchars($safeEnglish, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-dir="rtl"'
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
