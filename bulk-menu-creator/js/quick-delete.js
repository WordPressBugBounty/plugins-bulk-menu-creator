jQuery(document).ready(function($){

	// deleted button would lose focus and keyboard users would start from the top of the page again
	function moveFocus( $deleted ){
		let $next = $deleted.last().nextAll('.menu-item:not(.deleting)').first();
		if( ! $next.length ){
			$next = $deleted.first().prevAll('.menu-item:not(.deleting)').first();
		}
		if( $next.length ){
			$next.find('.quick-delete').trigger('focus');
		}else{
			$('#menu-name').trigger('focus');
		}
	}

	function renderQuickDeleteButton(){
		$('#menu-to-edit .menu-item').each(function( i, el ){
			if( $(el).find('.quick-delete').length == 0 ){
				$('<button/>', {
					type: 'button',
					class: 'quick-delete',
					title: emi_data.bulk_delete_button,
					click: function(e){
						e.preventDefault();
						// second click would change depth of subitems again
						if( $(el).hasClass('deleting') ) return;
						let $children = $(el).childMenuItems();
						let $deleted = $(el);
						if( $children.length ){
							if( confirm( emi_data.bulk_delete ) ){
								$deleted = $deleted.add( $children );
								wpNavMenu.removeMenuItem( $(el) );
								$children.each(function( j, child ){
									wpNavMenu.removeMenuItem( $(child) );
								});
							}else{
								wpNavMenu.removeMenuItem( $(el) );
							}
						}else{
							wpNavMenu.removeMenuItem( $(el) );
						}
						moveFocus( $deleted );
					},
				})
				.html(`<span class="screen-reader-text">${emi_data.bulk_delete_button}</span>`)
				.insertBefore( $(el).find('.item-controls .item-type') );
			}
		});
		$(document).trigger('bulk-menu-buttons-added');
	}

	$(document).on( 'menu-item-added', renderQuickDeleteButton );

	renderQuickDeleteButton();
});