document.addEventListener('DOMContentLoaded', function () {

    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach(item => {

        const question = item.querySelector('.faq-question');

        question.addEventListener('click', () => {

            item.classList.toggle('active');

        });

    });

    /* Live Search */
    const searchInputs = document.querySelectorAll('.faq-search');

    searchInputs.forEach(input => {

        input.addEventListener('keyup', function () {

            const value = this.value.toLowerCase();
            const wrapper = this.closest('.custom-faq-wrapper');
            const items = wrapper.querySelectorAll('.faq-item');

            items.forEach(item => {

                const text = item.innerText.toLowerCase();

                if (text.includes(value)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }

            });

        });

    });

});