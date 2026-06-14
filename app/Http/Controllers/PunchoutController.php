<?php namespace App\Http\Controllers;

use Exception;
use GuzzleHttp\Client;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\Article;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Currency;
use Illuminate\Support\Facades\URL;

use Illuminate\Support\Facades\Auth;

use Lang;
use Mail;
use Excel;
use PDF;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use SimpleXMLElement;

use function PHPSTORM_META\map;

class PunchoutController extends Controller
{

    /*
    |--------------------------------------------------------------------------
    | Welcome Controller
    |--------------------------------------------------------------------------
    |
    | This controller renders the "marketing page" for the application and
    | is configured to only allow guests. Like most of the other sample
    | controllers, you are free to modify or remove it as you desire.
    |
    */

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {

    }

    /**
     * Show the application welcome screen to the user.
     *
     * @return Response
     */

    public function punchout_login(Request $request, $protocol)
    {
        $email = $request->input('username')
            ?? $request->input('Username')
            ?? $request->input('UserName')
            ?? $request->input('USERNAME')
            ?? $request->input('USER_NAME')
            ?? $request->input('email')
            ?? $request->input('e-mail')
            ?? $request->input('Email')
            ?? $request->input('E-mail')
            ?? $request->input('EMAIL')
            ?? $request->input('E-MAIL');

        $password = $request->input('password')
            ?? $request->input('Password')
            ?? $request->input('PASSWORD');

        if (!$email || !$password) {
            Log::error('Punchout login failed: Missing credentials', ['protocol' => $protocol]);
            abort(403, 'Missing credentials');
        }

        if (!Auth::attempt(['email' => $email, 'password' => $password])) {
            // Email login failed — try matching the username against corporate_identity_number
            // Normalize both sides by stripping dashes so "556770-3912" matches "5567703912" etc.
            $normalizedInput = str_replace('-', '', $email);
            $user = \App\Models\User::all()->first(function ($u) use ($normalizedInput) {
                return str_replace('-', '', $u->corporate_identity_number ?? '') === $normalizedInput;
            });

            if (!$user || !\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
                Log::error('Punchout login failed: Invalid credentials', ['username' => $email, 'protocol' => $protocol]);
                abort(403, 'Invalid credentials');
            }

            Auth::login($user);
        }

        if (!Auth::user()->is_punchout) {
            Log::error('Punchout login failed: User not authorized for punchout', ['email' => $email, 'protocol' => $protocol]);
            Auth::logout();
            abort(403, 'User is not authorized for punchout login');
        }

        switch ($protocol) {
            case 'oci':
                self::set_oci_session($request);
                break;
            case 'peppol':
                self::set_peppol_session($request);
                break;
            default:
                Log::error('Punchout login failed: Invalid protocol', ['protocol' => $protocol, 'email' => $email]);
                throw new RuntimeException('Protocol invalid/not found');
        }
        session(['protocol' => $protocol]);

        \Helper::setUserLanguageAndCurrency();
        return redirect('/' . app()->getLocale());
    }

    private function set_oci_session($request){
        $hookUrl = $request->input('HOOK_URL');
        if (!$hookUrl) {
            Log::error('OCI punchout failed: Missing HOOK_URL');
            Auth::logout();
            abort(403, 'Missing HOOK_URL for OCI punchout');
        }

        session([
            'return_url' => $hookUrl,
            'buyer_cookie' => $request->input('BUYERCOOKIE'),
            'target' => $request->input('~TARGET'),
            'okcode' => $request->input('~OkCode'),
            'caller' => $request->input('~CALLER'),
        ]); 
    }

    private function set_peppol_session($request)
    {
        $postUrl = $request->input('post_url');
        $specId = $request->input('return_object_spec_id');

        if (!$postUrl || $specId !== 'urn:fdc:peppol.eu:poacc:trns:punch_out:3') {
            Log::error('PEPPOL punchout failed: Missing or invalid parameters', ['post_url' => $postUrl, 'spec_id' => $specId]);
            Auth::logout();
            abort(403, 'Missing post_url and/or missing/invalid return_object_spec_id for PEPPOL punchout BIS 3.0');
        }

        session([
            'return_url' => $postUrl,
            'buyer_id' => $request->input('buyer_id'),
        ]);
    }

    public function punchout()
    {
        if(Auth::check() && Auth::user()->is_punchout)
        {
            return view('site.punchout');
        }
        Log::error('Punchout access denied: User not logged in as punchout user');
        throw new RuntimeException('You are not logged in as punchout user');
    }

