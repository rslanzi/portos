<?php

declare(strict_types=1);

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Contracts\View\Factory;

Route::get('/', fn (): Factory|View => view('welcome'));
