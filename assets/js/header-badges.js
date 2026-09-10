// Header badge/updater and small helpers (extracted from inline header)
(function(){
    // WebFont loader (small shim)
    try{
        window.WebFontConfig = { google: { families: ['Poppins:400,500,600,700,800'] } };
        (function (d) {
            var wf = d.createElement('script'), s = d.scripts[0];
            wf.src = './assets/js/webfont.js';
            wf.async = true;
            s.parentNode.insertBefore(wf, s);
        })(document);
    }catch(e){console && console.error && console.error('webfont load error', e)}

    // Badge updater
    function setBadgeFor(selector, count){
        var container = document.querySelector(selector);
        if(!container) return;
        var badge = container.querySelector('.badge-counter');
        if(count && parseInt(count) > 0){
            if(!badge){
                badge = document.createElement('span');
                badge.className = 'badge badge-counter';
                container.appendChild(badge);
            }
            badge.textContent = String(count);
        } else {
            if(badge) badge.remove();
        }
    }

    function fetchJSON(url){
        return fetch(url, { credentials: 'same-origin' }).then(function(r){ if(!r.ok) throw new Error('network'); return r.json(); });
    }

    function fetchWishlistCount(){ fetchJSON('./get_wishlist_count.php').then(function(data){ if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.favoris', data.count); }).catch(function(){}); }
    function fetchCompareCount(){ fetchJSON('./get_compare_count.php').then(function(data){ if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.comparer', data.count); }).catch(function(){}); }
    function fetchNotifyCount(){ fetchJSON('./get_notify_count.php').then(function(data){ if(data && typeof data.count !== 'undefined') setBadgeFor('#notification-link', data.count); }).catch(function(){}); }

    // Long-poll for notifications
    var _notifyLongPollAbort = false;
    function startNotifyLongPoll(lastKnown){
        if(!('fetch' in window)) return;
        _notifyLongPollAbort = false;
        var url = './get_notify_longpoll.php?last=' + (typeof lastKnown === 'number' ? lastKnown : -1) + '&_=' + Date.now();
        fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function(r){
            if(!r.ok) throw new Error('network');
            return r.json();
        }).then(function(data){
            if(_notifyLongPollAbort) return;
            if(data && typeof data.count !== 'undefined'){
                var newCount = parseInt(data.count) || 0;
                setBadgeFor('#notification-link', newCount);
                startNotifyLongPoll(newCount);
            } else {
                setTimeout(function(){ startNotifyLongPoll(lastKnown || -1); }, 1000);
            }
        }).catch(function(){ if(_notifyLongPollAbort) return; setTimeout(function(){ startNotifyLongPoll(lastKnown || -1); }, 3000); });
    }

    window.updateWishlistBadge = function(n){ setBadgeFor('.icon.favoris', n); };
    window.updateCompareBadge = function(n){ setBadgeFor('.icon.comparer', n); };
    window.updateNotificationBadge = function(n){ setBadgeFor('#notification-link', n); };
    window.fetchWishlistCount = fetchWishlistCount;
    window.fetchCompareCount = fetchCompareCount;
    window.fetchNotifyCount = fetchNotifyCount;

    if('fetch' in window){
        try{ fetchWishlistCount(); }catch(e){}
        try{ fetchCompareCount(); }catch(e){}
        try{ fetchNotifyCount(); }catch(e){}
        try{ startNotifyLongPoll(); }catch(e){}
    }

    if(window.jQuery){
        jQuery(document).ajaxSuccess(function(event, xhr, settings){
            try{
                var url = (settings && settings.url) ? settings.url : settings;
                if(typeof url !== 'string') return;
                if(url.indexOf('add_to_compare_ajax.php') !== -1){
                    var data = {};
                    try{ data = JSON.parse(xhr.responseText || '{}'); }catch(e){}
                    if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.comparer', data.count);
                    else fetchCompareCount();
                }
                if(url.indexOf('add_to_wishlist_ajax.php') !== -1){
                    var data = {};
                    try{ data = JSON.parse(xhr.responseText || '{}'); }catch(e){}
                    if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.favoris', data.count);
                    else fetchWishlistCount();
                }
                if(url.indexOf('mark_as_read') !== -1 || url.indexOf('mark_notification_read') !== -1 || url.indexOf('send_message') !== -1 || url.indexOf('ajax_load_messages') !== -1 || url.indexOf('notification') !== -1){
                    try{ fetchNotifyCount(); }catch(e){}
                }
            }catch(e){ console && console.error && console.error(e); }
        });
    }

    // Intercept fetch for modern modules
    try{
        if(window.fetch){
            var _origFetch = window.fetch.bind(window);
            window.fetch = function(resource, init){
                return _origFetch(resource, init).then(function(response){
                    try{
                        var urlStr = '';
                        if(typeof resource === 'string') urlStr = resource;
                        else if(resource && resource.url) urlStr = resource.url;
                        if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1 || urlStr.indexOf('add_to_compare_ajax.php') !== -1){
                            var clone = response.clone();
                            clone.json().then(function(data){
                                if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1){ if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.favoris', data.count); else fetchWishlistCount(); }
                                if(urlStr.indexOf('add_to_compare_ajax.php') !== -1){ if(data && typeof data.count !== 'undefined') setBadgeFor('.icon.comparer', data.count); else fetchCompareCount(); }
                            }).catch(function(){ if(urlStr.indexOf('add_to_wishlist_ajax.php') !== -1) fetchWishlistCount(); if(urlStr.indexOf('add_to_compare_ajax.php') !== -1) fetchCompareCount(); });
                        }
                    }catch(e){}
                    return response;
                });
            };
        }
    }catch(e){}

    try{ setInterval(function(){ fetchWishlistCount(); fetchCompareCount(); fetchNotifyCount(); }, 30000); }catch(e){}
})();
