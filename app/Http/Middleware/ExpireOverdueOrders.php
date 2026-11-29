<?php

namespace App\Http\Middleware;

use App\Services\OrderService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpireOverdueOrders
{
    public function __construct(private OrderService $orderService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->orderService->expireOverdue();

        return $next($request);
    }
}
