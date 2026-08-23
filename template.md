# Product Requirements Document (PRD)
## Sistem Informasi Kehati TWA Cani Sirenreng

| | |
|--|--|
| **Nama Sistem** | Sistem Informasi Pendataan Keanekaragaman Hayati (Kehati) TWA Cani Sirenreng |
| **Tanggal** | 23 Agustus 2026 |
| **Penyusun** | [Syamsuriani] — [Penyuluh Kehutanan Pertama] |
| **Instansi** | Balai Besar KSDA Sulsel |

---

## Ringkasan Sistem

TWA Cani Sirenreng membutuhkan sistem digital terpadu untuk mengelola **pendataan keanekaragaman hayati (kehati)** di kawasan, meliputi flora dan fauna. Sistem ini memudahkan petugas lapangan mencatat temuan jenis secara langsung dari lokasi, membantu verifikator memvalidasi keakuratan identifikasi sebelum data disahkan, dan memberikan pimpinan/admin gambaran menyeluruh atas kekayaan hayati kawasan melalui dashboard dan laporan. Target: memangkas proses pendataan dari **pencatatan manual di buku lapangan yang rawan hilang dan lambat direkap** menjadi **pendataan digital langsung dari lapangan yang terverifikasi dan tersimpan rapi dalam satu database**.

---

## Arsitektur & Teknologi

### Stack Teknologi

