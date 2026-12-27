# Administrator setup and review

From a migrated installation run this command in a private terminal. Replace the example email with an address you control.

```powershell
Set-Location C:\xampp\htdocs\muhendislik_platform\backend
C:\xampp\php\php.exe cli\create-admin.php admin@your-university.example "University Administrator"
```

Save the generated password in a password manager. Sign in and verify the administrator dashboard shows review counts. Public registration creates student accounts. The CLI refuses to promote existing student accounts.

For a known existing administrator, including a legacy seed administrator, use the same command with `--rotate-existing-admin` and that administrator's email. The CLI replaces the password and revokes sessions. Review all inherited demo accounts before exposing a migrated installation. The demo-only six-account seed already includes a separate administrator.

## Set up a working campus

1. In Academic admin add the university, faculties and departments, then review course submissions. Use Moderation to add instructors and term offerings and to review submitted experiences, resources, questions, answers, community content and reports. Confirm course completion only when supported by evidence.
2. In Profile reviews enable specific eligible technical departments. Independently check enrollment before approving each academic profile. Changes to reviewed academic information require review again. Other faculties retain peer access.
3. For mentor approval, review the actual identity, experience and evidence in Mentorship Administration. Confirm the review only after checking the evidence. A company email alone is insufficient.
4. Create an open cycle using UTC dates. Configure question frequency, cohort capacity, sharing and response target. Accept eligible applications, create a cohort with a verified mentor and assign students. Activate within the dates. Complete only after outstanding threads are handled. Suspension and completion have no reopen action for cycles in this release.
5. In Industry administration verify the company and representative authority. A professional mentor must consent before administrative approval. For sponsorship choose an approved partner and mentor with available seats when creating the cohort. A company representative gets no private mentorship access through company membership.

For conflicting revisions, refresh the queue before repeating a decision. Use separate accounts for administration and student activity.
