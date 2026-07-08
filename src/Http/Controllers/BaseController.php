<?php

namespace Scrapkit\PermissionHierarchy\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Authorizes every resource action against the model's Policy, deducing the
 * model from the controller name (UserController -> User), so child
 * controllers don't need to call authorizeResource() themselves.
 */
abstract class BaseController extends Controller
{
    use AuthorizesRequests;

    /**
     * Explicit model class to authorize against. Takes precedence over
     * name-based deduction.
     *
     * @var class-string|null
     */
    protected ?string $model = null;

    /**
     * Set to false to skip automatic resource authorization entirely.
     */
    protected bool $authorizesResources = true;

    public function __construct()
    {
        $this->authorizeResourceAutomatically();
    }

    /**
     * Registers the authorization middleware for the resolved model. When no
     * model can be resolved, a middleware throwing at request time is
     * registered instead: failing on dispatch rather than on instantiation
     * keeps middleware introspection (e.g. route:list) working.
     */
    protected function authorizeResourceAutomatically(): void
    {
        if (! $this->authorizesResources) {
            return;
        }

        $model = $this->model ?? $this->resolveModelClass();

        if ($model === null) {
            $this->registerUnresolvableModelMiddleware();

            return;
        }

        // Instance middleware is the pre-HasMiddleware registration style; it
        // is still fully supported by the router's controller dispatcher.
        $this->authorizeResource($model);
    }

    /**
     * Deduces the model class from the controller name by stripping the
     * "Controller" suffix and searching the configured namespaces in order.
     *
     * @return class-string|null
     */
    protected function resolveModelClass(): ?string
    {
        $basename = class_basename(static::class);

        if ($basename === 'Controller' || ! str_ends_with($basename, 'Controller')) {
            return null;
        }

        $model = Str::beforeLast($basename, 'Controller');

        foreach ($this->modelNamespaces() as $namespace) {
            $candidate = rtrim($namespace, '\\').'\\'.$model;

            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The namespaces searched, in order, when deducing the model class.
     *
     * @return list<string>
     */
    protected function modelNamespaces(): array
    {
        return (array) config('permission-hierarchy.model_namespaces', ['App\\Models']);
    }

    /**
     * Fail-closed guard for controllers whose model could not be resolved:
     * every action throws until the developer sets $model, overrides
     * resolveModelClass(), or opts out via $authorizesResources.
     */
    protected function registerUnresolvableModelMiddleware(): void
    {
        $this->middleware(function () {
            throw new RuntimeException(sprintf(
                'Unable to deduce the model class for [%s]. Set the protected $model property, '
                .'override resolveModelClass(), or set $authorizesResources to false to opt out. '
                .'Searched namespaces: [%s].',
                static::class,
                implode(', ', $this->modelNamespaces()),
            ));
        });
    }
}
