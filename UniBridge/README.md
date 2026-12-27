# UniBridge | 6.1

UniBridge connects student course knowledge across faculties with a separate professional mentorship program for eligible technical students. Companies can sponsor cohort capacity with a verified mentor's consent. The application runs on Apache, PHP and MariaDB or MySQL with a static HTML, CSS and JavaScript frontend.

## Start here

| Goal | Guide |
|---|---|
| Install locally or upgrade a Phase 5 copy | [Installation](docs/Installation.md) |
| Run the two hackathon stories | [Demonstration](docs/Demo.md) |
| Set up administrators and review profiles | [Administrator guide](docs/Admin.md) |
| Prepare hosting, backups and rollback | [Deployment](docs/Deployment.md) |
| Review live checks and limitations | [Test report](docs/Test_Report.md) and [Release notes](docs/Release.md) |
| Inspect the schema | [ER diagrams and column dictionary](docs/Database.html) |
| Develop and test | [API reference](docs/API.md) and [Testing](docs/Testing.md) |

Open Database.html in a browser after extracting the ZIP. All diagrams are embedded and work offline. The application itself requires a web server and a database.

For an existing Phase 5 database with 001–004 recorded, no new SQL is required. Preserve the private backend/.env, deploy the frontend and backend together, and test a copy. For a fresh installation, use the migration CLI. The original database.sql contains obsolete sample accounts and belongs outside public access.

The source is under muhendislik_platform. Earlier phase reports in docs describe historical states. The Phase 6 test report supersedes earlier runtime limitations.

## Version 6.1

The shared interface uses a light or dark palette, a persistent keyboard-accessible switch and reduced-motion preferences. Turkish display labels include the sample course and mentor scenarios. User submissions remain in their original language.

For upgrades, back up the database and application files, preserve the local backend/.env and install the complete muhendislik_platform directory. Run php cli/migrate.php from backend to apply any outstanding migrations through 004. No additional database migration is required for 6.1. Refresh cached browser assets after upgrading.

### Academic years

The departments API returns program_years. Profiles and course changes use the same validation rules. Standard programs default to four years, dentistry, pharmacy and veterinary medicine to five, and medicine to six. Explicit associate degree labels use two. Preparatory years are excluded. Check nonstandard program names and associate degrees without an explicit label. Set overrides by department ID in backend/config/program-years.php, for example `return [42 => 2, 91 => 5];`. Preserve local overrides when upgrading. Historical records are retained. Correct out-of-range years when editing. Older phase documents describe the original database capacity.