| Komponen | Teknologi | Versi | Keterangan |
|----------|-----------|-------|------------|
| **Bahasa** | PHP | ≥ 8.3 | Versi minimum yang didukung Laravel 13 |
| **Framework** | [Laravel](https://laravel.com/) | v13 | Full-stack PHP framework |
| **Admin Panel** | [Filament](https://filamentphp.com/) | v5 | UI framework berbasis TALL Stack (Tailwind CSS, Alpine.js, Livewire, Laravel) |
| **Database** | PostgreSQL | ≥ 16 | RDBMS utama untuk seluruh data aplikasi |
| **Frontend** | TALL Stack | — | Tailwind CSS + Alpine.js + Livewire (bawaan Filament) |

### Arsitektur Database — PostgreSQL

| Fitur PostgreSQL | Kegunaan dalam Sistem |
|------------------|-----------------------|
| **UUID** (`uuid` / `ulid`) | Primary key untuk entitas Spesies dan Temuan Lapangan yang bisa diakses lewat tautan publik/laporan |
| **JSONB** | Menyimpan ciri-ciri morfologi dan metadata klasifikasi yang jumlah atributnya bervariasi antar jenis |
| **Full-Text Search** (`tsvector`) | Pencarian cepat nama jenis, nama ilmiah, dan nama lokal |
| **Enum Types** | Status verifikasi (`draft`, `menunggu_verifikasi`, `terverifikasi`, `ditolak`) dan status perlindungan (`dilindungi`, `tidak_dilindungi`, `terancam_punah`) |
| **Partial Index** | Index untuk temuan berstatus `menunggu_verifikasi` agar antrean verifikator cepat diakses |
| **Foreign Key Constraints** | Relasi Temuan Lapangan ↔ Spesies ↔ Pengumpul ↔ Verifikator |
| **Timestamp with Time Zone** | Waktu temuan dan waktu verifikasi tercatat konsisten (WITA) |

### Struktur Panel Filament v5

| Panel | Path | Peran Pengguna | Deskripsi |
|-------|------|----------------|-----------|
| **Admin** | `/admin` | Administrator | Kelola master data spesies, kelola pengguna & hak akses, publikasi data final, laporan menyeluruh |
| **Verifikasi** | `/verifikasi` | Verifikator | Meninjau, menyetujui, atau menolak temuan lapangan yang masuk |
| **Lapangan** | `/lapangan` | Pengumpul Data Lapangan | Input temuan jenis baru dari lokasi, unggah foto, lihat riwayat input sendiri |

### Komponen Filament v5 yang Digunakan

| Komponen | Fungsi |
|----------|--------|
| **Resources** | CRUD untuk entitas utama (Spesies, Temuan Lapangan, Lokasi/Blok Kawasan, Pengguna) |
| **Relation Managers** | Mengelola relasi (contoh: daftar Temuan dalam halaman detail Spesies) |
| **Dashboard Widgets** | Stat widgets (total spesies, temuan bulan ini) dan chart widgets (tren temuan, sebaran status perlindungan) |
| **Actions & Modals** | Konfirmasi aksi (setujui/tolak temuan), form catatan alasan penolakan dalam modal |
| **Notifications** | Notifikasi in-app saat temuan baru masuk (ke verifikator) dan saat status diputuskan (ke pengumpul) |
| **Tables** | Tabel data dengan filter (status, lokasi, jenis), pencarian, dan bulk actions |
| **Forms** | Form input temuan dengan validasi, field kondisional, dan upload foto (multi-gambar) |
| **Infolists** | Halaman detail read-only profil spesies (klasifikasi, ciri-ciri, status perlindungan, galeri foto) |
| **Custom Pages** | Peta sebaran temuan (titik lokasi di kawasan), halaman cetak laporan rekap |

---

## 1. Pengguna Sistem

| Peran | Siapa | Yang Mereka Lakukan | Panel Filament |
|-------|-------|---------------------|----------------|
| **Administrator** | Staf pengelola data/TI Balai TWA | Kelola master data spesies, kelola akun pengguna, kelola data lokasi/blok kawasan, publikasi data final, akses seluruh laporan | Admin |
| **Verifikator** | Petugas fungsional/tenaga ahli kehati (misal PEH — Pengendali Ekosistem Hutan) | Meninjau tiap temuan yang dikirim pengumpul lapangan, mencocokkan dengan data referensi jenis, menyetujui atau menolak (dengan catatan alasan) | Verifikasi |
| **Pengumpul Data Lapangan** | Petugas lapangan/penjaga kawasan/surveyor | Mencatat temuan jenis flora/fauna langsung dari lokasi: nama jenis, foto, ciri-ciri yang teramati, dan titik lokasi | Lapangan |

---

## 2. Layanan yang Dikelola Sistem

---

### Layanan 1 — Pendataan Temuan Kehati Lapangan

**Deskripsi:** Proses pencatatan temuan jenis flora atau fauna oleh petugas lapangan secara langsung di kawasan TWA Cani Sirenreng, lengkap dengan foto dan lokasi temuan.

**Alur:**
1. Pengumpul data memilih jenis kehati yang ditemukan (dari daftar spesies yang sudah ada) atau mengajukan jenis baru bila belum tercatat
2. Pengumpul data mengisi form temuan: lokasi/titik koordinat, tanggal & waktu, kondisi (individu tunggal/kelompok), foto lapangan, catatan pengamatan
3. Sistem menyimpan temuan berstatus `menunggu_verifikasi`
4. Verifikator menerima notifikasi temuan baru untuk ditinjau
5. Jika disetujui, status berubah menjadi `terverifikasi` dan data masuk sebagai data resmi
6. Jika ditolak, pengumpul menerima notifikasi beserta catatan alasan penolakan untuk diperbaiki

**Data yang dicatat:** jenis kehati · nama pengumpul · titik koordinat (lat/long) · blok kawasan · tanggal & waktu temuan · foto lapangan (minimal 1) · kondisi/jumlah individu · catatan pengamatan · status verifikasi

**Aturan bisnis:**
- Setiap temuan **wajib menyertakan minimal 1 foto** sebelum bisa disimpan
- Titik koordinat **wajib berada dalam batas kawasan TWA Cani Sirenreng** — di luar batas akan ditandai untuk ditinjau ulang
- Temuan yang **ditolak dapat diedit dan dikirim ulang** oleh pengumpul yang sama

---

### Layanan 2 — Verifikasi & Validasi Data Temuan

**Deskripsi:** Proses peninjauan oleh verifikator untuk memastikan identifikasi jenis pada tiap temuan lapangan sudah benar sebelum data dianggap sah dan digunakan untuk laporan resmi.

**Alur:**
1. Verifikator membuka daftar temuan berstatus `menunggu_verifikasi`
2. Verifikator meninjau foto, ciri-ciri yang dilaporkan, dan lokasi temuan
3. Verifikator mencocokkan dengan data referensi jenis di master data spesies
4. Verifikator memutuskan: setujui (`terverifikasi`) atau tolak (`ditolak`) disertai catatan
5. Sistem mengirim notifikasi hasil keputusan ke pengumpul data terkait

**Data yang dicatat:** nama verifikator · tanggal verifikasi · keputusan (setuju/tolak) · catatan/alasan verifikasi

**Aturan bisnis:**
- Temuan hanya bisa diverifikasi oleh akun berperan **Verifikator**, tidak oleh pengumpul yang menginput sendiri
- Temuan yang ditolak **wajib disertai catatan alasan**, tidak boleh kosong
- Temuan yang sudah `terverifikasi` **tidak bisa diedit langsung oleh pengumpul** — perubahan harus melalui pengajuan baru

---

### Layanan 3 — Manajemen Master Data Spesies

**Deskripsi:** Pengelolaan data referensi jenis flora dan fauna oleh Administrator — menjadi acuan identifikasi untuk temuan lapangan dan sumber data profil tiap jenis (klasifikasi, ciri-ciri, status perlindungan).

**Alur:**
1. Administrator menambahkan jenis baru ke master data (bisa juga berasal dari usulan jenis baru saat proses pendataan lapangan)
2. Administrator mengisi data taksonomi lengkap: nama lokal, nama ilmiah, famili, klasifikasi, ciri-ciri morfologi, status perlindungan
3. Administrator mengunggah foto referensi jenis
4. Data spesies dipublikasikan dan menjadi acuan untuk Layanan 1 (Pendataan Temuan)

**Data yang dicatat:** nama lokal · nama ilmiah · famili/klasifikasi taksonomi · ciri-ciri morfologi · status perlindungan (dilindungi/tidak dilindungi/terancam punah, mengacu IUCN Red List & Permen LHK) · foto referensi · deskripsi habitat

**Aturan bisnis:**
- Nama ilmiah **harus unik**, tidak boleh ada duplikat jenis yang sama
- Status perlindungan **wajib diisi** karena menjadi dasar prioritas konservasi dan laporan
- Jenis yang sudah punya temuan terverifikasi **tidak bisa dihapus**, hanya bisa dinonaktifkan (arsip)

---

## 3. Laporan & Dashboard yang Dibutuhkan

### Dashboard Utama (tampil saat login)

| Informasi | Keterangan |
|-----------|------------|
| Total jenis terdata | Jumlah spesies flora & fauna dalam master data, dipecah per kategori |
| Temuan menunggu verifikasi | Jumlah temuan lapangan yang masih berstatus `menunggu_verifikasi` |
| Temuan bulan ini | Jumlah temuan baru yang masuk 30 hari terakhir |
| Sebaran status perlindungan | Grafik proporsi jenis dilindungi vs tidak dilindungi vs terancam punah |
| Peta sebaran temuan | Titik-titik lokasi temuan terverifikasi pada peta kawasan |

### Laporan Berkala

| Laporan | Frekuensi | Isi | Format |
|---------|-----------|-----|--------|
| Rekap Temuan Kehati | Bulanan | Jumlah temuan per jenis, per blok kawasan, per status verifikasi | Excel & PDF |
| Laporan Status Konservasi | Triwulanan | Daftar jenis dilindungi/terancam punah beserta jumlah temuan terverifikasi | PDF |
| Kinerja Pendataan Lapangan | Bulanan | Jumlah temuan per pengumpul data, rasio disetujui vs ditolak | Excel |

---

> **Catatan untuk AI Coding Assistant:**
>
> **Stack & Arsitektur:**
> - Framework: **Laravel 13** dengan **Filament v5** (TALL Stack)
> - Database: **PostgreSQL ≥ 16** — gunakan migration Laravel dengan driver `pgsql`
> - Gunakan **UUID/ULID** sebagai primary key untuk entitas Spesies dan Temuan Lapangan
> - Gunakan fitur **JSONB** PostgreSQL untuk ciri-ciri morfologi (atribut bervariasi antar jenis) via Laravel `$casts`
> - Gunakan **Enum type** PostgreSQL untuk kolom status verifikasi dan status perlindungan (atau string enum yang dicasting di Model)
>
> **Mapping PRD → Kode:**
> - Setiap **layanan** di Bagian 2 → 1 modul Filament Resource + set tabel database (migration PostgreSQL)
> - Setiap **alur** → urutan status pada kolom `status` (enum) di tabel `temuan_lapangan`
> - Setiap **data yang dicatat** → kolom-kolom pada migration + `$fillable` di Eloquent Model
> - Setiap **aturan bisnis** → validasi di Form schema Filament + business logic di Model/Action class
> - Setiap **peran pengguna** → Panel Filament terpisah dengan middleware auth + policy authorization
> - Bagian 3 → `StatsOverviewWidget`, `ChartWidget` di dashboard Filament + fitur ekspor PDF/Excel
>
> **Referensi:**
> - Dokumentasi Filament v5: https://filamentphp.com/docs
> - Dokumentasi Laravel: https://laravel.com/docs
> - Dokumentasi PostgreSQL: https://www.postgresql.org/docs/

---
