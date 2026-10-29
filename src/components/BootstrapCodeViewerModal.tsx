import React, { useState } from 'react';
import { X, Copy, Check, Download, ExternalLink, Code2 } from 'lucide-react';

interface BootstrapCodeViewerModalProps {
  isOpen: boolean;
  onClose: () => void;
  fullHtmlCode: string;
}

export const BootstrapCodeViewerModal: React.FC<BootstrapCodeViewerModalProps> = ({
  isOpen,
  onClose,
  fullHtmlCode,
}) => {
  const [activeSection, setActiveSection] = useState<string>('full');
  const [copied, setCopied] = useState<boolean>(false);

  if (!isOpen) return null;

  // Split code into sections
  const getSectionCode = (sectionKey: string): string => {
    if (sectionKey === 'full') return fullHtmlCode;

    const sectionMarkers: Record<string, { start: string; end?: string }> = {
      b0: {
        start: '<!-- BAGIAN 0: META TAGS',
        end: '<!-- BAGIAN 1: NAVBAR',
      },
      b1: {
        start: '<!-- BAGIAN 1: NAVBAR',
        end: '<!-- BAGIAN 2: HERO',
      },
      b2: {
        start: '<!-- BAGIAN 2: HERO',
        end: '<!-- BAGIAN 3: PROFIL KAMPUS',
      },
      b3: {
        start: '<!-- BAGIAN 3: PROFIL KAMPUS',
        end: '<!-- BAGIAN 4: KATALOG & INFO',
      },
      b4: {
        start: '<!-- BAGIAN 4: KATALOG & INFO',
        end: '<!-- BAGIAN 5: JADWAL KULIAH',
      },
      b5: {
        start: '<!-- BAGIAN 5: JADWAL KULIAH',
        end: '<!-- BAGIAN 6: KISAH SUKSES',
      },
      b6: {
        start: '<!-- BAGIAN 6: KISAH SUKSES',
        end: '<!-- BAGIAN 7: TANYA JAWAB',
      },
      b7: {
        start: '<!-- BAGIAN 7: TANYA JAWAB',
        end: '<!-- BAGIAN 8: BANNER KONSELOR',
      },
      b8: {
        start: '<!-- BAGIAN 8: BANNER KONSELOR',
        end: '<!-- BAGIAN 9: TOMBOL FLOATING',
      },
      b9: {
        start: '<!-- BAGIAN 9: TOMBOL FLOATING',
        end: '<!-- BAGIAN 10: MODAL KONSULTASI',
      },
      b10: {
        start: '<!-- BAGIAN 10: MODAL KONSULTASI',
        end: '<!-- BAGIAN 11: JAVASCRIPT',
      },
      b11: {
        start: '<!-- BAGIAN 11: JAVASCRIPT',
        end: '</html>',
      },
    };

    const marker = sectionMarkers[sectionKey];
    if (!marker) return fullHtmlCode;

    const startIdx = fullHtmlCode.indexOf(marker.start);
    if (startIdx === -1) return fullHtmlCode;

    if (marker.end) {
      const endIdx = fullHtmlCode.indexOf(marker.end, startIdx);
      if (endIdx !== -1) {
        return fullHtmlCode.substring(startIdx, endIdx).trim();
      }
    }

    return fullHtmlCode.substring(startIdx).trim();
  };

  const currentCode = getSectionCode(activeSection);

  const handleCopy = () => {
    navigator.clipboard.writeText(currentCode);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const handleDownload = () => {
    const blob = new Blob([fullHtmlCode], { type: 'text/html;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'mitra-kampus-bootstrap5.html';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };

  const sectionsList = [
    { id: 'full', label: '📄 Seluruh File HTML (Siap Double Klik)' },
    { id: 'b0', label: 'Bagian 0: Head, CDN & CSS' },
    { id: 'b1', label: 'Bagian 1: Navbar MITRA KAMPUS' },
    { id: 'b2', label: 'Bagian 2: Hero & Filter Cepat' },
    { id: 'b3', label: 'Bagian 3: Profil 5 Kampus Mitra (Slideshow)' },
    { id: 'b4', label: 'Bagian 4: Info Jurusan (Slideshow & Web Resmi)' },
    { id: 'b5', label: 'Bagian 5: Format Jadwal Kuliah (Slideshow)' },
    { id: 'b6', label: 'Bagian 6: Testimoni Alumni' },
    { id: 'b7', label: 'Bagian 7: FAQ Accordion' },
    { id: 'b8', label: 'Bagian 8: Banner & Footer' },
    { id: 'b9', label: 'Bagian 9: Floating WhatsApp' },
    { id: 'b10', label: 'Bagian 10: Modal Form Admisi' },
    { id: 'b11', label: 'Bagian 11: Vanilla JavaScript' },
  ];

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-slate-950/80 backdrop-blur-xs">
      <div className="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-6xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden text-white">
        {/* Modal Header */}
        <div className="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between gap-4 bg-slate-950/60">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shrink-0">
              <Code2 className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-lg sm:text-xl font-bold text-white flex items-center gap-2">
                <span>Kode Bootstrap 5 Per Bagian</span>
                <span className="text-xs bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded font-mono">
                  Siap Double Klik di Local
                </span>
              </h3>
              <p className="text-xs sm:text-sm text-slate-400">
                Pilih bagian kode di bawah atau unduh file <code className="text-amber-300">mitra-kampus-bootstrap5.html</code> untuk dibuka langsung di browser Anda.
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2 shrink-0">
            <button
              onClick={handleDownload}
              className="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs sm:text-sm rounded-lg transition-colors cursor-pointer"
            >
              <Download className="w-4 h-4" />
              <span className="hidden sm:inline">Unduh File .html</span>
            </button>
            <button
              onClick={onClose}
              className="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition-colors"
              aria-label="Tutup modal"
            >
              <X className="w-6 h-6" />
            </button>
          </div>
        </div>

        {/* Modal Body: Left sidebar (section list) + Right editor (code viewer) */}
        <div className="flex-1 flex flex-col md:flex-row overflow-hidden">
          {/* Section Selector Sidebar */}
          <div className="w-full md:w-80 border-b md:border-b-0 md:border-r border-slate-800 bg-slate-950/40 p-3 overflow-y-auto max-h-48 md:max-h-full shrink-0 space-y-1">
            <span className="text-xs font-bold uppercase tracking-wider text-slate-400 px-2 block mb-2">
              Daftar Bagian Kode:
            </span>
            {sectionsList.map((sec) => (
              <button
                key={sec.id}
                onClick={() => setActiveSection(sec.id)}
                className={`w-full text-left px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors flex items-center justify-between cursor-pointer ${
                  activeSection === sec.id
                    ? 'bg-blue-600 text-white shadow-xs'
                    : 'text-slate-300 hover:bg-slate-800/80 hover:text-white'
                }`}
              >
                <span className="truncate">{sec.label}</span>
              </button>
            ))}
          </div>

          {/* Code Viewer Panel */}
          <div className="flex-1 flex flex-col overflow-hidden bg-slate-950">
            {/* Action Bar */}
            <div className="px-4 py-2.5 border-b border-slate-800 flex items-center justify-between bg-slate-900/60 text-xs text-slate-400">
              <span className="font-mono text-slate-300 truncate">
                {sectionsList.find((s) => s.id === activeSection)?.label}
              </span>
              <button
                onClick={handleCopy}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold rounded text-xs transition-colors cursor-pointer border border-slate-700"
              >
                {copied ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
                <span>{copied ? 'Tersalin ke Clipboard!' : 'Salin Kode Bagian Ini'}</span>
              </button>
            </div>

            {/* Code Pre/Code Area */}
            <div className="flex-1 overflow-auto p-4 font-mono text-xs sm:text-sm text-slate-300 bg-slate-950 leading-relaxed selection:bg-blue-600 selection:text-white">
              <pre className="whitespace-pre">{currentCode}</pre>
            </div>
          </div>
        </div>

        {/* Modal Footer */}
        <div className="p-3 sm:p-4 border-t border-slate-800 bg-slate-950/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
          <div className="flex items-center gap-2">
            <span className="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>File HTML mandiri menggunakan Bootstrap 5.3.3 & Bootstrap Icons via CDN resmi jsDelivr.</span>
          </div>
          <div className="flex items-center gap-2">
            <a
              href="/mitra-kampus-bootstrap5.html"
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-1 text-amber-400 hover:underline font-bold"
            >
              <span>Buka Pratinjau Standalone di Tab Baru</span>
              <ExternalLink className="w-3.5 h-3.5" />
            </a>
          </div>
        </div>
      </div>
    </div>
  );
};
