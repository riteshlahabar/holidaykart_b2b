<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\FrontendTheme;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Services\HomePage;

class HomeController extends Controller
{
    public function index(HomePage $home): View
    {
        return view(FrontendTheme::homeView(), $home->data());
    }
}
