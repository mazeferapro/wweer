self.addEventListener('push', (event) => {
	if (!(self.Notification && self.Notification.permission === 'granted'))
		return;

	if (event.data) data = event.data.json();

	event.waitUntil(
		self.registration.showNotification(data.title || 'New notification', {
			body: data.message || 'New notification received',
			icon: data.icon || '/img/ember.ico',
			data: {
				id: data.id,
				url: data.url || '/notifications',
			},
		})
	);
});

self.addEventListener('notificationclick', function (event) {
	event.notification.close();
	fetch(`/api/notifications/read?nid=${event.notification.data.id}`, {
		method: 'POST',
	});
	clients.openWindow(event.notification.data.url);
});

/**
 * Unsubscribe from notifications when signing out.
 */
self.addEventListener('fetch', (event) => {
	if (
		event.request.method === 'POST' &&
		event.request.url ===
			self.location.protocol + '//' + self.location.hostname + '/auth'
	)
		self.registration.pushManager.getSubscription().then((subscription) => {
			if (subscription !== null) subscription.unsubscribe();
		});
});
