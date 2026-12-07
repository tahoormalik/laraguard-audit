<?php

Route::get('/invoices', 'InvoiceController@index');
Route::post('/upload', function () {
    return ['avatar' => 'required|image|max:2048'];
});
