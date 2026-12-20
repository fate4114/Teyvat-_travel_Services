
document.addEventListener('DOMContentLoaded', () => {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const destinationCards = document.querySelectorAll('#destinationsGrid .card');

    // Filter destinations by selected tier
    filterButtons.forEach(button => {
        button.addEventListener('click', () => {
           
            filterButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            const selectedFilter = button.getAttribute('data-filter');

            
            destinationCards.forEach(card => {
                const cardTier = card.getAttribute('data-tier');
                if (selectedFilter === 'all' || cardTier === selectedFilter) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    
});


function setFieldError(inputId, errorId, isValid) {
    const inputEl = document.getElementById(inputId);
    const errorEl = document.getElementById(errorId);
    if (!isValid) {
        inputEl.classList.add('input-error');
        errorEl.style.display = 'block';
    } else {
        inputEl.classList.remove('input-error');
        errorEl.style.display = 'none';
    }
    return isValid;
}

function isValidEmail(email) {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailPattern.test(email.trim());
}

function isValidPhone(phone) {
    const digitsOnly = phone.replace(/\D/g, '');
    return digitsOnly.length >= 10 && digitsOnly.length <= 13;
}


const inquiryForm = document.getElementById('inquiryForm');
if (inquiryForm) {
const send = inquiryForm.querySelector('button[type="submit"]');
const notice = document.getElementById('inqError');
let requestId;
send.disabled = false;
inquiryForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (send.disabled) return;
    notice.hidden = true;
    document.getElementById('inquiryReceiptContainer').style.display = 'none';

    const inqName = document.getElementById('inqName').value.trim();
    const inqEmail = document.getElementById('inqEmail').value.trim();
    const inqPhone = document.getElementById('inqPhone').value.trim();
    const inqNation = document.getElementById('inqNation').value;
    const inqMessage = document.getElementById('inqMessage').value.trim();

  
    // Validate inquiry fields before submission
    const validName = setFieldError('inqName', 'errInqName', inqName.length >= 2);
    const validEmail = setFieldError('inqEmail', 'errInqEmail', isValidEmail(inqEmail));
    const validPhone = setFieldError('inqPhone', 'errInqPhone', isValidPhone(inqPhone));
    const validMsg = setFieldError('inqMessage', 'errInqMessage', inqMessage.length >= 10);

    if (!validName || !validEmail || !validPhone || !validMsg) {
        return;
    }

   
    const isConfirmed = confirm(
        `Are you sure you want to submit this inquiry for ${inqNation}?\n\n` +
        `Click OK to send or Cancel to edit your message.`
    );

    if (!isConfirmed) {
        return;
    }

    const data = new FormData(inquiryForm);
    send.disabled = true;
    send.textContent = 'Sending…';
    const fields = inquiryForm.querySelectorAll('input,textarea,select');
    fields.forEach(el => el.disabled = true);
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 20000);
    try {
        // Reuse request IDs to prevent duplicate inquiries
        if (!requestId) requestId = Array.from(crypto.getRandomValues(new Uint8Array(16)),
            n => n.toString(16).padStart(2, '0')).join('');
        const options = {signal: controller.signal, cache: 'no-store', credentials: 'same-origin'};
        const token = await fetch(inquiryForm.action, options);
        if (!token.ok) throw new Error();
        const csrf = (await token.json()).csrf;
        if (!csrf) throw new Error();
        data.set('csrf', csrf);
        data.set('requestId', requestId);
        const response = await fetch(inquiryForm.action, {...options, method: 'POST', body: data});
        const result = await response.json();
        if (!response.ok || !Number.isSafeInteger(result.id) || result.id <= 0) {
            notice.textContent = result.error || 'Could not confirm delivery. Please retry.';
            notice.hidden = false;
            return;
        }
        // Show receipt only after server confirmation
        document.getElementById('irId').textContent = result.id;
        requestId = null;
        inquiryForm.reset();
    } catch {
        notice.textContent = 'Could not confirm delivery. Your details are still here. Try again.';
        notice.hidden = false;
        return;
    } finally {
        clearTimeout(timer);
        fields.forEach(el => el.disabled = false);
        send.disabled = false;
        send.textContent = 'Send Client Inquiry';
    }

    document.getElementById('irName').innerText = inqName;
    document.getElementById('irEmail').innerText = inqEmail;
    document.getElementById('irPhone').innerText = inqPhone;
    document.getElementById('irNation').innerText = inqNation;
    document.getElementById('irMessage').innerText = inqMessage;

    const inquiryReceipt = document.getElementById('inquiryReceiptContainer');
    inquiryReceipt.style.display = 'block';
    inquiryReceipt.scrollIntoView({ behavior: 'smooth' });
});

}
