/**
 * Header alert close button.
 *
 * Hides the alerts and remembers it for the browser session. The stored value
 * is the alerts' key, so a new or changed alert shows again.
 */
document.addEventListener("click", function (event) {
	const button = event.target.closest(".header-alerts-close");
	if (!button) {
		return;
	}

	const alerts = button.closest(".header-alerts");
	if (!alerts) {
		return;
	}

	alerts.hidden = true;

	try {
		sessionStorage.setItem(
			"backflowHeaderAlertClosed",
			alerts.dataset.alertKey || "1",
		);
	} catch (e) {
		// Storage unavailable (private mode): the alert still closes for this page.
	}
});
