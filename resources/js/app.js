import $ from 'jquery';
import select2 from 'select2';

import 'select2/dist/css/select2.min.css';
import '../css/select2-theme.css';
import {
    EMPTY_PASSWORD_STRENGTH,
    describeRequirementSummary,
    evaluatePasswordRequirements,
    evaluatePasswordStrength,
    segmentClassFor,
} from './password-strength.js';

window.$ = window.jQuery = $;

select2(window, $);

const select2Language = {
    noResults: () => 'Tidak ada sistem/layanan yang cocok',
    searching: () => 'Mencari...',
};

function syncSelectToLivewire(select) {
    const componentElement = select.closest('[wire\\:id]');
    const component = componentElement
        ? window.Livewire?.find(componentElement.getAttribute('wire:id'))
        : null;

    if (!component) {
        return;
    }

    const property = select.dataset.wireModel ?? 'application_id';

    component.set(property, select.value ?? '');
}

function initSelect2(root = document) {
    root.querySelectorAll('select[data-select2-enabled]').forEach((select) => {
        if (select.dataset.select2Ready === 'true') {
            return;
        }

        select.dataset.select2Ready = 'true';

        const $select = $(select);

        $select.select2({
            placeholder: select.dataset.placeholder ?? '-- Pilih --',
            allowClear: true,
            width: '100%',
            language: select2Language,
        });

        $select.on('select2:select select2:unselect', () => {
            syncSelectToLivewire(select);
        });

        if (select.id !== '') {
            $select
                .nextAll('.select2-container')
                .first()
                .find('.select2-selection--single')
                .attr('id', `${select.id}-select2`);
        }
    });
}

function destroySelect2(root = document) {
    root.querySelectorAll('select[data-select2-enabled]').forEach((select) => {
        if (select.dataset.select2Ready !== 'true') {
            return;
        }

        $(select).select2('destroy');
        delete select.dataset.select2Ready;
    });
}

document.addEventListener('livewire:init', () => initSelect2());
document.addEventListener('livewire:navigated', () => initSelect2());
document.addEventListener('livewire:navigating', () => destroySelect2());

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSelect2());
} else {
    initSelect2();
}

function createPasswordForm(config = {}) {
    return {
        minLength: Number(config.minLength ?? 12),
        currentPassword: '',
        password: '',
        confirmation: '',
        showCurrent: false,
        showPassword: false,
        showConfirmation: false,
        strength: { ...EMPTY_PASSWORD_STRENGTH },
        requirements: {
            minLength: false,
            mixedCase: false,
            number: false,
            symbol: false,
            confirmation: false,
        },
        requirementSummary: 'Syarat minimal 12 karakter belum terpenuhi.',
        userTerms: [],
        syncInterval: null,

        init() {
            this.userTerms = [this.$el.dataset.userName, this.$el.dataset.userEmail].filter(Boolean);
            this.syncFromDom();

            this.$wire.on('password-form-reset', () => this.resetForm());
            this.$wire.on('password-updated', () => this.resetForm());

            ['current_password', 'password', 'password_confirmation'].forEach((property) => {
                this.$wire.$watch(property, () => this.$nextTick(() => this.syncFromDom()));
            });

            // Password manager/autofill kadang mengisi kolom tanpa memicu event input.
            this.syncInterval = window.setInterval(() => this.syncFromDom(), 500);
        },

        destroy() {
            if (this.syncInterval) {
                window.clearInterval(this.syncInterval);
            }
        },

        syncFromDom() {
            const current = this.$refs.currentPassword?.value ?? '';
            const password = this.$refs.password?.value ?? '';
            const confirmation = this.$refs.passwordConfirmation?.value ?? '';

            if (current === '' && password === '' && confirmation === '') {
                if (this.currentPassword !== '' || this.password !== '' || this.confirmation !== '') {
                    this.currentPassword = '';
                    this.password = '';
                    this.confirmation = '';
                    this.refreshIndicators();
                }

                return;
            }

            this.currentPassword = current;
            this.password = password;
            this.confirmation = confirmation;
            this.refreshIndicators();
        },

        refreshIndicators() {
            this.strength = evaluatePasswordStrength(this.password, {
                minLength: this.minLength,
                userTerms: this.userTerms,
            });
            this.requirements = evaluatePasswordRequirements(this.password, this.confirmation, {
                minLength: this.minLength,
            });
            this.requirementSummary = describeRequirementSummary(
                this.requirements,
                this.password,
                this.confirmation,
                { minLength: this.minLength },
            );
        },

        resetForm() {
            if (this.$refs.currentPassword) {
                this.$refs.currentPassword.value = '';
            }

            if (this.$refs.password) {
                this.$refs.password.value = '';
            }

            if (this.$refs.passwordConfirmation) {
                this.$refs.passwordConfirmation.value = '';
            }

            this.currentPassword = '';
            this.password = '';
            this.confirmation = '';
            this.showCurrent = false;
            this.showPassword = false;
            this.showConfirmation = false;
            this.refreshIndicators();
        },

        get canSubmit() {
            return (
                this.currentPassword.length > 0 &&
                this.password.length >= this.minLength &&
                this.confirmation.length > 0
            );
        },

        get strengthVisible() {
            return this.password.length > 0;
        },

        segmentClass(index) {
            return segmentClassFor(this.strength, index);
        },
    };
}

window.passwordForm = createPasswordForm;
