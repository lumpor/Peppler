<?php namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Model;

class User extends Model implements AuthenticatableContract, CanResetPasswordContract {

	use Authenticatable, CanResetPassword;

	/**
	 * The database table used by the model.
	 *
	 * @var string
	 */
	protected $table = 'users';

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = [
		'name', 
		'email', 
		'password',
		'is_admin',
		'is_punchout',
		'hash',
        'email_invoice', 
        'discount', 
        'phone_number', 
        'contact_person', 
        'corporate_identity_number', 
        'tax_number', 
        'address_line_1', 
        'address_line_2',
        'address_town', 
        'address_county', 
        'address_postcode', 
        'address_country'
    ];

	/**
	 * The attributes excluded from the model's JSON form.
	 *
	 * @var array
	 */
	protected $hidden = ['password', 'remember_token'];

	public function customers() {
		return $this->where('is_admin', 0);
	}
}
