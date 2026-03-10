/**
 * ilGhera Contributo RAEE for WooCommerce - Admin Scripts
 *
 * @author ilGhera
 * @package ilghera-contributo-raee-for-woocommerce
 * @since 1.0.0
 */

(function($) {
	'use strict';

	/**
	 * Rate form handling
	 */
	var RateForm = {
		init: function() {
			this.bindEvents();
		},

		bindEvents: function() {
			$('#icrfw-rate-form').on('submit', this.handleSubmit.bind(this));
			$('.icrfw-edit-rate').on('click', this.handleEdit.bind(this));
			$('.icrfw-delete-rate').on('click', this.handleDelete.bind(this));
			$('#icrfw-rate-cancel').on('click', this.handleCancel.bind(this));
		},

		handleSubmit: function(e) {
			e.preventDefault();

			var $form = $(e.target);
			var $submit = $form.find('#icrfw-rate-submit');
			var data = {
				action: 'icrfw_save_rate',
				nonce: icrfwData.nonce,
				rate_id: $('#icrfw-rate-id').val(),
				category: $('#icrfw-rate-category').val(),
				subcategory: $('#icrfw-rate-subcategory').val(),
				description: $('#icrfw-rate-description').val(),
				rate: $('#icrfw-rate-value').val(),
				consortium: $('#icrfw-rate-consortium').val(),
				effective_date: $('#icrfw-rate-effective-date').val(),
				expiry_date: $('#icrfw-rate-expiry-date').val()
			};

			$submit.prop('disabled', true).text('Salvataggio...');

			$.post(icrfwData.ajaxURL, data, function(response) {
				if (response.success) {
					location.reload();
				} else {
					alert(response.data.message || 'Errore durante il salvataggio.');
					$submit.prop('disabled', false).text('Salva tariffa');
				}
			}).fail(function() {
				alert('Errore di connessione.');
				$submit.prop('disabled', false).text('Salva tariffa');
			});
		},

		handleEdit: function(e) {
			var $button = $(e.currentTarget);
			var rate = $button.data('rate');

			$('#icrfw-rate-id').val(rate.id);
			$('#icrfw-rate-category').val(rate.category);
			$('#icrfw-rate-subcategory').val(rate.subcategory);
			$('#icrfw-rate-description').val(rate.description);
			$('#icrfw-rate-value').val(rate.rate);
			$('#icrfw-rate-consortium').val(rate.consortium);
			$('#icrfw-rate-effective-date').val(rate.effective_date);
			$('#icrfw-rate-expiry-date').val(rate.expiry_date);

			$('#icrfw-rate-submit').text('Aggiorna tariffa');
			$('#icrfw-rate-cancel').show();

			$('html, body').animate({
				scrollTop: $('.icrfw-rate-form-container').offset().top - 50
			}, 300);
		},

		handleDelete: function(e) {
			var $button = $(e.currentTarget);
			var rateId = $button.data('rate-id');

			if (!confirm('Sei sicuro di voler eliminare questa tariffa?')) {
				return;
			}

			$button.prop('disabled', true);

			$.post(icrfwData.ajaxURL, {
				action: 'icrfw_delete_rate',
				nonce: icrfwData.nonce,
				rate_id: rateId
			}, function(response) {
				if (response.success) {
					$button.closest('tr').fadeOut(300, function() {
						$(this).remove();
					});
				} else {
					alert(response.data.message || 'Errore durante l\'eliminazione.');
					$button.prop('disabled', false);
				}
			}).fail(function() {
				alert('Errore di connessione.');
				$button.prop('disabled', false);
			});
		},

		handleCancel: function() {
			$('#icrfw-rate-form')[0].reset();
			$('#icrfw-rate-id').val('');
			$('#icrfw-rate-submit').text('Salva tariffa');
			$('#icrfw-rate-cancel').hide();
		}
	};

	/**
	 * Product quick edit
	 */
	var QuickEdit = {
		init: function() {
			this.bindEvents();
		},

		bindEvents: function() {
			// Populate quick edit field with current value
			$('#the-list').on('click', '.editinline', this.populateQuickEdit.bind(this));
		},

		populateQuickEdit: function(e) {
			var $row = $(e.currentTarget).closest('tr');
			var postId = $row.attr('id').replace('post-', '');
			var $categoryBadge = $row.find('.icrfw-category-badge');
			var category = $categoryBadge.length ? $categoryBadge.data('category') : '';

			// Wait for quick edit to load
			setTimeout(function() {
				var $quickEdit = $('#edit-' + postId);
				if ($quickEdit.length) {
					$quickEdit.find('select[name="_icrfw_category"]').val(category);
				}
			}, 100);
		}
	};

	/**
	 * Product RAEE tab
	 */
	var ProductTab = {
		init: function() {
			this.bindEvents();
		},

		bindEvents: function() {
			$('#_icrfw_category').on('change', this.updateRateDisplay.bind(this));
		},

		updateRateDisplay: function() {
			// Rate display will be updated on page reload after save
			// This could be enhanced with AJAX to show live rate preview
		}
	};

	/**
	 * UI Components initialization
	 */
	var UIComponents = {
		init: function() {
			this.initTzCheckbox();
		},

		initTzCheckbox: function() {
			if ($.fn.tzCheckbox) {
				$('.icrfw-settings input[type="checkbox"]').tzCheckbox({
					labels: ['On', 'Off']
				});
			}
		}
	};

	/**
	 * Initialize on document ready
	 */
	$(document).ready(function() {
		RateForm.init();
		QuickEdit.init();
		ProductTab.init();
		UIComponents.init();
	});

})(jQuery);
