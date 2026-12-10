@extends('layout.master')
@section('Sampah', 'active')
@section('title', 'Data Terhapus')
@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body table-title">
                    <div class="judul">
                        <h3 class="font-weight-bold">Data Terhapus</h3>
                        <h6 class="font-weight-normal mb-0">Pulihkan data yang terhapus, atau hapus permanen.</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <ul class="nav trash-tabs" role="tablist">
                        @foreach ($label as $tipe => $nama)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link @if ($loop->first) active @endif" data-bs-toggle="tab" data-bs-target="#tab-{{ $tipe }}" type="button" role="tab">
                                {{ $nama }} <span class="trash-count" data-tipe="{{ $tipe }}">{{ count($data[$tipe]) }}</span>
                            </button>
                        </li>
                        @endforeach
                    </ul>
                    <div class="tab-content trash-content">
                        @foreach ($label as $tipe => $nama)
                        <div class="tab-pane fade @if ($loop->first) show active @endif" id="tab-{{ $tipe }}" role="tabpanel">
                            <ul class="trash-list">
                                @forelse ($data[$tipe] as $item)
                                <li data-tipe="{{ $tipe }}" data-id="{{ $item['id'] }}">
                                    <div class="trash-info">
                                        <strong>{{ $item['judul'] ?: '(tanpa nama)' }}</strong>
                                        <small>{{ $item['ket'] ?: '-' }}</small>
                                    </div>
                                    <span class="trash-time" title="{{ $item['deleted_at'] }}">Dihapus {{ \Carbon\Carbon::parse($item['deleted_at'])->locale('id')->diffForHumans() }}@if (! empty($item['oleh']))<br>oleh {{ $item['oleh'] }}@endif</span>
                                    <div class="trash-actions">
                                        <button type="button" class="btn btn-sm btn-outline-primary trash-restore"><i class="mdi mdi-restore"></i> Pulihkan</button>
                                        <button type="button" class="btn btn-action btn-outline-danger trash-force" title="Hapus permanen" aria-label="Hapus permanen"><i class="mdi mdi-delete-forever"></i></button>
                                    </div>
                                </li>
                                @empty
                                <li class="trash-empty"><i class="mdi mdi-delete-empty-outline"></i>Tidak ada {{ strtolower($nama) }} yang terhapus.</li>
                                @endforelse
                            </ul>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    $(function() {
        const selesai = ($li, pesan) => {
            const tipe = $li.data('tipe');
            const $ul = $li.closest('.trash-list');
            $li.slideUp(220, () => {
                $li.remove();
                const $c = $(`.trash-count[data-tipe="${tipe}"]`);
                $c.text(Math.max(0, +$c.text() - 1));
                if (!$ul.children().length) $ul.append('<li class="trash-empty"><i class="mdi mdi-delete-empty-outline"></i>Tidak ada data yang terhapus.</li>');
            });
            Swal.fire({ icon: 'success', title: pesan, position: 'top-end', showConfirmButton: false, timer: 1600, width: '360px' });
        };
        const gagal = err => Swal.fire({ icon: 'error', title: 'Gagal', text: err.response?.data?.message || 'Terjadi kesalahan.' });

        $('.trash-list').on('click', '.trash-restore', function() {
            const $li = $(this).closest('li');
            axios.post(`/sampah/${$li.data('tipe')}/${$li.data('id')}/pulihkan`)
                .then(() => selesai($li, 'Data dipulihkan')).catch(gagal);
        });
        $('.trash-list').on('click', '.trash-force', function() {
            const $li = $(this).closest('li');
            Swal.fire({
                title: 'Hapus permanen?', text: 'Data (termasuk file lampiran) tidak dapat dikembalikan lagi.', icon: 'warning',
                showCancelButton: true, confirmButtonText: 'Hapus permanen', cancelButtonText: 'Batal', reverseButtons: true,
            }).then(r => {
                if (!r.isConfirmed) return;
                axios.post(`/sampah/${$li.data('tipe')}/${$li.data('id')}/hapus-permanen`)
                    .then(() => selesai($li, 'Dihapus permanen')).catch(gagal);
            });
        });
    });
</script>
@endpush
@endsection
