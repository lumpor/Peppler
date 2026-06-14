<?php

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It's a breeze. Simply tell Laravel the URIs it should respond to
| and give it the controller to call when that URI is requested.
|
*/

/*
	CSV
*/

/*Route::get('csv', function() {
	return 'test';
	return File::get(public_path() . '/csv/index.php');
});*/

Route::get('csv', function() {
	// return 'test';
	return view('csv.index');
});

//Route::get('/postal', [ 'as' => 'postal', 'uses' => 'AppController@test' ]);

/*
 * Internal site
 */

Route::domain('internal.chemtronica.com')->group(function () {	// Live domain
// Route::domain('internal.chemtronica.ccapps.se')->group(function () {	// CCapps domain
// Route::domain('internal.chemtronica.local')->group(function () {	// Local domain
	Route::get('/', [ 'as' => 'start', 'uses' => 'InternalController@login_get' ])->middleware('auth.basic');
});
	
/* 
 * Routes - Site 
 */

if(!php_sapi_name() === 'cli' OR !defined('STDIN')){

	if (strpos($_SERVER['SERVER_NAME'], 'chemtronica.se') > -1) {
		\App::setLocale('sv');
		// \Helper::setCurrency('SEK');
	}

	// Set the currency to "EUR" if the user gets to the site through "chemtronica.com"
	if (strpos($_SERVER['REQUEST_URI'], '/sv') !== false) {
		\Helper::setCurrency('SEK');
	} else { 
		// (strpos($_SERVER['SERVER_NAME'], 'chemtronica.com') > -1) {
		\Helper::setCurrency('EUR');
	}
}

Route::get('/', [ 'as' => 'start', 'uses' => 'AppController@index' ]);

Route::get('news/{slug?}', [ 'as' => 'news', 'uses' => 'AppController@news' ]);

Route::get('update_currencies', [ 'as' => 'currencies', 'uses' => 'AppController@update_currencies' ]);
// Route::get('update_currencies', [ 'as' => 'currencies', 'uses' => 'AppController@update_currency_rates' ]);
Route::get('currency/{value}', [ 'as' => 'currency', 'uses' => 'AppController@set_session_currency' ]);

Route::get('chemicals', [ 'as' => 'chemicals', 'uses' => 'AppController@chemicals' ]);
Route::get('chemicals/{any}', 'AppController@chemicals')->where('any', '.*');
Route::post('chemicals/{app?}', 'AppController@chemicals_search');
// For dev purpose if you wish to see the loading screen in dev-mode
Route::get('loading', 'AppController@loading');

Route::get('sortly/check', ['as' => 'sortly.check', 'uses' => 'AppController@sortlyCheck']);

Route::get('cart', ['as' => 'cart', 'uses' => 'AppController@cart']);
Route::get('cart/success', ['as' => 'cart_success', 'uses' => 'AppController@cart_success']);
Route::post('order', ['as' => 'order', 'uses' => 'AppController@order']);
Route::post('cart-items', ['as' => 'cart-items', 'uses' => 'AppController@cart_items']);
Route::post('cart-items-stripped', ['as' => 'cart-items-stripped', 'uses' => 'AppController@cart_items_stripped']);

Route::get('page/security-data', [ 'as' => 'page_security_data', 'uses' => 'AppController@page_security_data' ]);
Route::get('page/producers', [ 'as' => 'page_producers', 'uses' => 'AppController@page_producers' ]);
Route::get('page/chemtronica', [ 'as' => 'page_chemtronica', 'uses' => 'AppController@page_chemtronica' ]);
Route::get('page/links', [ 'as' => 'page_links', 'uses' => 'AppController@page_links' ]);
Route::get('page/faq', [ 'as' => 'page_faq', 'uses' => 'AppController@page_faq' ]);

Route::get('swab.html', [ 'as' => 'swab', 'uses' => 'AppController@swab' ]);

/*
 * Route - App
 */

