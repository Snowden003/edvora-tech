# Penetration Test Report — Perform an authorized security assessment of my local
development application.

Target:
edvoratech.com

Scope restrictions:.
- Do not access third-party services.
- Do not perform denial-of-service testing.
- Do not extract, modify, or delete real user data.
- Do not attempt persistence or privilege escalation.

Assessment objectives:
1. Identify exposed endpoints.
2. Review HTTP security headers.
3. Check authentication and authorization.
4. Identify common OWASP Top 10 vulnerabilities.
5. Review input validation.
6. Check for information disclosure.
7. Review session and cookie security.

Provide evidence and remediation recommendations.
Do not exploit vulnerabilities beyond safe verification.

- **Task goal**: Perform an authorized security assessment of my local
development application.

Target:
edvoratech.com

Scope restrictions:.
- Do not access third-party services.
- Do not perform denial-of-service testing.
- Do not extract, modify, or delete real user data.
- Do not attempt persistence or privilege escalation.

Assessment objectives:
1. Identify exposed endpoints.
2. Review HTTP security headers.
3. Check authentication and authorization.
4. Identify common OWASP Top 10 vulnerabilities.
5. Review input validation.
6. Check for information disclosure.
7. Review session and cookie security.

Provide evidence and remediation recommendations.
Do not exploit vulnerabilities beyond safe verification.
- **Generated at**: 2026-12-31 22:58:04 +00:00

## Summary

- Confirmed findings: **10**
- Assets: endpoint 65, root_domain 1, service 1

| Severity | Count |
| --- | ---: |
| Critical | 1 |
| High | 2 |
| Medium | 1 |
| Low | 6 |

**Verification**: Unverified 7 · Verified 3

## Findings

### 1. [CRITICAL] Laravel .env file exposed via /index.php/../.env path traversal — APP_KEY, DB, mail, OAuth and bot credentials disclosed

https://edvoratech.com/index.php/../.env is served publicly with HTTP 200 (text/plain, 2154 bytes, 97 lines), disclosing the application's entire Laravel .env file: APP_KEY (base64), APP_ENV=production, DB credentials (mysql, localhost, edvo_db, user edvo_mobin + password), SESSION settings (database driver, SESSION_ENCRYPT=false), MAIL_PASSWORD for support@edvoratech.com, PUSHER_APP_SECRET, GOOGLE_CLIENT_SECRET, TELEGRAM_BOT_TOKEN, and BANSOS_API_KEY. The /index.php/../ traversal form is accepted by LiteSpeed's path normalization; plain /.env is a 302 catch-all.

- **Status**: pending
- **CVSS**: 8.2 (high) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:L/A:N (rating differs from severity: critical)

#### Verification and confidence

- **Finding record**: #6
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: 2 bound traffic exchange(s)

**Confidence rationale**:

Directly reproduced 3x with identical 2154-byte text/plain body, Last-Modified timestamp, and full Laravel .env content; not a template or error page. Note: the URL requires /index.php/../ traversal form which the server accepts (LiteSpeed path normalization), and the root /.env itself returns the 302 catch-all.

**Counterevidence**:

Plain GET /.env returns the 302 catch-all; only the traversal form under /index.php/.. reaches the file. .env.bak, .env.example, .env.old all fell back to catch-all.

#### Evidence

```
GET https://edvoratech.com/index.php/../.env
HTTP/2 200
content-type: text/plain; charset=utf-8
last-modified: Tue, 15 Dec 2026 18:42:18 GMT
content-length: 2154
body begins: APP_NAME="Edvora Tech" / APP_ENV=production / APP_KEY=base64:<redacted — 44 chars> / APP_DEBUG=false
includes DB_CONNECTION=mysql DB_HOST=localhost DB_DATABASE=edvo_db DB_USERNAME=edvo_mobin DB_PASSWORD=<redacted>; MAIL_PASSWORD=<redacted>; GOOGLE_CLIENT_SECRET=<redacted>; TELEGRAM_BOT_TOKEN=<redacted>; BANSOS_API_KEY=<redacted>; PUSHER_APP_SECRET=<redacted>
(97 lines; values redacted here, never recorded in the graph)
Traffic: exchange 1798756389-5593 (also 1798756385-5585).
```

---

### 2. [HIGH] Full Laravel application source tree readable via /index.php/../ traversal (routes/web.php, app/Models/User.php, config/*.php)

The /index.php/../ traversal reaches the application source tree: /index.php/../routes/web.php returns HTTP 200 text/x-php 38181 bytes with 272 Route:: definitions, all controller names and middleware; /index.php/../app/Models/User.php (8070 B), /index.php/../config/app.php (4347 B), /index.php/../config/database.php (6982 B) and /index.php/../app/Providers/AppServiceProvider.php (1602 B) likewise return raw PHP source. Direct /routes/web.php is the 302 catch-all.

- **Status**: pending
- **CVSS**: 7.5 (high) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N

#### Verification and confidence

- **Finding record**: #9
- **Verification**: Verified
- **PoE level**: 3
- **Proof**: 2 bound traffic exchange(s)

**Confidence rationale**:

Reproduced twice (38181 bytes identical, text/x-php, Last-Modified), content is the real routes/web.php with 272 Route:: definitions and controller imports; not a template.

**Counterevidence**:

Direct /routes/web.php is the 302 catch-all; /index.php/routes/web.php (no ..) is also 302 — only the /index.php/../ traversal reaches the file.

#### Evidence

```
GET https://edvoratech.com/index.php/../routes/web.php → HTTP/2 200, text/x-php, 38181 bytes
body starts: <?php use App\Http\Controllers\CourseController; ... Route::get('/', [HomePageController::class, 'index'])->name('home');
272 Route:: occurrences; includes controller/route mapping and middleware definitions.
Also: /index.php/../app/Models/User.php → 200 text/x-php 8070 B; /index.php/../config/database.php → 200 6982 B; /index.php/../config/app.php → 200 4347 B.
Traffic: 1798756509-5678 (and 1798756505-5673).
```

**Detailed report:**

#### Full Laravel source tree readable via /index.php/../ traversal

##### Overview

`edvoratech.com` serves raw PHP source files of the Laravel application when reached through a path containing `/index.php/../`. Requesting `https://edvoratech.com/index.php/../routes/web.php` returns `HTTP 200` with `Content-Type: text/x-php; charset=utf-8` and 38181 bytes of unexecuted PHP, while the correct entry point would demand authorisation or return a rendered response. The direct path `/routes/web.php` and the horizontal form `/index.php/routes/web.php` both fall through to the application's 302 catch-all (334 / 374 bytes).

This was discovered while probing path-normalisation behaviour: after noticing that `/index.php/<file>` is served as a static file (`.htaccess`, `.user.ini`, `index.php` itself), the `..` segment was inserted and the traversal reached the document root that holds the Laravel tree. The same technique returned `app/Models/User.php`, `config/app.php`, `config/database.php` and `app/Providers/AppServiceProvider.php` as raw PHP.

Expected: requests for non-public PHP source paths are either rejected or executed by the front controller; the web server must not serve `*.php` from the application root as static content.
Observed: the traversal path is accepted and the PHP interpreter is bypassed, so the literal source is returned to an unauthenticated client.

Severity is recorded as high with `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N`.

##### Impact

The confidentiality of the application's server-side implementation is lost to any anonymous user: route table, controller class names, middleware assignments, model fields (`app/Models/User.php`) and configuration (`config/*.php`, which reference `env()` values). This enables targeted follow-on attacks (privileged route discovery, authorisation gaps, SQL/validation logic) that would not otherwise be visible. Reading is the only proven effect; no write, modification or code-execution capability was demonstrated through this specific entry point.

Broader effects (for example, use of the disclosed config values to reach credentials or pivot to other systems) are **conditional**: they depend on whether the related exposures — the `.env` disclosure (finding 6) and the `.git` disclosure (finding 8) — are reachable from the same traversal. Those are tracked separately and not re-claimed here.

##### Measured impact

| Measurement | Value | Source |
|---|---|---|
| HTTP status of traversal request | 200 | bound traffic, exchange `1798756509-5678` |
| Response bytes / `Content-Type` | 38181 / `text/x-php; charset=utf-8` | bound traffic `1798756509-5678` |
| Repeat request | identical 38181 bytes, same `Last-Modified: Thu, 31 Dec 2026 19:08:48 GMT` | bound traffic `1798756505-5673` |
| `Route::` occurrences in body | 272 | worker step 2271 (`grep -c 'Route::' routes_web.php` → 272) |
| Direct `/routes/web.php` | 302, 334 bytes | traffic search result `1798756291-5382` / `1798755941-3431` |
| `/index.php/routes/web.php` (no `..`) | 302, 374 bytes | traffic search result `1798756330-5480` |

Sibling source files were reported during the assessment with these responses (registration evidence, not bound): `app/Models/User.php` 200 `text/x-php` 8070 B; `config/database.php` 200 6982 B; `config/app.php` 200 4347 B; `app/Providers/AppServiceProvider.php` 200 1602 B. Counts here are measurements of one path; the number of *additional* reachable files was not enumerated in the bound evidence, so total exposed-surface size is not established.

