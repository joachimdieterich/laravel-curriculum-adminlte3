window.Popper = require('@popperjs/core'); // for tooltips
window.$ = window.jQuery = require('jquery');
window.bootstrap = require('bootstrap');

import select2 from 'select2/dist/js/select2.full.min';

select2();
window.select2Translation = {
    errorLoading: function () {
        return 'Die Ergebnisse konnten nicht geladen werden.';
    },
    inputTooLong: function (args) {
        var overChars = args.input.length - args.maximum;

        return 'Bitte ' + overChars + ' Zeichen weniger eingeben';
    },
    inputTooShort: function (args) {
        var remainingChars = args.minimum - args.input.length;

        return 'Bitte ' + remainingChars + ' Zeichen mehr eingeben';
    },
    loadingMore: function () {
        return 'Lade mehr Ergebnisse…';
    },
    maximumSelected: function (args) {
        var message = 'Sie können nur ' + args.maximum + ' Element';

        if (args.maximum != 1) {
            message += 'e';
        }

        message += ' auswählen';

        return message;
    },
    noResults: function () {
        return 'Keine Übereinstimmungen gefunden';
    },
    searching: function () {
        return 'Suche…';
    },
    removeAllItems: function () {
        return 'Entferne alle Elemente';
    }
};


window.toLocalISOString = function (date) {
    const pad = (n, length = 2) => String(n).padStart(length, "0");

    const offset = -date.getTimezoneOffset();
    const sign = offset >= 0 ? "+" : "-";
    const absOffset = Math.abs(offset);
    const offsetHours = pad(Math.floor(absOffset / 60));
    const offsetMinutes = pad(absOffset % 60);

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}` +
        `T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}.` +
        `${pad(date.getMilliseconds(), 3)}${sign}${offsetHours}:${offsetMinutes}`;
};

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

window.axios = require('axios');

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

function convertDates(value) {
    if (value instanceof Date) {
        return toLocalISOString(value);
    }

    if (Array.isArray(value)) {
        return value.map(convertDates);
    }

    if (value && Object.getPrototypeOf(value) === Object.prototype) {
        return Object.fromEntries(
            Object.entries(value).map(([key, item]) => [key, convertDates(item)])
        );
    }

    return value;
}

window.axios.interceptors.request.use((config) => {
    if (config.data) {
        config.data = convertDates(config.data);
    }

    return config;
});

/**
 * Next we will register the CSRF Token as a common header with Axios so that
 * all outgoing HTTP requests automatically have it attached. This is just
 * a simple convenience so we don't have to attach every token manually.
 */

let token = document.head.querySelector('meta[name="csrf-token"]');

if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
} else {
    console.error('CSRF token not found: https://laravel.com/docs/csrf#csrf-x-csrf-token');
}