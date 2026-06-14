<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'                   => ['required', 'string', 'max:255'],
            'email'                  => ['required', 'email', 'max:255', 'unique:merchants,email'],
            'password'               => ['required', 'string', 'min:8', 'confirmed'],
            'seller_name'            => ['required', 'string', 'max:255'],
            'seller_org_number'      => ['required', 'string', 'max:64'],
            'seller_endpoint_scheme' => ['required', 'string', 'max:16'],
            'default_currency'       => ['required', 'string', 'size:3'],
            'storefront_url'         => ['nullable', 'url'],
            'cxml_domain'            => ['nullable', 'string', 'max:64'],
            'cxml_identity'          => ['nullable', 'string', 'max:255'],
            'cxml_shared_secret'     => ['nullable', 'string', 'max:255'],
        ]);

        $merchant = new Merchant($data);
        $merchant->assignCredentials();
        $merchant->save();

        Auth::login($merchant);

        return redirect()->route('dashboard')->with('status', 'Welcome! Your API key has been generated.');
    }
}
