<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Repositories\ProductRepository;
use Carbon\Carbon;


class DashboardController extends Controller
{   
    /**
     * Display the dashboard.
     *
     * @param ProductRepository $productRepository
     * @return \Illuminate\View\View
    */

    public function index(ProductRepository $productRepository)
    {
        $user = Auth::user();

        // $products = $productRepository->getProductsByUser($user->id);
        $countCat = $productRepository->countDistinctCategories($user->id);
        $countProd = $productRepository->countProducts($user->id);

        $logo = '/img/clients/' . $user->url . '/logo.png';
        if (!file_exists(public_path($logo))) {
            $logo = '/img/logo-mail-tiny.png';
        }

        $expire = $user->real_paid 
            ? $user->created_at->copy()->addDays(365)
            : $user->created_at->copy()->addDays(14);

        $difference = (int) Carbon::today()->diffInDays(Carbon::parse($expire), false);

        $userData = (object)[
            'name' => $user->name,
            'brand' => $user->brand,
            'lang' => $user->default_lang,
            'email' => $user->email,
            'phone' => $user->phone,
            'date' => $user->created_at,
            'is_order' => $user->is_order,
            'can_order' => $user->can_order, // Bunlardan biri normal için diğeri paket için kullanılacak şimdilik can paket için!
            'orderColor' => $user->is_order ? 'text-success' : 'text-danger',
            'logo' => $logo,
            'paid' => $user->real_paid,
            'expire' => $expire,
            'diff' => $difference,
        ];

        return view('dashboard.dashboard', compact('countProd', 'countCat', 'userData'));
    }

}
