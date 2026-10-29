import React, { useState } from 'react';
import { Navbar } from './components/Navbar';
import { Hero } from './components/Hero';
import { ScheduleSection } from './components/ScheduleSection';
import { CampusCatalogSection } from './components/CampusCatalogSection';
import { CampusProfilePage } from './components/CampusProfilePage';
import { AlumniSection } from './components/AlumniSection';
import { FaqSection } from './components/FaqSection';
import { Footer } from './components/Footer';
import { RegistrationModal } from './components/RegistrationModal';
import { MessageCircle } from 'lucide-react';
import { CAMPUSES_DATA } from './data/campusesData';

export default function App() {
  const [activeView, setActiveView] = useState<'home' | 'profiles'>('home');
  const [isRegistrationOpen, setIsRegistrationOpen] = useState<boolean>(false);
  const [preselectedCampusId, setPreselectedCampusId] = useState<string>(CAMPUSES_DATA[0]?.id || 'stebi-al-jabar');
  const [preselectedProgramId, setPreselectedProgramId] = useState<string>('stebi-perbankan-syariah');

  const [catalogFilters, setCatalogFilters] = useState<{
    campusId: string;
    degree: string;
    schedule: string;
  }>({
    campusId: 'all',
    degree: 'all',
    schedule: 'all',
  });

  const handleOpenRegistration = (campusId?: string, programId?: string) => {
    if (campusId) setPreselectedCampusId(campusId);
    if (programId) setPreselectedProgramId(programId);
    setIsRegistrationOpen(true);
  };

  const handleHeroSearch = (campusId: string, degree: string, schedule: string) => {
    setActiveView('home');
    setCatalogFilters({ campusId, degree, schedule });
  };

  return (
    <div className="min-h-screen flex flex-col bg-white text-slate-800">
      {/* Top Navigation */}
      <Navbar
        onOpenRegistration={handleOpenRegistration}
        activeView={activeView}
        onNavigateView={(view) => {
          setActiveView(view);
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }}
      />

      <main className="flex-1">
        {activeView === 'home' ? (
          <>
            {/* Hero Section with Quick Program Finder */}
            <Hero
              onSearch={handleHeroSearch}
              onOpenRegistration={() => handleOpenRegistration()}
              onNavigateToProfiles={() => {
                const el = document.getElementById('profil-kampus');
                if (el) {
                  el.scrollIntoView({ behavior: 'smooth' });
                } else {
                  setActiveView('profiles');
                  window.scrollTo({ top: 0, behavior: 'smooth' });
                }
              }}
            />

            {/* Feature 1: Partner Campuses Directory (Default Slideshow) */}
            <CampusProfilePage
              onSelectAndRegister={(cId, pId) => handleOpenRegistration(cId, pId)}
              onBackToHome={() => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
              }}
            />

            {/* Feature 2: Multi-Campus Programs Catalog (Default Slideshow) */}
            <CampusCatalogSection
              onSelectProgram={(cId, pId) => handleOpenRegistration(cId, pId)}
              initialFilters={catalogFilters}
            />

            {/* Feature 3: Added Value Bonus: Flexible Schedules & Employee Classes (Default Slideshow) */}
            <ScheduleSection />

            {/* Feature 4: Working Professional Alumni Outcomes (Default Slideshow) */}
            <AlumniSection />

            {/* Feature 5: Interactive Frequently Asked Questions */}
            <FaqSection />
          </>
        ) : (
          /* Dedicated Partner Campuses Directory Page */
          <CampusProfilePage
            onSelectAndRegister={(cId, pId) => handleOpenRegistration(cId, pId)}
            onBackToHome={() => {
              setActiveView('home');
              window.scrollTo({ top: 0, behavior: 'smooth' });
            }}
          />
        )}
      </main>

      {/* Floating WhatsApp Helpdesk for Working Inquirers */}
      <aside aria-label="Bantuan WhatsApp" className="fixed bottom-6 right-6 z-40">
        <a
          href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20saya%20ingin%20konsultasi%20pilihan%20kampus%20dan%20cicilan%20SPP"
          target="_blank"
          rel="noreferrer"
          className="flex items-center gap-2.5 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-full shadow-lg transition-transform hover:scale-105 active:scale-95"
          aria-label="Konsultasi Admisi WhatsApp Mitra Kampus"
        >
          <MessageCircle className="w-5 h-5 fill-current" />
          <span className="hidden sm:inline">Tanya Konselor Mitra Kampus</span>
        </a>
      </aside>

      {/* Universal Footer */}
      <Footer />

      {/* Multi-Step Online Admission Modal */}
      <RegistrationModal
        isOpen={isRegistrationOpen}
        onClose={() => setIsRegistrationOpen(false)}
        preselectedCampusId={preselectedCampusId}
        preselectedProgramId={preselectedProgramId}
      />
    </div>
  );
}
