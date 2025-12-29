<?php

namespace App\Traits;

use App\Models\BaseModel;
use App\Models\Webhook;
use ArrayAccess;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Promise;
use Illuminate\Container\Container;
use Psr\Log\LoggerInterface;

trait Webhookable
{
    /**
     * The attributes that are ignored for triggering webhooks. Always includes 'updated_at'.
     */
    protected $webhookIgnored = [];

    private static $webhookTriggerEvents = ['created', 'updated', 'saved', 'deleted'];

    protected static function bootWebhookable()
    {
        foreach (self::$webhookTriggerEvents as $event) {
            static::$event(function (BaseModel $model) use ($event) {
                if (
                    $event !== 'deleted'
                    && !$model->isDirty(array_filter(array_keys($model->attributes), function ($attribute) use ($model) {
                        if (!in_array($attribute, array_merge(['updated_at'], $model->webhookIgnored))) return $attribute;
                    }))
                ) return;

                $path = explode('\\', get_class($model));
                $modelClass = end($path);

                $webhooks = Webhook::where([
                    'model' => $modelClass,
                    'event' => $event,
                    'enabled' => true
                ])->get();

                $model->executeWebhooks($webhooks);
            });
        }
    }

    /**
     * @param Webhook[] $webhooks
     */
    public function executeWebhooks(iterable $webhooks): ?array
    {
        $client = new Client([
            'timeout' => 3,
        ]);

        $promises = [];

        foreach ($webhooks as $webhook) {
            if ($webhook->condition && !self::evaluateCondition($webhook->condition, $this))
                continue;

            $url = self::interpolateExpressions($webhook->url, $this);
            $body = self::interpolateExpressions($webhook->body, $this);

            $headers = [];

            array_map(function ($header) use (&$headers) {
                $parts = explode(':', $header, 2);
                $headers[$parts[0]] = $parts[1] ?? null;
            }, $webhook->headers);

            if (strpos(strtolower(implode('~', $webhook->headers)), 'content-type') === false)
                $headers = array_merge(['Content-Type' => 'application/json'], $headers);

            $promises[] = $client->postAsync($url, [
                'headers' => $headers,
                'body' => $body,
            ]);
        }

        if (empty($promises))
            return null;

        try {
            $responses = Promise\Utils::settle($promises)->wait();

            foreach ($responses as $response)
                if ($response['state'] !== 'fulfilled')
                    static::getLogger()->warning('Webhook request rejected', ['exception' => $response['reason']]);

            return $responses;
        } catch (Exception $exception) {
            static::getLogger()->error('Webhook request failed', ['exception' => $exception]);
        }

        return null;
    }

    private static function getLogger(): LoggerInterface
    {
        return Container::getInstance()
            ->get(LoggerInterface::class);
    }

    private static function interpolateExpressions(string $string, BaseModel $model)
    {
        preg_match_all('({{(.*?)}})', $string, $expressions);

        foreach ($expressions[1] as $expression) {
            $parts = explode('|', $expression);

            // Resolve the attribute.
            $attribute = $model;

            foreach (array_map('trim', explode('.', $parts[0])) as $subAttribute) {
                if (!is_object($attribute) && !is_array($attribute))
                    break;

                if ($attribute instanceof BaseModel) {
                    $subAttributeName = str_replace('_original', '', $subAttribute);

                    $attribute = ($subAttribute === $subAttributeName)
                        ? $attribute->$subAttribute
                        : $attribute->getOriginal($subAttributeName);
                } else if (is_array($attribute) || ($attribute instanceof ArrayAccess))
                    $attribute = $attribute[$subAttribute] ?? null;
            }

            $attribute = (string) $attribute;

            // Apply filters.
            foreach (array_slice($parts, 1) as $filterExpression) {
                // Captures the filter name and an optional list of arguments within parentheses.
                preg_match('/(\w+)(?:\s*\(\s*(.*?)\s*\))?/', $filterExpression, $matches);

                [, $filter, $args] = $matches + [2 => null];

                if (!empty($args)) {
                    // Matches (conventionally comma-delimited) arguments of the following types:
                    //   number: subsequent digits
                    //   string: any characters enclosed within quotes (retaining escaped quotes).
                    $pattern = '/\d+|(?:(["\'])((?:\\\\.|(?!\1).)*)\1)*/';

                    preg_match_all($pattern, $args, $matches, \PREG_SET_ORDER);

                    $args = array_map(static fn ($groups) => stripslashes(end($groups)), $matches);
                    $args = array_values(array_filter($args));
                }

                if ($filter === 'truncate')
                    $attribute = substr($attribute, 0, (int) ($args[0] ?? 100));
                else if ($filter === 'lower')
                    $attribute = strtolower($attribute);
                else if ($filter === 'upper')
                    $attribute = strtoupper($attribute);
                else if ($filter === 'capitalize')
                    $attribute = ucfirst($attribute);
                else if ($filter === 'divide')
                    $attribute = (string) (floatval($attribute) / floatval($args[0] ?? 1));
                else if ($filter === 'default')
                    $attribute = !empty($attribute) ? $attribute : (string) ($args[0] ?? '');
                else if ($filter === 'unix')
                    $attribute = (new Carbon($attribute ?? null))->unix();
            }

            // Escape the attribute.
            $replacement = preg_replace('/\r\n|\r|\n/', '\n', addcslashes($attribute, '"\\'));

            $string = str_replace("{{{$expression}}}", $replacement, $string);
        }

        return $string;
    }

    private static function evaluateCondition(string $condition, BaseModel $model): bool
    {
        $orTerms = explode('||', preg_replace('/\s/', '', self::interpolateExpressions($condition, $model)));

        foreach ($orTerms as $andExpression) {
            $andTerms = explode('&&', $andExpression);
            $value = true;

            foreach ($andTerms as $expression) {
                preg_match_all('/(.*)?(==|!=)(.*)?/', $expression, $parts);
                $left = $parts[1][0];
                $operator = $parts[2][0];
                $right = $parts[3][0];

                if ($operator === '==') {
                    if ($left !== $right) {
                        $value = false;
                        break;
                    }
                } else if ($operator === '!=') {
                    if ($left === $right) {
                        $value = false;
                        break;
                    }
                }
            }

            if ($value) return true;
        }

        return false;
    }
}
