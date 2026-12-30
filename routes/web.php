<?php

use App\Http\Controllers\Attention\AttentionGameController;
use App\Http\Controllers\Attention\PlayController;
use App\Http\Controllers\Bank\BankConnectionController;
use App\Http\Controllers\Bank\BankInboxController;
use App\Http\Controllers\Bank\BankRuleController;
use App\Http\Controllers\Calendar\CalendarEventController;
use App\Http\Controllers\ComplementaryHours\ComplementaryActivityController;
use App\Http\Controllers\Decisions\DecisionController;
use App\Http\Controllers\Decisions\DecisionItemController;
use App\Http\Controllers\Finance\DashboardController;
use App\Http\Controllers\Finance\ExpensePaymentController;
use App\Http\Controllers\Finance\HouseholdExpenseController;
use App\Http\Controllers\Finance\HouseholdSettlementController;
use App\Http\Controllers\Finance\InvestmentController;
use App\Http\Controllers\Finance\PersonalFinanceController;
use App\Http\Controllers\Finance\PersonalTransactionController;
use App\Http\Controllers\Finance\RecurringExpenseController;
use App\Http\Controllers\Finance\ReportController;
use App\Http\Controllers\Games\GameLibraryController;
use App\Http\Controllers\Games\GameListsController;
use App\Http\Controllers\Games\SteamAccountController;
use App\Http\Controllers\Household\MemberController;
use App\Http\Controllers\Household\SalaryController;
use App\Http\Controllers\Knowledge\KnowledgeAttachmentController;
use App\Http\Controllers\Knowledge\KnowledgeBaseController;
use App\Http\Controllers\Knowledge\KnowledgeCategoryController;
use App\Http\Controllers\Knowledge\KnowledgePageController;
use App\Http\Controllers\Knowledge\KnowledgeSubjectController;
use App\Http\Controllers\Movies\MovieController;
use App\Http\Controllers\Roulette\RoulettePlaceController;
use App\Http\Controllers\Shows\ShowChecklistController;
use App\Http\Controllers\Shows\ShowController;
use App\Http\Controllers\Shows\ShowTierController;
use App\Http\Controllers\TierLists\PublicTierListController;
use App\Http\Controllers\TierLists\TierListShareController;
use App\Http\Controllers\Time\TimeCategoryController;
use App\Http\Controllers\Time\TimeLogController;
use App\Http\Controllers\Time\TimeReportController;
use App\Http\Controllers\Time\TimeSheetController;
use App\Http\Controllers\Time\TimeTimerController;
use App\Http\Controllers\Watched\JellyfinConnectionController;
use App\Http\Controllers\Watched\WatchedItemController;
use App\Http\Controllers\Watched\WatchProgressController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::redirect('/', '/dashboard')->name('home');

// The attention game, played on phones without an account by anyone with
// the room code. Players are identified by the token they got on joining, so
// these routes run without session and CSRF: that keeps them off the database
// (hosting limits MySQL connections per hour) unless they really need it, and
// a cookie-less request can't be forged into anything the code doesn't allow.
// The pages and the ranking come from AttentionSnapshots (file cache).
Route::prefix('jogo')->name('game.')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->group(function () {
        Route::get('/', [PlayController::class, 'landing'])->name('landing');
        Route::get('{code}', [PlayController::class, 'show'])->name('show');
        Route::get('{code}/ranking', [PlayController::class, 'ranking'])->middleware('throttle:game-reads')->name('ranking');

        Route::middleware('throttle:game-writes')->group(function () {
            Route::post('{game:code}/players', [PlayController::class, 'join'])->name('join');
            Route::post('{game:code}/resume', [PlayController::class, 'resume'])->name('resume');
            Route::post('{game:code}/rounds', [PlayController::class, 'round'])->name('rounds.store');
        });
    });

// The public page of a tier list (games, shows or movies) whose owner created a link
// for it. Read only and without session, like the public game pages.
Route::get('tier-list/{token}', PublicTierListController::class)
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->middleware('throttle:public-reads')
    ->name('tier-lists.public');

