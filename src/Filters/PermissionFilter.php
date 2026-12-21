<?php

namespace Myth\Auth\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Myth\Auth\Exceptions\PermissionException;

class PermissionFilter extends BaseFilter implements FilterInterface
{
    /**
     * @param array|null $arguments
     *
     * @return RedirectResponse|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // If no user is logged in then send them to the login form.
        if (! $this->authenticate->check()) {
            session()->set('redirect_url', current_url());

            // check() may have deleted an expired remember-me cookie.
            return redirect($this->reservedRoutes['login'])->withCookies();
        }

        if (empty($arguments)) {
            return;
        }

        $result = true;

        // Check each requested permission
        foreach ($arguments as $permission) {
            $result = ($result && $this->authorize->hasPermission($permission, $this->authenticate->id()));
        }

        if (! $result) {
            if ($this->authenticate->silent()) {
                $redirectURL = session('redirect_url') ?? route_to($this->landingRoute);
                unset($_SESSION['redirect_url']);

                return redirect()->to($redirectURL)->withCookies()->with('error', lang('Auth.notEnoughPrivilege'));
            }

            throw PermissionException::forNotEnoughPrivilege();
        }
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param array|null $arguments
     *
     * @return ResponseInterface|null
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
