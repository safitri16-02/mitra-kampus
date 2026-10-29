export interface ProgramData {
  id: string;
  campusId: string;
  campusName: string;
  campusShort: string;
  campusCity: string;
  degree: 'S1' | 'D3';
  name: string;
  faculty: string;
  accreditation: 'Unggul' | 'A' | 'Baik Sekali' | 'B';
  baseTuitionPerSemester: number;
  registrationFee: number;
  monthlyInstallment6x: number;
  availableSchedules: ('malam' | 'weekend' | 'blended')[];
  estimatedDurationSemesters: number;
  totalCredits: number;
  careerOpportunities: string[];
  popular?: boolean;
}

export interface CampusData {
  id: string;
  name: string;
  shortName: string;
  location: string;
  accreditation: 'Unggul' | 'A' | 'Baik Sekali';
  minMonthlyFee: number;
  campuses: string[];
  features: string[];
  whatsappContact: string;
  establishedYear: number;
  totalStudents: string;
  description: string;
}

export interface InstallmentBreakdown {
  tuitionPerSemester: number;
  registrationFee: number;
  discountAmount: number;
  finalTotalPerSemester: number;
  monthlyAmount: number;
  numberOfInstallments: number;
  firstPaymentTotal: number;
}

/**
 * Calculates monthly tuition installment and first payment based on payment method and discount
 */
export function calculateInstallmentPlan(
  baseTuitionPerSemester: number,
  registrationFee: number,
  paymentMethod: 'bulanan' | 'semester' | 'tahunan',
  hasEarlyBirdDiscount: boolean = false
): InstallmentBreakdown {
  const discountRate = paymentMethod === 'tahunan' ? 0.08 : paymentMethod === 'semester' ? 0.05 : 0;
  let discountAmount = Math.round(baseTuitionPerSemester * discountRate);
  
  if (hasEarlyBirdDiscount) {
    discountAmount += 350000; // Early bird voucher deduction
  }

  const finalTotalPerSemester = Math.max(0, baseTuitionPerSemester - discountAmount);

  if (paymentMethod === 'bulanan') {
    const monthlyAmount = Math.round(finalTotalPerSemester / 6);
    return {
      tuitionPerSemester: baseTuitionPerSemester,
      registrationFee,
      discountAmount,
      finalTotalPerSemester,
      monthlyAmount,
      numberOfInstallments: 6,
      firstPaymentTotal: registrationFee + monthlyAmount,
    };
  }

  if (paymentMethod === 'semester') {
    return {
      tuitionPerSemester: baseTuitionPerSemester,
      registrationFee,
      discountAmount,
      finalTotalPerSemester,
      monthlyAmount: finalTotalPerSemester,
      numberOfInstallments: 1,
      firstPaymentTotal: registrationFee + finalTotalPerSemester,
    };
  }

  // Tahunan (2 semesters)
  const yearlyTuition = finalTotalPerSemester * 2;
  return {
    tuitionPerSemester: baseTuitionPerSemester,
    registrationFee,
    discountAmount,
    finalTotalPerSemester: yearlyTuition,
    monthlyAmount: Math.round(yearlyTuition / 12),
    numberOfInstallments: 1,
    firstPaymentTotal: registrationFee + yearlyTuition,
  };
}

export interface RplEstimateResult {
  maxTransferCredits: number;
  estimatedRemainingCredits: number;
  estimatedRemainingSemesters: number;
  estimatedSavingsPercentage: number;
  eligibilityNotes: string;
}

/**
 * Estimates RPL (Rekognisi Pembelajaran Lampau) credit recognition for Indonesian university transfers
 */
