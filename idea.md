```python?code_reference&code_event_index=1
import pandas as pd
import openpyxl

path = "Penghuni Blok J.xlsx"
xls = pd.ExcelFile(path)
print("Sheets:", xls.sheet_names)

for sheet in xls.sheet_names:
    df = pd.read_excel(path, sheet_name=sheet)
    print(f"\n--- Sheet: {sheet} | shape: {df.shape} ---")
    print("Columns:", list(df.columns))
    print(df.head(15).to_string())
    print("\nNon-null counts:\n", df.notnull().sum())

```

```text?code_stdout&code_event_index=1
Sheets: ['Sheet1']

--- Sheet: Sheet1 | shape: (98, 6) ---
Columns: ['Unnamed: 0', 'Unnamed: 1', 'Unnamed: 2', 'Unnamed: 3', 'Unnamed: 4', 'Unnamed: 5']
   Unnamed: 0 Unnamed: 1      Unnamed: 2 Unnamed: 3                          Unnamed: 4     Unnamed: 5
0         Bil         No      No Tentera        Pkt                       Nama Penghuni        No Tel 
1         NaN       RKAT          My Kad       Gred                                 NaN            NaN
2           1      J-1-1         1172532        KPL          MOHAMAD SYAHIDAN BIN REJAB    013-2082532
3           2      J-1-2         1181581        KPL             LUQMAN HAKIM BIN SAMAD     019-6452506
4           3      J-1-3         1189191        KPL   MUHAMMAD KHAIRUL IKHWAN BIN ROSLI    018-3296149
5           4      J-1-4         1161208        KPL            MOHD RAMDAN BIN AB AZIZ     018-2214663
6           5      J-1-5         5006759        SJN   NORHAFIZATUL AKMA BINTI ZOLNAINIE    013-3387041
7           6      J-1-6         1170448        KPL          MOHAMAD HANIS BIN CHE AZIZ    010-9308347
8           7      J-2-1         1169947        KPL  AHMAD MOHAMAD FAHMI BIN MOHD YUSOF    019-7336685
9           8      J-2-2  920426-04-5129        CIV      NOOR MOHAMMAD ISHAK BIN ISMAIL   019-574 1792
10          9      J-2-3          539615        KPL       MUHAMMAD FAIZ FARHAN B YUSJAH    010-2260600
11         10      J-2-4         6262352       LKPL            NURSAIDAH BINTI MOHD NOR   011-36569017
12         11      J-2-5         5009089        PBT                    SONIA ANAK TALIB  011-2332 0302
13         12      J-2-6         5006507        SJN   SHARIFAH FARHANA BINTI SYED AHMAD    010-5176507
14         13      J-3-1         5007813        SJN             NOR HAFIZAH BINTI ROZI     017-2104930

Non-null counts:
 Unnamed: 0    97
Unnamed: 1    98
Unnamed: 2    85
Unnamed: 3    85
Unnamed: 4    97
Unnamed: 5    84
dtype: int64

```



```python?code_reference&code_event_index=2
df = pd.read_excel("Penghuni Blok J.xlsx", skiprows=2, header=None)
df.columns = ['Bil', 'No_RKAT', 'No_Tentera_MyKad', 'Pkt_Gred', 'Nama_Penghuni', 'No_Tel']
print("Total rows:", len(df))
print("Unique No_RKAT:", df['No_RKAT'].nunique())
print("Missing Nama_Penghuni:", df['Nama_Penghuni'].isna().sum())
print("Missing No_Tel:", df['No_Tel'].isna().sum())
print("Sample values with missing No_Tel or Nama:")
print(df[df['No_Tel'].isna() | df['Nama_Penghuni'].isna()].to_string())
print("\nUnique Pkt_Gred:", df['Pkt_Gred'].dropna().unique())
print("\nPattern check No_RKAT:")
print(df['No_RKAT'].dropna().str.extract(r'^([A-Z]+)-(\d+)-(\d+)$').dropna().shape)
print(df[~df['No_RKAT'].astype(str).str.match(r'^[A-Z]+-\d+-\d+$')][['Bil', 'No_RKAT', 'Nama_Penghuni']].to_string())

```

