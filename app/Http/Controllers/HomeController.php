<?php

namespace App\Http\Controllers;

use App\Services\PageData;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(PageData $pages): View
    {
        return view('page', ['component' => 'HomePage', 'title' => null, 'data' => $pages->home()]);
    }
}
