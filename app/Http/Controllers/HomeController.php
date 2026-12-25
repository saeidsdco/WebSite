<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\OtherSoftware;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'clients' => Client::forHome(),
            'otherSoftware' => OtherSoftware::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
