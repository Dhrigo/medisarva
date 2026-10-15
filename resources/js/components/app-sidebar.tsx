'use client';

import { NavUser } from '@/components/nav-user';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

import { Dialog, DialogTrigger } from '@/components/ui/dialog';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';

import { SettingsDialog } from './dialog-content'; // ✅ import komponen baru

import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    ArrowRightLeft,
    Baby,
    BarChart3,
    BedDouble,
    BookOpen,
    Briefcase,
    Building,
    Building2,
    Calendar,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    CreditCard,
    Database,
    DollarSign,
    Droplets,
    FileText,
    Flag,
    FlaskConical,
    Globe,
    GraduationCap,
    Heart,
    HeartHandshake,
    Home,
    Layers,
    Map,
    MapPin,
    Pill as Medicine,
    Microscope,
    Monitor,
    Package,
    Percent,
    Pill,
    Receipt,
    Scan,
    ScanLine,
    Scissors,
    Settings,
    Shield,
    ShoppingBag,
    ShoppingCart,
    Smile,
    Stethoscope,
    Tag,
    Timer,
    TrendingUp,
    Truck,
    User,
    UserCheck,
    UserPlus,
    Users,
    Users2,
    Utensils,
    Warehouse,
    Wind,
    type LucideIcon,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import AppLogo from './app-logo';

// Definisikan tipe menu
interface MenuItem {
    title: string;
    href?: string;
    icon?: LucideIcon;
    children?: MenuItem[];
    roles?: string[];
    /**
     * Kode modul yang harus aktif pada instalasi ini (lihat App\Enums\ModulKlinik).
     * Menu disembunyikan bila modulnya tidak aktif, sehingga instalasi klinik
     * tidak menampilkan modul rawat inap atau bedah.
     */
    modul?: string;
}

