# BEACON — Secondary Server Configuration (SERVER2)

## Device Profile

| Item | Value |
|---|---|
| Role | Standby / backup (read-only) |
| Computer name | SERVER2 |
| IP address | 10.19.105.305 (automatic / DHCP, not static) |
| Subnet | 10.19.105.0/24 |
| Primary partner | SERVER1 — 10.19.105.205 |
| Operating system | Windows 10 / 11 |
| PostgreSQL version | 18 (must match SERVER1) |
| PostgreSQL port | 5432 |
| PostgreSQL service | postgresql-x64-18 |
| Data directory | C:\Program Files\PostgreSQL\18\data |
| Binaries | C:\Program Files\PostgreSQL\18\bin |
| Replication user | replicator |
| Replication name | server2 |

## Scope

| Part | Sections | When |
|---|---|---|
| A — Device preparation | 1 – 6 | Now |
| B — Replication activation | 7 – 14 | Later, when ready to copy data from SERVER1 |

Part A only installs and prepares SERVER2. No data is copied and SERVER1 is not changed.

---

# PART A — Device Preparation (now)

## 1. Required Software

| Software | Required | Purpose |
|---|---|---|
| PostgreSQL 18 (EDB Windows installer) | Yes | Standby database server |
| pgAdmin or psql | Yes (included with installer) | Verification queries |
| XAMPP / BEACON code | No | SERVER1 runs BEACON |

### PostgreSQL 18 installation options

