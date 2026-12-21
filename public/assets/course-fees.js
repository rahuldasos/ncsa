document.querySelectorAll('[data-local-course-fee]').forEach(fee => {
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    const inIndia = timezone === 'Asia/Kolkata' || timezone === 'Asia/Calcutta';
    fee.textContent = inIndia ? fee.dataset.feeInr : fee.dataset.feeUsd;
});

document.querySelectorAll('[data-registration-fee]').forEach(fee => {
    const form = fee.closest('form');
    const course = form.elements.course_id;
    const country = form.elements.country;
    const amount = fee.querySelector('[data-fee-amount]');

    const updateFee = () => {
        const option = course.selectedOptions[0];
        fee.hidden = !option?.value;
        amount.textContent = (country.value === 'IN' ? option?.dataset.feeInr : option?.dataset.feeUsd) ?? '';
    };

    course.addEventListener('change', updateFee);
    country.addEventListener('change', updateFee);
    form.addEventListener('reset', () => setTimeout(updateFee, 0));
    updateFee();
});
