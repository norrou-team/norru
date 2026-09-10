// assets/js/analytics.js
// Small helper to send analytics events to the server.
(function(window){
    // Use absolute path so pages under nested paths resolve correctly
    const endpoint = '/ajax_track_event.php';

    function send(event) {
        try {
            const payload = JSON.stringify(event);
            // Prefer sendBeacon for unload-safe events
            if (navigator.sendBeacon && (event.unload || event.event_type === 'page_view')) {
                const blob = new Blob([payload], {type: 'application/json'});
                navigator.sendBeacon(endpoint, blob);
                return Promise.resolve({ok:true});
            }
            return fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: payload,
                keepalive: true
            }).then(r => r.json()).catch(e => ({success:false,error:e.message}));
        } catch (e) {
            return Promise.resolve({success:false,error:e.message});
        }
    }

    window.EVANTO_Analytics = {
        track: function(opts) {
            if (!opts || !opts.event_type) return Promise.resolve({success:false,error:'missing_event_type'});
            const event = Object.assign({}, opts);
            // Do not attempt fragile session parsing here; server will use the PHP session cookie if needed.
            event.session_id = event.session_id || null;
            event.user_agent = navigator.userAgent;
            event.ip_address = null;
            event.created_at = new Date().toISOString();
            return send(event);
        }
    };
})(window);