| Installer field | Value |
|---|---|
| Installation directory | C:\Program Files\PostgreSQL\18 |
| Data directory | C:\Program Files\PostgreSQL\18\data |
| Superuser password | Any (replaced by SERVER1's data later) |
| Port | 5432 |
| Locale | Same as SERVER1 (Default locale) |
| Stack Builder | Skip |

Do not create the `beacon` database on this device. It is copied from SERVER1.

---

## 2. Windows Device Settings

### 2.1 IP address (automatic)

Keep IP assignment on **Automatic (DHCP)**. Do not set a static IP.

Confirm the current address before each session:

```powershell
Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object {
        $_.IPAddress -notlike '127.*' -and
        $_.IPAddress -notlike '169.254.*'
    } |
    Select-Object InterfaceAlias, IPAddress, PrefixLength
```

Expected: the Wi-Fi / Ethernet adapter shows `10.19.105.305`. If it shows a different address, follow section 16.

### 2.2 Network profile

Settings → Network & Internet → Wi-Fi → (connected network) → Network profile type → **Private**

### 2.3 Power settings

Settings → System → Power → Screen and sleep → **Never** for "When plugged in, put my device to sleep after".

### 2.4 Same network as SERVER1

Both laptops must be connected to the same network (10.19.105.0/24) and able to reach each other directly.

---

## 3. Windows Firewall

Run in PowerShell as Administrator.

```powershell
New-NetFirewallRule `
    -DisplayName "PostgreSQL TCP 5432" `
    -Direction Inbound `
    -Protocol TCP `
    -LocalPort 5432 `
    -RemoteAddress 10.19.105.0/24 `
    -Action Allow
```

Verify:

```powershell
Get-NetFirewallRule -DisplayName "PostgreSQL TCP 5432" | Get-NetFirewallPortFilter
```

Expected: `LocalPort : 5432`, `Protocol : TCP`.

---

## 4. PowerShell Variables

Set these at the start of every PowerShell session on this device.

```powershell
$PGVER = '18'
$PGBIN = "C:\Program Files\PostgreSQL\$PGVER\bin"
$PGDATA = "C:\Program Files\PostgreSQL\$PGVER\data"
$PGSERVICE = "postgresql-x64-$PGVER"
```

---

## 5. Pre-check: Reach SERVER1

SERVER1 must already have completed Part A of PRIMARY_SERVER.md.

```powershell
Test-NetConnection -ComputerName 10.19.105.205 -Port 5432
```

Expected: `TcpTestSucceeded : True`.

---

## 6. Connectivity Check from SERVER1

Run on SERVER1:

```powershell
Test-NetConnection -ComputerName 10.19.105.305 -Port 5432
```

Expected: `TcpTestSucceeded : True`.

Part A is complete when sections 5 and 6 both pass. Stop here until ready to activate replication. SERVER2 stays a separate, empty PostgreSQL install until Part B.

---

# PART B — Replication Activation (later)

Start Part B only when SERVER1 has completed its Part A and both laptops are on the same network.

## 7. Stop PostgreSQL

```powershell
Stop-Service -Name $PGSERVICE
Get-Service -Name $PGSERVICE
```

Expected: `Status : Stopped`.

---

## 8. Rename the Existing Data Folder

PowerShell as Administrator. This step is for SERVER2 only.

```powershell
$OLD = "data_old_$(Get-Date -Format yyyyMMdd_HHmmss)"

Rename-Item -Path "$PGDATA" -NewName $OLD

if (Test-Path "$PGDATA") {
    throw "STOP: the original PGDATA path still exists."
}

Get-ChildItem "C:\Program Files\PostgreSQL\$PGVER"
```

Expected: `data_old_<timestamp>` listed, no `data` folder.

---

## 9. Base Backup from SERVER1

```powershell
& "$PGBIN\pg_basebackup.exe" `
    -h 10.19.105.205 `
    -p 5432 `
    -U replicator `
    -D "$PGDATA" `
    -F p `
    -X stream `
    -P `
    -R `
    -W
```

Password prompt: `<REPLICATION_PASSWORD>`.

Verify the standby files:

```powershell
if (-not (Test-Path "$PGDATA\PG_VERSION")) {
    throw "STOP: base backup did not create a valid data directory."
}

if (-not (Test-Path "$PGDATA\standby.signal")) {
    throw "STOP: standby.signal is missing."
}
```

---

## 10. postgresql.auto.conf

File: `C:\Program Files\PostgreSQL\18\data\postgresql.auto.conf`

```powershell
notepad "$PGDATA\postgresql.auto.conf"
```

Replace the generated `primary_conninfo` line with exactly one line:

```ini
primary_conninfo = 'host=10.19.105.205 port=5432 user=replicator password=<REPLICATION_PASSWORD> application_name=server2'
```

`postgresql.conf` and `pg_hba.conf` are copied from SERVER1 by `pg_basebackup`. No further edits are needed on this device.

---

## 11. Data Folder Permissions

PowerShell as Administrator.

```powershell
$serviceAccount = (
    Get-CimInstance Win32_Service -Filter "Name='$PGSERVICE'"
).StartName

Write-Host "PostgreSQL service account:" $serviceAccount

icacls "$PGDATA" /grant "${serviceAccount}:(OI)(CI)F" /T
```

Expected: `Successfully processed ... files; Failed processing 0 files`.

---

## 12. Start PostgreSQL

```powershell
Start-Service -Name $PGSERVICE
Get-Service -Name $PGSERVICE
```

Expected: `Status : Running`.

---

## 13. Verify Standby Mode

Connect to the `beacon` database on SERVER2.

```sql
SELECT inet_server_addr(), pg_is_in_recovery();
SHOW transaction_read_only;
```

| Check | Expected |
|---|---|
| inet_server_addr() | 10.19.105.305 |
| pg_is_in_recovery() | true |
| transaction_read_only | on |

---

## 14. Verify WAL Receiver

```sql
SELECT
    status,
    sender_host,
    sender_port,
    latest_end_lsn
FROM pg_stat_wal_receiver;
```

| Column | Expected |
|---|---|
| status | streaming |
| sender_host | 10.19.105.205 |
| sender_port | 5432 |


---

## 15. Configuration Checklist

### Part A — Device preparation (now)

- [ ] PostgreSQL 18 installed with default paths
- [ ] Current IP confirmed as 10.19.105.305 (automatic)
- [ ] Network profile set to Private
- [ ] Sleep disabled while plugged in
- [ ] Firewall rule "PostgreSQL TCP 5432" created for 10.19.105.0/24
- [ ] SERVER1 reachable on port 5432 from SERVER2
- [ ] SERVER2 reachable on port 5432 from SERVER1

### Part B — Replication activation (later)

- [ ] PostgreSQL stopped
- [ ] Old data folder renamed
- [ ] `pg_basebackup` completed, `standby.signal` present
- [ ] `primary_conninfo` replaced with application_name=server2
- [ ] Data folder permissions granted to service account
- [ ] PostgreSQL started
- [ ] `pg_is_in_recovery()` = true, `transaction_read_only` = on
- [ ] `pg_stat_wal_receiver` shows streaming from 10.19.105.205

---

## 16. If the IP Address Changes

Because the IP is automatic, the network may assign a new address after a restart or reconnect. The firewall rule and `pg_hba.conf` use the whole subnet 10.19.105.0/24, so they keep working as long as the new address is still `10.19.105.x`.

If SERVER1's address changes:

| Where | What to change |
|---|---|
| SERVER2 `postgresql.auto.conf` → `primary_conninfo` | `host=` new SERVER1 address |
| SERVER2 PostgreSQL service | Restart after the edit |

```powershell
Restart-Service -Name $PGSERVICE
```

If SERVER2's address changes, update SERVER1 `includes/config.php` → `db_host` with the new SERVER2 address. Nothing changes on SERVER2.

If the new address is outside 10.19.105.x, also update the firewall rule `-RemoteAddress` and both `pg_hba.conf` lines to the new subnet on both servers.
