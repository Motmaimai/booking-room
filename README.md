# 🚀 Base Blog - Laravel

Một mẫu **Blog cơ bản** xây dựng bằng Laravel, tối ưu cho việc viết bài, quản lý nội dung và phát triển nhanh.

---

## 📌 Giới thiệu

Dự án này là một **base blog đơn giản** giúp bạn:

- ✍️ Viết và quản lý bài viết
- 🗂️ Phân loại bài viết theo danh mục
- 🔎 Tối ưu SEO cơ bản
- ⚡ Dễ dàng mở rộng và tùy chỉnh

Phù hợp cho:

- Blog cá nhân
- Website chia sẻ kiến thức
- Trang tin nội bộ

---

## 🛠️ Công nghệ sử dụng

- **Laravel** – Framework PHP mạnh mẽ
- **Blade Template** – Hệ thống view của Laravel
- **Tailwind CSS** (tuỳ chọn) – Styling hiện đại
- **MySQL** – Database

---

## ⚙️ Cài đặt

### 1. Clone project

```bash
git clone https://github.com/your-repo/base-blog.git
cd base-blog
```

### 2. Cài đặt dependencies

```bash
composer install
npm install
```

### 3. Cấu hình môi trường

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Kết nối database

Cập nhật file `.env`:

```env
DB_DATABASE=your_db
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Chạy migration

```bash
php artisan migrate
```

### 6. Chạy project

```bash
php artisan serve
```

---

## 📂 Cấu trúc cơ bản

```
app/
resources/views/
routes/web.php
database/migrations/
```

---

## ✨ Tính năng chính

- CRUD bài viết
- Quản lý danh mục
- Trang chi tiết bài viết
- Trang danh sách blog
- SEO cơ bản (meta title, description)

---

## 📞 Liên hệ

- 🌐 Website: https://vietnamcong.com
- 📱 Số điện thoại: 0981772022
- 📧 Email: vietnamcong.it@gmail.com

---

## 📄 License

Dự án được phát hành dưới giấy phép **MIT**.

---

## 💡 Ghi chú

Bạn có thể mở rộng thêm:

- Hệ thống comment
- Đăng nhập người dùng
- Admin dashboard
- API cho mobile

---

> Made with ❤️ by VietnamCong

