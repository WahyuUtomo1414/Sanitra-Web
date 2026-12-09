# Deployment Docker — Server Proxmox Sanitra

**Tanggal:** 6 Desember 2026

Panduan menjalankan Sanitra di server milik klien (Proxmox) dengan Docker Compose, untuk dua lingkungan:
**staging** dan **production**, dibedakan dengan subdomain. Hosting biasa (Hostinger) tetap memakai
[deployment.md](panduan/deployment.md).

## 1. Arsitektur

```
Internet
  → Cloudflare (DNS + SSL + Access)
  → Cloudflare Tunnel (tanpa IP publik, tanpa buka port)
  → Server fisik Proxmox (8 CPU, RAM 32 GB)
      → VM Debian 12
          → /opt/sanitra/production   (docker compose, project sanitra-production)
          → /opt/sanitra/staging      (docker compose, project sanitra-staging)
```

Tiap lingkungan berisi service berikut (`compose.yaml`):

| Service | Image | Fungsi |
|---|---|---|
| `app` | Build `Dockerfile` target `app` (PHP 8.4-FPM) | Laravel + Filament |
| `nginx` | Build `Dockerfile` target `web` (nginx:1.27-alpine) | Web server, file statis, upload publik |
| `queue` | Image `app`, `php artisan queue:work` | Antrean (Redis) |
| `scheduler` | Image `app`, `php artisan schedule:work` | Pengganti cron: 5 jadwal di `routes/console.php` |
| `db` | `mysql:8.4`, volume persisten, port **tidak** dibuka ke host | Database |
| `redis` | `redis:7-alpine`, AOF aktif | Cache, session, antrean, lock |
| `cloudflared` | `cloudflare/cloudflared`, profile `tunnel` | Jalur masuk dari Cloudflare |
| `mailpit` | `axllent/mailpit`, profile `mail` | Khusus staging: email ditangkap, tidak terkirim ke orang |

Staging dan production benar-benar terpisah: database, volume file, Redis, dan tunnel masing-masing.
Tidak ada port yang dibuka ke internet; satu-satunya jalan masuk adalah tunnel.

### Penyesuaian dari rancangan awal

| Rancangan | Dipakai | Alasan |
|---|---|---|
| `php:8.3-fpm` | `php:8.4-fpm` | Development dan pengujian memakai PHP 8.4 |
| Horizon | `queue:work` biasa | Horizon = paket Composer baru; antrean aplikasi saat ini ringan (email dikirim langsung). Bisa ditambah nanti |
| Satu `cloudflared` | Satu tunnel per lingkungan | Staging bisa dimatikan/diganti tanpa menyentuh production |
| — | `mailpit` untuk staging | Uji alur email di staging tanpa mengirim ke klien sungguhan |
| Stage node | Tetap ada | Hanya untuk halaman non-panel; panel Filament tidak memakai Vite |

## 2. Spesifikasi VM (diminta ke klien)

| Item | Spesifikasi |
|---|---|
| Hypervisor | Proxmox (sudah terpasang) |
| Jenis | **VM** (bukan LXC) |
| OS | Debian 12 (atau 13), minimal install + SSH |
| vCPU | 6 (host punya 8 thread) |
| RAM | 12–16 GB (host 32 GB; cukup 8 GB di awal) |
| Storage | Minimal 100 GB SSD. Root host hanya ~94 GB; pastikan VM memakai storage `local-lvm` dan cek kapasitasnya |
| Internet | Stabil, **tidak perlu IP publik** |
| Guest agent | `qemu-guest-agent` aktif, opsi QEMU Guest Agent di Proxmox dicentang |
| Backup Proxmox | Jadwal `vzdump` VM mingguan ke storage lain (di luar disk VM) |

Perkiraan pemakaian kedua lingkungan sekaligus: RAM ±3–4 GB, disk ±10 GB awal + data upload.

## 3. Domain (Rumahweb) ke Cloudflare

Cloudflare Tunnel butuh DNS domain dikelola Cloudflare (paket Free cukup).

1. Buat akun Cloudflare, **Add a site** → masukkan domain → pilih paket Free.
2. Cloudflare memindai record DNS lama. Cocokkan dengan DNS di Rumahweb (terutama record **MX** dan
   **TXT/SPF** email kantor) agar email tidak putus.
