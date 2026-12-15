<?php
/**
 * Plugin Name: AzmoonNegar Standalone Editor SDK
 * Description: ویرایشگر مستقل آزمون‌نگار برای وردپرس با پشتیبانی کامل از فرمول‌های KaTeX، شیمی، کد رنگی، نمودار و سوالات تستی.
 * Version: 0.2.7
 * Author: AzmoonNegar
 *
 * نحوه نصب:
 *  1. پوشه wp-content/plugins/azmoon-editor/ بسازید و این فایل را داخل آن بگذارید.
 *  2. فایل‌های azmoon-editor.js و azmoon-editor.css را در wp-content/plugins/azmoon-editor/assets/ کپی کنید.
 *  3. افزونه را از پیشخوان وردپرس فعال کنید.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('AZMOON_EDITOR_WP_VERSION', '0.2.7');

add_action('wp_enqueue_scripts', 'azmoon_editor_wp_enqueue_assets');
add_action('admin_enqueue_scripts', 'azmoon_editor_wp_enqueue_assets');

function azmoon_editor_wp_enqueue_assets(): void
{
    $base_url = plugin_dir_url(__FILE__) . 'assets/';
    wp_enqueue_style('azmoon-editor-sdk', $base_url . 'azmoon-editor.css', [], AZMOON_EDITOR_WP_VERSION);
    wp_enqueue_script('azmoon-editor-sdk', $base_url . 'azmoon-editor.js', [], AZMOON_EDITOR_WP_VERSION, true);
}

function azmoon_editor_field(string $name, string $value = '', array $args = []): string
{
    $placeholder = isset($args['placeholder']) ? (string) $args['placeholder'] : 'متن سوال را اینجا بنویسید...';
    $font_style  = (isset($args['font_style']) && $args['font_style'] === 'classic') ? 'classic' : 'modern';
    $dir         = (isset($args['dir']) && $args['dir'] === 'ltr') ? 'ltr' : 'rtl';

    return sprintf(
        '<textarea name="%s" data-azmoon-editor="true" data-placeholder="%s" data-font-style="%s" data-dir="%s" rows="6" style="width:100%%;">%s</textarea>',
        esc_attr($name),
        esc_attr($placeholder),
        esc_attr($font_style),
        esc_attr($dir),
        esc_textarea($value)
    );
}

function azmoon_editor_view(
    string $raw_html,
    bool $show_correct_choice = false,
    string $font_style = 'modern',
    string $dir = 'rtl'
): string {
    $safe_dir  = ($dir === 'ltr') ? 'ltr' : 'rtl';
    $safe_font = ($font_style === 'classic') ? 'classic' : 'modern';
    $ans_flag  = $show_correct_choice ? 'true' : 'false';
    $safe      = str_ireplace('</template>', '&lt;/template&gt;', $raw_html);

    return sprintf(
        '<div class="azmoon-viewer" dir="%s" data-azmoon-view="true" data-show-answer="%s" data-font-style="%s" data-dir="%s"><template>%s</template></div>',
        esc_attr($safe_dir),
        $ans_flag,
        esc_attr($safe_font),
        esc_attr($safe_dir),
        $safe
    );
}

add_shortcode('azmoon_view', static function ($atts = [], $content = ''): string {
    $a = shortcode_atts([
        'show_answer' => 'false',
        'font_style'  => 'modern',
        'dir'         => 'rtl',
    ], (array) $atts, 'azmoon_view');

    return azmoon_editor_view(
        (string) $content,
        $a['show_answer'] === 'true' || $a['show_answer'] === '1',
        (string) $a['font_style'],
        (string) $a['dir']
    );
});
