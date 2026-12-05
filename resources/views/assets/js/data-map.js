import Ajax from './ajax';
import Feather from './feather';
import Storage from './storage';
import Map from './map';

function tripPositionReview(form, map, positions) {
    const detect = document.getElementById('position-detect');
    const count = detect.querySelector('[data-candidate-count]');
    const select = detect.querySelector('[data-select-candidates]');
    const only = detect.querySelector('[data-only-candidates]');
    const table = form.querySelector('table');
    const inputs = Array.from(table.querySelectorAll('[name="position_ids[]"]'));
    const search = document.querySelector('[data-table-search="#position-list-table"]');
    const preview = form.querySelector('[data-position-preview]');
    const remove = form.querySelector('[value="updatePositionDelete"]');
    const review = form.elements.review;
    const format = (template, values) => template.replace(/:(\w+)/g, (match, key) => values[key]);
    const post = (body, success, error) => new Ajax(form.action, 'POST')
        .setAjax(true)
        .setBody({ ...body, _token: form.elements._token.value })
        .setCallback(success)
        .setErrorCallback(error)
        .send();

    let candidates = new window.Map();
    let detection = 0;
    let revision = 0;
    let timer;
    let reviewedIds;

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

    // The table search writes row visibility after dispatching its search event.
    table.addEventListener('search', () => queueMicrotask(filterCandidates));
    table.addEventListener('sort', () => queueMicrotask(() => search.dispatchEvent(new Event('input'))));
    only.addEventListener('change', () => search.dispatchEvent(new Event('input')));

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
        const body = { _action: 'updatePositionDetect' };
        ['max_speed', 'max_distance'].forEach(name => {
            const input = detect.elements[name];
            if (input.value !== '') {
                body[name] = input.valueAsNumber;
            }
        });
        count.textContent = '…';
        post(body, data => {
            if (request === detection) {
                showCandidates(data.candidates);
                count.textContent = format(count.dataset.candidateCount, { count: data.candidates.length });
            }
        }, error => {
            if (request === detection) {
                showCandidates([]);
                count.textContent = error.message || detect.dataset.error;
            }
        });
    });

    function selectedIds() {
        return inputs.filter(input => input.checked).map(input => input.value);
    }

    function selectionChanged() {
        const request = ++revision;
        clearTimeout(timer);
        review.value = '';
        remove.disabled = true;
        preview.textContent = '';
        // Visible select-all dispatches one change per checkbox.
        timer = setTimeout(() => {
            const ids = selectedIds();
            map.setPositionReview(positions, new Set(ids));
            if (!ids.length) {
                return;
            }

            preview.textContent = '…';
            post({ _action: 'updatePositionPreview', position_ids: ids.map(Number) }, data => {
                if (request !== revision) {
                    return;
                }
                const summary = [form.dataset.summary];
                if (data.refuels) {
                    summary.push(form.dataset.refuels);
                }
                if (data.notifications) {
                    summary.push(form.dataset.notifications);
                }
                preview.textContent = format(summary.join(' · '), { ...data, count: ids.length });
                reviewedIds = ids.join(',');
                review.value = data.review;
                remove.disabled = !review.value;
            }, error => {
                if (request === revision) {
                    preview.textContent = error.message || form.dataset.reviewChanged;
                }
            });
        }, 100);
    }

    table.addEventListener('change', event => {
        if (event.target.name === 'position_ids[]') {
            selectionChanged();
        }
    }, true);
    select.addEventListener('click', () => {
        inputs.forEach(input => {
            if (candidates.has(input.value)) {
                input.checked = true;
            }
        });
        selectionChanged();
    });
    form.addEventListener('submit', event => {
        if (event.submitter !== remove) {
            return;
        }
        if (!review.value || selectedIds().join(',') !== reviewedIds) {
            event.preventDefault();
            selectionChanged();
        } else if (!window.confirm(form.dataset.confirm + '\n' + preview.textContent)) {
            event.preventDefault();
        }
    });
    selectionChanged();
}

