<?php
/**
 * SiStok Pro - Proses Logout
 */
require_once __DIR__ . '/config.php';
Auth::logout(); // Hancurkan session dan redirect ke login
