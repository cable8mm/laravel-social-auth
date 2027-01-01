<?php

declare(strict_types=1);

namespace Workbench\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Workbench\App\Models\User;

/**
 * Applies the options chosen on /playground to every request, the package's routes included.
 */
class ApplyPlaygroundOptions
{
    /** Not in the session, which ends with the account. */
    public const COOKIE = 'workbench_options';

    public const OPTIONS = ['skip_profile', 'return_to_origin', 'own_consent', 'refuse_deletion'];

    public function handle(Request $request, Closure $next): Response
    {
        $options = self::chosen($request);

        config(['social-auth.redirects.account_deleted' => '/playground']);

        if (in_array('skip_profile', $options, true)) {
            config(['social-auth.store_profile' => false]);
        }

        if (in_array('return_to_origin', $options, true)) {
            config(['social-auth.redirects.failure_returns_to_origin' => true]);
        }

        if (in_array('own_consent', $options, true)) {
            config(['social-auth.redirects.registration_consent' => '/playground/consent']);
        }

        if (in_array('refuse_deletion', $options, true)) {
            User::deleting(fn (): bool => false);
        }

        return $next($request);
    }

    /**
     * @return list<string>
     */
    public static function chosen(Request $request): array
    {
        return array_values(array_intersect(self::OPTIONS, explode(',', (string) $request->cookie(self::COOKIE))));
    }
}
