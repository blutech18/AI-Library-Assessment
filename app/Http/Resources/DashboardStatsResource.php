<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardStatsResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'total_books' => $this->resource['total_books'],
            'active_borrows' => $this->resource['active_borrows'],
            'overdue_count' => $this->resource['overdue_count'],
            'top_genres' => $this->resource['top_genres'],
            'fines' => $this->resource['fines'],
            'stock_overview' => $this->resource['stock_overview'],
        ];
    }
}
