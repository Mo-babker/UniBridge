# Phase 3 demonstration — fictional hackathon workflow

Use an isolated database, not production. No demo accounts are pre-verified or seeded for Phase 3. Verification below is for clearly labeled fictional demonstration data only.

1. Back up the current project and DB. Copy the updated application folder into XAMPP htdocs, preserving local backend/.env (not in the archive). Start Apache and MySQL. Run the migration from backend:
   ```powershell
   C:\xampp\php\php.exe cli\migrate.php
   ```
   The first two migrations should be already applied and 003_mentorship.sql applied. Repeat, and confirm all three are already applied.
2. Create or reuse a fictional Engineering faculty and Software Engineering department. Create a Literature department too. Use Profiles & Eligibility in admin dashboard to enable only Software Engineering. Register student accounts named DEMO Student A, DEMO Student B, and DEMO Literature Student (unique email, 10+ character password). Each sets academic profile. Admin approves all three. Literature can still use Peer Knowledge but cannot enroll in mentorship.
3. Create another account named DEMO Professional Mentor. In Academic Profile → Mentor Identity, select Professional, title DEMO Data Scientist, company DEMO employer, industry technology, relevant experience, expertise AI/Data Science, languages EN/TR and weekly availability. Save; open Mentor Dashboard and submit a clear fictional verification description. A real mentor requires independently verified evidence.
4. Admin → Mentorship Administration. Review the fictional mentor evidence; explicitly confirm and approve. Check the mentor dashboard now shows approved mentor tools.
5. Create a program "DEMO Data Science Internship Readiness" with start today (UTC), end in three months, question period 14 days, cohort capacity 6, target 5 business days; shared questions enabled.
6. Engineering students open Professional Mentorship, create professional profiles with AI/Data Science interests, skills, goals, language and availability, and apply. Admin selects the program, accepts applications, creates a cohort with the approved professional mentor, and assigns students. Activate the program. Student A's dashboard displays the cohort, mentor and one available question. No automatic assignment occurs.
7. Student A submits a private internship question with optional project link. A second submission in that period is rejected. Student B submits a shared question. Student A can read B's shared thread, not private threads belonging to B. Admin cannot read private question contents, only deadlines. Mentor opens assigned question, marks under review, requests clarification, then answers once the student clarifies. Student A rates the usefulness and closes the question.
8. Admin checks completion metrics, response times and pending deadlines, then completes the cycle (early completion is permitted with confirmation for the demo). Completed students retain history but cannot create new questions. A new program requires a fresh application/review.
9. For reminders, run `php cli/mentorship-reminders.php` twice; duplicate events should not be created. Schedule daily if desired. Read in-app notifications in Profile.
10. Switch to English/Turkish, test mobile width, repeat with a nontechnical student and unapproved mentor, and verify Phase 2 course search and community still work.

Automated acceptance script: `python tests/mentorship_integration.py` after setting the test variables from README. It creates fictional rows and uses the app's real endpoints to exercise both mentor types, eligibility, capacity, privacy, concurrency, feedback and completion. Run only on a disposable test DB.
