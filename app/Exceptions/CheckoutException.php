<?php

namespace App\Exceptions;

use RuntimeException;

/** Lỗi nghiệp vụ khi đặt hàng/hủy đơn (hết hàng, đơn đã đổi trạng thái...). Message hiển thị thẳng cho khách. */
class CheckoutException extends RuntimeException
{
}
