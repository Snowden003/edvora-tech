// Shared Persian formatters. Intl objects are expensive to construct, so create
// them once per page instead of once per card (or per render).

let numberFormatter;
let dateFormatter;

function getNumberFormatter() {
    if (numberFormatter === undefined) {
        try {
            numberFormatter = new Intl.NumberFormat('fa-IR');
        } catch (e) {
            numberFormatter = null;
        }
    }
    return numberFormatter;
}

function getDateFormatter() {
    if (dateFormatter === undefined) {
        try {
            dateFormatter = new Intl.DateTimeFormat('fa-IR', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
            });
        } catch (e) {
            dateFormatter = null;
        }
    }
    return dateFormatter;
}

export function formatPersianNumber(value) {
    if (value === null || value === undefined || Number.isNaN(Number(value))) {
        return '۰';
    }

    const formatter = getNumberFormatter();
    return formatter ? Number(value).toLocaleString('fa-IR') : String(value);
}

const persianDateCache = new Map();

export function formatPersianDate(dateStr) {
    if (!dateStr) return 'نامشخص';

    const key = String(dateStr);
    const cached = persianDateCache.get(key);
    if (cached !== undefined) return cached;

    let result = key;
    try {
        const formatter = getDateFormatter();
        const date = new Date(key);
        if (!Number.isNaN(date.getTime())) {
            result = formatter
                ? formatter.format(date)
                : date.toLocaleDateString('fa-IR');
        }
    } catch (e) {
        result = key;
    }

    // Keep the cache bounded for long-lived sessions.
    if (persianDateCache.size > 300) {
        persianDateCache.clear();
    }
    persianDateCache.set(key, result);

    return result;
}

export const fa = formatPersianNumber;
