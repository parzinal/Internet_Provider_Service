(() => {
    const printButton = document.querySelector('[data-print-masterlist]');

    if (!(printButton instanceof HTMLButtonElement)) {
        return;
    }

    printButton.addEventListener('click', () => {
        window.print();
    });
})();
