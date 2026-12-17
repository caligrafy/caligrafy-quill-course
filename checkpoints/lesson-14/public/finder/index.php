<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Bookshelf finder</title>
        <!-- the import map gives public/js/capabilities.js, which scripts/main.js imports, an address versioned by its date, so a browser never runs an old copy -->
        <?php echo importmap(); ?>

        <!-- The same look as the Caligrafy pages: Bootstrap 5, the tokens, the structure (layout.css) and the look (look.css) -->
        <link rel="shortcut icon" href="<?php echo scripts('favicon'); ?>" type="image/x-icon" />
        <link rel="stylesheet" href="<?php echo scripts('bootstrap_css'); ?>" />
        <link rel="stylesheet" href="<?php echo session('public').'css/theme.css'; ?>">
        <link rel="stylesheet" href="<?php echo session('public').'css/tokens.css'; ?>">
        <link rel="stylesheet" href="<?php echo session('public').'css/layout.css'; ?>">
        <link rel="stylesheet" href="<?php echo session('public').'css/look.css'; ?>">
        <?php if (design_stylesheet()): ?><link rel="stylesheet" href="<?php echo design_stylesheet(); ?>"><?php endif; ?>
    </head>

    <body class="cq-site">
        <!-- Vue controls everything inside #app -->
        <div id="app" v-cloak>
            <!-- the top bar of the Caligrafy pages -->
            <nav class="cq-nav" aria-label="Main">
                <a class="cq-nav-brand" href="<?php echo session('home'); ?>"><img class="cq-nav-mark" src="<?php echo session('public').'images/resources/caligrafy-mark.svg'; ?>" alt="" width="28" height="28"><span class="semibold">Cali</span>grafy</a>
            </nav>

            <!-- the title band -->
            <section class="cq-hero cq-hero--page">
                <h1 class="cq-display">Find a book</h1>
                <p class="cq-lead">Type a few words of a title or a summary: the search_books capability answers as you type.</p>
            </section>

            <!-- side by side from tablets up: the search and the books found, the book opened (get_book) -->
            <div class="cq-split">
                <section class="cq-split-main">
                    <form @submit.prevent>
                        <div class="cq-field">
                            <label for="query">Search</label>
                            <input id="query" class="form-control" type="search" v-model="query" @input="search" placeholder="magic, time, cities..." autocomplete="off">
                        </div>
                    </form>
                    <p class="cq-field-error" role="alert">{{ error }}</p>

                    <ul class="cq-rows">
                        <li class="cq-row" v-for="book in books" :key="book.id">
                            <div class="cq-row-main">
                                <p class="cq-row-title">{{ book.title }}</p>
                                <p class="cq-row-meta">{{ book.author.name }}, {{ book.published_year }}</p>
                            </div>
                            <div class="cq-row-actions">
                                <button type="button" class="btn btn-secondary" @click="open(book.id)">Open</button>
                            </div>
                        </li>
                    </ul>
                    <p class="cq-empty-state" v-if="loaded && !books.length && !error">{{ query ? 'No book matches "' + query + '".' : 'No book yet.' }}</p>
                    <p class="cq-auth-note" v-if="loaded">{{ books.length }} book(s)</p>
                </section>

                <aside class="cq-split-detail" aria-live="polite">
                    <template v-if="selected">
                        <h2 class="cq-heading">{{ selected.title }}</h2>
                        <p class="cq-lead">by {{ selected.author.name }}, {{ selected.published_year }}</p>
                        <p class="cq-lead">{{ selected.summary || 'No summary yet.' }}</p>
                        <p class="cq-row-meta">{{ selected.author.bio }}</p>
                    </template>
                    <p class="cq-empty-state" v-else>Open a book to read about it.</p>
                </aside>
            </div>
        </div>

        <!-- Vue 3 (pinned by Caligrafy), then app.js, which defines loadEnvironment() and loadVue() -->
        <script src="<?php echo scripts('vue'); ?>"></script>
        <script src="<?php echo APP_SERVICE_ROOT.'app.js?v='.@filemtime(PUBLIC_PATH.'js/services/app.js'); ?>"></script>
        <!-- $env holds what the server gives the app: env.home is the address of the application -->
        <script>loadEnvironment(`<?php echo $env; ?>`);</script>
        <!-- loads scripts/main.js of this folder -->
        <script>loadVue({ scripts: ['main'] });</script>
    </body>
</html>