    public function punchout_form_contents(Request $request)
    {
        if (!isset($request->all()['ids'])) {
            return response()->json(['no ids'], 400);
        }

        $data = $this->get_product_data($request);
        $products = $data['data'];
        $amounts = array_reverse($data['amount']);

        switch(session('protocol'))
        {
            case 'oci':
                $contents = $this->form_contents_oci($products, $amounts);
                break;
            case 'peppol':
                $contents = $this->form_contents_peppol($products, $amounts);
                break;
            default:
                Log::error('Punchout form contents failed: Invalid protocol', ['protocol' => session('protocol')]);
                throw new RuntimeException('Protocol invalid/not found');
        }

        $contents['_token'] = csrf_token();
        $html = '';
        foreach ($contents as $key => $value) {
            $escapedKey = e($key);
            $escapedValue = e($value);
            $html .= "<input type=\"hidden\" name=\"{$escapedKey}\" value=\"{$escapedValue}\">";
        }

        return response($html);
    }

    private function form_contents_oci($products, $amounts)
    {
        $data = [
            // OCI Standard Headers
            'INTERFACE_VERSION' => '4.0',
            'MESSAGE_TYPE' => 'PunchOutOrderMessage',
            'FROM' => str_replace(['-', 'SE'], '', \Helper::getCustomerInformation('corporate_identity_number')),
            'TO' => '5567703912',
            'SENDER' => '5567703912',
            'USERAGENT' => 'chemtronica.com',
            'BUYERCOOKIE' => session('buyer_cookie', ''),
            // SAP-Specific Fields
            '~OkCode' => session('okcode', 'ADDI'),
            '~TARGET' => session('target', '_top'),
            '~CALLER' => session('caller', 'CTLG')
        ];

        $currency = \Helper::getCurrency();
        $total_price = 0;

        foreach ($products as $n => $article) {
            $unitPrice = \Helper::convert_price($article->price, $article->currency);
            $amount = $amounts[$n];
            $total_price += $unitPrice * $amount;
            $index = $n + 1;

            $data["NEW_ITEM-QUANTITY[$index]"] = $amount;
            $data["NEW_ITEM-UNIT[$index]"] = 'EA';
            $data["NEW_ITEM-DESCRIPTION[$index]"] = mb_substr('(' . $article->pack_size . ')' . $article->description, 0, 39);
            $data["NEW_ITEM-PRICE[$index]"] = number_format($unitPrice, 2, '.', '');
            $data["NEW_ITEM-CURRENCY[$index]"] = $currency;
            $data["NEW_ITEM-VENDORMAT[$index]"] = mb_substr($article->item_number, 0, 17);
            $data["NEW_ITEM-EXT_SCHEMA_TYPE[$index]"]  = 'UNSPSC';
            $data["NEW_ITEM-MATGROUP[$index]"] = $article->unspsc_code ?: '12352000';
            $data["NEW_ITEM-LEADTIME[$index]"] = is_numeric($article->delivery_time) ? $article->delivery_time : '';
        }

        $data['TOTAL'] = number_format($total_price, 2, '.', '');
        $data['CURRENCY'] = $currency;

        return $data;
    }

    private function form_contents_peppol($products, $amounts)
    {
        $payload = $this->get_peppol_payload_3_0_base64($products, $amounts);
        $contents = [
            'return_object_spec_id'   => 'urn:fdc:peppol.eu:poacc:bis:punch_out:3',
            'return_object_mime'      => 'application/xml',
            'return_object_encoding'  => 'UTF-8',
            'return_object_base64'    => $payload
        ];

        return $contents;
    }

    private function get_product_data(Request $request){
        $products = array();
        foreach ($request->all()['ids'] as $id) {
            $product = Product::find($id);
            array_push($products, $product);
        }

        return [
            'data' => array_reverse($products),
            'amount' => $request->all()['amount']
        ];
    }


