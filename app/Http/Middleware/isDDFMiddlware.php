<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class isDDFMiddlware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if(Auth::user()){
            if(Auth::user()->role->name =='Admin'){
             return $next($request);
            }
            
            if(!\App\Support\Navigation::isFinanceApprover(Auth::user()->role->name)){
                return redirect('/home');
            }
        }
        return $next($request);
    }
}
