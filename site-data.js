function showDatabaseError(elementId, message, error) {
  console.error(message, error);
  const alert = document.getElementById(elementId);
  if (alert) {
    alert.textContent = message;
    alert.classList.remove('d-none');
  }
}

async function loadSiteData(resource) {
  const url = new URL('./api/site-data', window.location.href);
  url.searchParams.set('resource', resource);
  const response = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!response.ok) {
    throw new Error('Permintaan data gagal dengan status ' + response.status);
  }
  return response.json();
}

function createTextElement(tagName, className, text) {
  const element = document.createElement(tagName);
  element.className = className;
  element.textContent = text || '';
  return element;
}

function getCampusLogoSource(logo) {
  if (typeof logo !== 'string'
    || !/^uploads\/kampus\/campus-[a-f0-9]{32}\.(?:jpg|png|webp)$/.test(logo)
  ) {
    return '';
  }
  return './' + logo;
}

function formatRupiah(value) {
  if (typeof value !== 'string' && typeof value !== 'number') {
    return 'Belum tersedia';
  }
  const trimmedValue = String(value).trim();
  if (trimmedValue === '') {
    return 'Belum tersedia';
  }
  if (!/^(?:rp\.?\s*)?[\d.,\s]+$/i.test(trimmedValue)) {
    return trimmedValue;
  }

  const numericText = trimmedValue.replace(/[^0-9]/g, '');
  if (numericText !== '') {
    const numericValue = Number(numericText);
    if (Number.isFinite(numericValue)) {
      return 'Rp ' + new Intl.NumberFormat('id-ID').format(numericValue);
    }
  }
  return trimmedValue;
}

function createMajorFeeTable(campus, major, includeAdmissionPath = true) {
  const fees = [
    ...(includeAdmissionPath ? [['Jalur penerimaan', campus.jalur]] : []),
    ['Biaya pendaftaran', major.biaya_pendaftaran],
    ['Biaya awal', major.biaya_awal],
    ['Biaya per bulan', major.biaya],
    ['Biaya per semester', major.biaya_per_semester]
  ];

  const wrapper = document.createElement('div');
  wrapper.className = 'table-responsive';
  const table = document.createElement('table');
  table.className = 'table table-bordered align-middle mb-0 w-100';
  const tbody = document.createElement('tbody');
  fees.forEach(function (fee) {
    const row = document.createElement('tr');
    const label = document.createElement('th');
    label.className = 'text-secondary fw-semibold';
    label.scope = 'row';
    label.style.width = '62%';
    label.textContent = fee[0];
    const value = document.createElement('td');
    value.className = 'fw-bold text-navy';
    value.style.width = '38%';
    if (fee[0] === 'Jalur penerimaan') {
      const admissionPath = typeof fee[1] === 'string' ? fee[1].toLowerCase() : '';
      value.textContent = admissionPath === 'beasiswa'
        ? 'Beasiswa'
        : admissionPath === 'reguler'
          ? 'Reguler'
          : 'Belum tersedia';
    } else {
      value.textContent = formatRupiah(fee[1]);
    }
    row.append(label, value);
    tbody.appendChild(row);
  });
  table.appendChild(tbody);
  wrapper.appendChild(table);
  return wrapper;
}

function appendCampusMajors(container, campus, className = 'small ps-3 mb-0') {
  const list = document.createElement('ul');
  list.className = className;
  if (campus.jurusan.length === 0) {
    list.appendChild(createTextElement('li', 'text-secondary', 'Informasi jurusan belum tersedia.'));
  } else {
    campus.jurusan.forEach(function (major) {
      list.appendChild(createTextElement('li', '', major.nama));
    });
  }
  container.appendChild(list);
}

