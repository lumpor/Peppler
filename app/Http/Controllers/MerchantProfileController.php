<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lets a logged-in merchant view and edit their account + seller identity, and
 * rotate their API key.
 */
class MerchantProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'merchant' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $data = $request->validate([
            'name'                   => ['required', 'string', 'max:255'],
            'email'                  => ['required', 'email', 'max:255', "unique:merchants,email,{$merchant->id}"],
            'seller_name'            => ['required', 'string', 'max:255'],
            'seller_org_number'      => ['required', 'string', 'max:64'],
            'seller_endpoint_scheme' => ['required', 'string', 'max:16'],
            'default_currency'       => ['required', 'string', 'size:3'],
            'storefront_url'         => ['nullable', 'url'],
            'cxml_domain'            => ['nullable', 'string', 'max:64'],
            'cxml_identity'          => ['nullable', 'string', 'max:255'],
            'cxml_shared_secret'     => ['nullable', 'string', 'max:255'],
        ]);

        $merchant->update($data);

        return redirect()->route('profile.edit')->with('status', 'Details updated.');
    }

    public function regenerateApiKey(Request $request): RedirectResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->user();

        $merchant->regenerateApiKey();
        $merchant->save();

        return redirect()->route('profile.edit')->with('status', 'A new API key has been generated. Update your integration.');
    }
}
