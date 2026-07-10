/* assets/js/main.js */
/* DriveRent Global Frontend and Backend Script */

$(document).ready(function () {
  // 1. Inisialisasi DataTables untuk semua tabel dengan kelas .datatable
  if ($.fn.DataTable) {
    $('.datatable').DataTable({
      responsive: true,
      language: {
        search: "Cari:",
        lengthMenu: "Tampilkan _MENU_ data",
        info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
        infoEmpty: "Data kosong",
        infoFiltered: "(difilter dari _MAX_ total data)",
        paginate: {
          first: "Pertama",
          last: "Terakhir",
          next: "Selanjutnya",
          previous: "Sebelumnya"
        }
      }
    });
  }

  // 2. Interaksi Gallery di Halaman Detail Kendaraan
  $('.gallery-thumbnail').on('click', function () {
    const src = $(this).attr('src');
    $('#main-car-image').attr('src', src);
    $('.gallery-thumbnail').removeClass('active');
    $(this).addClass('active');
  });

  // 3. Konfirmasi Hapus Data dengan SweetAlert2
  $(document).on('click', '.btn-delete', function (e) {
    e.preventDefault();
    const url = $(this).attr('href');
    const type = $(this).data('type') || 'data';

    Swal.fire({
      title: 'Apakah anda yakin?',
      text: `Anda akan menghapus ${type} ini secara permanen!`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#2563EB',
      cancelButtonColor: '#EF4444',
      confirmButtonText: 'Ya, hapus!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = url;
      }
    });
  });

  // 4. Kalkulasi Durasi & Total Harga di Form Booking
  const calculateBooking = function () {
    const tglRentalVal = $('#tanggal_rental').val();
    const tglKembaliVal = $('#tanggal_kembali').val();
    const hargaPerhari = parseFloat($('#harga_perhari').val()) || 0;
    const diskonPersen = parseFloat($('#promo_id').attr('data-diskon')) || 0;

    if (tglRentalVal && tglKembaliVal) {
      const tglRental = new Date(tglRentalVal);
      const tglKembali = new Date(tglKembaliVal);

      // Hitung selisih hari
      const diffTime = tglKembali - tglRental;
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

      if (diffDays > 0) {
        $('#durasi').val(diffDays);
        
        // Perhitungan Biaya
        const totalHargaAwal = diffDays * hargaPerhari;
        const potonganDiskon = Math.floor(totalHargaAwal * (diskonPersen / 100));
        const totalHargaAkhir = totalHargaAwal - potonganDiskon;

        // Update Rincian Summary Panel
        $('#summary_durasi').text(diffDays);
        $('#summary_sewa_awal').text(formatRupiah(totalHargaAwal));
        
        if (diskonPersen > 0) {
          $('#summary_diskon_persen').text(diskonPersen);
          $('#summary_potongan').text('-' + formatRupiah(potonganDiskon));
          $('#summary_promo_row').removeClass('d-none');
        } else {
          $('#summary_promo_row').addClass('d-none');
        }
        
        $('#summary_total_akhir').text(formatRupiah(totalHargaAkhir));
        $('#total_harga').val(totalHargaAkhir);
        $('#summary_rincian').removeClass('d-none');
      } else {
        $('#durasi').val(0);
        $('#total_harga').val(0);
        $('#summary_rincian').addClass('d-none');
      }
    } else {
      $('#summary_rincian').addClass('d-none');
    }
  };

  // Event listener untuk tanggal
  $('#tanggal_rental, #tanggal_kembali').on('change input keyup click', calculateBooking);

  // Proses Terapkan Kode Promo Manual
  $('#btn_cek_promo').on('click', function () {
    const inputCode = $('#kode_promo').val().trim().toUpperCase();
    const feedback = $('#promo_status_feedback');

    if (!inputCode) {
      // Reset promo
      $('#promo_id').val('');
      $('#promo_id').attr('data-diskon', '0');
      feedback.addClass('d-none').removeClass('text-success text-danger').text('');
      calculateBooking();
      return;
    }

    // Cari promo di activePromos (global array)
    if (typeof activePromos !== 'undefined' && Array.isArray(activePromos)) {
      const foundPromo = activePromos.find(p => p.kode === inputCode);

      if (foundPromo) {
        // Terapkan promo
        $('#promo_id').val(foundPromo.id);
        $('#promo_id').attr('data-diskon', foundPromo.diskon);
        feedback.removeClass('d-none text-danger').addClass('text-success')
                .html(`<i class="fa-solid fa-circle-check me-1"></i> Promo <strong>${foundPromo.nama}</strong> berhasil diterapkan! (Diskon ${foundPromo.diskon}%)`);
        
        // SweetAlert sukses tipis
        Swal.fire({
          icon: 'success',
          title: 'Promo Diterapkan!',
          text: `Selamat, Anda mendapatkan diskon sebesar ${foundPromo.diskon}%!`,
          timer: 2000,
          showConfirmButton: false
        });
      } else {
        // Gagal
        $('#promo_id').val('');
        $('#promo_id').attr('data-diskon', '0');
        feedback.removeClass('d-none text-success').addClass('text-danger')
                .html(`<i class="fa-solid fa-circle-xmark me-1"></i> Kode promo <strong>"${inputCode}"</strong> tidak valid atau telah kedaluwarsa.`);
      }
      calculateBooking();
    }
  });

  // 5. Kalkulasi Denda di Form Pengembalian (Admin)
  const calculateFine = function () {
    const tglKembaliSched = new Date($('#tanggal_kembali_jadwal').val());
    const tglKembaliRealVal = $('#tanggal_kembali_real').val();
    const dendaPerhari = parseFloat($('#denda_perhari').val()) || 0;
    const totalHargaAwal = parseFloat($('#total_harga_awal').val()) || 0;

    if (tglKembaliRealVal) {
      const tglKembaliReal = new Date(tglKembaliRealVal);
      const diffTime = tglKembaliReal - tglKembaliSched;
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

      if (diffDays > 0) {
        $('#telat').val(diffDays);
        const totalDenda = diffDays * dendaPerhari;
        $('#total_denda').val(totalDenda);
        $('#total_denda_display').val(formatRupiah(totalDenda));
        $('#total_bayar_real').val(totalHargaAwal + totalDenda);
        $('#total_bayar_real_display').val(formatRupiah(totalHargaAwal + totalDenda));
      } else {
        $('#telat').val(0);
        $('#total_denda').val(0);
        $('#total_denda_display').val('Rp 0');
        $('#total_bayar_real').val(totalHargaAwal);
        $('#total_bayar_real_display').val(formatRupiah(totalHargaAwal));
      }
    }
  };

  $('#tanggal_kembali_real').on('change input keyup click', calculateFine);

  // 6. Sidebar Toggle on Mobile
  if ($('#sidebar').length > 0) {
    // Append backdrop overlay dynamically if not already present
    if ($('.sidebar-overlay').length === 0) {
      $('<div class="sidebar-overlay"></div>').insertAfter('#sidebar');
    }

    // Toggle on hamburger button click or backdrop click
    $(document).on('click', '#sidebarToggle, .sidebar-overlay', function () {
      $('#sidebar').toggleClass('show');
      $('.sidebar-overlay').toggleClass('show');
    });

    // Close sidebar on window resize if screen goes large
    $(window).on('resize', function () {
      if ($(window).width() >= 992) {
        $('#sidebar').removeClass('show');
        $('.sidebar-overlay').removeClass('show');
      }
    });
  }

  // Helper formatting rupiah
  function formatRupiah(angka) {
    var number_string = angka.toString(),
      sisa = number_string.length % 3,
      rupiah = number_string.substr(0, sisa),
      ribuan = number_string.substr(sisa).match(/\d{3}/g);

    if (ribuan) {
      var separator = sisa ? '.' : '';
      rupiah += separator + ribuan.join('.');
    }
    return 'Rp ' + rupiah;
  }
});
