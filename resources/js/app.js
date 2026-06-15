import './bootstrap';

import flatpickr from "flatpickr";

// Định nghĩa hàm khởi tạo để dùng chung
window.initBookingDatePicker = function(element, wireSetCheckin, wireSetCheckout) {
    flatpickr(element, {
        mode: 'range',
        dateFormat: 'Y-m-d',
        minDate: 'today',
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length === 2) {
                // Gọi Livewire set giá trị
                window.Livewire.find(element.getAttribute('wire:id')).set(wireSetCheckin, flatpickr.formatDate(selectedDates[0], 'Y-m-d'));
                window.Livewire.find(element.getAttribute('wire:id')).set(wireSetCheckout, flatpickr.formatDate(selectedDates[1], 'Y-m-d'));
            }
        }
    });
};
