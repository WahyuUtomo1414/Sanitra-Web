# ERD Aplikasi Web Sanitra

**Per:** 9 Desember 2026 (HEAD `0320f1e`, migration terakhir `2026_12_08_000340`).
**Sumber:** `database/migrations` dan `app/Models` (relasi, casts, `Relation::morphMap` di `AppServiceProvider`).
**Pembanding:** SRS v2.0 §4.3, ERD 29 November 2026 (`Berkas/ERD/`), `Berkas/UML/Arsip/Sanitra_Flowchart_dan_Usulan_ERD.pdf`. Perbedaannya ada di [selisih.md](selisih.md).

## Cara membaca

- Satu diagram per modul. Tabel dari modul lain ditampilkan tanpa kolom, hanya sebagai ujung relasi.
- Kolom audit tidak digambar di tiap tabel:
  - **Tabel master (`ms_*`)**: `active`, `created_by`, `updated_by`, `deleted_by`, `created_at`, `updated_at`, `deleted_at`.
  - **Tabel transaksi (`trans_*`)**: kolom yang sama tanpa `active`, ditambah `status_id → ms_status`. Tabel detail yang tidak punya status ditandai "tanpa status" di bawah diagramnya.
  - `created_by`, `updated_by`, `deleted_by` hanya ber-index, **tidak** ber-FK ke `users`.
