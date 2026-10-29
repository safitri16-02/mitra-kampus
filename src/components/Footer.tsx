import React from 'react';
import { GraduationCap, MapPin, Mail, Phone, Shield } from 'lucide-react';
import { CAMPUSES_DATA } from '../data/campusesData';

export const Footer: React.FC = () => {
  return (
    <footer className="bg-slate-900 text-slate-400 text-xs border-t border-slate-800">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 mb-12">
          {/* Brand & Purpose (4 cols) */}
          <div className="lg:col-span-4 space-y-4">
            <div className="flex items-center gap-2 text-white">
              <div className="w-8 h-8 rounded-lg bg-blue-800 text-amber-400 flex items-center justify-center font-bold">
                <GraduationCap className="w-5 h-5" />
              </div>
              <span className="text-base font-bold tracking-tight">
                MITRA<span className="text-amber-400">KAMPUS</span>.ID
              </span>
            </div>
            <p className="text-slate-400 leading-relaxed text-xs">
              MITRA KAMPUS adalah platform Pusat Informasi Kuliah Karyawan terpadu perguruan tinggi mitra resmi terakreditasi BAN-PT di Indonesia, menyajikan jadwal perkuliahan fleksibel, cicilan SPP bulanan terjangkau, dan pendaftaran daring terpadu.
            </p>
            <div className="flex items-center gap-2 text-slate-300">
              <Shield className="w-4 h-4 text-emerald-400" />
              <span className="text-[11px]">Seluruh ijazah resmi legalitas PDDikti & BAN-PT</span>
            </div>
          </div>

          {/* Quick Nav (2 cols) */}
          <div className="lg:col-span-2 space-y-3">
            <span className="text-xs font-bold text-slate-200 uppercase tracking-wider block">
              Menu Portal
            </span>
            <ul className="space-y-2">
              <li>
                <a href="#jadwal" className="hover:text-white transition-colors">Jadwal Fleksibel</a>
              </li>
              <li>
                <a href="#kampus" className="hover:text-white transition-colors">Katalog Jurusan</a>
              </li>
              <li>
                <a href="#faq" className="hover:text-white transition-colors">Tanya Jawab (FAQ)</a>
              </li>
            </ul>
          </div>

          {/* Partner Campuses (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <span className="text-xs font-bold text-slate-200 uppercase tracking-wider block">
              Kampus Mitra Resmi
            </span>
            <ul className="space-y-2">
              {CAMPUSES_DATA.map((c) => (
                <li key={c.id}>
                  <a href="#kampus" className="hover:text-white transition-colors">
                    {c.name} ({c.shortName})
                  </a>
                </li>
              ))}
            </ul>
          </div>

          {/* Contact & Helpdesk (3 cols) */}
          <div className="lg:col-span-3 space-y-3">
            <span className="text-xs font-bold text-slate-200 uppercase tracking-wider block">
              Layanan Informasi
            </span>
            <div className="space-y-2 text-xs">
              <div className="flex items-start gap-2">
                <MapPin className="w-4 h-4 text-slate-400 shrink-0 mt-0.5" />
                <span>Gedung Graha Admisi Lt. 3, Jl. Meruya Selatan No. 1, Jakarta Barat 11650</span>
              </div>
              <div className="flex items-center gap-2">
                <Phone className="w-4 h-4 text-slate-400 shrink-0" />
                <span>WhatsApp: +62 812-9876-1234</span>
              </div>
              <div className="flex items-center gap-2">
                <Mail className="w-4 h-4 text-slate-400 shrink-0" />
                <span>admisi@mitrakampus.id</span>
              </div>
              <div className="pt-2 text-[11px] text-slate-500">
                Jam Layanan Chat: Setiap Hari 08.00 – 21.00 WIB
              </div>
            </div>
          </div>
        </div>

        {/* Bottom copyright line */}
        <div className="pt-8 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-slate-500">
          <div>
            © {new Date().getFullYear()} Mitra Kampus Indonesia. Hak cipta dilindungi undang-undang.
          </div>
          <div className="flex items-center gap-4">
            <a href="#" className="hover:text-slate-400 transition-colors">Kebijakan Privasi</a>
            <span aria-hidden="true">·</span>
            <a href="#" className="hover:text-slate-400 transition-colors">Syarat & Ketentuan</a>
            <span aria-hidden="true">·</span>
            <a href="#" className="hover:text-slate-400 transition-colors">Legalitas PDDikti</a>
          </div>
        </div>
      </div>
    </footer>
  );
};
