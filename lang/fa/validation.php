<?php

// Short Dari messages for the rules Atlas uses; anything else falls back to English.
return [
    'required' => ':attribute الزامی است.',
    'email' => ':attribute باید ایمیل معتبر باشد.',
    'unique' => 'این :attribute قبلاً استفاده شده.',
    'exists' => ':attribute انتخاب‌شده معتبر نیست.',
    'integer' => ':attribute باید عدد باشد.',
    'numeric' => ':attribute باید عدد باشد.',
    'date' => ':attribute تاریخ معتبر نیست.',
    'before_or_equal' => ':attribute باید تا :date باشد.',
    'different' => ':attribute و :other باید متفاوت باشند.',
    'confirmed' => 'تکرار :attribute مطابقت ندارد.',
    'in' => ':attribute انتخاب‌شده معتبر نیست.',
    'size' => ['string' => ':attribute باید :size حرف باشد.'],
    'min' => ['string' => ':attribute باید حداقل :min حرف باشد.', 'numeric' => ':attribute باید حداقل :min باشد.'],
    'max' => ['string' => ':attribute نباید بیشتر از :max حرف باشد.', 'numeric' => ':attribute نباید بیشتر از :max باشد.'],
    'alpha' => ':attribute فقط باید حروف داشته باشد.',
    'attributes' => [
        'name' => 'نام', 'email' => 'ایمیل', 'password' => 'رمز', 'phone' => 'تلفن', 'number' => 'نمبر',
        'code' => 'کود', 'date' => 'تاریخ', 'currencyId' => 'ارز', 'role' => 'نقش', 'type' => 'نوع', 'rate' => 'نرخ',
        'name_en' => 'نام انگلیسی', 'newRole' => 'نام نقش', 'company_name' => 'نام شرکت',
    ],
];