export function estimateRplCredits(
  educationLevel: 'SMA' | 'SMK' | 'D3_LINEAR' | 'D3_NON_LINEAR' | 'PINDAHAN_S1',
  workExperienceYears: number
): RplEstimateResult {
  const TOTAL_S1_CREDITS = 144;
  let recognizedCredits = 0;
  let eligibilityNotes = '';

  switch (educationLevel) {
    case 'D3_LINEAR': {
      recognizedCredits = 96;
      if (workExperienceYears >= 3) {
        recognizedCredits = Math.min(108, recognizedCredits + 12);
      }
      eligibilityNotes = 'Lulusan D3 linear mendapatkan konversi SKS maksimal, perkuliahan S1 tersisa 2-3 semester (1 - 1.5 tahun).';
      break;
    }
    case 'D3_NON_LINEAR': {
      recognizedCredits = 64;
      if (workExperienceYears >= 2) {
        recognizedCredits = Math.min(80, recognizedCredits + 8);
      }
      eligibilityNotes = 'Lulusan D3 lintas jurusan mendapatkan konversi mata kuliah umum (MKDU) & mata kuliah dasar keahlian.';
      break;
    }
    case 'PINDAHAN_S1': {
      recognizedCredits = 70;
      eligibilityNotes = 'Transfer nilai transkrip dari kampus sebelumnya disesuaikan dengan kurikulum kampus tujuan tanpa mengulang dari awal.';
      break;
    }
    case 'SMK':
    case 'SMA': {
      if (workExperienceYears >= 4) {
        recognizedCredits = 24;
        eligibilityNotes = 'Jalur RPL Tipe A (Portofolio Kerja): Pengalaman kerja & sertifikasi kompetensi diakui setara mata kuliah praktikum.';
      } else if (workExperienceYears >= 2) {
        recognizedCredits = 12;
        eligibilityNotes = 'Portofolio kerja diakui setara magang/PKL dan mata kuliah kompetensi terapan.';
      } else {
        recognizedCredits = 0;
        eligibilityNotes = 'Jalur Reguler Karyawan: Mengikuti 144 SKS penuh dengan jadwal fleksibel malam/weekend.';
      }
      break;
    }
    default:
      recognizedCredits = 0;
      eligibilityNotes = 'Jalur Reguler Karyawan';
  }

  const remainingCredits = Math.max(0, TOTAL_S1_CREDITS - recognizedCredits);
  const estimatedSemesters = Math.max(2, Math.ceil(remainingCredits / 20));
  const normalSemesters = 8;
  const savingsPercentage = Math.round(((normalSemesters - estimatedSemesters) / normalSemesters) * 100);

  return {
    maxTransferCredits: recognizedCredits,
    estimatedRemainingCredits: remainingCredits,
    estimatedRemainingSemesters: estimatedSemesters,
    estimatedSavingsPercentage: Math.max(0, savingsPercentage),
    eligibilityNotes,
  };
}

/**
 * Filter and search programs based on multi-criteria
 */
export function filterCampusPrograms(
  programs: ProgramData[],
  filters: {
    campusId?: string;
    degree?: string;
    schedule?: 'malam' | 'weekend' | 'blended' | 'all';
    searchQuery?: string;
    maxMonthlyFee?: number;
  }
): ProgramData[] {
  return programs.filter((prog) => {
    if (filters.campusId && filters.campusId !== 'all' && prog.campusId !== filters.campusId) {
      return false;
    }
    if (filters.degree && filters.degree !== 'all' && prog.degree !== filters.degree) {
      return false;
    }
    if (filters.schedule && filters.schedule !== 'all') {
      if (!prog.availableSchedules.includes(filters.schedule)) {
        return false;
      }
    }
    if (filters.maxMonthlyFee && prog.monthlyInstallment6x > filters.maxMonthlyFee) {
      return false;
    }
    if (filters.searchQuery && filters.searchQuery.trim() !== '') {
      const q = filters.searchQuery.toLowerCase().trim();
      const matchName = prog.name.toLowerCase().includes(q);
      const matchCampus = prog.campusName.toLowerCase().includes(q);
      const matchFaculty = prog.faculty.toLowerCase().includes(q);
      const matchCity = prog.campusCity.toLowerCase().includes(q);
      if (!matchName && !matchCampus && !matchFaculty && !matchCity) {
        return false;
      }
    }
    return true;
  });
}

/**
 * Format currency to Indonesian Rupiah standard format
 */
export function formatIDR(amount: number): string {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(amount);
}
