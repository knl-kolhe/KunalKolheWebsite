# Blog

A small, self-contained blog for `kunalkolhe.com`. It runs on PHP with
flat-file JSON storage, so there is no database to set up. The public blog
lives at `/blog/`; the admin manager lives at `/blog/admin/`.

The blog has no comments or likes. Visitors can send a message through the
contact form (delivered by email), and every post has a share/copy-link
button.

## Requirements

- PHP 7.4 or newer (PHP 8.x recommended).
- Write access to `blog/data/` (usually `0755` for the folder is enough).
- PHP `mail()` enabled for the contact form.
- No database, Composer packages, or external services.

## Deploy

The site is deployed from GitHub `master` to Hostinger automatically.

1. Push the repository to `master`; Hostinger pulls it into `public_html`.
2. Make sure `blog/data/` is writable by PHP (`0755` for the folder is
   usually enough).
3. Visit `https://kunalkolhe.com/blog/admin/setup.php` once.
4. Open `blog/data/setup-key.php` in Hostinger File Manager, copy the key,
   and use it to create your admin username and password.
5. The setup page disables itself once an admin exists. You can leave it in
   place; if you delete it, a future Git deploy will restore it, but it will
   still refuse to run.

The site nav links to `/blog/`.

## Git deployments and data

Hostinger's Git deployment resets files tracked by the repository and pulls
the latest commit. Files it does not track are left in place. The runtime
files in `blog/data/` are gitignored, so posts and the admin account survive
normal deployments. Back up `blog/data/` anyway. Do not run
`git clean -fdx` on the server; that would delete the blog data.

## Writing and managing posts

- Admin dashboard: `https://kunalkolhe.com/blog/admin/`
- Create a post with **New post**.
- Posts can be **Draft** or **Published**. Drafts are visible only to a
  logged-in admin (via a draft preview link).
- Post content uses a small Markdown subset:
  headings, paragraphs, **bold**, *italic*, links, images, blockquotes,
  unordered and ordered lists, inline code, and fenced code blocks.
- Deleting a post removes only the post.

## Contact form

- The form is shown on the blog index and on every published post.
- Messages are emailed directly to `CONTACT_EMAIL` (default
  `knl.kolhe@gmail.com`) through PHP `mail()`.
- The form validates name, email, and message length, uses a CSRF token and
  a honeypot, and limits successful sends to
  `CONTACT_MAX_PER_WINDOW` per `CONTACT_WINDOW_MINUTES` per IP.
- Messages are not stored in the blog data files; the email is the record.
- If `mail()` fails, the visitor sees an error and a direct email link.
- Deliverability depends on the host. If messages land in spam, configure
  email/SMTP in Hostinger or change `CONTACT_FROM` in `includes/config.php`
  to a mailbox/domain you control.

## Share button

The share button uses the browser's native share sheet on supported devices
and copies the URL to the clipboard on desktop. A status message confirms
the result.

## Data

All runtime data lives in `blog/data/`:

| File | Contents |
| --- | --- |
| `posts.php` | Posts |
| `admin.php` | Admin username + password hash |
| `setup-key.php` | One-time setup key (deleted after setup) |
| `login-attempts.php` | Login throttling data |
| `contact-attempts.php` | Contact form rate-limit data |

These files are generated automatically and are gitignored. They are PHP
files containing base64-encoded JSON, and the folder is also protected with
`.htaccess`. Back up `blog/data/` to back up the blog.

If you are upgrading from the earlier version that had comments and likes,
you can delete `comments.php` and `likes.php` from `blog/data/`; they are no
longer used.

## Configuration

Edit `includes/config.php`:

- `BLOG_TITLE`, `BLOG_TAGLINE`
- `BLOG_BASE` (default `/blog`; update if the folder moves)
- `CONTACT_EMAIL`, `CONTACT_FROM`, `CONTACT_FROM_NAME`
- `CONTACT_MAX_PER_WINDOW`, `CONTACT_WINDOW_MINUTES`
- `LOGIN_MAX_ATTEMPTS`, `LOGIN_WINDOW_MINUTES`

## Security notes

- Admin passwords are hashed with `password_hash()`.
- State-changing actions use CSRF tokens and POST requests.
- Admin login is rate-limited by IP hash.
- Post content is escaped before Markdown formatting, so raw HTML does not
  execute.
- Contact form fields are escaped in the UI and stripped of newlines before
  being used in email headers.
- The first-run setup key prevents an anonymous visitor from claiming the
  admin account.
- There is no file upload feature.

## Limitations

- No comments or likes.
- No email notifications beyond the contact form.
- No media uploads (link to images externally if needed).
- Contact messages are not stored on the server.
- Flat-file storage is intended for a personal blog with modest traffic.
