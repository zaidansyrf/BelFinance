@if ($paginator->total() > 0)
    @php
        $currentPerPage = $paginator->perPage();
        $perPageOptions = array_values(array_unique([10, 15, 25, 50, $currentPerPage]));
        sort($perPageOptions);
    @endphp
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}"
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 w-full">
        {{-- Info halaman, jumlah data, & pilihan baris per halaman (tampil di mobile & desktop) --}}
        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-3 gap-y-2 text-center sm:text-left">
            <p class="text-xs sm:text-sm text-gray-600 leading-5">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-gray-800">{{ $paginator->firstItem() }}</span>
                    –
                    <span class="font-semibold text-gray-800">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-semibold text-gray-800">{{ $paginator->count() }}</span>
                @endif
                dari
                <span class="font-semibold text-gray-800">{{ $paginator->total() }}</span>
                data
                <!-- @if ($paginator->hasPages())
                    <span class="text-gray-300 mx-1">|</span>
                    <span>Hal. <span class="font-semibold text-gray-800">{{ $paginator->currentPage() }}</span>/{{ $paginator->lastPage() }}</span>
                @endif -->
            </p>

            <label class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                <!-- <span>Baris:</span> -->
                <select data-ajax-per-page aria-label="Jumlah baris per halaman"
                    class="h-8 px-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#2B7A78]/30 focus:border-[#2B7A78] cursor-pointer transition">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($currentPerPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        {{-- Tombol halaman (Previous, Nomor Halaman, Next) — tampil di mobile & desktop --}}
        @if ($paginator->hasPages())
            <div class="flex flex-wrap items-center justify-center sm:justify-end gap-1">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                        <span class="inline-flex items-center justify-center h-8 sm:h-9 px-2 sm:px-2.5 text-xs sm:text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 cursor-default rounded-lg" aria-hidden="true">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                        class="inline-flex items-center justify-center h-8 sm:h-9 px-2 sm:px-2.5 text-xs sm:text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-slate-50 hover:text-[#2B7A78] hover:border-[#2B7A78] focus:outline-none focus:ring-2 focus:ring-[#2B7A78]/30 transition"
                        aria-label="{{ __('pagination.previous') }}">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span aria-disabled="true">
                            <span class="inline-flex items-center justify-center h-8 sm:h-9 px-2 sm:px-2.5 text-xs sm:text-sm font-medium text-gray-500 bg-white border border-gray-200 cursor-default rounded-lg">{{ $element }}</span>
                        </span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page">
                                    <span class="inline-flex items-center justify-center min-w-[2rem] sm:min-w-[2.25rem] h-8 sm:h-9 px-2.5 sm:px-3 text-xs sm:text-sm font-semibold text-white bg-[#2B7A78] border border-[#2B7A78] cursor-default rounded-lg shadow-sm">{{ $page }}</span>
                                </span>
                            @else
                                <a href="{{ $url }}"
                                    class="inline-flex items-center justify-center min-w-[2rem] sm:min-w-[2.25rem] h-8 sm:h-9 px-2.5 sm:px-3 text-xs sm:text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-slate-50 hover:text-[#2B7A78] hover:border-[#2B7A78] focus:outline-none focus:ring-2 focus:ring-[#2B7A78]/30 transition"
                                    aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                        class="inline-flex items-center justify-center h-8 sm:h-9 px-2 sm:px-2.5 text-xs sm:text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-slate-50 hover:text-[#2B7A78] hover:border-[#2B7A78] focus:outline-none focus:ring-2 focus:ring-[#2B7A78]/30 transition"
                        aria-label="{{ __('pagination.next') }}">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <span class="inline-flex items-center justify-center h-8 sm:h-9 px-2 sm:px-2.5 text-xs sm:text-sm font-medium text-gray-400 bg-gray-50 border border-gray-200 cursor-default rounded-lg" aria-hidden="true">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </span>
                @endif
            </div>
        @endif
    </nav>
@endif
