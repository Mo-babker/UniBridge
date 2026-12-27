# Phase 5 — Frontend Integration & UX

## Design and implementation
* Shared teal/neutral visual system, light and dark mode, responsive main navigation, contextual module navigation, keyboard-visible focus and skip links on all 26 pages. Original, locally bundled study-group visual on the homepage.
* Landing page introduces the two independent systems; public search and approved directory content are accessible without login.
* After sign-in, the default destination is `frontend/pages/dashboard.html`; permitted same-origin return routes still work. Removed printed demo credentials. The previous student/admin course-management pages are retained and linked.
* Workspace cards select an administrator view or personal workspace using the authenticated profile. The student view includes academic profile, peer contributions, mentorship eligibility, verified mentor tools and company membership/invitation counts; administrator view shows review queue counts and routes.
* Turkish and English preference is persisted across pages. The shared shell and new views use bilingual labels; switching language reloads the current page to redraw dynamic module labels. Save unsaved form entries before switching. Some legacy course-management strings and backend error text remain Turkish.
* Accessibility: visible keyboard focus, semantic navigation, skip link, marked active navigation, notification live status, mobile disclosure with Escape, responsive layouts. No WCAG certification or actual browser review claimed.

## API contracts (no new migration)

| Request | Scope and response |
|---|---|
| GET dashboard.php | Bearer authentication. Returns `unread`; admins receive aggregate `administration` counts, others receive own `academic`, `peer`, `industry`, eligible `mentorship`, verified `mentor`. No other users' question bodies or private profiles. |
| GET notifications.php | Existing array response maintained; up to 50 own notifications. IDs serialized as decimal strings for BIGINT safety. |
| GET notifications.php?islem=count | Own unread count. |
| GET notifications.php?islem=list&filter=all or unread&sayfa=1 | 20 most recent own items with page and has_more. |
| PUT notifications.php | Mark one owned ID read, idempotently; another user's ID returns 404. |
| PUT notifications.php?islem=read_all | Marks only authenticated user's unread rows read. |
| GET peer_community.php?islem=feed&post_id=ID | Optional exact approved post filter, still respects moderation. |
| GET yorumlar.php?islem=istatistik | Existing counts/rating preserved; adds actual review count for the homepage. |

Search uses paginated existing approved course/peer/directory endpoints; only eligible students can access mentor discovery, and the existing server gate remains authoritative. Filters and search text are in the URL. No generic access to private mentorship threads. The focused thread uses the existing authorization in mentorship.php; community deep links continue to require approval. Notifications resolve event types into known local routes with checked IDs rather than trusting payload URLs. New answer/comment notifications include parent course or post IDs; old entries route to the broader module.

## Files
- `frontend/css/unibridge.css`, `frontend/assets/study-together.png`: shared styling and image.
- `frontend/js/shell.js`, `workspace.js`, `search.js`, `inbox.js`, `thread.js`: new integrated UI; shared session request dedup in api.js.
- `frontend/pages/dashboard.html`, `search.html`, `notifications.html`, `mentorship-question.html`: new routes.
- `backend/api/dashboard.php`: new summary API. Existing notifications, peer feed/moderation and stats APIs extended.
- No new schema; original database.sql and migrations 001–004 are unchanged. Previous CLI tools, module permissions, tests, and data remain intact.
