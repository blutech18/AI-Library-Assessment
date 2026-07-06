<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AiCatalogStatsResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'metrics' => $this->resource['metrics'],
            'queue' => $this->resource['queue'],
            'latest' => $this->resource['latest'],
            'recently_processed' => $this->resource['recently_processed'],
            'selectable_books' => $this->resource['selectable_books'] ?? [],
        ];
    }
}
