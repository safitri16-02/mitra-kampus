import React, { useState } from 'react';
import { Quote, Briefcase, GraduationCap, ChevronLeft, ChevronRight, Award } from 'lucide-react';
import { ALUMNI_TESTIMONIALS } from '../data/campusesData';

export const AlumniSection: React.FC = () => {
  const [currentSlide, setCurrentSlide] = useState<number>(0);

  const nextSlide = () => {
    setCurrentSlide((prev) => (prev + 1) % ALUMNI_TESTIMONIALS.length);
  };

  const prevSlide = () => {
    setCurrentSlide((prev) => (prev - 1 + ALUMNI_TESTIMONIALS.length) % ALUMNI_TESTIMONIALS.length);
  };

  const activeAlumni = ALUMNI_TESTIMONIALS[currentSlide];

  return (
    <section className="py-20 bg-slate-50/50 border-b border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* Header */}
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
          <div className="max-w-3xl">
            <span className="text-sm font-bold text-blue-900 uppercase tracking-wider block mb-2">
              Kisah Sukses Kuliah Karyawan
            </span>
            <h2 className="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
              Pengalaman Alumni Kuliah Karyawan Kampus Mitra
            </h2>
            <p className="text-base sm:text-lg text-slate-600 mt-2.5">
              Tampil dalam format slideshow default. Simak kisah nyata para profesional dan karyawan yang sukses menyelesaikan kuliah sambil bekerja dan naik jenjang karier.
            </p>
          </div>

          {/* Slide Navigation Buttons */}
          <div className="flex items-center gap-3 shrink-0">
            <span className="text-sm font-bold text-slate-600 tabular-nums">
              Cerita {currentSlide + 1} dari {ALUMNI_TESTIMONIALS.length}
            </span>
            <div className="flex items-center gap-2">
              <button
                onClick={prevSlide}
                className="w-11 h-11 rounded-xl bg-white border border-slate-300 text-slate-700 hover:text-blue-900 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                aria-label="Cerita alumni sebelumnya"
              >
                <ChevronLeft className="w-5 h-5" />
              </button>
              <button
                onClick={nextSlide}
                className="w-11 h-11 rounded-xl bg-blue-900 text-white hover:bg-blue-800 flex items-center justify-center transition-colors cursor-pointer shadow-xs"
                aria-label="Cerita alumni berikutnya"
              >
                <ChevronRight className="w-5 h-5" />
              </button>
            </div>
          </div>
        </div>

        {/* Featured Slide Card */}
        <div className="bg-white rounded-2xl border-2 border-slate-200 p-8 sm:p-10 shadow-sm relative overflow-hidden">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            {/* Left Column: Quote */}
            <div className="lg:col-span-8 space-y-6">
              <div className="inline-flex items-center gap-2 text-sm font-bold text-emerald-800 bg-emerald-50 px-3.5 py-1.5 rounded-lg border border-emerald-200">
                <Award className="w-4 h-4 text-emerald-700" />
                <span>{activeAlumni.experienceBadge}</span>
              </div>

              <div className="relative">
                <Quote className="w-10 h-10 text-slate-200 absolute -top-4 -left-2 -z-0 opacity-60" />
                <p className="text-lg sm:text-xl text-slate-800 leading-relaxed font-medium italic relative z-10">
                  "{activeAlumni.quote}"
                </p>
              </div>

              <div className="pt-6 border-t border-slate-100 flex flex-wrap items-center gap-6">
                <div>
                  <span className="text-xs text-slate-400 font-bold uppercase tracking-wider block">
                    Kondisi Awal:
                  </span>
                  <span className="text-sm text-slate-600 font-semibold mt-0.5 block">
                    {activeAlumni.initialJob}
                  </span>
                </div>
                <div>
                  <span className="text-xs text-slate-400 font-bold uppercase tracking-wider block">
                    Alumni Kampus:
                  </span>
                  <span className="text-sm font-bold text-blue-900 mt-0.5 block flex items-center gap-1.5">
                    <GraduationCap className="w-4 h-4 text-blue-700" />
                    <span>{activeAlumni.graduatedFrom}</span>
                  </span>
                </div>
              </div>
            </div>

            {/* Right Column: Profile Summary Box */}
            <div className="lg:col-span-4 bg-slate-50 rounded-xl p-6 border border-slate-200 space-y-4">
              <div className="w-16 h-16 rounded-2xl bg-blue-900 text-amber-400 flex items-center justify-center font-black text-2xl shadow-xs">
                {activeAlumni.name.charAt(0)}
              </div>

              <div>
                <h4 className="text-xl font-extrabold text-slate-900">{activeAlumni.name}</h4>
                <div className="text-sm font-bold text-blue-950 mt-1 flex items-center gap-1.5">
                  <Briefcase className="w-4 h-4 text-slate-500" />
                  <span>{activeAlumni.role}</span>
                </div>
                <div className="text-xs text-slate-500 mt-0.5 font-medium">{activeAlumni.company}</div>
              </div>

              <div className="pt-4 border-t border-slate-200/80 text-xs text-slate-500 leading-relaxed">
                Terverifikasi resmi menyelesaikan program akademik di kampus mitra dengan legalitas ijazah terdaftar di PDDikti.
              </div>
            </div>
          </div>
        </div>

        {/* Slide Indicator Dots */}
        <div className="flex items-center justify-center gap-2.5 mt-8">
          {ALUMNI_TESTIMONIALS.map((_, idx) => (
            <button
              key={idx}
              onClick={() => setCurrentSlide(idx)}
              className={`h-2.5 rounded-full transition-all cursor-pointer ${
                currentSlide === idx ? 'w-8 bg-blue-900' : 'w-2.5 bg-slate-300 hover:bg-slate-400'
              }`}
              aria-label={`Buka slide alumni ${idx + 1}`}
            />
          ))}
        </div>
      </div>
    </section>
  );
};