3. Di Clientzone Rumahweb → Domain → **Ubah Nameserver** → isi dua nameserver yang diberikan Cloudflare.
4. Tunggu status domain di Cloudflare jadi **Active** (biasanya < 1 jam, maks. 24 jam).
5. SSL/TLS → mode **Full**. Edge Certificates → **Always Use HTTPS** aktif.

Subdomain yang disarankan (contoh): `erp.<domain>` untuk production, `staging-erp.<domain>` untuk staging.

## 4. Menyiapkan VM (sekali)

Login SSH sebagai root ke VM:

```sh
apt update && apt -y upgrade
apt -y install qemu-guest-agent git curl ufw unattended-upgrades
systemctl enable --now qemu-guest-agent

# Docker Engine resmi
curl -fsSL https://get.docker.com | sh
systemctl enable --now docker

# Firewall: hanya SSH dari jaringan lokal kantor; web masuk lewat tunnel (koneksi keluar)
ufw default deny incoming
ufw default allow outgoing
ufw allow from <subnet-lan-kantor> to any port 22 proto tcp
ufw enable

# User deploy (tanpa login root)
adduser deploy && usermod -aG docker deploy
mkdir -p /opt/sanitra/backups && chown -R deploy:deploy /opt/sanitra
```

> Docker menulis aturan iptables sendiri dan bisa melewati ufw untuk port yang di-publish. `compose.yaml`
> sengaja **tidak** mem-publish port apa pun, jadi tidak ada yang terbuka.

## 5. Cloudflare Tunnel (sekali per lingkungan)

Cloudflare Zero Trust → **Networks → Tunnels → Create a tunnel** → Cloudflared:

1. Nama: `sanitra-production` (ulangi untuk `sanitra-staging`).
2. Salin **token** (string panjang setelah `--token`) → isi `TUNNEL_TOKEN` di `.env` lingkungan itu.
   Abaikan perintah instalasi; cloudflared sudah ada di compose.
3. **Public Hostname**: subdomain lingkungan itu → Service `HTTP` → URL `nginx:80`.

Staging sebaiknya dikunci: Zero Trust → **Access → Applications → Self-hosted** → hostname staging →
policy *Allow* email tim (kode OTP ke email). Production tidak dikunci Access (karyawan login biasa).

## 6. Deploy pertama

Sebagai user `deploy`, untuk production (staging sama, ganti nama folder dan nilai `.env`):

```sh
cd /opt/sanitra
git clone <url-repo> production
cd production
git checkout main                 # production bisa memakai tag rilis, mis. git checkout v1.0.0

cp .env.docker.example .env
nano .env                         # isi semua nilai <...>, lihat tabel di bawah
chmod 600 .env

docker compose build
docker compose run --rm --no-deps app php artisan key:generate --show   # salin hasilnya ke APP_KEY di .env
docker compose up -d
docker compose ps                 # semua service "running"/"healthy"
```

Isi `.env` yang berbeda per lingkungan:

