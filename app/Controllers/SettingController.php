<?php

namespace App\Controllers;

use App\Controllers\ApiResourceController;
use App\Models\Setting;
use App\Services\Auth;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpForbiddenException;

class SettingController extends ApiResourceController
{
    protected Auth $auth;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
        $this->model = Setting::class;
    }

    public function updateCategory(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $params = $request->getParsedBody();
        $category = $args['category'];

        foreach (Setting::getProtected($category) as $setting => $permission) {
            if ($this->auth->hasPermission($permission))
                continue;

            if ($setting === '*')
                throw new HttpForbiddenException($request);
            else unset($params[$setting]);
        }

        foreach ($params as $setting => $value) {
            $attributes = ['setting' => $setting, 'category' => $category];

            if (empty($value)) $this->model::where($attributes)->delete();
            else $this->model::updateOrCreate($attributes, ['value' => $value]);
        }

        return $response->withStatus(204);
    }
}
