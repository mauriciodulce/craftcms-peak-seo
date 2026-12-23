<?php

namespace MauricioDulce\PeakSeo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MauricioDulce\PeakSeo\Support\FieldValues;
use MauricioDulce\PeakSeo\Support\Globals;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects a URL from the `redirects` single, only when a 404 error hits.
 */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== Response::HTTP_NOT_FOUND || ! $request->isMethodSafe()) {
            return $response;
        }

        $rule = $this->findRule('/'.trim($request->decodedPath(), '/'));
        $url = $rule?->element('internalUrl')?->getUrl() ?: $rule?->string('externalUrl');

        return $url ? redirect()->away($url, (int) ($rule->string('redirectResponse') ?: 301)) : $response;
    }

    /** Finds the first matching rule: exact matches go before regular expressions. */
    private function findRule(string $uri): ?FieldValues
    {
        $rules = array_filter(Globals::redirects()->rows('redirects'), fn (FieldValues $rule) => $rule->string('urlOld') !== '');

        return array_find($rules, fn (FieldValues $rule) => ! $this->isRegex($rule) && '/'.trim($rule->string('urlOld'), '/') === $uri)
            ?? array_find($rules, fn (FieldValues $rule) => $this->isRegex($rule) && $this->matches($rule->string('urlOld'), $uri));
    }

    private function isRegex(FieldValues $rule): bool
    {
        $url = $rule->string('urlOld');

        return strlen($url) > 2 && str_starts_with($url, '#') && str_ends_with($url, '#');
    }

    private function matches(string $pattern, string $uri): bool
    {
        $result = @preg_match($pattern, $uri);

        if ($result === false) {
            Log::warning('Peak SEO: invalid regex pattern in the redirects.', ['pattern' => $pattern]);
        }

        return $result === 1;
    }
}
