# Deployment and recovery

The Phase 6 run used isolated loopback services. No installation on an external host was performed. Adapt the following procedure to the intended Apache host and rehearse it in staging.

## Prepare a staging copy

1. Back up the deployed directory, configuration and SQL data. Pause writes for cutover. Store dumps outside the document root and restrict access. This example assumes Windows XAMPP, an existing backup directory and a database named muhendislik_platform.

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction --routines --triggers --result-file=C:\backup\unibridge-before.sql muhendislik_platform
```

2. Create an empty staging database and a separate account as in Installation.md. Check the dump for hardcoded database selections before restoring. From the authenticated SQL client, with the staging database selected, run `SOURCE C:/backup/unibridge-before.sql`. Verify table and row counts and sample a course with resources and votes.
3. Install the new source under a separate release path. Set staging credentials and confirm DB_NAME. Run preflight.php, migrate.php twice, and preflight.php again using the PHP CLI. Never edit applied migrations. Investigate warnings before proceeding. Preserve the original dump until rollback is no longer needed.
4. Run the acceptance suite on a separate disposable test database. Avoid seeding a restored production database. Test the staging copy using approved test users and the actual host configuration.

## Configure the web service

- Publish the frontend and backend/api paths on the same origin. Keep the repository, docs, backups and test output outside the web root. When using a document root containing both directories, honor the included backend .htaccess files. Deny direct requests for config, CLI, middleware, services, migrations, tests, dotfiles and SQL. Disable directory indexing. Verify PHP executes rather than returning source.
- Use a managed TLS certificate. Forward Authorization to PHP. Set APP_ENV=production and leave APP_ALLOWED_ORIGIN empty for same-origin use. Supply credentials as private environment variables or a protected .env. Disable PHP display_errors and keep server logs private. Never log request bodies or tokens.
- Use separate migration and runtime accounts. The web account needs normal SELECT, INSERT, UPDATE and DELETE on application tables. Use a deployment account for DDL and the migration ledger. Review access to verification evidence and control the retention of logs and backups.
- Schedule `php cli/cleanup.php` and `php cli/mentorship-reminders.php` daily using Task Scheduler or cron with absolute script paths and the correct environment. Check exit codes and logs. In-app reminders use UTC.
- Review contact details in frontend/pages/iletisim.html, availability of linked resources, institution-specific eligibility and privacy requirements before launch. The contact form uses the visitor's email application.

## Cutover and rollback

Deploy the tested code and configuration together. Confirm public course search works and an anonymous dashboard request returns 401. Check private paths return 403 or 404 and normal logins work. Verify the original counts and review queues, then resume writes. Monitor 5xx responses, database errors, reminder jobs and unexpected access denials.

If a release fails, pause writes, retain logs, and restore the previous code and environment. For a schema failure, restore the verified dump into a separate clean database and switch the connection after validation. MySQL DDL can commit independently, so inspect partial migrations before recovery. Reconcile writes made since backup before reopening. Phase 6 itself leaves the Phase 5 schema unchanged.
