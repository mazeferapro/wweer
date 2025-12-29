<?php

namespace App\Traits;

use App\Models\AuditLog;
use App\Models\BaseModel;
use App\Models\Setting;
use App\Services\Auth;
use Illuminate\Container\Container;

trait Auditable
{
    /**
     * The attributes that are ignored when checking for changes. Always includes 'updated_at'.
     */
    protected $auditIgnored = [];

    protected static $auditTriggerEvents = ['created', 'updated', 'deleted'];

    protected static function bootAuditable()
    {
        $container = Container::getInstance();

        foreach (static::$auditTriggerEvents as $event) {
            static::$event(function (BaseModel $model) use ($event, $container) {
                if ($model instanceof AuditLog) return;

                if (!(Setting::getByCategory('general')->get('audit_logs_enabled', false)))
                    return;

                $originalAttributes = [];
                $attributes = [];

                if ($event !== 'deleted') {
                    $modified = $model->isDirty(array_filter(array_keys($model->attributes), function ($attribute) use ($model) {
                        if (!in_array($attribute, array_merge(['updated_at'], $model->auditIgnored))) return $attribute;
                    }));
                    if (!$modified) return;

                    foreach ($model->getDirty() as $attribute => $value) {
                        if ($event !== 'created')
                            $originalAttributes[$attribute] = $model->getOriginal($attribute);
                        $attributes[$attribute] = $model->getAttributeFromArray($attribute);
                    }
                } else {
                    $originalAttributes = $model->toArray();
                }

                /** @var Auth */
                $auth = $container->get('auth');

                AuditLog::create([
                    'user_id' => $auth->check() ? ($auth->isImpersonator() ? $auth->impersonatorId() : $auth->id()) : null,
                    'event' => $event,
                    'auditable_id' => is_int($model->{$model->primaryKey}) ? $model->{$model->primaryKey} : null,
                    'auditable_type' => get_class($model),
                    'auditable_user_id' => $model->user_id ?? $model->user->id ?? null,
                    'attributes_original' => !empty($originalAttributes) ? json_encode($originalAttributes) : null,
                    'attributes' => !empty($attributes) ? json_encode($attributes) : null
                ]);
            });
        }
    }
}
