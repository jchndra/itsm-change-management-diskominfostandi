import $ from 'jquery';
import select2 from 'select2';

import 'select2/dist/css/select2.min.css';
import '../css/select2-theme.css';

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
