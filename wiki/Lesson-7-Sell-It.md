# Lesson 7. Sell it

**You will** learn how an app you shipped becomes a **proven prompt** on the marketplace of caligrafy.com, and how
you earn from it. Read this lesson now, and do it with an app of your own, because Bookshelf is for practice.
**Time.** 15 minutes to read.

---

## How it works

Caligrafy does not sell your code, your data or your settings. It sells the **prompt that recreates your app** with
Caligrafy, using Claude, like the ones of [Lesson 2](Lesson-2-Describe-It). Buyers try your app live on **Explore**.
Then they take its prompt, or the code or a managed app that Caligrafy builds again from that prompt. You earn **25% of
every sale**.

| Step | You | Claude | Caligrafy |
|---|---|---|---|
| 1. Offer it | on your app's page on [deploy.caligrafy.com](https://deploy.caligrafy.com), *Offer it to the marketplace* | | |
| 2. Package it | run `/caligrafy-quill:marketplace <app>` in the app's folder | reads, runs and walks the app, writes the listing, sends it | |
| 3. Review | | | reviews the listing, may polish it, sets the final price, and publishes it, or tells you why not |
| 4. Earn | follow your sales, and choose **Get paid** | | pays you |

## 1. Offer it

On your app's page on Caligrafy Cloud, in the **Marketplace** section, take these three steps:

1. Say where Caligrafy pays you. Give your country, then choose Stripe where Stripe pays out, or a bank wire
   elsewhere. The bank details are kept encrypted, and only Caligrafy's administrators read them.
2. Read the terms on the page. Caligrafy may show the app, its description and screenshots on caligrafy.com. It sells
   a prompt that recreates the app, and it decides its price and whether it is published.
3. Choose **Offer it to the marketplace**.

A listed app is public, so if you had locked it with a password, offering it removes the password. You can withdraw
the offer at any time. The page then shows the command to run, with your app's name.

## 2. Package it

In the app's folder, in Claude, run:
```text
/caligrafy-quill:marketplace <app>
```
It takes a while, often 15 to 30 minutes, and you do nothing. Claude works through these steps:

1. it checks that you are signed in to Caligrafy Cloud, that the app exists there, and that the file it will write
   stays out of git;
2. it reads the whole app (`web.php`, every capability, every table script and migration, the jobs, the pages, the
   tests, and the names of the settings in `.env.example`, never their values);
3. it runs a **separate copy** of the app on your computer, at `http://localhost:18080`, with its own empty database.
   It never touches the live app or your local data. It signs up a test account and adds invented, realistic content;
4. it walks the app as a newcomer would and keeps up to **5 screenshots** of its key features, at 1280 x 800, all
   different, each with a short caption. No screenshot shows an empty list, an error or a sign-in page. A feature
   that needs a key that is not set here (an AI or a payment key) is skipped, not faked. Then it removes the copy and
   its data;
5. it writes one private file, `.caligrafy/marketplace.json` (the `.caligrafy/` folder is never in git):

   | Field | What it holds |
   |---|---|
   | `title` | a few words, the app's own name when it has one |
   | `description` | 2 to 4 sentences for a buyer, saying what it does, for whom, and why it is worth having |
   | `images` | the screenshots and their captions, the first one shown largest |
   | `prompt` | the request that rebuilds the whole app with `/caligrafy-quill:idea`, in the order of [Lesson 2](Lesson-2-Describe-It#or-start-from-a-proven-prompt), usually 400 to 1,500 words, with no code, no repository address, no key and no personal data |
   | `price` | an estimated window in US dollars (`low` and `high`, the high at most three times the low) and the reason, which is what comparable templates and kits sell for |

6. it shows you a short summary (the title, the description, the screenshots, the prompt's length, the price window),
   then sends the file with `php caligrafer.php cloud submit <app>` and redeploys the app.

Read the summary. The prompt describes your app, so it must never contain a key, a password or anyone's personal data.
If you want to read the whole file before it is sent, say so when you start, for example "Show me the file before you
submit it." If something is wrong after it is sent, tell Claude. Running the skill again replaces the submission until
Caligrafy publishes it.

## 3. Review

Your app's page shows the listing as **Processing**, with its title, description, screenshots and estimated price.
Caligrafy reviews it, may polish the text, sets the final price, and then the listing is **Published** on
[caligrafy.com/marketplace](https://caligrafy.com/marketplace). If it is not right for the marketplace, the page shows
you why. Make the changes, then choose **Offer it again**.

On caligrafy.com, signed in with the same account, **Listings** follows every listing of yours, and **Tasks** says
when Caligrafy asks you for a change.

Once it is published, people who open your app get a 15-minute trial, and that includes the people who already use
it. To keep using it freely, give them free access: open the app's page under **Listings** and, in **Free access**,
type their email and, if you like, the last day of their access. They get an email with a link to the app. You can
remove them at any time.

You never get a trial of your own app, as long as Caligrafy knows it is you. Sign in on caligrafy.com with the account
that owns the app. A sign-in lasts 7 days without a visit, so if **Try the app** asks you to sign in again, do it, and
the app opens for you as its owner, not as a trial.

When a trial ends while the app is open, a game in the middle of a round for example, the page does not simply stop.
It goes to the app's page on caligrafy.com with its Buy panel open, so the person knows what happened and how to keep
going. The pages of your app do this from Caligrafy Quill 2.40.2, so if your app uses an older release, run
`/caligrafy-quill:update` in its folder and ship it again.

## 4. Earn

Your app's page shows its purchases, its sales and your 25%. **Earnings**, on caligrafy.com, shows every sale and your
balance. To get paid, choose **Get paid** there. These rules apply:

| Rule | |
|---|---|
| Minimum | $50 |
| How often | at most once a month |
| When a sale counts | 14 days after it (refunds happen in that time) |
| Transfer fees | deducted from your payment |

---

## Check

- [ ] You can explain what a buyer gets. It is the prompt that recreates the app, or what Caligrafy builds from it,
      and never your code or data.
- [ ] You know the four steps, which are offer, package, review and earn.
- [ ] You know where the listing is written (`.caligrafy/marketplace.json`, never in git), and which command sends it
      (`cloud submit`).
- [ ] You know why you read the summary, because it must hold no key, no password and no personal data.

**By hand.** Packaging is the skill's work, and no by-hand lesson covers it. The Caligrafy Cloud commands it uses
(`cloud account`, `cloud status`, `cloud deploy`) are the ones of [14 Put it online](14-Put-It-Online).

**Next.** [Lesson 8. Your own idea](Lesson-8-Your-Own-Idea)