function renderHomeCampuses(data) {
  const campusGrid = document.getElementById('campusGridView');
  const carouselInner = document.querySelector('#carouselKampusMitra .carousel-inner');
  const summary = document.getElementById('homeDatabaseSummary');

  if (!Array.isArray(data.kampus) || !Array.isArray(data.jurusan)) {
    throw new Error('Format data beranda tidak valid.');
  }

  if (summary) {
    summary.textContent = data.kampus.length + ' kampus mitra · ' + data.jurusan.length + ' pilihan jurusan';
  }

  campusGrid.replaceChildren();
  carouselInner.replaceChildren();

  if (data.kampus.length === 0) {
    campusGrid.appendChild(createTextElement('p', 'col-12 text-secondary', 'Belum ada kampus yang terdaftar.'));
    return;
  }

  data.kampus.forEach(function (campus, index) {
    if (!Array.isArray(campus.jurusan)) {
      throw new Error('Daftar jurusan kampus tidak valid.');
    }

    const cardColumn = document.createElement('div');
    cardColumn.className = 'col-md-6 col-xl-4';

    const article = document.createElement('article');
    article.className = 'campus-list-card h-100';
    const cardHeader = document.createElement('div');
    cardHeader.className = 'campus-list-card-header ' + (index % 2 === 0 ? 'campus-list-card-header-navy' : 'campus-list-card-header-sky');
    const logo = document.createElement('div');
    logo.className = 'campus-list-logo';
    logo.setAttribute('aria-hidden', 'true');
    const logoSource = getCampusLogoSource(campus.logo);
    if (logoSource) {
      const image = document.createElement('img');
      image.className = 'campus-list-logo-image';
      image.src = logoSource;
      image.alt = '';
      logo.appendChild(image);
    } else {
      const icon = document.createElement('i');
      icon.className = index % 2 === 0 ? 'bi bi-bank2' : 'bi bi-building';
      logo.appendChild(icon);
    }
    const cardHeading = document.createElement('div');
    cardHeading.appendChild(createTextElement('h3', 'mb-1', campus.nama));
    const location = createTextElement('p', 'mb-0', campus.lokasi);
    const locationIcon = document.createElement('i');
    locationIcon.className = 'bi bi-geo-alt-fill me-1';
    locationIcon.setAttribute('aria-hidden', 'true');
    location.prepend(locationIcon);
    cardHeading.appendChild(location);
    cardHeader.append(logo, cardHeading);

    const cardBody = document.createElement('div');
    cardBody.className = 'campus-list-card-body';
    cardBody.appendChild(createTextElement('p', 'text-secondary mb-3', campus.deskripsi));
    cardBody.appendChild(createTextElement(
      'p',
      'fw-bold mb-3',
      campus.jurusan.length + ' program studi tersedia'
    ));
    cardBody.appendChild(createTextElement('h4', 'h6 fw-bold text-navy mb-2', 'Jurusan tersedia'));
    appendCampusMajors(cardBody, campus, 'small ps-3 mb-3');
    const detailLink = createTextElement('a', 'btn btn-navy campus-list-info w-100 mt-3', 'Lihat Detail');
    detailLink.href = './kampus.html?q=' + encodeURIComponent(campus.nama);
    cardBody.appendChild(detailLink);
    article.append(cardHeader, cardBody);
    cardColumn.appendChild(article);
    campusGrid.appendChild(cardColumn);

    const slide = document.createElement('div');
    slide.className = 'carousel-item' + (index === 0 ? ' active' : '');
    const slideCard = document.createElement('div');
    slideCard.className = 'card card-custom p-4 p-lg-5 shadow-sm';
    const slideRow = document.createElement('div');
    slideRow.className = 'row g-4 align-items-center';
    const slideDetails = document.createElement('div');
    slideDetails.className = 'col-lg-6';
    slideDetails.appendChild(createTextElement('span', 'badge bg-secondary text-white fw-semibold mb-2', campus.lokasi));
    slideDetails.appendChild(createTextElement('h3', 'display-7 fw-extrabold text-navy mb-3', campus.nama));
    slideDetails.appendChild(createTextElement('p', 'text-secondary mb-3', campus.deskripsi));
    const slideAction = document.createElement('div');
    slideAction.className = 'd-flex flex-wrap gap-2 pt-2 border-top';
    const slideDetailLink = createTextElement('a', 'btn btn-navy', 'Lihat Detail');
    slideDetailLink.href = './kampus.html?q=' + encodeURIComponent(campus.nama);
    slideAction.appendChild(slideDetailLink);
    slideDetails.appendChild(slideAction);

    const slideMajorsColumn = document.createElement('div');
    slideMajorsColumn.className = 'col-lg-6';
    const slideMajors = document.createElement('div');
    slideMajors.className = 'bg-light p-4 rounded-3 border';
    slideMajors.appendChild(createTextElement('h5', 'fw-bold text-dark mb-3', 'Jurusan tersedia'));
    appendCampusMajors(slideMajors, campus);
    slideMajorsColumn.appendChild(slideMajors);

    slideRow.append(slideDetails, slideMajorsColumn);
    slideCard.appendChild(slideRow);
    slide.appendChild(slideCard);
    carouselInner.appendChild(slide);
  });
}