```text?code_stdout&code_event_index=2
Total rows: 97
Unique No_RKAT: 97
Missing Nama_Penghuni: 1
Missing No_Tel: 14
Sample values with missing No_Tel or Nama:
     Bil No_RKAT No_Tentera_MyKad Pkt_Gred Nama_Penghuni No_Tel
0    NaN    RKAT           My Kad     Gred           NaN    NaN
16  16.0   J-3-4              NaN      NaN  RUMAH KOSONG    NaN
17  17.0   J-3-5              NaN      NaN  RUMAH KOSONG    NaN
19  19.0   J-4-1              NaN      NaN  RUMAH KOSONG    NaN
27  27.0   J-5-3              NaN      NaN  RUMAH KOSONG    NaN
30  30.0   J-5-6              NaN      NaN  RUMAH KOSONG    NaN
43  43.0   J-8-1              NaN      NaN  RUMAH KOSONG    NaN
58  58.0  J-10-4              NaN      NaN  RUMAH KOSONG    NaN
64  64.0  J-11-4              NaN      NaN  RUMAH KOSONG    NaN
66  66.0  J-11-6              NaN      NaN  RUMAH KOSONG    NaN
68  68.0  J-12-2              NaN      NaN  RUMAH KOSONG    NaN
79  79.0  J-14-1              NaN      NaN  RUMAH KOSONG    NaN
83  83.0  J-14-5              NaN      NaN  RUMAH KOSONG    NaN
90  90.0  J-15-6              NaN      NaN  RUMAH KOSONG    NaN

Unique Pkt_Gred: ['Gred' 'KPL' 'SJN' 'CIV' 'LKPL' 'PBT' 'SSJN' 'AWAM' 'BM PAP(PKL)'
 'LK PNK' 'KPL U' 'LK PAP' 'PW II']

Pattern check No_RKAT:
(96, 3)
   Bil No_RKAT Nama_Penghuni
0  NaN    RKAT           NaN

```

# Product Requirements Document (PRD) — SaaS Pengurusan Perumahan / RKAT (Desa Setia Wira)

**Versi:** 1.1 (MVP Sedia Digunakan)  
**Tarikh:** 1 Januari 2027  
**Stack Sasaran:** Laravel + SQLite (Local Dev) → MySQL (Shared Hosting / cPanel)  
**Integrasi OTP:** wasapla.org (WhatsApp OTP + Mod Demo Local)  
**RKAT Lalai:** **Desa Setia Wira** (Blok **A–J**, fokus fasa 1 pada **Blok J**, Blok A–I kosong sedia untuk import)  
**Data Rujukan:** `Penghuni Blok J.xlsx` (96 unit aktif/kosong, format `J-1-1` hingga `J-16-6`)

---

## 1. Ringkasan Eksekutif & Skop Awal

Sistem ini ialah aplikasi SaaS pengurusan perumahan/kuarters (termasuk RKAT) yang ringkas, berbilang RKAT (*multi-tenant*), berbilang blok, responsif mudah alih, dan boleh dipasang sebagai **PWA (Progressive Web App)**. Penghuni **Desa Setia Wira** log masuk menggunakan **No. Rumah** (contoh: `J-10-6` atau `J-1-1`) tanpa perlu mengingat kata laluan—sistem akan menghantar **OTP ke nombor WhatsApp berdaftar** melalui **wasapla.org**.

### Skop Blok & Multi-RKAT (MVP)
* **RKAT Lalai:** **Desa Setia Wira** dengan struktur **Blok A hingga J (10 blok sahaja)**.
* **Fokus Data Awal:** Hanya **Blok J** diisi terlebih dahulu daripada `Penghuni Blok J.xlsx` (83 unit berpenghuni + 13 `RUMAH KOSONG`). **Blok A–I** dibiarkan kosong dan boleh diimport bila-bila masa melalui menu *Import Excel* pada papan pemuka pengurusan.
* **Penambahan RKAT Baharu:** **Superadmin** boleh menambah RKAT lain selain Desa Setia Wira (beserta janaan blok awal A–J / A–E dan akaun Admin RKAT baharu).

