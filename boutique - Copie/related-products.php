<?php
header('Content-Type: text/html; charset=UTF-8');

echo '<section class="related-pro wow bounceInUp animated">
      <div class="container">
        <div class="slider-items-products">
          <div class="new_title center">
            <h2>Produits connexes</h2>
          </div>
          <div id="related-products-slider" class="product-flexslider hidden-buttons">
            <div class="slider-items slider-width-col4 products-grid">';

// Dynamically generate the products here, same as the PHP example above
for ($i = 0; $i < 6; $i++) {
    echo '<div class="item">
            <div class="item-inner">
              <div class="item-img">
                <div class="item-img-info"><a href="#" title="Retis lapen casen" class="product-image"><img src="products-images/product.jpg" alt="Retis lapen casen"></a>
                  <div class="actions">
                    <div class="quick-view-btn"><a href="#" data-toggle="tooltip" data-placement="right" title="Quick View"> <span>Quick View</span></a></div>
                    <div class="link-wishlist"><a href="#" data-toggle="tooltip" data-placement="right" title="Wishlist"><span>Add to Wishlist</span></a></div>
                    <div class="link-compare"><a href="#" data-toggle="tooltip" data-placement="right" title="Compare"><span>Add to Compare</span></a></div>
                    <div class="add_cart">
                      <button class="button btn-cart" type="button" data-toggle="tooltip" data-placement="right" title="Add to Cart"><span>Add to Cart</span></button>
                    </div>
                  </div>
                  <div class="rating">
                    <div class="ratings">
                      <div class="rating-box">
                        <div class="rating" style="width:80%"></div>
                      </div>
                      <p class="rating-links"><a href="#">1 Review(s)</a> <span class="separator">|</span> <a href="#">Add Review</a></p>
                    </div>
                  </div>
                </div>
              </div>
              <div class="item-info">
                <div class="info-inner">
                  <div class="item-title"><a href="#" title="Retis lapen casen">Retis lapen casen</a></div>
                  <div class="item-content">
                    <div class="item-price">
                      <div class="price-box"><span class="regular-price"><span class="price">$125.00</span></span></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>';
}

echo '  </div>
        </div>
      </div>
    </section>';
