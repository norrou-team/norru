// Header jQuery handlers extracted to avoid inline scripts in the head.
// Depends on jQuery being available. Included with defer after jQuery.

(function($){
    $(function(){
        // Click handler for favoris / comparer when not logged in
        $('.icon.favoris, .icon.comparer').on('click', function(e){
            try{
                if (typeof isLoggedIn === 'undefined' || !isLoggedIn) {
                    e.preventDefault();
                    var message = $(this).data('error') || 'Veuillez vous connecter.';
                    $.post('flash_message.php', { error_message: message }, function(){
                        location.reload();
                    });
                }
            }catch(err){
                console && console.error && console.error('header-handlers click error', err);
            }
        });

        // Autocomplete initialization (uses jQuery UI if present, otherwise loads it dynamically)
        try{
            // If search form not present, skip
            if ($('#searchForm').length === 0) return;

            // diagnostics: ensure jQuery UI is loaded
            if (!$.ui || !$.ui.autocomplete) {
                console.warn('jQuery UI not present initially; dynamic loader will attempt to load it.');
            }

            $('#searchForm').on('submit', function(event){
                event.preventDefault();
                var keyword = $('#q').val();
                if (keyword) {
                    window.location.href = 'search-results.php?keyword=' + encodeURIComponent(keyword);
                }
            });

            function initAutocomplete(){
                if (typeof $.fn.autocomplete !== 'function') {
                    console.warn('initAutocomplete: $.fn.autocomplete not available');
                    return;
                }
                $('#q').autocomplete({
                    source: function(request, response){
                        $.ajax({
                            url: 'autocomplete.php',
                            dataType: 'json',
                            data: { keyword: request.term },
                            success: function(data){ response(data); },
                            error: function(xhr, status, err){ console.error('autocomplete ajax error', status, err); response([]); }
                        });
                    },
                    minLength: 2,
                    select: function(event, ui){
                        var item = ui.item || {};
                        var url = '';
                        try{
                            if (item.type === 'product') {
                                url = 'boutique/detail.php?id=' + (item.boutique_id || '') + '&proprietaire=' + (item.id_proprietaire || '') + '&boutique=' + encodeURIComponent(item.nom_boutique || '') + '&id=' + (item.id || '');
                            } else if (item.type === 'sub_category') { url = 'sub-category-details.php?id=' + item.id; }
                            else if (item.type === 'category') { url = 'category-details.php?id=' + item.id; }
                            else if (item.type === 'top_category') { url = 'top-category-details.php?id=' + item.id; }
                            else if (item.type === 'boutique') { url = 'boutique-details.php?id=' + item.id; }
                            if (url) window.location.href = url;
                        }catch(ex){ console.error('autocomplete select error', ex); }
                    },
                    focus: function(event, ui){ event.preventDefault(); }
                }).autocomplete('instance')._renderItem = function(ul, item){
                    var image = '';
                    switch(item.type){
                        case 'product': image = item.image ? '<img src="boutique/admin_fin/assets/uploads//' + item.image + '" class="autocomplete-image">' : ''; break;
                        case 'sub_category': image = item.image ? '<img src="boutique/admin_fin/assets/uploads/sub_categories/' + item.image + '" class="autocomplete-image">' : ''; break;
                        case 'category': image = item.image ? '<img src="boutique/admin_fin/assets/uploads/image_mid_cat/' + item.image + '" class="autocomplete-image">' : ''; break;
                        case 'top_category': image = item.image ? '<img src="boutique/admin_fin/assets/uploads/' + item.label + '/' + item.image + '" class="autocomplete-image">' : ''; break;
                        case 'boutique': image = item.image ? '<img src="boutique/admin_fin/assets/uploads/logo/' + item.label + '/' + item.image + '" class="autocomplete-image">' : ''; break;
                        default: image = '';
                    }
                    var label = item.label || item.value || '';
                    var url = '#';
                    if (item.type === 'product') url = 'boutique/detail.php?id=' + (item.boutique_id || '') + '&proprietaire=' + (item.id_proprietaire || '') + '&boutique=' + encodeURIComponent(item.nom_boutique || '') + '&id=' + (item.id || '');
                    else if (item.type === 'sub_category') url = 'sub-category-details.php?id=' + item.id;
                    else if (item.type === 'category') url = 'category-details.php?id=' + item.id;
                    else if (item.type === 'top_category') url = 'top-category-details.php?id=' + item.id;
                    else if (item.type === 'boutique') url = 'boutique-details.php?id=' + item.id;
                    return $("<li>").append("<div><a href='" + url + "'>" + image + "<span>" + label + "</span></a></div>").appendTo(ul);
                };

            // If autocomplete is ready, init, else try to load jQuery UI dynamically
            if (typeof $.fn.autocomplete === 'function') {
                initAutocomplete();
            } else {
                console.log('jQuery UI not present; attempting to load dynamically');
                if (!document.querySelector('link[href*="jquery-ui"]')){
                    var link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css'; document.head.appendChild(link);
                }
                $.getScript('https://code.jquery.com/ui/1.12.1/jquery-ui.min.js')
                  .done(function(){ console.log('jQuery UI loaded dynamically'); initAutocomplete(); })
                  .fail(function(){ console.error('Failed to load jQuery UI dynamically'); });
            }

        }catch(e){ console.error('autocomplete init error', e); }

    });
})(jQuery);
