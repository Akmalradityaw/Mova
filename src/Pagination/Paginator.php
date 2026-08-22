<?php

namespace Mova\Pagination;

class Paginator
{
    protected array $items;
    protected int $total;
    protected int $perPage;
    protected int $currentPage;
    protected int $lastPage;
    protected string $path;

    public function __construct(array $items, int $total, int $perPage, int $currentPage, string $path = '/')
    {
        $this->items = $items;
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = max(1, $currentPage);
        $this->lastPage = max(1, (int) ceil($total / $perPage));
        $this->path = $path;
    }

    /**
     * Get items of this page.
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * Total of all items.
     */
    public function total(): int
    {
        return $this->total;
    }

    /**
     * Number of items per page.
     */
    public function perPage(): int
    {
        return $this->perPage;
    }

    /**
     * Current page.
     */
    public function currentPage(): int
    {
        return $this->currentPage;
    }

    /**
     * Last page.
     */
    public function lastPage(): int
    {
        return $this->lastPage;
    }

    /**
     * Check if there is a previous page.
     */
    public function hasPreviousPage(): bool
    {
        return $this->currentPage > 1;
    }

    /**
     * Check if there is a next page.
     */
    public function hasNextPage(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    /**
     * Get previous page URL.
     */
    public function previousPageUrl(): ?string
    {
        if (!$this->hasPreviousPage()) return null;
        return $this->url($this->currentPage - 1);
    }

    /**
     * Get next page URL.
     */
    public function nextPageUrl(): ?string
    {
        if (!$this->hasNextPage()) return null;
        return $this->url($this->currentPage + 1);
    }

    /**
     * Generate URL for a specific page.
     */
    protected function url(int $page): string
    {
        $separator = str_contains($this->path, '?') ? '&' : '?';
        return $this->path . $separator . 'page=' . $page;
    }

    /**
     * Render HTML pagination links (Tailwind style).
     */
    public function links(): string
    {
        if ($this->lastPage <= 1) return '';

        $html = '<nav class="flex items-center justify-center gap-2 mt-6">';

        // Previous
        if ($this->hasPreviousPage()) {
            $html .= sprintf(
                '<a href="%s" class="px-3 py-1.5 bg-slate border border-slate-light rounded-lg text-sm text-slate-300 hover:text-white hover:border-emerald/30 transition-colors">&larr; Prev</a>',
                $this->previousPageUrl()
            );
        }

        // Page numbers
        for ($i = 1; $i <= $this->lastPage; $i++) {
            if ($i === $this->currentPage) {
                $html .= sprintf(
                    '<span class="px-3 py-1.5 bg-emerald text-white rounded-lg text-sm font-medium">%d</span>',
                    $i
                );
            } else {
                $html .= sprintf(
                    '<a href="%s" class="px-3 py-1.5 bg-slate border border-slate-light rounded-lg text-sm text-slate-300 hover:text-white hover:border-emerald/30 transition-colors">%d</a>',
                    $this->url($i),
                    $i
                );
            }
        }

        // Next
        if ($this->hasNextPage()) {
            $html .= sprintf(
                '<a href="%s" class="px-3 py-1.5 bg-slate border border-slate-light rounded-lg text-sm text-slate-300 hover:text-white hover:border-emerald/30 transition-colors">Next &rarr;</a>',
                $this->nextPageUrl()
            );
        }

        $html .= '</nav>';

        return $html;
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'data' => $this->items,
            'total' => $this->total,
            'per_page' => $this->perPage,
            'current_page' => $this->currentPage,
            'last_page' => $this->lastPage,
        ];
    }
}