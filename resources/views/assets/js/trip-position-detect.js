import Ajax from './ajax';

export default function (detect, map, positions) {
    const form = document.getElementById('position-form');

    if (!form) {
        return;
    }

    const count = detect.querySelector('[data-candidate-count]');
    const select = detect.querySelector('[data-select-candidates]');
    const only = detect.querySelector('[data-only-candidates]');
    const table = form.querySelector('table');
    const inputs = Array.from(table.querySelectorAll('[name="position_ids[]"]'));
    const search = document.querySelector('[data-table-search="#position-list-table"]');
    const format = (template, values) => template.replace(/:(\w+)/g, (match, key) => values[key]);

    let candidates = new window.Map();
    let detection = 0;
    let timer;

    function filterCandidates() {
        if (!only.checked) {
            return;
        }

        const paginator = document.getElementById(table.id + '-pagination');

        if (paginator) {
            paginator.classList.add('hidden');
        }

        const searching = Boolean(search.value.trim());

        inputs.forEach(input => {
            const row = input.closest('tr');

            if (!candidates.has(input.value)) {
                row.style.display = 'none';
            } else if (!searching) {
                row.style.display = 'table-row';
            }
        });
    }

    function showCandidates(list) {
        candidates = new window.Map(list.map(item => [String(item.id), item.evidence]));
        select.disabled = only.disabled = !list.length;

        if (!list.length) {
            only.checked = false;
        }

        inputs.forEach(input => {
            const row = input.closest('tr');
            row.querySelector('[data-candidate-evidence]').textContent = candidates.get(input.value) || '';
            delete row.dataset.tableSearchValue;
        });

        search.dispatchEvent(new Event('input'));
    }

    function updateMapReview() {
        clearTimeout(timer);

        timer = setTimeout(() => {
            const selected = new Set(inputs.filter(input => input.checked).map(input => input.value));
            map.setPositionReview(positions, selected);
        }, 50);
    }

    table.addEventListener('search', () => queueMicrotask(filterCandidates));
    table.addEventListener('sort', () => queueMicrotask(() => search.dispatchEvent(new Event('input'))));
    only.addEventListener('change', () => search.dispatchEvent(new Event('input')));

    table.addEventListener('change', event => {
        if (event.target.name === 'position_ids[]') {
            updateMapReview();
        }
    }, true);

    select.addEventListener('click', () => {
        inputs.forEach(input => {
            if (candidates.has(input.value)) {
                input.checked = true;
            }
        });

        updateMapReview();
    });

    detect.addEventListener('input', event => {
        if (event.target !== detect.elements.max_speed && event.target !== detect.elements.max_distance) {
            return;
        }

        detection++;

        if (candidates.size) {
            showCandidates([]);
        }

        count.textContent = '';
    });

    detect.addEventListener('submit', event => {
        event.preventDefault();

        const request = ++detection;
        const body = {
            _action: 'updatePositionDetect',
            _token: form.elements._token ? form.elements._token.value : '',
        };

        ['max_speed', 'max_distance'].forEach(name => {
            const input = detect.elements[name];

            if (input.value !== '') {
                body[name] = input.valueAsNumber;
            }
        });

        count.textContent = '…';

        new Ajax(form.action, 'POST')
            .setAjax(true)
            .setBody(body)
            .setCallback(data => {
                if (request === detection) {
                    showCandidates(data.candidates);
                    count.textContent = format(count.dataset.candidateCount, { count: data.candidates.length });
                }
            })
            .setErrorCallback(error => {
                if (request === detection) {
                    showCandidates([]);
                    count.textContent = error.message || detect.dataset.error;
                }
            })
            .send();
    });
}
