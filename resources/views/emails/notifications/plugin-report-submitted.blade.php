<x-mail::message :preheader="$preheader">
{{ __('notifications.plugin_report.email.submitted.intro') }}

{{ \Filagora\Core\Support\MailText::plain(__('notifications.plugin_report.email.submitted.report_id', ['id' => $reportId])) }}

{{ \Filagora\Core\Support\MailText::plain(__('notifications.plugin_report.email.submitted.plugin_name', ['plugin' => $pluginName])) }}

@if ($releaseVersion !== null)
{{ \Filagora\Core\Support\MailText::plain(__('notifications.plugin_report.email.submitted.release_version', ['version' => $releaseVersion])) }}

@endif
{{ \Filagora\Core\Support\MailText::plain(__('notifications.plugin_report.email.submitted.reporter', ['reporter' => $reporter])) }}

{{ \Filagora\Core\Support\MailText::plain(__('notifications.plugin_report.email.submitted.reason', ['reason' => $reason])) }}

<x-mail::button :url="$actionUrl">
{{ __('notifications.plugin_report.email.submitted.action') }}
</x-mail::button>

{{ __('notifications.mail.thanks') }}<br>
{{ config('app.name') }}
</x-mail::message>
