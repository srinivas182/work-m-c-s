<?php

declare(strict_types=1);

namespace Wurk\Agents\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Wurk\Agents\Support\AgentAttribution;
use Wurk\Agents\Support\AgentPosts;

/** wurk.co.za/a/CODE: remember the agent (first link wins), then the marketing site. */
final class AgentLinkController
{
    public function __invoke(Request $request, string $code, AgentAttribution $attribution): RedirectResponse
    {
        $agent = $attribution->activeByCode($code);
        $post = null;
        if ($agent !== null) {
            $post = AgentPosts::click($agent, is_string($request->query('p')) ? $request->query('p') : null); // 132: which post brought them
        }
        $response = redirect('/');
        if ($agent !== null && ! is_string($request->cookie(AgentAttribution::COOKIE))) {
            $response = $response->withCookie($attribution->cookie($agent, $request));
            if ($post !== null) {
                $response = $response->withCookie($attribution->postCookie($post, $request)); // 134b: sign-ups per post
            }
        }

        return $response;
    }
}
