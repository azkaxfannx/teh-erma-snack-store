<?php

namespace App\Exceptions;

/**
 * Transaksi Midtrans yang masih menunggu (nomor VA, QR, kode bayar) belum bisa dihentikan: cancel dan expire sama-sama
 * gagal. Status lokal sengaja tidak diubah, sebab pesanan yang tertulis batal sementara VA-nya masih hidup tetap bisa
 * dibayar pembeli. Pesannya aman ditampilkan ke admin dan kasir.
 */
class PaymentNotStoppedException extends CheckoutException {}
