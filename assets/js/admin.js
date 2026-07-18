/**
 * AI Action Guard admin scripts (MVP).
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a.button-primary[href*="aag_approve"], a.button[href*="aag_reject"], a.button[href*="aag_undo"]');
		if (!link) {
			return;
		}
		var isUndo = link.href.indexOf('aag_undo') !== -1;
		var message = isUndo
			? 'Undo this approved action?'
			: 'Confirm this decision?';
		if (!window.confirm(message)) {
			event.preventDefault();
		}
	});
})();