### Analisis Ringkas Data Contoh (`Penghuni Blok J.xlsx`)
* **Jumlah rekod unit:** 96 unit (selepas mengecualikan baris sub-header `RKAT / My Kad / Gred`).
* **Unit berpenghuni:** 83 unit (mempunyai nama & nombor telefon).
* **Unit kosong (`RUMAH KOSONG`):** 13 unit (tiada no. telefon).
* **Format nombor telefon:** Tidak seragam (ada ruang/sengkang, contoh `019-574 1792`, `011-36569017`, `011-2332 0302`) — wajib dinormalkan ke format `60xxxxxxxxx` sebelum import & hantar OTP.
* **Medan tambahan khusus RKAT:** `No Tentera / My Kad` dan `Pkt / Gred` (contoh: `KPL`, `SJN`, `CIV`, `LKPL`, `PBT`, `SSJN`, `AWAM`).

---

## 2. Peranan Pengguna & Kawalan Akses (RBAC)

| Peranan | Skop Akses | Keupayaan Utama |
| :--- | :--- | :--- |
| **Superadmin** | Semua tenant / seluruh sistem | Lihat **papan pemuka analitik global** (carta donut penghunian & kerosakan, graf bar blok), urus/tambah RKAT lain, lihat senarai blok & pantau sistem. *Tidak* mencipta undian, *tidak* menghantar laporan kerosakan, dan profil peribadi sahaja (tiada profil keluarga). |
| **Admin** | Semua blok dalam **RKAT sendiri sahaja** | Boleh menjadi penghuni (**suis Mod Admin / Mod Penghuni**), urus semua blok & penghuni RKAT sendiri, **lantik/cipta/keluarkan pengurus bagi setiap blok**, import Excel, pantau undian & laporan kerosakan RKAT sendiri. Disekat sepenuhnya daripada mengakses RKAT lain (RLS ketat). |
| **Pengurus (Block Manager)** | Blok yang diamanahkan sahaja | Boleh menjadi penghuni (**suis Mod Pengurus / Mod Penghuni**), urus keluar masuk penghuni, status `RUMAH KOSONG`, AJK, laporan kerosakan & undian bagi blok yang diamanahkan sahaja. Tidak boleh melantik pengurus atau mengakses blok/RKAT lain. |
| **Ahli / Penghuni (AJK)** | Unit & blok sendiri | Log masuk OTP, kemas kini profil (gambar, ahli keluarga), mengundi dalam undian yang layak, hantar & pantau status laporan kerosakan. |

> **Nota Penting:** Setiap penghuni aktif secara automatik berada dalam pool AJK/ahli blok, manakala jawatan khusus (Ketua Blok, Penolong, Bendahari Kutipan, dll.) boleh ditambah secara dinamik dan **tidak semestinya sama** antara blok.

---

## 3. Ciri-Ciri Utama (MVP)

### 3.1 Autentikasi OTP WhatsApp (`wasapla.org`)
1. Pengguna memasukkan **No. Rumah** (contoh: `J-10-6`).
2. Sistem memetakan `blok` + `tingkat` + `pintu` ke rekod unit & penghuni aktif.
3. Jika unit wujud dan mempunyai no. telefon sah, sistem menjana kod OTP 6-digit (TTL 3–5 minit, had percubaan, *rate limit* per IP & per unit) dan memanggil API `wasapla.org`.
4. Pengguna memasukkan OTP untuk membuka sesi Laravel.
5. **Kes tepi:** Unit kosong / tiada no. telefon dipaparkan mesej jelas supaya menghubungi Pengurus/Admin.

### 3.2 Pengurusan Blok & Keluar Masuk Penghuni (Pemilikan)
* **Struktur Unit:** `kod_blok` (J), `tingkat` (10), `pintu` (6), `no_rumah_norm` (`J-10-6`), `status` (`occupied` / `vacant` / `maintenance`).
* **Proses Keluar Masuk (Handover):**
  * *Check-out / Pindah keluar:* Arkibkan penghuni lama ke sejarah pemilikan (`unit_occupancies`), kosongkan unit (`RUMAH KOSONG`).
  * *Check-in / Masuk baru:* Tetapkan penghuni baharu, no. tentera/MyKad, pangkat/gred, no. telefon WhatsApp.