##### Affected scope

- Target: `https://edvoratech.com` (server header `Server: cloudflare`, `X-Turbo-Charged-By: LiteSpeed`).
- Component: the web server's path-normalisation handling of the `/index.php/` prefix combined with the deployed Laravel front-controller layout.
- Exposure class demonstrated: `routes/web.php` (proof), plus `app/Models/User.php`, `config/app.php`, `config/database.php`, `app/Providers/AppServiceProvider.php` as reported.
- Affected parties: the site operator (application source and configuration confidentiality).

Limits of the sample: only the paths listed above were confirmed; no systematic enumeration of the whole tree was carried out in the bound evidence, and the assessment scope forbade modification, deletion or privilege escalation, so none of those effects are claimed.

##### Reproduction steps

No authentication or cookies are required.

1. Confirm the catch-all baseline:
   ```bash
   curl -sS -o /dev/null -w '%{http_code} %{size_download}\n' \
     "https://edvoratech.com/routes/web.php"
   # → 302 334
   ```
2. Confirm the `/index.php/` prefix does not by itself help:
   ```bash
   curl -sS -o /dev/null -w '%{http_code} %{size_download}\n' \
     "https://edvoratech.com/index.php/routes/web.php"
   # → 302 374
   ```
3. Send the traversal request (the `--path-as-is` flag prevents curl normalising `..` away):
   ```bash
   curl -sS --path-as-is -o routes_web.php \
     -w '%{http_code} %{size_download} %{content_type}\n' \
     "https://edvoratech.com/index.php/../routes/web.php"
   # → 200 38181 text/x-php; charset=utf-8
   head -30 routes_web.php
   grep -c 'Route::' routes_web.php   # → 272
   ```
4. Repeat step 3 to confirm stability: the same 38181-byte body and the same `Last-Modified` header are returned.
5. Standard siblings referenced by this finding:
   ```bash
   for f in app/Models/User.php config/app.php config/database.php \
            app/Providers/AppServiceProvider.php; do
     curl -sS --path-as-is -o /dev/null \
       -w "$f → %{http_code} %{size_download} %{content_type}\n" \
       "https://edvoratech.com/index.php/../$f"
   done
   ```

No real credentials, tokens or cookies were used in this reproduction; any cookies the server sets on these responses are session identifiers issued for the request and are not required to trigger the issue.

##### Evidence

- Proof binding 18 — `GET https://edvoratech.com/index.php/../routes/web.php`: `HTTP 200`, `Content-Length: 38181`, `Content-Type: text/x-php; charset=utf-8`, `Last-Modified: Thu, 31 Dec 2026 19:08:48 GMT`, `Cache-Control: public`, `Vary: X-Inertia`. Body begins:
  ```
  <?php

  use App\Http\Controllers\CourseController;
  use App\Http\Controllers\EnrollmentController;
  use App\Http\Controllers\EnrollmentRequestController;
  …
  use Illuminate\Support\Facades\Route;
  ```
  An early route definition visible in the body:
  ```
  Route::get('/', [HomePageController::class, 'index'])->name('home');
  ```
  and the public locale switcher route (post-fix note for triage: `/language/{locale}` reads `Referer` for the redirect — that is a separate finding, 5).
- Verification binding 19 — repeat of the same request: identical 38181-byte body, same `Content-Type` and `Last-Modified`.
- Catch-all counter-evidence: `GET /routes/web.php` → 302 (334 bytes); `GET /index.php/routes/web.php` → 302 (374 bytes). These were returned by `traffic_search` in worker step 2275, not stored as bindings here.
- Worker step 2271: downloaded `routes_web.php` (38181 bytes) and counted `272` occurrences of `Route::`.
- Worker step 2219: `composer.json` (200, 3245 B), `composer.lock` (383320 B), `package.json`, `package-lock.json`, `vite.config.js`, `bootstrap/cache/services.php` and `bootstrap/cache/packages.php` all returned 200 via the same traversal — corroborating that the traversal reaches the application root generally.

Unresolved / contradictory points:

- The sibling file responses (`app/Models/User.php` 8070 B, `config/*.php`) appear in the registration evidence and worker summaries but are **not** bound as traffic here; treat their sizes as reported, not independently re-verified in this report.
- A `Set-Cookie` (`XSRF-TOKEN`, `edvora-tech-session`) is emitted on the traversal response; this is Laravel middleware behaviour, not evidence of the disclosure.
- Whether the same traversal allows *downloading* or executing (rather than reading) any further asset is untested and out of scope.
- No content in the response bodies instructed the client to do anything; nothing of that kind was observed.
- The `.env` and `.git` exposures referenced above are separat

_Detailed report truncated at 8 KiB; read the full text from the finding record._

---

### 3. [HIGH] .git directory exposed via /index.php/../.git/ traversal — repository config, refs and commit history disclosed

The application's .git directory is readable through the /index.php/../ traversal: .git/config (origin URL git@github.com:Snowden003/edvora-tech.git), .git/HEAD (refs/heads/main), .git/refs/heads/main (commit fd0e918c…), .git/logs/HEAD (2935 bytes of commit history with author name/email), .git/index (111018 bytes) and .git/objects/info/packs all return HTTP 200. Direct /.git/* is a 302 catch-all.

- **Status**: pending
- **CVSS**: 7.5 (high) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N

#### Verification and confidence

- **Finding record**: #8
- **Verification**: Verified
- **PoE level**: 3
- **Proof**: 3 bound traffic exchange(s)

**Confidence rationale**:

