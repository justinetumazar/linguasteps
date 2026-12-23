<?php

namespace App\Http\Controllers;

use App\Services\PageData;
use Illuminate\Contracts\View\View;

class LessonController extends Controller
{
    public function __invoke(string $key, PageData $pages): View
    {
        $data = $pages->lesson($key);

        return view('page', ['component' => 'LessonPage', 'title' => $data['title'], 'data' => $data]);
    }
}
