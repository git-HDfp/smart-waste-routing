<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Satu key untuk semua: Maps JS, Directions, Distance Matrix, Roads
    $mapKey = env('GOOGLE_MAPS_API_KEY', 'AIzaSyDq-DowRBbh4VaOXn8ztnfrZXi2HdQJYSQ');

    return view('welcome', [
        'mapApiKey'  => $mapKey,
        'dirApiKey'  => $mapKey,
        'distApiKey' => $mapKey,
        'roadsApiKey'=> $mapKey,
    ]);
});
