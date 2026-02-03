# API Forwarder (Proxy Server)

Aplikasi Laravel yang berfungsi sebagai proxy/forwarder untuk menjembatani koneksi antara dua server.

## Arsitektur

```
Server A  →  Server C (Forwarder)  →  Server B
         ←                         ←
```

Server C menerima request dari Server A, meneruskannya ke Server B, lalu mengembalikan response dari Server B ke Server A.

## Persyaratan

- PHP >= 8.2
- Composer
- Laravel 12.x

## Instalasi

1. Clone repository dan install dependencies:

```bash
composer install
```

2. Copy file environment:

```bash
cp .env.example .env
```

3. Generate application key:

```bash
php artisan key:generate
```

4. Konfigurasi target server di file `.env`:

```env
FORWARDER_TARGET_URL=https://api.server-b.com
FORWARDER_TIMEOUT=30
FORWARDER_CONNECT_TIMEOUT=10
FORWARDER_RETRY_TIMES=3
FORWARDER_RETRY_DELAY=100
FORWARDER_LOGGING=true
```

5. Jalankan server:

```bash
php artisan serve
```

## Penggunaan

### Endpoint Utama

**Forward Request:**
```
ANY /api/forward/{path}
```

Semua request ke endpoint ini akan diteruskan ke target server dengan path yang sama.

### Contoh Penggunaan dari Server A

```php
// Contoh menggunakan Guzzle atau Laravel HTTP Client dari Server A

use Illuminate\Support\Facades\Http;

// Jika ingin request ke: https://api.server-b.com/users/123
// Kirim ke forwarder: https://server-c.com/api/forward/users/123

$response = Http::withHeaders([
    'Authorization' => 'Bearer your-token',
    'Content-Type' => 'application/json',
])->get('https://server-c.com/api/forward/users/123');

// POST request
$response = Http::withHeaders([
    'Authorization' => 'Bearer your-token',
    'Content-Type' => 'application/json',
])->post('https://server-c.com/api/forward/users', [
    'name' => 'John Doe',
    'email' => 'john@example.com',
]);
```

### Health Check

```
GET /api/health
```

Response:
```json
{
    "status": "ok",
    "forwarder": "healthy",
    "target": {
        "url": "api.server-b.com",
        "configured": true,
        "reachable": true,
        "error": null
    },
    "timestamp": "2026-02-03T10:30:00+00:00"
}
```

## Fitur

- ✅ **Forward Semua HTTP Method**: GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS
- ✅ **Forward Headers**: Meneruskan semua header yang relevan ke target server
- ✅ **X-Forwarded Headers**: Menambahkan header X-Forwarded-For, X-Forwarded-Host, dll.
- ✅ **Query String**: Mendukung forwarding query parameters
- ✅ **Request Body**: Meneruskan body request (JSON, form-data, dll.)
- ✅ **Retry Logic**: Otomatis retry jika request gagal
- ✅ **Timeout Configuration**: Konfigurasi timeout yang fleksibel
- ✅ **Error Handling**: Penanganan error yang komprehensif
- ✅ **Logging**: Logging request dan response untuk debugging

## Konfigurasi

| Variable | Default | Deskripsi |
|----------|---------|-----------|
| `FORWARDER_TARGET_URL` | - | URL target server (wajib) |
| `FORWARDER_TIMEOUT` | 30 | Timeout request dalam detik |
| `FORWARDER_CONNECT_TIMEOUT` | 10 | Timeout koneksi dalam detik |
| `FORWARDER_RETRY_TIMES` | 3 | Jumlah retry jika gagal |
| `FORWARDER_RETRY_DELAY` | 100 | Delay antar retry (ms) |
| `FORWARDER_LOGGING` | true | Aktifkan logging |

## Keamanan

Untuk produksi, pertimbangkan untuk menambahkan:

1. **Rate Limiting**: Batasi jumlah request per IP
2. **IP Whitelist**: Hanya izinkan request dari Server A
3. **Authentication**: Tambahkan API key atau token authentication

### Contoh Middleware IP Whitelist

Buat middleware di `app/Http/Middleware/WhitelistIpMiddleware.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WhitelistIpMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $allowedIps = explode(',', env('ALLOWED_IPS', ''));
        
        if (!in_array($request->ip(), $allowedIps)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        return $next($request);
    }
}
```

## Troubleshooting

### Request Timeout
Jika sering timeout, tingkatkan nilai `FORWARDER_TIMEOUT` di `.env`.

### Connection Failed
Pastikan Server C bisa mengakses Server B:
```bash
curl -I https://api.server-b.com
```

### Debug Mode
Set `APP_DEBUG=true` di `.env` untuk melihat detail error.

## License

MIT License
