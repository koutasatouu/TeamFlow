# ERD TeamFlow

Rancangan basis data untuk PostgreSQL (Neon). Ada 16 tabel yang dikelompokkan menurut kebutuhannya, supaya bisa dibangun bertahap sesuai milestone. Syarat minimal dari mata kuliah adalah 3 tabel berelasi, dan bagian inti saja sudah melewatinya.

## Diagram

```mermaid
erDiagram
    USERS ||--o{ REFRESH_TOKENS : "punya sesi"
    USERS ||--o{ PROJECTS : "memiliki"
    USERS ||--o{ PROJECT_MEMBERS : "bergabung"
    PROJECTS ||--o{ PROJECT_MEMBERS : "beranggota"
    PROJECTS ||--o{ PROJECT_INVITATIONS : "mengundang"
    USERS ||--o{ PROJECT_INVITATIONS : "pengundang"

    PROJECTS ||--o{ BOARD_COLUMNS : "punya kolom"
    PROJECTS ||--o{ TASKS : "berisi"
    BOARD_COLUMNS ||--o{ TASKS : "menampung"
    USERS ||--o{ TASKS : "pembuat"

    TASKS ||--o{ TASK_ASSIGNEES : "ditugaskan"
    USERS ||--o{ TASK_ASSIGNEES : "penanggung jawab"
    TASKS ||--o{ TASK_DEPENDENCIES : "bergantung pada"
    TASKS ||--o{ TASK_DEPENDENCIES : "prasyarat dari"
    TASKS ||--o{ CHECKLIST_ITEMS : "punya checklist"
    PROJECTS ||--o{ LABELS : "punya label"
    TASKS ||--o{ TASK_LABELS : "diberi label"
    LABELS ||--o{ TASK_LABELS : "dipakai"

    TASKS ||--o{ COMMENTS : "dikomentari"
    USERS ||--o{ COMMENTS : "menulis"
    COMMENTS ||--o{ COMMENTS : "dibalas"

    USERS ||--o{ NOTIFICATIONS : "menerima"
    PROJECTS ||--o{ NOTIFICATIONS : "asal"
    USERS ||--o{ ACTIVITY_LOGS : "melakukan"
    PROJECTS ||--o{ ACTIVITY_LOGS : "tercatat di"
    PROJECTS ||--o{ CONTRIBUTION_SNAPSHOTS : "dilaporkan"
    USERS ||--o{ CONTRIBUTION_SNAPSHOTS : "dinilai"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        boolean is_active
        int token_version
        timestamp last_login_at
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    REFRESH_TOKENS {
        bigint id PK
        bigint user_id FK
        varchar token_hash UK
        varchar user_agent
        varchar ip_address
        timestamp expires_at
        timestamp revoked_at
        timestamp created_at
    }

    PROJECTS {
        bigint id PK
        bigint owner_id FK
        varchar name
        text description
        varchar status "active, archived"
        date start_date
        date deadline
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    PROJECT_MEMBERS {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        varchar role "owner, member, viewer"
        timestamp joined_at
    }

    PROJECT_INVITATIONS {
        bigint id PK
        bigint project_id FK
        bigint invited_by FK
        varchar email
        varchar role "member, viewer"
        varchar token_hash UK
        timestamp expires_at
        timestamp accepted_at
        timestamp created_at
    }

    BOARD_COLUMNS {
        bigint id PK
        bigint project_id FK
        varchar name
        int position
        boolean is_done_column
    }

    TASKS {
        bigint id PK
        bigint project_id FK
        bigint column_id FK
        bigint created_by FK
        bigint completed_by FK
        varchar title
        text description
        varchar priority "low, medium, high, urgent"
        int weight "bobot 1 sampai 5"
        int position
        date due_date
        timestamp started_at
        timestamp completed_at
        timestamp deleted_at
        timestamp created_at
        timestamp updated_at
    }

    TASK_ASSIGNEES {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        bigint assigned_by FK
        timestamp assigned_at
    }

    TASK_DEPENDENCIES {
        bigint id PK
        bigint task_id FK "task yang menunggu"
        bigint depends_on_task_id FK "task prasyarat"
        timestamp created_at
    }

    CHECKLIST_ITEMS {
        bigint id PK
        bigint task_id FK
        bigint done_by FK
        varchar content
        boolean is_done
        int position
    }

    LABELS {
        bigint id PK
        bigint project_id FK
        varchar name
        varchar color
    }

    TASK_LABELS {
        bigint task_id PK, FK
        bigint label_id PK, FK
    }

    COMMENTS {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        bigint parent_id FK "balasan, boleh kosong"
        text body
        timestamp edited_at
        timestamp deleted_at
        timestamp created_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint project_id FK
        varchar type
        jsonb data
        timestamp read_at
        timestamp created_at
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        bigint project_id FK
        varchar subject_type
        bigint subject_id
        varchar action
        text description
        jsonb properties
        varchar ip_address
        timestamp created_at
    }

    CONTRIBUTION_SNAPSHOTS {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
        date period_start
        date period_end
        int tasks_completed
        int tasks_on_time
        int weight_completed
        int comments_count
        decimal score
        timestamp generated_at
    }
```

