<?php

namespace Myth\Auth\Filters;

use Myth\Auth\Config\Auth as AuthConfig;

abstract class BaseFilter
{
    /**
     * Landing Route
     */
    protected $landingRoute;

    /**
     * Names of the reserved routes, for route_to() and redirect().
     * These are not the addresses, which can be changed in Config\Auth.
     *
     * @var array<string, string>
     */
    protected $reservedRoutes;

    /**
     * Authenticate
     */
    protected $authenticate;

    /**
     * Authorize
     */
    protected $authorize;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Load the Auth config, for constructor only!!!
        /** @var AuthConfig $config */
        $config = config('Auth');

        // The keys are the names of the routes, the values are their addresses
        $routeNames = array_keys($config->reservedRoutes);

        // Load the routes
        $this->landingRoute   = $config->landingRoute;
        $this->reservedRoutes = array_combine($routeNames, $routeNames);

        // Load the authenticate service
        $this->authenticate = service('authentication');

        // Load the authorize service
        $this->authorize = service('authorization');

        // Load the helper
        if (! function_exists('logged_in')) {
            helper('auth');
        }
    }
}
