var cart = {};
	cart.items = [];
	cart.total = 0;

cart.init = function() {
	cart.items = cart.get();
	cart.toggleAllButtons();
	cart.updateTotal();
	cart.receipt();

	return;
}

cart.get = function() {

	try {
		var stored = localStorage.cart;
		if (!stored) {
			localStorage.cart = JSON.stringify([]);
		}
		var parsed = JSON.parse(localStorage.cart);
		if (!Array.isArray(parsed)) {
			throw new Error('invalid');
		}
		cart.items = parsed;
	} catch (e) {
		localStorage.cart = JSON.stringify([]);
		cart.items = [];
	}

	/*
	for (var i = 0; i < cart.items.length; i++) {
		if (cart.items[i].id == "") {
			cart.items.splice(i, 1);
		}
	}
	*/

	return cart.items;
}

cart.addOrRemove = function(event, element) {

	event.stopPropagation();

	if (cart.itemInCart(element.getAttribute('data-id'))) {
		cart.removeItem(element);
	} else {
		cart.addItem(element);
	}

	cart.toggleButton(element, element.getAttribute('data-id'));
	cart.updateTotal();
}

cart.addItem = function(e) {

	var array = new Array();

	array.push({
		id: e.getAttribute('data-id'),
		amount: parseInt(document.querySelector('.amount[data-id="' + e.getAttribute('data-id') + '"]').textContent)
	});

	if (cart.get() !== null) {
		for (var i = 0; i < cart.get().length; i++) {
			array.push({ 
				id: cart.get()[i].id,
				amount: cart.get()[i].amount
			});
		}
	}
	
	localStorage.cart = JSON.stringify(array);
	cart.items = array;

	return false;
}

cart.removeItem = function(e) {
	for (var i = 0; i < cart.items.length; i++) {
		if (cart.items[i].id === e.getAttribute('data-id')) {
			cart.items.splice(i, 1);
		}
	}

	localStorage.cart = JSON.stringify(cart.items);

	cart.receipt();
	cart.updateTotal();

	return;
}

cart.updateAmount = function(event, element) {
	event.stopPropagation();

	var id = element.getAttribute('data-id');
	var amount = document.querySelectorAll('.amount[data-id="' + id + '"]');

	var currentAmount = parseInt(amount[0].textContent) || 1;

	if (element.getAttribute('data-button-amount-update') === 'add') {
		currentAmount++;
		for (var i = 0; i < amount.length; i++) {
			amount[i].innerHTML = currentAmount;
		}
	} else {
		if (currentAmount > 1) {
			currentAmount--;
			for (var i = 0; i < amount.length; i++) {
				amount[i].innerHTML = currentAmount;
			}
		}
	}

	cart.checkSortlyAvailability(id, currentAmount);

	cart.changeAmount(element, currentAmount);
	return;
}

cart.checkSortlyAvailability = function(id, qty) {
	var resultsEl = document.querySelector('[data-sortly-check-url]');
	if (!resultsEl) return;
	var url = resultsEl.getAttribute('data-sortly-check-url') + '?product_id=' + encodeURIComponent(id) + '&qty=' + qty;
	ajax.call('GET', url, null, function(request) {
		if (request.status !== 200) return;
		var data = JSON.parse(request.response);
		if (data.available === true) {
			cart.setSortlyDeliveryTime(id, '2');
			cart.clearSortlyWarning(id);
		} else if (data.available_qty > 0) {
			cart.restoreSortlyDeliveryTime(id);
			cart.showSortlyWarning(id);
		} else {
			cart.restoreSortlyDeliveryTime(id);
			cart.clearSortlyWarning(id);
		}
	});
}

cart.setSortlyDeliveryTime = function(id, value) {
	var spans = document.querySelectorAll('[data-delivery-time][data-id="' + id + '"]');
	for (var i = 0; i < spans.length; i++) {
		spans[i].textContent = value;
	}
}

cart.restoreSortlyDeliveryTime = function(id) {
	var spans = document.querySelectorAll('[data-delivery-time][data-id="' + id + '"]');
	for (var i = 0; i < spans.length; i++) {
		spans[i].textContent = spans[i].getAttribute('data-original') || '-';
	}
}

cart.showSortlyWarning = function(id) {
	var resultsEl = document.querySelector('[data-sortly-check-url]');
	var msg = resultsEl ? resultsEl.getAttribute('data-sortly-warning-msg') : '';
	var warnings = document.querySelectorAll('[data-sortly-warning][data-id="' + id + '"]');
	for (var i = 0; i < warnings.length; i++) {
		warnings[i].textContent = msg;
		warnings[i].style.display = '';
	}
	var rows = document.querySelectorAll('[data-sortly-warning-row][data-id="' + id + '"]');
	for (var i = 0; i < rows.length; i++) {
		rows[i].style.display = '';
	}
}

