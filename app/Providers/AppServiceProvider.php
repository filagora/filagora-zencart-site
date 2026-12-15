<?php

namespace App\Providers;

use App\Console\Commands\LockIdleThreadsCommand;
use App\Filament\Auth\Responses\LoginResponse as AppLoginResponse;
use App\Filament\Auth\Responses\RegistrationResponse as AppRegistrationResponse;
use App\Forum\BugReportsFeature;
use App\Forum\ReportedPostUrl;
use App\Http\Middleware\AllowLargerUploadsForPluginModerators;
use App\Http\Middleware\ThrottleAuthEndpoints;
use App\Listeners\LogApiChange;
use App\Listeners\SendBugReportNotification;
use App\Listeners\SendForumThreadNotifications;
use App\Listeners\SendPluginMail;
use App\Listeners\SendPrivacyMail;
use App\Listeners\SendSecurityFlag;
use App\Listeners\SendThreadSubscriptionMail;
use App\Mail\Transport\FaiveloApiTransport;
use App\Mail\Transport\MailtrapApiTransport;
use App\Markdown\BlankLineGapExtension;
use App\Markdown\ZenCartHtmlTransformer;
use App\Mcp\ForumLabels;
use App\Mcp\ForumLinks;
use App\Models\User;
use App\Notifications\BellListeners;
use App\Notifications\EntitlementStaffAudience;
use App\Notifications\ForumThreadCreatedNotification;
use App\Notifications\SiteCategories;
use App\Notifications\StaffAlerts;
use App\Notifications\StaffCategories;
use App\Observers\BumpPluginsIndexCacheObserver;
use App\Observers\EntitlementRequestObserver;
use App\Observers\FlushForumsIndexCacheObserver;
use App\Observers\SyncUserPostCountObserver;
use App\Policies\ForumPostPolicy;
use App\Policies\ForumThreadPolicy;
use App\Policies\PluginPolicy;
use App\Policies\PluginReleasePolicy;
use App\QueueMonitor\GuardedFailedJob;
use App\Search\ForumSearchIndex;
use App\Services\UserPostCountService;
use App\Support\CmsPageAppearanceSupport;
use App\Support\CmsPageLayoutSupport;
use App\Support\FormattedContentRenderer;
use App\Support\ForumsIndexCache;
use App\Support\ForumStaffPreview;
use App\Support\NightwatchAgentWarning;
use App\View\Composers\ChromeComposer;
use App\View\Composers\ForumPagesComposer;
use App\View\Composers\HeaderComposer;
use App\View\Composers\ModerationQueueComposer;
use App\View\Composers\PluginModerationQueueComposer;
use Croustibat\FilamentJobsMonitor\Models\FailedJob;
use Filagora\Cms\Contracts\PageAppearanceSupport;
use Filagora\Cms\Contracts\PageLayoutSupport;
use Filagora\Compliance\Events\PrivacyReplySent;
use Filagora\Compliance\Events\PrivacyRequestStatusChanged;
use Filagora\Compliance\Events\PrivacyRequestSubmitted;
use Filagora\Core\Content\ExtensionRegistry;
use Filagora\Core\Content\MarkdownRenderer;
use Filagora\Core\Settings\SettingDefinition;
use Filagora\Core\Settings\SettingsRegistry;
use Filagora\Core\Settings\SettingType;
use Filagora\Entitlements\Models\EntitlementRequest;
use Filagora\Entitlements\Services\AuthorizationService;
use Filagora\ForumBugReports\Events\BugReportChanged;
use Filagora\Forums\Contracts\PostUrlResolver;
use Filagora\Forums\Contracts\StaffPreview;
use Filagora\Forums\Events\ForumStatsChanged;
use Filagora\Forums\Events\ForumSubscribersToNotify;
use Filagora\Forums\Events\PostModerated;
use Filagora\Forums\Events\PostReported;
use Filagora\Forums\Events\SubscribersToNotify;
use Filagora\Forums\Events\ThreadDeleted;
use Filagora\Forums\Events\ThreadDigestReady;
use Filagora\Forums\Events\ThreadModerated;
use Filagora\Forums\Events\UsersMentioned;
use Filagora\Forums\Models\Post;
use Filagora\Forums\Models\Thread;
use Filagora\Forums\Support\Models;
use Filagora\Mcp\Contracts\ForumUrls;
use Filagora\Mcp\Contracts\Labels;
use Filagora\Messages\Events\MessageReceived;
use Filagora\Newsletters\Jobs\SendCampaignEmail;
use Filagora\Notifications\Category;
use Filagora\Notifications\Contracts\StaffAudience;
use Filagora\Notifications\Enums\NotificationChannel;
use Filagora\Notifications\NotificationCategories;
use Filagora\Plugins\Events\ApiChangeMade;
use Filagora\Plugins\Events\PluginModerated;
use Filagora\Plugins\Events\PluginReported;
use Filagora\Plugins\Events\PluginReportReviewed;
use Filagora\Plugins\Events\PluginSubmitted;
use Filagora\Plugins\Events\ReleasePublished;
use Filagora\Plugins\Events\ReleaseRejected;
use Filagora\Plugins\Events\ReleaseSubmitted;
use Filagora\Plugins\Events\SubscribersToNotify as PluginSubscribersToNotify;
use Filagora\Plugins\Models\Plugin as PluginModel;
use Filagora\Plugins\Models\PluginRelease as PluginReleaseModel;
use Filagora\Plugins\Support\Gates as PluginGates;
use Filagora\Plugins\Support\Models as PluginModels;
use Filagora\PluginsSecurity\Events\ScanIncomplete;
use Filagora\PluginsSecurity\Events\SeriousFindingFlagged;
use Filagora\Search\Support\SearchIndexRegistry;
use Filagora\ZenCart\Models\ZcVersion;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as FilamentLoginResponse;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse as FilamentRegistrationResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The queue monitor reads failed jobs through this, which keeps their contents back.
        $this->app->bind(FailedJob::class, GuardedFailedJob::class);

        $this->app->bind(FilamentLoginResponse::class, AppLoginResponse::class);
        $this->app->bind(FilamentRegistrationResponse::class, AppRegistrationResponse::class);

        // The forum package's "view as a member" switch follows the staff member's session toggle.
        $this->app->bind(StaffPreview::class, ForumStaffPreview::class);

        // The dashboard's Read action on a post report opens the post, on its page, in a new tab.
        $this->app->bind(PostUrlResolver::class, ReportedPostUrl::class);

        // The CMS page form offers the background and border choices only for the pages whose templates draw them.
        $this->app->bind(PageAppearanceSupport::class, CmsPageAppearanceSupport::class);
        $this->app->bind(PageLayoutSupport::class, CmsPageLayoutSupport::class);

        // The forum MCP server's links, and its titles as the pages show them.
        $this->app->bind(ForumUrls::class, ForumLinks::class);
        $this->app->bind(Labels::class, ForumLabels::class);

        // Who holds an entitlement, for the staff a moderation alert goes to.
        $this->app->bind(StaffAudience::class, EntitlementStaffAudience::class);
        $this->app->singleton(StaffAlerts::class);

        // Rendered post and notice HTML is reused instead of re-parsed on every view.
        $this->app->singleton(FormattedContentRenderer::class, fn ($app): FormattedContentRenderer => new FormattedContentRenderer(
            $app->make(MarkdownRenderer::class),
            $app->make('cache')->store(),
            (int) $app['config']->get('site.formatted_content_cache_ttl_seconds', 86400),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Recipient jobs queued before the newsletters moved into their package carry the old class
        // name. Until the mail queue has drained of them, the old name resolves to the package's job
        // (it holds only a public send id, so it unserialises as it was).
        if (! class_exists('App\\Jobs\\SendNewsletterCampaignEmail', false)) {
            class_alias(SendCampaignEmail::class, 'App\\Jobs\\SendNewsletterCampaignEmail');
        }

        // Resolved lazily: the Honeybadger client is not built until something reports.
        $this->app->afterResolving('honeybadger', NightwatchAgentWarning::register(...));

        $this->configureDatabaseStatementTimeout();
        $this->throttleLivewireAuthSubmissions();
        // The first entry is Livewire's own default, which setting this replaces.
        config(['livewire.temporary_file_upload.middleware' => ['throttle:60,1', AllowLargerUploadsForPluginModerators::class]]);
        $this->refuseBannedMembersApiKeys();

        DB::prohibitDestructiveCommands(
            $this->app->isProduction() && ! config('app.allow_destructive_commands_in_production', false),
        );

        // Forums are searchable on the site-wide search page, as they were with Scout.
        $this->callAfterResolving(SearchIndexRegistry::class, fn (SearchIndexRegistry $indexes) => $indexes->register($this->app->make(ForumSearchIndex::class)));

        // Settings the site itself reads (the packages declare their own). Production already holds
        // the value; this gives the dashboard its label and the code its type.
        $this->callAfterResolving(SettingsRegistry::class, function (SettingsRegistry $settings): void {
            $settings->define(new SettingDefinition(
                key: 'entitlement_request_email',
                type: SettingType::String,
                default: '',
                label: 'Entitlement Request Notification Email',
                description: 'Staff address told about each new entitlement request. Leave empty to tell no one.',
            ));
            $settings->define(new SettingDefinition(
                key: StaffAlerts::SETTING,
                type: SettingType::Boolean,
                default: false,
                label: 'Send Staff Alerts To Individual Staff',
                description: 'When enabled, alerts about plugins to moderate, privacy requests, reports, access requests, backups and search health go to each staff member who holds that area and has not turned it off (they choose under Staff alerts on their profile). When disabled, they go to the shared team addresses, as before.',
            ));
            $settings->define(new SettingDefinition(
                key: 'moderate_first_post_for_new_users',
                type: SettingType::Boolean,
                default: true,
                label: 'Moderate First Post For New Users',
                description: 'When enabled, newly registered users have their first forum thread or reply submitted for staff approval.',
            ));
            $settings->define(new SettingDefinition(
                key: LockIdleThreadsCommand::SETTING,
                type: SettingType::Integer,
                default: LockIdleThreadsCommand::DEFAULT_DAYS,
                label: 'Lock Threads After This Many Days Without A Post',
                description: 'Checked every night. Pinned threads are left alone, and so is a thread a moderator unlocked until this long after the unlock. Enter 0 to turn automatic locking off; otherwise at least '.LockIdleThreadsCommand::MINIMUM_DAYS.'.',
            ));
        });

        // The site's additions to markdown rendering: blank-line gaps, the old forum's tags, issue
        // and mention links.
        $this->callAfterResolving(ExtensionRegistry::class, function (ExtensionRegistry $registry): void {
            $registry->extension(new BlankLineGapExtension);
            $registry->transformer(new ZenCartHtmlTransformer);
        });

        Blade::directive('cmsMarkdown', fn (string $expression): string => "<?php echo \\App\\Support\\CmsMarkdown::block({$expression}); ?>");
        Blade::directive('cmsMarkdownInline', fn (string $expression): string => "<?php echo \\App\\Support\\CmsMarkdown::inline({$expression}); ?>");

        Gate::policy(Post::class, ForumPostPolicy::class);

        // Staff acting as another member: needs the "act as" entitlement, never as themselves, and
        // never as an operator they could not themselves make.
        Gate::define('impersonate', function (User $actor, User $target): bool {
            $access = app(AuthorizationService::class);

            return $access->allows($actor, 'operator.users.act_as')
                && ! $actor->is($target)
                && ($access->allows($actor, 'operator.users.assign_operator_access')
                    || ! $access->allowsAny($target, ['operator.users.assign_operator_access', 'operator.system.settings.manage']));
        });
        Gate::policy(Thread::class, ForumThreadPolicy::class);
        Gate::policy(PluginModel::class, PluginPolicy::class);
        Gate::policy(PluginReleaseModel::class, PluginReleasePolicy::class);

        $this->registerRateLimiters();
        $this->registerForumRelations();
        $this->registerNotificationCategories();
        $this->registerForumCacheFlush();

        View::composer(['forum.*', 'thread.*', 'post.*'], ForumPagesComposer::class);
        View::composer('forum.partials.moderation_queue', ModerationQueueComposer::class);
        View::composer('plugins.partials.moderation_queue', PluginModerationQueueComposer::class);
        View::composer('*', ChromeComposer::class);
        View::composer('partials.site_header', HeaderComposer::class);
    }

    /**
     * The site's own notification categories, after the packages' and the profile's.
     */
    private function registerNotificationCategories(): void
    {
        $this->app->booted(function (): void {
            $categories = $this->app->make(NotificationCategories::class);

            $categories->register(new Category(
                ForumThreadCreatedNotification::CATEGORY,
                'New threads in forums you subscribe to',
                [NotificationChannel::EMAIL, NotificationChannel::PUSH, NotificationChannel::IN_APP],
                unsubscribable: true,
            ));

            SiteCategories::register($categories);
            StaffCategories::register($categories);
        });
    }

    /**
     * Relations the public forum pages use that the forums package does not define: a post's
     * attachments and reactions, a thread's poll. Registered on the package's base
     * models, which the site's own subclasses inherit.
     */
    private function registerForumRelations(): void
    {
        Post::resolveRelationUsing('attachments', fn ($post) => $post->hasMany(Models::class('post_attachment'), 'post_id'));
        Post::resolveRelationUsing('reactions', fn ($post) => $post->hasMany(Models::class('reaction'), 'post_id'));
        Thread::resolveRelationUsing('subscribedUsers', fn ($thread) => $thread->belongsToMany(User::class, (new (Models::class('thread_subscription')))->getTable(), 'thread_id', 'user_id')->withTimestamps());
        PluginReleaseModel::resolveRelationUsing('zcVersions', fn ($release) => $release->belongsToMany(ZcVersion::class, (new ZcVersion)->releasesTable(), 'plugin_release_id', 'plugin_zc_version_id')->withTimestamps());
        PluginModel::resolveRelationUsing('forumThread', fn ($plugin) => $plugin->belongsTo(Models::class('thread'), 'forum_thread_id'));
        Thread::resolveRelationUsing('poll', fn ($thread) => $thread->hasOne(Models::class('poll'), 'thread_id'));
    }

    /**
     * The forum index and the search bar's forum list are cached; any change to a group, forum,
     * thread or post (and the counter updates that skip model events) drops them.
     */
    private function registerForumCacheFlush(): void
    {
        foreach (['type', 'plugin', 'release'] as $key) {
            PluginModels::class($key)::observe(BumpPluginsIndexCacheObserver::class);
        }

        ZcVersion::observe(BumpPluginsIndexCacheObserver::class);

        foreach (['forum_group', 'forum', 'thread', 'post'] as $key) {
            Models::class($key)::observe(FlushForumsIndexCacheObserver::class);
        }

        // The author post-count badge on the thread page is a column kept in step with every post.
        Models::class('post')::observe(SyncUserPostCountObserver::class);

        // A deleted thread takes its posts with a database cascade, which fires no model events, so
        // the authors' badge counters are rebuilt from the posts that are left.
        Event::listen(ThreadDeleted::class, fn (ThreadDeleted $event) => app(UserPostCountService::class)->syncForUserIds($event->postAuthorIds));

        // Members and staff are told about entitlement requests, as on the old site.
        EntitlementRequest::observe(EntitlementRequestObserver::class);

        // The site's own privacy request mail, in place of the compliance package's.
        if (BugReportsFeature::installed()) {
            Event::listen(BugReportChanged::class, [SendBugReportNotification::class, 'send']);
        }

        Event::listen(PrivacyRequestSubmitted::class, [SendPrivacyMail::class, 'submitted']);
        Event::listen(PrivacyRequestStatusChanged::class, [SendPrivacyMail::class, 'statusChanged']);
        Event::listen(PrivacyReplySent::class, [SendPrivacyMail::class, 'replied']);

        // Every change made through the plugin API is written to its own log with the key it came with.
        Event::listen(ApiChangeMade::class, [LogApiChange::class, 'record']);

        // The site's own plugin mail, in place of the plugins package's.
        Event::listen(PluginSubmitted::class, [SendPluginMail::class, 'pluginSubmitted']);
        Event::listen(ReleaseSubmitted::class, [SendPluginMail::class, 'releaseSubmitted']);
        Event::listen(ReleasePublished::class, [SendPluginMail::class, 'published']);
        Event::listen(ReleaseRejected::class, [SendPluginMail::class, 'rejected']);
        Event::listen(PluginModerated::class, [SendPluginMail::class, 'moderated']);
        Event::listen(PluginSubscribersToNotify::class, [SendPluginMail::class, 'subscribers']);
        Event::listen(PluginReported::class, [SendPluginMail::class, 'reported']);
        Event::listen(PluginReportReviewed::class, [SendPluginMail::class, 'reviewed']);

        // The site's own thread-update and digest mail, in place of the forums package's.
        Event::listen(SubscribersToNotify::class, [SendThreadSubscriptionMail::class, 'updated']);
        Event::listen(ForumSubscribersToNotify::class, [SendForumThreadNotifications::class, 'send']);
        Event::listen(ThreadDigestReady::class, [SendThreadSubscriptionMail::class, 'digest']);

        Mail::extend('mailtrap', fn (array $config): MailtrapApiTransport => new MailtrapApiTransport(
            $config['token'] ?? config('services.mailtrap.token'),
            $config['endpoint'] ?? config('services.mailtrap.endpoint'),
        ));

        Mail::extend('faivelo', fn (array $config): FaiveloApiTransport => new FaiveloApiTransport(
            (string) ($config['key'] ?? config('services.faivelo.key')),
            (string) ($config['endpoint'] ?? config('services.faivelo.endpoint')),
        ));

        Event::listen(ForumStatsChanged::class, fn () => ForumsIndexCache::flushAll());

        // The in-app side of what the packages announce (they send the mail).
        Event::listen(SubscribersToNotify::class, [BellListeners::class, 'threadUpdated']);
        Event::listen(UsersMentioned::class, [BellListeners::class, 'mentioned']);
        Event::listen(PostModerated::class, [BellListeners::class, 'postModerated']);
        Event::listen(ThreadModerated::class, [BellListeners::class, 'threadModerated']);
        Event::listen(ThreadDeleted::class, [BellListeners::class, 'threadDeleted']);
        Event::listen(PostReported::class, [BellListeners::class, 'postReported']);
        Event::listen(MessageReceived::class, [BellListeners::class, 'messageReceived']);
        Event::listen(PluginSubscribersToNotify::class, [BellListeners::class, 'pluginUpdated']);
        Event::listen(ReleaseRejected::class, [BellListeners::class, 'releaseRejected']);
        Event::listen(SeriousFindingFlagged::class, [SendSecurityFlag::class, 'flagged']);
        Event::listen(ScanIncomplete::class, [SendSecurityFlag::class, 'incomplete']);
        Event::listen(ReleasePublished::class, [BellListeners::class, 'releasePublished']);
        Event::listen(PluginModerated::class, [BellListeners::class, 'pluginModerated']);
        Event::listen(PluginReportReviewed::class, [BellListeners::class, 'reportReviewed']);
    }

    /**
     * Per-minute limits keyed by the signed-in user, or the address for a guest.
     */
    private function registerRateLimiters(): void
    {
        foreach ([
            'markdown-preview' => 30,
            'message-user-search' => 30,
            'notifications' => 120,
            'push-subscription' => 20,
            'moderation-action' => 60,
            'ai-chat-message' => 6,
        ] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)->by(
                $request->user()?->id !== null ? 'user:'.$request->user()->id : 'ip:'.$request->ip(),
            ));
        }

        // Thread assist reads a whole thread and searches several indexes, many times the cost of a
        // chat message. The numbers are a cost call; a stored answer is replayed free but still counts.
        RateLimiter::for('ai-thread-assist', function (Request $request): array {
            $key = $request->user()?->id !== null ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return [Limit::perMinute(3)->by($key), Limit::perHour(30)->by($key)];
        });

        // Plugin archives are large, are stored, scanned and mailed about. Moderators handle many.
        RateLimiter::for('plugin-upload', function (Request $request): array|Limit {
            $user = $request->user();

            if ($user !== null && Gate::forUser($user)->allows(PluginGates::MODERATE)) {
                return Limit::none();
            }

            $key = $user?->id !== null ? 'user:'.$user->id : 'ip:'.$request->ip();

            return [
                Limit::perHour(20)->by('plugin-upload:hour:'.$key),
                Limit::perDay(60)->by('plugin-upload:day:'.$key),
            ];
        });

        // Posts, private messages and reports each reach other people (a mention, a message or a
        // report is mailed), so an account cannot send them without limit.
        foreach ([
            'forum-posting' => [10, 100, null],
            'post-edit' => [20, 200, null],
            'private-message' => [5, 30, 100],
            'post-report' => [5, 20, null],
        ] as $name => [$perMinute, $perHour, $perDay]) {
            RateLimiter::for($name, function (Request $request) use ($name, $perMinute, $perHour, $perDay): array {
                $key = $request->user()?->id !== null ? 'user:'.$request->user()->id : 'ip:'.$request->ip();
                $limits = [
                    Limit::perMinute($perMinute)->by($name.':minute:'.$key),
                    Limit::perHour($perHour)->by($name.':hour:'.$key),
                ];

                if ($perDay !== null) {
                    $limits[] = Limit::perDay($perDay)->by($name.':day:'.$key);
                }

                return $limits;
            });
        }

        RateLimiter::for('privacy-request-submit', function (Request $request): array {
            $key = $request->user()?->id !== null ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return [
                Limit::perHour(3)->by('privacy-request-submit:hour:'.$key),
                Limit::perDay(10)->by('privacy-request-submit:day:'.$key),
            ];
        });
    }

    /**
     * A banned member's API keys stop working for as long as the ban lasts.
     */
    private function refuseBannedMembersApiKeys(): void
    {
        Sanctum::authenticateAccessTokensUsing(
            static fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
                && $token->tokenable instanceof User
                && ! $token->tokenable->isCurrentlyBanned(),
        );
    }

    /**
     * The dashboard's sign-in and registration forms submit through Livewire's update route,
     * which panel middleware does not cover.
     */
    private function throttleLivewireAuthSubmissions(): void
    {
        Livewire::setUpdateRoute(
            fn (array $handle, string $path): RoutingRoute => Route::post($path, $handle)
                ->middleware(['web', ThrottleAuthEndpoints::class]),
        );
    }

    /**
     * Bound how long a single database statement may run on a web request.
     *
     * MariaDB's max_statement_time is session scoped, so it is applied as each connection is
     * established rather than set on the server, where it would also abort migrations and nightly
     * maintenance. The console is exempt for the same reason.
     */
    protected function configureDatabaseStatementTimeout(): void
    {
        $seconds = (int) config('database.max_statement_time');

        if ($seconds <= 0 || $this->app->runningInConsole()) {
            return;
        }

        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) use ($seconds): void {
            if (! in_array($event->connection->getDriverName(), ['mysql', 'mariadb'], true)) {
                return;
            }

            $event->connection->statement('SET SESSION max_statement_time = '.$seconds);
        });
    }
}