const mainNavItems: MenuItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: Home,
        roles: [
            'Admin',
            'Pendaftaran',
            'Perawat',
            'Dokter',
            'Apoteker',
            'Kasir',
            'Manajemen',
            'Gudang',
            'Gudang_utama',
            'Administrasi_sdm',
            'Administrasi_master_data',
        ],
    },
    {
        title: 'Pasien',
        icon: Users,
        roles: ['Admin', 'Pendaftaran', 'Dokter', 'Perawat', 'Bidan'],
        children: [
            {
                title: 'Data Pasien',
                href: '/pasien',
                icon: Users,
                roles: ['Admin', 'Pendaftaran'],
            },
            {
                title: 'CPPT',
                href: '/cppt',
                icon: ClipboardList,
                roles: ['Admin', 'Dokter', 'Perawat', 'Bidan'],
            },
        ],
    },
    {
        title: 'Pendaftaran',
        href: '/pendaftaran',
        icon: UserPlus,
        roles: ['Admin', 'Pendaftaran'],
    },
    {
        title: 'SEP BPJS',
        icon: CreditCard,
        roles: ['Admin', 'Pendaftaran', 'Kasir'],
        children: [
            {
                title: 'Daftar SEP',
                href: '/sep',
                icon: CreditCard,
                roles: ['Admin', 'Pendaftaran', 'Kasir'],
                modul: 'sep',
            },
        ],
    },
    {
        title: 'Pelayanan',
        icon: Stethoscope,
        roles: ['Admin', 'Dokter', 'Perawat'],
        children: [
            {
                title: 'Daftar Kunjungan',
                href: '/pelayanan',
                icon: ClipboardList,
                roles: ['Admin', 'Dokter', 'Perawat'],
            },
            {
                title: 'Dokter',
                href: '/pelayanan/soap-dokter',
                icon: UserCheck,
                roles: ['Admin', 'Dokter'],
            },
            {
                title: 'Bidan',
                href: '/pelayanan/soap-bidan',
                icon: Baby,
                roles: ['Admin', 'Dokter', 'Perawat'],
            },
            {
                title: 'Perawat',
                href: '/pelayanan/so-perawat',
                icon: Heart,
                roles: ['Admin', 'Perawat'],
            },
        ],
    },
    {
        title: 'Pelayanan Penunjang',
        icon: Stethoscope,
        roles: ['Admin', 'Dokter', 'Perawat', 'Lab'],
        children: [
            {
                title: 'Laboratorium',
                href: '/pelayanan-penunjang/laboratorium',
                icon: FlaskConical,
                roles: ['Admin', 'Dokter', 'Lab'],
                modul: 'laboratorium',
            },
            {
                title: 'Radiologi',
                href: '/pelayanan-penunjang/radiologi',
                icon: ScanLine,
                roles: ['Admin', 'Dokter', 'Radiografer'],
                modul: 'radiologi',
            },
            {
                title: 'Master Parameter Lab',
                href: '/pelayanan-penunjang/laboratorium-parameter',
                icon: FlaskConical,
                roles: ['Admin', 'Lab'],
                modul: 'laboratorium',
            },
            {
                title: 'Kelola Master Lab',
                href: '/pelayanan-penunjang/laboratorium-master',
                icon: FlaskConical,
                roles: ['Admin', 'Lab'],
                modul: 'laboratorium',
            },
        ],
    },
    // TODO: Halaman Radiologi belum dibuat, route-nya dinonaktifkan.
    // Aktifkan kembali beserta Route::get('/radiologi') di routes/web.php
    // saat halaman Inertia-nya tersedia.
    {
        title: 'Rawat Inap',
        icon: BedDouble,
        roles: ['Admin', 'Dokter', 'Perawat'],
        children: [
            {
                title: 'Tempat Tidur',
                href: '/rawat-inap/tempat-tidur',
                icon: BedDouble,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'rawat_inap',
            },
            {
                title: 'Visite DPJP',
                href: '/visite',
                icon: Stethoscope,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'visite',
            },
            {
                title: 'Mutasi Ruang',
                href: '/rawat-inap/mutasi',
                icon: ArrowRightLeft,
                roles: ['Admin', 'Perawat'],
                modul: 'rawat_inap',
            },
            {
                title: 'Tarif Kamar',
                href: '/rawat-inap/tarif-kamar',
                icon: BedDouble,
                roles: ['Admin', 'Keuangan'],
                modul: 'rawat_inap',
            },
            {
                title: 'Billing Ranap',
                href: '/billing',
                icon: Receipt,
                roles: ['Admin', 'Kasir', 'Keuangan'],
                modul: 'billing',
            },
        ],
    },
    {
        title: 'Bedah',
        icon: Scissors,
        roles: ['Admin', 'Dokter'],
        children: [
            {
                title: 'Operasi',
                href: '/bedah/operasi',
                icon: Scissors,
                roles: ['Admin', 'Dokter'],
                modul: 'bedah',
            },
        ],
    },
    {
        title: 'Obstetri',
        icon: Smile,
        roles: ['Admin', 'Dokter', 'Bidan'],
        children: [
            {
                title: 'Persalinan',
                href: '/obstetri/persalinan',
                icon: Smile,
                roles: ['Admin', 'Bidan', 'Dokter'],
                modul: 'obstetri',
            },
        ],
    },
    {
        title: 'Program Puskesmas',
        icon: Baby,
        roles: ['Admin', 'Dokter', 'Bidan', 'Perawat', 'Manajemen'],
        children: [
            {
                title: 'KIA Ibu & Anak',
                href: '/prog/kia',
                icon: Baby,
                roles: ['Admin', 'Dokter', 'Bidan', 'Perawat'],
                modul: 'kia',
            },
            {
                title: 'Keluarga Berencana',
                href: '/prog/kb',
                icon: Users,
                roles: ['Admin', 'Dokter', 'Bidan'],
                modul: 'kb',
            },
            {
                title: 'Imunisasi',
                href: '/prog/imunisasi',
                icon: Shield,
                roles: ['Admin', 'Dokter', 'Bidan', 'Perawat'],
                modul: 'imunisasi',
            },
            {
                title: 'Gizi Masyarakat',
                href: '/prog/gizi',
                icon: Utensils,
                roles: ['Admin', 'Dokter', 'Bidan', 'Perawat'],
                modul: 'gizi',
            },
            {
                title: 'Kesehatan Lingkungan',
                href: '/prog/kesling',
                icon: Globe,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'kesling',
            },
            {
                title: 'Surveilans Penyakit',
                href: '/prog/surveilans',
                icon: Activity,
                roles: ['Admin', 'Dokter', 'Perawat', 'Manajemen'],
                modul: 'surveilans',
            },
            {
                title: 'SPM',
                href: '/prog/spm',
                icon: ClipboardCheck,
                roles: ['Admin', 'Manajemen'],
                modul: 'spm',
            },
            {
                title: 'PIS-PK',
                href: '/prog/pispk',
                icon: HeartHandshake,
                roles: ['Admin', 'Dokter', 'Perawat', 'Manajemen'],
                modul: 'pis_pk',
            },
        ],
    },
    {
        title: 'Layanan RS',
        icon: Building2,
        roles: ['Admin', 'Dokter', 'Perawat', 'Lab'],
        children: [
            {
                title: 'ICU / HD',
                href: '/layanan-khusus',
                icon: Heart,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'layanan_khusus',
            },
            {
                title: 'Penilaian ICU',
                href: '/icu',
                icon: Activity,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'layanan_khusus',
            },
            {
                title: 'Hemodialisa',
                href: '/hd',
                icon: Droplets,
                roles: ['Admin', 'Dokter', 'Perawat'],
                modul: 'layanan_khusus',
            },
            {
                title: 'Radioterapi',
                href: '/radioterapi',
                icon: ScanLine,
                roles: ['Admin', 'Dokter'],
                modul: 'radioterapi',
            },
            {
                title: 'Forensik & Visum',
                href: '/forensik',
                icon: FileText,
                roles: ['Admin', 'Dokter'],
                modul: 'forensik',
            },
            {
                title: 'CSSD',
                href: '/cssd',
                icon: Shield,
                roles: ['Admin', 'Perawat'],
                modul: 'cssd',
            },
            {
                title: 'Bank Darah',
                href: '/bank-darah',
                icon: Droplets,
                roles: ['Admin', 'Dokter', 'Lab'],
                modul: 'bank_darah',
            },
            {
                title: 'Kamar Jenazah',
                href: '/jenazah',
                icon: FileText,
                roles: ['Admin', 'Perawat'],
                modul: 'jenazah',
            },
            {
                title: 'Ambulance',
                href: '/ambulance',
                icon: Truck,
                roles: ['Admin', 'Perawat'],
                modul: 'ambulance',
            },
            {
                title: 'Laundry',
                href: '/laundry',
                icon: ShoppingBag,
                roles: ['Admin', 'Perawat'],
                modul: 'laundry',
            },
        ],
    },
    {
        title: 'Riset & Pendidikan',
        icon: GraduationCap,
        roles: ['Admin', 'Dokter', 'Manajemen'],
        children: [
            {
                title: 'Residensi',
                href: '/residensi',
                icon: GraduationCap,
                roles: ['Admin', 'Dokter'],
                modul: 'residensi',
            },
            {
                title: 'Transplantasi',
                href: '/transplantasi',
                icon: HeartHandshake,
                roles: ['Admin', 'Dokter'],
                modul: 'transplantasi',
            },
            {
                title: 'Penelitian Klinis',
                href: '/penelitian',
                icon: Microscope,
                roles: ['Admin', 'Dokter', 'Manajemen'],
                modul: 'penelitian',
            },
        ],
    },
    {
        title: 'Apotek',
        icon: Pill,
        roles: ['Admin', 'Apoteker'],
        children: [
            {
                title: 'Apotek',
                href: '/apotek',
                icon: Pill,
                roles: ['Admin', 'Apoteker'],
            },
            {
                title: 'Resep',
                href: '/apotek/resep',
                icon: Pill,
                roles: ['Admin', 'Apoteker'],
                modul: 'stok_apotek',
            },
            {
                title: 'Stok Apotek',
                href: '/apotek/stok-apotek',
                icon: Package,
                roles: ['Admin', 'Apoteker'],
                modul: 'stok_apotek',
            },
            {
                title: 'Stok BHP',
                href: '/apotek/stok-bhp',
                icon: Package,
                roles: ['Admin', 'Apoteker'],
                modul: 'stok_apotek',
            },
            {
                title: 'Depo Farmasi',
                href: '/depo',
                icon: Package,
                roles: ['Admin', 'Apoteker'],
                modul: 'depo_farmasi',
            },
        ],
    },
    {
        title: 'Kasir',
        icon: ShoppingCart,
        href: '/kasir',
        roles: ['Admin', 'Kasir'],
    },
    {
        title: 'Gudang',
        icon: Warehouse,
        roles: ['Admin', 'Gudang', 'Gudang_utama'],
        modul: 'gudang',
        children: [
            {
                title: 'Stok Obat utama',
                href: '/gudang/stok-barang',
                icon: Package,
                roles: ['Admin', 'Gudang_utama'],
            },
            {
                title: 'Stok Inventaris utama',
                href: '/gudang/stok-inventaris',
                icon: Package,
                roles: ['Admin', 'Gudang_utama'],
            },
            {
                title: 'Stok Obat Klinik',
                href: '/gudang/stok-obat-klinik',
                icon: Medicine,
                roles: ['Admin', 'Gudang'],
            },
            {
                title: 'Stok Inventaris Klinik',
                href: '/gudang/stok-inventaris-klinik',
                icon: Package,
                roles: ['Admin', 'Gudang'],
            },
            {
                title: 'Daftar Permintaan Barang',
                href: '/gudang/daftar-permintaan-barang',
                icon: ClipboardList,
                roles: ['Admin', 'Gudang_utama'],
            },
            {
                title: 'Data Barang Keluar',
                href: '/gudang/data-barang-keluar',
                icon: ClipboardList,
                roles: ['Admin', 'Gudang_utama'],
            },
            {
                title: 'Permintaan Barang',
                href: '/gudang/permintaan-barang',
                icon: FileText,
                roles: ['Admin', 'Gudang'],
            },
            {
                title: 'Pengeluaran Barang',
                href: '/gudang/pengeluaran-barang',
                icon: FileText,
                roles: ['Admin', 'Gudang', 'Gudang_utama'],
            },
        ],
    },
    {
        title: 'Pembelian Barang',
        icon: ShoppingBag,
        href: '/pembelian',
        roles: ['Admin', 'Gudang', 'Gudang_utama'],
    },
    {
        title: 'SDM',
        icon: Building2,
        roles: ['Admin', 'Administrasi_sdm'],
        children: [
            {
                title: 'Dokter',
                href: '/sdm/dokter',
                icon: UserCheck,
                roles: ['Admin', 'Administrasi_sdm'],
            },
            {
                title: 'Perawat',
                href: '/sdm/perawat',
                icon: Heart,
                roles: ['Admin', 'Administrasi_sdm'],
            },
            {
                title: 'Staff',
                href: '/sdm/staff',
                icon: User,
                roles: ['Admin', 'Administrasi_sdm'],
            },
        ],
    },
    {
        title: 'Laporan',
        icon: BarChart3,
        roles: ['Admin', 'Manajemen'],
        children: [
            {
                title: 'Gudang Obat Klinik',
                icon: Medicine,
                roles: ['Admin', 'Manajemen'],
                children: [
                    { title: 'Kartu Stok', href: '/laporan/gudang-obat/kartu-stok', icon: Package, roles: ['Admin', 'Manajemen'] },
                    { title: 'Penerimaan Obat', href: '/laporan/gudang-obat/penerimaan-obat', icon: Truck, roles: ['Admin', 'Manajemen'] },
                    { title: 'Retur Rusak', href: '/laporan/gudang-obat/retur-rusak', icon: Truck, roles: ['Admin', 'Manajemen'] },
                    { title: 'Top 10 Obat', href: '/laporan/gudang-obat/top-10', icon: Activity, roles: ['Admin', 'Manajemen'] },
                    { title: 'Pemakaian Obat by Dx', href: '/laporan/gudang-obat/obat-by-diagnosa', icon: Pill, roles: ['Admin', 'Manajemen'] },
                ],
            },
            {
                title: 'Keuangan',
                icon: DollarSign,
                roles: ['Admin', 'Manajemen'],
                children: [
                    { title: 'Laporan Kas Harian', href: '/laporan/keuangan/kas-harian', icon: CreditCard, roles: ['Admin', 'Manajemen'] },
                    { title: 'Laporan Pemasukan', href: '/laporan/keuangan/pemasukan', icon: DollarSign, roles: ['Admin', 'Manajemen'] },
                    { title: 'Laporan Pengeluaran', href: '/laporan/keuangan/pengeluaran', icon: ShoppingBag, roles: ['Admin', 'Manajemen'] },
                    { title: 'Laporan Keuangan Klinik', href: '/laporan/keuangan/keuangan-klinik', icon: BarChart3, roles: ['Admin', 'Manajemen'] },
                ],
            },
            {
                title: 'Pelayanan',
                icon: Stethoscope,
                roles: ['Admin', 'Manajemen'],
                children: [
                    { title: 'Antrian', href: '/laporan/antrian', icon: Calendar, roles: ['Admin', 'Manajemen'] },
                    { title: 'Pendaftaran', href: '/laporan/pendaftaran', icon: UserPlus, roles: ['Admin', 'Manajemen'] },
                    { title: 'Trend Pendaftaran', href: '/laporan/trend-pendaftaran', icon: TrendingUp, roles: ['Admin', 'Manajemen'] },
                    { title: 'Top ICD-10', href: '/laporan/top-icd10', icon: Activity, roles: ['Admin', 'Manajemen'] },
                    { title: 'Dokter', href: '/laporan/dokter', icon: UserCheck, roles: ['Admin', 'Manajemen'] },
                    { title: 'Perawat', href: '/laporan/perawat', icon: Heart, roles: ['Admin', 'Manajemen'] },
                ],
            },
            {
                title: 'Farmasi & Kasir',
                icon: Pill,
                roles: ['Admin', 'Manajemen'],
                children: [
                    { title: 'Apotek', href: '/laporan/apotek', icon: Pill, roles: ['Admin', 'Manajemen'] },
                    { title: 'Kasir', href: '/laporan/kasir', icon: ShoppingCart, roles: ['Admin', 'Manajemen'] },
                ],
            },
            {
                title: 'Gudang',
                icon: Warehouse,
                roles: ['Admin', 'Manajemen', 'Gudang'],
                children: [
                    { title: 'Pembelian', href: '/laporan/pembelian', icon: ShoppingBag, roles: ['Admin', 'Manajemen'] },
                    { title: 'Pengeluaran Barang', href: '/laporan/pengeluaran-barang', icon: Truck, roles: ['Admin', 'Gudang'] },
                ],
            },
            {
                title: 'Rumah Sakit',
                icon: Building2,
                roles: ['Admin', 'Manajemen'],
                children: [
                    { title: 'BOR & Indikator', href: '/laporan/bor', icon: Activity, roles: ['Admin', 'Manajemen'] },
                    { title: 'Pelaporan SIRS', href: '/sirs', icon: FileText, roles: ['Admin', 'Manajemen'], modul: 'sirs' },
                ],
            },
        ],
    },
    {
        title: 'Data Master',
        icon: Database,
        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
        children: [
            {
                title: 'Gudang',
                icon: Warehouse,
                roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                children: [
                    {
                        title: 'Satuan Barang',
                        href: '/datamaster/gudang/satuan-barang',
                        icon: Tag,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                    {
                        title: 'Kategori Barang',
                        href: '/datamaster/gudang/kategori-barang',
                        icon: Tag,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                    {
                        title: 'Supplier',
                        href: '/datamaster/gudang/supplier',
                        icon: Truck,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                    {
                        title: 'Daftar Harga Jual',
                        href: '/datamaster/gudang/daftar-harga-jual',
                        icon: DollarSign,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                    {
                        title: 'Daftar Harga Jual Klinik',
                        href: '/datamaster/gudang/daftar-harga-jual-klinik',
                        icon: DollarSign,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                    {
                        title: 'Daftar Barang',
                        href: '/datamaster/gudang/daftar-barang',
                        icon: Package,
                        roles: ['Admin', 'Administrasi_master_data', 'Gudang_utama'],
                    },
                ],
            },
            {
                title: 'Manajemen',
                icon: Settings,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    { title: 'Posisi Kerja', href: '/datamaster/manajemen/posker', icon: Briefcase, roles: ['Admin', 'Administrasi_master_data'] },
                ],
            },
            {
                title: 'Medis',
                icon: Stethoscope,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    { title: 'Alergi', href: '/datamaster/medis/alergi', icon: Shield, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'HTT Pemeriksaan',
                        href: '/datamaster/medis/htt-pemeriksaan',
                        icon: ClipboardCheck,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'ICD-10', href: '/datamaster/medis/icd10', icon: BookOpen, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'ICD-9', href: '/datamaster/medis/icd9', icon: BookOpen, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Instruksi Obat',
                        href: '/datamaster/medis/instruksi-obat',
                        icon: FileText,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Jenis Diet', href: '/datamaster/medis/jenis-diet', icon: Utensils, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Kategori Pemeriksaan & Tindakan',
                        href: '/datamaster/medis/kategori-tindakan',
                        icon: ClipboardCheck,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Perawatan dan Tindakan',
                        href: '/datamaster/medis/tindakan',
                        icon: Stethoscope,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Laboratorium Bidang',
                        href: '/datamaster/medis/laboratorium-bidang',
                        icon: Microscope,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Nama Makanan', href: '/datamaster/medis/makanan', icon: Utensils, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Penggunaan Obat', href: '/datamaster/medis/penggunaan-obat', icon: Pill, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Poli', href: '/datamaster/medis/poli', icon: Building, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Radiologi Jenis dan Pemeriksaan',
                        href: '/datamaster/medis/radiologi',
                        icon: Scan,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Sarana', href: '/datamaster/medis/sarana', icon: MapPin, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Spesialis', href: '/datamaster/medis/spesialis', icon: UserCheck, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Subspesialis Mapping',
                        href: '/datamaster/medis/subspesialis-mapping',
                        icon: Users,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                ],
            },
            {
                title: 'Tarif Reguler (SK)',
                icon: DollarSign,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    {
                        title: 'Tarif Tindakan',
                        href: '/datamaster/medis/tarif/tindakan',
                        icon: Stethoscope,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Tarif Administrasi',
                        href: '/datamaster/medis/tarif/administrasi',
                        icon: Receipt,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Tarif Ruang', href: '/datamaster/medis/tarif/ruang', icon: Building, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Tarif Oksigen', href: '/datamaster/medis/tarif/o2', icon: Wind, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Margin Farmasi kelas',
                        href: '/datamaster/medis/tarif/farmasi',
                        icon: Pill,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                ],
            },
            {
                title: 'Paket & Penjamin',
                icon: Layers,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    { title: 'Paket Layanan', href: '/datamaster/medis/paket', icon: Package, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Frekuensi Resep', href: '/datamaster/medis/frekuensi', icon: Timer, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Margin Farmasi per Penjamin',
                        href: '/datamaster/medis/margin-farmasi',
                        icon: Percent,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Penjamin Ruangan',
                        href: '/datamaster/medis/penjamin-ruangan',
                        icon: Building,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Jenis Peserta Penjamin',
                        href: '/datamaster/medis/jenis-peserta-penjamin',
                        icon: Users,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Group Laboratorium',
                        href: '/datamaster/medis/group-lab',
                        icon: Microscope,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                ],
            },
            {
                title: 'Metadata',
                icon: Database,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    { title: 'SNOMED CT', href: '/datamaster/medis/metadata/snomed', icon: Database, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'ICD-O Morfologi',
                        href: '/datamaster/medis/metadata/icd-o-morfologi',
                        icon: Scan,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'ICD-O Topografi',
                        href: '/datamaster/medis/metadata/icd-o-topografi',
                        icon: Scan,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Negara', href: '/datamaster/medis/metadata/negara', icon: Flag, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Tempat Lahir',
                        href: '/datamaster/medis/metadata/tempat-lahir',
                        icon: MapPin,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    {
                        title: 'Jenis Wilayah',
                        href: '/datamaster/medis/metadata/jenis-wilayah',
                        icon: Map,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'PPN Penjualan', href: '/datamaster/medis/metadata/ppn', icon: Receipt, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Rekening',
                        href: '/datamaster/medis/metadata/rekening',
                        icon: CreditCard,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'PPK', href: '/datamaster/medis/metadata/ppk', icon: Building, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Depo Farmasi',
                        href: '/datamaster/medis/metadata/depo-farmasi',
                        icon: Warehouse,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                ],
            },
            {
                title: 'Umum',
                icon: Globe,
                roles: ['Admin', 'Administrasi_master_data'],
                children: [
                    { title: 'Agama', href: '/datamaster/umum/agama', icon: HeartHandshake, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Asuransi', href: '/datamaster/umum/asuransi', icon: Shield, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Bahasa', href: '/datamaster/umum/bahasa', icon: Globe, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Bangsa', href: '/datamaster/umum/bangsa', icon: Flag, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Bank', href: '/datamaster/umum/bank', icon: CreditCard, roles: ['Admin', 'Administrasi_master_data'] },
                    {
                        title: 'Golongan Darah',
                        href: '/datamaster/umum/golongan-darah',
                        icon: Droplets,
                        roles: ['Admin', 'Administrasi_master_data'],
                    },
                    { title: 'Jenis Kelamin', href: '/datamaster/umum/kelamin', icon: Users2, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Loket', href: '/datamaster/umum/loket', icon: MapPin, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Pekerjaan', href: '/datamaster/umum/pekerjaan', icon: Briefcase, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Pendidikan', href: '/datamaster/umum/pendidikan', icon: GraduationCap, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Penjamin', href: '/datamaster/umum/penjamin', icon: Shield, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Pernikahan', href: '/datamaster/umum/pernikahan', icon: Heart, roles: ['Admin', 'Administrasi_master_data'] },
                    { title: 'Suku', href: '/datamaster/umum/suku', icon: Flag, roles: ['Admin', 'Administrasi_master_data'] },
                ],
            },
        ],
    },
    {
        title: 'Pengaturan Loket',
        href: '/loket',
        icon: Monitor,
        roles: ['Admin', 'Administrasi_master_data'],
    },
    {
        title: 'Keselamatan Pasien',
        roles: ['Admin', 'Perawat'],
        children: [{ title: 'Audit Bundle', href: '/keamanan/audit-bundle', icon: Shield, roles: ['Admin', 'Perawat'] }],
    },
    {
        title: 'Manajemen Internal',
        roles: ['Admin', 'Manajemen'],
        children: [
            { title: 'Payroll & Absensi', href: '/sdm/payroll', icon: DollarSign, roles: ['Admin', 'Manajemen'] },
            { title: 'Akuntansi Jurnal', href: '/akuntansi/jurnal', icon: BarChart3, roles: ['Admin', 'Manajemen'] },
            { title: 'Anjungan Mandiri', href: '/anjungan', icon: Monitor, roles: ['Admin', 'Manajemen'] },
            { title: 'Aset Klinik', href: '/aset', icon: Building2, roles: ['Admin', 'Manajemen'] },
            { title: 'Gizi Pesan Makanan', href: '/gizi', icon: Utensils, roles: ['Admin', 'Manajemen'] },
        ],
    },
    {
        title: 'Integrasi (Bridging)',
        roles: ['Admin', 'Bridging'],
        children: [{ title: 'Jejak Bridging', href: '/integrasi/jejak-bridging', icon: FileText, roles: ['Admin', 'Bridging'] }],
    },
];

// Filter menu berdasarkan role user
// Role mapping:
// - Admin: full access
// - Pendaftaran: pasien dan pendaftaran
// - Perawat: perawat
// - Dokter: dokter
// - Apoteker: apotek
// - Kasir: kasir
// - Gudang: gudang dan pembelian
// - Administrasi_sdm: sdm
// - Administrasi_master_data: datamaster
// - Manajemen: laporan (sementara belum ada)
const filterMenuByRoles = (items: MenuItem[], userRoles: string[]): MenuItem[] => {
    return items
        .filter((item) => {
            // Jika tidak ada roles, tampilkan untuk semua user
            if (!item.roles) return true;
            // Cek apakah ada user role yang cocok dengan roles yang diizinkan
            return item.roles.some((role) => userRoles.includes(role));
        })
        .map((item) => {
            if (item.children) {
                const filteredChildren = filterMenuByRoles(item.children, userRoles);
                // Jika tidak ada children yang tersisa, jangan tampilkan parent
                if (filteredChildren.length === 0) {
                    return null;
                }
                return { ...item, children: filteredChildren };
            }
            return item;
        })
        .filter((item) => item !== null) as MenuItem[];
};

/**
 * Sembunyikan menu yang modulnya tidak aktif pada instalasi ini.
 *
 * Instalasi klinik pratam dan klinik utama tidak menjalankan gudang,
 * inventaris, maupun modul rumah sakit, sehingga menunya tidak dirender.
 */
const filterMenuByModul = (items: MenuItem[], activeModules: string[]): MenuItem[] => {
    return items
        .filter((item) => {
            if (!item.modul) return true;
            return activeModules.includes(item.modul);
        })
        .map((item) => {
            if (item.children) {
                const filteredChildren = filterMenuByModul(item.children, activeModules);
                if (filteredChildren.length === 0) {
                    return null;
                }
                return { ...item, children: filteredChildren };
            }
            return item;
        })
        .filter((item) => item !== null) as MenuItem[];
};

// Filter item Gudang berdasarkan status gudang utama
const filterGudangMenuBySetting = (items: MenuItem[], isGudangUtamaActive: boolean): MenuItem[] => {
    return items.map((item) => {
        if (item.title === 'Gudang' && item.children) {
            const children = isGudangUtamaActive
                ? item.children
                : item.children.filter(
                      (child) => !['/gudang/stok-barang', '/gudang/stok-inventaris', '/gudang/daftar-permintaan-barang'].includes(child.href || ''),
                  );
            return { ...item, children };
        }
        if (item.children) {
            return { ...item, children: filterGudangMenuBySetting(item.children, isGudangUtamaActive) };
        }
        return item;
    });
};

// Recursive renderer untuk nested menu
function RenderMenu({ items }: { items: any[] }) {
    const { url } = usePage(); // current path dari inertia
    return (
        <>
            {items.map((item, index) =>
                item.children ? (
                    <CollapsibleItem key={index} item={item} url={url} />
                ) : (
                    <SidebarMenuItem key={index}>
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <SidebarMenuButton asChild isActive={url === item.href}>
                                    <Link href={item.href!} className="flex items-center gap-2">
                                        {item.icon && <item.icon className="h-4 w-4" />}
                                        <span className="truncate">{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </TooltipTrigger>
                            <TooltipContent side="right" className="max-w-xs">
                                <p>{item.title}</p>
                            </TooltipContent>
                        </Tooltip>
                    </SidebarMenuItem>
                ),
            )}
        </>
    );
}

// Separate component for collapsible items to manage state
function CollapsibleItem({ item, url }: { item: any; url: string }) {
    const [isOpen, setIsOpen] = useState(item.children.some((child: any) => checkActive(child, url)));

    return (
        <Collapsible open={isOpen} onOpenChange={setIsOpen}>
            <SidebarMenuItem>
                <Tooltip>
                    <TooltipTrigger asChild>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuButton className="group transition-all duration-200 ease-in-out hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                                {item.icon && <item.icon className="h-4 w-4" />}
                                <span className="flex-1 truncate">{item.title}</span>
                                <ChevronDown
                                    className={`ml-auto h-4 w-4 transition-transform duration-300 ease-in-out ${isOpen ? '-rotate-90' : ''}`}
                                />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>
                    </TooltipTrigger>
                    <TooltipContent side="right" className="max-w-xs">
                        <p>{item.title}</p>
                    </TooltipContent>
                </Tooltip>

                <CollapsibleContent className="data-[state=closed]:slide-up-1 data-[state=open]:slide-down-1 overflow-hidden transition-all duration-300 ease-in-out data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0">
                    <div className="ml-3 border-l border-sidebar-border/70 pl-3 transition-all duration-200 ease-in-out">
                        <SidebarMenu className="pl-3">
                            <RenderMenu items={item.children} />
                        </SidebarMenu>
                    </div>
                </CollapsibleContent>
            </SidebarMenuItem>
        </Collapsible>
    );
}

// helper cek aktif
function checkActive(item: any, url: string): boolean {
    if (item.href && url === item.href) return true; // Gunakan exact match untuk menu tanpa children
    if (item.children) {
        return item.children.some((child: any) => checkActive(child, url));
    }
    return false;
}

export function AppSidebar() {
    const { props } = usePage<any>();
    const isGudangUtamaActive: boolean = Boolean(props?.web_setting?.is_gudangutama_active);
    const userRoles: string[] = props?.auth?.user?.roles ?? [];
    const activeModules: string[] = props?.fasilitas?.modul ?? [];

    const filteredNavItems = useMemo(() => {
        // Saring modul lebih dulu: menu modul mati tidak perlu dirender.
        const moduleFilteredItems = filterMenuByModul(mainNavItems, activeModules);
        // Lalu sarkan berdasarkan peran pengguna.
        const roleFilteredItems = filterMenuByRoles(moduleFilteredItems, userRoles);
        // Terakhir, sarkan berdasarkan status gudang utama.
        return filterGudangMenuBySetting(roleFilteredItems, isGudangUtamaActive);
    }, [userRoles, activeModules, isGudangUtamaActive]);

    return (
        <TooltipProvider>
            <Sidebar collapsible="icon" variant="inset">
                {/* Header Logo */}
                <SidebarHeader>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            {userRoles?.includes('Admin') && (
                                <Dialog>
                                    {/* Trigger: tombol di sidebar */}
                                    <DialogTrigger asChild>
                                        <SidebarMenuButton size="lg" className="flex items-center gap-2">
                                            <AppLogo />
                                        </SidebarMenuButton>
                                    </DialogTrigger>
                                    <SettingsDialog />
                                </Dialog>
                            )}
                            {!userRoles?.includes('Admin') && (
                                <SidebarMenuButton size="lg" className="flex items-center gap-2">
                                    <AppLogo />
                                </SidebarMenuButton>
                            )}
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarHeader>

                {/* Sidebar Menu Content */}
                <SidebarContent className="scrollbar-none">
                    {/* Playground group (items tanpa children) */}
                    <SidebarGroup>
                        <SidebarGroupLabel>Menu</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                <RenderMenu items={filteredNavItems} />
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                </SidebarContent>

                {/* Footer User Menu */}
                <SidebarFooter>
                    <NavUser />
                </SidebarFooter>
            </Sidebar>
        </TooltipProvider>
    );
}
