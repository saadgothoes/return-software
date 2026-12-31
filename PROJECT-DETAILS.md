# Stock & Returns: Project aur Hosting Details

## 1. App kya karti hai

Daraz, DigiDukaan aur Markaz ke parcels ka stock, dispatch aur return sambhalti hai. Ye website hai jo phone pe app ki tarah install bhi hoti hai (PWA).

| Feature | Kaam |
| --- | --- |
| Products | Product add aur edit karna, stock add karna, har product ki detail |
| Dispatch | Product, quantity aur courier chun ke save karna. Stock minus hota hai |
| Return Scan | QR scan ya ID type karna, product aur courier chunna. Good parcel stock mein wapis aata hai |
| Return List | Monthly calendar, returned IDs, courier filter |
| Damage List | Kharab wapis aaye parcels |
| Compare | Courier ki sheet upload karke dekhna ke kaunse parcel wapis nahi aaye |
| Dashboard | Aaj aur is mahine ki ginti, low stock alert |
| Users (admin) | Login banana, password reset, user remove karna |
| Export | Lists ko CSV mein download karna |

Har user ka data (products, stock, scans) alag hota hai.

## 2. Technology

| Cheez | Istemal |
| --- | --- |
| Backend | PHP, Laravel 13 |
| Frontend | Blade templates, HTML, Tailwind CSS 4, JavaScript |
| Build tool | Vite 8 (Node.js) |
| Camera scanner | `qr-scanner` library (sirf QR code, barcode nahi) |
| Database | SQLite (abhi). Live ke liye MySQL bhi chun sakte hain |
| Mobile app | PWA (manifest aur service worker) |
| Tests | PHPUnit |

**Laravel kyun theek hai:** login, security, database aur validation pehle se bane hote hain, hosting aasani se milti hai, aur Pakistan mein developers bhi mil jate hain. Is size ki app ke liye alag React ya mobile app ki zaroorat nahi.

## 3. Server ki zarooriyat

- **PHP 8.4.1 ya us se naya** (development 8.5 pe hui hai)
- PHP extensions: `mbstring`, `dom`, `libxml`, `simplexml`, `zip`, `openssl`, `pdo`, `pdo_sqlite` (ya `pdo_mysql`), `fileinfo`, `ctype`, `tokenizer`, `session`
- Composer 2
- Node.js 22 (sirf build ke liye)
- **HTTPS lazmi.** Iske baghair phone ka camera aur app install kaam nahi karte
- Domain ka document root `public/` folder hona chahiye, project ka root nahi
- Upload limit: `upload_max_filesize = 12M`, `post_max_size = 13M` (Compare ki sheet ke liye)
- Cron job aur queue worker ki zaroorat **nahi**

## 4. Hosting kahan karein

| Option | Kab behtar | Dhyan dein |
| --- | --- | --- |
| Shared hosting (cPanel wagera) | Choti team, kam kharcha | PHP 8.4+, SSH access aur `public/` document root pehle confirm karein |
| VPS (Ubuntu + Nginx + PHP-FPM) | Poora control chahiye | Server ki security aur updates khud karni parti hain |
| Laravel Cloud | Sab se aasan deploy | SQLite na rakhein, wahan managed database lein |

**Database:** ek hi server aur chand users ke liye SQLite kaafi hai. Zyada users ya ek se zyada servers hon to MySQL lein. App abhi sirf SQLite pe test hui hai, is liye MySQL pe jane se pehle ek dafa poori check karein.

## 5. Live karne ke steps

Git se deploy karna ho to pehle saari tabdeeliyan commit karein. `public/build` git mein nahi jata, is liye server pe ya apne computer pe build karna parta hai.

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env            # sirf pehli dafa
php artisan key:generate        # sirf pehli dafa
touch database/database.sqlite  # sirf SQLite aur pehli dafa
npm ci && npm run build
php artisan migrate --force
php artisan owner:set           # pehla admin login, sirf pehli dafa
php artisan optimize
```

Server pe Node.js na ho to apne computer pe `npm run build` chala ke `public/build` folder upload kar dein.

`storage/` aur `bootstrap/cache/` web server ke liye writable hon. SQLite ho to `database/` folder bhi writable ho.

### `.env` ki zaroori settings

```ini
APP_NAME="Stock & Returns"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://aapka-domain.com
APP_TIMEZONE=Asia/Karachi
LOG_LEVEL=error
SESSION_SECURE_COOKIE=true

DB_CONNECTION=sqlite
# MySQL ke liye:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=
# DB_USERNAME=
# DB_PASSWORD=
```

- `APP_DEBUG=false` zaroor rakhein, warna error page pe andar ki maloomat dikhti hai.
- `APP_KEY` aur `.env` kisi ko na dein aur git mein na dalein.
- Email setup ki zaroorat nahi. Password bhoolne pe recovery code ya admin reset kaam aata hai.

### Update karte waqt

```bash
# pehle database ka backup lein
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```

## 6. Purana data live pe le jana

SQLite ho to `database/database.sqlite` file server pe copy kar dein, phir `php artisan migrate --force` chalayein. Is surat mein `owner:set` ki zaroorat nahi, aap ka purana login chalega. File ko `public/` folder mein kabhi na rakhein.

## 7. Backup

- Roz database ka backup lein (SQLite: `database/database.sqlite`, MySQL: `mysqldump`).
- `.env` file ki ek mehfooz copy rakhein.
- Backup server se bahar bhi rakhein.

## 8. Live hone ke baad check

- [ ] Site `https` pe khulti hai
- [ ] Login hota hai, aur My Account se recovery code le liya hai
- [ ] Product add, stock add aur dispatch sahi chalte hain
- [ ] Phone pe camera se return scan hota hai
- [ ] Phone pe app install hoti hai
- [ ] Compare mein asli courier sheet upload hoti hai

## 9. Aam masle

| Masla | Hal |
| --- | --- |
| Error 500 | `storage/logs/laravel.log` dekhein aur folder permissions check karein |
| Design ya CSS nahi aa raha | `npm run build` chalayein, `public/build` mojood ho |
| Camera nahi khulta | Site `https` pe honi chahiye, camera permission allow karein |
| Links `http` ban rahe hain (proxy ke peeche) | Laravel mein trusted proxies set karein |
| Sheet upload fail hoti hai | PHP upload limit barhayein |
| `.env` badalne ka asar nahi | `php artisan optimize` dobara chalayein |
