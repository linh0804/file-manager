# PHP File Manager

PHP File Manager

## Nâng cấp từ 1.x lên 2.0.0

Các trang PHP và API đã đổi dấu gạch dưới thành dấu gạch ngang, ví dụ `file_info.php` thành `file-info.php`. Giải nén đè sẽ để lại các file PHP cũ.

1. Sao lưu thư mục cài đặt, bao gồm file ẩn `.env.php` nếu có.
2. Giải nén `release.zip` vào thư mục trống và chép lại `.env.php` trước khi đưa bản mới lên web.
3. Thay thư mục cài đặt cũ bằng thư mục mới. Giữ bản sao lưu ngoài thư mục web.
4. Cập nhật các liên kết đã lưu và URL gọi API.

## Cài đặt nhanh

### Cài đặt bằng file php

Tạo một file php, dán code ở [file này](https://static.nightmare.top/app/file-manager-php/install_php) vào và chạy nó.

### Cài đặt thủ công (FTP, SSH, File Manager,...)

Tải file zip ở Release về, giải nén vào 1 thư mục.

### Shell (Bash)

cd to dir manager

```
cd manager
```

run

```
curl -s https://static.nightmare.top/app/file-manager-php/install_upgrade_sh | bash
```

### Cài đặt cho Unix Systemd

```bash
curl -Ls https://static.nightmare.top/app/file-manager-php/install_unix | bash
```

### Termux

```
curl -s https://static.nightmare.top/app/file-manager-php/install_termux | bash
```

## Lưu ý cài đặt

Bạn có tên miền `localhost.com` và thư mục web tương ứng là `public_html`, thì phải giải nén vào thư mục con của nó như `public_html/manager` chẳng hạn.

## Tài khoản quản trị mặc định

  * `admin`
  * `!!!123456789!!!`

## Một số ảnh đính kèm

![image](screenshot.png)

![image](screenshot1.png)
