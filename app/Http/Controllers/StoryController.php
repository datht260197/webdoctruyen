<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Genre;
use App\Models\Story;
use Illuminate\Http\Request;

class StoryController extends Controller
{
    /**
     * Discovery / Catalog page with advanced filtering
     */
    public function index(Request $request)
    {
        $search = $request->query('q');
        $categorySlug = $request->query('category');
        $genreSlug = $request->query('genre');
        $format = $request->query('format'); // text, audio, both
        $status = $request->query('status'); // ongoing, completed
        $sort = $request->query('sort', 'latest'); // latest, views, rating

        $query = Story::with(['category', 'genres', 'chapters']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('narrator', 'like', "%{$search}%");
            });
        }

        if ($categorySlug) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        if ($genreSlug) {
            $query->whereHas('genres', function ($q) use ($genreSlug) {
                $q->where('slug', $genreSlug);
            });
        }

        if ($format && in_array($format, ['text', 'audio'])) {
            $query->whereIn('format', [$format, 'both']);
        }

        if ($status && in_array($status, ['ongoing', 'completed'])) {
            $query->where('status', $status);
        }

        switch ($sort) {
            case 'views':
                $query->orderBy('view_count', 'desc');
                break;
            case 'rating':
                $query->orderBy('rating_avg', 'desc');
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        $stories = $query->paginate(12)->withQueryString();
        $categories = Category::all();
        $genres = Genre::all();

        return view('stories.catalog', compact('stories', 'categories', 'genres', 'search', 'categorySlug', 'genreSlug', 'format', 'status', 'sort'));
    }

    /**
     * Story detail page
     */
    public function show(string $slug)
    {
        $story = Story::with(['category', 'genres', 'chapters'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Increment view count
        $story->increment('view_count');

        $relatedStories = Story::where('category_id', $story->category_id)
            ->where('id', '!=', $story->id)
            ->take(5)
            ->get();

        return view('stories.show', compact('story', 'relatedStories'));
    }

    /**
     * Tra cứu từ điển Hán-Việt & Thuật ngữ truyện
     */
    public function glossaryLookup(Request $request)
    {
        $term = trim($request->query('term', ''));
        if (!$term) {
            return response()->json(null);
        }

        $glossary = \Illuminate\Support\Facades\DB::table('glossary_terms')
            ->where('term', 'like', "%{$term}%")
            ->orWhere('han_viet', 'like', "%{$term}%")
            ->first();

        return response()->json($glossary);
    }
}
