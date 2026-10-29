import React, { useState } from 'react';
import {
  Building2,
  ExternalLink,
  CheckCircle2,
  MapPin,
  GraduationCap,
  Users,
  ChevronLeft,
  ChevronRight,
  ArrowRight,
  Search,
  SlidersHorizontal,
  LayoutGrid,
} from 'lucide-react';
import { CAMPUSES_DATA, DetailedCampusData } from '../data/campusesData';
import { formatIDR } from '../utils/tuitionCalculator';

interface CampusProfilePageProps {
  onSelectAndRegister: (campusId: string, programId?: string) => void;
  onBackToHome?: () => void;
}

export const CampusProfilePage: React.FC<CampusProfilePageProps> = ({
  onSelectAndRegister,
  onBackToHome,
}) => {
  const [currentSlide, setCurrentSlide] = useState<number>(0);
  const [viewMode, setViewMode] = useState<'slideshow' | 'all'>('slideshow');
  const [searchFilter, setSearchFilter] = useState<string>('');
  const [prodiSlideIndex, setProdiSlideIndex] = useState<number>(0);
  const [prodiDisplayMode, setProdiDisplayMode] = useState<'slideshow' | 'table'>('slideshow');

  // Reset prodi slide index whenever campus slide changes
  React.useEffect(() => {
    setProdiSlideIndex(0);
  }, [currentSlide]);

  const nextSlide = () => {
    setCurrentSlide((prev) => (prev + 1) % CAMPUSES_DATA.length);
  };

  const prevSlide = () => {
    setCurrentSlide((prev) => (prev - 1 + CAMPUSES_DATA.length) % CAMPUSES_DATA.length);
  };

  const activeCampus = CAMPUSES_DATA[currentSlide];
  const activeProdi = activeCampus.prodiListDetailed[prodiSlideIndex] || activeCampus.prodiListDetailed[0];

  const searchResults = CAMPUSES_DATA.filter((campus) => {
    if (searchFilter.trim() === '') return true;
    const q = searchFilter.toLowerCase();
    const matchName = campus.name.toLowerCase().includes(q);
    const matchShort = campus.shortName.toLowerCase().includes(q);
    const matchLocation = campus.location.toLowerCase().includes(q);
    const matchProdi = campus.prodiListDetailed.some((p) => p.name.toLowerCase().includes(q));
    return matchName || matchShort || matchLocation || matchProdi;
  });

  return (
    <div id="profil-kampus" className="py-20 bg-slate-50/70 border-b border-slate-200 scroll-mt-20">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header Breadcrumb & Title */}
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
          <div className="max-w-3xl">
            <div className="flex items-center gap-2 text-sm font-bold text-blue-900 mb-2">
              <Building2 className="w-5 h-5" />
              <span>Pusat Informasi Kuliah Karyawan · Kampus Mitra Resmi</span>
            </div>
            <h2 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
              Profil Kampus Mitra Kuliah Karyawan
            </h2>
            <p className="text-base sm:text-lg text-slate-600 mt-3 leading-relaxed">
              Tampil dalam format slideshow default. Eksplorasi keunggulan institusi, akreditasi resmi BAN-PT, program studi kuliah karyawan, jadwal fleksibel, biaya SPP, dan tautan website resmi kampus.
            </p>
          </div>

          {/* Mode Switcher Filter */}
          <div className="flex items-center gap-2 p-1.5 bg-slate-200/80 rounded-xl shrink-0 border border-slate-300">
            <button
              onClick={() => {
                setViewMode('slideshow');
                setSearchFilter('');
              }}
              className={`flex items-center gap-2 px-4 py-2.5 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                viewMode === 'slideshow' && searchFilter === ''
                  ? 'bg-blue-900 text-white shadow-xs'
                  : 'text-slate-700 hover:text-slate-900'
              }`}
            >
              <SlidersHorizontal className="w-4 h-4" />
              <span>Mode Slideshow</span>
            </button>
            <button
              onClick={() => setViewMode('all')}
              className={`flex items-center gap-2 px-4 py-2.5 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                viewMode === 'all'
                  ? 'bg-blue-900 text-white shadow-xs'
                  : 'text-slate-700 hover:text-slate-900'
              }`}
            >
              <LayoutGrid className="w-4 h-4" />
              <span>Detail Semua Kampus</span>
            </button>
          </div>
        </div>

        {/* Filter Navigation Tabs Bar */}
        <div className="bg-white rounded-xl border border-slate-200 p-4 mb-10 shadow-xs space-y-4">
          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            {/* Campus selector chips */}
            <div className="flex flex-wrap items-center gap-2">
              <span className="text-sm font-bold text-slate-500 mr-1">Pilih Kampus:</span>
              {CAMPUSES_DATA.map((c, idx) => (
                <button
                  key={c.id}
                  onClick={() => {
                    setCurrentSlide(idx);
                    setViewMode('slideshow');
                    setSearchFilter('');
                  }}
                  className={`px-3.5 py-2 text-sm font-bold rounded-lg transition-all cursor-pointer ${
                    viewMode === 'slideshow' && currentSlide === idx && searchFilter === ''
                      ? 'bg-blue-900 text-white shadow-sm'
                      : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
                  }`}
                >
                  {c.shortName}
                </button>
              ))}
            </div>

            {/* Search filter */}
            <div className="relative w-full lg:w-80">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
              <input
                type="text"
                placeholder="Cari kampus atau jurusan..."
                value={searchFilter}
                onChange={(e) => {
                  setSearchFilter(e.target.value);
                  if (e.target.value.trim() !== '') {
                    setViewMode('all');
                  }
                }}
                className="w-full pl-10 pr-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
              />
            </div>
          </div>
        </div>

        {/* 1. SLIDESHOW VIEW (Default) */}
        {viewMode === 'slideshow' && searchFilter === '' ? (
          <div className="bg-white rounded-2xl border-2 border-slate-200 overflow-hidden shadow-sm mb-12">
            {/* Slide Header: Controls & Brand */}
            <div className="p-6 sm:p-8 bg-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6 border-b border-slate-800">
              <div className="flex items-start gap-4">
                <div className="w-16 h-16 rounded-xl bg-white text-slate-900 p-2 flex flex-col items-center justify-center font-black shadow-sm shrink-0">
                  <GraduationCap className="w-7 h-7 text-blue-900" />
                  <span className="text-xs font-black tracking-wider text-slate-900">
                    {activeCampus.shortName}
                  </span>
                </div>

                <div>
                  <div className="flex flex-wrap items-center gap-2 text-sm mb-1.5">
                    <span className="font-bold text-amber-400 uppercase tracking-wide">
                      Akreditasi {activeCampus.accreditation}
                    </span>
                    <span className="text-slate-400" aria-hidden="true">·</span>
                    <span className="text-slate-300 font-medium">{activeCampus.accreditationCert}</span>
                  </div>

                  <h3 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                    {activeCampus.name}
                  </h3>

                  <div className="flex flex-wrap items-center gap-3 text-sm text-slate-300 mt-2">
                    <span className="flex items-center gap-1.5">
                      <MapPin className="w-4 h-4 text-slate-400" />
                      {activeCampus.location}
                    </span>
                    <span aria-hidden="true">·</span>
                    <span className="flex items-center gap-1.5">
                      <Users className="w-4 h-4 text-slate-400" />
                      {activeCampus.totalStudents}
                    </span>
                    <span aria-hidden="true">·</span>
                    <span className="text-amber-400 font-semibold">
                      Sejak {activeCampus.establishedYear}
                    </span>
                  </div>
                </div>
              </div>

              {/* Prev / Next Slide Controls */}
              <div className="flex items-center gap-3 shrink-0">
                <span className="text-xs font-bold text-slate-400 uppercase tracking-wider hidden sm:inline">
                  Slide {currentSlide + 1} / {CAMPUSES_DATA.length}
                </span>
                <button
                  onClick={prevSlide}
                  className="w-11 h-11 rounded-lg bg-slate-800 hover:bg-slate-700 text-white flex items-center justify-center transition-colors cursor-pointer border border-slate-700"
                  aria-label="Kampus sebelumnya"
                >
                  <ChevronLeft className="w-6 h-6" />
                </button>
                <button
                  onClick={nextSlide}
                  className="w-11 h-11 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 flex items-center justify-center transition-colors cursor-pointer font-bold"
                  aria-label="Kampus berikutnya"
                >
                  <ChevronRight className="w-6 h-6" />
                </button>
              </div>
            </div>

            {/* Slide Body: 2 Columns */}
            <div className="p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
              {/* Left Column (5 cols): Description & Features */}
              <div className="lg:col-span-5 space-y-6">
                <div>
                  <h4 className="text-sm font-bold text-slate-500 uppercase tracking-wider mb-2.5">
                    Deskripsi Singkat Kampus
                  </h4>
                  <p className="text-base sm:text-lg text-slate-700 leading-relaxed font-normal">
                    {activeCampus.description}
                  </p>
                </div>

                <div>
                  <h4 className="text-sm font-bold text-slate-500 uppercase tracking-wider mb-3">
                    Keunggulan Utama Program Karyawan
                  </h4>
                  <ul className="space-y-3.5">
                    {activeCampus.features.map((feat, idx) => (
                      <li key={idx} className="flex items-start gap-3 text-base text-slate-700">
                        <CheckCircle2 className="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" />
                        <span className="font-medium leading-relaxed">{feat}</span>
                      </li>
                    ))}
                  </ul>
                </div>

                <div className="pt-4 border-t border-slate-200">
                  <h4 className="text-sm font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                    <MapPin className="w-4 h-4 text-slate-500" />
                    <span>Lokasi Gedung Perkuliahan:</span>
                  </h4>
                  <ul className="space-y-2 text-base text-slate-600 pl-2">
                    {activeCampus.campuses.map((loc, idx) => (
                      <li key={idx} className="border-l-2 border-slate-300 pl-3">
                        {loc}
                      </li>
                    ))}
                  </ul>
                </div>

                <div className="p-5 bg-blue-50 border border-blue-200 rounded-xl text-base text-blue-950">
                  <span className="font-bold block mb-1">Skema Biaya & Cicilan:</span>
                  Cicilan bulanan mulai{' '}
                  <strong className="text-blue-900 font-extrabold tabular-nums">
                    {formatIDR(activeCampus.minMonthlyFee)} /bulan
                  </strong>{' '}
                  (0% bunga dan bebas pungutan uang gedung tambahan).
                </div>
              </div>

              {/* Right Column (7 cols): Programs Table & Direct CTA */}
              <div className="lg:col-span-7 bg-slate-50 border border-slate-200 rounded-xl p-6 sm:p-7 flex flex-col justify-between">
                <div>
                  <div className="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-200 mb-5 gap-3">
                    <div>
                      <div className="flex items-center gap-2">
                        <h4 className="text-lg sm:text-xl font-extrabold text-slate-900">
                          Program Studi di {activeCampus.shortName}
                        </h4>
                        <span className="text-xs font-bold text-emerald-800 bg-emerald-100/80 px-2.5 py-0.5 rounded">
                          Mode Slideshow Jurusan
                        </span>
                      </div>
                      <span className="text-sm text-slate-500 mt-0.5 block">
                        Tersedia {activeCampus.prodiListDetailed.length} jurusan dengan jadwal fleksibel & cicilan SPP terjangkau.
                      </span>
                    </div>

                    <div className="flex items-center gap-2">
                      <button
                        onClick={() => setProdiDisplayMode(prodiDisplayMode === 'slideshow' ? 'table' : 'slideshow')}
                        className="text-xs font-bold text-blue-900 bg-white hover:bg-slate-100 border border-slate-300 px-3 py-1.5 rounded-lg transition-colors cursor-pointer shadow-xs whitespace-nowrap"
                      >
                        {prodiDisplayMode === 'slideshow' ? 'Lihat Format Tabel' : 'Lihat Mode Slideshow'}
                      </button>
                    </div>
                  </div>

                  {prodiDisplayMode === 'slideshow' && activeProdi ? (
                    /* 1. SLIDESHOW VIEW FOR PRODI (Default) */
                    <div className="bg-white border-2 border-slate-200 rounded-xl p-6 shadow-xs space-y-4">
                      {/* Sub-header with prev/next */}
                      <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div className="flex items-center gap-2 text-sm">
                          <span className="font-extrabold text-blue-900 bg-blue-50 px-2.5 py-1 rounded-md border border-blue-100">
                            {activeProdi.degree}
                          </span>
                          <span className="text-slate-500 font-semibold">
                            Jurusan {prodiSlideIndex + 1} dari {activeCampus.prodiListDetailed.length}
                          </span>
                        </div>

                        <div className="flex items-center gap-2">
                          <button
                            onClick={() =>
                              setProdiSlideIndex(
                                (prev) => (prev - 1 + activeCampus.prodiListDetailed.length) % activeCampus.prodiListDetailed.length
                              )
                            }
                            className="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors cursor-pointer"
                            aria-label="Jurusan sebelumnya"
                          >
                            <ChevronLeft className="w-5 h-5" />
                          </button>
                          <button
                            onClick={() =>
                              setProdiSlideIndex((prev) => (prev + 1) % activeCampus.prodiListDetailed.length)
                            }
                            className="w-9 h-9 rounded-lg bg-blue-900 text-white hover:bg-blue-800 flex items-center justify-center transition-colors cursor-pointer"
                            aria-label="Jurusan berikutnya"
                          >
                            <ChevronRight className="w-5 h-5" />
                          </button>
                        </div>
                      </div>

                      {/* Active prodi details */}
                      <div>
                        <h5 className="text-2xl font-black text-slate-900 leading-tight">
                          {activeProdi.name}
                        </h5>
                        <div className="flex flex-wrap items-center gap-3 text-sm text-slate-600 mt-2">
                          <span className="text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded font-bold border border-amber-200 text-xs">
                            Akreditasi {activeProdi.accreditation}
                          </span>
                          <span>•</span>
                          <span className="font-medium">Jadwal: {activeProdi.schedule}</span>
                        </div>
                      </div>

                      <div className="p-4 bg-slate-50 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                          <span className="text-xs font-bold text-slate-400 uppercase tracking-wide block">
                            Cicilan SPP Bulanan:
                          </span>
                          <span className="text-2xl font-black text-blue-950 tabular-nums">
                            {formatIDR(activeProdi.monthlyFee)}
                          </span>
                          <span className="text-xs text-slate-500 font-medium"> /bulan (0% bunga)</span>
                        </div>

                        <a
                          href={activeCampus.officialWebsite}
                          target="_blank"
                          rel="noreferrer"
                          className="px-5 py-2.5 bg-blue-900 hover:bg-blue-800 text-white text-sm font-bold rounded-lg transition-colors cursor-pointer shadow-xs whitespace-nowrap inline-flex items-center gap-1.5"
                        >
                          <span>Daftar di Website Resmi</span>
                          <ExternalLink className="w-4 h-4" />
                        </a>
                      </div>

                      {/* Quick chip selector for prodi */}
                      <div className="pt-2">
                        <span className="text-xs font-bold text-slate-400 uppercase tracking-wide block mb-2">
                          Pilih Jurusan di {activeCampus.shortName}:
                        </span>
                        <div className="flex flex-wrap gap-1.5">
                          {activeCampus.prodiListDetailed.map((p, idx) => (
                            <button
                              key={idx}
                              onClick={() => setProdiSlideIndex(idx)}
                              className={`px-3 py-1.5 text-xs font-bold rounded-lg transition-all cursor-pointer ${
                                prodiSlideIndex === idx
                                  ? 'bg-blue-900 text-white shadow-xs'
                                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
                              }`}
                            >
                              {p.degree} {p.name.replace(`${p.degree} `, '')}
                            </button>
                          ))}
                        </div>
                      </div>
                    </div>
                  ) : (
                    /* 2. TABLE VIEW FOR PRODI (If user clicks 'Lihat Format Tabel') */
                    <div className="overflow-x-auto">
                      <table className="w-full text-base text-left border-collapse">
                        <thead>
                          <tr className="border-b border-slate-200 text-slate-500 font-bold text-xs uppercase tracking-wider">
                            <th className="py-3 px-3">Program Studi</th>
                            <th className="py-3 px-2">Jenjang</th>
                            <th className="py-3 px-2">Akreditasi</th>
                            <th className="py-3 px-2">Jadwal</th>
                            <th className="py-3 px-3 text-right">Cicilan/Bulan</th>
                            <th className="py-3 px-2 text-right">Aksi</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-200">
                          {activeCampus.prodiListDetailed.map((prodi, idx) => (
                            <tr key={idx} className="hover:bg-white transition-colors">
                              <td className="py-3.5 px-3 font-bold text-slate-900">
                                {prodi.name}
                              </td>
                              <td className="py-3.5 px-2 font-bold text-blue-900">
                                {prodi.degree}
                              </td>
                              <td className="py-3.5 px-2 text-amber-800 font-semibold text-sm">
                                {prodi.accreditation}
                              </td>
                              <td className="py-3.5 px-2 text-slate-600 text-sm">
                                {prodi.schedule}
                              </td>
                              <td className="py-3.5 px-3 text-right font-extrabold text-slate-900 tabular-nums">
                                {formatIDR(prodi.monthlyFee)}
                              </td>
                              <td className="py-3.5 px-2 text-right">
                                <a
                                  href={activeCampus.officialWebsite}
                                  target="_blank"
                                  rel="noreferrer"
                                  className="px-3.5 py-2 text-sm font-bold text-blue-900 hover:text-white hover:bg-blue-900 rounded-lg transition-colors cursor-pointer border border-blue-900 inline-flex items-center gap-1"
                                >
                                  <span>Daftar Resmi</span>
                                  <ExternalLink className="w-3.5 h-3.5" />
                                </a>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>

                {/* Footer of slide */}
                <div className="mt-8 pt-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                  <a
                    href={activeCampus.officialWebsite}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-2 text-base font-bold text-blue-900 hover:text-blue-950 underline underline-offset-4"
                  >
                    <span>Kunjungi Website Resmi {activeCampus.websiteDomain}</span>
                    <ExternalLink className="w-4 h-4" />
                  </a>

                  <a
                    href={activeCampus.officialWebsite}
                    target="_blank"
                    rel="noreferrer"
                    className="px-6 py-3.5 bg-blue-900 hover:bg-blue-800 text-white text-base font-bold rounded-xl transition-colors flex items-center gap-2 cursor-pointer shadow-xs"
                  >
                    <span>Daftar di Website Resmi {activeCampus.shortName}</span>
                    <ExternalLink className="w-5 h-5" />
                  </a>
                </div>
              </div>
            </div>

            {/* Slide Pagination Dots */}
            <div className="flex items-center justify-center gap-2.5 pb-8 pt-2">
              {CAMPUSES_DATA.map((_, idx) => (
                <button
                  key={idx}
                  onClick={() => setCurrentSlide(idx)}
                  className={`h-3 rounded-full transition-all cursor-pointer ${
                    currentSlide === idx ? 'w-8 bg-blue-900' : 'w-3 bg-slate-300 hover:bg-slate-400'
                  }`}
                  aria-label={`Slide kampus ${idx + 1}`}
                />
              ))}
            </div>
          </div>
        ) : (
          /* 2. DETAILED ALL CAMPUSES VIEW (When clicked 'Detail Semua Kampus' or searching) */
          <div className="space-y-12">
            {searchResults.length === 0 && (
              <div className="text-center py-12 bg-white rounded-xl border border-slate-200 p-8">
                <Building2 className="w-12 h-12 text-slate-400 mx-auto mb-3" />
                <h3 className="text-lg font-bold text-slate-800">Kampus / Jurusan Tidak Ditemukan</h3>
                <p className="text-sm text-slate-500 mt-1">
                  Tidak ditemukan hasil yang cocok dengan kata kunci "{searchFilter}".
                </p>
                <button
                  onClick={() => setSearchFilter('')}
                  className="mt-4 px-4 py-2 bg-blue-900 text-white text-xs font-bold rounded-lg"
                >
                  Reset Pencarian
                </button>
              </div>
            )}

            {searchResults.map((campus: DetailedCampusData) => (
              <div
                key={campus.id}
                className="bg-white rounded-2xl border-2 border-slate-200 overflow-hidden shadow-xs hover:border-slate-300 transition-all"
              >
                {/* Header Banner */}
                <div className="p-6 sm:p-8 bg-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6 border-b border-slate-800">
                  <div className="flex items-start gap-4">
                    <div className="w-16 h-16 rounded-xl bg-white text-slate-900 p-2 flex flex-col items-center justify-center font-black shadow-sm shrink-0">
                      <GraduationCap className="w-7 h-7 text-blue-900" />
                      <span className="text-xs font-black tracking-wider text-slate-900">
                        {campus.shortName}
                      </span>
                    </div>

                    <div>
                      <div className="flex flex-wrap items-center gap-2 text-sm mb-1.5">
                        <span className="font-bold text-amber-400 uppercase tracking-wide">
                          Akreditasi {campus.accreditation}
                        </span>
                        <span className="text-slate-400" aria-hidden="true">·</span>
                        <span className="text-slate-300 font-medium">{campus.accreditationCert}</span>
                      </div>

                      <h3 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                        {campus.name}
                      </h3>

                      <div className="flex flex-wrap items-center gap-3 text-sm text-slate-300 mt-2">
                        <span className="flex items-center gap-1.5">
                          <MapPin className="w-4 h-4 text-slate-400" />
                          {campus.location}
                        </span>
                        <span aria-hidden="true">·</span>
                        <span className="flex items-center gap-1.5">
                          <Users className="w-4 h-4 text-slate-400" />
                          {campus.totalStudents}
                        </span>
                      </div>
                    </div>
                  </div>

                  <div className="flex flex-wrap items-center gap-3 shrink-0">
                    <a
                      href={campus.officialWebsite}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white bg-slate-800 hover:bg-slate-700 rounded-lg border border-slate-700 transition-colors whitespace-nowrap"
                    >
                      <span>Website ({campus.websiteDomain})</span>
                      <ExternalLink className="w-3.5 h-3.5" />
                    </a>

                    <a
                      href={campus.officialWebsite}
                      target="_blank"
                      rel="noreferrer"
                      className="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-blue-950 bg-amber-400 hover:bg-amber-300 rounded-lg transition-colors whitespace-nowrap cursor-pointer shadow-xs"
                    >
                      <span>Daftar di Website Resmi {campus.shortName}</span>
                      <ExternalLink className="w-4 h-4" />
                    </a>
                  </div>
                </div>

                {/* Body Content */}
                <div className="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
                  <div className="lg:col-span-5 space-y-6">
                    <div>
                      <h4 className="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                        Deskripsi Singkat
                      </h4>
                      <p className="text-sm text-slate-700 leading-relaxed">
                        {campus.description}
                      </p>
                    </div>

                    <div>
                      <h4 className="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">
                        Keunggulan Utama
                      </h4>
                      <ul className="space-y-2.5 text-sm text-slate-700">
                        {campus.features.map((feat, idx) => (
                          <li key={idx} className="flex items-start gap-2.5">
                            <CheckCircle2 className="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" />
                            <span className="leading-snug">{feat}</span>
                          </li>
                        ))}
                      </ul>
                    </div>

                    <div className="pt-3 border-t border-slate-200 text-xs text-slate-500">
                      Lokasi: {campus.campuses.join(' · ')}
                    </div>
                  </div>

                  <div className="lg:col-span-7 bg-slate-50 border border-slate-200 rounded-xl p-5">
                    <div className="overflow-x-auto">
                      <table className="w-full text-sm text-left border-collapse">
                        <thead>
                          <tr className="border-b border-slate-200 text-slate-500 font-bold text-xs uppercase">
                            <th className="py-2.5 px-2">Program Studi</th>
                            <th className="py-2.5 px-2">Jenjang</th>
                            <th className="py-2.5 px-2">Akreditasi</th>
                            <th className="py-2.5 px-2">Jadwal</th>
                            <th className="py-2.5 px-2 text-right">Cicilan/Bulan</th>
                            <th className="py-2.5 px-2 text-right">Aksi</th>
                          </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-200">
                          {campus.prodiListDetailed.map((prodi, idx) => (
                            <tr key={idx} className="hover:bg-white transition-colors">
                              <td className="py-2.5 px-2 font-bold text-slate-900">{prodi.name}</td>
                              <td className="py-2.5 px-2 font-bold text-blue-900">{prodi.degree}</td>
                              <td className="py-2.5 px-2 text-amber-800 font-semibold text-xs">{prodi.accreditation}</td>
                              <td className="py-2.5 px-2 text-slate-600 text-xs">{prodi.schedule}</td>
                              <td className="py-2.5 px-2 text-right font-bold text-slate-900 tabular-nums">
                                {formatIDR(prodi.monthlyFee)}
                              </td>
                              <td className="py-2.5 px-2 text-right">
                                <a
                                  href={campus.officialWebsite}
                                  target="_blank"
                                  rel="noreferrer"
                                  className="px-2.5 py-1 text-xs font-bold text-blue-900 hover:bg-blue-50 rounded inline-flex items-center gap-1"
                                >
                                  <span>Daftar Resmi ↗</span>
                                </a>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}

        {/* Bottom Contact Counselor Bar */}
        <div className="mt-12 p-8 bg-blue-950 rounded-2xl text-white flex flex-col md:flex-row items-center justify-between gap-6">
          <div>
            <span className="text-xs font-bold text-amber-400 uppercase tracking-wide block mb-1">
              Bimbingan Pemilihan Kampus Bebas Biaya
            </span>
            <h3 className="text-2xl sm:text-3xl font-bold">
              Butuh Bantuan Memilih Kampus yang Paling Pas?
            </h3>
            <p className="text-sm sm:text-base text-slate-300 mt-2 max-w-xl">
              Konselor akademik Mitra Kampus siap membantu konsultasi rute, simulasi cicilan SPP, dan kesiapan berkas Anda setiap hari tanpa dipungut biaya.
            </p>
          </div>

          <div className="flex items-center gap-3 shrink-0">
            <a
              href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20mohon%20rekomendasi%20kampus%20terdekat%20dari%20tempat%20kerja%20saya"
              target="_blank"
              rel="noreferrer"
              className="px-6 py-3.5 bg-amber-400 hover:bg-amber-300 text-blue-950 text-sm font-bold rounded-xl transition-colors whitespace-nowrap shadow-sm"
            >
              Konsultasi WhatsApp Sekarang
            </a>
          </div>
        </div>
      </div>
    </div>
  );
};
