import React, { useState } from 'react';
import { GraduationCap, Menu, X, PhoneCall } from 'lucide-react';

interface NavbarProps {
  onOpenRegistration: (preselectedCampus?: string, preselectedProgram?: string) => void;
  activeView?: 'home' | 'profiles';
  onNavigateView?: (view: 'home' | 'profiles') => void;
}

export const Navbar: React.FC<NavbarProps> = ({
  onOpenRegistration,
  activeView = 'home',
  onNavigateView,
}) => {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const navLinks = [
    { label: 'Kampus Mitra', href: '#profil-kampus', isViewSwitch: true, view: 'profiles' as const },
    { label: 'Katalog Jurusan', href: '#kampus' },
    { label: 'Jadwal Kuliah', href: '#jadwal' },
    { label: 'Tanya Jawab', href: '#faq' },
  ];

  const handleLinkClick = (link: typeof navLinks[0]) => {
    setMobileMenuOpen(false);
    if (link.isViewSwitch && onNavigateView) {
      onNavigateView('profiles');
      // Wait for re-render if needed, then scroll
      setTimeout(() => {
        const el = document.getElementById('profil-kampus');
        if (el) el.scrollIntoView({ behavior: 'smooth' });
      }, 50);
    } else {
      if (onNavigateView && activeView !== 'home') {
        onNavigateView('home');
      }
      setTimeout(() => {
        const targetId = link.href.replace('#', '');
        const el = document.getElementById(targetId);
        if (el) el.scrollIntoView({ behavior: 'smooth' });
      }, 50);
    }
  };

  return (
    <header className="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between gap-8 h-18">
          {/* Zone 1: Single clean brand wordmark */}
          <a
            href="#"
            onClick={(e) => {
              e.preventDefault();
              if (onNavigateView) onNavigateView('home');
              window.scrollTo({ top: 0, behavior: 'smooth' });
            }}
            className="flex items-center gap-3 text-slate-900 whitespace-nowrap shrink-0 group cursor-pointer"
          >
            <div className="w-11 h-11 rounded-xl bg-blue-900 text-white flex items-center justify-center font-bold shadow-xs">
              <GraduationCap className="w-7 h-7 text-amber-400" />
            </div>
            <div>
              <span className="text-xl font-black tracking-tight text-blue-950 block leading-tight">
                MITRA <span className="text-amber-600">KAMPUS</span>
              </span>
              <span className="text-xs font-semibold text-slate-500 tracking-wide uppercase block mt-0.5">
                Pusat Informasi Kuliah Karyawan
              </span>
            </div>
          </a>

          {/* Zone 2: Concise single-line nav links */}
          <nav className="hidden lg:flex items-center gap-7 text-base font-bold text-slate-700">
            {navLinks.map((link) => (
              <button
                key={link.href}
                onClick={() => handleLinkClick(link)}
                className="whitespace-nowrap shrink-0 hover:text-blue-900 transition-colors py-1 cursor-pointer hover:underline underline-offset-8"
              >
                {link.label}
              </button>
            ))}
          </nav>

          {/* Zone 3: 1 primary action */}
          <div className="hidden sm:flex items-center gap-3 shrink-0">
            <a
              href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20saya%20ingin%20konsultasi%20jadwal%20dan%20biaya%20kuliah%20karyawan"
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:text-blue-900 hover:bg-slate-100 rounded-xl transition-colors whitespace-nowrap shrink-0"
            >
              <PhoneCall className="w-4 h-4 text-emerald-600" />
              <span>Konsultasi Bebas Biaya</span>
            </a>
            <button
              onClick={() => onOpenRegistration()}
              className="px-6 py-2.5 text-sm font-bold text-white bg-blue-900 hover:bg-blue-800 active:bg-blue-950 rounded-xl transition-colors shadow-xs whitespace-nowrap shrink-0 cursor-pointer"
            >
              Daftar Sekarang
            </button>
          </div>

          {/* Mobile hamburger button */}
          <div className="flex lg:hidden items-center gap-2">
            <button
              onClick={() => onOpenRegistration()}
              className="px-3 py-1.5 text-xs font-semibold text-white bg-blue-900 rounded-lg sm:hidden whitespace-nowrap shrink-0 cursor-pointer"
            >
              Daftar
            </button>
            <button
              type="button"
              onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
              className="p-2 text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100 cursor-pointer"
              aria-label="Buka menu navigasi"
            >
              {mobileMenuOpen ? <X className="w-6 h-6" /> : <Menu className="w-6 h-6" />}
            </button>
          </div>
        </div>
      </div>

      {/* Mobile drawer */}
      {mobileMenuOpen && (
        <div className="lg:hidden bg-white border-b border-slate-200 px-4 pt-2 pb-6 space-y-3">
          <nav className="flex flex-col space-y-2">
            {navLinks.map((link) => (
              <button
                key={link.href}
                onClick={() => handleLinkClick(link)}
                className="text-left px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 rounded-md cursor-pointer"
              >
                {link.label}
              </button>
            ))}
          </nav>
          <div className="pt-2 border-t border-slate-100 flex flex-col gap-2">
            <a
              href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20mohon%20info%20jadwal"
              target="_blank"
              rel="noreferrer"
              className="flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-emerald-800 bg-emerald-50 rounded-lg"
            >
              <PhoneCall className="w-4 h-4 text-emerald-600" />
              <span>Konsultasi WA Admisi</span>
            </a>
            <button
              onClick={() => {
                setMobileMenuOpen(false);
                onOpenRegistration();
              }}
              className="w-full py-2.5 text-xs font-semibold text-white bg-blue-900 rounded-lg text-center cursor-pointer"
            >
              Daftar di Mitra Kampus
            </button>
          </div>
        </div>
      )}
    </header>
  );
};