## Kelompok tabel dan urutan membangunnya

| Kelompok | Tabel | Dibuat di |
|---|---|---|
| **Inti** | `users`, `refresh_tokens`, `projects`, `project_members`, `board_columns`, `tasks`, `comments`, `activity_logs` | Milestone 1–2 |
| **Inovasi** | `task_dependencies`, `task_assignees`, `contribution_snapshots` | Milestone 2–3 |
| **Pendukung** | `checklist_items`, `labels`, `task_labels`, `project_invitations`, `notifications` | Milestone 3, kalau waktu cukup |

Migration untuk semua tabel boleh dibuat di Milestone 1 agar ERD dan database cocok, tapi endpoint dan UI-nya dikerjakan sesuai kelompok di atas. Kalau waktu mepet, kelompok Pendukung bisa dipotong tanpa merusak fitur utama.

## Catatan rancangan

**Autentikasi**
- `users.token_version` dinaikkan saat logout atau ganti password. Token lama yang membawa versi lama langsung ditolak.
- `refresh_tokens` hanya menyimpan hash token, tidak pernah token aslinya.
- `deleted_at` dipakai sebagai soft delete pada `users`, `projects`, `tasks`, dan `comments`.

**Peran**
- Peran ada di `project_members.role`, bukan di `users`. Satu orang bisa menjadi owner di satu project dan viewer di project lain.
- Pasangan `(project_id, user_id)` harus unik.
- `projects.owner_id` dipakai untuk pemilik awal, dan owner juga punya baris di `project_members`.

**Papan kanban**
- Kolom disimpan di `board_columns`, bukan enum status, supaya tim bisa menambah atau mengganti nama kolom.
- Kolom dengan `is_done_column = true` menandai task selesai. Saat task dipindah ke sana, `completed_at` dan `completed_by` terisi.
- `position` dipakai untuk urutan kolom dan urutan task dalam kolom.

**Dependensi task**
- `task_dependencies` adalah relasi task ke task. Tambahkan constraint unik `(task_id, depends_on_task_id)` dan `CHECK (task_id <> depends_on_task_id)`.
- Deteksi siklus (A butuh B, B butuh A) dilakukan di aplikasi, bukan di database. Ini bagus untuk diangkat sebagai skenario error 422 di Postman.
- Task tidak bisa dipindah ke kolom selesai selama prasyaratnya belum selesai.

**Laporan kontribusi**
- `tasks.weight`, `due_date`, dan `completed_at` adalah bahan hitungannya. Task dianggap tepat waktu jika `completed_at <= due_date`.
- Pada awalnya laporan cukup dihitung langsung dengan query agregasi dari `tasks`, `task_assignees`, dan `comments`.
- `contribution_snapshots` baru dipakai kalau tim ingin menyimpan riwayat laporan per periode, misalnya mingguan.

**Log dan notifikasi**
- `activity_logs` memakai pola `subject_type` + `subject_id` agar satu tabel bisa mencatat aksi pada task, komentar, atau anggota. Kolom `properties` (jsonb) menyimpan nilai sebelum dan sesudah perubahan.
- `notifications.data` bertipe jsonb supaya isi pesan fleksibel.

**Tipe data di PostgreSQL**
- Kolom seperti `role`, `status`, dan `priority` memakai `varchar` dengan `CHECK` atau validasi di Laravel, bukan tipe `ENUM`, karena lebih mudah diubah lewat migration.
- Gunakan `foreignId()->constrained()` di migration, dan tentukan aturan hapus di tiap relasi: `cascadeOnDelete()` untuk data turunan seperti komentar dan checklist, `restrictOnDelete()` untuk `owner_id`.

**Indeks yang disarankan**
- `tasks (project_id, column_id, position)` untuk memuat papan.
- `tasks (project_id, due_date)` untuk laporan dan tenggat.
- `activity_logs (project_id, created_at)` dan `notifications (user_id, read_at)`.
- Semua foreign key yang sering di-join.

## Contoh query laporan kontribusi

```sql
SELECT u.id,
       u.name,
       COUNT(t.id)                                          AS tasks_completed,
       COUNT(t.id) FILTER (WHERE t.completed_at::date <= t.due_date) AS tasks_on_time,
       COALESCE(SUM(t.weight), 0)                           AS weight_completed
FROM task_assignees ta
JOIN users u ON u.id = ta.user_id
JOIN tasks t ON t.id = ta.task_id
WHERE t.project_id = :project_id
  AND t.completed_at IS NOT NULL
  AND t.deleted_at IS NULL
GROUP BY u.id, u.name
ORDER BY weight_completed DESC;
```
