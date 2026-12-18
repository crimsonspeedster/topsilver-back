<?php
namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 * */

class TaxonomyResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'title' => $this->title,
            'overhead' => $this->overhead,
            'description' => $this->description,
            'content' => $this->content,
            'media' => new MediaResource($this->getFirstMedia('media')),
            'banner' => new MediaResource($this->getFirstMedia('banner')),
            'seo_block' => $this->relationLoaded('seoBlock')
                ? new SeoBlockResource($this->seoBlock)
                : null,
        ];
    }
}