- Semua `status_id` merujuk `ms_status` (lihat [§9](#9-status-per-tipe)). Relasi ke `ms_status` hanya digambar di diagram Master supaya diagram lain tetap terbaca.
- Penanda: `PK` primary key, `FK` foreign key, `UK` unique. Tipe ditulis ringkas; panjang dan presisi ada di kolom komentar.
- Notasi relasi Mermaid: `||--o{` satu ke banyak (boleh nol), `||--|{` satu ke banyak (minimal satu), `|o--o|` nol/satu ke nol/satu.

## 1. Peta modul

```mermaid
flowchart LR
    subgraph M[Master]
        client[ms_client]
        ptype[ms_project_type]
        item[ms_item]
        emp[ms_employee]
    end
    subgraph P[Penjualan]
        quo[quotation_hd/dt]
        so[order_hd/dt]
        term[trans_sales_term]
    end
    subgraph PR[Project]
        prj[project_hd/dt]
        issue[project_issue]
        mon[project_monitoring]
    end
    subgraph K[Konstruksi]
        plan[planning_hd/dt]
    end
    subgraph S[Support Service]
        ctr[service_contract]
        per[service_period]
        lkh[service_daily_hd/dt]
    end
    subgraph F[Keuangan]
        inv[invoice_hd/dt]
        pay[sales_payment]
    end
    subgraph B[BAST]
        bast[trans_bast]
    end

    client --> quo
    ptype --> quo
    item --> quo
    quo -->|disetujui| so
    quo --> term
    so --> term
    so -->|1 SO : 1 project| prj
    prj --> plan
    plan -->|finalisasi| prj
    prj -->|1 project : 1 kontrak| ctr
    ctr --> per
    term -->|1 termin : 1 periode| per
    per --> lkh
    prj --> issue
    prj --> mon
    term --> inv
    so --> inv
    inv --> pay
    prj --> bast
    emp --> prj
```

## 2. Master

### 2a. Organisasi, pengguna, klien, rekening

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password "hash"
        varchar avatar "null"
        bigint employee_id FK,UK "null"
        bigint client_id FK "null, akun Portal Client"
        boolean active "akun Portal Client"
        varchar remember_token
        datetime timestamps
    }
    ms_company {
        bigint id PK
        varchar code UK "50"
        varchar name "128"
        varchar legal_name "128"
        varchar email "128"
        varchar phone "18"
        varchar website "null"
        text address "null"
        varchar postal_code "10, null"
        varchar logo "null"
        text description "null"
        bigint parent_id FK "null, induk perusahaan"
        bigint pic_employee_id FK "null, penanda tangan dokumen"
    }
    ms_employee {
        bigint id PK
        varchar code "50"
        varchar name "128"
        varchar position "128, enum EmployeePosition"
        bigint company_id FK
        varchar email "128, penerima email notifikasi"
        varchar phone "18"
    }
    ms_client {
        bigint id PK
        varchar code UK "50"
        varchar name "128"
        bigint pic_employee_id FK "null"
        varchar email "128"
        varchar phone "18"
        varchar address "255"
        text description "null"
    }
    ms_client_contact {
        bigint id PK
        bigint client_id FK
        varchar name "128"
        varchar position "null"
        varchar email "null"
        varchar phone "null"
        bool is_primary
    }
    ms_document {
        bigint id PK
        varchar ref_type "polymorphic, lihat catatan"
        bigint ref_id
        varchar name "128"
        varchar file_path
        text notes "null"
    }
    ms_bank_account {
        bigint id PK
        varchar code "50"
        varchar name "128"
        varchar bank_name "128"
        varchar account_number "128"
        varchar account_name "128"
        text description "null"
    }

    ms_employee ||--o| users : "akun login"
    ms_client ||--o{ users : "akun portal"
    ms_company ||--o{ ms_employee : mempekerjakan
    ms_company |o--o{ ms_company : "induk"
    ms_employee |o--o{ ms_company : "PIC"
    ms_employee |o--o{ ms_client : "PIC"
    ms_client ||--o{ ms_client_contact : punya
```

### 2b. Katalog item, tipe project, template termin, daftar pekerjaan IPAL, status

```mermaid
erDiagram
    ms_item_category {
        bigint id PK
        varchar code UK "50"
        varchar name "128"
        text description "null"
    }
    ms_item {
        bigint id PK
        bigint item_category_id FK
        varchar project_category "null, enum ProjectCategory"
        varchar code "50"
        varchar name "128"
        varchar image "null"
        text description "null"
    }
    ms_unit {
        bigint id PK
        varchar code "50"
        varchar name "128"
        varchar type "enum UnitType"
        text description "null"
    }
    ms_item_unit {
        bigint id PK
        bigint item_id FK
        bigint unit_id FK
        bool is_base
        int conversion
    }
    ms_project_type {
        bigint id PK
        varchar code "50"
        varchar name "128"
        varchar category "null, enum ProjectCategory (Alur Kerja)"
        bigint company_id FK "null"
    }
    ms_project_workflow {
        bigint id PK
        bigint type_id FK
        bigint parent_id FK "null, subtahap (Konstruksi)"
        varchar name "255"
        int sequence "UK per type_id"
        text description "null"
        json work_detail "null, daftar poin"
        tinyint progress_weight
    }
    ms_term_hd {
        bigint id PK
        varchar code UK "50"
        varchar name "128, template termin"
        varchar category "null, enum ProjectCategory"
        text notes "null"
    }
    ms_term_dt {
        bigint id PK
        bigint term_hd_id FK "cascade delete"
        int sequence
        varchar term_name "128"
        decimal percentage "5,2"
        tinyint progress_threshold
        bool is_retention
        text notes "null"
    }
    ms_service_checklist_hd {
        bigint id PK
        varchar section "1 huruf, enum ServiceChecklistSection"
        varchar group_name "128"
        smallint sequence
        bool is_single_row
        text notes "null"
    }
    ms_service_checklist_dt {
        bigint id PK
        bigint checklist_hd_id FK "cascade delete"
        varchar task_name "255"
        smallint sequence
        text notes "null"
    }
    ms_status {
        bigint id PK
        varchar type "UK bersama code, enum StatusType"
        varchar code
        varchar name "128, label tampilan"
        text description "null"
    }

    ms_company |o--o{ ms_project_type : punya
    ms_project_type ||--o{ ms_project_workflow : "tahap pekerjaan"
    ms_project_workflow |o--o{ ms_project_workflow : "subtahap"
    ms_item_category ||--o{ ms_item : mengelompokkan
    ms_item ||--o{ ms_item_unit : "satuan"
    ms_unit ||--o{ ms_item_unit : dipakai
    ms_term_hd ||--|{ ms_term_dt : "baris termin"
    ms_service_checklist_hd ||--|{ ms_service_checklist_dt : "daftar pekerjaan"
```

Catatan Master:

- `ms_status` tidak punya relasi tergambar; semua kolom `status_id` di tabel transaksi merujuknya.
- `ms_document.ref_type` memakai morph map: `client`, `employee`, `project_issue` (lampiran kendala), `service_daily` (foto/hasil lab LKH). Tidak ada FK di database.
- `ms_term_hd/dt` adalah template termin yang disalin ke quotation lewat **Pakai Template**; tidak ada FK dari `trans_sales_term` ke template.
- `ms_service_checklist_hd/dt` adalah master Daftar Pekerjaan IPAL (section A–D). Bagian D tidak bisa dipilih di master; baris D diisi operator sebagai "Pekerjaan Lain" di LKH.

## 3. Penjualan (Quotation, Sales Order, Termin)

```mermaid
erDiagram
    trans_sales_quotation_hd {
        bigint id PK
        varchar code UK "QUO/yy/mm/nnnn"
        date transaction_date
        bigint client_id FK
        bigint project_type_id FK
        bigint company_id FK
        varchar payment_type
        varchar vat_type "enum VatType"
        decimal subtotal "20,6"
        decimal discount_total "20,6"
        decimal vat_amount "20,6"
        decimal grand_total "20,6"
        text notes "null"
        bigint status_id FK "quotation"
    }
    trans_sales_quotation_dt {
        bigint id PK
        bigint quotation_hd_id FK
        bigint item_id FK
        bigint unit_id FK
        int qty
        decimal unit_price "20,6"
        decimal discount "20,6"
        decimal total_price "20,6"
        text notes "null"
    }
    trans_sales_order_hd {
        bigint id PK
        varchar code UK "SO/yy/mm/nnnn"
        date transaction_date
        bigint quotation_hd_id FK,UK
        bigint client_id FK
        bigint project_type_id FK
        bigint company_id FK
        varchar payment_type
        varchar vat_type
        decimal subtotal "20,6"
        decimal discount_total "20,6"
        decimal vat_amount "20,6"
        decimal grand_total "20,6"
        text notes "null"
        varchar close_reason "null, completed / manual"
        text close_notes "null"
        bigint status_id FK "order"
    }
    trans_sales_order_dt {
        bigint id PK
        bigint order_hd_id FK
        bigint quotation_dt_id FK
        bigint item_id FK
        bigint unit_id FK
        int qty
        decimal unit_price "20,6"
        decimal discount "20,6"
        decimal total_price "20,6"
        text notes "null"
    }
    trans_sales_term {
        bigint id PK
        bigint quotation_hd_id FK "disusun di quotation"
        bigint order_hd_id FK "null, diisi saat SO dibuat"
        int sequence "UK per quotation"
        varchar term_name "128"
        decimal percentage "5,2"
        decimal amount "20,6, dikunci di SO"
        tinyint progress_threshold "persen progress"
        bool is_retention
        text notes "null"
        bigint status_id FK "term"
    }

    ms_client ||--o{ trans_sales_quotation_hd : ""
    ms_project_type ||--o{ trans_sales_quotation_hd : ""
    ms_company ||--o{ trans_sales_quotation_hd : ""
    trans_sales_quotation_hd ||--|{ trans_sales_quotation_dt : "item"
    ms_item ||--o{ trans_sales_quotation_dt : ""
    ms_unit ||--o{ trans_sales_quotation_dt : ""
    trans_sales_quotation_hd ||--o{ trans_sales_term : "termin"
    trans_sales_quotation_hd ||--o| trans_sales_order_hd : "disetujui jadi"
    trans_sales_order_hd ||--|{ trans_sales_order_dt : "item (salinan)"
    trans_sales_quotation_dt ||--o{ trans_sales_order_dt : "asal"
    trans_sales_order_hd |o--o{ trans_sales_term : "termin terkunci"
```

Catatan Penjualan:

- `trans_sales_quotation_dt` dan `trans_sales_order_dt` tanpa status.
- Satu quotation paling banyak satu SO (`order_hd_id` unik). Termin tetap satu baris yang sama: dibuat di quotation, lalu `order_hd_id` diisi saat SO dibuat.
- Kolom `payment_status_id` di SO sudah dihapus (17 Oktober 2026).

## 4. Project

```mermaid
erDiagram
    trans_project_hd {
        bigint id PK
        varchar code UK "PRO/yy/mm/nnnn"
        date transaction_date
        bigint order_hd_id FK,UK
        bigint client_id FK
        bigint company_id FK
        bigint project_type_id FK
        bigint pic_employee_id FK
        varchar project_name "128"
        date start_date
        date end_date
        tinyint progress_percentage
        decimal progress_exact "5,2"
        text notes "null"
        bigint status_id FK "project"
    }
    trans_project_dt {
        bigint id PK
        bigint project_hd_id FK
        bigint parent_id FK "null, subtahap (restrict delete)"
        bigint project_workflow_id FK "null bila tahap manual"
        bigint planning_dt_id FK "null, asal planning (Konstruksi)"
        int sequence "UK per project"
        varchar work_name "128"
        json work_detail "null"
        tinyint progress_weight
        date start_date "null"
        date end_date "null"
        date checked_at "null, tanggal dicentang (Konstruksi)"
        bigint checked_by FK "null, users"
        text notes "null"
        bool editable "kunci tahap"
        bigint status_id FK "project_dt"
    }
    trans_project_monitoring {
        bigint id PK
        bigint project_hd_id FK
        bigint project_dt_id FK "null bila perubahan level project"
        bigint status_before_id FK "ms_status"
        bigint status_after_id FK "ms_status"
        varchar log_type "status / override / rework / planning"
        tinyint progress_before
        tinyint progress_after
        text notes "null"
        bigint created_by FK "users"
        timestamp created_at
    }
    trans_project_issue {
        bigint id PK
        bigint project_hd_id FK
        bigint project_dt_id FK "null"
        date issue_date
        text description
        varchar raised_by_role "null, role pencatat"
        datetime resolved_at "null"
        bigint resolved_by FK "null, users"
        text resolution_notes "null"
        bigint status_id FK "project_issue"
    }

    trans_sales_order_hd ||--o| trans_project_hd : "dibuatkan"
    ms_client ||--o{ trans_project_hd : ""
    ms_company ||--o{ trans_project_hd : ""
    ms_project_type ||--o{ trans_project_hd : ""
    ms_employee ||--o{ trans_project_hd : "PIC"
    trans_project_hd ||--o{ trans_project_dt : "tahap"
    trans_project_dt |o--o{ trans_project_dt : "subtahap"
    ms_project_workflow |o--o{ trans_project_dt : "disalin dari"
    users |o--o{ trans_project_dt : "mencentang"
    trans_project_hd ||--o{ trans_project_monitoring : "log"
    trans_project_dt |o--o{ trans_project_monitoring : ""
    users ||--o{ trans_project_monitoring : "pencatat"
    trans_project_hd ||--o{ trans_project_issue : "kendala"
    trans_project_dt |o--o{ trans_project_issue : "tahap terkait"
    users |o--o{ trans_project_issue : "menyelesaikan"
    trans_project_issue ||--o{ ms_document : "lampiran (morph project_issue)"
```

Catatan Project:

- `trans_project_monitoring` append-only: tanpa `status_id`, `updated_*`, `deleted_*`, dan soft delete.
- Project Support Service tidak memakai `trans_project_dt`; progresnya dari jumlah periode layanan yang ditutup.
- Kendala terbuka membuat project berstatus Terkendala, untuk semua tipe project.

## 5. Konstruksi (planning, tahap bertingkat)

```mermaid
erDiagram
    trans_project_planning_hd {
        bigint id PK
        bigint project_hd_id FK
        smallint version "UK per project, revisi = versi baru"
        datetime finalized_at "null"
        bigint finalized_by FK "null, users"
        text notes "null"
        text revision_reason "null, versi 2 dst."
        bigint status_id FK "planning"
    }
    trans_project_planning_dt {
        bigint id PK
        bigint planning_hd_id FK
        bigint parent_id FK "null, subtahap (cascade delete)"
        bigint revised_from_id FK "null, baris versi sebelumnya"
        bigint project_workflow_id FK "null"
        smallint sequence "UK per planning"
        varchar work_name "128"
        json work_detail "null"
        tinyint progress_weight
        date start_date "null"
        date end_date "null"
        text notes "null"
    }

    trans_project_hd ||--o{ trans_project_planning_hd : "versi planning"
    users |o--o{ trans_project_planning_hd : "finalisasi"
    trans_project_planning_hd ||--o{ trans_project_planning_dt : "tahap"
    trans_project_planning_dt |o--o{ trans_project_planning_dt : "subtahap"
    trans_project_planning_dt |o--o{ trans_project_planning_dt : "revisi dari"
    ms_project_workflow |o--o{ trans_project_planning_dt : "disalin dari"
    trans_project_planning_dt |o--o| trans_project_dt : "jadi tahap pelaksanaan"
```

Catatan Konstruksi:

- `trans_project_planning_dt` tanpa status.
- Model `TransProjectHd` membaca tiga planning: `planning` (versi terbaru), `finalPlanning` (versi Final terbaru), dan `baselinePlanning` (versi 1). Kurva S membandingkan rencana dari planning dengan realisasi dari `trans_project_dt` yang dicentang.
- Kurva S, Gantt, dan grid jadwal dihitung saat ditampilkan; tidak ada tabel sendiri.
- Progres project disimpan dua kali oleh `RecalculateProjectProgressService`: `progress_percentage` (bilangan bulat, dibulatkan ke bawah) dipakai untuk ambang termin dan monitoring; `progress_exact` (desimal, mis. 7,5) dipakai untuk tampilan dan urutan tabel. Untuk Konsultan dan Support Service nilainya sama.

## 6. Support Service (kontrak, periode, LKH)

```mermaid
erDiagram
    trans_service_contract {
        bigint id PK
        varchar code UK "SVC/yy/mm/nnnn"
        date transaction_date
        bigint project_hd_id FK,UK
        varchar location "255, lokasi IPAL"
        varchar service_type "full / half"
        json service_days "null, hari layanan (Half)"
        date start_date "tanggal 1"
        date end_date
        smallint period_count "jumlah bulan, sama dengan jumlah termin SO"
        bigint supervisor_employee_id FK "null"
        date renewal_reminder_date
        datetime renewal_reminded_at "null, diisi job pengingat"
        text notes "null"
        bigint status_id FK "service_contract"
    }
    trans_service_contract_operator {
        bigint id PK
        bigint contract_id FK
        bigint employee_id FK
        bool is_primary
        date start_date
        date end_date "null"
        text notes "null"
    }
    trans_service_period {
        bigint id PK
        bigint contract_id FK
        smallint period_no "UK per kontrak"
        date start_date "awal bulan"
        date end_date "akhir bulan"
        bigint sales_term_id FK,UK "termin bulanan"
        varchar signed_file_path "null, laporan bertanda tangan"
        varchar customer_signer_name "null"
        varchar customer_signer_position "null"
        bigint closed_by FK "null, users"
        datetime closed_at "null"
        text notes "null"
        bigint status_id FK "service_period"
    }
    trans_service_daily_hd {
        bigint id PK
        bigint contract_id FK
        bigint period_id FK
        date report_date "UK per kontrak"
        bigint operator_employee_id FK
        text notes "null"
        datetime submitted_at "null"
        bigint verified_by FK "null, users"
        datetime verified_at "null"
        text rejected_reason "null"
        bigint rejected_by FK "null, users"
        datetime rejected_at "null"
        bigint status_id FK "service_daily"
    }
    trans_service_daily_dt {
        bigint id PK
        bigint daily_hd_id FK "cascade delete"
        bigint checklist_dt_id FK "null untuk Pekerjaan Lain, UK per LKH"
        varchar section "salinan"
        varchar group_name "null, salinan"
        smallint group_sequence
        bool is_single_row
        varchar task_name "255, salinan atau isian operator"
        smallint sequence
        varchar condition "null, N / K / R"
        varchar work_status "null, S / B"
        text remarks "null"
    }

    trans_project_hd ||--o| trans_service_contract : "kontrak layanan"
    ms_employee |o--o{ trans_service_contract : "supervisor"
    trans_service_contract ||--o{ trans_service_contract_operator : "operator"
    ms_employee ||--o{ trans_service_contract_operator : ""
    trans_service_contract ||--|{ trans_service_period : "periode bulanan"
    trans_sales_term ||--o| trans_service_period : "ditagih per periode"
    users |o--o{ trans_service_period : "menutup"
    trans_service_contract ||--o{ trans_service_daily_hd : "LKH"
    trans_service_period ||--o{ trans_service_daily_hd : "LKH"
    ms_employee ||--o{ trans_service_daily_hd : "operator"
    users |o--o{ trans_service_daily_hd : "verifikasi / tolak"
    trans_service_daily_hd ||--|{ trans_service_daily_dt : "baris pekerjaan"
    ms_service_checklist_dt |o--o{ trans_service_daily_dt : "disalin dari"
    trans_service_daily_hd ||--o{ ms_document : "foto / hasil lab (morph service_daily)"
```

Catatan Support Service:

- `trans_service_contract_operator` dan `trans_service_daily_dt` tanpa status.
- Kolom `section`, `group_name`, `task_name` di `trans_service_daily_dt` adalah salinan master saat LKH dibuat, supaya LKH lama tidak berubah bila master diubah.
- Laporan Pemeliharaan per periode disusun dari LKH terverifikasi saat dicetak; tidak ada tabel sendiri.

## 7. Keuangan (Invoice, Pembayaran)

```mermaid
erDiagram
    trans_sales_invoice_hd {
        bigint id PK
        varchar code UK "INV/yy/mm/nnnn"
        date transaction_date
        bigint order_hd_id FK
        bigint project_hd_id FK "null di skema, selalu terisi di alur sekarang"
        bigint quotation_hd_id FK
        bigint client_id FK
        bigint company_id FK
        bigint bank_account_id FK
        date due_date
        decimal subtotal "20,6"
        varchar vat_type
        decimal vat_amount "20,6"
        decimal grand_total "20,6"
        text notes "null"
        bigint status_id FK "invoice"
    }
    trans_sales_invoice_dt {
        bigint id PK
        bigint invoice_hd_id FK
        bigint sales_term_id FK "UK bersama invoice_hd_id"
        int sequence
        text description "null"
        decimal percentage "5,2"
        decimal amount "20,6"
    }
    trans_sales_payment {
        bigint id PK
        varchar code UK "PAY/yy/mm/nnnn"
        date transaction_date
        bigint invoice_hd_id FK
        decimal amount "20,6"
        varchar payment_method "cash / transfer / giro"
        varchar reference_no "null"
        varchar payment_proof "null, berkas"
        text notes "null"
        bigint status_id FK "payment"
    }

    trans_sales_order_hd ||--o{ trans_sales_invoice_hd : ""
    trans_project_hd |o--o{ trans_sales_invoice_hd : ""
    trans_sales_quotation_hd ||--o{ trans_sales_invoice_hd : ""
    ms_client ||--o{ trans_sales_invoice_hd : ""
    ms_company ||--o{ trans_sales_invoice_hd : ""
    ms_bank_account ||--o{ trans_sales_invoice_hd : "rekening tujuan"
    trans_sales_invoice_hd ||--|{ trans_sales_invoice_dt : "termin ditagih"
    trans_sales_term ||--o{ trans_sales_invoice_dt : "ditagih di"
    trans_sales_invoice_hd ||--o{ trans_sales_payment : "pembayaran"
```

Catatan Keuangan:

- `trans_sales_invoice_dt` tanpa status.
- Satu termin bisa muncul di lebih dari satu invoice bila invoice sebelumnya dibatalkan (Void); di satu invoice termin tidak boleh dobel.
- Kwitansi dicetak dari pembayaran terkonfirmasi; tidak ada tabel sendiri.

## 8. BAST

```mermaid
erDiagram
    trans_bast {
        bigint id PK
        varchar code UK
        date transaction_date
        varchar ref_type "polymorphic, saat ini hanya project"
        bigint ref_id
        bigint project_dt_id FK "null, BAST per tahap"
        bigint client_id FK
        varchar work_name "255"
        date period_start "null"
        date period_end "null"
        text work_report "null"
        varchar place "128"
        bigint handover_by FK "ms_employee"
        varchar receiver_name "128, pihak klien"
        varchar receiver_position "null"
        varchar signed_file_path "null"
        text notes "null"
        bigint template_id FK "null = BAST Langsung"
        varchar document_title "null, salinan judul template"
        bigint status_id FK "bast"
    }
    trans_bast_dt {
        bigint id PK
        bigint bast_id FK
        bigint bast_item_id FK
        smallint sequence "unik per BAST"
        varchar question "salinan butir"
        boolean is_required
        boolean allow_photo
        varchar answer "null, ya atau tidak"
        text notes "null"
        varchar photo_path "null"
    }
    ms_bast_item {
        bigint id PK
        varchar code UK "BI0001"
        varchar question
        text description "null"
        boolean allow_photo
    }
    ms_bast_template {
        bigint id PK
        varchar code UK
        varchar name
        bigint project_type_id FK "null di DB, wajib di form"
        varchar document_title
        text description "null"
    }
    ms_bast_template_dt {
        bigint id PK
        bigint template_id FK
        bigint bast_item_id FK
        smallint sequence
        boolean is_required
    }

    ms_bast_template ||--o{ ms_bast_template_dt : "butir"
    ms_bast_item ||--o{ ms_bast_template_dt : ""
    ms_project_type ||--o{ ms_bast_template : ""
    ms_bast_template |o--o{ trans_bast : "disalin saat dibuat"
    trans_bast ||--o{ trans_bast_dt : "butir dan isian"
    ms_bast_item ||--o{ trans_bast_dt : ""
    trans_project_hd ||--o{ trans_bast : "BAST (morph project)"
    trans_project_dt |o--o{ trans_bast : "tahap terkait"
    ms_client ||--o{ trans_bast : ""
    ms_employee ||--o{ trans_bast : "yang menyerahkan"
```

Catatan BAST:

- Tidak ada FK untuk `ref_type/ref_id`. Service hanya membuat BAST dari project Konsultan atau Konstruksi; project Support Service ditolak ("Project Support Service tidak memakai BAST…").

## 9. Status per tipe

Isi `ms_status` dibangun `StatusSeeder` dari enum `app/Enums/Status/*`. Kode dipakai logika aplikasi; nama boleh diubah. Diagram transisi ada di dokumen state diagram (menyusul).

| Tipe (`ms_status.type`) | Tabel | Kode (label) |
| --- | --- | --- |
| `quotation` | `trans_sales_quotation_hd` | `draft` (Draft), `sent` (Dikirim), `approved` (Disetujui), `rejected` (Ditolak) |
| `order` | `trans_sales_order_hd` | `open` (Berjalan), `closed` (Selesai) + `close_reason`: `completed` (Selesai) / `manual` (Dibatalkan) |
| `term` | `trans_sales_term` | `draft` (Draft), `pending` (Menunggu), `ready_to_bill` (Siap Ditagih), `invoiced` (Sudah Ditagih), `paid` (Lunas) |
| `project` | `trans_project_hd` | `on_progress` (Berjalan), `blocked` (Terkendala), `completed` (Selesai), `cancelled` (Dibatalkan) |
| `project_dt` | `trans_project_dt` | `draft` (Belum Dimulai), `on_progress` (Sedang Dikerjakan), `completed` (Selesai), `blocked` (Terkendala) |
| `project_issue` | `trans_project_issue` | `open` (Terbuka), `resolved` (Terselesaikan) |
| `planning` | `trans_project_planning_hd` | `draft` (Draft), `final` (Final) |
| `invoice` | `trans_sales_invoice_hd` | `unpaid` (Belum Dibayar), `paid` (Lunas), `void` (Dibatalkan) |
| `payment` | `trans_sales_payment` | `pending` (Menunggu Verifikasi), `confirmed` (Terkonfirmasi), `rejected` (Ditolak) |
| `bast` | `trans_bast` | `draft` (Draft), `complete` (Lengkap), `signed` (Ditandatangani) |
| `service_contract` | `trans_service_contract` | `active` (Aktif), `ended` (Berakhir) |
| `service_period` | `trans_service_period` | `scheduled` (Terjadwal), `running` (Berjalan), `closed` (Ditutup) |
| `service_daily` | `trans_service_daily_hd` | `draft` (Draft), `submitted` (Dikirim), `verified` (Diverifikasi), `rejected` (Ditolak) |

Status lama yang tidak ada lagi di enum dinonaktifkan seeder (`active = false`), tidak dihapus; tipe `order_payment` juga dinonaktifkan.

## 10. Tabel sistem dan paket

Tidak digambar sebagai relasi domain:

| Tabel | Isi |
| --- | --- |
| `sys_code_sequence` | Penomoran otomatis per `prefix` + tahun + bulan (QUO, SO, PRO, INV, PAY, SVC, BAST, kode master). Unik `(prefix, year, month)`. |
| `sys_import_log` | Riwayat import Excel: `imported_by → users`, entitas, nama file, jumlah baris sukses/gagal, `errors` JSON. |
| `sys_error_log` | Log error aplikasi: level, pesan, URL, `user_id → users` (null on delete), trace dan context JSON. |
| `activity_log` | Spatie Activitylog: subjek dan pelaku polymorphic, perubahan atribut JSON. Mencatat master dan semua transaksi (project, tahap, planning, kendala, BAST, SO, termin, invoice, pembayaran, kontrak, operator, periode, LKH). Entri lebih tua dari 365 hari dihapus mingguan (`activitylog:clean`). |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Spatie Permission + Filament Shield. |
| `cache`, `jobs`, `sessions`, `password_reset_tokens` dan sejenisnya | Bawaan Laravel. |
