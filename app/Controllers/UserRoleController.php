<?php

namespace App\Controllers;

use App\Models\User;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class UserRoleController extends RoleController
{
  public function store(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
  {
    $roleId = $request->getParsedBody()['rid'];
    $role = $this->assertAuthIsAboveInHierarchy($roleId, $request);

    User::find($args['id'])
      ->addRole($role->rid);

    return $response->withStatus(204);
  }

  public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
  {
    $roleId = $args['rid'];
    $role = $this->assertAuthIsAboveInHierarchy($roleId, $request);

    User::find($args['id'])
      ->removeRole($role->rid);

    return $response->withStatus(204);
  }
}
