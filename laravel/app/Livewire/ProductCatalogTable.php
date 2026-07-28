<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Livewire wrapper around the products catalog table.
 *
 * - Search via ?q= (case-insensitive LIKE on name_en).
 * - Paginates 25 per page, ordered by category then name_en.
 */
class ProductCatalogTable extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Reset pagination whenever the search term changes so the user
     * lands on page 1 of the new result set.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    #[Computed]
    public function products()
    {
        $query = Product::query()
            ->select(['id', 'name_en', 'category', 'base_unit', 'price_bdt', 'price_unit']);

        if ($this->search !== '') {
            $like = '%' . $this->search . '%';
            $query->whereRaw('LOWER(name_en) LIKE ?', [strtolower($like)]);
        }

        return $query
            ->orderBy('category')
            ->orderBy('name_en')
            ->paginate(25);
    }

    public function render(): View
    {
        return view('livewire.product-catalog-table');
    }
}
