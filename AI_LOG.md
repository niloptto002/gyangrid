# AI_LOG.md - GyanGrid

Rule: I am responsible for every line of this project. "The AI wrote it" is not an answer.
For each big feature I record the prompt, what the AI gave me, and what I changed and why.

- **AI tool used:** Claude (Anthropic), through the Claude chat app.
- **Project:** GyanGrid - a study resource sharing platform (PHP 8 OOP, MySQL, Bootstrap 5, JavaScript Fetch).
- **How I used AI overall:** I gave Claude the course guidelines PDF and my project idea. I asked it to
  write the proposal and documents, to write the starting code for the app, and to explain setup, Git and
  Google sign-in step by step. The starting code came in one large answer, so the entries below describe
  which part of that answer each feature came from.

> **How to finish this file:** Everything in the "What the AI gave me" lines describes what the AI produced.
> Every line marked **[FILL IN]** must be written by me, from what I really read, tested and changed.
> If I changed nothing in a feature, I write "No change, because ..." and explain what I checked.
> I must not copy example text. I must delete these notes before submitting.

---

## 1. Database schema (`sql/schema.sql`, `sql/seed.sql`)
- **Prompt:** "Plan 8 tables for GyanGrid with users, departments, courses, resources, bookmarks, ratings, reports and notifications." (summary of my request) [FILL IN: my exact words]
- **What the AI gave me:** 8 InnoDB tables with foreign keys, `ON DELETE CASCADE`, UNIQUE keys so a user can bookmark or rate a resource only once, a `CHECK` for ratings 1-5, a UNIQUE `file_hash` for duplicate uploads, and seed data (5 departments, 9 courses, 1 admin with a hashed password).
- **What I changed and why:** [FILL IN: e.g. columns I added or renamed, courses I replaced with my own, admin password I changed]

## 2. Database connection (`config/database.php`, `classes/Database.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A PDO connection class with exceptions turned on and emulated prepares turned off, plus helper methods (`all`, `one`, `value`, `run`) that always use prepared statements.
- **What I changed and why:** [FILL IN: e.g. my own DB login, what I learned about `?` placeholders and SQL injection]

## 3. Shared helpers (`includes/functions.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Secure session settings, CSRF token helpers using `hash_equals`, flash messages, `require_login()` and `require_admin()`, a friendly error handler ("Something went wrong, try again"), a pagination helper, a notification helper, and a file upload function (extension check, real MIME type check, size limit, random file name, SHA-256 hash).
- **What I changed and why:** [FILL IN]

## 4. Layout and JavaScript (`includes/header.php`, `footer.php`, `assets/css/style.css`, `assets/js/app.js`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A responsive Bootstrap 5 layout with navbar, toast messages, client-side form validation ("Email can't be empty"), and Fetch helpers (`postJSON`, `withSpinner`) for loading indicators.
- **What I changed and why:** [FILL IN: e.g. colours, text, mobile fixes I tested]

## 5. Signup (`signup.php`, `classes/User.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A signup form with JavaScript and PHP validation, a unique email check, `password_hash()` for the password, and `session_regenerate_id()` after signup.
- **What I changed and why:** [FILL IN: e.g. password rules, error messages]

## 6. Login, logout and login limits (`login.php`, `logout.php`, `User::attempt()`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Login with `password_verify()`, a generic "wrong email or password" message, a lock for 10 minutes after 5 failed attempts, a block for suspended accounts, and logout that destroys the session.
- **What I changed and why:** [FILL IN]

## 7. Profile (`profile.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Edit name, department, semester, photo (JPG/PNG up to 2 MB) and theme; change password that asks for the current password first.
- **What I changed and why:** [FILL IN]

## 8. Resource class: search, filters and pagination (`classes/Resource.php`, `browse.php`, `index.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** One `Resource::list()` method that builds the WHERE clause from search text, department, course code, semester and type, and uses the same clause for the count query and the data query. The sort option uses a fixed list of allowed values. Browse shows 10 resources per page and keeps filters when changing pages.
- **What I changed and why:** [FILL IN]

## 9. File upload (`upload.php`, `includes/resource_form.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Upload form for PDF, PPTX, DOCX, JPG and PNG up to 10 MB, a duplicate check using the file hash, status set to `pending`, and a notification to admins.
- **What I changed and why:** [FILL IN]

## 10. Resource details and download (`resource.php`, `download.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A details page with rating list, and a download script that checks permission (only approved files, or the owner/admin), counts downloads, and sends a safe file name. Uploaded files are stored outside direct web access.
- **What I changed and why:** [FILL IN]

