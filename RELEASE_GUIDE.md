# Panduan Rilis Produk (Release Guide) — LT POS v1.0

Dokumen ini menjelaskan tata cara melakukan pengemasan (*packaging*) dan distribusi aplikasi LT POS untuk dijalankan pada perangkat Desktop Windows maupun Mobile Android.

---

## 1. Distribusi Desktop Windows (Portabel)

LT POS dirancang agar sangat ringan dan portabel. Aplikasi ini dapat dijalankan pada komputer spesifikasi rendah tanpa perlu menginstal Apache/Nginx (*offline-first*).

### Cara Distribusi ke Pengguna Akhir:
1. Salin (*copy*) seluruh folder proyek `lt-pos` (termasuk folder `vendor`, `database`, `config`, dll) ke media penyimpanan (Flashdisk atau berkas ZIP).
2. Pastikan komputer target telah memiliki **PHP 8.0 ke atas** terpasang dan terdaftar di variabel PATH sistem (Laragon PHP otomatis mendaftarkan ini).
3. Pengguna cukup membuka folder aplikasi dan melakukan klik ganda (*double-click*) pada berkas:
   * **[launcher.bat](file:///c:/laragon/www/lt-pos/launcher.bat)**
4. Berkas launcher akan secara otomatis:
   * Menghidupkan server lokal PHP di port 8000.
   * Membuka aplikasi LT POS di browser web bawaan.
   * Menjaga server tetap menyala selama jendela launcher aktif.
   * Mematikan server secara bersih ketika tombol apa saja ditekan di launcher.

> [!TIP]
> Agar pengguna tidak perlu menginstal PHP secara terpisah, Anda dapat menyalin folder biner `php/` (runtime) dari Laragon langsung ke dalam folder aplikasi, lalu mengedit baris perintah di `launcher.bat` untuk merujuk ke path lokal: `.\php\php.exe -S 127.0.0.1:8000`.

---

## 2. Pengemasan Mobile Android (APK)

Penyusunan aplikasi mobile menggunakan **Capacitor** untuk membungkus kode frontend (HTML5/CSS/JS) ke dalam WebView Native Android.

### Prasyarat System Build:
* NodeJS & NPM terpasang pada komputer Anda.
* Android Studio terpasang untuk kompilasi biner APK.

### Langkah-langkah Pembuatan APK:

1. **Instalasi Dependensi Node**:
   Buka terminal di root proyek dan jalankan perintah:
   ```bash
   npm install
   ```

2. **Inisialisasi Proyek Capacitor**:
   Inisialisasi konfigurasi awal untuk platform Android (konfigurasi dasar telah disediakan di [capacitor.config.json](file:///c:/laragon/www/lt-pos/capacitor.config.json)):
   ```bash
   npx cap add android
   ```

3. **Sinkronisasi Aset**:
   Salin aset antarmuka dan logika POS ke dalam folder platform native:
   ```bash
   npx cap sync
   ```

4. **Buka Project di Android Studio**:
   Buka folder platform android yang dihasilkan menggunakan Android Studio untuk kompilasi:
   ```bash
   npx cap open android
   ```

5. **Kompilasi Biner APK**:
   * Di dalam Android Studio, tunggu Gradle melakukan sinkronisasi proyek hingga selesai.
   * Pilih menu **Build** > **Build Bundle(s) / APK(s)** > **Build APK(s)**.
   * Setelah proses selesai, file APK siap diinstal pada perangkat Android kasir (lokasi output: `android/app/build/outputs/apk/debug/app-debug.apk`).

> [!NOTE]
> Karena database SQLite berjalan offline, WebView Capacitor secara otomatis memanfaatkannya melalui WebSQL/IndexedDB lokal di sisi client, atau Anda dapat merujuk koneksi sinkronisasi API ke local server IP komputer utama jika tablet/HP Android terhubung dalam satu jaringan Wi-Fi lokal dengan server PC Windows.
