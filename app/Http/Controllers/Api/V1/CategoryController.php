<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaxonomyCollectionResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class CategoryController extends Controller
{
    public function categories()
    {
        $categories = Category::orderBy('created_at', 'asc')
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($category) => $category->parent_id ?? 0);

        $buildTree = function ($parentId) use (&$buildTree, $categories) {
            $items = $categories->get($parentId, new EloquentCollection());

            foreach ($items as $item) {
                $item->setRelation('children', $buildTree($item->id));
            }

            return $items;
        };

        return response()->json([
            'data' => TaxonomyCollectionResource::collection($buildTree(0)),
        ]);
    }
}
