# BEACON — Primary Server Configuration (SERVER1)

## Device Profile

| Item | Value |
|---|---|
| Role | Primary (read/write) |
| Computer name | SERVER1 |
| IP address | 10.19.105.205 (automatic / DHCP, not static) |
| Subnet | 10.19.105.0/24 |
| Standby partner | SERVER2 — 10.19.105.305 |
| Operating system | Windows 10 / 11 |
| PostgreSQL version | 18 |
| PostgreSQL port | 5432 |
| PostgreSQL service | postgresql-x64-18 |
| Data directory | C:\Program Files\PostgreSQL\18\data |
| Binaries | C:\Program Files\PostgreSQL\18\bin |
| Web server | XAMPP (Apache + PHP 8.2, pdo_pgsql enabled) |
| Application database | beacon |
| Application user | beacon_app |
| Replication user | replicator |

## Scope

| Part | Sections | When |
|---|---|---|
| A — Device preparation | 1 – 10 | Now |
| B — Replication activation | 11 – 12 | Later, when ready to connect SERVER2 |

Part A only prepares SERVER1. BEACON keeps running on SERVER1 alone, and no data is copied to SERVER2.

---

# PART A — Device Preparation (now)

## 1. Required Software

| Software | Status | Purpose |
|---|---|---|
| PostgreSQL 18 | Installed | Primary database server |
| XAMPP (Apache, PHP 8.2) | Installed | Runs BEACON |
| PHP extensions `pdo_pgsql`, `pgsql` | Enabled in `C:\xampp\php\php.ini` | PHP connects to PostgreSQL |
| BEACON source code | `C:\xampp\htdocs\Beacon` | Application |
| pgAdmin or psql | Included with PostgreSQL | Verification queries |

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

Expected: the Wi-Fi / Ethernet adapter shows `10.19.105.205`. If it shows a different address, follow section 14.

### 2.2 Network profile

Settings → Network & Internet → Wi-Fi → (connected network) → Network profile type → **Private**

### 2.3 Power settings

Settings → System → Power → Screen and sleep → **Never** for "When plugged in, put my device to sleep after".

### 2.4 Adapters to ignore

Use only the Wi-Fi / Ethernet adapter on 10.19.105.0/24. Do not use the VMware Network Adapters (VMnet1, VMnet8) in any configuration.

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

## 5. postgresql.conf

File: `C:\Program Files\PostgreSQL\18\data\postgresql.conf`

```powershell
notepad "$PGDATA\postgresql.conf"
```

Edit the existing lines (remove the leading `#` where present). Do not add duplicate copies of the same setting.

```ini
listen_addresses = '*'
port = 5432

wal_level = replica
max_wal_senders = 10
max_replication_slots = 10
wal_keep_size = 1024MB

hot_standby = on
wal_log_hints = on

password_encryption = scram-sha-256
```

---

## 6. pg_hba.conf

File: `C:\Program Files\PostgreSQL\18\data\pg_hba.conf`

```powershell
notepad "$PGDATA\pg_hba.conf"
```

Keep the existing localhost rules. Add these lines at the end of the file:

```
host    replication     replicator      10.19.105.0/24          scram-sha-256

host    beacon          beacon_app      10.19.105.0/24          scram-sha-256
```

| Line | Purpose |
|---|---|
| replicator from 10.19.105.0/24 | SERVER2 streams WAL from SERVER1, and SERVER1 can stream from SERVER2 after a failover. Uses the subnet because the IPs are automatic. |
| beacon_app from 10.19.105.0/24 | BEACON connects by IP to either server |

---

## 7. Restart PostgreSQL

```powershell
Restart-Service -Name $PGSERVICE
Get-Service -Name $PGSERVICE
```

Expected: `Status : Running`.

---

## 8. Database Roles

Connect to the `postgres` database as `postgres` (pgAdmin or psql).

