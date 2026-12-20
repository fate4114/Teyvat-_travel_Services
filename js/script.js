
document.addEventListener('DOMContentLoaded', () => {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const destinationCards = document.querySelectorAll('#destinationsGrid .card');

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


document.getElementById('inquiryForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const inqName = document.getElementById('inqName').value.trim();
    const inqEmail = document.getElementById('inqEmail').value.trim();
    const inqPhone = document.getElementById('inqPhone').value.trim();
    const inqNation = document.getElementById('inqNation').value;
    const inqMessage = document.getElementById('inqMessage').value.trim();

  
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

    document.getElementById('irName').innerText = inqName;
    document.getElementById('irEmail').innerText = inqEmail;
    document.getElementById('irPhone').innerText = inqPhone;
    document.getElementById('irNation').innerText = inqNation;
    document.getElementById('irMessage').innerText = inqMessage;

    const inquiryReceipt = document.getElementById('inquiryReceiptContainer');
    inquiryReceipt.style.display = 'block';
    inquiryReceipt.scrollIntoView({ behavior: 'smooth' });
});
