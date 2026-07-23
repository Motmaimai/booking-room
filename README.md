# 🌍 Checkin Nào

**Checkin Nào** là nền tảng du lịch thông minh, kết hợp giữa **Mạng xã hội du lịch**, **OTA (Online Travel Agency)** và **Hệ thống quản lý khách sạn**, giúp người dùng khám phá địa điểm, chia sẻ trải nghiệm, xây dựng lịch trình và đặt phòng trực tuyến.

---

# 🚀 Giới thiệu

Checkin Nào được xây dựng với mục tiêu trở thành hệ sinh thái du lịch toàn diện tại Việt Nam, nơi kết nối giữa:

- 👤 Người yêu thích du lịch
- 🏨 Chủ khách sạn
- 📍 Địa điểm check-in
- 🗺️ Hành trình du lịch
- 📸 Cộng đồng chia sẻ trải nghiệm

Hệ thống được phát triển trên nền tảng **Laravel Framework**, sử dụng mô hình MVC và phân quyền người dùng theo Role.

---

# 🎯 Mục tiêu

- Giúp người dùng dễ dàng khám phá các địa điểm du lịch.
- Chia sẻ trải nghiệm và hình ảnh check-in.
- Xây dựng lịch trình du lịch cá nhân.
- Đặt phòng khách sạn trực tuyến.
- Hỗ trợ chủ khách sạn quản lý booking.
- Xây dựng cộng đồng yêu thích du lịch Việt Nam.

---

# 🛠️ Công nghệ sử dụng

- Laravel Framework
- Blade Template
- TailwindCSS
- MySQL / MariaDB
- Laravel Authentication
- Middleware Authorization
- RESTful Routing
- SEO Friendly URL

---

# 📂 Kiến trúc hệ thống

```
CheckinNao
│
├── Public Website
│   ├── Trang chủ
│   ├── Khách sạn
│   ├── Địa điểm
│   ├── Hành trình
│   └── Trang chính sách
│
├── Authentication
│   ├── Đăng nhập
│   ├── Đăng ký
│   └── Quản lý tài khoản
│
├── User Portal
│   ├── Dashboard
│   ├── Quản lý Booking
│   ├── Tạo địa điểm
│   ├── Tạo hành trình
│   ├── Thông báo
│   └── Hồ sơ cá nhân
│
├── Hotel Portal
│   ├── Dashboard
│   ├── Quản lý khách sạn
│   ├── Booking Manager
│   └── Cập nhật thông tin
│
└── SEO
    ├── Sitemap
    ├── Privacy
    ├── Cookies
    └── Terms
```

---

# 🌐 Public Module

## 🏠 Trang chủ

Hiển thị:

- Banner
- Địa điểm nổi bật
- Khách sạn nổi bật
- Hành trình nổi bật
- Gợi ý khám phá

---

## 🏨 Khách sạn

Cho phép người dùng:

- Xem danh sách khách sạn
- Xem thông tin chi tiết
- Tìm kiếm
- Đặt phòng

---

## 📍 Địa điểm

Hiển thị

- Danh lam thắng cảnh
- Quán ăn
- Cafe
- Địa điểm check-in

---

## 🗺️ Hành trình

Người dùng có thể:

- Khám phá lịch trình
- Xem chi tiết từng ngày
- Tham khảo chi phí
- Lưu lịch trình

---

# 👤 User Module

Sau khi đăng nhập với Role **User**

Bao gồm:

- Dashboard
- Đặt phòng khách sạn
- Quản lý booking
- Tạo địa điểm
- Tạo hành trình
- Thông báo
- Hồ sơ cá nhân

---

# 🏨 Hotel Owner Module

Sau khi đăng nhập với Role **Hotel Owner**

Chức năng:

- Dashboard
- Quản lý khách sạn
- Cập nhật thông tin
- Booking Manager
- Quản lý đơn đặt phòng

---

# 📅 Booking System

Quy trình đặt phòng

```
Khách sạn

↓

Đặt phòng

↓

Thanh toán

↓

Booking thành công

↓

Quản lý booking

↓

Check-in

↓

Check-out
```

---

# 🔐 Authentication & Authorization

Hệ thống phân quyền theo Role

```
Guest

↓

User

↓

Hotel Owner

↓

Administrator
```

Middleware sử dụng

- auth
- role:user
- role:hotel_owner

---

# 🌍 Đa ngôn ngữ

Hệ thống hỗ trợ chuyển đổi ngôn ngữ động.

Ví dụ

```
/lang/{locale}
```

---

# 🔍 SEO

Hệ thống hỗ trợ

- Friendly URL
- Sitemap XML
- Privacy Policy
- Terms of Service
- Cookies Policy

Giúp tối ưu khả năng index của Google.

---

# 📂 Controllers

```
Controllers

├── SiteController
│
├── HotelController
│
├── UserController
│
├── ProfileController
│
├── LanguageController
│
└── SitemapController
```

---

# 👨‍💻 Phân quyền

```
Guest
│
├── Trang chủ
├── Khách sạn
├── Địa điểm
└── Hành trình

↓

User

├── Dashboard
├── Booking
├── Places
├── Itinerary
└── Profile

↓

Hotel Owner

├── Dashboard
├── Hotel Info
├── Booking Manager
└── Update Hotel
```

---

# 🚀 Định hướng phát triển

Các module dự kiến sẽ mở rộng trong tương lai

- ✅ Social Feed
- ✅ Bình luận
- ✅ Like & Follow
- ✅ Chat Realtime
- ✅ Ví điện tử (Wallet)
- ✅ Escrow Payment
- ✅ AI gợi ý địa điểm
- ✅ AI xây dựng lịch trình
- ✅ Đánh giá khách sạn
- ✅ Booking API
- ✅ Mobile App
- ✅ Admin Dashboard
- ✅ Hotel CMS
- ✅ Payment Gateway (VNPay, MoMo, Stripe...)
- ✅ Notification Center
- ✅ Analytics Dashboard

---

# 📈 Roadmap

### Phase 1

- Website giới thiệu
- Địa điểm
- Khách sạn
- Hành trình

---

### Phase 2

- Đặt phòng
- Quản lý Booking
- Quản lý khách sạn

---

### Phase 3

- Social Network
- Feed
- Bình luận
- Like
- Theo dõi

---

### Phase 4

- AI Recommendation
- AI Travel Planner
- Mobile Application

---

# ❤️ Vision

> **Checkin Nào** hướng tới trở thành nền tảng du lịch số hàng đầu Việt Nam, nơi mọi người có thể **Khám phá - Chia sẻ - Đặt phòng - Lên kế hoạch - Kết nối cộng đồng** chỉ trên một hệ sinh thái duy nhất.

---

# 📄 License

Copyright © CheckinNao.

All Rights Reserved.
