import test from 'node:test';
import assert from 'node:assert/strict';
import {
  calculateInstallmentPlan,
  estimateRplCredits,
  filterCampusPrograms,
  formatIDR,
  ProgramData,
} from './tuitionCalculator.ts';

test('calculateInstallmentPlan divides semester fee into 6 monthly installments', () => {
  const result = calculateInstallmentPlan(6000000, 250000, 'bulanan', false);
  assert.equal(result.tuitionPerSemester, 6000000);
  assert.equal(result.registrationFee, 250000);
  assert.equal(result.discountAmount, 0);
  assert.equal(result.monthlyAmount, 1000000);
  assert.equal(result.firstPaymentTotal, 1250000); // 250k reg + 1000k first month
  assert.equal(result.numberOfInstallments, 6);
});

test('calculateInstallmentPlan applies early bird discount properly', () => {
  const result = calculateInstallmentPlan(6000000, 250000, 'bulanan', true);
  assert.equal(result.discountAmount, 350000);
  assert.equal(result.finalTotalPerSemester, 5650000);
  assert.equal(result.monthlyAmount, Math.round(5650000 / 6));
});

test('calculateInstallmentPlan applies 5% discount for one-time semester payment', () => {
  const result = calculateInstallmentPlan(6000000, 250000, 'semester', false);
  assert.equal(result.discountAmount, 300000); // 5% of 6,000,000
  assert.equal(result.finalTotalPerSemester, 5700000);
  assert.equal(result.firstPaymentTotal, 250000 + 5700000);
});

test('estimateRplCredits gives 96+ credits recognition for linear D3 graduates', () => {
  const freshD3 = estimateRplCredits('D3_LINEAR', 1);
  assert.equal(freshD3.maxTransferCredits, 96);
  assert.equal(freshD3.estimatedRemainingCredits, 48);
  assert.equal(freshD3.estimatedRemainingSemesters, 3);
  assert.ok(freshD3.estimatedSavingsPercentage >= 60);

  const experiencedD3 = estimateRplCredits('D3_LINEAR', 5);
  assert.equal(experiencedD3.maxTransferCredits, 108);
  assert.equal(experiencedD3.estimatedRemainingCredits, 36);
  assert.equal(experiencedD3.estimatedRemainingSemesters, 2);
});

test('estimateRplCredits grants portfolio credits for SMA/SMK with work experience', () => {
  const experiencedWorker = estimateRplCredits('SMA', 5);
  assert.equal(experiencedWorker.maxTransferCredits, 24);
  assert.equal(experiencedWorker.estimatedRemainingCredits, 120);

  const freshHighSchool = estimateRplCredits('SMA', 0);
  assert.equal(freshHighSchool.maxTransferCredits, 0);
  assert.equal(freshHighSchool.estimatedRemainingCredits, 144);
});

test('filterCampusPrograms filters by campus, degree, schedule, and search query', () => {
  const samplePrograms: ProgramData[] = [
    {
      id: 'p1',
      campusId: 'umb',
      campusName: 'Universitas Mercu Buana',
      campusShort: 'UMB',
      campusCity: 'Jakarta Barat',
      degree: 'S1',
      name: 'Teknik Informatika',
      faculty: 'Fakultas Ilmu Komputer',
      accreditation: 'Unggul',
      baseTuitionPerSemester: 7200000,
      registrationFee: 250000,
      monthlyInstallment6x: 1200000,
      availableSchedules: ['malam', 'weekend', 'blended'],
      estimatedDurationSemesters: 8,
      totalCredits: 144,
      careerOpportunities: ['Software Engineer', 'Data Analyst'],
    },
    {
      id: 'p2',
      campusId: 'unpam',
      campusName: 'Universitas Pamulang',
      campusShort: 'UNPAM',
      campusCity: 'Tangerang Selatan',
      degree: 'S1',
      name: 'Manajemen Bisnis',
      faculty: 'Fakultas Ekonomi dan Bisnis',
      accreditation: 'Baik Sekali',
      baseTuitionPerSemester: 3900000,
      registrationFee: 150000,
      monthlyInstallment6x: 650000,
      availableSchedules: ['weekend', 'blended'],
      estimatedDurationSemesters: 8,
      totalCredits: 144,
      careerOpportunities: ['Business Operations', 'Branch Manager'],
    },
  ];

  // Search by query
  const searchResults = filterCampusPrograms(samplePrograms, { searchQuery: 'Informatika' });
  assert.equal(searchResults.length, 1);
  assert.equal(searchResults[0].id, 'p1');

  // Filter by schedule
  const malamResults = filterCampusPrograms(samplePrograms, { schedule: 'malam' });
  assert.equal(malamResults.length, 1);
  assert.equal(malamResults[0].id, 'p1');

  // Filter by max monthly fee
  const budgetResults = filterCampusPrograms(samplePrograms, { maxMonthlyFee: 800000 });
  assert.equal(budgetResults.length, 1);
  assert.equal(budgetResults[0].id, 'p2');
});

test('formatIDR formats currency correctly into Indonesian standard', () => {
  const formatted = formatIDR(1250000);
  assert.ok(formatted.includes('1.250.000'));
});