function renderPublicMajors(majors) {
  const cardList = document.getElementById('majorCardList');
  const filterForm = document.getElementById('majorFilterForm');
  const majorNameFilter = document.getElementById('majorNameFilter');
  const majorCampusFilter = document.getElementById('majorCampusFilter');
  const majorLocationFilter = document.getElementById('majorLocationFilter');
  const resultsCount = document.getElementById('majorResultsCount');
  if (!Array.isArray(majors)) {
    throw new Error('Format data jurusan tidak valid.');
  }

  cardList.replaceChildren();
  if (majors.length === 0) {
    cardList.appendChild(createTextElement('p', 'col-12 text-secondary', 'Belum ada jurusan yang terdaftar.'));
    resultsCount.textContent = 'Belum ada jurusan yang terdaftar.';
    return;
  }

  const cards = majors.map(function (major) {
    const column = document.createElement('div');
    column.className = 'col-lg-6';
    const card = document.createElement('article');
    card.className = 'card-custom h-100 p-4';
    const heading = createTextElement('h3', 'text-navy', major.nama);
    card.appendChild(heading);
    if (major.kampus_nama) {
      card.appendChild(createTextElement('p', 'small text-secondary fw-semibold', major.kampus_nama));
    }
    const detailLink = createTextElement('a', 'btn btn-outline-primary btn-sm mt-2', 'Lihat detail jurusan');
    detailLink.href = './jurusan-detail?id=' + encodeURIComponent(major.id);
    card.appendChild(detailLink);
    column.appendChild(card);
    return {
      column: column,
      majorName: String(major.nama || '').toLocaleLowerCase('id'),
      campusId: major.campus_id === null || major.campus_id === undefined
        ? ''
        : String(major.campus_id),
      campusName: String(major.kampus_nama || ''),
      location: String(major.kampus_lokasi || '')
    };
  });

  const campuses = new Map();
  const locations = new Set();
  cards.forEach(function (item) {
    if (item.campusId && item.campusName) {
      campuses.set(item.campusId, item.campusName);
    }
    if (item.location) locations.add(item.location);
  });
  majorCampusFilter.replaceChildren(new Option('Semua Kampus', 'all'));
  Array.from(campuses.entries()).sort(function (a, b) {
    return a[1].localeCompare(b[1], 'id');
  }).forEach(function (campus) {
    majorCampusFilter.add(new Option(campus[1], campus[0]));
  });
  majorLocationFilter.replaceChildren(new Option('Semua Lokasi', 'all'));
  Array.from(locations).sort(function (a, b) {
    return a.localeCompare(b, 'id');
  }).forEach(function (location) {
    majorLocationFilter.add(new Option(location, location));
  });

  function updateMajorList() {
    const majorQuery = majorNameFilter.value.trim().toLocaleLowerCase('id');
    const campusQuery = majorCampusFilter.value;
    const locationQuery = majorLocationFilter.value;
    const matches = cards.filter(function (item) {
      return item.majorName.includes(majorQuery)
        && (campusQuery === 'all' || item.campusId === campusQuery)
        && (locationQuery === 'all' || item.location === locationQuery);
    });

    cardList.replaceChildren(...matches.map(function (item) {
      return item.column;
    }));
    resultsCount.textContent = 'Menampilkan ' + matches.length + ' dari ' + cards.length + ' jurusan';
    if (matches.length === 0) {
      cardList.appendChild(createTextElement(
        'p',
        'col-12 text-secondary',
        'Tidak ada jurusan yang sesuai dengan pencarian.'
      ));
    }
  }

  filterForm.addEventListener('submit', function (event) {
    event.preventDefault();
    updateMajorList();
  });
  majorNameFilter.addEventListener('input', updateMajorList);
  majorCampusFilter.addEventListener('change', updateMajorList);
  majorLocationFilter.addEventListener('change', updateMajorList);
  updateMajorList();
}

