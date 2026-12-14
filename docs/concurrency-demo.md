# Concurrency Demo Workers

The admin concurrency demo sends registration requests to eight local PHP workers
on `127.0.0.1:8010` through `127.0.0.1:8017`. Each worker runs the same Laravel
application from `backend` and uses its existing `.env` and MariaDB connection.
The demo checks all eight event API endpoints before it creates any temporary
users or event fixtures. If a worker is unavailable, the endpoint responds with
HTTP 503 and does not create fixtures.

## Start workers

In PowerShell, change to the `backend` directory and run:

```powershell
.\scripts\start-concurrency-workers.ps1
```

The default PHP executable is the PHP 8.5.5 CLI documented in
[`environment.md`](./environment.md). If PHP is installed elsewhere, pass its
absolute path:

```powershell
.\scripts\start-concurrency-workers.ps1 -PhpPath 'C:\path\to\php.exe'
```

The script checks PHP version and port availability, starts the eight workers,
then verifies each worker can serve the CampusEvent events API. Once all are
ready, sign in as Admin, open the dashboard, and click **Jalankan Simulasi 100
Mahasiswa**. Confirm the dialog to start the real registration requests.

## Stop workers

After the demo, from the same directory run:

```powershell
.\scripts\stop-concurrency-workers.ps1
```

The stop script reads the recorded process IDs and verifies each process
executable, port, and Laravel router path before stopping it. If the recorded
process no longer matches, the script refuses to stop it.
