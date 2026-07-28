<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AppBrand extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return <<<'HTML'
            <a href="/" wire:navigate class="inline-flex items-center gap-2.5 focus:outline-none" aria-label="Smart Grocery List Maker — home">
                <span aria-hidden="true" class="grid place-items-center w-9 h-9 rounded-box bg-primary text-primary-content shadow-sm">
                    <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 7h14l-1.4 11.2a2 2 0 0 1-2 1.8h-7.2a2 2 0 0 1-2-1.8L5 7Z"/>
                        <path d="M9 7a3 3 0 1 1 6 0"/>
                    </svg>
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="font-display text-lg font-semibold tracking-tight">Smart Grocery</span>
                    <span class="text-[0.65rem] uppercase tracking-[0.18em] text-base-content/60">List Maker</span>
                </span>
            </a>
        HTML;
    }
}