function renderMajorDetail(majors) {
  const detail = document.getElementById('majorDetail');
  if (!Array.isArray(majors)) {
    throw new Error('Format data jurusan tidak valid.');
  }
  detail.setAttribute('aria-busy', 'false');

  const requestedId = new URLSearchParams(window.location.search).get('id');
  const major = majors.find(function (item) {
    return String(item.id) === requestedId;
  });
  if (!major) {
    document.title = 'Jurusan tidak ditemukan | MITRA KAMPUS';
    detail.replaceChildren(createTextElement(
      'p',
      'alert alert-warning mb-0',
      'Detail jurusan tidak ditemukan. Kembali ke daftar jurusan untuk memilih program studi.'
    ));
    return;
  }

  document.title = major.nama + ' | Detail Jurusan | MITRA KAMPUS';
  detail.replaceChildren();
  detail.appendChild(createTextElement('span', 'badge bg-primary bg-opacity-10 text-navy mb-3', 'DETAIL JURUSAN'));
  detail.appendChild(createTextElement('h1', 'display-6 fw-bold text-navy mb-2', major.nama));
  if (major.kampus_nama) {
    detail.appendChild(createTextElement('p', 'fw-semibold text-secondary mb-3', major.kampus_nama));
  }
  detail.appendChild(createTextElement(
    'p',
    'text-secondary mb-4',
    major.deskripsi || 'Informasi jurusan belum tersedia.'
  ));
  detail.appendChild(createTextElement('h2', 'h5 fw-bold text-navy', 'Rincian biaya'));
  detail.appendChild(createMajorFeeTable({ jalur: major.kampus_jalur }, major));

  const actions = document.createElement('div');
  actions.className = 'd-flex flex-wrap gap-2';
  const listLink = createTextElement('a', 'btn btn-outline-secondary', 'Kembali ke daftar jurusan');
  listLink.href = './jurusan';
  actions.appendChild(listLink);
  if (major.campus_id) {
    const applyLink = createTextElement('a', 'btn btn-navy', 'Daftar di kampus ini');
    applyLink.href = './pendaftaran?kampus=' + encodeURIComponent(major.campus_id);
    actions.appendChild(applyLink);
  }
  detail.appendChild(actions);
}

if (document.getElementById('campusGridView')) {
  loadSiteData('home')
    .then(renderHomeCampuses)
    .catch(function (error) {
      showDatabaseError('siteDataError', 'Data kampus dari database gagal dimuat.', error);
    });
}

if (document.getElementById('majorCardList')) {
  loadSiteData('jurusan')
    .then(renderPublicMajors)
    .catch(function (error) {
      showDatabaseError('siteDataError', 'Data jurusan dari database gagal dimuat.', error);
    });
}

if (document.getElementById('majorDetail')) {
  loadSiteData('jurusan')
    .then(renderMajorDetail)
    .catch(function (error) {
      const detail = document.getElementById('majorDetail');
      if (detail) {
        detail.setAttribute('aria-busy', 'false');
        detail.replaceChildren(createTextElement(
          'p',
          'text-secondary mb-0',
          'Detail jurusan belum dapat ditampilkan.'
        ));
      }
      showDatabaseError('siteDataError', 'Detail jurusan dari database gagal dimuat.', error);
    });
}