Route::middleware(['auth', 'verified', 'household'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('dashboard/calendar', [CalendarEventController::class, 'index'])->name('calendar.index');
    Route::get('expenses', [HouseholdExpenseController::class, 'index'])->name('expenses.index');
    Route::get('expenses/recurring', [RecurringExpenseController::class, 'index'])->name('expenses.recurring');
    // The recurring expenses used to have a page of their own.
    Route::redirect('recurring-expenses', '/expenses/recurring')->name('recurring-expenses.index');
    Route::get('personal', PersonalFinanceController::class)->name('personal.index');
    // Personal bills were merged into the personal expense entries.
    Route::redirect('personal/bills', '/personal/expenses');
    Route::redirect('personal/bills/recurring', '/personal/expenses');
    Route::get('personal/{type}', [PersonalTransactionController::class, 'index'])
        ->whereIn('type', ['income', 'expenses', 'investments'])
        ->name('personal.transactions.index');
    Route::get('investments', InvestmentController::class)->name('investments.index');
    Route::get('reports', ReportController::class)->name('reports.index');

    Route::redirect('household', '/household/salaries')->name('household');
    Route::get('household/members', [MemberController::class, 'index'])->name('household.members.index');
    Route::get('household/salaries', [SalaryController::class, 'edit'])->name('household.salaries.edit');

    Route::middleware('throttle:finance-writes')->group(function () {
        Route::post('expenses', [HouseholdExpenseController::class, 'store'])->name('expenses.store');
        Route::post('expenses/pay-all', [HouseholdExpenseController::class, 'payAll'])->name('expenses.pay-all');
        Route::post('expenses/settlements', [HouseholdSettlementController::class, 'store'])->name('expenses.settlements.store');
        Route::delete('expenses/settlements/{settlement}', [HouseholdSettlementController::class, 'destroy'])->name('expenses.settlements.destroy');
        Route::put('expenses/{occurrence}', [HouseholdExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{occurrence}', [HouseholdExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('expenses/{occurrence}/move-to-personal', [HouseholdExpenseController::class, 'moveToPersonal'])->name('expenses.move-to-personal');
        Route::post('expenses/{occurrence}/payment', [ExpensePaymentController::class, 'store'])->name('expenses.payment.store');
        Route::delete('expenses/{occurrence}/payment', [ExpensePaymentController::class, 'destroy'])->name('expenses.payment.destroy');

        Route::post('recurring-expenses', [RecurringExpenseController::class, 'store'])->name('recurring-expenses.store');
        Route::put('recurring-expenses/{recurringExpense}', [RecurringExpenseController::class, 'update'])->name('recurring-expenses.update');
        Route::post('recurring-expenses/{recurringExpense}/end', [RecurringExpenseController::class, 'end'])->name('recurring-expenses.end');
        Route::delete('recurring-expenses/{recurringExpense}', [RecurringExpenseController::class, 'destroy'])->name('recurring-expenses.destroy');

        Route::post('personal/{type}', [PersonalTransactionController::class, 'store'])
            ->whereIn('type', ['income', 'expenses', 'investments'])
            ->name('personal.transactions.store');
        Route::put('personal/transactions/{transaction}', [PersonalTransactionController::class, 'update'])->name('personal.transactions.update');
        Route::delete('personal/transactions/{transaction}', [PersonalTransactionController::class, 'destroy'])->name('personal.transactions.destroy');

        Route::post('dashboard/calendar/events', [CalendarEventController::class, 'store'])->name('calendar.events.store');
        Route::put('dashboard/calendar/events/{event}', [CalendarEventController::class, 'update'])->name('calendar.events.update');
        Route::delete('dashboard/calendar/events/{event}', [CalendarEventController::class, 'destroy'])->name('calendar.events.destroy');

        Route::put('household/members/{member}', [MemberController::class, 'update'])->name('household.members.update');
        Route::put('household/salaries', [SalaryController::class, 'update'])->name('household.salaries.update');
    });

    // Open Finance through Pluggy: the member's connected banks and the
    // inbox where imported transactions are catalogued, with the rules that
    // suggest how. Everything belongs to the member who connected the bank;
    // a transaction reaches the household only when catalogued as a
    // household expense. Pluggy's webhook is in routes/api.php.
    Route::prefix('bank')->name('bank.')->group(function () {
        Route::get('/', [BankConnectionController::class, 'index'])->name('index');
        Route::get('inbox', [BankInboxController::class, 'index'])->name('inbox');
        Route::get('rules', [BankRuleController::class, 'index'])->name('rules.index');

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::post('connect-token', [BankConnectionController::class, 'token'])->name('connect-token');
            Route::post('connections', [BankConnectionController::class, 'store'])->name('connections.store');
            Route::post('connections/{connection}/sync', [BankConnectionController::class, 'sync'])->name('connections.sync');
            Route::delete('connections/{connection}', [BankConnectionController::class, 'destroy'])->name('connections.destroy');

            Route::post('inbox/confirm-all', [BankInboxController::class, 'confirmAll'])->name('inbox.confirm-all');
            Route::post('inbox/offset', [BankInboxController::class, 'offset'])->name('inbox.offset');
            Route::post('inbox/catalog-selected', [BankInboxController::class, 'catalogSelected'])->name('inbox.catalog-selected');
            Route::post('inbox/catalog-old', [BankInboxController::class, 'catalogOld'])->name('inbox.catalog-old');
            Route::post('transactions/{transaction}/catalog', [BankInboxController::class, 'catalog'])->name('transactions.catalog');
            Route::post('transactions/{transaction}/confirm', [BankInboxController::class, 'confirm'])->name('transactions.confirm');
            Route::delete('transactions/{transaction}/catalog', [BankInboxController::class, 'reopen'])->name('transactions.reopen');

            Route::post('rules', [BankRuleController::class, 'store'])->name('rules.store');
            Route::put('rules/{rule}', [BankRuleController::class, 'update'])->name('rules.update');
            Route::delete('rules/{rule}', [BankRuleController::class, 'destroy'])->name('rules.destroy');
        });
    });

    // Personal time tracking by category. Every record belongs to the signed-in user.
    Route::prefix('time')->name('time.')->group(function () {
        Route::get('/', TimeSheetController::class)->name('index');
        Route::get('categories', [TimeCategoryController::class, 'index'])->name('categories.index');
        Route::get('reports', TimeReportController::class)->name('reports.index');

        Route::middleware('throttle:time-writes')->group(function () {
            Route::post('categories', [TimeCategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [TimeCategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [TimeCategoryController::class, 'destroy'])->name('categories.destroy');
            Route::post('categories/{category}/archive', [TimeCategoryController::class, 'archive'])->name('categories.archive');
            Route::delete('categories/{category}/archive', [TimeCategoryController::class, 'restore'])->name('categories.restore');

            Route::post('categories/{category}/timer/start', [TimeTimerController::class, 'start'])->name('timer.start');
            Route::post('categories/{category}/timer/pause', [TimeTimerController::class, 'pause'])->name('timer.pause');
            Route::post('categories/{category}/timer/add', [TimeTimerController::class, 'add'])->name('timer.add');
            Route::post('categories/{category}/timer/commit', [TimeTimerController::class, 'commit'])->name('timer.commit');
            Route::delete('categories/{category}/timer', [TimeTimerController::class, 'reset'])->name('timer.reset');

            Route::put('logs', [TimeLogController::class, 'update'])->name('logs.update');
        });
    });

    // Concerts the user attended. Every show belongs to the signed-in user.
    // The checklist of things to take is shared by every show of the household.
    Route::get('shows', [ShowController::class, 'index'])->name('shows.index');
    Route::get('shows/create', [ShowController::class, 'create'])->name('shows.create');
    Route::get('shows/checklist', [ShowChecklistController::class, 'edit'])->name('shows.checklist.edit');
    Route::get('shows/tiers', [ShowTierController::class, 'index'])->name('shows.tiers');
    Route::get('shows/{show}', [ShowController::class, 'show'])->name('shows.show');
    Route::get('shows/{show}/edit', [ShowController::class, 'edit'])->name('shows.edit');

    // Each member's tier list of the shows saves on every move.
    Route::middleware('throttle:tier-writes')->group(function () {
        Route::put('shows/tiers', [ShowTierController::class, 'update'])->name('shows.tiers.update');
        Route::put('shows/{show}/tier', [ShowTierController::class, 'tier'])->name('shows.tier');
    });

    // The public link of the user's own tier lists.
    Route::middleware('throttle:finance-writes')->group(function () {
        Route::post('tier-lists/{kind}/share', [TierListShareController::class, 'store'])->name('tier-lists.share.store');
        Route::delete('tier-lists/{kind}/share', [TierListShareController::class, 'destroy'])->name('tier-lists.share.destroy');
    });

    Route::middleware('throttle:finance-writes')->group(function () {
        Route::post('shows', [ShowController::class, 'store'])->name('shows.store');
        Route::put('shows/checklist', [ShowChecklistController::class, 'update'])->name('shows.checklist.update');
        Route::put('shows/{show}', [ShowController::class, 'update'])->name('shows.update');
        Route::delete('shows/{show}', [ShowController::class, 'destroy'])->name('shows.destroy');
        Route::put('shows/{show}/checklist/{item}', [ShowChecklistController::class, 'check'])->name('shows.checklist.check');
    });

    // The household's food roulette: places to have lunch or dinner and
    // desserts, added by any member. The draw happens in the browser.
    Route::prefix('roulette')->name('roulette.')->group(function () {
        Route::get('/', [RoulettePlaceController::class, 'index'])->name('index');

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::post('places', [RoulettePlaceController::class, 'store'])->name('places.store');
            Route::put('places/{place}', [RoulettePlaceController::class, 'update'])->name('places.update');
            Route::delete('places/{place}', [RoulettePlaceController::class, 'destroy'])->name('places.destroy');
        });
    });

    // Decisions the household is weighing, each with its pros and cons.
    // Any member can add, edit and remove them.
    Route::prefix('decisions')->name('decisions.')->group(function () {
        Route::get('/', [DecisionController::class, 'index'])->name('index');
        Route::get('{decision}', [DecisionController::class, 'show'])->name('show');

        Route::middleware('throttle:finance-writes')->scopeBindings()->group(function () {
            Route::post('/', [DecisionController::class, 'store'])->name('store');
            Route::put('order', [DecisionController::class, 'order'])->name('order');
            Route::put('{decision}', [DecisionController::class, 'update'])->name('update');
            Route::delete('{decision}', [DecisionController::class, 'destroy'])->name('destroy');

            Route::post('{decision}/items', [DecisionItemController::class, 'store'])->name('items.store');
            Route::put('{decision}/items/order', [DecisionItemController::class, 'order'])->name('items.order');
            Route::put('{decision}/items/{item}', [DecisionItemController::class, 'update'])->name('items.update');
            Route::delete('{decision}/items/{item}', [DecisionItemController::class, 'destroy'])->name('items.destroy');
        });
    });

    // What the household watched on Jellyfin, recorded by its webhook
    // (routes/api.php). Shared by every member of the household.
    Route::prefix('watched')->name('watched.')->group(function () {
        Route::get('/', [WatchedItemController::class, 'index'])->name('index');
        Route::get('progress/{progress}', [WatchProgressController::class, 'show'])->whereNumber('progress')->name('progress.show');
        Route::get('{item}', [WatchedItemController::class, 'show'])->whereNumber('item')->name('show');

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::post('jellyfin', [JellyfinConnectionController::class, 'store'])->name('jellyfin.store');
            Route::delete('jellyfin', [JellyfinConnectionController::class, 'destroy'])->name('jellyfin.destroy');
            Route::delete('progress/{progress}', [WatchProgressController::class, 'destroy'])->whereNumber('progress')->name('progress.destroy');
            Route::delete('{item}', [WatchedItemController::class, 'destroy'])->whereNumber('item')->name('destroy');
        });
    });

    // The movies each user watched, anywhere, found on TMDB, and their tier
    // list of them. Everything belongs to the signed-in user; movies are
    // named by their TMDB id.
    Route::prefix('movies')->name('movies.')->group(function () {
        Route::get('/', [MovieController::class, 'index'])->name('index');
        Route::get('tiers', [MovieController::class, 'tiers'])->name('tiers');

        Route::middleware('throttle:movie-search')->group(function () {
            Route::get('search', [MovieController::class, 'search'])->name('search');
            Route::get('jellyfin', [MovieController::class, 'jellyfin'])->name('jellyfin');
        });

        Route::middleware('throttle:tier-writes')->group(function () {
            Route::put('tiers', [MovieController::class, 'updateTiers'])->name('tiers.update');
            Route::put('{tmdbId}', [MovieController::class, 'update'])->where('tmdbId', '[1-9][0-9]{0,8}')->name('update');
            Route::delete('{tmdbId}', [MovieController::class, 'destroy'])->where('tmdbId', '[1-9][0-9]{0,8}')->name('destroy');
        });
    });

    // Each user's Steam library: profile, playtime, achievements, stats and
    // the store page of each game, the wishlist, the friends list, and the
    // user's tier list and "para zerar" list of their games.
    // Everything belongs to the user who connected the account; the
    // scheduled steam:sync keeps it fresh.
    Route::prefix('games')->name('games.')->group(function () {
        Route::get('/', [GameLibraryController::class, 'index'])->name('index');
        Route::get('backlog', [GameListsController::class, 'backlog'])->name('backlog');
        Route::get('tiers', [GameListsController::class, 'tiers'])->name('tiers');
        Route::get('wishlist', [GameLibraryController::class, 'wishlist'])->name('wishlist');
        Route::get('friends', [GameLibraryController::class, 'friends'])->name('friends');
        Route::get('steam/callback', [SteamAccountController::class, 'callback'])->name('steam.callback');
        Route::get('{game}', [GameLibraryController::class, 'show'])->whereNumber('game')->name('show');

        // The tier list and the "para zerar" list save on every move.
        Route::middleware('throttle:games-writes')->group(function () {
            Route::put('tiers', [GameListsController::class, 'updateTiers'])->name('tiers.update');
            Route::put('{game}/tier', [GameListsController::class, 'tier'])->whereNumber('game')->name('tier');
            Route::post('{game}/backlog', [GameListsController::class, 'addToBacklog'])->whereNumber('game')->name('backlog.store');
            Route::post('backlog', [GameListsController::class, 'addManyToBacklog'])->name('backlog.add');
            Route::put('backlog/order', [GameListsController::class, 'orderBacklog'])->name('backlog.order');
            Route::put('backlog/{entry}', [GameListsController::class, 'updateBacklog'])->whereNumber('entry')->name('backlog.update');
            Route::delete('backlog/{entry}', [GameListsController::class, 'removeFromBacklog'])->whereNumber('entry')->name('backlog.destroy');
        });

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::get('steam/connect', [SteamAccountController::class, 'redirect'])->name('steam.connect');
            Route::post('steam', [SteamAccountController::class, 'store'])->name('steam.store');
            Route::post('steam/sync', [SteamAccountController::class, 'sync'])->name('steam.sync');
            Route::delete('steam', [SteamAccountController::class, 'destroy'])->name('steam.destroy');
        });
    });

    // College complementary hours: the hours required and the activities that
    // count, each with its attachments (certificates, the filled-in report and
    // other files) and whether the report was filled in. Everything belongs to
    // the signed-in user; files are served only through the authorized route.
    Route::prefix('complementary-hours')->name('complementary-hours.')->group(function () {
        Route::get('/', [ComplementaryActivityController::class, 'index'])->name('index');
        Route::get('create', [ComplementaryActivityController::class, 'create'])->name('create');
        Route::get('{activity}', [ComplementaryActivityController::class, 'show'])->name('show');
        Route::get('{activity}/edit', [ComplementaryActivityController::class, 'edit'])->name('edit');
        Route::get('{activity}/attachments/{attachment}', [ComplementaryActivityController::class, 'attachment'])->scopeBindings()->name('attachments.show');

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::put('goal', [ComplementaryActivityController::class, 'goal'])->name('goal.update');
            Route::post('/', [ComplementaryActivityController::class, 'store'])->name('store');
            // Sent as POST with _method=PUT, since it may carry files.
            Route::put('{activity}', [ComplementaryActivityController::class, 'update'])->name('update');
            Route::delete('{activity}', [ComplementaryActivityController::class, 'destroy'])->name('destroy');
        });
    });

    // Rooms of the attention game, shared by the household: live report,
    // projector screen with the QR code and the spreadsheet export.
    Route::prefix('attention')->name('attention.')->group(function () {
        Route::get('/', [AttentionGameController::class, 'index'])->name('index');
        Route::get('{game}', [AttentionGameController::class, 'show'])->name('show');
        Route::get('{game}/present', [AttentionGameController::class, 'present'])->name('present');
        Route::get('{game}/export', [AttentionGameController::class, 'export'])->name('export');
        Route::get('{game}/pdf', [AttentionGameController::class, 'pdf'])->name('pdf');

        Route::middleware('throttle:finance-writes')->group(function () {
            Route::post('/', [AttentionGameController::class, 'store'])->name('store');
            Route::post('{game}/close', [AttentionGameController::class, 'close'])->name('close');
            Route::delete('{game}/close', [AttentionGameController::class, 'reopen'])->name('reopen');
            Route::delete('{game}', [AttentionGameController::class, 'destroy'])->name('destroy');
        });
    });

    // Knowledge base: subjects (books), categories, pages and their files.
    // Everything belongs to the signed-in user; files are served only through
    // the authorized attachment route.
    // Old links from when the knowledge base was called "Estudos".
    Route::get('study/{path?}', fn (?string $path = null) => redirect('/knowledge'.($path === null ? '' : '/'.$path), 301))->where('path', '.*');

    Route::prefix('knowledge')->name('knowledge.')->group(function () {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');
        Route::get('search', [KnowledgeBaseController::class, 'search'])->name('search');
        Route::get('files', [KnowledgeBaseController::class, 'files'])->name('files');
        Route::get('subjects/{subject}', [KnowledgeSubjectController::class, 'show'])->name('subjects.show');
        Route::get('pages/{page}', [KnowledgePageController::class, 'show'])->name('pages.show');
        Route::get('pages/{page}/edit', [KnowledgePageController::class, 'edit'])->name('pages.edit');
        Route::get('files/{attachment}', [KnowledgeAttachmentController::class, 'show'])->name('attachments.show');

        Route::middleware('throttle:knowledge-writes')->group(function () {
            Route::post('subjects', [KnowledgeSubjectController::class, 'store'])->name('subjects.store');
            Route::put('subjects/order', [KnowledgeSubjectController::class, 'order'])->name('subjects.order');
            Route::put('subjects/{subject}', [KnowledgeSubjectController::class, 'update'])->name('subjects.update');
            Route::delete('subjects/{subject}', [KnowledgeSubjectController::class, 'destroy'])->name('subjects.destroy');
            Route::post('subjects/{subject}/archive', [KnowledgeSubjectController::class, 'archive'])->name('subjects.archive');
            Route::delete('subjects/{subject}/archive', [KnowledgeSubjectController::class, 'restore'])->name('subjects.restore');
            Route::post('subjects/{subject}/pin', [KnowledgeSubjectController::class, 'pin'])->name('subjects.pin');
            Route::delete('subjects/{subject}/pin', [KnowledgeSubjectController::class, 'unpin'])->name('subjects.unpin');
            Route::put('subjects/{subject}/arrange', [KnowledgeSubjectController::class, 'arrange'])->name('subjects.arrange');

            Route::post('subjects/{subject}/categories', [KnowledgeCategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [KnowledgeCategoryController::class, 'update'])->name('categories.update');
            Route::put('categories/{category}/move', [KnowledgeCategoryController::class, 'move'])->name('categories.move');
            Route::delete('categories/{category}', [KnowledgeCategoryController::class, 'destroy'])->name('categories.destroy');

            Route::post('subjects/{subject}/pages', [KnowledgePageController::class, 'store'])->name('pages.store');
            Route::put('pages/{page}', [KnowledgePageController::class, 'update'])->name('pages.update');
            Route::put('pages/{page}/content', [KnowledgePageController::class, 'content'])->name('pages.content');
            Route::put('pages/{page}/status', [KnowledgePageController::class, 'status'])->name('pages.status');
            Route::put('pages/{page}/reading', [KnowledgePageController::class, 'reading'])->name('pages.reading');
            Route::post('pages/{page}/bookmark', [KnowledgePageController::class, 'bookmark'])->name('pages.bookmark');
            Route::delete('pages/{page}/bookmark', [KnowledgePageController::class, 'unbookmark'])->name('pages.unbookmark');
            Route::post('pages/{page}/duplicate', [KnowledgePageController::class, 'duplicate'])->name('pages.duplicate');
            Route::put('pages/{page}/move', [KnowledgePageController::class, 'move'])->name('pages.move');
            Route::post('pages/{page}/archive', [KnowledgePageController::class, 'archive'])->name('pages.archive');
            Route::delete('pages/{page}/archive', [KnowledgePageController::class, 'restore'])->name('pages.restore');
            Route::delete('pages/{page}', [KnowledgePageController::class, 'destroy'])->name('pages.destroy');

            Route::post('pages/{page}/attachments', [KnowledgeAttachmentController::class, 'store'])->name('attachments.store');
            Route::put('files/{attachment}/reading', [KnowledgeAttachmentController::class, 'reading'])->name('attachments.reading');
            Route::post('subjects/{subject}/files', [KnowledgeAttachmentController::class, 'storeForSubject'])->name('subjects.files.store');
            Route::put('files/{attachment}', [KnowledgeAttachmentController::class, 'update'])->name('attachments.update');
            Route::delete('files/{attachment}', [KnowledgeAttachmentController::class, 'destroy'])->name('attachments.destroy');
        });
    });
});

require __DIR__.'/settings.php';
