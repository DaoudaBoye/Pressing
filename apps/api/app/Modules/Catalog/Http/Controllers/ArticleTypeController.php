<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Actions\SaveCatalogEntry;
use App\Modules\Catalog\Http\Requests\SaveArticleTypeRequest;
use App\Modules\Catalog\Http\Resources\ArticleTypeResource;
use App\Modules\Catalog\Models\ArticleType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class ArticleTypeController
{
    /** Types d'articles, actifs et inactifs, dans l'ordre d'affichage. */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ArticleType::class);

        return ArticleTypeResource::collection(
            ArticleType::query()->orderBy('category')->orderBy('sort_order')->orderBy('name')->get()
        );
    }

    public function store(SaveArticleTypeRequest $request, SaveCatalogEntry $save): ArticleTypeResource
    {
        return new ArticleTypeResource($save(new ArticleType, $request->validated(), 'article_type'));
    }

    public function update(SaveArticleTypeRequest $request, ArticleType $articleType, SaveCatalogEntry $save): ArticleTypeResource
    {
        return new ArticleTypeResource($save($articleType, $request->validated(), 'article_type'));
    }
}
