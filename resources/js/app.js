import './bootstrap';
import './maps/discovery-map';
import { prepareImages, prepareImageInputs } from './media/prepare-images';

window.prepareImages = prepareImages;
prepareImageInputs();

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

document.addEventListener("DOMContentLoaded", function () {
    const loader = document.getElementById("global-page-loader");
    // Các trang dùng layout khách (đăng nhập, đăng ký…) không có loader
    if (!loader) return;

    // 1. Khi trang đã tải xong lần đầu -> Ẩn loader mượt mà
    window.addEventListener("load", function () {
        loader.style.opacity = "0";
        loader.style.visibility = "hidden";
    });

    // 2. Khi người dùng bấm vào các thẻ link <a> để chuyển trang nội bộ -> Hiện lại loader
    document.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", function (e) {
            const href = this.getAttribute("href");

            // Bỏ qua các liên kết đặc biệt (#, javascript, mở tab mới _blank, download)
            if (
                !href ||
                href.startsWith("#") ||
                href.startsWith("javascript:") ||
                this.getAttribute("target") === "_blank" ||
                this.hasAttribute("download")
            ) {
                return;
            }

            // Hiển thị lại loader khi chuyển trang
            loader.style.visibility = "visible";
            loader.style.opacity = "1";
        });
    });
});

// 3. Xử lý trường hợp người dùng bấm nút Back/Forward trên trình duyệt
window.addEventListener("pageshow", function (event) {
    if (event.persisted) {
        const loader = document.getElementById("global-page-loader");
        if (!loader) return;
        loader.style.opacity = "0";
        loader.style.visibility = "hidden";
    }
});
