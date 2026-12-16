# AFD Store — فروشگاه فایل‌های دانلودی (ساخته شده توسط تیم afdownloader، بدست Arman Farsi)

بدون دیتابیس. سفارش داخل `ResNum` امضاشده (HMAC-SHA256) نگهداری می‌شود و پرداخت را خود بانک سامان تأیید می‌کند.

## ساختار
- `public/` — ریشه وب‌سایت (webroot): `index.html` (ویترین)، `product.html` (صفحه محصول)، `style.css`، `app.js`، `product.js` — بدون اسکریپت/استایل inline؛ CSP فقط `'self'` را اجازه می‌دهد.
- `public/api/` — بک‌اند PHP ۸+ (باید هم‌دامنه با سایت باشد):
  - `catalog.php` فهرست محصولات فعال · `pay.php` دریافت توکن · `callback.php` تأیید پرداخت + ایمیل رسید · `download.php` لینک امضاشده ۲۴ ساعته · `admin.php` پنل مدیریت

## راه‌اندازی
1. هاست PHP 8+ با cURL، `mail()`/SMTP و HTTPS؛ webroot را روی `public/` بگذارید (GitHub Pages فقط HTML ایستا است و PHP اجرا نمی‌کند).
2. `.env.example` را به `afd.env` کپی و پر کنید، **بیرون از مخزن و webroot**، `chmod 600` (یا `AFD_ENV_FILE`).
3. دو پوشه بیرون از webroot بسازید: `DOWNLOAD_DIR` (فایل‌های `p1.zip`..`p9.zip`) و `DATA_DIR` (قابل‌نوشتن برای وب‌سرور؛ `products.json` و شمارنده تلاش ورود اینجا ساخته می‌شود).
4. از سامان ترمینال بگیرید و IP سرور را ثبت کنید.
5. رمز مدیر: `php -r 'echo password_hash("رمز-قوی", PASSWORD_ARGON2ID);'` و خروجی را در `ADMIN_HASH` بگذارید؛ پنل: `https://YOUR-DOMAIN.ir/api/admin.php` (با `ADMIN_IPS` محدودش کنید).
6. ایمیل رسید: برای رسیدن به inbox، SPF/DKIM/DMARC دامنه را تنظیم کنید یا `mail()` را با SMTP معتبر جایگزین کنید.
7. هدرهای سرور: HTTPS+HSTS، `frame-ancestors 'none'`، و محدودیت نرخ (Nginx `limit_req` یا Cloudflare) روی `/api/pay.php`.

## پنل مدیریت (بدون دیتابیس)
محصولات در `DATA_DIR/products.json` نگهداری می‌شوند. ورود با Argon2id، نشست `__Host-` با `HttpOnly/Secure/SameSite=Strict`، توکن CSRF، بی‌فعالیتی ۳۰ دقیقه‌ای، قفل ۵ تلاش در ۱۵ دقیقه. آپلود فایل از طریق پنل عمداً وجود ندارد (سطح حمله کمتر)؛ فایل‌ها را با SFTP بگذارید. اگر قیمتی را دقیقاً بین «شروع پرداخت» و «بازگشت از بانک» (حداکثر ۲ ساعت) تغییر دهید، آن تراکنش با عدم تطبیق مبلغ رد و خودکار برگشت می‌خورد.

## ایمیل رسید
ایمیل خریدار فقط در یک کوکی امضاشده و کوتاه‌مدت (۲ ساعت) تا بازگشت از بانک می‌ماند و ذخیره نمی‌شود؛ رسید شامل کد پیگیری و لینک‌های دانلود ۲۴ ساعته است.

## امنیت GitHub
هرگز `afd.env`، `SECRET`، شماره ترمینال یا فایل‌های فروشی را commit نکنید (در `.gitignore` هست). Secret scanning و 2FA را فعال کنید.

## اسکن امنیتی خودکار
`.github/workflows/security.yml` روی هر push، pull request و هر هفته اجرا می‌شود: gitleaks (راز و کلید)، Semgrep (PHP/JS/OWASP)، بررسی syntax پی‌اچ‌پی و جلوگیری از commit شدن `.env`/کلید/zip. Dependabot نسخه Actionها را به‌روز نگه می‌دارد.
پیشنهاد: در Settings → Branches برای `main` اجرای موفق این Jobها را الزامی کنید و Secret scanning + Push protection را فعال کنید.