    private function get_peppol_payload_3_0_base64($products, $amounts)
    {
        $currency = \Helper::getCurrency();
        $senderOrgNr = '5567703912';

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        // Root element
        $root = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:Catalogue-2', 'Catalogue');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $dom->appendChild($root);

        // Required headers
        $root->appendChild($dom->createElement('cbc:CustomizationID', 'urn:fdc:peppol.eu:poacc:trns:punch_out:3'));
        $root->appendChild($dom->createElement('cbc:ProfileID', 'urn:fdc:peppol.eu:poacc:bis:punch_out:3'));
        $root->appendChild($dom->createElement('cbc:ID', uniqid('CAT-', true)));
        $root->appendChild($dom->createElement('cbc:IssueDate', date('Y-m-d')));
        $root->appendChild($dom->createElement('cbc:IssueTime', date('H:i:s')));

        // Seller Party
        $providerParty = $dom->createElement('cac:ProviderParty');
        $providerEndpoint = $dom->createElement('cbc:EndpointID', $senderOrgNr);
        $providerEndpoint->setAttribute('schemeID', '0007');
        $providerParty->appendChild($providerEndpoint);
        $providerPartyLegalEntity = $dom->createElement('cac:PartyLegalEntity');
        $providerPartyLegalEntity->appendChild($dom->createElement('cbc:RegistrationName', 'Chemtronica AB'));
        $providerParty->appendChild($providerPartyLegalEntity);
        $root->appendChild($providerParty);

        // Buyer Party
        $receiverParty = $dom->createElement('cac:ReceiverParty');
        $receiverEndpoint = $dom->createElement('cbc:EndpointID', \Helper::getCleanCorporateIdentityNumber());
        $receiverEndpoint->setAttribute('schemeID', \Helper::getCorporateIdentityNumberScheme());
        $receiverParty->appendChild($receiverEndpoint);
        $receiverPartyLegalEntity = $dom->createElement('cac:PartyLegalEntity');
        $receiverPartyLegalEntity->appendChild($dom->createElement('cbc:RegistrationName', \Helper::getCustomerInformation('name')));
        $receiverParty->appendChild($receiverPartyLegalEntity);
        $root->appendChild($receiverParty);

        foreach ($products as $i => $product) {
            $catalogueLine = $dom->createElement('cac:CatalogueLine');
            $catalogueLine->appendChild($dom->createElement('cbc:ID', $i + 1));

            // RequiredItemLocationQuantity
            $requiredItemLocationQuantity = $dom->createElement('cac:RequiredItemLocationQuantity');

            //Price
            $price = $dom->createElement('cac:Price');
            $priceAmount = $dom->createElement('cbc:PriceAmount', number_format(\Helper::convert_price($product->price, $product->currency), 2, '.', ''));
            $priceAmount->setAttribute('currencyID', $currency);
            $price->appendChild($priceAmount);
            $requiredItemLocationQuantity->appendChild($price);

            $deliveryUnit = $dom->createElement('cac:DeliveryUnit');
            $delQuantity = $dom->createElement('cbc:BatchQuantity', $amounts[$i]);
            $delQuantity->setAttribute('unitCode', 'C62');
            $deliveryUnit->appendChild($delQuantity);
            $requiredItemLocationQuantity->appendChild($deliveryUnit);

            $catalogueLine->appendChild($requiredItemLocationQuantity);

            // Build Item
            $item = $dom->createElement('cac:Item');
            $item->appendChild($dom->createElement('cbc:Name', $product->description . ', ' . $product->pack_size));

            // Seller's Item ID
            $sellerItemId = $dom->createElement('cac:SellersItemIdentification');
            $sellerItemId->appendChild($dom->createElement('cbc:ID', $product->item_number));
            $item->appendChild($sellerItemId);

            // VAT / Tax Category
            $taxCategory = $dom->createElement('cac:ClassifiedTaxCategory');
            $taxCategory->appendChild($dom->createElement('cbc:ID', \Helper::getCustomerVatCode()))->setAttribute('schemeID', 'UN/ECE 5305');
            $taxCategory->appendChild($dom->createElement('cbc:Percent', number_format(\Helper::getCustomerVatPercent(), 2, '.', '')));
            $taxScheme = $dom->createElement('cac:TaxScheme');
            $taxScheme->appendChild($dom->createElement('cbc:ID', 'VAT'));
            $taxCategory->appendChild($taxScheme);
            $item->appendChild($taxCategory);

            // UNSPSC Code
            $commodityClassification = $dom->createElement('cac:CommodityClassification');
            $itemClassification = $dom->createElement('cbc:ItemClassificationCode', $product->unspsc ?: '12352000');
            $itemClassification->setAttribute('listID', 'UNSPSC');
            $commodityClassification->appendChild($itemClassification);
            $item->appendChild($commodityClassification);

            // Additional properties
            if (!empty($product->cas_number)) {
                $casProp = $dom->createElement('cac:AdditionalItemProperty');
                $casProp->appendChild($dom->createElement('cbc:Name', 'CAS Number'));
                $casProp->appendChild($dom->createElement('cbc:Value', $product->cas_number));
                $item->appendChild($casProp);
            }
            if (!empty($product->molecular_formula)) {
                $mfProp = $dom->createElement('cac:AdditionalItemProperty');
                $mfProp->appendChild($dom->createElement('cbc:Name', 'Molecular Formula'));
                $mfProp->appendChild($dom->createElement('cbc:Value', $product->molecular_formula));
                $item->appendChild($mfProp);
            }
            if (!empty($product->mfcd)) {
                $mfcdProp = $dom->createElement('cac:AdditionalItemProperty');
                $mfcdProp->appendChild($dom->createElement('cbc:Name', 'MFCD'));
                $mfcdProp->appendChild($dom->createElement('cbc:Value', $product->mfcd));
                $item->appendChild($mfcdProp);
            }

            if (is_numeric($product->delivery_time)) {
                $deliveryTimeProp = $dom->createElement('cac:AdditionalItemProperty');
                $deliveryTimeProp->appendChild($dom->createElement('cbc:Name', 'Delivery Time'));
                $deliveryTimeProp->appendChild($dom->createElement('cbc:Value', "{$product->delivery_time} days"));
                $item->appendChild($deliveryTimeProp);
            }

            // Append Item after RequiredItemLocationQuantity
            $catalogueLine->appendChild($item);

            $root->appendChild($catalogueLine);
        }

        return base64_encode($dom->saveXML());
    }
}
