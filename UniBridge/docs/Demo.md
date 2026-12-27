# Hackathon demonstration

Use a freshly migrated local database named unibridge_demo. Use fictional accounts only. The seed simulates approvals and consent for a fictional partner and mentor. Each run generates unique passwords and prints them once. Keep these private.

```powershell
Set-Location C:\xampp\htdocs\muhendislik_platform\backend
C:\xampp\php\php.exe cli\demo-peer.php --confirm-disposable --full
```

The full option adds mentorship and a company to the original peer seed in a single transaction. The CLI requires a database name containing demo and a local, test or demo environment. A duplicate seed is refused. If a previous peer-only seed is present, create a separate empty demo database. The seed can also run without --full for the original peer-only walkthrough.

Open http://localhost/muhendislik_platform/frontend/ and choose EN. Use separate browser profiles or independent tabs for each role. Use the emails and passwords printed by the command. Each email follows the pattern demo.ROLE@unibridge.example.test.

| Role | Starting point |
|---|---|
| reader | Literature student, eligible for the academic network |
| contributor | Author of the course experiences and earlier answer |
| engineer | Approved Software Engineering student with AI and Data Science interests |
| admin | Demo administrator for moderation and program decisions |
| mentor | Fictional verified professional in data science |
| partner | Owner of the fictional company with six offered seats |

## A. Learn from previous students

Sign in as **reader**. In Peer Knowledge search for **Mythology**. Open the course. Expand **Exam and study guidance** for both terms. Compare the instructors and preparation advice. Course completion is self-reported. Open Resources to see the ebook catalog. Under Questions & Answers open the previous answer, then submit a new question. It enters moderation. Sign in as **admin** and use Moderation to approve it. A contributor with a qualifying experience can answer. Return as reader to demonstrate that course access remains available even though mentorship enrollment is restricted.

## B. Prepare for a data science internship

1. Sign in as **engineer**. In Mentorship review the editable professional profile and the verified mentor's industry affiliation. Apply to **DEMO Data Science Internship Lab** with a short motivation.
2. As **admin**, open Mentorship Administration. In Cycle management accept the application, choose **DEMO Portfolio Studio** and click Assign. Activate the cycle. The demo uses an open enrollment stage followed by activation. Its dates start on seed day and end 84 days later.
3. Refresh the engineer's mentorship dashboard. Check the four-seat cohort, the assigned mentor and the next question date. Choose Internship preparation and Private. Ask “Which portfolio project should I prepare for a data science internship?” Confirm submission. The allowance is one question per 14-day period, anchored to the start date in UTC.
4. As **mentor**, open the new question in the inbox. Mark it under review. Send a response recommending a baseline model, held-out evaluation and a short error analysis.
5. As **engineer**, open the reply notification and rate the guidance. As **partner**, inspect the reserved seats and confirm that company management exposes no private thread.
6. As **admin**, complete the cycle only after the demonstration. Completion ends new questions and responses. For another full rehearsal use a new disposable demo database or create a new cycle and cohort.

For a short presentation, keep the role windows ready and complete the first two enrollment steps in advance. The automated browser rehearsal in Testing.md changes demo records and finishes the cycle. Use a separate database for the actual presentation.
