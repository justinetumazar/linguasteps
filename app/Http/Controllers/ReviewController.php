<?php

namespace App\Http\Controllers;

use App\Services\PageData;
use Illuminate\Contracts\View\View;

class ReviewController extends Controller
{
    public function __invoke(PageData $pages): View
    {
        return view('page', ['component' => 'ReviewPage', 'title' => 'Review', 'data' => $pages->review()]);
    }
}
