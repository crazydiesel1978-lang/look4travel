<?php

namespace App\Http\Controllers;

use App\Support\LlmsTxt;
use Illuminate\Http\Response;

class LlmsTxtController extends Controller
{
    public function __invoke(string $section = 'root'): Response
    {
        $llms = app(LlmsTxt::class);

        $body = match ($section) {
            'blog' => $llms->blog(),
            'stati', 'articles' => $llms->articles(),
            'kitaj', 'china' => $llms->china(),
            'poleznye-ssylki', 'useful-links' => $llms->usefulLinks(),
            default => $llms->root(),
        };

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
            'X-Robots-Tag' => 'all',
        ]);
    }
}
