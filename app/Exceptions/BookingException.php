<?php

namespace App\Exceptions;

use DomainException;

/** Aturan bisnis pemesanan dilanggar; pesannya aman ditampilkan ke pengguna. */
class BookingException extends DomainException {}
