# ActivitySmith PHP SDK

[Documentation](https://activitysmith.com/docs/sdks/php)

## Installation

Install the ActivitySmith PHP SDK with Composer:

```bash
composer require activitysmith/activitysmith
```

Building with Laravel? Use the [Laravel SDK](https://activitysmith.com/docs/sdks/laravel), which adds notification channels and works with Laravel's test fakes.

## Quickstart

1. [Create an API key](https://activitysmith.com/app/keys)
2. Set `ACTIVITYSMITH_API_KEY` or pass it directly to `ActivitySmith`.

```php
<?php

declare(strict_types=1);

use ActivitySmith\ActivitySmith;
use ActivitySmith\LiveActivities;
use ActivitySmith\LiveActivityAction;
use ActivitySmith\LiveActivityAlertBadge;
use ActivitySmith\LiveActivityAlertIcon;
use ActivitySmith\LiveActivityContentState;
use ActivitySmith\LiveActivityMetric;
use ActivitySmith\PushAction;

$activitysmith = new ActivitySmith($_ENV['ACTIVITYSMITH_API_KEY']);
```

## Push Notifications

### Send a Push Notification

Send an immediate notification for a completed task or event.

![Push Notification example for a new subscription event](https://cdn.activitysmith.com/features/new-subscription-push-notification.png)

```php
$activitysmith->notifications->send(
    title: 'New subscription 💸',
    message: 'Customer upgraded to Pro plan',
);
```

### Custom Push Notification Icons

![Push Notifications with custom icons](https://cdn.activitysmith.com/features/push-notifications-with-custom-icons.png)

Set `icon` to a publicly accessible HTTPS image URL to show a logo or avatar alongside a smaller ActivitySmith app icon. Host the image anywhere, such as on your own website or CDN. With a custom icon, iOS may omit the subtitle from the notification.

```php
$activitysmith->notifications->send(
    title: 'MRR just crossed $10,000 🎉',
    message: 'Up 18% this month from 31 new subscriptions.',
    icon: 'https://example.com/icons/stripe.png',
);
```

### Rich Push Notifications with Media

![Rich Push Notification with image](https://cdn.activitysmith.com/features/rich-push-notification-with-image.png)

```php
$activitysmith->notifications->send(
    title: 'Homepage ready',
    message: 'Your agent finished the redesign.',
    media: 'https://cdn.example.com/output/homepage-v2.png',
);
```

Attach images, videos, or audio to your Push Notifications. Press and hold the notification to preview the media.

![Rich Push Notification with audio](https://cdn.activitysmith.com/features/rich-push-notification-with-audio.png)

What will work:

- direct image URL: `.jpg`, `.png`, `.gif`, etc.
- direct audio file URL: `.mp3`, `.m4a`, etc.
- direct video file URL: `.mp4`, `.mov`, etc.
- URL that responds with a proper media `Content-Type`, even if the path has no extension

`media` cannot be combined with `actions`.

### Push Notifications with Redirection

Open a web page, run an iOS Shortcut, or open an app when someone taps the notification. `redirection` supports:

- **HTTP/HTTPS:** Web pages, e.g. `https://example.com`
- **Shortcuts:** Run Jarvis with `shortcuts://run-shortcut?name=Jarvis` <!-- full-width -->
- **App deep links:** Installed apps or specific content within them
  - **Spotify:** A track, e.g. `spotify:track:6rqhFgbbKwnb9MLmUQDhG6`
  - **Termius:** `termius://` to open the app
  - **Claude:** `claude://code` to open the Code tab
  - **ChatGPT:** `chatgpt://` to open the app <!-- Verify ChatGPT URL scheme on iOS before publishing -->

```php
$activitysmith->notifications->send(
    title: 'Homepage ready',
    message: 'Your agent finished the redesign.',
    redirection: 'https://github.com/acme/web/pull/482',
);
```

### Actionable Push Notifications

![Actionable Push Notification with redirection and actions](https://cdn.activitysmith.com/features/actionable-push-notifications-2.png)

`open_url` actions open a web page, run an iOS Shortcut, or open an app when someone taps the button. Supported links:

- **HTTP/HTTPS:** Web pages, e.g. `https://example.com`
- **Shortcuts:** Run Jarvis with `shortcuts://run-shortcut?name=Jarvis` <!-- full-width -->
- **App deep links:** Installed apps or specific content within them
  - **Spotify:** A track, e.g. `spotify:track:6rqhFgbbKwnb9MLmUQDhG6`
  - **Termius:** `termius://` to open the app
  - **Claude:** `claude://code` to open the Code tab
  - **ChatGPT:** `chatgpt://` to open the app <!-- Verify ChatGPT URL scheme on iOS before publishing -->

Webhooks are executed by the ActivitySmith backend and must use HTTPS.

```php
$activitysmith->notifications->send(
    title: 'New subscription 💸',
    message: 'Customer upgraded to Pro plan',
    actions: [
        PushAction::make(
            title: 'Open CRM',
            type: 'open_url',
            url: 'https://crm.example.com/customers/cus_9f3a1d',
        ),
        PushAction::make(
            title: 'Chat with Jarvis',
            type: 'open_url',
            url: 'shortcuts://run-shortcut?name=Jarvis',
        ),
        PushAction::make(
            title: 'Start Onboarding Workflow',
            type: 'webhook',
            url: 'https://hooks.example.com/activitysmith/onboarding/start',
            method: 'POST',
            body: [
                'customer_id' => 'cus_9f3a1d',
                'plan' => 'pro',
            ],
        ),
    ],
);
```

### Interruption Levels

![Time Sensitive Push Notification](https://cdn.activitysmith.com/features/time-sensitive-push-notifications.png)

Use `interruptionLevel` to choose how urgently iOS presents a Push Notification. Omit it for normal delivery. Explicit `active` has the same behavior as the default.

| Value | Behavior |
| --- | --- |
| `passive` | Appears quietly in the notification list, without sound or waking the screen. |
| `active` | Normal delivery, subject to the device's notification settings and Focus. This is the default. |
| `time-sensitive` | Can bypass Scheduled Summary and Focus when the user allows Time Sensitive Notifications for ActivitySmith. |

See Apple's [interruption levels](https://developer.apple.com/documentation/usernotifications/unnotificationinterruptionlevel) for the system behavior.

The SDK also exports these values as `PushInterruptionLevel::PASSIVE`, `PushInterruptionLevel::ACTIVE`, and `PushInterruptionLevel::TIME_SENSITIVE`.

#### Passive

```php
$activitysmith->notifications->send(
    title: 'Daily summary',
    message: 'All scheduled jobs completed successfully.',
    interruptionLevel: 'passive',
);
```

#### Active (default)

```php
$activitysmith->notifications->send(
    title: 'Deployment complete',
    message: 'Your latest changes are live.',
    interruptionLevel: 'active',
);
```

Removing the interruption level from this example produces the same delivery behavior.

#### Time Sensitive

```php
$activitysmith->notifications->send(
    title: '🚨 checkout-api is down',
    message: '500 errors on 62% of requests. Customers can\'t complete payments.',
    interruptionLevel: 'time-sensitive',
);
```

### Push Notification Sounds

Use `sound` to choose the sound a Push Notification plays. Omit it to play the Push Notifications sound picked in the ActivitySmith app under Settings > Sounds.

| Value | Behavior |
| --- | --- |
| `default` | Plays the sound picked on the device. This is the same as omitting `sound`. |
| `none` | Plays no sound. |
| A sound name | Plays one of the sounds bundled with the app: `arrive`, `bell`, `bells`, `bitflip`, `bloom`, `callout`, `chime`, `coin`, `corrupt`, `crest`, `cue`, `ding`, `drop`, `ember`, `emblem`, `flourish`, `glimmer`, `glint`, `glitch`, `lantern`, `nightfall`, `nudge`, `pixel`, `pop`, `signal`, `streak`, `tally`, `wand`, `whoosh`, or `zip`. |

Passive Push Notifications play no sound.

```php
$activitysmith->notifications->send(
    title: '💸 New sale',
    message: 'Pro plan, $29/month',
    sound: 'coin',
);
```

### Replace a Push Notification

Every send returns a `notification_id`. Pass it to `replace` to update a Push Notification you already sent, for example when an incident you alerted on is resolved. The replacement takes the old notification's place on the Lock Screen and in history instead of stacking a second one. It arrives silently, without sound or waking the screen, and goes to the same recipients as the original.

Omit `metadata` or `tags` to keep their stored values.

```php
$sent = $activitysmith->notifications->send(
    title: '🚨 checkout-api is down',
    message: '500 errors on 62% of requests.',
);

$activitysmith->notifications->replace(
    $sent->getNotificationId(),
    title: '✅ checkout-api recovered',
    message: 'Error rate is back to normal. Incident resolved.',
);
```

### Dismiss a Push Notification

Pass the `notification_id` to `dismiss` when a Push Notification no longer needs attention, for example after you answered an agent's question somewhere else.

Dismissing clears it from the Lock Screen and Notification Center on every device it was sent to. History keeps it.

Devices clear the notification in the background, so it can take a moment.

```php
$sent = $activitysmith->notifications->send(
    title: '🙋 Agent needs your input',
    message: 'Approve the database migration?',
);

$activitysmith->notifications->dismiss($sent->getNotificationId());
```

## Live Activities

Choose the Live Activity type that matches what you want to show:

![Value Live Activity showing revenue with a growth badge](https://cdn.activitysmith.com/features/value-live-activity.png)

**Value**: Show a single value on your Lock Screen, such as revenue, a queue count, or a temperature.

![Stats Live Activity with six labeled sales metrics](https://cdn.activitysmith.com/features/stats-live-activity.png)

**Stats**: Show up to 8 labeled values on your Lock Screen, from revenue and orders to uptime and conversion.

![Alert Live Activity showing a customer reactivation update](https://cdn.activitysmith.com/features/alert-live-activity.png)

**Alert**: Show status updates with a clear message, badge, and icon. When you add an action button, `color` controls the button tint.

![Metrics Live Activity with CPU and memory values](https://cdn.activitysmith.com/features/metrics-live-activity-start.png)

**Metrics**: Track two related values with segmented bars, such as CPU and memory.

![Segmented Progress Live Activity showing a workflow step](https://cdn.activitysmith.com/features/update-live-activity.png)

**Segmented Progress**: Show progress through a known set of steps, like build, test, deploy, and verify.

![Progress Live Activity showing percentage completion](https://cdn.activitysmith.com/features/progress-live-activity.png)

**Progress**: Show percentage progress for jobs that move continuously toward completion.

![Timer Live Activity showing a benchmark run countdown](https://cdn.activitysmith.com/features/timer-live-activity.png)

**Timer**: Count down from a duration, or count up from 00:00 while a job runs.

### Start & Update Live Activity

Use a stable `streamKey` to identify the metric, job, deployment, or system you want to keep visible. The first `stream(...)` call starts the Live Activity. Later calls with the same `streamKey` update it.

> [!WARNING]
> iOS limits how often a Live Activity can update. Short bursts that end, like deployment steps, are fine. If one Live Activity keeps updating more often than every couple of minutes, iOS throttles it until the budget refills, roughly an hour, even though the API still returns `200`. [Learn more](https://activitysmith.com/docs/live-activity-stream#update-frequency-and-ios-limits)

#### Value

![Value Live Activity stream example](https://cdn.activitysmith.com/features/value-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'revenue-today',
    contentState: LiveActivityContentState::make(
        title: 'Revenue',
        type: 'value',
        value: '$1,240',
        color: 'green',
        icon: LiveActivityAlertIcon::make(symbol: 'dollarsign.circle', color: 'green'),
        badge: LiveActivityAlertBadge::make(title: '↑ 18%', color: 'purple'),
    ),
);
```

Send a string or number in `value`. Strings keep their formatting, including currency symbols, units, and decimal places.

#### Stats

![Stats Live Activity stream example](https://cdn.activitysmith.com/features/stats-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'sales-hourly',
    contentState: LiveActivityContentState::make(
        title: 'Sales',
        subtitle: 'last hour',
        type: 'stats',
        metrics: [
            LiveActivityMetric::make(label: 'Revenue', value: '$2430', color: 'blue'),
            LiveActivityMetric::make(label: 'Orders', value: '37', color: 'green'),
            LiveActivityMetric::make(label: 'Conversion', value: '4.8%', color: 'magenta'),
            LiveActivityMetric::make(label: 'Avg Order', value: '$65.68', color: 'yellow'),
            LiveActivityMetric::make(label: 'Refunds', value: '$84', color: 'red'),
            LiveActivityMetric::make(label: 'New Buyers', value: '18', color: 'cyan'),
        ],
    ),
);
```

#### Alert

![Alert Live Activity stream example](https://cdn.activitysmith.com/features/alert-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'customer-ops',
    contentState: LiveActivityContentState::make(
        title: 'Reactivation',
        message: 'Lumen came back after 2 weeks',
        type: 'alert',
        icon: LiveActivityAlertIcon::make(symbol: 'cloud.sun', color: 'yellow'),
        badge: LiveActivityAlertBadge::make(title: 'Customer', color: 'magenta'),
    ),
);
```

#### Metrics

![Metrics Live Activity stream example](https://cdn.activitysmith.com/features/metrics-live-activity-start.png)

```php
$activitysmith->liveActivities->stream(
    'prod-web-1',
    contentState: LiveActivityContentState::make(
        title: 'Server Health',
        subtitle: 'prod-web-1',
        type: 'metrics',
        metrics: [
            LiveActivityMetric::make(label: 'CPU', value: 9, unit: '%'),
            LiveActivityMetric::make(label: 'MEM', value: 45, unit: '%'),
        ],
    ),
);
```

#### Segmented Progress

![Segmented Progress Live Activity stream example](https://cdn.activitysmith.com/features/update-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'nightly-backup',
    contentState: LiveActivityContentState::make(
        title: 'Nightly Backup',
        subtitle: 'upload archive',
        type: 'segmented_progress',
        numberOfSteps: 3,
        currentStep: 2,
    ),
);
```

#### Progress

![Progress Live Activity stream example](https://cdn.activitysmith.com/features/progress-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'search-reindex',
    contentState: LiveActivityContentState::make(
        title: 'Search Reindex',
        subtitle: 'catalog-v2',
        type: 'progress',
        percentage: 42,
    ),
);
```

#### Timer

![Timer Live Activity stream example](https://cdn.activitysmith.com/features/timer-live-activity.png)

```php
$activitysmith->liveActivities->stream(
    'benchmark-run',
    contentState: LiveActivityContentState::make(
        title: 'Benchmark Run',
        subtitle: 'sampling',
        type: 'timer',
        durationSeconds: 300,
        color: 'cyan',
    ),
);
```

For a countdown, send `durationSeconds`. You can update `title`, `subtitle`, `color`, or any other visible field as the work changes. Leave `durationSeconds` out unless you want to change the timer.

To start at 00:00 and count up, set `countsDown` to `false` and leave out `durationSeconds`.

To count down to a set time, send `timerEndAt` instead of `durationSeconds`. If the timer started earlier, also send `timerStartAt`. The progress bar then shows the time already gone.

```php
$activitysmith->liveActivities->stream(
    'nightly-backup',
    contentState: LiveActivityContentState::make(
        title: 'Nightly Backup',
        subtitle: 'uploading archive',
        type: 'timer',
        timerStartAt: '2026-11-19T01:00:00Z',
        timerEndAt: '2026-11-19T02:00:00Z',
    ),
);
```

### End Live Activity

Call `endStream(...)` with the same `streamKey` to dismiss the Live Activity. You can include final values before it is removed. Set `autoDismissSeconds` to dismiss it after a delay in seconds, or `autoDismissMinutes` for minutes. Use `0` for immediate dismissal. Seconds take precedence if both are set.

```php
$activitysmith->liveActivities->endStream(
    'prod-web-1',
    contentState: LiveActivityContentState::make(
        title: 'Server Health',
        subtitle: 'prod-web-1',
        type: 'metrics',
        metrics: [
            LiveActivityMetric::make(label: 'CPU', value: 7, unit: '%'),
            LiveActivityMetric::make(label: 'MEM', value: 38, unit: '%'),
        ],
        autoDismissSeconds: 30,
    ),
);
```

### Icons and Badges

Add more context to Live Activities with icons and badges.

#### Icon

Supported Live Activity types: `value`, `stats`, `alert`, `metrics`, `segmented_progress`, `progress`, and `timer`.

![Metrics Live Activity with an SF Symbol icon on the iPhone Lock Screen](https://cdn.activitysmith.com/features/metrics-live-activity-with-icon.png)

```php
$activitysmith->liveActivities->stream(
    'prod-web-1',
    contentState: LiveActivityContentState::make(
        title: 'Server Health',
        subtitle: 'prod-web-1',
        type: LiveActivities::TYPE_METRICS,
        icon: LiveActivityAlertIcon::make(symbol: 'server.rack', color: 'blue'),
        metrics: [
            LiveActivityMetric::make(label: 'CPU', value: 18, unit: '%'),
            LiveActivityMetric::make(label: 'MEM', value: 42, unit: '%'),
        ],
    ),
);
```

The `icon` symbol value is an Apple SF Symbol name. Browse the catalog with one of these tools:

- [ActivitySmith app](https://apps.apple.com/us/app/activitysmith/id6752254835) - Open Settings -> SF Symbols to browse 45 hand-picked icons ready to use
- [SF Symbols](https://developer.apple.com/sf-symbols/) - Apple's official macOS app
- [Interactful](https://apps.apple.com/app/interactful/id1528095640) - free third-party iOS app listing all SF Symbols under Foundations -> Iconography

#### Badge

Badges are supported by `value`, `alert`, `segmented_progress`, and `progress` Live Activities.

![Progress Live Activity with a badge on the iPhone Lock Screen](https://cdn.activitysmith.com/features/progress-live-activity-with-badge.png)

```php
$activitysmith->liveActivities->stream(
    'nightly-database-backup',
    contentState: LiveActivityContentState::make(
        title: 'Nightly Database Backup',
        subtitle: 'verify restore',
        type: LiveActivities::TYPE_PROGRESS,
        badge: LiveActivityAlertBadge::make(title: 'S3', color: 'cyan'),
        percentage: 62,
    ),
);
```

### Colors

Choose from these colors for the Live Activity accent, including progress bars and action buttons, or apply them to an individual icon or badge:

`lime`, `green`, `cyan`, `blue`, `purple`, `magenta`, `red`, `orange`, `yellow`, `gray`

### Actions

![Metrics Live Activity with action](https://cdn.activitysmith.com/features/metrics-live-activity-action.png)

Live Activities can include an action button.

- `open_url`: Open a web page, run an iOS Shortcut, or open an app
- `webhook`: Trigger a backend GET/POST workflow

#### Open URL action

Open a web page, run an iOS Shortcut, or open an app when someone taps the button. Supported links:

- **HTTP/HTTPS:** Web pages, e.g. `https://example.com`
- **Shortcuts:** Run Jarvis with `shortcuts://run-shortcut?name=Jarvis` <!-- full-width -->
- **App deep links:** Installed apps or specific content within them
  - **Spotify:** A track, e.g. `spotify:track:6rqhFgbbKwnb9MLmUQDhG6`
  - **Termius:** `termius://` to open the app
  - **Claude:** `claude://code` to open the Code tab
  - **ChatGPT:** `chatgpt://` to open the app <!-- Verify ChatGPT URL scheme on iOS before publishing -->

```php
$activitysmith->liveActivities->stream(
    'prod-web-1',
    contentState: LiveActivityContentState::make(
        title: 'Server Health',
        subtitle: 'prod-web-1',
        type: 'metrics',
        metrics: [
            LiveActivityMetric::make(label: 'CPU', value: 76, unit: '%'),
            LiveActivityMetric::make(label: 'MEM', value: 52, unit: '%'),
        ],
    ),
    action: LiveActivityAction::make(
        title: 'Dashboard',
        type: 'open_url',
        url: 'https://status.example.com/servers/prod-web-1',
    ),
);
```

#### Apple Shortcut action

```php
$activitysmith->liveActivities->stream(
    'prod-web-1',
    contentState: LiveActivityContentState::make(
        title: 'Server Health',
        subtitle: 'prod-web-1',
        type: 'metrics',
        metrics: [
            LiveActivityMetric::make(label: 'CPU', value: 76, unit: '%'),
            LiveActivityMetric::make(label: 'MEM', value: 52, unit: '%'),
        ],
    ),
    action: LiveActivityAction::make(
        title: 'Chat with Jarvis',
        type: 'open_url',
        url: 'shortcuts://run-shortcut?name=Jarvis',
    ),
);
```

#### End after the tap

Set `dismiss_after_action` on an `open_url` button to end the Live Activity when someone taps it. The button opens its link, then the Live Activity ends.

```php
$activitysmith->liveActivities->stream(
    'agent-review',
    contentState: LiveActivityContentState::make(
        title: 'Review Ready',
        message: 'Claude finished the checkout refactor.',
        type: 'alert',
        color: 'green',
    ),
    action: LiveActivityAction::make(
        title: 'Open Claude',
        type: 'open_url',
        url: 'claude://code',
        dismissAfterAction: true,
    ),
);
```

#### Webhook action

```php
$activitysmith->liveActivities->stream(
    'search-reindex',
    contentState: LiveActivityContentState::make(
        title: 'Reindexing product search',
        subtitle: 'Shard 7 of 12',
        type: 'segmented_progress',
        numberOfSteps: 12,
        currentStep: 7,
    ),
    action: LiveActivityAction::make(
        title: 'Pause Reindex',
        type: 'webhook',
        url: 'https://ops.example.com/hooks/search/reindex/pause',
        method: 'POST',
        body: [
            'job_id' => 'reindex-2026-03-19',
            'requested_by' => 'activitysmith-php',
        ],
    ),
);
```

#### Secondary action

![Alert Live Activity with primary and secondary action buttons](https://cdn.activitysmith.com/features/live-activity-secondary-action.png)

Use `secondary_action` when you want a second button beside the primary `action`.

The secondary action button is supported for `value`, `alert`, `segmented_progress`, and `progress` Live Activities. Both buttons use the same `open_url`, `webhook`, and Apple Shortcut payload shapes.

```php
$activitysmith->liveActivities->stream(
    'agent-approval',
    contentState: LiveActivityContentState::make(
        title: 'Approval Needed',
        message: 'Should I send the follow-up email to Brightlane?',
        type: 'alert',
        color: 'green',
        icon: LiveActivityAlertIcon::make(symbol: 'sparkles', color: 'green'),
        badge: LiveActivityAlertBadge::make(title: 'Agent', color: 'green'),
    ),
    action: LiveActivityAction::make(
        title: 'Send',
        type: 'webhook',
        url: 'https://agent.example.com/live-activity/approve',
        method: 'POST',
        body: [
            'approval_id' => 'approval_01JY3J7Q9S0P8M1V5PZK7DR4M2',
            'decision' => 'send',
        ],
    ),
    secondaryAction: LiveActivityAction::make(
        title: 'Deny',
        type: 'webhook',
        url: 'https://agent.example.com/live-activity/deny',
        method: 'POST',
        body: [
            'approval_id' => 'approval_01JY3J7Q9S0P8M1V5PZK7DR4M2',
            'decision' => 'deny',
        ],
    ),
);
```

### Live Activity Sounds

Starting a Live Activity plays the Live Activities sound picked in the ActivitySmith app. Updates and ends are silent. Set `sound` on a start, update, or end to choose its sound, with the same values as [Push Notification Sounds](#push-notification-sounds). A sound on an update or end plays only while the screen is on. Use it for moments that need attention, such as a failed step.

```php
$activitysmith->liveActivities->stream(
    'deploy-api',
    contentState: LiveActivityContentState::make(
        title: 'Deploying API',
        subtitle: 'Step 3 failed',
        type: 'segmented_progress',
        numberOfSteps: 4,
        currentStep: 3,
        color: 'red',
    ),
    sound: 'glitch',
);
```

### Live Activity Priority

When several Live Activities run at once, iOS shows one in the Dynamic Island and lists the rest on the Lock Screen. Set `relevanceScore` on a start, update, or stream to choose the order. Send a number from 0 to 100. Higher numbers show first. Leave it out, and iOS picks the order. The score changes only the order. Every Live Activity is still delivered. A stream keeps its score until you send a new one.

```php
$activitysmith->liveActivities->stream(
    'deploy-api',
    contentState: LiveActivityContentState::make(
        title: 'Deploying API',
        subtitle: 'Step 2 of 4',
        type: 'segmented_progress',
        numberOfSteps: 4,
        currentStep: 2,
    ),
    relevanceScore: 90,
);
```

## Lock Screen Widgets

![Lock screen widgets](https://cdn.activitysmith.com/features/lock-screen-widgets.png)

ActivitySmith lets you display any value on your Lock Screen with widgets - SaaS metrics, revenue, signups, uptime, habits, or anything else you want to track. Send a value to a metric key, add a widget to your Lock Screen, and it fetches the latest value automatically.

Use the metric key to update its value. The first value creates the metric.

```php
$activitysmith->metrics->update('deploy.success_rate', 99.9);
```

String metric values work too.

```php
$activitysmith->metrics->update('prod.status', 'healthy');
```

### Create a metric

Use `create` to set the label and how widgets show the value, such as currency, percent, or a unit. Omitted fields keep their current values, so you can call it every time your app starts.

```php
$activitysmith->metrics->create(
    'mrr',
    label: 'MRR',
    format: 'currency',
    currencyCode: 'USD',
);

$activitysmith->metrics->update('mrr', 12450);
```

You can also create and edit metrics in the [web app](https://activitysmith.com/app/widgets).

![Create widget metric](https://cdn.activitysmith.com/features/create-widget-metric.png)

## App Icon Badge

![ActivitySmith app icon with an App Icon Badge](https://cdn.activitysmith.com/features/badge-count.png)

Show the number you care about on your ActivitySmith app icon. Track MRR, a customer count, a stock price, or any other value you want to keep in view.

App Icon Badge requires Push Notifications enabled. On your iPhone, open Settings > ActivitySmith > Notifications and turn on Allow Notifications.

### Set or update the badge value

```php
$activitysmith->badgeCount(8333);
```

### Clear the badge

Pass `0` to clear the badge.

```php
$activitysmith->badgeCount(0);
```

## Metadata

Metadata adds extra information to Push Notification and Live Activity details in ActivitySmith. It does not appear in the notification or Live Activity on your device.

```php
$activitysmith->notifications->send(
    title: 'New subscription 💸',
    message: 'Customer upgraded to Pro plan',
    metadata: [
        'customer_id' => '382',
        'plan' => 'Pro',
        'amount' => 29,
        'trial' => false,
    ],
);

$activitysmith->liveActivities->stream(
    'customer-import',
    title: 'Customer Import',
    type: 'progress',
    percentage: 60,
    metadata: [
        'job_id' => 'import-382',
        'records' => 1200,
    ],
);
```

Values can be strings, numbers, or booleans. Metadata supports up to 50 entries and 16 KB of JSON, with keys up to 100 characters and strings up to 4,000 characters. Nested objects, arrays, and null values are not supported.

## Tags

Use `tags` to organize and filter your Push Notification and Live Activity history. Tags are created automatically when you first use them.

```php
$activitysmith->notifications->send([
    'title' => 'New subscription 💸',
    'message' => 'Customer upgraded to Pro plan',
    'tags' => ['user:382', 'billing'],
]);
```

On Live Activity stream updates and legacy `update` or `end` calls, omit `tags` to keep existing Tags, supply a list to replace them, or pass `tags: []` to clear them.

```php
$activitysmith->liveActivities->update(
    activityId: 'YOUR_ACTIVITY_ID',
    title: 'Customer Import',
    percentage: 60,
    tags: [],
);
```

## Channels

Use `channels` to target specific team members or devices when sending Push Notifications, Live Activities, or App Icon Badge updates. Omit it for account-wide delivery.

```php
$activitysmith->notifications->send(
    title: 'New subscription 💸',
    message: 'Customer upgraded to Pro plan',
    channels: ['sales', 'customer-success'],
);

$activitysmith->liveActivities->stream(
    'nightly-backup',
    contentState: LiveActivityContentState::make(
        title: 'Nightly database backup',
        type: 'segmented_progress',
        numberOfSteps: 3,
        currentStep: 1,
    ),
    channels: ['ios-builds'],
);

$activitysmith->badgeCount(3, channels: ['sales', 'customer-success']);
```

## Paired Devices

List the iPhones and iPads paired to your account, for example to check that a device is paired before you send. Active devices come first:

```php
$result = $activitysmith->devices->list();

foreach ($result->getDevices() as $device) {
    echo $device->getDeviceName() . ' ' . $device->getSystemName() . PHP_EOL;
}
```

An empty list means no device is paired. Install ActivitySmith on your iPhone, sign in with the same account, and allow notifications. Channel-scoped API keys cannot list devices.

Pass `includeInactive` to also list devices that can no longer receive deliveries:

```php
$activitysmith->devices->list(includeInactive: true);
```

## HTTP Options

Pass [Guzzle client options](https://docs.guzzlephp.org/en/stable/request-options.html) as the second argument, for example to limit how long a request may take, in seconds:

```php
$activitysmith = new ActivitySmith($_ENV['ACTIVITYSMITH_API_KEY'], ['timeout' => 10]);
```

In your tests, pass a `handler` that answers without sending anything:

```php
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

$handler = new MockHandler([new Response(200, [], '{"success": true}')]);
$activitysmith = new ActivitySmith('test', ['handler' => $handler]);

$activitysmith->notifications->send(title: 'Hello');

echo $handler->getLastRequest()->getBody(); // {"title":"Hello"}
```

## Error Handling

Wrap SDK calls with `try/catch`:

```php
try {
    $activitysmith->notifications->send(title: 'Hello');
} catch (\Throwable $error) {
    echo $error->getMessage();
}
```

## Additional Resources

### [Packagist](https://packagist.org/packages/activitysmith/activitysmith)

Install the ActivitySmith PHP SDK from Packagist

### [Laravel SDK](https://activitysmith.com/docs/sdks/laravel)

Send Push Notifications and Live Activities from Laravel notifications
