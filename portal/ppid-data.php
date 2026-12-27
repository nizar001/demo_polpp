<?php
declare(strict_types=1);
const PPID_HAL = ['logo' => 'Logo', 'sejarah' => 'Sejarah', 'tugas' => 'Tugas dan Fungsi'];
const PPID_SUMBER = [
    'logo' => 'https://satpolpp.kemendagri.go.id/page/read/logo-pol-pp-dan-linmas',
    'sejarah' => 'https://satpolpp.kemendagri.go.id/page/read/sejarah-satuan-polisi-pamong-praja',
    'tugas' => 'https://satpolpp.kemendagri.go.id/page/read/tugas-dan-fungsi',
];
/** Teks bawaan; semuanya bisa diganti di Admin > Sosmed, video, dan PPID. Format: satu baris "Unsur: makna". */
const PPID_BAKU = [
    'sejarah' => "30 Oktober 1948: Di Yogyakarta dibentuk Detasemen Polisi Pamong Praja Keamanan Kapanewon untuk menjaga ketenteraman dan ketertiban.\n10 November 1948: Namanya menjadi Detasemen Polisi Pamong Praja.\n3 Maret 1950: Satuan Polisi Pamong Praja terbentuk dengan moto Praja Wibawa. Tanggal ini diperingati sebagai hari jadi Satpol PP.\n1960: Kesatuan Polisi Pamong Praja mulai dibentuk di luar Jawa dan Madura dengan dukungan petinggi militer.\n1962: Nama kesatuan menjadi Pagar Baya agar berbeda dari Kepolisian Negara.\n1963: Nama Pagar Baya diganti menjadi Kesatuan Pagar Praja.\n1974: UU Nomor 5 Tahun 1974 menyebut Polisi Pamong Praja sebagai perangkat wilayah pelaksana tugas dekonsentrasi.\n1999: Di masa UU Nomor 22 Tahun 1999, namanya menjadi Satuan Polisi Pamong Praja.\n2004: UU Nomor 32 Tahun 2004 menegaskan tugasnya menegakkan perda serta menyelenggarakan ketertiban umum dan ketenteraman masyarakat.\n2010: Terbit PP Nomor 6 Tahun 2010 tentang Satpol PP.\n2018: PP Nomor 6 Tahun 2010 diganti dengan PP Nomor 16 Tahun 2018.",
    'makna_pp' => '',
    'makna_linmas' => '',
    'makna' => "5 kelopak bunga Wijaya Kusuma: Kemenangan dalam tugas pemadaman dan penyelamatan, sekaligus mencerminkan lima sila Pancasila.\nTali melingkar dan lingkaran: Tugas yang tak berujung dan tak berpangkal, serta kesiagaan peralatan rescue untuk menolong korban.\n2 tangkai dan 19 lidah api: Bahaya kebakaran yang selalu mengintai. Angka 19 merujuk pada lahirnya instansi pemadam kebakaran pada 1 Maret 1919.\nAir: Bahan pokok atau senjata utama pemadaman sekaligus simbol kemakmuran.\nPeralatan kerja (helm, kampak, nozzle, selang): Perlengkapan khas petugas dan penekanan pada keselamatan saat bertugas.\nPita Yudha Brama Jaya: Yudha berarti perang, Brama berarti api, Jaya berarti menang. Artinya keberhasilan melawan kebakaran.",
    'warna' => "Putih: Kesucian dan kebenaran.\nMerah: Keberanian dan semangat yang membara.\nKuning: Kemuliaan, kemurnian, dan keluhuran hati.\nBiru: Kesetiaan.",
];
