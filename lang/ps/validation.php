<?php

// Short Pashto messages for the rules Atlas uses; anything else falls back to English.
return [
    'required' => ':attribute اړین دی.',
    'email' => ':attribute باید سم ایمیل وي.',
    'unique' => 'دا :attribute مخکې کارول شوی.',
    'exists' => 'ټاکل شوی :attribute سم نه دی.',
    'integer' => ':attribute باید عدد وي.',
    'numeric' => ':attribute باید عدد وي.',
    'date' => ':attribute سمه نېټه نه ده.',
    'before_or_equal' => ':attribute باید تر :date پورې وي.',
    'different' => ':attribute او :other باید بېل وي.',
    'confirmed' => 'د :attribute تکرار سره سمون نه خوري.',
    'in' => 'ټاکل شوی :attribute سم نه دی.',
    'size' => ['string' => ':attribute باید :size توري وي.'],
    'min' => ['string' => ':attribute باید لږ تر لږه :min توري وي.', 'numeric' => ':attribute باید لږ تر لږه :min وي.'],
    'max' => ['string' => ':attribute باید له :max تورو زیات نه وي.', 'numeric' => ':attribute باید له :max زیات نه وي.'],
    'alpha' => ':attribute باید یوازې توري ولري.',
    'attributes' => [
        'name' => 'نوم', 'email' => 'ایمیل', 'password' => 'پټنوم', 'phone' => 'تلیفون', 'number' => 'نمبر',
        'code' => 'کوډ', 'date' => 'نېټه', 'currencyId' => 'اسعار', 'role' => 'رول', 'type' => 'ډول', 'rate' => 'نرخ',
        'name_en' => 'انګلیسي نوم', 'newRole' => 'د رول نوم', 'company_name' => 'د شرکت نوم',
    ],
];
