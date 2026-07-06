<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Public marketing pages. The services catalogue lives in config/marketing.php
 * so the home cards, the services page and the contact dropdown stay in sync.
 */
class PageController extends Controller
{
    public function home(): View
    {
        return view('pages.home');
    }

    public function services(): View
    {
        return view('pages.services');
    }
}
