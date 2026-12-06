@extends('layouts.app')

@section('isi')
  <h1 class="mb-1">Rekap Pendataan</h1>
  <p class="teks-redup mb-4">
    Pilih wilayah dan tanggal acuan. Seluruh angka dihitung dari data keluarga pada saat halaman ini dibuka,
    jadi angka selalu mengikuti data terbaru.
  </p>

  <form method="GET" action="{{ route('rekap.index') }}" class="kartu mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-6">
        <label class="form-label" for="wilayah_id">Wilayah yang ingin dilihat</label>
        <select class="form-select" id="wilayah_id" name="wilayah_id" required>
          <option value="">- Pilih wilayah -</option>
          @foreach ($pilihan as $w)
            <option value="{{ $w->id }}" @selected($wilayah && $wilayah->id === $w->id)>{{ $w->namaLengkap() }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="tanggal">Tanggal acuan</label>
        <input class="form-control" id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}">
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-utama w-100">
          <x-ikon nama="rekap" />
          Tampilkan Rekap
        </button>
      </div>
    </div>
  </form>

  @if ($wilayah && $ringkasan)
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h2 class="mb-0">Rekap {{ $wilayah->namaLengkap() }}</h2>
      <p class="teks-redup mb-0">Keadaan per {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('j F Y') }}</p>
    </div>

    <div class="kartu panel-angka mb-4">
      <div class="row g-3">
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Jumlah KK" :nilai="$ringkasan['jumlah_kk']" ikon="keluarga" satuan="KK" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Jumlah anggota" :nilai="$ringkasan['jumlah_anggota']" ikon="keluarga" satuan="orang" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Balita" :nilai="$ringkasan['balita']" ikon="bayi" satuan="anak" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Lanjut usia" :nilai="$ringkasan['lansia']" ikon="daun" satuan="orang" />
        </div>
      </div>
    </div>

    <section class="kartu mb-4">
      <h2 class="h3 mb-3">Ringkasan lengkap</h2>
      <div class="table-responsive">
        <table class="table table-bordered align-middle tabel-ringkas mb-0">
          <caption class="visually-hidden">Ringkasan angka wilayah terpilih</caption>
          <tbody>
            <tr>
              <th scope="row">Jumlah rumah tangga (KRT)</th>
              <td>{{ $ringkasan['jumlah_krt'] }} rumah tangga, {{ $ringkasan['jumlah_kk'] }} kartu keluarga</td>
            </tr>
            <tr>
              <th scope="row">Jumlah anggota</th>
              <td>{{ $ringkasan['jumlah_anggota'] }} orang (laki-laki {{ $ringkasan['laki_laki'] }}, perempuan {{ $ringkasan['perempuan'] }})</td>
            </tr>
            <tr><th scope="row">Pasangan Usia Subur</th><td>{{ $ringkasan['pus'] }}</td></tr>
            <tr><th scope="row">Wanita Usia Subur</th><td>{{ $ringkasan['wus'] }}</td></tr>
            <tr><th scope="row">3 Buta</th><td>{{ $ringkasan['tiga_buta'] }}</td></tr>
            <tr><th scope="row">Berkebutuhan khusus</th><td>{{ $ringkasan['berkebutuhan_khusus'] }}</td></tr>
            <tr><th scope="row">Ibu hamil</th><td>{{ $ringkasan['ibu_hamil'] }}</td></tr>
            <tr><th scope="row">Ibu menyusui</th><td>{{ $ringkasan['ibu_menyusui'] }}</td></tr>
            <tr><th scope="row">Akseptor KB</th><td>{{ $ringkasan['akseptor_kb'] }}</td></tr>
            <tr><th scope="row">Ikut Posyandu</th><td>{{ $ringkasan['ikut_posyandu'] }}</td></tr>
            <tr><th scope="row">KK mempunyai jamban keluarga</th><td>{{ $ringkasan['kk_punya_jamban'] }}</td></tr>
            <tr><th scope="row">KK mempunyai tempat pembuangan sampah</th><td>{{ $ringkasan['kk_tempat_sampah'] }}</td></tr>
            <tr><th scope="row">KK mempunyai saluran pembuangan air limbah</th><td>{{ $ringkasan['kk_saluran_air_limbah'] }}</td></tr>
            <tr><th scope="row">KK mengikuti UP2K</th><td>{{ $ringkasan['kk_ikut_up2k'] }}</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    @if (count($perAnak) > 0)
      <section class="kartu mb-4">
        <h2 class="h3 mb-3">Rincian per wilayah di bawahnya</h2>
        <div class="tabel-gulir">
          <table class="table table-bordered align-middle">
            <caption class="visually-hidden">Rincian angka setiap wilayah bawahan</caption>
            <thead>
              <tr>
                <th scope="col">Wilayah</th>
                <th scope="col">KRT</th>
                <th scope="col">KK</th>
                <th scope="col">Anggota</th>
                <th scope="col">Balita</th>
                <th scope="col">PUS</th>
                <th scope="col">WUS</th>
                <th scope="col">Ibu hamil</th>
                <th scope="col">Ibu menyusui</th>
                <th scope="col">Lanjut usia</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($perAnak as $baris)
                <tr>
                  <th scope="row" class="fw-bold">{{ $baris['wilayah']->namaLengkapSatu() }}</th>
                  <td class="angka">{{ $baris['ringkasan']['jumlah_krt'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['jumlah_kk'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['jumlah_anggota'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['balita'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['pus'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['wus'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['ibu_hamil'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['ibu_menyusui'] }}</td>
                  <td class="angka">{{ $baris['ringkasan']['lansia'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    @endif

    <section class="kartu">
      <h2 class="h3 mb-3">Ibu hamil, melahirkan, dan kematian</h2>
      <div class="tabel-gulir">
        <table class="table table-bordered align-middle">
          <caption class="visually-hidden">Catatan ibu hamil, kelahiran, dan kematian pada wilayah ini</caption>
          <thead>
            <tr>
              <th scope="col">Nama ibu</th>
              <th scope="col">Nama suami</th>
              <th scope="col">Status</th>
              <th scope="col">Nama bayi</th>
              <th scope="col">L/P bayi</th>
              <th scope="col">Tanggal lahir</th>
              <th scope="col">Akte kelahiran</th>
              <th scope="col">Nama yang meninggal</th>
              <th scope="col">Tanggal meninggal</th>
              <th scope="col">Sebab</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($barisBumil as $b)
              <tr>
                <td>{{ $b['nama_ibu'] ?? '-' }}</td>
                <td>{{ $b['nama_suami'] ?? '-' }}</td>
                <td>{{ $b['status'] }}</td>
                <td>{{ $b['nama_bayi'] ?? '-' }}</td>
                <td>{{ $b['jenis_kelamin_bayi'] ?? '-' }}</td>
                <td class="angka">{{ $b['tanggal_lahir']?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $b['akte_kelahiran'] === null ? '-' : ($b['akte_kelahiran'] ? 'Ada' : 'Tidak ada') }}</td>
                <td>{{ $b['nama_meninggal'] ?? '-' }}</td>
                <td class="angka">{{ $b['tanggal_meninggal']?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $b['sebab_meninggal'] ?? '-' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="10">Tidak ada catatan ibu hamil, kelahiran, atau kematian pada wilayah ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  @else
    <x-keadaan-kosong ikon="rekap">
      <p class="teks-tebal mb-1">Belum ada wilayah yang dipilih.</p>
      <p class="mb-0">Pilih wilayah pada daftar di atas, lalu tekan Tampilkan Rekap.</p>
    </x-keadaan-kosong>
  @endif
@endsection
