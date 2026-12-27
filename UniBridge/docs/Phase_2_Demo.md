# Hackathon demonstration — System A: Peer Knowledge

The code ships with an **optional, fictional demo-only** seeder. It never seeds real users or claims that course completion has been independently verified. Run only in a disposable database whose name includes demo, never your production database.

1. Create a separate database (e.g. `unibridge_demo`) and configure backend/.env to use it.
2. Run from backend in PowerShell:

```powershell
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\create-admin.php demo-admin@example.test "DEMO Administrator"
C:\xampp\php\php.exe cli\demo-peer.php --confirm-disposable
```

Save the generated admin and demo student passwords. Demo student emails are printed by the script. The credentials are generated once; do not commit them or use them in production. The script expects Phase 1 and 2 migrations, uses a transaction, rejects repeat seed runs and does not create verified mentors.

## Demo A — literature student

1. Sign in as the fictional DEMO Literature Reader; click **Peer Knowledge**.
2. Search for **Mythology**. Filter by Demo University or Literature.
3. Open the course; compare the instructor and academic-term experiences. Both are labeled self-reported completion, not verified.
4. Switch to Resources and open the demo public ebook catalog link; like/unlike.
5. Open Questions & Answers; expand the demo question, read the prior student's answer, and vote helpful.
6. Submit a new question. Open My Contributions and see Pending review.
7. Open a separate browser tab/window for the admin (sessions tab-scoped); sign in and open **Peer Knowledge Administration**. Select Questions, review the content, approve it.
8. Return to the literature student tab; refresh and find the approved question and notification.
9. Sign in as DEMO Literature Contributor in another tab, open the course and submit an answer. This demo contributor has an approved prior experience for that course. The administrator approves the answer. Reader refreshes and sees the answer.
10. Search for **Data Structures**. Show that engineering courses are discoverable but not required for access. Peer domain does not consult mentorship eligibility.
11. Open Academic Community; show the sample reading group post, submit a comment, approve the comment as admin, and toggle Helpful.
12. Optional: report a resource using a reason and review/hide it in admin. This action deliberately changes the demo state; use a fresh demo DB to repeat the exact initial scenario.

## Live acceptance

The demo data and steps are included but the PHP/MySQL environment was unavailable during development. The seeder and full demo have not been run here. Execute the integration suite and perform this manual demo before a presentation.