* **Import Excel (`.xlsx`/`.csv`):** Pemetaan kolum, pratonton ralat (nombor pendua, format telefon), dan *upsert* terkawal.

### 3.3 Jawatan Kuasa (AJK) Dinamik Mengikut Blok
* Katalog jawatan boleh dikonfigurasi per blok (`block_committees` / `committee_positions`): contoh *Ketua Blok*, *Penolong Ketua*, *Bendahari Kutipan*, *Setiausaha*, atau jawatan khas blok lain.
* Seorang ahli boleh memegang 0, 1, atau lebih jawatan.
* Sejarah lantikan disimpan (tarikh mula/tamat) untuk akauntabiliti.

### 3.4 Modul Undian (Polls)
* Boleh dibuat oleh Admin atau pihak berautoriti blok (dan/atau ahli mengikut tetapan).
* **Skop Undian:**
  * **Keseluruhan AJK / Penghuni Blok** (atau semua blok untuk undian kawasan).
  * **AJK / Pemegang Jawatan Tertentu** (contoh: hanya *Ketua Blok* & *Bendahari Kutipan*, atau senarai pengguna terpilih).
* **Jenis Undian:** Pilihan tunggal, berbilang pilihan, atau setuju/tidak setuju; tarikh tutup; opsyen undi sulit (*anonymous*) vs terbuka; cegah undi berganda per unit/pengguna.

### 3.5 Profil Penghuni, Selfie 6 Bulan & Ahli Keluarga
* Kemas kini gambar profil melalui **upload fail atau snap kamera (selfie)** (disimpan di `storage/app/public`).
* **Polisi Pembaharuan 6 Bulan (Wajib):** Setiap penghuni dan ahli keluarga berdaftar wajib memperbaharui gambar selfie setiap **6 bulan**. Jika gambar tiada atau telah tamat tempoh, penghuni akan dihalang daripada mengakses papan pemuka dan diarahkan terus ke halaman Profil untuk mengemas kini gambar.
* Medan tambahan: No. Tentera/MyKad, Pangkat/Gred (boleh disembunyikan/dikunci jika dikawal pentadbir).
* **Ahli Keluarga (`family_members`):** Nama, hubungan (pasangan, anak, ibu bapa, tanggungan), umur/DOB, no. telefon (opsyenal), catatan, serta gambar selfie (pembaharuan setiap 6 bulan).

### 3.6 Laporan Kerosakan & Jejak Status (Timeline)
* Penghuni menghantar laporan (tajuk, kategori, lokasi/unit, tahap keterukan).
* **Lampiran Media Laporan:**
  * Fungsi **kamera (snap gambar)** dan muat naik fail.
  * Had maksimum **5 gambar** setiap laporan.
  * Had maksimum **1 video** (mampatan/semakan saiz, had tempoh **60 saat sahaja**).
* **Aliran Status (*Workflow*):** `submitted` → `reviewed` → `in_progress` → `pending_parts` → `completed` (atau `rejected`).
* **Jejak Audit (`ticket_logs`):** Setiap perubahan status, catatan tindakan, dan foto bukti siap direkodkan dengan cap masa & pelaku supaya penghuni nampak apa yang berlaku dari mula hingga siap.

---

## 4. Reka Bentuk Pangkalan Data (MySQL — Ringkas)

