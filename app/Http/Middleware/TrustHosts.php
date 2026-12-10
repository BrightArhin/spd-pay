<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

/**
 * The site only answers when it is called by one of its own names (TRUSTED_HOSTS in .env, for
 * example "spdpay.cocobod.net"). A request sent to the server's bare IP address, or with a
 * made-up host name, is refused. Without this, links the application builds from the request,
 * such as the one in a password-reset email, can be made to point at someone else's site.
 *
 * With TRUSTED_HOSTS empty nothing is refused, as before.
 */
class TrustHosts extends Middleware
{
    /** Applies whenever names are listed, whatever APP_ENV says (the framework skips "local"). */
    protected function shouldSpecifyTrustedHosts()
    {
        return !$this->app->runningUnitTests() && (bool) $this->hosts();
    }

    /**
     * Get the host patterns that should be trusted.
     *
     * @return array
     */
    public function hosts()
    {
        $hosts = array_filter(array_map('trim', (array) config('app.trusted_hosts', [])));
        if (!$hosts) {
            return [];
        }

        // One pattern matching exactly the listed names (no sub-domains, no look-alikes).
        return ['^(' . implode('|', array_map(function ($host) { return preg_quote($host, '{'); }, $hosts)) . ')$'];
    }
}
