const COMMON_WEAK_WORDS = [
    'password',
    'kata sandi',
    'katasandi',
    'admin',
    'qwerty',
    '12345',
    'rahasia',
    'bekasi',
    'diskominfo',
];

const STRENGTH_LEVELS = {
    too_short: {
        label: 'Terlalu pendek',
        segments: 1,
        barClass: 'bg-rose-500',
        labelClass: 'text-rose-600',
    },
    weak: {
        label: 'Lemah',
        segments: 1,
        barClass: 'bg-rose-500',
        labelClass: 'text-rose-600',
    },
    medium: {
        label: 'Sedang',
        segments: 2,
        barClass: 'bg-amber-400',
        labelClass: 'text-amber-600',
    },
    strong: {
        label: 'Kuat',
        segments: 3,
        barClass: 'bg-emerald-300',
        labelClass: 'text-emerald-600',
    },
    very_strong: {
        label: 'Sangat kuat',
        segments: 4,
        barClass: 'bg-emerald-500',
        labelClass: 'text-emerald-700',
    },
};

export const EMPTY_PASSWORD_STRENGTH = {
    level: 'empty',
    label: '',
    segments: 0,
    barClass: '',
    labelClass: '',
};

function hasSequence(value) {
    const lower = value.toLowerCase();

    for (let index = 0; index <= lower.length - 4; index++) {
        const chunk = lower.slice(index, index + 4);
        let ascending = true;
        let descending = true;

        for (let offset = 1; offset < chunk.length; offset++) {
            const previous = chunk.charCodeAt(offset - 1);
            const current = chunk.charCodeAt(offset);

            if (current !== previous + 1) {
                ascending = false;
            }

            if (current !== previous - 1) {
                descending = false;
            }
        }

        if (ascending || descending) {
            return true;
        }
    }

    return false;
}

function hasRepeatedCharacters(value) {
    return /(.)\1{2,}/.test(value);
}

function normalizeTerm(term) {
    return String(term ?? '')
        .toLowerCase()
        .replace(/[^a-z0-9]/g, '');
}

function buildUserTerms(userTerms) {
    const terms = [];

    userTerms.forEach((term) => {
        const raw = String(term ?? '').trim().toLowerCase();

        if (raw.length >= 3) {
            terms.push(raw);
        }

        raw.split(/[\s@._-]+/).forEach((part) => {
            if (part.length >= 3) {
                terms.push(part);
            }
        });

        const normalized = normalizeTerm(term);

        if (normalized.length >= 3) {
            terms.push(normalized);
        }
    });

    return [...new Set(terms.filter((term) => term.length >= 3))];
}

function containsUserTerm(value, userTerms) {
    const lower = value.toLowerCase();
    const normalized = normalizeTerm(value);

    return buildUserTerms(userTerms).some(
        (term) => lower.includes(term) || normalized.includes(normalizeTerm(term)),
    );
}

export function evaluatePasswordStrength(password, options = {}) {
    const value = String(password ?? '');
    const minLength = Number(options.minLength ?? 12);

    if (value.length === 0) {
        return { ...EMPTY_PASSWORD_STRENGTH };
    }

    if ([...value].length < minLength) {
        return {
            level: 'too_short',
            ...STRENGTH_LEVELS.too_short,
        };
    }

    const length = [...value].length;
    let score = 1;

    if (length >= 14) {
        score += 1;
    }

    if (length >= 16) {
        score += 1;
    }

    const characterTypes = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((pattern) =>
        pattern.test(value),
    ).length;

    score += Math.max(0, characterTypes - 1);

    const lower = value.toLowerCase();
    const lowerWithoutSpaces = lower.replace(/\s+/g, '');

    if (COMMON_WEAK_WORDS.some((word) => lower.includes(word) || lowerWithoutSpaces.includes(word.replace(/\s+/g, '')))) {
        score -= 2;
    }

    if (hasRepeatedCharacters(value)) {
        score -= 1;
    }

    if (hasSequence(value)) {
        score -= 1;
    }

    if (containsUserTerm(value, options.userTerms ?? [])) {
        score -= 2;
    }

    if (score <= 1) {
        return { level: 'weak', ...STRENGTH_LEVELS.weak };
    }

    if (score <= 3) {
        return { level: 'medium', ...STRENGTH_LEVELS.medium };
    }

    if (score === 4) {
        return { level: 'strong', ...STRENGTH_LEVELS.strong };
    }

    return { level: 'very_strong', ...STRENGTH_LEVELS.very_strong };
}

export function evaluatePasswordRequirements(password, confirmation = '', options = {}) {
    const value = String(password ?? '');
    const confirmationValue = String(confirmation ?? '');
    const minLength = Number(options.minLength ?? 12);

    return {
        minLength: [...value].length >= minLength,
        mixedCase: /[a-z]/.test(value) && /[A-Z]/.test(value),
        number: /\d/.test(value),
        symbol: /[^A-Za-z0-9]/.test(value),
        confirmation: confirmationValue.length > 0 && confirmationValue === value,
    };
}

export function describeRequirementSummary(requirements, password, confirmation, options = {}) {
    const minLength = Number(options.minLength ?? 12);
    const minLengthStatus = requirements.minLength
        ? `Syarat minimal ${minLength} karakter terpenuhi.`
        : `Syarat minimal ${minLength} karakter belum terpenuhi.`;

    if (!password) {
        return minLengthStatus;
    }

    const suggestionCount = [
        requirements.mixedCase,
        requirements.number,
        requirements.symbol,
    ].filter(Boolean).length;

    const parts = [minLengthStatus, `Saran karakter terpenuhi ${suggestionCount} dari 3.`];

    if (confirmation) {
        parts.push(
            requirements.confirmation
                ? 'Konfirmasi kata sandi cocok.'
                : 'Konfirmasi kata sandi belum cocok.',
        );
    }

    return parts.join(' ');
}

export function segmentClassFor(strength, segmentIndex) {
    if (!strength || strength.segments < segmentIndex) {
        return 'bg-slate-200';
    }

    return strength.barClass;
}