* `tenants` — kawasan/organisasi SaaS.
* `blocks` — `id`, `tenant_id`, `code` (e.g. `J`), `name`, `total_floors`, `doors_per_floor`.
* `units` — `id`, `block_id`, `floor`, `door`, `unit_code` (`J-10-6`), `status`.
* `users` — `id`, `tenant_id`, `role` (`superadmin`, `admin`, `manager`, `member`), `name`, `military_ic_no`, `rank_grade`, `phone_e164`, `avatar_path`, `is_active`.
* `unit_occupancies` — `id`, `unit_id`, `user_id`, `moved_in_at`, `moved_out_at`, `is_current`.
* `manager_blocks` — `manager_id`, `block_id` (pivot skop pengurus).
* `family_members` — `id`, `user_id`, `unit_id`, `name`, `relationship`, `phone_e164`, `notes`.
* `committee_roles` — `id`, `block_id` (nullable = global), `name`, `sort_order`.
* `committee_assignments` — `id`, `block_id`, `committee_role_id`, `user_id`, `started_at`, `ended_at`.
* `otp_challenges` — `id`, `unit_id`, `phone_e164`, `code_hash`, `expires_at`, `attempts`, `verified_at`, `ip_address`.
* `polls`, `poll_targets`, `poll_options`, `poll_votes` — modul undian fleksibel.
* `maintenance_tickets`, `ticket_updates`, `ticket_attachments` — laporan kerosakan & log status.

---

## 5. Seni Bina, UI/UX Mudah Alih (PWA) & Kesesuaian cPanel

* **UI/UX Mudah Alih & PWA:**
  * Reka bentuk *mobile-first* dengan **Bottom Navigation Bar** tetap pada paparan telefon (Utama, Undian, Kerosakan, Profil, serta Blok/RKAT untuk pengurusan) dengan sokongan `safe-area-inset-bottom`.
  * Boleh dipasang sebagai aplikasi telefon (**PWA**) melalui `manifest.webmanifest`, *service worker* (`sw.js`), dan halaman luar talian (`offline.html`).
* **Pangkalan Data Dwi-Persekitaran:**
  * **Local Dev:** Menggunakan **SQLite** (`database/database.sqlite`) supaya pantas dibangunkan tanpa pelayan MySQL tempatan.
  * **Production (cPanel):** Menukar `.env` kepada **MySQL**; semua migrasi dan kueri ditulis serasi untuk kedua-dua enjin tanpa *enum* atau sintaks khusus satu enjin sahaja.
* **Struktur Folder cPanel:** `public_html` menghala ke `laravel/public` (atau `.htaccess` rewrite yang selamat).
* **Queue / Background Jobs:** Shared hosting kadangkala menyekat daemon `queue:work`. Sediakan:
  * **Utama:** `database` queue + **cPanel Cron Job** (`* * * * * php /home/USER/app/artisan schedule:run`).
  * **Fallback OTP:** Penghantaran synchronous dengan *timeout* pendek jika cron lambat, serta mod demo local (`WASAPLA_DEMO_MODE=true`) apabila kunci API belum dikonfigurasi.
* **Keselamatan:**
  * Hash OTP guna `Hash::make()` (jangan simpan plain text).
  * Throttle OTP (`throttle:5,1` + sekatan harian per unit).
  * Policy/Middleware Laravel untuk mengasingkan data mengikut `tenant_id` dan `block_id` (cegah IDOR).
  * Validasi MIME & saiz muat naik gambar profil / kerosakan.

---

## 6. Fasa Pembangunan & Kriteria Penerimaan

1. **Fasa 1 (Asas & Auth):** RBAC, skema DB, import `Penghuni Blok J.xlsx`, login no. rumah + OTP `wasapla.org`.
2. **Fasa 2 (Operasi Blok):** Keluar masuk penghuni, AJK dinamik per blok, profil & ahli keluarga.
3. **Fasa 3 (Penglibatan & Penyelenggaraan):** Modul undian (keseluruhan/tertentu) + laporan kerosakan dengan garis masa status.
4. **Fasa 4 (SaaS & Tambahan):** Multi-tenant billing/pelan, eksport PDF/Excel, notifikasi ringkasan, modul tambahan masa depan.

**Kriteria Penerimaan Utama:**
* Log masuk `J-10-6` berjaya menghantar OTP ke nombor berdaftar dan menolak nombor tidak wujud/kosong.
* Pengurus blok J tidak boleh mengakses/mengubah data blok lain melalui URL atau API.
* Garis masa laporan kerosakan memaparkan sekurang-kurangnya status, masa, dan nama pengemas kini.

---

Untuk langkah seterusnya, adakah anda mahu saya sediakan **skema migrasi Laravel (`migrations`) + ERD ringkas**, atau **dokumen spesifikasi API endpoint & payload `wasapla.org`** terlebih dahulu?