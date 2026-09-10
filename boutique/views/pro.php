<li class="item col-lg-3 col-md-3 col-sm-3 col-xs-6">
                                <div class="item-inner">
                                    <div class="item-img product-media">
                                        <div class="item-img-info">
                                            <a href="detail.php?id=${product.p_id}&boutique=${product.nom_boutique}" title="${product.p_name}" class="product-image">
                                                <img src="admin_fin/assets/uploads/${product.p_featured_photo}" alt="${product.p_name}" class="main-image original-image">
                                            </a>
                                            <div class="thumbnail-preview">${thumbnailsHtml}</div>
                                        </div>
                                    </div>
                                    
                                    <div class="item-info">
                                        <div class="info-inner">
                                            ${specialOfferLabel}
                                            <div class="item-title">
                                                <a href="detail.php?id=${product.p_id}&boutique=${product.nom_boutique}" title="${product.p_name}">${product.p_name}</a>
                                            </div>
                                            <div class="item-price">
                                                <div class="price-box">
                                                    <span class="regular-price">
                                                        <span class="price">${product.p_current_price}€</span>
                                                    </span>
                                                </div>
                                            </div>
                                            ${product.p_qty == 0 ? '<span class="product-label label-out">Rupture de stock</span>' : ''}
                                        </div>
                                    </div>
                                </div>
                            </li>