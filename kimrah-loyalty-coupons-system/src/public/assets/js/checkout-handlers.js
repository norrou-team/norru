// File: /kimrah-loyalty-coupons-system/kimrah-loyalty-coupons-system/src/public/assets/js/checkout-handlers.js

document.addEventListener('DOMContentLoaded', function() {
    const couponInput = document.getElementById('coupon-code');
    const applyCouponButton = document.getElementById('apply-coupon');
    const loyaltyPointsDisplay = document.getElementById('loyalty-points');
    const totalAmountDisplay = document.getElementById('total-amount');
    const finalAmountDisplay = document.getElementById('final-amount');

    applyCouponButton.addEventListener('click', function() {
        const couponCode = couponInput.value.trim();
        if (couponCode) {
            applyCoupon(couponCode);
        } else {
            alert('Please enter a coupon code.');
        }
    });

    function applyCoupon(code) {
        fetch('/apply-coupon', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ coupon_code: code }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateTotalAmount(data.discounted_total);
                alert('Coupon applied successfully!');
            } else {
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Error applying coupon:', error);
            alert('An error occurred while applying the coupon.');
        });
    }

    function updateTotalAmount(discountedTotal) {
        finalAmountDisplay.textContent = discountedTotal.toFixed(2);
    }

    function updateLoyaltyPoints(points) {
        loyaltyPointsDisplay.textContent = points;
    }

    // Example function to fetch and display loyalty points
    function fetchLoyaltyPoints() {
        fetch('/get-loyalty-points')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateLoyaltyPoints(data.points);
                }
            })
            .catch(error => {
                console.error('Error fetching loyalty points:', error);
            });
    }

    // Initial fetch of loyalty points
    fetchLoyaltyPoints();
});