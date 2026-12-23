# Lesson 14. Put it online

**In this lesson** Bookshelf leaves your computer. You run the **deploy step**, which prepares a database. You build
the **production image** and run it on your computer exactly as a server does. Then you put the code on GitHub and
deploy it with **Caligrafy Cloud** to `https://bookshelf-<you>.caligrafy.com` from the command line. Finally, a
migration makes your account the first administrator online.

> **With Claude.** `/caligrafy-quill:ship bookshelf-sam` commits, creates the GitHub repository, pushes, signs in to
> Caligrafy Cloud, creates the app and deploys it. You only approve in the browser and say yes before credits are
> spent. The steps below are what it does.

**Before you start.** Lesson 13 is done (tag `lesson-13`), and `docker compose ps` shows the 3 containers running. You
need a [GitHub](https://github.com/) account (free) and an email address you can read.

**Time.** 45 minutes, plus a few minutes for each build.

---

## New concepts

**Online is not your computer.** On your computer, `docker compose` runs containers made for development. The code is
mounted from your folder, so a change shows at once. A server runs a **production image** instead, which is a frozen
copy of the project with what it needs and nothing more.

| | Your computer (lessons 01 to 13) | Online |
|---|---|---|
| The code | your folder, mounted in the container | copied into the image when it is built |
| Built from | `docker/Dockerfile` and `docker-compose.yaml` | `Dockerfile` at the root of the project |
| The tables | `php caligrafer.php sql` and `migrate`, by hand | `php caligrafer.php deploy`, at every start |
| `.env` | yours, `APP_ENV=local` | the server's, `APP_ENV=production`, `APP_DEBUG=false`, its own database and keys |
| A change | save a file | commit, push, deploy again |
| Browsers | you reload | a deploy starts from a fresh copy of your repository, so `app.js?v=` and `main.js?v=` get a new number, and `importmap()` gives `capabilities.js` a new address too, so browsers fetch the new scripts (lesson 09) |

**The production image** (`Dockerfile`) holds PHP 8.6 with Apache, the libraries of `composer.lock` without the
development ones, and your project. `Dockerfile.dockerignore` keeps out what must never be in it:
`.env` and every `.env.*`, `.git`, `vendor/` (installed fresh), `tests/`, `qa/`, `backups/`, `node_modules/` and
`.caligrafy/`. The settings are not in the image either. The server gives the container its `.env` as a file at
`/var/www/html/.env`. Sessions live in `/var/lib/php/sessions`, a folder the host keeps between deploys, so a new
version does not sign everyone out.

**How the image serves.** When the container starts, it sizes Apache and prints one line about it, before the deploy
step. It runs 2 PHP processes per CPU and at least 4, or 6 per CPU and at least 16 when an AI key is set, because those
pages wait for the AI service. `PHP_PROCESSES` in `.env` sets the number yourself. It turns on a response cache, which
keeps only the answers that a page or a capability declares the same for every visitor (their `cache` option) and
serves them before PHP runs. `CACHE=off` turns it off. After the deploy step, `php caligrafer.php optimize` compiles
the Pug views and builds the class map, so the first visitor of a new container waits for nothing.

**The deploy step** (`php caligrafer.php deploy`) runs each time the image starts, before the web server. It does five
things in order:
1. It waits for the database, `--wait 60` seconds at most, because a new server starts its database with the app.
2. It compiles `.env` to `.env.php` (the same as `php caligrafer.php env cache`). Pages read it without parsing `.env`,
   and they read `.env` again as soon as it differs from what was compiled.
3. It creates the framework tables (tokens, audit log, job runs, jobs, cache, migrations, scripts).
4. It runs every `application/models/<folder>/create_db.sql` that is **new or changed** since its last run, in the
   order of the folder names (`Auth`, `Bookshelf`, `Loans`), and records it in `caligrafy_scripts`.
5. It runs the migrations of `application/migrations` that never ran on this database, in the order of their numbers.

A script that drops, deletes or truncates is never run a second time, even when it changed. Bookshelf's
`create_db.sql` has the sample authors and books (`INSERT IGNORE`), so the online catalog starts with them. People's
accounts start empty.

**Caligrafy Cloud** (https://deploy.caligrafy.com) is a hosting service for projects built with Caligrafy. It builds
the production image from your GitHub repository, gives it a MySQL database and a `.env`, runs its scheduled jobs, and
serves it at `https://<name>.caligrafy.com` with HTTPS. Every new app is free for its first 30 minutes online, counted
from its first deploy. `cloud extend` keeps it online a week, a month or a year (2, 5 or 50 credits, and 1 credit is
1 USD). You use it from the command line with `php caligrafer.php cloud`. It signs you in without a password or a
token to copy. `cloud login` shows a code, you approve it in the browser, and the command keeps the token it receives
in `.caligrafy/cloud.json` (git-ignored, never in the image).

**A deploy key** is an SSH key that GitHub accepts for **one** repository, read-only. For a private repository,
`cloud create` gives you its public half. You add it to the repository, and Caligrafy Cloud can then read that
repository and nothing else of your account.

---

## Steps

The app is named `bookshelf-sam` and the GitHub account `sam`, so put your own name everywhere. An app name is 3 to
30 lowercase letters, digits or single dashes, starting with a letter, and it must be free on Caligrafy Cloud.

### Step 1. The deploy step, on your computer

```bash
docker compose exec dev-box php caligrafer.php version
docker compose exec dev-box php caligrafer.php deploy
```
You should see `Caligrafy Quill 2.40.4`, and then, the first time, this:
```text
 Caligrafy deploy
 caligrafy-schedule {"version":1,"jobs":[]}
  OK    Settings: .env compiled to .env.php (read without parsing on every request)
  OK    Framework tables: tokens, audit log, job runs, jobs, cache, migrations, scripts
  OK    application/models/Auth/create_db.sql: run
  OK    application/models/Bookshelf/create_db.sql: run
  OK    application/models/Loans/create_db.sql: run
  OK    Migrations: up to date
```
Your database already had everything, so the scripts change nothing (`IF NOT EXISTS`, `INSERT IGNORE`), and the
deploy step now remembers them. Run it again, and each script says `up to date`. The `caligrafy-schedule` line is for
the host (lesson 15). `.env.php` is git-ignored, like `.env`.

### Step 2. The production image, on your computer

Build the image the way a host does (the first build takes a few minutes):
```bash
docker build -t bookshelf-prod .
```
Near the end, you should see `naming to docker.io/library/bookshelf-prod done`. Now run it against a database of its
own, on the MySQL of your dev server, with a production `.env`. Write `.env.prod` next to `.env` (it is git-ignored by
`/.env.*`). It is a copy of `.env` with these lines changed:
```text
APP_ENV=production
APP_DEBUG=false
DB_DATABASE=bookshelf_online
```
Create the empty database, then start the image on port 8090 (any free port). Start it on the network of the dev
server, `bookshelf_default` (the folder name followed by `_default`), so that `DB_HOST=mysql` still works:
```bash
docker compose exec mysql mysql -uroot -proot -e "CREATE DATABASE bookshelf_online"
docker run -d --name bookshelf-prod -p 8090:80 --network bookshelf_default -v "$PWD/.env.prod:/var/www/html/.env" bookshelf-prod
docker logs bookshelf-prod
```
The top of the logs should read as follows. The number of PHP processes is 2 per CPU that Docker gives the container,
and at least 4, so yours may differ:
```text
caligrafy: 8 PHP processes, keep-alive off, response cache on

 Caligrafy deploy
 caligrafy-schedule {"version":1,"jobs":[]}
  OK    Settings: .env compiled to .env.php (read without parsing on every request)
  OK    Framework tables: tokens, audit log, job runs, jobs, cache, migrations, scripts
  OK    application/models/Auth/create_db.sql: run
  OK    application/models/Bookshelf/create_db.sql: run
  OK    application/models/Loans/create_db.sql: run
  OK    Migrations: 1 run: 20261105000100_add_books_isbn.sql
```
Apache starts after that. On an empty database, the deploy step created every table and the sample catalog, and it ran
the migration of lesson 05. Check it with the smoke test of lesson 12:
```bash
bash qa/bookshelf/smoke.sh http://localhost:8090
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/tests/BookRulesTest.php
```
You should see `All checks passed.` and then `404`, because the tests are not in the image. The pages, the finder
(`/apps/finder`) and the built SPA (`/public/bookshelf-spa/dist/index.html`) all answer, because `dist/` is committed
(lesson 10). This is what a server runs. On your own server, you run this image with its `.env` the same way. Stop it
when you are done with `docker rm -f bookshelf-prod`.

### Step 3. Put the code on GitHub

Caligrafy Cloud builds from GitHub. Commit, and check that no secret goes with it:
```bash
git add -A
git status --short | grep -E "\.env|\.caligrafy" || echo "no .env and no token: good"
git commit -m "Lesson 14: ready to go online"
```
You should see `no .env and no token: good`. If `git status` is empty, there is nothing to commit, which is fine. On
GitHub, create a repository with **New repository**. Name it `bookshelf`, make it **Private**, and add no README,
license or `.gitignore`, because your project has them. Then push:
```bash
git remote add origin https://github.com/sam/bookshelf.git
git push -u origin main
git push origin --tags
```
The first push asks you to sign in to GitHub. Refresh the repository page. Your files are there, with `Dockerfile` at
the root and no `.env`.

### Step 4. Sign in to Caligrafy Cloud

Create your account at https://deploy.caligrafy.com/signup and confirm your email. Then, from the `bookshelf` folder,
run this:
```bash
docker compose exec dev-box php caligrafer.php cloud login
```
It prints a code and an address:
```text
 To sign in, approve this code in your browser: <code>
 https://deploy.caligrafy.com/cli?code=<code>
 (sign up or sign in there first if needed). Waiting for the approval...
```
Open the address yourself, because the container cannot open your browser. Check that the code is the same, then
approve it. The command ends with
` Signed in as <your email> (0 credits). The token is in .caligrafy/cloud.json (git-ignored).`
Afterwards, `cloud account` prints your email and credits.

### Step 5. Create the app and deploy it

```bash
docker compose exec dev-box php caligrafer.php cloud create bookshelf-sam --repo https://github.com/sam/bookshelf
```
`--repo` names the repository out loud. If you leave it out, Caligrafy reads your `origin` remote from `.git/config`,
in the `dev-box` container as well as on your computer. Add `--branch` when the branch is not `main`. The command
answers ` Created https://bookshelf-sam.caligrafy.com from https://github.com/sam/bookshelf (main).`. Because the
repository is private, it also gives the deploy key (a line that starts with `ssh-ed25519`) and saves it in
`.caligrafy/bookshelf-sam-deploy-key.pub`. Add it on GitHub under the repository's **Settings** > **Deploy keys** >
**Add deploy key**, with the title `Caligrafy Cloud`, the line in **Key**, and **Allow write access** off. With the
[GitHub CLI](https://cli.github.com/), it is one command:
```bash
gh repo deploy-key add .caligrafy/bookshelf-sam-deploy-key.pub -R sam/bookshelf --title "Caligrafy Cloud"
```
Then deploy:
```bash
docker compose exec dev-box php caligrafer.php cloud deploy bookshelf-sam
```
It prints ` Deploying https://bookshelf-sam.caligrafy.com (a few minutes)...`, checks every 5 seconds, and ends with
` Online: https://bookshelf-sam.caligrafy.com (30 minutes left, free trial)`. If the build fails, it prints the end of
the build log instead. `cloud status bookshelf-sam` and `cloud logs bookshelf-sam` show the state and the logs at any
time, and the logs start with the deploy step you saw in step 2.

> **If it doesn't work**
>
> | What you see | Cause | Fix |
> |---|---|---|
> | `remote origin already exists` | A remote was added before | `git remote set-url origin https://github.com/sam/bookshelf.git` |
> | `This project has no GitHub remote named origin` | The project has no GitHub `origin` remote yet | Give `--repo https://github.com/sam/bookshelf` |
> | The name is refused as taken or reserved | Someone has it, or it is kept for the service | Choose another one, such as `bookshelf-sam-2` |
> | `The deployment failed` and `Permission denied (publickey)` in the log | The deploy key is not on the repository | Add it, then `cloud deploy` again |
> | `The deployment failed` with a composer or PHP error | The build itself failed | Build the image on your computer (step 2), where the same error shows |
> | `The sign-in was expired` | The code was not approved in time | Run `cloud login` again |

### Step 6. Bookshelf on the internet

Open https://bookshelf-sam.caligrafy.com/books. You see the catalog with its sample books, over HTTPS. Run the smoke
test against it:
```bash
bash qa/bookshelf/smoke.sh https://bookshelf-sam.caligrafy.com
```
You should see `All checks passed.`, with `.env is never served` among the checks. Open the address on a phone, and
the install offer of lesson 10 now works, because the site has HTTPS. The online database is new, so it has no account,
no token and no loan. When an agent needs a token online, create it with the dashboard of the app. Never copy one from
your computer.

### Step 7. The first administrator online

Join on https://bookshelf-sam.caligrafy.com/join with the address `reader1@example.com`. In your own app, use your own
address, in the migration too. Online there is no `docker compose exec mysql`. Data that already exists is changed by
a **migration**, which the deploy step runs once. Write it:
```bash
docker compose exec dev-box php caligrafer.php migrate make make_reader1_admin
```
You should see
` application/migrations/20261108000056_make_reader1_admin.sql written: add its SQL, then php caligrafer.php migrate`
(your number is the date and time). Add the `UPDATE` under its header.

**File `application/migrations/20261108000056_make_reader1_admin.sql`** (use the name of your file):

```sql
-- make_reader1_admin
-- Runs once (php caligrafer.php migrate, and at every deploy). Never edit it after it ran: write a new one.


-- The first administrator of Bookshelf online. The account must exist first (create it on the site), then commit,
-- push and deploy. It only gives a level: it never creates an account and never holds a password.
UPDATE users SET permissions = 1 WHERE username = 'reader1@example.com';
```

Run it on your computer first. reader1 is already an administrator there, so nothing changes. Then deploy:
```bash
docker compose exec dev-box php caligrafer.php migrate
git add -A
git commit -m "The first administrator online"
git push
docker compose exec dev-box php caligrafer.php cloud deploy bookshelf-sam
```
Locally, you should see ` OK   20261108000056_make_reader1_admin.sql` and ` 1 migration(s) run on caligrafy`. Online,
the logs (`cloud logs bookshelf-sam`) show `OK    Migrations: 1 run: 20261108000056_make_reader1_admin.sql`. Sign in
online as reader1. **Delete this book** appears on every book, and `/people` lists you as `Administrator`. The next
administrators need no migration (lesson 11).

### Step 8. Time and settings

- `cloud apps` lists your apps with their state and the time they have left. `cloud extend bookshelf-sam week` keeps
  the app online (2 credits, or 5 for `month` and 50 for `year`). `cloud credits 5` gives a Stripe address to buy
  credits. When the time is over, the app is paused.
- A setting of your own, such as `OPEN_AI_KEY`, never goes in git.
  `cloud secret set bookshelf-sam OPEN_AI_KEY=sk-...` stores it, and the next `cloud deploy` applies it.
- `cloud delete bookshelf-sam --yes` deletes the app, its database and its files, for good.

---

## Check

- [ ] `deploy` on your computer says `up to date` for the three scripts the second time.
- [ ] The production image runs against an empty database. The logs show every script `run` and
      `Migrations: 1 run`, the smoke test passes on port 8090, and `/tests/...` answers 404.
- [ ] GitHub has your code and no `.env`, and `.caligrafy/` is not committed.
- [ ] Online, the smoke test passes, and reader1 is an administrator after the migration.
- [ ] The migration file is identical to the File block (with your number).

## With Claude

```text
/caligrafy-quill:ship bookshelf-sam
```
The `ship` skill commits, creates the GitHub repository and pushes (SSH first, then HTTPS, then a browser approval).
It signs in to Caligrafy Cloud with a browser approval, creates the app, adds its deploy key, deploys and checks it.
You approve in the browser and say yes before credits are spent. For your own server instead,
`/caligrafy-quill:deploy` checks that the project is ready (the image, the deploy step, the settings).

**Check** before you accept:
- [ ] `git log origin/main -1` is your last commit, and GitHub shows no `.env` and no `.caligrafy/`.
- [ ] `cloud status bookshelf-sam` says `running`, and the smoke test passes against the address.
- [ ] Claude printed no token and no line of `.env`.

For the first administrator, ask:
```text
Write a migration that makes reader1@example.com an administrator (UPDATE users SET permissions = 1 WHERE username =
'reader1@example.com'),
run it locally, commit, push and redeploy bookshelf-sam.
```
Then check that it is a new file of `application/migrations/`, not an edit of a `create_db.sql`.

---

## Checkpoint

```bash
git add -A
git commit -m "Lesson 14: online"
git tag lesson-14
git push origin main --tags
```
The reference is [`checkpoints/lesson-14`](https://github.com/caligrafy/caligrafy-quill-course/tree/main/checkpoints/lesson-14).
The checkpoint has your migration under the name of the course's run, so keep yours.
Learn more in [Putting it online](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online) and
[Migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations).

## Quiz

1. Which files are never in the production image, and where do its settings come from?
2. You add a column to `loans` for the online app. Do you edit `application/models/Loans/create_db.sql`?
3. Why does the online catalog have the sample books but no accounts?
4. What does `env cache` do, and what happens when you then change `.env`?

<details><summary>Answers</summary>

1. `.env` and every `.env.*`, `.git`, `vendor/`, `tests/`, `qa/`, `backups/`, `node_modules/` and `.caligrafy/`
   (`Dockerfile.dockerignore`). The host gives the container its `.env` as a file.
2. No. It ran already, online too. Write a migration (`migrate make`), and the deploy step runs it once.
3. `Bookshelf/create_db.sql` inserts the sample authors and books (`INSERT IGNORE`), and the deploy step runs it on the
   new database. Accounts are created by people, on the site.
4. It compiles `.env` to `.env.php`, which pages read without parsing. When `.env` changes, it no longer matches what
   was compiled, and pages read `.env` again until the next `env cache` or deploy.
</details>

---
**Previous.** [Lesson 13. Capstone, one more feature everywhere](13-Capstone-Loans) · **Next.** [Lesson 15. Reminders](15-Reminders)
