<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  ?string  $title  The page title: shown in the top bar next to
     *                          the sidebar toggle (as the page's <h1>) and in
     *                          the browser tab. Each page passes its own.
     */
    public function __construct(
        public ?string $title = null,
    ) {}

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
