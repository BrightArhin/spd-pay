<?php

namespace App\Providers;

use Illuminate\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use App\Providers\RouteServiceProvider as ServiceProvider;
use Symfony\Component\HttpFoundation\Request;

class SecureRoutingServiceProvider extends ServiceProvider
{
    public function boot(Router $router)
    {
        $request = request();
        $request->setTrustedHeaderName(Request::HEADER_CLIENT_PROTO, 'HTTPS');
        $request->setTrustedProxies( [ $request->getClientIp() ] );

        // Our environment has SSL all through Dev/Test/Prod. Yours may not, 
        // as such you can remove the environments below which do not make sense.
        if ($request->secure() &&
            (app()->environment('dev') ||
             app()->environment('test') ||
             app()->environment('production'))) {

            app()->bind('url', function() {

                $generator = new UrlGenerator(
                        app('router')->getRoutes(),
                        request()
                );

                $generator->forceSchema('https');

                return $generator;
            });
        }
        parent::boot($router);
    }
}
