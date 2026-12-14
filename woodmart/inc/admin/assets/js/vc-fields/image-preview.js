/* global vc, ajaxurl */
(function($) {
	'use strict';

	/**
	 * Update image preview of theme elements in the WPBakery backend editor (WPBakery 9.1+).
	 * WPBakery updates the preview only for the "image" param of the default "Single Image" element.
	 */
	var elements = {
		woodmart_image: 'img_id'
	};

	if (typeof vc === 'undefined' || !vc.atts || !vc.atts.attach_image || typeof vc.atts.attach_image.updateImage !== 'function') {
		return;
	}

	var attachImage = vc.atts.attach_image;
	var originalRender = attachImage.render;

	attachImage.render = function(param, value) {
		var result = originalRender.apply(this, arguments);

		if (!this.model || elements[this.model.get('shortcode')] !== param.param_name) {
			return result;
		}

		// Initial editor load: the data is requested by WPBakery in one batch request on window load.
		if (!attachImage.isParse) {
			if (value) {
				vc.backendEditorParamsAjaxStorage = vc.backendEditorParamsAjaxStorage || {};
				vc.backendEditorParamsAjaxStorage[this.model.id] = {
					action   : 'get_attach_image',
					source   : 'media_library',
					paramName: param.param_name,
					value    : value,
					postId   : window.vc_post_id
				};
			}

			return result;
		}

		var $thumbnail = this.$el.find('.attachment-thumbnail[data-name="' + param.param_name + '"]');

		if (!$thumbnail.length) {
			return result;
		}

		if (!value) {
			attachImage.updateImage($thumbnail, {
				image_src  : '',
				image_alt  : '',
				image_label: ''
			});

			return result;
		}

		$.ajax({
			type    : 'POST',
			url     : ajaxurl,
			data    : {
				action  : 'wpb_single_image_data',
				params  : {
					image : value,
					source: 'media_library'
				},
				postId  : window.vc_post_id,
				_vcnonce: window.vcAdminNonce
			},
			dataType: 'json'
		}).done(function(response) {
			if (response && response.success) {
				attachImage.updateImage($thumbnail, response.data);
			}
		});

		return result;
	};
})(jQuery);