cart.clearSortlyWarning = function(id) {
	var warnings = document.querySelectorAll('[data-sortly-warning][data-id="' + id + '"]');
	for (var i = 0; i < warnings.length; i++) {
		warnings[i].textContent = '';
		warnings[i].style.display = 'none';
	}
	var rows = document.querySelectorAll('[data-sortly-warning-row][data-id="' + id + '"]');
	for (var i = 0; i < rows.length; i++) {
		rows[i].style.display = 'none';
	}
}

cart.changeAmount = function(element, amount) {

	var items = cart.get(),
		id = element.getAttribute('data-id');

	var found = false;
	if (items !== null) {
		for (var i = 0; i < items.length; i++) {
			console.log('[cart.changeAmount] comparing items[' + i + '].id (' + JSON.stringify(items[i].id) + ', type: ' + typeof items[i].id + ') == id (' + JSON.stringify(id) + ', type: ' + typeof id + '): ' + (items[i].id == id));
			if (items[i].id == id) {
				items[i].amount = amount;
				found = true;
			}
		}
		localStorage.cart = JSON.stringify(items);
	}

	if (document.querySelector('[data-type-receipt]')) cart.receipt();

	cart.updateTotal();

	return;
}

cart.empty = function() {
	localStorage.cart = JSON.stringify([]);
	cart.items = JSON.parse(localStorage.cart);

	cart.updateTotal();
	cart.toggleAllButtons();

	return;
}

cart.updateTotal = function() {
	cart.total = cart.items.length;

	if (cart.total === 0) {
		document.querySelector('[data-cart-total]').className = 'hidden';
	} else {
		document.querySelector('[data-cart-total]').className = 'articles';
	}

	document.querySelector('[data-cart-total]').innerHTML = cart.totalItemsInCart();

	return;
}

cart.totalItemsInCart = function() {

	var numberOfItems = 0;

	for (var i = 0; i < cart.items.length; i++) {
		numberOfItems += parseInt(cart.items[i].amount) || 0;
	}

	return numberOfItems;
}

cart.itemInCart = function(itemID) {
	for (var i = 0; i < cart.items.length; i++) {
		if (cart.items[i].id === itemID) {
			return true;
		}
	}

	return false;
}

cart.toggleAllButtons = function() {
	var buttons = document.querySelectorAll('[data-button-add-to-cart]');

	for (var i = 0; i < buttons.length; i++) {
		if (cart.itemInCart(buttons[i].getAttribute('data-id'))) {
			for (var j = 0; j < cart.items.length; j++) {
				if (cart.items[j].id == buttons[i].getAttribute('data-id')) {
					var amount = document.querySelectorAll('.amount[data-id="' + buttons[i].getAttribute('data-id') + '"]');
					for (var k = 0; k < amount.length; k++) {
						amount[k].innerHTML = cart.items[j].amount;
					}
				}
			}
			buttons[i].innerHTML = buttons[i].getAttribute('button-copy-remove');
			buttons[i].className = 'remove-from-cart';
		} else {
			buttons[i].innerHTML = buttons[i].getAttribute('button-copy-add');
			buttons[i].className = '';
		}
	}

	return;
}

cart.toggleButton = function(button, itemID) {

	if (cart.itemInCart(itemID)) {
		button.innerHTML = button.getAttribute('button-copy-remove');
		button.className = 'remove-from-cart';
	} else {
		button.innerHTML = button.getAttribute('button-copy-add');
		button.className = '';
		var amount = document.querySelectorAll('.amount[data-id="' + itemID + '"]');
		for (var i = 0; i < amount.length; i++) {
			amount[i].innerHTML = '1';
		}
	}

	return;
}

cart.orderPost = function(event, form, url) {

	event.preventDefault();

	errors.clearMessages();
	functions.removeClass(document.querySelector('loader'), 'out');

	var formData = new FormData(form);

	for (var i = 0; i < cart.items.length; i++) {
		formData.append('items[' + i + ']', JSON.stringify({ id: cart.items[i].id, amount: cart.items[i].amount }));
	}

	ajax.call('POST', url, formData, function(request) {

		if (request.status == 400) {
			errors.handle(request.response);
			functions.addClass(document.querySelector('loader'), 'out');
			return;
		}

		if(request.status >= 400){
   			window.location.href = document.querySelector('[data-type-receipt]').getAttribute('url-error');
			functions.addClass(document.querySelector('loader'), 'out');
		}

		if (request.status == 200) {
			// Visa bekräftelse
			window.location.href = document.querySelector('[data-type-receipt]').getAttribute('url-success');
			functions.addClass(document.querySelector('loader'), 'out');
		}
	});
}

cart.punchout = function(event) {
	event.preventDefault();
	functions.removeClass(document.querySelector('loader'), 'out');

	const url = event.currentTarget.getAttribute('data-form-contents-url');
	const formData = new FormData();
	for (let i = 0; i < cart.items.length; i++) {
		formData.append(`ids[${i}]`, cart.items[i].id);
		formData.append(`amount[${i}]`, cart.items[i].amount);
	}

	ajax.call('POST', url, formData, function(request) {

		if (request.status === 400) {
			errors.handle(request.response);
			functions.addClass(document.querySelector('loader'), 'out');
			return;
		}

		if (request.status === 200) {
			cart.empty();
			var submitForm = document.getElementById('punchout-form');
			submitForm.innerHTML = '';
			submitForm.insertAdjacentHTML('beforeend', request.response);
			submitForm.submit();
		}
	});
}

