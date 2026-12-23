<?php

namespace App\Http\Controllers;

use App\Services\PageData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __invoke(string $key, Request $request, PageData $pages): View
    {
        $data = $pages->quiz($key, $request->boolean('listening'));

        return view('page', ['component' => 'QuizPage', 'title' => "Quiz: {$data['title']}", 'data' => $data]);
    }
}
