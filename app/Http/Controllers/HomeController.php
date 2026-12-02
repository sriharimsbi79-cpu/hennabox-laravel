<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'shades' => Catalog::shades(),
            'sizes' => Catalog::sizes(),
            'stores' => Catalog::stores(),
        ]);
    }
}
