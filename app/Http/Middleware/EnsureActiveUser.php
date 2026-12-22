<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureActiveUser { public function handle(Request $request, Closure $next){ if(!$request->user() || !$request->user()->isActive()){ auth()->logout(); return redirect()->route('login')->withErrors(['email'=>'This account is inactive.']); } return $next($request); } }
