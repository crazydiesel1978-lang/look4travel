<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $posts = BlogPost::query()
            ->published()
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        return view('blog.index', [
            'posts' => $posts,
        ]);
    }

    public function show(Request $request, BlogPost $post): View
    {
        if (! $post->is_published) {
            abort(404);
        }

        $sessionKey = 'blog_viewed.'.$post->id;
        if (! $request->session()->has($sessionKey)) {
            $post->recordView();
            $request->session()->put($sessionKey, true);
        }

        return view('blog.show', [
            'post' => $post->fresh() ?? $post,
        ]);
    }

    public function view(Request $request, BlogPost $post): JsonResponse
    {
        if (! $post->is_published) {
            abort(404);
        }

        $sessionKey = 'blog_viewed.'.$post->id;
        if ($request->session()->has($sessionKey)) {
            return response()->json([
                'ok' => true,
                'counted' => false,
                'views' => (int) $post->views_count,
                'label' => $post->viewsLabel(),
            ]);
        }

        $views = $post->recordView();
        $request->session()->put($sessionKey, true);

        return response()->json([
            'ok' => true,
            'counted' => true,
            'views' => $views,
            'label' => $post->fresh()->viewsLabel(),
        ]);
    }
}
