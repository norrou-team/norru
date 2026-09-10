// ===========================
// DONATION FORM HANDLING
// ===========================
document.addEventListener('DOMContentLoaded', function() {
    const donationForm = document.getElementById('donationForm');
    const amountButtons = document.querySelectorAll('.amount-btn');
    const amountInput = document.getElementById('amount');
    const mobileOperators = document.querySelectorAll('input[name="mobile_operator"]');
    const mobileNumber = document.getElementById('mobile_number');

    // ===========================
    // AMOUNT BUTTON SELECTION
    // ===========================
    amountButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all buttons
            amountButtons.forEach(btn => btn.classList.remove('active'));
            
            // Add active class to clicked button
            this.classList.add('active');
            
            // Set the amount in the input
            const amount = this.getAttribute('data-amount');
            amountInput.value = amount;
        });
    });

    // Clear active button when user types custom amount
    amountInput.addEventListener('input', function() {
        amountButtons.forEach(btn => btn.classList.remove('active'));
    });

    // ===========================
    // MOBILE OPERATOR SELECTION
    // ===========================
    mobileOperators.forEach(operator => {
        operator.addEventListener('change', function() {
            console.log('Opérateur sélectionné:', this.value);
        });
    });

    // ===========================
    // VOUCHER CODE FORMATTING
    // ===========================
    const voucherCode = document.getElementById('voucher_code');
    if (voucherCode) {
        voucherCode.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            let formattedValue = value.match(/.{1,4}/g)?.join('-') || value;
            e.target.value = formattedValue;
        });
    }

    // ===========================
    // PHONE NUMBER FORMATTING
    // ===========================
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            // Permettre uniquement les chiffres, espaces et le signe +
            e.target.value = e.target.value.replace(/[^0-9+\s]/g, '');
        });
    });

    // ===========================
    // FORM VALIDATION
    // ===========================
    function validateForm() {
        // Récupérer la cause depuis l'input hidden avec name="cause"
        const cause = document.querySelector('input[name="cause"]').value;
        const amount = parseFloat(amountInput.value);
        const prenom = document.getElementById('prenom').value.trim();
        const nom = document.getElementById('nom').value.trim();
        const email = document.getElementById('email').value.trim();
        const telephone = document.getElementById('telephone').value.trim();
        const terms = document.querySelector('input[name="terms"]');

        // Validation des champs obligatoires
        if (!cause) {
            showError('Veuillez sélectionner une cause');
            return false;
        }

        if (!amount || amount < 1) {
            showError('Veuillez entrer un montant valide (minimum 1$)');
            return false;
        }

        if (!prenom || !nom) {
            showError('Veuillez renseigner votre nom et prénom');
            return false;
        }

        if (!email || !isValidEmail(email)) {
            showError('Veuillez entrer une adresse email valide');
            return false;
        }

        if (!telephone) {
            showError('Veuillez entrer votre numéro Mobile Money');
            return false;
        }
        
        // Validation plus souple du numéro de téléphone
        const phoneClean = telephone.replace(/[\s\-]/g, ''); // Enlever espaces et tirets
        const phoneRegex = /^(\+?243|0)?[0-9]{9}$/;
        if (!phoneRegex.test(phoneClean)) {
            showError('Veuillez entrer un numéro de téléphone congolais valide (format: +243XXXXXXXXX ou 0XXXXXXXXX)');
            return false;
        }

        if (terms && !terms.checked) {
            showError('Veuillez accepter les conditions d\'utilisation');
            return false;
        }

        return true;
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    function showError(message) {
        const errorMessage = document.getElementById('errorMessage');
        const errorText = document.getElementById('errorText');
        
        errorText.textContent = message;
        errorMessage.style.display = 'block';
        
        // Scroll to error message
        errorMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Hide error after 5 seconds
        setTimeout(() => {
            errorMessage.style.display = 'none';
        }, 5000);
    }

    function showSuccess(transactionId, mobileNumber, operator) {
        const form = document.querySelector('.donation-form');
        const successMessage = document.getElementById('successMessage');
        const successText = document.getElementById('successText');
        
        form.style.display = 'none';
        successMessage.style.display = 'block';
        
        successText.innerHTML = `Une demande de paiement a été envoyée à votre numéro <strong>${mobileNumber}</strong> (${operator}). <br>Veuillez confirmer le paiement sur votre téléphone en entrant votre code PIN.`;
        
        // Scroll to success message
        successMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    function showConfirmed(transactionId, amount) {
        const successMessage = document.getElementById('successMessage');
        const confirmedMessage = document.getElementById('confirmedMessage');
        
        successMessage.style.display = 'none';
        confirmedMessage.style.display = 'block';
        
        document.getElementById('transactionIdDisplay').textContent = transactionId;
        document.getElementById('amountDisplay').textContent = amount;
        
        // Scroll to confirmed message
        confirmedMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // ===========================
    // FORM SUBMISSION
    // ===========================
    if (donationForm) {
        donationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Hide any previous error messages
            const errorMessage = document.getElementById('errorMessage');
            if (errorMessage) {
                errorMessage.style.display = 'none';
            }
            
            // Validate form
            if (!validateForm()) {
                return;
            }

            // Show loading state
            const submitButton = donationForm.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Redirection vers MaxiCash...';
            submitButton.disabled = true;

            // Let the form submit normally to prepare_payment.php
            // The form will redirect to MaxiCash
            setTimeout(() => {
                donationForm.submit();
            }, 500);
        });
    }

    // ===========================
    // REAL-TIME AMOUNT DISPLAY
    // ===========================
    amountInput.addEventListener('input', function() {
        const amount = parseFloat(this.value);
        if (amount && amount > 0) {
            const deduction = (amount * 0.66).toFixed(2);
            const cost = (amount * 0.34).toFixed(2);
            
            // You can display this information somewhere if needed
            console.log(`Montant: ${amount}€, Déduction fiscale: ${deduction}€, Coût réel: ${cost}€`);
        }
    });
});
