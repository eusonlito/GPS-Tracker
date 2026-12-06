export default function (form, map, positions) {
    const inputs = Array.from(form.querySelectorAll('[name="position_ids[]"]'));

    if (!inputs.length) {
        return;
    }

    let timer;

    function updateMapReview() {
        clearTimeout(timer);

        timer = setTimeout(() => {
            const selected = new Set(inputs.filter(input => input.checked).map(input => input.value));
            map.setPositionReview(positions, selected);
        }, 50);
    }

    form.addEventListener('change', event => {
        if (event.target.name === 'position_ids[]') {
            updateMapReview();
        }
    }, true);

    updateMapReview();
}
