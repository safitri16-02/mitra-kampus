import React, { useState, useEffect } from 'react';
import { X, CheckCircle2, ArrowRight, ArrowLeft, Building2, User, CreditCard, ShieldCheck, Download, ExternalLink } from 'lucide-react';
import { CAMPUSES_DATA, PROGRAMS_DATA } from '../data/campusesData';
import { formatIDR, calculateInstallmentPlan } from '../utils/tuitionCalculator';

interface RegistrationModalProps {
  isOpen: boolean;
  onClose: () => void;
  preselectedCampusId?: string;
  preselectedProgramId?: string;
}

export const RegistrationModal: React.FC<RegistrationModalProps> = ({
  isOpen,
  onClose,
  preselectedCampusId,
  preselectedProgramId,
}) => {
  const [step, setStep] = useState<number>(1);
  const [campusId, setCampusId] = useState<string>(preselectedCampusId || CAMPUSES_DATA[0]?.id || 'stebi-al-jabar');
  const [programId, setProgramId] = useState<string>(preselectedProgramId || PROGRAMS_DATA[0]?.id || 'stebi-perbankan-syariah');
  const [schedule, setSchedule] = useState<'malam' | 'weekend' | 'blended'>('malam');
  const [entryTrack, setEntryTrack] = useState<'reguler' | 'rpl_d3' | 'rpl_kerja' | 'pindahan'>('reguler');

  // Form Fields
  const [fullName, setFullName] = useState<string>('');
  const [whatsapp, setWhatsapp] = useState<string>('');
  const [email, setEmail] = useState<string>('');
  const [city, setCity] = useState<string>('');
  const [currentJob, setCurrentJob] = useState<string>('');
  const [paymentScheme, setPaymentScheme] = useState<'bulanan' | 'semester'>('bulanan');

  // Registration Result
  const [regNumber, setRegNumber] = useState<string>('');
  const [submittedAt, setSubmittedAt] = useState<string>('');

  // Sync preselected values
  useEffect(() => {
    if (preselectedCampusId) setCampusId(preselectedCampusId);
    if (preselectedProgramId) setProgramId(preselectedProgramId);
  }, [preselectedCampusId, preselectedProgramId]);

  if (!isOpen) return null;

  const currentCampus = CAMPUSES_DATA.find((c) => c.id === campusId) || CAMPUSES_DATA[0];
  const availablePrograms = PROGRAMS_DATA.filter((p) => p.campusId === campusId);
  const currentProgram = availablePrograms.find((p) => p.id === programId) || availablePrograms[0] || PROGRAMS_DATA[0];

  const breakdown = calculateInstallmentPlan(
    currentProgram.baseTuitionPerSemester,
    currentProgram.registrationFee,
    paymentScheme,
    true // default gelombang 1 voucher
  );

  const handleNextStep = (e: React.FormEvent) => {
    e.preventDefault();
    if (step < 3) {
      setStep(step + 1);
    } else {
      // Generate registration
      const randomCode = Math.floor(1000 + Math.random() * 9000);
      const generatedReg = `REG-2026-${currentCampus.shortName}-${randomCode}`;
      setRegNumber(generatedReg);
      setSubmittedAt(new Date().toLocaleDateString('id-ID', { dateStyle: 'full' }));
      setStep(4);
    }
  };

  const resetAndClose = () => {
    setStep(1);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
      <div className="bg-white rounded-xl max-w-2xl w-full p-6 sm:p-8 border border-slate-200 shadow-2xl relative my-8">
        {/* Close Button */}
        <button
          onClick={resetAndClose}
          className="absolute top-4 right-4 p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
          aria-label="Tutup formulir pendaftaran"
        >
          <X className="w-5 h-5" />
        </button>

        {/* Modal Header */}
        <div className="mb-6 pb-4 border-b border-slate-100">
          <span className="text-xs font-bold text-blue-900 uppercase tracking-wider block mb-1">
            Pusat Informasi Kuliah Karyawan · Pendaftaran Daring
          </span>
          <h2 className="text-xl sm:text-2xl font-bold text-slate-900">
            {step === 4 ? 'Pendaftaran Berhasil Dikirim!' : 'Pendaftaran Kuliah Karyawan Kampus Mitra'}
          </h2>
          <p className="text-xs text-slate-500 mt-1">
            Portal admisi daring resmi Pusat Informasi Kuliah Karyawan untuk seluruh perguruan tinggi mitra tanpa calo atau perantara.
          </p>

          {/* Stepper Progress */}
          {step < 4 && (
            <div className="flex items-center gap-2 mt-4 pt-2">
              {[
                { s: 1, label: 'Pilihan Program' },
                { s: 2, label: 'Data Diri & Pekerjaan' },
                { s: 3, label: 'Skema Cicilan' },
              ].map((it) => (
                <div key={it.s} className="flex-1">
                  <div className="flex items-center gap-1.5 mb-1">
                    <span
                      className={`w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center ${
                        step >= it.s
                          ? 'bg-blue-900 text-white'
                          : 'bg-slate-100 text-slate-500'
                      }`}
                    >
                      {it.s}
                    </span>
                    <span
                      className={`text-xs font-semibold ${
                        step >= it.s ? 'text-slate-900' : 'text-slate-400'
                      }`}
                    >
                      {it.label}
                    </span>
                  </div>
                  <div
                    className={`h-1 rounded-full ${
                      step >= it.s ? 'bg-blue-900' : 'bg-slate-200'
                    }`}
                  />
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Step 1: Program & Campus Selection */}
        {step === 1 && (
          <form onSubmit={handleNextStep} className="space-y-5">
            <div>
              <label htmlFor="reg-campus" className="block text-sm font-bold text-slate-800 mb-2">
                Pilih Kampus Tujuan:
              </label>
              <select
                id="reg-campus"
                value={campusId}
                onChange={(e) => {
                  setCampusId(e.target.value);
                  const first = PROGRAMS_DATA.find((p) => p.campusId === e.target.value);
                  if (first) setProgramId(first.id);
                }}
                className="w-full px-4 py-3 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
              >
                {CAMPUSES_DATA.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name} ({c.shortName}) — Akreditasi {c.accreditation}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label htmlFor="reg-program" className="block text-sm font-bold text-slate-800 mb-2">
                Pilih Program Studi:
              </label>
              <select
                id="reg-program"
                value={currentProgram.id}
                onChange={(e) => setProgramId(e.target.value)}
                className="w-full px-4 py-3 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
              >
                {availablePrograms.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.degree} {p.name} · SPP {formatIDR(p.monthlyInstallment6x)}/bln
                  </option>
                ))}
              </select>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-sm font-bold text-slate-800 mb-2">
                  Format Jadwal Kuliah:
                </label>
                <select
                  value={schedule}
                  onChange={(e) => setSchedule(e.target.value as any)}
                  aria-label="Format Jadwal Kuliah"
                  className="w-full px-4 py-3 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
                >
                  <option value="malam">Kelas Malam (Senin-Kamis 18.30-21.00)</option>
                  <option value="weekend">Kelas Weekend (Sabtu / Minggu)</option>
                  <option value="blended">Blended / E-Learning 24 Jam</option>
                </select>
              </div>

              <div>
                <label className="block text-sm font-bold text-slate-800 mb-2">
                  Jalur Pendaftaran:
                </label>
                <select
                  value={entryTrack}
                  onChange={(e) => setEntryTrack(e.target.value as any)}
                  aria-label="Jalur Pendaftaran"
                  className="w-full px-4 py-3 text-base bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none font-medium"
                >
                  <option value="reguler">Reguler Baru (Lulusan SMA/SMK/MA)</option>
                  <option value="rpl_d3">Lanjutan / Konversi D3 ke S1 (RPL)</option>
                  <option value="rpl_kerja">Jalur Pengalaman Kerja (RPL Tipe A)</option>
                  <option value="pindahan">Mahasiswa Pindahan S1</option>
                </select>
              </div>
            </div>

            <div className="pt-4 flex justify-end">
              <button
                type="submit"
                className="px-7 py-3.5 bg-blue-900 hover:bg-blue-800 text-white font-bold text-sm rounded-xl flex items-center gap-2 cursor-pointer shadow-sm"
              >
                <span>Lanjut ke Data Diri</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>
          </form>
        )}

        {/* Step 2: Personal & Contact Information */}
        {step === 2 && (
          <form onSubmit={handleNextStep} className="space-y-4">
            <div>
              <label htmlFor="reg-name" className="block text-xs font-semibold text-slate-700 mb-1">
                Nama Lengkap (Sesuai KTP / Ijazah): *
              </label>
              <input
                id="reg-name"
                type="text"
                required
                placeholder="Contoh: Muhammad Budi Pratama"
                value={fullName}
                onChange={(e) => setFullName(e.target.value)}
                className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="reg-wa" className="block text-xs font-semibold text-slate-700 mb-1">
                  Nomor WhatsApp Aktif: *
                </label>
                <input
                  id="reg-wa"
                  type="tel"
                  required
                  placeholder="0812xxxxxxxx"
                  value={whatsapp}
                  onChange={(e) => setWhatsapp(e.target.value)}
                  className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
                />
                <span className="text-[11px] text-slate-400 mt-0.5 block">
                  Informasi kelulusan berkas dikirim via WhatsApp.
                </span>
              </div>

              <div>
                <label htmlFor="reg-email" className="block text-xs font-semibold text-slate-700 mb-1">
                  Alamat Email: *
                </label>
                <input
                  id="reg-email"
                  type="email"
                  required
                  placeholder="nama@email.com"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="reg-city" className="block text-xs font-semibold text-slate-700 mb-1">
                  Kota / Wilayah Domisili: *
                </label>
                <input
                  id="reg-city"
                  type="text"
                  required
                  placeholder="Contoh: Tangerang / Jakarta Barat"
                  value={city}
                  onChange={(e) => setCity(e.target.value)}
                  className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="reg-job" className="block text-xs font-semibold text-slate-700 mb-1">
                  Pekerjaan / Instansi Saat Ini:
                </label>
                <input
                  id="reg-job"
                  type="text"
                  placeholder="Contoh: Staff IT PT Telkom / Wiraswasta"
                  value={currentJob}
                  onChange={(e) => setCurrentJob(e.target.value)}
                  className="w-full px-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:bg-white focus:border-blue-900 focus:outline-none"
                />
              </div>
            </div>

            <div className="pt-4 flex justify-between items-center">
              <button
                type="button"
                onClick={() => setStep(1)}
                className="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer"
              >
                <ArrowLeft className="w-3.5 h-3.5" />
                <span>Kembali</span>
              </button>
              <button
                type="submit"
                className="px-6 py-2.5 bg-blue-900 hover:bg-blue-800 text-white font-semibold text-xs rounded-lg flex items-center gap-2 cursor-pointer shadow-xs"
              >
                <span>Lanjut ke Skema Cicilan</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>
          </form>
        )}

        {/* Step 3: Payment Scheme & Final Confirmation */}
        {step === 3 && (
          <form onSubmit={handleNextStep} className="space-y-5">
            <div className="bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-2 text-xs text-slate-700">
              <div className="font-bold text-slate-900 text-sm pb-1 border-b border-slate-200">
                Ringkasan Pendaftaran:
              </div>
              <div>Kampus Tujuan: <strong>{currentCampus.name} ({currentCampus.shortName})</strong></div>
              <div>Program Studi: <strong>{currentProgram.degree} {currentProgram.name}</strong></div>
              <div>Jadwal Pilihan: <strong>{schedule === 'malam' ? 'Kelas Malam' : schedule === 'weekend' ? 'Kelas Weekend' : 'Blended Learning'}</strong></div>
              <div>Nama Calon Mahasiswa: <strong>{fullName}</strong> ({whatsapp})</div>
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-2">
                Pilih Skema Pembayaran SPP:
              </label>
              <div className="grid grid-cols-2 gap-3">
                <label
                  className={`p-3 rounded-lg border cursor-pointer block ${
                    paymentScheme === 'bulanan'
                      ? 'border-blue-900 bg-blue-50/70 font-semibold'
                      : 'border-slate-200 bg-slate-50'
                  }`}
                >
                  <input
                    type="radio"
                    name="paymentScheme"
                    value="bulanan"
                    checked={paymentScheme === 'bulanan'}
                    onChange={() => setPaymentScheme('bulanan')}
                    className="mr-2 text-blue-900"
                  />
                  <span className="text-xs font-bold block">Cicilan Bulanan (6x)</span>
                  <span className="text-xs text-blue-950 font-bold tabular-nums block mt-1">
                    {formatIDR(breakdown.monthlyAmount)} /bulan
                  </span>
                  <span className="text-[11px] text-slate-500 block">Tanpa Bunga 0%</span>
                </label>

                <label
                  className={`p-3 rounded-lg border cursor-pointer block ${
                    paymentScheme === 'semester'
                      ? 'border-blue-900 bg-blue-50/70 font-semibold'
                      : 'border-slate-200 bg-slate-50'
                  }`}
                >
                  <input
                    type="radio"
                    name="paymentScheme"
                    value="semester"
                    checked={paymentScheme === 'semester'}
                    onChange={() => setPaymentScheme('semester')}
                    className="mr-2 text-blue-900"
                  />
                  <span className="text-xs font-bold block">Lunas Per Semester</span>
                  <span className="text-xs text-blue-950 font-bold tabular-nums block mt-1">
                    {formatIDR(breakdown.finalTotalPerSemester)}
                  </span>
                  <span className="text-[11px] text-emerald-800 font-semibold block">Diskon 5% Lunas</span>
                </label>
              </div>
            </div>

            <div className="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-950 flex items-start gap-2">
              <ShieldCheck className="w-4 h-4 text-emerald-700 shrink-0 mt-0.5" />
              <span>
                <strong>Jaminan 100% Transparan:</strong> Biaya formulir registrasi hanya dibayarkan setelah berkas Anda diverifikasi dan dinyatakan lulus admisi oleh pihak kampus.
              </span>
            </div>

            <div className="pt-4 flex justify-between items-center">
              <button
                type="button"
                onClick={() => setStep(2)}
                className="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 flex items-center gap-1 cursor-pointer"
              >
                <ArrowLeft className="w-3.5 h-3.5" />
                <span>Kembali</span>
              </button>
              <button
                type="submit"
                className="px-6 py-2.5 bg-blue-900 hover:bg-blue-800 text-white font-semibold text-xs rounded-lg flex items-center gap-2 cursor-pointer shadow-xs"
              >
                <span>Kirim Pendaftaran Daring</span>
                <CheckCircle2 className="w-4 h-4" />
              </button>
            </div>
          </form>
        )}

        {/* Step 4: Success Confirmation */}
        {step === 4 && (
          <div className="space-y-6 text-center">
            <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
              <CheckCircle2 className="w-10 h-10" />
            </div>

            <div>
              <span className="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                Nomor Registrasi Calon Mahasiswa:
              </span>
              <div className="text-2xl sm:text-3xl font-extrabold text-blue-950 font-mono tracking-wider mt-1">
                {regNumber}
              </div>
              <span className="text-xs text-slate-400 block mt-1">
                Tercatat pada {submittedAt}
              </span>
            </div>

            <div className="bg-slate-50 border border-slate-200 rounded-xl p-5 text-left text-xs text-slate-700 space-y-2">
              <div className="font-bold text-slate-900 pb-1 border-b border-slate-200">
                Detail Registrasi Terverifikasi:
              </div>
              <div>Nama: <strong>{fullName}</strong></div>
              <div>WhatsApp: <strong>{whatsapp}</strong></div>
              <div>Institusi: <strong>{currentCampus.name}</strong></div>
              <div>Program: <strong>{currentProgram.degree} {currentProgram.name}</strong></div>
              <div>Jalur & Jadwal: <strong>{entryTrack.toUpperCase()} · {schedule.toUpperCase()}</strong></div>
              <div>Skema SPP: <strong>{paymentScheme === 'bulanan' ? `${formatIDR(breakdown.monthlyAmount)} /bulan` : formatIDR(breakdown.finalTotalPerSemester)}</strong></div>
            </div>

            <div className="p-4 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-950 text-left">
              <strong>Langkah Selanjutnya:</strong> Tim Admisi resmi {currentCampus.name} akan menghubungi Anda via WhatsApp ({whatsapp}) dalam 1x24 jam untuk pengiriman link upload berkas (KTP & Ijazah). Anda juga dapat menghubungi admin langsung sekarang:
            </div>

            <div className="flex flex-col sm:flex-row gap-3 pt-2">
              <a
                href={`https://wa.me/${currentCampus.whatsappContact.replace('+', '')}?text=Halo%20Admin%20Admisi%20${encodeURIComponent(currentCampus.name)},%20saya%20sudah%20mendaftar%20online%20dengan%20Nomor%20Registrasi%20${regNumber}.%20Nama:%20${encodeURIComponent(fullName)}.%20Mohon%20panduan%20verifikasi%20berkas.`}
                target="_blank"
                rel="noreferrer"
                className="flex-1 py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg transition-colors flex items-center justify-center gap-2 cursor-pointer"
              >
                <span>Konfirmasi ke WhatsApp Admisi ({currentCampus.shortName})</span>
                <ExternalLink className="w-4 h-4" />
              </a>

              <button
                type="button"
                onClick={() => window.print()}
                className="py-3 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
              >
                <Download className="w-4 h-4" />
                <span>Cetak Bukti</span>
              </button>
            </div>

            <div className="pt-2">
              <button
                onClick={resetAndClose}
                className="text-xs text-slate-500 hover:text-slate-900 font-semibold underline cursor-pointer"
              >
                Selesai & Kembali ke Portal
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};
