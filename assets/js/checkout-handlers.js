document.addEventListener('DOMContentLoaded', function(){
	// Elements
	const couponInput = document.getElementById('coupon');
	const applyCouponBtn = document.querySelector('.btn-coupon');
	const applyPointsBtn = document.getElementById('apply-points-btn');
	const pointsInput = document.getElementById('use-points');

	// Disable points UI for guests (CUSTOMER_ID exposed by server)
	if (typeof window.CUSTOMER_ID === 'undefined' || window.CUSTOMER_ID === null) {
		if (applyPointsBtn) {
			applyPointsBtn.disabled = true;
			applyPointsBtn.title = 'Connectez-vous pour utiliser les points';
		}
		if (pointsInput) {
			pointsInput.disabled = true;
			pointsInput.placeholder = 'Connectez-vous pour utiliser les points';
		}
	}

	// Simple login modal open/close
	function openLoginModal(){
		document.getElementById('login-modal-overlay')?.style.setProperty('display','block');
		document.getElementById('login-modal')?.style.setProperty('display','block');
	}
	function closeLoginModal(){
		document.getElementById('login-modal-overlay')?.style.setProperty('display','none');
		document.getElementById('login-modal')?.style.setProperty('display','none');
	}
	// Attach click handlers to any trigger elements
	document.querySelectorAll('.open-login-modal').forEach(function(btn){
		btn.addEventListener('click', function(e){ e.preventDefault(); openLoginModal(); });
	});
	// overlay/close
	const loginOverlay = document.getElementById('login-modal-overlay');
	if (loginOverlay) loginOverlay.addEventListener('click', closeLoginModal);
	const loginClose = document.getElementById('login-modal-close');
	if (loginClose) loginClose.addEventListener('click', closeLoginModal);
	// Elements with stable IDs for reliable updates
	const subtotalEl = document.getElementById('subtotal_amount');
	const couponDiscountEl = document.getElementById('coupon_discount_amount');
	const pointsDeductionEl = document.getElementById('points_deduction_amount');
	const shippingCostEl = document.getElementById('shipping_cost_amount');
	const finalTotalEl = document.getElementById('final_total_amount');
	const hiddenCouponDiscount = document.getElementById('applied_coupon_discount');
	const hiddenPointsDeduction = document.getElementById('applied_points_deduction');

	function parseMoney(str){
		if(!str) return 0;
		return parseFloat(str.toString().replace(/[^0-9\.,\-]/g,'').replace(',','.')) || 0;
	}

	function formatMoney(v){
		return v.toFixed(2);
	}

	// Recompute totals from subtotal, coupon and points hidden fields
	function computeAndRenderTotals(){
		const subtotal = parseMoney(subtotalEl ? subtotalEl.textContent : '0');
		let couponDiscount = 0;
		let pointsDeduction = 0;
		if (hiddenCouponDiscount && hiddenCouponDiscount.value !== undefined) couponDiscount = parseFloat(hiddenCouponDiscount.value) || 0;
		else if (couponDiscountEl) couponDiscount = parseMoney(couponDiscountEl.textContent || '0');
		if (hiddenPointsDeduction && hiddenPointsDeduction.value !== undefined) pointsDeduction = parseFloat(hiddenPointsDeduction.value) || 0;
		else if (pointsDeductionEl) pointsDeduction = parseMoney(pointsDeductionEl.textContent || '0');
		const shipping = parseMoney(shippingCostEl ? shippingCostEl.textContent : '0');
		let total = subtotal - couponDiscount - pointsDeduction + shipping;
		if (total < 0) total = 0;
		// Render into visible elements if present
		if (couponDiscountEl) couponDiscountEl.textContent = formatMoney(Math.max(0, couponDiscount));
		if (pointsDeductionEl) pointsDeductionEl.textContent = formatMoney(Math.max(0, pointsDeduction));
		if (finalTotalEl) finalTotalEl.textContent = formatMoney(total);
		return total;
	}

	// Create or return message element
	function ensureMsg(id){
		let el = document.getElementById(id);
		if (!el){
			el = document.createElement('div');
			el.id = id;
			el.className = 'mt-2 text-muted';
		}
		return el;
	}

	// Apply coupon
	if (applyCouponBtn && couponInput){
		applyCouponBtn.addEventListener('click', async function(e){
			e.preventDefault();
			const code = couponInput.value.trim();
			const couponMsg = ensureMsg('coupon-summary');
			couponInput.parentNode.appendChild(couponMsg);
			if (!code){ couponMsg.textContent = 'Entrez un code'; return; }

			const fd = new FormData();
			fd.append('coupon_code', code);
			fd.append('subtotal', parseMoney(subtotalEl ? subtotalEl.textContent : '0'));
			// include per-boutique subtotals so server can validate boutique-scoped coupons
			const boutiqueJsonEl = document.getElementById('cart_boutique_subtotals');
			if (boutiqueJsonEl && boutiqueJsonEl.value) {
				fd.append('boutique_subtotals', boutiqueJsonEl.value);
			}

			// disable button while processing
			applyCouponBtn.disabled = true;
			const prevCouponLabel = applyCouponBtn.textContent;
			applyCouponBtn.textContent = 'Vérification...';
			try{
				const res = await fetch('ajax_apply_coupon.php', { method: 'POST', body: fd });
				let json;
				const bodyText = await res.text().catch(()=>null);
				try { json = bodyText ? JSON.parse(bodyText) : null; } catch(e){ json = null; }
				if (!res.ok) {
					// try to show server-provided error
					if (json && json.error) {
						couponMsg.textContent = json.error;
						// show remaining amount if provided
						if (json.min_remaining) couponMsg.textContent += ' Il manque ' + json.min_remaining + ' ' + (window.CURRENCY_SYMBOL || '');
					} else {
						couponMsg.textContent = 'Erreur serveur (' + res.status + ')';
					}
					console.error('apply coupon server error', res.status, bodyText);
					return;
				}
				if (!json) { couponMsg.textContent = 'Réponse invalide du serveur'; console.error('Invalid JSON', bodyText); return; }
				if (!json.success){
					couponMsg.textContent = json.error || 'Coupon invalide';
					// clear hidden field
					const hidden = document.getElementById('applied_coupon_code'); if (hidden) hidden.value = '';
					return;
				}

				// success: show discount and update totals
				couponMsg.textContent = 'Coupon appliqué : -' + json.discount;
				// persist in hidden inputs
				const hc = document.getElementById('applied_coupon_code'); if (hc) hc.value = json.coupon_code || code;
				if (hiddenCouponDiscount) hiddenCouponDiscount.value = parseFloat(json.discount || 0).toFixed(2);
				// recompute and render totals
				computeAndRenderTotals();
			} catch (err){
				couponMsg.textContent = 'Erreur réseau — vérifiez la connexion';
				console.error('Network/apply-coupon error', err);
			} finally {
				applyCouponBtn.disabled = false;
				applyCouponBtn.textContent = prevCouponLabel;
			}
		});
	}

	// Apply points
	if (applyPointsBtn && pointsInput){
		applyPointsBtn.addEventListener('click', async function(e){
			e.preventDefault();
			const pts = parseInt(pointsInput.value || '0',10);
			const pointsMsg = ensureMsg('points-summary');
			pointsInput.parentNode.appendChild(pointsMsg);
			if (pts <= 0){ pointsMsg.textContent = 'Entrez un nombre de points valide'; return; }

			const fd = new FormData();
			fd.append('points', pts);
			fd.append('subtotal', parseMoney(subtotalEl ? subtotalEl.textContent : '0'));

			// disable button while processing
			applyPointsBtn.disabled = true;
			const prevPointsLabel = applyPointsBtn.textContent;
			applyPointsBtn.textContent = 'Vérification...';
			try{
				const res = await fetch('ajax_apply_points.php', { method: 'POST', body: fd });
				let json;
				const bodyText = await res.text().catch(()=>null);
				try { json = bodyText ? JSON.parse(bodyText) : null; } catch(e){ json = null; }
				if (!res.ok) {
					if (json && json.error) {
						pointsMsg.textContent = json.error;
					} else {
						pointsMsg.textContent = 'Erreur serveur (' + res.status + ')';
					}
					console.error('apply points server error', res.status, bodyText);
					// clear hidden
					const hpErr = document.getElementById('applied_points'); if (hpErr) hpErr.value = 0;
					const hdErr = document.getElementById('applied_points_deduction'); if (hdErr) hdErr.value = 0;
					return;
				}
				if (!json) { pointsMsg.textContent = 'Réponse invalide du serveur'; console.error('Invalid JSON', bodyText); return; }
				if (!json.success){
					pointsMsg.textContent = json.error || 'Points invalides';
					// clear hidden
					const hp = document.getElementById('applied_points'); if (hp) hp.value = 0;
					const hd = document.getElementById('applied_points_deduction'); if (hd) hd.value = 0;
					return;
				}

				// success: show deduction and update totals
				pointsMsg.textContent = 'Points appliqués: ' + json.points_used + ' → -' + json.deduction;
				// persist hidden inputs
				const hp = document.getElementById('applied_points'); if (hp) hp.value = json.points_used || pts;
				const hd = document.getElementById('applied_points_deduction'); if (hd) hd.value = json.deduction || 0;
				if (hiddenPointsDeduction) hiddenPointsDeduction.value = parseFloat(json.deduction || 0).toFixed(2);
				// recompute and render totals
				computeAndRenderTotals();
			} catch (err){
				pointsMsg.textContent = 'Erreur réseau — vérifiez la connexion';
				console.error('Network/apply-points error', err);
			} finally {
				applyPointsBtn.disabled = false;
				applyPointsBtn.textContent = prevPointsLabel;
			}
		});
	}

	// initial render of totals
	computeAndRenderTotals();
});
