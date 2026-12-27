# Development and regression testing

Use a local disposable instance. The Python suites create fictional data and exercise state transitions. Never point them at production. Use an independent test database for each run when possible. Repeated runs in one 15-minute window can hit login or registration limits.

## Development map

- Edit the HTML, CSS and JavaScript directly under frontend. No bundler or Composer installation is needed. Serve through Apache to use the API.
- Start from backend/api for HTTP actions. Shared access and domain logic live in services and middleware. Configuration is in config/veritabani.php. Use bound parameters and server-derived identity for new requests.
- Keep database.sql and applied migrations byte-for-byte unchanged. Add a new ordered SQL file for a future schema change. The migration runner handles simple statements separated by semicolons. Avoid embedded semicolons or stored procedures. Rehearse on both fresh and restored databases.
- Use project-local PHP with PDO MySQL and mbstring. The regression tools also use Python 3.10+, Node 20+ and Playwright with Chromium for browser checks. The application has no runtime dependency on these test tools.

## PowerShell checks

```powershell
Set-Location C:\xampp\htdocs\muhendislik_platform\backend
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
C:\xampp\php\php.exe tests\mentorship_unit.php
C:\xampp\php\php.exe tests\industry_unit.php
python tests/static_check.py
Get-ChildItem tests -Filter *.test.cjs | ForEach-Object { node $_.FullName }
```

For browser tests install Playwright outside the web root.

```powershell
$tools = Join-Path $env:TEMP 'unibridge-browser-tools'
npm install --prefix $tools playwright
$env:NODE_PATH = Join-Path $tools 'node_modules'
& "$tools\node_modules\.bin\playwright.cmd" install chromium
node tests/peer_browser_mock.cjs
node tests/phase5_browser_mock.cjs
```

An existing compatible Chromium executable can instead be selected via CHROMIUM_PATH. The two mock suites use a local test server and simulated API responses.

## Real HTTP suites

Install the app on a disposable Apache instance, run migrate.php and create a test administrator. Ensure your .env points to the test database. The following commands use the default folder name.

```powershell
$env:UNIBRIDGE_TEST_API = 'http://localhost/muhendislik_platform/backend/api'
$env:UNIBRIDGE_TEST_CONFIRM = 'disposable'
$env:UNIBRIDGE_TEST_ADMIN_EMAIL = 'admin@your-university.example'
$env:UNIBRIDGE_TEST_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', (Read-Host 'Test admin password' -AsSecureString)).Password
try {
  python tests/integration.py
  python tests/peer_integration.py
  python tests/mentorship_integration.py
  python tests/industry_integration.py
  python tests/release_checks.py
} finally {
  Remove-Item Env:UNIBRIDGE_TEST_ADMIN_PASSWORD
}
```

Check that each command exits successfully and review any assertion failures. release_checks.py targets localhost and expects Apache denial responses for private paths.

## Real browser rehearsal

Use a second empty, freshly migrated demo database and a local Apache instance pointing to it. The browser suite assumes the first course and mentorship question have ID 1. It signs in under five different accounts, submits content and completes the only demo cycle. Run the layout audit immediately afterwards. Keep the temporary password file in a private folder outside the web root.

```powershell
$env:UNIBRIDGE_TEST_CONFIRM = 'disposable'
$env:UNIBRIDGE_DEMO_FRONTEND = 'http://localhost/muhendislik_platform/frontend/'
$env:UNIBRIDGE_DEMO_CREDENTIALS = Join-Path $env:TEMP ('ub-' + [guid]::NewGuid().ToString() + '.txt')
try {
  C:\xampp\php\php.exe cli\demo-peer.php --confirm-disposable --full | Set-Content -Encoding utf8 $env:UNIBRIDGE_DEMO_CREDENTIALS
  node tests/demo_browser.cjs
  if ($LASTEXITCODE -ne 0) { throw 'Demo workflow failed' }
  node tests/demo_browser.cjs --layouts
} finally {
  Remove-Item -LiteralPath $env:UNIBRIDGE_DEMO_CREDENTIALS -ErrorAction SilentlyContinue
}
```

A failed run can leave a partially advanced demo. Recreate the rehearsal on a new disposable database. Keep a separate unplayed seed for the presentation.
