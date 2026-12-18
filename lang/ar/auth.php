<?php

return [
    // One generic message for wrong phone OR wrong password — never
    // reveal which one failed (anti-enumeration).
    'invalid_credentials' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
    'account_suspended' => 'حسابك موقوف. تواصل مع الإدارة.',
    'account_pending_activation' => 'حسابك بانتظار تأكيد مدير النظام. سنعلمك برسالة عند تأكيده، ثم يمكنك تسجيل الدخول.',
    'account_not_active' => 'هذا الحساب غير مفعّل.',
    'phone_required' => 'رقم الهاتف مطلوب.',
    'password_required' => 'كلمة المرور مطلوبة.',
    'phone_already_registered' => 'هذا الرقم مسجّل مسبقاً. سجّل الدخول بدلاً من إنشاء حساب جديد.',
    'phone_code_resend_too_soon' => 'انتظر قليلاً قبل طلب رمز جديد.',
    'phone_code_sent' => 'تم حفظ رمز التحقق، وسيصلك برسالة نصية.',
];