| Variabel | production | staging |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `sanitra-production` | `sanitra-staging` |
| `COMPOSE_PROFILES` | `tunnel` | `tunnel,mail` |
| `TUNNEL_TOKEN` | token tunnel production | token tunnel staging |
| `APP_ENV` | `production` | `staging` |
| `APP_URL` | `https://erp.<domain>` | `https://staging-erp.<domain>` |
| `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | dibuat baru | dibuat baru (jangan sama dengan production) |
| `MAIL_*` | SMTP kantor | `MAIL_HOST=mailpit`, `MAIL_PORT=1025`, user/password `null` |

`APP_DEBUG` selalu `false` di kedua lingkungan.

### Migrasi dan data awal (dijalankan pemilik project)

```sh
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=SanitraMasterSeeder --force
```

- **Production:** hanya seeder master. Seeder E2E/sampel (`E2eSupportServiceSeeder`,
  `E2eKonstruksiRingkasSeeder`, `KonstruksiSampleSeeder`, `SanitraTransactionSampleSeeder`, dll.)
  **tidak boleh** dijalankan. Setelah login pertama, ganti password akun seed bawaan.
- Perintah `migrate:fresh`, `migrate:refresh`, `db:wipe` tidak dipakai di server mana pun.

Cek akhir: buka subdomain, login, lalu `docker compose exec app php artisan schedule:list` (6 jadwal).

## 7. Deploy pembaruan

```sh
cd /opt/sanitra/production
git pull                          # atau git fetch --tags && git checkout v1.0.1
docker compose build
docker compose up -d              # container diganti; volume db/storage/redis tetap
docker compose exec app php artisan migrate --force    # hanya bila ada migration baru
docker image prune -f
```

Container `app`, `queue`, dan `scheduler` membuat cache config/route/view sendiri saat start
(`docker/entrypoint.sh`), jadi tidak perlu `optimize:clear` manual. Mengubah `.env` cukup diikuti
`docker compose up -d` (container dibuat ulang dengan nilai baru).

Urutan yang disarankan: deploy ke **staging** dulu, uji, baru production.

## 8. Backup dan restore

Otomatis harian lewat cron VM (user `deploy`, `crontab -e`):

```sh
30 1 * * * cd /opt/sanitra/production && ./docker/backup.sh >> /opt/sanitra/backups/backup.log 2>&1
45 1 * * * cd /opt/sanitra/staging && BACKUP_KEEP_DAYS=7 ./docker/backup.sh >> /opt/sanitra/backups/backup.log 2>&1
```

Hasil per hari: `database.sql.gz` + `storage-app.tar.gz` di `/opt/sanitra/backups/<project>/<tanggal>/`,
disimpan 14 hari. Salin rutin ke luar server (NAS kantor / Google Drive dengan `rclone`) — backup di
disk yang sama tidak menolong bila disknya rusak.

Restore (contoh ke staging, untuk menguji backup production):

```sh
cd /opt/sanitra/staging
gunzip -c /opt/sanitra/backups/sanitra-production/<tanggal>/database.sql.gz \
  | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
docker compose exec -T app tar -C /var/www/html/storage -xzf - \
  < /opt/sanitra/backups/sanitra-production/<tanggal>/storage-app.tar.gz
```

Uji restore minimal sekali sebelum go-live.

## 9. Operasional harian

| Perlu | Perintah (di folder lingkungan) |
|---|---|
| Status service | `docker compose ps` |
| Log aplikasi | `docker compose exec app tail -n 100 storage/logs/laravel-$(date +%F).log` |
| Log Nginx / PHP | `docker compose logs --tail=100 nginx app` |
| Artisan | `docker compose exec app php artisan <perintah>` |
| Email staging (Mailpit) | Tambahkan Public Hostname di tunnel staging, mis. `mail-staging-erp.<domain>` → `HTTP` `mailpit:8025`, dan masukkan hostname itu ke aplikasi Cloudflare Access staging |
| Restart | `docker compose restart app nginx` |
| Mode perawatan | `docker compose exec app php artisan down` / `up` |

Error aplikasi juga tercatat di menu **Log Error** panel (lihat [log-dan-jadwal.md](teknis/log-dan-jadwal.md)).

## 10. Uji di laptop

Untuk mencoba image sebelum dipasang di server. Kode tidak di-mount ke container, sehingga cache artisan
di container tidak menyentuh `bootstrap/cache` laptop, dan database container terpisah dari MySQL lokal.

```sh
cp .env.docker.example docker/local.env      # lalu ubah: COMPOSE_PROJECT_NAME=sanitra-local,
                                             # COMPOSE_PROFILES=mail, APP_URL=http://localhost:8090,
                                             # SESSION_SECURE_COOKIE=false, MAIL_HOST=mailpit, MAIL_PORT=1025,
                                             # isi APP_KEY/password, dan tambahkan APP_ENV_FILE=docker/local.env
alias dc='docker compose --env-file docker/local.env -f compose.yaml -f compose.local.yaml'
dc up -d --build
dc exec app php artisan migrate --force
dc exec app php artisan db:seed --class=SanitraMasterSeeder --force
```

Aplikasi di <http://localhost:8090>, Mailpit di <http://localhost:8025>. Selesai: `dc down`
(tambahkan `-v` untuk menghapus database dan file uji). `docker/*.env` tidak ikut git.

Test otomatis tetap memakai Playwright dengan SQLite sementara ([testing-safety.md](testing-safety.md)),
bukan container ini.
