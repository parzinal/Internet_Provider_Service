(() => {
    const printButton = document.querySelector('[data-print-billing-list]');

    if (!(printButton instanceof HTMLButtonElement)) {
        return;
    }

    printButton.addEventListener('click', () => {
        window.print();
    });
})();
