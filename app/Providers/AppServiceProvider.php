<?php

namespace App\Providers;

use App\Support\PageMetrics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
       
       // if($this->app->environment('production')) {
        // URL::forceScheme('https');
      // }

        Schema::defaultStringLength(191);

        View::composer(array_keys(PageMetrics::VIEWS), function ($view) {
            $view->with('pageMetrics', PageMetrics::forView($view->getName()));
        });
        Builder::macro('whereLike', function ($attributes,  $searchTerm) {
            $this->where(function (Builder $query) use ($attributes, $searchTerm) {
                foreach (Arr::wrap($attributes) as $attribute) {
                    $query->orWhere($attribute, 'LIKE', "%{$searchTerm}%");
                }
            });

            return $this;
        });

        Builder::macro('whereLikeC', function ($attributes,  $searchTerm) {
            $this->where(function (Builder $query) use ($attributes, $searchTerm) {
                foreach (Arr::wrap($attributes) as $attribute) {
                    $query->orWhere($attribute, 'LIKE', "%{$searchTerm}");
                }
            });

            return $this;
        });
    }

}
