/**
 * SaveSmall Susu Micro-Savings System
 * JavaScript Interactions & Dynamic Features
 */

document.addEventListener('DOMContentLoaded', () => {

    // 1. Flip Card Toggle Functionality
    const flipButtons = document.querySelectorAll('.js-flip-trigger');
    flipButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const card = btn.closest('.flip-card');
            if (card) {
                card.classList.toggle('flipped');
            }
        });
    });

    // 2. Preset Quick Deposit Buttons Handler
    const presetButtons = document.querySelectorAll('.js-preset-btn');
    const depositInput = document.querySelector('.js-deposit-input');

    if (presetButtons.length > 0 && depositInput) {
        presetButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all
                presetButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Get amount from data attribute or text content
                const amount = btn.getAttribute('data-amount');
                if (amount) {
                    depositInput.value = parseFloat(amount).toFixed(2);
                }
            });
        });

        depositInput.addEventListener('input', () => {
            presetButtons.forEach(b => b.classList.remove('active'));
        });
    }

    // 3. Agent Customer Live Search Handler
    const searchInput = document.getElementById('customerSearchInput');
    const searchResultsContainer = document.getElementById('searchResultsContainer');

    if (searchInput && searchResultsContainer) {
        let debounceTimer;

        searchInput.addEventListener('keyup', () => {
            clearTimeout(debounceTimer);
            const query = searchInput.value.trim();

            if (query.length < 1) {
                searchResultsContainer.innerHTML = '<div class="card"><p class="text-muted text-center">Type phone, name, Ghana card, or short ID (e.g., 0001)...</p></div>';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`api/search_customers.php?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success' && data.customers.length > 0) {
                            let html = '<div class="grid-customers" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">';
                            
                            data.customers.forEach(cust => {
                                html += `
                                <div class="card card-hover" style="border-top: 5px solid var(--primary-purple); text-align: center;">
                                    <img src="${cust.picture_path}" alt="${cust.full_name}" class="customer-avatar-lg">
                                    <h3 style="font-weight: 800; color: var(--text-dark); margin-bottom: 4px;">${cust.full_name}</h3>
                                    <div class="user-badge" style="display: inline-block; margin-bottom: 10px;">ID: ${cust.short_id}</div>
                                    <p style="font-size: 0.95rem; color: var(--text-muted);">📱 ${cust.phone}</p>
                                    <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 14px;">🪪 ${cust.ghana_card}</p>
                                    <p style="font-size: 1.2rem; font-weight: 800; color: var(--green-dark); margin-bottom: 16px;">Balance: GH₵ ${parseFloat(cust.main_balance).toFixed(2)}</p>
                                    <button class="btn btn-green btn-block btn-deposit" onclick="selectCustomerForDeposit(${cust.id}, '${cust.full_name.replace(/'/g, "\\'")}', '${cust.short_id}', '${parseFloat(cust.main_balance).toFixed(2)}', '${cust.picture_path}')">
                                        💰 Select & Make Deposit
                                    </button>
                                </div>`;
                            });
                            
                            html += '</div>';
                            searchResultsContainer.innerHTML = html;
                        } else {
                            searchResultsContainer.innerHTML = `
                            <div class="card" style="text-align: center; padding: 30px;">
                                <p style="font-size: 1.2rem; color: var(--danger-red); font-weight: 700;">❌ No customer found matching "${query}"</p>
                                <a href="add_customer.php" class="btn btn-purple btn-sm" style="margin-top: 12px;">+ Register New Customer</a>
                            </div>`;
                        }
                    })
                    .catch(err => {
                        console.error("Search Error:", err);
                    });
            }, 300);
        });
    }

});

// Global Helper to select customer in Agent terminal
function selectCustomerForDeposit(id, name, shortId, balance, picture) {
    const depositFormCard = document.getElementById('depositFormCard');
    const searchSection = document.getElementById('searchSection');
    
    if (depositFormCard && searchSection) {
        document.getElementById('selectedCustId').value = id;
        document.getElementById('selectedCustName').innerText = name;
        document.getElementById('selectedCustShortId').innerText = shortId;
        document.getElementById('selectedCustBalance').innerText = balance;
        document.getElementById('selectedCustAvatar').src = picture;
        
        searchSection.style.display = 'none';
        depositFormCard.style.display = 'block';
        window.scrollTo({ top: depositFormCard.offsetTop - 80, behavior: 'smooth' });
    }
}

function cancelDepositSelection() {
    const depositFormCard = document.getElementById('depositFormCard');
    const searchSection = document.getElementById('searchSection');
    if (depositFormCard && searchSection) {
        depositFormCard.style.display = 'none';
        searchSection.style.display = 'block';
    }
}

// MoMo Modal Helpers
function openMoMoModal() {
    const modal = document.getElementById('momoModal');
    if (modal) modal.classList.add('active');
}

function closeMoMoModal() {
    const modal = document.getElementById('momoModal');
    if (modal) modal.classList.remove('active');
}

// Withdrawal OTP Modal & Processing Simulation
let generatedDemoOTP = null;

function openWithdrawalModal() {
    const modal = document.getElementById('withdrawalModal');
    if (modal) modal.classList.add('active');
}

function closeWithdrawalModal() {
    const modal = document.getElementById('withdrawalModal');
    if (modal) modal.classList.remove('active');
}

function generateWithdrawalOTP() {
    const amountInput = document.getElementById('withdrawalAmountInput');
    const amount = parseFloat(amountInput.value);

    if (isNaN(amount) || amount <= 0) {
        alert("Please enter a valid withdrawal amount.");
        return;
    }

    const currentBalance = parseFloat(document.getElementById('userCurrentBalance').value || 0);
    if (amount > currentBalance) {
        alert("Insufficient balance for this withdrawal.");
        return;
    }

    // Generate random 6-digit OTP
    generatedDemoOTP = Math.floor(100000 + Math.random() * 900000).toString();

    // Show OTP Toast and switch view
    document.getElementById('otpDisplayBox').innerHTML = `
        📲 <strong>DEMO SMS NOTIFICATION:</strong><br>
        Your SaveSmall verification code is: <strong style="font-size: 1.5rem; letter-spacing: 3px; color: var(--yellow-main);">${generatedDemoOTP}</strong>
    `;
    
    document.getElementById('withdrawStep1').style.display = 'none';
    document.getElementById('withdrawStep2').style.display = 'block';
    document.getElementById('otpConfirmAmount').innerText = amount.toFixed(2);
}

function verifyOTPAndSubmit() {
    const enteredOTP = document.getElementById('enteredOtpInput').value.trim();
    if (enteredOTP === generatedDemoOTP) {
        document.getElementById('withdrawalFormSubmit').submit();
    } else {
        alert("❌ Invalid OTP! Please check the code shown in the SMS box above.");
    }
}
