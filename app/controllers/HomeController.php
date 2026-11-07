<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\View;

class HomeController extends Controller
{
    public function index(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
            return;
        }
        View::render('home/landing', [], false);
    }

    public function about(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
            return;
        }
        View::render('home/about', [], false);
    }
}
