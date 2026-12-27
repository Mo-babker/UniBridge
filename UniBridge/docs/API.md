# UniBridge API reference

Use the same origin as the frontend. The API root is /muhendislik_platform/backend/api/ for the default installation. Actions below are values of the islem query parameter. Send JSON objects and use `Authorization: Bearer <token>` for signed-in requests. Account IDs for authorization come from the session.

Success returns `{"basari":true,"mesaj":"…","veri":…}`. Errors have basari false, veri null and an error code. Common statuses are 200, 201, 400, 401, 403, 404, 405, 409, 413, 415 and 429. Requests read through the shared JSON parser are limited to 65,536 bytes. File uploads are unsupported. Provide HTTP(S) links for learning resources and verification evidence. UTC timestamps are used for scheduling.

## Core and legacy

| Script | Methods and actions | Access |
|---|---|---|
| auth.php | POST kayit with ad_soyad, email, sifre and optional ogrenci_no. POST giris with email or student ID in email, and sifre. GET profil. POST cikis. | Registration and login public. Login returns veri.token and veri.kullanici. |
| profile.php | GET me, mentor. PUT academic, mentor. GET pending. GET/PUT eligibility. PUT review. | Own profile or admin review. |
| universiteler.php | GET, POST or DELETE universiteler, fakulteler, bolumler. Filter by universite_id or fakulte_id. | Public read, admin changes. |
| kurslar.php | GET list or id, benim, bekleyen, tumu. POST course. PUT own or durum, PUT/DELETE by id. | Published catalog, authenticated submissions, own drafts and admin controls. |
| kaynaklar.php | GET with kurs_id. POST a link or oy with id. PUT/DELETE by id. | Public approved resources, authenticated contributions/votes, admin changes. |
| yorumlar.php | GET list or istatistik. POST review. DELETE by id. | Public read and review submission, administrator removal. |
| dashboard.php | GET authenticated summary | Own counts or aggregate administrative queues. |
| notifications.php | GET count, list with filter=all or unread and sayfa, or legacy array. PUT with id or PUT read_all with {}. | Own events only. List pages contain up to 20 items. Preserve decimal string IDs. |

## Academic, mentorship and industry

| Script | Operations |
|---|---|
| peer.php | GET search, course, experiences, resources, questions, answers, mine. POST experience, resource, question, answer, helpful, report. PUT experience, question, answer. |
| peer_community.php | GET categories, feed and comments. Feed accepts post_id for approved posts. POST post, comment, reaction. PUT post. |
| peer_admin.php | GET/POST instructors and offerings. GET queue and reports. PUT review and report_review. |
| mentorship.php | GET student, discover, mentor. GET/POST verification and question. GET/PUT professional. PUT availability. POST apply, respond and rating. |
| mentorship_admin.php | GET overview. GET/POST cycle. POST cohort and assign. PUT verify, revoke, application and lifecycle. |
| industry.php | GET directory, my, mentor_search. GET/PUT company. POST register, invite_representative, nominate. PUT representative_response, remove_representative, mentor_response, capacity and remove_mentor. |
| industry_admin.php | GET overview and company. PUT review_partnership, partnership_status and review_affiliation. |

Example public query, relative to the API root, is `peer.php?islem=search&q=Mythology&sayfa=1`. The result contains veri.items, veri.page and veri.has_more. Peer pages default to 20 items. Mentor discovery and public company directory use 25. Mentor discovery requires an approved eligible student. Shared mentorship threads remain bounded by cohort access. Administrative monitoring does not grant access to private question bodies.

For field-level examples and revisions see [core](Phase_1_Architecture.md), [peer](Phase_2_Architecture.md), [mentorship](Phase_3_Architecture.md), [industry](Phase_4_Architecture.md) and [integration](Phase_5_Architecture.md). The four Python HTTP suites contain executable request and response examples.
