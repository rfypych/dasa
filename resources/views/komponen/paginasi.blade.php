@if ($paginator->hasPages())
  <nav aria-label="Halaman daftar">
    <p class="paginasi-keterangan mb-2">
      Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }}
      dari {{ $paginator->total() }} data.
    </p>

    <ul class="pagination">
      {{-- Tombol sebelumnya --}}
      @if ($paginator->onFirstPage())
        <li class="page-item disabled" aria-disabled="true">
          <span class="page-link">
            <span aria-hidden="true">&laquo;</span>
            <span class="visually-hidden">Halaman sebelumnya</span>
          </span>
        </li>
      @else
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
            <span aria-hidden="true">&laquo;</span>
            <span class="visually-hidden">Halaman sebelumnya</span>
          </a>
        </li>
      @endif

      {{-- Nomor halaman --}}
      @foreach ($elements as $element)
        @if (is_string($element))
          <li class="page-item disabled" aria-disabled="true">
            <span class="page-link">{{ $element }}</span>
          </li>
        @endif

        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <li class="page-item active" aria-current="page">
                <span class="page-link">
                  <span class="visually-hidden">Halaman </span>{{ $page }}
                </span>
              </li>
            @else
              <li class="page-item">
                <a class="page-link" href="{{ $url }}">
                  <span class="visually-hidden">Halaman </span>{{ $page }}
                </a>
              </li>
            @endif
          @endforeach
        @endif
      @endforeach

      {{-- Tombol berikutnya --}}
      @if ($paginator->hasMorePages())
        <li class="page-item">
          <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
            <span aria-hidden="true">&raquo;</span>
            <span class="visually-hidden">Halaman berikutnya</span>
          </a>
        </li>
      @else
        <li class="page-item disabled" aria-disabled="true">
          <span class="page-link">
            <span aria-hidden="true">&raquo;</span>
            <span class="visually-hidden">Halaman berikutnya</span>
          </span>
        </li>
      @endif
    </ul>
  </nav>
@endif
