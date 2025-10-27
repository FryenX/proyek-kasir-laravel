@extends('templates.app')

@section('title', 'Halaman Kategori')

@section('page-title', 'Kategori')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-layer-group"></i> Data Kategori
                </h3>
                <div class="card-tools">
                    {{-- Route corrected to 'categories.create' --}}
                    <a href="#" id="addButton" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Kategori
                    </a>
                </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
                <table id="category-table" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th>Name</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- DataTables will populate this -->
                    </tbody>
                </table>
            </div>
            <!-- /.card-body -->
        </div>
        <!-- /.card -->
    </div>
    <!-- /.col -->
</div>
<!-- /.row -->
<div id="viewModal" style="display: none;"></div>
@stop

@push('scripts')
<!-- Make sure your templates.app layout has @stack('scripts') before the closing </body> tag -->

<!-- SweetAlert2 -->
<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        $('#addButton').click(function(e) {
            e.preventDefault();

            $.ajax({
                url: "{{ route('categories.create') }}",
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.data) {
                        $('#viewModal').html(response.data).show();
                        $('#categoryCreate').on('shown.bs.modal', function(event) {
                            $('#name').focus();
                        })
                        $('#categoryCreate').modal('show');
                    }
                },
                error: function(xhr, status, error) {
                    alert(xhr.status + "\n" + xhr.responseText + "\n" + error);
                }
            });
        });
    });

    $(function() {
        // --- DataTable Initialization ---
        var table = $('#category-table').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: {
                url: "{{ route('categories.index') }}",
                type: "GET",
                dataType: "json",
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            },
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                },
            ],
            language: {
                processing: "Sedang memproses...",
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                infoFiltered: "(disaring dari _MAX_ total entri)",
                zeroRecords: "Tidak ditemukan data yang sesuai",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                },
            }
        });

        // --- AJAX Delete Handling ---
        $('#category-table').on('click', '.delete-btn', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            // URL corrected to '/categories/'
            var url = '/categories/' + id;
            // Ensure you have a CSRF token meta tag in your layout
            var token = $("meta[name='csrf-token']").attr("content");

            Swal.fire({
                title: 'Anda Yakin?',
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            "_token": token,
                        },
                        success: function(response) {
                            Swal.fire(
                                'Dihapus!',
                                'Data berhasil dihapus.',
                                'success'
                            );
                            table.ajax.reload(); // Reload DataTable
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Gagal!',
                                'Terjadi kesalahan saat menghapus data.',
                                'error'
                            );
                        }
                    });
                }
            });
        });
    });

    function edit(id) {
        $.ajax({
            type: "POST",
            url: "{{ url('categories/edit') }}",
            data: {
                id: id,
                _token: "{{ csrf_token() }}"
            },
            dataType: "json",
            success: function(response) {
                if (response.data) {
                    $('#viewModal').html(response.data).show();

                    $('#categoryEdit').on('shown.bs.modal', function() {
                        $('#categoriesName').focus();
                    });

                    $('#categoryEdit').modal('show');
                }
            },
            error: function(xhr, thrownError) {
                alert(xhr.status + "\n" + xhr.responseText + "\n" + thrownError);
            }
        });
    }

    $(document).on('submit', '#formEditCategory', function(e) {
        e.preventDefault();

        let form = $(this);
        let url = form.attr('action');
        let data = form.serialize();

        $.ajax({
            url: url,
            method: 'POST', // Laravel accepts PUT if _method is included
            data: data,
            success: function(response) {
                $('#modalFormEdit').modal('hide');
                $('#category-table').DataTable().ajax.reload();

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Kategori berhasil diperbarui.',
                    showConfirmButton: false,
                    timer: 1500
                });
            },
            error: function(xhr) {
                let errorMsg = xhr.responseJSON?.message || "Gagal memperbarui data.";
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: errorMsg
                });
            }
        });
    });

    $(document).on('submit', '#createCategoryForm', function(e) {
        e.preventDefault();

        let form = $(this);
        let url = form.attr('action');
        let data = form.serialize();

        $.ajax({
            url: url,
            method: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    $('#categoryCreate').modal('hide');
                    $('#category-table').DataTable().ajax.reload();

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Kategori berhasil ditambahkan.',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            },
            error: function(xhr) {
                let errors = xhr.responseJSON?.errors;
                let errorMessage = "Terjadi kesalahan saat menyimpan data.";

                if (errors && errors.name) {
                    errorMessage = errors.name[0];
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: errorMessage
                });
            }
        });
    });
</script>
@endpush