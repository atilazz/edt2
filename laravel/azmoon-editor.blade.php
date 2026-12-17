{{--
    کامپوننت آماده Laravel Blade برای ویرایشگر مستقل آزمون‌نگار (v0.2.10)

    ۱) پوشه azmoon-editor/ را کپی کنید در: public/vendor/azmoon-editor/
    ۲) این فایل را قرار دهید در: resources/views/components/azmoon-editor.blade.php

    استفاده در فرم:
      <x-azmoon-editor name="body_html" :value="old('body_html', $question->body_html ?? '')" />

    نمایش محتوای ذخیره‌شده:
      <div class="azmoon-viewer" data-azmoon-view="true" data-show-answer="{{ $isTeacher ? 'true' : 'false' }}" data-dir="rtl" dir="rtl">
          <template>{!! $question->body_html !!}</template>
      </div>
--}}

@props([
    'name',
    'value' => '',
    'id' => null,
    'placeholder' => 'متن سوال، فرمول، جدول، تصویر یا کد را اینجا بنویسید...',
    'persianFont' => 'B Mitra',
    'englishFont' => 'Courier New',
    'fontStyle' => 'modern',
    'dir' => 'rtl',
    'assetBase' => 'vendor/azmoon-editor',
    'sdkVersion' => '0.2.10',
])

@php
    $fieldId = $id ?: 'azmoon_' . \Illuminate\Support\Str::slug($name, '_') . '_' . \Illuminate\Support\Str::random(5);
@endphp

@once
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&family=Amiri:wght@400;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset(trim($assetBase, '/') . '/azmoon-editor.css') }}?v={{ $sdkVersion }}" />
    <script defer src="{{ asset(trim($assetBase, '/') . '/azmoon-editor.js') }}?v={{ $sdkVersion }}"></script>
@endonce

<textarea
    id="{{ $fieldId }}"
    name="{{ $name }}"
    data-azmoon-editor="true"
    data-placeholder="{{ $placeholder }}"
    data-persian-font="{{ $persianFont ?: 'B Mitra' }}"
    data-english-font="{{ $englishFont ?: 'Courier New' }}"
    data-font-style="{{ $fontStyle === 'classic' ? 'classic' : 'modern' }}"
    data-dir="{{ $dir === 'ltr' ? 'ltr' : 'rtl' }}"
    rows="6"
    {{ $attributes->merge(['style' => 'width:100%;']) }}
>{{ $value }}</textarea>
