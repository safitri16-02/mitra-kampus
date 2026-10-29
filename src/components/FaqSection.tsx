import React, { useState } from 'react';
import { ChevronDown, HelpCircle, PhoneCall } from 'lucide-react';
import { FAQS_DATA } from '../data/campusesData';

export const FaqSection: React.FC = () => {
  const [openIdx, setOpenIdx] = useState<number | null>(0);

  const toggle = (idx: number) => {
    setOpenIdx(openIdx === idx ? null : idx);
  };

  return (
    <section id="faq" className="py-16 bg-slate-50/70 border-b border-slate-200 scroll-mt-20">
      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="text-center max-w-2xl mx-auto mb-12">
          <span className="text-xs font-bold text-blue-900 uppercase tracking-wider block mb-1">
            Pertanyaan Umum
          </span>
          <h2 className="text-2xl sm:text-3xl font-bold text-slate-900">
            Hal yang Sering Ditanyakan Calon Mahasiswa Karyawan
          </h2>
          <p className="text-sm text-slate-600 mt-2">
            Jawaban lengkap seputar legalitas ijazah, batasan usia, dan fleksibilitas perkuliahan saat beban kantor padat.
          </p>
        </div>

        <div className="space-y-3">
          {FAQS_DATA.map((faq, idx) => {
            const isOpen = openIdx === idx;
            return (
              <div
                key={idx}
                className="bg-white rounded-xl border border-slate-200 overflow-hidden transition-colors"
              >
                <button
                  type="button"
                  onClick={() => toggle(idx)}
                  className="w-full py-4 px-5 text-left flex items-center justify-between gap-4 font-bold text-slate-900 text-sm sm:text-base hover:bg-slate-50/50 cursor-pointer"
                >
                  <span>{faq.question}</span>
                  <ChevronDown
                    className={`w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0 ${
                      isOpen ? 'transform rotate-180 text-blue-900' : ''
                    }`}
                  />
                </button>
                {isOpen && (
                  <div className="px-5 pb-5 pt-1 text-xs sm:text-sm text-slate-600 leading-relaxed border-t border-slate-100">
                    {faq.answer}
                  </div>
                )}
              </div>
            );
          })}
        </div>

        <div className="mt-10 p-6 bg-blue-950 text-white rounded-xl flex flex-col sm:flex-row items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-full bg-blue-900 text-amber-400 flex items-center justify-center shrink-0">
              <PhoneCall className="w-5 h-5" />
            </div>
            <div>
              <span className="text-sm font-bold block">Punya Pertanyaan Khusus Terkait Jadwal & Biaya?</span>
              <span className="text-xs text-slate-300">Konselor akademik Mitra Kampus siap membantu konsultasi via WhatsApp setiap hari.</span>
            </div>
          </div>
          <a
            href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20saya%20ingin%20tanya%20seputar%20persyaratan%20dan%20cicilan%20kampus"
            target="_blank"
            rel="noreferrer"
            className="px-5 py-2.5 bg-amber-500 hover:bg-amber-400 text-blue-950 text-xs font-bold rounded-lg transition-colors whitespace-nowrap cursor-pointer"
          >
            Chat Konselor Mitra Kampus
          </a>
        </div>
      </div>
    </section>
  );
};
