<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Brands;
use App\Models\Category;

class NozzleFinderController extends Controller
{
    /** Sales WhatsApp used by product inquire buttons & cart summary. */
    public const STORE_WHATSAPP = '970592340012';

    public function index()
    {
        $brands = Brands::all();
        $categorys = Category::all();
        $storeWhatsapp = self::STORE_WHATSAPP;

        return view('stc_products.nozzle_finder', compact(
            'brands',
            'categorys',
            'storeWhatsapp'
        ));
    }
}
