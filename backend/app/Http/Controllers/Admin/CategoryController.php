<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function search(Request $request)
    {
        $search = (string) $request->get('q', '');

        return Category::where('title', 'like', "%{$search}%")
            ->limit(10)
            ->get()
            ->map(fn ($cat) => [
                'value' => $cat->id,
                'text'  => $cat->title,
            ]);
    }
}
