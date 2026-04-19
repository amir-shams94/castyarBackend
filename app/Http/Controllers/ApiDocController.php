<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

class ApiDocController extends Controller
{
    public function index()
    {
        $all = Route::getRoutes()->getRoutes();

        $routes = collect($all)
            ->filter(function ($route) {
                $uri = $route->uri();
                return str_starts_with($uri, 'api/v1/');
            })
            ->map(function ($route) {
                $uri = $route->uri();
                $method = implode('|', $route->methods());

                $path = str_starts_with($uri, 'api/v1/') ? substr($uri, 8) : $uri;
                $segment = explode('/', $path, 2)[0] ?? '';

                return [
                    'group' => $segment ?: 'general',
                    'uri' => $uri,
                    'method' => $method,
                    'name' => $route->getName(),
                    'action' => $route->getActionName(),
                    'middleware' => $route->gatherMiddleware(),
                ];
            })
            ->sortBy(['group', 'uri', 'method'])
            ->groupBy('group')
            ->toArray();

        return view('api-docs', [
            'routesByGroup' => $routes,
        ]);
    }
}
