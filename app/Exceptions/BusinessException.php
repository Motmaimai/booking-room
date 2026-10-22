<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Lỗi nghiệp vụ có thông báo an toàn để hiển thị cho người dùng
 * (vd: số dư không đủ, đơn không còn ở trạng thái cho phép thao tác).
 */
class BusinessException extends RuntimeException
{
}