Route::group(array('prefix' => '/app'), function(){
	Route::get('/', [ 'as' => 'start_app', 'uses' => 'AppController@smartphoneapp']);
	Route::get('/chemicals/{keyword?}', [ 'as' => 'chemicals_app', 'uses' => 'AppController@chemicals' ]);
	Route::post('/chemicals/{app?}', [ 'as' => 'chemicals_search_app', 'uses' => 'AppController@chemicals_search' ]);
	Route::get('cart', ['as' => 'cart_app', 'uses' => 'AppController@cart']);
	Route::get('cart/success', ['as' => 'cart_success_app', 'uses' => 'AppController@cart_success']);
	Route::post('order', ['as' => 'order_app', 'uses' => 'AppController@order']);
	Route::post('cart-items', ['as' => 'cart-items_app', 'uses' => 'AppController@cart_items']);
	Route::post('cart-items-stripped', ['as' => 'cart-items-stripped_app', 'uses' => 'AppController@cart_items_stripped']);
});

/*
 * Routes - Customer
 */


Route::get('customer/new/{auth?}', ['as' => 'customer.new', 'uses' => 'CustomerController@hash_get']);
Route::post('customer/new/{auth?}', 'CustomerController@hash_set');

Route::get('customer', ['as' => 'customer', 'uses' => 'CustomerController@index']);
Route::get('customer/login', ['as' => 'customer.login', 'uses' => 'CustomerController@login']);
Route::post('customer/login', 'CustomerAuthController@login');

Route::get('customer/logout', [ 'as' => 'logout', 'uses' => 'CustomerAuthController@logout' ]);

Route::group(['middleware' => 'auth'], function () {
	
});

/*
 * Routes - Punchout
 */
Route::match(['get', 'post'], 'punchout/login/{protocol}', [
    'as' => 'punchout.login',
    'uses' => 'PunchoutController@punchout_login'
])->where('protocol', 'oci|peppol');
Route::get('punchout', ['as' => 'punchout', 'uses' => 'PunchoutController@punchout']);
Route::post('punchout/form', ['as' => 'punchout.form.contents','uses' => 'PunchoutController@punchout_form_contents']);

/*
 * Routes - Import API (Access application)
 * Authenticated via X-API-Key header - no session/cookie auth needed.
 */
Route::get('api/v1/import/orders', 'ImportController@orders');

/*
 * Routes - Admin
 */

Route::get('admin', 'AdminController@index');

Route::get('admin/login', 'AdminController@login');
Route::post('admin/login', 'AdminAuthController@login');

Route::get('admin/logout', 'AdminAuthController@logout');

Route::group(['middleware' => 'admin'], function () {
	
	Route::group(array('prefix' => '/api/v1'), function(){
	
	});
	
	/*
	 * Admin - Article routes
	 */
	Route::get('admin/articles', 'AdminController@articles');
	Route::get('admin/articles/{action?}/{article_id?}', 'AdminController@article_object');
	Route::post('admin/articles/{action?}', 'AdminController@article_post');
	Route::put('admin/articles/{action?}/{article_id?}', 'AdminController@article_put');
	
	/*
	 * Admin - Customer routes
	 */
	Route::get('admin/customers', 'AdminController@customers');
	Route::get('admin/customers/{action?}/{customer_id?}', 'AdminController@customer_object');
	Route::post('admin/customers/{action?}', 'AdminController@customer_post');
	Route::put('admin/customers/{action?}/{customer_id?}', 'AdminController@customer_put');
	Route::post('admin/customers/reset-password/{customer_id}', 'AdminController@customer_reset_password');

	/*
	 *	Admin - Edit the user
	 */

	Route::get('admin/user/{user_id}', 'AdminController@user');
	Route::put('admin/user/{user_id}', 'AdminController@user_put');

	/*
	 * Admin - Get available languages from backend
	 */
	Route::get('admin/languages', 'AdminController@locale');
});

Route::resources([
	'auth' => 'Auth\AuthController',
	'password' => 'Auth\PasswordController',
]);

Route::get('500', function () {
    return response()->view('errors.500', [], 500);
})->name('500');;