aData= {}
$("#produit").autocomplete({
	source: function(request, response){
		$.ajax({
			url:'http://localhost/dashboard/projets/SITE/FIN/motema/auto/server.php',
			type:'POST',
			dataType: 'json',
			success:function(data){
				aData= $.map(data,function(value,key){
					return {
						id:value.id,
						label: value.productName
					};
				});
				var results = $.ui.autocomplete.filter(aData, request.term);
				response(results); 
			}
		})
	},

select:function(event, ui){
	
}
});

