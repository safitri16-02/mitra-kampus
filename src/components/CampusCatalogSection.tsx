import React, { useState, useMemo } from 'react';
import {
  Search,
  ChevronLeft,
  ChevronRight,
  ArrowRight,
  BookOpen,
  SlidersHorizontal,
  LayoutGrid,
  Building,
  GraduationCap,
  Sparkles,
  CheckCircle2,
  Clock,
  ExternalLink,
} from 'lucide-react';
import { CAMPUSES_DATA, PROGRAMS_DATA } from '../data/campusesData';
import { filterCampusPrograms, formatIDR, ProgramData } from '../utils/tuitionCalculator';

const getCampusWebsite = (campusId: string) => {
  return CAMPUSES_DATA.find((c) => c.id === campusId)?.officialWebsite || '#';
};

interface CampusCatalogSectionProps {
  onSelectProgram?: (campusId: string, programId: string) => void;
  initialFilters?: {
    campusId: string;
    degree: string;
    schedule: string;
  };
}

export const CampusCatalogSection: React.FC<CampusCatalogSectionProps> = ({
  onSelectProgram,
  initialFilters,
}) => {
  const [searchQuery, setSearchQuery] = useState<string>('');
  const [selectedCampus, setSelectedCampus] = useState<string>(initialFilters?.campusId || 'all');
  const [selectedDegree, setSelectedDegree] = useState<string>(initialFilters?.degree || 'all');
  const [selectedSchedule, setSelectedSchedule] = useState<string>(initialFilters?.schedule || 'all');

  const [viewMode, setViewMode] = useState<'slideshow' | 'grid'>('slideshow');
  const [currentSlideIndex, setCurrentSlideIndex] = useState<number>(0);

  // Sync when initialFilters changes
  React.useEffect(() => {
    if (initialFilters) {
      if (initialFilters.campusId) setSelectedCampus(initialFilters.campusId);
      if (initialFilters.degree) setSelectedDegree(initialFilters.degree);
      if (initialFilters.schedule) setSelectedSchedule(initialFilters.schedule);
    }
  }, [initialFilters]);

  const filteredPrograms = useMemo(() => {
    return filterCampusPrograms(PROGRAMS_DATA, {
      campusId: selectedCampus,
      degree: selectedDegree,
      schedule: selectedSchedule as any,
      searchQuery,
    });
  }, [selectedCampus, selectedDegree, selectedSchedule, searchQuery]);

  // 1 item per slide in true slideshow mode
  const totalSlides = Math.max(1, filteredPrograms.length);

  // Reset slide index if filtered programs change
  React.useEffect(() => {
    setCurrentSlideIndex(0);
  }, [selectedCampus, selectedDegree, selectedSchedule, searchQuery]);

  const nextSlide = () => {
    setCurrentSlideIndex((prev) => (prev + 1) % totalSlides);
  };

  const prevSlide = () => {
    setCurrentSlideIndex((prev) => (prev - 1 + totalSlides) % totalSlides);
  };

  const activeProgram = filteredPrograms[currentSlideIndex] || filteredPrograms[0];

  return (
    <section id="kampus" className="py-20 bg-slate-50/60 border-b border-slate-200 scroll-mt-20">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header */}
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
          <div>
            <span className="text-sm font-bold text-blue-900 uppercase tracking-wider block mb-2">
              Pusat Informasi Kuliah Karyawan · Katalog Program Studi
            </span>
            <div className="flex flex-wrap items-center gap-3">
              <h2 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 leading-tight">
                Katalog & Info Jurusan Kuliah Karyawan
              </h2>
              <span className="text-xs font-bold text-emerald-800 bg-emerald-100/90 px-3 py-1 rounded-lg border border-emerald-200">
                Mode Slideshow Aktif (Default)
              </span>
            </div>
            <p className="text-base sm:text-lg text-slate-600 mt-2.5 max-w-2xl leading-relaxed">
              Tampil dalam format slideshow default (1 jurusan per slide). Jelajahi info program studi unggulan terakreditasi dari STEBI AL Jabar Bandung, STIA Menara Siswa, Universitas Rokania, STAI AL Barokah, dan STIE Pemuda.
            </p>
          </div>

          {/* Mode Switcher Filter Buttons */}
          <div className="flex items-center gap-2 p-1.5 bg-slate-200/80 rounded-xl shrink-0 border border-slate-300">
            <button
              onClick={() => setViewMode('slideshow')}
              className={`flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                viewMode === 'slideshow'
                  ? 'bg-blue-900 text-white shadow-xs'
                  : 'text-slate-700 hover:text-slate-900'
              }`}
            >
              <SlidersHorizontal className="w-4 h-4" />
              <span>Mode Slideshow</span>
            </button>
            <button
              onClick={() => setViewMode('grid')}
              className={`flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                viewMode === 'grid'
                  ? 'bg-blue-900 text-white shadow-xs'
                  : 'text-slate-700 hover:text-slate-900'
              }`}
            >
              <LayoutGrid className="w-4 h-4" />
              <span>Detail Semua Jurusan</span>
            </button>
          </div>
        </div>

        {/* Filter Controls Bar Above */}
        <div className="bg-white rounded-2xl border-2 border-slate-200 p-5 mb-10 shadow-xs space-y-4">
          <div className="grid grid-cols-1 md:grid-cols-12 gap-3.5">
            {/* Search Input */}
            <div className="md:col-span-6 relative">
              <Search className="w-5 h-5 text-slate-400 absolute left-4 top-3.5" />
              <input
                type="text"
                placeholder="Cari jurusan (Informatika, Manajemen, Hukum, Akuntansi, dsb)..."
                value={searchQuery}
                onChange={(e) => {
                  setSearchQuery(e.target.value);
                }}
                className="w-full pl-11 pr-4 py-3 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
              />
            </div>

            {/* Campus Select Filter */}
            <div className="md:col-span-3">
              <select
                value={selectedCampus}
                onChange={(e) => {
                  setSelectedCampus(e.target.value);
                }}
                aria-label="Filter berdasarkan Kampus Mitra"
                className="w-full py-3 px-3.5 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
              >
                <option value="all">Semua Kampus Mitra ({CAMPUSES_DATA.length})</option>
                {CAMPUSES_DATA.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.shortName} - {c.name}
                  </option>
                ))}
              </select>
            </div>

            {/* Schedule Select Filter */}
            <div className="md:col-span-3">
              <select
                value={selectedSchedule}
                onChange={(e) => {
                  setSelectedSchedule(e.target.value);
                }}
                aria-label="Filter berdasarkan Format Jadwal Kuliah"
                className="w-full py-3 px-3.5 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
              >
                <option value="all">Semua Opsi Jadwal</option>
                <option value="malam">Kelas Malam (Senin-Kamis)</option>
                <option value="weekend">Kelas Weekend (Sabtu/Minggu)</option>
                <option value="blended">Blended / LMS 24 Jam</option>
              </select>
            </div>
          </div>

          {/* Row 2: Degree Filter Buttons & Counter */}
          <div className="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-slate-100">
            <div className="flex items-center gap-2">
              <span className="text-sm font-bold text-slate-600 mr-1">Jenjang Pendidikan:</span>
              {['all', 'S1', 'D3'].map((deg) => (
                <button
                  key={deg}
                  onClick={() => {
                    setSelectedDegree(deg);
                  }}
                  className={`px-4 py-1.5 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                    selectedDegree === deg
                      ? 'bg-blue-900 text-white shadow-xs'
                      : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                  }`}
                >
                  {deg === 'all' ? 'Semua Jenjang' : deg}
                </button>
              ))}
            </div>

            <div className="flex items-center gap-4 text-sm">
              <span className="text-slate-500 font-medium">
                Tersedia <strong className="text-slate-900 tabular-nums">{filteredPrograms.length}</strong> Jurusan
              </span>
              {(selectedCampus !== 'all' || selectedDegree !== 'all' || selectedSchedule !== 'all' || searchQuery !== '') && (
                <button
                  onClick={() => {
                    setSelectedCampus('all');
                    setSelectedDegree('all');
                    setSelectedSchedule('all');
                    setSearchQuery('');
                    setViewMode('slideshow');
                  }}
                  className="text-sm text-blue-900 hover:underline font-bold cursor-pointer"
                >
                  Reset Filter
                </button>
              )}
            </div>
          </div>
        </div>

        {/* Empty Search State */}
        {filteredPrograms.length === 0 && (
          <div className="text-center py-16 bg-white rounded-2xl border border-slate-200 p-8 shadow-xs">
            <BookOpen className="w-12 h-12 text-slate-400 mx-auto mb-3" />
            <h3 className="text-xl font-bold text-slate-800">Program Studi Tidak Ditemukan</h3>
            <p className="text-sm text-slate-500 mt-1 max-w-sm mx-auto">
              Coba sesuaikan kata kunci pencarian atau reset filter di atas untuk menampilkan opsi jurusan lainnya.
            </p>
            <button
              onClick={() => {
                setSelectedCampus('all');
                setSelectedDegree('all');
                setSelectedSchedule('all');
                setSearchQuery('');
                setViewMode('slideshow');
              }}
              className="mt-5 px-5 py-2.5 bg-blue-900 text-white text-sm font-bold rounded-lg hover:bg-blue-800 cursor-pointer"
            >
              Tampilkan Semua Program
            </button>
          </div>
        )}

        {/* 1. SLIDESHOW MODE (Default 1 focused program per slide with rich controls) */}
        {viewMode === 'slideshow' && filteredPrograms.length > 0 && activeProgram && (
          <div className="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-10 mb-12 shadow-xs">
            {/* Top Control Header Bar */}
            <div className="flex flex-col sm:flex-row sm:items-center justify-between pb-6 mb-6 border-b border-slate-200 gap-4">
              <div className="flex flex-wrap items-center gap-2.5">
                <span className="px-3.5 py-1.5 rounded-lg bg-blue-900 text-white font-black text-sm tracking-wide">
                  {activeProgram.degree}
                </span>
                <span className="text-base sm:text-lg font-black text-blue-950">
                  {activeProgram.campusShort} · {activeProgram.campusCity}
                </span>
                <span className="text-sm font-bold text-amber-800 bg-amber-50 px-3 py-1 rounded-md border border-amber-200">
                  Akreditasi {activeProgram.accreditation}
                </span>
                <span className="text-sm font-semibold text-slate-500">
                  (Slide {currentSlideIndex + 1} dari {filteredPrograms.length} Jurusan)
                </span>
              </div>

              {/* Prev / Next Slide Arrows */}
              <div className="flex items-center gap-2.5 shrink-0">
                <button
                  onClick={prevSlide}
                  className="w-12 h-12 rounded-xl bg-white border border-slate-300 text-slate-700 hover:text-blue-900 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                  aria-label="Jurusan sebelumnya"
                >
                  <ChevronLeft className="w-7 h-7" />
                </button>
                <button
                  onClick={nextSlide}
                  className="w-12 h-12 rounded-xl bg-blue-900 text-white hover:bg-blue-800 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                  aria-label="Jurusan berikutnya"
                >
                  <ChevronRight className="w-7 h-7" />
                </button>
              </div>
            </div>

            {/* Slide Body: 2 Columns */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
              {/* Left Column: Program info, schedules, career */}
              <div className="lg:col-span-7 space-y-4">
                <span className="text-sm font-bold text-slate-400 uppercase tracking-wider block">
                  {activeProgram.faculty}
                </span>

                <h3 className="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                  {activeProgram.name.startsWith(activeProgram.degree) ? activeProgram.name : `${activeProgram.degree} ${activeProgram.name}`}
                </h3>

                <p className="text-base sm:text-lg text-slate-600 font-normal leading-relaxed">
                  Diselenggarakan resmi oleh <strong className="text-slate-900 font-bold">{activeProgram.campusName}</strong> dengan kurikulum praktis dan jadwal fleksibel yang dapat disesuaikan dengan jam kerja dinas Anda.
                </p>

                {/* Schedules */}
                <div className="pt-3">
                  <span className="text-sm font-bold text-slate-700 uppercase tracking-wider block mb-2.5">
                    Pilihan Waktu Kuliah Tersedia:
                  </span>
                  <div className="flex flex-wrap gap-2.5">
                    {activeProgram.availableSchedules.map((s) => (
                      <span
                        key={s}
                        className="text-base px-4 py-2 bg-slate-100 text-slate-800 rounded-xl font-semibold border border-slate-200"
                      >
                        {s === 'malam' ? '🌙 Kelas Malam (18.30 WIB)' : s === 'weekend' ? '📅 Kelas Weekend (Sabtu/Minggu)' : '💻 Blended LMS 24 Jam'}
                      </span>
                    ))}
                  </div>
                </div>

                {/* Career opportunities */}
                <div className="pt-3">
                  <span className="text-sm font-bold text-slate-700 uppercase tracking-wider block mb-2">
                    Peluang & Prospek Karir Lulusan:
                  </span>
                  <div className="flex flex-wrap gap-2">
                    {activeProgram.careerOpportunities.map((career, cIdx) => (
                      <span
                        key={cIdx}
                        className="text-sm px-3.5 py-1.5 bg-blue-50 text-blue-900 rounded-lg font-medium border border-blue-100"
                      >
                        ✓ {career}
                      </span>
                    ))}
                  </div>
                </div>
              </div>

              {/* Right Column: SPP Card & Action */}
              <div className="lg:col-span-5 bg-slate-50 border-2 border-slate-200 rounded-2xl p-6 sm:p-8 space-y-5">
                <div>
                  <span className="text-sm font-bold text-slate-500 uppercase tracking-wider block mb-1">
                    Skema Biaya & Cicilan SPP:
                  </span>
                  <div className="flex items-baseline gap-2">
                    <span className="text-3xl sm:text-4xl font-black text-blue-950 tabular-nums">
                      {formatIDR(activeProgram.monthlyInstallment6x)}
                    </span>
                    <span className="text-base text-slate-500 font-medium">/bulan</span>
                  </div>
                  <span className="text-xs font-bold text-emerald-800 bg-emerald-100/80 px-2.5 py-1 rounded-md inline-block mt-2">
                    0% Bunga · Bebas Uang Gedung
                  </span>
                </div>

                <div className="text-base text-slate-600 space-y-2 border-t border-slate-200 pt-4">
                  <div className="flex items-center gap-2">
                    <CheckCircle2 className="w-5 h-5 text-emerald-700 shrink-0" />
                    <span>Pendaftaran daring 1 pintu tanpa antre</span>
                  </div>
                  <div className="flex items-center gap-2">
                    <CheckCircle2 className="w-5 h-5 text-emerald-700 shrink-0" />
                    <span>Ijazah sah terdaftar di PDDikti untuk CPNS & BUMN</span>
                  </div>
                </div>

                <a
                  href={getCampusWebsite(activeProgram.campusId)}
                  target="_blank"
                  rel="noreferrer"
                  className="w-full py-4 px-6 bg-blue-900 hover:bg-blue-800 text-white font-bold text-base rounded-xl transition-colors flex items-center justify-center gap-2.5 cursor-pointer shadow-md text-center"
                >
                  <span>Daftar di Website Resmi {activeProgram.campusShort}</span>
                  <ExternalLink className="w-5 h-5" />
                </a>
              </div>
            </div>

            {/* Quick Chips Navigator for all Jurusan in Slideshow */}
            <div className="mt-8 pt-6 border-t border-slate-200">
              <span className="text-sm font-bold text-slate-600 mb-2.5 block">
                Pilih Cepat Slide Jurusan ({filteredPrograms.length} Jurusan Tersedia):
              </span>
              <div className="flex flex-wrap gap-2 max-h-36 overflow-y-auto pr-1">
                {filteredPrograms.map((p, idx) => (
                  <button
                    key={p.id}
                    onClick={() => setCurrentSlideIndex(idx)}
                    className={`px-3 py-1.5 text-xs sm:text-sm font-bold rounded-lg transition-all cursor-pointer ${
                      currentSlideIndex === idx
                        ? 'bg-blue-900 text-white shadow-xs'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
                    }`}
                  >
                    {idx + 1}. {p.degree} {p.name.replace(`${p.degree} `, '')}
                  </button>
                ))}
              </div>
            </div>

            {/* Slide Pagination Dots */}
            {totalSlides > 1 && (
              <div className="flex items-center justify-center gap-2 mt-6 pt-2">
                {Array.from({ length: Math.min(16, totalSlides) }).map((_, idx) => (
                  <button
                    key={idx}
                    onClick={() => setCurrentSlideIndex(idx)}
                    className={`h-2.5 rounded-full transition-all cursor-pointer ${
                      currentSlideIndex === idx ? 'w-8 bg-blue-900' : 'w-2.5 bg-slate-300 hover:bg-slate-400'
                    }`}
                    aria-label={`Buka slide jurusan ${idx + 1}`}
                  />
                ))}
              </div>
            )}
          </div>
        )}

        {/* 2. GRID DETAIL VIEW (When user clicks 'Detail Semua Jurusan' or applies filters) */}
        {viewMode === 'grid' && filteredPrograms.length > 0 && (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {filteredPrograms.map((prog) => (
              <ProgramCard
                key={prog.id}
                prog={prog}
                onSelectProgram={onSelectProgram}
              />
            ))}
          </div>
        )}
      </div>
    </section>
  );
};

