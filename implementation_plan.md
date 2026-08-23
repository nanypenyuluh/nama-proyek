# Rencana Aksi — Migration Classes Sistem Kehati TWA Cani Sirenreng

Rencana implementasi seluruh migration class yang dibutuhkan untuk mendukung PRD [template.md](file:///c:/laragon/www/nama-proyek/template.md), mencakup modifikasi tabel `users`, serta pembuatan tabel-tabel baru untuk species, field findings, zone blocks, dan media/foto.

> [!NOTE]
> Seluruh penamaan tabel dan kolom menggunakan **bahasa Inggris** sesuai konvensi Laravel, sementara nilai enum dan label UI tetap bisa ditampilkan dalam Bahasa Indonesia di layer presentasi (Filament Resource).

---

## Kondisi Saat Ini

Migration yang sudah ada di [database/migrations](file:///c:/laragon/www/nama-proyek/database/migrations):

| File | Tabel |
|------|-------|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` |

Tabel `users` saat ini menggunakan auto-increment `id()` dan belum memiliki kolom `role` — perlu ditambahkan untuk sistem multi-peran (Administrator, Verifikator, Pengumpul Data Lapangan).

---

## User Review Required

> [!IMPORTANT]
> **Primary Key Strategy**: Seluruh tabel menggunakan **integer auto-increment** (`$table->id()`) sebagai primary key, termasuk `species` dan `field_findings`. Ini dipilih agar lebih sederhana dan ramah pemula.

> [!IMPORTANT]
> **Enum Implementation**: Rencana ini menggunakan **string enum** yang di-cast di level Model (bukan native PostgreSQL enum type), agar lebih fleksibel saat ada penambahan nilai enum di kemudian hari tanpa perlu migration ALTER TYPE. Kolom tetap menggunakan `$table->string()` dengan validasi di Model.

> [!WARNING]
> **Modifikasi tabel `users`**: Migration baru akan menambahkan kolom `role` dan `employee_id` ke tabel `users` yang sudah ada. Ini menggunakan migration terpisah (`alter`), bukan mengubah file migration bawaan Laravel.

---

## Open Questions

> [!IMPORTANT]
> 1. **Kolom `role` di users** — Apakah cukup menggunakan kolom string enum sederhana (`administrator`, `verifier`, `collector`) di tabel `users`, atau ingin menggunakan package role-permission seperti **Spatie Permission** untuk fleksibilitas lebih (misalnya, satu user bisa punya banyak role)?
>
> 2. **Tabel zone_blocks** — Apakah cukup satu tabel flat dengan kolom `name`, `code`, dan `boundary_coordinates` (polygon GeoJSON disimpan sebagai JSONB), atau ada kebutuhan hierarki zona (misal: core zone → utilization zone → block)?
>
> 3. **Soft delete** — Apakah ingin mengaktifkan soft delete (`deleted_at`) pada tabel `species` dan `field_findings` untuk mendukung aturan bisnis "tidak bisa dihapus, hanya dinonaktifkan"?

---

## Proposed Changes

### Overview — Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ field_findings : "records (collector)"
    users ||--o{ field_findings : "verifies (verifier)"
    species ||--o{ field_findings : "identified as"
    zone_blocks ||--o{ field_findings : "located in"
    species ||--o{ media : "reference photos"
    field_findings ||--o{ media : "field photos"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role "enum: administrator|verifier|collector"
        string employee_id "nullable, NIP pegawai"
        timestamp email_verified_at
    }

    species {
        bigint id PK
        string local_name
        string scientific_name UK
        string kingdom "flora|fauna"
        string family
        jsonb taxonomy "class, order, genus, etc"
        jsonb morphological_traits "variable attributes"
        string protection_status_p106 "nullable - P.106/2018"
        string iucn_status "nullable - IUCN Red List"
        string cites_appendix "nullable - CITES"
        text habitat_description
        boolean is_active "default true, for archiving"
        tsvector searchable "full-text search"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "softDeletes"
    }

    zone_blocks {
        bigint id PK
        string name
        string code UK
        jsonb boundary_coordinates "polygon GeoJSON"
        text description
        timestamp created_at
        timestamp updated_at
    }

    field_findings {
        bigint id PK
        bigint species_id FK
        bigint collector_id FK "users"
        bigint verifier_id FK "users, nullable"
        bigint zone_block_id FK "nullable"
        decimal latitude
        decimal longitude
        boolean within_boundary "default true"
        timestamptz observed_at
        string condition "single|group"
        integer individual_count "nullable"
        text observation_notes
        string status "draft|pending_verification|verified|rejected"
        text verification_notes "nullable, rejection reason"
        timestamptz verified_at "nullable"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "softDeletes"
    }

    media {
        bigint id PK
        bigint mediable_id "polymorphic"
        string mediable_type "polymorphic"
        string category "general|whole_tree|leaf|bark|fruit|flower"
        string path "storage path"
        string original_name "original filename"
        string mime_type
        bigint file_size
        integer sort_order
        timestamp created_at
        timestamp updated_at
    }
```

---

### Migration 1 — Modifikasi Tabel Users

#### [NEW] `add_role_to_users_table.php`

Menambahkan kolom `role` dan `employee_id` ke tabel `users` yang sudah ada.

```php
// Kolom yang ditambahkan:
$table->string('role')->default('collector');        // enum di Model: administrator|verifier|collector
$table->string('employee_id')->nullable();            // NIP pegawai, opsional
$table->index('role');                                // index untuk filter per peran
```

**Mapping ke PRD:**
| PRD | Kolom |
|-----|-------|
| Peran Administrator | `role = 'administrator'` |
| Peran Verifikator | `role = 'verifier'` |
| Peran Pengumpul Data Lapangan | `role = 'collector'` |

---

### Migration 2 — Tabel Zone Blocks

#### [NEW] `create_zone_blocks_table.php`

Data referensi blok/zona kawasan TWA Cani Sirenreng.

```php
Schema::create('zone_blocks', function (Blueprint $table) {
    $table->id();
    $table->string('name');                           // Nama blok (misal: "Blok Inti Utara")
    $table->string('code')->unique();                 // Kode unik (misal: "BIU-01")
    $table->jsonb('boundary_coordinates')->nullable(); // Polygon batas dalam format GeoJSON
    $table->text('description')->nullable();
    $table->timestamps();
});
```

**Mapping ke PRD:**
| PRD (Data yang dicatat) | Kolom |
|-------------------------|-------|
| Blok kawasan | `name`, `code` |
| Batas kawasan (untuk validasi titik koordinat) | `boundary_coordinates` |

---

### Migration 3 — Tabel Species

#### [NEW] `create_species_table.php`

Master data referensi jenis flora dan fauna.

```php
Schema::create('species', function (Blueprint $table) {
    $table->id();                                     // Integer auto-increment
    $table->string('local_name');                     // Nama lokal/umum
    $table->string('scientific_name')->unique();      // Nama ilmiah (Latin), wajib unik
    $table->string('kingdom');                        // flora | fauna
    $table->string('family')->nullable();             // Famili taksonomi
    $table->jsonb('taxonomy')->nullable();            // {class, order, genus, ...}
    $table->jsonb('morphological_traits')->nullable(); // Atribut bervariasi per jenis

    // === 3 Kolom Status Perlindungan ===
    $table->string('protection_status_p106')->nullable(); // Permen LHK P.106/2018
    $table->string('iucn_status')->nullable();            // IUCN Red List category
    $table->string('cites_appendix')->nullable();         // CITES Appendix

    $table->text('habitat_description')->nullable();
    $table->boolean('is_active')->default(true);      // false = diarsipkan
    $table->timestamps();
    $table->softDeletes();

    // Indexes
    $table->index('kingdom');
    $table->index('protection_status_p106');
    $table->index('iucn_status');
    $table->index('cites_appendix');
    $table->index('is_active');
});

// Full-text search vector (PostgreSQL specific)
DB::statement("ALTER TABLE species ADD COLUMN searchable tsvector
    GENERATED ALWAYS AS (
        to_tsvector('indonesian',
            coalesce(local_name, '') || ' ' ||
            coalesce(scientific_name, '') || ' ' ||
            coalesce(family, ''))
    ) STORED");
DB::statement("CREATE INDEX species_searchable_idx ON species USING GIN(searchable)");
```

**Mapping ke PRD (Layanan 3 — Manajemen Master Data Spesies):**
| PRD (Data yang dicatat) | Kolom |
|-------------------------|-------|
| Nama lokal | `local_name` |
| Nama ilmiah | `scientific_name` |
| Famili/klasifikasi taksonomi | `family`, `taxonomy` (JSONB) |
| Ciri-ciri morfologi | `morphological_traits` (JSONB) |
| Status perlindungan (P.106/2018) | `protection_status_p106` |
| Status perlindungan (IUCN) | `iucn_status` |
| Status perlindungan (CITES) | `cites_appendix` |
| Deskripsi habitat | `habitat_description` |
| Foto referensi | via tabel `media` (polymorphic) |

**Detail 3 Kategori Status Perlindungan:**

| Kolom | Dasar Hukum | Nilai Enum | Label UI |
|-------|-------------|------------|----------|
| `protection_status_p106` | Permen LHK No. P.106/2018 | `protected` | Dilindungi |
| | | `unprotected` | Tidak Dilindungi |
| `iucn_status` | IUCN Red List | `NE` | Not Evaluated |
| | | `DD` | Data Deficient |
| | | `LC` | Least Concern |
| | | `NT` | Near Threatened |
| | | `VU` | Vulnerable |
| | | `EN` | Endangered |
| | | `CR` | Critically Endangered |
| | | `EW` | Extinct in the Wild |
| | | `EX` | Extinct |
| `cites_appendix` | CITES | `non_appendix` | Tidak Terdaftar |
| | | `appendix_i` | Appendix I |
| | | `appendix_ii` | Appendix II |
| | | `appendix_iii` | Appendix III |

> [!NOTE]
> Ketiga kolom bersifat **nullable** karena tidak semua jenis memiliki data lengkap di semua sistem klasifikasi. Minimal satu dari tiga kolom sebaiknya diisi — validasi ini ditangani di level Form Filament.

**Mapping Aturan Bisnis:**
| Aturan | Implementasi |
|--------|-------------|
| Nama ilmiah harus unik | `->unique()` constraint pada `scientific_name` |
| Status perlindungan wajib diisi | Minimal 1 dari 3 kolom status harus terisi — validasi di Form |
| Jenis yang punya temuan terverifikasi tidak bisa dihapus | `softDeletes()` + `is_active` flag |

---

### Migration 4 — Tabel Field Findings

#### [NEW] `create_field_findings_table.php`

Data temuan jenis di lapangan oleh pengumpul data.

```php
Schema::create('field_findings', function (Blueprint $table) {
    $table->id();                                                            // Integer auto-increment
    $table->foreignId('species_id')->constrained('species');                // FK → species
    $table->foreignId('collector_id')->constrained('users');                // FK → users (pengumpul)
    $table->foreignId('verifier_id')->nullable()->constrained('users');     // FK → users (verifikator)
    $table->foreignId('zone_block_id')->nullable()->constrained('zone_blocks'); // FK → zone_blocks
    $table->decimal('latitude', 10, 7);                                     // Titik koordinat
    $table->decimal('longitude', 10, 7);
    $table->boolean('within_boundary')->default(true);                      // Flag batas kawasan
    $table->timestampTz('observed_at');                                     // Waktu temuan (WITA)
    $table->string('condition')->default('single');                         // single|group
    $table->unsignedInteger('individual_count')->nullable();
    $table->text('observation_notes')->nullable();
    $table->string('status')->default('draft');                             // draft|pending_verification|verified|rejected
    $table->text('verification_notes')->nullable();                         // Alasan tolak/catatan verifikator
    $table->timestampTz('verified_at')->nullable();                         // Waktu keputusan verifikasi
    $table->timestamps();
    $table->softDeletes();

    // Indexes
    $table->index('status');
    $table->index('observed_at');
    $table->index(['collector_id', 'status']);                              // Riwayat per pengumpul
});

// Partial index: antrean verifikasi cepat (PostgreSQL specific)
DB::statement("CREATE INDEX field_findings_pending_verification_idx
    ON field_findings (created_at DESC)
    WHERE status = 'pending_verification'");
```

**Mapping ke PRD (Layanan 1 — Pendataan Temuan Kehati Lapangan):**
| PRD (Data yang dicatat) | Kolom |
|-------------------------|-------|
| Jenis kehati | `species_id` → FK ke `species` |
| Nama pengumpul | `collector_id` → FK ke `users` |
| Titik koordinat (lat/long) | `latitude`, `longitude` |
| Blok kawasan | `zone_block_id` → FK ke `zone_blocks` |
| Tanggal & waktu temuan | `observed_at` |
| Foto lapangan (min 1) | via tabel `media` (polymorphic) |
| Kondisi/jumlah individu | `condition`, `individual_count` |
| Catatan pengamatan | `observation_notes` |
| Status verifikasi | `status` |

**Mapping Alur Status (Layanan 1 & 2):**
```
draft → pending_verification → verified
                              → rejected → (edit & resubmit) → pending_verification
```

**Mapping Aturan Bisnis:**
| Aturan | Implementasi |
|--------|-------------|
| Wajib min 1 foto | Validasi `required` di Form + cek relasi `media` |
| Koordinat wajib dalam batas kawasan | `within_boundary` flag + validasi di Model/Action |
| Ditolak bisa diedit & dikirim ulang | Status `rejected` → editable oleh `collector_id` yang sama |
| Verifikasi hanya oleh Verifikator | Policy + `verifier_id` ≠ `collector_id` |
| Alasan tolak wajib diisi | Validasi `required_if:status,rejected` pada `verification_notes` |
| Temuan terverifikasi tidak bisa diedit pengumpul | Policy berdasarkan `status = 'verified'` |

---

### Migration 5 — Tabel Media (Polymorphic)

#### [NEW] `create_media_table.php`

Tabel media polymorphic untuk menyimpan referensi foto (digunakan oleh Species dan Field Findings). Kolom `category` membedakan jenis foto — khusus untuk **flora**, tersedia kategori terstruktur: pohon utuh, daun, batang, buah, dan bunga.

```php
Schema::create('media', function (Blueprint $table) {
    $table->id();
    $table->morphs('mediable');                          // mediable_type + mediable_id (polymorphic, integer)
    $table->string('category')->default('general');    // Kategori foto (lihat tabel di bawah)
    $table->string('path');                            // Path di storage
    $table->string('original_name');                   // Nama file asli saat upload
    $table->string('mime_type');
    $table->unsignedBigInteger('file_size');            // Ukuran dalam bytes
    $table->unsignedSmallInteger('sort_order')->default(0); // Urutan tampil
    $table->timestamps();

    $table->index(['mediable_type', 'mediable_id']);
    $table->index('category');
});
```

**Kategori Foto per Kingdom:**

| `category` | Label UI (ID) | Berlaku untuk | Keterangan |
|------------|---------------|---------------|------------|
| `general` | Umum | Flora, Fauna, Field Findings | Foto umum / tanpa kategori spesifik |
| `whole_tree` | Pohon Utuh | **Flora only** | Foto keseluruhan pohon/tumbuhan |
| `leaf` | Daun | **Flora only** | Foto detail daun |
| `bark` | Batang | **Flora only** | Foto detail batang/kulit kayu |
| `fruit` | Buah | **Flora only** | Foto buah (jika ada) |
| `flower` | Bunga | **Flora only** | Foto bunga (jika ada) |

> [!NOTE]
> **Validasi di Form**: Saat `species.kingdom = 'flora'`, form upload foto di Filament Resource akan menampilkan slot upload untuk masing-masing kategori (whole_tree, leaf, bark, fruit, flower). Saat `kingdom = 'fauna'`, hanya kategori `general` yang tersedia. Kategori `fruit` dan `flower` bersifat opsional (nullable) karena tidak semua flora sedang berbuah/berbunga saat didokumentasikan.

---

## Ringkasan Penamaan

### Tabel

| # | Nama Tabel (EN) | Entitas PRD (ID) |
|---|-----------------|------------------|
| — | `users` (existing) | Pengguna Sistem |
| 1 | `zone_blocks` | Blok Kawasan |
| 2 | `species` | Spesies (Flora & Fauna) |
| 3 | `field_findings` | Temuan Lapangan |
| 4 | `media` | Foto/Media |

### Enum Values

| Kolom | Nilai (EN) | Label UI (ID) |
|-------|-----------|---------------|
| `users.role` | `administrator` | Administrator |
| | `verifier` | Verifikator |
| | `collector` | Pengumpul Data Lapangan |
| `species.kingdom` | `flora` | Flora |
| | `fauna` | Fauna |
| `species.protection_status_p106` | `protected` | Dilindungi |
| | `unprotected` | Tidak Dilindungi |
| `species.iucn_status` | `NE` | Not Evaluated |
| | `DD` | Data Deficient |
| | `LC` | Least Concern |
| | `NT` | Near Threatened |
| | `VU` | Vulnerable |
| | `EN` | Endangered |
| | `CR` | Critically Endangered |
| | `EW` | Extinct in the Wild |
| | `EX` | Extinct |
| `species.cites_appendix` | `non_appendix` | Tidak Terdaftar |
| | `appendix_i` | Appendix I |
| | `appendix_ii` | Appendix II |
| | `appendix_iii` | Appendix III |
| `field_findings.status` | `draft` | Draft |
| | `pending_verification` | Menunggu Verifikasi |
| | `verified` | Terverifikasi |
| | `rejected` | Ditolak |
| `field_findings.condition` | `single` | Individu Tunggal |
| | `group` | Kelompok |
| `media.category` | `general` | Umum |
| | `whole_tree` | Pohon Utuh *(flora only)* |
| | `leaf` | Daun *(flora only)* |
| | `bark` | Batang *(flora only)* |
| | `fruit` | Buah *(flora only)* |
| | `flower` | Bunga *(flora only)* |

---

## Ringkasan File Migration

| # | Nama File | Tabel | Tipe | Keterangan |
|---|-----------|-------|------|------------|
| 1 | `xxxx_xx_xx_000003_add_role_to_users_table.php` | `users` | ALTER | Tambah kolom `role`, `employee_id` |
| 2 | `xxxx_xx_xx_000004_create_zone_blocks_table.php` | `zone_blocks` | CREATE | Master data blok kawasan |
| 3 | `xxxx_xx_xx_000005_create_species_table.php` | `species` | CREATE | Master data spesies + full-text search |
| 4 | `xxxx_xx_xx_000006_create_field_findings_table.php` | `field_findings` | CREATE | Data temuan lapangan + partial index |
| 5 | `xxxx_xx_xx_000007_create_media_table.php` | `media` | CREATE | Foto polymorphic |

> [!NOTE]
> Timestamp prefix `xxxx_xx_xx` akan diganti dengan tanggal aktual saat file dibuat menggunakan `php artisan make:migration`.

---

## Urutan Eksekusi

```mermaid
flowchart LR
    A["1. add_role_to_users"] --> B["2. create_zone_blocks"]
    B --> C["3. create_species"]
    C --> D["4. create_field_findings"]
    D --> E["5. create_media"]
```

Urutan ini penting karena:
- **Migration 4** memiliki foreign key ke `users`, `zone_blocks`, dan `species` — ketiga tabel harus sudah ada
- **Migration 5** bersifat polymorphic dan tidak memiliki foreign key langsung, tapi secara logis bergantung pada keberadaan tabel yang direferensikan

---

## Verification Plan

### Automated Tests
```bash
# Jalankan migration untuk memastikan tidak ada error
php artisan migrate

# Rollback dan re-migrate untuk memastikan method down() bekerja
php artisan migrate:refresh

# Cek status migration
php artisan migrate:status
```

### Manual Verification
- Verifikasi struktur tabel di PostgreSQL menggunakan `\d+ nama_tabel`
- Pastikan semua index (termasuk partial index dan GIN index) terbuat dengan benar
- Pastikan foreign key constraint berfungsi (coba insert data dengan FK yang tidak valid)
