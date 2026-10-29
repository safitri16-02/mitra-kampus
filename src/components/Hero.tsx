import React, { useState } from 'react';
import { Search, ShieldCheck, Clock, CreditCard, Award, ArrowRight } from 'lucide-react';
import { CAMPUSES_DATA } from '../data/campusesData';

interface HeroProps {
  onSearch: (campusId: string, degree: string, schedule: string) => void;
  onOpenRegistration: () => void;
  onNavigateToProfiles?: () => void;
}

export const Hero: React.FC<HeroProps> = ({ onSearch, onOpenRegistration, onNavigateToProfiles }) => {
  const [selectedCampus, setSelectedCampus] = useState('all');
  const [selectedDegree, setSelectedDegree] = useState('all');
  const [selectedSchedule, setSelectedSchedule] = useState('all');

  const handleQuickFilter = (e: React.FormEvent) => {
    e.preventDefault();
    onSearch(selectedCampus, selectedDegree, selectedSchedule);
    const catalogEl = document.getElementById('kampus');
    if (catalogEl) {
      catalogEl.scrollIntoView({ behavior: 'smooth' });
    }
  };

  return (
    <section className="relative bg-gradient-to-b from-slate-50 via-white to-slate-50/50 pt-12 pb-16 border-b border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Main Content Grid */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          {/* Left Column: Value Proposition & CTAs */}
          <div className="lg:col-span-7 space-y-6">
            <div className="inline-flex items-center gap-2 text-sm font-bold text-blue-900 bg-blue-50/80 px-3.5 py-2 rounded-lg border border-blue-100">
              <ShieldCheck className="w-5 h-5 text-blue-700" />
              <span>Pusat Informasi Kuliah Karyawan Resmi Terakreditasi BAN-PT</span>
            </div>

            <h1 className="text-3xl sm:text-5xl lg:text-6xl font-black text-slate-900 tracking-tight leading-[1.12]">
              Pusat Informasi Kuliah Karyawan Indonesia
            </h1>

            <p className="text-lg sm:text-xl text-slate-600 leading-relaxed max-w-2xl font-normal">
              Akses informasi terpadu kuliah karyawan bersama kampus mitra resmi: jadwal fleksibel (malam, weekend & blended learning), SPP terjangkau dengan cicilan bulanan 0% bunga, dan legalitas ijazah sah PDDikti.
            </p>

            {/* Quick Action Buttons */}
            <div className="flex flex-wrap items-center gap-4 pt-3">
              <button
                onClick={() => onOpenRegistration()}
                className="inline-flex items-center gap-2.5 px-7 py-3.5 text-base font-bold text-white bg-blue-900 hover:bg-blue-800 rounded-xl shadow-md transition-all cursor-pointer whitespace-nowrap"
              >
                <span>Daftar Kuliah Karyawan</span>
                <ArrowRight className="w-5 h-5" />
              </button>
              <a
                href="#jadwal"
                className="inline-flex items-center gap-2 px-6 py-3.5 text-base font-bold text-slate-700 bg-white hover:bg-slate-50 border-2 border-slate-300 rounded-xl transition-all whitespace-nowrap shadow-xs"
              >
                <span>Lihat Jadwal Kuliah</span>
              </a>
              {onNavigateToProfiles ? (
                <button
                  onClick={onNavigateToProfiles}
                  className="inline-flex items-center gap-2 px-4 py-3.5 text-sm font-bold text-blue-950 hover:text-blue-800 transition-colors whitespace-nowrap cursor-pointer"
                >
                  <Clock className="w-4 h-4 text-slate-500" />
                  <span>Profil Kampus Mitra →</span>
                </button>
              ) : (
                <a
                  href="#profil-kampus"
                  className="inline-flex items-center gap-2 px-4 py-3.5 text-sm font-bold text-blue-950 hover:text-blue-800 transition-colors whitespace-nowrap"
                >
                  <Clock className="w-4 h-4 text-slate-500" />
                  <span>Profil Kampus Mitra →</span>
                </a>
              )}
            </div>

            {/* Value Indicators */}
            <div className="pt-6 border-t border-slate-200 grid grid-cols-3 gap-6 text-slate-700">
              <div>
                <span className="block text-3xl sm:text-4xl font-black text-blue-950 tabular-nums">5</span>
                <span className="text-sm text-slate-600 font-semibold leading-snug block mt-1">Kampus Mitra Resmi</span>
              </div>
              <div>
                <span className="block text-3xl sm:text-4xl font-black text-blue-950 tabular-nums">16+</span>
                <span className="text-sm text-slate-600 font-semibold leading-snug block mt-1">Jurusan Kuliah Karyawan</span>
              </div>
              <div>
                <span className="block text-3xl sm:text-4xl font-black text-blue-950 tabular-nums">100%</span>
                <span className="text-sm text-slate-600 font-semibold leading-snug block mt-1">Fleksibel & Cicilan Bulanan</span>
              </div>
            </div>
          </div>

          {/* Right Column: Interactive Quick Finder Box */}
          <div className="lg:col-span-5">
            <div className="bg-white rounded-2xl border-2 border-slate-200 p-7 shadow-xs relative">
              <div className="mb-6 pb-4 border-b border-slate-100">
                <span className="text-xs font-bold text-amber-700 uppercase tracking-wider block mb-1.5">
                  Pusat Kuliah Karyawan
                </span>
                <h2 className="text-2xl font-extrabold text-slate-900">Cari Jadwal & Kampus Karyawan</h2>
                <p className="text-sm text-slate-500 mt-1">
                  Pilih kampus mitra dan waktu kuliah yang cocok dengan jadwal kerja Anda.
                </p>
              </div>

              <form onSubmit={handleQuickFilter} className="space-y-4">
                <div>
                  <label htmlFor="quick-campus" className="block text-sm font-bold text-slate-700 mb-1.5">
                    Pilihan Kampus Mitra
                  </label>
                  <select
                    id="quick-campus"
                    value={selectedCampus}
                    onChange={(e) => setSelectedCampus(e.target.value)}
                    className="w-full px-3.5 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none transition-colors font-medium"
                  >
                    <option value="all">Semua Kampus Mitra</option>
                    {CAMPUSES_DATA.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name} ({c.shortName})
                      </option>
                    ))}
                  </select>
                </div>

                <div className="grid grid-cols-2 gap-3">
                  <div>
                    <label htmlFor="quick-degree" className="block text-sm font-bold text-slate-700 mb-1.5">
                      Jenjang Studi
                    </label>
                    <select
                      id="quick-degree"
                      value={selectedDegree}
                      onChange={(e) => setSelectedDegree(e.target.value)}
                      className="w-full px-3.5 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none transition-colors font-medium"
                    >
                      <option value="all">Semua Jenjang</option>
                      <option value="S1">Sarjana (S1)</option>
                      <option value="D3">Diploma (D3)</option>
                    </select>
                  </div>

                  <div>
                    <label htmlFor="quick-schedule" className="block text-sm font-bold text-slate-700 mb-1.5">
                      Jadwal Kuliah
                    </label>
                    <select
                      id="quick-schedule"
                      value={selectedSchedule}
                      onChange={(e) => setSelectedSchedule(e.target.value)}
                      className="w-full px-3.5 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none transition-colors font-medium"
                    >
                      <option value="all">Semua Jadwal</option>
                      <option value="malam">Kelas Malam</option>
                      <option value="weekend">Kelas Weekend</option>
                      <option value="blended">Blended / E-Learning</option>
                    </select>
                  </div>
                </div>

                <button
                  type="submit"
                  className="w-full mt-3 py-3.5 px-4 bg-blue-900 hover:bg-blue-800 text-white font-bold text-sm rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer shadow-sm"
                >
                  <Search className="w-4 h-4" />
                  <span>Cari Program Studi Tersedia</span>
                </button>
              </form>

              <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm text-slate-500 font-medium">
                <span className="flex items-center gap-1.5">
                  <Clock className="w-4 h-4 text-blue-700" />
                  Pendaftaran Gelombang I Aktif
                </span>
                <span className="font-bold text-amber-700">Subsidi Kuota Terbatas</span>
              </div>
            </div>
          </div>
        </div>

        {/* Highlight strip below hero split */}
        <div className="mt-14 pt-10 border-t border-slate-200 grid grid-cols-2 md:grid-cols-4 gap-6">
          <div className="flex items-start gap-3.5">
            <div className="w-11 h-11 rounded-xl bg-blue-50 text-blue-900 flex items-center justify-center shrink-0 border border-blue-100">
              <Clock className="w-6 h-6" />
            </div>
            <div>
              <span className="text-sm font-bold text-slate-900 block">Jadwal Fleksibel</span>
              <span className="text-xs sm:text-sm text-slate-500">Malam, Sabtu & Blended LMS 24 jam</span>
            </div>
          </div>

          <div className="flex items-start gap-3.5">
            <div className="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-800 flex items-center justify-center shrink-0 border border-emerald-100">
              <CreditCard className="w-6 h-6" />
            </div>
            <div>
              <span className="text-sm font-bold text-slate-900 block">Cicilan SPP 0% Bunga</span>
              <span className="text-xs sm:text-sm text-slate-500">Bayar bulanan tanpa uang gedung mahal</span>
            </div>
          </div>

          <div className="flex items-start gap-3.5">
            <div className="w-11 h-11 rounded-xl bg-purple-50 text-purple-800 flex items-center justify-center shrink-0 border border-purple-100">
              <Award className="w-6 h-6" />
            </div>
            <div>
              <span className="text-sm font-bold text-slate-900 block">Akreditasi BAN-PT</span>
              <span className="text-xs sm:text-sm text-slate-500">Ijazah sah Dikti untuk CPNS & BUMN</span>
            </div>
          </div>

          <div className="flex items-start gap-3.5">
            <div className="w-11 h-11 rounded-xl bg-amber-50 text-amber-800 flex items-center justify-center shrink-0 border border-amber-100">
              <ShieldCheck className="w-6 h-6" />
            </div>
            <div>
              <span className="text-sm font-bold text-slate-900 block">Pendaftaran 1 Pintu</span>
              <span className="text-xs sm:text-sm text-slate-500">Seleksi berkas daring tanpa tes rumit</span>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};