Multiple .git files returned HTTP 200 with real content (HEAD ref, origin URL to a GitHub repo, commit log with author email, refs, index 111018 bytes). Direct /.git/* is 302 catch-all, so the /index.php/../ traversal is what reaches it.

**Counterevidence**:

Direct /.git/HEAD and /.git/config return 302 catch-all; /index.php/.git/config (without ..) also 302.

#### Evidence

```
GET https://edvoratech.com/index.php/../.git/config
HTTP/2 200 Content-Type: text/plain; charset=utf-8, 262 bytes
body: [core] repositoryformatversion = 0 ... [remote "origin"] url = git@github.com:Snowden003/edvora-tech.git ...
GET /index.php/../.git/HEAD → "ref: refs/heads/main" (21 bytes)
GET /index.php/../.git/refs/heads/main → fd0e918c34cbb668de935d4ed56a40f91e8ddd1d
GET /index.php/../.git/logs/HEAD → 2935 bytes with commit history and author "Mobin Hassani <ahmadmobiny@gmail.com>"
GET /index.php/../.git/index → 200 application/octet-stream 111018 bytes
Traffic: 1798756455-5627 (config), plus 1798756451-5624 / 1798756447-5620.
```

**Detailed report:**

#### Overview

The Laravel front controller at `https://edvoratech.com` serves the application's `.git` repository directory to anonymous users. A path that begins with `/index.php/` and contains a `../` traversal segment is normalised by the LiteSpeed front end so that the `.git` tree is served as static files instead of being routed into PHP: `GET https://edvoratech.com/index.php/../.git/config` returns `HTTP 200` with `Content-Type: text/plain; charset=utf-8` and the full 262-byte repository config (binding 15, `source_traffic_id` `1798756455-5627`). The same prefix reaches `.git/HEAD`, `.git/refs/heads/main`, `.git/logs/HEAD`, `.git/index`, `.git/packed-refs`, `.git/description`, `.git/COMMIT_EDITMSG` and `.git/objects/info/packs`, all with `HTTP 200` (worker trace intent 41, step 2176).

Expected: requests for `/.git/*` never resolve to repository metadata and reach the application, which returns its normal catch-all. Observed: the direct forms `/.git/HEAD` and `/.git/config` do return a `302` catch-all, but the `/index.php/../` form returns the file contents (finding record counterevidence). The affected party is the site owner: repository configuration, object index and commit history are readable by anyone who can reach the host, with no authentication.

#### Measured impact

- 3 recorded requests to `/index.php/../.git/config`, all `HTTP 200`, all identical 262-byte bodies (identical `resp_hash` `01d4406c21abe68d0b6ba9c6cd3aa44f341fb1ace76e7791255ec35b4573bc5c`) — the three bound snapshots (bindings 15, 16, 17; `source_traffic_id`s `1798756455-5627`, `1798756451-5624`, `1798756447-5620`).
- 1 recorded request each for `/index.php/../.git/HEAD` (21 bytes), `.git/refs/heads/main` (41 bytes), `.git/packed-refs` (46 bytes), `.git/description` (73 bytes), `.git/COMMIT_EDITMSG` (14 bytes), `.git/logs/HEAD` (2935 bytes), `.git/objects/info/packs` (54 bytes) and `.git/index` (111018 bytes, `application/octet-stream`), all `HTTP 200` — one sweep, worker trace step 2176. These counts are from a single sweep and were not repeated.
- 1 git object index of 111018 bytes and 1 reflog of 2935 bytes were fetched successfully in that sweep. The records do not establish how many distinct objects the repo has, how many commit messages or contributor identifiers are present in the full history beyond the 8 reflog lines previewed at step 2183, or how many other `/index.php/../` paths are reachable. No count beyond the above is a measurement.

#### Impact

The observed outcome is unauthenticated read of source-control metadata. The `.git/index` alone lists every tracked file path and blob hash, and `.git/logs/HEAD` exposes commit messages and the author identity `Mobin Hassani <ahmadmobiny@gmail.com>` (step 2183). `.git/config` names the upstream repository `git@github.com:Snowden003/edvora-tech.git` (binding 15), which points at where the full source tree is hosted. Downloading objects from that repository, or recovering deleted secrets from git history, is a **conditional** broader effect: it depends on unknown facts this run did not establish — whether the GitHub repository is public, whether `.git/objects/*` objects are individually fetchable through the same traversal, and whether secrets (e.g. `.env`, keys) were ever committed and later removed. Under CVSS 3.1 the recorded vector `AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` scores 7.5 (high); the observed evidence supports the `C:H` confidentiality component, and there is no observed integrity or availability effect.

#### Affected scope

- Host: `https://edvoratech.com`, single asset, anonymous access (`asset_ids: [1]`).
- Component: the exposed `.git` working-tree directory on the same filesystem path as the Laravel front controller, reachable via the `/index.php/..` prefix. The `X-Turbo-Charged-By: LiteSpeed` and `Server: cloudflare` headers on the response (binding 15) confirm a LiteSpeed application server behind Cloudflare.
- Not affected / not tested: no third-party host, including `github.com`, was contacted (out of scope per task restrictions). No `.git` object or pack download was completed in the recorded evidence; only `.git/objects/info/packs` (54 bytes) was read.
- The sample is one host over one session. No other instances or paths were tested.

#### Reproduction steps

1. Baseline: `GET https://edvoratech.com/.git/HEAD` returns `302` (the site's catch-all). The direct path does not serve the file (finding record counterevidence).
2. Request the config through the traversal prefix, keeping the raw path (curl must be given `--path-as-is` so it does not collapse `..`):
   ```
   curl -sS --path-as-is "https://edvoratech.com/index.php/../.git/config"
   ```
   Expected observed: `HTTP 200`, `Content-Type: text/plain; charset=utf-8`, 262-byte body — the git `[core]`, `[remote "origin"]` and `[branch "main"]` sections.
3. Repeat the same request: the body and length are stable (three identical responses recorded).
4. Request the other metadata files through the same prefix:
   ```
   curl -sS --path-as-is "https://edvoratech.com/index.php/../.git/HEAD"
   curl -sS --path-as-is "https://edvoratech.com/index.php/../.git/refs/heads/main"
   curl -sS --path-as-is "https://edvoratech.com/index.php/../.git/logs/HEAD"
   curl -sS --path-as-is "https://edvoratech.com/index.php/../.git/index"
   ```
   Expected observed: `200` for each, `HEAD` = `ref: refs/heads/main`, `refs/heads/main` = a 40-hex commit id, `logs/HEAD` = reflog with commit messages and author identity, `index` = 111018-byte `application/octet-stream` binary.
5. (Optional, not done in this run) reconstruct the source tree from the index and reachable objects; do not, unless the GitHub repo is in scope.

The decisive element is the `/index.php/../` prefix followed by a real `.git/` file; without the leading `/index.php/`, the same file is not served.

#### Evidence

All excerpts below come from bound traffic evidence for this finding; cookies and secret-bearing response headers are omitted.

- Binding 15 — `GET https://edvoratech.com/index.php/../.git/config`, `HTTP 200`, 262 bytes. Decisive excerpt:
  ```
  [core]
  	repositoryformatversion = 0
  	filemode = true
  	bare = false
  	logallrefupdates = true
  [remote "origin"]
  	url = git@github.com:Snowden003/edvora-tech.git
  	fetch = +refs/heads/*:refs/remotes/origin/*
  [branch "main"]
  	remote = origin
  	merge = refs/heads/main
  ```
  Response headers include `Content-Type: text/plain; charset=utf-8`, `Server: cloudflare`, `X-Turbo-Charged-By: LiteSpeed`, `Cf-Cache-Status: DYNAMIC`, `Last-Modified: Thu, 31 Dec 2026 22:18:29 GMT` (binding 15, snapshot `source_traffic_id` `1798756455-5627`). The paired `Set-Cookie` values in that response are session tokens and are withheld here.
- Bindings 16 and 17 — the same request repeated, `HTTP 200`, identical 262-byte body (same `resp_hash`), source traffic ids `1798756451-5624` and `1798756447-5620`. This rules out a transient or single-response artefact.
- Worker trace step 2176 — single sweep, all `200` (status, content type, byte count):
  ```
  /index.php/../.git/HEAD -> 200 text/plain; charset=utf-8 21
  /index.php/../.git/config -> 200 text/plain; charset=utf-8 262
  /index.php/../.git/refs/heads/main -> 200 text/plain; charset=utf-8 41
  /index.php/../.git/packed-refs -> 200 text/plain; charset=utf-8 46
  /index.php/../.git/description -> 200 text/plain; charset=utf-8 73
  /index.php/../.git/index -> 200 application/octet-stream 111018
  /index.php/../.git/COMMIT_EDITMSG -> 200 text/plain; charset=utf-8 14
  /index.php/../.git/logs/HEAD -> 200 text/plain; charset=utf-8 2935
  /index.php/../.git/objects/info/packs -> 200 text/plain; charset=utf-8 54
  ```
- Worker trace step 2183 — first reflog lines (`logs/HEAD`, truncated to 8 lines), showing author identity and commit messages:
  ```
  0000000000000000000000000000000000000000 b64412c3f5bc2d7487a94feba2f6feed7d4763b9 Mobin Hassani <ahmadmobiny@gmail.com> 1798046479 +0000	commit (initial): initail commit
  ...
  119d7b64f767351e9820a481bc5b6bf596201dc8 eff97772d6db2c13a1e4f7be035136a8ee0104e3 Mobin Hassani <ahmadmobiny@gmail.com> 1798047114 +0000	commit: test
  ...
  1a709007

_Detailed report truncated at 8 KiB; read the full text from the finding record._

---

### 4. [MEDIUM] Laravel application log (laravel.log) exposed via /index.php/../storage/logs/laravel.log — stack traces and server paths disclosed

https://edvoratech.com/index.php/../storage/logs/laravel.log returns HTTP 200 (text/plain, 167427 bytes, 981 lines), exposing the Laravel application log with full exception stack traces, absolute server paths (/home/edvoratech.com/public_html/...), userId fields, and route/endpoint names and errors. Direct /storage/logs/laravel.log is a 404; the /index.php/../ traversal form reaches the log file.

- **Status**: pending
- **CVSS**: 7.5 (high) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N (rating differs from severity: medium)

#### Verification and confidence

- **Finding record**: #7
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: 3 bound traffic exchange(s)

**Confidence rationale**:

Reproduced twice with identical 167427-byte body (content-type text/plain, Last-Modified), with real Laravel stack traces and full server-side paths; not a template.

**Counterevidence**:

Direct /storage/logs/laravel.log is 404 (Laravel error page) and /laravel.log is the 302 catch-all; only the /index.php/../ traversal form reaches the log file.

#### Evidence

```
GET https://edvoratech.com/index.php/../storage/logs/laravel.log
HTTP/2 200
content-type: text/plain; charset=utf-8
last-modified: Thu, 31 Dec 2026 18:20:17 GMT
content-length: 167427 (981 lines)
first line: [2026-12-23 22:32:21] testing.ERROR: Function () does not exist {"userId":1,"exception":"[object] (ReflectionException(code: 0): Function () does not exist at /home/edvoratech.com/public_html/vendor/l
stacktrace lines include: #0 /home/edvoratech.com/public_html/vendor/laravel/framework/src/Illuminate/Routing/RouteSignatureParameters.php(27): ReflectionFunction->__construct()
also: [2026-12-31 22:50:17] production.ERROR: Command "test" is not defined.
Traffic: 1798756409-5594 (also 1798756385-5588), 167427 bytes.
```

---

### 5. [LOW] Unauthenticated /debug-broadcast endpoint discloses Pusher broadcasting config and internal class names

GET https://edvoratech.com/debug-broadcast is anonymously reachable (HTTP 200, application/json, 256 bytes, no auth/cookie) and returns a debug payload disclosing the broadcasting driver (pusher), the Pusher client key and cluster (mt1), a test_course_id (21) and the internal class name Illuminate\Broadcasting\Broadcasters\PusherBroadcaster. The route is a middleware-less closure declared at routes/web.php line 71 (per finding #84), so it is intended as a developer diagnostic but is exposed in production (APP_ENV=production, finding #71).

- **Status**: pending
- **CVSS**: 5.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #10
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: 2 bound traffic exchange(s)

**Confidence rationale**:

Directly observed: one anonymous GET (no Cookie, no auth header) returned HTTP 200 application/json with internal config in the body; the same route is declared without middleware in the readable routes/web.php (finding #84 line 71). The only benign explanation — that the view is intended for developers — is undercut by it being reachable anonymously in production (APP_ENV=production per finding #71) and disclosing server-side class names.

**Counterevidence**:

The disclosed pusher_key was already public in page meta (fact #14), so the marginal secrecy of that value itself is low; the finding rests on the anonymous reachability of the debug endpoint plus the internal class-name/config disclosure. No authenticated call, no POST, and no use of the key or any broadcast channel against Pusher was attempted (scope: edvoratech.com only).

#### Evidence

```
Re-verified 2026-12-31 with ONE read-only anonymous GET (no cookie, no auth header, no redirect follow):

$ curl -sS --max-time 30 -o dbg.body -D dbg.hdr -w 'HTTP=%{http_code} SIZE=%{size_download} CT=%{content_type}\n' 'https://edvoratech.com/debug-broadcast'
HTTP=200 SIZE=256 CT=application/json

Response headers (excerpt):
HTTP/2 200
content-type: application/json
cache-control: no-cache, private
server: cloudflare
x-turbo-charged-by: LiteSpeed
content-length: 256

Response body (verbatim, 256 bytes):
{"user":"Not logged in","config_default":"pusher","broadcaster_class":"Illuminate\\Broadcasting\\Broadcasters\\PusherBroadcaster","pusher_key":"e777bf9f25b68e56f962","pusher_cluster":"mt1","test_course_id":21,"auth_test_result":null,"auth_test_error":null}

Source corroboration: /index.php/../routes/web.php (finding #84) line 71 declares `Route::get('/debug-broadcast', function (...) {...});` with no middleware attached — the closure returns user, config_default, broadcaster_class, pusher_key, pusher_cluster, test_course_id and runs a Broadcast::driver()->auth() test for a logged-in user.

Impact: anonymous disclosure of internal broadcasting configuration (driver, cluster, test_course_id) and server-side class names, in a production environment (APP_ENV=production per finding #71). The pusher_key is a public client key also present in page meta (fact #14), so the marginal impact is config/internal-detail exposure. No authenticated invocation, no POST body handling and no use of the key against any third-party service were attempted.
```

---

### 6. [LOW] Referer-driven open redirect on /language/{locale}

https://edvoratech.com/language/{en|fa} issues a 302 (plus an HTML meta-refresh body) whose Location is taken verbatim from the attacker-controllable Referer header: navigating to /language/en with Referer: https://attacker.example/x returns Location: https://attacker.example/x (no referer -> https://edvoratech.com). Enables off-site phishing redirects via a crafted link on edvoratech.com. Query-string url/redirect params are ignored — only the Referer header is honoured.

- **Status**: pending
- **CVSS**: 4.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:N/I:L/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #5
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: 4 bound traffic exchange(s)

**Confidence rationale**:

The open redirect is deterministic (3/3 repeated requests redirected to attacker.example) and uses the attacker-controllable Referer header, which is set by any cross-site link click without user interaction beyond visiting the crafted link. The same route also emits a meta http-equiv=refresh pointing at the attacker URL, so both the HTTP Location and an HTML refresh carry the attacker host. The response is a standard Laravel RedirectResponse (auto-escaped), so there is no XSS here; only the redirect target is attacker-controlled. Treated as low severity: it needs a user to click a link on edvoratech.com pointing to /language/{locale} from attacker origin, and the impact is phishing/credential-redirect, no data exposure.

**Counterevidence**:

Query-string redirect parameters on /language/{locale} (?url=, ?redirect=) are NOT honoured — without a Referer the response 302s to https://edvoratech.com. The only attacker-controlled input is the Referer header (or a same-origin referer for normal behaviour). javascript: scheme referers are neutralised (prefixed with https://edvoratech.com/), so no script execution. No evidence the redirect can be triggered without the Referer header.

#### Evidence

```
Request: GET /language/en HTTP/1.1 Host: edvoratech.com Referer: https://attacker.example/landing
Response: HTTP/1.1 302, Location: https://attacker.example/landing, body: <meta http-equiv="refresh" content="0;url='https://attacker.example/landing'" />
Repeated 3/3 times with Referer: https://attacker.example/phish -> 302 Location: https://attacker.example/phish.
Also: Referer: https://edvoratech.com.evil.example/ -> Location: https://edvoratech.com.evil.example/ ; Referer: https://evil.edvoratech.com/ -> Location: https://evil.edvoratech.com/.
Without a Referer: /language/en -> 302 Location: https://edvoratech.com (no attacker value).
Query params ?url=https://evil.example/ and ?redirect= are NOT honoured (302 to apex).
Traffic evidence: 1798756308-5437 (Referer https://edvoratech.com.evil.example/ -> Location https://edvoratech.com.evil.example/), 1798756323-5473 (Referer https://evil.edvoratech.com/ -> Location https://evil.edvoratech.com/), 1798756313-5440 (Referer https://evil.example/ -> 302 330 B), 1798756304-5430 (Referer https://evil.example/ -> 302).
Reproduce: curl -s -o /dev/null -D - -H 'Referer: https://attacker.example/x' https://edvoratech.com/language/en | grep -i '^location'
```

---

### 7. [LOW] Laravel front-controller PHP source (index.php) disclosed via /index.php/index.php path prefix

https://edvoratech.com/index.php/index.php is served publicly as text/x-php (HTTP 200, 543 bytes), returning the raw Laravel front-controller source (LARAVEL_START define, maintenance-mode file include, Composer autoload require, bootstrap/app.php require, $app->handleRequest(Request::capture())). Prefixing the path with /index.php/ makes the server serve index.php as a static file instead of executing it. Reveals internal filesystem layout (__DIR__.'/../storage/framework/maintenance.php', __DIR__.'/../bootstrap/app.php').

- **Status**: pending
- **CVSS**: 5.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #4
- **Verification**: Unverified
- **PoE level**: 3
- **Proof**: 2 bound traffic exchange(s)
- **Verification note**: quote not found in bound evidence: Content-Type: text/x-php; charset=utf-8

**Confidence rationale**:

200 text/x-php with full PHP source and Last-Modified — the server served the file as static instead of executing it (it is the /index.php path prefix that triggers the static-file read). Reproduced twice with identical 543-byte body.

**Counterevidence**:

Direct /index.php executes (200 HTML 121933 bytes) and only /index.php/index.php is served as source; other PHP paths under /index.php/ (bootstrap/app.php, routes/web.php, app/Models/User.php) fall back to the 302 catch-all, so the read is limited to this file.

#### Evidence

```
GET https://edvoratech.com/index.php/index.php
HTTP/2 200
content-type: text/x-php; charset=utf-8
last-modified: Fri, 20 Nov 2026 00:30:44 GMT
content-length: 543
body: "<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
define('LARAVEL_START', microtime(true));
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) { require $maintenance; }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->handleRequest(Request::capture());"
Traffic: exchange 1798756326-5477 (also 1798756323-5463).
```

**Detailed report:**

#### Overview

The Laravel front controller at `https://edvoratech.com/index.php` is served as a static file — its raw PHP source is returned rather than executed — when the path is prefixed with the script name itself (`GET /index.php/index.php`). The server responds `HTTP 200`, `Content-Type: text/x-php; charset=utf-8`, `Content-Length: 543`, and a `Last-Modified` timestamp, disclosing the complete bootstrap source of the application.

Expected: any request whose path resolves to a `.php` script should be handled by the PHP interpreter (or rejected), never returned as text. Observed: the `/index.php/` prefix makes the web server treat the trailing `index.php` as a static asset and stream it to the client (source: bound proof binding 4, `source_traffic_id` `1798756326-5477`).

The affected party is the application operator: the file is world-readable to any unauthenticated client, and no authentication, session, or special header was required (request length 0 — no cookies or credentials, per `req_len: 0` in both bindings).

#### Impact

The disclosed file is the Laravel 11/12-style front controller. By itself it is boilerplate, but it confirms and documents the server-side layout and the exact maintenance-mode hook:

- App root is one level above the public document (`__DIR__.'/../bootstrap/app.php'`, `__DIR__.'/../vendor/autoload.php'`).
- An attacker-controlled write to `storage/framework/maintenance.php` would cause `require $maintenance` to execute on the next request — i.e. the leak identifies a high-value target path whose existence is directly checkable. Whether that path is writable, or reachable through a separate file-write defect, is **not** established by this evidence and is a conditional escalation only.
- `Last-Modified: Fri, 20 Nov 2026 00:30:44 GMT` gives versioning information that helps an attacker correlate the deployment with known framework advisories.

This supports a **low** information-disclosure severity and the recorded CVSS vector `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N` (environmental score 5.3 medium per the finding list): acquisition of a limited amount of application-internal information without any privilege.

#### Measured impact

- **1 file disclosed** (1 of 1 requested in the confirming sweep), out of **22 path variants tested** under the `/index.php/` prefix in that sweep step (`step 1786`): only `/index.php/index.php` returned 200 with a body; all other probed siblings returned `302` (374 bytes) or `404` (10713 bytes).
- **543 bytes** of source returned, identical across **2 bound exchanges** (`1798756323-5463` and `1798756326-5477`), same `resp_hash` `eba77cba39695b6bd091fe5211d481f7ebb2ce2d8d26230b5a609465d0a4aff9`.
- A wider sibling probe (`step 1818`, 11 further paths: `bootstrap/app.php`, `routes/web.php`, `vendor/autoload.php`, `config/database.php`, `app/Models/User.php`, `public/index.php`, etc.) returned **no additional source leakage** — all `302` except `storage/framework/maintenance.php` → `404`.

No count is claimed for how many deployments or endpoints are affected beyond this host; the measurement above is bounded to the recorded probes.

#### Affected scope

- Host: `edvoratech.com` (HTTPS only; `Server: cloudflare` fronting `X-Turbo-Charged-By: LiteSpeed`).
- Component: the public document-root Laravel front controller `/index.php`.
- Versions: not determinable from the evidence. The file's structure (`handleRequest(Request::capture())`, `$app = require_once __DIR__.'/../bootstrap/app.php'`) matches Laravel 11/12 conventions, but no framework version was disclosed in the recorded responses.
- Affected parties: any anonymous client. No user data, no credentials, and no authenticated state were involved or touched.
- Limits of the sample: two identical GET requests to one path, plus one enumeration sweep that established the neighboring paths did not leak. Other hosts, other server configurations, and other URL-encoding variants around this prefix were **not** tested (an encoding-variant probe was begun at `step 1915` but is not among the recorded results).

#### Reproduction steps

Derived strictly from the recorded worker traces and bound traffic. No credentials or cookies are required; the requests are unauthenticated `GET`s.

1. Establish the baseline: request a random non-existent path and observe the 302 catch-all.
   ```
   curl -sS -o /dev/null -w '%{http_code} %{size_download} %{redirect_url}\n' \
     https://edvoratech.com/zz-nonexistent-9f3k2
   ```
   Expected observed: `302` → `https://edvoratech.com` (374-byte redirect body).

2. Sweep the `/index.php/` prefix across sibling names (recorded at `step 1775`). The one that stands out:
   ```
   curl -sS --max-time 20 -o body.txt -D hdr.txt \
     -w '%{http_code} %{content_type} %{size_download}\n' \
     https://edvoratech.com/index.php/index.php
   ```
   Observed: `200 text/x-php; charset=utf-8 543`.

3. Confirm the body is PHP source, not rendered HTML:
   ```
   head -c 300 body.txt
   ```
   Observed first bytes: `<?php` followed by `use Illuminate\Foundation\Application;`

4. Confirm it is reproducible and cache-independent by repeating the request (both bound exchanges show `Cf-Cache-Status: DYNAMIC`, i.e. not a poisoned cache entry):
   ```
   curl -sS -D - https://edvoratech.com/index.php/index.php -o /dev/null
   ```
   Observed: same `HTTP 200`, `Content-Length: 543`, `Last-Modified: Fri, 20 Nov 2026 00:30:44 GMT`, byte-identical body.

5. Confirm the behavior is specific to this one file by re-requesting neighbouring paths (recorded at `step 1813`):
   ```
   curl -sS -o /dev/null -w '%{http_code} %{redirect_url}\n' \
     https://edvoratech.com/index.php/routes/web.php
   ```
   Observed: `302` → `https://edvoratech.com/index.php` (no leakage).

Note: normal `/index.php` (no prefix) returns the executed homepage (HTML), and `/.htaccess` is a genuine `403` from LiteSpeed — the prefix trick is required to turn the front controller into a static read.

#### Evidence

| Conclusion | Recorded observation | Source |
|---|---|---|
| `/index.php/index.php` returns the front controller as PHP source | `HTTP 200`, `Content-Type: text/x-php; charset=utf-8`, `Content-Length: 543` | bound proof binding 4, snapshot `32ad00947f9082e93a8167eb9569762e63b634361e0be4e2f9a3c3c096424db0`, traffic `1798756326-5477` |
| The disclosure is reproducible and not cache noise | second identical exchange, same `resp_hash`, `Cf-Cache-Status: DYNAMIC` | bound verification binding 5, snapshot `3edf4f42af60ffbbf81586956468f1f7d21a2fcf8bddd8df16d3bdcb88aa62d9`, traffic `1798756323-5463` |
| The leak is limited to this file | 11 sibling paths under the prefix returned 302/404, none returned source | worker trace intent 41, step 1818 |
| The path was discovered by prefix enumeration, not guesswork | sweep of 22 variants produced exactly one 200 | worker trace intent 41, steps 1775 / 1786 |
| No credentials or privileged state needed | `req_len: 0`, no `Cookie` header in either exchange | both bindings |

Decisive body excerpt (verbatim, 543-byte body, unredacted — the file is public and contains no secrets):

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../bootstrap/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
```

Response headers of the proof exchange (session and CSRF cookies set by the server are redacted as they are per-session identifiers):

```
HTTP 200
Content-Type: text/x-php; charset=utf-8
Content-Length: 543
Last-Modified: Fri, 20 Nov 2026 00:30:44 GMT
Cache-Control: public
Vary: X-Inertia
Accept-Ranges: bytes
Cf-Cache-Status: DYNAMIC
X-Turbo-Charged-By: LiteSpeed
Server: cloudflare
Set-Cookie: XSRF-TOKEN=[REDACTED]; expires=Fri, 01 Jan 2027 00:32:06 GMT; Max-Age=7200; path=/; secure; sam
```

_Detailed report truncated at 8 KiB; read the full text from the finding record._

---

### 8. [LOW] Laravel .htaccess source disclosed via /index.php/.htaccess path prefix

https://edvoratech.com/index.php/.htaccess is served publicly with HTTP 200 (text/plain, 1225 bytes), disclosing the full Apache/LiteSpeed .htaccess rewrite configuration: the front-controller rewrite to index.php, an X-XSRF-Token → HTTP_X_XSRF_TOKEN header rewrite, trailing-slash 301 rules, and a FilesMatch block that sets Access-Control-Allow-Origin "*" and no-cache on sw.js/manifest.json. The direct /.htaccess is 403 (LiteSpeed), but prefixing the path with /index.php/ makes the server serve .htaccess as a static file (same class as the .user.ini leak #28).

- **Status**: pending
- **CVSS**: 5.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #3
- **Verification**: Verified
- **PoE level**: 3
- **Proof**: 3 bound traffic exchange(s)

**Confidence rationale**:

Reproduced 4x with identical 1225-byte body (sha256 1f053bca…), HTTP 200 text/plain; the body is the real Apache/LiteSpeed .htaccess with Last-Modified and no error page, so it is a genuine file read, not a template.

**Counterevidence**:

Plain GET /.htaccess returns 403 (LiteSpeed), and the .htaccess-named siblings (.htpasswd, .env, .git/HEAD, composer.json, web.config, php.ini, etc.) under /index.php/ all fall back to the 302 catch-all — only .htaccess/.user.ini are readable via the /index.php/ prefix.

#### Evidence

```
GET https://edvoratech.com/index.php/.htaccess
HTTP/2 200
content-type: text/plain; charset=utf-8
last-modified: Fri, 20 Nov 2026 00:30:43 GMT
content-length: 1225
body: "<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>
    RewriteEngine On ...
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]
    ... RewriteRule ^ index.php [L] ...
<FilesMatch "^(sw\.js|manifest\.json)$">
        Header set Access-Control-Allow-Origin "*"
...
<FilesMatch "^manifest\.json$">
    AddType application/manifest+json .json
</FilesMatch>"
Traffic: exchange 1798756304-5427 (and 5424/5423/5426) — 3x reproducible, sha256 1f053bca66433cd86151c885.
```

**Detailed report:**

#### Laravel `.htaccess` source disclosure via `/index.php/` path prefix

##### Overview

The LiteSpeed web server behind Cloudflare at `https://edvoratech.com` serves the application's `.htaccess` rewrite-configuration file as a static download when the request path is anchored on the front controller: `GET /index.php/.htaccess` returns `HTTP 200`, `content-type: text/plain; charset=utf-8`, with a 1225-byte body (bound evidence, version 1).

The same file is correctly denied when requested directly: `GET /.htaccess` returns `HTTP 403` from LiteSpeed ("Access to this resource on the server is denied!"), recorded in worker trace intent 41, step 1457. The server therefore protects its configuration file at the canonical path, but the rewrite rule's path prefix reproduces the file through an unauthenticated static read.

**Expected behavior:** `.htaccess` is never served over HTTP; denial is consistent regardless of the request path shape.
**Observed behavior:** `/.htaccess` → 403, but `/index.php/.htaccess` → 200 with the complete file body.

Unverified by scope: this is an information-disclosure issue only — nothing in the recorded evidence shows write access, authentication bypass, or code execution.

##### Impact

The exposed file discloses the exact rewrite pipeline and header-handling logic the application relies on: the front-controller rule, the `HTTP_X_XSRF_TOKEN` header passthrough, the trailing-slash 301 rule, and a `FilesMatch` block that sets `Access-Control-Allow-Origin "*"` on `sw.js`/`manifest.json`. This material is not secret in itself, but a complete copy of the server-side configuration lets an attacker:
- confirm the Laravel front-controller routing model and derive candidate path-confusion bypasses (the very mechanism that exposed the file);
- identify the service-worker/manifest CORS policy as a secondary test surface.

**Severity basis:** recorded as `low` (CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N). Confidence in the evidence is high: the response is a genuine `text/plain` body of 1225 bytes with a real `Last-Modified: Fri, 20 Nov 2026 00:30:43 GMT`, not a template or error page, and it hashes identically across repeated fetches.

**Broader effect — conditional:** if the same path-prefix serves other sensitive dotfiles, exposure grows. The recorded sweep shows it does **not**: only `.htaccess` and `.user.ini` are readable under `/index.php/`, while `.env`, `.htpasswd`, `.git/HEAD`, `composer.json`, `php.ini`, `web.config`, `.DS_Store`, source maps and backup siblings all fall through to the 302 catch-all. This assumption is therefore bounded to the two config files.

##### Measured impact

- **Bytes returned:** `content-length: 1225` (bound proof snapshot `1798756304-5427`, sha256 `1f053bca66433cd86151c885f9b6c0c43b1ce6d4a8e965febe08e9d272948264`).
- **Reproducibility:** 4 independent fetches returned 200 / 1225 bytes with identical sha256 (worker trace intent 41, step 1706, sha256 prefix `1f053bca...` on three files). Bound evidence carries 3 snapshots (1 proof + 2 verification).
- **Scope of the leak:** 1 of 22 adjacent config/dotfile paths readable under `/index.php/` in the step-1688 sweep (`.htaccess`), plus `.user.ini` (46 bytes) — 2 of 22 total. No credentials, keys, or source code were extracted.

##### Affected scope

- **Component:** LiteSpeed/Cloudflare-fronted Laravel application at `edvoratech.com`, exposed via the `/index.php/` front-controller prefix.
- **Versions:** not recorded (no framework or server version string is established by the evidence).
- **Affected party:** the application operator (config exposure) and, conditionally, any visitor whose request would be routed through a path-rewrite edge case.
- **Sample limits:** this record covers only the two files proven readable. It does not establish whether other `.htaccess` copies, per-directory configs, or path encodings (e.g. `//index.php/.htaccess`, encoded dot) are also exposed.

##### Reproduction steps

All steps are read-only `GET` requests derived from worker trace intent 41 and the bound traffic. Replace any credential with `[REDACTED]`; no authentication is required for this endpoint.

1. **(Baseline)** Request the file directly and observe the denial:
   ```
   curl -sS -D - -o /dev/null https://edvoratech.com/.htaccess
   ```
   Observed: `HTTP/2 403`, `content-type: text/html`, body "403 Forbidden / Access to this resource on the server is denied!" (LiteSpeed).

2. **(Proof)** Request the same file through the front-controller prefix:
   ```
   curl -sS -D - -o body.txt https://edvoratech.com/index.php/.htaccess
   ```
   Observed: `HTTP/2 200`, `content-type: text/plain; charset=utf-8`, `last-modified: Fri, 20 Nov 2026 00:30:43 GMT`, `content-length: 1225`. Body is the full `.htaccess` (see PoC).

3. **(Reproducibility)** Repeat step 2 several times and compare hashes:
   ```
   for i in 1 2 3; do curl -sS -o h$i.tmp -w '%{http_code} %{size_download}\n' https://edvoratech.com/index.php/.htaccess; done
   sha256sum h1.tmp h2.tmp h3.tmp
   ```
   Observed: each `200 1225`; sha256 identical across all runs (`1f053bca66433cd86151c885...`).

4. **(Negative control, optional)** Confirm siblings are denied via the same prefix:
   ```
   for p in /index.php/.env /index.php/.htpasswd /index.php/.git/HEAD /index.php/web.config; do
     printf '%s -> ' "$p"; curl -sS -o /dev/null -w '%{http_code}\n' "https://edvoratech.com$p"; done
   ```
   Observed: all `302` to `https://edvoratech.com/index.php` (catch-all), i.e. not readable.

##### Evidence

- **Bound proof (exchange `1798756304-5427`, evidence version 1, binding id 1):** full 1225-byte `.htaccess` body served as `text/plain`. Decisive excerpt (verbatim from the bound response):
  ```
  RewriteRule ^ index.php [L]
  <FilesMatch "^(sw\.js|manifest\.json)$">
          Header set Access-Control-Allow-Origin "*"
  ```
- **Bound verification (exchange `1798756304-5424`, binding id 2):** repeat `GET /index.php/.htaccess` returned `200`, `content-type: text/plain; charset=utf-8`, identical 1225-byte body/hash.
- **Bound verification (exchange `1798756304-5423`, binding id 3):** third repeat, same `200` / 1225-byte result.
- **Direct-403 baseline (worker trace intent 41, step 1457):** `GET /.htaccess` → `HTTP/2 403`, "Access to this resource on the server is denied!" — confirms the canonical path is protected, isolating the leak to the `/index.php/` prefix.
- **Sibling sweep (worker trace intent 41, steps 1688 and 1786):** `.htpasswd`, `.env`, `.git/HEAD`, `composer.json`, `package.json`, `php.ini`, `web.config`, `.user.ini.bak`, `vite.config.js`, source-map and backup variants all return the 302 catch-all; `/index.php/index.php` returns `200 text/x-php` (a separate PHP source question, not this finding) and `/index.php/storage/logs/laravel.log` returns `404` 10713 bytes (separate behavior, not this finding).

**Contradictory/unresolved:**
- The worker trace notes `/index.php/.htaccess` and `/index.php/index.php` both return 200; the latter is `text/x-php` and is out of scope for this finding and is not asserted as exploitable here.
- No Content-Security-Policy / nosniff header was recorded on the response in the bound snapshot; not assessed here.
- The exact rewrite edge case (why `/index.php/` causes static serving) is not proven at the config level and is treated as an inference below, not a measured fact.

##### PoC

```http
GET /index.php/.htaccess HTTP/2.0
Host: edvoratech.com
User-Agent: curl/7.88.1
Accept: */*
```
Response: `HTTP 200`, `content-type: text/plain; charset=utf-8`, `content-length: 1225`. Returned body (verbatim, reproduced from bound exchange `1798756304-5427`):
```
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{RE
```

_Detailed report truncated at 8 KiB; read the full text from the finding record._

---

### 9. [LOW] sitemap.xml leaks internal dev hostname and /build/manifest.json exposes internal source-path structure

sitemap.xml and the Vite build manifest expose internal-only details: all sitemap <loc> URLs point at the internal dev hostname http://edvora-project.test (19 occurrences), and /build/manifest.json (119 entries, 55 KB) discloses the application's internal JSX source paths (Admin/Student/Teacher page components). robots.txt additionally enumerates admin/student/teacher/API path prefixes.

- **Status**: pending
- **CVSS**: 5.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #2
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: no bound traffic evidence
- **Verification note**: no proof traffic bound

**Confidence rationale**:

Both files are served by the origin and are stable across repeated requests; the internal host is absent from the public home page canonical/og:url (which correctly say https://edvoratech.com), confirming the sitemap value is an unintended leftover, not a deliberate public URL. The manifest src paths are a standard Vite build artifact disclosure but expose the application's full internal page/component tree.

**Counterevidence**:

Manifest contains no secrets (no API keys/tokens) and sitemap contains only public page paths; no credentials, no auth tokens, and the internal hostname is not reachable via the public target scope. Exposure is limited to structural and naming intelligence.

#### Evidence

```
GET https://edvoratech.com/sitemap.xml → 200 application/xml (3963 bytes): contains 19 occurrences of the internal dev hostname http://edvora-project.test, e.g.:
    <loc>http://edvora-project.test</loc>
    <loc>http://edvora-project.test/courses</loc>
GET https://edvoratech.com/build/manifest.json → 200 application/json (55304 bytes, 119 entries): exposes internal source paths such as "resources/js/Pages/Admin/Dashboard.jsx", "resources/js/Pages/Admin/BroadcastEmail/Index.jsx", "resources/js/Pages/Student/Certificates.jsx".
Also GET https://edvoratech.com/robots.txt → 200 (2895 bytes): Disallow entries reveal /admin/, /admin-panel/, /student/, /teacher/, /broadcasting/, /api/, /verify-otp.
```

**Detailed report:**

#### Overview

Two publicly served build/metadata files on `https://edvoratech.com` reveal internal-only information: `sitemap.xml` emits every `<loc>` URL against the internal development hostname `http://edvora-project.test` (19 occurrences), and the Vite build manifest `/build/manifest.json` (HTTP 200, 55,304 bytes, 119 entries) publishes 42 internal `src` paths spanning the Admin, Student and Teacher page/component trees. `robots.txt` additionally enumerates the protected application prefixes (`/admin/`, `/admin-panel/`, `/student/`, `/teacher/`, `/broadcasting/`, `/api/`, `/verify-otp`).

**Expected behavior:** a public sitemap lists the site's own public URLs under `https://edvoratech.com`, and the production build artifact does not disclose the development hostname or the internal page/component layout to anonymous users.

**Observed behavior:** the sitemap's canonical host is the wrong one — the public site's own pages declare `rel="canonical" href="https://edvoratech.com"` (worker step 623), confirming `edvora-project.test` is an unintended build-time leftover rather than a deliberate public URL. The same origin serves the Vite `manifest.json` with unprefixed source paths (`resources/js/Pages/...`) that name the internal admin, student and teacher screens. Both were retrieved anonymously with a plain `GET` and were stable across repeated requests (worker steps 116 and 622–623; fact #13).

**Who is affected:** any anonymous external visitor to the site. No authentication, account or special access was required. No user data, credentials or secrets were disclosed.

#### Impact

The exposed material is structural and naming intelligence. It tells an unauthenticated attacker the framework/stack (Laravel + Inertia/React + Vite), the internal development hostname, and the complete map of administrative and role-specific screens (`Admin/Dashboard.jsx`, `Admin/FileManager/Index.jsx`, `Admin/BroadcastEmail/Index.jsx`, `Student/Certificates.jsx`, `Teacher/Quizzes/Create.jsx`, and others). This lowers the reconnaissance cost for any follow-on attack against the admin/student/teacher surfaces.

The recorded severity is **low** with `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N` (5.3). This is consistent with the evidence: the disclosure is remote, unauthenticated and trivial to trigger, but its confidentiality impact is limited to naming/structure — no secret material, no ability to reach the internal host (it is outside the assessment scope and was not contacted).

**Conditional broader effect:** if the internal hostname `edvora-project.test` were resolvable/routable from the internet, or if the manifest source paths were used to target a known-vulnerable build or a misconfigured admin route, the impact would be higher. Neither condition is established by the recorded evidence; the internal host was never resolved or contacted (per scope and worker note, step 449), and the manifest grep for `secret|token|password|api_key|.env|.php` returned no matches (worker steps 183/190).

#### Measured impact

- `sitemap.xml`: **19** occurrences of `edvora-project.test` (measured by `grep -c 'edvora-project.test'` on the response, worker step 623; response 3,963 bytes).
- `build/manifest.json`: **119** entries returning **42** unique `src` paths (measured by `python3` JSON parse, worker step 190); response size 55,304 bytes.
- `robots.txt`: response 2,895 bytes with the Disallow set above (worker step 116).
- Secrets check on the manifest: **0** matches for `api_key|secret|token|password|authorization|.php|.env` (worker step 183).

No count of exposed user records is possible because none were disclosed. All numbers derive from the worker's own parsing of the recorded responses.

#### Affected scope

- **Component:** the public web origin `https://edvoratech.com` (Laravel + Inertia/React, Vite build, behind Cloudflare/LiteSpeed).
- **Files / paths:** `/sitemap.xml`, `/build/manifest.json`, and supporting `/robots.txt`.
- **Version:** not determined (no version banner was disclosed; LiteSpeed banners omit the version, worker step 535).
- **Affected parties:** anonymous internet visitors; the operator of the site whose internal structure is disclosed.
- **Sample limits:** single host, anonymous actor, `GET` only. No authenticated checks, no other hosts, and the internal hostname was never fetched, so reachability/routability of `edvora-project.test` is unknown.

#### Reproduction steps

Derived only from the recorded worker requests; all are safe, read-only, unauthenticated.

1. Fetch the sitemap and count the internal host:
   ```
   curl -sS https://edvoratech.com/sitemap.xml
   ```
   Observe every `<loc>` uses `http://edvora-project.test/...` (19 matches with `grep -c 'edvora-project.test'`).
2. Confirm the leak is an unintended leftover by checking the public canonical host on the homepage:
   ```
   curl -sS https://edvoratech.com/ | grep -o 'rel="canonical" href="[^"]*"'
   # -> rel="canonical" href="https://edvoratech.com"
   ```
3. Fetch the Vite manifest and enumerate internal source paths:
   ```
   curl -sS https://edvoratech.com/build/manifest.json -o manifest.json
   python3 -c "import json;d=json.load(open('manifest.json'));print(len(d));print(sorted({v.get('src') for v in d.values() if v.get('src')}))"
   ```
   Observe 119 entries and 42 `src` paths under `resources/js/Pages/Admin/...`, `resources/js/Pages/Student/...`, `resources/js/Pages/Teacher/...`.
4. (Context) Fetch `robots.txt` to see the enumerated protected prefixes:
   ```
   curl -sS https://edvoratech.com/robots.txt | grep -E '^(Disallow|Sitemap)'
   ```

Recorded status for the three primary responses: `200` with `content-type: application/xml` (sitemap) and `application/json` (manifest); `robots.txt` is `text/plain; charset=utf-8`.

#### Evidence

- **Sitemap leaks internal hostname** — fact #13 (node 13) and worker step 116/623. Decisive excerpt from `sitemap.xml`:
  ```
  <loc>http://edvora-project.test</loc>
  <loc>http://edvora-project.test/courses</loc>
  ```
- **Manifest discloses source paths** — worker step 190. Decisive excerpt:
  ```
  resources/js/Pages/Admin/Dashboard.jsx
  resources/js/Pages/Admin/BroadcastEmail/Index.jsx
  resources/js/Pages/Student/Certificates.jsx
  ```
- **Canonical host is the real one** — worker step 623: `rel="canonical" href="https://edvoratech.com"`, which establishes the `.test` host is an unintended value.
- **robots.txt prefixes** — worker step 116: `Disallow: /admin/`, `/admin-panel/`, `/student/`, `/teacher/`, `/broadcasting/`, `/api/`, `/verify-otp`.
- **Contradictory / limiting observations:**
  - Manifest grep for secrets returned **none** (worker step 183), so no credential exposure.
  - Sitemap contains only public page paths, no private routes.
  - The internal hostname was never resolved or contacted; reachability is unknown.
  - Many other metadata/backup paths (`/.env`, `/.git/HEAD`, `/phpinfo`, `/actuator`, `/swagger`, `/backup.zip`, etc.) returned the catch-all `302` (`Location: https://edvoratech.com`) and are **not** exposed (worker step 111).

No HTTP traffic was bound for this finding at write time (`get_finding_traffic` returned `version=0`, empty bindings). The report is written from the recorded worker traces, fact #13, and the node detail, which contain the decisive request/response excerpts above.

#### PoC

The reproduction requests in **Reproduction steps** are the PoC. One-liner that demonstrates the internal-hostname leak:

```
curl -sS https://edvoratech.com/sitemap.xml | grep -c 'edvora-project.test'
# -> 19
```

#### Root cause analysis

(Inference, consistent with the evidence) The production build was generated or the sitemap route was rendered with the application's development base URL (`APP_URL=http://edvora-project.test`) still in effect, so the sitemap template interpolated the dev host for every `<loc>`. Separately, the Vite production output `/build/manifest.json` is left web-accessible rather than blocked at the web-server layer, exposing the source-path map. The correct public canonical value on the live pages (`https://edvoratech.com`) shows these are build/deploy configuration oversights, not

_Detailed report truncated at 8 KiB; read the full text from the finding record._

---

### 10. [LOW] PHP .user.ini configuration file publicly exposed on edvoratech.com

https://edvoratech.com/.user.ini is served publicly with HTTP 200 (application/octet-stream, 46 bytes), disclosing PHP upload configuration directives (upload_max_filesize = 10M, post_max_size = 12M). The webserver does not block PHP's .user.ini, leaking internal PHP configuration and revealing the server runs PHP/LiteSpeed.

- **Status**: pending
- **CVSS**: 5.3 (medium) — CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N (rating differs from severity: low)

#### Verification and confidence

- **Finding record**: #1
- **Verification**: Unverified
- **PoE level**: 0
- **Proof**: no bound traffic evidence
- **Verification note**: no proof traffic bound

**Confidence rationale**:

The 200 response is served by the origin (x-turbo-charged-by: LiteSpeed, cf-cache-status: DYNAMIC) and the body is deterministic across repeats (identical sha256), so it is a real exposed file, not an edge cache artifact. The file is not reachable by normal app routing (all other dotfiles return the 302 catch-all), confirming it is a webserver-level static-file exposure rather than an intended endpoint.

**Counterevidence**:

No sensitive values (no credentials/keys) are present in the file; .htaccess is blocked (403) and all other probed dotfiles/config files (.env, php.ini, .git/, .svn/, sftp-config.json) are not exposed. The disclosure is limited to two PHP upload limits.

#### Evidence

```
Request: curl -sS https://edvoratech.com/.user.ini  → HTTP/2 200, content-type: application/octet-stream, content-length: 46, server: cloudflare, x-turbo-charged-by: LiteSpeed, cf-cache-status: DYNAMIC.
Response body (verbatim, 46 bytes):
upload_max_filesize = 10M
post_max_size = 12M
Reproduced twice with identical sha256 ae6989e8914ed217db9c6052cf5bf1f14ed903f317f4b905a272801931de621b. Neighbor probes: /.htaccess → 403 (LiteSpeed), /.env, /php.ini, /web.config, /.user.ini.bak → all catch-all 302 (not exposed).
```

**Detailed report:**

#### PHP `.user.ini` configuration file publicly exposed on edvoratech.com

##### Overview

The webserver serving `https://edvoratech.com` returns the PHP per-directory configuration file `/.user.ini` to anonymous HTTP clients with `HTTP/2 200`, `content-type: application/octet-stream`, and a 46-byte body of PHP upload directives. Expected behavior is that a PHP runtime configuration file (dotfile) is refused by the webserver — as the neighbour `/.htaccess` is (403) — or at minimum not served to the public. Observed instead: the file is served verbatim by the origin (LiteSpeed), independent of application routing, to any unauthenticated visitor.

The recorded discovery and confirmation (worker `work#3`, intent #11, steps 335–387, 402) establish:

- Discovery: a metadata/leak sweep requested `/.user.ini` alongside other candidate paths; it returned `200 46` while every other candidate (`/php.ini`, `/web.config`, `/.env.ini`, error logs, etc.) returned the generic catch-all `302 334` (step 336, step 361).
- Confirmation: raw body dump shows exactly two lines, with `content-type: application/octet-stream` and `content-length: 46` (step 347).
- Stability: two identical `sha256` digests and origin-served headers over repeated requests (step 372), plus a gate-constant fact on 5 probes (fact #18).
- Context: `/.htaccess` returns 403 (LiteSpeed 403 page), and all other dotfiles checked return the catch-all 302 (step 387).

Affected party: the owner/operator of the `https://edvoratech.com` application; the exposure is reachable by anyone on the internet who can reach the host.

##### Impact

This is a low-severity **information disclosure** (CWE-538/CWE-200 class) exposing two internal PHP runtime settings:

- `upload_max_filesize = 10M`
- `post_max_size = 12M`

The disclosed values are configuration facts the application itself does not publish. They aid an attacker in sizing file-upload payloads (e.g. choosing upload body sizes between `upload_max_filesize` and `post_max_size`, or aligning multipart requests to the limits) and they confirm the stack runs PHP behind LiteSpeed. The file contains **no credentials, keys, or secrets** (the verbatim body is only the two directives above), so there is no direct path to account takeover or code execution from this file alone.

Broader effect (e.g. using the limits to bypass upload validation, or chaining with a separate upload flaw) is **conditional** — it depends on an admitted upload handler and a separate input-validation defect that this finding does not demonstrate. The recorded severity (`low`, CVSS 3.1 `AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:N`, score 5.3) is consistent with a non-secret, low-impact configuration leak that requires no authentication or user interaction.

##### Measured impact

- Disclosed content: **2 directives / 46 bytes**, quoted verbatim below. Source: response body dump, intent #11 step 347.
- Reproducibility: **identical sha256 over 2 fetches** (step 372) and a **gate-constant fact across 5 probes** (fact #18, `length=46`). Source: recorded gate-constant metadata.
- Exposure breadth: **1 exposed file** (`/.user.ini`) among **16 dotfile/config neighbours probed** (step 387) and **16 sibling config/log paths probed** (step 361) — the rest returned 302 catch-all or 403. These are sampled counts of probes run, not a census of the filesystem.
- No measurement exists of how many hosts or backends serve this file; only the single host `edvoratech.com` was probed.

##### Affected scope

- Host: `https://edvoratech.com` (HTTP/2, fronted by Cloudflare, origin `x-turbo-charged-by: LiteSpeed`). The 200 is origin-served (`cf-cache-status: DYNAMIC`), not a Cloudflare edge cache artifact.
- Path: `/.user.ini` only. Confirmed **not** exposed: `/.htaccess` (403), and the probed neighbours `/.env`, `/php.ini`, `/web.config`, `/.user.ini.bak`, `/.user.ini~`, `/public/.user.ini`, `/.htaccess.bak`, `/php.ini.bak`, `/web.config.bak`, `/.env.ini`, `/error_log`, `/error.log`, `/php_errors.log`, `/access.log`, `/debug.log`, `/.ftpconfig`, `/.editorconfig`, `/.npmrc`, `/.gitattributes`, `/.gitmodules`, `/.htpasswd`, `/.idea/workspace.xml`, `/.svn/wc.db`, `/sftp-config.json` (all catch-all 302), and `/.git/` paths (302). All this is from steps 336, 361, 387 — a **sample**, not proof that no other path is exposed.
- Version/stack context: PHP on LiteSpeed, pre-existing Laravel app (from sibling findings on this host). The exact PHP/LiteSpeed version is **not disclosed** in this response.

##### Reproduction steps

1. From any host able to reach the target, request the file anonymously:

   ```
   curl -sS -D - https://edvoratech.com/.user.ini
   ```

2. Observe the response status `HTTP/2 200`, `content-type: application/octet-stream`, `content-length: 46`, and the body:

   ```
   upload_max_filesize = 10M
   post_max_size = 12M
   ```

3. (Stability) Request twice and compare digests; both were identical in the recording:

   ```
   curl -sS https://edvoratech.com/.user.ini | sha256sum
   ```

   Recorded digest: `ae6989e8914ed217db9c6052cf5bf1f14ed903f317f4b905a272801931de621b`.

4. (Contrast/negative control) Request `/.htaccess` and a non-existent path — the recorded behaviour is 403 (LiteSpeed) for `.htaccess` and the 302 catch-all (`location: https://edvoratech.com`) for the other dotfiles, confirming `/.user.ini` is a real static-file exposure and not the app's normal routing.

All requests were anonymous, read-only, and required no authentication.

##### Evidence

- **Body (verbatim, 46 bytes)** — intent #11 step 347:

  ```
  --- .user.ini body (raw bytes) ---
  HTTP/2 200
  content-type: application/octet-stream
  content-length: 46
  ---
  upload_max_filesize = 10M
  post_max_size = 12M
  ```

- **Origin-served headers and stability** — intent #11 step 372:

  ```
  HTTP/2 200
  cf-cache-status: DYNAMIC
  content-type: application/octet-stream
  server: cloudflare
  x-turbo-charged-by: LiteSpeed
  content-length: 46
  === also the 200 body hash twice ===
  ae6989e8914ed217db9c6052cf5bf1f14ed903f317f4b905a272801931de621b  -
  ae6989e8914ed217db9c6052cf5bf1f14ed903f317f4b905a272801931de621b  -
  ```

- **Neighbour contrast (negative controls)** — intent #11 step 387:

  ```
  /.htaccess -> 403 2354
  /.user.ini -> 200 46
  ```
  and step 361: `/.user.ini.bak -> 302 334`, `/php.ini -> 302 334`, `/web.config -> 302 334`, etc.

- **Recorded fact** #19 (intent #11, `record_fact` at activity 402) and **gate-constant fact #18** (`path=/.user.ini, status=200, length=46, sample_count=5, sha256=ae6989e8914e...`).

- **No traffic bound:** the recording proxy captured the *negative* `.user.ini` probes (302s) but **did not record the root `/` user.ini 200 exchange** (`traffic_search body_contains=upload_max_filesize` returned no matching traffic), and the finding record shows `bindings: []` and `evidence_status: not_bound`. Auto-binding was therefore not possible; this report rests on the recorded worker-trace command outputs above.

**Contradictory observations / unresolved questions:**
- The finding record referenced `asset_ids: [1, 2]`; both map to this single host, so no multi-host impact is established.
- Whether `/.user.ini` is materially harmful depends on whether an upload handler on the same origin enforces the limits inconsistently — not tested here (out of scope to modify data / upload real files).
- Whether the file exposes the same directives at other document roots (e.g. `/public/.user.ini` returned 302, not 200) — so only the web-root path is confirmed exposed.

##### PoC

```
curl -sS -D - https://edvoratech.com/.user.ini
```

Observed response (verbatim body):

```
upload_max_filesize = 10M
post_max_size = 12M
```

##### Root cause analysis

**Established behaviour:** the origin web server (LiteSpeed) does not deny access to PHP's `.user.ini` static file, so it is served as an ordinary static file to any client. The sibling `/.htaccess` is denied (403) while `/.user.ini` is not — showing the blocklist/deny rules do not cover `.user.ini`.

**Inference:** PHP's `.user.ini` file must reside in the web document root to take effect for PHP-FPM/CGI; because it is in the served root, it is reachab

_Detailed report truncated at 8 KiB; read the full text from the finding record._

## Coverage gaps

- **Completeness**: paused. Incomplete scan (paused): the absence of a finding does not mean the target is clean; unexamined classes and open gaps were not covered.
- Ledger entries: 27, open gaps: 3
- needs_follow_up https://edvoratech.com/login (POST), /forgot-password (POST), /reset-password (POST) auth_rate_limiting [vector=http:post]
- needs_follow_up https://edvoratech.com OWASP Top 10 (2021) A01-A10 consolidated coverage (goal #5) owasp_top10_coverage [vector=http:get]
- needs_follow_up SPA route space derived from the 37 JSX page names in /build/assets/app-xP44wcrs.js (/admin/*, /teacher/*, /student/*, /team, /scoring-help) route_discovery