```sql
CREATE ROLE replicator
WITH LOGIN REPLICATION
PASSWORD '<REPLICATION_PASSWORD>';
```

Confirm `beacon_app` exists and can log in:

```sql
SELECT rolname, rolcanlogin, rolreplication
FROM pg_roles
WHERE rolname IN ('replicator', 'beacon_app');
```

Expected:

| rolname | rolcanlogin | rolreplication |
|---|---|---|
| beacon_app | true | false |
| replicator | true | true |

---

## 9. Verify Primary Settings

```sql
SHOW listen_addresses;
SHOW port;
SHOW wal_level;
SHOW max_wal_senders;
SHOW wal_keep_size;
SHOW full_page_writes;
SELECT pg_is_in_recovery();
```

| Setting | Expected |
|---|---|
| listen_addresses | * |
| port | 5432 |
| wal_level | replica |
| max_wal_senders | 10 |
| wal_keep_size | 1GB |
| full_page_writes | on |
| pg_is_in_recovery() | false |

---

## 10. Connectivity Checks

Run from SERVER1 after SERVER2 has PostgreSQL installed and its firewall rule created:

```powershell
Test-NetConnection -ComputerName 10.19.105.305 -Port 5432
```

Expected: `TcpTestSucceeded : True`.

Part A is complete when this check passes. Stop here until ready to activate replication.

---

# PART B — Replication Activation (later)

## 11. BEACON Application Configuration

Do this only after SERVER2 has completed its Part B and is streaming.

File: `C:\xampp\htdocs\Beacon\includes\config.php`

```php
<?php
return [
    'db_host'     => '10.19.105.205,10.19.105.305',
    'db_port'     => '5432',
    'db_name'     => 'beacon',
    'db_user'     => 'beacon_app',
    'db_password' => '<BEACON_APP_PASSWORD>',
];
```

`includes/db.php` already uses `target_session_attrs=read-write`, so BEACON connects only to whichever server currently accepts writes.

---

## 12. Replication Monitoring

```sql
SELECT
    application_name,
    client_addr,
    state,
    sync_state,
    sent_lsn,
    write_lsn,
    flush_lsn,
    replay_lsn
FROM pg_stat_replication;
```

Expected: one row, `application_name = server2`, `client_addr = 10.19.105.305`, `state = streaming`.

---

## 13. Configuration Checklist

### Part A — Device preparation (now)

- [ ] Current IP confirmed as 10.19.105.205 (automatic)
- [ ] Network profile set to Private
- [ ] Sleep disabled while plugged in
- [ ] Firewall rule "PostgreSQL TCP 5432" created for 10.19.105.0/24
- [ ] postgresql.conf updated
- [ ] pg_hba.conf updated
- [ ] PostgreSQL restarted and running
- [ ] `replicator` role created
- [ ] `beacon_app` role confirmed
- [ ] Primary settings verified
- [ ] SERVER2 reachable on port 5432

### Part B — Replication activation (later)

- [ ] BEACON `config.php` lists both hosts
- [ ] `pg_stat_replication` shows server2 streaming

---

## 14. If the IP Address Changes

Because the IP is automatic, the network may assign a new address after a restart or reconnect. The firewall rule and `pg_hba.conf` use the whole subnet 10.19.105.0/24, so they keep working as long as the new address is still `10.19.105.x`.

If SERVER1's address changes, update:

| Where | What to change |
|---|---|
| SERVER1 `includes/config.php` → `db_host` | New SERVER1 address |
| SERVER2 `postgresql.auto.conf` → `primary_conninfo` | `host=` new SERVER1 address, then restart PostgreSQL on SERVER2 |

If SERVER2's address changes, update:

| Where | What to change |
|---|---|
| SERVER1 `includes/config.php` → `db_host` | New SERVER2 address |

If the new address is outside 10.19.105.x, also update the firewall rule `-RemoteAddress` and both `pg_hba.conf` lines to the new subnet on both servers.