(function () {
    'use strict';

    const element = document.querySelector('[data-map]');

    if (!element || !element.dataset.mapPositions) {
        return;
    }

    const render = element.querySelector('[data-map-render]');

    if (!render) {
        return;
    }

    let positions = [];

    try {
        positions = JSON.parse(element.dataset.mapPositions).sort(
            (a, b) => a.date_utc_at.localeCompare(b.date_utc_at) || a.id - b.id
        );
    } catch (e) {
        return;
    }

    if (!positions.length) {
        return;
    }

    const map = new Map(render);

    (function () {
        const mapListToggle = element.querySelector('[data-map-list-toggle]');

        if (!mapListToggle) {
            return;
        }

        const storage = new Storage('map');

        mapListToggle.addEventListener('click', (e) => {
            e.preventDefault();

            const show = element.classList.contains('map-list-hidden');

            element.classList.add('map-list-moving');
            element.classList.toggle('map-list-hidden');

            mapListToggle.innerHTML = show ? '⟼' : '⟻';

            storage.set('list', show);

            setTimeout(() => {
                element.classList.remove('map-list-moving');
                map.invalidateSize();
            }, 500);
        });

        if (storage.get('list')) {
            mapListToggle.dispatchEvent(new Event('click'));
        }
    })();

    try {
        map.setAlarms(JSON.parse(element.dataset.mapAlarms || '[]'));
    } catch (e) {
    }

    try {
        map.setNotifications(JSON.parse(element.dataset.mapNotifications || '[]'));
    } catch (e) {
    }

    map.setPoints(positions);
    map.setMarkers(positions);

    const review = document.getElementById('position-review');
    if (review) {
        tripPositionReview(review, map, positions);
    }

    const mapPointClick = function (e, point) {
        e.preventDefault();

        map.showMarker(point.dataset.mapPoint);
    };

    let positionFirst = positions[0];
    let positionLast = positions[positions.length - 1];

    map.setIcon('start', positionFirst);
    map.setIcon('end', positionLast);

    map.setListTable(document.querySelector('[data-map-list-table]'));

    if (element.dataset.mapShowLast) {
        map.setView(positionLast, 17);
    } else {
        map.fitBounds();
    }

    document.querySelectorAll('[data-map-point]').forEach(point => {
        point.addEventListener('click', (e) => mapPointClick(e, point));
    });

    const anchor = window.location.hash.substr(1);

    if (anchor.match(/^position\-id\-[0-9]+$/)) {
        map.showMarker(anchor.split('-').pop());
    }

    const live = document.querySelector('[data-map-live]');

    const distance = document.querySelector('[data-map-list-distance]');
    const time = document.querySelector('[data-map-list-time]');

    let interval, wakeLock;

    if (live && element.dataset.mapPositionsUrl) {
        live.addEventListener('click', (e) => {
            e.preventDefault();

            if (interval) {
                liveStop();
            } else {
                liveStart();
            }
        });
    }

    const liveStop = function () {
        if (wakeLock) {
            wakeLock.release().then(() => wakeLock = null);
        }

        clearInterval(interval);

        interval = null;

        Feather(live, 'play');
    };

    const liveStart = function () {
        try {
            if ('wakeLock' in navigator) {
                navigator.wakeLock.request('screen').then(enabled => wakeLock = enabled);
            }
        } catch (err) {
            console.error(`${err.name}, ${err.message}`);
        }

        liveStartMap();

        interval = setInterval(liveStartMap, 10000);

        Feather(live, 'pause');
    };

    const liveStartMap = function () {
        new Ajax(element.dataset.mapPositionsUrl + '?id_from=' + positionLast.id, 'GET')
            .setAjax(true)
            .setJsonResponse(true)
            .setCallback(liveStartMapPositions)
            .send();
    };

    const liveStartMapPositions = function (trip) {
        distance.textContent = trip.distance_human;
        time.textContent = timeHuman(trip.time);

        const positions = trip.positions;

        if (!positions || !positions.length) {
            return;
        }

        positions.forEach(position => {
            map.setPoint(position);
            map.setMarker(position);

            tableAddPosition(position);
        });

        positionLast = positions[positions.length - 1];

        map.setSpeeds();
        map.setLinePoints();
        map.setIcon('end', positionLast);
        map.flyTo(positionLast);
    };

    const tableAddPosition = function (position) {
        const tbody = element.querySelector('table > tbody');
        const tr = tbody.querySelector('tr');

        const clone = tr.cloneNode(true);
        const tds = clone.querySelectorAll('td');

        tableAddPositionDate(tds[0], position);
        tableAddPositionLatitudeLongitude(tds[1], position);
        tableAddPositionSpeed(tds[2], position);

        tbody.insertBefore(clone, tr);
    };

    const tableAddPositionDate = function (td, position) {
        td.dataset.mapPoint = position.id;
        td.innerHTML = position.date_at;
    };

    const tableAddPositionLatitudeLongitude = function (td, position) {
        const a = td.querySelector('a');

        a.innerHTML = position.latitude + ',' + position.longitude;
        a.href = 'https://maps.google.com/?q=' + position.latitude + ',' + position.longitude;
    };

    const tableAddPositionSpeed = function (td, position) {
        td.dataset.tableSortValue = position.speed;
        td.innerHTML = position.speed_human;
    };

    const timeHuman = function (seconds) {
        return ('00' + Math.floor(seconds / 3600)).slice(-2)
            + ':' + ('00' + Math.floor(seconds / 60 % 60)).slice(-2)
            + ':' + ('00' + Math.floor(seconds % 60)).slice(-2);
    };
})();
