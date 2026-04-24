(() => {
    const printButton = document.querySelector('[data-print-workorder]');
    if (!printButton) {
        return;
    }

    printButton.addEventListener('click', () => {
        window.print();
    });
})();
