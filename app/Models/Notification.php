<?php

namespace App\Models;

use App\Events\NotificationCreated;
use App\Models\User;
use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;

class Notification extends Model
{
    protected $primaryKey = 'nid';
    public $timestamps = false;
    protected $guarded = [];
    protected $dispatchesEvents = [
        'created' => NotificationCreated::class,
    ];
    protected $hidden = [
        'json'
    ];
    protected $casts = [
        'json' => 'array'
    ];

    protected static $messageResolvers = [];
    protected static $urlResolvers = [];

    public function getJsonAttribute($value)
    {
        return is_array($value) ? (object) $value : json_decode($value ?? '');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function webPushSubscriptions()
    {
        return $this->hasMany(WebPushSubscription::class, 'user_id', 'user_id');
    }

    public static function setUrlResolver(string $type, callable $callable): void
    {
        self::$urlResolvers[$type] = $callable;
    }

    public function getUrlAttribute(): string
    {
        if (array_key_exists($this->type, self::$urlResolvers))
            return self::$urlResolvers[$this->type]($this->json);

        return '';
    }

    public static function setMessageResolver(string $type, callable $callable): void
    {
        self::$messageResolvers[$type] = $callable;
    }

    public function getMessageAttribute(): string
    {
        /** @var Translator */
        $translator = Container::getInstance()->get(Translator::class);

        if (array_key_exists($this->type, self::$messageResolvers))
            return $translator->get($this->type . '_notification', self::$messageResolvers[$this->type]($this->json));

        return $translator->get($this->type . '_notification');
    }

    /**
     * Sends a notification to each user with the given permission.
     */
    public static function sendToPermissionBearers(string $permission, string $type, ?array $metadata = null): void
    {
        $permissionBearers = User::query()->hasPermission($permission)->get();

        foreach ($permissionBearers as $user)
            $user->notify($type, $metadata);
    }

    public function sendWebPush(): void
    {
        foreach (['mbstring', 'openssl'] as $extension)
            if (!extension_loaded($extension))
                return;

        $vapidKeys = static::getVapidKeys();
        $subscriptions = $this->webPushSubscriptions()->get();

        $payload = [
            'id' => $this->nid,
            'message' => $this->message,
            'url' => $this->url
        ];

        $favicon = Setting::getByCategory('appearance')->get('favicon');
        if ($favicon !== null) $payload['icon'] = $favicon;

        $notifications = [];

        foreach ($subscriptions as $subscription) {
            array_push($notifications, [
                'subscription' => new Subscription($subscription->endpoint, $subscription->p256dh, $subscription->auth),
                'payload' => json_encode($payload)
            ]);
        }

        if (empty($notifications))
            return;

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => $_SERVER['SERVER_NAME'] ?? gethostname(),
                'publicKey' => $vapidKeys->publicKey ?? null,
                'privateKey' => $vapidKeys->privateKey ?? null
            ]
        ]);

        foreach ($notifications as $notification) {
            $webPush->queueNotification(
                $notification['subscription'],
                $notification['payload']
            );
        }

        $failedEndpoints = [];

        foreach ($webPush->flush() as $report) {
            if (!$report->isSuccess())
                array_push($failedEndpoints, $report->getRequest()->getUri()->__toString());
        }

        if (!empty($failedEndpoints))
            WebPushSubscription::whereIn('endpoint', $failedEndpoints)->delete();
    }

    public static function getVapidKeys(): ?object
    {
        if (!extension_loaded('openssl'))
            return null;

        $keys = Setting::firstOrCreate([
            'setting' => 'vapid_keys',
            'category' => 'general'
        ], [
            'value' => json_encode(VAPID::createVapidKeys())
        ])->value;

        return json_decode($keys);
    }
}
