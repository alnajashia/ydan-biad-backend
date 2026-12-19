# دليل النشر الكامل على CranL + Cloudflare R2 (رفع مباشر للصور)

## 1. إعداد CranL (باك إند + PostgreSQL + Redis في نفس المنطقة)
1. أنشئ مشروعاً جديداً على **CranL** واختر منطقة **الشرق الأوسط (Middle East)**.
2. أنشئ قاعدة بيانات **PostgreSQL** مُدارة + قاعدة **Redis** مُدارة داخل نفس المشروع والمنطقة.
3. اربط مستودع GitHub (`alnajashia/ydanbiad`) — سيتعرّف CranL على ملف `Dockerfile` تلقائياً (Nginx + PHP 8.4-FPM + OPcache + JIT + Redis + PostgreSQL).
4. أضف متغيرات البيئة التالية في إعدادات التطبيق على CranL:
   - `APP_NAME="يد بيد"`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` (ولّده عبر `php artisan key:generate --show`)
   - `DB_CONNECTION=pgsql`
   - `DATABASE_URL=` (رابط PostgreSQL من CranL)
   - `CACHE_STORE=redis` و`SESSION_DRIVER=redis` و`REDIS_URL=` (رابط Redis من CranL)
   - `QUEUE_CONNECTION=sync`
   - `TRUSTED_PROXIES=*`
   - `CORS_ALLOWED_ORIGINS=https://ydanbiad.vercel.app`
   - `UPLOADS_DISK=r2`
   - `R2_ACCESS_KEY_ID=`، `R2_SECRET_ACCESS_KEY=`، `R2_REGION=auto`، `R2_BUCKET=ydan-uploads`، `R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com`، `R2_USE_PATH_STYLE_ENDPOINT=true`
   - `ADMIN_PHONE=` و`ADMIN_PASSWORD=` (لأول تشغيل فقط)

## 2. إعداد Cloudflare R2 (حاوية خاصة + CORS للرفع المباشر)
1. من لوحة Cloudflare → **R2 Object Storage** → أنشئ Bucket خاص باسم `ydan-uploads` (**بدون Public Access** لأن صور الهويات حساسة).
2. من **Manage R2 API Tokens** → أنشئ Token بصلاحية **Object Read & Write** على `ydan-uploads` فقط، وانسخ `Access Key ID` و`Secret Access Key` و`Endpoint`.
3. من إعدادات الـ Bucket → **CORS Policy** → أضف السياسة التالية ليتمكن تطبيق الويب (Vercel) من الرفع المباشر إلى R2:

```json
[
  {
    "AllowedOrigins": [
      "https://ydanbiad.vercel.app",
      "http://localhost:3000",
      "http://localhost:5173"
    ],
    "AllowedMethods": ["PUT", "GET", "HEAD"],
    "AllowedHeaders": ["Content-Type", "Content-Length"],
    "ExposeHeaders": ["ETag"],
    "MaxAgeSeconds": 3600
  }
]
```

## 3. كيف يعمل الرفع المباشر من Flutter أو الويب إلى Cloudflare R2؟
لا تمر أي بايتات صورة عبر الباك إند إطلاقاً:

1. **اطلب رابط رفع مؤقت (Presigned PUT URL):**
   - قبل التسجيل: `POST /api/uploads/presign-registration`
     ```json
     {
       "phone": "771234567",
       "phone_verification_token": "<token-from-phone-verify>",
       "content_type": "image/jpeg",
       "file_size": 345120
     }
     ```
   - بعد تسجيل الدخول (للإدارة/الموظفين): `POST /api/uploads/presign`
     ```json
     {
       "content_type": "image/jpeg",
       "file_size": 345120
     }
     ```
   - الرد (في أقل من 1ms):
     ```json
     {
       "direct_upload": true,
       "upload_url": "https://<account>.r2.cloudflarestorage.com/...",
       "method": "PUT",
       "headers": { "Content-Type": "image/jpeg" },
       "path": "identity/2026/12/550e8400-e29b-41d4-a716-446655440000.jpg",
       "expires_in_seconds": 600
     }
     ```
2. **ارفع الصورة مباشرة إلى Cloudflare R2:**
   أرسل طلب `HTTP PUT` إلى `upload_url` مع ترويسة `Content-Type: image/jpeg` ومحتوى بايتات الصورة فقط.
3. **أرسل المسار فقط إلى الباك إند:**
   في `POST /api/register` (أو `/api/users` أو `/api/branch-manager/employees`) أرسل JSON عادي:
   ```json
   {
     "identity_front_image": "identity/2026/12/550e8400-e29b-41d4-a716-446655440000.jpg",
     "identity_back_image": "identity/2026/12/661f9511-f30c-52e5-b827-557766551111.jpg"
   }
   ```
   *(ملاحظة: الباك إند ما زال يدعم أيضاً رفع الملفات بالطريقة القديمة `multipart/form-data` للتوافق مع الاختبارات والإصدارات السابقة).*

## 4. أوامر تنظيف Git ورفع النسخة النهائية
```bash
git rm -r --cached vendor
git rm --cached render.yaml
git add .
git commit -m "feat: CranL + PostgreSQL + Redis + direct Cloudflare R2 presigned uploads"
git push
```
