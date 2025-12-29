<?php

namespace App\Controllers;

use App\Models\Role;
use App\Models\RoleExcludedServerGroup;
use App\Models\RolePermission;
use App\Services\Auth;
use Illuminate\Database\Eloquent\Collection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpForbiddenException;
use Slim\Http\Response;
use Slim\Http\ServerRequest;

class RoleController extends ApiResourceController
{
    protected const ATTRIBUTE_INGAME_EQUIVALENT = 'ingame_equivalent';

    protected Auth $auth;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
        $this->model = Role::class;
    }

    public function index(ServerRequestInterface $request, Response $response, array $args): ResponseInterface
    {
        return $response->withJSON(['data' => Role::getExtended()]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $values = $this->columnValues($request);

        $this->assertUniqueIngameEquivalent(
            $request,
            $values[static::ATTRIBUTE_INGAME_EQUIVALENT],
            Role::get()
        );

        return parent::store($request, $response, $args);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $role = $this->assertAuthIsAboveInHierarchy($args['id'], $request);

        $ingameEquivalent = Role::formatIngameEquivalent(
            $this->columnValues($request)[static::ATTRIBUTE_INGAME_EQUIVALENT]
        );

        if ($role->getAttribute(static::ATTRIBUTE_INGAME_EQUIVALENT) !== $ingameEquivalent) {
            $serverGroups = $role->serverGroups()->get();

            if ($serverGroups->isNotEmpty()) {
                $rolesInCommonServerGroups = Role::where('rid', '!=', $role->rid)
                    ->where(static function ($query) use ($serverGroups) {
                        foreach ($serverGroups->pluck('id') as $id)
                            $query->orWhereDoesntHave(
                                'excludedServerGroups',
                                static fn ($query) => $query->where('server_group_id', $id)
                            );
                    })->get();

                $this->assertUniqueIngameEquivalent(
                    $request,
                    $ingameEquivalent,
                    $rolesInCommonServerGroups
                );
            }
        }

        return parent::update($request, $response, $args);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $role = $this->assertAuthIsAboveInHierarchy($args['id'], $request);

        $role->delete();

        return $response->withStatus(204);
    }

    public function reorder(ServerRequest $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $payload = $request->getParam('order');

        // Ignore order for pseudo-roles.
        unset($payload[-1], $payload[0]);

        // Enforce role hierarchy by preventing ordinal escalation.
        $authRoleOrder = $this->authRoleOrder();
        foreach ($payload as $id => $order)
            if ($authRoleOrder >= $order)
                throw new HttpForbiddenException($request);

        // Enforce unique ordinals.
        if (count(array_unique($payload)) !== count($payload))
            throw new HttpBadRequestException($request);

        foreach ($payload as $id => $order) {
            $role = $this->model::where((new Role)->getKeyName(), $id)
                ->where(function ($query) {
                    if ($this->auth->isSuperAdmin())
                        return;

                    // Ensure the order index of the role is currently greater
                    // than that of the authenticated user's primary role.
                    $query->below($this->auth->user()->role()->first());
                })->first();

            if ($role) $role->update(['order' => $order]);
        }

        return $response->withStatus(204);
    }

    protected function columnValues(ServerRequest $request, array $args = []): array
    {
        $attributes = parent::columnValues($request);

        if ($attributes['order'] <= $this->authRoleOrder())
            throw new HttpForbiddenException($request);

        if (!$attributes[static::ATTRIBUTE_INGAME_EQUIVALENT])
            $attributes[static::ATTRIBUTE_INGAME_EQUIVALENT] = $attributes['name'];

        return $attributes;
    }

    public function storeExcludedServerGroup(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->assertAuthIsAboveInHierarchy($args['role_id'], $request);

        RoleExcludedServerGroup::create($args);

        return $response->withStatus(204);
    }

    public function destroyExcludedServerGroup(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $role = $this->assertAuthIsAboveInHierarchy($args['role_id'], $request);

        $exclusion = RoleExcludedServerGroup::where($args)->firstOrFail();

        $this->assertUniqueIngameEquivalent(
            $request,
            $role->ingame_equivalent,
            $exclusion->serverGroup->roles()->get()
        );

        RoleExcludedServerGroup::where($args)->delete();

        return $response->withStatus(204);
    }

    public function storePermission(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ['name' => $name, 'subject' => $subject, 'rid' => $rid, 'type' => $type]
            = $request->getParsedBody() + ['rid' => null];

        if ($rid) $this->assertAuthIsAboveInHierarchy($rid, $request);

        if (!$this->auth->hasPermission($name))
            throw new HttpForbiddenException($request);

        RolePermission::create([
            'name' => $name,
            'subject' => $subject,
            'rid' => $rid ?? null,
            'type' => $type
        ]);

        return $response->withStatus(204);
    }

    public function destroyPermission(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ['name' => $name, 'subject' => $subject, 'rid' => $rid]
            = $request->getParsedBody() + ['rid' => null];

        if ($rid) $this->assertAuthIsAboveInHierarchy($rid, $request);

        if (!$this->auth->hasPermission($name))
            throw new HttpForbiddenException($request);

        RolePermission::where([
            'name' => $name,
            'subject' => $subject,
            'rid' => $rid ?? null
        ])->delete();

        return $response->withStatus(204);
    }

    /**
     * Returns the order index of the authenticated
     * user's primary (pseudo-)role.
     */
    protected function authRoleOrder(): int
    {
        if ($this->auth->isSuperAdmin())
            return 0;

        return $this->auth->user()->role()->first()->order ??
            Role::orderBy('order', 'desc')->first()->order + 1;
    }

    /**
     * Ensures the provided in-game equivalent attribute
     * is not assigned to any of the provided roles.
     *
     * Used to prevent privilege escalation by exploiting role sync.
     *
     * @throws HttpBadRequestException
     */
    protected function assertUniqueIngameEquivalent(
        ServerRequestInterface $request,
        string $ingameEquivalent,
        Collection $roles
    ): void {
        $ingameEquivalent = Role::formatIngameEquivalent($ingameEquivalent);

        foreach ($roles as $groupRole)
            if ($ingameEquivalent === $groupRole->ingame_equivalent)
                throw (new HttpBadRequestException($request))
                    ->setDescription('duplicate_ingame_equivalent_description');
    }

    /**
     * Ensures the authenticated user's role is above in hierarchy
     * and returns a model instance of the role being compared to.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws HttpForbiddenException
     */
    protected function assertAuthIsAboveInHierarchy(int $roleId, ServerRequestInterface $request): Role
    {
        $role = $this->model::findOrFail($roleId);

        if ($role && $role->order <= $this->authRoleOrder())
            throw new HttpForbiddenException($request);

        return $role;
    }
}
