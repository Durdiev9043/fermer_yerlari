# Fermer yerlari — yer maydonlarini hisobga olish tizimi

Laravel 10 · PHP 8.1+ · MySQL 5.7+ / MariaDB 10.2+ · Leaflet + Geoman

## Imkoniyatlar

- **Rollar:** super admin, tuman rahbari, operator, xodim (`config/ruxsatlar.php` da sozlanadi)
- Har bir foydalanuvchi (super admindan tashqari) faqat **o'z tumani** ma'lumotlarini ko'radi
- **Konturlar:** kontur raqami hujjatdan oldin kiritiladi yoki Excel'dan (CSV) import qilinadi, chegarasi keyin xaritada chiziladi yoki QGIS'dan (GeoJSON) yuklanadi
- Hujjat bo'yicha va xarita bo'yicha maydon (ga) solishtiriladi, 5% dan katta farqlar belgilanadi
- Konturlar kesishsa ogohlantiriladi
- Fermer almashganda **egalik tarixi** saqlanadi
- **Jurnal:** kim, qachon, nimani o'zgartirgani
- Ro'yxatni Excel (CSV) ga yuklab olish

## O'rnatish

Bu — to'liq Laravel 10 loyihasi. Faqat `vendor` papkasi yo'q, uni Composer o'zi yuklab oladi.

### 1. MySQL bazasi
phpMyAdmin (yoki MySQL konsoli) orqali baza yarating:
```sql
CREATE DATABASE fermer_yerlari CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
`php.ini` da `extension=pdo_mysql`, `extension=fileinfo`, `extension=mbstring` yoqilgan bo'lsin (XAMPP/OpenServer'da odatda yoqilgan).

### 2. Loyihani ishga tayyorlash
Arxivni oching va papkaga kiring:
```bash
cd fermer-yerlari
composer install
php artisan key:generate
```
`.env` faylida `DB_USERNAME` va `DB_PASSWORD` ni MySQL foydalanuvchingizga moslang (XAMPP'da odatda `root` va bo'sh parol).

### 3. Jadvallar va super admin
```bash
php artisan migrate
php artisan admin:yarat
php artisan serve --host=0.0.0.0 --port=8000
```
Brauzerda: `http://127.0.0.1:8000` (ichki tarmoqdan: `http://KOMPYUTER-IP:8000`).

## Geometriya haqida
- Kontur maydoni PHP'da WGS84 ellipsoidi bo'yicha hisoblanadi (dalalar uchun xatolik 0.01% dan kam).
- Konturlarning kesishishi MySQL'ning ST_Intersects / ST_Intersection funksiyalari bilan tekshiriladi.
- Xaritada ko'rsatish uchun chegara GeoJSON ko'rinishida ham saqlanadi.

## Ishni boshlash tartibi
1. Super admin → **Tumanlar**: viloyat tumanlarini qo'shing.
2. **Foydalanuvchilar**: har bir tumanga rahbar, operator, xodim yarating (tuman rahbari o'z tumaniga operator va xodimlarni o'zi qo'sha oladi).
3. **Fermerlar**: fermer xo'jaliklarini kiriting (STIR bilan).
4. **Import → 1-usul**: kontur raqamlari ro'yxatini Excel'dan (CSV) yuklang.
5. **Xarita** yoki **Import → 2-usul (GeoJSON)**: konturlar chegarasini kiriting.

## Rollar (standart)
| Ruxsat | Super admin | Tuman rahbari | Operator | Xodim |
|---|:-:|:-:|:-:|:-:|
| Ko'rish (o'z tumani) | barcha tumanlar | ✓ | ✓ | ✓ |
| Fermer qo'shish/tahrirlash | ✓ | ✓ | ✓ | |
| Kontur qo'shish/chizish/tahrirlash | ✓ | ✓ | ✓ | |
| O'chirish | ✓ | ✓ | | |
| Import | ✓ | ✓ | ✓ | |
| Foydalanuvchilar | hammasi | o'z tumani: operator, xodim | | |
| Jurnal | ✓ | o'z tumani | | |
| Tumanlar ro'yxati | ✓ | | | |
