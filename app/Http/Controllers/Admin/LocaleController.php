<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('app.supported_locales')), 404);

        session(['locale' => $locale]);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }

    public function switch(Request $request, string $locale)
    {
        return $this->__invoke($request, $locale);
    }
}