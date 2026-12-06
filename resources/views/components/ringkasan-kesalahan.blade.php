@props(['judul' => 'Ada isian yang perlu diperbaiki'])

@if ($errors->any())
  <div class="ringkasan-salah" role="alert" tabindex="-1" id="ringkasan-kesalahan">
    <h2><x-ikon nama="peringatan" /> {{ $judul }}</h2>
    <p class="mb-2">Tekan salah satu pesan di bawah untuk langsung menuju isian yang bersangkutan.</p>
    <ul>
      @foreach ($errors->getBag('default')->messages() as $kunci => $daftarPesan)
        @php
          // Kesalahan tingkat kelompok (misalnya "belum ada anggota") tidak
          // menunjuk satu isian. Tautnya diarahkan ke bagian formulir yang tepat.
          $tujuan = $kunci === 'anggota' ? 'bagian-b' : \App\Support\Medan::id($kunci);
        @endphp
        @foreach ($daftarPesan as $pesan)
          <li>
            <a href="#{{ $tujuan }}" data-sasaran="{{ $tujuan }}">{{ $pesan }}</a>
          </li>
        @endforeach
      @endforeach
    </ul>
  </div>
@endif