interface ProgramCardProps {
  prog: ProgramData;
  onSelectProgram?: (campusId: string, programId: string) => void;
}

const ProgramCard: React.FC<ProgramCardProps> = ({ prog }) => {
  return (
    <div className="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-7 flex flex-col justify-between hover:shadow-md hover:border-slate-400 transition-all">
      <div>
        {/* Card Header Info with generous font */}
        <div className="flex items-center justify-between text-base text-slate-500 mb-3">
          <div className="flex items-center gap-2">
            <span className="font-extrabold text-blue-950 text-lg">{prog.campusShort}</span>
            <span aria-hidden="true">·</span>
            <span className="font-medium">{prog.campusCity}</span>
          </div>
          <span className="font-bold text-amber-800 bg-amber-50 px-3 py-1 rounded-md border border-amber-200 text-xs sm:text-sm">
            Akreditasi {prog.accreditation}
          </span>
        </div>

        <h3 className="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-snug">
          {prog.name.startsWith(prog.degree) ? prog.name : `${prog.degree} ${prog.name}`}
        </h3>
        <p className="text-base text-slate-600 mt-1.5 font-normal">{prog.faculty}</p>

        {/* Schedules Available */}
        <div className="mt-5 pt-4 border-t border-slate-100">
          <span className="text-sm font-bold text-slate-500 uppercase tracking-wider block mb-2">
            Pilihan Jam Kuliah:
          </span>
          <div className="flex flex-wrap gap-2">
            {prog.availableSchedules.map((s) => (
              <span
                key={s}
                className="text-sm px-3 py-1 bg-slate-100 text-slate-800 rounded-lg font-semibold"
              >
                {s === 'malam' ? 'Kelas Malam' : s === 'weekend' ? 'Sabtu/Weekend' : 'Blended LMS'}
              </span>
            ))}
          </div>
        </div>

        {/* Career Opportunities */}
        <div className="mt-4 text-base text-slate-600">
          <span className="text-sm font-bold text-slate-500 uppercase tracking-wider block mb-1">
            Peluang Karir:
          </span>
          <p className="text-base font-normal text-slate-700 leading-relaxed">
            {prog.careerOpportunities.slice(0, 3).join(', ')}
          </p>
        </div>
      </div>

      {/* Pricing & CTA Button */}
      <div className="mt-6 pt-5 border-t border-slate-100">
        <div className="flex items-baseline justify-between mb-4">
          <div>
            <span className="text-sm font-bold text-slate-500 uppercase tracking-wider block">
              Cicilan SPP Mulai:
            </span>
            <span className="text-3xl font-black text-blue-950 tabular-nums">
              {formatIDR(prog.monthlyInstallment6x)}
            </span>
            <span className="text-base text-slate-500 font-medium"> /bulan</span>
          </div>
          <span className="text-sm font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200">
            0% Bunga
          </span>
        </div>

        <a
          href={getCampusWebsite(prog.campusId)}
          target="_blank"
          rel="noreferrer"
          className="w-full py-3.5 px-4 bg-blue-900 hover:bg-blue-800 text-white text-base font-bold rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer shadow-xs text-center"
        >
          <span>Daftar di Website Resmi {prog.campusShort}</span>
          <ExternalLink className="w-5 h-5" />
        </a>
      </div>
    </div>
  );
};