cart.receipt = function() {
	var receipt = document.querySelector('[data-type-receipt]');
	if (receipt) {

		if (cart.items.length === 0) {
			var hasItems = document.querySelectorAll('[data-cart-products]');
			var hasNoItems = document.querySelectorAll('[data-cart-no-products]')
			for (var i = 0; i < hasItems.length; i++) {
				functions.addClass(hasItems[i], 'hidden');
			}

			for (var i = 0; i < hasNoItems.length; i++) {
				functions.removeClass(hasNoItems[i], 'hidden');
			}
		} else {
			var formData = new FormData();
			for (var i = 0; i < cart.items.length; i++) {
				formData.append('ids[' + i + ']', cart.items[i].id);
				formData.append('amount[' + i + ']', cart.items[i].amount);
			}

			ajax.call('POST', receipt.getAttribute('url-receipt'), formData, function(request) {
				
				if (request.status == 400) {
					return false;
				}

				if (request.status == 200) {
					// Visa kvitto
					receipt.innerHTML = request.response;
					buttons.removeFromCartButtons();
					buttons.addToCartAndAmountButtons();

					if (document.querySelector('[receipt-success]')) {
						cart.empty();
						cart.updateTotal();
					}
				}
			});
		}

	}
}

// Look for delivery address checkbox

var checkboxDeliveryAddress = document.querySelector('[data-checkbox-delivery-address]');
var emptyFields = document.querySelectorAll('[data-empty-field]');
if (checkboxDeliveryAddress) {
	checkboxDeliveryAddress.addEventListener('click', function() {
		var deliveryAddressFields = document.querySelector('[data-address-delivery]');
		if (!this.checked) {
			functions.removeClass(deliveryAddressFields, 'hidden');
			for (var i = 0; i < emptyFields.length; i++) {
				functions.removeClass(emptyFields[i], 'hidden');				
			}
		} else {
			functions.addClass(deliveryAddressFields, 'hidden');
			for (var i = 0; i < emptyFields.length; i++) {
				functions.addClass(emptyFields[i], 'hidden');				
			}
		}
	});
}

var checkboxAcceptPolicy = document.querySelector('[data-checkbox-accept-policy]');
if (checkboxAcceptPolicy) {
	checkboxAcceptPolicy.addEventListener('click', function() {
		var submitButton = document.querySelector('[data-submit]');
		if (this.checked) {
			functions.removeClass(submitButton, 'disabled');
			checkboxAcceptPolicy.setAttribute('value', 'true');
		} else {
			functions.addClass(submitButton, 'disabled');
			checkboxAcceptPolicy.setAttribute('value', 'false');
		}
	});
}

// Modal with privacy policy
if (document.querySelector('[data-privacypolicy]')) {
	document.querySelector('[data-privacypolicy]').addEventListener('click', function (e) {
		document.getElementById('privacy_policy').classList.add('open');
		window.scrollTo(0, 0);
		e.preventDefault();
	
	}, false);
}

// Close modal window with 'data-dismiss' attribute or when the backdrop is clicked
document.addEventListener('click', function (e) {
	e = e || window.event;
	var target = e.target || e.srcElement;
	if ((target.hasAttribute('data-dismiss') && target.getAttribute('data-dismiss') == 'modal') || target.classList.contains('modal')) {
		var modal = document.querySelector('[class="modal open"]');
		modal.classList.remove('open');
		e.preventDefault();
	}
}, false);

// END of Modal

const isSweden = new URL(window.location.href).pathname.includes('/sv/');

var dropdownCountries = document.querySelectorAll('[data-dropdown-countries]');
if (dropdownCountries) {
	for (var i = 0; i < dropdownCountries.length; i++) {
		for (var j = 0; j < countries.data.length; j++) {
			if (dropdownCountries[i].getAttribute('selected-country') == countries.data[j]) {
				dropdownCountries[i].innerHTML += '<option value="' + countries.data[j] + '" selected>' + countries.data[j] + '</option>';
			}
			else {
				dropdownCountries[i].innerHTML += '<option value="' + countries.data[j] + '">' + countries.data[j] + '</option>';
			}
			// if (isSweden && countries.data[j] == 'Sweden') {
			// 	dropdownCountries[i].innerHTML += '<option value="' + countries.data[j] + '" selected>' + countries.data[j] + '</option>';
			// }
			// else {
			// 	if (dropdownCountries[i].getAttribute('selected-country') == countries.data[j]) {
			// 		dropdownCountries[i].innerHTML += '<option value="' + countries.data[j] + '" selected>' + countries.data[j] + '</option>';
			// 	}
			// 	else {
			// 		dropdownCountries[i].innerHTML += '<option value="' + countries.data[j] + '">' + countries.data[j] + '</option>';
			// 	}
			// }
		}
	}
}

cart.init();
