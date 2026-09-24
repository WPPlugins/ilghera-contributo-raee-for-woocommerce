(function($){
	$.fn.tzCheckbox = function(options){

		// Default On / Off labels:

		options = $.extend({
			labels : ['ON','OFF']
		},options);

		return this.each(function(){
			var originalCheckBox = $(this),
				labels = [],
				updating = false;

			// Checking for the data-on / data-off HTML5 data attributes:
			if(originalCheckBox.data('on')){
				labels[0] = originalCheckBox.data('on');
				labels[1] = originalCheckBox.data('off');
			}
			else labels = options.labels;

			// Creating the new checkbox markup:
			var checkBox = $('<span>',{
				class	: 'tzCheckBox '+(this.checked?'checked':''),
				html:	'<span class="tzCBContent">'+labels[this.checked?0:1]+
						'</span><span class="tzCBPart"></span>'
			});

			// Inserting the new checkbox, and hiding the original:
			checkBox.insertAfter(originalCheckBox.hide());

			// Update UI based on checkbox state
			function updateUI(isChecked) {
				if (isChecked) {
					checkBox.addClass('checked');
				} else {
					checkBox.removeClass('checked');
				}
				checkBox.find('.tzCBContent').html(labels[isChecked?0:1]);
			}

			checkBox.on('click', function(e){
				e.preventDefault();
				e.stopPropagation();

				if (updating) return;
				updating = true;

				var isChecked = !originalCheckBox.prop('checked');

				// Synchronizing the original checkbox:
				originalCheckBox.prop('checked', isChecked);
				updateUI(isChecked);

				updating = false;
			});

			// Listening for changes on the original and affecting the new one:
			originalCheckBox.on('change',function(){
				if (updating) return;
				updating = true;

				var isChecked = originalCheckBox.prop('checked');
				updateUI(isChecked);

				updating = false;
			});
		});
	};
})(jQuery);
