/**
 * Ambil CSRF token untuk request ke endpoint di group `api`.
 *
 * Sanctum (statefulApi) memvalidasi CSRF dengan membaca cookie XSRF-TOKEN,
 * bukan tag <meta name="csrf-token"> yang hanya berlaku untuk group `web`.
 * Nilai cookie tersebut dibungkus URL-encode, jadi harus di-decode dulu -
 * inilah yang dilakukan axios lewat xsrfCookieName/xsrfHeaderName di app.tsx.
 *
 * Dipakai oleh setiap fetch() yang menulis ke /api/*, karena fetch() biasa
 * tidak mengirim header token secara otomatis.
 */
export function csrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}
