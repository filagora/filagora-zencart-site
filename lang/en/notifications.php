<?php

return [
    'mail' => [
        'thanks' => 'Thanks,',
    ],
    'bell' => [
        'label' => 'Notifications',
        'open' => 'Open notifications',
        'empty' => 'No notifications yet.',
        'mark_all_read' => 'Mark all read',
        'all_read' => 'All notifications marked as read.',
        'view_all' => 'View all notifications',
        'unread_badge_label' => ':count unread notifications',
        'clear_read' => 'Clear read',
        'cleared_read' => 'Read notifications cleared.',
        'clear_all' => 'Clear all',
        'clear_all_confirm' => 'Delete all of your notifications? This cannot be undone.',
        'cleared_all' => 'All notifications cleared.',
        'remove' => 'Remove',
        'removed' => 'Notification removed.',
        'filter_all' => 'All',
        'filter_unread' => 'Unread',
        'empty_unread' => 'No unread notifications.',
        'unavailable' => 'That conversation is no longer available to you.',
    ],
    'plugin' => [
        'subjects' => [
            'submitted' => 'Plugin submission received: :plugin',
            'release_submitted' => 'Plugin release submission received: :plugin v:version',
            'approved' => 'Plugin approved: :plugin',
            'rejected' => 'Plugin submission rejected: :plugin',
            'updated' => 'Plugin updated: :plugin v:version',
            'release_approved' => 'Plugin release approved: :plugin v:version',
            'release_rejected' => 'Plugin release rejected: :plugin v:version',
            'auto_publish_granted' => 'Plugin auto-publish access enabled',
            'submitted_support' => '[Plugin:New] :plugin by :user',
            'release_submitted_support' => '[Plugin release] :plugin v:version by :user',
        ],
        'preheaders' => [
            'submitted_support' => ':user submitted new plugin: :plugin',
            'release_submitted_support' => ':user submitted new release: :plugin v:version',
        ],
        'email' => [
            'scan' => [
                'label' => 'Security scan:',
                'queued' => 'An automated scan is running. You will only hear back if it finds something that needs your attention.',
                'queued_support' => 'An automated scan is running. It will notify this address if it flags anything, and quarantine the release automatically on a critical finding.',
            ],
            'scan_completed' => [
                'subject' => 'Scan complete: :plugin v:version',
                'title' => 'Submission processed',
                'intro' => 'Your submission of :plugin v:version has been received and its automated security scan has finished.',
                'outcome_clear' => 'Scan result: no issues found.',
                'outcome_flagged' => 'Scan result: :count item(s) flagged (highest severity: :severity). A moderator will take a look — no action is needed from you yet.',
                'outcome_quarantined' => 'Scan result: a :severity finding means the release has been temporarily withheld from public view pending moderator review. A moderator will contact you if it is a real problem, otherwise it will be cleared.',
                'outcome_failed' => 'The automated scan could not complete. A moderator will review the release manually.',
                'status_live' => 'Status: live in the plugin library.',
                'status_pending' => 'Status: pending moderation review.',
                'status_held' => 'Status: withheld from public view.',
                'action' => 'View Plugin',
            ],
            'submitted' => [
                'title' => 'Submission Received',
                'intro' => 'Your plugin submission has been received and is pending moderation review.',
                'intro_auto_published' => 'Your plugin submission has been received and published immediately.',
                'plugin_label' => 'Plugin:',
                'initial_release_label' => 'Initial Release:',
                'action' => 'View Plugin Library',
            ],
            'release_submitted' => [
                'title' => 'Release Submission Received',
                'intro' => 'Your plugin release submission has been received and is pending moderation review.',
                'intro_auto_published' => 'Your plugin release submission has been received and published immediately.',
                'plugin_label' => 'Plugin:',
                'release_label' => 'Release:',
                'action' => 'View Plugin',
            ],
            'approved' => [
                'title' => 'Plugin Submission Approved',
                'intro' => 'Your plugin submission has been approved.',
                'plugin_label' => 'Plugin:',
                'id_label' => 'Plugin ID:',
                'action' => 'View Plugin',
            ],
            'rejected' => [
                'title' => 'Plugin Submission Rejected',
                'intro' => 'Your plugin submission was reviewed and rejected.',
                'plugin_label' => 'Plugin:',
                'moderator_note_label' => 'Moderator Note:',
                'action' => 'View Plugin Library',
            ],
            'updated' => [
                'title' => 'Plugin Update',
                'intro' => 'A new release of **:plugin** is now available.',
                'version_label' => 'Version:',
                'action' => 'View Plugin',
                'manage_subscriptions' => 'Manage Subscriptions',
                'subscription_reason' => 'You are receiving this because you subscribed to this plugin.',
                'manage_preferences' => 'Manage email preferences: :url',
                'unsubscribe' => 'Unsubscribe from plugin update emails: :url',
            ],
            'release_approved' => [
                'title' => 'Plugin Release Approved',
                'intro' => 'Your plugin release submission has been approved.',
                'plugin_label' => 'Plugin:',
                'plugin_id_label' => 'Plugin ID:',
                'release_label' => 'Release:',
                'release_id_label' => 'Release ID:',
                'action' => 'View Plugin',
            ],
            'release_rejected' => [
                'title' => 'Plugin Release Rejected',
                'intro' => 'Your plugin release submission was reviewed and rejected.',
                'plugin_label' => 'Plugin:',
                'release_label' => 'Release:',
                'moderator_note_label' => 'Moderator Note:',
                'action' => 'View Plugin',
            ],
            'auto_publish_granted' => [
                'title' => 'Auto-Publish Access Enabled',
                'intro' => 'Your account can now publish plugin submissions and new releases immediately without entering the moderation queue.',
                'detail' => 'Future plugin uploads and release submissions you author will go live right away.',
                'action' => 'Open Plugin Library',
            ],
            'submitted_support' => [
                'title' => 'Plugin Moderation Alert',
                'title_auto_published' => 'Plugin Auto-Published',
                'intro' => 'A new plugin was submitted and is pending moderation review.',
                'intro_auto_published' => 'A new plugin was submitted and published immediately (submitter has auto-publish access). No action is needed unless the security scan flags something.',
                'plugin_label' => 'Plugin:',
                'initial_release_label' => 'Initial Release:',
                'submitted_by_label' => 'Submitted By:',
                'action' => 'Open Plugin Moderation Queue',
            ],
            'release_submitted_support' => [
                'title' => 'Plugin Moderation Alert',
                'title_auto_published' => 'Plugin Release Auto-Published',
                'intro' => 'A new plugin release was submitted and is pending moderation review.',
                'intro_auto_published' => 'A new plugin release was submitted and published immediately (submitter has auto-publish access). No action is needed unless the security scan flags something.',
                'plugin_label' => 'Plugin:',
                'release_label' => 'Release:',
                'submitted_by_label' => 'Submitted By:',
                'action' => 'Open Plugin',
            ],
        ],
    ],
    'entitlement' => [
        'subjects' => [
            'submitted_user' => 'Entitlement request submitted',
            'submitted_staff' => 'New entitlement request submitted',
            'status_updated' => 'Entitlement request status updated',
        ],
        'email' => [
            'submitted_user' => [
                'intro' => 'Your entitlement request has been submitted for review.',
                'request_id' => 'Request ID: #:id',
                'entitlement' => 'Entitlement: :entitlement',
                'action' => 'View Entitlement Requests',
            ],
            'submitted_staff' => [
                'intro' => 'A new entitlement request has been submitted.',
                'request_id' => 'Request ID: #:id',
                'entitlement' => 'Entitlement: :entitlement',
                'user' => 'User: :user',
                'action' => 'Review Request',
            ],
            'status_updated' => [
                'intro' => 'Your entitlement request status has changed.',
                'request_id' => 'Request ID: #:id',
                'entitlement' => 'Entitlement: :entitlement',
                'from' => 'From: :status',
                'to' => 'To: :status',
                'staff_note' => 'Staff note: :note',
                'grant_expires' => 'Grant expires: :date',
                'action' => 'View Entitlement Requests',
            ],
        ],
    ],
    'privacy' => [
        'subjects' => [
            'submitted_user' => 'We received your privacy request',
            'submitted_staff' => 'New privacy request submitted',
            'status_updated' => 'Privacy request status updated',
            'staff_reply' => 'Reply to your privacy request',
        ],
        'email' => [
            'submitted_user' => [
                'intro' => 'Your privacy request has been received and queued for review.',
                'request_id' => 'Request ID: #:id',
                'type' => 'Type: :type',
                'action' => 'View Request Status',
            ],
            'submitted_staff' => [
                'intro' => 'A new privacy request has been submitted.',
                'request_id' => 'Request ID: #:id',
                'type' => 'Type: :type',
                'user' => 'User: :user',
                'action' => 'Review Request',
            ],
            'status_updated' => [
                'intro' => 'Your privacy request status has changed.',
                'request_id' => 'Request ID: #:id',
                'type' => 'Type: :type',
                'from' => 'From: :status',
                'to' => 'To: :status',
                'download_action' => 'Download Your Data Export',
                'download_expires' => 'This download link expires in :minutes minutes.',
                'history_hint' => 'You can also review request history in your profile privacy tab.',
                'action' => 'View Profile Privacy Tab',
            ],
            'staff_reply' => [
                'intro' => 'You have a reply to your privacy request.',
                'request_id' => 'Request ID: #:id',
                'type' => 'Type: :type',
                'message' => ':message',
                'action' => 'View Profile Privacy Tab',
            ],
        ],
    ],
    'mention' => [
        'push' => [
            'title' => ':author mentioned you',
        ],
    ],
    'plugin_updated' => [
        'title' => ':plugin :version is out',
    ],
    'plugin_release_rejected' => [
        'title' => ':plugin :version was not accepted',
    ],
    'plugin_release_approved' => [
        'title' => ':plugin :version was approved',
    ],
    'plugin_approved' => [
        'title' => ':plugin was approved',
    ],
    'plugin_rejected' => [
        'title' => ':plugin was not accepted',
    ],
    'plugin_report_reviewed' => [
        'title' => 'Your report on :plugin was reviewed',
        'unknown_plugin' => 'a plugin',
    ],
    'staff' => [
        'plugin_submission' => [
            'title' => ':plugin :version needs moderation',
            'body' => 'Submitted by :submitter',
        ],
        'plugin_report' => [
            'title' => 'A report was made about :plugin',
        ],
        'plugin_security' => [
            'title' => 'Security finding in :plugin :version',
            'body' => 'Severity: :severity',
            'incomplete_title' => 'Security scan did not finish for :plugin :version',
            'incomplete_body' => 'The upload has not been fully checked.',
        ],
        'privacy_request' => [
            'title' => 'A new privacy request',
        ],
        'post_report' => [
            'title' => 'A forum post was reported',
        ],
        'entitlement_request' => [
            'title' => 'A new access request',
        ],
    ],
    'entitlement_request_updated' => [
        'title' => 'Your access request was updated',
    ],
    'private_message' => [
        'push' => [
            'title' => 'New message from :sender',
        ],
    ],
    'post_moderated' => [
        'push' => [
            'title' => [
                'removed' => 'A moderator removed your post',
                'rejected' => 'A moderator rejected your post',
                'moved' => 'A moderator moved your post',
                'default' => 'A moderator acted on your post',
                'thread_deleted' => 'A moderator deleted your thread',
            ],
            'body_fallback' => 'Open the thread for details.',
            'no_reason' => 'No reason was given.',
        ],
    ],
    'forum_thread_created' => [
        'subject' => 'New thread in :forum: :thread',
        'title' => 'New Thread',
        'intro' => ':author started a new thread in :forum.',
        'thread_label' => 'Thread:',
        'fallback_excerpt' => 'A new thread was posted.',
        'action' => 'View Thread',
        'manage_subscriptions' => 'Manage Subscriptions',
        'subscription_reason' => 'You are receiving this because you subscribed to :forum.',
        'unsubscribe' => 'Unsubscribe from new thread emails: :url',
    ],
    'bug_report' => [
        'subject' => 'Bug report update: :thread',
        'email' => [
            'title' => 'Bug Report Update',
            'intro' => 'A bug report on a thread you subscribed to has changed.',
            'thread_label' => 'Thread:',
            'status_label' => 'Status:',
            'action' => 'View Bug Report',
        ],
    ],
    'thread' => [
        'subjects' => [
            'updated' => 'Thread updated: :thread',
            'digest' => ':prefix thread subscription digest',
        ],
        'email' => [
            'updated' => [
                'title' => 'Thread Update',
                'intro' => ':author posted a new reply in a thread you subscribed to.',
                'thread_label' => 'Thread:',
                'fallback_excerpt' => 'A new reply was posted.',
                'action' => 'View Reply',
                'manage_subscriptions' => 'Manage Subscriptions',
                'subscription_reason' => 'You are receiving this because you subscribed to this thread.',
                'manage_preferences' => 'Manage email preferences: :url',
                'unsubscribe' => 'Unsubscribe from instant thread update emails: :url',
            ],
            'digest' => [
                'title' => ':prefix Digest',
                'intro' => 'Here are new replies from threads you subscribe to.',
                'empty' => 'No new reply links were available for this digest.',
                'has_more' => 'Additional updates are available when you visit your subscribed threads.',
                'action' => 'Notification Settings',
                'unsubscribe' => 'Unsubscribe from thread digest emails: :url',
            ],
        ],
        'frequency' => [
            'daily' => 'Daily',
            'weekly' => 'Weekly',
        ],
    ],
    'post_report' => [
        'subjects' => [
            'submitted' => 'New post report submitted',
        ],
        'email' => [
            'submitted' => [
                'intro' => 'A new post report has been submitted.',
                'report_id' => 'Report ID: #:id',
                'thread_id' => 'Thread ID: #:id',
                'post_id' => 'Post ID: #:id',
                'reporter' => 'Reporter: :reporter',
                'reason' => 'Reason: :reason',
                'action' => 'Review Report',
            ],
        ],
    ],
    'plugin_report' => [
        'subjects' => [
            'submitted' => '[Plugin Reported] #:id :plugin by :user',
            'status_updated' => 'Your plugin report has been updated',
        ],
        'email' => [
            'submitted' => [
                'intro' => 'A new plugin report has been submitted.',
                'report_id' => 'Report ID: #:id',
                'plugin_name' => 'Plugin: :plugin',
                'release_version' => 'Release: :version',
                'reporter' => 'Reporter: :reporter',
                'reason' => 'Reason: :reason',
                'action' => 'Review Report',
            ],
            'status_updated' => [
                'intro' => 'The status of your plugin report has changed.',
                'report_id' => 'Report ID: #:id',
                'new_status' => 'New status: :status',
                'moderator_note' => 'Moderator note: :note',
                'action' => 'View Plugin',
            ],
        ],
    ],
    'privacy_prune' => [
        'subjects' => [
            'failed' => 'privacy:prune failed',
        ],
        'email' => [
            'failed' => [
                'intro' => 'Scheduled privacy retention prune command failed.',
                'environment' => 'Environment: :environment',
                'app_url' => 'App URL: :url',
                'action' => 'Action: Review scheduler logs and rerun `php artisan privacy:prune --dry-run`.',
            ],
        ],
    ],
    'backup' => [
        'subjects' => [
            'failed' => 'backup:run failed',
        ],
        'email' => [
            'failed' => [
                'intro' => 'Scheduled database backup command failed.',
                'environment' => 'Environment: :environment',
                'app_url' => 'App URL: :url',
                'action' => 'Action: Review scheduler logs and rerun `php artisan backup:run --only-db`.',
            ],
        ],
    ],
    'search_health_check' => [
        'subjects' => [
            'failed' => 'search:check-health failed',
        ],
        'email' => [
            'failed' => [
                'intro' => 'Scheduled search index health check found a problem — a Meilisearch index may be missing documents or has recent failed indexing tasks.',
                'environment' => 'Environment: :environment',
                'app_url' => 'App URL: :url',
                'action' => 'Action: Review scheduler logs for details, then rerun `php artisan search:check-health` and `php artisan search:reindex --sync-settings` once resolved.',
            ],
        ],
    ],
    'account' => [
        'email_changed' => [
            'subject' => 'The email address on your :site account was changed',
            'intro' => 'The email address on your :site account has just been changed, so this address no longer belongs to it.',
            'warning' => 'If you made this change, there is nothing to do. If you did not, contact the site staff straight away.',
            'action' => 'Go to the site',
        ],
    ],
];
