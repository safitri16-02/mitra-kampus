import React, { useState } from 'react';
import {
  Moon,
  Calendar,
  Laptop,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  LayoutGrid,
  SlidersHorizontal,
} from 'lucide-react';
import { SCHEDULE_MODES } from '../data/campusesData';

export const ScheduleSection: React.FC = () => {
  const [currentSlide, setCurrentSlide] = useState<number>(0);
  const [viewMode, setViewMode] = useState<'slideshow' | 'grid'>('slideshow');

  const nextSlide = () => {
    setCurrentSlide((prev) => (prev + 1) % SCHEDULE_MODES.length);
  };

  const prevSlide = () => {
    setCurrentSlide((prev) => (prev - 1 + SCHEDULE_MODES.length) % SCHEDULE_MODES.length);
  };

  const activeMode = SCHEDULE_MODES[currentSlide];

  const getIcon = (id: string) => {
    if (id === 'malam') return <Moon className="w-7 h-7 text-blue-900" />;
    if (id === 'weekend') return <Calendar className="w-7 h-7 text-amber-700" />;
    return <Laptop className="w-7 h-7 text-emerald-800" />;
  };

  return (
    <section id="jadwal" className="py-20 bg-white border-b border-slate-200 scroll-mt-20">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Section Header */}
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
          <div className="max-w-3xl">
            <span className="text-sm font-bold text-blue-900 uppercase tracking-wider block mb-2">
              Pusat Informasi Kuliah Karyawan · Jadwal Fleksibel
            </span>
            <div className="flex flex-wrap items-center gap-3">
              <h2 className="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                Pilihan Format Jadwal Kuliah Karyawan
              </h2>
              <span className="text-xs font-bold text-emerald-800 bg-emerald-100/90 px-3 py-1 rounded-lg border border-emerald-200">
                Mode Slideshow Aktif (Default)
              </span>
            </div>
            <p className="text-base sm:text-lg text-slate-600 mt-2.5">
              Tampil dalam format slideshow default. Temukan dan sesuaikan jadwal kelas malam, kelas akhir pekan (Sabtu/Minggu), atau blended learning 24 jam dengan sistem e-learning terpadu.
            </p>
          </div>

          {/* View Filter Switcher */}
          <div className="flex items-center gap-2 p-1.5 bg-slate-100 rounded-xl shrink-0 self-start md:self-auto border border-slate-200">
            <button
              onClick={() => setViewMode('slideshow')}
              className={`flex items-center gap-2 px-4 py-2 text-sm font-bold rounded-lg transition-colors cursor-pointer ${
                viewMode === 'slideshow'
                  ? 'bg-blue-900 text-white shadow-xs'
                  : 'text-slate-600 hover:text-slate-900'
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
                  : 'text-slate-600 hover:text-slate-900'
              }`}
            >
              <LayoutGrid className="w-4 h-4" />
              <span>Detail Semua Jadwal</span>
            </button>
          </div>
        </div>

        {/* Filter Navigation Tabs for Slides */}
        <div className="flex flex-wrap items-center gap-2 mb-8">
          <span className="text-sm font-semibold text-slate-500 mr-1">Filter Jadwal:</span>
          {SCHEDULE_MODES.map((mode, idx) => (
            <button
              key={mode.id}
              onClick={() => {
                setCurrentSlide(idx);
                setViewMode('slideshow');
              }}
              className={`px-4 py-2 text-sm font-bold rounded-lg transition-all cursor-pointer ${
                viewMode === 'slideshow' && currentSlide === idx
                  ? 'bg-blue-950 text-white shadow-sm'
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
              }`}
            >
              {idx + 1}. {mode.title.split('(')[0].trim()}
            </button>
          ))}
        </div>

        {/* 1. SLIDESHOW MODE (Default focused presentation) */}
        {viewMode === 'slideshow' ? (
          <div className="relative bg-slate-50 border-2 border-slate-200 rounded-2xl p-6 sm:p-10 mb-16 shadow-xs">
            {/* Slide Indicator Bar & Navigation Controls */}
            <div className="flex items-center justify-between pb-6 mb-6 border-b border-slate-200">
              <div className="flex items-center gap-4">
                <div className="w-16 h-16 rounded-xl bg-white border border-slate-200 flex items-center justify-center shadow-xs">
                  {getIcon(activeMode.id)}
                </div>
                <div>
                  <span className="text-sm font-bold text-blue-900 uppercase tracking-wider block">
                    Slide {currentSlide + 1} dari {SCHEDULE_MODES.length}
                  </span>
                  <span className="text-sm font-semibold text-emerald-800 bg-emerald-100/70 px-3 py-1 rounded-md inline-block mt-1">
                    {activeMode.badge}
                  </span>
                </div>
              </div>

              {/* Prev / Next Arrows */}
              <div className="flex items-center gap-2.5">
                <button
                  onClick={prevSlide}
                  className="w-12 h-12 rounded-xl bg-white border border-slate-300 text-slate-700 hover:text-blue-900 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                  aria-label="Jadwal sebelumnya"
                >
                  <ChevronLeft className="w-7 h-7" />
                </button>
                <button
                  onClick={nextSlide}
                  className="w-12 h-12 rounded-xl bg-blue-900 text-white hover:bg-blue-800 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                  aria-label="Jadwal berikutnya"
                >
                  <ChevronRight className="w-7 h-7" />
                </button>
              </div>
            </div>

            {/* Slide Body */}
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
              <div className="lg:col-span-7 space-y-4">
                <h3 className="text-3xl sm:text-4xl font-extrabold text-slate-900">
                  {activeMode.title}
                </h3>
                <div className="text-lg sm:text-xl font-bold text-blue-900 bg-blue-50/80 p-3.5 rounded-xl border border-blue-100 inline-block">
                  Waktu: {activeMode.subtitle}
                </div>
                <p className="text-base sm:text-lg text-slate-700 leading-relaxed pt-1 font-normal">
                  {activeMode.targetAudience}
                </p>

                <div className="pt-4">
                  <span className="text-base font-bold text-slate-900 block mb-3">
                    Keunggulan & Ketentuan Jadwal Ini:
                  </span>
                  <ul className="space-y-3.5">
                    {activeMode.details.map((detail, idx) => (
                      <li key={idx} className="flex items-start gap-3.5 text-base sm:text-lg text-slate-700">
                        <CheckCircle2 className="w-5 h-5 text-emerald-700 shrink-0 mt-1" />
                        <span className="font-medium leading-snug">{detail}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              </div>

              <div className="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-7 shadow-xs space-y-5">
                <span className="text-sm font-bold text-slate-400 uppercase tracking-wider block">
                  Kecocokan Profesi Mahasiswa
                </span>
                <p className="text-base text-slate-600 leading-relaxed font-normal">
                  Banyak dipilih oleh karyawan kantor, tim operasional, hingga profesional lapangan yang membutuhkan kepastian jam belajar tanpa mengorbankan waktu kerja produktif.
                </p>

                <div className="p-4 bg-slate-50 rounded-xl border border-slate-200 text-base text-slate-800">
                  <span className="font-bold text-blue-950 block mb-1">Jaminan Fleksibilitas:</span>
                  Tersedia toleransi keterlambatan tugas serta rekaman video otomatis jika mahasiswa harus lembur mendadak.
                </div>

                <a
                  href="#kampus"
                  className="w-full py-3.5 px-4 bg-blue-900 hover:bg-blue-800 text-white font-bold text-base rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer shadow-xs"
                >
                  <span>Lihat Program Studi {activeMode.title.split('(')[0]}</span>
                  <ChevronRight className="w-5 h-5" />
                </a>
              </div>
            </div>

            {/* Slide Pagination Dots */}
            <div className="flex items-center justify-center gap-2.5 mt-8 pt-6 border-t border-slate-200">
              {SCHEDULE_MODES.map((_, idx) => (
                <button
                  key={idx}
                  onClick={() => setCurrentSlide(idx)}
                  className={`h-3 rounded-full transition-all cursor-pointer ${
                    currentSlide === idx ? 'w-8 bg-blue-900' : 'w-3 bg-slate-300 hover:bg-slate-400'
                  }`}
                  aria-label={`Buka slide ${idx + 1}`}
                />
              ))}
            </div>
          </div>
        ) : (
          /* 2. GRID DETAIL VIEW (When user clicks filter 'Detail Semua Jadwal') */
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
            {SCHEDULE_MODES.map((mode) => (
              <div
                key={mode.id}
                className="bg-slate-50 border-2 border-slate-200 rounded-xl p-6 flex flex-col justify-between hover:border-slate-400 transition-colors shadow-xs"
              >
                <div>
                  <div className="flex items-center justify-between mb-4">
                    <div className="w-12 h-12 rounded-lg bg-white border border-slate-200 flex items-center justify-center shadow-xs">
                      {getIcon(mode.id)}
                    </div>
                    <span className="text-xs font-bold text-emerald-800 bg-emerald-100/70 px-3 py-1 rounded-md">
                      {mode.badge}
                    </span>
                  </div>

                  <h3 className="text-xl font-bold text-slate-900">{mode.title}</h3>
                  <p className="text-sm font-bold text-blue-900 mt-1 mb-3">{mode.subtitle}</p>

                  <p className="text-sm text-slate-600 mb-4 leading-relaxed">{mode.targetAudience}</p>

                  <ul className="space-y-2.5 text-sm text-slate-700">
                    {mode.details.map((detail, idx) => (
                      <li key={idx} className="flex items-start gap-2.5">
                        <CheckCircle2 className="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" />
                        <span>{detail}</span>
                      </li>
                    ))}
                  </ul>
                </div>

                <div className="mt-6 pt-4 border-t border-slate-200">
                  <a
                    href="#kampus"
                    className="text-sm font-bold text-blue-900 hover:text-blue-950 hover:underline flex items-center gap-1"
                  >
                    <span>Cari Program {mode.title.split('(')[0]}</span>
                    <ChevronRight className="w-4 h-4" />
                  </a>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </section>
  );
};
