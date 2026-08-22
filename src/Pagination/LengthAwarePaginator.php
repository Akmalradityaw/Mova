<?php

namespace Mova\Pagination;

use Mova\Database\QueryBuilder;

class LengthAwarePaginator
{
    protected array $items;
    protected int $total;
    protected int $perPage;
    protected int $currentPage;
    protected string $path;
    protected array $query;

    public function __construct(array $items, int $total, int $perPage, int $currentPage, string $path = '/', array $query = [])
    {
        $this->items = $items;
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = max(1, $currentPage);
        $this->path = rtrim($path, '/');
        $this->query = $query;
    }

    public function items(): array
    {
        return $this->items;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function currentPage(): int
    {
        return $this->currentPage;
    }

    public function lastPage(): int
    {
        return $this->perPage > 0 ? (int) ceil($this->total / $this->perPage) : 1;
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage() < $this->lastPage();
    }

    public function hasMorePagesForView(): bool
    {
        return $this->currentPage() * $this->perPage < $this->total;
    }

    public function nextPageUrl(): ?string
    {
        if (!$this->hasMorePages()) {
            return null;
        }

        return $this->url($this->currentPage + 1);
    }

    public function previousPageUrl(): ?string
    {
        if ($this->currentPage <= 1) {
            return null;
        }

        return $this->url($this->currentPage - 1);
    }

    public function url(int $page): string
    {
        $params = array_merge($this->query, ['page' => $page]);

        return $this->path . '?' . http_build_query($params);
    }

    public function links(int $adjacent = 3): string
    {
        if ($this->total <= $this->perPage) {
            return '';
        }

        $html = '<nav class="flex justify-center"><ul class="inline-flex items-center">';

        if ($this->currentPage > 1) {
            $html .= '<li><a href="' . $this->url($this->currentPage - 1) . '" class="mr-3">← Prev</a></li>';
        }

        $start = max(1, $this->currentPage - $adjacent);
        $end = min($this->lastPage(), $this->currentPage + $adjacent);

        if ($start > 1) {
            $html .= '<li><a href="' . $this->url(1) . '">1</a></li>';
            if ($start > 2) {
                $html .= '<li>…</li>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            if ($i === $this->currentPage) {
                $html .= '<li class="font-bold text-emerald">' . $i . '</li>';
            } else {
                $html .= '<li><a href="' . $this->url($i) . '">' . $i . '</a></li>';
            }
        }

        if ($end < $this->lastPage()) {
            if ($end < $this->lastPage() - 1) {
                $html .= '<li>…</li>';
            }
            $html .= '<li><a href="' . $this->url($this->lastPage()) . '">' . $this->lastPage() . '</a></li>';
        }

        if ($this->hasMorePages()) {
            $html .= '<li><a href="' . $this->url($this->currentPage + 1) . '" class="ml-3">Next →</a></li>';
        }

        $html .= '</ul></nav>';

        return $html;
    }
}