## 11. My uploads, edit and delete (`my-uploads.php`, `edit-resource.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A list of my own uploads with status badges and rejection reasons, edit and delete limited to the owner, and a rule that editing sends a resource back to review.
- **What I changed and why:** [FILL IN]

## 12. Bookmarks with Fetch (`api/bookmark.php`, `bookmarks.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A JSON endpoint that toggles a bookmark, and JavaScript that shows a spinner on the button and updates the icon without reloading the page.
- **What I changed and why:** [FILL IN]

## 13. Ratings (`api/rating.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A Fetch endpoint where one user can give one rating per resource (rating again updates it), cannot rate their own upload, and gets the new average back.
- **What I changed and why:** [FILL IN]

## 14. Reports (`api/report.php`, `admin/reports.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Report form with reasons, a block on duplicate open reports, and an admin page to dismiss a report or remove the resource, with notifications.
- **What I changed and why:** [FILL IN]

## 15. Admin panel (`api/admin.php`, `admin/review.php`, `admin/users.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A review queue with approve and reject (reject needs a reason), user management (suspend, activate, change role), admin-only checks on every action, and notifications to uploaders.
- **What I changed and why:** [FILL IN]

## 16. Admin dashboard with charts (`admin/dashboard.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** Statistic cards (users, resources, pending, uploads this week, open reports) and two Chart.js charts (uploads per month, resources per department).
- **What I changed and why:** [FILL IN]

## 17. Notifications and dark mode (`notifications.php`, `api/theme.php`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A notification page with an unread count in the navbar, and a dark mode toggle that is saved in the user's profile.
- **What I changed and why:** [FILL IN]

## 18. 404 page and error handling (`404.php`, `.htaccess`)
- **Prompt:** [FILL IN]
- **What the AI gave me:** A friendly 404 page and an `ErrorDocument` rule; server errors show a friendly message while details go to the error log.
- **What I changed and why:** [FILL IN]

## 19. Google sign-in (`api/google-login.php`, `includes/google_button.php`) - only if I added it
- **Prompt:** [FILL IN]
- **What the AI gave me:** The Google Identity Services button, a Fetch call that sends the ID token to PHP, and PHP code that checks the token's `aud`, `iss`, `exp` and verified email through Google's `tokeninfo` URL, then links or creates the account. The AI noted that Google recommends its official library for production, and that it could not test this feature with my real Client ID.
- **What I changed and why:** [FILL IN: e.g. my Client ID, my origins, what I tested, whether I switched to the official library]

## 20. Documents and Git help
- **Prompt:** [FILL IN]
- **What the AI gave me:** Drafts of the proposal, technical document, user guide structure, a commit plan, and step-by-step help with XAMPP and GitHub Desktop.
- **What I changed and why:** [FILL IN: e.g. my own screenshots, my own ER diagram, my own bug]

---

## Feature built WITHOUT AI: [FILL IN: name of the feature]
This feature was written by me alone, without asking any AI. I can change it live.
- **Why I chose it:** [FILL IN]
- **Files and functions:** [FILL IN]
- **How it works, in my own words:** [FILL IN]
- **How I tested it:** [FILL IN]
- **Commit that shows it:** [FILL IN: commit message and link]

## Problems I found in the AI's code
Write real problems only. Examples of what to look for: wrong results, missing checks, confusing code.
- [FILL IN: problem, how I found it, how I fixed it, which commit]

Note from the AI's own testing (not my finding): the first version used `mb_substr`, which failed when the mbstring extension was off. The AI added fallback functions in `includes/functions.php`.

## What I tested myself
Tick each box after I really test it in my browser (desktop and phone size):
- [ ] Signup with an empty form, a bad email, a short password
- [ ] Login, logout, five wrong passwords (lock)
- [ ] Upload a valid file, a wrong file type, a file over 10 MB, the same file twice
- [ ] Admin approves and rejects (with reason); student sees the notification
- [ ] Search and every filter, pagination on page 2 and 3
- [ ] Bookmark, rating (once per user, not own upload), report
- [ ] Student cannot open admin pages or admin API actions
- [ ] Dark mode, profile edit, password change
- [ ] 404 page, error page when MySQL is stopped
- [ ] Layout on a phone-width screen

## Security check (I confirm by reading the code, not by trusting the AI)
- [ ] Passwords use `password_hash()` / `password_verify()`; no md5 or plain text anywhere
- [ ] Every SQL query uses prepared statements (I searched the project for string-built SQL)
- [ ] All forms and Fetch calls check the CSRF token
- [ ] Uploaded files cannot run as PHP; downloads go through `download.php`
- [ ] Admin-only actions check the role on the server, not only in the page
- [ ] No real passwords or secrets in the GitHub repository
