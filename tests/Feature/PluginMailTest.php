<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PluginMailNotification;
use App\Notifications\PluginReportMailNotification;
use Filagora\Plugins\Enums\ModerationAction;
use Filagora\Plugins\Enums\PluginStatus;
use Filagora\Plugins\Events\PluginModerated;
use Filagora\Plugins\Events\PluginSubmitted;
use Filagora\Plugins\Events\ReleaseRejected;
use Filagora\Plugins\Events\ReleaseSubmitted;
use Filagora\Plugins\Events\SubscribersToNotify;
use Filagora\Plugins\Models\PluginReport;
use Filagora\Plugins\Models\PluginType;
use Filagora\Plugins\Notifications\PluginNotification;
use Filagora\ZenCart\Models\Plugin;
use Filagora\ZenCart\Models\PluginRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * The plugin mail reads as it did on the old site (subjects, sections, the moderator's note, the ids
 * moderators quote) and plugin updates carry the unsubscribe footer. The package's own mail is off.
 */
class PluginMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rejected_release_names_the_note_and_uses_the_old_subject(): void
    {
        Notification::fake();
        [$plugin, $release, $owner] = $this->pluginWithRelease();

        event(new ReleaseRejected($plugin, $release, 'Please add a readme.'));

        Notification::assertSentTo($owner, PluginMailNotification::class, function (PluginMailNotification $mail) use ($owner): bool {
            $message = $mail->toMail($owner);

            return $message->subject === 'Plugin release rejected: Admin Audit Trail v1.0.0'
                && str_contains((string) $message->render(), 'Please add a readme.')
                && str_contains((string) $message->render(), 'Your plugin release submission was reviewed and rejected.');
        });
        Notification::assertNotSentTo($owner, PluginNotification::class);
    }

    public function test_an_approved_plugin_shows_the_id_moderators_quote(): void
    {
        Notification::fake();
        [$plugin, , $owner] = $this->pluginWithRelease();
        $plugin->forceFill(['legacy_vbulletin_file_id' => 2441])->save();

        event(new PluginModerated($plugin, ModerationAction::APPROVE, User::factory()->create(), ''));

        Notification::assertSentTo($owner, PluginMailNotification::class, function (PluginMailNotification $mail) use ($owner): bool {
            $message = $mail->toMail($owner);

            return $message->subject === 'Plugin approved: Admin Audit Trail' && str_contains((string) $message->render(), '2441');
        });
    }

    public function test_a_new_plugin_acknowledges_the_author_and_tells_support(): void
    {
        Notification::fake();
        config(['filagora-plugins.mail.support_email' => 'plugin-support@example.test']);
        [$plugin, $release, $owner] = $this->pluginWithRelease();
        $owner->forceFill(['username' => 'audit_author'])->save();
        $plugin->forceFill(['description' => 'Logs every **admin** action.'])->save();

        event(new PluginSubmitted($plugin, $release, $owner));

        Notification::assertSentTo($owner, PluginMailNotification::class);
        Notification::assertSentOnDemand(PluginMailNotification::class, function (PluginMailNotification $mail, array $channels, object $notifiable): bool {
            if ($notifiable->routes['mail'] !== 'plugin-support@example.test') {
                return false;
            }
            $message = $mail->toMail($notifiable);

            return $message->subject === '[Plugin:New] Admin Audit Trail by audit_author'
                && $this->preheader($message) === 'audit_author submitted new plugin: Admin Audit Trail - Logs every admin action.';
        });
    }

    public function test_a_new_release_tells_support_in_a_short_subject_with_a_preview(): void
    {
        Notification::fake();
        config(['filagora-plugins.mail.support_email' => 'plugin-support@example.test']);
        [$plugin, $release, $owner] = $this->pluginWithRelease();
        $owner->forceFill(['username' => 'audit_author'])->save();
        $next = $release->replicate()->fill(['version' => '1.1.0', 'internal_version' => 2, 'changelog' => 'Fixes the export.']);
        $next->save();

        event(new ReleaseSubmitted($plugin, $next, $owner));

        Notification::assertSentOnDemand(PluginMailNotification::class, function (PluginMailNotification $mail, array $channels, object $notifiable): bool {
            $message = $mail->toMail($notifiable);

            return $message->subject === '[Plugin release] Admin Audit Trail v1.1.0 by audit_author'
                && $this->preheader($message) === 'audit_author submitted new release: Admin Audit Trail v1.1.0 - Fixes the export.';
        });
    }

    public function test_the_preheader_is_hidden_first_in_the_html_and_absent_from_the_text_part(): void
    {
        [$plugin, $release] = $this->pluginWithRelease();
        $data = ['pluginName' => $plugin->name, 'releaseVersion' => '1.0.0', 'actionUrl' => route('plugins.index'), 'autoPublished' => false, 'submittedBy' => 'audit_author'];
        $notifiable = (new AnonymousNotifiable)->route('mail', 'plugin-support@example.test');

        $with = (new PluginMailNotification('submitted_support', 'submitted_support', ['plugin' => $plugin->name, 'user' => 'audit_author'], 'plugin-submitted-support', $data + ['preheader' => 'A <b>short</b> summary']))->toMail($notifiable);
        $html = (string) $with->render();
        $text = (string) app(Markdown::class)->renderText($with->markdown, $with->data());

        $this->assertStringContainsString('mso-hide: all;">A &lt;b&gt;short&lt;/b&gt; summary', $html);
        $this->assertSame('A <b>short</b> summary', $this->preheader($with), 'the padding after the preview is only invisible characters');
        $this->assertGreaterThanOrEqual(90, mb_substr_count(html_entity_decode($html, ENT_QUOTES | ENT_HTML5), "\u{200C}"));
        $this->assertLessThan(strpos($html, 'class="header"'), strpos($html, 'A &lt;b&gt;short'));
        $this->assertStringNotContainsString('summary', $text);
        $this->assertStringNotContainsString('<div', $text);

        $without = (new PluginMailNotification('submitted_support', 'submitted_support', ['plugin' => $plugin->name, 'user' => 'audit_author'], 'plugin-submitted-support', $data))->toMail($notifiable);
        $this->assertStringNotContainsString('mso-hide', (string) $without->render());
    }

    public function test_a_plugin_update_carries_the_unsubscribe_footer_and_headers(): void
    {
        [$plugin, $release] = $this->pluginWithRelease();
        $subscriber = User::factory()->create();

        $mail = (new PluginMailNotification('release_updated', 'updated', ['plugin' => $plugin->name, 'version' => $release->displayVersion()], 'plugin-updated', ['pluginName' => $plugin->name, 'releaseVersion' => $release->displayVersion(), 'actionUrl' => route('plugins.show', $plugin)], withUnsubscribe: true))->toMail($subscriber);
        $html = (string) $mail->render();

        $this->assertSame('Plugin updated: Admin Audit Trail v1.0.0', $mail->subject);
        $this->assertStringContainsString('You are receiving this because you subscribed to this plugin.', $html);
        $this->assertStringContainsString('Unsubscribe from plugin update emails:', $html);
        $this->assertStringContainsString('email-preferences/unsubscribe/'.$subscriber->getKey().'/plugins.release_updates', $html);

        $symfony = new Email;
        foreach ($mail->callbacks as $callback) {
            $callback($symfony);
        }
        $this->assertTrue($symfony->getHeaders()->has('List-Unsubscribe'));
    }

    public function test_release_update_events_send_the_sites_mail_not_the_packages(): void
    {
        Notification::fake();
        [$plugin, $release] = $this->pluginWithRelease();
        $subscriber = User::factory()->create();

        event(new SubscribersToNotify($plugin, $release, [$subscriber]));

        Notification::assertSentTo($subscriber, PluginMailNotification::class);
        Notification::assertNotSentTo($subscriber, PluginNotification::class);
    }

    public function test_a_report_is_mailed_to_support_and_the_outcome_to_the_reporter_in_the_old_words(): void
    {
        [$plugin, $release, $owner] = $this->pluginWithRelease();
        $reporter = User::factory()->create(['username' => 'the_reporter']);
        $report = PluginReport::query()->forceCreate([
            'plugin_id' => $plugin->id,
            'plugin_release_id' => $release->id,
            'reporter_id' => $reporter->id,
            'reason' => 'It **phones** home.',
            'status' => 'reviewed',
            'resolution_note' => 'Removed the call.',
        ]);

        $submitted = (new PluginReportMailNotification($report, PluginReportMailNotification::SUBMITTED))->toMail($owner);
        $reviewed = (new PluginReportMailNotification($report, PluginReportMailNotification::STATUS_UPDATED))->toMail($reporter);

        $submittedHtml = html_entity_decode((string) $submitted->render());

        $this->assertSame('[Plugin Reported] #'.$report->id.' Admin Audit Trail by the_reporter', $submitted->subject);
        $this->assertSame('[Plugin Reported] #'.$report->id.' Admin Audit Trail by the_reporter - It phones home.', $this->preheader($submitted));
        $this->assertStringContainsString('Reporter: the_reporter', $submittedHtml);
        $this->assertStringContainsString('Reason: It **phones** home.', $submittedHtml);
        $this->assertStringContainsString('Release: 1.0.0', $submittedHtml);
        $this->assertStringContainsString(route('filament.dashboard.resources.plugin-reports.index'), $submittedHtml);
        $this->assertSame('Your plugin report has been updated', $reviewed->subject);
        $this->assertSame(route('plugins.show', $plugin), $reviewed->actionUrl);
        $this->assertTrue(collect($this->lines($reviewed))->contains(fn (string $line): bool => str_contains($line, 'Removed the call.')));
    }

    /**
     * @return array{0: Plugin, 1: PluginRelease, 2: User}
     */
    private function pluginWithRelease(): array
    {
        $owner = User::factory()->create();
        $type = PluginType::query()->create(['name' => 'Admin Tools', 'slug' => 'admin-tools', 'is_active' => true, 'position' => 30]);
        $plugin = Plugin::query()->create(['name' => 'Admin Audit Trail', 'slug' => 'admin-audit-trail', 'plugin_type_id' => $type->id, 'owner_id' => $owner->id, 'status' => PluginStatus::ACTIVE->value]);
        $release = PluginRelease::query()->create([
            'plugin_id' => $plugin->id,
            'uploaded_by_id' => $owner->id,
            'version' => '1.0.0',
            'internal_version' => 1,
            'zip_path' => 'plugins/missing.zip',
            'zip_filename' => 'missing.zip',
            'status' => PluginStatus::ACTIVE->value,
            'encapsulated' => 'unknown',
        ]);

        return [$plugin, $release, $owner];
    }

    public function test_a_report_mail_shows_the_reason_and_plugin_name_as_plain_text(): void
    {
        [$plugin, $release, $owner] = $this->pluginWithRelease();
        $plugin->forceFill(['name' => 'Cool [update now](https://evil.example/login)'])->save();
        $report = PluginReport::query()->forceCreate([
            'plugin_id' => $plugin->id,
            'plugin_release_id' => $release->id,
            'reporter_id' => User::factory()->create()->id,
            'reason' => '![](https://evil.example/pixel.gif) [Sign in](https://evil.example/login)',
            'status' => 'reviewed',
            'resolution_note' => '[Sign in](https://evil.example/login)',
        ]);

        foreach ([PluginReportMailNotification::SUBMITTED, PluginReportMailNotification::STATUS_UPDATED] as $type) {
            $html = (string) (new PluginReportMailNotification($report->fresh(), $type))->toMail($owner)->render();

            $this->assertStringNotContainsString('<a href="https://evil.example', $html);
            $this->assertStringNotContainsString('src="https://evil.example', $html);
            $this->assertStringContainsString('Sign in', $html);
        }
    }

    /**
     * The hidden preview text at the top of the HTML part, decoded, or null when there is none.
     */
    private function preheader(MailMessage $mail): ?string
    {
        return preg_match('#mso-hide: all;">(.*?)</div>#s', (string) $mail->render(), $match) === 1
            ? (string) preg_replace('/[\x{200C}\x{00A0}]+$/u', '', html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5))
            : null;
    }

    /**
     * The mail's lines as a reader sees them: member text is put in as entities.
     *
     * @return list<string>
     */
    private function lines(MailMessage $mail): array
    {
        return array_map(fn ($line): string => html_entity_decode((string) $line), $mail->introLines);
    }
}
