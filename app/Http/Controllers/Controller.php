<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve jumlah baris per halaman dari query request dengan batas pilihan yang aman.
     *
     * @param  array<int, int>  $allowed
     */
    protected function resolvePerPage(Request $request, int $default = 10, array $allowed = [5, 10, 15, 25, 50, 100]): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }
}
