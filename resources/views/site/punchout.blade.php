@extends('site.template')

@section('content')

<section class="first">
	<div class="wrapper wrapper-default">
		<h2>@lang('cart.title')</h2>
		<p data-cart-products>@lang('cart.intro')</p>
		<p class="hidden" data-cart-no-products>@lang('cart.intro_no_products')</p>

		<div class="paper" data-type-receipt url-receipt="{{ route('cart-items') }}" data-cart-products></div>
		<p data-cart-products>@lang('cart.punchout_intro')</p>

		<div class="paper" data-cart-products>
			<div class="col"></div>
			<div class="col">
				<button 
					class="submit"
					data-form-contents-url="{{ route('punchout.form.contents') }}"
					onclick="cart.punchout(event)">
					@lang('cart.labels.punchout')
				</button>
			</div>
		</div>
	</div>
</section>

<form method="POST" action="{{ session('return_url') }}" id="punchout-form" class="hidden"></form>

@stop